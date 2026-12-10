<?php
declare(strict_types=1);

/**
 * Repdoc — two-factor authentication (Google Authenticator / TOTP).
 *
 * Implements the owner-approved 2FA plan
 * (repdoc-2fa-entrepreneur-plan-2026-12-10.md):
 *
 *  - TOTP for EVERY account at EVERY login (RFC 6238, 30-second step,
 *    6 digits, ±1 step verification window). The secret lives only on
 *    the server (user_totp); at enrollment it is shown once as a QR and
 *    as text the user is told to write down privately (suggestion 3).
 *  - Forced enrollment: an account without TOTP is bounced to the setup
 *    screen by repdoc_totp_enforce_request() and cannot proceed.
 *  - Replay protection: a code from a step <= last_used_step is dead
 *    (suggestion 4); 10 consecutive failures lock the 2FA step for 30
 *    minutes (suggestion 4).
 *  - Login order: password → TOTP → device. On a NEW device the TOTP
 *    code doubles as device verification (success binds the device);
 *    the old-device approval path also satisfies the 2FA step.
 *  - Reset is admin-mediated only: NID + selfie + an emailed code go to
 *    a queue in admin/users.php; approval deletes the TOTP row (forced
 *    re-enrollment), and the submitted documents are deleted after any
 *    decision. Email exists in this system ONLY for that reset code —
 *    the old email-OTP login gate is retired.
 *
 * Loaded by src/bootstrap.php right after src/device_auth.php.
 */

if (!defined('REPDOC_TOTP_LOCK_SECONDS')) {
    // Tests may shorten the lock through the environment.
    $repdocTotpLockEnv = getenv('REPDOC_TOTP_LOCK_SECONDS');
    define('REPDOC_TOTP_LOCK_SECONDS', ($repdocTotpLockEnv !== false && (int) $repdocTotpLockEnv > 0) ? (int) $repdocTotpLockEnv : 1800);
}
if (!defined('REPDOC_TOTP_MAX_FAILURES')) {
    $repdocTotpFailEnv = getenv('REPDOC_TOTP_MAX_FAILURES');
    define('REPDOC_TOTP_MAX_FAILURES', ($repdocTotpFailEnv !== false && (int) $repdocTotpFailEnv > 0) ? (int) $repdocTotpFailEnv : 10);
}
if (!defined('REPDOC_TOTP_PENDING_TTL')) {
    define('REPDOC_TOTP_PENDING_TTL', 900); // 15 minutes, like the old OTP gate
}

// ── Base32 (RFC 4648) ────────────────────────────────────────────

if (!function_exists('repdoc_base32_encode')) {
    /** Base32-encode raw bytes; padding stripped (authenticator style). */
    function repdoc_base32_encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $out = '';
        $bits = 0;
        $value = 0;
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $value = ($value << 8) | ord($data[$i]);
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $out .= $alphabet[($value >> $bits) & 31];
            }
        }
        if ($bits > 0) {
            $out .= $alphabet[($value << (5 - $bits)) & 31];
        }
        return $out;
    }
}

if (!function_exists('repdoc_base32_decode')) {
    /** Decode Base32 (tolerant of case, spaces and padding). */
    function repdoc_base32_decode(string $b32): string
    {
        $b32 = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32) ?? '');
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $map = array_flip(str_split($alphabet));
        $out = '';
        $bits = 0;
        $value = 0;
        $len = strlen($b32);
        for ($i = 0; $i < $len; $i++) {
            $ch = $b32[$i];
            if (!isset($map[$ch])) return '';
            $value = ($value << 5) | $map[$ch];
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $out .= chr(($value >> $bits) & 0xFF);
            }
        }
        return $out;
    }
}

// ── HOTP / TOTP core (RFC 4226 / RFC 6238) ──────────────────────

