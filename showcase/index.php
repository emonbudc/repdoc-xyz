<?php
declare(strict_types=1);

/**
 * Repdoc — template showcase: all public formats in one index.
 *
 * Public, indexable landing page for downloadable template packs.
 * Files are auto-listed from officefiles/{word,excel,ppt}/ and
 * offlinefiles/{psd,ai,plp}/ through src/templates.php. Each card links
 * to its own /showcase/{format}/{slug}/ landing page; the download bytes
 * stay gated behind an approved login via each hub's download.php.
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

repdoc_security_headers();
if ($__guestCache && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !headers_sent()) {
    header('Cache-Control: public, max-age=0, s-maxage=3600');
}

$CANON     = repdoc_canonical('showcase/');
$HOME      = repdoc_url('/');
$LOGIN_URL = repdoc_url('public/login/');
$APPLY_URL = repdoc_url('Entrepreneur/apply/');

$currentUser = current_user();
$dashUrl     = $currentUser !== null ? repdoc_panel_home() : $LOGIN_URL;
$userBalance = $currentUser !== null ? (int) user_balance((int) $currentUser['id']) : 0;

/** One entry per format folder. `hub` owns the download endpoint. */
$FORMATS = repdoc_template_formats();
$GROUPS  = repdoc_template_groups();

$files = repdoc_template_files();

$counts     = ['all' => count($files), 'office' => 0, 'psd' => 0, 'ai' => 0, 'plp' => 0];
$typeCounts = array_fill_keys(array_keys($FORMATS), 0);

foreach ($files as $i => $file) {
    $meta = $FORMATS[$file['type']];
    $files[$i]['search'] = repdoc_catalog_search_index($files[$i], $FORMATS, $GROUPS);
    $counts[$meta['group']] = ($counts[$meta['group']] ?? 0) + 1;
    $typeCounts[$file['type']] = ($typeCounts[$file['type']] ?? 0) + 1;
}

// Only formats/groups that actually have files are shown (filter cards,
// hero stats, copy) — a format returns by itself once files are added.
$presentFormats = array_filter($FORMATS, static fn (string $k): bool => ($typeCounts[$k] ?? 0) > 0, ARRAY_FILTER_USE_KEY);
$presentGroups  = array_filter($GROUPS, static fn (string $k): bool => ($counts[$k] ?? 0) > 0, ARRAY_FILTER_USE_KEY);
if ($presentFormats === []) { $presentFormats = $FORMATS; $presentGroups = $GROUPS; }
$formatList = implode(', ', array_map(static fn (array $m): string => (string) $m['label'], $presentFormats));
$totalBn = repdoc_catalog_bn_digits((string) count($files));

