<?php
declare(strict_types=1);

/**
 * Repdoc Blog — single post page (/blogs/<slug>/ via root .htaccess).
 * SEO: unique title/desc (admin meta, else post title/excerpt), canonical
 * on the post URL, OG:image = the post's own cover (absolute), BlogPosting
 * + BreadcrumbList JSON-LD, FAQPage when the body carries a .blog-faq
 * block, HowTo when it carries a .blog-howto block, ItemList when it
 * carries a .blog-itemlist block (blog SEO doctrine, 2026-12-06). One H1;
 * the TOC is built from the body's h2 headings.
 *
 * Design: Bento + Contemporary (2026-12-06) — 720px reading column,
 * Noto Serif Bengali body, collapsed-by-default TOC for land guides,
 * directory-style government-links section, quiet related-tool panel,
 * editor box, print view. Comments system and the SEO head are
 * unchanged from the Editorial build (the BlogPosting schema already
 * carried dateModified).
 *
 * Comments: logged-in users only. First comment per user stays pending
 * until an admin approves one (then auto-approved); >2 links always held.
 * Own comments: editable for 30 minutes, deletable anytime; report button
 * for everyone logged in.
 */

// Guest page-cache readiness (same pattern as the homepage): when the
// request carries no session cookie, the visitor is a guest and the
// rendered page contains nothing per-user — so skip the session
// entirely (no Set-Cookie, no no-store limiter) and mark the response
// edge-cacheable for the Cloudflare guest cache rule. Requests WITH
// the cookie keep the exact previous behaviour (session, no-store).
$__postGuestCache = !isset($_COOKIE['repdoc_sid']) || (string) $_COOKIE['repdoc_sid'] === '';
if ($__postGuestCache) {
    define('REPDOC_NO_AUTO_SESSION', true);
}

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
<?php $__fontCss = dirname(__DIR__) . '/src/assets/fonts/fonts.css'; if (is_file($__fontCss)) { echo '<style>/* fonts.css inlined for PageSpeed (self-hosted Anek Bangla + Material Icons subset) */', file_get_contents($__fontCss), '</style>'; } else { echo '<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link href="https://fonts.googleapis.com/icon?family=Material+Icons&display=swap" rel="stylesheet">'; } ?>
<link rel="preload" as="font" type="font/woff2" href="<?= e(repdoc_url('src/assets/fonts/anek-bangla-bengali.woff2')) ?>" crossorigin>
<?php $__cssF = dirname(__DIR__) . '/src/assets/css/tokens.css'; if (is_file($__cssF)) { echo '<style>/* tokens.css inlined for PageSpeed */', file_get_contents($__cssF), '</style>'; } else { echo '<link rel="stylesheet" href="', e(repdoc_url('src/assets/css/tokens.css?v=3')), '">'; } ?>
<?php $__cssF = dirname(__DIR__) . '/temp-mail/assets/app.css'; if (is_file($__cssF)) { echo '<style>/* app.css inlined for PageSpeed */', file_get_contents($__cssF), '</style>'; } else { echo '<link rel="stylesheet" href="', e(repdoc_url('temp-mail/assets/app.css?v=2')), '">'; } ?>
<?php $__cssF = __DIR__ . '/assets/blog.css'; if (is_file($__cssF)) { echo '<style>/* blog.css inlined for PageSpeed */', file_get_contents($__cssF), '</style>'; } else { echo '<link rel="stylesheet" href="', e(repdoc_url('blogs/assets/blog.css?v=11')), '">'; } ?>
</head>
<body class="blog-page">
<?= blog_topbar() ?>
<main class="blog-art-wrap">
  <nav class="blog-crumb" aria-label="breadcrumb"><a href="<?= e(repdoc_url('blogs/')) ?>">ব্লগ</a><span class="material-icons">chevron_right</span><span class="blog-crumb-cur">পাওয়া যায়নি</span></nav>
  <div class="blog-empty" style="margin:26px 0 40px">
    <h1 style="margin-bottom:8px;font-size:24px;color:var(--ink)">দুঃখিত, এই পোস্টটি পাওয়া যায়নি</h1>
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

