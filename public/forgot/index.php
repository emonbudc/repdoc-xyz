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
    <meta name="theme-color" content="#f2f6fc">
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
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <script>(function(){try{var l=localStorage.getItem('repdoc_lang');if(l==='en'){document.documentElement.lang='en';document.documentElement.dataset.lang='en';}}catch(e){}})();</script>
    <link rel="stylesheet" href="/src/assets/v4/css/tokens-v4.css?v=42">
    <link rel="stylesheet" href="/src/assets/v4/css/repdoc-v4.css?v=42">
</head>
<body>
    <div class="rd-wrap" style="max-width:760px;">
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
                <a href="<?= e(repdoc_url('public/login/')) ?>" class="rd-btn rd-btn--glass rd-btn--sm">লগইন</a>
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
                <b>পাসওয়ার্ড রিসেট</b>
                <span>৬০ মিনিট মেয়াদি নিরাপদ ইমেইল লিংক</span>
            </div>
            <div class="rd-topbar__tools">
                <div class="rd-lang" role="group" aria-label="Language switcher">
                    <button type="button" class="is-active" data-set-lang="bn" aria-pressed="true">বাং</button>
                    <button type="button" data-set-lang="en" aria-pressed="false">EN</button>
                </div>
                <a href="<?= e(repdoc_url('public/login/')) ?>" class="rd-btn rd-btn--glass rd-btn--sm">লগইন</a>
            </div>
        </div>

        <main class="rd-glass rd-pad" style="max-width:480px;margin:24px auto;text-align:center;">
            <img src="/src/assets/v4/images/recovery-mail.jpg" alt="নিরাপদ পাসওয়ার্ড রিসেট ইমেইল" width="96" height="96" style="width:96px;height:96px;border-radius:24px;object-fit:cover;margin:0 auto 16px;border:1px solid var(--rd-glass-border);box-shadow:var(--rd-elev-1);">

            <?php if ($error !== ''): ?>
                <div class="rd-notice rd-notice--err" role="alert" style="margin-bottom:14px;text-align:left;"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($sent): ?>
                <h1 style="font-size:1.45rem;font-weight:800;margin-bottom:6px;">ইমেইল পাঠানো হয়েছে</h1>
                <p style="font-size:14px;color:var(--rd-body);margin-bottom:16px;">যদি এই ঠিকানায় একটি অ্যাকাউন্ট থাকে, রিসেট লিংক পাঠানো হয়েছে। লিংকটি ৬০ মিনিট সক্রিয় থাকবে।</p>
                <div class="rd-notice rd-notice--info" style="text-align:left;margin-bottom:16px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                    <span>ইনবক্সে না পেলে অনুগ্রহ করে <b>Spam / Junk</b> ফোল্ডার দেখুন।</span>
                </div>
                <a class="rd-btn rd-btn--primary rd-btn--block" href="<?= e(repdoc_url('public/login/')) ?>" style="min-height:48px;">লগইনে ফিরুন →</a>
            <?php else: ?>
                <h1 style="font-size:1.5rem;font-weight:800;margin-bottom:6px;">পাসওয়ার্ড ভুলে গেছেন?</h1>
                <p style="font-size:14px;color:var(--rd-muted);margin-bottom:20px;">নিবন্ধিত ইমেইল দিন — আমরা নিরাপদ রিসেট লিংক পাঠাব।</p>
                <form method="post" novalidate style="display:grid;gap:14px;text-align:left;">
                    <?= csrf_field() ?>
                    <div class="rd-field">
                        <label for="email" class="rd-label">নিবন্ধিত ইমেইল ঠিকানা</label>
                        <div class="rd-input-wrap">
                            <svg class="rd-ic-left" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                            <input type="email" id="email" name="email" class="rd-input rd-input--ic" value="<?= e($email) ?>" placeholder="operator@example.com" autocomplete="email" required>
                        </div>
                    </div>
                    <button type="submit" class="rd-btn rd-btn--primary rd-btn--block" style="min-height:48px;">রিসেট লিংক পাঠান →</button>
                </form>
            <?php endif; ?>

            <div class="rd-notice rd-notice--warn" style="margin-top:18px;text-align:left;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4M12 17h.01"/><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>
                <span>Repdoc কখনো PIN বা OTP চায় না। <span style="white-space:nowrap;">সহায়তা: <span class="rd-mono">01336710020</span></span></span>
            </div>

            <p style="margin-top:16px;font-size:13.5px;">
                <a href="<?= e(repdoc_url('public/login/')) ?>" style="color:var(--rd-primary-dark);font-weight:700;">← লগইন পেজে ফিরে যান</a>
            </p>
        </main>
    </div>

    <nav class="rd-bottomnav" aria-label="কুইক নেভিগেশন ডক">
        <a href="<?= e(repdoc_url('/')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg><span>হোম</span></a>
        <a href="<?= e(repdoc_url('public/login/')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span>লগইন</span></a>
        <a href="<?= e(repdoc_url('Entrepreneur/apply/')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg><span>আবেদন</span></a>
        <a href="<?= e(repdoc_url('public/forgot/')) ?>" class="active" aria-current="page"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="7.5" cy="15.5" r="4.5"/><path d="M11 12l9-9M17 6l3 3"/></svg><span>রিসেট</span></a>
        <a href="https://wa.me/8801336710020" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg><span>সহায়তা</span></a>
    </nav>
    <script src="/src/assets/v4/js/ui-polish.js?v=42" defer></script>
    <script src="/src/assets/v4/js/i18n-v4.js?v=42" defer></script>
</body>
</html>
