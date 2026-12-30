<?php
declare(strict_types=1);

/**
 * Repdoc — universal login.
 *
 * The single sign-in page for every tool on the site. Tools redirect here with
 * `?next=<project-relative path>` so the user lands back where they were.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
require_once dirname(__DIR__, 2) . '/src/login_otp.php';
require_once dirname(__DIR__, 2) . '/src/google_auth.php';
repdoc_security_headers();

$next = (string) ($_GET['next'] ?? $_POST['next'] ?? '');

// Already signed in → back where they were heading, else their panel.
if (is_logged_in()) {
    redirect($next !== '' ? repdoc_safe_next($next) : repdoc_panel_home());
}

$error = '';
$success = '';
$email = '';
$msg   = (string) ($_GET['msg'] ?? '');

if ($msg === 'logged_out') {
    $error = 'আপনি সফলভাবে লগআউট হয়েছেন।';
} elseif ($msg === 'idle') {
    $error = 'নিষ্ক্রিয়তার কারণে লগআউট হয়েছে।';
} elseif ($msg === 'device') {
    $error = 'এই অ্যাকাউন্টটি অন্য ডিভাইসে লগইন করা হয়েছে — আবার লগইন করুন।';
} elseif ($msg === 'pending') {
    $error = 'আপনার অ্যাকাউন্ট এখনো অনুমোদিত নয়, অথবা অ্যাক্সেস বন্ধ করা হয়েছে।';
} elseif ($msg === 'expired') {
    $error = 'সেশন মেয়াদোত্তীর্ণ — আবার লগইন করুন।';
} elseif ($msg === 'reset') {
    $success = 'পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে। নতুন পাসওয়ার্ড দিয়ে লগইন করুন।';
} elseif ($msg === 'setup') {
    $success = 'আপনার অ্যাকাউন্ট প্রস্তুত। নতুন পাসওয়ার্ড দিয়ে লগইন করুন।';
} elseif ($msg === 'google_denied') {
    $error = 'Google লগইন বাতিল করা হয়েছে।';
} elseif ($msg === 'google_invalid') {
    $error = 'Google লগইন যাচাই করা যায়নি — আবার চেষ্টা করুন।';
} elseif ($msg === 'google_unregistered') {
    $error = 'এই Google ইমেইলে কোনো অনুমোদিত Repdoc অ্যাকাউন্ট পাওয়া যায়নি। প্রথমে অপারেটর হিসেবে আবেদন করুন।';
} elseif ($msg === 'google_pending') {
    $error = 'আপনার অ্যাকাউন্ট এখনো অ্যাডমিনের অনুমোদনের অপেক্ষায় আছে, অথবা বন্ধ করা হয়েছে।';
} elseif ($msg === 'google_mismatch') {
    $error = 'এই ইমেইলটি অন্য একটি Google অ্যাকাউন্টের সাথে যুক্ত। অনুগ্রহ করে সঠিক অ্যাকাউন্ট বা পাসওয়ার্ড দিয়ে লগইন করুন।';
} elseif ($msg === 'google_disabled') {
    $error = 'Google লগইন এখনো কনফিগার করা হয়নি।';
} elseif ($msg === 'google_error') {
    $error = 'Google এর সাথে সংযোগ করা যায়নি — কিছুক্ষণ পর আবার চেষ্টা করুন।';
}

// New-device approval wait: after a correct password on an unbound
// device, the browser holds a pending cookie and lands here with
// ?pending=1 — show the waiting screen (with the matching code) instead
// of the form until the old device decides.
$pendingReq = null;
if (($_GET['pending'] ?? '') === '1') {
    $pendingReq = repdoc_device_request_by_cookie();
    if ($pendingReq === null || (string) $pendingReq['status'] === 'rejected'
        || ((string) $pendingReq['status'] === 'pending' && strtotime((string) $pendingReq['expires_at']) < time())) {
        repdoc_device_set_cookie(REPDOC_DEVICE_PENDING_COOKIE, '', time() - 3600);
        redirect(repdoc_url('public/login/'));
    }
}

// AJAX login: the page's script posts with ajax=1 and expects JSON back,
// so a wrong captcha or password shows inline instead of reloading the
// page. Without the flag the classic POST/redirect flow is untouched.
$isAjax = ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['ajax'] ?? '') === '1'));
$ajaxJson = static function (array $payload): void {
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'device_cancel') {
    // The waiting device gives up: kill its approval request.
    if (csrf_verify($_POST['csrf_token'] ?? null)) {
        repdoc_device_request_cancel_own();
    }
    redirect(repdoc_url('public/login/'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif ($email === '' || $password === '') {
        $error = 'ইমেইল ও পাসওয়ার্ড দুটোই দিতে হবে।';
    } else {
        $ipLimit = repdoc_rate_limit('login_ip', repdoc_request_ip(), 10, 900);
        $emailLimit = repdoc_rate_limit('login_email', mb_strtolower($email, 'UTF-8'), 50, 900);
        if (!$ipLimit['ok'] || !$emailLimit['ok']) {
            $wait = max(1, (int) max($ipLimit['retry_after'], $emailLimit['retry_after']));
            @header('Retry-After: ' . $wait);
            $error = 'অনেকবার লগইন চেষ্টা করা হয়েছে। ' . max(1, (int) ceil($wait / 60)) . ' মিনিট পর আবার চেষ্টা করুন।';
        } else {
            $db = repdoc_db();
            if (!$db) {
                $error = 'ডেটাবেস পাওয়া যায়নি — একবার /src/setup.php চালান।';
            } else {
                $st = $db->prepare('SELECT * FROM users WHERE email = ?');
                $st->execute([$email]);
                $user = $st->fetch();

                if ($user && password_verify($password, (string) $user['password'])) {
                    if ($user['status'] !== 'approved') {
                        $error = $user['status'] === 'pending'
                            ? 'আপনার অ্যাকাউন্ট এখনো অ্যাডমিনের অনুমোদনের অপেক্ষায় আছে।'
                            : 'আপনার অ্যাকাউন্টটি বন্ধ করা হয়েছে (rejected)।';
                    } else {
                        $uid = (int) $user['id'];
                        $deviceRow = repdoc_device_row($uid);
                        $boundHere = $deviceRow !== null && repdoc_device_cookie_matches($uid);
                        if ($deviceRow !== null && !$boundHere) {
                            // NEW device: no session here yet. If the
                            // account opted into 2FA (src/totp.php), the
                            // 2FA page offers the authenticator code as
                            // an alternative — a valid code completes
                            // the login and binds this device — alongside
                            // the old-device approval. Without an
                            // enrollment it is the approval flow only.
                            if (repdoc_totp_enrolled($uid)) {
                                repdoc_totp_pending_start($user, $next);
                                $dest = repdoc_url('public/2fa/');
                                if ($isAjax) {
                                    $ajaxJson(['ok' => true, 'redirect' => $dest]);
                                }
                                redirect($dest);
                            }
                            $req = repdoc_device_request_create($user, $next);
                            if (!$req['ok']) {
                                $error = (string) $req['error'];
                            } else {
                                $dest = repdoc_url('public/login/') . '?pending=1';
                                if ($isAjax) {
                                    $ajaxJson(['ok' => true, 'redirect' => $dest]);
                                }
                                redirect($dest);
                            }
                        } else {
                            // Bound device (or no binding yet): the
                            // password is enough — 2FA is optional and
                            // is never asked here. Bind this device.
                            login_user($user);
                            repdoc_device_bind($uid);
                            $dest = $next !== '' ? repdoc_safe_next($next) : repdoc_panel_home();
                            if ($isAjax) {
                                $ajaxJson(['ok' => true, 'redirect' => $dest]);
                            }
                            redirect($dest);
                        }
                    }
                } else {
                    usleep(250000);
                    $error = 'ইমেইল বা পাসওয়ার্ড ভুল।';
                }
            }
        }
    }
}

if ($isAjax) {
    $ajaxJson([
        'ok'    => false,
        'error' => $error !== '' ? $error : 'কিছু একটা সমস্যা হয়েছে — আবার চেষ্টা করুন।',
        'csrf'  => csrf_token(),
    ]);
}

$flash = flash_get();
if ($flash && $error === '') {
    if (($flash['type'] ?? '') === 'success') {
        $success = (string) $flash['message'];
    } else {
        $error = (string) $flash['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>লগইন — Repdoc অ্যাকাউন্টে প্রবেশ করুন</title>
    <meta name="description" content="Repdoc-এ লগইন করুন — একটি অ্যাকাউন্টেই ওয়েব অ্যাপ, এক্সটেনশন, Android অ্যাপ ও AI অ্যাসিস্ট্যান্ট।">
    <meta name="theme-color" content="#f2f6fc">
    <?php
    $SEO_TITLE = 'লগইন — Repdoc অ্যাকাউন্টে প্রবেশ করুন';
    $SEO_DESC  = 'Repdoc-এ লগইন করুন — একটি অ্যাকাউন্টেই ওয়েব অ্যাপ, এক্সটেনশন, Android অ্যাপ ও AI অ্যাসিস্ট্যান্ট।';
    $CANON     = repdoc_canonical('public/login/');
    repdoc_seo_head([
        'title'       => $SEO_TITLE,
        'description' => $SEO_DESC,
        'canonical'   => $CANON,
        'type'        => 'website',
        'imageAlt'    => 'Repdoc — নির্ভুল ফর্ম পূরণ ও AI অটোমেশন',
        'locale'      => 'bn_BD',
        'noindex'     => true,
    ]);
    repdoc_jsonld([
        '@type'       => 'WebPage',
        '@id'         => $CANON . '#page',
        'name'        => $SEO_TITLE,
        'url'         => $CANON,
        'description' => $SEO_DESC,
        'inLanguage'  => 'bn',
        'isPartOf'    => ['@id' => repdoc_canonical() . '#website'],
    ]);
    ?>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <script>(function(){try{var l=localStorage.getItem('repdoc_lang');if(l==='en'){document.documentElement.lang='en';document.documentElement.dataset.lang='en';}}catch(e){}})();</script>
    <link rel="stylesheet" href="/src/assets/v4/css/tokens-v4.css?v=42">
    <link rel="stylesheet" href="/src/assets/v4/css/repdoc-v4.css?v=42">
</head>
<body>
    <div class="rd-wrap" style="max-width:1080px;">
        <header class="rd-mhead">
            <a href="<?= e(repdoc_url('/')) ?>" class="rd-brand-mini">
                <img src="/public/icon-192.webp" alt="Repdoc লোগো" width="30" height="30">
                <span>Repdoc <small style="color:var(--rd-primary);font-weight:700">v4.0</small></span>
            </a>
            <div style="display:flex;gap:6px;align-items:center;">
                <div class="rd-lang" role="group" aria-label="Language switcher">
                    <button type="button" class="is-active" data-set-lang="bn" aria-pressed="true">বাং</button>
                    <button type="button" data-set-lang="en" aria-pressed="false">EN</button>
                </div>
                <a href="<?= e(repdoc_url('/')) ?>" class="rd-btn rd-btn--glass rd-btn--sm">হোম</a>
                <a href="<?= e(repdoc_url('Entrepreneur/apply/')) ?>" class="rd-btn rd-btn--primary rd-btn--sm rd-mhead__hide-xs">আবেদন</a>
            </div>
        </header>

        <div class="rd-topbar">
            <div class="rd-topbar__left">
                <span class="rd-dot" aria-hidden="true"></span>
                <a href="<?= e(repdoc_url('/')) ?>" class="rd-brand-mini">
                    <img src="/public/icon-192.webp" alt="Repdoc" width="30" height="30">
                    <span>Repdoc</span>
                </a>
            </div>
            <div class="rd-topbar__center">
                <b>নিরাপদ অপারেটর লগইন</b>
                <span>একক ডিভাইস সুরক্ষা · ঐচ্ছিক 2FA · নো PIN/OTP</span>
            </div>
            <div class="rd-topbar__tools">
                <div class="rd-lang" role="group" aria-label="Language switcher">
                    <button type="button" class="is-active" data-set-lang="bn" aria-pressed="true">বাং</button>
                    <button type="button" data-set-lang="en" aria-pressed="false">EN</button>
                </div>
                <a href="<?= e(repdoc_url('/')) ?>" class="rd-btn rd-btn--glass rd-btn--sm">হোমপেজ</a>
                <a href="<?= e(repdoc_url('Entrepreneur/apply/')) ?>" class="rd-btn rd-btn--primary rd-btn--sm">আবেদন</a>
            </div>
        </div>

        <main class="rd-glass rd-auth-box">
            <aside class="rd-auth-side" aria-label="Repdoc পরিচিতি">
                <img class="bg" src="/src/assets/v4/images/auth-shield.jpg" alt="" aria-hidden="true">
                <div>
                    <span class="rd-pill-badge" style="background:rgba(255,255,255,0.18);color:#fff;border-color:rgba(255,255,255,0.32);">Repdoc v4.0</span>
                    <h2>একক লগইনে সব ৪টি মাধ্যম</h2>
                    <p>ওয়েব অ্যাপ, ব্রাউজার এক্সটেনশন, Android অ্যাপ ও AI অ্যাসিস্ট্যান্ট — একই অনুমোদিত অ্যাকাউন্ট থেকে পরিচালনা করুন।</p>
                </div>
                <div style="display:grid;gap:10px;">
                    <div class="rd-perk">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2l7 4v6c0 5-3.5 9.5-7 10-3.5-.5-7-5-7-10V6l7-4z"/></svg>
                        <span>একক ডিভাইস লগইন ও অটো-লগআউট</span>
                    </div>
                    <div class="rd-perk">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 6L9 17l-5-5"/></svg>
                        <span>ঐচ্ছিক দ্বি-স্তর যাচাই (2FA)</span>
                    </div>
                    <div class="rd-perk">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        <span>২৪ ঘণ্টায় ড্রাফট তথ্য অটো-ডিলিট</span>
                    </div>
                </div>
            </aside>

            <section class="rd-auth-form" aria-labelledby="loginPanelTitle">
                <div class="rd-notice rd-notice--err" role="alert" id="loginError" style="margin-bottom:14px;<?= $error === '' ? 'display:none' : '' ?>"><?= e($error) ?></div>

                <?php if ($success !== ''): ?>
                    <div class="rd-notice rd-notice--ok" role="status" style="margin-bottom:14px;"><?= e($success) ?></div>
                <?php endif; ?>

                <?php if ($next !== ''): ?>
                    <div class="rd-notice rd-notice--info" style="margin-bottom:14px;">লগইন শেষে আপনাকে আগের পাতায় ফিরিয়ে নেওয়া হবে।</div>
                <?php endif; ?>

                <?php if ($pendingReq): ?>
                    <?php $boundDevice = repdoc_device_row((int) $pendingReq['user_id']); ?>
                    <h1 id="loginPanelTitle" style="font-size:1.45rem;font-weight:800;margin-bottom:6px;">অনুমোদনের অপেক্ষায়</h1>
                    <p style="font-size:13.5px;color:var(--rd-body);margin-bottom:12px;">
                        আপনার বর্তমান ডিভাইসে<?php if ($boundDevice && (string) $boundDevice['label'] !== ''): ?> (<?= e((string) $boundDevice['label']) ?>)<?php endif; ?>
                        নিচের কোডটি মিলিয়ে <strong>অনুমোদন দিন</strong>:
                    </p>
                    <p style="margin:16px 0 8px;text-align:center;font-size:34px;font-weight:800;letter-spacing:.35em;text-indent:.35em;color:#0f172a" id="pendingCode"><?= e(repdoc_bn_digits((string) $pendingReq['code'])) ?></p>
                    <p style="margin:0 0 18px;text-align:center;font-size:13px;color:var(--rd-muted)" id="pendingStatus">অনুমোদনের জন্য অপেক্ষা করা হচ্ছে… মেয়াদ ১০ মিনিট।</p>
                    <form method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="device_cancel">
                        <button type="submit" class="rd-btn rd-btn--glass rd-btn--block">অনুরোধ বাতিল করুন</button>
                    </form>
                    <script>
                    (function () {
                        var statusEl = document.getElementById('pendingStatus');
                        var url = <?= json_encode(repdoc_url('public/device/')) ?> + '?action=status';
                        var done = false;
                        function poll() {
                            if (done) return;
                            fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                                .then(function (r) { return r.json(); })
                                .then(function (data) {
                                    if (!data) return;
                                    if (data.state === 'approved' && data.redirect) {
                                        done = true;
                                        location.href = data.redirect;
                                        return;
                                    }
                                    if (data.state === 'rejected' || data.state === 'expired' || data.state === 'none' || data.state === 'error') {
                                        done = true;
                                        if (statusEl) {
                                            statusEl.textContent = data.error || 'অনুরোধটি শেষ হয়ে গেছে — আবার লগইন করুন।';
                                            statusEl.style.color = '#b42318';
                                            statusEl.style.fontWeight = '700';
                                        }
                                        setTimeout(function () { location.href = <?= json_encode(repdoc_url('public/login/')) ?>; }, 3500);
                                    }
                                })
                                .catch(function () {});
                        }
                        poll();
                        setInterval(poll, 3000);
                    })();
                    </script>
                <?php else: ?>
                    <h1 id="loginPanelTitle" style="font-size:1.55rem;font-weight:800;margin-bottom:4px;">অ্যাকাউন্টে লগইন করুন</h1>
                    <p style="font-size:13.5px;color:var(--rd-muted);margin-bottom:18px;">অনুমোদিত ইমেইল ও পাসওয়ার্ড দিয়ে প্রবেশ করুন।</p>

                    <form method="post" novalidate id="loginForm" style="display:grid;gap:14px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="next" value="<?= e($next) ?>">

                        <div class="rd-field">
                            <label for="email" class="rd-label">ইমেইল ঠিকানা</label>
                            <div class="rd-input-wrap">
                                <svg class="rd-ic-left" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                                <input type="email" id="email" name="email" class="rd-input rd-input--ic" value="<?= e($email) ?>" autocomplete="email" required>
                            </div>
                        </div>

                        <div class="rd-field">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <label for="password" class="rd-label">পাসওয়ার্ড</label>
                                <a href="<?= e(repdoc_url('public/forgot/')) ?>" style="font-size:12.5px;font-weight:700;color:var(--rd-primary-dark);">পাসওয়ার্ড ভুলে গেছেন?</a>
                            </div>
                            <div class="rd-input-wrap">
                                <svg class="rd-ic-left" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                                <input type="password" id="password" name="password" class="rd-input rd-input--ic rd-input--pw" autocomplete="current-password" required>
                                <button type="button" class="rd-pw-btn" id="togglePw" aria-label="পাসওয়ার্ড দেখুন বা লুকান">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="rd-btn rd-btn--primary rd-btn--block login-submit" style="min-height:48px;">লগইন করুন →</button>
                    </form>

                    <?php if (repdoc_google_auth_enabled()): ?>
                        <?php $googleLoginUrl = repdoc_url('public/login/google.php') . ($next !== '' ? '?next=' . rawurlencode($next) : ''); ?>
                        <div class="rd-divider" role="separator">অথবা</div>
                        <a class="rd-btn rd-btn--glass rd-btn--block" style="min-height:46px;" href="<?= e($googleLoginUrl) ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                            </svg>
                            <span>Google দিয়ে লগইন করুন</span>
                        </a>
                        <p style="text-align:center;font-size:12px;color:var(--rd-muted);margin-top:7px;">Google কেবল পূর্বে অনুমোদিত অ্যাকাউন্টের জন্য।</p>
                    <?php endif; ?>

                    <div class="rd-notice rd-notice--warn" style="margin-top:16px;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4M12 17h.01"/><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>
                        <span>Repdoc কখনো PIN বা OTP চায় না। সহায়তা: <span class="rd-mono">01336710020</span></span>
                    </div>

                    <p style="text-align:center;margin-top:16px;font-size:13.5px;color:var(--rd-muted);">
                        নতুন অপারেটর? <a href="<?= e(repdoc_url('Entrepreneur/apply/')) ?>" style="color:var(--rd-primary-dark);font-weight:700;">ইমেইলে আবেদন করুন →</a>
                    </p>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <nav class="rd-bottomnav" aria-label="কুইক নেভিগেশন ডক">
        <a href="<?= e(repdoc_url('/')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg><span>হোম</span></a>
        <a href="<?= e(repdoc_url('public/login/')) ?>" class="active" aria-current="page"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span>লগইন</span></a>
        <a href="<?= e(repdoc_url('Entrepreneur/apply/')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg><span>আবেদন</span></a>
        <a href="<?= e(repdoc_url('public/forgot/')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="7.5" cy="15.5" r="4.5"/><path d="M11 12l9-9M17 6l3 3"/></svg><span>রিসেট</span></a>
        <a href="https://wa.me/8801336710020" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg><span>সহায়তা</span></a>
    </nav>

    <div class="login-pop-overlay" id="loginPop" hidden>
        <div class="login-pop" role="alertdialog" aria-modal="true" aria-labelledby="loginPopMsg">
            <span class="login-pop-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="12" y1="7" x2="12" y2="13"/><line x1="12" y1="16.6" x2="12" y2="16.7"/></svg></span>
            <p class="login-pop-msg" id="loginPopMsg"></p>
            <button type="button" class="rd-btn rd-btn--primary rd-btn--block" id="loginPopBtn">ঠিক আছে</button>
        </div>
    </div>
    <style>
    .login-pop-overlay{position:fixed;inset:0;z-index:200;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(7,20,40,.46);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px)}
    .login-pop{background:#fff;border-radius:22px;border:1px solid rgba(10,102,255,.16);box-shadow:0 24px 48px rgba(15,23,42,.24);max-width:340px;width:100%;padding:24px 20px 18px;text-align:center}
    .login-pop-icon{display:inline-flex;align-items:center;justify-content:center;width:52px;height:52px;border-radius:16px;background:#fef2f2;color:#b42318;margin-bottom:12px}
    .login-pop-icon svg{width:26px;height:26px}
    .login-pop-msg{margin:0 0 18px;font-size:15px;font-weight:700;line-height:1.55;color:#0f172a}
    </style>
    <script>
    (function () {
        var pw = document.getElementById('password');
        var tgl = document.getElementById('togglePw');
        if (pw && tgl) tgl.addEventListener('click', function () { pw.type = pw.type === 'password' ? 'text' : 'password'; });

        var form = document.getElementById('loginForm');
        if (!form || !window.fetch || !window.FormData) return;
        var btn = form.querySelector('.login-submit');
        var btnHtml = btn ? btn.innerHTML : '';
        var pop = document.getElementById('loginPop');
        var popMsg = document.getElementById('loginPopMsg');
        var popBtn = document.getElementById('loginPopBtn');
        function showError(msg) {
            if (!pop || !popMsg) return;
            popMsg.textContent = msg;
            pop.hidden = false;
            document.body.style.overflow = 'hidden';
            if (popBtn) popBtn.focus();
        }
        function closePop() {
            if (!pop) return;
            pop.hidden = true;
            document.body.style.overflow = '';
        }
        if (popBtn) popBtn.addEventListener('click', closePop);
        if (pop) pop.addEventListener('click', function (ev) { if (ev.target === pop) closePop(); });
        document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && pop && !pop.hidden) closePop(); });

        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            if (btn && btn.disabled) return;
            if (btn) { btn.disabled = true; btn.innerHTML = 'অপেক্ষা করুন…'; }
            var fd = new FormData(form);
            fd.set('ajax', '1');
            fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.csrf) {
                        var t = form.querySelector('input[name="csrf_token"]');
                        if (t) t.value = data.csrf;
                    }
                    if (data.ok && data.redirect) { location.href = data.redirect; return; }
                    showError(data.error || 'কিছু একটা সমস্যা হয়েছে — আবার চেষ্টা করুন।');
                    if (btn) { btn.disabled = false; btn.innerHTML = btnHtml; }
                })
                .catch(function () { form.submit(); });
        });
    })();
    </script>
    <script src="/src/assets/v4/js/ui-polish.js?v=42" defer></script>
    <script src="/src/assets/v4/js/i18n-v4.js?v=42" defer></script>
</body>
</html>