if (!function_exists('repdoc_hotp')) {
    /** HOTP for a raw-bytes secret and counter; 6 digits by default. */
    function repdoc_hotp(string $secretBytes, int $counter, int $digits = 6): string
    {
        $binCounter = pack('N*', 0, $counter); // 64-bit big-endian counter
        $hash = hash_hmac('sha1', $binCounter, $secretBytes, true);
        $offset = ord($hash[19]) & 0x0F;
        $code = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);
        $mod = $code % (10 ** $digits);
        return str_pad((string) $mod, $digits, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('repdoc_totp_step')) {
    function repdoc_totp_step(?int $timestamp = null): int
    {
        return intdiv($timestamp ?? time(), 30);
    }
}

if (!function_exists('repdoc_totp_code')) {
    /** The current TOTP code for a Base32 secret. */
    function repdoc_totp_code(string $secretB32, ?int $timestamp = null): string
    {
        $bytes = repdoc_base32_decode($secretB32);
        if ($bytes === '') return '';
        return repdoc_hotp($bytes, repdoc_totp_step($timestamp));
    }
}

if (!function_exists('repdoc_totp_match_step')) {
    /**
     * Which step (within the ±1 window) a code belongs to, or null.
     * Accepts Bengali digits too — the site's forms live in Bangla.
     */
    function repdoc_totp_match_step(string $secretB32, string $code, ?int $timestamp = null): ?int
    {
        $code = strtr(trim($code), ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
        $code = preg_replace('/\D+/', '', $code) ?? '';
        if (strlen($code) !== 6) return null;
        $bytes = repdoc_base32_decode($secretB32);
        if ($bytes === '') return null;
        $step = repdoc_totp_step($timestamp);
        foreach ([$step, $step - 1, $step + 1] as $candidate) {
            if ($candidate < 0) continue;
            if (hash_equals(repdoc_hotp($bytes, $candidate), $code)) {
                return $candidate;
            }
        }
        return null;
    }
}

if (!function_exists('repdoc_totp_new_secret')) {
    /** A fresh 160-bit secret, Base32-encoded (Google Authenticator size). */
    function repdoc_totp_new_secret(): string
    {
        return repdoc_base32_encode(random_bytes(20));
    }
}

if (!function_exists('repdoc_totp_uri')) {
    /** otpauth:// URI for the enrollment QR. */
    function repdoc_totp_uri(string $email, string $secretB32): string
    {
        $label = rawurlencode('Repdoc:' . $email);
        return 'otpauth://totp/' . $label
            . '?secret=' . rawurlencode($secretB32)
            . '&issuer=Repdoc&algorithm=SHA1&digits=6&period=30';
    }
}

if (!function_exists('repdoc_totp_qr_svg')) {
    /**
     * Render a QR code as inline SVG, fully locally (the vendored
     * phpqrcode the photo relay uses — the secret never leaves the
     * server). Returns '' when rendering fails.
     */
    function repdoc_totp_qr_svg(string $text): string
    {
        $lib = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR
            . 'bdris-tools' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR
            . 'phpqrcode' . DIRECTORY_SEPARATOR . 'qrlib.php';
        if (!is_file($lib)) return '';
        $old = error_reporting(0);
        try {
            require_once $lib;
            $tmp = tempnam(sys_get_temp_dir(), 'repdoc-qr-');
            if ($tmp === false) return '';
            QRcode::svg($text, $tmp, QR_ECLEVEL_M, 6, 2);
            $svg = is_file($tmp) ? (string) @file_get_contents($tmp) : '';
            @unlink($tmp);
            return $svg;
        } catch (Throwable $e) {
            return '';
        } finally {
            error_reporting($old);
        }
    }
}

// ── Stored enrollment ────────────────────────────────────────────

if (!function_exists('repdoc_totp_row')) {
    function repdoc_totp_row(int $userId): ?array
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0) return null;
        try {
            $st = $db->prepare('SELECT * FROM user_totp WHERE user_id = ? LIMIT 1');
            $st->execute([$userId]);
            $row = $st->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('repdoc_totp_enrolled')) {
    function repdoc_totp_enrolled(int $userId): bool
    {
        $row = repdoc_totp_row($userId);
        return $row !== null && trim((string) ($row['secret'] ?? '')) !== '';
    }
}

if (!function_exists('repdoc_totp_enroll')) {
    /**
     * Store a confirmed secret. $usedStep is the step of the enrollment
     * confirmation code, recorded as already-used so that very code can
     * never be replayed at the first real login.
     */
    function repdoc_totp_enroll(int $userId, string $secretB32, int $usedStep): bool
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0 || $secretB32 === '') return false;
        $now = date('Y-m-d H:i:s');
        try {
            $driver = (string) $db->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'mysql') {
                $db->prepare('INSERT INTO user_totp (user_id, secret, enrolled_at, last_used_step, fail_count, locked_until)
                              VALUES (?, ?, ?, ?, 0, NULL)
                              ON DUPLICATE KEY UPDATE secret = VALUES(secret), enrolled_at = VALUES(enrolled_at),
                                  last_used_step = VALUES(last_used_step), fail_count = 0, locked_until = NULL')
                   ->execute([$userId, $secretB32, $now, $usedStep]);
            } else {
                $db->prepare('INSERT INTO user_totp (user_id, secret, enrolled_at, last_used_step, fail_count, locked_until)
                              VALUES (?, ?, ?, ?, 0, NULL)
                              ON CONFLICT(user_id) DO UPDATE SET secret = excluded.secret, enrolled_at = excluded.enrolled_at,
                                  last_used_step = excluded.last_used_step, fail_count = 0, locked_until = NULL')
                   ->execute([$userId, $secretB32, $now, $usedStep]);
            }
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('repdoc_totp_verify')) {
    /**
     * Verify a login code against the stored enrollment, with replay
     * protection and the failure lock. Returns one of:
     *   ['status'=>'ok']
     *   ['status'=>'invalid'|'replay', 'remaining'=>int]
     *   ['status'=>'locked', 'minutes'=>int]
     *   ['status'=>'error', 'error'=>string]
     */
    function repdoc_totp_verify(int $userId, string $code): array
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0) return ['status' => 'error', 'error' => 'ডেটাবেসে সংযোগ করা যাচ্ছে না।'];
        $row = repdoc_totp_row($userId);
        if ($row === null) return ['status' => 'error', 'error' => 'এই অ্যাকাউন্টে 2FA সেটআপ করা হয়নি।'];

        $now = time();
        $lockedUntil = (string) ($row['locked_until'] ?? '');
        if ($lockedUntil !== '') {
            $untilTs = strtotime($lockedUntil);
            if ($untilTs !== false && $untilTs > $now) {
                return ['status' => 'locked', 'minutes' => max(1, (int) ceil(($untilTs - $now) / 60))];
            }
        }

        $clean = preg_replace('/\D+/', '', strtr(trim($code), ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9'])) ?? '';
        if (strlen($clean) !== 6) {
            return ['status' => 'invalid', 'remaining' => max(0, REPDOC_TOTP_MAX_FAILURES - (int) $row['fail_count'])];
        }

        $matched = repdoc_totp_match_step((string) $row['secret'], $clean, $now);
        $lastUsed = (int) ($row['last_used_step'] ?? 0);

        try {
            if ($matched !== null && $matched > $lastUsed) {
                $db->prepare('UPDATE user_totp SET last_used_step = ?, fail_count = 0, locked_until = NULL WHERE user_id = ?')
                   ->execute([$matched, $userId]);
                return ['status' => 'ok'];
            }

            // Wrong code — or a replayed one (its step is already used).
            $status = $matched !== null ? 'replay' : 'invalid';
            $fails = (int) $row['fail_count'] + 1;
            if ($fails >= REPDOC_TOTP_MAX_FAILURES) {
                $db->prepare('UPDATE user_totp SET fail_count = ?, locked_until = ? WHERE user_id = ?')
                   ->execute([$fails, date('Y-m-d H:i:s', $now + REPDOC_TOTP_LOCK_SECONDS), $userId]);
                return ['status' => 'locked', 'minutes' => max(1, (int) ceil(REPDOC_TOTP_LOCK_SECONDS / 60))];
            }
            $db->prepare('UPDATE user_totp SET fail_count = ? WHERE user_id = ?')
               ->execute([$fails, $userId]);
            return ['status' => $status, 'remaining' => REPDOC_TOTP_MAX_FAILURES - $fails];
        } catch (Throwable $e) {
            return ['status' => 'error', 'error' => 'কোড যাচাই করা যাচ্ছে না — কিছুক্ষণ পর আবার চেষ্টা করুন।'];
        }
    }
}

// ── Login-gate pending state (password verified, TOTP outstanding) ──

if (!function_exists('repdoc_totp_pending_clear')) {
    function repdoc_totp_pending_clear(): void
    {
        unset(
            $_SESSION['repdoc_totp_user_id'],
            $_SESSION['repdoc_totp_next'],
            $_SESSION['repdoc_totp_started']
        );
    }
}

if (!function_exists('repdoc_totp_pending_start')) {
    function repdoc_totp_pending_start(array $user, string $next): void
    {
        $_SESSION['repdoc_totp_user_id'] = (int) $user['id'];
        $_SESSION['repdoc_totp_next'] = $next !== '' ? repdoc_safe_next($next) : '';
        $_SESSION['repdoc_totp_started'] = time();
    }
}

if (!function_exists('repdoc_totp_pending_user')) {
    /** The account whose password passed and whose TOTP is outstanding. */
    function repdoc_totp_pending_user(): ?array
    {
        $userId = (int) ($_SESSION['repdoc_totp_user_id'] ?? 0);
        $started = (int) ($_SESSION['repdoc_totp_started'] ?? 0);
        if ($userId <= 0 || $started <= 0 || $started < time() - REPDOC_TOTP_PENDING_TTL) {
            repdoc_totp_pending_clear();
            return null;
        }
        $db = repdoc_db();
        if (!$db) return null;
        try {
            $st = $db->prepare('SELECT id, email, fullname, role, status FROM users WHERE id = ? LIMIT 1');
            $st->execute([$userId]);
            $user = $st->fetch();
        } catch (Throwable $e) {
            return null;
        }
        if (!$user || $user['status'] !== 'approved') {
            repdoc_totp_pending_clear();
            return null;
        }
        return $user;
    }
}

// ── Forced-enrollment guard ──────────────────────────────────────

if (!function_exists('repdoc_totp_enforce_request')) {
    /**
     * Runs from bootstrap on every request, right after the device
     * guard. A logged-in account without TOTP is sent to the setup
     * screen and can do nothing else until enrollment completes. Auth
     * surfaces and the device/2FA endpoints are exempt.
     */
    function repdoc_totp_enforce_request(): void
    {
        if (PHP_SAPI === 'cli') return;
        if (session_status() !== PHP_SESSION_ACTIVE) return;
        $user = current_user();
        if ($user === null) return;

        $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '');
        foreach (['/public/2fa', '/public/login', '/public/verify', '/public/logout', '/public/forgot', '/public/reset', '/public/register', '/public/device', '/public/captcha', '/Entrepreneur/apply', '/src/setup'] as $exempt) {
            if (str_contains($path, $exempt)) return;
        }

        if (repdoc_totp_enrolled((int) $user['id'])) return;

        $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || isset($_SERVER['HTTP_X_REPDOC_AJAX'])
            || (($_POST['ajax'] ?? '') === '1')
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        if ($isAjax) {
            if (!headers_sent()) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['ok' => false, 'error' => 'totp_enrollment_required']);
            exit;
        }
        redirect(repdoc_url('public/2fa/'));
    }
}

// ── Reset requests (admin-mediated; the only recovery) ──────────

if (!function_exists('repdoc_totp_reset_doc_full_path')) {
    /** Absolute path of a stored reset document, or '' when outside the tree. */
    function repdoc_totp_reset_doc_full_path(string $path): string
    {
        if ($path === '') return '';
        $root = realpath(REPDOC_ROOT . '/love/uploads/2fa-reset');
        if ($root === false) return '';
        $full = realpath(REPDOC_ROOT . '/' . ltrim($path, '/'));
        if ($full === false || !str_starts_with($full, $root . DIRECTORY_SEPARATOR) || !is_file($full)) return '';
        return $full;
    }
}

if (!function_exists('repdoc_totp_reset_delete_docs')) {
    function repdoc_totp_reset_delete_docs(array $req): void
    {
        foreach (['nid_path', 'selfie_path'] as $key) {
            $full = repdoc_totp_reset_doc_full_path((string) ($req[$key] ?? ''));
            if ($full !== '') @unlink($full);
        }
        // Best effort: drop the per-request folder when it is empty.
        $one = repdoc_totp_reset_doc_full_path((string) ($req['nid_path'] ?? ''));
        if ($one !== '') @rmdir(dirname($one));
    }
}

if (!function_exists('repdoc_totp_reset_pending_for_user')) {
    function repdoc_totp_reset_pending_for_user(int $userId): ?array
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0) return null;
        try {
            $st = $db->prepare("SELECT * FROM twofa_reset_requests WHERE user_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1");
            $st->execute([$userId]);
            $row = $st->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('repdoc_totp_reset_pending_all')) {
    /** Every pending reset request, with the account's name/email. */
    function repdoc_totp_reset_pending_all(): array
    {
        $db = repdoc_db();
        if (!$db) return [];
        try {
            return $db->query("SELECT r.*, u.fullname, u.email FROM twofa_reset_requests r
                               JOIN users u ON u.id = r.user_id
                               WHERE r.status = 'pending' ORDER BY r.id ASC")->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('repdoc_totp_reset_decide')) {
    /**
     * The admin's three decisions on a reset request:
     *  - approve: the TOTP enrollment is deleted → forced re-enrollment
     *    at the next login.
     *  - reject:  the request is closed; 2FA stays as it was.
     *  - lock:    the account is closed via the existing users status
     *    mechanism (status = 'rejected') until the admin re-approves it.
     * The submitted NID/selfie are deleted after ANY decision.
     * Returns ['ok'=>bool, 'message'=>string].
     */
    function repdoc_totp_reset_decide(int $requestId, string $decision): array
    {
        $db = repdoc_db();
        if (!$db || $requestId <= 0 || !in_array($decision, ['approve', 'reject', 'lock'], true)) {
            return ['ok' => false, 'message' => 'আবেদনটি পাওয়া যায়নি।'];
        }
        try {
            $st = $db->prepare("SELECT * FROM twofa_reset_requests WHERE id = ? AND status = 'pending' LIMIT 1");
            $st->execute([$requestId]);
            $req = $st->fetch();
            if (!$req) return ['ok' => false, 'message' => 'আবেদনটি আর অপেক্ষমাণ নেই।'];
            $userId = (int) $req['user_id'];
            $now = date('Y-m-d H:i:s');

            if ($decision === 'approve') {
                $db->prepare('DELETE FROM user_totp WHERE user_id = ?')->execute([$userId]);
                $db->prepare("UPDATE twofa_reset_requests SET status = 'approved', decided_at = ? WHERE id = ?")->execute([$now, $requestId]);
                $message = '2FA রিসেট অনুমোদিত হয়েছে — পরের লগইনে নতুন করে সেটআপ করতে হবে।';
            } elseif ($decision === 'lock') {
                $db->prepare("UPDATE users SET status = 'rejected' WHERE id = ?")->execute([$userId]);
                $db->prepare("UPDATE twofa_reset_requests SET status = 'locked', decided_at = ? WHERE id = ?")->execute([$now, $requestId]);
                $message = 'অ্যাকাউন্টটি লক করা হয়েছে।';
            } else {
                $db->prepare("UPDATE twofa_reset_requests SET status = 'rejected', decided_at = ? WHERE id = ?")->execute([$now, $requestId]);
                $message = 'রিসেট আবেদনটি বাতিল করা হয়েছে।';
            }
            repdoc_totp_reset_delete_docs($req);
            return ['ok' => true, 'message' => $message];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'সিদ্ধান্ত কার্যকর করা যায়নি — আবার চেষ্টা করুন।'];
        }
    }
}
