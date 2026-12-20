<?php
declare(strict_types=1);

/**
 * Repdoc — single template landing page.
 *
 * Route: /showcase/{format}/{slug}/ → showcase/template.php?type=…&slug=…
 * (see .htaccess). Public and indexable: the preview, description and file
 * facts are visible; the download runs through the hub's free 15-second
 * ad gate with a daily cap — no login needed.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/filemeta.php';
require_once dirname(__DIR__) . '/src/catalog.php';
require_once dirname(__DIR__) . '/src/downloadgate.php';
require_once dirname(__DIR__) . '/src/officefiles_topics.php';

$type   = is_string($_GET['type'] ?? null) ? strtolower(trim($_GET['type'])) : '';
$slug   = is_string($_GET['slug'] ?? null) ? strtolower(trim($_GET['slug'])) : '';
$FORMATS = repdoc_template_formats();

if (!isset($FORMATS[$type]) || $slug === '') {
    require REPDOC_ROOT . '/404.php';
    exit;
}

$row = repdoc_template_find_by_slug($type, $slug);
if ($row === null) {
    require REPDOC_ROOT . '/404.php';
    exit;
}

// Bijoy consolidation (2026-12-06): a -bijoy showcase URL 301s to its
// Unicode base page, which offers both files as downloads. Fires only
// when the base page genuinely exists. (Done here rather than in
// .htaccess: this host's LiteSpeed does not honour RewriteCond file
// checks with rule backreferences, so the config rule never fired.)
if (str_ends_with($slug, '-bijoy')) {
    $baseRow = repdoc_template_find_by_slug($type, substr($slug, 0, -6));
    if ($baseRow !== null) {
        header('Location: ' . (string) $baseRow['canonical'], true, 301);
        exit;
    }
}

$meta        = $FORMATS[$type];
$title       = (string) $row['title'];
$description = (string) $row['description'];
$canonical   = (string) $row['canonical'];
$showcaseUrl = repdoc_url('showcase/');
$hubUrl      = repdoc_url($meta['hub'] . '/');
$homeUrl     = repdoc_url('/');
$loginUrl    = repdoc_url('public/login/');
$applyUrl    = repdoc_url('Entrepreneur/apply/');
$nextPath    = '/' . (string) $row['path'];

$currentUser = current_user();
$dashUrl     = $currentUser !== null ? repdoc_panel_home() : $loginUrl;
$userBalance = $currentUser !== null ? (int) user_balance((int) $currentUser['id']) : 0;

$seoTitle = repdoc_template_meta_title($title, (string) $meta['full'], $description, $type, $slug);
$seoDesc  = repdoc_template_meta_description($description, (string) $meta['full'], $type, $slug);
$social   = repdoc_template_social_image($row);

// Keyword plan (2026-12-06): placement of this file's planned phrases —
// primary in the usage note + document schema, Bangla synonym variants
// (Tier B) in the About copy, one download-intent phrase in the preview
// alt. Banglish/English variants never enter Bangla body sentences.
$kwEntry   = repdoc_template_keyword_entry($type, $slug);
$kwPrimary = $kwEntry !== null ? trim((string) ($kwEntry['primary'] ?? '')) : '';

$kwBodyVariants = [];
$kwAltPhrase    = '';
if ($kwEntry !== null && is_array($kwEntry['keywords'] ?? null)) {
    $kwMetaUsed = [];
    if (is_array($kwEntry['secondary'] ?? null)) {
        foreach ($kwEntry['secondary'] as $usedPhrase) {
            $kwMetaUsed[] = trim((string) $usedPhrase);
        }
    }
    foreach ($kwEntry['keywords'] as $phrase) {
        $phrase = trim((string) $phrase);
        if ($phrase === '') continue;
        if ($kwAltPhrase === ''
            && preg_match('/\p{Bengali}/u', $phrase)
            && str_ends_with($phrase, 'ডাউনলোড')
            && !str_contains($phrase, 'ফ্রি')) {
            $kwAltPhrase = $phrase;
        }
        if (count($kwBodyVariants) >= 2) continue;
        if ($phrase === $kwPrimary) continue;
        if (!preg_match('/\p{Bengali}/u', $phrase)) continue;
        if (preg_match('/[A-Za-z]{3,}/', $phrase)) continue;
        if (str_contains($phrase, 'ডাউনলোড')) continue;
        if (in_array($phrase, $kwMetaUsed, true)) continue;
        $kwBodyVariants[] = $phrase;
    }
}

$docDescription = $description;
if ($kwPrimary !== '') {
    $docDescription = $description . ' এই ফাইলটি ' . $kwPrimary . ' হিসেবে শর্তসহ ফ্রি ডাউনলোড করা যায় (দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর)।';
}

$extLabel  = strtoupper((string) $row['ext']);
$mime      = repdoc_template_mime($type, (string) $row['ext']);
$sizeLabel = repdoc_catalog_human_size((int) $row['size']);
$dateLabel = repdoc_catalog_date((int) $row['mtime']);
$modified  = date('c', (int) $row['mtime']);
$steps     = repdoc_template_usage_steps($type);
$related   = repdoc_template_related($type, (string) $row['name'], 6);

// Free ad-gated downloads (2026-11-24): guests use the same endpoint —
// it runs the 15-second gate and the daily cap; no login wall here.
$downloadUrl = repdoc_url($meta['hub'] . '/download.php') . '?type=' . rawurlencode($type) . '&file=' . rawurlencode((string) $row['name']);

// Bijoy consolidation (2026-12-06): when a Bijoy (SutonnyMJ) sibling
// file is published for this template, this page offers it as a second
// download through the same gate (the gate keys per file, so each file
// keeps its own gate/cap behaviour); the sibling's own showcase URL
// 301s here (see the redirect at the top of this file).
$bijoyRow = repdoc_template_bijoy_sibling($type, $slug);
$bijoyDownloadUrl = $bijoyRow !== null
    ? repdoc_url($meta['hub'] . '/download.php') . '?type=' . rawurlencode($type) . '&file=' . rawurlencode((string) $bijoyRow['name'])
    : '';

$crumbFormat = $type === 'word' || $type === 'excel' || $type === 'ppt' ? 'MS Office ফাইল' : 'PSD / AI / PLP ফাইল';

$ogImage = $social['url'];
$ogWidth = $social['width'];
$ogHeight = $social['height'];

// Topical social cards (2026-11-27): templates without a per-file
// thumbnail used to share the generic cover — give them the templates
// card, or the CV card for cv-* templates.
if (str_ends_with((string) $ogImage, '/src/assets/image/og-cover.png')) {
    $ogImage  = repdoc_canonical('src/assets/image/' . (str_starts_with($slug, 'cv-') ? 'og-cv.png' : 'og-templates.png'));
    $ogWidth  = 1200;
    $ogHeight = 630;
}

// ── Redesign (2026-12-11, preview-exact) display data ──────────
// Visible H1 = Bangla subject (same derivation as the meta title,
// minus its suffix); the English filename moves to a small line.
$h1Subject = null;
$kwTitle = $kwEntry !== null ? trim((string) ($kwEntry['title'] ?? '')) : '';
if ($kwTitle !== '') {
    $h1Subject = trim((string) preg_split('/\s+—\s+/u', $kwTitle, 2)[0]);
}
if ($h1Subject === null || $h1Subject === '') {
    $h1Subject = repdoc_template_title_overrides()[$type . ':' . $slug] ?? null;
}
if (($h1Subject === null || $h1Subject === '')
    && preg_match('/\p{Bengali}/u', $title) && !preg_match('/[A-Za-z]{3,}/', $title)) {
    $h1Subject = $title;
}
if ($h1Subject === null || $h1Subject === '') {
    $h1Subject = repdoc_template_bangla_subject($description) ?? $title;
}
$fileName = (string) $row['name'];
$heroImg = !empty($row['thumb'])
    ? (string) $row['thumb']
    : repdoc_office_topic_img(repdoc_office_topic($fileName, $title . ' ' . $description));
$heroAlt = $title . ' — ' . (string) $meta['full'] . ' টেমপ্লেট প্রিভিউ'
    . ($kwAltPhrase !== '' ? ' — ' . $kwAltPhrase : '');
$isSubscriber = $currentUser !== null
    && (is_admin() || user_has_active_subscription((int) $currentUser['id']));
$freeLeft = $isSubscriber ? null : repdoc_download_gate_remaining_free();
$bn = static fn (int $n): string => repdoc_catalog_bn_digits((string) $n);

// Related guide card (suggestion 6): first guide-kind link, with the
// real blog post's title/excerpt/reading time when it is a blog guide.
$guideLinks = repdoc_template_guide_links($type, $slug);
$guideCard = null;
$extraLinks = [];
foreach ($guideLinks as $gl) {
    if ($guideCard === null && ($gl['kind'] ?? '') === 'guide') {
        $guideCard = ['url' => (string) $gl['url'], 'title' => (string) $gl['anchor'],
                      'excerpt' => '', 'minutes' => 0, 'kicker' => 'বাংলা গাইড থেকে'];
        if (preg_match('#/sonod/([a-z0-9-]+)/#', (string) $gl['url'], $m)) {
            // Sonod guide card (2026-12-12): real guide title, summary
            // and reading time, same as blog guides already show.
            require_once dirname(__DIR__) . '/sonod/_ui.php';
            $sonodGuide = repdoc_sonod_guide($m[1]);
            if ($sonodGuide !== null) {
                $guideCard['title'] = (string) $sonodGuide['title'];
                $guideCard['excerpt'] = repdoc_template_trim((string) $sonodGuide['desc'], 170);
                $guideCard['minutes'] = repdoc_sonod_reading_minutes($sonodGuide);
            }
        } elseif (preg_match('#/blogs/([a-z0-9-]+)/#', (string) $gl['url'], $m)) {
            require_once dirname(__DIR__) . '/src/blog.php';
            $post = blog_post_by_slug($m[1]);
            if ($post !== null) {
                $guideCard['title'] = (string) ($post['title'] ?? $guideCard['title']);
                $guideCard['excerpt'] = trim((string) ($post['excerpt'] ?? ''));
                $guideCard['minutes'] = blog_reading_minutes((string) ($post['content_html'] ?? ''));
                $guideCard['kicker'] = 'ব্লগ গাইড থেকে';
            }
        }
    } else {
        $extraLinks[] = $gl;
    }
}
$related = array_slice($related, 0, 4);

// Real library counts for the sidebar (was a hardcoded, stale number).
$__allFiles = repdoc_template_files();
$totalTemplates = count($__allFiles);
$__typeCounts = [];
foreach ($__allFiles as $__f) { $__typeCounts[$__f['type']] = ($__typeCounts[$__f['type']] ?? 0) + 1; }
$__officePresent = array_filter(['word', 'excel', 'ppt'], static fn (string $k): bool => ($__typeCounts[$k] ?? 0) > 0);
$__designPresent = array_filter(['psd', 'ai', 'plp'], static fn (string $k): bool => ($__typeCounts[$k] ?? 0) > 0);
$__labelOf = static fn (string $k): string => (string) ($FORMATS[$k]['label'] ?? strtoupper($k));
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($seoTitle) ?></title>
    <meta name="description" content="<?= e($seoDesc) ?>">
    <meta name="theme-color" content="#F4F7FC">
    <?php
    repdoc_seo_head([
        'title'       => $seoTitle,
        'description' => $seoDesc,
        'canonical'   => $canonical,
        'type'        => 'article',
        'image'       => $ogImage,
        'imageWidth'  => $ogWidth,
        'imageHeight' => $ogHeight,
        'imageAlt'    => $social['alt'],
        'twitterCard' => ($ogWidth !== null && $ogWidth >= 600) ? 'summary_large_image' : 'summary',
        'modified'    => $modified,
        'locale'      => 'bn_BD',
    ]);
    repdoc_jsonld([
        '@type'       => 'ItemPage',
        '@id'         => $canonical . '#page',
        'name'        => $seoTitle,
        'url'         => $canonical,
        'description' => $seoDesc,
        'inLanguage'  => 'bn',
        'isPartOf'    => ['@id' => repdoc_canonical() . '#website'],
        'breadcrumb'  => ['@id' => $canonical . '#breadcrumb'],
        'mainEntity'  => ['@id' => $canonical . '#document'],
    ]);
    repdoc_jsonld([
        '@type'               => 'DigitalDocument',
        '@id'                 => $canonical . '#document',
        'name'                => $title,
        'description'         => $docDescription,
        'url'                 => $canonical,
        'encodingFormat'      => $mime,
        'fileFormat'          => $mime,
        'contentSize'         => (int) $row['size'],
        'dateModified'        => $modified,
        'thumbnailUrl'        => $ogImage,
        'image'               => $ogImage,
        'inLanguage'          => 'bn',
        'isAccessibleForFree' => true,
        'isPartOf'            => ['@id' => repdoc_canonical($meta['hub'] . '/') . '#files'],
        'provider'            => ['@id' => repdoc_canonical() . '#org'],
    ]);
    // HowTo schema from the visible usage steps (2026-12-12).
    repdoc_jsonld([
        '@type'       => 'HowTo',
        '@id'         => $canonical . '#howto',
        'name'        => $h1Subject . ' — ব্যবহারের নিয়ম',
        'description' => $seoDesc,
        'inLanguage'  => 'bn',
        'step'        => array_map(
            static fn (int $i, string $step): array => [
                '@type'    => 'HowToStep',
                'position' => $i + 1,
                'text'     => $step,
            ],
            array_keys($steps),
            $steps
        ),
    ]);
    repdoc_jsonld([
        '@type'           => 'BreadcrumbList',
        '@id'             => $canonical . '#breadcrumb',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => repdoc_canonical()],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'টেমপ্লেট শোকেস', 'item' => repdoc_canonical('showcase/')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $crumbFormat, 'item' => repdoc_canonical($meta['hub'] . '/')],
            ['@type' => 'ListItem', 'position' => 4, 'name' => $title, 'item' => $canonical],
        ],
    ]);
    ?>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(repdoc_url('public/icon-192.png')) ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= e(repdoc_url('public/icon-512.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/shell.css?v=10')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/home.css?v=6')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/catalog.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/template.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/public-theme.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=10')) ?>">
    <script src="<?= e(repdoc_url('src/assets/js/catalog.js?v=1')) ?>" defer></script>
    <script src="<?= e(repdoc_url('src/assets/js/template.js?v=1')) ?>" defer></script>
    <style>
    :root{--pub-font:'Anek Bangla',system-ui,sans-serif;--pub-heading:'Anek Bangla',system-ui,sans-serif;--pub-mono:'Anek Bangla',ui-monospace,monospace;--font-sans:var(--pub-font);--font-heading:var(--pub-heading);--font-mono:var(--pub-mono)}
    .tpl-dl-btn,.tpl-bijoy-btn,.tpl-gate-cancel,.tpl-sub-btn{min-height:44px}
    </style>
</head>
<body class="catalog-page tpl-page">
    <a class="skip-link" href="#tpl-main">টেমপ্লেটের বিবরণে যান</a>
    <?php
    repdoc_catalog_sprite();
    repdoc_catalog_header([
        'home'      => $homeUrl,
        'login'     => $loginUrl,
        'apply'     => $applyUrl,
        'dashboard' => $dashUrl,
        'user'      => $currentUser,
        'balance'   => $userBalance,
        'active'    => 'showcase',
    ]);
    ?>

    <main id="tpl-main" class="tpl-main-wrap">
        <div class="container tpl-wrap">
            <nav class="tpl-crumbs" aria-label="ব্রেডক্রাম্ব">
                <ol>
                    <li><a href="<?= e($homeUrl) ?>">হোম</a></li>
                    <li><a href="<?= e($showcaseUrl) ?>">টেমপ্লেট শোকেস</a></li>
                    <li><a href="<?= e($hubUrl) ?>"><?= e($crumbFormat) ?></a></li>
                    <li aria-current="page"><?= e($h1Subject) ?></li>
                </ol>
            </nav>

            <section class="tpl-hero" aria-labelledby="tplTitle">
                <div class="tpl-hero-main">
                    <p class="tpl-badge">
                        <span class="tpl-badge-w" aria-hidden="true"><?= e(mb_substr((string) $meta['label'], 0, 1, 'UTF-8')) ?></span>
                        <?= e((string) $meta['full']) ?> · <?= e($extLabel) ?>
                    </p>
                    <p class="tpl-meta">
                        <span>ফরম্যাট <strong><?= e((string) $meta['full']) ?></strong></span>
                        <span>সাইজ <strong><?= e($sizeLabel) ?></strong></span>
                        <span>হালনাগাদ <strong><?= e($dateLabel) ?></strong></span>
                    </p>
                    <h1 id="tplTitle" class="tpl-title"><?= e($h1Subject) ?></h1>
                    <?php if ($fileName !== $h1Subject): ?>
                    <p class="tpl-filename">ফাইলের নাম: <?= e($fileName) ?></p>
                    <?php endif; ?>
                    <p class="tpl-lead"><?= e($description) ?></p>

                    <div class="tpl-cta-row">
                        <?php if ($isSubscriber): ?>
                        <a class="tpl-dl-btn" data-dl-btn data-dl-mode="direct" href="<?= e($downloadUrl) ?>">
                            <span class="material-icons" aria-hidden="true">file_download</span>
                            <span data-dl-label>ডাউনলোড করুন</span>
                        </a>
                        <p class="tpl-cta-note"><?= $currentUser !== null && is_admin()
                            ? 'অ্যাডমিন অ্যাকাউন্ট — সরাসরি ডাউনলোড হবে, কোনো অপেক্ষা নয়।'
                            : 'সাবস্ক্রাইবার — সরাসরি ডাউনলোড হবে, কোনো অপেক্ষা নয়।' ?></p>
                        <?php elseif ($freeLeft !== null && $freeLeft <= 0): ?>
                        <button type="button" class="tpl-dl-btn is-limit" data-dl-btn disabled aria-disabled="true">
                            <span class="material-icons" aria-hidden="true">lock</span>
                            <span data-dl-label>আজকের ফ্রি সীমা শেষ</span>
                        </button>
                        <p class="tpl-cta-note">আজকের ফ্রি ডাউনলোড শেষ — আগামীকাল আবার পাবেন। সাবস্ক্রাইবার হলে সীমা ছাড়াই ডাউনলোড।</p>
                        <?php else: ?>
                        <button type="button" class="tpl-dl-btn" data-dl-btn data-dl-mode="gate"
                                data-gate-url="<?= e($downloadUrl) ?>" data-free-left="<?= (int) $freeLeft ?>">
                            <span class="material-icons" aria-hidden="true">file_download</span>
                            <span data-dl-label>শর্তসহ ফ্রি ডাউনলোড</span>
                        </button>
                        <p class="tpl-cta-note" data-free-note>
                            <strong>আজ আর <?= e($bn((int) $freeLeft)) ?>টি ফ্রি ডাউনলোড বাকি</strong> (দিনে সর্বোচ্চ ৫টি)<br>
                            ১৫ সেকেন্ডের বিজ্ঞাপন-গেটের পর ফাইলটি নামবে — লগ ইন লাগবে না।
                        </p>
                        <?php endif; ?>
                    </div>

                    <?php if ($bijoyRow !== null): ?>
                    <div class="tpl-bijoy">
                        <?php if ($isSubscriber): ?>
                        <a class="tpl-bijoy-btn" data-dl-btn data-dl-mode="direct" href="<?= e($bijoyDownloadUrl) ?>">
                            <span class="material-icons" aria-hidden="true">file_download</span>
                            <span data-dl-label>বিজয় ফন্ট সংস্করণ ডাউনলোড</span>
                        </a>
                        <?php elseif ($freeLeft !== null && $freeLeft > 0): ?>
                        <button type="button" class="tpl-bijoy-btn" data-dl-btn data-dl-mode="gate"
                                data-gate-url="<?= e($bijoyDownloadUrl) ?>" data-free-left="<?= (int) $freeLeft ?>">
                            <span class="material-icons" aria-hidden="true">file_download</span>
                            <span data-dl-label>বিজয় ফন্ট সংস্করণ — শর্তসহ ফ্রি ডাউনলোড</span>
                        </button>
                        <?php endif; ?>
                        <p class="tpl-font-note">
                            এই দলিলটি দুই ফন্ট সংস্করণে পাওয়া যায়। উপরের ফাইলটি <strong>ইউনিকোড</strong> — আধুনিক Word, মোবাইল ও যেকোনো ডিভাইসে সরাসরি খুলবে।
                            যারা <strong>Bijoy কীবোর্ড ও SutonnyMJ ফন্টে</strong> কাজ করেন — যেমন পুরনো প্রিন্টিং সেটআপে — তাদের জন্য বিজয় সংস্করণটি; দুই ফাইলের লেখা ও কাঠামো একই।
                        </p>
                    </div>
                    <?php endif; ?>

                    <div class="tpl-gate" data-gate-panel hidden>
                        <div class="tpl-gate-head">
                            <span class="material-icons" aria-hidden="true">timer</span>
                            <strong>ডাউনলোড গেট চলছে</strong>
                            <button type="button" class="tpl-gate-cancel" data-gate-cancel>বাতিল করুন</button>
                        </div>
                        <p class="tpl-gate-text">বিজ্ঞাপনটি এই প্যানেলেই চলবে — ১৫ সেকেন্ড অপেক্ষা করলেই এই প্যানেল থেকেই ডাউনলোড বাটন চালু হবে। পেজ বদলাতে হবে না।</p>
                        <div class="tpl-gate-frame-wrap">
                            <span class="tpl-gate-loading" data-gate-loading>
                                <span class="tpl-spinner" aria-hidden="true"></span> অপেক্ষা করুন…
                            </span>
                            <iframe class="tpl-gate-frame" data-gate-frame title="ফ্রি ডাউনলোড গেট" loading="lazy"></iframe>
                        </div>
                    </div>
                    <p class="tpl-done" data-dl-done hidden>
                        <span class="material-icons" aria-hidden="true">check_circle</span>
                        <span><strong>ডাউনলোড শুরু হয়েছে</strong><br>ফাইলটি আপনার ডিভাইসে সেভ হচ্ছে।</span>
                    </p>
                </div>
                <figure class="tpl-hero-fig">
                    <img src="<?= e($heroImg) ?>" alt="<?= e($heroAlt) ?>" width="480" height="320" fetchpriority="high" decoding="async">
                    <figcaption><?= e($h1Subject) ?> — <?= e((string) $meta['full']) ?> টেমপ্লেট</figcaption>
                </figure>
            </section>

            <div class="tpl-layout">
                <article class="tpl-content">
                    <section class="tpl-card" aria-labelledby="tplAbout">
                        <h2 id="tplAbout">এই টেমপ্লেট সম্পর্কে</h2>
                        <p><?= e($description) ?></p>
                        <p>
                            <?= e($title) ?> হলো <?= e((string) $meta['full']) ?>-এর জন্য প্রস্তুত একটি <?= e($extLabel) ?> টেমপ্লেট।
                            ফাইলটি ডাউনলোড করে নিজের নাম, প্রতিষ্ঠান, তারিখ ও প্রয়োজনীয় তথ্য বসিয়ে সরাসরি ব্যবহার করতে পারবেন।
                            <?= e((string) $meta['note']) ?>
                        </p>
                        <?php if ($kwBodyVariants !== []): ?>
                        <p>
                            অনেকে এই ডকুমেন্টটিকে <?= e(implode(' বা ', $kwBodyVariants)) ?> নামেও খুঁজে থাকেন — ফাইলটি <?= e((string) $meta['full']) ?>-এ খুলে নিজের তথ্য বসালেই ব্যবহারের জন্য তৈরি।
                        </p>
                        <?php endif; ?>
                    </section>

                    <section class="tpl-card" aria-labelledby="tplHow">
                        <h2 id="tplHow">কীভাবে ব্যবহার করবেন</h2>
                        <ol class="tpl-steps">
                            <?php foreach ($steps as $i => $step): ?>
                                <li>
                                    <span class="tpl-step-no" aria-hidden="true"><?= e($bn($i + 1)) ?></span>
                                    <span><?= e($step) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                        <?php if ($kwPrimary !== ''): ?>
                        <p><?= e($kwPrimary) ?> শর্তসহ ফ্রি ডাউনলোড করে (দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর) উপরের ধাপগুলো অনুসরণ করলেই ডকুমেন্টটি ব্যবহারের জন্য তৈরি।</p>
                        <?php endif; ?>
                    </section>
                </article>

                <aside class="tpl-side" aria-label="ফাইল তথ্য ও গাইড">
                    <div class="tpl-card">
                        <h2>ফাইল তথ্য</h2>
                        <dl class="tpl-facts">
                            <div><dt>ফরম্যাট</dt><dd><?= e((string) $meta['full']) ?></dd></div>
                            <div><dt>এক্সটেনশন</dt><dd><?= e($extLabel) ?></dd></div>
                            <div><dt>সাইজ</dt><dd><?= e($sizeLabel) ?></dd></div>
                            <div><dt>হালনাগাদ</dt><dd><?= e($dateLabel) ?></dd></div>
                            <div><dt>ভাষা</dt><dd>বাংলা</dd></div>
                            <div class="tpl-access"><dt>অ্যাক্সেস</dt>
                                <dd><span class="material-icons" aria-hidden="true">check_circle</span> শর্তসহ ফ্রি — দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর; লগ ইন লাগবে না</dd></div>
                        </dl>
                        <a class="tpl-text-link" href="<?= e($hubUrl) ?>">সব <?= e((string) $meta['label']) ?> ফাইল দেখুন</a>
                    </div>

                    <?php if ($guideCard !== null): ?>
                    <div class="tpl-card tpl-guide">
                        <h2>সম্পর্কিত গাইড</h2>
                        <p class="tpl-guide-kicker">
                            <span class="material-icons" aria-hidden="true">menu_book</span>
                            <?= e($guideCard['kicker']) ?>
                        </p>
                        <h3 class="tpl-guide-title"><?= e($guideCard['title']) ?></h3>
                        <?php if ($guideCard['excerpt'] !== ''): ?>
                        <p class="tpl-guide-excerpt"><?= e($guideCard['excerpt']) ?></p>
                        <?php endif; ?>
                        <?php if ($guideCard['minutes'] > 0): ?>
                        <p class="tpl-guide-meta">
                            <span class="material-icons" aria-hidden="true">schedule</span>
                            <?= e($bn($guideCard['minutes'])) ?> মিনিটে পড়ুন
                        </p>
                        <?php endif; ?>
                        <a class="tpl-guide-cta" href="<?= e($guideCard['url']) ?>">
                            পুরো গাইড পড়ুন
                            <span class="material-icons" aria-hidden="true">arrow_forward</span>
                        </a>
                        <?php if ($extraLinks !== []): ?>
                        <ul class="tpl-format-links tpl-guide-extra">
                            <?php foreach ($extraLinks as $gl): ?>
                                <li><a href="<?= e((string) $gl['url']) ?>"><?= e((string) $gl['anchor']) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="tpl-card">
                        <h2>আরও ফরম্যাট</h2>
                        <ul class="tpl-format-links">
                            <li><a href="<?= e(repdoc_url('officefiles/')) ?>">MS Office ফাইল <span><?= e(implode(' · ', array_map($__labelOf, $__officePresent))) ?></span></a></li>
                            <li><a href="<?= e($showcaseUrl) ?>">সব টেমপ্লেট শোকেস <span><?= e($bn($totalTemplates)) ?>টি ফাইল</span></a></li>
                            <?php if ($__designPresent !== []): ?>
                            <li><a href="<?= e(repdoc_url('offlinefiles/')) ?>">ডিজাইন ফাইল <span><?= e(implode(' · ', array_map($__labelOf, $__designPresent))) ?></span></a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </aside>
            </div>

            <?php if ($related !== []): ?>
            <section class="tpl-related-wrap" aria-labelledby="tplRelated">
                <h2 id="tplRelated">একই বিষয়ের আরও ফাইল</h2>
                <p class="tpl-related-sub">একই ধরনের আরও টেমপ্লেট — প্রতিটিই শর্তসহ ফ্রি ডাউনলোড করা যায় (দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর)।</p>
                <ul class="tpl-related">
                    <?php foreach ($related as $item): ?>
                        <?php
                        $relatedFormat = $FORMATS[$item['type']] ?? null;
                        if ($relatedFormat === null) continue;
                        $relTitle = repdoc_template_bangla_subject((string) $item['description'])
                            ?? (string) $item['title'];
                        $relImg = !empty($item['thumb'])
                            ? (string) $item['thumb']
                            : repdoc_office_topic_img(repdoc_office_topic(
                                (string) $item['name'],
                                (string) $item['title'] . ' ' . (string) $item['description']));
                        ?>
                        <li>
                            <a class="tpl-rel-card" href="<?= e((string) $item['href']) ?>">
                                <img src="<?= e($relImg) ?>" alt="" width="320" height="213" loading="lazy" decoding="async">
                                <span class="tpl-rel-body">
                                    <span class="tpl-related-format"><?= e((string) $relatedFormat['full']) ?> · <?= e(strtoupper((string) $item['ext'])) ?></span>
                                    <strong><?= e($relTitle) ?></strong>
                                    <span class="tpl-related-desc"><?= e(repdoc_template_trim((string) $item['description'], 110)) ?></span>
                                    <span class="tpl-rel-foot">
                                        <span>শর্তসহ ফ্রি ডাউনলোড</span>
                                        <span class="tpl-rel-dl" aria-hidden="true">
                                            <span class="material-icons">file_download</span>
                                        </span>
                                    </span>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <?php endif; ?>

            <?php if (!$isSubscriber): ?>
            <section class="tpl-substrip" aria-label="সাবস্ক্রিপশন">
                <span class="material-icons" aria-hidden="true">workspace_premium</span>
                <p><strong>সাবস্ক্রাইবার হলে অপেক্ষা ছাড়াই সরাসরি ডাউনলোড</strong>
                   <span>মাসিক মাত্র ৳৪৯৯ থেকে — গেটও নেই, দৈনিক সীমাও নেই।</span></p>
                <a class="tpl-sub-btn" href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রাইব করুন</a>
            </section>
            <?php endif; ?>
        </div>
    </main>

    <div class="tpl-stickybar" data-stickybar>
        <div class="tpl-stickybar-inner">
            <p class="tpl-stickybar-title">
                <strong><?= e($h1Subject) ?></strong>
                <span><?= e($extLabel) ?> · <?= e($sizeLabel) ?> · শর্তসহ ফ্রি</span>
            </p>
            <?php if ($isSubscriber): ?>
            <a class="tpl-dl-btn tpl-dl-btn-sm" data-dl-btn data-dl-mode="direct" href="<?= e($downloadUrl) ?>">
                <span class="material-icons" aria-hidden="true">file_download</span>
                <span data-dl-label>ডাউনলোড করুন</span>
            </a>
            <?php elseif ($freeLeft !== null && $freeLeft <= 0): ?>
            <button type="button" class="tpl-dl-btn tpl-dl-btn-sm is-limit" data-dl-btn disabled aria-disabled="true">
                <span class="material-icons" aria-hidden="true">lock</span>
                <span data-dl-label>আজকের ফ্রি সীমা শেষ</span>
            </button>
            <?php else: ?>
            <button type="button" class="tpl-dl-btn tpl-dl-btn-sm" data-dl-btn data-dl-mode="gate"
                    data-gate-url="<?= e($downloadUrl) ?>" data-free-left="<?= (int) $freeLeft ?>">
                <span class="material-icons" aria-hidden="true">file_download</span>
                <span data-dl-label>শর্তসহ ফ্রি ডাউনলোড</span>
            </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="tpl-toast" data-tpl-toast role="status" aria-live="polite" hidden></div>

    <?php
    repdoc_catalog_footer([
        'home'  => $homeUrl,
        'login' => $loginUrl,
        'apply' => $applyUrl,
    ]);
    ?>
</body>
</html>
