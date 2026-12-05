<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
require_once dirname(__DIR__, 2) . '/src/mail.php';
repdoc_security_headers();

if (is_logged_in()) {
    redirect(repdoc_panel_home());
}

$error = '';
$email = '';
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif (!repdoc_math_captcha_verify($_POST['captcha_answer'] ?? null)) {
        $error = 'ক্যাপচা যাচাই ব্যর্থ হয়েছে — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'সঠিক ইমেইল ঠিকানা দিন।';
    } else {
        $ipLimit = repdoc_rate_limit('forgot_ip', repdoc_request_ip(), 6, 900);
        $emailLimit = repdoc_rate_limit('forgot_email', mb_strtolower($email, 'UTF-8'), 4, 900);
        if (!$ipLimit['ok'] || !$emailLimit['ok']) {
            $wait = max(1, (int) max($ipLimit['retry_after'], $emailLimit['retry_after']));
            @header('Retry-After: ' . $wait);
            $error = 'অনেকবার অনুরোধ করা হয়েছে। ' . max(1, (int) ceil($wait / 60)) . ' মিনিট পর আবার চেষ্টা করুন।';
        } else {
            $db = repdoc_db();
            if (!$db) {
                $error = 'ডেটাবেসে সংযোগ করা যাচ্ছে না — কিছুক্ষণ পর আবার চেষ্টা করুন।';
            } else {
                $st = $db->prepare('SELECT id, email, fullname FROM users WHERE email = ? LIMIT 1');
                $st->execute([$email]);
                $user = $st->fetch();

                if ($user) {
                    $userId = (int) $user['id'];
                    $token = bin2hex(random_bytes(32));
                    $hash = hash('sha256', $token);
                    $minutes = 60;
                    $now = date('Y-m-d H:i:s');
                    $expires = date('Y-m-d H:i:s', time() + $minutes * 60);

                    try {
                        $db->prepare('DELETE FROM password_resets WHERE user_id = ? OR created_at < ?')
                           ->execute([$userId, date('Y-m-d H:i:s', time() - 7 * 86400)]);
                        $db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at, ip, created_at) VALUES (?, ?, ?, ?, ?)')
                           ->execute([$userId, $hash, $expires, repdoc_request_ip(), $now]);

                        $link = repdoc_canonical('public/reset/?token=' . rawurlencode($token));
                        $html = repdoc_mail_reset_html((string) $user['fullname'], $link, $minutes);
                        $text = repdoc_mail_reset_text((string) $user['fullname'], $link, $minutes);
                        if (!repdoc_send_logged_mail((string) $user['email'], 'Reset your Repdoc password', $html, $text, $userId)) {
                            $db->prepare('DELETE FROM password_resets WHERE token_hash = ?')->execute([$hash]);
                            error_log('Repdoc password reset mail failed for user id ' . $userId);
                        }
                    } catch (Throwable $e) {
                        $error = 'রিসেট লিংক তৈরি করা যাচ্ছে না — কিছুক্ষণ পর আবার চেষ্টা করুন।';
                    }
                }

                if ($error === '') $sent = true;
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
    <title>পাসওয়ার্ড রিসেট — Repdoc</title>
    <meta name="description" content="Repdoc অ্যাকাউন্টের পাসওয়ার্ড ভুলে গেছেন? ইমেইলে রিসেট লিংক নিয়ে নতুন পাসওয়ার্ড সেট করুন।">
    <meta name="theme-color" content="#F4F7FC">
    <?php
    repdoc_seo_head([
        'title'       => 'পাসওয়ার্ড রিসেট — Repdoc',
        'description' => 'Repdoc অ্যাকাউন্টের পাসওয়ার্ড রিসেট করুন।',
        'canonical'   => repdoc_canonical('public/forgot/'),
        'type'        => 'website',
        'noindex'     => true,
    ]);
    ?>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(repdoc_url('public/icon-192.png')) ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= e(repdoc_url('public/icon-512.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/apply.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/login.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/bdris-shell.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=6')) ?>">
        <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=1')) ?>">
</head>
<body class="apply-body login-body bdris-auth auth-v4">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/auth.css?v=2')) ?>">

    <svg class="sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <symbol id="i-check" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></symbol>
            <symbol id="i-back" viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></symbol>
            <symbol id="i-arrow" viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></symbol>
            <symbol id="i-lock" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
            <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></symbol>
        </defs>
    </svg>

    <?php repdoc_render_tool_header('login', 'পাসওয়ার্ড রিসেট', 0, false); ?>
    <?php repdoc_render_bdris_hero('পাসওয়ার্ড ভুলে গেছেন?', 'ইমেইল দিন — আমরা একটি নিরাপদ রিসেট লিংক পাঠাব।'); ?>

    <main class="bdris-auth-shell">
        <div class="bdris-auth-formcol">
            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($sent): ?>
                <section class="panel login-card" aria-labelledby="forgotDoneTitle">
                    <div class="panel-head">
                        <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-check"/></svg></span>
                        <div>
                            <h2 id="forgotDoneTitle">ইমেইল পাঠানো হয়েছে</h2>
                            <p>যদি এই ঠিকানায় একটি অ্যাকাউন্ট থাকে, রিসেট লিংক পাঠানো হয়েছে।</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <p class="login-forgot-note">লিংকটি ৬০ মিনিট পর্যন্ত সক্রিয় থাকবে। ইমেইল না পেলে স্প্যাম ফোল্ডার দেখুন, অথবা আবার অনুরোধ করুন।</p>
                        <a class="btn btn-primary login-submit" href="<?= e(repdoc_url('public/login/')) ?>">
                            লগইনে ফিরুন
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </a>
                    </div>
                </section>
            <?php else: ?>
                <section class="panel login-card" aria-labelledby="forgotPanelTitle">
                    <div class="panel-head">
                        <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-lock"/></svg></span>
                        <div>
                            <h2 id="forgotPanelTitle">পাসওয়ার্ড রিসেট</h2>
                            <p>অ্যাকাউন্টের ইমেইল দিন — রিসেট লিংক পাঠানো হবে।</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <form method="post" novalidate>
                            <?= csrf_field() ?>
                            <div class="field">
                                <label for="email">ইমেইল</label>
                                <input type="email" id="email" name="email" value="<?= e($email) ?>"
                                       autocomplete="email" required autofocus>
                            </div>
                            <?= repdoc_math_captcha_field() ?>
                            <button type="submit" class="btn btn-primary login-submit">
                                রিসেট লিংক পাঠান
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                            </button>
                        </form>

                        <div class="login-alt">
                            <span><strong>পাসওয়ার্ড মনে আছে?</strong> আবার লগইন করুন।</span>
                            <a href="<?= e(repdoc_url('public/login/')) ?>">
                                লগইন
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                            </a>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <p class="apply-foot">Independent tools site — not a government portal.</p>
        </div>

        <aside class="login-brandpanel" aria-label="Repdoc পরিচিতি">
            <a class="apply-brand" href="<?= e(repdoc_url('/')) ?>" aria-label="Repdoc — হোমপেজ">
                <img src="<?= e(repdoc_url('src/assets/image/logo.png')) ?>" alt="Repdoc" width="96" height="28">
            </a>
            <div class="login-pitch">
                <span class="kicker"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-mail"/></svg> Account recovery</span>
                <h1>অ্যাকাউন্টে ফিরে আসুন</h1>
                <p>আপনার কাজ, ব্যালেন্স আর ডকুমেন্ট ইতিহাস — সবকিছু আগের মতোই অপেক্ষা করছে।</p>
            </div>
            <p class="login-panel-foot">
                <a href="<?= e(repdoc_url('/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg> সাইটে ফিরুন</a>
                <a href="<?= e(repdoc_url('public/login/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-lock"/></svg> লগইন</a>
            </p>
        </aside>
    </main>

    <?php repdoc_render_bdris_footer(); ?>
    <script src="<?= e(repdoc_url('src/assets/js/auth.js?v=1')) ?>" defer></script>
</body>
</html>