if ($__postGuestCache && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !headers_sent()) {
    header('Cache-Control: public, max-age=0, s-maxage=3600');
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

$rawContent = blog_strip_expired_grace((string) $post['content_html']);
[$contentHtml, $tocItems] = blog_toc(blog_sanitize_html($rawContent));
$contentHtml = blog_insert_inarticle_ad($contentHtml, blog_ad_inarticle());
$faqItems = blog_faq_items($rawContent);
$howtoSteps = blog_howto_steps($rawContent);
$itemListItems = blog_itemlist_items($rawContent);
$tags = blog_post_tags($postId);
$deedDownload = blog_deed_download((string) $post['slug']);
$showFeeCalc = blog_shows_fee_calculator((string) $post['slug']);
$related = blog_related_posts($post, 4);
[$prevPost, $nextPost] = blog_prev_next($post);
$comments = blog_comments_for_post($postId);
$commentTotal = 0;
foreach ($comments as $c) $commentTotal += 1 + count($c['replies']);


// Related-tool card (owner-approved preview blg-ttul-kaardd-pribhiu, 2026-12-17)
$toolCardHtml = '';
$__cat = (string) ($post['cat_slug'] ?? '');
$__tools = [
    'bdris' => ['name'=>'BDRIS Tools','icon'=>'app_registration','benefit'=>'জন্ম, সংশোধন ও মৃত্যু নিবন্ধনের ফর্ম এক জায়গা থেকে — তথ্য সাজিয়ে সরাসরি আবেদনের জন্য প্রস্তুত করুন।','feats'=>['জন্ম নিবন্ধন ফর্ম','সংশোধন ফর্ম','মৃত্যু নিবন্ধন ফর্ম'],'url'=>'https://tools.repdoc.xyz/tools/bdris-tools/','cta'=>'BDRIS Tools খুলুন','gated'=>true],
    'land' => ['name'=>'ভূমি টুল — মৌজা ও খতিয়ান','icon'=>'map','benefit'=>'মৌজা বেছে দাগ ও খতিয়ানের তথ্য খুঁজুন, নামজারির আগে যাচাই সেরে ফেলুন এক জায়গা থেকে।','feats'=>['মৌজা অনুসন্ধান','খতিয়ান যাচাই','দাগ নম্বর খোঁজা'],'url'=>'https://tools.repdoc.xyz/tools/land/','cta'=>'ভূমি টুল খুলুন','gated'=>false],
    'pdf' => ['name'=>'PDF Tools','icon'=>'picture_as_pdf','benefit'=>'PDF মার্জ, কমপ্রেস ও পেজ সাজানো — দোকানের প্রতিদিনের কাজ মোবাইল থেকেই সেরে ফেলুন।','feats'=>['PDF মার্জ','PDF কমপ্রেস','পেজ সাজানো'],'url'=>repdoc_url('pdf-tools/'),'cta'=>'PDF Tools খুলুন','gated'=>false],
    'cv' => ['name'=>'CV Maker','icon'=>'description','benefit'=>'তথ্য বসালেই প্রফেশনাল ফরম্যাটে CV তৈরি — প্রিন্ট ও PDF দুটোই পাবেন।','feats'=>['রেডি ফরম্যাট','PDF ডাউনলোড','মোবাইল থেকেই হয়'],'url'=>repdoc_url('genaretor/cvmaker/'),'cta'=>'CV Maker খুলুন','gated'=>false],
];
$__map = ['union-parishad'=>'bdris','business-tips'=>'bdris','sarkari-seba'=>'bdris','land-deeds'=>'land','tips'=>'pdf','tool-guide'=>'pdf','updates'=>'cv'];
if (isset($__map[$__cat])) {
    $__t = $__tools[$__map[$__cat]];
    $__isSub = $me !== null && function_exists('user_has_active_subscription') && user_has_active_subscription((int) $me['id']);
    $__guestGated = $__t['gated'] && !$__isSub;
    $__href = $__guestGated ? repdoc_url('public/subscribe/') : $__t['url'];
    $__cta = $__guestGated ? 'সাবস্ক্রিপশন নিন — ৳৪৯৯/মাস থেকে' : $__t['cta'];
    $__note = $__guestGated ? 'সাবস্ক্রিপশন পেজে যাবেন' : ($__t['gated'] ? 'সাবস্ক্রাইবার হিসেবে সরাসরি টুলে যাবেন' : 'সরাসরি টুলে যাবেন');
    $__noteIcon = $__guestGated ? 'lock' : 'open_in_new';
    $__aud = $__isSub ? 'subscriber' : 'guest';
    $__dest = $__guestGated ? 'সাবস্ক্রিপশন পেজ' : $__t['name'];
    $__feats = '';
    foreach ($__t['feats'] as $__f) { $__feats .= '<li><span class="material-icons" aria-hidden="true">check_circle</span>' . e($__f) . '</li>'; }
    $__ga = "if(window.gtag){gtag('event','tool_card_click',{post_category:" . json_encode((string)($post['cat_name'] ?? $__cat), JSON_UNESCAPED_UNICODE) . ",tool_name:" . json_encode($__t['name'], JSON_UNESCAPED_UNICODE) . ",audience:'" . $__aud . "',destination:" . json_encode($__dest, JSON_UNESCAPED_UNICODE) . "});}";
    $toolCardHtml = '<aside class="blog-toolcard" aria-label="সম্পর্কিত টুল: ' . e($__t['name']) . '">'
        . '<span class="blog-toolcard-ic"><span class="material-icons" aria-hidden="true">' . e($__t['icon']) . '</span></span>'
        . '<div class="blog-toolcard-body"><span class="blog-toolcard-eyebrow"><span class="material-icons" aria-hidden="true">handyman</span>সম্পর্কিত টুল</span>'
        . '<h3>' . e($__t['name']) . '</h3><p>' . e($__t['benefit']) . '</p>'
        . '<ul class="blog-toolcard-feats">' . $__feats . '</ul>'
        . '<div class="blog-toolcard-actions"><a class="blog-toolcard-cta" href="' . e($__href) . '" onclick="' . e($__ga) . '">' . e($__cta) . ' <span class="material-icons" aria-hidden="true">arrow_forward</span></a>'
        . '<span class="blog-toolcard-note"><span class="material-icons" aria-hidden="true">' . $__noteIcon . '</span>' . e($__note) . '</span></div></div></aside>';
    // Insert before FAQ inside body when present; else render after official links.
    $__faqPos = strpos($contentHtml, 'blog-faq');
    if ($__faqPos !== false) {
        $__secPos = strrpos(substr($contentHtml, 0, $__faqPos), '<section');
        $__hPos = strrpos(substr($contentHtml, 0, $__faqPos), '<h2');
        $__cut = $__secPos !== false ? $__secPos : $__hPos;
        if ($__cut !== false) {
            $contentHtml = substr($contentHtml, 0, $__cut) . $toolCardHtml . substr($contentHtml, $__cut);
            $toolCardHtml = '';
        }
    }
}

$isLand = (string) ($post['cat_slug'] ?? '') === 'land-deeds';
$tocH2 = array_values(array_filter($tocItems, static fn($t) => (int) $t['level'] === 2));
$showToc = ($isLand || (string) ($post['cat_slug'] ?? '') === 'sarkari-seba') && count($tocH2) >= 3;

$CANON = repdoc_canonical('blogs/' . $post['slug'] . '/');
$SEO_TITLE = trim((string) $post['meta_title']) !== '' ? (string) $post['meta_title'] : (string) $post['title'] . ' — Repdoc ব্লগ';
$SEO_DESC  = blog_strip_expired_grace(trim((string) $post['meta_desc']) !== '' ? (string) $post['meta_desc'] : (string) $post['excerpt']);
$OG_IMAGE  = !empty($post['cover_image']) ? repdoc_canonical((string) $post['cover_image']) : repdoc_canonical('src/assets/image/og-cover.png');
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
if ($howtoSteps) {
    $stepEntities = [];
    foreach ($howtoSteps as $i => $s) {
        $stepEntities[] = ['@type' => 'HowToStep', 'position' => $i + 1, 'name' => $s['name'], 'text' => $s['text']];
    }
    repdoc_jsonld([
        '@type' => 'HowTo',
        '@id'   => $CANON . '#howto',
        'name'  => (string) $post['title'],
        'step'  => $stepEntities,
    ]);
}
if ($itemListItems) {
    $listEntities = [];
    foreach ($itemListItems as $i => $it) {
        $entry = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $it['name']];
        if ($it['url'] !== '') $entry['url'] = $it['url'];
        $listEntities[] = $entry;
    }
    repdoc_jsonld([
        '@type'           => 'ItemList',
        '@id'             => $CANON . '#itemlist',
        'itemListElement' => $listEntities,
    ]);
}
?>
<link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
<?php $__fontCss = dirname(__DIR__) . '/src/assets/fonts/fonts.css'; if (is_file($__fontCss)) { echo '<style>/* fonts.css inlined for PageSpeed (self-hosted Anek Bangla + Material Icons subset) */', file_get_contents($__fontCss), '</style>'; } else { echo '<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link href="https://fonts.googleapis.com/icon?family=Material+Icons&display=swap" rel="stylesheet">'; } ?>
<link rel="preload" as="font" type="font/woff2" href="<?= e(repdoc_url('src/assets/fonts/anek-bangla-bengali.woff2')) ?>" crossorigin>
<link rel="preload" as="font" type="font/woff2" href="<?= e(repdoc_url('src/assets/fonts/noto-serif-bengali-bengali.woff2')) ?>" crossorigin>
<?php if (!empty($post['cover_image'])): $aCov = (string) $post['cover_image']; $aSs = []; foreach ([640, 800, 960] as $w) { $v = str_replace('.webp', '-' . $w . '.webp', $aCov); if ($v !== $aCov && is_file(dirname(__DIR__) . '/' . $v)) $aSs[] = e(repdoc_url($v)) . ' ' . $w . 'w'; } $aSs[] = e(repdoc_url($aCov)) . ' 1280w'; ?>
<link rel="preload" as="image" imagesrcset="<?= implode(', ', $aSs) ?>" imagesizes="(max-width: 760px) 100vw, 720px" fetchpriority="high">
<?php endif; ?>
<?php $__serifCss = dirname(__DIR__) . '/src/assets/fonts/fonts-serif.css'; if (is_file($__serifCss)) { echo '<style>/* fonts-serif.css inlined for PageSpeed (self-hosted Noto Serif Bengali) */', file_get_contents($__serifCss), '</style>'; } else { echo '<link rel="stylesheet" href="', e(repdoc_url('src/assets/fonts/fonts-serif.css')), '">'; } ?>
<?php $__cssF = dirname(__DIR__) . '/src/assets/css/tokens.css'; if (is_file($__cssF)) { echo '<style>/* tokens.css inlined for PageSpeed */', file_get_contents($__cssF), '</style>'; } else { echo '<link rel="stylesheet" href="', e(repdoc_url('src/assets/css/tokens.css?v=3')), '">'; } ?>
<?php $__cssF = dirname(__DIR__) . '/temp-mail/assets/app.css'; if (is_file($__cssF)) { echo '<style>/* app.css inlined for PageSpeed */', file_get_contents($__cssF), '</style>'; } else { echo '<link rel="stylesheet" href="', e(repdoc_url('temp-mail/assets/app.css?v=2')), '">'; } ?>
<?php $__cssF = __DIR__ . '/assets/blog.css'; if (is_file($__cssF)) { echo '<style>/* blog.css inlined for PageSpeed */', file_get_contents($__cssF), '</style>'; } else { echo '<link rel="stylesheet" href="', e(repdoc_url('blogs/assets/blog.css?v=11')), '">'; } ?>
</head>
<body class="blog-page">
<div class="blog-progress" id="blog-progress"></div>
<?= blog_topbar() ?>

