<?php
declare(strict_types=1);

/**
 * Repdoc — dedicated About page (about/).
 *
 * Public, indexable page. Explains what Repdoc is, who it is for, how the
 * toolkit works, and the independent/non-government disclaimer. Reuses the
 * shared catalogue chrome so the header, footer and visual language stay
 * identical to the rest of the public site.
 */

// Guest page-cache readiness (same pattern as the homepage): when the
// request carries no session cookie, the visitor is a guest and the
// rendered page contains nothing per-user — so skip the session
// entirely (no Set-Cookie, no no-store limiter) and mark the response
// edge-cacheable for the Cloudflare guest cache rule. Requests WITH
// the cookie keep the exact previous behaviour (session, no-store).
$__aboutGuestCache = !isset($_COOKIE['repdoc_sid']) || (string) $_COOKIE['repdoc_sid'] === '';
if ($__aboutGuestCache) {
    define('REPDOC_NO_AUTO_SESSION', true);
}

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/catalog.php';
require_once dirname(__DIR__) . '/src/links.php';

$SEO_TITLE = 'Repdoc সম্পর্কে — ডকুমেন্ট টেমপ্লেট ও অপারেটর টুলকিট';
$SEO_DESC  = 'Repdoc কী, কাদের জন্য এবং কীভাবে কাজ করে জানুন। একবার তথ্য দিলেই প্রত্যয়ন, সনদ ও সিভি তৈরি — বাংলাদেশের কম্পিউটার অপারেটর, দোকান ও ছোট ব্যবসার স্বতন্ত্র ডকুমেন্ট টুলকিট।';

$CANON     = repdoc_canonical('about/');
$HOME      = repdoc_url('/');
$LOGIN_URL = repdoc_url('public/login/');
$APPLY_URL = repdoc_url('Entrepreneur/apply/');

if ($__aboutGuestCache && !headers_sent()) {
    header('Cache-Control: public, max-age=0, s-maxage=3600');
}

$currentUser = current_user();
$dashUrl     = $currentUser !== null ? repdoc_panel_home() : $LOGIN_URL;
$userBalance = $currentUser !== null ? (int) user_balance((int) $currentUser['id']) : 0;

$linkCount = 0;
foreach (repdoc_links_load() as $link) {
    if (!empty($link['valid'])) $linkCount++;
}
$bn = static fn(int $value): string => repdoc_catalog_bn_digits((string) $value);

