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
 */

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
if ($sort === 'popular') $pageQs['sort'] = 'popular';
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
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('temp-mail/assets/app.css?v=2')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('blogs/assets/blog.css?v=5')) ?>">
</head>
<body class="blog-page">
<div class="blog-progress" id="blog-progress"></div>
<?= blog_topbar() ?>

<?php
$mastKick = 'Repdoc ব্লগ';
if ($category) $mastKick = 'ক্যাটাগরি';
elseif ($tag) $mastKick = 'ট্যাগ';
elseif ($q !== '') $mastKick = 'খোঁজা';
$mastH1 = (!$category && !$tag && $q === '' && !$notFound) ? 'অপারেটরদের জন্য গাইড, টিপস ও আপডেট' : $H1;
?>
<header class="blog-mast">
  <div class="blog-wrap">
    <div class="blog-mast-in">
      <div class="blog-kick"><?= e($mastKick) ?></div>
      <h1><?= e($mastH1) ?></h1>
      <?php if ($category && trim((string) $category['description']) !== ''): ?>
        <p class="blog-mast-lead"><?= e((string) $category['description']) ?></p>
        <p class="blog-mast-count"><?= blog_bn_num($total) ?>টি পোস্ট</p>
      <?php elseif ($q !== ''): ?>
        <p class="blog-mast-lead">“<?= e($q) ?>” নিয়ে <?= blog_bn_num($total) ?>টি লেখা পাওয়া গেছে।</p>
      <?php elseif ($tag): ?>
        <p class="blog-mast-lead">“<?= e((string) $tag['name']) ?>” ট্যাগের সব লেখা একসঙ্গে।</p>
      <?php elseif (!$notFound): ?>
        <p class="blog-mast-lead">অপারেটর আর উদ্যোক্তাদের প্রতিদিনের কাজ সহজ করার লেখা: ধাপে ধাপে গাইড, নতুন ফিচারের খবর, আর ভুল এড়ানোর উপায়।</p>
      <?php endif; ?>
    </div>
    <div class="blog-mast-rule" aria-hidden="true"></div>
    <form class="blog-search" method="get" action="<?= e(repdoc_url('blogs/')) ?>" role="search">
      <span class="material-icons blog-search-ic">search</span>
      <input id="blog-q" name="q" type="search" value="<?= e($q) ?>" placeholder="গাইড খুঁজুন… যেমন: সিভি, PDF, প্রত্যয়ন" aria-label="ব্লগে খুঁজুন">
      <button class="blog-btn" type="submit">খুঁজুন</button>
    </form>
  </div>
</header>

