<?php
declare(strict_types=1);

/**
 * Repdoc — device binding + idle session policy.
 *
 * Implements the owner-approved session & device plan
 * (repdoc-session-device-plan-2026-12-10.md):
 *
 *  1. Idle timeout: a logged-in session dies after REPDOC_IDLE_TIMEOUT
 *     seconds with NO request. Every request resets the clock — there is
 *     no absolute cap from login, so continuous work is never cut off.
 *  2. One account = one device. The account's current device is bound
 *     server-side in `user_devices` (SHA-256 hash of a long-lived
 *     httpOnly cookie token; the raw token never touches the database).
 *     A session is only valid while the request carries the bound
 *     device's cookie.
 *  3. New-device login needs the OLD device's approval (Gmail-style):
 *     a correct password on an unbound device creates a row in
 *     `device_login_requests` (10-minute expiry); the old device sees a
 *     popup and approves/rejects. The matching code is shown ONLY on the
 *     new device's screen — on the old device it must be typed into the
 *     popup (never displayed there); wrong codes burn attempts (max 5,
 *     then the request is cancelled). Approval completes the new login
 *     and moves the binding, which kills the old session on its next hit.
 *  4. The only recovery from a lost device is an admin device reset
 *     (admin/users.php) — deliberately no email-OTP fallback and no
 *     audit log (owner decisions, 2026-12-10).
 *
 * Loaded by src/bootstrap.php on every request; the per-request guard
 * (repdoc_device_enforce_request) runs there too.
 */

if (!defined('REPDOC_IDLE_TIMEOUT')) {
    // Tests may lower the timeout through the environment; production
    // default is one hour of inactivity.
    $repdocIdleEnv = getenv('REPDOC_IDLE_TIMEOUT');
    define('REPDOC_IDLE_TIMEOUT', ($repdocIdleEnv !== false && (int) $repdocIdleEnv > 0) ? (int) $repdocIdleEnv : 3600);
}
if (!defined('REPDOC_DEVICE_COOKIE')) {
    define('REPDOC_DEVICE_COOKIE', 'repdoc_dev');
}
if (!defined('REPDOC_DEVICE_PENDING_COOKIE')) {
    define('REPDOC_DEVICE_PENDING_COOKIE', 'repdoc_devpend');
}
if (!defined('REPDOC_DEVICE_REQUEST_TTL')) {
    define('REPDOC_DEVICE_REQUEST_TTL', 600); // 10 minutes
}
if (!defined('REPDOC_DEVICE_REQUEST_MAX')) {
    define('REPDOC_DEVICE_REQUEST_MAX', 5); // requests per 15 min per account
}

