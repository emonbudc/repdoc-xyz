<?php
declare(strict_types=1);

/**
 * Repdoc — Terms of Service (সেবার শর্তাবলি).
 *
 * Public, indexable page. Copy: Legal/Compliance final v1.0
 * (office chatroom DEC-009, owner-approved live 2026-12-13).
 * Design mirrors privacy/index.php (Soft Modern Card, privacy.css).
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/catalog.php';

$SEO_TITLE = 'সেবার শর্তাবলি (Terms of Service) | Repdoc';
$SEO_DESC  = 'Repdoc-এর সেবার শর্তাবলি: অ্যাকাউন্ট, সাবস্ক্রিপশন ও দাম, পেমেন্ট, BDRIS টুলের ব্যবহার, দায়সীমা ও যোগাযোগের নিয়ম সহজ বাংলায়।';
$CANON     = repdoc_canonical('terms/');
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
    <meta name="description" content="<?= e($SEO_DESC) ?>">
    <meta name="theme-color" content="#F4F7FC">
    <?php
    repdoc_seo_head([
        'title'       => $SEO_TITLE,
        'description' => $SEO_DESC,
        'canonical'   => $CANON,
        'type'        => 'website',
        'imageAlt'    => 'Repdoc — সেবার শর্তাবলি',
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
    ]);
    ?>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&amp;family=Inter:wght@400;500;600;700;800&amp;family=Noto+Sans+Bengali:wght@400;500;600;700;800&amp;family=JetBrains+Mono:wght@400;500;600&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/shell.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/home.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/catalog.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/privacy.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/public-theme.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=9')) ?>">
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
            <section class="pp-hero pp-reveal" aria-labelledby="legalHeroTitle">
                <div class="pp-medallion" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 1 3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z"/><rect x="11" y="7" width="2" height="5" fill="#EAF0FE"/><circle cx="12" cy="15" r="1.1" fill="#EAF0FE"/></svg>
                </div>
                <p class="pp-pill"><span class="pp-pill-dot" aria-hidden="true"></span><span class="pp-pill-no">Terms</span>স্বচ্ছ নিয়ম</p>
                <h1 class="pp-title" id="legalHeroTitle">সেবার শর্তাবলি</h1>
                <p class="pp-lead">Repdoc ব্যবহারের নিয়মগুলো সহজ ভাষায় এখানে লেখা আছে — অ্যাকাউন্ট, সাবস্ক্রিপশন, পেমেন্ট আর দায়সীমা। সেবা ব্যবহারের আগে একবার পড়ে নিন।</p>
                <div class="pp-chips">
                    <span class="pp-chip">সর্বশেষ হালনাগাদ: ১৩ ডিসেম্বর ২০২৬</span>
                    <span class="pp-chip">সংস্করণ ১.০</span>
                    <span class="pp-chip">১০টি ধারা</span>
                </div>
            </section>

            <nav class="pp-crumbs" aria-label="Breadcrumb">
                <a href="<?= e($HOME) ?>">হোম</a>
                <span aria-hidden="true"> › </span>
                <span aria-current="page">সেবার শর্তাবলি</span>
            </nav>

            <div class="pp-toc-head pp-reveal">
                <h2 class="pp-toc-title">সূচিপত্র</h2>
                <p class="pp-toc-sub">যেকোনো ধারায় সরাসরি যান</p>
            </div>
            <nav class="pp-toc-grid pp-reveal" aria-label="সেবার শর্তাবলির সূচিপত্র">
                    <a class="pp-toc-card" href="#terms-what">
                        <span class="pp-toc-badge" data-num="0১" aria-hidden="true"></span>
                        <span class="pp-toc-name">Repdoc কী</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#terms-account">
                        <span class="pp-toc-badge" data-num="0২" aria-hidden="true"></span>
                        <span class="pp-toc-name">অ্যাকাউন্ট</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#terms-subscription">
                        <span class="pp-toc-badge" data-num="0৩" aria-hidden="true"></span>
                        <span class="pp-toc-name">সাবস্ক্রিপশন ও দাম</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#terms-payment">
                        <span class="pp-toc-badge" data-num="0৪" aria-hidden="true"></span>
                        <span class="pp-toc-name">পেমেন্ট</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#terms-bdris">
                        <span class="pp-toc-badge" data-num="0৫" aria-hidden="true"></span>
                        <span class="pp-toc-name">BDRIS ও সরকারি আবেদন</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#terms-use">
                        <span class="pp-toc-badge" data-num="0৬" aria-hidden="true"></span>
                        <span class="pp-toc-name">ব্যবহারের নিয়ম</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#terms-privacy">
                        <span class="pp-toc-badge" data-num="0৭" aria-hidden="true"></span>
                        <span class="pp-toc-name">তথ্য ও গোপনীয়তা</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#terms-liability">
                        <span class="pp-toc-badge" data-num="0৮" aria-hidden="true"></span>
                        <span class="pp-toc-name">দায়সীমা</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#terms-changes">
                        <span class="pp-toc-badge" data-num="0৯" aria-hidden="true"></span>
                        <span class="pp-toc-name">শর্তের পরিবর্তন</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#terms-contact">
                        <span class="pp-toc-badge" data-num="১০" aria-hidden="true"></span>
                        <span class="pp-toc-name">যোগাযোগ</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
            </nav>

        <section class="pp-section pp-reveal" aria-labelledby="terms-what">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0১" aria-hidden="true"></span>
                    <h2 id="terms-what">১. Repdoc কী</h2>
                </div>
            </div>
            <p>Repdoc একটি বাংলাদেশি অনলাইন প্ল্যাটফর্ম — বাংলা ডকুমেন্ট টেমপ্লেট, সার্টিফিকেট/সনদ, PDF টুল, CV মেকার, Android অ্যাপ, আর ইউনিয়ন পরিষদ অপারেটরদের জন্য BDRIS জন্ম/মৃত্যু নিবন্ধন টুল।</p>
            <p><strong>Repdoc সরকারি সেবা নয়।</strong> Repdoc কোনো সরকারি দপ্তর নয়, সরকারের সঙ্গে এর কোনো সম্পর্ক নেই, এবং Repdoc-এর কোনো সেবা সরকারি সেবা হিসেবে দাবি করা হয় না।</p>
            <p>Android অ্যাপ ব্যবহারেও এই একই শর্তাবলি প্রযোজ্য; আলাদা শর্ত নয়।</p>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="terms-account">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0২" aria-hidden="true"></span>
                    <h2 id="terms-account">২. অ্যাকাউন্ট</h2>
                </div>
            </div>
            <ul>
                <li>সেবা ব্যবহারের জন্য Repdoc অ্যাকাউন্ট দরকার। অপারেটর হিসেবে আবেদন করে অ্যাকাউন্ট তৈরি করা হয়।</li>
                <li>অ্যাকাউন্টের তথ্য সঠিক ও হালনাগাদ রাখার দায় আপনার।</li>
                <li>আপনার পাসওয়ার্ড ও লগইন তথ্য গোপন রাখুন; অন্য কাউকে দিয়ে অ্যাকাউন্ট ব্যবহার করাবেন না।</li>
                <li>নিরাপত্তার জন্য একসাথে একটি ডিভাইসে লগইন থাকে; ১ ঘণ্টা নিষ্ক্রিয় থাকলে লগইন শেষ হয়। নতুন ডিভাইসে লগইনের জন্য পুরনো ডিভাইসের অনুমোদন অথবা opt-in authenticator কোড লাগে।</li>
                <li>অ্যাকাউন্টের অপব্যবহার হলে বা সেবার নিয়ম ভাঙলে Repdoc অ্যাকাউন্ট বন্ধ বা সীমিত করতে পারে।</li>
            </ul>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="terms-subscription">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0৩" aria-hidden="true"></span>
                    <h2 id="terms-subscription">৩. সাবস্ক্রিপশন ও দাম</h2>
                </div>
            </div>
            <ul>
                <li>সাবস্ক্রিপশন প্ল্যান: মাসিক ৳৪৯৯, ৬ মাস ৳৮৯৯, ১ বছর ৳১২৯৯।</li>
                <li>সব প্ল্যানে একই সুবিধা — শুধু মেয়াদে পার্থক্য। মেয়াদ যত লম্বা, মাসপ্রতি খরচ তত কম।</li>
                <li>মেয়াদ থাকতে আবার কিনলে নতুন মেয়াদ বর্তমান মেয়াদের শেষে যোগ হয় — আগেভাগে কিনলেও দিন নষ্ট হয় না।</li>
                <li>সাবস্ক্রিপশন ছাড়াও সব টেমপ্লেট ফাইল ফ্রি ডাউনলোড করা যায় — ১৫ সেকেন্ডের অ্যাড দেখে, দিনে সর্বোচ্চ ৫টি। সাবস্ক্রাইবারদের জন্য অ্যাড নেই, দৈনিক লিমিট নেই।</li>
            </ul>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="terms-payment">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0৪" aria-hidden="true"></span>
                    <h2 id="terms-payment">৪. পেমেন্ট</h2>
                </div>
            </div>
            <ul>
                <li>পেমেন্ট: বিকাশ বা নগদে Send Money করে TrxID জমা দিতে হয়।</li>
                <li>Send Money চার্জ আপনার — ঠিক প্ল্যানের পরিমাণটাই পাঠান, চার্জ আলাদা যোগ হবে।</li>
                <li><strong>Repdoc কখনো আপনার PIN বা OTP চাইবে না।</strong> কেউ Repdoc-এর নামে PIN/OTP চাইলে দেবেন না।</li>
                <li>পেমেন্ট যাচাই সর্বোচ্চ ৫ মিনিটের মধ্যে করা হয়। অনুমোদন হলে খবর ইমেইলে পাবেন, মেয়াদ প্রোফাইল পেজে দেখতে পাবেন, আর সব জেনারেটর সঙ্গে সঙ্গে ব্যবহার করা যাবে।</li>
                <li>ভুল পরিমাণ বা ভুল TrxID-র নিয়ম <a href="<?= e(repdoc_url('refund/')) ?>">Refund Policy</a>-তে লেখা আছে।</li>
            </ul>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="terms-bdris">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0৫" aria-hidden="true"></span>
                    <h2 id="terms-bdris">৫. BDRIS ও সরকারি আবেদন</h2>
                </div>
            </div>
            <ul>
                <li>Repdoc-এর BDRIS টুল জন্ম/মৃত্যু নিবন্ধনের আবেদন, সংশোধন ও সার্চ তৈরিতে সহায়তা করে — এটি সরকারি আবেদনের বিকল্প নয়, সহায়ক মাধ্যম মাত্র।</li>
                <li>আবেদনে দেওয়া তথ্যের সঠিকতার সম্পূর্ণ দায় আবেদনকারীর। ভুল তথ্যে আবেদন বাতিল বা দেরি হলে তার দায় Repdoc-এর নয়।</li>
                <li>সরকারি ফি, সিদ্ধান্ত, যাচাই ও সময়সীমা সংশ্লিষ্ট সরকারি দপ্তরের নিয়মে চলে; এগুলোর ওপর Repdoc-এর নিয়ন্ত্রণ নেই।</li>
                <li>জমা দেওয়ার আগে তথ্য মিলিয়ে দেখা আবেদনকারীর দায়িত্ব।</li>
            </ul>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="terms-use">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0৬" aria-hidden="true"></span>
                    <h2 id="terms-use">৬. ব্যবহারের নিয়ম</h2>
                </div>
            </div>
            <ul>
                <li>সেবা শুধু বৈধ কাজে ব্যবহার করবেন।</li>
                <li>অন্যের তথ্য, অ্যাকাউন্ট বা পরিচয় দিয়ে সেবা ব্যবহার করবেন না।</li>
                <li>জালিয়াতি, অন্যের তথ্য ব্যবহার বা অপব্যবহারে অ্যাকাউন্ট তাৎক্ষণিক বন্ধ বা সীমিত হতে পারে।</li>
                <li>অ্যাকাউন্ট বন্ধ হলে আপিল করা যায় WhatsApp 01336710020 বা support@repdoc.xyz-এ; যাচাইয়ের পর সিদ্ধান্ত জানানো হবে।</li>
            </ul>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="terms-privacy">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0৭" aria-hidden="true"></span>
                    <h2 id="terms-privacy">৭. তথ্য ও গোপনীয়তা</h2>
                </div>
            </div>
            <ul>
                <li>আপনার তথ্য কীভাবে সংগ্রহ, সংরক্ষণ ও মোছা হয় — তা <a href="<?= e(repdoc_url('privacy/')) ?>">Privacy Policy</a>-তে লেখা আছে। সেবা ব্যবহারের মাধ্যমে আপনি Privacy Policy মেনে নিচ্ছেন।</li>
                <li>NID/জন্ম সনদের ছবি, ড্রাফট ফাইল ও পেমেন্ট তথ্য সংক্রান্ত নিয়ম Privacy Policy-র সংশ্লিষ্ট ধারায় দেখুন।</li>
            </ul>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="terms-liability">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0৮" aria-hidden="true"></span>
                    <h2 id="terms-liability">৮. দায়সীমা</h2>
                </div>
            </div>
            <ul>
                <li>Repdoc-এর সর্বোচ্চ দায় সংশ্লিষ্ট ব্যবহারকারীর সর্বশেষ পরিশোধিত সাবস্ক্রিপশন ফি পর্যন্ত; কখনো সাবস্ক্রিপশন ফি পরিশোধ করেননি এমন ব্যবহারকারীর ক্ষেত্রে আর্থিক দায় থাকবে না।</li>
                <li>সেবা “যেমন আছে” ভিত্তিতে দেওয়া হয়। সরকারি সিদ্ধান্ত, ফি, সময়সীমা, ইন্টারনেট ও বিকাশ/নগদ সিস্টেমের সমস্যার দায় Repdoc-এর নয়।</li>
            </ul>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="terms-changes">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0৯" aria-hidden="true"></span>
                    <h2 id="terms-changes">৯. শর্তের পরিবর্তন</h2>
                </div>
            </div>
            <ul>
                <li>সেবা, দাম বা নিয়ম বদলালে এই পেজেই হালনাগাদ শর্ত ও তারিখ প্রকাশ করা হবে। গুরুত্বপূর্ণ পরিবর্তন হলে জানানো হবে।</li>
                <li>পরিবর্তনের পর সেবা ব্যবহার চালিয়ে গেলে নতুন শর্ত মেনে নেওয়া হয়েছে বলে ধরা হবে।</li>
                <li>সংস্করণ ১.০। যেদিন পেজ live প্রকাশিত হবে, সেই তারিখই কার্যকর ও “সর্বশেষ হালনাগাদ” তারিখ হিসেবে পেজে বসবে।</li>
            </ul>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="terms-contact">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="১০" aria-hidden="true"></span>
                    <h2 id="terms-contact">১০. যোগাযোগ</h2>
                </div>
            </div>
            <ul>
                <li>WhatsApp: <a href="https://wa.me/8801336710020" target="_blank" rel="noopener">01336710020</a></li>
                <li>ইমেইল: <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a></li>
            </ul>
        </section>

            <div class="pp-cta pp-reveal">
                <div class="pp-actions">
                    <a class="btn btn-primary" href="<?= e($HOME) ?>">হোমপেজে ফিরুন</a>
                    <a class="btn btn-secondary" href="<?= e($LOGIN_URL) ?>">লগ ইন</a>
                </div>
                <p class="auth-sub pp-fine">সংস্করণ ১.০; কার্যকর ও “সর্বশেষ হালনাগাদ” তারিখ: ১৩ ডিসেম্বর ২০২৬।</p>
            </div>
        </div>
    </main>
    <?php repdoc_catalog_footer(['home' => $HOME, 'login' => $LOGIN_URL, 'apply' => $APPLY_URL, 'guide_href' => repdoc_url('/') . '#guide']); ?>
    <script src="<?= e(repdoc_url('src/assets/js/catalog.js?v=1')) ?>" defer></script>
    <script>
    (function () {
        var els = document.querySelectorAll('.pp-reveal');
        if (!els.length) return;
        var revealAll = function () { els.forEach(function (el) { el.classList.add('pp-in'); }); };
        var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced || !('IntersectionObserver' in window)) { revealAll(); return; }
        document.documentElement.classList.add('pp-js');
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { en.target.classList.add('pp-in'); io.unobserve(en.target); }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -4% 0px' });
        els.forEach(function (el, i) { el.style.transitionDelay = ((i % 3) * 60) + 'ms'; io.observe(el); });
        setTimeout(revealAll, 1600);
    })();
    </script>
</body>
</html>