$SEO_TITLE = 'টেমপ্লেট ডাউনলোড (শর্তসহ ফ্রি) — ' . $formatList . ' ফরম ও টেমপ্লেট | Repdoc';
$SEO_DESC  = 'Repdoc টেমপ্লেট শোকেস: ' . $totalBn . 'টি ' . $formatList . ' টেমপ্লেট ও ফরমের প্রিভিউ ও বিবরণ। ডাউনলোড শর্তসহ ফ্রি — দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর, লগ ইন ছাড়াই। সাবস্ক্রাইবারদের বিজ্ঞাপন ও দৈনিক সীমা নেই।';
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
        'imageAlt'    => 'Repdoc template showcase',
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
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'টেমপ্লেট শোকেস', 'item' => $CANON],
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
            'name'            => 'Repdoc template showcase',
            'numberOfItems'   => count($files),
            'itemListElement' => $items,
        ]);
    }
    ?>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(repdoc_url('public/icon-192.png')) ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= e(repdoc_url('public/icon-512.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="image" href="<?= e(repdoc_url('src/assets/image/officefiles-hero.png')) ?>" fetchpriority="high">
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/shell.css?v=2')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/home.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/catalog.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/public-theme.css?v=2')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=9')) ?>">
        <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=3')) ?>">
    <style>
    /* Anek Bangla everywhere on this page (design rule); tap targets >=44px. */
    :root{--pub-font:'Anek Bangla',system-ui,sans-serif;--pub-heading:'Anek Bangla',system-ui,sans-serif;--pub-mono:'Anek Bangla',ui-monospace,monospace;--font-sans:var(--pub-font);--font-heading:var(--pub-heading);--font-mono:var(--pub-mono)}
    .cat-format,.cat-side-format,.cat-download,.cat-reset,.cat-search-btn,.of-more-btn,.of-vt-btn{min-height:44px}
    .cat-search-clear{min-width:44px;min-height:44px}
    .cat-title{font-size:clamp(1.55rem,3vw,1.9rem)}
    .cat-hero-art{justify-self:end;width:100%}
    .sc-paged-out{display:none!important}
    html:not(.sc-js) #catFileGrid .cat-file-card:nth-child(n+49){display:none}
    .sc-more-wrap{text-align:center;margin:22px 0 6px}
    .sc-more-btn{background:#fff;border:1.5px solid #0b2a5b;color:#0b2a5b;font:700 .95rem 'Anek Bangla',sans-serif;min-height:44px;padding:11px 30px;border-radius:999px;cursor:pointer}
    .sc-more-btn:hover{background:#eef3fe}
    .sc-more-left{font-weight:600;color:#5b6f96;font-size:.85rem}
    </style>
    <noscript><style>html:not(.sc-js) #catFileGrid .cat-file-card:nth-child(n+49){display:block}</style></noscript>
</head>
<body class="catalog-page cat-showcase">
    <a class="skip-link" href="#library">ফাইল লাইব্রেরিতে যান</a>
    <?php
    repdoc_catalog_render([
        'active'      => 'showcase',
        'home'        => $HOME,
        'login'       => $LOGIN_URL,
        'apply'       => $APPLY_URL,
        'dashboard'   => $dashUrl,
        'user'        => $currentUser,
        'balance'     => $userBalance,
        'formats'     => $presentFormats,
        'groups'      => $presentGroups,
        'files'       => $files,
        'counts'      => $counts,
        'type_counts' => $typeCounts,
        'downloads'   => false,
        'filter_mode' => 'group',
        'heading'     => 'সব টেমপ্লেট ফাইল',
        'hero'        => [
            'kicker'             => 'টেমপ্লেট ও ফরম কালেকশন',
            'kicker_no'          => 'Showcase',
            'title'              => count($presentFormats) > 1 ? 'সব ফরম্যাট, এক শোকেসে' : 'রেডি-টু-ইউজ টেমপ্লেট ফাইল',
            'accent'             => $totalBn . 'টি ফাইল, শর্তসহ ফ্রি',
            'lead'               => $formatList . ' টেমপ্লেটের প্রিভিউ ও বিবরণ দেখুন, পছন্দের ফাইলটি বেছে নিন। ডাউনলোড শর্তসহ ফ্রি — দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর; সাবস্ক্রাইবারদের বিজ্ঞাপনও নয়, দৈনিক সীমাও নয়।',
            'image_caption'      => $totalBn . 'টি ফাইল · শর্তসহ ফ্রি ডাউনলোড',
            'search_placeholder' => 'ফাইলের নাম, ফরম্যাট বা কীওয়ার্ড লিখুন…',
        ],
        'empty_title' => 'ফাইল কালেকশন প্রস্তুত হচ্ছে',
        'empty_text'  => 'খুব শীঘ্রই নতুন টেমপ্লেট ফাইল এখানে যুক্ত হবে। নতুন ফাইল প্রকাশ হলেই শর্তসহ ফ্রিতে ডাউনলোড করতে পারবেন।',
        'guide'       => [
            ['icon' => 'cat-i-search',   'title' => 'ফাইল খুঁজুন',       'text' => 'নাম, ফরম্যাট বা কীওয়ার্ড লিখে লাইভ ফিল্টার করুন — প্রিভিউসহ পছন্দের টেমপ্লেট বেছে নিন।'],
            ['icon' => 'cat-i-file',     'title' => 'বিবরণ দেখুন',     'text' => 'কার্ডে ক্লিক করে ফাইলের প্রিভিউ, সাইজ ও বিবরণ দেখে নিন।'],
            ['icon' => 'cat-i-download', 'title' => 'ডাউনলোড করুন',    'text' => 'শর্তসহ ফ্রি ডাউনলোড — দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর, লগ ইন লাগবে না। সাবস্ক্রাইবারদের বিজ্ঞাপনও নয়, দৈনিক সীমাও নয়।'],
        ],
        'closing_title' => 'টেমপ্লেট ডাউনলোড শর্তসহ ফ্রি',
        'closing_text'  => 'টেমপ্লেট দেখতে অ্যাকাউন্ট লাগে না। ডাউনলোড শর্তসহ ফ্রি — দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর। সাবস্ক্রাইবারদের বিজ্ঞাপনও নয়, দৈনিক সীমাও নয়।',
    ]);
    ?>
    <script src="<?= e(repdoc_url('src/assets/js/catalog.js?v=1')) ?>" defer></script>
    <script>
    /* Progressive reveal: first 48 cards, then "আরও দেখুন" in steps of 48.
       Works with catalog.js live search/filter/sort (recomputed after it runs). */
    (function(){'use strict';document.documentElement.classList.add('sc-js');
    var grid=document.getElementById('catFileGrid');if(!grid)return;
    var cards=Array.prototype.slice.call(grid.querySelectorAll('.cat-file-card'));
    var BN=['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
    function bn(v){return String(v).replace(/[0-9]/g,function(d){return BN[+d];});}
    var PAGE=48,limit=PAGE;
    var wrap=document.createElement('div');wrap.className='sc-more-wrap';wrap.hidden=true;
    var btn=document.createElement('button');btn.type='button';btn.className='sc-more-btn';
    wrap.appendChild(btn);grid.parentNode.insertBefore(wrap,grid.nextSibling);
    function apply(){var matched=cards.filter(function(c){return !c.hidden;});
      matched.forEach(function(c,i){c.classList.toggle('sc-paged-out',i>=limit);});
      var left=matched.length-Math.min(limit,matched.length);
      wrap.hidden=left<=0;
      btn.innerHTML='আরও দেখুন <span class="sc-more-left">(আরো '+bn(left)+'টি বাকি)</span>';}
    btn.addEventListener('click',function(){limit+=PAGE;apply();});
    function reset(){limit=PAGE;window.setTimeout(apply,0);}
    document.addEventListener('click',function(e){
      if(e.target.closest('[data-filter],#catReset,#catNoReset'))reset();});
    var search=document.getElementById('catFileSearch');
    if(search)search.addEventListener('input',reset);
    var sort=document.getElementById('catSort');
    if(sort)sort.addEventListener('change',reset);
    apply();})();
    </script>
</body>
</html>