if (!function_exists('repdoc_device_label')) {
    /** Short human label for a user agent, e.g. "Chrome · Android". */
    function repdoc_device_label(): string
    {
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        $browser = 'অন্য ব্রাউজার';
        if (str_contains($ua, 'Edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($ua, 'OPR/') || str_contains($ua, 'Opera')) {
            $browser = 'Opera';
        } elseif (str_contains($ua, 'SamsungBrowser/')) {
            $browser = 'Samsung Internet';
        } elseif (str_contains($ua, 'Chrome/')) {
            $browser = 'Chrome';
        } elseif (str_contains($ua, 'Firefox/')) {
            $browser = 'Firefox';
        } elseif (str_contains($ua, 'Safari/')) {
            $browser = 'Safari';
        }
        $os = '';
        if (preg_match('/Android/i', $ua)) {
            $os = 'Android';
        } elseif (preg_match('/iPhone|iPad|iPod/i', $ua)) {
            $os = 'iOS';
        } elseif (str_contains($ua, 'Windows')) {
            $os = 'Windows';
        } elseif (str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS')) {
            $os = 'macOS';
        } elseif (str_contains($ua, 'Linux')) {
            $os = 'Linux';
        }
        return $os !== '' ? $browser . ' · ' . $os : $browser;
    }
}

if (!function_exists('repdoc_device_set_cookie')) {
    function repdoc_device_set_cookie(string $name, string $value, int $expires): void
    {
        if (headers_sent() || PHP_SAPI === 'cli') return;
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');
        $domain = function_exists('repdoc_session_cookie_domain') ? repdoc_session_cookie_domain() : '';
        setcookie($name, $value, [
            'expires'  => $expires,
            'path'     => '/',
            'domain'   => $domain,
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => $https,
        ]);
    }
}

if (!function_exists('repdoc_device_cookie_token')) {
    /** The device token presented by this browser, if well-formed. */
    function repdoc_device_cookie_token(): ?string
    {
        $raw = (string) ($_COOKIE[REPDOC_DEVICE_COOKIE] ?? '');
        return preg_match('/^[a-f0-9]{64}$/', $raw) === 1 ? $raw : null;
    }
}

if (!function_exists('repdoc_device_row')) {
    function repdoc_device_row(int $userId): ?array
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0) return null;
        try {
            $st = $db->prepare('SELECT * FROM user_devices WHERE user_id = ? LIMIT 1');
            $st->execute([$userId]);
            $row = $st->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('repdoc_device_cookie_matches')) {
    /** True when this browser carries the account's bound-device cookie. */
    function repdoc_device_cookie_matches(int $userId): bool
    {
        $token = repdoc_device_cookie_token();
        if ($token === null) return false;
        $row = repdoc_device_row($userId);
        if ($row === null) return false;
        return hash_equals((string) $row['token_hash'], hash('sha256', $token));
    }
}

if (!function_exists('repdoc_device_bind')) {
    /**
     * Bind THIS device to the account: reuse the browser's presented
     * device token when it carries a well-formed one (one browser = one
     * device identity, shared by every account that binds on it, so
     * several accounts can use the same browser without invalidating
     * each other's binding); mint a fresh token only when none is
     * presented. The token goes to the browser as a long-lived cookie
     * and only its hash is stored. Any previous binding (and therefore
     * the old device's sessions) is replaced. Call right after
     * login_user().
     */
    function repdoc_device_bind(int $userId): void
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0) return;
        $token = repdoc_device_cookie_token() ?? bin2hex(random_bytes(32));
        repdoc_device_set_cookie(REPDOC_DEVICE_COOKIE, $token, time() + 400 * 86400);
        $now = date('Y-m-d H:i:s');
        $sid = (string) session_id();
        $label = repdoc_device_label();
        $hash = hash('sha256', $token);
        try {
            $driver = (string) $db->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'mysql') {
                $db->prepare('INSERT INTO user_devices (user_id, token_hash, session_id, label, bound_at, last_seen)
                              VALUES (?, ?, ?, ?, ?, ?)
                              ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), session_id = VALUES(session_id),
                                  label = VALUES(label), bound_at = VALUES(bound_at), last_seen = VALUES(last_seen)')
                   ->execute([$userId, $hash, $sid, $label, $now, $now]);
            } else {
                $db->prepare('INSERT INTO user_devices (user_id, token_hash, session_id, label, bound_at, last_seen)
                              VALUES (?, ?, ?, ?, ?, ?)
                              ON CONFLICT(user_id) DO UPDATE SET token_hash = excluded.token_hash,
                                  session_id = excluded.session_id, label = excluded.label,
                                  bound_at = excluded.bound_at, last_seen = excluded.last_seen')
                   ->execute([$userId, $hash, $sid, $label, $now, $now]);
            }
        } catch (Throwable $e) {
        }
    }
}

