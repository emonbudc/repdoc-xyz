<?php
declare(strict_types=1);

/**
 * Repdoc Blog — public list page: home / category / tag / search /
 * pagination. One template, per-type SEO:
 *  - home: indexable, CollectionPage + ItemList JSON-LD, own title/desc
 *  - category: indexable (own title/desc from the admin description),
 *    noindex when the category has no published posts
 *  - tag: noindex,follow (thin content), title/canonical still correct
 *  - search: noindex,follow, canonical back to /blogs/
 *  - pagination: canonical on its OWN url, title carries "পৃষ্ঠা N"
 *
 * Design: Bento + Contemporary (2026-12-06) — navy hero tile, chip row
 * + search, card grid (desktop 4-across), ad tile after the 5th card,
 * government-links tile + tool tile on the home grid. All data flow,
 * query behaviour and the SEO head are unchanged from the Editorial
 * build; only the body markup and stylesheet changed.
 */

// Guest page-cache readiness (same pattern as the homepage): when the
// request carries no session cookie, this list page contains nothing
// per-user (the topbar simply shows লগইন) — so skip the session entirely
// (no Set-Cookie, no no-store limiter) and mark the response
// edge-cacheable for the Cloudflare guest cache rule. Requests WITH the
// cookie keep the exact previous behaviour (session, no-store).
$__blogGuestCache = !isset($_COOKIE['repdoc_sid']) || (string) $_COOKIE['repdoc_sid'] === '';
if ($__blogGuestCache) {
    define('REPDOC_NO_AUTO_SESSION', true);
}

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/blog.php';
require_once __DIR__ . '/_chrome.php';

blog_ensure_tables();

$catSlug = (string) ($_GET['cat'] ?? '');
$tagSlug = (string) ($_GET['tag'] ?? '');
$q       = trim((string) ($_GET['q'] ?? ''));
$page    = max(1, (int) ($_GET['page'] ?? 1));
$sort    = ((string) ($_GET['sort'] ?? 'new') === 'popular') ? 'popular' : 'new';
$perPage = 9;

$category = $catSlug !== '' ? blog_category_by_slug($catSlug) : null;
$tag      = $tagSlug !== '' ? blog_tag_by_slug($tagSlug) : null;

if (($catSlug !== '' && $category === null) || ($tagSlug !== '' && $tag === null)) {
    http_response_code(404);
    $notFound = true;
} else {
    $notFound = false;
}

$catId = $category ? (int) $category['id'] : 0;
$tagId = $tag ? (int) $tag['id'] : 0;
/* Featured is resolved BEFORE the list query so the grid can exclude it —
   the same post must never appear twice on the blog home. */
$featured = (!$notFound && $page === 1 && $catId === 0 && $tagId === 0 && $q === '') ? blog_featured_post() : null;
[$posts, $total] = $notFound ? [[], 0] : blog_posts_query($page, $perPage, $catId, $tagId, $q, $sort, $featured ? (int) $featured['id'] : 0);
$totalPages = max(1, (int) ceil($total / $perPage));
if (!$notFound && $page > $totalPages && $total > 0) {
    http_response_code(404);
    $notFound = true;
    $featured = null;
}

$categories = blog_categories();
$allTags    = blog_all_tags();
$popular    = blog_popular_posts(5);

/* ---------- per-type SEO ---------- */
$basePath = 'blogs/';
if ($category) $basePath = 'blogs/category/' . $category['slug'] . '/';
if ($tag) $basePath = 'blogs/tag/' . $tag['slug'] . '/';

$pageQs = [];
if ($page > 1) $pageQs['page'] = $page;
/* Canonical deliberately excludes sort=popular: the sorted view is the
   same listing reordered, so it canonicalizes to the plain paginated
   URL instead of competing as a duplicate (GSC crawled-not-indexed). */
$selfUrl = repdoc_canonical($basePath) . ($pageQs ? '?' . http_build_query($pageQs) : '');

