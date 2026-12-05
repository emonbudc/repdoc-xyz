<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
require_once dirname(__DIR__, 2) . '/src/login_otp.php';
repdoc_security_headers();

if (is_logged_in()) {
    redirect(repdoc_panel_home());
}

$pending = repdoc_otp_pending_user();
if (!$pending) {
    redirect(repdoc_url('public/login/') . '?msg=expired');
}

$error = '';
$success = '';
$masked = repdoc_otp_mask_email((string) $pending['email']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'verify');

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif ($action === 'resend') {
        $resend = repdoc_otp_resend($pending);
        if ($resend['ok']) {
            $success = 'নতুন ভেরিফিকেশন কোড পাঠানো হয়েছে।';
        } else {
            $error = (string) $resend['error'];
        }
    } else {
        $code = preg_replace('/\D+/', '', (string) ($_POST['code'] ?? ''));
        if (!repdoc_math_captcha_verify($_POST['captcha_answer'] ?? null)) {
            $error = 'ক্যাপচা যাচাই ব্যর্থ হয়েছে — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
        } elseif (strlen($code) !== 6) {
            $error = '৬ ডিজিটের কোডটি দিন।';
        } else {
            $ipLimit = repdoc_rate_limit('login_otp_verify_ip', repdoc_request_ip(), 20, 900);
            $userLimit = repdoc_rate_limit('login_otp_verify_user', (string) $pending['id'], 20, 900);
            if (!$ipLimit['ok'] || !$userLimit['ok']) {
                $wait = max(1, (int) max($ipLimit['retry_after'], $userLimit['retry_after']));
                @header('Retry-After: ' . $wait);
                $error = 'অনেকবার কোড যাচাই করা হয়েছে। ' . max(1, (int) ceil($wait / 60)) . ' মিনিট পর আবার চেষ্টা করুন।';
            } else {
                $result = repdoc_otp_verify((int) $pending['id'], $code);
                if ($result['status'] === 'ok') {
                    $next = (string) ($_SESSION['repdoc_otp_next'] ?? '');
                    repdoc_otp_mark_verified((int) $pending['id']);
                    repdoc_otp_clear_pending();
                    login_user($pending);
                    redirect($next !== '' ? $next : repdoc_panel_home());
                } elseif ($result['status'] === 'invalid') {
                    $error = 'কোডটি সঠিক নয়। আরও ' . (int) ($result['remaining'] ?? 0) . ' বার চেষ্টা করতে পারবেন।';
                } elseif ($result['status'] === 'locked') {
                    $error = 'অনেকবার ভুল কোড দেওয়া হয়েছে। নতুন কোড পাঠান।';
                } elseif ($result['status'] === 'expired') {
                    $error = 'কোডের মেয়াদ শেষ হয়েছে। নতুন কোড পাঠান।';
                } else {
                    $error = (string) ($result['error'] ?? 'কোড যাচাই করা যাচ্ছে না।');
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>লগইন ভেরিফিকেশন — Repdoc</title>
    <meta name="description" content="Repdoc অ্যাকাউন্টে লগইন করার জন্য ইমেইলে পাঠানো ৬ ডিজিটের কোড যাচাই করুন।">
    <meta name="theme-color" content="#F4F7FC">
    <?php
    $SEO_TITLE = 'লগইন ভেরিফিকেশন — Repdoc';
    $SEO_DESC  = 'Repdoc অ্যাকাউন্টে লগইন করার জন্য ইমেইলে পাঠানো ৬ ডিজিটের কোড যাচাই করুন।';
    $CANON     = repdoc_canonical('public/verify/');
    repdoc_seo_head([
        'title'       => $SEO_TITLE,
        'description' => $SEO_DESC,
        'canonical'   => $CANON,
        'type'        => 'website',
        'imageAlt'    => 'Repdoc — লগইন ভেরিফিকেশন',
        'locale'      => 'bn_BD',
    ]);
    ?>
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/apply.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/login.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/bdris-shell.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=2')) ?>">
</head>
<body class="apply-body login-body bdris-auth auth-v4">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/auth.css?v=2')) ?>">

    <svg class="sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11.2 14.2 15.5 9.9"/></symbol>
            <symbol id="i-back" viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></symbol>
            <symbol id="i-arrow" viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></symbol>
            <symbol id="i-lock" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
            <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></symbol>
        </defs>
    </svg>

    <?php repdoc_render_tool_header('login', 'লগইন', 0, false); ?>
    <?php repdoc_render_bdris_hero('লগইন ভেরিফিকেশন', 'আপনার ইমেইলে পাঠানো ৬ ডিজিটের কোড দিয়ে লগইন সম্পন্ন করুন।'); ?>

    <main class="bdris-auth-shell">
        <div class="bdris-auth-formcol">
            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success" role="status"><?= e($success) ?></div>
            <?php endif; ?>

            <section class="panel login-card" aria-labelledby="verifyPanelTitle">
                <div class="panel-head">
                    <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-shield"/></svg></span>
                    <div>
                        <h2 id="verifyPanelTitle">ইমেইল কোড যাচাই</h2>
                        <p><strong><?= e($masked) ?></strong> ঠিকানায় পাঠানো কোডটি দিন।</p>
                    </div>
                </div>
                <div class="panel-body">
                    <form method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="verify">

                        <div class="field">
                            <label for="code">৬ ডিজিটের কোড</label>
                            <input type="text" id="code" name="code" class="otp-input"
                                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                                   autocomplete="one-time-code" placeholder="000000" required autofocus>
                        </div>

                        <?= repdoc_math_captcha_field() ?>

                        <button type="submit" class="btn btn-primary login-submit">
                            যাচাই করুন
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </button>
                    </form>

                    <div class="otp-actions">
                        <form method="post" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="resend">
                            <button type="submit" class="otp-resend" formnovalidate>
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-mail"/></svg>
                                নতুন কোড পাঠান
                            </button>
                        </form>
                        <a class="otp-back" href="<?= e(repdoc_url('public/login/')) ?>">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg>
                            লগইনে ফিরুন
                        </a>
                    </div>

                    <p class="otp-note">কোডটি ১০ মিনিট পর্যন্ত সক্রিয় থাকে। পরের ২৪ ঘণ্টা লগইনে কোড লাগবে না।</p>
                </div>
            </section>

            <p class="apply-foot">Independent tools site — not a government portal.</p>
        </div>

        <aside class="login-brandpanel" aria-label="Repdoc পরিচিতি">
            <a class="apply-brand" href="<?= e(repdoc_url('/')) ?>" aria-label="Repdoc — হোমপেজ">
                <img src="<?= e(repdoc_url('src/assets/image/logo.png')) ?>" alt="Repdoc" width="96" height="28">
            </a>

            <div class="login-pitch">
                <span class="kicker"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-lock"/></svg> Account security</span>
                <h1>প্রতিবার লগইনেই এক ধাপ বেশি নিরাপত্তা</h1>
                <p>পাসওয়ার্ডের পাশাপাশি ইমেইলে পাঠানো এককালীন কোড — আপনার অ্যাকাউন্ট সুরক্ষিত রাখতে।</p>
            </div>

            <p class="login-panel-foot">
                <a href="<?= e(repdoc_url('/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg> সাইটে ফিরুন</a>
            </p>
        </aside>
    </main>
    <script src="<?= e(repdoc_url('src/assets/js/auth.js?v=1')) ?>" defer></script>
</body>
</html>