if (!function_exists('repdoc_device_touch')) {
    /** Refresh the binding's session id + last_seen, at most every 5 min. */
    function repdoc_device_touch(int $userId): void
    {
        $mark = (int) ($_SESSION['repdoc_dev_touch'] ?? 0);
        if (time() - $mark < 300) return;
        $_SESSION['repdoc_dev_touch'] = time();
        $db = repdoc_db();
        if (!$db || $userId <= 0) return;
        try {
            $db->prepare('UPDATE user_devices SET session_id = ?, last_seen = ? WHERE user_id = ?')
               ->execute([(string) session_id(), date('Y-m-d H:i:s'), $userId]);
        } catch (Throwable $e) {
        }
    }
}

if (!function_exists('repdoc_device_unbind')) {
    /**
     * Drop the account's device binding (admin reset, password change).
     * The next fully-successful login binds whatever device it is on.
     * Deliberately writes no log — the owner is the only admin.
     */
    function repdoc_device_unbind(int $userId): void
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0) return;
        try {
            $db->prepare('DELETE FROM user_devices WHERE user_id = ?')->execute([$userId]);
            $db->prepare('DELETE FROM device_login_requests WHERE user_id = ?')->execute([$userId]);
        } catch (Throwable $e) {
        }
    }
}

// ── New-device approval requests ─────────────────────────────────

if (!function_exists('repdoc_device_request_create')) {
    /**
     * Start an approval request for a login on an unbound device.
     * Returns ['ok'=>bool, 'error'=>string]. On success the pending
     * cookie is set on THIS (new) browser; the login page shows the
     * pending screen with the matching code.
     */
    function repdoc_device_request_create(array $user, string $next): array
    {
        $db = repdoc_db();
        $userId = (int) ($user['id'] ?? 0);
        if (!$db || $userId <= 0) {
            return ['ok' => false, 'error' => 'ডেটাবেসে সংযোগ করা যাচ্ছে না — কিছুক্ষণ পর আবার চেষ্টা করুন।'];
        }
        $limit = repdoc_rate_limit('device_req_user', (string) $userId, REPDOC_DEVICE_REQUEST_MAX, 900);
        if (!$limit['ok']) {
            return ['ok' => false, 'error' => 'অনেকবার নতুন ডিভাইসে লগইনের চেষ্টা হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।'];
        }
        $token = bin2hex(random_bytes(32));
        $code = (string) random_int(100000, 999999);
        $expiresTs = time() + REPDOC_DEVICE_REQUEST_TTL;
        try {
            // One live request per account: a new attempt replaces the old.
            $db->prepare('DELETE FROM device_login_requests WHERE user_id = ?')->execute([$userId]);
            $db->prepare('INSERT INTO device_login_requests (user_id, token_hash, code, label, next_url, status, attempts, expires_at, created_at)
                          VALUES (?, ?, ?, ?, ?, \'pending\', 0, ?, ?)')
               ->execute([
                   $userId,
                   hash('sha256', $token),
                   $code,
                   repdoc_device_label(),
                   mb_substr($next, 0, 255),
                   date('Y-m-d H:i:s', $expiresTs),
                   date('Y-m-d H:i:s'),
               ]);
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => 'অনুরোধ তৈরি করা যাচ্ছে না — কিছুক্ষণ পর আবার চেষ্টা করুন।'];
        }
        repdoc_device_set_cookie(REPDOC_DEVICE_PENDING_COOKIE, $token, $expiresTs);
        return ['ok' => true, 'error' => ''];
    }
}