<main class="blog-art-wrap">
  <div class="blog-art-top">
    <a class="blog-art-btn blog-art-back" href="<?= e(repdoc_url('blogs/')) ?>"><span class="material-icons">arrow_back</span> সব পোস্টে ফিরুন</a>
    <button class="blog-art-btn blog-art-print" type="button" onclick="window.print()"><span class="material-icons">print</span> প্রিন্ট করুন</button>
  </div>

  <nav class="blog-crumb" aria-label="breadcrumb">
    <a href="<?= e(repdoc_url('blogs/')) ?>">ব্লগ</a><span class="material-icons">chevron_right</span>
    <?php if (!empty($post['cat_slug'])): ?><a class="blog-crumb-cat" href="<?= e(repdoc_url('blogs/category/' . $post['cat_slug'] . '/')) ?>"><?= e((string) $post['cat_name']) ?></a><span class="material-icons">chevron_right</span><?php endif; ?>
    <span class="blog-crumb-cur"><?= e((string) $post['title']) ?></span>
  </nav>

  <?php if (!empty($post['cover_image'])): ?>
  <img class="blog-art-cover" src="<?= e(repdoc_url((string) $post['cover_image'])) ?>"<?php if (!empty($aSs)): ?> srcset="<?= implode(', ', $aSs) ?>" sizes="(max-width: 760px) 100vw, 720px"<?php endif; ?> alt="<?= e((string) $post['cover_alt']) ?>" width="1280" height="720" fetchpriority="high">
  <?php endif; ?>

  <article class="blog-art-body<?= $isLand ? ' blog-land' : '' ?>">
    <h1><?= e((string) $post['title']) ?></h1>
    <div class="blog-art-meta">
      <?php if (!empty($post['cat_name'])): ?><span><span class="material-icons">folder_open</span> <a href="<?= e(repdoc_url('blogs/category/' . $post['cat_slug'] . '/')) ?>"><?= e((string) $post['cat_name']) ?></a></span><?php endif; ?>
      <span><span class="material-icons">calendar_today</span> প্রকাশ: <?= e(blog_bn_date((string) $post['published_at'])) ?></span>
      <span><span class="material-icons">update</span> সর্বশেষ আপডেট: <?= e(blog_bn_date((string) $post['updated_at'])) ?></span>
      <span><span class="material-icons">schedule</span> <?= blog_bn_num(blog_reading_minutes((string) $post['content_html'])) ?> মিনিটে পড়ুন</span>
      <span><span class="material-icons">edit_note</span> সম্পাদনা: Repdoc সম্পাদনা টিম</span>
    </div>

    <?php if ($showToc): ?>
    <div class="blog-tocbox blog-toc-closed">
      <button class="blog-toc-head" type="button" aria-expanded="false">
        <span class="material-icons">list_alt</span><b>এই গাইডে যা যা আছে</b>
        <span class="blog-toc-count"><?= blog_bn_num(count($tocH2)) ?>টি অংশ</span>
        <span class="material-icons blog-toc-chev">expand_more</span>
      </button>
      <div class="blog-toc-body"><div>
        <ol>
          <?php foreach ($tocH2 as $t): ?>
          <li><a href="#<?= e($t['id']) ?>"><?= e($t['text']) ?></a></li>
          <?php endforeach; ?>
        </ol>
      </div></div>
    </div>
    <noscript><style>.blog-tocbox.blog-toc-closed .blog-toc-body{grid-template-rows:1fr}.blog-tocbox.blog-toc-closed .blog-toc-chev{display:none}</style></noscript>
    <?php endif; ?>

    <div class="blog-prose">
      <?= $contentHtml ?>
    </div>

    <?php if ($deedDownload !== null): ?>
    <aside class="blog-dl" aria-label="টেমপ্লেট ডাউনলোড">
      <div class="blog-dl-head">
        <span class="blog-dl-badge"><span class="material-icons" aria-hidden="true">download</span></span>
        <div class="blog-dl-headtxt">
          <h2>এই দলিলের Word ফরম্যাট ডাউনলোড করুন</h2>
          <p><?= $me !== null
              ? 'গাইডে বর্ণিত ফরম্যাটটি Word ফাইলে — বাটনে ক্লিক করে সরাসরি ডাউনলোড করুন।'
              : 'গাইডে বর্ণিত ফরম্যাটটি Word ফাইলে — বাটনে ক্লিক করুন, ১৫ সেকেন্ডের ছোট বিজ্ঞাপনের পর শর্তসহ ফ্রিতে ডাউনলোড হবে (দিনে সর্বোচ্চ ৫টি), লগ ইন লাগবে না।' ?></p>
        </div>
      </div>
      <div class="blog-dl-btns">
        <a class="blog-dl-btn blog-dl-btn-main" href="<?= e($deedDownload['url']) ?>"><span class="material-icons" aria-hidden="true">download</span> Word ডাউনলোড — Unicode</a>
        <?php if ($deedDownload['bijoy_url'] !== null): ?>
        <a class="blog-dl-btn" href="<?= e($deedDownload['bijoy_url']) ?>"><span class="material-icons" aria-hidden="true">download</span> বিজয় ফন্ট সংস্করণ — ডাউনলোড</a>
        <?php endif; ?>
      </div>
      <?php if ($deedDownload['bijoy_url'] !== null): ?>
      <p class="blog-dl-note">ইউনিকোড সংস্করণটি আধুনিক Word, মোবাইল ও যেকোনো ডিভাইসে সরাসরি খুলবে। যারা Bijoy কীবোর্ড ও SutonnyMJ ফন্টে কাজ করেন, তাদের জন্য বিজয় সংস্করণটি — দুই ফাইলের লেখা ও কাঠামো একই। <a href="<?= e($deedDownload['showcase_url']) ?>">টেমপ্লেট পেজে বিস্তারিত দেখুন</a></p>
      <?php endif; ?>
    </aside>
    <?php endif; ?>

    <?php if ($showFeeCalc): ?>
    <aside class="blog-dl" aria-label="দলিল রেজিস্ট্রি খরচ ক্যালকুলেটর">
      <div class="blog-dl-head">
        <span class="blog-dl-badge"><span class="material-icons" aria-hidden="true">receipt_long</span></span>
        <div class="blog-dl-headtxt">
          <h2>দলিল রেজিস্ট্রি খরচের হিসাব করুন</h2>
          <p>দলিলের মূল্য ও এলাকা দিলেই স্ট্যাম্প শুল্ক, রেজিস্ট্রেশন ফি, স্থানীয় সরকার করসহ খাত অনুযায়ী আনুমানিক মোট খরচ — নিবন্ধন অধিদপ্তরের হার তালিকা অনুযায়ী।</p>
        </div>
      </div>
      <div class="blog-dl-btns">
        <a class="blog-dl-btn blog-dl-btn-main" href="<?= e(repdoc_url('fee-calculator/')) ?>"><span class="material-icons" aria-hidden="true">receipt_long</span> ফি ক্যালকুলেটর খুলুন</a>
      </div>
    </aside>
    <?php endif; ?>

    <?php echo repdoc_render_official_links_section($post['official_topic'] ?? null); ?>
    <?= $toolCardHtml ?>

    <?php if ($tags): ?>
    <div class="blog-tagsrow">
      <?php foreach ($tags as $t): ?><a href="<?= e(repdoc_url('blogs/tag/' . $t['slug'] . '/')) ?>">#<?= e((string) $t['name']) ?></a><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </article>

  <?php if ($related): ?>
  <section class="blog-relblock">
    <h2><span class="blog-rel-ic"><span class="material-icons">auto_stories</span></span> আরও পড়ুন</h2>
    <?php foreach ($related as $p): ?>
    <?php $rCover = (string) $p['cover_image']; $rCover640 = str_replace('.webp', '-640.webp', $rCover); $rHas640 = $rCover640 !== $rCover && is_file(dirname(__DIR__) . '/' . $rCover640); ?>
    <a class="blog-rel-item" href="<?= e(repdoc_url('blogs/' . $p['slug'] . '/')) ?>">
      <img src="<?= e(repdoc_url($rCover)) ?>"<?php if ($rHas640): ?> srcset="<?= e(repdoc_url($rCover640)) ?> 640w, <?= e(repdoc_url($rCover)) ?> 1280w" sizes="160px"<?php endif; ?> alt="<?= e((string) $p['cover_alt']) ?>" width="1280" height="720" loading="lazy">
      <span><b><?= e((string) $p['title']) ?></b><small><?= e((string) ($p['cat_name'] ?? '')) ?> · <?= blog_bn_num(blog_reading_minutes((string) $p['content_html'])) ?> মিনিটে পড়ুন</small></span>
    </a>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if ($prevPost || $nextPost): ?>
  <nav class="blog-prevnext" aria-label="আগের ও পরের পোস্ট">
    <?php if ($prevPost): ?>
    <a class="blog-pn" href="<?= e(repdoc_url('blogs/' . $prevPost['slug'] . '/')) ?>"><small><span class="material-icons">arrow_back</span> আগের পোস্ট</small><b><?= e((string) $prevPost['title']) ?></b></a>
    <?php else: ?><span class="blog-pn blog-pn-empty" aria-hidden="true"></span><?php endif; ?>
    <?php if ($nextPost): ?>
    <a class="blog-pn blog-pn-next" href="<?= e(repdoc_url('blogs/' . $nextPost['slug'] . '/')) ?>"><small>পরের পোস্ট <span class="material-icons">arrow_forward</span></small><b><?= e((string) $nextPost['title']) ?></b></a>
    <?php else: ?><span class="blog-pn blog-pn-empty" aria-hidden="true"></span><?php endif; ?>
  </nav>
  <?php endif; ?>

  <aside class="blog-editorbox">
    <span class="blog-editorbox-ic"><span class="material-icons">verified</span></span>
    <div>
      <b>সম্পাদনা: Repdoc সম্পাদনা টিম</b>
      <div class="blog-editorbox-dates">
        <span><span class="material-icons">calendar_today</span> প্রকাশ: <b><?= e(blog_bn_date((string) $post['published_at'])) ?></b></span>
        <span><span class="material-icons">update</span> সর্বশেষ যাচাই ও আপডেট: <b><?= e(blog_bn_date((string) $post['updated_at'])) ?></b></span>
      </div>
    </div>
  </aside>

  <section class="blog-comments" id="comments">
    <h2><span class="blog-rel-ic"><span class="material-icons">forum</span></span> কমেন্ট (<?= blog_bn_num($commentTotal) ?>)</h2>
    <p class="blog-cmt-note">প্রথম কমেন্ট Admin অনুমোদনের পর প্রকাশিত হয়; এরপর থেকে সরাসরি প্রকাশ পায়।</p>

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
      <p style="color:var(--muted);margin-top:14px">এখনো কোনো কমেন্ট নেই — প্রথম কমেন্টটি আপনারই হোক।</p>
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
<script src="<?= e(repdoc_url('blogs/assets/blog.js?v=7')) ?>" defer></script>
</body>
</html>
