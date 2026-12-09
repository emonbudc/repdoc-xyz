<?php
declare(strict_types=1);

// Guest page-cache readiness: when the request carries no session cookie
// (cookie name set in repdoc_session(), src/bootstrap.php), the visitor
// is a guest and the rendered page contains nothing per-user — so skip
// the session entirely (no Set-Cookie, no no-store limiter) and mark the
// response edge-cacheable for the Cloudflare guest cache rule. Requests
// WITH the cookie keep the exact previous behaviour (session, no-store).
$__homeGuestCache = !isset($_COOKIE['repdoc_sid']) || (string) $_COOKIE['repdoc_sid'] === '';
if ($__homeGuestCache) {
    define('REPDOC_NO_AUTO_SESSION', true);
}

require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/seo.php';
require_once __DIR__ . '/src/nav.php';

$__homeUser = current_user();
$__homeLoggedIn = is_array($__homeUser);
$__homeAccountUrl = $__homeLoggedIn ? repdoc_panel_home() : repdoc_url('public/login/');
$__homeBalance = $__homeLoggedIn ? user_balance((int) $__homeUser['id']) : 0;

if ($__homeGuestCache && !headers_sent()) {
    header('Cache-Control: public, max-age=0, s-maxage=3600');
}
?>
<?php
// Homepage FAQ — rendered in the FAQ section AND emitted as FAQPage JSON-LD
// in <head>; both come from this one array so they can never drift apart.
$__homeFaq = [
    ['সাবস্ক্রিপশনের দাম কত ও কীভাবে পেমেন্ট করব?', 'মাসিক ৳৩০০, ছয় মাস ৳৭০০, বার্ষিক ৳১,০০০। প্ল্যান বেছে bKash-এ পেমেন্ট পাঠান — যাচাই শেষে আপনার অ্যাকাউন্টে সাবস্ক্রিপশন চালু হয়ে যাবে।'],
    ['টেমপ্লেট ডাউনলোড কি সত্যিই ফ্রি?', 'হ্যাঁ, সম্পূর্ণ ফ্রি। ১৫ সেকেন্ডের গেটের পর ডাউনলোড শুরু হয়, আর লগইন ছাড়াই দিনে ৫টি পর্যন্ত ফাইল ডাউনলোড করা যায়। সাবস্ক্রাইবার ও অ্যাডমিনদের জন্য গেট ও দৈনিক সীমা নেই।'],
    ['Pdf Tools ও Temp Mail কি ফ্রি?', 'হ্যাঁ — দুটোই সম্পূর্ণ ফ্রি, ব্যবহার করতে লগইনও লাগে না।'],
    ['Android অ্যাপ কোথায় পাব?', 'এই সাইটের /app/ পেজ থেকে ফ্রি ডাউনলোড করা যায়। অ্যাপটি হালকা — সাইজ মাত্র ২.৮ MB।'],
    ['সাবস্ক্রিপশন ছাড়া কি প্রত্যয়ন বানানো যাবে?', 'প্রত্যয়নসহ জেনারেটর টুলগুলো সাবস্ক্রিপশনে পাওয়া যায়। তবে সব গাইড, ব্লগ আর টেমপ্লেট ডাউনলোড সবার জন্য ফ্রি থাকে।'],
    ['কোন কোন ফরম্যাটে টেমপ্লেট পাওয়া যায়?', 'Word, Excel ও PDF-র পাশাপাশি প্রিন্ট-রেডি PSD, Adobe Illustrator (Ai) ও PLP ফরম্যাটেও অনেক টেমপ্লেট পাওয়া যায়।'],
    ['ডাউনলোড করা ফাইল প্রিন্ট করা যাবে কি?', 'যাবে। টেমপ্লেটগুলো সাধারণত A4 সাইজে সাজানো থাকে — ডাউনলোড করে নিজের তথ্য বসিয়ে সরাসরি প্রিন্ট করা যায়।'],
    ['কোনো সমস্যা হলে কোথায় যোগাযোগ করব?', 'ইমেইল করুন support@repdoc.xyz ঠিকানায় অথবা কল করুন +880 145-6151169 নম্বরে — আমরা সাহায্য করব।'],
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ফ্রি ডকুমেন্ট টেমপ্লেট ও ফরম ডাউনলোড — Word, PDF, PSD | Repdoc</title>
<meta name="description" content="ইউনিয়ন পরিষদ ও কম্পিউটার দোকানের অপারেটরদের জন্য ফ্রি বাংলা টেমপ্লেট: প্রত্যয়ন, সনদ গাইড, সিভি, আবেদনপত্র ও অফিস ফরম — Word, Excel, PDF ও PSD ফরম্যাটে।">
<?php repdoc_seo_head([
    'title'       => 'ফ্রি ডকুমেন্ট টেমপ্লেট ও ফরম ডাউনলোড — Word, PDF, PSD | Repdoc',
    'description' => 'ইউনিয়ন পরিষদ ও কম্পিউটার দোকানের অপারেটরদের জন্য ফ্রি বাংলা টেমপ্লেট: প্রত্যয়ন, সনদ গাইড, সিভি, আবেদনপত্র ও অফিস ফরম — Word, Excel, PDF ও PSD ফরম্যাটে।',
    'canonical'   => 'https://repdoc.xyz/',
]); ?>
<meta name="theme-color" content="#F4F7FC">
<meta name="color-scheme" content="light dark">
<link rel="icon" type="image/webp" href="/public/icon-192.webp">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Sora:wght@600;700&display=swap">
<link id="gfonts" rel="stylesheet" media="print" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Sora:wght@600;700&display=swap">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Sora:wght@600;700&display=swap"></noscript>
<script>document.getElementById('gfonts').addEventListener('load',function(){this.media='all'});</script>
<?php $__shellCss = __DIR__ . '/src/assets/css/bdris-shell.css'; if (is_file($__shellCss)) { echo '<style>/* bdris-shell.css inlined for the homepage (Round 2 PageSpeed) */', file_get_contents($__shellCss), '</style>'; } else { echo '<link rel="stylesheet" href="/src/assets/css/bdris-shell.css?v=5">'; } ?>
<?php $__themeCss = __DIR__ . '/src/assets/css/public-theme.css'; if (is_file($__themeCss)) { echo '<style>/* public-theme.css inlined for the homepage (Round 2 PageSpeed) */', file_get_contents($__themeCss), '</style>'; } else { echo '<link rel="stylesheet" href="/src/assets/css/public-theme.css?v=3">'; } ?>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link rel="stylesheet" href="/src/assets/css/homepage.css?v=5">
<link rel="stylesheet" href="/src/assets/css/header.css?v=8">
<script src="/src/assets/js/auto-animate.min.js?v=1" defer></script>
<script src="/src/assets/js/homepage.js?v=1" defer></script>
<?php
// FAQPage JSON-LD — generated from the same $__homeFaq array that the FAQ
// section below renders, so schema and visible text always match.
$__faqLd = [
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(static fn(array $qa): array => [
        '@type' => 'Question',
        'name' => $qa[0],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
    ], $__homeFaq),
];
echo '<script type="application/ld+json">', json_encode($__faqLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), '</script>', "\n";
?>
</head>
<body class="home-v2 home-ant">
<a class="skip" href="#tools">মূল কন্টেন্টে যান</a>

<?php repdoc_render_tool_header('home', 'ডকুমেন্ট টেমপ্লেট ও ফরম', (int) $__homeBalance, $__homeLoggedIn && is_admin()); ?>

<main class="ha-main" id="top">
<div class="ha-wrap">

  <!-- HERO + SIDE -->
  <div class="bento" style="padding-top:24px;padding-bottom:0">
    <section class="card hero span3">
      <div class="hero-layout">
        <div class="hero-main">
          <span class="hero-badge"><span class="material-icons">verified</span> কম্পিউটার শপ ও ইউনিয়ন পরিষদ অপারেটরদের জন্য</span>
          <h1>ফ্রি ডকুমেন্ট টেমপ্লেট ও সব ডকুমেন্টের কাজ — এক জায়গায়, দ্রুত আর নির্ভুল</h1>
          <p>প্রত্যয়ন ও সনদ, CV, ক্যাশ মেমো, সরকারি ফরম আর তৈরি টেমপ্লেট — প্রতিদিনের ডকুমেন্টের কাজ Repdoc-এ করুন মিনিটে, ভুল ছাড়া।</p>
          <form class="search" id="searchForm" role="search">
            <input id="searchInput" type="search" placeholder="টুল বা টেমপ্লেট খুঁজুন…" aria-label="টুল বা টেমপ্লেট খুঁজুন">
            <button class="btn btn-primary" type="submit"><span class="material-icons" style="font-size:18px">search</span> খুঁজুন</button>
          </form>
          <div class="quick-row">
            <span class="quick-label">জনপ্রিয়:</span>
            <button type="button" class="quick-chip">প্রত্যয়ন</button>
            <button type="button" class="quick-chip">CV মেকার</button>
            <button type="button" class="quick-chip">Pdf Tools</button>
            <button type="button" class="quick-chip">Temp Mail</button>
          </div>
          <div class="chips">
            <span class="chip"><span class="material-icons">badge</span> <b>২৭</b> ধরনের প্রত্যয়ন</span>
            <span class="chip"><span class="material-icons">picture_as_pdf</span> <b>১৫টি</b> Pdf Tools — ফ্রি</span>
            <span class="chip"><span class="material-icons">contact_page</span> <b>১৫টি</b> CV টেমপ্লেট</span>
            <span class="chip"><span class="material-icons">mail</span> Temp Mail — ফ্রি</span>
          </div>
          <div class="hero-acts">
            <a class="btn btn-primary" href="/Entrepreneur/apply/">অপারেটর হিসেবে আবেদন করুন</a>
            <a class="btn btn-navy-ghost" href="#tools">সব টুলস দেখুন</a>
          </div>
  <?php
  require_once __DIR__ . '/src/blog.php';
  blog_ensure_tables();
  $__blogFeat = blog_featured_post();
  if ($__blogFeat):
  ?>
  <a class="hero-blog" href="/blogs/<?= e((string) $__blogFeat['slug']) ?>/">
    <span class="hb-badge">নতুন ব্লগ</span>
    <span class="hb-txt"><small>Repdoc ব্লগ — গাইড, টিপস ও আপডেট</small><b><?= e((string) $__blogFeat['title']) ?></b></span>
    <span class="hb-arrow">পড়ুন →</span>
  </a>
  <?php endif; ?>
        </div>

        <div class="phone-wrap" aria-hidden="true">
          <div class="phone">
            <div class="phone-screen">
              <span class="ph-notch"></span>
              <div class="ph-head">
                <div class="ph-status"><span class="lat">9:41</span><span class="ph-status-icons"><span class="material-icons">signal_cellular_alt</span><span class="material-icons">wifi</span><span class="material-icons">battery_full</span></span></div>
                <div class="ph-appbar">
                  <span class="ph-logo"><span class="material-icons">description</span></span>
                  <span class="ph-appname">Rep<em>doc</em></span>
                  <span class="ph-bell"><span class="material-icons">notifications</span><i></i></span>
                </div>
                <div class="ph-greet">শুভ সকাল</div>
                <p class="ph-greet-sub">আজকের ডকুমেন্টের কাজ শুরু করুন</p>
                <div class="ph-pill"><span class="material-icons">workspace_premium</span><b>সাবস্ক্রিপশন সক্রিয় আছে</b><span class="days">২৬ দিন বাকি</span></div>
              </div>
              <div class="ph-body">
                <div class="ph-search"><span class="material-icons">search</span> টুল খুঁজুন…</div>
                <div class="ph-labelrow"><b>সব টুলস</b><span>সব দেখুন</span></div>
                <div class="ph-grid">
                  <div class="ph-tool"><span class="pt-ic pt-blue"><span class="material-icons">workspace_premium</span></span><b>প্রত্যয়ন</b><span>২৭ ধরনের সনদ</span></div>
                  <div class="ph-tool"><span class="pt-ic pt-blue"><span class="material-icons">picture_as_pdf</span></span><b>Pdf Tools</b><span>১৫টি টুল • ফ্রি</span></div>
                  <div class="ph-tool"><span class="pt-ic pt-navy"><span class="material-icons">contact_page</span></span><b>CV মেকার</b><span>১৫টি টেমপ্লেট</span></div>
                  <div class="ph-tool"><span class="pt-ic pt-green"><span class="material-icons">mail</span></span><b>Temp Mail</b><span>লাইভ ইনবক্স</span></div>
                </div>
                <div class="ph-recent"><span class="pt-ic pt-amber"><span class="material-icons">receipt_long</span></span><div><b>ক্যাশ মেমো — তৈরি হয়েছে</b><span>আজ সকাল • PDF</span></div><span class="material-icons">download</span></div>
              </div>
              <div class="ph-nav">
                <span class="on"><span class="material-icons">home</span>হোম</span>
                <span><span class="material-icons">grid_view</span>টুলস</span>
                <span><span class="material-icons">folder_open</span>ফাইল</span>
                <span><span class="material-icons">person</span>প্রোফাইল</span>
              </div>
              <span class="ph-homebar"></span>
            </div>
          </div>
          <div class="desk-mock">
            <div class="dk-bar"><span class="dk-dots"><i></i><i></i><i></i></span><span class="dk-url"><span class="material-icons">lock</span>repdoc.xyz</span></div>
            <div class="dk-body">
              <div class="dk-side">
                <span class="ph-logo"><span class="material-icons">description</span></span>
                <span class="dk-nav on"><span class="material-icons">home</span>হোম</span>
                <span class="dk-nav"><span class="material-icons">grid_view</span>টুলস</span>
                <span class="dk-nav"><span class="material-icons">folder_open</span>ফাইল</span>
                <span class="dk-nav"><span class="material-icons">person</span>প্রোফাইল</span>
              </div>
              <div class="dk-main">
                <div class="dk-greet">শুভ সকাল</div>
                <p class="dk-greet-sub">আজকের ডকুমেন্টের কাজ শুরু করুন</p>
                <div class="ph-pill"><span class="material-icons">workspace_premium</span><b>সাবস্ক্রিপশন সক্রিয় আছে</b><span class="days">২৬ দিন বাকি</span></div>
                <div class="ph-search"><span class="material-icons">search</span> টুল খুঁজুন…</div>
                <div class="ph-grid">
                  <div class="ph-tool"><span class="pt-ic pt-blue"><span class="material-icons">workspace_premium</span></span><b>প্রত্যয়ন</b><span>২৭ ধরনের সনদ</span></div>
                  <div class="ph-tool"><span class="pt-ic pt-blue"><span class="material-icons">picture_as_pdf</span></span><b>Pdf Tools</b><span>১৫টি টুল • ফ্রি</span></div>
                  <div class="ph-tool"><span class="pt-ic pt-navy"><span class="material-icons">contact_page</span></span><b>CV মেকার</b><span>১৫টি টেমপ্লেট</span></div>
                  <div class="ph-tool"><span class="pt-ic pt-green"><span class="material-icons">mail</span></span><b>Temp Mail</b><span>লাইভ ইনবক্স</span></div>
                </div>
                <div class="ph-recent"><span class="pt-ic pt-amber"><span class="material-icons">receipt_long</span></span><div><b>ক্যাশ মেমো — তৈরি হয়েছে</b><span>আজ সকাল • PDF</span></div><span class="material-icons">download</span></div>
              </div>
            </div>
          </div>
          <span class="phone-float"><span class="material-icons">check_circle</span> প্রিন্ট-রেডি PDF</span>
        </div>
      </div>
    </section>

    <div class="side-stack">
      <article class="card card-hover mini">
        <div style="display:flex;justify-content:space-between;align-items:flex-start"><span class="icon-box ib-blue"><span class="material-icons">mark_email_unread</span></span><span class="tag tag-new"><span class="material-icons" style="font-size:13px">fiber_new</span> নতুন</span></div>
        <h3>Temp Mail</h3>
        <p>নিজের নামে টেম্পোরারি ইমেইল — OTP সহ লাইভ ইনবক্স, অটো-রিফ্রেশে।</p>
        <a class="link" href="/temp-mail/">ইমেইল তৈরি করুন <span class="material-icons">arrow_forward</span></a>
      </article>
      <article class="card card-hover mini">
        <div style="display:flex;justify-content:space-between;align-items:flex-start"><span class="icon-box ib-navy"><span class="material-icons">android</span></span><span class="tag tag-free">ফ্রি</span></div>
        <h3>Android অ্যাপ</h3>
        <p>ফোন থেকেই সব টুল হাতের কাছে। হালকা অ্যাপ — সাইজ মাত্র <b class="lat">২.৮ MB</b>।</p>
        <a class="link" href="#app-download">ডাউনলোড করুন <span class="material-icons">download</span></a>
      </article>
    </div>

    <!-- STATS -->
    <section class="card span4" style="padding:8px" aria-label="Repdoc এক নজরে">
      <div class="stats">
        <div class="stat"><strong>২০৪+</strong><span>ডকুমেন্ট টেমপ্লেট</span></div>
        <div class="stat"><strong>২৭</strong><span>প্রত্যয়ন / সনদের ধরন</span></div>
        <div class="stat"><strong>১৫</strong><span>ফ্রি Pdf Tools</span></div>
        <div class="stat"><strong>৫<span class="suffix">/ দিন</span></strong><span>ফ্রি ডাউনলোড (লগইন ছাড়াই)</span></div>
      </div>
    </section>
  </div>

  <!-- TRUST STRIP (about / why) -->
  <div class="sec-head" id="about">
    <div><span class="anchor-alias" id="why" aria-hidden="true"></span><h2>কেন Repdoc?</h2><p>অপারেটরদের প্রতিদিনের কাজের জন্যই তৈরি — নির্ভরযোগ্য, দ্রুত আর নিরাপদ।</p></div>
    <a href="/about">আমাদের সম্পর্কে আরও জানুন <span class="material-icons" style="font-size:18px">arrow_forward</span></a>
  </div>
  <div class="bento">
    <article class="card card-hover mini trust-card span1">
      <span class="icon-box ib-blue"><span class="material-icons">verified_user</span></span>
      <h3>অফিসিয়াল ফরম্যাটে তৈরি</h3>
      <p>প্রত্যয়ন ও সনদ তৈরি হয় প্রচলিত অফিসিয়াল ফরম্যাট মেনে — পরিষদে জমা দিতে কোনো দ্বিধা নেই।</p>
    </article>
    <article class="card card-hover mini trust-card span1">
      <span class="icon-box ib-green"><span class="material-icons">print</span></span>
      <h3>প্রিন্ট-রেডি PDF / প্রিন্ট</h3>
      <p>তৈরি ডকুমেন্ট সরাসরি প্রিন্ট করুন বা PDF ডাউনলোড করুন — লেআউট ঠিকঠাক, আবার সাজাতে হয় না।</p>
    </article>
    <article class="card card-hover mini trust-card span1">
      <span class="icon-box ib-blue"><span class="material-icons">translate</span></span>
      <h3>সম্পূর্ণ বাংলা সাপোর্ট</h3>
      <p>পুরো ইন্টারফেস, ফরম আর ডকুমেন্ট বাংলায় — বাংলা সংখ্যা ও ফন্টসহ, ইংরেজি জানা লাগে না।</p>
    </article>
    <article class="card card-hover mini trust-card span1">
      <span class="icon-box ib-navy"><span class="material-icons">shield</span></span>
      <h3>ডেটা নিরাপদ</h3>
      <p>আপনার তথ্য শুধু আপনার কাজেই ব্যবহৃত হয় — তৃতীয় পক্ষের কাছে বিক্রি বা শেয়ার করা হয় না।</p>
    </article>
  </div>
  <div class="contact-line">
    <span class="cl-item"><span class="material-icons">support_agent</span> সাপোর্ট:</span>
    <a class="cl-item js-mail" href="#" data-u="support" data-d="repdoc.xyz"><span class="material-icons">mail</span> support [at] repdoc.xyz</a>
    <a class="cl-item" href="tel:+8801456151169"><span class="material-icons">call</span> <span class="lat">+880 145-6151169</span></a>
    <span class="cl-item cl-loc"><span class="material-icons">location_on</span> বগুড়া, বাংলাদেশ</span>
  </div>

  <!-- TOOLS BENTO -->
  <div class="sec-head" id="tools">
    <div><h2>সব টুলস</h2><p>প্রতিদিনের কাজ অনুযায়ী সাজানো — যেটা লাগবে, এক ক্লিকে খুলুন।</p></div>
    <a href="#popular">সব দেখুন <span class="material-icons" style="font-size:18px">arrow_forward</span></a>
  </div>

  <div class="bento" id="toolsGrid">
    <article class="card card-hover tool tool-big span2" data-search="প্রত্যয়ন সনদ prottoyon certificate জেনারেটর টেমপ্লেট">
      <div class="tool-top"><span class="icon-box ib-blue"><span class="material-icons">workspace_premium</span></span><span class="tag tag-sub">সাবস্ক্রিপশন</span></div>
      <h3>প্রত্যয়ন ও সনদ</h3>
      <p>নাগরিক, চারিত্রিক, ওয়ারিশসহ ২৭ ধরনের প্রত্যয়ন ও সনদ — ইউনিয়ন পরিষদের লেটারহেডে তৈরি করে সরাসরি প্রিন্ট করুন।</p>
      <div class="tool-foot"><span class="meta"><span class="material-icons">layers</span> ২৭ ধরন</span><a class="open-link" href="/genaretor/prottoyon/">খুলুন <span class="material-icons" style="font-size:17px">arrow_forward</span></a></div>
    </article>

    <article class="card card-hover tool" data-search="pdf tools পিডিএফ merge split compress">
      <div class="tool-top"><span class="icon-box ib-blue"><span class="material-icons">picture_as_pdf</span></span><span class="tag tag-free">ফ্রি</span></div>
      <h3><span class="lat">Pdf Tools</span></h3>
      <p>মার্জ, স্প্লিট, কমপ্রেসসহ ১৫টি পিডিএফ টুল — কোনো সাবস্ক্রিপশন ছাড়াই।</p>
      <div class="tool-foot"><span class="meta"><span class="material-icons">build</span> ১৫টি টুল</span><a class="open-link" href="#pdf-tools">খুলুন <span class="material-icons" style="font-size:17px">arrow_forward</span></a></div>
    </article>

    <article class="card card-hover tool" data-search="cv মেকার সিভি resume টেমপ্লেট">
      <div class="tool-top"><span class="icon-box ib-blue"><span class="material-icons">contact_page</span></span><span class="tag tag-sub">সাবস্ক্রিপশন</span></div>
      <h3>CV মেকার</h3>
      <p>১৫টি প্রফেশনাল টেমপ্লেটে বাংলা ও ইংরেজি CV — তথ্য বসালেই প্রিন্ট-রেডি।</p>
      <div class="tool-foot"><span class="meta"><span class="material-icons">style</span> ১৫ টেমপ্লেট</span><a class="open-link" href="/genaretor/cvmaker/">খুলুন <span class="material-icons" style="font-size:17px">arrow_forward</span></a></div>
    </article>

    <article class="card card-hover tool tool-horiz span2" data-search="temp mail টেম্প মেইল ইমেইল otp ইনবক্স">
      <span class="icon-box ib-green"><span class="material-icons">mail</span></span>
      <div class="th-body">
        <div class="th-head"><h3><span class="lat">Temp Mail</span></h3><span class="th-tags"><span class="tag tag-free">ফ্রি</span><span class="tag tag-new">নতুন</span></span></div>
        <p>নিজের পছন্দের নামে টেম্পোরারি ইমেইল, OTP কোডসহ লাইভ ইনবক্স।</p>
        <div class="feat-chips" aria-hidden="true"><span class="feat-chip"><span class="material-icons">check_circle</span> OTP কোড</span><span class="feat-chip"><span class="material-icons">check_circle</span> লাইভ ইনবক্স</span><span class="feat-chip"><span class="material-icons">check_circle</span> অটো-রিফ্রেশ</span></div>
        <div class="tool-foot"><span class="meta"><span class="material-icons">bolt</span> লাইভ ইনবক্স</span><a class="open-link" href="/temp-mail/">খুলুন <span class="material-icons" style="font-size:17px">arrow_forward</span></a></div>
      </div>
    </article>

    <article class="card card-hover tool tool-horiz span2" data-search="ব্লগ গাইড blog guide নির্দেশিকা">
      <span class="icon-box ib-navy"><span class="material-icons">menu_book</span></span>
      <div class="th-body">
        <div class="th-head"><h3>ব্লগ ও গাইড</h3><span class="th-tags"><span class="tag tag-free">ফ্রি</span></span></div>
        <p>প্রতিটি সেবা কীভাবে পাবেন, কোন কাগজ লাগবে — ধাপে ধাপে সহজ গাইড আর আপডেট পড়ুন Repdoc ব্লগে।</p>
        <div class="feat-chips" aria-hidden="true"><span class="feat-chip"><span class="material-icons">check_circle</span> ধাপে ধাপে গাইড</span><span class="feat-chip"><span class="material-icons">check_circle</span> কোন কাগজ লাগবে</span><span class="feat-chip"><span class="material-icons">check_circle</span> সেবার আপডেট</span></div>
        <div class="tool-foot"><span class="meta"><span class="material-icons">article</span> নিয়মিত আপডেট</span><a class="open-link" href="/blogs/">পড়ুন <span class="material-icons" style="font-size:17px">arrow_forward</span></a></div>
      </div>
    </article>

    <article class="card card-hover tool tool-wide span4" data-search="টেমপ্লেট লাইব্রেরি template download ওয়ার্ড এক্সেল শোকেস showcase">
      <div class="tw-main">
        <div class="tool-top"><span class="icon-box ib-blue"><span class="material-icons">folder_copy</span></span><span class="tag tag-free">ফ্রি ডাউনলোড</span></div>
        <h3>টেমপ্লেট লাইব্রেরি</h3>
        <p>Word, Excel, PDF টেমপ্লেট ফ্রি ডাউনলোড — ১৫ সেকেন্ডের গেটের পরেই।</p>
        <div class="tool-foot"><span class="meta"><span class="material-icons">download</span> ২০৪+ ফাইল</span><a class="open-link" href="/showcase/">খুলুন <span class="material-icons" style="font-size:17px">arrow_forward</span></a></div>
      </div>
      <div class="doc-thumbs" aria-hidden="true">
        <div class="doc-item">
          <div class="doc-sheet">
            <span class="doc-band band-navy"><i></i></span>
            <span class="doc-title"></span>
            <span class="doc-line" style="width:88%"></span><span class="doc-line" style="width:96%"></span><span class="doc-line" style="width:72%"></span>
            <span class="doc-fields"><span class="doc-field"><i></i></span><span class="doc-field"><i></i></span></span>
            <span class="doc-line" style="width:90%"></span><span class="doc-line" style="width:64%"></span>
            <span class="doc-sign"></span><span class="doc-seal"><svg class="seal-svg" viewBox="0 0 36 36" aria-hidden="true" focusable="false"><circle class="seal-circle" cx="18" cy="18" r="15.5"></circle><path class="seal-check" d="M11.5 18.6l4.4 4.4 8.7-9.2"></path></svg></span>
          </div>
          <span class="doc-label">প্রত্যয়নপত্র</span>
        </div>
        <div class="doc-item">
          <div class="doc-sheet">
            <span class="doc-band band-green"><i></i></span>
            <span class="doc-title"></span>
            <span class="doc-fields"><span class="doc-field"><i></i></span><span class="doc-field"><i></i></span></span>
            <span class="doc-line" style="width:96%"></span><span class="doc-line" style="width:96%"></span><span class="doc-line" style="width:80%"></span>
            <span class="doc-line" style="width:56%"></span>
            <span class="doc-sign"></span><span class="doc-seal green"><svg class="seal-svg" viewBox="0 0 36 36" aria-hidden="true" focusable="false"><circle class="seal-circle" cx="18" cy="18" r="15.5"></circle><path class="seal-check" d="M11.5 18.6l4.4 4.4 8.7-9.2"></path></svg></span>
          </div>
          <span class="doc-label">ক্যাশ মেমো</span>
        </div>
        <div class="doc-item">
          <div class="doc-sheet">
            <span class="doc-band band-blue"><i></i></span>
            <span class="doc-title"></span>
            <span class="doc-line" style="width:70%"></span>
            <span class="doc-fields"><span class="doc-field"><i></i></span><span class="doc-field"><i></i></span></span>
            <span class="doc-line" style="width:92%"></span><span class="doc-line" style="width:84%"></span><span class="doc-line" style="width:60%"></span>
            <span class="doc-sign"></span><span class="doc-seal"><svg class="seal-svg" viewBox="0 0 36 36" aria-hidden="true" focusable="false"><circle class="seal-circle" cx="18" cy="18" r="15.5"></circle><path class="seal-check" d="M11.5 18.6l4.4 4.4 8.7-9.2"></path></svg></span>
          </div>
          <span class="doc-label">সিভি</span>
        </div>
        <div class="doc-item">
          <div class="doc-sheet">
            <span class="doc-band band-amber"><i></i></span>
            <span class="doc-title"></span>
            <span class="doc-fields"><span class="doc-field"><i></i></span><span class="doc-field"><i></i></span></span>
            <span class="doc-fields"><span class="doc-field"><i></i></span><span class="doc-field"><i></i></span></span>
            <span class="doc-line" style="width:94%"></span><span class="doc-line" style="width:74%"></span>
            <span class="doc-sign"></span><span class="doc-seal"><svg class="seal-svg" viewBox="0 0 36 36" aria-hidden="true" focusable="false"><circle class="seal-circle" cx="18" cy="18" r="15.5"></circle><path class="seal-check" d="M11.5 18.6l4.4 4.4 8.7-9.2"></path></svg></span>
          </div>
          <span class="doc-label">আবেদন ফরম</span>
        </div>
      </div>
    </article>

    <div class="no-result" id="noResult" hidden>কোনো টুল মিলল না — অন্য নামে খুঁজে দেখুন।</div>
  </div>

  <!-- MORE TOOLS (compact strip — remaining routes) -->
  <div class="more-grid" id="moreTools">
    <a class="mini-tool card-hover" href="/showcase/" data-search="টেমপ্লেট শোকেস showcase সব টেমপ্লেট"><span class="icon-box ib-blue"><span class="material-icons">widgets</span></span><span><h3>টেমপ্লেট শোকেস</h3><p>সব টেমপ্লেট ও ফরম একসাথে দেখুন এবং Word বা PDF-এ নিন।</p></span></a>
    <a class="mini-tool card-hover" href="/genaretor/certificate/" data-search="সনদ টেমপ্লেট certificate প্রত্যয়নপত্র"><span class="icon-box ib-blue"><span class="material-icons">card_membership</span></span><span><h3>সনদ টেমপ্লেট</h3><p>প্রত্যয়নপত্রসহ সব ধরনের সনদের টেমপ্লেট — তথ্য দিলেই ড্রাফট তৈরি।</p></span></a>
    <a class="mini-tool card-hover" href="/offlinefiles/" data-search="psd ai plp ডিজাইন ফাইল photoshop illustrator"><span class="icon-box ib-navy"><span class="material-icons">brush</span></span><span><h3>PSD / Adobe Illustrator (Ai) / PLP</h3><span class="fmt-row" aria-hidden="true"><span class="fi"><svg class="fmt-badge" viewBox="0 0 48 48" focusable="false"><rect width="48" height="48" rx="10" fill="#001E36"/><text x="24" y="34" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="25" font-weight="700" fill="#31A8FF">Ps</text></svg>PSD</span><span class="fi"><svg class="fmt-badge" viewBox="0 0 48 48" focusable="false"><rect width="48" height="48" rx="10" fill="#330000"/><text x="24" y="34" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="25" font-weight="700" fill="#FF9A00">Ai</text></svg>Ai</span><span class="fi"><svg class="fmt-badge" viewBox="0 0 48 48" focusable="false"><rect width="48" height="48" rx="10" fill="#211A3F"/><text x="24" y="31" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="16" font-weight="700" fill="#7B61FF">PLP</text></svg>PLP</span></span><p>প্রিন্ট-রেডি ডিজাইন ফাইল ডাউনলোড করুন। PSD — Photoshop সোর্স ফাইল।</p></span></a>
    <a class="mini-tool card-hover" href="/officefiles/" data-search="word excel অফিস ফাইল টেমপ্লেট"><span class="icon-box ib-blue"><span class="material-icons">description</span></span><span><h3>Word / Excel টেমপ্লেট</h3><span class="fmt-row" aria-hidden="true"><span class="fi"><svg class="fmt-badge" viewBox="0 0 48 48" focusable="false"><rect width="48" height="48" rx="10" fill="#2B579A"/><text x="24" y="35" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="27" font-weight="700" fill="#FFFFFF">W</text></svg>Word</span><span class="fi"><svg class="fmt-badge" viewBox="0 0 48 48" focusable="false"><rect width="48" height="48" rx="10" fill="#1D6F42"/><text x="24" y="35" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="27" font-weight="700" fill="#FFFFFF">X</text></svg>Excel</span><span class="fi"><svg class="fmt-badge" viewBox="0 0 48 48" focusable="false"><rect width="48" height="48" rx="10" fill="#D93025"/><text x="24" y="31" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="15" font-weight="700" fill="#FFFFFF">PDF</text></svg>PDF</span></span><p>অফিসের দৈনন্দিন কাজের ফাইল, এডিট করে ব্যবহারের জন্য তৈরি।</p></span></a>
    <a class="mini-tool card-hover" href="/software/" data-search="সফটওয়্যার ডাউনলোড software windows android"><span class="icon-box ib-green"><span class="material-icons">download</span></span><span><h3>সফটওয়্যার ডাউনলোড</h3><p>Windows, Android, macOS ও Linux — লগ ইন ছাড়াই।</p></span></a>
    <a class="mini-tool card-hover" href="/importantlinks/" data-search="গুরুত্বপূর্ণ লিংক links সেবা"><span class="icon-box ib-blue"><span class="material-icons">link</span></span><span><h3>গুরুত্বপূর্ণ লিংক</h3><p>দরকারি ওয়েবসাইট ও সেবার লিংক এক জায়গায়।</p></span></a>
    <a class="mini-tool card-hover" href="/sonod/" data-search="সনদ গাইড sonod নাগরিক ওয়ারিশ চারিত্রিক"><span class="icon-box ib-navy"><span class="material-icons">menu_book</span></span><span><h3>সনদ গাইড</h3><p>নাগরিক সনদ, ওয়ারিশ সনদ, চারিত্রিক সনদ, জাতীয়তা সনদসহ — কোন সনদে কী কাগজ লাগে, কোথায় আবেদন করবেন, ধাপে ধাপে বাংলা গাইড।</p></span></a>
    <a class="mini-tool card-hover" href="/verify/" data-search="সনদ যাচাই verify"><span class="icon-box ib-green"><span class="material-icons">verified_user</span></span><span><h3>সনদ যাচাই</h3><p>সনদের সত্যতা যাচাই পেইজ থেকেই দেখে নেওয়া যায়।</p></span></a>
  </div>

  <!-- PDF TOOLS -->
  <section class="ha-sec" id="pdf-tools">
    <div class="sec-head">
      <div><h2>Pdf Tools</h2><p>PDF নিয়ে প্রতিদিনের কাজের ১৫টি ফ্রি অনলাইন টুল — লগইন ছাড়াই, ফাইল সার্ভারে জমা থাকে না।</p></div>
    </div>
    <a class="ha-pdf-hub" href="/pdf-tools/"><div><b>সব Pdf Tools এক জায়গায়</b><br><span>মার্জ, স্প্লিট, কমপ্রেস, কনভার্ট, ওয়াটারমার্ক, পাসওয়ার্ড — সম্পূর্ণ ফ্রি</span></div><em>হাব খুলুন →</em></a>
    <div class="ha-pdf-grid">
      <a class="ha-pdf-card" href="/pdf-tools/merge/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/merge.webp" alt="একাধিক PDF একত্র করে মার্জ করার ছবি" loading="lazy"></span><b>PDF মার্জ</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/split/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/split.webp" alt="PDF ফাইল ভাগ করে স্প্লিট করার ছবি" loading="lazy"></span><b>PDF স্প্লিট</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/extract-pages/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/extract-pages.webp" alt="PDF থেকে পৃষ্ঠা বের করার ছবি" loading="lazy"></span><b>পৃষ্ঠা বের করুন</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/remove-pages/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/remove-pages.webp" alt="PDF থেকে পৃষ্ঠা মোছার ছবি" loading="lazy"></span><b>পৃষ্ঠা মুছুন</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/organize/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/organize.webp" alt="PDF পৃষ্ঠা সাজানোর ছবি" loading="lazy"></span><b>পৃষ্ঠা সাজান</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/compress/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/compress.webp" alt="PDF কমপ্রেস করে সাইজ ছোট করার ছবি" loading="lazy"></span><b>PDF কমপ্রেস</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/repair/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/repair.webp" alt="নষ্ট PDF রিপেয়ার করার ছবি" loading="lazy"></span><b>PDF রিপেয়ার</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/pdf-to-jpg/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/pdf-to-jpg.webp" alt="PDF থেকে JPG ছবিতে কনভার্ট করার ছবি" loading="lazy"></span><b>PDF থেকে JPG</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/jpg-to-pdf/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/jpg-to-pdf.webp" alt="JPG ছবি থেকে PDF বানানোর ছবি" loading="lazy"></span><b>JPG থেকে PDF</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/rotate/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/rotate.webp" alt="PDF পৃষ্ঠা রোটেট করার ছবি" loading="lazy"></span><b>PDF রোটেট</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/watermark/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/watermark.webp" alt="PDF-তে ওয়াটারমার্ক বসানোর ছবি" loading="lazy"></span><b>ওয়াটারমার্ক</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/page-numbers/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/page-numbers.webp" alt="PDF-তে পৃষ্ঠা নম্বর বসানোর ছবি" loading="lazy"></span><b>পৃষ্ঠা নম্বর</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/crop/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/crop.webp" alt="PDF ক্রপ করার ছবি" loading="lazy"></span><b>PDF ক্রপ</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/unlock/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/unlock.webp" alt="PDF আনলক করার ছবি" loading="lazy"></span><b>PDF আনলক</b></a>
      <a class="ha-pdf-card" href="/pdf-tools/protect/"><span class="ha-pdf-thumb"><img src="/pdf-tools/assets/thumbs/protect.webp" alt="পাসওয়ার্ড দিয়ে PDF প্রোটেক্ট করার ছবি" loading="lazy"></span><b>PDF প্রোটেক্ট</b></a>
    </div>
  </section>

  <!-- TEMP MAIL -->
  <section class="ha-sec" id="temp-mail">
    <div class="sec-head">
      <div><h2>Temp Mail</h2><p>সাইনআপ আর OTP-র জন্য ফ্রি টেম্পরারি ইমেইল — নিজের পছন্দের নামে ডিসপোজেবল অ্যাড্রেস বানান, আসল ইমেইল ঠিকানা গোপন রাখুন। লগইন লাগবে না।</p></div>
    </div>
    <a class="ha-pdf-hub" href="/temp-mail/"><div><b>টেম্পরারি ইনবক্স খুলুন</b><br><span>কাস্টম নামে অ্যাড্রেস · অটো-রিফ্রেশ ইনবক্স · OTP কোড আলাদা করে দেখায়</span></div><em>ইনবক্স খুলুন →</em></a>
  </section>

<?php [$__blogLatest] = blog_posts_query(1, 3); if ($__blogLatest): ?>
<section class="ha-sec" id="blog"><div class="sec-head"><div><h2>ব্লগ থেকে</h2><p>অপারেটরদের জন্য ধাপে ধাপে গাইড, রোজকার কাজের টিপস আর Repdoc-এর নতুন ফিচারের আপডেট — Repdoc ব্লগে।</p></div></div>

  <div class="ha-blog-band">
    <?php foreach ($__blogLatest as $__bp): ?>
    <?php $__cov = (string) $__bp['cover_image']; $__cov640 = str_replace('.webp', '-640.webp', $__cov); $__has640 = $__cov640 !== $__cov && is_file(__DIR__ . '/' . $__cov640); ?>
    <a href="/blogs/<?= e((string) $__bp['slug']) ?>/"><span class="bb-img"><img src="/<?= e($__cov) ?>"<?php if ($__has640): ?> srcset="/<?= e($__cov640) ?> 640w, /<?= e($__cov) ?> 1280w" sizes="(max-width: 820px) 100vw, 400px"<?php endif; ?> alt="<?= e((string) $__bp['cover_alt']) ?>" width="1280" height="720" loading="lazy"></span><span class="bb-t"><small><?= e((string) ($__bp['cat_name'] ?? 'ব্লগ')) ?></small><b><?= e((string) $__bp['title']) ?></b></span></a>
    <?php endforeach; ?>
  </div>
  <a class="ha-pdf-hub" href="/blogs/"><div><b>সব ব্লগ পোস্ট পড়ুন</b><br><span>টুল গাইড · টিপস ও টিউটোরিয়াল · ইউনিয়ন পরিষদ · আপডেট</span></div><em>ব্লগ খুলুন →</em></a>
</section>
<?php endif; ?>

  <!-- HOW IT WORKS -->
  <div class="sec-head" id="how">
    <div><h2>কীভাবে কাজ করে</h2><p>নতুন হলেও চিন্তা নেই — তিন ধাপেই ডকুমেন্ট হাতে।</p></div>
  </div>
  <div class="steps-grid">
    <article class="card step-card">
      <span class="step-num">১</span>
      <div><h3>টুল বাছুন</h3><p>প্রত্যয়ন, CV, Pdf Tools — যেটা লাগবে সেটা বেছে খুলুন।</p></div>
    </article>
    <article class="card step-card">
      <span class="step-num">২</span>
      <div><h3>তথ্য বসান</h3><p>নাম, ঠিকানাসহ দরকারি তথ্য বাংলায় ফরমে বসান।</p></div>
    </article>
    <article class="card step-card">
      <span class="step-num">৩</span>
      <div><h3>প্রিন্ট / PDF নিন</h3><p>এক ক্লিকে প্রিন্ট করুন বা প্রিন্ট-রেডি PDF ডাউনলোড করুন।</p></div>
    </article>
  </div>

  <!-- ANT TABLE -->
  <div class="bento">
    <section class="card table-card span4" id="popular">
      <div class="table-head">
        <div><h2>জনপ্রিয় টুলস এক নজরে</h2><p>স্ট্যাটাস, খরচ আর সরাসরি প্রবেশ — এক টেবিলেই।</p></div>
        <span class="tag tag-free"><span class="material-icons" style="font-size:14px">sync</span> সব সিস্টেম চালু</span>
      </div>
      <div class="table-scroll">
        <table>
          <thead><tr><th>টুল</th><th>কাজ</th><th>স্ট্যাটাস</th><th>খরচ</th><th>খুলুন</th></tr></thead>
          <tbody id="toolTable">
            <tr data-search="প্রত্যয়ন জেনারেটর"><td><span class="tool-name"><span class="material-icons">workspace_premium</span> প্রত্যয়ন জেনারেটর</span></td><td data-label="কাজ">২৭ ধরনের প্রত্যয়ন ও সনদ তৈরি</td><td data-label="স্ট্যাটাস"><span class="status"><i></i> চালু</span></td><td data-label="খরচ"><span class="price">সাবস্ক্রিপশন</span></td><td><a class="table-open" href="/genaretor/prottoyon/">খুলুন <span class="material-icons" style="font-size:16px">open_in_new</span></a></td></tr>
            <tr data-search="pdf tools"><td><span class="tool-name"><span class="material-icons">picture_as_pdf</span> <span class="lat">Pdf Tools</span></span></td><td data-label="কাজ">পিডিএফ মার্জ, স্প্লিট, কমপ্রেস</td><td data-label="স্ট্যাটাস"><span class="status"><i></i> চালু</span></td><td data-label="খরচ"><span class="price">ফ্রি</span></td><td><a class="table-open" href="/pdf-tools/">খুলুন <span class="material-icons" style="font-size:16px">open_in_new</span></a></td></tr>
            <tr data-search="temp mail"><td><span class="tool-name"><span class="material-icons">mail</span> <span class="lat">Temp Mail</span></span></td><td data-label="কাজ">টেম্পোরারি ইমেইল ও OTP ইনবক্স</td><td data-label="স্ট্যাটাস"><span class="status"><i></i> চালু</span></td><td data-label="খরচ"><span class="price">ফ্রি</span></td><td><a class="table-open" href="/temp-mail/">খুলুন <span class="material-icons" style="font-size:16px">open_in_new</span></a></td></tr>
            <tr data-search="cv মেকার"><td><span class="tool-name"><span class="material-icons">contact_page</span> CV মেকার</span></td><td data-label="কাজ">১৫ টেমপ্লেটে প্রফেশনাল CV</td><td data-label="স্ট্যাটাস"><span class="status"><i></i> চালু</span></td><td data-label="খরচ"><span class="price">সাবস্ক্রিপশন</span></td><td><a class="table-open" href="/genaretor/cvmaker/">খুলুন <span class="material-icons" style="font-size:16px">open_in_new</span></a></td></tr>
            <tr data-search="টেমপ্লেট লাইব্রেরি শোকেস"><td><span class="tool-name"><span class="material-icons">folder_copy</span> টেমপ্লেট লাইব্রেরি</span></td><td data-label="কাজ">২০৪+ টেমপ্লেট ও ফরম ডাউনলোড</td><td data-label="স্ট্যাটাস"><span class="status"><i></i> চালু</span></td><td data-label="খরচ"><span class="price">ফ্রি</span></td><td><a class="table-open" href="/showcase/">খুলুন <span class="material-icons" style="font-size:16px">open_in_new</span></a></td></tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <!-- SUBSCRIPTION -->
<!-- TODO: Add confirmed plan details / features for each subscription tier when supplied by owner. Do not invent billing period or features. -->
  <div class="sec-head" id="pricing">
    <div><h2>সাবস্ক্রিপশন</h2><p>টেমপ্লেট ডাউনলোড সবসময় ফ্রি। জেনারেটরের জন্য নামমাত্র সাবস্ক্রিপশন — মেয়াদজুড়ে সব জেনারেটর আনলিমিটেড, আর টেমপ্লেট ডাউনলোডেও বিজ্ঞাপন দেখতে হয় না। পেমেন্ট bKash-এ, ম্যানুয়াল যাচাইয়ে সক্রিয় হয়।</p></div>
  </div>
  <div class="bento">
    <article class="card price-card">
      <h3>মাসিক</h3>
      <div class="amount">৳৩০০ <small>/ মাস</small></div>
      <ul><li><span class="material-icons">check_circle</span> সব জেনারেটর টুল আনলিমিটেড</li><li><span class="material-icons">check_circle</span> বিজ্ঞাপন ছাড়া ডাউনলোড</li><li><span class="material-icons">check_circle</span> দৈনিক ডাউনলোড ক্যাপ নেই</li></ul>
      <a class="btn btn-outline" style="width:100%" href="/public/subscribe/">সাবস্ক্রিপশন কিনুন</a>
    </article>
    <article class="card price-card">
      <h3>৬ মাস</h3>
      <div class="amount">৳৭০০ <small>/ ৬ মাস</small></div>
      <span class="tag tag-free save-tag"><span class="material-icons" style="font-size:14px">savings</span> মাসিকের তুলনায় ৳১,১০০ সাশ্রয়</span>
      <ul><li><span class="material-icons">check_circle</span> সব জেনারেটর টুল আনলিমিটেড</li><li><span class="material-icons">check_circle</span> বিজ্ঞাপন ছাড়া ডাউনলোড</li><li><span class="material-icons">check_circle</span> মাসপ্রতি মাত্র ≈ ১১৭৳</li></ul>
      <a class="btn btn-primary" style="width:100%" href="/public/subscribe/">সাবস্ক্রিপশন কিনুন</a>
    </article>
    <article class="card price-card popular">
      <span class="pop-badge best-badge"><span class="material-icons">star</span> সেরা অফার</span>
      <h3>বার্ষিক</h3>
      <div class="amount">৳১,০০০ <small>/ বছর</small></div>
      <span class="tag tag-free save-tag"><span class="material-icons" style="font-size:14px">savings</span> মাসিকের তুলনায় ৳২,৬০০ সাশ্রয়</span>
      <ul><li><span class="material-icons">check_circle</span> সব জেনারেটর টুল আনলিমিটেড</li><li><span class="material-icons">check_circle</span> বিজ্ঞাপন ছাড়া ডাউনলোড</li><li><span class="material-icons">check_circle</span> মাসপ্রতি মাত্র ≈ ৮৩৳ — সবচেয়ে সাশ্রয়ী</li></ul>
      <a class="btn btn-outline" style="width:100%" href="/public/subscribe/">সাবস্ক্রিপশন কিনুন</a>
    </article>
    <article class="card info-navy">
      <span class="icon-box" style="background:rgba(255,255,255,.1);color:#fff"><span class="material-icons">payments</span></span>
      <h3>কীভাবে সাবস্ক্রাইব করবেন?</h3>
      <p>প্ল্যান বেছে bKash-এ পেমেন্ট পাঠান — যাচাই শেষে অ্যাকাউন্টে সাবস্ক্রিপশন সক্রিয় হয়ে যাবে। টেমপ্লেট ডাউনলোড সবসময় ফ্রি থাকে।</p>
      <div class="bkash"><span class="material-icons">phone_iphone</span><span>পেমেন্ট মাধ্যম: <b>bKash</b> (ম্যানুয়াল যাচাই)</span></div>
    </article>
  </div>

  <!-- FAQ -->
  <div class="sec-head" id="faq">
    <div><h2>সাধারণ জিজ্ঞাসা</h2><p>দাম, পেমেন্ট আর ফ্রি সুবিধা নিয়ে সবচেয়ে বেশি করা প্রশ্নগুলোর উত্তর।</p></div>
  </div>
  <div class="faq-list">
    <?php foreach ($__homeFaq as $__qa): ?>
    <details class="faq">
      <summary><?= e($__qa[0]) ?> <span class="material-icons">expand_more</span></summary>
      <p><?= e($__qa[1]) ?></p>
    </details>
    <?php endforeach; ?>
  </div>

  <!-- APP BAND -->
<?php if (!str_contains((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 'RepdocAndroid')): ?>
  <div class="bento">
    <section class="app-band" id="app-download">
      <img class="app-ic" src="/app/icon.png" alt="Repdoc অ্যাপ আইকন" width="72" height="72" loading="lazy">
      <div><h2>Repdoc Android অ্যাপ</h2><p>Repdoc-এর অফিসিয়াল Android অ্যাপ — সব টুল, টেমপ্লেট ডাউনলোড আর প্রিন্ট এখন মোবাইল অ্যাপে। সম্পূর্ণ ফ্রি, মাত্র ২.৮ MB। ভার্সন ১.১.০ · Android ৭.০ বা তার উপরে চলবে।</p></div>
      <div class="app-btns">
        <a class="btn btn-white" href="/app/repdoc.apk" download="Repdoc.apk"><span class="material-icons" style="font-size:18px">download</span> APK ডাউনলোড</a>
        <a class="btn btn-ghost-w" href="/app/">বিস্তারিত ও ইনস্টল নির্দেশনা</a>
      </div>
    </section>
  </div>
<?php endif; ?>

  <!-- JOIN -->
  <div class="bento">
    <section class="join-band">
      <div>
        <h2>সারা দেশ থেকেই আবেদন চলছে</h2>
        <p>কম্পিউটার অপারেটর বা অফিস হিসেবে আবেদন করুন। দ্রুত অনুমোদনের জন্য প্রতিষ্ঠানের প্রমাণক যুক্ত করুন — অনুমোদনের পর সব টুল ব্যবহার করতে পারবেন।</p>
        <div class="acts"><a class="btn btn-white" href="/Entrepreneur/apply/">অপারেটর হিসেবে আবেদন করুন</a><a class="btn btn-navy-ghost" href="<?= e($__homeAccountUrl) ?>"><?= $__homeLoggedIn ? 'ড্যাশবোর্ড' : 'প্রবেশ করুন' ?></a></div>
      </div>
      <div class="jb-side">
        <div class="jb-img"><img src="/src/assets/image/repdocv2/join.webp" srcset="/src/assets/image/repdocv2/join-800.webp 800w, /src/assets/image/repdocv2/join.webp 1280w" sizes="(max-width:820px) 100vw, 400px" width="1280" height="853" alt="ল্যাপটপে ডকুমেন্ট তৈরি করছেন একজন অপারেটর — চারপাশে আবেদনপত্র, সার্টিফিকেট ও টেমপ্লেট" loading="lazy"></div>
        <ul><li>রেডি টেমপ্লেট</li><li>নিরাপদ লগইন</li><li>সব ডিভাইসে</li><li>দ্রুত ডাউনলোড</li></ul>
      </div>
    </section>
  </div>

</div>
</main>

<footer id="contact">
  <div class="ha-wrap">
    <div class="foot-in">
      <div>
        <a class="logo-txt" href="#top"><img src="/public/icon-192.webp" alt="Repdoc লোগো" width="192" height="192">Repdoc V2</a>
        <p class="brand-p">ডকুমেন্ট টেমপ্লেট ও ফরম — Word, Excel, PDF, PSD, Adobe Illustrator (Ai), PLP আকারে। এক অনুমোদিত অ্যাকাউন্টেই সব টুল।</p>
        <p class="brand-addr">বগুড়া, বাংলাদেশ<br><span class="lat">Bogura, Bangladesh</span></p>
      </div>
      <div><p class="ftr-h">সেবাসমূহ</p><ul><li><a href="/showcase/">টেমপ্লেট শোকেস</a></li><li><a href="/blogs/">ব্লগ — গাইড ও টিপস</a></li><li><a href="/genaretor/cvmaker/">সিভি মেকার</a></li><li><a href="/software/">সফটওয়্যার ডাউনলোড</a></li><li><a href="/verify/">সনদ যাচাই</a></li></ul></div>
      <div><p class="ftr-h">সনদ গাইড</p><ul><li><a href="/sonod/">সব সনদের গাইড</a></li><li><a href="/sonod/nagorik-sonod/">নাগরিক সনদ</a></li><li><a href="/sonod/warish-sonod/">ওয়ারিশ সনদ</a></li><li><a href="/sonod/charitrik-sonod/">চারিত্রিক সনদ</a></li><li><a href="/sonod/jatiyota-sonod/">জাতীয়তা সনদ</a></li><li><a href="/sonod/income-sonod/">আয় সনদ</a></li><li><a href="/sonod/paribarik-sonod/">পারিবারিক সনদ</a></li><li><a href="/sonod/sthayi-basinda-sonod/">স্থায়ী বাসিন্দা সনদ</a></li><li><a href="/sonod/bhumihin-sonod/">ভূমিহীন সনদ</a></li><li><a href="/sonod/protibondhi-sonod/">প্রতিবন্ধী সনদ</a></li><li><a href="/sonod/mrityu-pratyayon/">মৃত্যু প্রত্যয়ন</a></li><li><a href="/sonod/trade-license/">ট্রেড লাইসেন্স</a></li><li><a href="/sonod/sonod-verification/">সনদ যাচাই গাইড</a></li></ul></div>
      <div><p class="ftr-h">সহায়তা</p><ul><li><a href="#how">কীভাবে কাজ করে</a></li><li><a href="/privacy/">গোপনীয়তা নীতি</a></li><li><a href="/about/">আমাদের সম্পর্কে</a></li></ul></div>
      <div><p class="ftr-h">যোগাযোগ</p><ul class="contact-list"><li><a class="js-mail" href="#" data-u="support" data-d="repdoc.xyz">support [at] repdoc.xyz</a></li><li><a href="tel:+8801456151169">+880 145-6151169</a></li><li class="addr">বগুড়া, বাংলাদেশ<span>Bogura, Bangladesh</span></li></ul><div class="socials" aria-label="সোশ্যাল মিডিয়া"><a class="soc" href="https://t.me/Repdocbdofficial" rel="noopener" aria-label="Telegram — Repdocbdofficial" title="Telegram"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21.88 4.02l-2.82 13.3c-.21.93-.77 1.16-1.56.72l-4.32-3.18-2.08 2c-.23.23-.42.42-.87.42l.31-4.44 8.08-7.3c.35-.31-.08-.49-.55-.17L6.7 13.36 2.4 12.02c-.94-.29-.96-.94.2-1.39l16.83-6.49c.78-.29 1.46.18 1.45 1.88z"/></svg></a><a class="soc" href="https://www.facebook.com/Repdocbdofficial" rel="noopener" aria-label="Facebook — Repdocbdofficial" title="Facebook"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.6 21.9v-7.2h2.42l.36-2.8H13.6V10.1c0-.81.23-1.36 1.39-1.36h1.49V6.23c-.26-.03-1.14-.11-2.17-.11-2.15 0-3.62 1.31-3.62 3.72v2.06H8.27v2.8h2.42v7.2a12 12 0 0 0 2.91 0z"/></svg></a><a class="soc" href="https://github.com/Repdoc-BD" rel="noopener" aria-label="GitHub — Repdoc-BD" title="GitHub"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 1.695.57.42 1.605.42 1.305 0 1.605-.015 2.895-.015.58 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg></a></div></div>
    </div>
    <div class="foot-note">
      <span>© ২০২৬ Repdoc।</span>
      <span>বগুড়া, বাংলাদেশ</span>
    </div>
  </div>
</footer>

<div class="sticky-bar" aria-label="দ্রুত অ্যাকশন">
  <a class="btn btn-outline" href="#tools"><span class="material-icons" style="font-size:18px">build</span> ফ্রি টুলস</a>
  <a class="btn btn-primary" href="#pricing"><span class="material-icons" style="font-size:18px">workspace_premium</span> সাবস্ক্রাইব</a>
</div>

</body>
</html>