if (!function_exists('repdoc_device_request_by_cookie')) {
    /** The approval request this browser is waiting on (any status). */
    function repdoc_device_request_by_cookie(): ?array
    {
        $raw = (string) ($_COOKIE[REPDOC_DEVICE_PENDING_COOKIE] ?? '');
        if (preg_match('/^[a-f0-9]{64}$/', $raw) !== 1) return null;
        $db = repdoc_db();
        if (!$db) return null;
        try {
            $st = $db->prepare('SELECT * FROM device_login_requests WHERE token_hash = ? LIMIT 1');
            $st->execute([hash('sha256', $raw)]);
            $row = $st->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('repdoc_device_request_pending_for_user')) {
    /** The live PENDING request the old device should be asked about. */
    function repdoc_device_request_pending_for_user(int $userId): ?array
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0) return null;
        try {
            $st = $db->prepare("SELECT * FROM device_login_requests WHERE user_id = ? AND status = 'pending' AND expires_at > ? ORDER BY id DESC LIMIT 1");
            $st->execute([$userId, date('Y-m-d H:i:s')]);
            $row = $st->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('repdoc_device_request_decide')) {
    /** Old device approves or rejects a pending request. */
    function repdoc_device_request_decide(int $requestId, int $userId, bool $approve): bool
    {
        $db = repdoc_db();
        if (!$db || $requestId <= 0 || $userId <= 0) return false;
        try {
            $st = $db->prepare("SELECT id FROM device_login_requests WHERE id = ? AND user_id = ? AND status = 'pending' AND expires_at > ? LIMIT 1");
            $st->execute([$requestId, $userId, date('Y-m-d H:i:s')]);
            if (!$st->fetch()) return false;
            if ($approve) {
                $db->prepare("UPDATE device_login_requests SET status = 'approved' WHERE id = ?")->execute([$requestId]);
            } else {
                $db->prepare("UPDATE device_login_requests SET status = 'rejected', attempts = attempts + 1 WHERE id = ?")->execute([$requestId]);
            }
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('repdoc_device_request_approve')) {
    /**
     * Old device approves a pending request ONLY by entering the code
     * shown on the NEW device's screen — the code is never displayed on
     * the old device (owner instruction, 2026-12-10). A wrong code burns
     * one attempt; at REPDOC_DEVICE_REQUEST_MAX attempts the request is
     * cancelled. Returns ['ok'=>bool, 'error'=>string, 'cancelled'=>bool].
     */
    function repdoc_device_request_approve(int $requestId, int $userId, string $code): array
    {
        $db = repdoc_db();
        if (!$db || $requestId <= 0 || $userId <= 0) {
            return ['ok' => false, 'error' => 'অনুরোধটি আর সক্রিয় নেই।', 'cancelled' => false];
        }
        // The new device shows the code in Bengali digits; accept either.
        $code = strtr(trim($code), ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
        try {
            $st = $db->prepare("SELECT * FROM device_login_requests WHERE id = ? AND user_id = ? AND status = 'pending' AND expires_at > ? LIMIT 1");
            $st->execute([$requestId, $userId, date('Y-m-d H:i:s')]);
            $req = $st->fetch();
            if (!$req) {
                return ['ok' => false, 'error' => 'অনুরোধটি আর সক্রিয় নেই।', 'cancelled' => false];
            }
            if (!hash_equals((string) $req['code'], $code)) {
                $attempts = (int) $req['attempts'] + 1;
                if ($attempts >= REPDOC_DEVICE_REQUEST_MAX) {
                    $db->prepare("UPDATE device_login_requests SET status = 'rejected', attempts = ? WHERE id = ?")
                       ->execute([$attempts, $requestId]);
                    return ['ok' => false, 'error' => 'কোড মেলেনি — বারবার ভুল হওয়ায় অনুরোধটি বাতিল করা হয়েছে।', 'cancelled' => true];
                }
                $db->prepare('UPDATE device_login_requests SET attempts = ? WHERE id = ?')
                   ->execute([$attempts, $requestId]);
                return ['ok' => false, 'error' => 'কোড মেলেনি — আবার চেষ্টা করুন।', 'cancelled' => false];
            }
            $db->prepare("UPDATE device_login_requests SET status = 'approved' WHERE id = ?")->execute([$requestId]);
            return ['ok' => true, 'error' => '', 'cancelled' => false];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => 'অনুরোধটি আর সক্রিয় নেই।', 'cancelled' => false];
        }
    }
}

if (!function_exists('repdoc_device_request_cancel_own')) {
    /** The waiting (new) device cancels its own request. */
    function repdoc_device_request_cancel_own(): void
    {
        $req = repdoc_device_request_by_cookie();
        $db = repdoc_db();
        if ($req && $db && (string) $req['status'] === 'pending') {
            try {
                $db->prepare("UPDATE device_login_requests SET status = 'rejected', attempts = attempts + 1 WHERE id = ?")
                   ->execute([(int) $req['id']]);
            } catch (Throwable $e) {
            }
        }
        repdoc_device_set_cookie(REPDOC_DEVICE_PENDING_COOKIE, '', time() - 3600);
    }
}

if (!function_exists('repdoc_device_request_complete')) {
    /**
     * Finish an APPROVED request on the new device: real login + binding
     * moves here (which is what kills the old device's session). Returns
     * the redirect target, or null when completion is not possible.
     */
    function repdoc_device_request_complete(array $req): ?string
    {
        $db = repdoc_db();
        if (!$db) return null;
        $userId = (int) ($req['user_id'] ?? 0);
        try {
            $st = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $st->execute([$userId]);
            $user = $st->fetch();
            if (!$user || (string) $user['status'] !== 'approved') return null;
            // Consume the request first so it can never be replayed.
            $db->prepare('DELETE FROM device_login_requests WHERE user_id = ?')->execute([$userId]);
        } catch (Throwable $e) {
            return null;
        }
        repdoc_device_set_cookie(REPDOC_DEVICE_PENDING_COOKIE, '', time() - 3600);
        login_user($user);
        repdoc_device_bind($userId);
        $next = (string) ($req['next_url'] ?? '');
        return $next !== '' ? repdoc_safe_next($next) : repdoc_panel_home();
    }
}

// ── Per-request guard ────────────────────────────────────────────

if (!function_exists('repdoc_device_expired_response')) {
    /** End the request after a forced logout: JSON for AJAX, redirect else. */
    function repdoc_device_expired_response(string $reason): void
    {
        $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || isset($_SERVER['HTTP_X_REPDOC_AJAX'])
            || (($_POST['ajax'] ?? '') === '1')
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        if ($isAjax) {
            if (!headers_sent()) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['ok' => false, 'error' => 'session_expired', 'reason' => $reason]);
            exit;
        }
        redirect(repdoc_url('public/login/') . '?msg=' . $reason);
    }
}

if (!function_exists('repdoc_device_enforce_request')) {
    /**
     * Runs from bootstrap on every request. Only acts when a user is
     * logged in. Auth surfaces and the device endpoint itself are exempt
     * — exempt requests also do NOT refresh the idle clock, so an open
     * tab polling in the background can never keep a session alive.
     */
    function repdoc_device_enforce_request(): void
    {
        if (PHP_SAPI === 'cli') return;
        if (session_status() !== PHP_SESSION_ACTIVE) return;
        $user = current_user();
        if ($user === null) return;

        $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '');
        foreach (['/public/login', '/public/verify', '/public/logout', '/public/forgot', '/public/reset', '/public/register', '/public/device', '/Entrepreneur/apply', '/src/setup'] as $exempt) {
            if (str_contains($path, $exempt)) return;
        }

        $userId = (int) $user['id'];
        $now = time();

        // 1) Idle timeout — clock runs from the LAST request, never from login.
        $last = (int) ($_SESSION['repdoc_last_activity'] ?? 0);
        if ($last > 0 && ($now - $last) > REPDOC_IDLE_TIMEOUT) {
            logout_user();
            repdoc_device_expired_response('idle');
        }
        $_SESSION['repdoc_last_activity'] = $now;

        // 2) Device binding — this session is only valid on the bound device.
        $row = repdoc_device_row($userId);
        if ($row === null) {
            // Rollout: nobody has a binding yet, so the first device a
            // live session runs on becomes the bound device (the plan's
            // "first login binds" rule, without a mass logout).
            repdoc_device_bind($userId);
            return;
        }
        if (!repdoc_device_cookie_matches($userId)) {
            logout_user();
            repdoc_device_expired_response('device');
        }
        repdoc_device_touch($userId);
    }
}

// ── Old-device approval popup ────────────────────────────────────

if (!function_exists('repdoc_device_popup_html')) {
    /**
     * Self-contained popup + poller shown to a LOGGED-IN user when a new
     * device is waiting for approval. Echoed by the shared logged-in
     * shells (admin layout, UDC layout, tools dashboard, BDRIS marquee).
     * Returns '' for guests. Styles are rddev- prefixed, Anek Bangla,
     * compact scale, no emoji (inline SVG icons only).
     */
    function repdoc_device_popup_html(): string
    {
        if (!is_logged_in()) return '';
        $endpoint = repdoc_url('public/device/');
        $loginUrl = repdoc_url('public/login/') . '?msg=device';
        $csrf = csrf_token();
        ob_start();
        ?>
<style>
.rddev-overlay{position:fixed;inset:0;z-index:300;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(7,20,40,.52);font-family:'Anek Bangla','Noto Sans Bengali',system-ui,sans-serif}
.rddev-overlay[hidden]{display:none}
.rddev-card{background:#fff;border-radius:18px;box-shadow:0 18px 40px rgba(15,23,42,.25);max-width:360px;width:100%;padding:22px 20px 18px;text-align:center;animation:rddevIn .18s ease}
@keyframes rddevIn{from{opacity:0;transform:scale(.94) translateY(6px)}to{opacity:1;transform:none}}
.rddev-icon{display:inline-flex;align-items:center;justify-content:center;width:52px;height:52px;border-radius:50%;background:#EEF4FF;color:#1E4FE0;margin-bottom:10px}
.rddev-icon svg{width:26px;height:26px}
.rddev-title{margin:0 0 6px;font-size:17px;font-weight:700;color:#12233F}
.rddev-text{margin:0 0 6px;font-size:14px;line-height:1.55;color:#43536B}
.rddev-input{display:block;width:100%;box-sizing:border-box;margin:12px 0 4px;padding:10px 12px;text-align:center;font:700 22px 'Anek Bangla','Noto Sans Bengali',system-ui,sans-serif;letter-spacing:.35em;text-indent:.35em;color:#0B1424;background:#F6F9FF;border:1.5px solid #CFDCF0;border-radius:12px;outline:none}
.rddev-input:focus{border-color:#1E4FE0;background:#fff}
.rddev-input:disabled{opacity:.55}
.rddev-error{margin:8px 0 0;font-size:13.5px;font-weight:600;color:#C62828}
.rddev-meta{margin:0;font-size:12.5px;color:#66758C}
.rddev-actions{display:flex;gap:10px;margin-top:16px}
.rddev-btn{flex:1;min-height:44px;border-radius:12px;border:1px solid #CFDCF0;background:#fff;color:#12233F;font:600 14.5px 'Anek Bangla','Noto Sans Bengali',system-ui,sans-serif;cursor:pointer}
.rddev-btn-primary{background:#1E4FE0;border-color:#1E4FE0;color:#fff}
.rddev-btn:active{transform:scale(.97)}
@media print{.rddev-overlay{display:none!important}}
</style>
<div class="rddev-overlay" id="rddevOverlay" hidden>
    <div class="rddev-card" role="alertdialog" aria-modal="true" aria-labelledby="rddevTitle">
        <span class="rddev-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="11" y1="18" x2="13" y2="18"/></svg></span>
        <h3 class="rddev-title" id="rddevTitle">নতুন ডিভাইসে লগইনের অনুরোধ</h3>
        <p class="rddev-text" id="rddevText">অন্য একটি ডিভাইস থেকে আপনার অ্যাকাউন্টে লগইনের চেষ্টা হচ্ছে। নতুন ডিভাইসের স্ক্রিনে দেখানো কোডটি এখানে বসান:</p>
        <p class="rddev-meta" id="rddevMeta"></p>
        <input class="rddev-input" id="rddevCodeInput" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="কোড বসান" aria-label="অনুমোদনের কোড">
        <p class="rddev-error" id="rddevError" hidden></p>
        <div class="rddev-actions" id="rddevActions">
            <button type="button" class="rddev-btn" id="rddevReject">বাতিল করুন</button>
            <button type="button" class="rddev-btn rddev-btn-primary" id="rddevApprove">অনুমোদন দিন</button>
        </div>
        <p class="rddev-text" id="rddevDone" hidden>অনুমোদন দেওয়া হয়েছে। নতুন ডিভাইসে লগইন সম্পূর্ণ হলে এই ডিভাইস থেকে লগআউট হয়ে যাবেন।</p>
    </div>
</div>
<script>
(function () {
    var overlay = document.getElementById('rddevOverlay');
    if (!overlay || !window.fetch) return;
    var ENDPOINT = <?= json_encode($endpoint) ?>;
    var LOGIN_URL = <?= json_encode($loginUrl) ?>;
    var csrf = <?= json_encode($csrf) ?>;
    var currentId = 0;
    var decided = false;

    function show(req) {
        currentId = req.id;
        var input = document.getElementById('rddevCodeInput');
        input.value = '';
        input.disabled = false;
        document.getElementById('rddevApprove').disabled = false;
        document.getElementById('rddevError').hidden = true;
        var when = '';
        if (req.created_at) {
            var t = new Date(String(req.created_at).replace(' ', 'T'));
            if (!isNaN(t.getTime())) {
                when = t.toLocaleTimeString('bn-BD', { hour: 'numeric', minute: '2-digit' });
            }
        }
        document.getElementById('rddevMeta').textContent =
            (req.label || '') + (when ? ' · ' + when : '');
        overlay.hidden = false;
    }
    function hide() { overlay.hidden = true; }
    function poll() {
        fetch(ENDPOINT + '?action=poll', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.ok) return;
                if (data.kicked) { location.href = LOGIN_URL; return; }
                if (data.pending && !decided) { show(data.pending); }
                else if (!data.pending && !decided) { hide(); }
            })
            .catch(function () { /* next poll retries */ });
    }
    function decide(action) {
        if (!currentId) return;
        var errEl = document.getElementById('rddevError');
        errEl.hidden = true;
        var fd = new FormData();
        fd.set('action', action);
        fd.set('request_id', String(currentId));
        fd.set('csrf_token', csrf);
        if (action === 'approve') {
            fd.set('code', document.getElementById('rddevCodeInput').value);
        }
        fetch(ENDPOINT, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.csrf) csrf = data.csrf;
                if (data && data.ok) {
                    decided = true;
                    if (action === 'approve') {
                        document.getElementById('rddevActions').hidden = true;
                        document.getElementById('rddevText').hidden = true;
                        document.getElementById('rddevCodeInput').hidden = true;
                        document.getElementById('rddevDone').hidden = false;
                    } else {
                        hide();
                    }
                } else if (action === 'approve' && data && data.error) {
                    errEl.textContent = data.error;
                    errEl.hidden = false;
                    if (data.cancelled) {
                        document.getElementById('rddevCodeInput').disabled = true;
                        document.getElementById('rddevApprove').disabled = true;
                    }
                }
            })
            .catch(function () { /* user can tap again */ });
    }
    document.getElementById('rddevApprove').addEventListener('click', function () { decide('approve'); });
    document.getElementById('rddevReject').addEventListener('click', function () { decide('reject'); });
    poll();
    setInterval(poll, 12000);
})();
</script>
        <?php
        return (string) ob_get_clean();
    }
}
