<?php
declare(strict_types=1);

/**
 * Repdoc — Android app download page (ফ্রি সরাসরি APK ডাউনলোড).
 *
 * Public, indexable page. The APK beside this file (app/repdoc.apk) is the
 * WebView wrapper build produced by the GitHub Actions "Build Android APK"
 * workflow from android/ in this repo. To publish a new version: rebuild,
 * replace repdoc.apk, and bump $APP_VERSION below.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/catalog.php';

$APP_VERSION = '1.1.0';
$APP_MIN_ANDROID = '7.0';
$apkFile = __DIR__ . '/repdoc.apk';
$apkSizeMb = is_file($apkFile) ? filesize($apkFile) / 1048576 : 0;
$bn = static fn(string $s): string => strtr($s, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
$apkSizeBn = $bn(number_format($apkSizeMb, 1));
$inApp = str_contains((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 'RepdocAndroid');

$SEO_TITLE = 'Repdoc Android অ্যাপ ডাউনলোড — ফ্রি APK | Repdoc';
$SEO_DESC  = 'Repdoc-এর অফিসিয়াল Android অ্যাপ ফ্রি ডাউনলোড করুন। সব টুল, টেমপ্লেট ডাউনলোড, Pdf Tools ও প্রিন্ট — এখন মোবাইল অ্যাপে। Android ' . $APP_MIN_ANDROID . ' বা তার উপরে চলবে।';

$CANON     = repdoc_canonical('app/');
$HOME      = repdoc_url('/');
$LOGIN_URL = repdoc_url('public/login/');
$APPLY_URL = repdoc_url('Entrepreneur/apply/');
$APK_URL   = repdoc_url('app/repdoc.apk');
$currentUser = current_user();
$dashUrl     = $currentUser !== null ? repdoc_panel_home() : $LOGIN_URL;
$userBalance = $currentUser !== null ? (int) user_balance((int) $currentUser['id']) : 0;

?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($SEO_TITLE) ?></title>
    <meta name="description" content="<?= e($SEO_DESC) ?>">
    <meta name="theme-color" content="#F4F7FC">
    <?php
    repdoc_seo_head([
        'title'       => $SEO_TITLE,
        'description' => $SEO_DESC,
        'canonical'   => $CANON,
        'type'        => 'website',
        'imageAlt'    => 'Repdoc Android অ্যাপ ডাউনলোড',
        'locale'      => 'bn_BD',
    ]);
    repdoc_jsonld([
        '@type'           => 'SoftwareApplication',
        '@id'             => $CANON . '#app',
        'name'            => 'Repdoc',
        'url'             => $CANON,
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Android ' . $APP_MIN_ANDROID . '+',
        'softwareVersion' => $APP_VERSION,
        'fileSize'        => $apkSizeMb > 0 ? round($apkSizeMb, 1) . ' MB' : null,
        'downloadUrl'     => repdoc_canonical('app/repdoc.apk'),
        'offers'          => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'BDT'],
        'inLanguage'      => 'bn',
    ]);
    repdoc_jsonld([
        '@type'           => 'BreadcrumbList',
        '@id'             => $CANON . '#breadcrumb',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => repdoc_canonical()],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Android App', 'item' => $CANON],
        ],
    ]);
    ?>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/app.css?v=1')) ?>">
    <style>
        .appdl { max-width: 880px; margin: 0 auto; padding: 8px 20px 64px; }
        .appdl-card { display: flex; gap: 20px; align-items: center; background: var(--surface, #fff); border: 1px solid var(--border, #E2E8F0); border-radius: 20px; padding: 24px; box-shadow: 0 10px 30px rgba(11, 20, 36, .06); flex-wrap: wrap; }
        .appdl-icon { width: 96px; height: 96px; border-radius: 22px; flex: 0 0 auto; }
        .appdl-meta { flex: 1 1 260px; min-width: 240px; }
        .appdl-meta h2 { margin: 0 0 6px; font-size: 1.5rem; }
        .appdl-chips { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
        .appdl-chip { font-size: .82rem; font-weight: 600; background: var(--surface-muted, #EEF2F7); border: 1px solid var(--border, #E2E8F0); border-radius: 999px; padding: 4px 12px; }
        .appdl-btn { display: inline-flex; align-items: center; gap: 10px; background: #0E9F6E; color: #fff; font-weight: 700; font-size: 1.05rem; padding: 14px 28px; border-radius: 14px; text-decoration: none; box-shadow: 0 8px 20px rgba(14, 159, 110, .35); }
        .appdl-btn:hover { background: #0B8457; color: #fff; }
        .appdl-btn:focus-visible { outline: 3px solid #0E9F6E; outline-offset: 3px; }
        .appdl-inapp { background: #E7F8F0; border: 1px solid #0E9F6E; color: #065F46; border-radius: 14px; padding: 14px 18px; font-weight: 600; margin: 0 0 18px; }
        .appdl h3 { margin: 36px 0 14px; font-size: 1.2rem; }
        .appdl-steps { counter-reset: step; list-style: none; margin: 0; padding: 0; display: grid; gap: 12px; }
        .appdl-steps li { display: flex; gap: 14px; align-items: flex-start; background: var(--surface, #fff); border: 1px solid var(--border, #E2E8F0); border-radius: 14px; padding: 14px 16px; }
        .appdl-steps .no { counter-increment: step; flex: 0 0 auto; width: 30px; height: 30px; border-radius: 50%; background: #0B1424; color: #fff; font-weight: 700; display: flex; align-items: center; justify-content: center; }
        .appdl-steps .no::before { content: counter(step); }
        .appdl-feats { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 12px; }
        .appdl-feats li { background: var(--surface, #fff); border: 1px solid var(--border, #E2E8F0); border-radius: 14px; padding: 14px 16px; }
        .appdl-feats strong { display: block; margin-bottom: 4px; }
        .appdl-note { background: #FFF7E6; border: 1px solid #F2C94C; border-radius: 14px; padding: 14px 18px; margin-top: 28px; }
        .appdl-note strong { display: block; margin-bottom: 4px; }
        @media (max-width: 560px) { .appdl-card { justify-content: center; text-align: center; } .appdl-chips { justify-content: center; } .appdl-dl { width: 100%; text-align: center; } }
    </style>
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/public-theme.css?v=2')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=1')) ?>">
</head>

<body class="catalog-page app-page">
    <?php
    repdoc_catalog_sprite();
    repdoc_catalog_header([
        'home'      => $HOME,
        'login'     => $LOGIN_URL,
        'apply'     => $APPLY_URL,
        'dashboard' => $dashUrl,
        'user'      => $currentUser,
        'balance'   => $userBalance,
        'active'    => '',
    ]);
    ?>

    <section class="cat-hero" aria-labelledby="appHeroTitle">
        <div class="container cat-hero-inner">
            <div class="cat-hero-copy">
                <p class="reg-kicker cat-kicker"><span class="reg-no" aria-hidden="true">Android</span>অফিসিয়াল মোবাইল অ্যাপ</p>
                <h1 class="reg-title cat-title" id="appHeroTitle">Repdoc এখন Android অ্যাপে</h1>
                <span class="reg-rule cat-rule" aria-hidden="true"></span>
                <p class="cat-lead">
                    সব টুল, টেমপ্লেট ডাউনলোড, Pdf Tools আর প্রিন্ট — ওয়েবসাইটের সবকিছুই এখন
                    মোবাইল অ্যাপে, আরও দ্রুত আর সহজে। সম্পূর্ণ ফ্রি।
                </p>
            </div>
        </div>
    </section>

    <main class="container">
        <div class="appdl">
            <?php if ($inApp): ?>
                <p class="appdl-inapp">আপনি ইতিমধ্যে Repdoc অ্যাপের ভেতরেই আছেন — এই পেজটা ওয়েব থেকে খুললে সেখানে ডাউনলোড বাটন দেখাবে।</p>
            <?php endif; ?>

            <div class="appdl-card">
                <img class="appdl-icon" src="<?= e(repdoc_url('app/icon.png')) ?>" alt="Repdoc অ্যাপ আইকন" width="96" height="96">
                <div class="appdl-meta">
                    <h2>Repdoc</h2>
                    <p style="margin:0">ডকুমেন্ট টেমপ্লেট ও অপারেটর টুলকিট — কম্পিউটার দোকান ও ইউনিয়ন পরিষদ অপারেটরদের জন্য।</p>
                    <div class="appdl-chips">
                        <span class="appdl-chip">ভার্সন <?= e($bn($APP_VERSION)) ?></span>
                        <span class="appdl-chip">সাইজ <?= e($apkSizeBn) ?> MB</span>
                        <span class="appdl-chip">Android <?= e($bn($APP_MIN_ANDROID)) ?>+</span>
                        <span class="appdl-chip">সম্পূর্ণ ফ্রি</span>
                    </div>
                </div>
                <div class="appdl-dl">
                    <a class="appdl-btn" href="<?= e($APK_URL) ?>" download="Repdoc.apk">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v12m0 0l-4.5-4.5M12 15l4.5-4.5M4 20h16" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        APK ডাউনলোড করুন
                    </a>
                </div>
            </div>

            <h3>ইনস্টল করবেন যেভাবে</h3>
            <ol class="appdl-steps">
                <li><span class="no" aria-hidden="true"></span><span>উপরের বাটনে চাপ দিয়ে APK ফাইলটা ডাউনলোড করুন।</span></li>
                <li><span class="no" aria-hidden="true"></span><span>ডাউনলোড শেষে ফাইলটা খুলুন। ফোন "Install unknown apps" অনুমতি চাইলে আপনার ব্রাউজার/ফাইল ম্যানেজারকে অনুমতি দিন।</span></li>
                <li><span class="no" aria-hidden="true"></span><span>Google Play Protect স্ক্যান দেখালে স্ক্যান শেষ হতে দিন, তারপর <strong>Install</strong> চাপুন — অ্যাপটা Play Store-এর বাইরে থেকে আসছে বলেই এই যাচাইটা হয়, এটা স্বাভাবিক।</span></li>
                <li><span class="no" aria-hidden="true"></span><span>ইনস্টল হলে Repdoc খুলে আপনার অ্যাকাউন্টে লগইন করুন — ওয়েবের সব টুলই অ্যাপে পাবেন।</span></li>
            </ol>

            <h3>অ্যাপে যা যা পাবেন</h3>
            <ul class="appdl-feats">
                <li><strong>সব টুল এক জায়গায়</strong>লগইনের পর টুলস ড্যাশবোর্ড — ৭ ক্যাটাগরির সব টুল ও জেনারেটর।</li>
                <li><strong>সহজ ডাউনলোড</strong>টেমপ্লেট ও তৈরি করা ডকুমেন্ট সরাসরি ফোনের Downloads/Repdoc ফোল্ডারে সেভ হয়।</li>
                <li><strong>সরাসরি প্রিন্ট</strong>প্রত্যয়ন, রেজোলিউশনসহ সব প্রিন্ট পেজ থেকে Android প্রিন্ট ডায়ালগে প্রিন্ট করা যায়।</li>
                <li><strong>ফাইল আপলোড</strong>ছবি ও PDF আপলোডে ফোনের গ্যালারি/ফাইল পিকার — Pdf Tools ও জেনারেটরে সরাসরি ব্যবহার।</li>
                <li><strong>অটো আপডেট কনটেন্ট</strong>ওয়েবসাইটে নতুন টুল বা বদল এলেই অ্যাপে সাথে সাথে পাবেন — অ্যাপ আপডেটের অপেক্ষা নেই।</li>
                <li><strong>হালকা ও দ্রুত</strong>মাত্র <?= e($apkSizeBn) ?> MB — কম দামের ফোনেও স্মুথ চলে।</li>
            </ul>

            <div class="appdl-note">
                <strong>নতুন ভার্সন এলে?</strong>
                এই পেজ থেকেই নতুন APK ডাউনলোড করে ইনস্টল করলেই আগেরটার উপরেই আপডেট হয়ে যাবে — লগইন বা ডেটা কিছুই হারাবে না।
            </div>
        </div>
    </main>

    <?php repdoc_catalog_footer(['home' => $HOME, 'login' => $LOGIN_URL, 'apply' => $APPLY_URL, 'guide_href' => repdoc_url('/') . '#guide']); ?>

</body>
</html>
