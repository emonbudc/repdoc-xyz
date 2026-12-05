<?php
declare(strict_types=1);

/**
 * Repdoc — Sonod (certificate) Templates landing page.
 *
 * Public, indexable landing section for the homepage "Sonod Templates"
 * card (previously a 404 with no index file). Copy stays honest: it
 * describes the section and points at the working Prottoyon generator
 * (23 current certificate types) instead of linking to empty category folders.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/sonod_guides.php';
require_once __DIR__ . '/../prottoyon/types.php';

$SEO_TITLE = 'প্রত্যয়ন পত্র তৈরি — ২৩ ধরনের সনদ জেনারেটর | Repdoc';
$SEO_DESC  = 'ইউনিয়ন পরিষদের প্রত্যয়ন পত্রসহ ২৩ ধরনের সনদ অনলাইনে তৈরি করুন — তথ্য পূরণ করুন, প্রিন্ট করুন বা PDF ডাউনলোড করুন। UDC উদ্যোক্তা ও কম্পিউটার অপারেটরদের জন্য।';
$CANON     = repdoc_canonical('genaretor/certificate/');
$HOME      = repdoc_url('/');
$LOGIN_URL = repdoc_url('public/login/');
$APPLY_URL = repdoc_url('Entrepreneur/apply/');
$PROT_URL  = repdoc_url('genaretor/prottoyon/');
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
        'imageAlt'    => 'Repdoc — ফ্রি ডকুমেন্ট টেমপ্লেট ও ফরম',
        'locale'      => 'bn_BD',
    ]);
    repdoc_jsonld([
        '@type'         => 'WebPage',
        '@id'           => $CANON . '#page',
        'name'          => 'সনদ (Sonod) — Repdoc',
        'url'           => $CANON,
        'description'   => $SEO_DESC,
        'inLanguage'    => 'bn',
        'isPartOf'      => ['@id' => repdoc_canonical() . '#website'],
        'breadcrumb'    => ['@id' => $CANON . '#breadcrumb'],
    ]);
    repdoc_jsonld([
        '@type'           => 'BreadcrumbList',
        '@id'             => $CANON . '#breadcrumb',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => repdoc_canonical()],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'সনদ টেমপ্লেট', 'item' => $CANON],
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/app.css?v=1')) ?>">
    <style>
        .cert-page {
            --bg-base: #F4F7FC;
            --bg-surface: #FFFFFF;
            --bg-muted: #EEF4FF;
            --bg-elevated: #FFFFFF;
            --text-primary: #12233F;
            --text-muted: #66758C;
            --primary: #0B57D0;
            --primary-hover: #093B9C;
            --primary-light: #EEF4FF;
            --accent: #0B57D0;
            --accent-deep: #093B9C;
            --border-color: #DFE7F2;
            --border-strong: #CFDCF0;
            --border-focus: #0B57D0;
            background-color: var(--bg-base);
            background-image: radial-gradient(900px 320px at 50% -180px, rgba(11, 87, 208, .08), transparent 68%), linear-gradient(180deg, #f8fbff 0, #f4f7fc 420px, #f4f7fc 100%);
        }
        .landing-wrap { max-width: 760px; margin: 0 auto; padding: 40px 20px 64px; }
        .crumbs { font-size: .85rem; margin: 0 0 16px; color: var(--text-muted); }
        .crumbs a { color: inherit; }
        .landing-card { background: var(--bg-surface); border: 1px solid var(--border-color); border-radius: 12px; padding: 32px; }
        .landing-card h1 { margin: 0 0 12px; }
        .landing-card h2 { margin: 28px 0 8px; font-size: 1.1rem; }
        .landing-card p, .landing-card li { line-height: 1.7; }
        .landing-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 24px; }
        .sonod-link-list { columns: 2; column-gap: 24px; padding-left: 20px; }
        .sonod-link-list li { break-inside: avoid; margin-bottom: 4px; }
        @media (max-width: 520px) { .sonod-link-list { columns: 1; } }
    </style>
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/bdris-shell.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=6')) ?>">
        <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=1')) ?>">
</head>
<body class="auth-body cert-page">
    <?php repdoc_render_tool_header('certificate', 'সনদ টেমপ্লেট', 0, false); ?>
    <?php repdoc_render_bdris_hero('সনদ টেমপ্লেট', '২৩ ধরনের প্রত্যয়ন সনদ — তথ্য দিন, প্রিন্ট করুন বা PDF হিসেবে সংরক্ষণ করুন।'); ?>
    <main class="landing-wrap">
        <p class="crumbs" aria-label="Breadcrumb"><a href="<?= e($HOME) ?>">হোম</a> › সনদ টেমপ্লেট</p>
        <div class="landing-card">
            <a class="auth-brand" href="<?= e($HOME) ?>">
                <img src="<?= e(repdoc_url('src/assets/image/logo.png')) ?>" alt="" width="96" height="32" loading="lazy" decoding="async">
                <span><strong>Repdoc</strong><small>repdoc.xyz · union toolkit</small></span>
            </a>

            <h1>সনদ (Sonod)</h1>
            <p>ইউনিয়ন পরিষদের UDC উদ্যোক্তাদের জন্য ২৩ ধরনের প্রত্যয়ন সনদ —
                নিজের অফিস প্রোফাইল থেকে ইস্যু, প্রিন্ট বা PDF হিসেবে সংরক্ষণ।</p>

            <h2>প্রত্যয়ন জেনারেটর থেকে তৈরি করুন</h2>
            <p>সনদ তৈরি করতে <a href="<?= e($PROT_URL) ?>">প্রত্যয়ন টেমপ্লেট</a> ব্যবহার
                করুন — ২৩ ধরনের সনদ, নিজের অফিস প্রোফাইল থেকে ইস্যু। তথ্য দিন, সনদ
                প্রিন্ট করুন বা “Save as PDF” দিয়ে সংরক্ষণ করুন।</p>
            <p>আলাদা শ্রেণিভিত্তিক সনদ সংগ্রহ প্রকাশ হলে এখানে তালিকাভুক্ত হবে।</p>

            <h2>কোন কোন সনদ পাওয়া যায় (নমুনা তালিকা)</h2>
            <p>নিচের তালিকাটি প্রত্যয়ন জেনারেটরের বর্তমান রেজিস্ট্রি থেকে নেওয়া —
                প্রতিটি সনদ তৈরি করতে <a href="<?= e($LOGIN_URL) ?>">লগ ইন</a> করে
                জেনারেটরটি খুলুন:</p>
            <ul>
                <?php foreach (prottoyon_types() as $type): ?>
                    <li><?= e($type['title']) ?></li>
                <?php endforeach; ?>
            </ul>

            <h2>সনদ নিয়ে বিস্তারিত বাংলা গাইড</h2>
            <p>কোন সনদে সাধারণভাবে কী কাগজ লাগে, আবেদনের ধাপ কী এবং যাচাই কীভাবে করবেন—জানতে <a href="<?= e(repdoc_url('sonod/')) ?>">সনদ গাইড</a> দেখুন।</p>
            <ul class="sonod-link-list">
                <?php foreach (repdoc_sonod_guides() as $guideSlug => $guide): ?>
                    <li><a href="<?= e(repdoc_url('sonod/' . $guideSlug . '/')) ?>"><?= e((string) $guide['label']) ?></a></li>
                <?php endforeach; ?>
            </ul>

            <h2>কীভাবে শুরু করবেন</h2>
            <ol>
                <li><a href="<?= e($APPLY_URL) ?>">উদ্যোক্তা অ্যাকাউন্টের জন্য আবেদন করুন</a> (শুধু UDC উদ্যোক্তা)।</li>
                <li><a href="<?= e($LOGIN_URL) ?>">লগ ইন করুন</a> — একটি অ্যাকাউন্টেই সব টুল।</li>
                <li>টুল খুলে তথ্য দিন, সনদ প্রিন্ট বা PDF হিসেবে সংরক্ষণ করুন।</li>
            </ol>

            <div class="landing-actions">
                <a class="btn btn-primary" href="<?= e($PROT_URL) ?>">প্রত্যয়ন টেমপ্লেট খুলুন</a>
                <a class="btn btn-secondary" href="<?= e($LOGIN_URL) ?>">লগ ইন</a>
            </div>
        </div>
        <p class="auth-sub" style="text-align:center">Independent tools site — not a government portal.</p>
    </main>
    <?php repdoc_render_bdris_footer(); ?>
</body>
</html>
