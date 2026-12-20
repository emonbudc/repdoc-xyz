<?php
declare(strict_types=1);

/**
 * Repdoc — one public Bangla certificate guide.
 *
 * The guide is informational and must not imply government affiliation.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/catalog.php';
require_once dirname(__DIR__) . '/src/sonod_guides.php';
require_once dirname(__DIR__) . '/src/officefiles_topics.php';
require_once __DIR__ . '/_ui.php';

$slug  = isset($_GET['slug']) && is_string($_GET['slug']) ? trim($_GET['slug']) : '';
$slug  = preg_replace('/[^a-z0-9-]/', '', strtolower($slug)) ?? '';
$guide = $slug !== '' ? repdoc_sonod_guide($slug) : null;

$HOME      = repdoc_url('/');
$LOGIN_URL = repdoc_url('public/login/');
$APPLY_URL = repdoc_url('Entrepreneur/apply/');
$HUB       = repdoc_url('sonod/');
$VERIFY    = repdoc_url('verify/');
$CERT      = repdoc_url('genaretor/certificate/');

$currentUser = current_user();
$dashUrl     = $currentUser !== null ? repdoc_panel_home() : $LOGIN_URL;
$userBalance = $currentUser !== null ? (int) user_balance((int) $currentUser['id']) : 0;

if ($guide === null) {
    http_response_code(404);
    $SEO_TITLE = 'গাইড পাওয়া যায়নি — Repdoc';
    $SEO_DESC  = 'এই সনদ গাইডটি পাওয়া যায়নি। সনদ গাইডের তালিকা থেকে প্রয়োজনীয় গাইড বেছে নিন।';
    $CANON     = repdoc_canonical('sonod/');
    ?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($SEO_TITLE) ?></title>
    <meta name="description" content="<?= e($SEO_DESC) ?>">
    <meta name="robots" content="noindex,follow">
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/shell.css?v=10')) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/catalog.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/sonod.css?v=1')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/public-theme.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=10')) ?>">
</head>
<body class="catalog-page sonod-page">
    <?php
    repdoc_catalog_sprite();
    repdoc_catalog_header([
        'home' => $HOME, 'login' => $LOGIN_URL, 'apply' => $APPLY_URL,
        'dashboard' => $dashUrl, 'user' => $currentUser, 'balance' => $userBalance, 'active' => 'sonod',
    ]);
    ?>
    <main class="sonod-main">
        <div class="container sonod-wrap">
            <nav class="sonod-crumbs" aria-label="ব্রেডক্রাম্ব">
                <ol>
                    <li><a href="<?= e($HOME) ?>">হোম</a></li>
                    <li><a href="<?= e($HUB) ?>">সনদ গাইড</a></li>
                </ol>
            </nav>
            <section class="sonod-hero">
                <p class="sonod-kicker"><span class="material-icons" aria-hidden="true">search_off</span> সনদ গাইড</p>
                <h1>গাইডটি পাওয়া যায়নি</h1>
                <p class="sonod-lead">ঠিকানাটি ভুল বা গাইডটি সরানো হয়েছে। সনদ গাইডের তালিকা থেকে প্রয়োজনীয় গাইড বেছে নিন।</p>
                <div class="sonod-cta"><a class="sonod-btn sonod-btn-primary" href="<?= e($HUB) ?>">সব সনদ গাইড দেখুন</a></div>
            </section>
        </div>
    </main>
    <?php repdoc_sonod_updated_bar(); ?>
    <?php repdoc_catalog_footer(['home' => $HOME, 'login' => $LOGIN_URL, 'apply' => $APPLY_URL]); ?>
</body>
</html>
    <?php
    exit;
}

$CANON     = repdoc_canonical('sonod/' . $slug . '/');
$SEO_TITLE = (string) $guide['seo_title'];
$SEO_DESC  = (string) $guide['desc'];
$label     = (string) $guide['label'];
$updated   = repdoc_sonod_updated_iso();
$faqs      = $guide['faqs'];
$related   = [];
foreach ((array) $guide['related'] as $relatedSlug) {
    $relatedGuide = repdoc_sonod_guide((string) $relatedSlug);
    if ($relatedGuide !== null) $related[(string) $relatedSlug] = $relatedGuide;
}
// Blog guides related to each sonod guide (internal links from strong sonod pages to blog).
$blogLinksMap = [
    'nagorik-sonod'      => [['prottoyonpotro-nite-ki-lage', 'প্রত্যয়নপত্র নিতে কী লাগে — ব্লগ গাইড'], ['jonmo-nibondhon-abedon-guide', 'জন্ম নিবন্ধন আবেদন গাইড']],
    'warish-sonod'       => [['warish-sonod-guide', 'ওয়ারিশ সনদ — ব্লগ গাইড'], ['bontonnama-guide', 'বণ্টননামা দলিল গাইড'], ['namjari-mutation-guide', 'নামজারি গাইড']],
    'charitrik-sonod'    => [['prottoyonpotro-nite-ki-lage', 'প্রত্যয়নপত্র নিতে কী লাগে — ব্লগ গাইড'], ['professional-cv-banano-guide', 'সিভি বানানোর গাইড']],
    'jatiyota-sonod'     => [['prottoyonpotro-nite-ki-lage', 'প্রত্যয়নপত্র নিতে কী লাগে — ব্লগ গাইড'], ['jonmo-nibondhon-jachai-guide', 'জন্ম নিবন্ধন যাচাই গাইড']],
    'sthayi-basinda-sonod' => [['prottoyonpotro-nite-ki-lage', 'প্রত্যয়নপত্র নিতে কী লাগে — ব্লগ গাইড'], ['warish-sonod-guide', 'ওয়ারিশ সনদ — ব্লগ গাইড']],
    'paribarik-sonod'    => [['warish-sonod-guide', 'ওয়ারিশ সনদ — ব্লগ গাইড'], ['vwb-abedon-guide', 'VWB আবেদন গাইড']],
    'income-sonod'       => [['prottoyonpotro-nite-ki-lage', 'প্রত্যয়নপত্র নিতে কী লাগে — ব্লগ গাইড'], ['professional-cv-banano-guide', 'সিভি বানানোর গাইড']],
    'bhumihin-sonod'     => [['khatian-jachai-guide', 'খতিয়ান যাচাই গাইড'], ['jomi-porimap-simana-guide', 'জমি পরিমাপ ও সীমানা গাইড']],
    'protibondhi-sonod'  => [['prottoyonpotro-nite-ki-lage', 'প্রত্যয়নপত্র নিতে কী লাগে — ব্লগ গাইড'], ['vwb-abedon-guide', 'VWB আবেদন গাইড']],
    'mrityu-pratyayon'   => [['mrittu-nibondhon-guide', 'মৃত্যু নিবন্ধন — ব্লগ গাইড'], ['warish-sonod-guide', 'ওয়ারিশ সনদ — ব্লগ গাইড']],
    'trade-license'      => [['sokol-doliler-format', 'সকল দলিলের ফরম্যাট'], ['flat-registry-guide', 'ফ্ল্যাট রেজিস্ট্রি গাইড']],
    'sonod-verification' => [['jonmo-nibondhon-jachai-guide', 'জন্ম নিবন্ধন যাচাই গাইড'], ['bdris-tools-ki', 'BDRIS Tools কি']],
];
$blogLinks = $blogLinksMap[$slug] ?? [];
$guideFiles = repdoc_sonod_guide_files($slug, $guide);
$minutes    = repdoc_sonod_reading_minutes($guide);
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
        'type'        => 'article',
        'modified'    => $updated . 'T00:00:00+06:00',
        'image'       => repdoc_canonical('src/assets/image/og-guides.png'),
        'imageWidth'  => 1200,
        'imageHeight' => 630,
        'imageAlt'    => $label . ' — বাংলা গাইড ও চেকলিস্ট',
        'twitterCard' => 'summary_large_image',
        'locale'      => 'bn_BD',
    ]);
    repdoc_jsonld([
        '@type'            => 'Article',
        '@id'              => $CANON . '#article',
        'headline'         => (string) $guide['title'],
        'description'      => $SEO_DESC,
        'url'              => $CANON,
        'mainEntityOfPage' => $CANON,
        'image'            => repdoc_canonical('src/assets/image/og-guides.png'),
        'inLanguage'       => 'bn',
        'datePublished'    => $updated . 'T00:00:00+06:00',
        'dateModified'     => $updated . 'T00:00:00+06:00',
        'author'           => ['@id' => repdoc_canonical() . '#org'],
        'publisher'        => ['@id' => repdoc_canonical() . '#org'],
        'isPartOf'         => ['@id' => repdoc_canonical() . '#website'],
        'about'            => ['@type' => 'Thing', 'name' => $label],
        'breadcrumb'       => ['@id' => $CANON . '#breadcrumb'],
    ]);
    repdoc_jsonld([
        '@type'           => 'BreadcrumbList',
        '@id'             => $CANON . '#breadcrumb',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => repdoc_canonical()],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'সনদ গাইড', 'item' => repdoc_canonical('sonod/')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $label, 'item' => $CANON],
        ],
    ]);
    repdoc_jsonld([
        '@type'      => 'FAQPage',
        '@id'        => $CANON . '#faq',
        'mainEntity' => array_map(
            static fn(array $item): array => [
                '@type'          => 'Question',
                'name'           => $item['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
            ],
            $faqs
        ),
    ]);
    ?>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/shell.css?v=10')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/home.css?v=6')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/catalog.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/sonod.css?v=1')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/public-theme.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=10')) ?>">
</head>
<body class="catalog-page sonod-page">
    <a class="sonod-skip" href="#sonod-main">গাইডের মূল লেখায় যান</a>
    <?php
    repdoc_catalog_sprite();
    repdoc_catalog_header([
        'home'      => $HOME,
        'login'     => $LOGIN_URL,
        'apply'     => $APPLY_URL,
        'dashboard' => $dashUrl,
        'user'      => $currentUser,
        'balance'   => $userBalance,
        'active'    => 'sonod',
    ]);
    ?>

    <main id="sonod-main" class="sonod-main">
        <div class="container sonod-wrap">
            <nav class="sonod-crumbs" aria-label="ব্রেডক্রাম্ব">
                <ol>
                    <li><a href="<?= e($HOME) ?>">হোম</a></li>
                    <li><a href="<?= e($HUB) ?>">সনদ গাইড</a></li>
                    <li aria-current="page"><?= e($label) ?></li>
                </ol>
            </nav>

            <article>
                <header class="sonod-hero">
                    <p class="sonod-kicker"><span class="material-icons" aria-hidden="true"><?= e(repdoc_sonod_icon($slug)) ?></span> <?= e($label) ?></p>
                    <h1><?= e((string) $guide['title']) ?></h1>
                    <p class="sonod-lead"><?= e((string) $guide['intro']) ?></p>
                    <?php if (!empty($guide['aka'])): ?>
                        <p class="sonod-aka"><strong>যেভাবেও খোঁজা হয়:</strong> <?= e((string) $guide['aka']) ?></p>
                    <?php endif; ?>
                    <ul class="sonod-meta">
                        <li><span class="material-icons" aria-hidden="true">edit_note</span> সম্পাদনা: <strong>Repdoc সম্পাদনা টিম</strong></li>
                        <li><span class="material-icons" aria-hidden="true">update</span> আপডেট: <strong><?= e(repdoc_sonod_updated_bn()) ?></strong></li>
                        <li><span class="material-icons" aria-hidden="true">schedule</span> পড়ার সময়: <strong>প্রায় <?= e(repdoc_bn_digits((string) $minutes)) ?> মিনিট</strong></li>
                        <li><span class="material-icons" aria-hidden="true">info</span> সরকারি সনদ নয় — সাধারণ তথ্য</li>
                    </ul>
                </header>

                <?php repdoc_sonod_disclaimer(); ?>

                <div class="sonod-layout">
                    <div class="sonod-content">
                        <section class="sonod-section" id="guide-definition" aria-labelledby="guide-definition-h">
                            <h2 id="guide-definition-h"><span class="material-icons" aria-hidden="true">menu_book</span> <?= e($label) ?> কী</h2>
                            <p><?= e((string) $guide['definition']) ?></p>
                        </section>

                        <section class="sonod-section" id="guide-uses" aria-labelledby="guide-uses-h">
                            <h2 id="guide-uses-h"><span class="material-icons" aria-hidden="true">task_alt</span> কোথায় কাজে লাগে</h2>
                            <ul class="sonod-checks">
                                <?php foreach ((array) $guide['uses'] as $item): ?>
                                    <li><span class="material-icons" aria-hidden="true">check_circle</span><span><?= e((string) $item) ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        </section>

                        <section class="sonod-section" id="guide-docs" aria-labelledby="guide-docs-h">
                            <h2 id="guide-docs-h"><span class="material-icons" aria-hidden="true">checklist</span> সাধারণভাবে কী কী কাগজ লাগতে পারে</h2>
                            <ul class="sonod-checks">
                                <?php foreach ((array) $guide['docs'] as $item): ?>
                                    <li><span class="material-icons" aria-hidden="true">check_box</span><span><?= e((string) $item) ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="sonod-source">এটি সাধারণ চেকলিস্ট। অফিসভেদে অতিরিক্ত কাগজ, ফি বা ফরম্যাট চাওয়া হতে পারে—আবেদনের আগে সংশ্লিষ্ট অফিসে নিশ্চিত করুন।</p>
                        </section>

                        <section class="sonod-section" id="guide-steps" aria-labelledby="guide-steps-h">
                            <h2 id="guide-steps-h"><span class="material-icons" aria-hidden="true">route</span> আবেদনের সাধারণ ধাপ</h2>
                            <ol class="sonod-steps">
                                <?php foreach ((array) $guide['steps'] as $i => $item): ?>
                                    <li><span class="sonod-step-no" aria-hidden="true"><?= e(repdoc_bn_digits((string) ($i + 1))) ?></span><span><?= e((string) $item) ?></span></li>
                                <?php endforeach; ?>
                            </ol>
                        </section>

                        <?php if ($guideFiles !== []): ?>
                        <section class="sonod-band" id="guide-files" aria-labelledby="guide-files-h">
                            <h2 id="guide-files-h"><span class="material-icons" aria-hidden="true">file_download</span> এই সনদের ফাইল ডাউনলোড করুন</h2>
                            <p class="sonod-band-sub"><?= e($label) ?>-এর এডিটযোগ্য Word ফরম্যাট — ফ্রি ডাউনলোড করে নিজের তথ্য বসিয়ে ব্যবহার করুন।</p>
                            <ul class="sonod-files">
                                <?php foreach ($guideFiles as $fileCard): ?>
                                <li><?php repdoc_sonod_file_card($fileCard); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                        <?php endif; ?>

                        <section class="sonod-section" id="guide-repdoc" aria-labelledby="guide-repdoc-h">
                            <h2 id="guide-repdoc-h"><span class="material-icons" aria-hidden="true">badge</span> Repdoc দিয়ে ড্রাফট বা প্রিন্ট কপি</h2>
                            <p><?= e((string) $guide['repdoc']) ?></p>
                            <?php if ($guideFiles === [] && !empty($guide['templates'])): ?>
                                <ul class="sonod-related">
                                    <?php foreach ((array) $guide['templates'] as $templateLink): ?>
                                        <li><a href="<?= e(repdoc_url((string) $templateLink['path'])) ?>"><span class="material-icons" aria-hidden="true">description</span><?= e((string) $templateLink['anchor']) ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <div class="sonod-cta">
                                <a class="sonod-btn sonod-btn-primary" href="<?= e($CERT) ?>">
                                    <span class="material-icons" aria-hidden="true">badge</span> প্রত্যয়ন টেমপ্লেট দেখুন
                                </a>
                                <a class="sonod-btn sonod-btn-ghost" href="<?= e($VERIFY) ?>">
                                    <span class="material-icons" aria-hidden="true">qr_code_scanner</span> সনদ যাচাই করুন
                                </a>
                            </div>
                        </section>

                        <section class="sonod-section sonod-faq" id="guide-faq" aria-labelledby="guide-faq-h">
                            <h2 id="guide-faq-h"><span class="material-icons" aria-hidden="true">help</span> সচরাচর জিজ্ঞাসা</h2>
                            <?php foreach ($faqs as $faq): ?>
                                <details>
                                    <summary><?= e((string) $faq['q']) ?><span class="material-icons" aria-hidden="true">expand_more</span></summary>
                                    <p><?= e((string) $faq['a']) ?></p>
                                </details>
                            <?php endforeach; ?>
                        </section>

                        <?php if ($related !== []): ?>
                            <section class="sonod-section" id="guide-related" aria-labelledby="guide-related-h">
                                <h2 id="guide-related-h"><span class="material-icons" aria-hidden="true">menu_book</span> সম্পর্কিত গাইড</h2>
                                <ul class="sonod-related">
                                    <?php foreach ($related as $relatedSlug => $relatedGuide): ?>
                                        <li><a href="<?= e(repdoc_url('sonod/' . $relatedSlug . '/')) ?>"><span class="material-icons" aria-hidden="true"><?= e(repdoc_sonod_icon((string) $relatedSlug)) ?></span><?= e((string) $relatedGuide['label']) ?> গাইড</a></li>
                                    <?php endforeach; ?>
                                    <?php foreach ($blogLinks as [$blogSlug, $blogLabel]): ?>
                                        <li><a href="<?= e(repdoc_url('blogs/' . $blogSlug . '/')) ?>"><span class="material-icons" aria-hidden="true">article</span><?= e($blogLabel) ?></a></li>
                                    <?php endforeach; ?>
                                    <li><a href="<?= e($HUB) ?>"><span class="material-icons" aria-hidden="true">grid_view</span>সব সনদ গাইড</a></li>
                                </ul>
                            </section>
                        <?php endif; ?>
                    </div>

                    <aside class="sonod-side" aria-label="গাইডের সূচি ও ফাইল">
                        <nav class="sonod-side-card" aria-label="এই গাইডে যা আছে">
                            <h2>এই গাইডে যা আছে</h2>
                            <ul class="sonod-toc" data-sonod-toc>
                                <li><a href="#guide-definition"><span class="material-icons" aria-hidden="true">menu_book</span><?= e($label) ?> কী</a></li>
                                <li><a href="#guide-uses"><span class="material-icons" aria-hidden="true">task_alt</span>কোথায় কাজে লাগে</a></li>
                                <li><a href="#guide-docs"><span class="material-icons" aria-hidden="true">checklist</span>কী কী কাগজ লাগতে পারে</a></li>
                                <li><a href="#guide-steps"><span class="material-icons" aria-hidden="true">route</span>আবেদনের ধাপ</a></li>
                                <?php if ($guideFiles !== []): ?>
                                <li><a href="#guide-files"><span class="material-icons" aria-hidden="true">file_download</span>ফাইল ডাউনলোড</a></li>
                                <?php endif; ?>
                                <li><a href="#guide-repdoc"><span class="material-icons" aria-hidden="true">badge</span>ড্রাফট বা প্রিন্ট কপি</a></li>
                                <li><a href="#guide-faq"><span class="material-icons" aria-hidden="true">help</span>সচরাচর জিজ্ঞাসা</a></li>
                                <?php if ($related !== []): ?>
                                <li><a href="#guide-related"><span class="material-icons" aria-hidden="true">menu_book</span>সম্পর্কিত গাইড</a></li>
                                <?php endif; ?>
                            </ul>
                        </nav>

                        <?php if ($guideFiles !== []): ?>
                        <div class="sonod-side-card sonod-side-files-card">
                            <h2>এই সনদের ফাইল</h2>
                            <ul class="sonod-side-files">
                                <?php foreach ($guideFiles as $fileCard): ?>
                                <li>
                                    <a href="<?= e($fileCard['href']) ?>">
                                        <img src="<?= e($fileCard['img']) ?>" alt="" width="104" height="72" loading="lazy" decoding="async">
                                        <span><?= e($fileCard['title']) ?><small>Word · <?= e($fileCard['ext']) ?> · <?= e($fileCard['size']) ?> · ফ্রি</small></span>
                                        <span class="material-icons" aria-hidden="true">file_download</span>
                                    </a>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endif; ?>
                    </aside>
                </div>
            </article>

            <p class="sonod-source">তথ্যসূত্র: সংশ্লিষ্ট স্থানীয় সরকার প্রতিষ্ঠান ও দপ্তরের প্রকাশিত সাধারণ প্রক্রিয়া। সরকারি সেবার হালনাগাদ তথ্যের জন্য দেখুন <a href="https://bangladesh.gov.bd" target="_blank" rel="noopener">জাতীয় তথ্য বাতায়ন</a> ও <a href="https://lgd.gov.bd" target="_blank" rel="noopener">স্থানীয় সরকার বিভাগ</a>। এই গাইড কোনো সরকারি অফিসের প্রতিনিধিত্ব করে না এবং আইনি পরামর্শ নয়।</p>
        </div>
    </main>

    <?php
    repdoc_sonod_updated_bar();
    repdoc_catalog_footer([
        'home'  => $HOME,
        'login' => $LOGIN_URL,
        'apply' => $APPLY_URL,
    ]);
    ?>
    <script src="<?= e(repdoc_url('src/assets/js/catalog.js?v=1')) ?>" defer></script>
    <script src="<?= e(repdoc_url('src/assets/js/sonod.js?v=1')) ?>" defer></script>
</body>
</html>