if ($notFound) {
    $SEO_TITLE = 'পেজটি পাওয়া যায়নি — Repdoc ব্লগ';
    $SEO_DESC  = 'দুঃখিত, এই ব্লগ পেজটি পাওয়া যায়নি। Repdoc ব্লগের অন্য গাইড ও টিপস দেখুন।';
    $CANON     = repdoc_canonical('blogs/');
    $ROBOTS    = 'noindex,follow';
    $H1        = 'পেজটি পাওয়া যায়নি';
} elseif ($q !== '') {
    $SEO_TITLE = '“' . $q . '” খোঁজার ফলাফল — Repdoc ব্লগ';
    $SEO_DESC  = 'Repdoc ব্লগে “' . $q . '” নিয়ে লেখা গাইড, টিপস ও আপডেটের তালিকা।';
    $CANON     = repdoc_canonical('blogs/');
    $ROBOTS    = 'noindex,follow';
    $H1        = 'খোঁজার ফলাফল';
} elseif ($category) {
    $SEO_TITLE = $category['name_bn'] . ' — Repdoc ব্লগ';
    $SEO_DESC  = trim((string) $category['description']) !== '' ? (string) $category['description'] : ($category['name_bn'] . ' বিষয়ে Repdoc ব্লগের সব লেখা।');
    $CANON     = $selfUrl;
    $ROBOTS    = ((int) ($category['post_count'] ?? 0) > 0) ? 'index,follow' : 'noindex,follow';
    $H1        = (string) $category['name_bn'];
} elseif ($tag) {
    $SEO_TITLE = '#' . $tag['name'] . ' — Repdoc ব্লগ';
    $SEO_DESC  = '“' . $tag['name'] . '” ট্যাগের সব ব্লগ পোস্ট — Repdoc ব্লগ।';
    $CANON     = $selfUrl;
    $ROBOTS    = 'noindex,follow';
    $H1        = '#' . $tag['name'];
} else {
    $SEO_TITLE = 'Repdoc ব্লগ — অপারেটরদের জন্য গাইড, টিপস ও আপডেট';
    $SEO_DESC  = 'কম্পিউটার শপ ও ইউডিসি অপারেটরদের জন্য ধাপে ধাপে টুল গাইড, PDF ও ফরম পূরণের টিপস, ইউনিয়ন পরিষদের তথ্য আর Repdoc-এর নতুন ফিচারের আপডেট — সহজ বাংলায়।';
    $CANON     = $selfUrl;
    $ROBOTS    = 'index,follow';
    $H1        = 'কাজের গাইড, টিপস আর আপডেট — এক জায়গায়';
}
if (!$notFound && $page > 1 && $q === '') {
    $SEO_TITLE .= ' — পৃষ্ঠা ' . blog_bn_num($page);
}
$OG_IMAGE = $featured && !empty($featured['cover_image'])
    ? repdoc_canonical((string) $featured['cover_image'])
    : repdoc_canonical('src/assets/image/og-cover.png');

if ($__blogGuestCache && !$notFound && $q === '' && $tagId === 0 && !headers_sent()) {
    header('Cache-Control: public, max-age=0, s-maxage=3600');
}

function blog_list_url(array $over): string
{
    global $basePath, $sort;
    $qs = [];
    $p = (int) ($over['page'] ?? 1);
    $s = (string) ($over['sort'] ?? $sort);
    if ($p > 1) $qs['page'] = $p;
    if ($s === 'popular') $qs['sort'] = 'popular';
    if (isset($over['q']) && $over['q'] !== '') $qs['q'] = $over['q'];
    return repdoc_url($basePath) . ($qs ? '?' . http_build_query($qs) : '');
}

/* One Bento card. Land-category posts get the green pill + guide badge
   (preview rule); the featured card spans 2 columns at tablet width. */
