<?php
declare(strict_types=1);

/**
 * Repdoc — Microsoft Office file library (Word / Excel / PowerPoint).
 *
 * Public, indexable landing page. Files auto-list from
 * officefiles/{word,excel,ppt}/ through src/templates.php. Cards link
 * to their own /showcase/{format}/{slug}/ pages; the bytes stay
 * login-gated via download.php.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/filemeta.php';
require_once dirname(__DIR__) . '/src/catalog.php';
require_once dirname(__DIR__) . '/src/officefiles_topics.php';
require_once dirname(__DIR__) . '/src/pdf_tools.php';
require_once dirname(__DIR__) . '/src/pdf_tools_public.php';

$SEO_TITLE = 'বাংলা Word ফাইল ডাউনলোড — ২০০+ ফ্রি এডিটেবল ফরম ও টেমপ্লেট | Repdoc';
$SEO_DESC  = 'আবেদনপত্র, বায়োডাটা, চাকরির আবেদন, প্রত্যয়ন ও বিক্রয় দলিলসহ ২০০+ এডিটেবল বাংলা Word ফাইল ফ্রি ডাউনলোড করুন — কম্পিউটার দোকান ও অফিসের কাজের জন্য, লগ ইন ছাড়াই।';
$CANON     = repdoc_canonical('officefiles/');
$HOME      = repdoc_url('/');
$LOGIN_URL = repdoc_url('public/login/');
$APPLY_URL = repdoc_url('Entrepreneur/apply/');

$currentUser = current_user();
$dashUrl     = $currentUser !== null ? repdoc_panel_home() : $LOGIN_URL;
$userBalance = $currentUser !== null ? (int) user_balance((int) $currentUser['id']) : 0;

$FORMATS = array_intersect_key(repdoc_template_formats(), array_flip(['word', 'excel', 'ppt']));
$GROUPS  = ['office' => repdoc_template_groups()['office']];

$files = repdoc_template_files(['word', 'excel', 'ppt']);

$counts     = ['all' => count($files), 'office' => 0];
$typeCounts = array_fill_keys(array_keys($FORMATS), 0);

foreach ($files as $i => $file) {
    $meta = $FORMATS[$file['type']];
    $files[$i]['search'] = repdoc_catalog_search_index($files[$i], $FORMATS, $GROUPS);
    $counts[$meta['group']] = ($counts[$meta['group']] ?? 0) + 1;
    $typeCounts[$file['type']] = ($typeCounts[$file['type']] ?? 0) + 1;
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
        'image'       => repdoc_canonical('src/assets/image/og-templates.png'),
        'imageWidth'  => 1200,
        'imageHeight' => 630,
        'imageAlt'    => 'Repdoc MS Office file showcase',
        'locale'      => 'bn_BD',
    ]);
    repdoc_jsonld([
        '@type'       => 'WebPage',
        '@id'         => $CANON . '#page',
        'name'        => $SEO_TITLE,
        'url'         => $CANON,
        'description' => $SEO_DESC,
        'inLanguage'  => 'bn',
        'isPartOf'    => ['@id' => repdoc_canonical() . '#website'],
        'breadcrumb'  => ['@id' => $CANON . '#breadcrumb'],
    ]);
    repdoc_jsonld([
        '@type'           => 'BreadcrumbList',
        '@id'             => $CANON . '#breadcrumb',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => repdoc_canonical()],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'MS Office ফাইল', 'item' => $CANON],
        ],
    ]);
    if ($files !== []) {
        $items = [];
        foreach ($files as $i => $file) {
            $items[] = [
                '@type'       => 'ListItem',
                'position'    => $i + 1,
                'name'        => $FORMATS[$file['type']]['full'] . ' — ' . ($file['title'] ?? $file['name']),
                'description' => $file['description'],
                'url'         => $file['canonical'] ?? repdoc_template_canonical($file['type'], $file['name']),
            ];
        }
        repdoc_jsonld([
            '@type'           => 'ItemList',
            '@id'             => $CANON . '#files',
            'name'            => 'Repdoc MS Office files',
            'numberOfItems'   => count($files),
            'itemListElement' => $items,
        ]);
    }
    ?>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="image" href="<?= e(repdoc_url('src/assets/image/officefiles-hero.png')) ?>" fetchpriority="high">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;family=Noto+Sans+Bengali:wght@400;500;600;700;800&amp;family=JetBrains+Mono:wght@400;500;600&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/shell.css?v=2')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/home.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/catalog.css?v=6')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/public-theme.css?v=2')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=6')) ?>">
        <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=3')) ?>">
</head>
<body class="catalog-page cat-officefiles">
    <a class="skip-link" href="#library">ফাইল লাইব্রেরিতে যান</a>
    <?php
    repdoc_catalog_render([
        'active'      => 'officefiles',
        'home'        => $HOME,
        'login'       => $LOGIN_URL,
        'apply'       => $APPLY_URL,
        'dashboard'   => $dashUrl,
        'user'        => $currentUser,
        'balance'     => $userBalance,
        'formats'     => $FORMATS,
        'groups'      => $GROUPS,
        'files'       => $files,
        'counts'      => $counts,
        'type_counts' => $typeCounts,
        'downloads'   => true,
        'library_v2'  => true,
        'next'        => '/officefiles/',
        'filter_mode' => 'type',
        'heading'     => 'MS Office ফাইল',
        'hero'        => [
            'kicker'             => 'MS Office ফাইল লাইব্রেরি',
            'kicker_no'          => 'Office',
            'title'              => 'ফ্রি ওয়ার্ড ফাইল ডাউনলোড',
            'accent'             => 'কম্পিউটার দোকান ও অফিসের জন্য ২০০+ ফাইল',
            'lead'               => 'আবেদনপত্র, বায়োডাটা, চাকরির আবেদন, কভার লেটার, বিক্রয় দলিলসহ কম্পিউটার দোকান ও অফিসের প্রতিদিনের কাজের ২০০+ এডিটঅ্যাবল বাংলা Word ফাইল — প্রতিটি সম্পূর্ণ ফ্রি ডাউনলোড, লগ ইন ছাড়াই।',
            'image_caption'      => 'Word · Excel · PowerPoint',
            'search_placeholder' => 'Word, Excel বা PowerPoint ফাইল খুঁজুন…',
        ],
        'empty_title' => 'Office ফাইল কালেকশন প্রস্তুত হচ্ছে',
        'empty_text'  => 'খুব শীঘ্রই Word, Excel ও PowerPoint টেমপ্লেট এখানে যুক্ত হবে। নতুন ফাইল প্রকাশ হলেই এখান থেকে ফ্রিতে ডাউনলোড করতে পারবেন।',
        'guide'       => [
            ['icon' => 'cat-i-search',   'title' => 'ফাইল খুঁজুন',   'text' => 'Word, Excel বা PowerPoint বেছে নিন — নাম বা কীওয়ার্ড দিয়েও লাইভ সার্চ করতে পারেন।'],
            ['icon' => 'cat-i-lock',     'title' => 'বিজ্ঞাপনে ক্লিক করুন',   'text' => 'বিজ্ঞাপনে ক্লিক করলেই তা এই পেজের ভেতরেই লোড হবে — নতুন ট্যাব খুলবে না। সেখানে ১৫ সেকেন্ড থাকলেই ডাউনলোড সক্রিয় হবে, লগ ইন লাগবে না। সাবস্ক্রাইবারদের বিজ্ঞাপন দেখতে হয় না।'],
            ['icon' => 'cat-i-download', 'title' => 'ডাউনলোড করুন', 'text' => 'পছন্দের ফাইলে ক্লিক করুন — ফাইলটি সরাসরি আপনার ডিভাইসে ডাউনলোড হবে।'],
        ],
        'promo_html'    => repdoc_pdf_tools_promo_html(),
        'closing_title' => 'আপনার অফিস ফাইল, আরও দ্রুত',
        'closing_text'  => 'Word, Excel ও PowerPoint টেমপ্লেট ফ্রিতে ডাউনলোড করুন — সাবস্ক্রিপশন থাকলে বিজ্ঞাপন ছাড়াই এক ক্লিকে।',
    ]);
    ?>
    <script src="<?= e(repdoc_url('src/assets/js/catalog.js?v=3')) ?>" defer></script>
</body>
</html>