$faqs = [
    [
        'q' => 'Repdoc কি কোনো সরকারি ওয়েবসাইট?',
        'a' => 'না। Repdoc স্বতন্ত্র একটি ডকুমেন্ট-টেমপ্লেট টুলকিট, কোনো সরকারি পোর্টাল নয়। সরকারি ফি, আবেদন বা সনদসংক্রান্ত কাজের জন্য সংশ্লিষ্ট সরকারি দপ্তরের নির্দেশনা আর ওয়েবসাইটই অনুসরণ করুন।',
    ],
    [
        'q' => 'সব টুল ব্যবহার করতে কি টাকা লাগে?',
        'a' => 'টেমপ্লেট দেখা আর ডাউনলোড শর্তসহ ফ্রি, অ্যাকাউন্টও লাগে না — ডাউনলোডের সময় শুধু ১৫ সেকেন্ডের একটা ছোট বিজ্ঞাপন আসে, দিনে সর্বোচ্চ ৫টি ফাইল। BDRIS Tools আর ডকুমেন্ট তৈরির জেনারেটরগুলোর জন্য লাগে অপারেটর অ্যাকাউন্ট আর সাবস্ক্রিপশন: মাসিক ৪৯৯ টাকা, ৬ মাসে ৮৯৯, এক বছরে ১২৯৯। মেয়াদ চলাকালীন BDRIS Tools ও সব জেনারেটর ব্যবহারের সুবিধা, আর টেমপ্লেট ডাউনলোডেও বিজ্ঞাপন আসে না।',
    ],
    [
        'q' => 'এক অ্যাকাউন্টে কী কী পাওয়া যায়?',
        'a' => 'সব ডকুমেন্ট টুল, ছয় ফরম্যাটের টেমপ্লেট (Word, Excel, PowerPoint, PSD, AI, PLP) আর গুরুত্বপূর্ণ লিংকের পুরো ডিরেক্টরি — এক লগ ইনেই।',
    ],
    [
        'q' => 'আমার তথ্য কীভাবে সংরক্ষণ করা হয়?',
        'a' => 'ফরমের তথ্য সার্ভারে সংরক্ষিত হতে পারে, আর পাসওয়ার্ড রাখা হয় হ্যাশ করে — প্লেইন টেক্সটে কখনোই নয়। বিস্তারিত জানতে গোপনীয়তা নীতি পড়ুন।',
    ],
    [
        'q' => 'নতুন অ্যাকাউন্ট কীভাবে খুলব?',
        'a' => 'অনলাইনে অপারেটর অ্যাকাউন্টের জন্য আবেদন করুন। অনুমোদন পেলেই লগ ইন করে সব জেনারেটর ব্যবহার করতে পারবেন। শুধু টেমপ্লেট নামাতে চাইলে অ্যাকাউন্টের দরকার নেই — ডাউনলোড শর্তসহ ফ্রি (দিনে সর্বোচ্চ ৫টি, বিজ্ঞাপনসহ)।',
    ],
];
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
        'imageAlt'    => 'Repdoc — ডকুমেন্ট টুলকিট',
        'locale'      => 'bn_BD',
    ]);
    repdoc_jsonld([
        '@type'       => 'AboutPage',
        '@id'         => $CANON . '#page',
        'name'        => $SEO_TITLE,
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
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'সম্পর্কে', 'item' => $CANON],
        ],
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
    <link rel="preload" as="image" href="<?= e(repdoc_url('src/assets/image/hero.webp')) ?>" fetchpriority="high">
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/shell.css?v=10')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/home.css?v=6')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/catalog.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/about.css?v=6')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/public-theme.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=10')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=3')) ?>">
    <style>
    /* About-page fixes (2026-12-20): compact hero, balanced columns,
       44px tap targets, darker muted text. Light mode only. */
    .cat-about{--text-muted:#47576f}
    .about-hero .cat-title{font-size:clamp(24px,3vw,30px);line-height:1.35}
    .cat-about main .cat-hero-inner{grid-template-columns:minmax(0,1.02fr) minmax(300px,.98fr);align-items:stretch}
    .about-hero .cat-hero-copy{display:flex;flex-direction:column;justify-content:center}
    .about-hero-figure{width:100%;justify-self:stretch;display:flex;flex-direction:column;gap:10px}
    .about-hero-figure .cat-art-frame{flex:1;display:block}
    .about-hero-figure .cat-art-frame img{width:100%;height:100%;min-height:240px;object-fit:cover}
    .about-hero-cta{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px}
    .about-hero-cta a{display:inline-flex;align-items:center;min-height:44px;padding:9px 18px;border-radius:999px;font-weight:700;text-decoration:none}
    .about-hero-cta .about-cta-main{background:#fff;color:#0b1424}
    .about-hero-cta .about-cta-sub{border:1px solid rgba(255,255,255,.45);color:#fff}
    .cat-about .about-do-link,.cat-about .cta-start-actions .btn{min-height:44px}
    .cat-about .about-faq summary{min-height:44px;display:flex;align-items:center}
    @media(max-width:900px){.cat-about main .cat-hero-inner{grid-template-columns:1fr}.about-hero-figure .cat-art-frame img{min-height:180px}}
    </style>
</head>
<body class="catalog-page cat-about">
    <a class="skip-link" href="#story">আমাদের গল্পে যান</a>
    <?php
    repdoc_catalog_sprite();
    repdoc_catalog_header([
        'home'      => $HOME,
        'login'     => $LOGIN_URL,
        'apply'     => $APPLY_URL,
        'dashboard' => $dashUrl,
        'user'      => $currentUser,
        'balance'   => $userBalance,
        'active'    => 'about',
    ]);
    ?>

    <main>
        <section class="cat-hero about-hero" aria-labelledby="aboutHeroTitle">
            <div class="container cat-hero-inner">
                <div class="cat-hero-copy">
                    <p class="reg-kicker cat-kicker">আমাদের সম্পর্কে</p>
                    <h1 class="reg-title cat-title" id="aboutHeroTitle">একই নাম-ঠিকানা আর কতবার টাইপ করবেন?</h1>
                    <span class="reg-rule cat-rule" aria-hidden="true"></span>
                    <p class="cat-lead">
                        Repdoc সেই পুনরাবৃত্তির কাজটাই শেষ করে দেয়। বাংলাদেশের কম্পিউটার অপারেটর,
                        দোকান আর ছোট ব্যবসার জন্য তৈরি এই টুলকিটে একবার তথ্য দিলেই প্রত্যয়ন, সনদ
                        আর সিভি তৈরি — Word, Excel আর PDF-এ। সঙ্গে রেডি টেমপ্লেট আর দরকারি সব
                        লিংক, এক ঠিকানায়।
                    </p>
                    <div class="about-hero-cta">
                        <a class="about-cta-main" href="<?= e(repdoc_url('showcase/')) ?>">টেমপ্লেট দেখুন</a>
                        <a class="about-cta-sub" href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন</a>
                        <a class="about-cta-sub" href="<?= e(repdoc_url('blogs/')) ?>">ব্লগ পড়ুন</a>
                    </div>
                </div>

                <figure class="cat-hero-art about-hero-figure">
                    <span class="cat-art-frame">
                        <img src="<?= e(repdoc_url('src/assets/image/hero.webp')) ?>" alt="Repdoc-এর ডকুমেন্ট টুলকিট — ফরম, সনদ ও প্রত্যয়ন" width="900" height="600" fetchpriority="high" decoding="async">
                    </span>
                    <span class="cat-art-tag">তথ্য দিন · ফাইল তৈরি · প্রিন্ট করে ডেলিভারি</span>
                </figure>
            </div>

            <div class="container">
                <div class="cat-hero-stats about-stats" role="list" aria-label="Repdoc এক নজরে">
                    <div class="cat-hero-stat" role="listitem">
                        <strong><?= e($bn(7)) ?>+</strong>
                        <span>প্রধান টুল</span>
                    </div>
                    <div class="cat-hero-stat" role="listitem">
                        <strong><?= e($bn(6)) ?></strong>
                        <span>ফাইল ফরম্যাট</span>
                    </div>
                    <div class="cat-hero-stat" role="listitem">
                        <strong><?= e($bn($linkCount)) ?></strong>
                        <span>দরকারি লিংক</span>
                    </div>
                    <div class="cat-hero-stat" role="listitem">
                        <strong><?= e($bn(1)) ?></strong>
                        <span>অ্যাকাউন্টেই সব</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="section" id="story" aria-labelledby="storyHeading">
            <div class="container">
                <div class="about-story">
                    <div class="about-story-copy">
                        <p class="kicker">আমাদের গল্প</p>
                        <h2 id="storyHeading">বিকেল চারটার ভিড় থেকে Repdoc-এর শুরু</h2>
                        <p>
                            বিকেল চারটা। দোকানে লাইন জমেছে, প্রিন্টার গরম হয়ে উঠেছে, আর কাউন্টারের
                            ওপাশে একজন অপারেটর তৃতীয়বারের মতো একই নাম-ঠিকানা টাইপ করছেন — এবার
                            একটা প্রত্যয়ন পত্রে, এর আগে সনদে, তার আগে আবেদনে। ডকুমেন্টের কাজে সময়
                            যায় কাজে নয়, যায় এই একই তথ্য বারবার লিখতে গিয়ে।
                        </p>
                        <p>
                            Repdoc জন্ম নিয়েছে ঠিক এই জায়গাটা থেকে। এখানে তথ্য দিতে হয় একবারই —
                            তারপর টেমপ্লেট বেছে নিলেই ফাইল তৈরি, প্রিন্ট-রেডি। যে কাজে লাগত
                            আধঘণ্টা, সেটা শেষ হয় কয়েক মিনিটে, আর সেই বাঁচানো সময়টা যায় পরের
                            গ্রাহকের কাছে।
                        </p>
                        <p>
                            Repdoc তৈরি করেছেন <a href="https://udcemon.me/" rel="author" target="_blank">মোঃ আব্দুল্লাহ আল ইমন</a> —
                            বগুড়া থেকে ওয়েব ও Android ডেভেলপার, যিনি কম্পিউটার দোকান, UDC উদ্যোক্তা
                            আর ইউনিয়ন পরিষদের কর্মীদের প্রতিদিনের কাজ সহজ করার টুলস বানান।
                        </p>
                        <p>
                            আমরা টুলগুলো বানিয়েছি বাংলাদেশের দৈনন্দিন কাজের মাপে: বাংলা-বান্ধব
                            টেমপ্লেট, ফোন থেকেও চালানো যায়, আর সব সুবিধা একটাই অ্যাকাউন্টে —
                            আলাদা সফটওয়্যার কেনা বা জটিল সেটআপের ঝামেলা ছাড়াই।
                        </p>
                    </div>

                    <figure class="about-story-figure">
                        <span class="about-shot">
                            <img src="<?= e(repdoc_url('src/assets/image/about1.webp')) ?>" alt="এলোমেলো কাগজের স্তূপের পাশে গোছানো ডিজিটাল ডকুমেন্ট" width="760" height="316" loading="lazy" decoding="async">
                        </span>
                        <figcaption>এলোমেলো কাগজের স্তূপ থেকে গোছানো ফাইল — এই পথটাই Repdoc</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section class="section section-alt" id="what-we-do" aria-labelledby="whatHeading">
            <div class="container">
                <div class="section-head">
                    <div>
                        <p class="kicker">আমরা কী করি</p>
                        <h2 id="whatHeading">এক ঠিকানায় তিন রকমের কাজ</h2>
                        <p class="section-sub">ডকুমেন্ট বানানো, রেডি টেমপ্লেট নামানো, আর দরকারি ওয়েবসাইট খুঁজে পাওয়া — তিনটাই এক জায়গায়, যাতে কাজের মাঝখানে ঠিকানা খুঁজতে না হয়।</p>
                    </div>
                </div>

                <div class="about-do-grid">
                    <article class="about-do-card about-do-card-featured">
                        <span class="about-do-icon" aria-hidden="true">
                            <svg class="icon" viewBox="0 0 24 24"><use href="#cat-i-user"/></svg>
                        </span>
                        <h3>ডকুমেন্ট জেনারেটর</h3>
                        <p>প্রত্যয়ন, সনদ, সিভি, চিঠি আর রিপোর্ট: ফরমে তথ্য বসালেই Word ও PDF ফাইল হাতে। প্রতিবার শূন্য থেকে সাজানোর দিন শেষ।</p>
                        <a class="about-do-link" href="<?= e($HOME) ?>#tools">
                            টুল দেখুন
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-arrow"/></svg>
                        </a>
                    </article>

                    <article class="about-do-card">
                        <span class="about-do-icon" aria-hidden="true">
                            <svg class="icon" viewBox="0 0 24 24"><use href="#cat-i-file"/></svg>
                        </span>
                        <h3>রেডি টেমপ্লেট লাইব্রেরি</h3>
                        <p>Word, Excel, PowerPoint, PSD, AI আর PLP: অফিস, ব্যবসা আর ডিজাইনের প্রস্তুত টেমপ্লেট, ডাউনলোডের আগে প্রিভিউ দেখে নেওয়ার সুবিধাসহ।</p>
                        <a class="about-do-link" href="<?= e(repdoc_url('showcase/')) ?>">
                            শোকেস দেখুন
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-arrow"/></svg>
                        </a>
                    </article>

                    <article class="about-do-card">
                        <span class="about-do-icon" aria-hidden="true">
                            <svg class="icon" viewBox="0 0 24 24"><use href="#cat-i-link"/></svg>
                        </span>
                        <h3>গুরুত্বপূর্ণ লিংক ডিরেক্টরি</h3>
                        <p>সরকারি সেবা, শিক্ষা, চাকরি, ইউটিলিটি আর স্বাস্থ্যের দরকারি ওয়েবসাইটগুলো ক্যাটাগরি করে সাজানো — বুকমার্কের ভিড়ে হারিয়ে যাওয়া লিংক আর খুঁজতে হয় না।</p>
                        <a class="about-do-link" href="<?= e(repdoc_url('importantlinks/')) ?>">
                            লিংক দেখুন
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-arrow"/></svg>
                        </a>
                    </article>
                </div>
            </div>
        </section>

        <section class="section" id="how" aria-labelledby="howHeading">
            <div class="container">
                <div class="section-head">
                    <div>
                        <p class="kicker">প্রক্রিয়া</p>
                        <h2 id="howHeading">তিন ধাপেই ফাইল হাতে</h2>
                    </div>
                </div>
                <ol class="how-grid">
                    <li class="how-card">
                        <figure class="how-figure">
                            <img src="<?= e(repdoc_url('src/assets/image/step1-v2.webp')) ?>" alt="ফোন থেকে ডকুমেন্ট টেমপ্লেট বেছে নিচ্ছেন একজন অপারেটর" width="1920" height="1280" loading="lazy" decoding="async">
                        </figure>
                        <span class="step-num" aria-hidden="true">১</span>
                        <h3>বেছে নিন</h3>
                        <p>যে ডকুমেন্টটা দরকার, তার টুলটা খুলুন। টেমপ্লেট লাগলে শোকেস থেকে পছন্দের ফরম্যাটটা নিন।</p>
                    </li>
                    <li class="how-card">
                        <figure class="how-figure">
                            <img src="<?= e(repdoc_url('src/assets/image/step2-v2.webp')) ?>" alt="ফরমে তথ্য পূরণ ও যাচাইয়ের ধাপ" width="1920" height="1280" loading="lazy" decoding="async">
                        </figure>
                        <span class="step-num" aria-hidden="true">২</span>
                        <h3>তথ্য বসান</h3>
                        <p>নাম, ঠিকানা আর দরকারি তথ্য ফরমে লিখুন। পাশে লাইভ প্রিভিউ আছে — ডাউনলোডের আগেই দেখে নিন সব ঠিক আছে কিনা।</p>
                    </li>
                    <li class="how-card">
                        <figure class="how-figure">
                            <img src="<?= e(repdoc_url('src/assets/image/step3-v2.webp')) ?>" alt="প্রিন্টার ও ল্যাপটপে Word ও PDF ডকুমেন্ট তৈরি" width="1600" height="1600" loading="lazy" decoding="async">
                        </figure>
                        <span class="step-num" aria-hidden="true">৩</span>
                        <h3>নামিয়ে নিন</h3>
                        <p>Word বা PDF ফাইল ডাউনলোড করুন, প্রিন্ট করুন, গ্রাহকের হাতে তুলে দিন। পরের কাজে এগিয়ে যান।</p>
                    </li>
                </ol>
            </div>
        </section>

        <section class="section section-alt" aria-labelledby="whyHeading">
            <div class="container">
                <div class="section-head">
                    <div>
                        <p class="kicker">আস্থা</p>
                        <h2 id="whyHeading">অপারেটররা কেন ফিরে আসেন</h2>
                    </div>
                </div>
                <figure class="why-banner">
                    <img src="<?= e(repdoc_url('src/assets/image/why-us.webp')) ?>" alt="PDF, Word, Excel, PSD, AI ও PLP ফরম্যাট এবং Repdoc-এর মোবাইল ও ডেস্কটপ ইন্টারফেস" width="1264" height="519" loading="lazy" decoding="async">
                </figure>
                <ul class="trust-strip">
                    <li class="trust-tile">
                        <span class="trust-icon" aria-hidden="true">
                            <svg class="icon" viewBox="0 0 24 24"><use href="#cat-i-grid"/></svg>
                        </span>
                        <span><strong>সব ফরম্যাট, এক ছাদের নিচে</strong>Word, Excel, PowerPoint, PSD, AI, PLP — রেডি-টু-ইউজ থেকে প্রিন্ট-রেডি, যা লাগে তাই এখানে।</span>
                    </li>
                    <li class="trust-tile">
                        <span class="trust-icon" aria-hidden="true">
                            <svg class="icon" viewBox="0 0 24 24"><use href="#cat-i-shield"/></svg>
                        </span>
                        <span><strong>এক অ্যাকাউন্ট, সব দরজা</strong>একবার লগ ইন করলেই সব টুল, সব টেমপ্লেট, সব লিংক। কাজভেদে আলাদা সাবস্ক্রিপশনের হিসাব রাখতে হয় না।</span>
                    </li>
                    <li class="trust-tile">
                        <span class="trust-icon" aria-hidden="true">
                            <svg class="icon" viewBox="0 0 24 24"><use href="#cat-i-mobile"/></svg>
                        </span>
                        <span><strong>যে ডিভাইস হাতে, সেটাতেই কাজ</strong>দোকানের ডেস্কটপ হোক বা পকেটের ফোন — ফাইল আর কাজ একই থাকে।</span>
                    </li>
                </ul>
            </div>
        </section>

        <section class="section" aria-labelledby="audienceHeading">
            <div class="container">
                <div class="section-head">
                    <div>
                        <p class="kicker">কাদের জন্য</p>
                        <h2 id="audienceHeading">যাদের দিন কাটে ডকুমেন্টের টেবিলে</h2>
                    </div>
                </div>
                <div class="about-audience">
                    <article class="about-audience-card">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-user"/></svg>
                        <h3>কম্পিউটার অপারেটর</h3>
                        <p>প্রত্যয়ন, সনদ, আবেদন, ফরম — সারাদিনের লাইনটা দ্রুত এগিয়ে নিন।</p>
                    </article>
                    <article class="about-audience-card">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-folder"/></svg>
                        <h3>দোকান ও ছোট ব্যবসা</h3>
                        <p>চিঠি, নোটিশ, হিসাব আর লেটারহেড — গ্রাহককে কথা দেওয়া সময়েই ডেলিভারি দিন।</p>
                    </article>
                    <article class="about-audience-card">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-file"/></svg>
                        <h3>শিক্ষার্থী ও চাকরিপ্রার্থী</h3>
                        <p>সিভি আর আবেদনের রেডি টেমপ্লেট — নিজের তথ্য বসালেই নিজের ডকুমেন্ট।</p>
                    </article>
                    <article class="about-audience-card">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-link"/></svg>
                        <h3>সাধারণ ব্যবহারকারী</h3>
                        <p>সরকারি সেবা, শিক্ষা, চাকরি আর স্বাস্থ্যের দরকারি লিংক — খোঁজাখুঁজি ছাড়াই এক ক্লিকে।</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="section" id="contact" aria-labelledby="contactHeading">
            <div class="container">
                <div class="section-head">
                    <div>
                        <p class="kicker">পরিচালনা ও যোগাযোগ</p>
                        <h2 id="contactHeading">কারা চালায়, কোথায় পাবেন</h2>
                        <p class="section-sub">Repdoc বাংলাদেশ থেকে স্বতন্ত্রভাবে পরিচালিত একটি টুলস সাইট — কম্পিউটার অপারেটর ও ইউনিয়ন পরিষদ পর্যায়ের দৈনন্দিন ডকুমেন্ট-কাজের বাস্তব অভিজ্ঞতা থেকে তৈরি। কোনো সরকারি দপ্তরের সঙ্গে এর সম্পর্ক নেই।</p>
                    </div>
                </div>
                <div class="about-do-grid">
                    <article class="about-do-card">
                        <h3>যোগাযোগ</h3>
                        <p>
                            ইমেইল: <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a><br>
                            <a href="https://wa.me/8801336710020">WhatsApp: 01336710020</a><br>
                            ঠিকানা: বগুড়া, বাংলাদেশ
                        </p>
                    </article>
                    <article class="about-do-card">
                        <h3>সোশ্যালে Repdoc</h3>
                        <p>
                            <a href="https://www.facebook.com/Repdocbdofficial" target="_blank" rel="noopener">Facebook পেজ — Repdocbdofficial</a><br>
                            <a href="https://t.me/Repdocbdofficial" target="_blank" rel="noopener">Telegram — Repdocbdofficial</a>
                        </p>
                        <p>টেমপ্লেট বা টুল নিয়ে পরামর্শ, ভুল তথ্য চোখে পড়লে জানানো, কিংবা নতুন টুলের অনুরোধ — যেকোনো মাধ্যমেই লিখতে পারেন।</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="section section-alt" id="faq" aria-labelledby="faqHeading">
            <div class="container">
                <div class="section-head">
                    <div>
                        <p class="kicker">প্রশ্নোত্তর</p>
                        <h2 id="faqHeading">সাধারণ প্রশ্ন</h2>
                    </div>
                </div>
                <div class="about-faq">
                    <?php foreach ($faqs as $faq): ?>
                        <details>
                            <summary><?= e($faq['q']) ?></summary>
                            <p><?= e($faq['a']) ?></p>
                        </details>
                    <?php endforeach; ?>
                </div>
                <p class="about-disclaimer">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-shield"/></svg>
                    <span>
                        Repdoc স্বতন্ত্রভাবে পরিচালিত একটি টুলস সাইট। আমরা কোনো সরকারি দপ্তর নই এবং কোনো
                        সরকারি আবেদন, ফি বা সনদ প্রক্রিয়া সম্পন্ন করি না। আইনি বা সরকারি বিষয়ে
                        সংশ্লিষ্ট দপ্তরের নির্দেশনা অনুসরণ করুন। তথ্য সংরক্ষণ সম্পর্কে জানুন
                        <a href="<?= e(repdoc_url('privacy/')) ?>">গোপনীয়তা নীতিতে</a>।
                    </span>
                </p>
            </div>
        </section>

        <section class="section cta-band" aria-labelledby="aboutCtaHeading">
            <div class="container">
                <div class="cta-start">
                    <div class="cta-start-copy">
                        <p class="cta-eyebrow">
                            <span class="cta-eyebrow-mark" aria-hidden="true">
                                <svg class="icon" viewBox="0 0 24 24"><use href="#cat-i-check"/></svg>
                            </span>
                            সহজ · পরিষ্কার · এক জায়গায়
                        </p>
                        <h2 id="aboutCtaHeading">পরের ডকুমেন্টটা হোক Repdoc-এ</h2>
                        <p class="cta-lead">অপারেটর অ্যাকাউন্টের জন্য আবেদন করুন, লগ ইন করুন, প্রথম টুলটা খুলুন — বাকিটা নিজেই বুঝে যাবেন।</p>
                        <p class="cta-note">টেমপ্লেট দেখা আর ডাউনলোডে অ্যাকাউন্ট লাগে না; ডাউনলোড শর্তসহ ফ্রি। অ্যাকাউন্ট আর সাবস্ক্রিপশন BDRIS Tools ও ডকুমেন্ট তৈরির জেনারেটরের জন্য।</p>
                        <ul class="cta-perks">
                            <li><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-file"/></svg>রেডি টেমপ্লেট</li>
                            <li><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-shield"/></svg>হ্যাশ করা পাসওয়ার্ড</li>
                            <li><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-mobile"/></svg>সব ডিভাইসে</li>
                            <li><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-bolt"/></svg>সরাসরি ডাউনলোড</li>
                        </ul>
                    </div>
                    <figure class="cta-start-art">
                        <img src="<?= e(repdoc_url('src/assets/image/cta-start.webp')) ?>" alt="ল্যাপটপে ডকুমেন্ট তৈরি করছেন একজন অপারেটর" width="960" height="480" loading="lazy" decoding="async">
                    </figure>
                    <div class="cta-start-actions">
                        <a class="btn btn-primary" href="<?= e($APPLY_URL) ?>">
                            <span>অপারেটর হিসেবে আবেদন</span>
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-arrow"/></svg>
                        </a>
                        <a class="btn btn-secondary" href="<?= e($LOGIN_URL) ?>">লগ ইন</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php
    repdoc_catalog_footer([
        'home'  => $HOME,
        'login' => $LOGIN_URL,
        'apply' => $APPLY_URL,
    ]);
    ?>
    <script src="<?= e(repdoc_url('src/assets/js/catalog.js?v=1')) ?>" defer></script>
</body>
</html>