$renderCard = static function (array $p, bool $isFeat = false): void {
    $isLand = (string) ($p['cat_slug'] ?? '') === 'land-deeds';
    $url = repdoc_url('blogs/' . $p['slug'] . '/');
    $mins = blog_reading_minutes((string) $p['content_html']);
    $cover = (string) $p['cover_image'];
    $ssParts = [];
    foreach ([640, 800, 960] as $w) {
        $v = str_replace('.webp', '-' . $w . '.webp', $cover);
        if ($v !== $cover && is_file(dirname(__DIR__) . '/' . $v)) $ssParts[] = e(repdoc_url($v)) . ' ' . $w . 'w';
    }
    $ssParts[] = e(repdoc_url($cover)) . ' 1280w';
    $srcset = implode(', ', $ssParts);
    ?>
    <article class="blog-card<?= $isFeat ? ' blog-card-feat' : '' ?>" data-blog-search="<?= e((string) $p['title'] . ' ' . (string) ($p['cat_name'] ?? '')) ?>">
      <a class="blog-card-img" href="<?= e($url) ?>"><img src="<?= e(repdoc_url($cover)) ?>" srcset="<?= $srcset ?>" sizes="<?= $isFeat ? '(max-width: 820px) 100vw, 620px' : '(max-width: 640px) 100vw, (max-width: 1100px) 50vw, 300px' ?>" alt="<?= e((string) $p['cover_alt']) ?>" width="1280" height="720"<?= $isFeat ? ' fetchpriority="high"' : ' loading="lazy"' ?>></a>
      <div class="blog-card-body">
        <?php if (!empty($p['cat_name'])): ?><a class="blog-cat-pill<?= $isLand ? ' blog-cat-green' : '' ?>" href="<?= e(repdoc_url('blogs/category/' . $p['cat_slug'] . '/')) ?>"><?= e((string) $p['cat_name']) ?></a><?php endif; ?>
        <?php if ($isFeat): ?><h2><a href="<?= e($url) ?>"><?= e((string) $p['title']) ?></a></h2><?php else: ?><h3><a href="<?= e($url) ?>"><?= e((string) $p['title']) ?></a></h3><?php endif; ?>
        <p class="blog-card-ex"><?= e(blog_strip_expired_grace((string) $p['excerpt'])) ?></p>
        <div class="blog-card-meta">
          <span><span class="material-icons">schedule</span> <?= blog_bn_num($mins) ?> মিনিটে পড়ুন</span>
          <?php if ($isLand): ?><span class="blog-guide-badge"><span class="material-icons">menu_book</span> <?= !empty($p['featured']) ? 'সম্পূর্ণ গাইড' : 'গাইড' ?></span><?php endif; ?>
          <a class="blog-read-arrow" href="<?= e($url) ?>">পড়ুন <span class="material-icons">arrow_forward</span></a>
        </div>
      </div>
    </article>
    <?php
};
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($SEO_TITLE) ?></title>
<meta name="description" content="<?= e($SEO_DESC) ?>">
<meta name="theme-color" content="#0B1424">
<link rel="alternate" type="application/rss+xml" title="Repdoc ব্লগ — RSS" href="<?= e(repdoc_canonical('blogs/feed.xml')) ?>">
<?php if (!$notFound && $page < $totalPages): ?><link rel="next" href="<?= e(blog_list_url(['page' => $page + 1])) ?>"><?php endif; ?>
<?php if (!$notFound && $page > 1): ?><link rel="prev" href="<?= e(blog_list_url(['page' => $page - 1])) ?>"><?php endif; ?>
<?php
repdoc_seo_head([
    'title'       => $SEO_TITLE,
    'description' => $SEO_DESC,
    'canonical'   => $CANON,
    'type'        => 'website',
    'locale'      => 'bn_BD',
    'image'       => $OG_IMAGE,
    'noindex'     => str_starts_with($ROBOTS, 'noindex'),
]);
if (!$notFound) {
    $crumbs = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => repdoc_canonical()],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'ব্লগ', 'item' => repdoc_canonical('blogs/')],
    ];
    if ($category) $crumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => (string) $category['name_bn'], 'item' => repdoc_canonical('blogs/category/' . $category['slug'] . '/')];
    if ($tag) $crumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => '#' . $tag['name'], 'item' => repdoc_canonical('blogs/tag/' . $tag['slug'] . '/')];
    repdoc_jsonld([
        '@type'           => 'BreadcrumbList',
        '@id'             => $CANON . '#breadcrumb',
        'itemListElement' => $crumbs,
    ]);
    $itemList = [];
    foreach ($posts as $i => $p) {
        $itemList[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => repdoc_canonical('blogs/' . $p['slug'] . '/'), 'name' => (string) $p['title']];
    }
    repdoc_jsonld([
        '@type'           => 'CollectionPage',
        '@id'             => $CANON . '#page',
        'name'            => $SEO_TITLE,
        'url'             => $CANON,
        'description'     => $SEO_DESC,
        'inLanguage'      => 'bn',
        'isPartOf'        => ['@id' => repdoc_canonical() . '#website'],
        'breadcrumb'      => ['@id' => $CANON . '#breadcrumb'],
        'mainEntity'      => ['@type' => 'ItemList', 'itemListElement' => $itemList],
    ]);
}
?>
<link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
<?php if ($featured && !empty($featured['cover_image'])): $fCov = (string) $featured['cover_image']; $fSs = []; foreach ([640, 800, 960] as $w) { $v = str_replace('.webp', '-' . $w . '.webp', $fCov); if ($v !== $fCov && is_file(dirname(__DIR__) . '/' . $v)) $fSs[] = e(repdoc_url($v)) . ' ' . $w . 'w'; } $fSs[] = e(repdoc_url($fCov)) . ' 1280w'; ?>
<link rel="preload" as="image" imagesrcset="<?= implode(', ', $fSs) ?>" imagesizes="(max-width: 820px) 100vw, 620px" fetchpriority="high">
<?php endif; ?>
<?php $__fontCss = dirname(__DIR__) . '/src/assets/fonts/fonts.css'; if (is_file($__fontCss)) { echo '<style>/* fonts.css inlined for PageSpeed (self-hosted Anek Bangla + Material Icons subset) */', file_get_contents($__fontCss), '</style>'; } else { echo '<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link href="https://fonts.googleapis.com/icon?family=Material+Icons&display=swap" rel="stylesheet">'; } ?>
<link rel="preload" as="font" type="font/woff2" href="<?= e(repdoc_url('src/assets/fonts/anek-bangla-bengali.woff2')) ?>" crossorigin>
<?php $__cssF = dirname(__DIR__) . '/src/assets/css/tokens.css'; if (is_file($__cssF)) { echo '<style>/* tokens.css inlined for PageSpeed */', file_get_contents($__cssF), '</style>'; } else { echo '<link rel="stylesheet" href="', e(repdoc_url('src/assets/css/tokens.css?v=3')), '">'; } ?>
<?php $__cssF = dirname(__DIR__) . '/temp-mail/assets/app.css'; if (is_file($__cssF)) { echo '<style>/* app.css inlined for PageSpeed */', file_get_contents($__cssF), '</style>'; } else { echo '<link rel="stylesheet" href="', e(repdoc_url('temp-mail/assets/app.css?v=2')), '">'; } ?>
<?php $__cssF = __DIR__ . '/assets/blog.css'; if (is_file($__cssF)) { echo '<style>/* blog.css inlined for PageSpeed */', file_get_contents($__cssF), '</style>'; } else { echo '<link rel="stylesheet" href="', e(repdoc_url('blogs/assets/blog.css?v=11')), '">'; } ?>
</head>
<body class="blog-page">
<div class="blog-progress" id="blog-progress"></div>
<?= blog_topbar() ?>

