<?php
declare(strict_types=1);

// Guest page-cache readiness: skip session for guests so Cloudflare can edge-cache.
$__homeGuestCache = !isset($_COOKIE['repdoc_sid']) || (string) $_COOKIE['repdoc_sid'] === '';
if ($__homeGuestCache) {
    define('REPDOC_NO_AUTO_SESSION', true);
}

require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/seo.php';
require_once __DIR__ . '/src/nav.php';
require_once __DIR__ . '/src/blog.php';

// Live template count from the same catalogue folders the showcase lists.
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

$__homeUser = current_user();
$__homeLoggedIn = is_array($__homeUser);
$__homeAccountUrl = $__homeLoggedIn ? repdoc_panel_home() : repdoc_url('public/login/');
$__homeAccountLabel = $__homeLoggedIn ? 'ড্যাশবোর্ড' : 'লগইন';
$__isAndroidApp = str_contains((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 'RepdocAndroid');

blog_ensure_tables();
$__blogLatest = [];
try {
    [$__blogLatest] = blog_posts_query(1, 3);
} catch (Throwable) {
    $__blogLatest = [];
}

if ($__homeGuestCache && !headers_sent()) {
    header('Cache-Control: public, max-age=0, s-maxage=3600');
}

// Homepage FAQ — rendered visibly AND emitted as FAQPage JSON-LD.
$__homeFaq = [
    ['সাবস্ক্রিপশনের দাম কত ও কীভাবে পেমেন্ট করব?', 'মাসিক ৳৪৯৯, ছয় মাস ৳৮৯৯, বার্ষিক ৳১২৯৯। প্ল্যান বেছে মোবাইল ব্যাংকিংয়ে (bKash/Nagad) পেমেন্ট করুন। ম্যানুয়াল যাচাই শেষে সকল টুল ও ৪টি মাধ্যম চালু হয়। Repdoc কখনো PIN/OTP চায় না।'],
    ['ড্রাফট ও সেবাপ্রার্থীর তথ্য কতদিন সংরক্ষিত থাকে?', 'সেবাপ্রার্থীর তথ্য সংরক্ষণ, যাচাই বা বিপণনে ব্যবহৃত হয় না। ড্রাফটে রাখা তথ্য AI প্রসেসিং সম্পন্ন হওয়ার ২৪ ঘণ্টা পর স্বয়ংক্রিয়ভাবে মুছে যায়।'],
    ['Repdoc কি সরকারি পোর্টাল?', 'না। Repdoc কোনো সরকারি পোর্টাল নয় এবং সরকারি অনুমোদনের দাবি করে না। এটি নির্ভুল ও দ্রুত আবেদন ফর্ম প্রস্তুত করার একটি সফটওয়্যার সহায়ক প্ল্যাটফর্ম।'],
    ['নতুন অ্যাকাউন্ট কীভাবে খুলব? Google দিয়ে কি নিবন্ধন করা যাবে?', 'নতুন নিবন্ধন কেবল ইমেইলের মাধ্যমে অপারেটর আবেদন ফর্ম পূরণ করে করতে হয়। অনুমোদনের পর আপনি ইমেইল-পাসওয়ার্ড অথবা Google অ্যাকাউন্ট দিয়ে লগইন করতে পারবেন।'],
    ['টেমপ্লেট ডাউনলোড ও Pdf Tools কি ফ্রি?', 'হ্যাঁ, শর্তসহ ফ্রি। ১৫ সেকেন্ডের গেটের পর লগইন ছাড়াই দিনে ৫টি পর্যন্ত টেমপ্লেট ডাউনলোড করা যায়। Pdf Tools ও Temp Mail লগইন ছাড়াই ব্যবহারযোগ্য।'],
    ['কোনো সমস্যা হলে কোথায় যোগাযোগ করব?', '২৪/৭ বাংলা সহায়তার জন্য ইমেইল করুন support@repdoc.xyz অথবা WhatsApp-এ মেসেজ করুন 01336710020 নম্বরে।'],
];
?>
<!DOCTYPE html>
<html lang="bn" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Repdoc — নির্ভুল ফর্ম পূরণে AI বিশ্লেষণ ও এজেন্টিক অটোমেশন</title>
<meta name="description" content="ডকুমেন্ট স্ক্যান, AI বিশ্লেষণ, বানানের অমিল শনাক্ত ও দ্রুত ফর্ম পূরণ — ওয়েব অ্যাপ, ব্রাউজার এক্সটেনশন, Android অ্যাপ ও AI অ্যাসিস্ট্যান্ট এক সাবস্ক্রিপশনে।">
<?php repdoc_seo_head([
    'title'       => 'Repdoc — নির্ভুল ফর্ম পূরণে AI বিশ্লেষণ ও এজেন্টিক অটোমেশন',
    'description' => 'ডকুমেন্ট স্ক্যান, AI বিশ্লেষণ, বানানের অমিল শনাক্ত ও দ্রুত ফর্ম পূরণ — ওয়েব অ্যাপ, ব্রাউজার এক্সটেনশন, Android অ্যাপ ও AI অ্যাসিস্ট্যান্ট এক সাবস্ক্রিপশনে।',
    'canonical'   => 'https://repdoc.xyz/',
]); ?>
<meta name="theme-color" content="#f2f6fc">
<meta name="color-scheme" content="light">
<link rel="icon" type="image/webp" href="/public/icon-192.webp">
<link rel="apple-touch-icon" sizes="180x180" href="/public/apple-touch-icon.png">
<link rel="manifest" href="/public/manifest.webmanifest">
<script>(function(){try{var l=localStorage.getItem('repdoc_lang');if(l==='en'){document.documentElement.lang='en';document.documentElement.dataset.lang='en';}}catch(e){}})();</script>
<link rel="stylesheet" href="/src/assets/v4/css/tokens-v4.css?v=42">
<link rel="stylesheet" href="/src/assets/v4/css/repdoc-v4.css?v=42">
<link rel="stylesheet" href="/src/assets/v4/css/hero-stage.css?v=45">
<?php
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
repdoc_jsonld_subscription_product();
?>
</head>
<body>
  <a class="rd-skip" href="#mainContent">মূল কন্টেন্টে যান</a>
  <div class="rd-wrap" id="top">
    <!-- Mobile Compact Sticky Header -->
    <header class="rd-mhead">
      <a href="/" class="rd-brand-mini">
        <img src="/public/icon-192.webp" alt="Repdoc লোগো" width="30" height="30">
        <span>Repdoc <small style="color:var(--rd-primary);font-weight:700">v4.0</small></span>
      </a>
      <div style="display:flex;gap:6px;align-items:center;">
        <div class="rd-lang" role="group" aria-label="Language switcher">
          <button type="button" class="is-active" data-set-lang="bn" aria-pressed="true">বাং</button>
          <button type="button" data-set-lang="en" aria-pressed="false">EN</button>
        </div>
        <a href="<?= e($__homeAccountUrl) ?>" class="rd-btn rd-btn--glass rd-btn--sm"><?= e($__homeAccountLabel) ?></a>
        <a href="/Entrepreneur/apply/" class="rd-btn rd-btn--primary rd-btn--sm rd-mhead__hide-xs">আবেদন</a>
      </div>
    </header>

    <div class="rd-shell">
      <!-- Desktop Sticky Left Sidebar -->
      <aside class="rd-glass rd-aside" aria-label="Repdoc পরিচিতি ও নেভিগেশন">
        <div class="rd-aside__avatar">
          <img src="/public/icon-192.webp" alt="Repdoc লোগো" width="70" height="70">
        </div>
        <h2 class="rd-aside__name">Repdoc</h2>
        <p class="rd-aside__role">AI বিশ্লেষণ ও এজেন্টিক ফর্ম পূরণ<br>বগুড়া, বাংলাদেশ</p>
        <div style="text-align:center;">
          <span class="rd-avail"><i></i> ২০৩ জন সক্রিয় ব্যবহারকারী</span>
        </div>

        <hr class="rd-aside__hr">

        <div class="rd-chip-row">
          <span class="rd-chip rd-chip--blue">সংস্করণ ৪.০</span>
          <span class="rd-chip">৭০টি সেবা</span>
          <span class="rd-chip">৪টি মাধ্যম</span>
          <span class="rd-chip"><?= e($__tplStat) ?> টেমপ্লেট</span>
          <span class="rd-chip">Unicode · Bijoy</span>
        </div>

        <div style="display:grid;gap:8px;margin-top:18px;">
          <a href="/Entrepreneur/apply/" class="rd-btn rd-btn--primary rd-btn--block">অপারেটর আবেদন করুন</a>
          <a href="<?= e($__homeAccountUrl) ?>" class="rd-btn rd-btn--glass rd-btn--block"><?= $__homeLoggedIn ? 'ড্যাশবোর্ডে যান' : 'অ্যাকাউন্টে লগইন' ?></a>
          <a href="https://wa.me/8801336710020" target="_blank" rel="noopener" class="rd-btn rd-btn--wa rd-btn--block">WhatsApp সহায়তা</a>
        </div>

        <hr class="rd-aside__hr">

        <nav class="rd-aside__nav" aria-label="সেকশন নেভিগেশন">
          <a href="#stats" class="active">এক নজরে <span>→</span></a>
          <a href="#workflow">কর্মপ্রবাহ <span>→</span></a>
          <a href="#ecosystem">৪টি মাধ্যম <span>→</span></a>
          <a href="#services">৭০টি সেবা <span>→</span></a>
          <a href="#tools">ফ্রি টুলস ও টেমপ্লেট <span>→</span></a>
          <a href="#pricing">সাবস্ক্রিপশন মূল্য <span>→</span></a>
          <a href="#transparency">স্বচ্ছতা ও নীতি <span>→</span></a>
          <a href="#faq">সাধারণ জিজ্ঞাসা <span>→</span></a>
        </nav>
      </aside>

      <!-- Right Main Column -->
      <main class="rd-main" id="mainContent">
        <!-- Standalone Centered Greeting Topbar -->
        <div class="rd-topbar">
          <div class="rd-topbar__left">
            <span class="rd-dot" aria-hidden="true"></span>
            <a href="/" class="rd-brand-mini">
              <span>Repdoc v4.0</span>
            </a>
          </div>
          <div class="rd-topbar__center">
            <b>আসসালামু আলাইকুম — Repdoc v4.0</b>
            <span>AI বিশ্লেষণ ও এজেন্টিক ফর্ম পূরণ</span>
          </div>
          <div class="rd-topbar__tools">
            <div class="rd-lang" role="group" aria-label="Language switcher">
              <button type="button" class="is-active" data-set-lang="bn" aria-pressed="true">বাং</button>
              <button type="button" data-set-lang="en" aria-pressed="false">EN</button>
            </div>
            <a href="<?= e($__homeAccountUrl) ?>" class="rd-btn rd-btn--glass rd-btn--sm"><?= e($__homeAccountLabel) ?></a>
            <a href="/Entrepreneur/apply/" class="rd-btn rd-btn--primary rd-btn--sm">আবেদন</a>
          </div>
        </div>

        <!-- Hero Card: Multi-Frame GSAP Action Stage -->
        <section class="rd-hero rd-hero--stage">
          <div class="rd-hero-split">
            <div class="rd-hero-copy">
              <div class="rd-hero-copy-row">
                <div>
                  <span class="rd-pill-badge">
                    <i class="rd-dot" style="width:8px;height:8px"></i>
                    AI ফর্ম অটোমেশন
                  </span>
                  <h1>নির্ভুল ফর্ম পূরণে <span>AI বিশ্লেষণ</span> ও অটোমেশন</h1>
                  <p class="rd-hero__desc">স্ক্যান, অমিল শনাক্ত ও এক ক্লিকে ফর্ম প্রস্তুত — এক সাবস্ক্রিপশনে ৪টি মাধ্যমে।</p>
                </div>
                <!-- Compact mobile-only right-anchored visual -->
                <div class="rd-hero-mobile-mini" aria-hidden="true">
                  <span class="mini-chip c1">AI ✓</span>
                  <span class="mini-chip c2">Auto-Fill</span>
                  <div class="mini-phone">
                    <div class="mini-screen">
                      <div class="mini-notch"></div>
                      <div class="mini-doc">
                        <b>NID</b>
                        রাশেদ ইসলাম
                        <div class="mini-line w70"></div>
                        <div class="mini-line w55"></div>
                        <div class="mini-line w70"></div>
                        <div class="mini-beam"></div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="rd-hero__ctas rd-hero-ctas-mobile-full" style="margin-top:16px;">
                <a href="/Entrepreneur/apply/" class="rd-btn rd-btn--primary">আবেদন করুন →</a>
                <a href="<?= e($__homeAccountUrl) ?>" class="rd-btn rd-btn--glass"><?= e($__homeAccountLabel) ?></a>
                <a href="https://wa.me/8801336710020" target="_blank" rel="noopener" class="rd-btn rd-btn--wa">WhatsApp</a>
              </div>
              <div class="rd-hero-trust">
                <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg> ২৪ ঘণ্টায় ডিলিট</span>
                <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg> সরকারি পোর্টাল নয়</span>
                <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg> নো PIN/OTP</span>
              </div>
            </div>

            <!-- Right: Multi-Frame Interactive GSAP Storyboard Stage -->
            <div class="rd-stage-wrap">
              <div class="rd-stage" id="rdHeroStage" aria-label="Repdoc ৫-ধাপের অ্যানিমেটেড ডেমো">
                <div class="rd-stage-bar">
                  <div class="rd-stage-status">
                    <i></i>
                    <span id="rdStageStatus">১/৫ · স্ক্যান</span>
                  </div>
                  <button type="button" class="rd-stage-playbtn" id="rdPlayToggle" aria-label="অ্যানিমেশন বিরতি দিন">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
                  </button>
                </div>

                <div class="rd-packet">খসড়া ↗</div>

                <svg class="rd-transfer-svg" viewBox="0 0 600 400" preserveAspectRatio="none" aria-hidden="true">
                  <path class="rd-arc-base" d="M136 218 Q208 112 280 156" fill="none" stroke="rgba(10,102,255,0.20)" stroke-width="1.8" stroke-dasharray="5 5"/>
                  <path class="rd-arc-flow" d="M136 218 Q208 112 280 156" fill="none" stroke="rgba(10,102,255,0.58)" stroke-width="2" stroke-dasharray="6 14"/>
                </svg>

                <!-- Device 1: Android Phone Optical Document Scanner -->
                <div class="rd-phone" aria-hidden="true">
                  <div class="rd-phone-screen">
                    <div class="rd-phone-island"></div>
                    <div class="rd-phone-head">Repdoc <span>স্ক্যান</span></div>

                    <!-- Optical Camera Viewfinder -->
                    <div class="rd-vf">
                      <div class="rd-vf-top">
                        <span class="rd-vf-pill"><i></i> AI OCR</span>
                        <span class="rd-vf-count">2/2</span>
                      </div>
                      <span class="rd-vf-c tl"></span>
                      <span class="rd-vf-c tr"></span>
                      <span class="rd-vf-c bl"></span>
                      <span class="rd-vf-c br"></span>

                      <!-- Secondary BDRIS peek card for multi-doc depth -->
                      <div class="rd-doc-peek" aria-hidden="true">
                        <span>BDRIS</span>
                      </div>

                      <!-- Primary Smart NID Card inside Viewfinder -->
                      <div class="rd-scan-card">
                        <div class="rd-scan-card__strip">
                          <span>NID · BD</span>
                          <i class="rd-id-emblem"></i>
                        </div>
                        <div class="rd-scan-card__body">
                          <div class="rd-id-media">
                            <span class="rd-id-photo"></span>
                            <span class="rd-id-chip"></span>
                          </div>
                          <div class="rd-id-fields">
                            <div class="rd-ocr-row" data-ocr="0"><b>নাম:</b> রাশেদ ইসলাম</div>
                            <div class="rd-ocr-row" data-ocr="1"><b>EN:</b> Rashed Islam</div>
                            <div class="rd-ocr-row" data-ocr="2"><b>DOB:</b> 12-04-1998</div>
                          </div>
                        </div>
                        <div class="rd-id-barcode" aria-hidden="true"></div>
                        <div class="rd-scan-flash"></div>
                      </div>

                      <div class="rd-scan-beam"><div class="rd-scan-glow"></div></div>
                    </div>

                    <!-- Compact OCR Progress Meter + Shutter Ring -->
                    <div class="rd-ocr-bar-wrap">
                      <div class="rd-ocr-meta">
                        <span class="rd-ocr-lbl">OCR</span>
                        <span class="rd-ocr-pct" id="rdOcrPct">0%</span>
                      </div>
                      <div class="rd-ocr-track"><i id="rdOcrFill"></i></div>
                    </div>

                    <div class="rd-phone-chips">
                      <div class="rd-pchip"><span>নাম</span><b>✓</b></div>
                      <div class="rd-pchip"><span>তারিখ</span><b>✓</b></div>
                      <div class="rd-pchip"><span>খসড়া</span><b>✓</b></div>
                    </div>

                    <div class="rd-shutter-row">
                      <span class="rd-shutter-dot"></span>
                      <span class="rd-shutter-ring"><i></i></span>
                      <span class="rd-shutter-dot"></span>
                    </div>
                  </div>
                </div>

                <!-- Device 2: Laptop Browser + Workspace Shell + AI Popup -->
                <div class="rd-laptop" aria-hidden="true">
                  <div class="rd-laptop-bar">
                    <span class="rd-laptop-dots"><i></i><i></i><i></i></span>
                    <span class="rd-lap-tab"><i></i> Repdoc</span>
                    <span class="rd-laptop-url">
                      <svg width="7" height="7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                      repdoc.xyz/form
                    </span>
                    <span class="rd-lap-ext" title="Repdoc Extension">R</span>
                  </div>

                  <div class="rd-lap-body">
                    <!-- Slim SaaS Navigation Rail (desktop-only) -->
                    <div class="rd-lap-rail">
                      <span class="rd-rail-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg></span>
                      <span class="rd-rail-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg></span>
                      <span class="rd-rail-ico is-active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 9h8M8 13h8M8 17h5"/></svg></span>
                      <span class="rd-rail-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/></svg></span>
                      <i class="rd-rail-live"></i>
                    </div>

                    <div class="rd-app-form">
                      <div class="rd-app-form__head">
                        <span class="rd-head-left">
                          <span>আবেদন ফর্ম</span>
                          <span class="rd-src-pill">NID · BDRIS</span>
                        </span>
                        <span class="rd-head-badges">
                          <span class="rd-sync-wait"><i></i> <span>স্ক্যানিং...</span></span>
                          <span class="rd-form-done-pill">প্রস্তুত ✓</span>
                        </span>
                      </div>

                      <div class="rd-fill-prog" aria-hidden="true"><i id="rdFormFillBar"></i></div>

                      <div class="rd-fgrid">
                        <div class="rd-fbox">
                          <label><i class="rd-fl-dot"></i>নাম (বাংলা)</label>
                          <span class="fskel w78"></span>
                          <span class="fval">মোঃ রাশেদ ইসলাম</span>
                          <span class="fchk">✓</span>
                        </div>
                        <div class="rd-fbox">
                          <label><i class="rd-fl-dot"></i>Name (EN)</label>
                          <span class="fskel w70"></span>
                          <span class="fval">Md Rashed Islam</span>
                          <span class="fchk">✓</span>
                        </div>
                        <div class="rd-fbox">
                          <label><i class="rd-fl-dot"></i>জন্মতারিখ</label>
                          <span class="fskel w58"></span>
                          <span class="fval rd-mono">12-04-1998</span>
                          <span class="fchk">✓</span>
                        </div>
                        <div class="rd-fbox">
                          <label><i class="rd-fl-dot"></i>পিতার নাম</label>
                          <span class="fskel w72"></span>
                          <span class="fval">মোঃ করিম উদ্দিন</span>
                          <span class="fchk">✓</span>
                        </div>
                        <div class="rd-fbox full">
                          <label><i class="rd-fl-dot"></i>ঠিকানা</label>
                          <span class="fskel w64"></span>
                          <span class="fval">বালুয়া, সোনাতলা, বগুড়া</span>
                          <span class="fchk">✓</span>
                        </div>
                      </div>

                      <div class="rd-lap-foot">
                        <span class="rd-lap-sync"><i></i> <span>Android সিঙ্ক</span></span>
                        <span class="rd-lap-meta"><span>২৪ঘ. ডিলিট</span> <b id="rdFillCount">0/5</b></span>
                      </div>

                      <!-- AI Draft Popup Overlay -->
                      <div class="rd-popup">
                        <div class="rd-popup-head">
                          <div class="rd-popup-title"><i>✦</i> AI বিশ্লেষণ <span class="rd-conf-badge">92%</span></div>
                          <span class="rd-diff-badge">অমিল</span>
                        </div>

                        <div class="rd-compare-grid">
                          <div class="rd-doc-opt" id="docOptNid">
                            <span class="rd-pick-tag">✓</span>
                            <div class="rd-doc-opt__lbl"><span><i class="rd-radio"></i>NID</span> <em>প্রস্তাবিত</em></div>
                            <div class="dline"><span class="rd-mark-diff">রাশেদ</span> ইসলাম</div>
                            <div class="dline">Rashed Islam</div>
                            <div class="dline">12-04-1998</div>
                          </div>
                          <div class="rd-doc-opt" id="docOptBdris">
                            <div class="rd-doc-opt__lbl"><span><i class="rd-radio"></i>জন্ম সনদ</span> <em>ভিন্ন</em></div>
                            <div class="dline"><span class="rd-mark-diff">রাসেদ</span> ইসলাম</div>
                            <div class="dline">Rased Islam</div>
                            <div class="dline">12-04-1998</div>
                          </div>
                        </div>

                        <div class="rd-popup-foot">
                          <span class="rd-popup-note">সঠিকটি বাছুন</span>
                          <button type="button" class="rd-fill-btn" tabindex="-1">ফিল করুন →</button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="rd-ripple" aria-hidden="true"></div>
                <svg class="rd-cursor" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="M5 3l14 9-6.2 1.4L9.4 20 5 3z" fill="#0f172a" stroke="#ffffff" stroke-width="1.8" stroke-linejoin="round"/>
                </svg>
                <div class="rd-stage-prog" aria-hidden="true"><i></i></div>
              </div>

              <div class="rd-frame-nav" role="group" aria-label="ফ্রেম">
                <button type="button" class="rd-fnav-btn active">১. স্ক্যান</button>
                <button type="button" class="rd-fnav-btn">২. খসড়া</button>
                <button type="button" class="rd-fnav-btn">৩. অমিল</button>
                <button type="button" class="rd-fnav-btn">৪. ফিল</button>
                <button type="button" class="rd-fnav-btn">৫. সম্পন্ন</button>
              </div>
            </div>
          </div>
        </section>

        <!-- Stats Row -->
        <section id="stats" class="rd-stats" aria-label="Repdoc এক নজরে">
          <div class="rd-glass rd-glass--hover rd-stat">
            <span class="rd-sq"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
            <div><b>২০৩</b><span>সক্রিয় ব্যবহারকারী</span></div>
          </div>
          <div class="rd-glass rd-glass--hover rd-stat">
            <span class="rd-sq rd-sq--2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/></svg></span>
            <div><b>৭০টি</b><span>পাবলিক আবেদন সেবা</span></div>
          </div>
          <div class="rd-glass rd-glass--hover rd-stat">
            <span class="rd-sq rd-sq--3"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="2" y="4" width="13" height="10" rx="2"/><rect x="16" y="7" width="6" height="13" rx="1.5"/></svg></span>
            <div><b>৪টি</b><span>সমন্বিত মাধ্যম</span></div>
          </div>
          <div class="rd-glass rd-glass--hover rd-stat">
            <span class="rd-sq rd-sq--4"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
            <div><b>২৪ ঘণ্টা</b><span>ড্রাফট অটো-ডিলিট</span></div>
          </div>
        </section>

        <!-- Live Search Bar -->
        <section class="rd-glass rd-pad" style="padding:18px 20px;">
          <form class="rd-search-box" role="search" onsubmit="return false;" style="max-width:100%;">
            <input id="searchInput" type="search" class="rd-input" placeholder="টুল, টেমপ্লেট বা সনদ গাইড খুঁজুন…" aria-label="টুল বা টেমপ্লেট খুঁজুন">
            <button type="button" class="rd-btn rd-btn--primary" id="searchGoBtn">খুঁজুন</button>
            <div id="meiliResults" class="rd-search-results" role="listbox" aria-live="polite"></div>
          </form>
        </section>

        <!-- 5-Step Workflow -->
        <section id="workflow">
          <div class="rd-sec-head">
            <div>
              <div class="rd-sec-kicker">কর্মপ্রবাহ</div>
              <h2 class="rd-sec-title">৫টি ধাপে নির্ভুল ফর্ম প্রস্তুত</h2>
            </div>
          </div>
          <div class="rd-grid-5">
            <article class="rd-glass rd-glass--hover rd-pad" style="padding:18px;">
              <span class="rd-sq" style="width:36px;height:36px;min-width:36px;border-radius:11px;font-weight:800;margin-bottom:10px;">১</span>
              <h3 style="font-size:15px;margin-bottom:4px;">ডকুমেন্ট</h3>
              <p style="font-size:13px;color:var(--rd-muted);">আপলোড বা সরাসরি তথ্য প্রদান।</p>
            </article>
            <article class="rd-glass rd-glass--hover rd-pad" style="padding:18px;">
              <span class="rd-sq rd-sq--2" style="width:36px;height:36px;min-width:36px;border-radius:11px;font-weight:800;margin-bottom:10px;">২</span>
              <h3 style="font-size:15px;margin-bottom:4px;">AI বিশ্লেষণ</h3>
              <p style="font-size:13px;color:var(--rd-muted);">তথ্য আহরণ ও বানান সামঞ্জস্য।</p>
            </article>
            <article class="rd-glass rd-glass--hover rd-pad" style="padding:18px;">
              <span class="rd-sq rd-sq--3" style="width:36px;height:36px;min-width:36px;border-radius:11px;font-weight:800;margin-bottom:10px;">৩</span>
              <h3 style="font-size:15px;margin-bottom:4px;">ফর্ম পূরণ</h3>
              <p style="font-size:13px;color:var(--rd-muted);">এজেন্টিক অটোমেশনে ফিল।</p>
            </article>
            <article class="rd-glass rd-glass--hover rd-pad" style="padding:18px;">
              <span class="rd-sq rd-sq--4" style="width:36px;height:36px;min-width:36px;border-radius:11px;font-weight:800;margin-bottom:10px;">৪</span>
              <h3 style="font-size:15px;margin-bottom:4px;">পর্যালোচনা</h3>
              <p style="font-size:13px;color:var(--rd-muted);">জমার আগে আপনার নিশ্চিতকরণ।</p>
            </article>
            <article class="rd-glass rd-glass--hover rd-pad" style="padding:18px;">
              <span class="rd-sq rd-sq--wa" style="width:36px;height:36px;min-width:36px;border-radius:11px;font-weight:800;margin-bottom:10px;">৫</span>
              <h3 style="font-size:15px;margin-bottom:4px;">অফিসিয়াল জমা</h3>
              <p style="font-size:13px;color:var(--rd-muted);">সংশ্লিষ্ট পোর্টালে চূড়ান্ত জমা।</p>
            </article>
          </div>
        </section>

        <!-- 4 Platforms Ecosystem -->
        <section id="ecosystem">
          <div class="rd-sec-head">
            <div>
              <div class="rd-sec-kicker">এক সাবস্ক্রিপশনে ৪টি মাধ্যম</div>
              <h2 class="rd-sec-title">সব ডিভাইসে একই কর্মপরিবেশ</h2>
            </div>
          </div>
          <div class="rd-glass" style="padding:10px;margin-bottom:14px;">
            <img src="/src/assets/v4/images/ecosystem-ai.jpg" alt="ওয়েব অ্যাপ, ব্রাউজার এক্সটেনশন, Android অ্যাপ ও AI অ্যাসিস্ট্যান্ট" width="1200" height="675" loading="lazy" style="width:100%;max-height:300px;object-fit:cover;border-radius:16px;">
          </div>
          <div class="rd-grid-4">
            <article class="rd-glass rd-glass--hover rd-pad" style="padding:20px;">
              <span class="rd-sq" style="margin-bottom:12px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M8 20h8M12 18v2"/></svg></span>
              <h3 style="font-size:15.5px;margin-bottom:4px;">ওয়েব অ্যাপ</h3>
              <p style="font-size:13px;color:var(--rd-muted);">ড্যাশবোর্ড, ড্রাফট ও টেমপ্লেট লাইব্রেরি।</p>
            </article>
            <article class="rd-glass rd-glass--hover rd-pad" style="padding:20px;">
              <span class="rd-sq rd-sq--2" style="margin-bottom:12px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 6h16M4 12h16M4 18h10"/><circle cx="18" cy="18" r="2.5"/></svg></span>
              <h3 style="font-size:15.5px;margin-bottom:4px;">ব্রাউজার এক্সটেনশন</h3>
              <p style="font-size:13px;color:var(--rd-muted);">পেজের ভেতরেই ফিল ও PDF।</p>
            </article>
            <article class="rd-glass rd-glass--hover rd-pad" style="padding:20px;">
              <span class="rd-sq rd-sq--3" style="margin-bottom:12px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M10 18h4"/></svg></span>
              <h3 style="font-size:15.5px;margin-bottom:4px;">Android অ্যাপ</h3>
              <p style="font-size:13px;color:var(--rd-muted);">স্ক্যান, ড্রাফট ও QR লগইন।</p>
            </article>
            <article class="rd-glass rd-glass--hover rd-pad" style="padding:20px;">
              <span class="rd-sq rd-sq--4" style="margin-bottom:12px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/></svg></span>
              <h3 style="font-size:15.5px;margin-bottom:4px;">AI অ্যাসিস্ট্যান্ট</h3>
              <p style="font-size:13px;color:var(--rd-muted);">অমিল সতর্কতা ও বাংলা-ইংরেজি সমন্বয়।</p>
            </article>
          </div>
        </section>

        <!-- 70 Services Directory Tabs -->
        <section id="services" class="rd-glass rd-pad">
          <div class="rd-sec-head" style="margin-top:0;">
            <div>
              <div class="rd-sec-kicker">মোট ৭০টি পাবলিক সেবা</div>
              <h2 class="rd-sec-title">৫টি বিভাগে যাচাইকৃত তালিকা</h2>
            </div>
            <span class="rd-chip rd-chip--blue">যাচাই: ৩০ ডিসেম্বর ২০২৬</span>
          </div>
          <div class="rd-tabs" role="tablist" style="margin-top:14px;">
            <button type="button" class="rd-tab active" data-cat="citizen">নাগরিক (২৫)</button>
            <button type="button" class="rd-tab" data-cat="edu">শিক্ষা (১৬)</button>
            <button type="button" class="rd-tab" data-cat="govt">সরকারি চাকরি (১৬)</button>
            <button type="button" class="rd-tab" data-cat="pvt">বেসরকারি (৪)</button>
            <button type="button" class="rd-tab" data-cat="other">অন্যান্য (৯)</button>
          </div>
          <div id="serviceGrid" class="rd-grid-3"></div>
        </section>

        <!-- Free Tools & Existing Repdoc Routes -->
        <section id="tools">
          <div class="rd-sec-head">
            <div>
              <div class="rd-sec-kicker">টেমপ্লেট ও ফ্রি টুলস</div>
              <h2 class="rd-sec-title">সরাসরি ব্যবহারযোগ্য লাইব্রেরি</h2>
            </div>
          </div>
          <div class="rd-grid-3">
            <a class="rd-glass rd-glass--hover rd-pad" href="/showcase/" style="padding:18px;">
              <h3 style="font-size:15px;margin-bottom:4px;">টেমপ্লেট শোকেস →</h3>
              <p style="font-size:13px;color:var(--rd-muted);"><?= e($__tplStat) ?> Word, Excel, PDF ও PSD ফরম।</p>
            </a>
            <a class="rd-glass rd-glass--hover rd-pad" href="/pdf-tools/" style="padding:18px;">
              <h3 style="font-size:15px;margin-bottom:4px;">Pdf Tools (১৫টি) →</h3>
              <p style="font-size:13px;color:var(--rd-muted);">মার্জ, স্প্লিট, কমপ্রেস — লগইন ছাড়াই।</p>
            </a>
            <a class="rd-glass rd-glass--hover rd-pad" href="/temp-mail/" style="padding:18px;">
              <h3 style="font-size:15px;margin-bottom:4px;">Temp Mail →</h3>
              <p style="font-size:13px;color:var(--rd-muted);">লাইভ অস্থায়ী ইমেইল ইনবক্স।</p>
            </a>
            <a class="rd-glass rd-glass--hover rd-pad" href="/officefiles/" style="padding:18px;">
              <h3 style="font-size:15px;margin-bottom:4px;">Word / Excel ফাইল →</h3>
              <p style="font-size:13px;color:var(--rd-muted);">Unicode ও Bijoy অফিস ফরম্যাট।</p>
            </a>
            <a class="rd-glass rd-glass--hover rd-pad" href="/offlinefiles/" style="padding:18px;">
              <h3 style="font-size:15px;margin-bottom:4px;">PSD / Ai / PLP →</h3>
              <p style="font-size:13px;color:var(--rd-muted);">এডিটেবল গ্রাফিক্স টেমপ্লেট।</p>
            </a>
            <a class="rd-glass rd-glass--hover rd-pad" href="/sonod/" style="padding:18px;">
              <h3 style="font-size:15px;margin-bottom:4px;">সনদ গাইড ও যাচাই →</h3>
              <p style="font-size:13px;color:var(--rd-muted);">ধাপে ধাপে বাংলা নির্দেশনা।</p>
            </a>
          </div>
        </section>

        <!-- Pricing -->
        <section id="pricing">
          <div class="rd-sec-head">
            <div>
              <div class="rd-sec-kicker">মূল্য কাঠামো</div>
              <h2 class="rd-sec-title">সব টুল একই সাবস্ক্রিপশনে</h2>
            </div>
          </div>
          <div class="rd-grid-3">
            <article class="rd-glass rd-glass--hover rd-pad rd-plan">
              <div><h3 style="font-size:1.1rem;">মাসিক</h3><p style="font-size:13px;color:var(--rd-muted);">নতুন ব্যবহারকারীর জন্য</p></div>
              <div class="rd-plan__price">৳৪৯৯ <small>/ ১ মাস</small></div>
              <ul class="rd-list">
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>৪টি মাধ্যম ও AI অ্যাসিস্ট্যান্ট</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>টেমপ্লেট ও গ্রাফিক্স লাইব্রেরি</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>২৪/৭ বাংলা সহায়তা</li>
              </ul>
              <a href="/public/subscribe/" class="rd-btn rd-btn--glass rd-btn--block" style="margin-top:auto;">সাবস্ক্রাইব করুন</a>
            </article>
            <article class="rd-glass rd-glass--hover rd-pad rd-plan rd-plan--hot">
              <div>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                  <h3 style="font-size:1.1rem;">ছয় মাস</h3>
                  <span class="rd-chip rd-chip--blue">জনপ্রিয়</span>
                </div>
                <p style="font-size:13px;color:var(--rd-muted);">নিয়মিত ব্যবহারকারীর জন্য</p>
              </div>
              <div class="rd-plan__price">৳৮৯৯ <small>/ ৬ মাস</small></div>
              <ul class="rd-list">
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>সব ৪টি মাধ্যম ও লাইব্রেরি</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>নতুন টুল অতিরিক্ত চার্জ ছাড়া</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>২৪ ঘণ্টায় ড্রাফট ডিলিট</li>
              </ul>
              <a href="/public/subscribe/" class="rd-btn rd-btn--primary rd-btn--block" style="margin-top:auto;">ছয় মাসের প্ল্যান নিন</a>
            </article>
            <article class="rd-glass rd-glass--hover rd-pad rd-plan">
              <div><h3 style="font-size:1.1rem;">বার্ষিক</h3><p style="font-size:13px;color:var(--rd-muted);">সর্বাধিক সাশ্রয়ী</p></div>
              <div class="rd-plan__price">৳১২৯৯ <small>/ ১ বছর</small></div>
              <ul class="rd-list">
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>সর্বনিম্ন মাসিক গড় ব্যয়</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>সব আপডেট অন্তর্ভুক্ত</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>AI ব্যবহারে নির্দেশনা</li>
              </ul>
              <a href="/public/subscribe/" class="rd-btn rd-btn--glass rd-btn--block" style="margin-top:auto;">বার্ষিক প্ল্যান নিন</a>
            </article>
          </div>
        </section>

        <!-- Transparency & Privacy -->
        <section id="transparency" class="rd-grid-2">
          <div class="rd-glass rd-pad">
            <h3 style="color:var(--rd-success);margin-bottom:12px;">Repdoc যা প্রদান করে</h3>
            <ul class="rd-list">
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>AI বিশ্লেষণ ও এজেন্টিক ফর্ম পূরণ</li>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>২৪ ঘণ্টা পর ড্রাফট অটো-ডিলিট</li>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M20 6L9 17l-5-5"/></svg>তথ্য বিক্রি বা বিপণনে ব্যবহার হয় না</li>
            </ul>
          </div>
          <div class="rd-glass rd-pad">
            <h3 style="color:var(--rd-danger);margin-bottom:12px;">Repdoc যা প্রদান করে না</h3>
            <ul class="rd-list rd-list--x">
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M18 6L6 18M6 6l12 12"/></svg>সরকারি পোর্টাল নয়</li>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M18 6L6 18M6 6l12 12"/></svg>অননুমোদিত প্রবেশাধিকার দেয় না</li>
              <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M18 6L6 18M6 6l12 12"/></svg>কখনো PIN বা OTP চায় না</li>
            </ul>
          </div>
        </section>

        <?php if ($__blogLatest): ?>
        <section id="blog">
          <div class="rd-sec-head">
            <div>
              <div class="rd-sec-kicker">ব্লগ থেকে</div>
              <h2 class="rd-sec-title">সর্বশেষ গাইড ও আপডেট</h2>
            </div>
            <a href="/blogs/" class="rd-btn rd-btn--glass rd-btn--sm">সব পোস্ট →</a>
          </div>
          <div class="rd-grid-3">
            <?php foreach ($__blogLatest as $__bp): ?>
              <?php $__cov = (string) $__bp['cover_image']; ?>
              <a class="rd-glass rd-glass--hover rd-blog-card" href="/blogs/<?= e((string) $__bp['slug']) ?>/">
                <img src="/<?= e($__cov) ?>" alt="<?= e((string) $__bp['cover_alt']) ?>" width="1280" height="720" loading="lazy">
                <div class="rd-blog-card__body">
                  <small><?= e((string) ($__bp['cat_name'] ?? 'ব্লগ')) ?></small>
                  <b><?= e((string) $__bp['title']) ?></b>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>

        <!-- FAQ -->
        <section id="faq">
          <div class="rd-sec-head">
            <div>
              <div class="rd-sec-kicker">সাধারণ জিজ্ঞাসা</div>
              <h2 class="rd-sec-title">প্রয়োজনীয় উত্তর</h2>
            </div>
          </div>
          <div class="rd-faq">
            <?php foreach ($__homeFaq as $__qa): ?>
            <details>
              <summary><?= e($__qa[0]) ?></summary>
              <p><?= e($__qa[1]) ?></p>
            </details>
            <?php endforeach; ?>
          </div>
        </section>

        <?php if (!$__isAndroidApp): ?>
        <!-- Android App Banner -->
        <section class="rd-cta-banner" id="app-download">
          <div style="display:flex;align-items:center;gap:14px;">
            <img src="/app/icon.png" alt="Repdoc অ্যাপ" width="52" height="52" loading="lazy" style="border-radius:15px;box-shadow:var(--rd-elev-1);">
            <div>
              <h2 style="font-size:1.15rem;">Repdoc Android অ্যাপ</h2>
              <p style="font-size:13px;color:var(--rd-body);">ক্যামেরা স্ক্যান ও QR লগইন · মাত্র ২.৮ MB</p>
            </div>
          </div>
          <div style="display:flex;flex-wrap:wrap;gap:10px;">
            <a href="/app/repdoc.apk" download="Repdoc.apk" class="rd-btn rd-btn--primary">APK ডাউনলোড</a>
            <a href="/app/" class="rd-btn rd-btn--glass">বিস্তারিত</a>
          </div>
        </section>
        <?php endif; ?>

        <!-- Support CTA Banner -->
        <section class="rd-cta-banner">
          <div style="display:flex;align-items:center;gap:14px;">
            <span class="rd-sq rd-sq--wa" style="width:46px;height:46px;min-width:46px;border-radius:14px;">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            </span>
            <div>
              <h2 style="font-size:1.15rem;">২৪/৭ বাংলা সহায়তা</h2>
              <p style="font-size:13px;color:var(--rd-body);">WhatsApp <b class="rd-mono">01336710020</b> · <b class="rd-mono">support@repdoc.xyz</b></p>
            </div>
          </div>
          <div style="display:flex;flex-wrap:wrap;gap:10px;">
            <a href="/Entrepreneur/apply/" class="rd-btn rd-btn--primary">অপারেটর আবেদন</a>
            <a href="https://wa.me/8801336710020" target="_blank" rel="noopener" class="rd-btn rd-btn--wa">WhatsApp</a>
          </div>
        </section>

        <!-- Glass Footer -->
        <footer class="rd-glass rd-footer" id="contact">
          <div class="rd-footer-grid">
            <div>
              <div class="rd-brand-mini" style="margin-bottom:8px;">
                <img src="/public/icon-192.webp" alt="Repdoc লোগো" width="30" height="30">
                <span>Repdoc v4.0</span>
              </div>
              <p>প্রতিষ্ঠাতা: <a href="https://udcemon.me/" target="_blank" rel="author noopener" style="color:var(--rd-primary-dark);font-weight:600;">মোঃ আব্দুল্লাহ আল ইমন</a> · প্রতিষ্ঠিত ২৩ জানুয়ারি ২০২৪।<br>বগুড়া, বাংলাদেশ।</p>
            </div>
            <div>
              <h4>গুরুত্বপূর্ণ লিংক</h4>
              <ul>
                <li><a href="/showcase/">টেমপ্লেট শোকেস</a></li>
                <li><a href="/blogs/">ব্লগ গাইড</a></li>
                <li><a href="/privacy/">গোপনীয়তা নীতি</a></li>
                <li><a href="/terms/">সেবার শর্তাবলি</a></li>
                <li><a href="/refund/">ফেরত নীতি</a></li>
              </ul>
            </div>
            <div>
              <h4>যোগাযোগ ও অ্যাকাউন্ট</h4>
              <ul>
                <li><a href="/public/login/">লগইন</a> · <a href="/Entrepreneur/apply/">আবেদন</a></li>
                <li><a href="https://wa.me/8801336710020" rel="noopener">WhatsApp: <span class="rd-mono">01336710020</span></a></li>
                <li><span class="rd-mono">support@repdoc.xyz</span></li>
                <li><a href="/about/">আমাদের সম্পর্কে</a></li>
              </ul>
            </div>
          </div>
        </footer>
      </main>
    </div>
  </div>

  <!-- Floating Bottom Glass Dock -->
  <nav class="rd-bottomnav" aria-label="কুইক নেভিগেশন ডক">
    <a href="/" class="active" aria-current="page">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
      <span>হোম</span>
    </a>
    <a href="<?= e($__homeAccountUrl) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
      <span><?= e($__homeAccountLabel) ?></span>
    </a>
    <a href="/Entrepreneur/apply/">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
      <span>আবেদন</span>
    </a>
    <a href="/public/forgot/">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="7.5" cy="15.5" r="4.5"/><path d="M11 12l9-9M17 6l3 3"/></svg>
      <span>রিসেট</span>
    </a>
    <a href="https://wa.me/8801336710020" target="_blank" rel="noopener">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
      <span>সহায়তা</span>
    </a>
  </nav>

  <script>
    const services = {
      citizen: [
        ['BDRIS (জন্ম ও মৃত্যু)', 'bdris.gov.bd'],
        ['NIDW (জাতীয় পরিচয়পত্র)', 'services.nidw.gov.bd'],
        ['ই-পাসপোর্ট আবেদন', 'epassport.gov.bd'],
        ['পুলিশ ক্লিয়ারেন্স (PCC)', 'pcc.police.gov.bd'],
        ['BMET/OEP বিদেশগামী', 'employee.oep.gov.bd'],
        ['ভূমি সেবা ও নামজারি', 'land.gov.bd'],
        ['LD Tax ভূমি কর', 'ldtax.gov.bd'],
        ['BRTA ড্রাইভিং/যানবাহন', 'bsp.brta.gov.bd'],
        ['e-TIN / e-Return', 'etaxnbr.gov.bd'],
        ['VWB আবেদন', 'dwavwb.gov.bd'],
        ['ডিজিটাল প্রত্যয়ন', 'prottoyon.gov.bd'],
        ['DSS সামাজিক ভাতা', 'dss.bhata.gov.bd']
      ],
      edu: [
        ['একাদশ শ্রেণি ভর্তি', 'xiclassadmission.gov.bd'],
        ['GST গুচ্ছ ভর্তি', 'gstadmission.ac.bd'],
        ['কৃষি গুচ্ছ ভর্তি', 'acas.edu.bd'],
        ['ঢাবি ভর্তি', 'admission.eis.du.ac.bd'],
        ['মেডিকেল ভর্তি (DGHS)', 'dghs.teletalk.com.bd'],
        ['স্কুল ভর্তি (GSA)', 'gsa.teletalk.com.bd'],
        ['পলিটেকনিক ভর্তি', 'btebadmission.gov.bd'],
        ['বোর্ড ফলাফল ও ই-টিসি', 'educationboardresults.gov.bd'],
        ['PMEAT উপবৃত্তি', 'eservice.pmeat.gov.bd']
      ],
      govt: [
        ['AllJobs Teletalk', 'alljobs.teletalk.com.bd'],
        ['BPSC (BCS/নন-ক্যাডার)', 'bpsc.teletalk.com.bd'],
        ['বাংলাদেশ ব্যাংক', 'erecruitment.bb.org.bd'],
        ['প্রাথমিক শিক্ষক (DPE)', 'dpe.teletalk.com.bd'],
        ['NTRCA নিবন্ধন', 'ngi.teletalk.com.bd'],
        ['পুলিশ নিয়োগ', 'police.teletalk.com.bd'],
        ['সেনাবাহিনী / সৈনিক', 'sainik.teletalk.com.bd'],
        ['নৌ ও বিমান বাহিনী', 'joinnavy / airforce'],
        ['BGB নিয়োগ', 'bgb.teletalk.com.bd']
      ],
      pvt: [
        ['Bdjobs আবেদন', 'bdjobs.com'],
        ['Bikroy Jobs', 'bikroy.com'],
        ['Shomvob', 'যাচাইকৃত তালিকা'],
        ['LinkedIn Jobs', 'যাচাইকৃত তালিকা']
      ],
      other: [
        ['বিমান বাংলাদেশ টিকিট', 'biman-airlines.com'],
        ['রেলওয়ে ই-টিকিট', 'eticket.railway.gov.bd'],
        ['e-Trade License', 'etradelicense.gov.bd'],
        ['DBID বিজনেস আইডি', 'dbid.gov.bd'],
        ['ডাক বিভাগ ট্র্যাকিং', 'bdpost.gov.bd'],
        ['ভিসা ও ব্যাংক ফর্ম', 'একক পোর্টাল নয়']
      ]
    };
    const grid = document.getElementById('serviceGrid');
    const render = cat => grid.innerHTML = services[cat].map(([n, h]) =>
      `<div class="rd-svc-pill"><span>${n}</span><small>${h}</small></div>`
    ).join('');
    document.querySelectorAll('.rd-tab').forEach(btn => btn.addEventListener('click', () => {
      document.querySelectorAll('.rd-tab').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      render(btn.dataset.cat);
    }));
    render('citizen');

    // Live site search (existing /search/api.php contract preserved)
    (function () {
      var inp = document.getElementById('searchInput'), box = document.getElementById('meiliResults'), t;
      if (!inp || !box) return;
      function run() {
        var q = inp.value.trim();
        if (q.length < 2) { box.style.display = 'none'; return; }
        fetch('/search/api.php?q=' + encodeURIComponent(q))
          .then(function (r) { return r.json(); })
          .then(function (d) {
            if (!d.hits || !d.hits.length) {
              box.innerHTML = '<div style="padding:12px 14px;color:#52637a;font-size:13px">কিছু পাওয়া যায়নি</div>';
              box.style.display = 'block';
              return;
            }
            box.innerHTML = d.hits.map(function (h) {
              var title = String(h.title || '').replace(/</g, '&lt;');
              var desc = String((h.category || '') + ' ' + (h.description || '')).slice(0, 90).replace(/</g, '&lt;');
              return '<a href="' + h.url + '"><b>' + title + '</b><span>' + desc + '</span></a>';
            }).join('');
            box.style.display = 'block';
          }).catch(function () { box.style.display = 'none'; });
      }
      inp.addEventListener('input', function () { clearTimeout(t); t = setTimeout(run, 250); });
      document.getElementById('searchGoBtn')?.addEventListener('click', run);
      document.addEventListener('click', function (e) { if (!box.contains(e.target) && e.target !== inp) box.style.display = 'none'; });
    })();
  </script>
  <script src="/src/assets/v4/js/gsap.min.js?v=42"></script>
  <script src="/src/assets/v4/js/hero-stage.js?v=45"></script>
  <script src="/src/assets/v4/js/ui-polish.js?v=42" defer></script>
  <script src="/src/assets/v4/js/i18n-v4.js?v=44" defer></script>
</body>
</html>