<main class="blog-wrap">
  <nav class="blog-crumb" aria-label="breadcrumb">
    <a href="<?= e(repdoc_url('/')) ?>">হোম</a><span>›</span><a href="<?= e(repdoc_url('blogs/')) ?>">ব্লগ</a>
    <?php if ($category): ?><span>›</span><?= e((string) $category['name_bn']) ?><?php endif; ?>
    <?php if ($tag): ?><span>›</span>#<?= e((string) $tag['name']) ?><?php endif; ?>
    <?php if ($q !== ''): ?><span>›</span>খোঁজ: <?= e($q) ?><?php endif; ?>
  </nav>

  <?php if ($notFound): ?>
    <div class="blog-empty" style="margin:26px 0">
      <h2 style="margin-bottom:8px">দুঃখিত, এই পেজটি পাওয়া যায়নি</h2>
      <p>লিংকটি ভুল হতে পারে বা পোস্টটি সরিয়ে নেওয়া হয়েছে। নিচের জনপ্রিয় লেখাগুলো দেখুন।</p>
      <p style="margin-top:14px"><a class="blog-btn" href="<?= e(repdoc_url('blogs/')) ?>">ব্লগ হোমে যান</a></p>
    </div>
  <?php else: ?>

  <div class="blog-tools">
    <form method="get" action="<?= e(repdoc_url($basePath)) ?>">
      <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
      <select class="blog-sort" name="sort" onchange="this.form.submit()" aria-label="সর্ট">
        <option value="new"<?= $sort === 'new' ? ' selected' : '' ?>>সর্ট: নতুন আগে</option>
        <option value="popular"<?= $sort === 'popular' ? ' selected' : '' ?>>সর্ট: বেশি পড়া আগে</option>
      </select>
    </form>
  </div>

  <?php if ($featured): ?>
  <article class="blog-feat blog-rv">
    <a class="blog-feat-imgw" href="<?= e(repdoc_url('blogs/' . $featured['slug'] . '/')) ?>"><img src="<?= e(repdoc_url((string) $featured['cover_image'])) ?>" alt="<?= e((string) $featured['cover_alt']) ?>" width="1280" height="720" fetchpriority="high"></a>
    <div class="blog-feat-txt">
      <?php if (!empty($featured['cat_name'])): ?><a class="blog-badge" href="<?= e(repdoc_url('blogs/category/' . $featured['cat_slug'] . '/')) ?>"><?= e((string) $featured['cat_name']) ?></a><?php endif; ?>
      <span class="blog-badge blog-badge-g">Featured</span>
      <h2><a href="<?= e(repdoc_url('blogs/' . $featured['slug'] . '/')) ?>"><?= e((string) $featured['title']) ?></a></h2>
      <p><?= e((string) $featured['excerpt']) ?></p>
      <div class="blog-meta">
        <span><span class="material-icons">person</span> Repdoc সম্পাদনা টিম</span>
        <span><span class="material-icons">event</span> <?= e(blog_bn_date((string) $featured['published_at'])) ?></span>
        <span><span class="material-icons">schedule</span> <?= blog_bn_num(blog_reading_minutes((string) $featured['content_html'])) ?> মিনিটে পড়া যাবে</span>
        <span><span class="material-icons">forum</span> <?= blog_bn_num((int) $featured['comment_count']) ?>টি কমেন্ট</span>
      </div>
      <a class="blog-btn blog-btn-green" href="<?= e(repdoc_url('blogs/' . $featured['slug'] . '/')) ?>">পড়ুন <span class="material-icons">arrow_forward</span></a>
    </div>
  </article>
  <?php endif; ?>

  <?php if ($posts): ?>
  <div class="blog-rows" id="blog-grid">
    <?php $rowBase = ($page - 1) * $perPage + ($featured ? 1 : 0); ?>
    <?php foreach ($posts as $i => $p): ?>
    <article class="blog-row blog-rv" data-blog-search="<?= e((string) $p['title'] . ' ' . (string) ($p['cat_name'] ?? '')) ?>">
      <span class="blog-num" aria-hidden="true"><?= blog_bn_num(str_pad((string) ($rowBase + $i + 1), 2, '0', STR_PAD_LEFT)) ?></span>
      <div class="blog-row-txt">
        <?php if (!empty($p['cat_name'])): ?><span><a class="blog-badge" href="<?= e(repdoc_url('blogs/category/' . $p['cat_slug'] . '/')) ?>"><?= e((string) $p['cat_name']) ?></a></span><?php endif; ?>
        <h3><a href="<?= e(repdoc_url('blogs/' . $p['slug'] . '/')) ?>"><?= e((string) $p['title']) ?></a></h3>
        <p><?= e((string) $p['excerpt']) ?></p>
        <div class="blog-meta" style="margin-bottom:4px">
          <span><?= e(blog_bn_date((string) $p['published_at'])) ?></span>
          <span><span class="material-icons">schedule</span> <?= blog_bn_num(blog_reading_minutes((string) $p['content_html'])) ?> মিনিট</span>
          <span><span class="material-icons">forum</span> <?= blog_bn_num((int) $p['comment_count']) ?></span>
          <span><span class="material-icons">visibility</span> <?= blog_bn_num((int) $p['views']) ?></span>
        </div>
        <a class="blog-go" href="<?= e(repdoc_url('blogs/' . $p['slug'] . '/')) ?>">পড়ুন <span class="material-icons">arrow_forward</span></a>
      </div>
      <a class="blog-row-img" href="<?= e(repdoc_url('blogs/' . $p['slug'] . '/')) ?>"><img src="<?= e(repdoc_url((string) $p['cover_image'])) ?>" alt="<?= e((string) $p['cover_alt']) ?>" width="1280" height="720" loading="lazy"></a>
    </article>
    <?php endforeach; ?>
  </div>
  <div class="blog-empty blog-hide" id="blog-empty">এই পেজের কার্ডগুলোতে কিছু মিলছে না — সার্চ বোতামে চাপ দিলে পুরো ব্লগে খুঁজবে।</div>
  <?php elseif ($q !== ''): ?>
  <div class="blog-nosearch">
    <span class="material-icons blog-nosearch-ic">search_off</span>
    <h2>কিছু পাওয়া যায়নি</h2>
    <p>অন্য শব্দ দিয়ে আবার খুঁজুন, অথবা নিচের জনপ্রিয় গাইডগুলো দেখুন।</p>
  </div>
  <?php if ($popular): ?>
  <div class="blog-rows">
    <?php foreach (array_slice($popular, 0, 3) as $i => $p): ?>
    <article class="blog-row blog-rv">
      <span class="blog-num" aria-hidden="true"><?= blog_bn_num(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)) ?></span>
      <div class="blog-row-txt">
        <?php if (!empty($p['cat_name'])): ?><span><a class="blog-badge" href="<?= e(repdoc_url('blogs/category/' . $p['cat_slug'] . '/')) ?>"><?= e((string) $p['cat_name']) ?></a></span><?php endif; ?>
        <h3><a href="<?= e(repdoc_url('blogs/' . $p['slug'] . '/')) ?>"><?= e((string) $p['title']) ?></a></h3>
        <p><?= e((string) $p['excerpt']) ?></p>
        <div class="blog-meta" style="margin-bottom:4px">
          <span><span class="material-icons">visibility</span> <?= blog_bn_num((int) $p['views']) ?> বার পড়া হয়েছে</span>
        </div>
        <a class="blog-go" href="<?= e(repdoc_url('blogs/' . $p['slug'] . '/')) ?>">পড়ুন <span class="material-icons">arrow_forward</span></a>
      </div>
      <a class="blog-row-img" href="<?= e(repdoc_url('blogs/' . $p['slug'] . '/')) ?>"><img src="<?= e(repdoc_url((string) $p['cover_image'])) ?>" alt="<?= e((string) $p['cover_alt']) ?>" width="1280" height="720" loading="lazy"></a>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php else: ?>
  <div class="blog-empty">এখানে এখনো কোনো পোস্ট নেই। শীঘ্রই আসছে — ততক্ষণে অন্য ক্যাটাগরি দেখুন।</div>
  <?php endif; ?>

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

  <div class="blog-grid blog-grid-start" style="margin-top:34px">
    <div class="blog-sidebox blog-rv">
      <h3>জনপ্রিয় পোস্ট</h3>
      <ul>
      <?php foreach ($popular as $p): ?>
        <li><a href="<?= e(repdoc_url('blogs/' . $p['slug'] . '/')) ?>"><?= e((string) $p['title']) ?></a><br><span class="blog-pop-meta"><span class="material-icons" style="font-size:15px">visibility</span> <?= blog_bn_num((int) $p['views']) ?> বার পড়া হয়েছে</span></li>
      <?php endforeach; ?>
      </ul>
    </div>
    <div class="blog-sidebox blog-rv">
      <h3>ক্যাটাগরি</h3>
      <ul>
      <?php foreach ($categories as $c): ?>
        <li><a href="<?= e(repdoc_url('blogs/category/' . $c['slug'] . '/')) ?>"><?= e((string) $c['name_bn']) ?></a> <span class="blog-pop-meta">(<?= blog_bn_num((int) ($c['post_count'] ?? 0)) ?>টি)</span></li>
      <?php endforeach; ?>
      </ul>
      <?php if ($allTags): ?>
      <h3 style="margin-top:18px">ট্যাগ</h3>
      <div class="blog-tagcloud">
        <?php foreach ($allTags as $t): ?><a href="<?= e(repdoc_url('blogs/tag/' . $t['slug'] . '/')) ?>">#<?= e((string) $t['name']) ?></a><?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="blog-cta-box blog-rv">
      <h3>কাজের টুল দরকার?</h3>
      <p>প্রত্যয়ন, সিভি, PDF টুলসসহ সব অপারেটর টুল এক জায়গায় — টেমপ্লেট ডাউনলোড সবার জন্য ফ্রি।</p>
      <a class="blog-btn blog-btn-green" href="<?= e(repdoc_url('/')) ?>#tools">সব টুলস দেখুন <span class="material-icons">arrow_forward</span></a>
    </div>
  </div>

  <div class="blog-cta-band blog-rv">
    <h2>নতুন গাইড এলে সবার আগে জানুন</h2>
    <p>Repdoc ব্লগের RSS ফিড সাবস্ক্রাইব করুন — নতুন পোস্ট প্রকাশ হলেই আপডেট পাবেন।</p>
    <p style="margin-top:16px"><a class="blog-btn blog-btn-ghost" href="<?= e(repdoc_url('blogs/feed.xml')) ?>"><span class="material-icons">rss_feed</span> RSS ফিড</a></p>
  </div>
  <?php endif; ?>
</main>

<?= blog_footer() ?>
<button class="blog-top-btn" id="blog-top-btn" aria-label="ওপরে যান"><span class="material-icons">arrow_upward</span></button>
<script src="<?= e(repdoc_url('blogs/assets/blog.js?v=2')) ?>" defer></script>
</body>
</html>
