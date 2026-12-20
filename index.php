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

// Template count: counted live from the same catalogue folders the
// showcase lists (src/templates.php scan), never hardcoded. If the scan
// fails or finds nothing, the copy falls back to number-free wording.
$__tplCount = 0;
try {
    require_once __DIR__ . '/src/templates.php';
    foreach (array_keys(repdoc_template_formats()) as $__tplType) {
        $__tplCount += count(repdoc_template_scan_type($__tplType));
    }
} catch (Throwable) {
    $__tplCount = 0;
}
$__bnDigits = static fn(int $n): string => strtr((string) $n, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']);
$__tplStat  = $__tplCount > 0 ? $__bnDigits($__tplCount) . '+' : 'সব';
$__tplFiles = $__tplCount > 0 ? $__bnDigits($__tplCount) . '+ ফাইল' : 'সব ফাইল';
$__tplTable = $__tplCount > 0 ? $__bnDigits($__tplCount) . '+ টেমপ্লেট ও ফরম ডাউনলোড' : 'টেমপ্লেট ও ফরম ডাউনলোড';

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
    ['সাবস্ক্রিপশনের দাম কত ও কীভাবে পেমেন্ট করব?', 'মাসিক ৳৪৯৯, ছয় মাস ৳৮৯৯, বার্ষিক ৳১,২৯৯। প্ল্যান বেছে বিকাশ (bKash) বা নগদ (Nagad)-এ পেমেন্ট পাঠান — ম্যানুয়াল যাচাই শেষে আপনার অ্যাকাউন্টে সাবস্ক্রিপশন চালু হয়ে যাবে। এক সাবস্ক্রিপশনেই মেয়াদজুড়ে BDRIS Tools ও সব টুলস ব্যবহারের সুবিধা।'],
    ['টেমপ্লেট ডাউনলোড কি সত্যিই ফ্রি?', 'হ্যাঁ, শর্তসহ ফ্রি। ১৫ সেকেন্ডের গেটের পর ডাউনলোড শুরু হয়, আর লগইন ছাড়াই দিনে ৫টি পর্যন্ত ফাইল ডাউনলোড করা যায়। সাবস্ক্রাইবার ও অ্যাডমিনদের জন্য গেট ও দৈনিক সীমা নেই।'],
    ['Pdf Tools ও Temp Mail কি ফ্রি?', 'হ্যাঁ — দুটোই লগইন ছাড়া শর্তসহ ফ্রি ব্যবহার করা যায়।'],
    ['Android অ্যাপ কোথায় পাব?', 'এই সাইটের /app/ পেজ থেকে শর্তসহ ফ্রি ডাউনলোড করা যায়। অ্যাপটি হালকা — সাইজ মাত্র ২.৮ MB।'],
    ['সাবস্ক্রিপশন ছাড়া কি প্রত্যয়ন বানানো যাবে?', 'প্রত্যয়নসহ জেনারেটর টুলগুলো সাবস্ক্রিপশনে পাওয়া যায়। তবে সব গাইড, ব্লগ আর টেমপ্লেট ডাউনলোড সবার জন্য শর্তসহ ফ্রি থাকে।'],
    ['কোন কোন ফরম্যাটে টেমপ্লেট পাওয়া যায়?', 'Word, Excel ও PDF-র পাশাপাশি প্রিন্ট-রেডি PSD, Adobe Illustrator (Ai) ও PLP ফরম্যাটেও অনেক টেমপ্লেট পাওয়া যায়।'],
    ['ডাউনলোড করা ফাইল প্রিন্ট করা যাবে কি?', 'যাবে। টেমপ্লেটগুলো সাধারণত A4 সাইজে সাজানো থাকে — ডাউনলোড করে নিজের তথ্য বসিয়ে সরাসরি প্রিন্ট করা যায়।'],
    ['কোনো সমস্যা হলে কোথায় যোগাযোগ করব?', 'ইমেইল করুন support@repdoc.xyz ঠিকানায় অথবা WhatsApp-এ মেসেজ করুন 01336710020 নম্বরে — আমরা সাহায্য করব। Repdoc কখনো PIN/OTP চায় না।'],
];
?>
<!DOCTYPE html>
<html lang="bn" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Repdoc — শর্তসহ ফ্রি ডকুমেন্ট টেমপ্লেট ও ফরম ডাউনলোড (Word, PDF, PSD)</title>
<meta name="description" content="ইউনিয়ন পরিষদ ও কম্পিউটার দোকানের অপারেটরদের জন্য শর্তসহ ফ্রি বাংলা টেমপ্লেট: প্রত্যয়ন, সনদ গাইড, সিভি, আবেদনপত্র ও অফিস ফরম — Word, Excel, PDF ও PSD ফরম্যাটে।">
<?php repdoc_seo_head([
    'title'       => 'Repdoc — শর্তসহ ফ্রি ডকুমেন্ট টেমপ্লেট ও ফরম ডাউনলোড (Word, PDF, PSD)',
    'description' => 'ইউনিয়ন পরিষদ ও কম্পিউটার দোকানের অপারেটরদের জন্য শর্তসহ ফ্রি বাংলা টেমপ্লেট: প্রত্যয়ন, সনদ গাইড, সিভি, আবেদনপত্র ও অফিস ফরম — Word, Excel, PDF ও PSD ফরম্যাটে।',
    'canonical'   => 'https://repdoc.xyz/',
]); ?>
<meta name="theme-color" content="#F4F7FC">
<meta name="color-scheme" content="light">
<script>(function(){document.documentElement.setAttribute('data-theme','light');try{localStorage.removeItem('siteTheme');}catch(e){}})();</script>
<link rel="icon" type="image/webp" href="/public/icon-192.webp">
<link rel="preload" as="font" type="font/woff2" crossorigin href="/src/assets/fonts/anek-bangla-bengali.woff2">
<link rel="preload" as="font" type="font/woff2" crossorigin href="/src/assets/fonts/material-icons-sub2.woff2">
<?php $__fontsCss = __DIR__ . '/src/assets/fonts/fonts.css'; if (is_file($__fontsCss)) { echo '<style>/* self-hosted fonts (PageSpeed) */', file_get_contents($__fontsCss), '</style>'; } ?>
<?php $__shellCss = __DIR__ . '/src/assets/css/bdris-shell.css'; if (is_file($__shellCss)) { echo '<style>/* bdris-shell.css inlined for the homepage (Round 2 PageSpeed) */', file_get_contents($__shellCss), '</style>'; } else { echo '<link rel="stylesheet" href="/src/assets/css/bdris-shell.css?v=10">'; } ?>
<?php $__themeCss = __DIR__ . '/src/assets/css/public-theme.css'; if (is_file($__themeCss)) { echo '<style>/* public-theme.css inlined for the homepage (Round 2 PageSpeed) */', file_get_contents($__themeCss), '</style>'; } else { echo '<link rel="stylesheet" href="/src/assets/css/public-theme.css?v=4">'; } ?>
<?php foreach (['homepage','header'] as $__css) { $__p = __DIR__ . '/src/assets/css/' . $__css . '.css'; if (is_file($__p)) { echo '<style>/* ' . $__css . '.css inlined (PageSpeed) */', file_get_contents($__p), '</style>'; } } ?>
<style>/* 2026-12-20 home fixes: tap targets, contrast, price pill, hero CTA */
body.home-ant{--ha-muted:#4E5F7A;--ha-muted2:#46586F;--hp-muted:#46586F;--g-muted:#55677F;--text-muted:#55677F}
body.home-ant .bdris-head .icon-btn{width:44px;height:44px;min-width:44px;min-height:44px}
body.home-ant .quick-chip,body.home-ant .chip{min-height:44px;padding-top:8px;padding-bottom:8px}
body.home-ant .table-open{min-height:44px}
body.home-ant .hp-plan .hp-save{border-radius:12px;line-height:1.5;padding:7px 12px;text-align:left}
body.home-ant .hp-free-badge{padding:7px 14px;line-height:1.45}
body.home-ant .tag{min-height:32px}
body.home-ant .hero .btn-hero-primary{background:#fff;color:#0B1F4B;border:2px solid #fff;font-weight:800}
body.home-ant .hero .btn-hero-primary:hover{background:#EAF0FF;color:#0B1F4B}
body.home-ant .side-stack{align-content:stretch}
body.home-ant .mini .app-feats{list-style:none;margin:4px 0 2px;padding:0;display:grid;gap:7px;color:var(--ha-muted);font-size:14px}
body.home-ant .mini .app-feats li{display:flex;align-items:center;gap:8px}
body.home-ant .mini .app-feats .material-icons{font-size:18px;color:#0B3D91}
body.home-ant .mini .link{min-height:44px;display:inline-flex;align-items:center;gap:6px;margin-top:auto}
</style>
<script>(function(){var done=false;var l=function(){if(done)return;done=true;['auto-animate.min','homepage'].forEach(function(n){var s=document.createElement('script');s.src='/src/assets/js/'+n+'.js?v=2';s.async=false;document.body.appendChild(s);});};['pointerdown','keydown','touchstart','scroll'].forEach(function(e){window.addEventListener(e,l,{once:true,passive:true});});window.addEventListener('load',function(){setTimeout(function(){if('requestIdleCallback' in window){requestIdleCallback(l,{timeout:3000});}else{l();}},2500);});})();</script>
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
// Product/Offer schema for the subscription plans shown on this page.
repdoc_jsonld_subscription_product();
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
          <h1><span class="hp-accent">সহজে</span> জন্ম ও মৃত্যু নিবন্ধনের আবেদনের তথ্য প্রস্তুত করুন</h1>
          <p class="hp-lead">BDRIS Tools-এ জন্ম ও মৃত্যু নিবন্ধনের আবেদন, সংশোধন আর সার্চ — সাবস্ক্রিপশন মাসে মাত্র ৳৪৯৯, সাথে মেয়াদজুড়ে সব টুলস ব্যবহারের সুবিধা। পাশাপাশি প্রত্যয়ন ও সনদ, CV, সরকারি ফরম আর তৈরি টেমপ্লেটও একই জায়গায়।</p>
          <form class="search" id="searchForm" role="search" style="position:relative">
            <input id="searchInput" type="search" placeholder="টুল বা টেমপ্লেট খুঁজুন…" aria-label="টুল বা টেমপ্লেট খুঁজুন">
            <button class="btn btn-primary" type="submit"><span class="material-icons" style="font-size:18px">search</span> খুঁজুন</button>
          <div id="meiliResults" role="listbox" aria-live="polite" style="display:none;position:absolute;top:calc(100% + 8px);left:0;right:0;background:#fff;border:1px solid #dbe3f0;border-radius:14px;box-shadow:0 18px 40px rgba(11,20,36,.18);z-index:60;overflow:hidden;text-align:left"></div>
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
            <span class="chip"><span class="material-icons">picture_as_pdf</span> <b>১৫টি</b> Pdf Tools — শর্তসহ ফ্রি</span>
            <span class="chip"><span class="material-icons">contact_page</span> <b>১৫টি</b> CV টেমপ্লেট</span>
            <span class="chip"><span class="material-icons">mail</span> Temp Mail — শর্তসহ ফ্রি</span>
          </div>
          <div class="hero-acts">
            <a class="btn btn-hero-primary" href="/public/subscribe/"><span class="material-icons" aria-hidden="true">workspace_premium</span> সাবস্ক্রিপশন নিন</a>
            <a class="btn hp-btn-hot" href="https://tools.repdoc.xyz/tools/bdris-tools/"><span class="material-icons" aria-hidden="true">bolt</span> BDRIS Tools — জন্ম ও মৃত্যু নিবন্ধন</a>
            <a class="btn btn-navy-ghost" href="/showcase/"><span class="material-icons" aria-hidden="true">folder_copy</span> টেমপ্লেট দেখুন</a>
            <span class="hp-hero-free-note"><span class="material-icons" aria-hidden="true">check_circle</span> সাবস্ক্রিপশন মাসে মাত্র ৳৪৯৯, সাথে মেয়াদজুড়ে সব টুলস ব্যবহারের সুবিধা</span>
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
                  <div class="ph-tool"><span class="pt-ic pt-blue"><span class="material-icons">picture_as_pdf</span></span><b>Pdf Tools</b><span>১৫টি টুল</span></div>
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
                  <div class="ph-tool"><span class="pt-ic pt-blue"><span class="material-icons">picture_as_pdf</span></span><b>Pdf Tools</b><span>১৫টি টুল</span></div>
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
        <div style="display:flex;justify-content:space-between;align-items:flex-start"><span class="icon-box ib-navy"><span class="material-icons">android</span></span><span class="tag tag-free">শর্তসহ ফ্রি</span></div>
        <h2 class="mini-h">Android অ্যাপ</h2>
        <p>ফোন থেকেই সব টুল হাতের কাছে। হালকা অ্যাপ — সাইজ মাত্র <b class="lat">২.৮ MB</b>।</p>
        <ul class="app-feats">
          <li><span class="material-icons" aria-hidden="true">check_circle</span> সব টুল এক অ্যাপেই</li>
          <li><span class="material-icons" aria-hidden="true">check_circle</span> টেমপ্লেট ডাউনলোড ও প্রিন্ট</li>
          <li><span class="material-icons" aria-hidden="true">check_circle</span> Android ৭.০ বা তার উপরে চলবে</li>
        </ul>
        <a class="link" href="#app-download">ডাউনলোড করুন <span class="material-icons">download</span></a>
      </article>
    </div>

    <!-- STATS -->
    <section class="card span4" style="padding:8px" aria-label="Repdoc এক নজরে">
      <div class="stats">
        <div class="stat"><strong><?= e($__tplStat) ?></strong><span>ডকুমেন্ট টেমপ্লেট</span></div>
        <div class="stat"><strong>২৭</strong><span>প্রত্যয়ন / সনদের ধরন</span></div>
        <div class="stat"><strong>১৫</strong><span>Pdf Tools</span></div>
        <div class="stat"><strong>৫<span class="suffix">/ দিন</span></strong><span>শর্তসহ ফ্রি ডাউনলোড (লগইন ছাড়াই)</span></div>
      </div>
    </section>
  </div>

  <!-- BDRIS Tools প্রধান সেকশন -->
  <section class="hp-bdris-sec" id="bdris-tools" aria-labelledby="bdrisH">
    <div class="hp-sec-head">
      <div>
        <h2 id="bdrisH">BDRIS Tools <span class="hp-hot-badge hp-pulse"><span class="material-icons" aria-hidden="true">bolt</span>HOT</span> <span class="hp-free-badge"><span class="material-icons" aria-hidden="true">workspace_premium</span>মাসে মাত্র ৳৪৯৯</span></h2>
        <p>জন্ম ও মৃত্যু নিবন্ধনের সব কাজ এক জায়গায় — আবেদন, সংশোধন, সার্চ আর সংরক্ষিত আবেদন। সাবস্ক্রিপশন মাসে মাত্র ৳৪৯৯, সাথে মেয়াদজুড়ে সব টুলস ব্যবহারের সুবিধা।</p>
      </div>
      <a class="hp-sec-link" href="https://tools.repdoc.xyz/tools/bdris-tools/">ড্যাশবোর্ড খুলুন <span class="material-icons" aria-hidden="true">arrow_forward</span></a>
    </div>
    <p class="hp-bdris-highlight"><span class="material-icons" aria-hidden="true">bolt</span> Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করুন; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</p>
    <div class="hp-bdris-grid">
      <a class="hp-bcard" href="https://tools.repdoc.xyz/tools/bdris-tools/form.php">
        <span class="hp-ic"><span class="material-icons" aria-hidden="true">person_add</span></span>
        <h3>জন্ম নিবন্ধন আবেদন</h3>
        <p>নতুন জন্ম নিবন্ধনের আবেদন করুন — পিতা-মাতার তথ্য অটোফিলসহ।</p>
        <span class="hp-go">আবেদন করুন <span class="material-icons" aria-hidden="true">arrow_forward</span></span>
      </a>
      <a class="hp-bcard" href="https://tools.repdoc.xyz/tools/bdris-tools/correction.php">
        <span class="hp-ic"><span class="material-icons" aria-hidden="true">edit_note</span></span>
        <h3>সংশোধন আবেদন</h3>
        <span class="hp-bcard-tag"><span class="material-icons" aria-hidden="true">folder_open</span> পুরাতন তথ্য পাশাপাশি দেখা যায়</span>
        <p>আবেদনের সময় পুরাতন রেকর্ডের তথ্য পাশাপাশি দেখে মিলিয়ে নাম, জন্মতারিখসহ যেকোনো তথ্য সংশোধন করুন।</p>
        <span class="hp-go">সংশোধন করুন <span class="material-icons" aria-hidden="true">arrow_forward</span></span>
      </a>
      <a class="hp-bcard" href="https://tools.repdoc.xyz/tools/bdris-tools/death.php">
        <span class="hp-ic"><span class="material-icons" aria-hidden="true">article</span></span>
        <h3>মৃত্যু নিবন্ধন আবেদন</h3>
        <p>মৃত্যু নিবন্ধনের আবেদন করুন সহজ ফরমে, ধাপে ধাপে।</p>
        <span class="hp-go">আবেদন করুন <span class="material-icons" aria-hidden="true">arrow_forward</span></span>
      </a>
      <a class="hp-bcard" href="https://tools.repdoc.xyz/tools/bdris-tools/find/index.php">
        <span class="hp-ic"><span class="material-icons" aria-hidden="true">search</span></span>
        <h3>জন্ম সার্চ</h3>
        <p>জন্ম নিবন্ধন রেকর্ড খুঁজুন — নম্বর ও তথ্য দিয়ে যাচাই করুন।</p>
        <span class="hp-go">সার্চ করুন <span class="material-icons" aria-hidden="true">arrow_forward</span></span>
      </a>
      <a class="hp-bcard" href="https://tools.repdoc.xyz/tools/bdris-tools/saved.php">
        <span class="hp-ic"><span class="material-icons" aria-hidden="true">folder_open</span></span>
        <h3>সংরক্ষিত আবেদন</h3>
        <p>আপনার করা সব আবেদন এক জায়গায় — অবস্থা দেখুন যেকোনো সময়।</p>
        <span class="hp-go">আবেদন দেখুন <span class="material-icons" aria-hidden="true">arrow_forward</span></span>
      </a>
    </div>
    <!-- সংশোধনে পুরাতন তথ্য পাশাপাশি -->
    <figure class="hp-compare" aria-labelledby="cmpH">
      <div class="hp-cmp-top">
        <div class="hp-grow">
          <h3 id="cmpH"><span class="material-icons" aria-hidden="true">edit_note</span> সংশোধনের সময় পুরাতন তথ্য পাশাপাশি দেখুন</h3>
          <p>রেকর্ড লোড হলেই বর্তমান তথ্য ফর্মের পাশাপাশি থাকে — মিলিয়ে দেখে শুধু ভুলটুকু বদলান, বাকি তথ্য আগের মতোই থেকে যায়।</p>
        </div>
        <a class="hp-btn hp-btn-hot hp-cmp-cta" href="https://tools.repdoc.xyz/tools/bdris-tools/correction.php">সংশোধন আবেদন করুন <span class="material-icons" aria-hidden="true">arrow_forward</span></a>
      </div>
      <div class="hp-cmp-head">
        <span class="hp-cmp-field"><span class="hp-sr-only">তথ্যের নাম</span></span>
        <span class="hp-cmp-col-h hp-old"><span class="material-icons" aria-hidden="true">folder_open</span> পুরাতন তথ্য</span>
        <span aria-hidden="true"></span>
        <span class="hp-cmp-col-h hp-newc"><span class="material-icons" aria-hidden="true">edit_note</span> সংশোধিত তথ্য</span>
      </div>
      <div class="hp-cmp-rows">
        <div class="hp-cmp-row">
          <span class="hp-cmp-field">নাম</span>
          <span class="hp-cmp-cell hp-old hp-changed"><span class="hp-sr-only">পুরাতন তথ্য: </span>রহিম উদ্দিন</span>
          <span class="hp-cmp-arrow" aria-hidden="true"><span class="material-icons">arrow_forward</span></span>
          <span class="hp-cmp-cell hp-newc hp-changed"><span class="hp-sr-only">সংশোধিত তথ্য: </span>মোঃ রহিম উদ্দিন <span class="hp-st"><span class="material-icons" aria-hidden="true">check_circle</span>সংশোধিত</span></span>
        </div>
        <div class="hp-cmp-row">
          <span class="hp-cmp-field">জন্ম তারিখ</span>
          <span class="hp-cmp-cell hp-old hp-changed"><span class="hp-sr-only">পুরাতন তথ্য: </span>১২/০৪/২০১৬</span>
          <span class="hp-cmp-arrow" aria-hidden="true"><span class="material-icons">arrow_forward</span></span>
          <span class="hp-cmp-cell hp-newc hp-changed"><span class="hp-sr-only">সংশোধিত তথ্য: </span>২১/০৪/২০১৬ <span class="hp-st"><span class="material-icons" aria-hidden="true">check_circle</span>সংশোধিত</span></span>
        </div>
        <div class="hp-cmp-row">
          <span class="hp-cmp-field">পিতার নাম</span>
          <span class="hp-cmp-cell hp-old hp-changed"><span class="hp-sr-only">পুরাতন তথ্য: </span>আব্দুল করিম</span>
          <span class="hp-cmp-arrow" aria-hidden="true"><span class="material-icons">arrow_forward</span></span>
          <span class="hp-cmp-cell hp-newc hp-changed"><span class="hp-sr-only">সংশোধিত তথ্য: </span>মোঃ আব্দুল করিম <span class="hp-st"><span class="material-icons" aria-hidden="true">check_circle</span>সংশোধিত</span></span>
        </div>
        <div class="hp-cmp-row">
          <span class="hp-cmp-field">মাতার নাম</span>
          <span class="hp-cmp-cell hp-old"><span class="hp-sr-only">পুরাতন তথ্য: </span>ফাতেমা বেগম</span>
          <span class="hp-cmp-arrow" aria-hidden="true"><span class="material-icons">arrow_forward</span></span>
          <span class="hp-cmp-cell hp-newc"><span class="hp-sr-only">সংশোধিত তথ্য: </span>ফাতেমা বেগম <span class="hp-st hp-same">অপরিবর্তিত</span></span>
        </div>
      </div>
      <figcaption class="hp-cmp-note">নমুনা তথ্য দিয়ে দেখানো হয়েছে। যেই তথ্য বদলাবেন না, সেটি আগের মতোই থাকবে।</figcaption>
    </figure>

    <!-- মোবাইল UI + সরাসরি ছবি আপলোড -->
    <div class="hp-mobile-show">
      <div>
        <div class="hp-ms-feat">
          <h3><span class="material-icons" aria-hidden="true">smartphone</span> সুন্দর মোবাইল UI — পুরো কাজ মোবাইলেই</h3>
          <p>কম্পিউটার না থাকলেও সমস্যা নেই। মোবাইলের জন্য আলাদা করে সাজানো ফর্মে জন্ম, সংশোধন আর মৃত্যু নিবন্ধনের আবেদন সরাসরি ফোন থেকেই করা যায়।</p>
          <ul class="hp-ms-list">
            <li><span class="material-icons" aria-hidden="true">check_circle</span> নিচে বটম নেভিগেশন — ড্যাশবোর্ড, জন্ম, সংশোধন, মৃত্যু আর সংরক্ষিত, এক ট্যাপেই যেকোনো অংশে যাওয়া যায়</li>
            <li><span class="material-icons" aria-hidden="true">check_circle</span> টাচ-বান্ধব বড় ইনপুট ও বাটন — ছোট স্ক্রিনেও ভুল ট্যাপের ঝামেলা নেই</li>
            <li><span class="material-icons" aria-hidden="true">check_circle</span> আবেদনকারীর তথ্য, ঠিকানা, পিতা-মাতার তথ্য — সব আলাদা কার্ডে গুছানো</li>
            <li><span class="material-icons" aria-hidden="true">check_circle</span> লিঙ্গ বাছাই পিল বাটনে — পুরুষ, মহিলা বা তৃতীয় লিঙ্গ, এক ট্যাপেই সিলেক্ট</li>
          </ul>
        </div>
        <div class="hp-ms-feat">
          <h3><span class="material-icons" aria-hidden="true">photo_camera</span> সরাসরি মোবাইল থেকে ছবি আপলোড</h3>
          <p>কম্পিউটারে বসে আবেদন করছেন, কিন্তু ডকুমেন্টের ছবি ফোনে? QR কোড স্ক্যান করলেই ফোন থেকে সরাসরি ছবি পাঠানো যায় — কেবল বা পেনড্রাইভের দরকার নেই।</p>
          <div class="hp-upload-flow">
            <div class="hp-uf-step">
              <span class="hp-ic"><span class="material-icons" aria-hidden="true">qr_code_scanner</span></span>
              <div><b>QR স্ক্যান করুন</b><span>আপলোডের জায়গায় দেখানো QR কোড ফোন দিয়ে স্ক্যান করুন</span></div>
            </div>
            <span class="hp-uf-arrow" aria-hidden="true"><span class="material-icons">arrow_forward</span></span>
            <div class="hp-uf-step">
              <span class="hp-ic"><span class="material-icons" aria-hidden="true">photo_camera</span></span>
              <div><b>ছবি তুলুন বা বাছুন</b><span>ফোনের ক্যামেরায় ডকুমেন্টের ছবি তুলুন, অথবা গ্যালারি থেকে বাছুন</span></div>
            </div>
            <span class="hp-uf-arrow" aria-hidden="true"><span class="material-icons">arrow_forward</span></span>
            <div class="hp-uf-step">
              <span class="hp-ic"><span class="material-icons" aria-hidden="true">image</span></span>
              <div><b>ক্রপ করে জমা দিন</b><span>দরকারি অংশটুকু ক্রপ করে পাঠালেই ছবি আবেদনে যুক্ত হয়ে যাবে</span></div>
            </div>
          </div>
          <p class="hp-ms-note">মোবাইল থেকেই আবেদন করলে ছবি সরাসরি ফোনের ক্যামেরা বা গ্যালারি থেকেই আপলোড করা যায়।</p>
        </div>
      </div>
      <figure class="hp-phone-wrap">
        <div class="hp-phone" role="img" aria-label="মোবাইলে জন্ম নিবন্ধন ফর্মের নমুনা: আবেদনকারীর তথ্যের কার্ড, লিঙ্গ বাছাইয়ের পিল বাটন আর নিচে ড্যাশবোর্ড, জন্ম, সংশোধন, মৃত্যু ও সংরক্ষিতের বটম নেভিগেশন">
        <div class="hp-phone-scr" aria-hidden="true">
          <div class="hp-ph-top">
            <span class="material-icons">menu</span>
            <span class="hp-ph-logo"><img src="/public/icon-192.webp" alt="">Repdoc</span>
            <span class="hp-sp"></span>
            <span class="material-icons">search</span>
            <span class="hp-ph-ava"><span class="material-icons">person</span></span>
            <span class="material-icons">logout</span>
          </div>
          <div class="hp-ph-body">
            <div class="hp-ph-card">
              <p class="hp-ph-card-h"><span class="material-icons">person</span> আবেদনকারীর তথ্য</p>
              <p class="hp-ph-in">পুরো নাম (বাংলায়) *</p>
              <p class="hp-ph-in">পুরো নাম (ইংরেজিতে) *</p>
              <p class="hp-ph-in">জন্ম তারিখ — DD/MM/YYYY *</p>
              <div class="hp-ph-gender"><span class="hp-on">পুরুষ</span><span>মহিলা</span><span>তৃতীয় লিঙ্গ</span></div>
              <p class="hp-ph-label">সন্তান সংখ্যা *</p>
              <p class="hp-ph-in hp-dark">সন্তান সংখ্যা * <span class="material-icons">expand_more</span></p>
              <p class="hp-ph-in" style="margin-bottom:0">জাতীয় পরিচয়পত্র নম্বর (ঐচ্ছিক)</p>
            </div>
            <div class="hp-ph-card">
              <p class="hp-ph-card-h"><span class="material-icons">home</span> জন্মস্থানের ঠিকানা</p>
              <p class="hp-ph-in hp-dark">ওয়ার্ড - 5 <span class="material-icons">expand_more</span></p>
              <p class="hp-ph-in" style="margin-bottom:0">এলাকা নির্বাচন করুন <span class="material-icons">expand_more</span></p>
            </div>
          </div>
          <div class="hp-ph-nav">
            <span><span class="material-icons">grid_view</span>ড্যাশবোর্ড</span>
            <span class="hp-on"><span class="material-icons">person_add</span>জন্ম</span>
            <span><span class="material-icons">edit_note</span>সংশোধন</span>
            <span><span class="material-icons">article</span>মৃত্যু</span>
            <span><span class="material-icons">folder_open</span>সংরক্ষিত</span>
          </div>
        </div>
        </div>
        <figcaption>মোবাইলে জন্ম নিবন্ধন ফর্ম — খালি নমুনা তথ্য দিয়ে দেখানো হয়েছে।</figcaption>
      </figure>
    </div>

    <div class="hp-bdris-foot">
      <span class="hp-note"><span class="material-icons" aria-hidden="true">check_circle</span> সাবস্ক্রিপশন মাসে মাত্র ৳৪৯৯, সাথে মেয়াদজুড়ে সব টুলস ব্যবহারের সুবিধা</span>
      <span class="hp-note"><span class="material-icons" aria-hidden="true">check_circle</span> ইউনিয়ন পরিষদ অপারেটরদের প্রতিদিনের কাজের জন্য তৈরি</span>
      <a class="hp-sec-link" href="/public/subscribe/">BDRIS Tools সাবস্ক্রিপশন প্ল্যান ও দাম দেখুন <span class="material-icons" aria-hidden="true">arrow_forward</span></a>
    </div>

    <!-- এটি কিভাবে কাজ করে -->
    <div class="hp-how-faq">
      <h3 class="hp-sub-h"><span class="material-icons" aria-hidden="true">checklist</span> এটি কিভাবে কাজ করে</h3>
      <p class="hp-sub-p">লগইন থেকে আবেদন জমা পর্যন্ত পুরো কাজটাই অনলাইনে — ধাপগুলো এমন:</p>
      <ol class="hp-steps">
        <li class="hp-step">
          <span class="hp-num" aria-hidden="true">১</span>
          <h4>লগইন করুন</h4>
          <p>Repdoc অ্যাকাউন্টে প্রবেশ করে BDRIS Tools খুলুন। নিজের ডিফল্ট অফিস ও আবেদনকারীর তথ্য সেট করা থাকলে প্রতিবার নতুন করে লিখতে হয় না।</p>
        </li>
        <li class="hp-step">
          <span class="hp-num" aria-hidden="true">২</span>
          <h4>ফর্মে তথ্য বসান</h4>
          <p>জন্ম, মৃত্যু বা সংশোধন — যেটা দরকার সেই ফর্মে তথ্য দিন। অটোফিলে জানা তথ্য নিজে থেকেই বসে যায়, আর অসম্পূর্ণ কাজ সেভড ড্রাফট হিসেবে থেকে যায়, পরে সেখান থেকেই চালিয়ে যেতে পারবেন।</p>
        </li>
        <li class="hp-step">
          <span class="hp-num" aria-hidden="true">৩</span>
          <h4>OTP যাচাই করুন</h4>
          <p>আবেদনকারীর মোবাইলে যাওয়া OTP কোড বসিয়ে যাচাই করুন। অফিস বা আবেদনকারী বদলে গেলে নিরাপত্তার জন্য আবার OTP যাচাই করতে হয়।</p>
        </li>
        <li class="hp-step">
          <span class="hp-num" aria-hidden="true">৪</span>
          <h4>আবেদন জমা দিন</h4>
          <p>সব তথ্য একবার মিলিয়ে দেখে আবেদন জমা দিন। জমা হয়ে গেলে আবেদনটি আপনার অ্যাকাউন্টেই সংরক্ষিত থাকে।</p>
        </li>
        <li class="hp-step">
          <span class="hp-num" aria-hidden="true">৫</span>
          <h4>কপি ও স্ট্যাটাস দেখুন</h4>
          <p><a href="https://tools.repdoc.xyz/tools/bdris-tools/saved.php" style="color:var(--hp-hot1);font-weight:800;text-decoration:underline;text-underline-offset:3px">সংরক্ষিত আবেদন</a> পেজে আপনার সব আবেদন একসাথে থাকে — সেখান থেকে যেকোনো সময় কপি নিন আর আবেদনের অবস্থা দেখুন।</p>
        </li>
      </ol>
      <div class="hp-how-note">
        <span class="hp-ic"><span class="material-icons" aria-hidden="true">edit_note</span></span>
        <p><b>সংশোধনের ক্ষেত্রে:</b> রেকর্ড লোড হলেই পুরাতন তথ্য ফর্মের পাশাপাশি দেখা যায়। তাই অনুমান করে লিখতে হয় না — বর্তমান তথ্যের সঙ্গে মিলিয়ে দেখে শুধু যেটুকু ভুল, সেটুকুই বদলে <a href="https://tools.repdoc.xyz/tools/bdris-tools/correction.php">সংশোধনের আবেদন</a> জমা দেওয়া যায়।</p>
      </div>

      <!-- FAQ -->
      <div class="hp-faq-wrap">
        <h3 class="hp-sub-h"><span class="material-icons" aria-hidden="true">edit_note</span> সাধারণ জিজ্ঞাসা</h3>
        <p class="hp-sub-p">BDRIS Tools নিয়ে সবচেয়ে বেশি জিজ্ঞেস করা প্রশ্নগুলোর উত্তর:</p>
        <div class="hp-faq-grid">
          <details class="hp-faq-item" open>
            <summary><span class="hp-q">BDRIS Tools ব্যবহারে কি সাবস্ক্রিপশন লাগে?</span><span class="hp-chev"><span class="material-icons" aria-hidden="true">arrow_forward</span></span></summary>
            <p class="hp-ans">হ্যাঁ, BDRIS Tools ব্যবহারে সাবস্ক্রিপশন লাগবে — মাসে মাত্র ৳৪৯৯। এই এক সাবস্ক্রিপশনেই জন্ম ও মৃত্যু নিবন্ধনের আবেদন, সংশোধন, জন্ম সার্চ আর সংরক্ষিত আবেদনসহ BDRIS Tools-এর সব সুবিধা, আর সাথে মেয়াদজুড়ে সব টুলস ব্যবহারের সুবিধা।</p>
          </details>
          <details class="hp-faq-item">
            <summary><span class="hp-q">OTP কার মোবাইলে যাবে?</span><span class="hp-chev"><span class="material-icons" aria-hidden="true">arrow_forward</span></span></summary>
            <p class="hp-ans">OTP যাবে আবেদনকারীর মোবাইলে। ফর্মে আবেদনকারীর তথ্য ঠিকমতো সেট করা থাকলে কোডটি তাঁর নম্বরেই পাঠানো হয়; কোড বসিয়ে যাচাই করলেই আবেদন জমা দেওয়া যায়। অফিস বা আবেদনকারী বদলালে আবার নতুন OTP যাচাই করতে হয়।</p>
          </details>
          <details class="hp-faq-item">
            <summary><span class="hp-q">কোন ইউনিয়ন বা অফিসের আবেদন করা যাবে?</span><span class="hp-chev"><span class="material-icons" aria-hidden="true">arrow_forward</span></span></summary>
            <p class="hp-ans">আবেদন জমা হয় আপনার অ্যাকাউন্টে সেট করা ডিফল্ট অফিসের নামে। তাই শুরুতেই নিজের অফিসটি ঠিকমতো সেট করে নিন, আর জমা দেওয়ার আগে ফর্মে অফিসের নাম মিলিয়ে দেখুন — অফিস বদলালে OTP আবার যাচাই করতে হয়।</p>
          </details>
          <details class="hp-faq-item">
            <summary><span class="hp-q">আবেদন কি সেভ থাকে?</span><span class="hp-chev"><span class="material-icons" aria-hidden="true">arrow_forward</span></span></summary>
            <p class="hp-ans">হ্যাঁ। অসম্পূর্ণ কাজ সেভড ড্রাফট হিসেবে থেকে যায়, পরে সেখান থেকেই আবার শুরু করা যায়। আর জমা দেওয়া প্রতিটি আবেদন <a href="https://tools.repdoc.xyz/tools/bdris-tools/saved.php">সংরক্ষিত আবেদন</a> পেজে থাকে — সেখান থেকে কপি নেওয়া ও আবেদনের অবস্থা দেখা যায় যেকোনো সময়।</p>
          </details>
          <details class="hp-faq-item">
            <summary><span class="hp-q">তথ্যে ভুল থাকলে সংশোধন করা যায় কি?</span><span class="hp-chev"><span class="material-icons" aria-hidden="true">arrow_forward</span></span></summary>
            <p class="hp-ans">হ্যাঁ, আলাদা <a href="https://tools.repdoc.xyz/tools/bdris-tools/correction.php">সংশোধন ফর্ম</a> আছে। বর্তমান রেকর্ডটি লোড করে পুরাতন তথ্য পাশাপাশি দেখে শুধু যেই তথ্য বদলাতে হবে সেটুকু বসালেই সংশোধনের আবেদন তৈরি হয়; জমার আগে OTP যাচাই লাগে।</p>
          </details>
          <details class="hp-faq-item">
            <summary><span class="hp-q">সংশোধনের সময় পুরাতন তথ্য দেখা যাবে কি?</span><span class="hp-chev"><span class="material-icons" aria-hidden="true">arrow_forward</span></span></summary>
            <p class="hp-ans">হ্যাঁ। <a href="https://tools.repdoc.xyz/tools/bdris-tools/correction.php">সংশোধন ফর্মে</a> রেকর্ড লোড হলেই পুরাতন/বর্তমান তথ্য পাশাপাশি দেখা যায়, তাই মিলিয়ে দেখে নিশ্চিত হয়ে শুধু ভুল তথ্যটুকু বদলানো যায়। যেই তথ্য বদলাবেন না, সেটি আগের মতোই থেকে যায়।</p>
          </details>
          <details class="hp-faq-item">
            <summary><span class="hp-q">ডকুমেন্টের ছবি মোবাইল থেকে সরাসরি আপলোড করা যাবে কি?</span><span class="hp-chev"><span class="material-icons" aria-hidden="true">arrow_forward</span></span></summary>
            <p class="hp-ans">হ্যাঁ। কম্পিউটারে আবেদন করার সময় ছবি আপলোডের জায়গায় একটি QR কোড দেখানো হয় — ফোন দিয়ে স্ক্যান করে ক্যামেরায় ডকুমেন্টের ছবি তুলুন বা গ্যালারি থেকে বাছুন, দরকারি অংশটুকু ক্রপ করে পাঠালেই ছবি সরাসরি আবেদনে যুক্ত হয়ে যাবে। মোবাইল থেকেই আবেদন করলে ছবি ফোনের ক্যামেরা বা গ্যালারি থেকেই আপলোড করা যায়।</p>
          </details>
        </div>
      </div>
    </div>
  </section>

  <!-- সাবস্ক্রিপশন প্ল্যান (হোম) -->
  <section class="hp-block" id="pricing" aria-labelledby="plansH">
    <div class="hp-sec-head">
      <div>
        <h2 id="plansH">সাবস্ক্রিপশন প্ল্যান</h2>
        <p>এক সাবস্ক্রিপশনেই মেয়াদজুড়ে BDRIS Tools ও সব টুলস ব্যবহারের সুবিধা। মেয়াদ যত লম্বা, মাসিক খরচ তত কম।</p>
      </div>
      <a class="hp-sec-link" href="/public/subscribe/">সব প্ল্যান দেখুন <span class="material-icons" aria-hidden="true">arrow_forward</span></a>
    </div>
    <div class="hp-plans" >
      <div class="hp-plan">
        <h3>মাসিক</h3><div class="hp-price">৳৪৯৯</div><p class="hp-per">১ মাস</p>
        <p class="hp-equiv">মাসিক খরচ ৳৪৯৯</p>
        <ul><li><span class="material-icons" aria-hidden="true">check_circle</span> BDRIS Tools অন্তর্ভুক্ত</li><li><span class="material-icons" aria-hidden="true">check_circle</span> মেয়াদজুড়ে সব টুলস ব্যবহারের সুবিধা</li><li><span class="material-icons" aria-hidden="true">check_circle</span> বিজ্ঞাপন ছাড়া ডাউনলোড</li></ul>
        <a class="hp-btn hp-btn-ghost" style="border-color:var(--hp-brand);color:var(--hp-brand)" href="/public/subscribe/?plan_key=monthly">সাবস্ক্রিপশন নিন</a>
      </div>
      <div class="hp-plan">
        <span class="hp-tag">জনপ্রিয়</span>
        <h3>ছয় মাস</h3><div class="hp-price">৳৮৯৯</div><p class="hp-per">৬ মাস</p>
        <p class="hp-equiv">মাসে মাত্র ৳১৫০-এর মতো</p>
        <span class="hp-save"><span class="material-icons" aria-hidden="true">check_circle</span> মাসিক প্ল্যানের তুলনায় ৳২,০৯৫ সাশ্রয় (৭০%)</span>
        <ul><li><span class="material-icons" aria-hidden="true">check_circle</span> BDRIS Tools অন্তর্ভুক্ত</li><li><span class="material-icons" aria-hidden="true">check_circle</span> মেয়াদজুড়ে সব টুলস ব্যবহারের সুবিধা</li><li><span class="material-icons" aria-hidden="true">check_circle</span> বিজ্ঞাপন ছাড়া ডাউনলোড</li></ul>
        <a class="hp-btn hp-btn-ghost" style="border-color:var(--hp-brand);color:var(--hp-brand)" href="/public/subscribe/?plan_key=half">সাবস্ক্রিপশন নিন</a>
      </div>
      <div class="hp-plan hp-pop">
        <span class="hp-tag hp-best">সবচেয়ে সাশ্রয়ী</span>
        <h3>বার্ষিক</h3><div class="hp-price">৳১,২৯৯</div><p class="hp-per">১ বছর</p>
        <p class="hp-equiv">মাসে মাত্র ৳১০৮-এর মতো</p>
        <span class="hp-save"><span class="material-icons" aria-hidden="true">check_circle</span> মাসিক প্ল্যানের তুলনায় ৳৪,৬৮৯ সাশ্রয় (৭৮%)</span>
        <ul><li><span class="material-icons" aria-hidden="true">check_circle</span> BDRIS Tools অন্তর্ভুক্ত</li><li><span class="material-icons" aria-hidden="true">check_circle</span> মেয়াদজুড়ে সব টুলস ব্যবহারের সুবিধা</li><li><span class="material-icons" aria-hidden="true">check_circle</span> বিজ্ঞাপন ছাড়া ডাউনলোড</li></ul>
        <a class="hp-btn hp-btn-primary" href="/public/subscribe/?plan_key=yearly">সাবস্ক্রিপশন নিন</a>
      </div>
    </div>
    <p class="hp-pay-note"><span class="material-icons" aria-hidden="true">payments</span> পেমেন্ট <b>বিকাশ (bKash)</b> বা <b>নগদ (Nagad)</b> — দুটোতেই করা যাবে। পেমেন্ট ম্যানুয়াল যাচাইয়ের পর সাবস্ক্রিপশন সক্রিয় হয়।<br><span class="material-icons" aria-hidden="true" style="font-size:18px;vertical-align:-4px">shield</span> Repdoc কখনো PIN/OTP চায় না — কেউ চাইলে দেবেন না।</p>
  </section>

  <!-- TRUST STRIP (about / why) -->
  <div class="sec-head" id="about">
    <div><span class="anchor-alias" id="why" aria-hidden="true"></span><h2>কেন Repdoc?</h2><p>অপারেটরদের প্রতিদিনের কাজের জন্যই তৈরি — গোছানো, সহজ আর যত্নে তৈরি।</p></div>
    <a href="/about">আমাদের সম্পর্কে আরও জানুন <span class="material-icons" style="font-size:18px">arrow_forward</span></a>
  </div>
  <div class="bento">
    <article class="card card-hover mini trust-card span1">
      <span class="icon-box ib-blue"><span class="material-icons">verified_user</span></span>
      <h3>প্রচলিত ফরম্যাটে প্রস্তুত</h3>
      <p>প্রত্যয়ন ও সনদ প্রচলিত ফরম্যাট অনুসরণে প্রস্তুত করা হয়; চূড়ান্ত গ্রহণ সংশ্লিষ্ট অফিসের যাচাই ও সিদ্ধান্তের ওপর নির্ভরশীল।</p>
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
      <h3>তথ্য ব্যবহারে সতর্কতা</h3>
      <p>কোন তথ্য কেন নেওয়া হয়, কতদিন রাখা হয় ও কোন সেবাদাতা জড়িত থাকতে পারে — বিস্তারিত <a href="/privacy/">গোপনীয়তা নীতিতে</a> দেওয়া আছে।</p>
    </article>
  </div>
  <div class="contact-line">
    <span class="cl-item"><span class="material-icons">support_agent</span> সাপোর্ট:</span>
    <a class="cl-item js-mail" href="#" data-u="support" data-d="repdoc.xyz"><span class="material-icons">mail</span> support@repdoc.xyz</a>
    <a class="cl-item" href="https://wa.me/8801336710020" rel="noopener"><span class="material-icons">chat</span> WhatsApp: <span class="lat">01336710020</span></a>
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
      <div class="tool-foot"><span class="meta"><span class="material-icons">layers</span> ২৭ ধরন</span><a class="open-link" href="https://tools.repdoc.xyz/genaretor/prottoyon/">খুলুন <span class="material-icons" style="font-size:17px">arrow_forward</span></a></div>
    </article>

    <article class="card card-hover tool" data-search="pdf tools পিডিএফ merge split compress">
      <div class="tool-top"><span class="icon-box ib-blue"><span class="material-icons">picture_as_pdf</span></span><span class="tag tag-free">শর্তসহ ফ্রি</span></div>
      <h3><span class="lat">Pdf Tools</span></h3>
      <p>মার্জ, স্প্লিট, কমপ্রেসসহ ১৫টি পিডিএফ টুল — কোনো সাবস্ক্রিপশন ছাড়াই।</p>
      <div class="tool-foot"><span class="meta"><span class="material-icons">build</span> ১৫টি টুল</span><a class="open-link" href="#pdf-tools">খুলুন <span class="material-icons" style="font-size:17px">arrow_forward</span></a></div>
    </article>

    <article class="card card-hover tool" data-search="cv মেকার সিভি resume টেমপ্লেট">
      <div class="tool-top"><span class="icon-box ib-blue"><span class="material-icons">contact_page</span></span><span class="tag tag-sub">সাবস্ক্রিপশন</span></div>
      <h3>CV মেকার</h3>
      <p>১৫টি প্রফেশনাল টেমপ্লেটে বাংলা ও ইংরেজি CV — তথ্য বসালেই প্রিন্ট-রেডি।</p>
      <div class="tool-foot"><span class="meta"><span class="material-icons">style</span> ১৫ টেমপ্লেট</span><a class="open-link" href="https://tools.repdoc.xyz/genaretor/cvmaker/">খুলুন <span class="material-icons" style="font-size:17px">arrow_forward</span></a></div>
    </article>

    <article class="card card-hover tool tool-horiz span2" data-search="temp mail টেম্প মেইল ইমেইল otp ইনবক্স">
      <span class="icon-box ib-green"><span class="material-icons">mail</span></span>
      <div class="th-body">
        <div class="th-head"><h3><span class="lat">Temp Mail</span></h3><span class="th-tags"><span class="tag tag-free">শর্তসহ ফ্রি</span><span class="tag tag-new">নতুন</span></span></div>
        <p>নিজের পছন্দের নামে টেম্পোরারি ইমেইল, OTP কোডসহ লাইভ ইনবক্স।</p>
        <div class="feat-chips" aria-hidden="true"><span class="feat-chip"><span class="material-icons">check_circle</span> OTP কোড</span><span class="feat-chip"><span class="material-icons">check_circle</span> লাইভ ইনবক্স</span><span class="feat-chip"><span class="material-icons">check_circle</span> অটো-রিফ্রেশ</span></div>
        <div class="tool-foot"><span class="meta"><span class="material-icons">bolt</span> লাইভ ইনবক্স</span><a class="open-link" href="/temp-mail/">খুলুন <span class="material-icons" style="font-size:17px">arrow_forward</span></a></div>
      </div>
    </article>

    <article class="card card-hover tool tool-horiz span2" data-search="ব্লগ গাইড blog guide নির্দেশিকা">
      <span class="icon-box ib-navy"><span class="material-icons">menu_book</span></span>
      <div class="th-body">
        <div class="th-head"><h3>ব্লগ ও গাইড</h3><span class="th-tags"><span class="tag tag-free">সবার জন্য উন্মুক্ত</span></span></div>
        <p>প্রতিটি সেবা কীভাবে পাবেন, কোন কাগজ লাগবে — ধাপে ধাপে সহজ গাইড আর আপডেট পড়ুন Repdoc ব্লগে।</p>
        <div class="feat-chips" aria-hidden="true"><span class="feat-chip"><span class="material-icons">check_circle</span> ধাপে ধাপে গাইড</span><span class="feat-chip"><span class="material-icons">check_circle</span> কোন কাগজ লাগবে</span><span class="feat-chip"><span class="material-icons">check_circle</span> সেবার আপডেট</span></div>
        <div class="tool-foot"><span class="meta"><span class="material-icons">article</span> নিয়মিত আপডেট</span><a class="open-link" href="/blogs/">পড়ুন <span class="material-icons" style="font-size:17px">arrow_forward</span></a></div>
      </div>
    </article>

    <article class="card card-hover tool tool-wide span4" data-search="টেমপ্লেট লাইব্রেরি template download ওয়ার্ড এক্সেল শোকেস showcase">
      <div class="tw-main">
        <div class="tool-top"><span class="icon-box ib-blue"><span class="material-icons">folder_copy</span></span><span class="tag tag-free">শর্তসহ ফ্রি ডাউনলোড</span></div>
        <h3>টেমপ্লেট লাইব্রেরি</h3>
        <p>Word, Excel, PDF টেমপ্লেট শর্তসহ ফ্রি ডাউনলোড — ১৫ সেকেন্ডের গেটের পরেই।</p>
        <div class="tool-foot"><span class="meta"><span class="material-icons">download</span> <?= e($__tplFiles) ?></span><a class="open-link" href="/showcase/">খুলুন <span class="material-icons" style="font-size:17px">arrow_forward</span></a></div>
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
      <div><h2>Pdf Tools</h2><p>PDF নিয়ে প্রতিদিনের কাজের ১৫টি শর্তসহ ফ্রি অনলাইন টুল — লগইন ছাড়াই, ফাইল সার্ভারে জমা থাকে না।</p></div>
    </div>
    <a class="ha-pdf-hub" href="/pdf-tools/"><div><b>সব Pdf Tools এক জায়গায়</b><br><span>মার্জ, স্প্লিট, কমপ্রেস, কনভার্ট, ওয়াটারমার্ক, পাসওয়ার্ড — লগইন ছাড়া শর্তসহ ফ্রি</span></div><em>হাব খুলুন →</em></a>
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
        <span class="tag tag-free"><span class="material-icons" style="font-size:14px">sync</span> টুলের অবস্থা ও খরচ</span>
      </div>
      <div class="table-scroll">
        <table>
          <thead><tr><th>টুল</th><th>কাজ</th><th>স্ট্যাটাস</th><th>খরচ</th><th>খুলুন</th></tr></thead>
          <tbody id="toolTable">
            <tr data-search="প্রত্যয়ন জেনারেটর"><td><span class="tool-name"><span class="material-icons">workspace_premium</span> প্রত্যয়ন জেনারেটর</span></td><td data-label="কাজ">২৭ ধরনের প্রত্যয়ন ও সনদ তৈরি</td><td data-label="স্ট্যাটাস"><span class="status"><i></i> চালু</span></td><td data-label="খরচ"><span class="price">সাবস্ক্রিপশন</span></td><td><a class="table-open" href="https://tools.repdoc.xyz/genaretor/prottoyon/">খুলুন <span class="material-icons" style="font-size:16px">open_in_new</span></a></td></tr>
            <tr data-search="pdf tools"><td><span class="tool-name"><span class="material-icons">picture_as_pdf</span> <span class="lat">Pdf Tools</span></span></td><td data-label="কাজ">পিডিএফ মার্জ, স্প্লিট, কমপ্রেস</td><td data-label="স্ট্যাটাস"><span class="status"><i></i> চালু</span></td><td data-label="খরচ"><span class="price">শর্তসহ ফ্রি</span></td><td><a class="table-open" href="/pdf-tools/">খুলুন <span class="material-icons" style="font-size:16px">open_in_new</span></a></td></tr>
            <tr data-search="temp mail"><td><span class="tool-name"><span class="material-icons">mail</span> <span class="lat">Temp Mail</span></span></td><td data-label="কাজ">টেম্পোরারি ইমেইল ও OTP ইনবক্স</td><td data-label="স্ট্যাটাস"><span class="status"><i></i> চালু</span></td><td data-label="খরচ"><span class="price">শর্তসহ ফ্রি</span></td><td><a class="table-open" href="/temp-mail/">খুলুন <span class="material-icons" style="font-size:16px">open_in_new</span></a></td></tr>
            <tr data-search="cv মেকার"><td><span class="tool-name"><span class="material-icons">contact_page</span> CV মেকার</span></td><td data-label="কাজ">১৫ টেমপ্লেটে প্রফেশনাল CV</td><td data-label="স্ট্যাটাস"><span class="status"><i></i> চালু</span></td><td data-label="খরচ"><span class="price">সাবস্ক্রিপশন</span></td><td><a class="table-open" href="https://tools.repdoc.xyz/genaretor/cvmaker/">খুলুন <span class="material-icons" style="font-size:16px">open_in_new</span></a></td></tr>
            <tr data-search="টেমপ্লেট লাইব্রেরি শোকেস"><td><span class="tool-name"><span class="material-icons">folder_copy</span> টেমপ্লেট লাইব্রেরি</span></td><td data-label="কাজ"><?= e($__tplTable) ?></td><td data-label="স্ট্যাটাস"><span class="status"><i></i> চালু</span></td><td data-label="খরচ"><span class="price">শর্তসহ ফ্রি</span></td><td><a class="table-open" href="/showcase/">খুলুন <span class="material-icons" style="font-size:16px">open_in_new</span></a></td></tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <!-- FAQ -->
  <div class="sec-head" id="faq">
    <div><h2>সাধারণ জিজ্ঞাসা</h2><p>দাম, পেমেন্ট আর শর্তসহ ফ্রি সুবিধা নিয়ে সবচেয়ে বেশি করা প্রশ্নগুলোর উত্তর।</p></div>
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
      <div><h2>Repdoc Android অ্যাপ</h2><p>Repdoc-এর অফিসিয়াল Android অ্যাপ — সব টুল, টেমপ্লেট ডাউনলোড আর প্রিন্ট এখন মোবাইল অ্যাপে। শর্তসহ ফ্রি ডাউনলোড, মাত্র ২.৮ MB। ভার্সন ১.১.০ · Android ৭.০ বা তার উপরে চলবে।</p></div>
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
        <p>কম্পিউটার অপারেটর বা অফিস হিসেবে আবেদন করুন। যাচাইয়ের জন্য প্রতিষ্ঠানের প্রমাণক যুক্ত করুন; অনুমোদনের সময় যাচাই অনুযায়ী ভিন্ন হতে পারে। অনুমোদনের পর সব টুল ব্যবহার করতে পারবেন।</p>
        <div class="acts"><a class="btn btn-white" href="/Entrepreneur/apply/">অপারেটর হিসেবে আবেদন করুন</a><a class="btn btn-navy-ghost" href="<?= e($__homeAccountUrl) ?>"><?= $__homeLoggedIn ? 'ড্যাশবোর্ড' : 'প্রবেশ করুন' ?></a></div>
      </div>
      <div class="jb-side">
        <div class="jb-img"><img src="/src/assets/image/repdocv2/join.webp" srcset="/src/assets/image/repdocv2/join-800.webp 800w, /src/assets/image/repdocv2/join.webp 1280w" sizes="(max-width:820px) 100vw, 400px" width="1280" height="853" alt="ল্যাপটপে ডকুমেন্ট তৈরি করছেন একজন অপারেটর — চারপাশে আবেদনপত্র, সার্টিফিকেট ও টেমপ্লেট" loading="lazy"></div>
        <ul><li>রেডি টেমপ্লেট</li><li>নিজের অ্যাকাউন্টে লগইন</li><li>সব ডিভাইসে</li><li>দ্রুত ডাউনলোড</li></ul>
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
      <div><p class="ftr-h">সেবাসমূহ</p><ul><li><a class="hp-hot-link" href="https://tools.repdoc.xyz/tools/bdris-tools/">BDRIS Tools <span class="hp-hot-badge"><span class="material-icons" aria-hidden="true">bolt</span>HOT</span></a></li><li><a href="/showcase/">টেমপ্লেট শোকেস</a></li><li><a href="/blogs/">ব্লগ — গাইড ও টিপস</a></li><li><a href="https://tools.repdoc.xyz/genaretor/cvmaker/">সিভি মেকার</a></li><li><a href="/software/">সফটওয়্যার ডাউনলোড</a></li><li><a href="/verify/">সনদ যাচাই</a></li></ul></div>
      <div><p class="ftr-h">সনদ গাইড</p><ul><li><a href="/sonod/">সব সনদের গাইড</a></li><li><a href="/sonod/nagorik-sonod/">নাগরিক সনদ</a></li><li><a href="/sonod/warish-sonod/">ওয়ারিশ সনদ</a></li><li><a href="/sonod/charitrik-sonod/">চারিত্রিক সনদ</a></li><li><a href="/sonod/jatiyota-sonod/">জাতীয়তা সনদ</a></li><li><a href="/sonod/income-sonod/">আয় সনদ</a></li><li><a href="/sonod/paribarik-sonod/">পারিবারিক সনদ</a></li><li><a href="/sonod/sthayi-basinda-sonod/">স্থায়ী বাসিন্দা সনদ</a></li><li><a href="/sonod/bhumihin-sonod/">ভূমিহীন সনদ</a></li><li><a href="/sonod/protibondhi-sonod/">প্রতিবন্ধী সনদ</a></li><li><a href="/sonod/mrityu-pratyayon/">মৃত্যু প্রত্যয়ন</a></li><li><a href="/sonod/trade-license/">ট্রেড লাইসেন্স</a></li><li><a href="/sonod/sonod-verification/">সনদ যাচাই গাইড</a></li></ul></div>
      <div><p class="ftr-h">সহায়তা</p><ul><li><a href="#how">কীভাবে কাজ করে</a></li><li><a href="/privacy/">গোপনীয়তা নীতি</a></li><li><a href="/terms/">সেবার শর্তাবলি</a></li><li><a href="/refund/">ফেরত নীতি</a></li><li><a href="/about/">আমাদের সম্পর্কে</a></li></ul></div>
      <div><p class="ftr-h">যোগাযোগ</p><ul class="contact-list"><li><a class="js-mail" href="#" data-u="support" data-d="repdoc.xyz">support@repdoc.xyz</a></li><li><a href="https://wa.me/8801336710020" rel="noopener">WhatsApp: 01336710020</a></li><li class="addr">বগুড়া, বাংলাদেশ<span>Bogura, Bangladesh</span></li></ul><div class="socials" aria-label="সোশ্যাল মিডিয়া"><a class="soc" href="https://t.me/Repdocbdofficial" rel="noopener" aria-label="Telegram — Repdocbdofficial" title="Telegram"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21.88 4.02l-2.82 13.3c-.21.93-.77 1.16-1.56.72l-4.32-3.18-2.08 2c-.23.23-.42.42-.87.42l.31-4.44 8.08-7.3c.35-.31-.08-.49-.55-.17L6.7 13.36 2.4 12.02c-.94-.29-.96-.94.2-1.39l16.83-6.49c.78-.29 1.46.18 1.45 1.88z"/></svg></a><a class="soc" href="https://www.facebook.com/Repdocbdofficial" rel="noopener" aria-label="Facebook — Repdocbdofficial" title="Facebook"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.6 21.9v-7.2h2.42l.36-2.8H13.6V10.1c0-.81.23-1.36 1.39-1.36h1.49V6.23c-.26-.03-1.14-.11-2.17-.11-2.15 0-3.62 1.31-3.62 3.72v2.06H8.27v2.8h2.42v7.2a12 12 0 0 0 2.91 0z"/></svg></a><a class="soc" href="https://github.com/Repdoc-BD" rel="noopener" aria-label="GitHub — Repdoc-BD" title="GitHub"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.55v-2.17c-3.2.7-3.87-1.36-3.87-1.36-.52-1.33-1.28-1.68-1.28-1.68-1.04-.71.08-.7.08-.7 1.15.08 1.76 1.18 1.76 1.18 1.03 1.76 2.69 1.25 3.35.96.1-.75.4-1.26.73-1.55-2.55-.29-5.23-1.28-5.23-5.68 0-1.26.45-2.28 1.19-3.09-.12-.29-.52-1.47.11-3.06 0 0 .97-.31 3.17 1.18a11 11 0 0 1 5.78 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.77.11 3.06.74.81 1.19 1.83 1.19 3.09 0 4.41-2.68 5.39-5.24 1.67.41.36.78 1.06.78 2.14v3.17c0 .31.21.67.8.55A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5z"/></svg></a></div></div>
    </div>
    <div class="foot-note">
      <span>© ২০২৬ Repdoc।</span>
      <span>তৈরি করেছেন <a href="https://udcemon.me/" rel="author" target="_blank">মোঃ আব্দুল্লাহ আল ইমন</a></span>
      <span>বগুড়া, বাংলাদেশ</span>
    </div>
  </div>
</footer>

<div class="sticky-bar" aria-label="দ্রুত অ্যাকশন">
  <a class="btn btn-outline" href="#tools"><span class="material-icons" style="font-size:18px">build</span> সব টুলস</a>
  <a class="btn btn-primary" href="#pricing"><span class="material-icons" style="font-size:18px">workspace_premium</span> সাবস্ক্রাইব</a>
</div>

<script>
(function(){var inp=document.getElementById('searchInput'),box=document.getElementById('meiliResults'),t;
if(!inp||!box)return;
inp.addEventListener('input',function(){clearTimeout(t);var q=inp.value.trim();
if(q.length<2){box.style.display='none';return;}
t=setTimeout(function(){fetch('/search/api.php?q='+encodeURIComponent(q)).then(function(r){return r.json()}).then(function(d){
if(!d.hits||!d.hits.length){box.innerHTML='<div style="padding:14px 16px;color:#5b6b82">কিছু পাওয়া যায়নি</div>';box.style.display='block';return;}
box.innerHTML=d.hits.map(function(h){return '<a href="'+h.url+'" style="display:block;padding:12px 16px;border-bottom:1px solid #eef2f8;color:#0b1424;text-decoration:none"><b style="display:block;font-size:15px">'+h.title.replace(/</g,'&lt;')+'</b><span style="font-size:13px;color:#5b6b82">'+(h.category||'')+' '+(h.description||'').slice(0,90).replace(/</g,'&lt;')+'</span></a>'}).join('');
box.style.display='block';}).catch(function(){box.style.display='none'});},250);});
document.addEventListener('click',function(e){if(!box.contains(e.target)&&e.target!==inp)box.style.display='none';});
})();
</script>
</body>
</html>
