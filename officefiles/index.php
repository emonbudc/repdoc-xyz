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


// Guest page-cache readiness (same pattern as subscribe/homepage):
// no session cookie = guest, rendered page has nothing per-user, so
// skip the session (no Set-Cookie / no-store limiter) and mark the
// response edge-cacheable. Requests WITH the cookie keep the exact
// previous behaviour (session, personalised header, no-store).
$__guestCache = !isset($_COOKIE['repdoc_sid']) || (string) $_COOKIE['repdoc_sid'] === '';
if ($__guestCache) {
    define('REPDOC_NO_AUTO_SESSION', true);
}

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/filemeta.php';
require_once dirname(__DIR__) . '/src/catalog.php';
require_once dirname(__DIR__) . '/src/officefiles_topics.php';
require_once dirname(__DIR__) . '/src/pdf_tools.php';
require_once dirname(__DIR__) . '/src/pdf_tools_public.php';

repdoc_security_headers();
if ($__guestCache && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !headers_sent()) {
    header('Cache-Control: public, max-age=0, s-maxage=3600');
}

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

// Only formats that actually have files are shown (filter cards, copy) —
// Excel/PowerPoint return by themselves once files are added.
$presentFormats = array_filter($FORMATS, static fn (string $k): bool => ($typeCounts[$k] ?? 0) > 0, ARRAY_FILTER_USE_KEY);
if ($presentFormats === []) { $presentFormats = $FORMATS; }
$formatList = implode(' · ', array_map(static fn (array $m): string => (string) $m['label'], $presentFormats));
$totalBn = repdoc_catalog_bn_digits((string) count($files));
$onlyWord = array_keys($presentFormats) === ['word'];