<main class="blog-wrap">
  <div class="blog-filter">
    <nav class="blog-chips" aria-label="ক্যাটাগরি">
      <a class="blog-chip<?= (!$category && !$tag && $q === '' && !$notFound) ? ' blog-chip-on' : '' ?>" href="<?= e(repdoc_url('blogs/')) ?>">সব</a>
      <?php foreach ($categories as $c): ?>
      <a class="blog-chip<?= ($category && (int) $category['id'] === (int) $c['id']) ? ' blog-chip-on' : '' ?>" href="<?= e(repdoc_url('blogs/category/' . $c['slug'] . '/')) ?>"><?= e((string) $c['name_bn']) ?></a>
      <?php endforeach; ?>
    </nav>
    <form class="blog-search" method="get" action="<?= e(repdoc_url('blogs/')) ?>" role="search">
      <span class="material-icons">search</span>
      <input id="blog-q" name="q" type="search" value="<?= e($q) ?>" placeholder="পোস্ট খুঁজুন…" aria-label="ব্লগে খুঁজুন">
    </form>
    <?php if (!$notFound): ?>
    <form class="blog-sortform" method="get" action="<?= e(repdoc_url($basePath)) ?>">
      <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
      <select class="blog-sort" name="sort" onchange="this.form.submit()" aria-label="সর্ট">
        <option value="new"<?= $sort === 'new' ? ' selected' : '' ?>>সর্ট: নতুন আগে</option>
        <option value="popular"<?= $sort === 'popular' ? ' selected' : '' ?>>সর্ট: বেশি পড়া আগে</option>
      </select>
    </form>
    <?php endif; ?>
  </div>

  <?php if ($notFound): ?>
    <div class="blog-empty" style="margin:10px 0 26px">
      <h1 style="font-size:24px;margin-bottom:8px;color:var(--ink)">দুঃখিত, এই পেজটি পাওয়া যায়নি</h1>
      <p>লিংকটি ভুল হতে পারে বা পোস্টটি সরিয়ে নেওয়া হয়েছে। নিচের জনপ্রিয় লেখাগুলো দেখুন।</p>
      <p style="margin-top:14px"><a class="blog-btn" href="<?= e(repdoc_url('blogs/')) ?>">ব্লগ হোমে যান</a></p>
    </div>
    <?php if ($popular): ?>
    <div class="blog-bento">
      <?php foreach (array_slice($popular, 0, 4) as $p) $renderCard($p); ?>
    </div>
    <?php endif; ?>
  <?php else: ?>

  <div class="blog-bento" id="blog-grid">
    <section class="blog-hero">
      <?php if ($category): ?>
        <h1><?= e((string) $category['name_bn']) ?></h1>
        <?php if (trim((string) $category['description']) !== ''): ?><p><?= e((string) $category['description']) ?></p><?php endif; ?>
        <p><?= blog_bn_num($total) ?>টি পোস্ট</p>
      <?php elseif ($tag): ?>
        <h1>#<?= e((string) $tag['name']) ?></h1>
        <p>“<?= e((string) $tag['name']) ?>” ট্যাগের সব লেখা একসঙ্গে।</p>
      <?php elseif ($q !== ''): ?>
        <h1>খোঁজার ফলাফল</h1>
        <p>“<?= e($q) ?>” নিয়ে <?= blog_bn_num($total) ?>টি লেখা পাওয়া গেছে।</p>
      <?php else: ?>
        <h1>অপারেটরদের জন্য <em>গাইড, টিপস</em> আর আপডেট — এক জায়গায়</h1>
        <p>দলিল, প্রত্যয়ন, সিভি, PDF — প্রতিদিনের কাজের ধাপে ধাপে গাইড আর সরকারি সেবার সঠিক লিংক, সহজ বাংলায়।</p>
        <?php
        $heroLinks = [];
        foreach ($categories as $c) {
            if (in_array((string) $c['slug'], ['land-deeds', 'tool-guide', 'union-parishad'], true)) {
                $heroLinks[(string) $c['slug']] = $c;
            }
        }
        if ($heroLinks): ?>
        <div class="blog-hero-links">
          <?php foreach (['land-deeds', 'tool-guide', 'union-parishad'] as $hs): if (isset($heroLinks[$hs])): ?>
          <a href="<?= e(repdoc_url('blogs/category/' . $hs . '/')) ?>"><?= e((string) $heroLinks[$hs]['name_bn']) ?></a>
          <?php endif; endforeach; ?>
        </div>
        <?php endif; ?>
      <?php endif; ?>
    </section>

    <?php
    $cardNo = 0;
    $adTile = blog_ad_tile();
    $emitCard = static function (array $p, bool $isFeat = false) use (&$cardNo, $adTile, $renderCard): void {
        $renderCard($p, $isFeat);
        $cardNo++;
        if ($cardNo === 5 && $adTile !== '') echo $adTile;
    };
    if ($featured) $emitCard($featured, true);
    foreach ($posts as $p) $emitCard($p);
    ?>

    <?php if (!$posts && !$featured && $q !== ''): ?>
    <div class="blog-nosearch">
      <span class="material-icons blog-nosearch-ic">search_off</span>
      <h2>কিছু পাওয়া যায়নি</h2>
      <p>অন্য শব্দ দিয়ে আবার খুঁজুন, অথবা নিচের জনপ্রিয় গাইডগুলো দেখুন।</p>
    </div>
    <?php foreach (array_slice($popular, 0, 3) as $p) $renderCard($p); ?>
    <?php elseif (!$posts && !$featured): ?>
    <div class="blog-empty" style="grid-column:1/-1">এখানে এখনো কোনো পোস্ট নেই। শীঘ্রই আসছে — ততক্ষণে অন্য ক্যাটাগরি দেখুন।</div>
    <?php endif; ?>

    <?php if (!$category && !$tag && $q === '' && $page === 1): ?>
    <?= repdoc_render_official_links_tile('land') ?>
    <section class="blog-tile-tool">
      <h3>জমি বিক্রয় দলিলের Word ফরম্যাট</h3>
      <p>প্রচলিত কাঠামোর নমুনা ফরম্যাট — শর্তসহ ফ্রি ডাউনলোড (দিনে সর্বোচ্চ ৫টি, বিজ্ঞাপনসহ), লগইন ছাড়াই।</p>
      <a href="<?= e(repdoc_url('showcase/word/land-sale/')) ?>">ফরম্যাট দেখুন</a>
    </section>
    <?php endif; ?>
  </div>
  <div class="blog-empty blog-hide" id="blog-empty">এই পেজের কার্ডগুলোতে কিছু মিলছে না — সার্চ বোতামে চাপ দিলে পুরো ব্লগে খুঁজবে।</div>

  <?php if ($totalPages > 1): ?>
  <nav class="blog-pager" aria-label="পেজিনেশন">
    <?php if ($page > 1): ?><a href="<?= e(blog_list_url(['page' => $page - 1])) ?>" rel="prev">‹ আগের</a><?php endif; ?>
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
      <?php if ($i === $page): ?><span class="blog-pg-on" aria-current="page"><?= blog_bn_num($i) ?></span>
      <?php else: ?><a href="<?= e(blog_list_url(['page' => $i])) ?>"><?= blog_bn_num($i) ?></a><?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $totalPages): ?><a href="<?= e(blog_list_url(['page' => $page + 1])) ?>" rel="next">পরের ›</a><?php endif; ?>
  </nav>
  <?php endif; ?>
  <?php endif; ?>
</main>

<?= blog_footer() ?>
<button class="blog-top-btn" id="blog-top-btn" aria-label="ওপরে যান"><span class="material-icons">arrow_upward</span></button>
<script src="<?= e(repdoc_url('blogs/assets/blog.js?v=7')) ?>" defer></script>
</body>
</html>
