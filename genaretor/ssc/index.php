<?php
declare(strict_types=1);

/**
 * SSC certificate generator (Rajshahi board) — owner-approved 2026-12-26.
 * Official result is fetched via api.php and locked server-side;
 * PDF generation requires an active subscription (admin free).
 */
require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/bdris_drafts.php';
require_login();
repdoc_security_headers();

$repdocUser = current_user();
$sscUid = (int) ($repdocUser['id'] ?? 0);
$sscCanGenerate = is_admin() || user_has_active_subscription($sscUid);
$sscSubscribeUrl = repdoc_url('public/subscribe/');

function gen_h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
$gMe        = current_user();
$gIsAdmin   = is_admin();
$gName      = $gMe ? (trim((string) ($gMe['fullname'] ?? '')) !== '' ? (string) $gMe['fullname'] : (string) ($gMe['email'] ?? '')) : '';
$gPhoto     = $gMe ? repdoc_profile_photo_url((int) ($gMe['id'] ?? 0)) : '';
$gAvatar    = 'https://repdoc.xyz' . ($gPhoto !== '' ? $gPhoto : repdoc_url($gIsAdmin ? 'admin/assets/image/avatar.svg?v=2' : 'src/assets/image/avatar-udc.svg?v=2'));
$gPanelHome = $gIsAdmin ? repdoc_url('admin/index.php') : repdoc_url('Entrepreneur/panel/index.php');
$gProfile   = $gIsAdmin ? repdoc_url('admin/profile.php') : repdoc_url('Entrepreneur/panel/profile.php');
$gRoleTag   = $gIsAdmin ? 'Admin' : 'UDC Panel';
$gLogout    = repdoc_url('public/logout.php');
$gSite      = repdoc_url('');
$gLogo      = repdoc_url('tools/bdris-tools/assets/repdoc/logo.png');
$gTools     = repdoc_url('tools/bdris-tools/');

