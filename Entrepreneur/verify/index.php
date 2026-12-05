<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
require_once dirname(__DIR__, 2) . '/src/entrepreneur_account.php';
repdoc_security_headers();

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$row = repdoc_ent_find_token($token, 'verify');
$error = '';
$done = false;

if ($token === '' || $row === null) {
    $error = 'এই ভেরিফিকেশন লিংকটি সঠিক নয়, মেয়াদোত্তীর্ণ, অথবা আগে ব্যবহার করা হয়েছে।';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif (repdoc_ent_verify_email((int) $row['id'], (int) $row['token_id'])) {
        $done = true;
        repdoc_ent_send_waiting($row);
    } else {
        $error = 'ইমেইল যাচাই করা যাচ্ছে না — কিছুক্ষণ পর আবার চেষ্টা করুন।';
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ইমেইল যাচাই — Repdoc</title>
    <meta name="description" content="Repdoc অপারেটর আবেদনের ইমেইল ঠিকানা যাচাই করুন।">
    <meta name="theme-color" content="#F4F7FC">
    <?php
    repdoc_seo_head([
        'title'       => 'ইমেইল যাচাই — Repdoc',
        'description' => 'Repdoc অপারেটর আবেদনের ইমেইল ঠিকানা যাচাই করুন।',
        'canonical'   => repdoc_canonical('Entrepreneur/verify/'),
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
<body class="apply-body login-body bdris-auth auth-v4">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/auth.css?v=2')) ?>">

    <svg class="sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <symbol id="i-check" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></symbol>
            <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11.2 14.2 15.5 9.9"/></symbol>
            <symbol id="i-back" viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></symbol>
            <symbol id="i-arrow" viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></symbol>
            <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></symbol>
        </defs>
    </svg>

    <?php repdoc_render_tool_header('login', 'ইমেইল যাচাই', 0, false); ?>
    <?php repdoc_render_bdris_hero('ইমেইল যাচাই করুন', 'আপনার অপারেটর আবেদনের ইমেইল ঠিকানা নিশ্চিত করুন।'); ?>

    <main class="bdris-auth-shell">
        <div class="bdris-auth-formcol">
            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($done): ?>
                <section class="panel success-panel" aria-labelledby="verifyDoneTitle">
                    <span class="success-mark"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-check"/></svg></span>
                    <h2 id="verifyDoneTitle">ইমেইল যাচাই সম্পন্ন</h2>
                    <p>আপনার ইমেইল ঠিকানা নিশ্চিত হয়েছে। এখন আপনার আবেদন অ্যাডমিনের অনুমোদনের অপেক্ষায় আছে। অনুমোদনের পরে অ্যাকাউন্ট সেটআপের লিংক ইমেইলে পাঠানো হবে।</p>
                    <div class="success-actions">
                        <a class="btn btn-primary" href="<?= e(repdoc_url('/')) ?>">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg>
                            হোমপেজে ফিরুন
                        </a>
                    </div>
                </section>
            <?php elseif ($row === null): ?>
                <section class="panel login-card" aria-labelledby="verifyBadTitle">
                    <div class="panel-head">
                        <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-shield"/></svg></span>
                        <div>
                            <h2 id="verifyBadTitle">লিংকটি কাজ করছে না</h2>
                            <p>লিংকটি মেয়াদোত্তীর্ণ বা আগে ব্যবহার করা হয়েছে।</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <a class="btn btn-primary login-submit" href="<?= e(repdoc_url('Entrepreneur/apply/')) ?>">
                            আবার আবেদন করুন
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </a>
                        <div class="login-alt">
                            <span><strong>আবেদন করেছেন?</strong> সহায়তার জন্য যোগাযোগ করুন।</span>
                            <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <section class="panel login-card" aria-labelledby="verifyPanelTitle">
                    <div class="panel-head">
                        <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-mail"/></svg></span>
                        <div>
                            <h2 id="verifyPanelTitle">ইমেইল যাচাই</h2>
                            <p><?= e((string) $row['email']) ?> ঠিকানাটি যাচাই করুন।</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <form method="post" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="token" value="<?= e($token) ?>">
                            <button type="submit" class="btn btn-primary login-submit">
                                ইমেইল যাচাই করুন
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                            </button>
                        </form>
                        <div class="login-alt">
                            <span><strong>ভুল ইমেইল?</strong> আবেদনটি অ্যাডমিন যাচাই করবেন।</span>
                            <a href="<?= e(repdoc_url('Entrepreneur/apply/')) ?>">আবেদন পেজ</a>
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
                <span class="kicker"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-shield"/></svg> Email verification</span>
                <h1>আপনার আবেদন সুরক্ষিত</h1>
                <p>ইমেইল যাচাইয়ের পরে আপনার আবেদন অ্যাডমিনের কাছে যায়। অনুমোদন হলে অ্যাকাউন্ট সেটআপের লিংক পাবেন।</p>
            </div>
            <p class="login-panel-foot">
                <a href="<?= e(repdoc_url('/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg> সাইটে ফিরুন</a>
                <a href="<?= e(repdoc_url('public/login/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-mail"/></svg> লগইন</a>
            </p>
        </aside>
    </main>

    <?php repdoc_render_bdris_footer(); ?>
    <script src="<?= e(repdoc_url('src/assets/js/auth.js?v=1')) ?>" defer></script>
</body>
</html>