// ── Server pagination (same pattern as showcase) ─────────────────
// The page HTML carries only the first 48 cards (SEO + fast first
// paint); search/filter/sort/"আরো দেখুন" fetch the next slice here.
// Matching mirrors the old client filter: substring over the same
// search index, type/group filter, same four sort orders.
const OF_PAGE_SIZE = 48;
if (isset($_GET['ajax'])) {
    $q      = mb_strtolower(trim((string) ($_GET['q'] ?? '')), 'UTF-8');
    $filter = (string) ($_GET['filter'] ?? 'all');
    $sort   = (string) ($_GET['sort'] ?? 'new');
    $offset = max(0, (int) ($_GET['offset'] ?? 0));

    $matched = [];
    foreach ($files as $file) {
        $meta = $FORMATS[$file['type']];
        if ($filter !== 'all' && $file['type'] !== $filter && $meta['group'] !== $filter) continue;
        if ($q !== '' && !str_contains(mb_strtolower((string) $file['search'], 'UTF-8'), $q)) continue;
        $matched[] = $file;
    }
    if ($sort === 'old') {
        usort($matched, static fn (array $a, array $b): int => $a['mtime'] <=> $b['mtime']);
    } elseif ($sort === 'name') {
        usort($matched, static fn (array $a, array $b): int => strcmp(
            mb_strtolower((string) ($a['title'] ?? $a['name']), 'UTF-8'),
            mb_strtolower((string) ($b['title'] ?? $b['name']), 'UTF-8')
        ));
    } elseif ($sort === 'size') {
        usort($matched, static fn (array $a, array $b): int => $a['size'] <=> $b['size']);
    }
    // 'new' is the index order already (mtime desc).

    $slice = array_slice($matched, $offset, OF_PAGE_SIZE);
    ob_start();
    foreach ($slice as $i => $file) {
        repdoc_catalog_card($file, [
            'formats' => $presentFormats, 'downloads' => true,
            'user' => $currentUser, 'login' => $LOGIN_URL, 'next' => '/officefiles/',
            'v2' => true, 'i' => $offset + $i, 'lean' => true,
        ]);
    }
    $html = (string) ob_get_clean();

    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: public, max-age=0, s-maxage=3600');
    }
    echo json_encode([
        'ok'     => true,
        'html'   => $html,
        'total'  => count($matched),
        'offset' => $offset,
        'shown'  => $offset + count($slice),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$SEO_TITLE = $onlyWord
    ? 'বাংলা Word ফাইল ডাউনলোড (শর্তসহ ফ্রি) — ' . $totalBn . 'টি এডিটেবল ফরম ও টেমপ্লেট | Repdoc'
    : 'অফিস ফাইল ডাউনলোড (শর্তসহ ফ্রি) — ' . $totalBn . 'টি এডিটেবল ফরম ও টেমপ্লেট | Repdoc';
$SEO_DESC  = 'আবেদনপত্র, বায়োডাটা, চাকরির আবেদন, প্রত্যয়ন ও বিক্রয় দলিলসহ ' . $totalBn . 'টি এডিটেবল বাংলা ফাইল — কম্পিউটার দোকান ও অফিসের কাজের জন্য। ডাউনলোড শর্তসহ ফ্রি: দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর, লগ ইন ছাড়াই।';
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
        foreach (array_slice($files, 0, 24) as $i => $file) {
            $items[] = [
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'name'     => $FORMATS[$file['type']]['full'] . ' — ' . ($file['title'] ?? $file['name']),
                'url'      => $file['canonical'] ?? repdoc_template_canonical($file['type'], $file['name']),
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
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/shell.css?v=10')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/home.css?v=6')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/catalog.css?v=8')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/public-theme.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=10')) ?>">
        <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=3')) ?>">
    <style>
    /* Anek Bangla everywhere on this page (design rule); tap targets >=44px. */
    :root{--pub-font:'Anek Bangla',system-ui,sans-serif;--pub-heading:'Anek Bangla',system-ui,sans-serif;--pub-mono:'Anek Bangla',ui-monospace,monospace;--font-sans:var(--pub-font);--font-heading:var(--pub-heading);--font-mono:var(--pub-mono)}
    .cat-format,.cat-download,.cat-reset,.cat-search-btn,.of-more-btn,.of-vt-btn{min-height:44px}
    .cat-search-clear{min-width:44px;min-height:44px}
    .of-more-btn[disabled]{opacity:.65;cursor:wait}
    .sc-spin{display:inline-block;width:15px;height:15px;margin-right:8px;vertical-align:-2px;border:2.5px solid #c7d6f2;border-top-color:#0b2a5b;border-radius:50%;animation:sc-rot .7s linear infinite}
    @keyframes sc-rot{to{transform:rotate(360deg)}}
    #catFileGrid[aria-busy="true"]{opacity:.55;pointer-events:none}
    .sc-error{margin:14px 0;padding:12px 16px;border:1.5px solid #f0b4b4;background:#fdf1f1;color:#8a1f1f;border-radius:12px;font-weight:600}
    .sc-error button{margin-left:10px;min-height:44px;padding:6px 18px;border-radius:999px;border:1.5px solid #8a1f1f;background:#fff;color:#8a1f1f;font:700 .9rem 'Anek Bangla',sans-serif;cursor:pointer}
    /* Fill the empty right side of the navy hero panel with real counts. */
    @media (min-width:900px){
      .cat-officefiles .of-hero-panel{padding-right:320px}
      .cat-officefiles .of-hero-panel::before{content:"<?= e($totalBn) ?>টি <?= e($formatList) ?> ফাইল\A শর্তসহ ফ্রি ডাউনলোড\A দিনে সর্বোচ্চ ৫টি · ১৫ সেকেন্ডের বিজ্ঞাপন";white-space:pre-line;position:absolute;right:22px;top:50%;transform:translateY(-50%);max-width:270px;padding:14px 18px;border:1px solid rgba(255,255,255,.22);border-radius:14px;background:rgba(255,255,255,.07);color:#fff;font:600 15px/1.65 'Anek Bangla',sans-serif}
    }
    </style>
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
        'formats'     => $presentFormats,
        'groups'      => $GROUPS,
        'files'       => $files,
        'counts'      => $counts,
        'type_counts' => $typeCounts,
        'downloads'   => true,
        'library_v2'  => true,
        'render_limit' => OF_PAGE_SIZE,
        'server_paged' => true,
        'next'        => '/officefiles/',
        'filter_mode' => 'type',
        'heading'     => 'MS Office ফাইল',
        'hero'        => [
            'kicker'             => 'MS Office ফাইল লাইব্রেরি',
            'kicker_no'          => 'Office',
            'title'              => $onlyWord ? 'ওয়ার্ড ফাইল ডাউনলোড (শর্তসহ ফ্রি)' : 'অফিস ফাইল ডাউনলোড (শর্তসহ ফ্রি)',
            'accent'             => 'কম্পিউটার দোকান ও অফিসের জন্য ' . $totalBn . 'টি ফাইল',
            'lead'               => 'আবেদনপত্র, সিভি, বিক্রয় দলিল, সনদ ও চুক্তিপত্রসহ ' . $totalBn . 'টি এডিটেবল ' . $formatList . ' ফাইল — নাম বদলে সরাসরি ব্যবহার করুন। ডাউনলোড শর্তসহ ফ্রি: দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর।',
            'image_caption'      => $formatList,
            'search_placeholder' => 'ফাইলের নাম বা বিষয় লিখুন — যেমন: সিভি, দলিল, আবেদন…',
        ],
        'empty_title' => 'Office ফাইল কালেকশন প্রস্তুত হচ্ছে',
        'empty_text'  => 'খুব শীঘ্রই নতুন অফিস টেমপ্লেট এখানে যুক্ত হবে। নতুন ফাইল প্রকাশ হলেই এখান থেকে শর্তসহ ফ্রিতে ডাউনলোড করতে পারবেন।',
        'guide'       => [
            ['icon' => 'cat-i-search',   'title' => 'ফাইল খুঁজুন',   'text' => 'নাম বা কীওয়ার্ড দিয়ে লাইভ সার্চ করুন, পছন্দের ফাইলটি বেছে নিন।'],
            ['icon' => 'cat-i-lock',     'title' => 'ডাউনলোড গেট পার হোন', 'text' => 'ফাইলে ক্লিক করলে এই পেজের ভেতরেই ১৫ সেকেন্ডের বিজ্ঞাপন-গেট চলবে — সময় শেষ হলেই ডাউনলোড চালু হবে, লগ ইন লাগবে না। দিনে সর্বোচ্চ ৫টি; সাবস্ক্রাইবারদের গেটও নয়, দৈনিক সীমাও নয়।'],
            ['icon' => 'cat-i-download', 'title' => 'ডাউনলোড করুন', 'text' => 'পছন্দের ফাইলে ক্লিক করুন — ফাইলটি সরাসরি আপনার ডিভাইসে ডাউনলোড হবে।'],
        ],
        'promo_html'    => repdoc_pdf_tools_promo_html(),
        'closing_title' => 'আপনার অফিস ফাইল, আরও দ্রুত',
        'closing_text'  => $formatList . ' টেমপ্লেট শর্তসহ ফ্রিতে ডাউনলোড করুন — দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর। সাবস্ক্রিপশন থাকলে বিজ্ঞাপন ও দৈনিক সীমা ছাড়াই সরাসরি ডাউনলোড।',
    ]);
    ?>
    <script src="<?= e(repdoc_url('src/assets/js/catalog.js?v=4')) ?>" defer></script>
</body>
</html>