$gUpdatedTs = max((int) @filemtime(__FILE__), (int) @filemtime(dirname(__DIR__) . '/assets/gen-shell.css'));
if ($gUpdatedTs <= 0) {
    $gUpdatedTs = time();
}
$gUpdatedDt = (new DateTimeImmutable('@' . $gUpdatedTs))->setTimezone(new DateTimeZone('Asia/Dhaka'));
$gBnMonths = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
$gUpdated = strtr(
    $gUpdatedDt->format('j') . ' ' . $gBnMonths[(int) $gUpdatedDt->format('n') - 1] . ' ' . $gUpdatedDt->format('Y'),
    ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']
);
$sscYears = range((int) date('Y'), 1996);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title>SSC সার্টিফিকেট — Repdoc</title>
    <meta name="robots" content="noindex">
    <meta name="description" content="SSC সার্টিফিকেট জেনারেটর — অফিসিয়াল রেজাল্ট থেকে তথ্য এনে PDF তৈরি করুন।">
    <meta name="theme-color" content="#0A2540">
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(repdoc_url('public/icon-192.png')) ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= e(repdoc_url('public/icon-512.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('genaretor/assets/gen-shell.css?v=10')) ?>">
    <script>try { if (localStorage.getItem('bdris-tools-rail') === '1') document.documentElement.classList.add('bt-rail'); } catch (e) {}</script>
    <style>
      .ssc-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
      .ssc-field label{display:block;font-size:13px;font-weight:600;margin:0 0 5px;color:#141a26}
      .ssc-field input,.ssc-field select{width:100%;box-sizing:border-box;padding:9px 11px;border:1px solid #d5dbe7;border-radius:9px;font:inherit;font-size:14px;background:#fff;color:#141a26}
      .ssc-field input[readonly]{background:#f1f4f9;color:#3c465a}
      .ssc-full{grid-column:1/-1}
      .ssc-captcha-row{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
      .ssc-captcha-row img{height:44px;border:1px solid #d5dbe7;border-radius:8px;cursor:pointer;background:#fff}
      .ssc-captcha-row input{flex:1;min-width:140px}
      .ssc-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px;align-items:center}
      .ssc-status{margin-top:12px;font-size:13.5px;display:none;padding:10px 12px;border-radius:9px}
      .ssc-status.ok{display:block;background:#e8f7ee;color:#116b35}
      .ssc-status.err{display:block;background:#fdecec;color:#9c1c1c}
      .ssc-note{font-size:12.5px;color:#5b6579;margin-top:10px;line-height:1.6}
      .ssc-locked{display:none}
      .ssc-locked.show{display:block}
      .ssc-disclaimer{font-size:12.5px;color:#5b6579;margin-top:12px}
      .ssc-sub-note{display:flex;gap:8px;align-items:center;background:#fff6e5;border:1px solid #f0dcb2;color:#7a5a12;padding:10px 12px;border-radius:9px;font-size:13.5px;margin-top:12px;flex-wrap:wrap}
      @media (max-width:640px){.ssc-grid{grid-template-columns:1fr}}
    </style>
</head>
<body class="bt-form bt-ssc">
<a class="nid-skip" href="#sscLookup">ফর্মে যান</a>
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar <?php echo $gIsAdmin ? 'bt-sidebar-admin' : 'bt-sidebar-udc'; ?>" id="btSidebar" aria-label="<?php echo gen_h($gRoleTag); ?> panel">
  <?php if ($gIsAdmin) { ?>
  <div class="bt-brand-row">
    <a class="bt-brand" href="<?php echo gen_h($gPanelHome); ?>" aria-label="Repdoc <?php echo gen_h($gRoleTag); ?> — প্যানেল হোম">
      <img src="<?php echo gen_h($gLogo); ?>" alt="Repdoc" height="30">
      <span class="bt-brand-tag">Admin</span>
    </a>
    <button type="button" class="bt-icon-btn bt-collapse" id="btCollapse" aria-label="সাইডবার ছোট করুন" title="সাইডবার ছোট করুন">
      <span class="mi" aria-hidden="true">chevron_left</span>
    </button>
  </div>

  <div class="bt-nav-search">
    <span class="mi" aria-hidden="true">search</span>
    <input type="search" id="btNavSearch" placeholder="Search menu..." autocomplete="off" aria-label="মেনু খুঁজুন">
    <kbd aria-hidden="true">/</kbd>
  </div>
  <?php } else { ?>
  <a class="bt-brand-udc" href="<?php echo gen_h($gPanelHome); ?>" aria-label="Repdoc UDC Panel — প্যানেল হোম">
    <img src="<?php echo gen_h($gLogo); ?>" alt="Repdoc" height="28">
  </a>
  <p class="bt-side-caption">UDC Panel</p>
  <?php } ?>

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link" href="<?php echo gen_h($gTools . 'index.php'); ?>"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'form.php'); ?>"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'death.php'); ?>"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'correction.php'); ?>"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'saved.php'); ?>"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    <?php echo bd_sidebar_link($gTools); ?>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'merge.php'); ?>"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'find/index.php'); ?>"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    <?php if ($gIsAdmin) { ?><a class="bt-link" href="<?php echo gen_h($gTools . 'find-v2/index.php'); ?>"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ V2</span></a><?php } ?>
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="<?php echo gen_h(repdoc_url('genaretor/birth/')); ?>"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="<?php echo gen_h(repdoc_url('genaretor/birth-v2/')); ?>"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="<?php echo gen_h(repdoc_url('genaretor/death/')); ?>"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="<?php echo gen_h(repdoc_url('genaretor/nid/')); ?>"><span class="mi" aria-hidden="true">portrait</span><span class="bt-link-label">জাতীয় পরিচয়পত্র</span></a>
    <a class="bt-link is-active" href="<?php echo gen_h(repdoc_url('genaretor/ssc/')); ?>" aria-current="page"><span class="mi" aria-hidden="true">school</span><span class="bt-link-label">SSC সার্টিফিকেট</span></a>
    <p class="bt-side-label">টুলস</p>
    <a class="bt-link" href="<?php echo gen_h(repdoc_url('tools/nid/')); ?>"><span class="mi" aria-hidden="true">face</span><span class="bt-link-label">এনআইডি ফেস ভেরিফিকেশন</span></a>
  </nav>

  <div class="bt-side-user">
    <a class="bt-side-profile" href="<?php echo gen_h($gProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
      <img class="bt-avatar" src="<?php echo gen_h($gAvatar); ?>" alt="" aria-hidden="true">
      <span class="bt-who"><strong><?php echo gen_h($gName); ?></strong><span><?php echo gen_h($gRoleTag); ?></span></span>
    </a>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="<?php echo gen_h($gSite); ?>" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="<?php echo gen_h($gLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </span>
  </div>
</aside>

<div class="bt-content">
  <header class="bt-topbar">
    <button type="button" class="bt-icon-btn bt-menu-btn" id="btMenuBtn" aria-label="মেনু খুলুন" aria-controls="btSidebar" aria-expanded="false">
      <span class="mi" aria-hidden="true">menu</span>
    </button>
    <button type="button" class="bt-icon-btn bt-rail-btn" id="btRailBtn" aria-label="সাইডবার দেখান/লুকান" title="সাইডবার দেখান/লুকান" aria-pressed="false">
      <span class="mi" aria-hidden="true">view_sidebar</span>
    </button>
    <a class="bt-topbar-brand" href="<?php echo gen_h($gPanelHome); ?>" aria-label="Repdoc <?php echo gen_h($gRoleTag); ?> — প্যানেল হোম">
      <img src="<?php echo gen_h($gLogo); ?>" alt="Repdoc" height="28">
    </a>
    <p class="bt-topbar-title"><?php if (!$gIsAdmin) { ?>UDC<span class="bt-crumb-sep">/</span><?php } ?><span class="bt-crumb-cur">SSC সার্টিফিকেট</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="<?php echo gen_h($gTools . 'find/index.php'); ?>" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান"><span class="mi" aria-hidden="true">search</span></a>
      <a class="bt-topbar-user" href="<?php echo gen_h($gProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
        <img class="bt-avatar" src="<?php echo gen_h($gAvatar); ?>" alt="" aria-hidden="true">
        <span class="bt-who"><strong><?php echo gen_h($gName); ?></strong></span>
      </a>
      <a class="bt-icon-btn" href="<?php echo gen_h($gLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>

  <main class="bt-main">  <main class="bt-main">
    <div class="bt-marquee-wrap"><?php require dirname(__DIR__, 2) . '/tools/bdris-tools/marquee.php'; ?></div>
    <div class="gen-col">
      <div class="nid-page-head">
        <h1>SSC সার্টিফিকেট</h1>
        <p>রাজশাহী বোর্ড — অফিসিয়াল রেজাল্ট থেকে তথ্য এনে সরাসরি PDF ডাউনলোড করুন।</p>
      </div>

      <form id="sscLookup" novalidate>
        <?= csrf_field() ?>
        <section class="card" aria-labelledby="t-lookup">
          <div class="card-head">
            <span class="card-ic"><span class="mi" aria-hidden="true">search</span></span>
            <h2 id="t-lookup">অফিসিয়াল রেজাল্ট খুঁজুন</h2>
          </div>
          <div class="card-body">
            <div class="ssc-grid">
              <div class="ssc-field">
                <label for="sscBoard">বোর্ড</label>
                <select id="sscBoard" name="board">
                  <option value="rajshahi" selected>রাজশাহী</option>
                </select>
              </div>
              <div class="ssc-field">
                <label for="sscYear">পরীক্ষার বছর</label>
                <select id="sscYear" name="year">
                  <?php foreach ($sscYears as $y) { ?>
                  <option value="<?= $y ?>"<?= $y === 2020 ? ' selected' : '' ?>><?= $y ?></option>
                  <?php } ?>
                </select>
              </div>
              <div class="ssc-field">
                <label for="sscRoll">রোল নম্বর</label>
                <input type="text" id="sscRoll" name="roll" inputmode="numeric" autocomplete="off" required>
              </div>
              <div class="ssc-field">
                <label for="sscReg">রেজিস্ট্রেশন নম্বর</label>
                <input type="text" id="sscReg" name="registration" autocomplete="off" placeholder="যেমন: 1712825969/2018-49" required>
              </div>
              <div class="ssc-field ssc-full">
                <label for="sscCaptcha">ক্যাপচা কোড</label>
                <div class="ssc-captcha-row">
                  <img id="sscCaptchaImg" src="api.php?action=captcha" alt="বোর্ডের ক্যাপচা" title="নতুন ক্যাপচা পেতে ক্লিক করুন">
                  <button type="button" class="btn btn-ghost" id="sscCaptchaRefresh"><span class="mi" aria-hidden="true">refresh</span>নতুন ক্যাপচা</button>
                  <input type="text" id="sscCaptcha" name="captcha" inputmode="numeric" autocomplete="off" placeholder="ছবির কোডটি লিখুন" required>
                </div>
              </div>
            </div>
            <div class="ssc-actions">
              <button type="submit" class="btn btn-main" id="sscFetchBtn"><span class="mi" aria-hidden="true">download</span>রেজাল্ট আনুন</button>
            </div>
            <div class="ssc-status" id="sscStatus" role="status" aria-live="polite"></div>
          </div>
        </section>
      </form>

      <section class="card ssc-locked" id="sscResultCard" aria-labelledby="t-result">
        <div class="card-head">
          <span class="card-ic"><span class="mi" aria-hidden="true">lock</span></span>
          <h2 id="t-result">রেজাল্টের তথ্য (লক করা)</h2>
        </div>
        <div class="card-body">
          <div class="ssc-grid">
            <div class="ssc-field"><label>নাম</label><input type="text" id="fName" readonly></div>
            <div class="ssc-field"><label>GPA</label><input type="text" id="fGpa" readonly></div>
            <div class="ssc-field"><label>পিতার নাম</label><input type="text" id="fFather" readonly></div>
            <div class="ssc-field"><label>মাতার নাম</label><input type="text" id="fMother" readonly></div>
            <div class="ssc-field"><label>স্কুল</label><input type="text" id="fSchool" readonly></div>
            <div class="ssc-field"><label>গ্রুপ</label><input type="text" id="fGroup" readonly></div>
            <div class="ssc-field"><label>রোল</label><input type="text" id="fRoll" readonly></div>
            <div class="ssc-field"><label>রেজিস্ট্রেশন</label><input type="text" id="fReg" readonly></div>
            <div class="ssc-field" id="dobWrap"><label for="fDob">জন্মতারিখ</label><input type="date" id="fDob" readonly></div>
          </div>
          <p class="ssc-note">নাম, GPA, রোলসহ রেজাল্টের তথ্য অফিসিয়াল রেজাল্ট থেকে আসে এবং বদলানো যায় না।</p>
        </div>
      </section>

      <section class="card ssc-locked" id="sscManualCard" aria-labelledby="t-manual">
        <div class="card-head">
          <span class="card-ic"><span class="mi" aria-hidden="true">edit_note</span></span>
          <h2 id="t-manual">হাতে দিতে হবে</h2>
        </div>
        <div class="card-body">
          <div class="ssc-grid">
            <div class="ssc-field">
              <label for="mCenter">কেন্দ্র (Centre)</label>
              <input type="text" id="mCenter" autocomplete="off" placeholder="যেমন: 431- Sonatola A">
            </div>
            <div class="ssc-field">
              <label for="mSerial">সিরিয়াল নম্বর (RB19- এর পরের অংশ)</label>
              <input type="text" id="mSerial" autocomplete="off" placeholder="যেমন: 0146984">
            </div>
            <div class="ssc-field">
              <label for="mRbcc">RBCC সিরিয়াল নম্বর</label>
              <input type="text" id="mRbcc" autocomplete="off" placeholder="যেমন: 200-159030">
            </div>
          </div>

          <?php if (!$sscCanGenerate) { ?>
          <div class="ssc-sub-note">
            <span class="mi" aria-hidden="true">workspace_premium</span>
            <span>সার্টিফিকেট তৈরি করতে সক্রিয় সাবস্ক্রিপশন প্রয়োজন।</span>
            <a class="btn btn-main btn-sm" href="<?= e($sscSubscribeUrl) ?>">সাবস্ক্রিপশন নিন</a>
          </div>
          <?php } ?>

          <div class="ssc-actions">
            <button type="button" class="btn btn-main" id="sscPdfBtn"<?= $sscCanGenerate ? '' : ' disabled' ?>>
              <span class="mi" aria-hidden="true">picture_as_pdf</span>PDF ডাউনলোড
            </button>
          </div>
          <p class="ssc-disclaimer">অনলাইন রেজাল্টের ভিত্তিতে তৈরি প্রতিলিপি; মূল সার্টিফিকেট সংশ্লিষ্ট বোর্ড থেকে সংগ্রহ করুন।</p>
          <div class="ssc-status" id="sscPdfStatus" role="status" aria-live="polite"></div>
        </div>
      </section>
    </div>

    <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="<?php echo gen_h($gLogo); ?>" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>SSC সার্টিফিকেট</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="<?php echo gen_h($gSite); ?>">হোম</a><a href="<?php echo gen_h($gTools . 'index.php'); ?>">BDRIS টুলস</a><a href="<?php echo gen_h($gTools . 'saved.php'); ?>">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: <?php echo gen_h($gUpdated); ?></span></div></div></footer>
  </main>
</div>
</div>
<script>
(function () {
  var csrf = document.querySelector('meta[name="csrf-token"]').content;
  var statusEl = document.getElementById('sscStatus');
  var pdfStatusEl = document.getElementById('sscPdfStatus');
  var captchaImg = document.getElementById('sscCaptchaImg');
  var fetchBtn = document.getElementById('sscFetchBtn');
  var pdfBtn = document.getElementById('sscPdfBtn');
  var resultReady = false;

  function setStatus(el, msg, ok) {
    el.textContent = msg;
    el.className = 'ssc-status ' + (ok ? 'ok' : 'err');
  }
  function refreshCaptcha() {
    captchaImg.src = 'api.php?action=captcha&t=' + Date.now();
    document.getElementById('sscCaptcha').value = '';
  }
  captchaImg.addEventListener('click', refreshCaptcha);
  document.getElementById('sscCaptchaRefresh').addEventListener('click', refreshCaptcha);

  // Sidebar drawer (same behaviour as other generator pages)
  var sidebar = document.getElementById('btSidebar');
  var scrim = document.getElementById('btScrim');
  function setDrawer(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('is-open', open);
    if (scrim) scrim.hidden = !open;
  }
  var menuBtn = document.getElementById('btMenuBtn');
  if (menuBtn) menuBtn.addEventListener('click', function () { setDrawer(true); });
  if (scrim) scrim.addEventListener('click', function () { setDrawer(false); });
  var railBtn = document.getElementById('btRailBtn');
  var collapseBtn = document.getElementById('btCollapse');
  function toggleRail() {
    var on = document.documentElement.classList.toggle('bt-rail');
    try { localStorage.setItem('bdris-tools-rail', on ? '1' : '0'); } catch (e) {}
  }
  if (railBtn) railBtn.addEventListener('click', toggleRail);
  if (collapseBtn) collapseBtn.addEventListener('click', toggleRail);

  document.getElementById('sscLookup').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var fd = new FormData();
    fd.append('csrf_token', csrf);
    fd.append('board', document.getElementById('sscBoard').value);
    fd.append('exam', 'ssc');
    fd.append('year', document.getElementById('sscYear').value);
    fd.append('roll', document.getElementById('sscRoll').value.trim());
    fd.append('registration', document.getElementById('sscReg').value.trim());
    fd.append('captcha', document.getElementById('sscCaptcha').value.trim());
    fetchBtn.disabled = true;
    setStatus(statusEl, 'বোর্ডের সার্ভার থেকে রেজাল্ট আনা হচ্ছে…', true);
    fetch('api.php?action=result', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.csrf_token) csrf = data.csrf_token;
        if (!data.ok) {
          setStatus(statusEl, data.error || 'রেজাল্ট পাওয়া যায়নি।', false);
          refreshCaptcha();
          return;
        }
        var f = data.fields || {};
        document.getElementById('fName').value = f.name || '';
        document.getElementById('fGpa').value = f.gpa || '';
        document.getElementById('fFather').value = f.fathers_name || '';
        document.getElementById('fMother').value = f.mothers_name || '';
        document.getElementById('fSchool').value = f.school || '';
        document.getElementById('fGroup').value = f.group || '';
        document.getElementById('fRoll').value = f.roll || '';
        document.getElementById('fReg').value = f.registration || '';
        var dob = document.getElementById('fDob');
        dob.value = f.dob || '';
        dob.readOnly = !!f.dob;
        resultReady = true;
        document.getElementById('sscResultCard').classList.add('show');
        document.getElementById('sscManualCard').classList.add('show');
        setStatus(statusEl, 'রেজাল্ট পাওয়া গেছে। নিচে কেন্দ্র/সিরিয়াল দিয়ে PDF ডাউনলোড করুন।', true);
        refreshCaptcha();
      })
      .catch(function () {
        setStatus(statusEl, 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।', false);
        refreshCaptcha();
      })
      .finally(function () { fetchBtn.disabled = false; });
  });

  pdfBtn.addEventListener('click', function () {
    if (!resultReady) {
      setStatus(pdfStatusEl, 'আগে রেজাল্ট আনুন।', false);
      return;
    }
    var fd = new FormData();
    fd.append('csrf_token', csrf);
    fd.append('center', document.getElementById('mCenter').value.trim());
    fd.append('serial', document.getElementById('mSerial').value.trim());
    fd.append('rbcc', document.getElementById('mRbcc').value.trim());
    var dob = document.getElementById('fDob');
    if (!dob.readOnly && dob.value) fd.append('dob', dob.value);
    pdfBtn.disabled = true;
    setStatus(pdfStatusEl, 'PDF তৈরি হচ্ছে…', true);
    fetch('api.php?action=pdf', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) {
        var type = r.headers.get('Content-Type') || '';
        if (type.indexOf('application/pdf') !== -1) {
          var disp = r.headers.get('Content-Disposition') || '';
          var m = disp.match(/filename="([^"]+)"/);
          return r.blob().then(function (blob) {
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = m ? m[1] : 'ssc-certificate.pdf';
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000);
            setStatus(pdfStatusEl, 'PDF ডাউনলোড হয়েছে।', true);
          });
        }
        return r.json().then(function (data) {
          if (data.csrf_token) csrf = data.csrf_token;
          setStatus(pdfStatusEl, data.error || 'PDF তৈরি করা যায়নি।', false);
        });
      })
      .catch(function () { setStatus(pdfStatusEl, 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।', false); })
      .finally(function () { pdfBtn.disabled = false; });
  });
})();
</script>
</body>
</html>
