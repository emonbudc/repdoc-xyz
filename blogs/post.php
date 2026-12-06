<?php
declare(strict_types=1);

/**
 * Repdoc Blog — single post page (/blogs/<slug>/ via root .htaccess).
 * SEO: unique title/desc (admin meta, else post title/excerpt), canonical
 * on the post URL, OG:image = the post's own cover (absolute), BlogPosting
 * + BreadcrumbList JSON-LD, FAQPage when the body carries a .blog-faq
 * block. No HowTo schema (deprecated — removed site-wide in the
 * 2026-12-02 audit). One H1; the TOC is built from the body's h2/h3.
 *
 * Comments: logged-in users only. First comment per user stays pending
 * until an admin approves one (then auto-approved); >2 links always held.
 * Own comments: editable for 30 minutes, deletable anytime; report button
 * for everyone logged in.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/blog.php';
require_once __DIR__ . '/_chrome.php';

blog_ensure_tables();

$slug = (string) ($_GET['slug'] ?? '');
$post = $slug !== '' ? blog_post_by_slug($slug) : null;

if ($post === null) {
    http_response_code(404);
    $SEO_TITLE = 'পোস্টটি পাওয়া যায়নি — Repdoc ব্লগ';
    $SEO_DESC  = 'দুঃখিত, এই ব্লগ পোস্টটি পাওয়া যায়নি বা সরিয়ে নেওয়া হয়েছে।';
    ?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($SEO_TITLE) ?></title>
<meta name="description" content="<?= e($SEO_DESC) ?>">
<meta name="robots" content="noindex,follow">
<meta name="theme-color" content="#0B1424">
<link rel="canonical" href="<?= e(repdoc_canonical('blogs/')) ?>">
<link rel="alternate" type="application/rss+xml" title="Repdoc ব্লগ — RSS" href="<?= e(repdoc_canonical('blogs/feed.xml')) ?>">
<link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('temp-mail/assets/app.css?v=2')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('blogs/assets/blog.css?v=5')) ?>">
</head>
<body class="blog-page">
<?= blog_topbar() ?>
<main class="blog-wrap">
  <nav class="blog-crumb"><a href="<?= e(repdoc_url('/')) ?>">হোম</a><span>›</span><a href="<?= e(repdoc_url('blogs/')) ?>">ব্লগ</a><span>›</span>পাওয়া যায়নি</nav>
  <div class="blog-empty" style="margin:26px 0 40px">
    <h1 style="margin-bottom:8px">দুঃখিত, এই পোস্টটি পাওয়া যায়নি</h1>
    <p>লিংকটি ভুল হতে পারে বা পোস্টটি সরিয়ে নেওয়া হয়েছে।</p>
    <p style="margin-top:14px"><a class="blog-btn" href="<?= e(repdoc_url('blogs/')) ?>">ব্লগ হোমে যান</a></p>
  </div>
</main>
<?= blog_footer() ?>
</body>
</html>
    <?php
    exit;
}

$postId = (int) $post['id'];
$me = current_user();
$notice = '';
$noticeOk = true;

/* ---------------- comment actions ---------------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['blog_action'] ?? '');
    if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
        $notice = 'নিরাপত্তা যাচাই ব্যর্থ — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
        $noticeOk = false;
    } elseif ($me === null) {
        $notice = 'কমেন্ট করতে আগে লগইন করুন।';
        $noticeOk = false;
    } elseif ($action === 'comment' || $action === 'reply') {
        if (trim((string) ($_POST['website'] ?? '')) !== '') {
            $notice = 'কমেন্ট পাঠানো যায়নি।'; $noticeOk = false; // honeypot
        } elseif (!blog_comment_rate_ok()) {
            $notice = 'অনেকগুলো কমেন্ট পাঠানো হয়েছে — কিছুক্ষণ পর আবার চেষ্টা করুন।';
            $noticeOk = false;
        } else {
            $parentId = $action === 'reply' ? (int) ($_POST['parent_id'] ?? 0) : 0;
            $res = blog_add_comment($postId, (int) $me['id'], $parentId, (string) ($_POST['body'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
            if ($res['ok']) {
                blog_comment_rate_hit();
                $notice = $res['status'] === 'pending'
                    ? 'কমেন্টটি পাঠানো হয়েছে — Admin অনুমোদনের পর এখানে দেখা যাবে।'
                    : 'কমেন্ট প্রকাশিত হয়েছে। ধন্যবাদ!';
                header('Location: ' . repdoc_url('blogs/' . $post['slug'] . '/') . '?notice=' . ($res['status'] === 'pending' ? 'pending' : 'posted') . '#comments');
                exit;
            }
            $notice = $res['error'] !== '' ? $res['error'] : 'কমেন্ট পাঠানো যায়নি।';
            $noticeOk = false;
        }
    } elseif ($action === 'edit') {
        $cid = (int) ($_POST['comment_id'] ?? 0);
        $db = repdoc_db();
        try {
            $st = $db->prepare('SELECT * FROM blog_comments WHERE id = ? AND post_id = ?');
            $st->execute([$cid, $postId]);
            $cm = $st->fetch(PDO::FETCH_ASSOC);
            if ($cm && (int) $cm['user_id'] === (int) $me['id'] && (time() - strtotime((string) $cm['created_at'])) <= 1800) {
                $body = trim((string) ($_POST['body'] ?? ''));
                if ($body !== '' && mb_strlen($body) <= 2000) {
                    $db->prepare('UPDATE blog_comments SET body = ?, edited_at = ? WHERE id = ?')->execute([$body, date('Y-m-d H:i:s'), $cid]);
                    $notice = 'কমেন্ট সম্পাদনা করা হয়েছে।';
                } else { $notice = 'কমেন্ট খালি বা বেশি লম্বা।'; $noticeOk = false; }
            } else { $notice = 'এই কমেন্ট এখন আর সম্পাদনা করা যাবে না (৩০ মিনিট পেরিয়ে গেছে)।'; $noticeOk = false; }
        } catch (Throwable $ex) { $notice = 'সম্পাদনা করা যায়নি।'; $noticeOk = false; }
    } elseif ($action === 'delete') {
        $cid = (int) ($_POST['comment_id'] ?? 0);
        $db = repdoc_db();
        try {
            $st = $db->prepare('SELECT user_id FROM blog_comments WHERE id = ? AND post_id = ?');
            $st->execute([$cid, $postId]);
            $owner = $st->fetchColumn();
            if ($owner !== false && ((int) $owner === (int) $me['id'] || is_admin())) {
                $db->prepare("UPDATE blog_comments SET status = 'deleted' WHERE id = ?")->execute([$cid]);
                $db->prepare("UPDATE blog_comments SET status = 'deleted' WHERE parent_id = ?")->execute([$cid]);
                $notice = 'কমেন্ট মুছে ফেলা হয়েছে।';
            } else { $notice = 'এই কমেন্ট মোছার অনুমতি নেই।'; $noticeOk = false; }
        } catch (Throwable $ex) { $notice = 'মোছা যায়নি।'; $noticeOk = false; }
    } elseif ($action === 'report') {
        $cid = (int) ($_POST['comment_id'] ?? 0);
        $db = repdoc_db();
        try {
            $db->prepare('INSERT INTO blog_comment_reports (comment_id, user_id, reason, created_at) VALUES (?, ?, ?, ?)')
               ->execute([$cid, (int) $me['id'], trim((string) ($_POST['reason'] ?? 'রিপোর্ট')), date('Y-m-d H:i:s')]);
            $notice = 'রিপোর্ট পাঠানো হয়েছে — Admin দেখে ব্যবস্থা নেবেন।';
        } catch (Throwable $ex) { $notice = 'রিপোর্ট পাঠানো যায়নি।'; $noticeOk = false; }
    }
}
if (isset($_GET['notice'])) {
    $notice = $_GET['notice'] === 'pending'
        ? 'কমেন্টটি পাঠানো হয়েছে — Admin অনুমোদনের পর এখানে দেখা যাবে।'
        : 'কমেন্ট প্রকাশিত হয়েছে। ধন্যবাদ!';
    $noticeOk = true;
}

blog_bump_view($postId);
$post['views'] = (int) $post['views'] + 1;

[$contentHtml, $tocItems] = blog_toc(blog_sanitize_html((string) $post['content_html']));
$faqItems = blog_faq_items((string) $post['content_html']);
$tags = blog_post_tags($postId);
$related = blog_related_posts($post);
[$prevPost, $nextPost] = blog_prev_next($post);
$comments = blog_comments_for_post($postId);
$commentTotal = 0;
foreach ($comments as $c) $commentTotal += 1 + count($c['replies']);

$CANON = repdoc_canonical('blogs/' . $post['slug'] . '/');
$SEO_TITLE = trim((string) $post['meta_title']) !== '' ? (string) $post['meta_title'] : (string) $post['title'] . ' — Repdoc ব্লগ';
$SEO_DESC  = trim((string) $post['meta_desc']) !== '' ? (string) $post['meta_desc'] : (string) $post['excerpt'];
$OG_IMAGE  = !empty($post['cover_image']) ? repdoc_canonical((string) $post['cover_image']) : repdoc_canonical('src/assets/image/og-cover.png');
$shareText = rawurlencode((string) $post['title']);
$shareUrl  = rawurlencode($CANON);
$loginUrl  = repdoc_url('public/login/') . '?next=' . rawurlencode('/blogs/' . $post['slug'] . '/');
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
<?php
repdoc_seo_head([
    'title'       => $SEO_TITLE,
    'description' => $SEO_DESC,
    'canonical'   => $CANON,
    'type'        => 'article',
    'locale'      => 'bn_BD',
    'image'       => $OG_IMAGE,
    'modified'    => date('c', (int) strtotime((string) $post['updated_at'])),
]);
$postingLd = [
    '@type'            => 'BlogPosting',
    '@id'              => $CANON . '#post',
    'headline'         => (string) $post['title'],
    'description'      => $SEO_DESC,
    'image'            => $OG_IMAGE,
    'datePublished'    => date('c', (int) strtotime((string) $post['published_at'])),
    'dateModified'     => date('c', (int) strtotime((string) $post['updated_at'])),
    'inLanguage'       => 'bn',
    'author'           => ['@type' => 'Organization', 'name' => 'Repdoc সম্পাদনা টিম', 'url' => repdoc_canonical()],
    'publisher'        => ['@id' => repdoc_canonical() . '#organization'],
    'mainEntityOfPage' => $CANON,
    'articleSection'   => (string) ($post['cat_name'] ?? ''),
    'wordCount'        => (int) str_word_count(strip_tags((string) $post['content_html'])),
];
// Official-links topic (Blog Phase A): the section's .gov.bd sources are
// also cited in the Article schema. Absent entirely without a topic, so
// the head stays byte-identical for posts that don't use the section.
$officialLinks = repdoc_official_links_for($post['official_topic'] ?? null);
if ($officialLinks) {
    $postingLd['citation'] = array_map(static fn($l) => (string) $l['url'], $officialLinks);
}
repdoc_jsonld($postingLd);
$crumbs = [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => repdoc_canonical()],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'ব্লগ', 'item' => repdoc_canonical('blogs/')],
];
if (!empty($post['cat_slug'])) {
    $crumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => (string) $post['cat_name'], 'item' => repdoc_canonical('blogs/category/' . $post['cat_slug'] . '/')];
    $crumbs[] = ['@type' => 'ListItem', 'position' => 4, 'name' => (string) $post['title'], 'item' => $CANON];
} else {
    $crumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => (string) $post['title'], 'item' => $CANON];
}
repdoc_jsonld([
    '@type'           => 'BreadcrumbList',
    '@id'             => $CANON . '#breadcrumb',
    'itemListElement' => $crumbs,
]);
if ($faqItems) {
    $faqEntities = [];
    foreach ($faqItems as $f) {
        $faqEntities[] = ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]];
    }
    repdoc_jsonld([
        '@type'      => 'FAQPage',
        '@id'        => $CANON . '#faq',
        'mainEntity' => $faqEntities,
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

<main class="blog-wrap">
  <nav class="blog-crumb" aria-label="breadcrumb">
    <a href="<?= e(repdoc_url('/')) ?>">হোম</a><span>›</span><a href="<?= e(repdoc_url('blogs/')) ?>">ব্লগ</a>
    <?php if (!empty($post['cat_slug'])): ?><span>›</span><a href="<?= e(repdoc_url('blogs/category/' . $post['cat_slug'] . '/')) ?>"><?= e((string) $post['cat_name']) ?></a><?php endif; ?>
    <span>›</span><?= e(mb_strlen((string) $post['title']) > 60 ? mb_substr((string) $post['title'], 0, 60) . '…' : (string) $post['title']) ?>
  </nav>

  <div class="blog-post-head" style="margin-top:16px">
    <?php if (!empty($post['cat_name'])): ?><a class="blog-badge" href="<?= e(repdoc_url('blogs/category/' . $post['cat_slug'] . '/')) ?>"><?= e((string) $post['cat_name']) ?></a><?php endif; ?>
    <?php if (!empty($post['featured'])): ?><span class="blog-badge blog-badge-g">Featured</span><?php endif; ?>
    <h1><?= e((string) $post['title']) ?></h1>
    <div class="blog-byline">
      <span class="blog-ava">R</span>
      <span><strong>Repdoc সম্পাদনা টিম</strong></span>
      <span><span class="material-icons">event</span> প্রকাশ: <?= e(blog_bn_date((string) $post['published_at'])) ?></span>
      <?php if ((string) $post['updated_at'] !== (string) $post['published_at']): ?>
      <span><span class="material-icons">update</span> হালনাগাদ: <?= e(blog_bn_date((string) $post['updated_at'])) ?></span>
      <?php endif; ?>
      <span><span class="material-icons">schedule</span> <?= blog_bn_num(blog_reading_minutes((string) $post['content_html'])) ?> মিনিটে পড়া যাবে</span>
      <span><span class="material-icons">visibility</span> <?= blog_bn_num((int) $post['views']) ?></span>
      <span><span class="material-icons">forum</span> <?= blog_bn_num($commentTotal) ?>টি কমেন্ট</span>
    </div>
    <?php if (!empty($post['cover_image'])): ?>
    <img class="blog-cover" src="<?= e(repdoc_url((string) $post['cover_image'])) ?>" alt="<?= e((string) $post['cover_alt']) ?>" width="1280" height="720" fetchpriority="high">
    <?php endif; ?>
  </div>

  <div class="blog-postgrid">
    <?php if ($tocItems): ?>
    <aside class="blog-toc" aria-label="সূচিপত্র">
      <b>সূচিপত্র</b>
      <?php foreach ($tocItems as $t): ?>
        <a href="#<?= e($t['id']) ?>"<?= $t['level'] === 3 ? ' class="blog-sub"' : '' ?>><?= e($t['text']) ?></a>
      <?php endforeach; ?>
    </aside>
    <?php else: ?><div></div><?php endif; ?>

    <article class="blog-article">
      <?= $contentHtml ?>

<?php echo repdoc_render_official_links_section($post['official_topic'] ?? null); ?>
      <?php if (!empty($post['related_tool_label']) && !empty($post['related_tool_url'])): ?>
      <aside class="blog-toolcard">
        <div class="blog-toolcard-kick">সংশ্লিষ্ট টুল</div>
        <h2>এবার নিজে বানিয়ে ফেলুন</h2>
        <p>এই গাইডের ধাপগুলো অনুসরণ করে Repdoc CV Maker-এ কয়েক মিনিটেই পেশাদার সিভি তৈরি করুন।</p>
        <a class="blog-btn blog-toolcard-btn" href="<?= e(repdoc_url(ltrim((string) $post['related_tool_url'], '/'))) ?>"><span class="blog-btn-label"><?= e((string) $post['related_tool_label']) ?></span> <span class="material-icons" aria-hidden="true">arrow_forward</span></a>
      </aside>
      <?php endif; ?>

      <div class="blog-share">
        <a class="blog-btn blog-btn-ghost" href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrl ?>" target="_blank" rel="noopener"><span class="material-icons">share</span> Facebook</a>
        <a class="blog-btn blog-btn-ghost" href="https://wa.me/?text=<?= $shareText ?>%20<?= $shareUrl ?>" target="_blank" rel="noopener"><span class="material-icons">chat</span> WhatsApp</a>
        <a class="blog-btn blog-btn-ghost" href="https://t.me/share/url?url=<?= $shareUrl ?>&text=<?= $shareText ?>" target="_blank" rel="noopener"><span class="material-icons">send</span> Telegram</a>
        <button class="blog-btn blog-btn-ghost" id="blog-copy-link" data-url="<?= e($CANON) ?>" type="button"><span class="material-icons">content_copy</span> লিংক কপি</button>
      </div>

      <?php if ($tags): ?>
      <div class="blog-tags">
        <?php foreach ($tags as $t): ?><a class="blog-badge" href="<?= e(repdoc_url('blogs/tag/' . $t['slug'] . '/')) ?>">#<?= e((string) $t['name']) ?></a><?php endforeach; ?>
      </div>
      <?php endif; ?>
    </article>
  </div>

  <?php if ($related): ?>
  <h2 class="blog-sec" style="max-width:1060px;margin-left:auto;margin-right:auto">আরও পড়ুন</h2>
  <div class="blog-rows" style="max-width:1060px;margin:0 auto">
    <?php foreach ($related as $p): ?>
    <article class="blog-row blog-row-nonum blog-rv">
      <div class="blog-row-txt">
        <?php if (!empty($p['cat_name'])): ?><span><a class="blog-badge" href="<?= e(repdoc_url('blogs/category/' . $p['cat_slug'] . '/')) ?>"><?= e((string) $p['cat_name']) ?></a></span><?php endif; ?>
        <h3><a href="<?= e(repdoc_url('blogs/' . $p['slug'] . '/')) ?>"><?= e((string) $p['title']) ?></a></h3>
        <p><?= e((string) $p['excerpt']) ?></p>
        <a class="blog-go" href="<?= e(repdoc_url('blogs/' . $p['slug'] . '/')) ?>">পড়ুন <span class="material-icons">arrow_forward</span></a>
      </div>
      <a class="blog-row-img" href="<?= e(repdoc_url('blogs/' . $p['slug'] . '/')) ?>"><img src="<?= e(repdoc_url((string) $p['cover_image'])) ?>" alt="<?= e((string) $p['cover_alt']) ?>" width="1280" height="720" loading="lazy"></a>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($prevPost || $nextPost): ?>
  <div class="blog-prevnext">
    <div><?php if ($prevPost): ?><a href="<?= e(repdoc_url('blogs/' . $prevPost['slug'] . '/')) ?>"><small><span class="material-icons">arrow_back</span> আগের লেখা</small><b><?= e((string) $prevPost['title']) ?></b></a><?php endif; ?></div>
    <div style="text-align:right"><?php if ($nextPost): ?><a href="<?= e(repdoc_url('blogs/' . $nextPost['slug'] . '/')) ?>"><small>পরের লেখা <span class="material-icons">arrow_forward</span></span><b><?= e((string) $nextPost['title']) ?></b></a><?php endif; ?></div>
  </div>
  <?php endif; ?>

  <section class="blog-comments" id="comments">
    <h2>কমেন্ট (<?= blog_bn_num($commentTotal) ?>)</h2>
    <p style="color:var(--blog-slate);font-size:14.5px">প্রথম কমেন্ট Admin অনুমোদনের পর প্রকাশিত হয়; এরপর থেকে সরাসরি প্রকাশ পায়।</p>

    <?php if ($notice !== ''): ?>
      <div class="blog-notice <?= $noticeOk ? 'blog-notice-ok' : 'blog-notice-err' ?>"><?= e($notice) ?></div>
    <?php endif; ?>

    <?php
    $renderComment = function (array $c, bool $isReply) use ($me, $post) {
        $isAdminAuthor = ($c['user_role'] ?? '') === 'admin';
        $name = $isAdminAuthor ? 'Repdoc সম্পাদনা টিম' : (trim((string) ($c['user_name'] ?? '')) !== '' ? (string) $c['user_name'] : 'ব্যবহারকারী');
        $mine = $me && (int) $c['user_id'] === (int) $me['id'];
        $canEdit = $mine && (time() - strtotime((string) $c['created_at'])) <= 1800;
        ?>
      <div class="blog-cmt">
        <div class="blog-cmt-ava<?= $isAdminAuthor ? ' blog-cmt-ava-admin' : '' ?>"><?= e(mb_substr($name, 0, 1)) ?></div>
        <div class="blog-cmt-box">
          <b><?= e($name) ?></b><?php if ($isAdminAuthor): ?> <span class="blog-badge blog-badge-g">Admin</span><?php endif; ?>
          <time><?= e(blog_bn_date((string) $c['created_at'], true)) ?><?= !empty($c['edited_at']) ? ' (সম্পাদিত)' : '' ?></time>
          <p><?= e((string) $c['body']) ?></p>
          <div class="blog-cmt-actions">
            <?php if ($me && !$isReply): ?><button type="button" data-blog-reply="<?= (int) $c['id'] ?>">রিপ্লাই</button><?php endif; ?>
            <?php if ($canEdit): ?><button type="button" data-blog-reply="edit-<?= (int) $c['id'] ?>">এডিট</button><?php endif; ?>
            <?php if ($mine || is_admin()): ?>
            <form method="post" style="display:inline" onsubmit="return confirm('কমেন্টটি মুছে ফেলতে চান?')">
              <?= csrf_field() ?><input type="hidden" name="blog_action" value="delete"><input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
              <button type="submit">মুছুন</button>
            </form>
            <?php endif; ?>
            <?php if ($me && !$mine): ?>
            <form method="post" style="display:inline" onsubmit="return confirm('এই কমেন্ট রিপোর্ট করতে চান?')">
              <?= csrf_field() ?><input type="hidden" name="blog_action" value="report"><input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
              <button type="submit">রিপোর্ট</button>
            </form>
            <?php endif; ?>
          </div>
          <?php if ($canEdit): ?>
          <form method="post" class="blog-hide" id="blog-reply-edit-<?= (int) $c['id'] ?>" style="margin-top:10px">
            <?= csrf_field() ?><input type="hidden" name="blog_action" value="edit"><input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
            <textarea name="body" maxlength="2000" required><?= e((string) $c['body']) ?></textarea>
            <p style="margin-top:8px"><button class="blog-btn" type="submit">সংরক্ষণ করুন</button></p>
          </form>
          <?php endif; ?>
          <?php if ($me && !$isReply): ?>
          <form method="post" class="blog-hide" id="blog-reply-<?= (int) $c['id'] ?>" style="margin-top:10px">
            <?= csrf_field() ?><input type="hidden" name="blog_action" value="reply"><input type="hidden" name="parent_id" value="<?= (int) $c['id'] ?>">
            <input class="blog-hp" type="text" name="website" tabindex="-1" autocomplete="off">
            <textarea name="body" maxlength="2000" required placeholder="রিপ্লাই লিখুন…"></textarea>
            <p style="margin-top:8px"><button class="blog-btn" type="submit">রিপ্লাই পাঠান</button></p>
          </form>
          <?php endif; ?>
        </div>
      </div>
        <?php
    };
    foreach ($comments as $c) {
        $renderComment($c, false);
        if (!empty($c['replies'])) {
            echo '<div class="blog-cmt-replies">';
            foreach ($c['replies'] as $r) $renderComment($r, true);
            echo '</div>';
        }
    }
    if (!$comments): ?>
      <p style="color:var(--blog-slate);margin-top:14px">এখনো কোনো কমেন্ট নেই — প্রথম কমেন্টটি আপনারই হোক।</p>
    <?php endif; ?>

    <?php if ($me): ?>
    <form method="post" class="blog-cmt-form">
      <?= csrf_field() ?><input type="hidden" name="blog_action" value="comment">
      <input class="blog-hp" type="text" name="website" tabindex="-1" autocomplete="off">
      <label for="blog-body"><strong><?= e((string) ($me['fullname'] ?? 'আপনি')) ?></strong> হিসেবে কমেন্ট করুন</label>
      <textarea id="blog-body" name="body" maxlength="2000" required placeholder="আপনার মতামত বা প্রশ্ন লিখুন…"></textarea>
      <p style="margin-top:10px"><button class="blog-btn blog-btn-green" type="submit"><span class="material-icons">send</span> কমেন্ট পাঠান</button></p>
    </form>
    <?php else: ?>
    <div class="blog-login-cta">
      <p style="margin-bottom:12px">কমেন্ট করতে লগইন করা থাকতে হবে।</p>
      <a class="blog-btn" href="<?= e($loginUrl) ?>">লগইন করুন</a>
      <a class="blog-btn blog-btn-ghost" href="<?= e(repdoc_url('public/register/')) ?>">নতুন অ্যাকাউন্ট</a>
    </div>
    <?php endif; ?>
  </section>
</main>

<?= blog_footer() ?>
<button class="blog-top-btn" id="blog-top-btn" aria-label="ওপরে যান"><span class="material-icons">arrow_upward</span></button>
<script src="<?= e(repdoc_url('blogs/assets/blog.js?v=2')) ?>" defer></script>
</body>
</html>
