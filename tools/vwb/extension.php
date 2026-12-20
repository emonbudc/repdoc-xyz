<?php
/**
 * VWB এক্সটেনশন — Repdoc VWB সহায়ক (Chrome Extension, MV3) ডাউনলোড পাতা.
 *
 * Admin-only + admin-granted (lib/guard.php). সংরক্ষিত খসড়া থেকে সরকারি
 * ফরমে তথ্য বসিয়ে দেওয়া এক্সটেনশনের ZIP ডাউনলোড + ইনস্টল নির্দেশনা।
 * সংস্করণ manifest.json (tools/vwb/extension/manifest.json) থেকে নেওয়া: 1.0.1।
 */
declare(strict_types=1);
require_once __DIR__ . '/lib/guard.php';

$extVersion = '1.0.1';
// UX-111: লগইন করা ব্যবহারকারীর আসল নাম + ভূমিকা (হার্ডকোড করা "Admin" নয়)।
$vwbUser = function_exists('current_user') ? current_user() : null;
$vwbUserName = trim((string) ($vwbUser['fullname'] ?? ''));
if ($vwbUserName === '') {
    $vwbUserName = trim((string) ($vwbUser['email'] ?? ''));
}
if ($vwbUserName === '') {
    $vwbUserName = 'অপারেটর';
}
$vwbUserRoleLabel = (function_exists('is_admin') && is_admin()) ? 'অ্যাডমিন' : 'অপারেটর';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0b57d0">
<title>এক্সটেনশন — Repdoc VWB সহায়ক — Repdoc</title>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
<link rel="stylesheet" href="assets/vwb-shell.css?v=10">
<script>try{if(localStorage.getItem('vwb-rail')==='1')document.documentElement.classList.add('bt-rail');}catch(e){}</script>
<style>
:root{--blue:#0b57d0;--blue-dark:#093b9c;--blue-deep:#061c54;--blue-soft:#eef4ff;--ink:#12233f;--muted:#66758c;--line:#dfe7f2;--surface:#fff;--page:#f4f7fc;--green:#15803d;--orange:#d38212;--red:#b91c1c;--radius:16px;--shadow:0 12px 32px -24px rgba(16,48,110,.35);--font-bn:'Anek Bangla','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif;--font-en:'Inter',system-ui,-apple-system,'Segoe UI',sans-serif}
*{box-sizing:border-box}
body{margin:0;background:var(--page);color:var(--ink);font-family:var(--font-bn);font-size:15px;line-height:1.6;-webkit-font-smoothing:antialiased}
.material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 500,'GRAD' 0,'opsz' 24;vertical-align:-5px;font-size:21px}
.wrap{max-width:860px;margin:0 auto;padding:0 16px}
.eyebrow{display:inline-flex;align-items:center;gap:8px;color:var(--blue);font-weight:700;font-size:13.5px;letter-spacing:.2px;margin:22px 0 6px}
.ver-badge{display:inline-flex;align-items:center;border-radius:999px;padding:3px 11px;font-size:12.5px;font-weight:700;white-space:nowrap;background:var(--blue-soft);color:var(--blue-dark);border:1px solid #d5e2f6}
.card{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);padding:22px;margin:18px 0}
.card h2{margin:0 0 8px;font-size:22px;line-height:1.35;color:var(--blue-deep)}
.card h3{margin:0 0 10px;font-size:17px;color:var(--blue-deep)}
.card h3 .material-symbols-outlined{color:var(--blue)}
.lede{margin:0 0 18px;font-size:15px;max-width:640px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:999px;min-height:44px;padding:11px 22px;font-family:inherit;font-size:15px;font-weight:700;cursor:pointer;text-decoration:none}
.btn-primary{background:linear-gradient(180deg,#1a73e8,#0b57d0);color:#fff;box-shadow:0 10px 20px -14px rgba(11,87,208,.9)}
.btn-ghost{background:#fff;border:1px solid #d5e2f6;color:var(--blue);padding:9px 16px;font-size:14px;min-height:44px}
.btn-download{width:100%;padding:13px 22px;font-size:16px}
.check{list-style:none;margin:0;padding:0}
.check li{display:flex;gap:10px;align-items:flex-start;padding:7px 0;font-size:14.5px}
.check li .material-symbols-outlined{color:var(--green);flex:0 0 auto}
.steps{margin:0;padding-left:22px;font-size:14.5px}
.steps li{padding:6px 0}
.steps code{font-family:var(--font-en);background:var(--blue-soft);border:1px solid #d5e2f6;border-radius:6px;padding:1px 7px;font-size:13.5px}
.privacy-note{display:flex;gap:10px;align-items:flex-start;background:var(--blue-soft);border:1px solid #d5e2f6;border-radius:10px;padding:12px 14px;margin:18px 0 0;font-size:14px}
.privacy-note .material-symbols-outlined{color:var(--blue);flex:0 0 auto}
.hint{color:var(--muted);font-size:13.5px;text-align:center;margin:14px 0 0}
.dl-secondary{display:block;text-align:center;margin:14px 0 0;font-size:14.5px}
.dl-secondary a{color:var(--blue);font-weight:700}
@media(max-width:720px){
  .card{padding:18px 16px}
  .btn-download{font-size:15px}
}
</style>
</head>
<body>
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>
<aside class="bt-sidebar" id="btSidebar" aria-label="VWB প্যানেল">
  <div class="bt-brand-row">
    <a class="bt-brand" href="/" aria-label="Repdoc — হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="30">
      <span class="bt-brand-tag"><?php echo htmlspecialchars($vwbUserRoleLabel, ENT_QUOTES, 'UTF-8'); ?></span>
    </a>
    <button type="button" class="bt-icon-btn bt-collapse" id="btCollapse" aria-label="সাইডবার ছোট করুন" title="সাইডবার ছোট করুন">
      <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
    </button>
  </div>
  <nav class="bt-nav" aria-label="VWB মেনু">
    <p class="bt-side-label">ভিডব্লিউবি</p>
      <a class="bt-link" href="index.php"><span class="material-symbols-outlined" aria-hidden="true">description</span><span class="bt-link-label">আবেদনের ফরম</span></a>
      <a class="bt-link" href="list.php"><span class="material-symbols-outlined" aria-hidden="true">list_alt</span><span class="bt-link-label">আবেদনের তালিকা</span></a>
      <a class="bt-link is-active" href="extension.php" aria-current="page"><span class="material-symbols-outlined" aria-hidden="true">extension</span><span class="bt-link-label">এক্সটেনশন</span></a>
  </nav>
  <div class="bt-side-user">
    <span class="bt-avatar" aria-hidden="true"><span class="material-symbols-outlined">person</span></span>
    <span class="bt-who"><strong><?php echo htmlspecialchars($vwbUserName, ENT_QUOTES, 'UTF-8'); ?></strong><span><?php echo htmlspecialchars($vwbUserRoleLabel, ENT_QUOTES, 'UTF-8'); ?></span></span>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="/public/logout.php" aria-label="লগআউট" title="লগআউট"><span class="material-symbols-outlined" aria-hidden="true">logout</span></a>
    </span>
  </div>
</aside>
<div class="bt-content">
  <header class="bt-topbar">
    <button type="button" class="bt-icon-btn bt-menu-btn" id="btMenuBtn" aria-label="মেনু খুলুন" aria-controls="btSidebar" aria-expanded="false">
      <span class="material-symbols-outlined" aria-hidden="true">menu</span>
    </button>
    <button type="button" class="bt-icon-btn bt-rail-btn" id="btRailBtn" aria-label="সাইডবার দেখান/লুকান" title="সাইডবার দেখান/লুকান" aria-pressed="false">
      <span class="material-symbols-outlined" aria-hidden="true">dock_to_left</span>
    </button>
    <a class="bt-topbar-brand" href="/" aria-label="Repdoc — হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="28">
    </a>
    <p class="bt-topbar-title"><span class="bt-crumb-cur" id="btCrumbCur">এক্সটেনশন</span></p>
    <div class="bt-topbar-right">
      <span class="bt-topbar-user"><span class="bt-avatar" aria-hidden="true"><span class="material-symbols-outlined">person</span></span><span class="bt-who"><strong><?php echo htmlspecialchars($vwbUserName, ENT_QUOTES, 'UTF-8'); ?></strong><span><?php echo htmlspecialchars($vwbUserRoleLabel, ENT_QUOTES, 'UTF-8'); ?></span></span></span>
      <a class="bt-icon-btn" href="/public/logout.php" aria-label="লগআউট" title="লগআউট"><span class="material-symbols-outlined" aria-hidden="true">logout</span></a>
    </div>
  </header>
  <main class="bt-main">
<div class="wrap">
<p class="eyebrow"><span class="material-symbols-outlined" aria-hidden="true">extension</span> এক্সটেনশন <span class="ver-badge">v<?php echo htmlspecialchars($extVersion, ENT_QUOTES, 'UTF-8'); ?></span></p>

<div class="card">
  <h2>Repdoc VWB সহায়ক</h2>
  <p class="lede">সংরক্ষিত খসড়া থেকে সরকারি ফরমে তথ্য বসিয়ে দেয়। dwavwb.gov.bd-র ভেতরে চলে বলে ক্যাপচা কাজ করে; OTP ও ক্যাপচা ছোঁয় না, সরকারি ফরমে জমা বোতাম অপারেটর নিজে চাপেন।</p>
  <a class="btn btn-primary btn-download" href="extension.zip" download="repdoc-vwb-extension-v1.0.1.zip"><span class="material-symbols-outlined" aria-hidden="true">download</span> এক্সটেনশন ডাউনলোড করুন (ZIP, v<?php echo htmlspecialchars($extVersion, ENT_QUOTES, 'UTF-8'); ?>)</a>
  <p class="dl-secondary"><a href="https://github.com/emonbudc/repdoc-xyz/tree/main/tools/vwb/extension" target="_blank" rel="noopener">GitHub ফোল্ডার দেখুন</a></p>
</div>

<div class="card">
  <h3><span class="material-symbols-outlined" aria-hidden="true">checklist</span> যা লাগবে</h3>
  <ul class="check">
    <li><span class="material-symbols-outlined" aria-hidden="true">check_circle</span> Google Chrome ব্রাউজার</li>
    <li><span class="material-symbols-outlined" aria-hidden="true">check_circle</span> Repdoc লগইন (অ্যাডমিন, অথবা অ্যাডমিনের দেওয়া অ্যাক্সেস)</li>
    <li><span class="material-symbols-outlined" aria-hidden="true">check_circle</span> সফল সরাসরি আবেদনে ৳৫ কাটবে — অ্যাডমিনের ক্ষেত্রে ৳০</li>
  </ul>
</div>

<div class="card">
  <h3><span class="material-symbols-outlined" aria-hidden="true">install_desktop</span> ইনস্টল করবেন যেভাবে</h3>
  <ol class="steps">
    <li>ZIP ডাউনলোড করুন</li>
    <li>আনজিপ করুন</li>
    <li><code>chrome://extensions</code> খুলুন</li>
    <li>Developer mode চালু করুন</li>
    <li>Load unpacked চাপুন, আনজিপ করা ফোল্ডারটি বেছে নিন</li>
  </ol>
  <p class="privacy-note"><span class="material-symbols-outlined" aria-hidden="true">shield</span><span>এক্সটেনশন শুধু আপনার খোলা আবেদনটি পড়ে সরকারি ফরম পূরণ করে — OTP, ক্যাপচা বা পাসওয়ার্ড সংরক্ষণ করে না।</span></p>
  <p class="hint">Chrome Web Store সংস্করণ পরে আসবে।</p>
</div>
</div>
  </main>
  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>ভিডব্লিউবি আবেদন</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="/">হোম</a><a href="index.php">ভিডব্লিউবি আবেদন</a><a href="list.php">আবেদনের তালিকা</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: ১২ ডিসেম্বর ২০২৬</span></div></div></footer>
</div>
</div>
<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a class="" href="index.php"><span class="material-symbols-outlined" aria-hidden="true">description</span>ফরম</a>
  <a class="" href="list.php"><span class="material-symbols-outlined" aria-hidden="true">list_alt</span>তালিকা</a>
  <a class="is-active" href="extension.php" aria-current="page"><span class="material-symbols-outlined" aria-hidden="true">extension</span>এক্সটেনশন</a>
</nav>
<script src="assets/vwb-shell.js"></script>
</body>
</html>
