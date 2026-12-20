<?php
declare(strict_types=1);

/**
 * Repdoc — two-factor authentication (Google Authenticator / TOTP).
 *
 * 2FA is OPTIONAL (owner decision 2026-12-10). Three modes on one page:
 *  - SETUP  (logged in, no enrollment): self-service opt-in — QR + the
 *    secret as text to write down privately, confirmed with one code.
 *  - STATUS (logged in, enrolled): shows the enrollment state and a
 *    "2FA বন্ধ করুন" form — turning it off requires a valid current
 *    code and deletes the enrollment.
 *  - VERIFY (guest session with a password-verified pending login on
 *    a NEW device): the authenticator code completes the login and
 *    binds this device; alternatively the user can ask the OLD device
 *    for approval instead — an approval completes the login without
 *    a code. On the bound device no code is ever asked.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
repdoc_security_headers();

$error = '';
$success = '';

$me = current_user();
$mode = '';
$pending = null;
$setupSecret = '';
$boundDevice = null;
$boundHere = true;
$lockedMinutes = 0;
$enrolledAt = '';

$lockMinutesFor = static function (?array $totpRow): int {
    if ($totpRow && (string) ($totpRow['locked_until'] ?? '') !== '') {
        $untilTs = strtotime((string) $totpRow['locked_until']);
        if ($untilTs !== false && $untilTs > time()) {
            return max(1, (int) ceil(($untilTs - time()) / 60));
        }
    }
    return 0;
};

if ($me !== null) {
    $totpRow = repdoc_totp_row((int) $me['id']);
    if ($totpRow !== null && trim((string) ($totpRow['secret'] ?? '')) !== '') {
        $mode = 'status';
        $enrolledAt = (string) ($totpRow['enrolled_at'] ?? '');
        $lockedMinutes = $lockMinutesFor($totpRow);
    } else {
        $mode = 'setup';
        $setupSecret = (string) ($_SESSION['repdoc_totp_setup_secret'] ?? '');
        if ($setupSecret === '') {
            $setupSecret = repdoc_totp_new_secret();
            $_SESSION['repdoc_totp_setup_secret'] = $setupSecret;
        }
    }
} else {
    $pending = repdoc_totp_pending_user();
    if ($pending === null) {
        redirect(repdoc_url('public/login/') . '?msg=expired');
    }
    $mode = 'verify';
    $boundDevice = repdoc_device_row((int) $pending['id']);
    $boundHere = $boundDevice === null || repdoc_device_cookie_matches((int) $pending['id']);
    $lockedMinutes = $lockMinutesFor(repdoc_totp_row((int) $pending['id']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'verify');

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif ($mode === 'setup' && $action === 'confirm') {
        $code = (string) ($_POST['code'] ?? '');
        $matched = repdoc_totp_match_step($setupSecret, $code);
        if ($matched === null) {
            $error = 'কোডটি সঠিক নয় — Authenticator অ্যাপে দেখানো বর্তমান কোডটি দিন।';
        } elseif (repdoc_totp_enroll((int) $me['id'], $setupSecret, $matched)) {
            unset($_SESSION['repdoc_totp_setup_secret']);
            flash_set('success', '2FA চালু হয়েছে। এখন থেকে নতুন ডিভাইস থেকে লগইনের সময় এই অ্যাপের কোড দিয়ে যাচাই করা যাবে।');
            redirect(repdoc_url('public/2fa/'));
        } else {
            $error = 'সেটআপ সংরক্ষণ করা যায়নি — আবার চেষ্টা করুন।';
        }
    } elseif ($mode === 'status' && $action === 'disable') {
        // Turning 2FA off requires a current valid code; the shared
        // verifier applies replay protection and the failure lock.
        $code = (string) ($_POST['code'] ?? '');
        $result = repdoc_totp_verify((int) $me['id'], $code);
        if ($result['status'] === 'ok') {
            if (repdoc_totp_remove((int) $me['id'])) {
                flash_set('success', '2FA বন্ধ করা হয়েছে। চাইলে এই পেজ থেকেই আবার চালু করতে পারবেন।');
                redirect(repdoc_url('public/2fa/'));
            }
            $error = '2FA বন্ধ করা যায়নি — আবার চেষ্টা করুন।';
        } elseif ($result['status'] === 'replay') {
            $error = 'এই কোডটি ইতিমধ্যে ব্যবহার হয়ে গেছে — অ্যাপে নতুন কোড আসা পর্যন্ত অপেক্ষা করুন।';
        } elseif ($result['status'] === 'locked') {
            $lockedMinutes = (int) ($result['minutes'] ?? 30);
            $error = 'অনেকবার ভুল কোড দেওয়া হয়েছে। কোড যাচাই আরও প্রায় ' . $lockedMinutes . ' মিনিট লক আছে।';
        } elseif ($result['status'] === 'invalid') {
            $error = 'কোডটি সঠিক নয়। আরও ' . (int) ($result['remaining'] ?? 0) . ' বার ভুল হলে কোড যাচাই সাময়িকভাবে লক হয়ে যাবে।';
        } else {
            $error = (string) ($result['error'] ?? 'কোড যাচাই করা যাচ্ছে না।');
        }
    } elseif ($mode === 'verify' && $action === 'approval' && !$boundHere) {
        // Alternative to the code: ask the OLD device to approve. An
        // approval completes this login outright (no code afterwards).
        $next = (string) ($_SESSION['repdoc_totp_next'] ?? '');
        $req = repdoc_device_request_create($pending, $next);
        if (!$req['ok']) {
            $error = (string) $req['error'];
        } else {
            repdoc_totp_pending_clear();
            redirect(repdoc_url('public/login/') . '?pending=1');
        }
    } elseif ($mode === 'verify' && $action === 'verify') {
        $code = (string) ($_POST['code'] ?? '');
        $ipLimit = repdoc_rate_limit('totp_verify_ip', repdoc_request_ip(), 20, 900);
        $userLimit = repdoc_rate_limit('totp_verify_user', (string) $pending['id'], 20, 900);
        if (!$ipLimit['ok'] || !$userLimit['ok']) {
            $wait = max(1, (int) max($ipLimit['retry_after'], $userLimit['retry_after']));
            @header('Retry-After: ' . $wait);
            $error = 'অনেকবার কোড যাচাই করা হয়েছে। ' . max(1, (int) ceil($wait / 60)) . ' মিনিট পর আবার চেষ্টা করুন।';
        } else {
            $result = repdoc_totp_verify((int) $pending['id'], $code);
            if ($result['status'] === 'ok') {
                $next = (string) ($_SESSION['repdoc_totp_next'] ?? '');
                repdoc_totp_pending_clear();
                login_user($pending);
                // A correct code on a new device IS the device
                // verification: binding moves here, the old device dies.
                repdoc_device_bind((int) $pending['id']);
                redirect($next !== '' ? $next : repdoc_panel_home());
            } elseif ($result['status'] === 'replay') {
                $error = 'এই কোডটি ইতিমধ্যে ব্যবহার হয়ে গেছে — অ্যাপে নতুন কোড আসা পর্যন্ত অপেক্ষা করুন।';
            } elseif ($result['status'] === 'locked') {
                $lockedMinutes = (int) ($result['minutes'] ?? 30);
                $error = 'অনেকবার ভুল কোড দেওয়া হয়েছে। 2FA আরও প্রায় ' . $lockedMinutes . ' মিনিট লক আছে।';
            } elseif ($result['status'] === 'invalid') {
                $error = 'কোডটি সঠিক নয়। আরও ' . (int) ($result['remaining'] ?? 0) . ' বার ভুল হলে 2FA সাময়িকভাবে লক হয়ে যাবে।';
            } else {
                $error = (string) ($result['error'] ?? 'কোড যাচাই করা যাচ্ছে না।');
            }
        }
    }
}

$flash = flash_get();
if ($flash && $error === '') {
    if (($flash['type'] ?? '') === 'success') {
        $success = (string) $flash['message'];
    } else {
        $error = (string) $flash['message'];
    }
}

$isSetup = $mode === 'setup';
$isStatus = $mode === 'status';
$pageTitle = $isSetup ? '2FA সেটআপ — Repdoc' : 'দুই ধাপ যাচাই — Repdoc';
$heroTitle = $isSetup ? '2FA সেটআপ করুন' : ($isStatus ? 'দুই ধাপ যাচাই (2FA)' : 'দুই ধাপ যাচাই');
$heroSub = $isSetup
    ? 'চাইলে Google Authenticator দিয়ে অ্যাকাউন্টে বাড়তি সুরক্ষা যোগ করুন — সম্পূর্ণ ঐচ্ছিক।'
    : ($isStatus
        ? 'আপনার অ্যাকাউন্টে 2FA চালু আছে।'
        : 'Authenticator অ্যাপে দেখানো ৬ ডিজিটের কোড দিয়ে লগইন সম্পন্ন করুন।');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#F4F7FC">
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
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
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/auth.css?v=2')) ?>">

    <svg class="sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11.2 14.2 15.5 9.9"/></symbol>
            <symbol id="i-back" viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></symbol>
            <symbol id="i-arrow" viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></symbol>
            <symbol id="i-lock" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
            <symbol id="i-mobile" viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="11" y1="18" x2="13" y2="18"/></symbol>
        </defs>
    </svg>

    <?php repdoc_render_tool_header('login', 'লগইন', 0, false); ?>
    <?php repdoc_render_bdris_hero($heroTitle, $heroSub); ?>

    <main class="bdris-auth-shell">
        <div class="bdris-auth-formcol">
            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success" role="status"><?= e($success) ?></div>
            <?php endif; ?>

            <?php if ($isSetup): ?>
            <section class="panel login-card" aria-labelledby="twofaPanelTitle">
                <div class="panel-head">
                    <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-mobile"/></svg></span>
                    <div>
                        <h2 id="twofaPanelTitle">Authenticator সেটআপ</h2>
                        <p>ঐচ্ছিক বাড়তি সুরক্ষা — চালু থাকলে নতুন ডিভাইস থেকে লগইনের সময় কোড দিয়ে যাচাই করা যাবে।</p>
                    </div>
                </div>
                <div class="panel-body">
                    <p style="margin:0 0 6px;font-size:15px;line-height:1.65">
                        ১. ফোনে <strong>Google Authenticator</strong> অ্যাপ খুলুন (না থাকলে Play Store / App Store থেকে ইনস্টল করুন)।<br>
                        ২. অ্যাপে <strong>+</strong> চেপে "QR কোড স্ক্যান করুন" বেছে নিয়ে নিচের কোডটি স্ক্যান করুন:
                    </p>
                    <div style="text-align:center;margin:14px 0 6px">
                        <?php $qrSvg = repdoc_totp_qr_svg(repdoc_totp_uri((string) $me['email'], $setupSecret)); ?>
                        <?php if ($qrSvg !== ''): ?>
                            <div style="display:inline-block;width:196px;max-width:70vw" role="img" aria-label="2FA সেটআপ QR কোড"><?= $qrSvg ?></div>
                        <?php else: ?>
                            <p style="font-size:14px;color:#B42318">QR কোড তৈরি করা যায়নি — নিচের সিক্রেট কীটি অ্যাপে হাতে বসান।</p>
                        <?php endif; ?>
                    </div>
                    <p style="margin:10px 0 4px;font-size:14px;line-height:1.6">
                        স্ক্যান না হলে অ্যাপে "সেটআপ কী লিখুন" বেছে নিয়ে এই কীটি বসান:
                    </p>
                    <p style="margin:0 0 6px;text-align:center;font-size:19px;font-weight:700;letter-spacing:.12em;color:#0B1424;word-break:break-all"><?= e(implode(' ', str_split($setupSecret, 4))) ?></p>
                    <div class="alert alert-error" role="alert" style="margin:12px 0 16px">
                        এই সিক্রেট কীটি <strong>গোপনে লিখে রাখুন</strong> — ফোন বদলালে বা অ্যাপ মুছে গেলে এই কী দিয়েই আবার সেটআপ করা যাবে। কাউকে দেখাবেন না, কোথাও পোস্ট করবেন না।
                    </div>
                    <form method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="confirm">
                        <div class="field">
                            <label for="code">৩. অ্যাপে দেখানো ৬ ডিজিটের কোডটি দিন</label>
                            <input type="text" id="code" name="code" class="otp-input"
                                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                                   autocomplete="one-time-code" placeholder="000000" required autofocus>
                        </div>
                        <button type="submit" class="btn btn-primary login-submit">
                            2FA চালু করুন
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </button>
                    </form>
                    <div class="otp-actions">
                        <a class="otp-back" href="<?= e(repdoc_panel_home()) ?>">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg>
                            প্যানেলে ফিরুন
                        </a>
                    </div>
                </div>
            </section>
            <?php elseif ($isStatus): ?>
            <section class="panel login-card" aria-labelledby="twofaPanelTitle">
                <div class="panel-head">
                    <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-shield"/></svg></span>
                    <div>
                        <h2 id="twofaPanelTitle">2FA চালু আছে</h2>
                        <?php $enrolledTs = $enrolledAt !== '' ? strtotime($enrolledAt) : false; ?>
                        <p>Authenticator অ্যাপ দিয়ে সেটআপ করা হয়েছে<?= $enrolledTs ? ' — ' . e(date('d M Y', $enrolledTs)) : '' ?>।</p>
                    </div>
                </div>
                <div class="panel-body">
                    <p style="margin:0 0 14px;font-size:15px;line-height:1.65">
                        নতুন ডিভাইস থেকে লগইনের সময় Authenticator কোড দিয়ে যাচাই করা যাবে। আপনার বাঁধা ডিভাইসে লগইনে কোড লাগে না।
                    </p>
                    <?php if ($lockedMinutes > 0): ?>
                        <div class="alert alert-error" role="alert" style="margin-bottom:14px">
                            বারবার ভুল কোড দেওয়ায় কোড যাচাই আরও প্রায় <?= (int) $lockedMinutes ?> মিনিট লক আছে। লক খুললে আবার চেষ্টা করুন।
                        </div>
                    <?php endif; ?>
                    <div style="border-top:1px solid #E3EAF4;padding-top:16px">
                        <form method="post" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="disable">
                            <div class="field">
                                <label for="code">2FA বন্ধ করতে বর্তমান ৬ ডিজিটের কোডটি দিন</label>
                                <input type="text" id="code" name="code" class="otp-input"
                                       inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                                       autocomplete="one-time-code" placeholder="000000" required>
                            </div>
                            <button type="submit" class="btn btn-secondary login-submit">
                                2FA বন্ধ করুন
                            </button>
                        </form>
                    </div>
                    <div class="otp-actions">
                        <a class="otp-back" href="<?= e(repdoc_panel_home()) ?>">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg>
                            প্যানেলে ফিরুন
                        </a>
                    </div>
                </div>
            </section>
            <?php else: ?>
            <section class="panel login-card" aria-labelledby="twofaPanelTitle">
                <div class="panel-head">
                    <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-shield"/></svg></span>
                    <div>
                        <h2 id="twofaPanelTitle">Authenticator কোড</h2>
                        <p><strong><?= e((string) $pending['email']) ?></strong> — অ্যাপের কোডটি দিন।</p>
                    </div>
                </div>
                <div class="panel-body">
                    <?php if ($lockedMinutes > 0): ?>
                        <div class="alert alert-error" role="alert" style="margin-bottom:14px">
                            বারবার ভুল কোড দেওয়ায় 2FA আরও প্রায় <?= (int) $lockedMinutes ?> মিনিট লক আছে। লক খুললে আবার চেষ্টা করুন।
                        </div>
                    <?php endif; ?>
                    <form method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="verify">
                        <div class="field">
                            <label for="code">৬ ডিজিটের কোড</label>
                            <input type="text" id="code" name="code" class="otp-input"
                                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                                   autocomplete="one-time-code" placeholder="000000" required autofocus>
                        </div>
                        <button type="submit" class="btn btn-primary login-submit">
                            লগইন করুন
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </button>
                    </form>

                    <?php if (!$boundHere): ?>
                    <div style="border-top:1px solid #E3EAF4;margin-top:18px;padding-top:16px">
                        <p style="margin:0 0 10px;font-size:14.5px;line-height:1.6">
                            এটি নতুন ডিভাইস। কোডের বদলে আপনার বর্তমান ডিভাইস<?php if ($boundDevice && (string) $boundDevice['label'] !== ''): ?> (<?= e((string) $boundDevice['label']) ?>)<?php endif; ?> থেকেও অনুমোদন নিতে পারেন — অনুমোদন সম্পূর্ণ হলে আর কোড লাগবে না।
                        </p>
                        <form method="post" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="approval">
                            <button type="submit" class="btn btn-secondary" style="width:100%">
                                পুরনো ডিভাইসে অনুমোদনের অনুরোধ পাঠান
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>

                    <div class="otp-actions">
                        <a class="otp-back" href="<?= e(repdoc_url('public/login/')) ?>">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg>
                            লগইনে ফিরুন
                        </a>
                        <a class="otp-back" href="<?= e(repdoc_url('public/2fa-reset/')) ?>">
                            Authenticator হারিয়ে ফেলেছেন?
                        </a>
                    </div>
                    <p class="otp-note">কোডটি প্রতি ৩০ সেকেন্ডে বদলায়। একবার ব্যবহার করা কোড আবার চলবে না।</p>
                </div>
            </section>
            <?php endif; ?>

        </div>

        <aside class="login-brandpanel" aria-label="Repdoc পরিচিতি">
            <a class="apply-brand" href="<?= e(repdoc_url('/')) ?>" aria-label="Repdoc — হোমপেজ">
                <img src="<?= e(repdoc_url('src/assets/image/logo.png')) ?>" alt="Repdoc" width="96" height="28">
            </a>

            <div class="login-pitch">
                <span class="kicker"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-lock"/></svg> Account security</span>
                <h1>পাসওয়ার্ডের পর আরও এক ধাপ সুরক্ষা</h1>
                <p>ঐচ্ছিক এই সুরক্ষা চালু থাকলে নতুন ডিভাইস থেকে লগইন Authenticator কোড ছাড়া সম্পূর্ণ হবে না — পাসওয়ার্ড ফাঁস হলেও অ্যাকাউন্ট সুরক্ষিত থাকে।</p>
            </div>

            <p class="login-panel-foot">
                <a href="<?= e(repdoc_url('/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg> সাইটে ফিরুন</a>
            </p>
        </aside>
    </main>

    <?php repdoc_render_bdris_footer(); ?>
    <script src="<?= e(repdoc_url('src/assets/js/auth.js?v=1')) ?>" defer></script>
</body>
</html>
