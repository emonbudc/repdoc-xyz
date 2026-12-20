<?php
declare(strict_types=1);

/**
 * Repdoc — Refund Policy (ফেরত নীতি).
 *
 * Public, indexable page. Copy: Legal/Compliance final v1.0
 * (office chatroom DEC-009, owner-approved live 2026-12-13).
 * Design mirrors privacy/index.php (Soft Modern Card, privacy.css).
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/catalog.php';

$SEO_TITLE = 'ফেরত নীতি (Refund Policy) | Repdoc';
$SEO_DESC  = 'Repdoc-এর ফেরত নীতি: সাবস্ক্রিপশন ফি ফেরতের নিয়ম, ভুল পরিমাণ বা ভুল TrxID পাঠালে কী হবে, আর একমাত্র ব্যতিক্রম — সহজ বাংলায়।';
$CANON     = repdoc_canonical('refund/');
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
        'imageAlt'    => 'Repdoc — ফেরত নীতি',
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
            <section class="pp-hero pp-reveal" aria-labelledby="legalHeroTitle">
                <div class="pp-medallion" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 1 3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z"/><rect x="11" y="7" width="2" height="5" fill="#EAF0FE"/><circle cx="12" cy="15" r="1.1" fill="#EAF0FE"/></svg>
                </div>
                <p class="pp-pill"><span class="pp-pill-dot" aria-hidden="true"></span><span class="pp-pill-no">Refund</span>স্বচ্ছ নিয়ম</p>
                <h1 class="pp-title" id="legalHeroTitle">ফেরত নীতি</h1>
                <p class="pp-lead">সাবস্ক্রিপশন ফি ফেরতের নিয়ম, ভুল পরিমাণ বা ভুল TrxID পাঠালে কী হবে — সবটা সহজ ভাষায় এখানে লেখা আছে। পেমেন্টের আগে একবার পড়ে নিন।</p>
                <div class="pp-chips">
                    <span class="pp-chip">সর্বশেষ হালনাগাদ: ১৩ ডিসেম্বর ২০২৬</span>
                    <span class="pp-chip">সংস্করণ ১.০</span>
                    <span class="pp-chip">৬টি ধারা</span>
                </div>
            </section>

            <nav class="pp-crumbs" aria-label="Breadcrumb">
                <a href="<?= e($HOME) ?>">হোম</a>
                <span aria-hidden="true"> › </span>
                <span aria-current="page">ফেরত নীতি</span>
            </nav>

            <div class="pp-toc-head pp-reveal">
                <h2 class="pp-toc-title">সূচিপত্র</h2>
                <p class="pp-toc-sub">যেকোনো ধারায় সরাসরি যান</p>
            </div>
            <nav class="pp-toc-grid pp-reveal" aria-label="ফেরত নীতির সূচিপত্র">
                    <a class="pp-toc-card" href="#refund-main">
                        <span class="pp-toc-badge" data-num="0১" aria-hidden="true"></span>
                        <span class="pp-toc-name">মূল নীতি — ফেরত নয়</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#refund-wrong-amount">
                        <span class="pp-toc-badge" data-num="0২" aria-hidden="true"></span>
                        <span class="pp-toc-name">ভুল পরিমাণ পাঠালে</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#refund-wrong-trxid">
                        <span class="pp-toc-badge" data-num="0৩" aria-hidden="true"></span>
                        <span class="pp-toc-name">ভুল TrxID জমা দিলে</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#refund-verify">
                        <span class="pp-toc-badge" data-num="0৪" aria-hidden="true"></span>
                        <span class="pp-toc-name">পেমেন্ট যাচাই না হলে</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#refund-exception">
                        <span class="pp-toc-badge" data-num="0৫" aria-hidden="true"></span>
                        <span class="pp-toc-name">ব্যতিক্রম</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
                    <a class="pp-toc-card" href="#refund-contact">
                        <span class="pp-toc-badge" data-num="0৬" aria-hidden="true"></span>
                        <span class="pp-toc-name">যোগাযোগ</span>
                        <svg class="pp-toc-arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
                    </a>
            </nav>

        <section class="pp-section pp-reveal" aria-labelledby="refund-main">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0১" aria-hidden="true"></span>
                    <h2 id="refund-main">১. মূল নীতি — ফেরত নয়</h2>
                </div>
            </div>
            <p>সাবস্ক্রিপশন ফি ফেরত দেওয়া হয় না। সাবস্ক্রিপশন ডিজিটাল সেবা — অনুমোদনের সঙ্গে সঙ্গে মেয়াদ চালু হয় ও সব জেনারেটর ব্যবহার শুরু করা যায়, তাই চালু হওয়া মেয়াদের ফি ফেরতযোগ্য নয়।</p>
            <p>পেমেন্ট করার আগে প্ল্যান, দাম ও মেয়াদ ভালোভাবে দেখে নিন: মাসিক ৳৪৯৯, ৬ মাস ৳৮৯৯, ১ বছর ৳১২৯৯।</p>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="refund-wrong-amount">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0২" aria-hidden="true"></span>
                    <h2 id="refund-wrong-amount">২. ভুল পরিমাণ পাঠালে</h2>
                </div>
            </div>
            <ul>
                <li>কম পাঠালে মাসিক প্ল্যানের হিসাবে, বেশি পাঠালে বাছা প্ল্যানের হিসাবে দিন যোগ হবে (ভগ্নাংশ বাদ; যেমন ৩০০ টাকা = ১৮ দিন)।</li>
                <li>তবে ভুল পরিমাণের অর্ডার বাতিলও হতে পারে — এ বিষয়ে Repdoc-এর সিদ্ধান্তই চূড়ান্ত।</li>
                <li>তাই ঠিক পরিমাণটাই পাঠান। Send Money চার্জ আপনার — চার্জসহ নয়, প্ল্যানের পরিমাণটাই পাঠাতে হবে।</li>
                <li>একই অর্ডারে অতিরিক্ত টাকা এলে অতিরিক্ত পরিমাণের সমমূল্যের মেয়াদ যোগ হবে; ফেরত দেওয়া হবে না।</li>
            </ul>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="refund-wrong-trxid">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0৩" aria-hidden="true"></span>
                    <h2 id="refund-wrong-trxid">৩. ভুল TrxID জমা দিলে</h2>
                </div>
            </div>
            <ul>
                <li>যাচাইয়ে মিল না পেলে অনুরোধটি অনুমোদন হবে না।</li>
                <li>সেক্ষেত্রে সঠিক TrxID দিয়ে আবার জমা দিন, অথবা WhatsApp (01336710020) বা ইমেইলে (support@repdoc.xyz) যোগাযোগ করুন।</li>
                <li>ভুল TrxID-র কারণে দেরি হলে মেয়াদ শুরু হবে সঠিক তথ্যে অনুমোদনের সময় থেকে, পেমেন্টের সময় থেকে নয়।</li>
            </ul>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="refund-verify">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0৪" aria-hidden="true"></span>
                    <h2 id="refund-verify">৪. পেমেন্ট যাচাই না হলে</h2>
                </div>
            </div>
            <ul>
                <li>পেমেন্ট যাচাই সর্বোচ্চ ৫ মিনিটের মধ্যে করা হয়।</li>
                <li>৫ মিনিটের বেশি সময় গেলে বা অনুমোদন না পেলে TrxID, পরিমাণ ও পেমেন্টের সময় জানিয়ে WhatsApp বা ইমেইলে যোগাযোগ করুন।</li>
                <li>যাচাইয়ে সমস্যা Repdoc-এর দিকে হলে বিষয়টি দেখে জানানো হবে।</li>
            </ul>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="refund-exception">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0৫" aria-hidden="true"></span>
                    <h2 id="refund-exception">৫. ব্যতিক্রম</h2>
                </div>
            </div>
            <p>সাধারণ নিয়ম ফেরত নয়। একমাত্র ব্যতিক্রম — টাকা যাচাই হয়েছে কিন্তু Repdoc-এর ত্রুটিতে সেবা একেবারেই চালু করা যায়নি। প্রথমে সেবা চালু করে দেওয়া হবে; চালু করা সম্ভব না হলে পরিশোধিত অর্থ ফেরত দেওয়া হবে।</p>
        </section>

        <section class="pp-section pp-reveal" aria-labelledby="refund-contact">
            <div class="pp-sec-head">
                <span class="pp-sec-medallion" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg></span>
                <div class="pp-sec-titles">
                    <span class="pp-sec-num" data-num="0৬" aria-hidden="true"></span>
                    <h2 id="refund-contact">৬. যোগাযোগ</h2>
                </div>
            </div>
            <ul>
                <li>WhatsApp: <a href="https://wa.me/8801336710020" target="_blank" rel="noopener">01336710020</a></li>
                <li>ইমেইল: <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a></li>
                <li>যোগাযোগের সময় TrxID ও পেমেন্টের পরিমাণ জানালে যাচাই দ্রুত হয়।</li>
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
