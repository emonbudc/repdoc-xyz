<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
repdoc_security_headers();

if (is_logged_in()) {
    redirect(repdoc_panel_home());
}

if (!function_exists('repdoc_reset_mask_email')) {
    function repdoc_reset_mask_email(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) return $email;
        [$local, $domain] = $parts;
        $keep = mb_substr($local, 0, 2);
        return $keep . str_repeat('•', max(2, mb_strlen($local) - 2)) . '@' . $domain;
    }
}

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$done = false;
$row = null;

if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    $error = 'রিসেট লিংকটি সঠিক নয়।';
} else {
    $db = repdoc_db();
    if (!$db) {
        $error = 'ডেটাবেসে সংযোগ করা যাচ্ছে না — কিছুক্ষণ পর আবার চেষ্টা করুন।';
    } else {
        try {
            $st = $db->prepare('SELECT pr.id, pr.user_id, pr.expires_at, u.email, u.fullname
                                FROM password_resets pr
                                JOIN users u ON u.id = pr.user_id
                                WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at >= ?
                                LIMIT 1');
            $st->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);
            $row = $st->fetch() ?: null;
        } catch (Throwable $e) {
            $error = 'রিসেট লিংক যাচাই করা যাচ্ছে না — কিছুক্ষণ পর আবার চেষ্টা করুন।';
        }

        if ($row === null && $error === '') {
            $error = 'রিসেট লিংকটি মেয়াদোত্তীর্ণ বা আগে ব্যবহার করা হয়েছে।';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $row !== null) {
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif (strlen($password) < 6) {
        $error = 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।';
    } elseif ($password !== $confirm) {
        $error = 'দুটি পাসওয়ার্ড মিলছে না।';
    } else {
        try {
            $now = date('Y-m-d H:i:s');
            $db->prepare('UPDATE users SET password = ? WHERE id = ?')
               ->execute([password_hash($password, PASSWORD_DEFAULT), (int) $row['user_id']]);
            $db->prepare('UPDATE password_resets SET used_at = ? WHERE id = ?')
               ->execute([$now, (int) $row['id']]);
            $db->prepare('DELETE FROM password_resets WHERE user_id = ? AND id <> ?')
               ->execute([(int) $row['user_id'], (int) $row['id']]);
            flash_set('success', 'পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে। নতুন পাসওয়ার্ড দিয়ে লগইন করুন।');
            redirect(repdoc_url('public/login/') . '?msg=reset');
        } catch (Throwable $e) {
            $error = 'পাসওয়ার্ড পরিবর্তন করা যাচ্ছে না — কিছুক্ষণ পর আবার চেষ্টা করুন।';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>নতুন পাসওয়ার্ড — Repdoc</title>
    <meta name="description" content="Repdoc অ্যাকাউন্টের নতুন পাসওয়ার্ড সেট করুন।">
    <meta name="theme-color" content="#F4F7FC">
    <?php
    repdoc_seo_head([
        'title'       => 'নতুন পাসওয়ার্ড — Repdoc',
        'description' => 'Repdoc অ্যাকাউন্টের নতুন পাসওয়ার্ড সেট করুন।',
        'canonical'   => repdoc_canonical('public/reset/'),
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
            <symbol id="i-back" viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></symbol>
            <symbol id="i-arrow" viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></symbol>
            <symbol id="i-lock" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
            <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11.2 14.2 15.5 9.9"/></symbol>
        </defs>
    </svg>

    <?php repdoc_render_tool_header('login', 'নতুন পাসওয়ার্ড', 0, false); ?>
    <?php repdoc_render_bdris_hero('নতুন পাসওয়ার্ড সেট করুন', 'একটি শক্ত পাসওয়ার্ড দিন — অন্তত ৬ অক্ষর।'); ?>

    <main class="bdris-auth-shell">
        <div class="bdris-auth-formcol">
            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($row === null): ?>
                <section class="panel login-card" aria-labelledby="resetBadTitle">
                    <div class="panel-head">
                        <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-shield"/></svg></span>
                        <div>
                            <h2 id="resetBadTitle">লিংকটি কাজ করছে না</h2>
                            <p>লিংকটি মেয়াদোত্তীর্ণ বা আগে ব্যবহার করা হয়েছে।</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <a class="btn btn-primary login-submit" href="<?= e(repdoc_url('public/forgot/')) ?>">
                            নতুন রিসেট লিংক নিন
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </a>
                        <div class="login-alt">
                            <span><strong>পাসওয়ার্ড মনে আছে?</strong> আবার লগইন করুন।</span>
                            <a href="<?= e(repdoc_url('public/login/')) ?>">
                                লগইন
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                            </a>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <section class="panel login-card" aria-labelledby="resetPanelTitle">
                    <div class="panel-head">
                        <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-lock"/></svg></span>
                        <div>
                            <h2 id="resetPanelTitle">নতুন পাসওয়ার্ড</h2>
                            <p><?= e(repdoc_reset_mask_email((string) $row['email'])) ?> অ্যাকাউন্টের জন্য পাসওয়ার্ড সেট করুন।</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <form method="post" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="token" value="<?= e($token) ?>">
                            <div class="field">
                                <label for="password">নতুন পাসওয়ার্ড</label>
                                <input type="password" id="password" name="password"
                                       autocomplete="new-password" minlength="6" required autofocus>
                            </div>
                            <div class="field">
                                <label for="confirm_password">পাসওয়ার্ড আবার লিখুন</label>
                                <input type="password" id="confirm_password" name="confirm_password"
                                       autocomplete="new-password" minlength="6" required>
                            </div>
                            <button type="submit" class="btn btn-primary login-submit">
                                পাসওয়ার্ড পরিবর্তন করুন
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                            </button>
                        </form>
                        <div class="login-alt">
                            <span><strong>মনে পড়েছে?</strong> পরিবর্তন না করে লগইন করুন।</span>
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
                <span class="kicker"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-shield"/></svg> Secure reset</span>
                <h1>আপনার অ্যাকাউন্ট সুরক্ষিত</h1>
                <p>রিসেট লিংক একবারই ব্যবহার করা যায় এবং ৬০ মিনিট পর স্বয়ংক্রিয়ভাবে নিষ্ক্রিয় হয়ে যায়।</p>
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
