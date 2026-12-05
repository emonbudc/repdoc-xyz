<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
require_once dirname(__DIR__, 2) . '/src/entrepreneur_account.php';
repdoc_security_headers();

if (is_logged_in()) {
    redirect(repdoc_panel_home());
}

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$row = repdoc_ent_find_token($token, 'setup');
$error = '';

if ($token === '' || $row === null) {
    $error = 'এই সেটআপ লিংকটি সঠিক নয়, মেয়াদোত্তীর্ণ, অথবা আগে ব্যবহার করা হয়েছে।';
} elseif ((string) ($row['status'] ?? '') !== 'approved') {
    $error = 'এই আবেদনটি এখনো অনুমোদিত হয়নি।';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif (strlen($password) < 6) {
        $error = 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।';
    } elseif ($password !== $confirm) {
        $error = 'দুটি পাসওয়ার্ড মিলছে না।';
    } else {
        $result = repdoc_ent_complete_setup($row, (int) $row['token_id'], $password);
        if ($result['ok']) {
            flash_set('success', 'আপনার অ্যাকাউন্ট প্রস্তুত। নতুন পাসওয়ার্ড দিয়ে লগইন করুন।');
            redirect(repdoc_url('public/login/') . '?msg=setup');
        }
        $error = (string) ($result['error'] ?? 'অ্যাকাউন্ট সেটআপ করা যাচ্ছে না।');
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>অ্যাকাউন্ট সেটআপ — Repdoc</title>
    <meta name="description" content="Repdoc অপারেটর অ্যাকাউন্টের পাসওয়ার্ড সেট করুন।">
    <meta name="theme-color" content="#F4F7FC">
    <?php
    repdoc_seo_head([
        'title'       => 'অ্যাকাউন্ট সেটআপ — Repdoc',
        'description' => 'Repdoc অপারেটর অ্যাকাউন্টের পাসওয়ার্ড সেট করুন।',
        'canonical'   => repdoc_canonical('Entrepreneur/setup/'),
        'type'        => 'website',
        'noindex'     => true,
    ]);
    ?>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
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
<body class="apply-body login-body bdris-auth">
    <svg class="sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <symbol id="i-check" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></symbol>
            <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11.2 14.2 15.5 9.9"/></symbol>
            <symbol id="i-back" viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></symbol>
            <symbol id="i-arrow" viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></symbol>
            <symbol id="i-lock" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
            <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></symbol>
        </defs>
    </svg>

    <?php repdoc_render_tool_header('login', 'অ্যাকাউন্ট সেটআপ', 0, false); ?>
    <?php repdoc_render_bdris_hero('অ্যাকাউন্ট সেটআপ', 'একটি পাসওয়ার্ড দিন — এরপর ইমেইল ও পাসওয়ার্ড দিয়ে লগইন করবেন।'); ?>

    <main class="bdris-auth-shell">
        <div class="bdris-auth-formcol">
            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($row === null || (string) ($row['status'] ?? '') !== 'approved'): ?>
                <section class="panel login-card" aria-labelledby="setupBadTitle">
                    <div class="panel-head">
                        <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-shield"/></svg></span>
                        <div>
                            <h2 id="setupBadTitle">লিংকটি কাজ করছে না</h2>
                            <p>লিংকটি মেয়াদোত্তীর্ণ, আগে ব্যবহার করা হয়েছে, অথবা আবেদনটি এখনো অনুমোদিত হয়নি।</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <a class="btn btn-primary login-submit" href="<?= e(repdoc_url('public/login/')) ?>">
                            লগইনে যান
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </a>
                        <div class="login-alt">
                            <span><strong>সহায়তা দরকার?</strong> যোগাযোগ করুন।</span>
                            <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <section class="panel login-card" aria-labelledby="setupPanelTitle">
                    <div class="panel-head">
                        <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-lock"/></svg></span>
                        <div>
                            <h2 id="setupPanelTitle">পাসওয়ার্ড সেট করুন</h2>
                            <p><?= e((string) $row['email']) ?> অ্যাকাউন্টের জন্য পাসওয়ার্ড তৈরি করুন।</p>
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
                                অ্যাকাউন্ট চালু করুন
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                            </button>
                        </form>
                        <div class="login-alt">
                            <span><strong>পরে করতে চান?</strong> লিংকটি ৭ দিন পর্যন্ত সক্রিয় থাকবে।</span>
                            <a href="<?= e(repdoc_url('public/login/')) ?>">লগইন</a>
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
                <span class="kicker"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-check"/></svg> Account approved</span>
                <h1>আপনার অ্যাকাউন্ট প্রস্তুত</h1>
                <p>পাসওয়ার্ড সেট করার পরে ইমেইল ও পাসওয়ার্ড দিয়ে লগইন করুন। প্রথম লগইনে ইমেইল ভেরিফিকেশন কোড পাঠানো হবে।</p>
            </div>
            <p class="login-panel-foot">
                <a href="<?= e(repdoc_url('/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg> সাইটে ফিরুন</a>
                <a href="<?= e(repdoc_url('public/login/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-lock"/></svg> লগইন</a>
            </p>
        </aside>
    </main>

    <?php repdoc_render_bdris_footer(); ?>
</body>
</html>
