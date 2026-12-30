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
    } elseif (!repdoc_math_captcha_verify($_POST['captcha_answer'] ?? null)) {
        $error = 'ক্যাপচার উত্তর ভুল হয়েছে — আবার চেষ্টা করুন।';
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
    <meta name="description" content="Repdoc-এ লগইন করুন — একটি অ্যাকাউন্টেই সব ডকুমেন্ট টুল: সিভি, প্রত্যয়ন ও সনদ। UDC উদ্যোক্তা ও অপারেটরদের টুলকিট।">
    <meta name="theme-color" content="#F4F7FC">
    <?php
    $SEO_TITLE = 'লগইন — Repdoc অ্যাকাউন্টে প্রবেশ করুন';
    $SEO_DESC  = 'Repdoc-এ লগইন করুন — একটি অ্যাকাউন্টেই সব ডকুমেন্ট টুল: সিভি, প্রত্যয়ন ও সনদ। UDC উদ্যোক্তা ও অপারেটরদের টুলকিট।';
    $CANON     = repdoc_canonical('public/login/');
    repdoc_seo_head([
        'title'       => $SEO_TITLE,
        'description' => $SEO_DESC,
        'canonical'   => $CANON,
        'type'        => 'website',
        'imageAlt'    => 'Repdoc — শর্তসহ ফ্রি ডকুমেন্ট টেমপ্লেট ও ফরম',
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
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(repdoc_url('public/icon-192.png')) ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= e(repdoc_url('public/icon-512.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/apply.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/login.css?v=7')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/bdris-shell.css?v=10')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=10')) ?>">
        <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=3')) ?>">
</head>
<body class="apply-body login-body bdris-auth auth-v4">
    <div class="notice-marquee" role="status" aria-label="জরুরি বিজ্ঞপ্তি">
        <div class="notice-marquee-track">
            <span>সুখবর: আমাদের সকল সেবা এখন চালু রয়েছে। আমাদের ফিচারসমূহ: ২৩৪+ ফ্রি ডকুমেন্ট টেমপ্লেট • ২৭ ধরনের প্রত্যয়নপত্র • CV মেকার (১৫টি টেমপ্লেট) • ডকুমেন্ট জেনারেটর • BDRIS টুলস (জন্ম নিবন্ধন আবেদন, সংশোধন ও সংরক্ষিত আবেদন) • PDF টুলস • ভোটার তালিকা ও জন্ম নিবন্ধন বই কনভার্টার • টেম্প মেইল • দলিল রেজিস্ট্রি ফি ক্যালকুলেটর • ব্লগ গাইড — সব সেবা আগের মতোই স্বাভাবিকভাবে ব্যবহার করা যাবে। — কর্তৃপক্ষ</span>
            <span aria-hidden="true">সুখবর: আমাদের সকল সেবা এখন চালু রয়েছে। আমাদের ফিচারসমূহ: ২৩৪+ ফ্রি ডকুমেন্ট টেমপ্লেট • ২৭ ধরনের প্রত্যয়নপত্র • CV মেকার (১৫টি টেমপ্লেট) • ডকুমেন্ট জেনারেটর • BDRIS টুলস (জন্ম নিবন্ধন আবেদন, সংশোধন ও সংরক্ষিত আবেদন) • PDF টুলস • ভোটার তালিকা ও জন্ম নিবন্ধন বই কনভার্টার • টেম্প মেইল • দলিল রেজিস্ট্রি ফি ক্যালকুলেটর • ব্লগ গাইড — সব সেবা আগের মতোই স্বাভাবিকভাবে ব্যবহার করা যাবে। — কর্তৃপক্ষ</span>
        </div>
    </div>
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/auth.css?v=3')) ?>">

    <svg class="sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <symbol id="i-check" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></symbol>
            <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11.2 14.2 15.5 9.9"/></symbol>
            <symbol id="i-file" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></symbol>
            <symbol id="i-mobile" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="11" y1="18" x2="13" y2="18"/></symbol>
            <symbol id="i-bolt" viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></symbol>
            <symbol id="i-id" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><circle cx="8.5" cy="10" r="2"/><path d="M5 16.5a3.6 3.6 0 0 1 7 0"/><line x1="14.5" y1="9.5" x2="19" y2="9.5"/><line x1="14.5" y1="13.5" x2="19" y2="13.5"/></symbol>
            <symbol id="i-back" viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></symbol>
            <symbol id="i-login" viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></symbol>
            <symbol id="i-arrow" viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></symbol>
            <symbol id="i-lock" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
        </defs>
    </svg>

    <?php repdoc_render_tool_header('login', 'লগইন', 0, false); ?>
    <?php repdoc_render_bdris_hero('লগইন করুন', 'একটি অ্যাকাউন্টেই সব ডকুমেন্ট টুল — সিভি, প্রত্যয়ন, সনদ ও ফরম।'); ?>

    <main class="bdris-auth-shell">
        <div class="bdris-auth-formcol">
            <div class="alert alert-error" role="alert" id="loginError"<?= $error === '' ? ' style="display:none"' : '' ?>><?= e($error) ?></div>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success" role="status"><?= e($success) ?></div>
            <?php endif; ?>

            <?php if ($next !== ''): ?>
                <div class="alert alert-info">লগইন শেষে আপনাকে আগের পাতায় ফিরিয়ে নেওয়া হবে।</div>
            <?php endif; ?>

            <?php if ($pendingReq): ?>
            <?php $boundDevice = repdoc_device_row((int) $pendingReq['user_id']); ?>
            <section class="panel login-card" aria-labelledby="loginPanelTitle">
                <div class="panel-head">
                    <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-mobile"/></svg></span>
                    <div>
                        <h2 id="loginPanelTitle">অনুমোদনের অপেক্ষায়</h2>
                        <p>এই অ্যাকাউন্টটি অন্য একটি ডিভাইসে লগইন করা আছে।</p>
                    </div>
                </div>
                <div class="panel-body">
                    <p style="margin:0 0 6px;font-size:15px;line-height:1.6">
                        আপনার বর্তমান ডিভাইসে<?php if ($boundDevice && (string) $boundDevice['label'] !== ''): ?> (<?= e((string) $boundDevice['label']) ?>)<?php endif; ?>
                        একটি অনুমোদনের অনুরোধ পাঠানো হয়েছে। সেখানে নিচের কোডটি মিলিয়ে দেখে <strong>অনুমোদন দিন</strong>:
                    </p>
                    <p style="margin:14px 0 6px;text-align:center;font-size:34px;font-weight:800;letter-spacing:.35em;text-indent:.35em;color:#0B1424" id="pendingCode"><?= e(repdoc_bn_digits((string) $pendingReq['code'])) ?></p>
                    <p style="margin:0 0 16px;text-align:center;font-size:13px;color:#66758C" id="pendingStatus">অনুমোদনের জন্য অপেক্ষা করা হচ্ছে… অনুরোধটির মেয়াদ ১০ মিনিট।</p>
                    <form method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="device_cancel">
                        <button type="submit" class="btn btn-secondary" style="width:100%">অনুরোধ বাতিল করুন</button>
                    </form>
                </div>
            </section>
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
                                    statusEl.style.color = '#B42318';
                                    statusEl.style.fontWeight = '600';
                                }
                                setTimeout(function () { location.href = <?= json_encode(repdoc_url('public/login/')) ?>; }, 3500);
                            }
                        })
                        .catch(function () { /* next poll retries */ });
                }
                poll();
                setInterval(poll, 3000);
            })();
            </script>
            <?php else: ?>
            <section class="panel login-card" aria-labelledby="loginPanelTitle">
                <div class="panel-head">
                    <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-lock"/></svg></span>
                    <div>
                        <h2 id="loginPanelTitle">অ্যাকাউন্টে প্রবেশ</h2>
                        <p>ইমেইল ও পাসওয়ার্ড দিয়ে প্রবেশ করুন।</p>
                    </div>
                </div>
                <div class="panel-body">
                    <form method="post" novalidate id="loginForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="next" value="<?= e($next) ?>">

                        <div class="field">
                            <label for="email">ইমেইল</label>
                            <input type="email" id="email" name="email" value="<?= e($email) ?>"
                                   autocomplete="email" required autofocus>
                        </div>

                        <div class="field">
                            <label for="password">পাসওয়ার্ড</label>
                            <input type="password" id="password" name="password"
                                   autocomplete="current-password" required>
                            <a class="login-forgot" href="<?= e(repdoc_url('public/forgot/')) ?>">পাসওয়ার্ড ভুলে গেছেন?</a>
                        </div>

                        <?= repdoc_math_captcha_field() ?>

                        <button type="submit" class="btn btn-primary login-submit">
                            লগইন
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </button>
                    </form>

                    <?php if (repdoc_google_auth_enabled()): ?>
                        <?php $googleLoginUrl = repdoc_url('public/login/google.php') . ($next !== '' ? '?next=' . rawurlencode($next) : ''); ?>
                        <div class="login-oauth-divider" role="separator"><span>অথবা</span></div>
                        <a class="btn-google-login" href="<?= e($googleLoginUrl) ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                            </svg>
                            <span>Google দিয়ে লগইন করুন</span>
                        </a>
                    <?php endif; ?>

                    <div class="login-alt">
                        <span><strong>অ্যাকাউন্ট নেই?</strong> অপারেটর হিসেবে আবেদন করুন।</span>
                        <a href="<?= e(repdoc_url('Entrepreneur/apply/')) ?>">
                            আবেদন করুন
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </a>
                    </div>
                </div>
            </section>
            <?php endif; ?>

        </div>

        <aside class="login-brandpanel" aria-label="Repdoc পরিচিতি">
            <a class="apply-brand" href="<?= e(repdoc_url('/')) ?>" aria-label="Repdoc — হোমপেজ">
                <img src="<?= e(repdoc_url('src/assets/image/logo.png')) ?>" alt="Repdoc" width="96" height="28">
            </a>

            <div class="login-pitch">
                <span class="kicker"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-bolt"/></svg> Operator toolkit</span>
                <h1>কাগজপত্র তৈরি এখন কয়েক মিনিটের কাজ</h1>
                <p>রেডি টেমপ্লেট, প্রত্যয়ন, সনদ আর সিভি — সব এক অ্যাকাউন্টে, যেকোনো ডিভাইস থেকে।</p>
                <ul class="login-points">
                    <li>
                        <span class="num">01</span>
                        <div><strong>প্রত্যয়ন ও সনদ</strong><span class="txt">রেডি টেমপ্লেট থেকে Word ও PDF ডকুমেন্ট।</span></div>
                    </li>
                    <li>
                        <span class="num">02</span>
                        <div><strong>সিভি মেকার</strong><span class="txt">তথ্য দিলেই তৈরি জীবনবৃত্তান্ত।</span></div>
                    </li>
                    <li>
                        <span class="num">03</span>
                        <div><strong>এক অ্যাকাউন্ট</strong><span class="txt">একটি লগইনেই সব টুল ব্যবহার।</span></div>
                    </li>
                </ul>
            </div>

            <p class="login-panel-foot">
                <a href="<?= e(repdoc_url('/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg> সাইটে ফিরুন</a>
                <a href="<?= e(repdoc_url('Entrepreneur/apply/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-id"/></svg> অপারেটর আবেদন</a>
            </p>
        </aside>
    </main>

    <?php repdoc_render_bdris_footer(); ?>
    <div class="login-pop-overlay" id="loginPop" hidden>
        <div class="login-pop" role="alertdialog" aria-modal="true" aria-labelledby="loginPopMsg">
            <span class="login-pop-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="12" y1="7" x2="12" y2="13"/><line x1="12" y1="16.6" x2="12" y2="16.7"/></svg></span>
            <p class="login-pop-msg" id="loginPopMsg"></p>
            <button type="button" class="btn btn-primary login-pop-btn" id="loginPopBtn">ঠিক আছে</button>
        </div>
    </div>
    <style>
    .login-pop-overlay{position:fixed;inset:0;z-index:200;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(7,20,40,.52);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px)}
    .login-pop-overlay[hidden]{display:none}
    .login-pop{background:var(--bg-surface,#fff);border-radius:18px;box-shadow:var(--shadow-lg,0 18px 40px rgba(15,23,42,.25));max-width:340px;width:100%;padding:24px 20px 18px;text-align:center;animation:loginPopIn .18s ease}
    @keyframes loginPopIn{from{opacity:0;transform:scale(.94) translateY(6px)}to{opacity:1;transform:none}}
    .login-pop-icon{display:inline-flex;align-items:center;justify-content:center;width:52px;height:52px;border-radius:50%;background:var(--danger-bg,#FEF5F4);color:var(--danger,#B42318);margin-bottom:12px}
    .login-pop-icon svg{width:26px;height:26px}
    .login-pop-msg{margin:0 0 18px;font-size:15.5px;font-weight:600;line-height:1.55;color:var(--text-primary,#12233F)}
    .login-pop-btn{width:100%}
    </style>
    <script>
    (function () {
        var form = document.getElementById('loginForm');
        if (!form || !window.fetch || !window.FormData) return;
        var btn = form.querySelector('.login-submit');
        var btnHtml = btn ? btn.innerHTML : '';
        var pop = document.getElementById('loginPop');
        var popMsg = document.getElementById('loginPopMsg');
        var popBtn = document.getElementById('loginPopBtn');

        // Errors open a popup over the page — the page itself never
        // scrolls or moves.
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
            var ans = document.getElementById('captcha_answer');
            if (ans) ans.focus();
        }
        if (popBtn) popBtn.addEventListener('click', closePop);
        if (pop) pop.addEventListener('click', function (ev) { if (ev.target === pop) closePop(); });
        document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && pop && !pop.hidden) closePop(); });
        function hideError() { /* server-rendered banner stays as-is */ }
        function refreshCaptcha() {
            // The captcha answer is single-use: every attempt consumes it,
            // so a failed try always needs a fresh image.
            var img = document.getElementById('captcha_img');
            var ans = document.getElementById('captcha_answer');
            if (img) {
                img.style.opacity = '.3';
                img.src = img.src.split('?')[0] + '?r=' + Math.random();
            }
            // No focus here: focusing could scroll the page while the
            // popup is open. closePop() focuses the field on dismissal.
            if (ans) { ans.value = ''; }
        }

        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            if (btn && btn.disabled) return;
            if (btn) { btn.disabled = true; btn.innerHTML = 'অপেক্ষা করুন…'; }
            hideError();
            var fd = new FormData(form);
            fd.set('ajax', '1');
            fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    // CSRF tokens rotate per attempt — keep the form current.
                    if (data.csrf) {
                        var t = form.querySelector('input[name="csrf_token"]');
                        if (t) t.value = data.csrf;
                    }
                    if (data.ok && data.redirect) { location.href = data.redirect; return; }
                    showError(data.error || 'কিছু একটা সমস্যা হয়েছে — আবার চেষ্টা করুন।');
                    refreshCaptcha();
                    if (btn) { btn.disabled = false; btn.innerHTML = btnHtml; }
                })
                .catch(function () {
                    // Network hiccup or non-JSON reply: fall back to the
                    // classic submit so the user is never stuck.
                    form.submit();
                });
        });
    })();
    </script>
    <script src="<?= e(repdoc_url('src/assets/js/auth.js?v=1')) ?>" defer></script>
</body>
</html>
