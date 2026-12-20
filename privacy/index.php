<?php
declare(strict_types=1);

/**
 * Repdoc — Privacy Policy (গোপনীয়তা নীতি).
 *
 * Public, indexable page.
 * Design: Soft Modern Card (light hero card with chips, TOC card grid,
 * section cards with icon medallions, blue-gradient CTA)
 * — see src/assets/css/privacy.css.
 *
 * Privacy statements are written to reflect the actual implementation:
 * - Form submissions may be stored in the server database.
 * - Photos and signatures may be stored on server disk.
 * - Passwords are hashed rather than stored in plain text.
 * - Form rendering does not imply end-to-end encryption.
 * - No absolute guarantee of security is claimed.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/catalog.php';

$SEO_TITLE = 'গোপনীয়তা নীতি (Privacy Policy) | Repdoc';

$SEO_DESC = 'Repdoc-এর গোপনীয়তা নীতি জানুন। আপনার তথ্যের গোপনীয়তা, নিরাপত্তা, ফর্ম প্রক্রিয়াকরণ, ডেটা সংরক্ষণ এবং ব্যবহারকারীর অধিকার সম্পর্কে বিস্তারিত।';

$CANON     = repdoc_canonical('privacy/');
$HOME      = repdoc_url('/');
$LOGIN_URL = repdoc_url('public/login/');
$APPLY_URL = repdoc_url('Entrepreneur/apply/');
$currentUser = current_user();
$dashUrl     = $currentUser !== null ? repdoc_panel_home() : $LOGIN_URL;
$userBalance = $currentUser !== null ? (int) user_balance((int) $currentUser['id']) : 0;

?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($SEO_TITLE) ?></title>

    <meta
        name="description"
        content="<?= e($SEO_DESC) ?>"
    >

    <meta name="theme-color" content="#F4F7FC">

    <?php
    repdoc_seo_head([
        'title'       => $SEO_TITLE,
        'description' => $SEO_DESC,
        'canonical'   => $CANON,
        'type'        => 'website',
        'imageAlt'    => 'Repdoc — প্রাইভেসি পলিসি',
        'locale'      => 'bn_BD',
    ]);

    repdoc_jsonld([
        '@type'       => 'WebPage',
        '@id'         => $CANON . '#page',
        'name'        => $SEO_TITLE,
        'url'         => $CANON,
        'description' => $SEO_DESC,
        'inLanguage'  => 'bn',
        'isPartOf'    => [
            '@id' => repdoc_canonical() . '#website',
        ],
    ]);
    ?>

    <link
        rel="icon"
        type="image/png"
        href="<?= e(repdoc_url('public/favicon.png')) ?>"
    >

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&amp;family=Inter:wght@400;500;600;700;800&amp;family=Noto+Sans+Bengali:wght@400;500;600;700;800&amp;family=JetBrains+Mono:wght@400;500;600&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/shell.css?v=10')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/home.css?v=6')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/catalog.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/privacy.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/public-theme.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=10')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=3')) ?>">
</head>

<body class="catalog-page privacy-page">
    <?php
    repdoc_catalog_sprite();
    repdoc_catalog_header([
        'home'      => $HOME,
        'login'     => $LOGIN_URL,
        'apply'     => $APPLY_URL,
        'dashboard' => $dashUrl,
        'user'      => $currentUser,
        'balance'   => $userBalance,
        'active'    => '',
    ]);
    ?>

    <main class="container">
        <div class="pp-page">
            <section class="pp-hero pp-reveal" aria-labelledby="privacyHeroTitle">
                <div class="pp-medallion" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 1 3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z"/><rect x="11" y="7" width="2" height="5" fill="#EAF0FE"/><circle cx="12" cy="15" r="1.1" fill="#EAF0FE"/></svg>
                </div>
                <p class="pp-pill"><span class="pp-pill-dot" aria-hidden="true"></span><span class="pp-pill-no">Privacy</span>স্বচ্ছতা ও নিরাপত্তা</p>
                <h1 class="pp-title" id="privacyHeroTitle">গোপনীয়তা নীতি</h1>
                <p class="pp-lead">
                    আপনার তথ্য কোথায় যায়, কে দেখতে পারে, আর আপনি কী করতে পারেন — সবটা
                    সহজ ভাষায়, লুকোছাপা ছাড়া এখানে লেখা আছে। পড়তে পাঁচ মিনিট লাগবে;
                    সেই পাঁচ মিনিটই আপনার তথ্যের ওপর আপনার নিয়ন্ত্রণ।
                </p>
                <div class="pp-chips">
                    <span class="pp-chip"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 12h-5v5h5v-5zM16 1v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-1V1h-2zm3 18H5V8h14v11z"/></svg>সর্বশেষ হালনাগাদ: ১৩ ডিসেম্বর ২০২৬</span>
                    <span class="pp-chip"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z"/></svg>পড়তে ৫ মিনিট</span>
                    <span class="pp-chip"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>১১টি ধারা</span>
                </div>
            </section>

                <nav class="pp-crumbs" aria-label="Breadcrumb">
                    <a href="<?= e($HOME) ?>">হোম</a>
                    <span aria-hidden="true"> › </span>
                    <span aria-current="page">গোপনীয়তা নীতি</span>
                </nav>

                <div class="pp-toc-head pp-reveal">
                    <h2 class="pp-toc-title">সূচিপত্র</h2>
                    <p class="pp-toc-sub">যেকোনো ধারায় সরাসরি যান</p>
                </div>

                <nav class="pp-toc-grid pp-reveal" aria-label="গোপনীয়তা নীতির সূচিপত্র">
                    <a class="pp-toc-card" href="#pp-safe">
                        <span class="pp-toc-badge" data-num="০১" aria-hidden="true"></span>
                        <span class="pp-toc-name">আপনার তথ্যের নিরাপত্তা</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#pp-flow">
                        <span class="pp-toc-badge" data-num="০২" aria-hidden="true"></span>
                        <span class="pp-toc-name">ফর্ম ও ডকুমেন্ট তৈরির প্রক্রিয়া</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#pp-access">
                        <span class="pp-toc-badge" data-num="০৩" aria-hidden="true"></span>
                        <span class="pp-toc-name">আপনার তথ্য কারা দেখতে পারেন?</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#pp-nid">
                        <span class="pp-toc-badge" data-num="০৪" aria-hidden="true"></span>
                        <span class="pp-toc-name">পরিচয়পত্রের ছবি (NID / জন্ম সনদ)</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#pp-payment">
                        <span class="pp-toc-badge" data-num="০৫" aria-hidden="true"></span>
                        <span class="pp-toc-name">পেমেন্ট তথ্য</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#pp-draft">
                        <span class="pp-toc-badge" data-num="০৬" aria-hidden="true"></span>
                        <span class="pp-toc-name">ড্রাফট ও অস্থায়ী ফাইল</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#pp-retention">
                        <span class="pp-toc-badge" data-num="০৭" aria-hidden="true"></span>
                        <span class="pp-toc-name">তথ্য রাখার মেয়াদ</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#pp-delete">
                        <span class="pp-toc-badge" data-num="০৮" aria-hidden="true"></span>
                        <span class="pp-toc-name">অ্যাকাউন্ট মোছা</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#pp-cookies">
                        <span class="pp-toc-badge" data-num="০৯" aria-hidden="true"></span>
                        <span class="pp-toc-name">কুকি ও তৃতীয় পক্ষের সেবা</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#pp-rights">
                        <span class="pp-toc-badge" data-num="১০" aria-hidden="true"></span>
                        <span class="pp-toc-name">আপনার অধিকার ও তথ্য সংশোধন</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#pp-updates">
                        <span class="pp-toc-badge" data-num="১১" aria-hidden="true"></span>
                        <span class="pp-toc-name">গোপনীয়তা নীতির পরিবর্তন</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                </nav>

        <!-- Section 1: Information security -->
        <section class="pp-section pp-reveal" aria-labelledby="pp-safe">

            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="০১" aria-hidden="true"></span>
                    <h2 id="pp-safe">১. আপনার তথ্যের নিরাপত্তা</h2>
                </div>
            </div>

            <p class="pp-summary"><strong>এক কথায়:</strong> আপনার তথ্য সুরক্ষিত রাখতে আমরা যথাসাধ্য ব্যবস্থা নিই, পাসওয়ার্ড কখনো সরাসরি রাখি না — তবে শতভাগ নিরাপত্তার গ্যারান্টি কেউ দিতে পারে না, আমরাও দিই না।</p>

            <p>
                আপনার তথ্যের গোপনীয়তা রক্ষা করা Repdoc-এর
                অন্যতম প্রধান অগ্রাধিকার। তথ্য সুরক্ষিত রাখতে
                আমরা উপযুক্ত প্রযুক্তিগত ও প্রশাসনিক
                নিরাপত্তাব্যবস্থা বজায় রাখার চেষ্টা করি।
            </p>

            <ul>
                <li>
                    সেবা পরিচালনার জন্য প্রয়োজনীয় তথ্য আমাদের
                    নিয়ন্ত্রিত সার্ভারে সংরক্ষণ করা হতে পারে।
                </li>

                <li>
                    পাসওয়ার্ড সরাসরি সংরক্ষণ করা হয় না;
                    নিরাপদ পদ্ধতিতে হ্যাশ করে রাখা হয়।
                </li>

                <li>
                    অননুমোদিত প্রবেশ ও তথ্যের অপব্যবহার
                    প্রতিরোধে উপযুক্ত নিরাপত্তাব্যবস্থা
                    প্রয়োগ করা হয়।
                </li>

                <li>
                    আপনার তথ্য অনুমতি ছাড়া প্রকাশ বা বিক্রি
                    করা আমাদের নীতি নয়।
                </li>
            </ul>

            <p>
                <strong>আমাদের অঙ্গীকার:</strong>
                আপনার তথ্যের নিরাপত্তা ও গোপনীয়তাকে আমরা
                সর্বোচ্চ গুরুত্ব দিই। তবে ইন্টারনেটভিত্তিক
                কোনো সেবায় সব ধরনের ঝুঁকি থেকে শতভাগ
                নিরাপত্তার পরম নিশ্চয়তা দেওয়া সম্ভব নয়।
            </p>

        </section>

        <!-- Section 2: Forms and document generation -->
        <section class="pp-section pp-reveal" aria-labelledby="pp-flow">

            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="০২" aria-hidden="true"></span>
                    <h2 id="pp-flow">২. ফর্ম ও ডকুমেন্ট তৈরির প্রক্রিয়া</h2>
                </div>
            </div>

            <p class="pp-summary"><strong>এক কথায়:</strong> ফর্মে দেওয়া তথ্য আমাদের সার্ভারে পৌঁছাতে ও সংরক্ষিত হতে পারে — “তথ্য কখনো সার্ভারে যায় না” এমন দাবি আমরা করি না।</p>

            <p>
                Repdoc-এর ফর্মগুলো এমনভাবে তৈরি, যাতে আপনি
                একটি অ্যাকাউন্টে লগইন করে তথ্য দেওয়া, ডকুমেন্ট
                তৈরি আর Word ও PDF ফরম্যাটে ডাউনলোড — সব কাজ
                একই প্ল্যাটফর্মে শেষ করতে পারেন। ফর্ম পূরণ থেকে
                ডকুমেন্ট তৈরি ও ডাউনলোড পর্যন্ত পুরো প্রক্রিয়াটি
                একটি সমন্বিত কার্যপ্রবাহে, একই সেবার অংশ হিসেবে
                পরিচালিত হয়।
            </p>

            <p>
                তবে একটা কথা পরিষ্কার করে বলা দরকার: <span class="pp-emphasis">End-to-end rendering</span>
                এবং <span class="pp-emphasis">End-to-end encryption</span>
                এক বিষয় নয়। ফর্ম রেন্ডার করা বা ডকুমেন্ট
                তৈরি করার অর্থ এই নয় যে তথ্য পুরো প্রক্রিয়ায়
                এনক্রিপ্টেড থাকে অথবা কখনো সার্ভারে পৌঁছায় না।
            </p>

            <p>
                সেবার কার্যক্রম অনুযায়ী ফর্মে জমা দেওয়া তথ্য,
                ডকুমেন্ট-সংক্রান্ত রেকর্ড এবং আপলোড করা ছবি
                বা স্বাক্ষর আমাদের সার্ভারে সংরক্ষিত হতে পারে।
                তাই আপনার তথ্য সার্ভারে কখনোই যায় না—
                এমন দাবি আমরা করি না।
            </p>

        </section>

        <!-- Section 3: Access and disclosure -->
        <section class="pp-section pp-reveal" aria-labelledby="pp-access">

            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="০৩" aria-hidden="true"></span>
                    <h2 id="pp-access">৩. আপনার তথ্য কারা দেখতে পারেন?</h2>
                </div>
            </div>

            <p class="pp-summary"><strong>এক কথায়:</strong> আপনি নিজে, আর সাইট চালানোর দায়িত্বে থাকা অনুমোদিত অ্যাডমিন — এর বাইরে কারও কাছে আপনার তথ্য বিক্রি বা প্রকাশ করা হয় না।</p>

            <p>
                আপনার তথ্যের প্রবেশাধিকার অনুমোদিত
                ব্যবহারকারী এবং সেবা পরিচালনার দায়িত্বে থাকা
                অনুমোদিত অ্যাডমিনের মধ্যে সীমাবদ্ধ রাখার
                উদ্দেশ্যে নিরাপত্তাব্যবস্থা প্রয়োগ করা হয়।
            </p>

            <ul>
                <li>
                    আপনার অ্যাকাউন্টের মাধ্যমে সংশ্লিষ্ট
                    তথ্য ও সেবা ব্যবহার করা যায়।
                </li>

                <li>
                    সাইট পরিচালনা, কারিগরি সহায়তা ও
                    প্রয়োজনীয় প্রশাসনিক কাজের জন্য
                    অনুমোদিত অ্যাডমিন তথ্য দেখতে পারেন।
                </li>

                <li>
                    আপনার তথ্য প্রকাশ্যে প্রদর্শন বা
                    অননুমোদিত তৃতীয় পক্ষের কাছে বিক্রি
                    করা আমাদের নীতি নয়।
                </li>
            </ul>

            <p>
                আইনগত বাধ্যবাধকতা বা বৈধ নিরাপত্তাজনিত
                প্রয়োজন দেখা দিলে প্রযোজ্য আইন অনুযায়ী
                তথ্য ব্যবহারের প্রয়োজন হতে পারে।
            </p>

        </section>


        <!-- Section: ৪. পরিচয়পত্রের ছবি (NID / জন্ম সনদ) (Legal v1.0, DEC-009) -->
        <section class="pp-section pp-reveal" aria-labelledby="pp-nid">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="০৪" aria-hidden="true"></span>
                    <h2 id="pp-nid">৪. পরিচয়পত্রের ছবি (NID / জন্ম সনদ)</h2>
                </div>
            </div>
            <p class="pp-summary"><strong>এক কথায়:</strong> NID বা জন্ম সনদের ছবি শুধু আবেদন যাচাইয়ের কাজে ব্যবহার হয়; কাজ শেষে মোছার নিয়ম আছে।</p>
            <ul>
                <li>BDRIS আবেদন ও যাচাইয়ের প্রয়োজনে NID বা জন্ম সনদের ছবি আপলোড করতে হতে পারে।</li>
                <li>এই ছবি শুধু আবেদন প্রক্রিয়া ও যাচাইয়ের কাজে ব্যবহার হয়; অন্য কোনো কাজে ব্যবহার করা হয় না, কারো কাছে বিক্রি বা প্রকাশ করা হয় না।</li>
                <li>ছবি দেখতে পারেন শুধু আপনি নিজে আর সেবা পরিচালনার দায়িত্বে থাকা অনুমোদিত অ্যাডমিন।</li>
                <li>আবেদনের খসড়া (ড্রাফট) সর্বোচ্চ ৫০টি, শেষ save থেকে ১ মাস থাকে; ড্রাফট মুছলে, মেয়াদ শেষ হলে বা সফল submit হলে সংশ্লিষ্ট ড্রাফট ফাইল মুছে যায়।</li>
                <li>2FA reset-এর NID ও selfie সিদ্ধান্তের পর মুছে ফেলা হয়।</li>
                <li>ছবি মুছে ফেলার অনুরোধ থাকলে অ্যাকাউন্টে লগইন করে অ্যাডমিনের সঙ্গে যোগাযোগ করুন (WhatsApp 01336710020, support@repdoc.xyz)।</li>
            </ul>
        </section>

        <!-- Section: ৫. পেমেন্ট তথ্য (Legal v1.0, DEC-009) -->
        <section class="pp-section pp-reveal" aria-labelledby="pp-payment">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="০৫" aria-hidden="true"></span>
                    <h2 id="pp-payment">৫. পেমেন্ট তথ্য</h2>
                </div>
            </div>
            <p class="pp-summary"><strong>এক কথায়:</strong> পেমেন্ট যাচাইয়ের জন্য শুধু TrxID ও পরিমাণ রাখা হয়; PIN/OTP কখনো নেওয়া হয় না।</p>
            <ul>
                <li>সাবস্ক্রিপশনের পেমেন্ট যাচাইয়ের জন্য শুধু TrxID, পেমেন্টের পরিমাণ ও মাধ্যম (বিকাশ/নগদ) সংরক্ষণ করা হয়।</li>
                <li><strong>Repdoc কখনো আপনার bKash/Nagad PIN বা OTP চায় না এবং সংরক্ষণ করে না।</strong></li>
                <li>পেমেন্টের তথ্য শুধু যাচাই ও হিসাবের কাজে ব্যবহার হয়; TrxID, পরিমাণ ও মাধ্যম হিসাব ও বিরোধ মীমাংসার জন্য অ্যাকাউন্ট থাকা পর্যন্ত সংরক্ষিত থাকবে।</li>
            </ul>
        </section>

        <!-- Section: ৬. ড্রাফট ও অস্থায়ী ফাইল (Legal v1.0, DEC-009) -->
        <section class="pp-section pp-reveal" aria-labelledby="pp-draft">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="০৬" aria-hidden="true"></span>
                    <h2 id="pp-draft">৬. ড্রাফট ও অস্থায়ী ফাইল</h2>
                </div>
            </div>
            <p class="pp-summary"><strong>এক কথায়:</strong> ফর্মের খসড়া আপনার কাজ চালিয়ে নেওয়ার জন্য রাখা হয়; জমা সফল হলে মুছে যায়।</p>
            <ul>
                <li>ফর্ম পূরণের সময় খসড়া স্বয়ংক্রিয়ভাবে সংরক্ষণ হতে পারে, যাতে কাজ মাঝপথে হারিয়ে না যায়।</li>
                <li>আবেদনের খসড়া (ড্রাফট) সর্বোচ্চ ৫০টি, শেষ save থেকে ১ মাস থাকে; ড্রাফট মুছলে, মেয়াদ শেষ হলে বা সফল submit হলে সংশ্লিষ্ট ড্রাফট ফাইল মুছে যায়।</li>
                <li>ড্রাফট শুধু নিজের অ্যাকাউন্টে থাকে; অ্যাডমিন অন্যের ড্রাফট দেখে না।</li>
            </ul>
        </section>

        <!-- Section: ৭. তথ্য রাখার মেয়াদ (Legal v1.0, DEC-009) -->
        <section class="pp-section pp-reveal" aria-labelledby="pp-retention">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="০৭" aria-hidden="true"></span>
                    <h2 id="pp-retention">৭. তথ্য রাখার মেয়াদ</h2>
                </div>
            </div>
            <p class="pp-summary"><strong>এক কথায়:</strong> তথ্য প্রয়োজনের সময়টুকুই রাখা হয়; মেয়াদ শেষে মোছা হয়।</p>
            <ul>
                <li>আবেদনের খসড়া: সর্বোচ্চ ৫০টি, শেষ save থেকে ১ মাস।</li>
                <li>পেমেন্ট রেকর্ড (TrxID, পরিমাণ, মাধ্যম): হিসাব ও বিরোধ মীমাংসার জন্য অ্যাকাউন্ট থাকা পর্যন্ত।</li>
                <li>2FA reset-এর NID ও selfie: সিদ্ধান্তের পর মুছে ফেলা হয়।</li>
            </ul>
        </section>

        <!-- Section: ৮. অ্যাকাউন্ট মোছা (Legal v1.0, DEC-009) -->
        <section class="pp-section pp-reveal" aria-labelledby="pp-delete">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="০৮" aria-hidden="true"></span>
                    <h2 id="pp-delete">৮. অ্যাকাউন্ট মোছা</h2>
                </div>
            </div>
            <p class="pp-summary"><strong>এক কথায়:</strong> অনুরোধ ও পরিচয় যাচাইয়ের পর অ্যাকাউন্ট ও ড্রাফট মোছা হবে।</p>
            <ul>
                <li>WhatsApp বা ইমেইলে অনুরোধ ও পরিচয় যাচাইয়ের পর অ্যাকাউন্ট ও ড্রাফট মোছা হবে।</li>
                <li>হিসাব/বিরোধের জন্য প্রয়োজনীয় পেমেন্ট রেকর্ড এই নিয়মের আওতায় থাকবে।</li>
                <li>মোছা তথ্য ব্যাকআপ থেকে পুনরুদ্ধার করে অন্য কাজে ব্যবহার করা হবে না।</li>
            </ul>
        </section>

        <!-- Section 9: Cookies and third parties -->
        <section class="pp-section pp-reveal" aria-labelledby="pp-cookies">

            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.6" fill="none" stroke="#1E4FE0" stroke-width="2.1"/><circle cx="9" cy="9.4" r="1.5"/><circle cx="14.8" cy="8.8" r="1.3"/><circle cx="10" cy="14.6" r="1.6"/><circle cx="15.2" cy="13.8" r="1.2"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="০৯" aria-hidden="true"></span>
                    <h2 id="pp-cookies">৯. কুকি ও তৃতীয় পক্ষের সেবা</h2>
                </div>
            </div>

            <p class="pp-summary"><strong>এক কথায়:</strong> আমরা শুধু লগইন চালু রাখার সেশন কুকি ব্যবহার করি; বিজ্ঞাপন বা ট্র্যাকিং কুকি ব্যবহার না করাই আমাদের নীতি।</p>

            <p>
                লগইন অবস্থা বজায় রাখা এবং সাইটের প্রয়োজনীয়
                কার্যক্রম পরিচালনার জন্য সেশন কুকি ব্যবহার
                করা হতে পারে।
            </p>

            <p>
                ফন্ট ও ডিজাইন-সম্পর্কিত কিছু রিসোর্স
                তৃতীয় পক্ষের CDN থেকে লোড হতে পারে।
                এর ফলে সংশ্লিষ্ট সেবাদাতার কাছে IP ঠিকানা,
                ব্রাউজারের তথ্য বা অন্যান্য প্রয়োজনীয়
                প্রযুক্তিগত তথ্য পৌঁছাতে পারে।
            </p>

            <p>
                আমরা বিজ্ঞাপন বা ট্র্যাকিং কুকি ব্যবহার
                না করার নীতি অনুসরণ করি। তবে সাইটে
                সংযুক্ত তৃতীয় পক্ষের সেবাগুলোর নিজস্ব
                তথ্য-সংগ্রহ ও গোপনীয়তা নীতি আলাদা হতে পারে।
            </p>

        </section>

        <!-- Section 5: User rights -->
        <section class="pp-section pp-reveal" aria-labelledby="pp-rights">

            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 1 3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="১০" aria-hidden="true"></span>
                    <h2 id="pp-rights">১০. আপনার অধিকার ও তথ্য সংশোধন</h2>
                </div>
            </div>

            <p class="pp-summary"><strong>এক কথায়:</strong> তথ্য বদলাতে, সহায়তা পেতে বা অ্যাকাউন্ট মুছে ফেলতে চাইলে লগইন করে অ্যাডমিনের সঙ্গে যোগাযোগ করুন।</p>

            <p>
                আপনি আপনার তথ্য সংশোধন, অ্যাকাউন্ট-সংক্রান্ত
                সহায়তা অথবা অ্যাকাউন্ট মুছে ফেলার অনুরোধ
                জানাতে পারেন।
            </p>

            <p>
                এ জন্য আপনার অ্যাকাউন্টে
                <a href="<?= e($LOGIN_URL) ?>">লগ ইন</a>
                করে সাইট অ্যাডমিনের সঙ্গে যোগাযোগ করুন:
                WhatsApp <a href="https://wa.me/8801336710020" target="_blank" rel="noopener">01336710020</a>,
                ইমেইল <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a>।
                প্রয়োজন অনুযায়ী আপনার UDC অফিসের মাধ্যমেও
                সহায়তা নিতে পারেন।
            </p>

            <p>
                প্রযোজ্য আইন এবং বৈধ তথ্য সংরক্ষণ-সংক্রান্ত
                বাধ্যবাধকতা অনুসারে অনুরোধগুলো পর্যালোচনা
                করা হবে।
            </p>

        </section>

        <!-- Section 6: Policy updates -->
        <section class="pp-section pp-reveal" aria-labelledby="pp-updates">

            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="১১" aria-hidden="true"></span>
                    <h2 id="pp-updates">১১. গোপনীয়তা নীতির পরিবর্তন</h2>
                </div>
            </div>

            <p class="pp-summary"><strong>এক কথায়:</strong> নীতি বদলালে এই পেজেই নতুন নীতি আর হালনাগাদের তারিখ প্রকাশ পাবে।</p>

            <p>
                সেবার কার্যক্রম, নিরাপত্তাব্যবস্থা বা
                প্রযোজ্য প্রয়োজন অনুযায়ী এই নীতি পরিবর্তিত
                হতে পারে। গুরুত্বপূর্ণ পরিবর্তন হলে
                এই পৃষ্ঠায় সংশোধিত নীতি ও হালনাগাদের
                তারিখ প্রকাশ করা হবে।
            </p>

        </section>

        <!-- Navigation actions -->
        <div class="pp-cta pp-reveal">
        <div class="pp-actions">

            <a
                class="btn btn-primary"
                href="<?= e($HOME) ?>"
            >
                হোমপেজে ফিরুন
            </a>

            <a
                class="btn btn-secondary"
                href="<?= e($LOGIN_URL) ?>"
            >
                লগ ইন
            </a>

        </div>

        <p class="auth-sub pp-fine">
            সংস্করণ ১.০; কার্যকর ও “সর্বশেষ হালনাগাদ” তারিখ: ১৩ ডিসেম্বর ২০২৬।
            Repdoc — আপনার ডিজিটাল কাজের জন্য একটি
            নির্ভরযোগ্য ও দায়িত্বশীল প্ল্যাটফর্ম।
        </p>
        </div>
        </div>
    </main>

    <?php repdoc_catalog_footer(['home' => $HOME, 'login' => $LOGIN_URL, 'apply' => $APPLY_URL, 'guide_href' => repdoc_url('/') . '#guide']); ?>

    <script src="<?= e(repdoc_url('src/assets/js/catalog.js?v=1')) ?>" defer></script>
    <script>
    (function () {
        var els = document.querySelectorAll('.pp-reveal');
        if (!els.length) return;
        var revealAll = function () {
            els.forEach(function (el) { el.classList.add('pp-in'); });
        };
        var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced || !('IntersectionObserver' in window)) { revealAll(); return; }
        document.documentElement.classList.add('pp-js');
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) {
                    en.target.classList.add('pp-in');
                    io.unobserve(en.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -4% 0px' });
        els.forEach(function (el, i) {
            el.style.transitionDelay = ((i % 3) * 60) + 'ms';
            io.observe(el);
        });
        setTimeout(revealAll, 1600);
    })();
    </script>
</body>
</html>