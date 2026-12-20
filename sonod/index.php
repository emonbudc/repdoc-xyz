<?php
declare(strict_types=1);

/**
 * Repdoc — public Bangla certificate guide hub.
 *
 * Informational pages only. Repdoc is not a government office and these guides
 * do not replace the issuing authority's process.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/catalog.php';
require_once dirname(__DIR__) . '/src/sonod_guides.php';
require_once dirname(__DIR__) . '/src/officefiles_topics.php';
require_once __DIR__ . '/_ui.php';

$guides = repdoc_sonod_guides();
$groups = repdoc_sonod_groups();

$SEO_TITLE = 'সনদ গাইড — নাগরিক, ওয়ারিশ, চারিত্রিকসহ সব সনদের নিয়ম | Repdoc';
$SEO_DESC  = 'ইউনিয়ন পরিষদ থেকে নাগরিক, ওয়ারিশ, চারিত্রিক, আয়, ভূমিহীন, প্রতিবন্ধী ও ট্রেড লাইসেন্স সনদ নেওয়ার বাংলা গাইড — কী কাগজ লাগে, কোথায় আবেদন করবেন ও কীভাবে যাচাই করবেন।';
$CANON     = repdoc_canonical('sonod/');
$HOME      = repdoc_url('/');
$LOGIN_URL = repdoc_url('public/login/');
$APPLY_URL = repdoc_url('Entrepreneur/apply/');
$VERIFY    = repdoc_url('verify/');

$currentUser = current_user();
$dashUrl     = $currentUser !== null ? repdoc_panel_home() : $LOGIN_URL;
$userBalance = $currentUser !== null ? (int) user_balance((int) $currentUser['id']) : 0;

$faqs = [
    [
        'q' => 'এই সনদ গাইডগুলো কি সরকারি তথ্য?',
        'a' => 'না। এগুলো Repdoc-এর সাধারণ তথ্যভিত্তিক বাংলা গাইড। সরকারি সনদ, ফি, আবেদন ও সময়সীমার জন্য সংশ্লিষ্ট ইউনিয়ন পরিষদ, পৌরসভা, সিটি কর্পোরেশন বা দপ্তরের সর্বশেষ নির্দেশনা অনুসরণ করুন।',
    ],
    [
        'q' => 'গাইড পড়ে কি সরাসরি সনদ পাওয়া যাবে?',
        'a' => 'না। গাইডে সাধারণ প্রক্রিয়া ও কাগজপত্রের ধারণা দেওয়া হয়। সনদ ইস্যু করে কেবল সংশ্লিষ্ট কর্তৃপক্ষ; Repdoc-এ শুধু প্রত্যয়নের ড্রাফট বা প্রিন্ট-রেডি কপি তৈরি করা যায়।',
    ],
    [
        'q' => 'সনদ যাচাই কোথায় করবেন?',
        'a' => 'সরকারি সনদ সংশ্লিষ্ট ইস্যুকারী কর্তৃপক্ষের মাধ্যমে যাচাই করুন। Repdoc-এ তৈরি প্রত্যয়নের জন্য Repdoc-এর সনদ যাচাই পেজে সনদ নম্বর দিন।',
    ],
    [
        'q' => 'কোন সনদের জন্য কোন কাগজ লাগে?',
        'a' => 'সনদের ধরন ও এলাকাভেদে কাগজপত্র ভিন্ন। প্রতিটি গাইডে সাধারণ চেকলিস্ট দেওয়া আছে; চূড়ান্ত তালিকা সংশ্লিষ্ট অফিস থেকেই নিশ্চিত করুন।',
    ],
];
// Popular showcase files strip (redesign 2026-12-12): the same three
// files this hub always linked, now as thumbnail cards, each with a
// link back to its related sonod guide (two-way interlinking).
$popularFiles = [];
foreach ([
    ['pattayan-income', 'আয়ের প্রত্যয়নপত্রের Word টেমপ্লেট', 'income-sonod', 'আয় সনদের গাইড'],
    ['pattayan-warish', 'ওয়ারিশ প্রত্যয়নপত্রের Word টেমপ্লেট', 'warish-sonod', 'ওয়ারিশ সনদের গাইড'],
    ['pattayan-charitrik-sonod', 'চারিত্রিক সনদের Word টেমপ্লেট', 'charitrik-sonod', 'চারিত্রিক সনদের গাইড'],
] as [$fileSlug, $fileAnchor, $guideSlug, $guideAnchor]) {
    $fileCard = repdoc_sonod_file_card_data($fileSlug, $fileAnchor);
    if ($fileCard === null) continue;
    $popularFiles[] = [
        'file'  => $fileCard,
        'guide' => ['href' => repdoc_url('sonod/' . $guideSlug . '/'), 'anchor' => $guideAnchor],
    ];
}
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
        'image'       => repdoc_canonical('src/assets/image/og-guides.png'),
        'imageWidth'  => 1200,
        'imageHeight' => 630,
        'imageAlt'    => 'Repdoc সনদ গাইড — বাংলা চেকলিস্ট ও আবেদন তথ্য',
        'twitterCard' => 'summary_large_image',
        'locale'      => 'bn_BD',
    ]);
    repdoc_jsonld([
        '@type'       => 'CollectionPage',
        '@id'         => $CANON . '#page',
        'name'        => 'সনদ গাইড — Repdoc',
        'url'         => $CANON,
        'description' => $SEO_DESC,
        'inLanguage'  => 'bn',
        'isPartOf'    => ['@id' => repdoc_canonical() . '#website'],
        'about'       => ['@id' => repdoc_canonical() . '#org'],
        'breadcrumb'  => ['@id' => $CANON . '#breadcrumb'],
    ]);
    repdoc_jsonld([
        '@type'           => 'BreadcrumbList',
        '@id'             => $CANON . '#breadcrumb',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => repdoc_canonical()],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'সনদ গাইড', 'item' => $CANON],
        ],
    ]);
    repdoc_jsonld([
        '@type'           => 'ItemList',
        '@id'             => $CANON . '#guides',
        'name'            => 'সনদ গাইডের তালিকা',
        'itemListElement' => array_map(
            static fn(string $slug, array $guide, int $index): array => [
                '@type'    => 'ListItem',
                'position' => $index + 1,
                'name'     => (string) $guide['label'],
                'url'      => repdoc_canonical('sonod/' . $slug . '/'),
            ],
            array_keys($guides),
            array_values($guides),
            range(1, count($guides))
        ),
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
    <a class="sonod-skip" href="#sonod-main">গাইডের তালিকায় যান</a>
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
                    <li aria-current="page">সনদ গাইড</li>
                </ol>
            </nav>

            <section class="sonod-hero" aria-labelledby="sonodHubTitle">
                <p class="sonod-kicker"><span class="material-icons" aria-hidden="true">menu_book</span> Bangla certificate guides</p>
                <h1 id="sonodHubTitle">সনদ গাইড: কী লাগে, কোথায় আবেদন করবেন, কীভাবে যাচাই করবেন</h1>
                <p class="sonod-lead">নাগরিক, ওয়ারিশ, চারিত্রিক, আয়, ভূমিহীন, প্রতিবন্ধী, মৃত্যু ও ট্রেড লাইসেন্সসহ সাধারণ সনদের জন্য বাংলা চেকলিস্ট। প্রতিটি গাইডে সাধারণ কাগজপত্র, আবেদনের ধাপ এবং সচরাচর জিজ্ঞাসা এক জায়গায় সাজানো হয়েছে।</p>

                <form class="sonod-search" data-sonod-search role="search">
                    <div class="sonod-search-box">
                        <span class="material-icons" aria-hidden="true">search</span>
                        <input type="search" name="q" autocomplete="off"
                               placeholder="গাইড খুঁজুন — যেমন: ওয়ারিশ, citizenship, ট্রেড লাইসেন্স"
                               aria-label="সনদ গাইড খুঁজুন">
                        <span class="sonod-spinner" data-sonod-spinner hidden aria-hidden="true"></span>
                        <button type="button" class="sonod-search-clear" data-sonod-clear hidden aria-label="খোঁজ মুছে ফেলুন">
                            <span class="material-icons" aria-hidden="true">close</span>
                        </button>
                        <button type="submit" class="sonod-search-btn">খুঁজুন</button>
                    </div>
                </form>

                <ul class="sonod-meta">
                    <li><span class="material-icons" aria-hidden="true">menu_book</span> <strong><?= e(repdoc_bn_digits((string) count($guides))) ?>টি</strong> গাইড</li>
                    <li><span class="material-icons" aria-hidden="true">update</span> সর্বশেষ হালনাগাদ: <strong><?= e(repdoc_sonod_updated_bn()) ?></strong></li>
                    <li><span class="material-icons" aria-hidden="true">lock_open</span> পড়তে কোনো লগইন লাগে না</li>
                </ul>
            </section>

            <?php repdoc_sonod_disclaimer(); ?>

            <div class="sonod-toolbar">
                <div class="sonod-filters" role="group" aria-label="বিভাগ অনুযায়ী গাইড ছাঁকুন">
                    <button type="button" class="sonod-filter" data-sonod-filter="all" aria-pressed="true">সব গাইড</button>
                    <?php foreach ($groups as $groupKey => $group): ?>
                    <button type="button" class="sonod-filter" data-sonod-filter="<?= e($groupKey) ?>" aria-pressed="false"><?= e((string) $group['label']) ?></button>
                    <?php endforeach; ?>
                </div>
                <p class="sonod-count" data-sonod-count role="status" aria-live="polite"><?= e(repdoc_bn_digits((string) count($guides))) ?>টি গাইড পাওয়া গেছে</p>
            </div>

            <?php foreach ($groups as $groupKey => $group): ?>
                <?php
                $groupGuides = array_filter($guides, static fn(array $guide): bool => ($guide['group'] ?? '') === $groupKey);
                if ($groupGuides === []) continue;
                ?>
                <section class="sonod-group" data-sonod-group aria-labelledby="group-<?= e($groupKey) ?>">
                    <div class="sonod-group-head">
                        <h2 id="group-<?= e($groupKey) ?>"><?= e((string) $group['label']) ?></h2>
                        <p><?= e((string) $group['sub']) ?></p>
                    </div>
                    <div class="sonod-grid">
                        <?php foreach ($groupGuides as $slug => $guide): ?>
                            <?php repdoc_sonod_card((string) $slug, $guide, (string) $group['label']); ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>

            <div class="sonod-empty" data-sonod-empty hidden>
                <span class="material-icons" aria-hidden="true">search_off</span>
                <h2>কোনো গাইড পাওয়া যায়নি</h2>
                <p>অন্য নামে খুঁজে দেখুন — যেমন “ওয়ারিশ”, “citizenship” বা “ট্রেড লাইসেন্স”।</p>
                <button type="button" class="sonod-btn sonod-btn-primary" data-sonod-empty-clear>সব গাইড দেখুন</button>
            </div>

            <section class="sonod-section" aria-labelledby="sonodTemplates">
                <h2 id="sonodTemplates"><span class="material-icons" aria-hidden="true">description</span> Word ফরম্যাটে প্রত্যয়নপত্রের টেমপ্লেট</h2>
                <p class="sonod-section-sub">গাইড পড়ার পর সরাসরি ফরম্যাট দরকার হলে — জনপ্রিয় প্রত্যয়নপত্রের এডিটযোগ্য Word টেমপ্লেট সম্পূর্ণ ফ্রি ডাউনলোড:</p>
                <ul class="sonod-files">
                    <?php foreach ($popularFiles as $popular): ?>
                    <li><?php repdoc_sonod_file_card($popular['file'], $popular['guide']); ?></li>
                    <?php endforeach; ?>
                </ul>
                <div class="sonod-cta">
                    <a class="sonod-btn sonod-btn-ghost" href="<?= e(repdoc_url('officefiles/')) ?>">
                        <span class="material-icons" aria-hidden="true">folder_open</span>
                        Word ফরম্যাটে প্রত্যয়নপত্রের টেমপ্লেট — সব ফাইল
                    </a>
                </div>
            </section>

            <section class="sonod-section" aria-labelledby="sonodHow">
                <h2 id="sonodHow"><span class="material-icons" aria-hidden="true">route</span> সঠিক সনদ খোঁজার সহজ ধাপ</h2>
                <ol class="sonod-steps">
                    <li><span class="sonod-step-no" aria-hidden="true">১</span><span><strong>প্রয়োজনটি পরিষ্কার করুন:</strong> কোন প্রতিষ্ঠান সনদটি চাইছে এবং তারা কোন নাম/ফরম্যাট চায়, আগে জেনে নিন।</span></li>
                    <li><span class="sonod-step-no" aria-hidden="true">২</span><span><strong>কর্তৃপক্ষ শনাক্ত করুন:</strong> আপনার ঠিকানার ইউনিয়ন পরিষদ, পৌরসভা, সিটি কর্পোরেশন বা জেলা প্রশাসন—কোনটি প্রযোজ্য তা নিশ্চিত করুন।</span></li>
                    <li><span class="sonod-step-no" aria-hidden="true">৩</span><span><strong>কাগজপত্র মিলিয়ে নিন:</strong> গাইডের সাধারণ চেকলিস্ট দেখুন, তারপর অফিসের সর্বশেষ তালিকা অনুযায়ী কাগজ জমা দিন।</span></li>
                    <li><span class="sonod-step-no" aria-hidden="true">৪</span><span><strong>যাচাই করুন:</strong> সনদ হাতে পাওয়ার পর ইস্যুকারী কর্তৃপক্ষের নির্দেশনা অনুযায়ী বৈধতা যাচাই করুন।</span></li>
                </ol>
                <div class="sonod-cta">
                    <a class="sonod-btn sonod-btn-primary" href="<?= e(repdoc_url('genaretor/certificate/')) ?>">
                        <span class="material-icons" aria-hidden="true">badge</span> প্রত্যয়ন টেমপ্লেট দেখুন
                    </a>
                    <a class="sonod-btn sonod-btn-ghost" href="<?= e($VERIFY) ?>">
                        <span class="material-icons" aria-hidden="true">qr_code_scanner</span> সনদ যাচাই করুন
                    </a>
                </div>
            </section>

            <section class="sonod-section sonod-faq" aria-labelledby="sonodFaq">
                <h2 id="sonodFaq"><span class="material-icons" aria-hidden="true">help</span> সচরাচর জিজ্ঞাসা</h2>
                <?php foreach ($faqs as $faq): ?>
                    <details>
                        <summary><?= e($faq['q']) ?><span class="material-icons" aria-hidden="true">expand_more</span></summary>
                        <p><?= e($faq['a']) ?></p>
                    </details>
                <?php endforeach; ?>
            </section>

            <p class="sonod-source">তথ্যসূত্র: স্থানীয় সরকার প্রতিষ্ঠান ও সংশ্লিষ্ট দপ্তরের প্রকাশিত সাধারণ প্রক্রিয়া। নির্দিষ্ট ফি, সময় ও ফরম্যাট পরিবর্তন হতে পারে—আবেদনের আগে অফিসে যাচাই করুন।</p>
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
