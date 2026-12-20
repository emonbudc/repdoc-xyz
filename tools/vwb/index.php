<?php
/**
 * VWB আবেদন — এক পাতার আবেদন ফরম (Repdoc টুল)
 *
 * Admin-only (TCB টুলের মতো guard)। লাইভ মোড: generateOtp + জমা
 * lib/vwb_api.php প্রক্সি দিয়ে সরকারি সার্ভারে যায় (BDRIS-পদ্ধতিতে:
 * প্রতি ব্যবহারকারীর কুকি-জার + স্টেট ফাইল, Origin/Referer হেডার)।
 * OTP যাচাইয়ের এন্ডপয়েন্ট এখনো জানা যায়নি — verifyOtp স্টাব
 * (lib/vwb_api.php দেখুন); প্রথম লাইভ generateOtp-র ফেরত OTP পাতা
 * সংরক্ষণ করে এন্ডপয়েন্ট শিখে যাচাই চালু করতে হবে।
 * বিস্তারিত: README.md
 */
declare(strict_types=1);
require_once __DIR__ . '/lib/guard.php';
// UX-002: ?draft=<id> থাকলে সংরক্ষিত আবেদনটি সম্পাদনার জন্য খোলা হবে।
$editDraftId = (int) ($_GET['draft'] ?? 0);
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
<title>ভিডব্লিউবি আবেদনপত্র — এক পাতায়</title>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
<link rel="stylesheet" href="assets/vwb-shell.css?v=10">
<script>try{if(localStorage.getItem('vwb-rail')==='1')document.documentElement.classList.add('bt-rail');}catch(e){}</script>
<script>window.CAPTCHA_SITE_KEY="pk_01a2a2132623084172fbfc4a2d7ab266484e7fdcedb5b12bd17d981783bd2227";window.RECAPTCHA_SITE_KEY=window.CAPTCHA_SITE_KEY;window.CAPTCHA_BASE_URL='lib/captcha_relay.php?route=';</script>
<script src="lib/captcha_relay.php?route=/captcha/loader.js&app=vwb" async defer></script>
<style>
:root{--blue:#0b57d0;--blue-dark:#093b9c;--blue-deep:#061c54;--blue-soft:#eef4ff;--ink:#12233f;--muted:#66758c;--line:#dfe7f2;--surface:#fff;--page:#f4f7fc;--green:#15803d;--orange:#d38212;--red:#b91c1c;--radius:16px;--shadow:0 12px 32px -24px rgba(16,48,110,.35);--font-bn:'Anek Bangla','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif;--font-en:'Inter',system-ui,-apple-system,'Segoe UI',sans-serif}
*{box-sizing:border-box}
body{margin:0;background:var(--page);color:var(--ink);font-family:var(--font-bn);font-size:15px;line-height:1.6;background-image:radial-gradient(900px 320px at 50% -180px,rgba(11,87,208,.08),transparent 68%),linear-gradient(180deg,#f8fbff 0,#f4f7fc 420px,#f4f7fc 100%);-webkit-font-smoothing:antialiased}
.material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 500,'GRAD' 0,'opsz' 24;vertical-align:-5px;font-size:21px}
.wrap{max-width:860px;margin:0 auto;padding:0 16px}
.page-head{padding:22px 0 4px}
.page-head h1{margin:0 0 6px;font-size:24px;line-height:1.35;color:var(--blue-deep)}
.page-head p{margin:0;font-size:14.5px;color:var(--muted);max-width:640px}
.live-badge{display:inline-flex;align-items:center;gap:6px;background:var(--blue-soft);border:1px solid #d5e2f6;color:var(--blue);border-radius:999px;padding:4px 12px;font-size:12.5px;font-weight:600;margin-bottom:12px}
.progress{position:sticky;top:calc(80px + var(--vwb-captcha-shift,0px));z-index:20;background:rgba(244,247,252,.96);backdrop-filter:blur(4px);border-bottom:1px solid var(--line);padding:10px 0}
.progress ol{list-style:none;margin:0;padding:0;display:flex;gap:8px}
.progress li{flex:1;display:flex;align-items:center;gap:8px;background:#fff;border:1px solid var(--line);border-radius:999px;padding:7px 12px;font-size:13px;font-weight:600;color:var(--muted);min-height:44px}
.progress li .no{display:inline-grid;place-items:center;width:24px;height:24px;border-radius:50%;background:var(--blue-soft);color:var(--blue);font-family:var(--font-en);font-size:12px;font-weight:700;flex:0 0 auto}
.progress li.active{border-color:var(--blue);color:var(--blue)}
.progress li.active .no{background:linear-gradient(160deg,#1a73e8,#0b57d0);color:#fff}
.progress li.done{border-color:var(--green);color:var(--green)}
.progress li.done .no{background:var(--green);color:#fff}
@media(max-width:640px){.progress{top:calc(72px + var(--vwb-captcha-shift,0px))}.progress li span.lbl{display:none}.progress li{justify-content:center}}
/* Scrolled-to sections must clear the sticky stack (topbar 56px at top:10px
   + step pills ~64px at top:80px ⇒ ~144px). Applies to every in-page jump
   (OTP → ধাপ ২, জমা → সাফল্য প্যানেল, ত্রুটি স্ক্রল); hand-scrolling past a
   sticky bar can still briefly cover a heading mid-scroll, which is normal. */
#sec1,#sec2,#sec3,#successPanel,.card h3.sec-h{scroll-margin-top:calc(152px + var(--vwb-captcha-shift,0px))}
.card{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);padding:22px;margin:18px 0}
.card.locked{opacity:.55}
.card h2{margin:0 0 4px;font-size:19px;color:var(--blue-deep)}
.card h2 .material-symbols-outlined{color:var(--blue)}
.card .sub{margin:0 0 16px;color:var(--muted);font-size:13.5px}
.card h3.sec-h{display:flex;align-items:center;gap:8px;font-size:16px;margin:18px 0 10px}
.card h3.sec-h:first-of-type{margin-top:6px}
.card h3.sec-h::after{content:"";flex:1;border-top:1px solid var(--line)}
.eyebrow{display:inline-flex;align-items:center;gap:6px;font-family:var(--font-en);font-size:10.5px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:var(--blue);background:var(--blue-soft);border-radius:999px;padding:4px 9px;margin-bottom:8px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
@media(max-width:640px){.grid{grid-template-columns:1fr}}
.field{margin-bottom:4px}
.field.full{grid-column:1/-1}
label{display:block;font-weight:600;margin-bottom:5px;font-size:14px}
label .req{color:var(--red)}
input[type=text],input[type=tel],input[type=date],select,textarea{width:100%;height:46px;border:1px solid #d5deea;border-radius:10px;padding:0 13px;font-family:inherit;font-size:15px;color:var(--ink);background:#f8fafc}
textarea{height:auto;min-height:70px;padding:10px 13px;resize:vertical}
input:focus,select:focus,textarea:focus{outline:3px solid #0b57d0;outline-offset:1px;border-color:var(--blue);background:#fff}
input[readonly],select:disabled{ background:#f1f5f9;color:#475569}
input.invalid,select.invalid{border-color:var(--red);background:#fff}
.hint{font-size:12.5px;color:var(--muted);margin-top:4px}
.err{font-size:12.5px;color:var(--red);font-weight:600;min-height:1.2em;margin-top:3px}
.err:empty{display:none}
.choice{display:flex;flex-wrap:wrap;gap:10px}
.choice label{display:flex;align-items:center;gap:8px;margin:0;padding:10px 14px;min-height:44px;border:1px solid #d5deea;border-radius:999px;background:#f8fafc;font-weight:600;cursor:pointer}
.choice label:has(input:checked){border-color:var(--blue);background:var(--blue-soft);color:var(--blue)}
.choice input{accent-color:var(--blue);width:17px;height:17px;margin:0}
.locked-note{display:flex;gap:9px;align-items:flex-start;background:var(--blue-soft);border:1px solid #d5e2f6;border-radius:10px;padding:11px 13px;font-size:13.5px;color:#1e3a5f;margin-bottom:14px}
.locked-note .material-symbols-outlined{color:var(--blue);flex:0 0 auto}
.summary-chips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.chip{background:var(--blue-soft);border:1px solid #d5e2f6;border-radius:999px;padding:5px 12px;font-size:13px}
.chip b{color:var(--blue-deep)}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:999px;padding:12px 26px;font-family:inherit;font-size:15.5px;font-weight:700;cursor:pointer;text-decoration:none;min-height:44px}
.btn-primary{background:linear-gradient(180deg,#1a73e8,#0b57d0);color:#fff;box-shadow:0 10px 20px -14px rgba(11,87,208,.9);width:100%}
.btn-primary:disabled{background:#cbd5e1;color:#64748b;box-shadow:none;cursor:not-allowed}
.btn-ghost{background:#fff;border:1px solid #d5e2f6;color:var(--blue);padding:10px 18px;font-size:14px;min-height:44px}
.row2{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
.row2 .btn{flex:1 1 200px}
.declare{display:flex;gap:10px;align-items:flex-start;background:#f8fafc;border:1px solid #cbd5e1;border-radius:10px;padding:12px 14px;font-weight:600;cursor:pointer;min-height:44px}
.declare input{width:20px;height:20px;margin-top:2px;flex:0 0 auto;accent-color:var(--blue)}
.otp-boxes{display:flex;gap:10px;justify-content:center;margin:14px 0}
.otp-boxes input{width:54px;height:60px;text-align:center;font-size:26px;font-family:var(--font-en);font-weight:700;padding:0}
.otp-panel{background:var(--blue-soft);border:1px solid #d5e2f6;border-radius:14px;padding:18px;text-align:center}
.otp-panel h3{margin:0 0 4px;color:var(--blue-deep)}
.otp-panel p{margin:0 0 6px;color:var(--muted);font-size:14px}
.notice{background:#fff7ed;border:1px solid #fdba74;border-left:6px solid #c2410c;color:#9a3412;font-weight:600;border-radius:10px;padding:12px 14px;margin:18px 0 0;font-size:14px}
.success{background:#f0fdf4;border:1px solid #86efac;border-radius:14px;padding:22px;text-align:center}
.success h2{color:#15803d}
.kv{text-align:left;max-width:520px;margin:16px auto 0;font-size:14.5px}
.kv div{display:flex;justify-content:space-between;gap:12px;border-bottom:1px dashed #d5deea;padding:7px 0}
.kv div span:first-child{color:var(--muted)}
.autosave-chip{display:inline-flex;align-items:center;gap:6px;background:var(--blue-soft);border:1px solid #d5e2f6;color:var(--blue);border-radius:999px;padding:4px 12px;font-size:12.5px;font-weight:700}
.autosave-chip .material-symbols-outlined{font-size:17px}
.autosave-chip.is-saving{color:#9a3412;border-color:#fdba74;background:#fff7ed}
.autosave-chip.is-saved{color:#15803d;border-color:#86efac;background:#f0fdf4}
.draft-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;background:#f0fdf4;border:1px solid #86efac;border-radius:10px;padding:11px 13px;font-size:13.5px;font-weight:600;color:#14532d;margin:18px 0 0}
.draft-bar .material-symbols-outlined{color:#15803d}
.draft-bar .draft-time{color:var(--muted);font-weight:400}
.draft-bar .btn{margin-left:auto}
.vwb-toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#12233f;color:#fff;padding:10px 18px;border-radius:999px;font-size:14px;font-weight:600;z-index:60;box-shadow:0 10px 24px -10px rgba(6,20,40,.5);opacity:0;transition:opacity .25s;pointer-events:none;max-width:92vw;text-align:center}
.vwb-toast.show{opacity:1}
@media print{:root{--font-bn:'Hind Siliguri','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif}body{background:#fff}.bt-sidebar,.bt-topbar,.bt-bottomnav,.bd-footer,.progress,.notice,.btn,.no-print{display:none!important}.bt-content{margin-left:0}.card{box-shadow:none;border:1px solid #999;break-inside:avoid}}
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
    <a class="bt-link is-active" href="index.php" aria-current="page"><span class="material-symbols-outlined" aria-hidden="true">description</span><span class="bt-link-label">আবেদনের ফরম</span></a>
    <a class="bt-link" href="list.php"><span class="material-symbols-outlined" aria-hidden="true">list_alt</span><span class="bt-link-label">আবেদনের তালিকা</span></a>
    <a class="bt-link" href="extension.php"><span class="material-symbols-outlined" aria-hidden="true">extension</span><span class="bt-link-label">এক্সটেনশন</span></a>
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
    <p class="bt-topbar-title"><span class="bt-crumb-cur" id="btCrumbCur">আবেদনের ফরম</span></p>
    <div class="bt-topbar-right">
      <span class="bt-topbar-user"><span class="bt-avatar" aria-hidden="true"><span class="material-symbols-outlined">person</span></span><span class="bt-who"><strong><?php echo htmlspecialchars($vwbUserName, ENT_QUOTES, 'UTF-8'); ?></strong><span><?php echo htmlspecialchars($vwbUserRoleLabel, ENT_QUOTES, 'UTF-8'); ?></span></span></span>
      <a class="bt-icon-btn" href="/public/logout.php" aria-label="লগআউট" title="লগআউট"><span class="material-symbols-outlined" aria-hidden="true">logout</span></a>
    </div>
  </header>
  <main class="bt-main">
<div class="page-head">
<span class="live-badge"><span class="material-symbols-outlined" style="font-size:17px">drafts</span> খসড়া সংরক্ষণ করুন — জমা দিতে তালিকা থেকে সরাসরি আবেদন করুন</span>
<h1>ভিডব্লিউবি আবেদনপত্র — এক পাতায়</h1>
<p>২০২৭–২০২৯ চক্রে অন্তর্ভুক্তির আবেদন। আগে দুই পাতায় (OTP পাতা + আবেদন ফরম) যা করতে হতো, এখন সব এক পাতাতেই — পরিচয়, OTP যাচাই, পূর্ণ তথ্য, পেমেন্ট ও জমা।</p>
</div>

<nav class="progress"><div class="wrap"><ol>
<li id="stepPill1" class="active"><span class="no">১</span><span class="lbl">পরিচয় ও OTP</span></li>
<li id="stepPill2"><span class="no">২</span><span class="lbl">পূর্ণ তথ্য</span></li>
<li id="stepPill3"><span class="no">৩</span><span class="lbl">পেমেন্ট ও জমা</span></li>
</ol></div></nav>

<div class="wrap">
<div class="notice"><span class="material-symbols-outlined">info</span> এই ফরম থেকে OTP যাচাই ও জমা এখনো চালু হয়নি। আবেদনটি খসড়া হিসেবে সংরক্ষণ করুন — তালিকা থেকে সরাসরি আবেদন করলেই সরকারি ফরমে জমা হবে।</div>
<div class="notice"><span class="material-symbols-outlined">info</span> ভিডব্লিউবি কর্মসূচিটি শুধুমাত্র বাংলাদেশের অতিদরিদ্র ও কর্মক্ষম নারীদের জন্য। বয়স <b>২০–৪৯ বছর</b> হতে হবে — ৫০ বছর পূর্ণ হলে আবেদন নেওয়া হয় না।</div>

<form id="vwbOnePage" novalidate>

<div class="draft-bar" id="draftBar" role="status" hidden><span class="material-symbols-outlined">drafts</span><span id="draftBarText">খসড়া থেকে তথ্য পুনরুদ্ধার করা হয়েছে</span><span class="draft-time" id="draftTimeWrap" hidden>সর্বশেষ সংরক্ষণ: <span id="draftTime"></span></span><button type="button" class="btn btn-ghost" id="btnClearDraft" style="padding:8px 14px">খসড়া মুছুন</button></div>

<!-- ============ ধাপ ১ ============ -->
<section class="card" id="sec1">
<span class="eyebrow">ধাপ ১</span>
<h2><span class="material-symbols-outlined">badge</span> পরিচয় ও OTP</h2>
<p class="sub">NID, জন্মতারিখ ও মোবাইল দিয়ে OTP নিন। OTP মিলে গেলেই নিচের ফরম খুলবে।</p>
<div style="margin:-4px 0 14px"><span class="autosave-chip" id="autosaveChip"><span id="autosaveChipIcon"><span class="material-symbols-outlined">cloud_done</span></span><span id="autosaveChipText">অটো-সেভ চালু</span></span></div>

<div class="field"><label>আপনার ব্যক্তিগত মোবাইল নম্বর <span class="req">*</span></label>
<div class="choice" id="appTypeChoice">
<label><input type="radio" name="applicationType" value="1" checked> আছে</label>
<label><input type="radio" name="applicationType" value="2" id="applicationTypeShop"> না</label>
</div></div>

<div class="grid">
<div class="field" id="shopNumberWrap" hidden>
<label for="shopNumber">সহায়তাকারীর যোগাযোগের নম্বর <span class="req">*</span></label>
<input type="tel" id="shopNumber" name="shopNumber" placeholder="01XXXXXXXXX" inputmode="numeric" maxlength="11" autocomplete="tel">
<div class="hint">০১ দিয়ে শুরু, ১১ সংখ্যা।</div><div class="err" id="shopNumberError"></div>
</div>
<div class="field"><label for="applicationNumber">যোগাযোগের মোবাইল নম্বর <span class="req">*</span></label>
<input type="tel" id="applicationNumber" name="applicationNumber" placeholder="01XXXXXXXXX" inputmode="numeric" maxlength="11" required autocomplete="tel">
<div class="hint">০১ দিয়ে শুরু, ১১ সংখ্যা। OTP এই নম্বরে আসবে।</div><div class="err" id="applicationNumberError"></div>
</div>
<div class="field"><label for="applicantNameEn">আবেদনকারীর নাম (ইংরেজি) <span class="req">*</span></label>
<input type="text" id="applicantNameEn" name="applicantNameEn" placeholder="আবেদনকারীর নাম (ইংরেজি)" required>
<div class="err" id="applicantNameEnError"></div>
</div>
<div class="field full"><label for="applicationNid">জাতীয় পরিচয় নম্বর <span class="req">*</span></label>
<input type="text" id="applicationNid" name="applicationNid" placeholder="জাতীয় পরিচয় নম্বর" inputmode="numeric" maxlength="17" required>
<div class="hint">১০ বা ১৭ সংখ্যার NID। বাংলা সংখ্যা লিখলে ইংরেজিতে বদলে যাবে।</div><div class="err" id="applicationNidError"></div>
</div>
<div class="field"><label for="applicationDob">জন্ম তারিখ <span class="req">*</span></label>
<input type="date" id="applicationDob" name="applicationDob" required>
<div class="hint">NID অনুযায়ী জন্মতারিখ। বয়স ২০–৪৯ বছর হতে হবে।</div><div class="err" id="applicationDobError"></div>
</div>
<div class="field"><label for="applicantGenderText">লিঙ্গ <span class="req">*</span></label>
<input type="text" id="applicantGenderText" value="মহিলা" readonly aria-readonly="true">
<input type="hidden" name="applicantGender" value="female">
</div>
</div>

<label class="declare" style="margin-top:14px"><input type="checkbox" id="declarationAccepted" name="declarationAccepted" value="1" checked> আমি ঘোষণা করছি যে আবেদনে প্রদানকৃত আমার সকল তথ্য সঠিক ও নির্ভুল।</label>
<p class="hint" id="submitHint" style="display:none">ঘোষণায় টিক দিলে OTP পাঠানোর অপশন পাবেন।</p>
<button type="button" class="btn btn-primary" id="btnSendOtp"><span class="material-symbols-outlined">sms</span> OTP পাঠান</button>
<div class="err" id="sendOtpError"></div>
<div class="row2">
<button type="button" class="btn btn-ghost" id="btnSaveDraft"><span class="material-symbols-outlined">save</span> খসড়া সংরক্ষণ করুন</button>
<a class="btn btn-ghost" href="list.php"><span class="material-symbols-outlined">list_alt</span> আবেদনের তালিকা</a>
</div>
<div class="err" id="saveDraftError"></div>
<p class="hint" style="margin-top:6px">খসড়া সংরক্ষণ করলে আবেদনটি Repdoc-এ জমা থাকবে — তালিকা থেকে পরে সরাসরি আবেদন করা যাবে। এতে কোনো ফি কাটবে না, সরকারি সার্ভারে কিছু যাবে না।</p>

<div class="otp-panel" id="otpPanel" hidden style="margin-top:16px">
<h3>OTP যাচাই করুন</h3>
<p id="otpSentTo">মোবাইলে ৪ সংখ্যার কোড পাঠানো হয়েছে। কোডটি এখানে বসান।</p>
<div class="otp-boxes" id="otpBoxes">
<input type="text" inputmode="numeric" maxlength="1" aria-label="OTP ১ম সংখ্যা" autocomplete="one-time-code">
<input type="text" inputmode="numeric" maxlength="1" aria-label="OTP ২য় সংখ্যা" autocomplete="one-time-code">
<input type="text" inputmode="numeric" maxlength="1" aria-label="OTP ৩য় সংখ্যা" autocomplete="one-time-code">
<input type="text" inputmode="numeric" maxlength="1" aria-label="OTP ৪র্থ সংখ্যা" autocomplete="one-time-code">
</div>
<div class="err" id="otpError"></div>
<button type="button" class="btn btn-primary" id="btnVerifyOtp"><span class="material-symbols-outlined">verified</span> OTP যাচাই করুন</button>
<p style="margin:12px 0 0"><button type="button" class="btn btn-ghost" id="btnResendOtp" disabled>কোড আবার পাঠান (<span id="resendTimer">৬০</span> সেকেন্ড)</button></p>
<p class="hint" style="margin-top:10px">OTP আবেদনকারীর মোবাইলে SMS-এ আসবে। কোডটি এখানে বসান।</p>
<div id="otpCaptureWrap" hidden style="margin-top:12px;text-align:left;background:#fff;border:1px solid #d5e2f6;border-radius:10px;padding:11px 13px;font-size:13.5px">
<span class="material-symbols-outlined" style="color:var(--blue);vertical-align:-5px">description</span>
OTP পাতার কপি সংরক্ষণ করা হয়েছে — যাচাইয়ের এন্ডপয়েন্ট এখনো শেখা হয়নি।
<button type="button" class="btn btn-ghost" id="btnDownloadOtpPage" style="margin-top:8px">OTP পাতার কপি ডাউনলোড করুন</button>
<p class="hint" style="margin:8px 0 0">এই কপিটা Muse-কে পাঠালে যাচাইয়ের এন্ডপয়েন্ট বের করে যাচাই চালু করা হবে। কপিতে NID/মোবাইল লুকানো আছে।</p>
</div>
</div>
</section>

<!-- ============ ধাপ ২ ============ -->
<section class="card locked" id="sec2">
<span class="eyebrow">ধাপ ২</span>
<h2><span class="material-symbols-outlined">description</span> পূর্ণ তথ্য</h2>
<p class="sub">OTP যাচাইয়ের পর এই অংশ খুলবে। NID থেকে আসা তথ্য বদলানো যাবে না — ভুল থাকলে ধাপ ১-এ ফিরে ঠিক করুন।</p>
<div class="locked-note" id="sec2Lock"><span class="material-symbols-outlined">lock</span><span>এই অংশটি এখন বন্ধ আছে। উপরে OTP যাচাই সম্পন্ন করলে এটি খুলে যাবে।</span></div>

<fieldset id="sec2Fields" disabled style="border:0;margin:0;padding:0;min-width:0">
<div class="summary-chips" id="identityChips"></div>

<h3 class="sec-h">ব্যক্তিগত তথ্য</h3>
<div class="grid">
<div class="field"><label for="applicantNameBan">আবেদনকারীর নাম (বাংলা) <span class="req">*</span></label>
<input type="text" id="applicantNameBan" name="applicantNameBan" required>
<div class="err" id="applicantNameBanError"></div></div>
<div class="field"><label for="fatherName">পিতার নাম <span class="req">*</span></label>
<input type="text" id="fatherName" name="fatherName" required>
<div class="err" id="fatherNameError"></div></div>
<div class="field"><label for="motherName">মাতার নাম <span class="req">*</span></label>
<input type="text" id="motherName" name="motherName" required>
<div class="err" id="motherNameError"></div></div>
<div class="field"><label>স্বামী / অভিভাবক <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="guardianType" value="1" checked> স্বামী</label>
<label><input type="radio" name="guardianType" value="2"> অভিভাবক</label></div></div>
<div class="field"><label for="parentsName">স্বামী / অভিভাবকের নাম <span class="req">*</span></label>
<input type="text" id="parentsName" name="parentsName" required>
<div class="err" id="parentsNameError"></div></div>
<div class="field"><label for="ddReligion">ধর্ম <span class="req">*</span></label>
<select id="ddReligion" name="religion">
<option value="0">ধর্ম নির্বাচন করুন</option><option value="1">ইসলাম</option><option value="2">হিন্দুধর্ম</option><option value="3">বৌদ্ধধর্ম</option><option value="4">খ্রিস্টানধর্ম</option><option value="5">অন্যান্য</option>
</select><div class="err" id="ddReligionError"></div></div>
</div>

<h3 class="sec-h">যোগাযোগের তথ্য (বর্তমান ঠিকানা)</h3>
<div class="grid">
<div class="field"><label for="ddDivisionPresent">বিভাগ <span class="req">*</span></label>
<select id="ddDivisionPresent" name="divisionIdPresent"><option value="0">বিভাগ নির্বাচন করুন</option></select>
<div class="err" id="ddDivisionPresentError"></div></div>
<div class="field"><label for="ddDistrictPresent">জেলা <span class="req">*</span></label>
<select id="ddDistrictPresent" name="districtIdPresent"><option value="0">জেলা নির্বাচন করুন</option></select>
<div class="err" id="ddDistrictPresentError"></div></div>
<div class="field"><label for="ddUpazilaPresent">উপজেলা <span class="req">*</span></label>
<select id="ddUpazilaPresent" name="upazilaIdPresent"><option value="0">উপজেলা নির্বাচন করুন</option></select>
<div class="err" id="ddUpazilaPresentError"></div></div>
<div class="field"><label for="ddUnionPresent">ইউনিয়ন <span class="req">*</span></label>
<select id="ddUnionPresent" name="unionIdPresent"><option value="0">ইউনিয়ন নির্বাচন করুন</option></select>
<div class="err" id="ddUnionPresentError"></div></div>
<div class="field"><label for="ddWardPresent">ওয়ার্ড <span class="req">*</span></label>
<select id="ddWardPresent" name="wardIdPresent"><option value="0">ওয়ার্ড নির্বাচন করুন</option>
<option value="1">ওয়ার্ড-১</option><option value="2">ওয়ার্ড-২</option><option value="3">ওয়ার্ড-৩</option><option value="4">ওয়ার্ড-৪</option><option value="5">ওয়ার্ড-৫</option><option value="6">ওয়ার্ড-৬</option><option value="7">ওয়ার্ড-৭</option><option value="8">ওয়ার্ড-৮</option><option value="9">ওয়ার্ড-৯</option></select>
<div class="err" id="ddWardPresentError"></div></div>
<div class="field"><label for="ddVillagePresent">গ্রাম <span class="req">*</span></label>
<select id="ddVillagePresent" name="villagePresent" disabled><option value="0">আগে ওয়ার্ড নির্বাচন করুন</option></select>
<input type="text" id="tbVillagePresentCustom" placeholder="গ্রামের নাম লিখুন" style="margin-top:8px" hidden>
<div class="hint">ওয়ার্ড নির্বাচন করলে গ্রামের তালিকা আসবে। তালিকায় না থাকলে "অন্যান্য" বেছে নাম লিখুন।</div>
<div class="err" id="tbVillagePresentError"></div></div>
<div class="field"><label for="tbPresentPostalCode">পোস্ট অফিস</label>
<input type="text" id="tbPresentPostalCode" name="presentPostalCode" inputmode="numeric" maxlength="4" placeholder="৪ সংখ্যার পোস্ট কোড"></div>
<div class="field full"><label for="tbPresentAddress">বাড়ির ঠিকানা (মহল্লা / পাড়ার নাম) <span class="req">*</span></label>
<textarea id="tbPresentAddress" name="presentAddress" required></textarea>
<div class="err" id="tbPresentAddressError"></div></div>
</div>

<h3 class="sec-h">যোগাযোগের তথ্য (স্থায়ী ঠিকানা)</h3>
<label class="declare" style="margin-bottom:12px"><input type="checkbox" id="sameAsPresent"> বর্তমান ঠিকানার অনুরূপ</label>
<div class="grid">
<div class="field"><label for="ddDivision">বিভাগ <span class="req">*</span></label>
<select id="ddDivision" name="divisionId"><option value="0">বিভাগ নির্বাচন করুন</option></select>
<div class="err" id="ddDivisionError"></div></div>
<div class="field"><label for="ddDistrict">জেলা <span class="req">*</span></label>
<select id="ddDistrict" name="districtId"><option value="0">জেলা নির্বাচন করুন</option></select>
<div class="err" id="ddDistrictError"></div></div>
<div class="field"><label for="ddUpazila">উপজেলা <span class="req">*</span></label>
<select id="ddUpazila" name="upazilaId"><option value="0">উপজেলা নির্বাচন করুন</option></select>
<div class="err" id="ddUpazilaError"></div></div>
<div class="field"><label for="ddUnion">ইউনিয়ন <span class="req">*</span></label>
<select id="ddUnion" name="unionId"><option value="0">ইউনিয়ন নির্বাচন করুন</option></select>
<div class="err" id="ddUnionError"></div></div>
<div class="field"><label for="ddWard">ওয়ার্ড <span class="req">*</span></label>
<select id="ddWard" name="wardId"><option value="0">ওয়ার্ড নির্বাচন করুন</option>
<option value="1">ওয়ার্ড-১</option><option value="2">ওয়ার্ড-২</option><option value="3">ওয়ার্ড-৩</option><option value="4">ওয়ার্ড-৪</option><option value="5">ওয়ার্ড-৫</option><option value="6">ওয়ার্ড-৬</option><option value="7">ওয়ার্ড-৭</option><option value="8">ওয়ার্ড-৮</option><option value="9">ওয়ার্ড-৯</option></select>
<div class="err" id="ddWardError"></div></div>
<div class="field"><label for="ddVillage">গ্রাম <span class="req">*</span></label>
<select id="ddVillage" name="village" disabled><option value="0">আগে ওয়ার্ড নির্বাচন করুন</option></select>
<input type="text" id="tbVillageCustom" placeholder="গ্রামের নাম লিখুন" style="margin-top:8px" hidden>
<div class="hint">ওয়ার্ড নির্বাচন করলে গ্রামের তালিকা আসবে। তালিকায় না থাকলে "অন্যান্য" বেছে নাম লিখুন।</div>
<div class="err" id="tbVillageError"></div></div>
<div class="field"><label for="tbPermanentPostalCode">পোস্ট অফিস</label>
<input type="text" id="tbPermanentPostalCode" name="permanentPostalCode" inputmode="numeric" maxlength="4" placeholder="৪ সংখ্যার পোস্ট কোড">
<div class="hint">স্থায়ী ঠিকানার পোস্ট অফিসের কোড।</div></div>
<div class="field full"><label for="tbPermanentAddress">বাড়ির ঠিকানা (মহল্লা / পাড়ার নাম) <span class="req">*</span></label>
<textarea id="tbPermanentAddress" name="permanentAddress" required></textarea>
<div class="err" id="tbPermanentAddressError"></div></div>
</div>

<h3 class="sec-h">অন্যান্য তথ্যসমূহ</h3>
<div class="grid">
<div class="field"><label for="age">বয়স <span class="req">*</span></label>
<input type="text" id="age" name="age" readonly>
<div class="hint">জন্মতারিখ থেকে স্বয়ংক্রিয়ভাবে হিসাব হয় (২০–৪৯ বছর)।</div></div>
<div class="field"><label>সরকারের অন্য কোনো কর্মসূচি/প্রকল্পের উপকারভোগী <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="isAnyGovsubsidy" value="1"> হ্যাঁ</label>
<label><input type="radio" name="isAnyGovsubsidy" value="0" checked> না</label></div></div>
<div class="field"><label for="ddMaritalStatus">বৈবাহিক অবস্থা <span class="req">*</span></label>
<select id="ddMaritalStatus" name="maritalStatus">
<option value="0">বৈবাহিক অবস্থা নির্বাচন করুন</option><option value="1">বিবাহিত</option><option value="2">অবিবাহিত</option><option value="3">বিধবা</option><option value="4">তালাকপ্রাপ্ত</option><option value="5">স্বামী নিগৃহীতা</option>
</select><div class="err" id="ddMaritalStatusError"></div></div>
<div class="field"><label>স্থায়ী আয়ের উৎস <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="permanentIncome" value="1"> হ্যাঁ</label>
<label><input type="radio" name="permanentIncome" value="0" checked> না</label></div></div>
<div class="field"><label for="ddFamilymember">পরিবারের সদস্য সংখ্যা <span class="req">*</span></label>
<select id="ddFamilymember" name="familyMember"><option value="0">পরিবারের সদস্য সংখ্যা</option></select>
<div class="err" id="ddFamilymemberError"></div></div>
<div class="field"><label for="ddFamilyOccuption">পরিবারের উপার্জনকারী ব্যক্তির পেশা <span class="req">*</span></label>
<select id="ddFamilyOccuption" name="familyOccupation">
<option value="0">পেশা নির্বাচন করুন</option><option value="1">রিক্সা বা ভ্যান চালক</option><option value="2">কৃষি শ্রমিক</option><option value="12">কৃষক</option><option value="3">দিনমজুর</option><option value="4">কামার</option><option value="5">কুমার</option><option value="6">ধোপা</option><option value="7">নরসুন্দর</option><option value="8">কুলি</option><option value="9">মুচি</option><option value="10">জেলে</option><option value="11">অন্যান্য</option>
</select><div class="err" id="ddFamilyOccuptionError"></div></div>
<div class="field"><label>পরিবারের নিজস্ব শৌচাগার আছে কি <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="hasToilet" value="1"> আছে</label>
<label><input type="radio" name="hasToilet" value="0" checked> নাই</label></div></div>
<div class="field"><label>আবেদনকারীর গ্রামে বিদ্যুৎ সংযোগ আছে কি <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="hasElectricityInVill" value="1"> আছে</label>
<label><input type="radio" name="hasElectricityInVill" value="0" checked> নাই</label></div></div>
<div class="field"><label>বাড়িতে বিদ্যুৎ সংযোগ আছে <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="hasElectricity" value="1"> আছে</label>
<label><input type="radio" name="hasElectricity" value="0" checked> নাই</label></div></div>
<div class="field"><label>পরিবারে বৈদ্যুতিক পাখা আছে কি <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="hasFan" value="1"> আছে</label>
<label><input type="radio" name="hasFan" value="0" checked> নাই</label></div></div>
<div class="field"><label>পরিবারের নিজস্ব টিউবওয়েল আছে কি <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="hasTubewell" value="1"> আছে</label>
<label><input type="radio" name="hasTubewell" value="0" checked> নাই</label></div></div>
<div class="field"><label for="ddHomeWallType">ঘরের দেয়াল তৈরি <span class="req">*</span></label>
<select id="ddHomeWallType" name="homeWallType">
<option value="0">ঘরের দেয়ালের ধরন নির্বাচন করুন</option><option value="1">মাটি</option><option value="2">পাটকাঠি</option><option value="6">গোলপাতা</option><option value="3">বাঁশ</option><option value="4">ইট</option><option value="5">টিন</option><option value="7">অন্যান্য</option>
</select><div class="err" id="ddHomeWallTypeError"></div></div>
<div class="field"><label for="ddLandSize">জমির মালিকানা (বসতভিটা ও চাষযোগ্য) <span class="req">*</span></label>
<select id="ddLandSize" name="landSize">
<option value="0">জমির পরিমাণ</option><option value="1">৫ শতকের নিচে</option><option value="2">৫ থেকে ১৫ শতকের মধ্যে</option><option value="3">১৫ শতকের বেশি</option>
</select><div class="err" id="ddLandSizeError"></div></div>
<div class="field"><label>পরিবারে কিশোরী <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="childGoToSchool" value="1"> আছে</label>
<label><input type="radio" name="childGoToSchool" value="0" checked> নাই</label></div></div>
<div class="field"><label>পরিবারে ১৫–১৮ বছর বয়সী অবিবাহিত মেয়ে আছে কি <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="hasUnmarriedGirl" value="1"> আছে</label>
<label><input type="radio" name="hasUnmarriedGirl" value="0" checked> নাই</label></div></div>
<div class="field"><label>পরিবারে অটিজম/কর্মে অক্ষম শারীরিক ও মানসিক প্রতিবন্ধী সদস্য <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="hasAbnormalChild" value="1"> আছে</label>
<label><input type="radio" name="hasAbnormalChild" value="0" checked> নাই</label></div></div>
<div class="field"><label>পরিবারে এসিড সারভাইভার নারী আছে কি <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="hasAcidSurvivor" value="1"> আছে</label>
<label><input type="radio" name="hasAcidSurvivor" value="0" checked> নাই</label></div></div>
<div class="field"><label>প্রত্যাগত অভিবাসীর পরিবার / প্রত্যাগত অভিবাসী নারী <span class="req">*</span></label>
<div class="choice"><label><input type="radio" name="isMigrantWoman" value="1"> আছে</label>
<label><input type="radio" name="isMigrantWoman" value="0" checked> নাই</label></div></div>
</div>
</fieldset>
</section>

<!-- ============ ধাপ ৩ ============ -->
<section class="card locked" id="sec3">
<span class="eyebrow">ধাপ ৩</span>
<h2><span class="material-symbols-outlined">account_balance</span> ব্যাংক / মোবাইল ব্যাংকিং ও জমা</h2>
<p class="sub">টাকা পাওয়ার হিসাবের তথ্য দিন, তারপর অঙ্গীকার ও সম্মতিতে টিক দিয়ে জমা দিন।</p>
<div class="locked-note" id="sec3Lock"><span class="material-symbols-outlined">lock</span><span>এই অংশটি ধাপ ২-এর তথ্য পূরণ হলে খুলবে।</span></div>

<fieldset id="sec3Fields" disabled style="border:0;margin:0;padding:0;min-width:0">
<div class="grid">
<div class="field"><label for="ddApplicantPaymentType">পেমেন্টের ধরন</label>
<select id="ddApplicantPaymentType" name="paymentTypeId" disabled>
<option value="">--বেছে নিন--</option><option value="1">ব্যাংকিং</option><option value="2" selected>মোবাইল ব্যাংকিং</option>
</select>
<input type="hidden" name="paymentTypeId" value="2">
<div class="hint">পেমেন্ট সবসময় মোবাইল ব্যাংকিংয়ে হবে।</div></div>
<div class="field" id="mbpWrap"><label for="ddApplicantMbp">মোবাইল ব্যাংকিং প্রদানকারী <span class="req">*</span></label>
<select id="ddApplicantMbp" name="mobileBankingProviderId"><option value="">--বেছে নিন--</option><option value="1">বিকাশ</option><option value="2">রকেট</option><option value="30">নগদ</option></select>
<div class="hint">সরকারি তালিকা থেকে যাচাই করা (২০২৬-১২-০৩): বিকাশ ও নগদ — ১১ সংখ্যা; রকেট — ১১ অথবা ১২ সংখ্যা।</div></div>
<div class="field" id="bankWrap" hidden><label for="ddApplicantBank">ব্যাংক <span class="req">*</span></label>
<select id="ddApplicantBank" name="bankId"><option value="">--বেছে নিন--</option></select>
<div class="hint">ব্যাংক পেমেন্ট এই টুলে বন্ধ আছে — শুধু মোবাইল ব্যাংকিং।</div></div>
<div class="field" id="branchWrap" hidden><label for="ddApplicantBranch">শাখা <span class="req">*</span></label>
<select id="ddApplicantBranch" name="branchId"><option value="">--বেছে নিন--</option></select></div>
<div class="field"><label for="applicantAccountName">হিসাবের নাম</label>
<input type="text" id="applicantAccountName" name="accountName" placeholder="হিসাবের নাম">
<div class="hint">আবেদনকারীর ইংরেজি নাম থেকে নেওয়া হয়।</div></div>
<div class="field"><label for="accountNo">হিসাব নং <span class="req">*</span></label>
<input type="text" id="accountNo" name="accountNo" placeholder="০১ দিয়ে ১১ সংখ্যা" inputmode="numeric" autocomplete="tel">
<div class="hint">০১ দিয়ে শুরু হতে হবে — বিকাশ/নগদ ১১ সংখ্যা, রকেট ১১ অথবা ১২ সংখ্যা। লাইভে সার্ভার ওয়ালেটটি NID-র সঙ্গে মিলিয়ে যাচাই করে; না মিললে জমা হবে না।</div><div class="err" id="accountNoError"></div></div>
</div>

<label class="declare" style="margin-top:14px"><input type="checkbox" id="guarantee" name="guarantee" value="1" checked> আমি এই মর্মে অঙ্গীকার করছি যে, উপরের বর্ণিত তথ্যাবলী সম্পূর্ণ সত্য <span class="req">*</span></label>
<label class="declare" style="margin-top:10px"><input type="checkbox" id="agreement" name="agreement" value="1" checked> আমি ভিডব্লিউবি আবেদন প্রক্রিয়ার উদ্দেশ্যে সংগৃহীত আমার ব্যক্তিগত তথ্য প্রক্রিয়াকরণে সম্মতি দিচ্ছি, এই তথ্য ভিডব্লিউবি কার্যক্রমে ব্যবহারের জন্য প্রযোজ্য। <span class="req">*</span></label>
<div class="err" id="consentError"></div>
<div class="err" id="submitError"></div>
<button type="submit" class="btn btn-primary" id="btnSave" disabled style="margin-top:16px"><span class="material-symbols-outlined">send</span> আবেদন জমা দিন</button>
</fieldset>
</section>

<!-- ============ সফলতা ============ -->
<section class="card success" id="successPanel" hidden>
<span class="material-symbols-outlined" style="font-size:44px;color:#15803d">check_circle</span>
<h2>আবেদনপত্র সফলভাবে সংরক্ষিত হয়েছে</h2>
<p style="color:var(--muted);margin:6px 0 0">আবেদনপত্র সরকারি সার্ভারে সংরক্ষিত হয়েছে। নিচের সারসংক্ষেপটি প্রিন্ট করে রাখুন।</p>
<div class="kv" id="successSummary"></div>
<p class="hint" id="saveAppNote" style="margin-top:10px"></p>
<button type="button" class="btn btn-primary" id="btnOfficialPrint" style="margin-top:18px;width:auto;padding:12px 30px"><span class="material-symbols-outlined">print</span> সরকারি আবেদনপত্র দেখুন / প্রিন্ট করুন</button>
<button type="button" class="btn btn-ghost" style="margin-top:18px;width:auto;padding:12px 20px" onclick="window.print()">এই পাতা প্রিন্ট করুন</button>
</section>

<div id="printModal" hidden role="dialog" aria-modal="true" aria-labelledby="printModalTitle" style="position:fixed;inset:0;z-index:50;background:rgba(6,20,40,.55);padding:20px;overflow:auto">
<div style="background:#fff;border-radius:16px;max-width:860px;margin:20px auto;padding:20px">
<div style="display:flex;justify-content:space-between;align-items:center;gap:10px"><h3 id="printModalTitle" style="margin:0">সরকারি আবেদনপত্র</h3><button type="button" class="btn btn-ghost" id="btnClosePrint">বন্ধ করুন</button></div>
<div class="err" id="printError"></div>
<div id="printBody" style="margin-top:12px"></div>
<div style="margin-top:14px"><button type="button" class="btn btn-primary" id="btnPrintView" style="width:auto;padding:10px 22px">প্রিন্ট করুন</button></div>
</div></div>
</section>

</form>
</div>
</main>
<footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>ভিডব্লিউবি আবেদন</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="/">হোম</a><a href="index.php">ভিডব্লিউবি আবেদন</a><a href="list.php">আবেদনের তালিকা</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: ১২ ডিসেম্বর ২০২৬</span></div></div></footer>
</div>
</div>
<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a class="is-active" href="index.php" aria-current="page"><span class="material-symbols-outlined" aria-hidden="true">description</span>ফরম</a>
  <a href="list.php"><span class="material-symbols-outlined" aria-hidden="true">list_alt</span>তালিকা</a>
  <a href="extension.php"><span class="material-symbols-outlined" aria-hidden="true">extension</span>এক্সটেনশন</a>
</nav>
<script src="assets/vwb-shell.js"></script>

<div class="vwb-toast" id="vwbToast" role="status" aria-live="polite"></div>

<script>
const GEO = {"divisions":[[10,"বরিশাল"],[20,"চট্টগ্রাম"],[30,"ঢাকা"],[40,"খুলনা"],[65,"ময়মনসিংহ"],[50,"রাজশাহী"],[55,"রংপুর"],[60,"সিলেট"]],"districts":[[22,20,"কক্সবাজার"],[48,30,"কিশোরগঞ্জ"],[19,20,"কুমিল্লা"],[50,40,"কুষ্টিয়া"],[49,55,"কুড়িগ্রাম"],[46,20,"খাগড়াছড়ি"],[47,40,"খুলনা"],[32,55,"গাইবান্ধা"],[33,30,"গাজীপুর"],[35,30,"গোপালগঞ্জ"],[15,20,"চট্টগ্রাম"],[13,20,"চাঁদপুর"],[70,50,"চাপাই নবাবগঞ্জ"],[18,40,"চুয়াডাঙ্গা"],[39,65,"জামালপুর"],[38,50,"জয়পুরহাট"],[42,10,"ঝালকাঠী"],[44,40,"ঝিনাইদহ"],[93,30,"টাঙ্গাইল"],[94,55,"ঠাকুরগাঁও"],[26,30,"ঢাকা"],[27,55,"দিনাজপুর"],[64,50,"নওগাঁ"],[68,30,"নরসিংদী"],[69,50,"নাটোর"],[67,30,"নারায়ণগঞ্জ"],[73,55,"নীলফামারী"],[72,65,"নেত্রকোনা"],[75,20,"নোয়াখালী"],[65,40,"নড়াইল"],[77,55,"পঞ্চগড়"],[78,10,"পটুয়াখালী"],[76,50,"পাবনা"],[79,10,"পিরোজপুর"],[29,30,"ফরিদপুর"],[30,20,"ফেনী"],[10,50,"বগুড়া"],[4,10,"বরগুনা"],[6,10,"বরিশাল"],[1,40,"বাগেরহাট"],[3,20,"বান্দরবান"],[12,20,"ব্রাহ্মণবাড়িয়া"],[9,10,"ভোলা"],[55,40,"মাগুরা"],[54,30,"মাদারীপুর"],[56,30,"মানিকগঞ্জ"],[59,30,"মুন্সীগঞ্জ"],[57,40,"মেহেরপুর"],[58,60,"মৌলভীবাজার"],[61,65,"ময়মনসিংহ"],[41,40,"যশোর"],[85,55,"রংপুর"],[84,20,"রাঙ্গামাটি"],[82,30,"রাজবাড়ী"],[81,50,"রাজশাহী"],[51,20,"লক্ষ্মীপুর"],[52,55,"লালমনিরহাট"],[86,30,"শরিয়তপুর"],[89,65,"শেরপুর"],[87,40,"সাতক্ষীরা"],[88,50,"সিরাজগঞ্জ"],[91,60,"সিলেট"],[90,60,"সুনামগঞ্জ"],[36,60,"হবিগঞ্জ"]],"upazilas":[[3300,33,"গাজীপুর"],[4800,48,"কিশোরগঞ্জ"],[8900,89,"শেরপুর"],[602,6,"আগৈলঝাড়া"],[1202,12,"আখাউড়া"],[3602,36,"আজমিরিগঞ্জ"],[4802,48,"অষ্টগ্রাম"],[5202,52,"আদিতমারী"],[6702,67,"আড়াইহাজার"],[603,6,"বাবুগঞ্জ"],[2903,29,"আলফাডাঙ্গা"],[6403,64,"আত্রাই"],[8503,85,"বদরগঞ্জ"],[304,3,"আলীকদম"],[1204,12,"বাঞ্ছারামপুর"],[1504,15,"আনোয়ারা"],[4104,41,"অভয়নগর"],[6704,67,"সোনারগাঁও"],[7204,72,"আটপাড়া"],[7704,77,"আটোয়ারী"],[8704,87,"আশাশুনি"],[3605,36,"বাহুবল"],[7605,76,"আটঘরিয়া"],[1006,10,"আদমদিঘী"],[4806,48,"বাজিতপুর"],[4906,49,"ভুরুংগামারী"],[6406,64,"বদলগাছী"],[6706,67,"বন্দর"],[9514,19,"বাঙ্গরা"],[607,6,"বাকেরগঞ্জ"],[1207,12,"বিজয়নগর"],[1807,18,"আলমডাংগা"],[3907,39,"বকশিগঞ্জ"],[6807,68,"বেলাবো"],[7507,75,"বেগমগঞ্জ"],[8207,82,"বালিয়াকান্দি"],[8407,84,"বাঘাইছড়ি"],[108,1,"বাগেরহাট সদর"],[1508,15,"বাঁশখালী"],[4908,49,"রাজীবপুর"],[9108,91,"বালাগঞ্জ"],[9408,94,"বালিয়াডাংগী"],[409,4,"আমতলী"],[1909,19,"বরুড়া"],[4109,41,"বাঘারপাড়া"],[4909,49,"চিলমারী"],[6909,69,"বাগাতিপাড়া"],[7209,72,"বারহাট্টা"],[9309,93,"বাসাইল"],[610,6,"বানারীপাড়া"],[2710,27,"বিরামপুর"],[2910,29,"ভাংগা"],[5610,56,"দৌলতপুর"],[7510,75,"চাটখিল"],[8110,81,"বাঘা"],[3611,36,"বানিয়াচং"],[4111,41,"চৌগাছা"],[4811,48,"ভৈরব"],[8811,88,"বেলকুচি"],[9507,22,"ঈদগাঁও"],[1512,15,"বোয়ালখালী"],[2712,27,"বীরগঞ্জ"],[3644,36,"শায়েস্তাগঞ্জ"],[4712,47,"বটিয়াঘাটা"],[7312,73,"ডিমলা"],[8112,81,"বাগমারা"],[9508,90,"মধ্যনগর"],[1213,12,"ব্রাহ্মণবাড়িয়া সদর"],[3813,38,"আক্কেলপুর"],[6113,61,"ভালুকা"],[114,1,"চিতলমারী"],[314,3,"বান্দরবন সদর"],[2614,26,"ধামরাই"],[3014,30,"ছাগলনাইয়া"],[4414,44,"হরিণাকুন্ডু"],[5814,58,"বড়লেখা"],[7914,79,"ভান্ডারিয়া"],[8614,86,"ভেদরগঞ্জ"],[9512,51,"চন্দ্রগঞ্জ"],[1915,19,"ব্রাহ্মণপাড়া"],[3915,39,"দেওয়ানগঞ্জ"],[5015,50,"ভেড়ামারা"],[6915,69,"বড়াইগ্রাম"],[7315,73,"ডোমার"],[9509,94,"ভূল্লী"],[9515,61,"গফরগাঁও দক্ষিণ "],[2216,22,"চকরিয়া"],[6116,61,"ধোবাউড়া"],[7616,76,"বেড়া"],[2717,27,"বিরল"],[4717,47,"দাকোপ"],[9117,91,"বিয়ানিবাজার"],[918,9,"ভোলা সদর"],[1518,15,"চন্দনাইশ"],[1918,19,"বুড়িচং"],[2618,26,"দোহার"],[2918,29,"বোয়ালমারী"],[4918,49,"ফুলবাড়ি"],[7018,70,"ভোলাহাট"],[7218,72,"দূর্গাপুর"],[9018,90,"বিশ্বম্ভরপুর"],[419,4,"বামনা"],[4419,44,"ঝিনাইদহ সদর"],[7619,76,"ভাংগুড়া"],[9319,93,"ভুয়াপুর"],[1020,10,"বগুড়া সদর"],[6120,61,"ফুলবাড়ীয়া"],[9120,91,"বিশ্বনাথ"],[921,9,"বোরহানউদ্দীন"],[2721,27,"বোচাগঞ্জ"],[2921,29,"চর ভদ্রাসন"],[3221,32,"ফুলছড়ি"],[7521,75,"কোম্পানীগঞ্জ"],[8421,84,"বরকল"],[1322,13,"চাঁদপুর সদর"],[5622,56,"ঘিওর"],[6122,61,"গফরগাঁও"],[7622,76,"চাটমোহর"],[1823,18,"চুয়াডাঙ্গা সদর"],[4123,41,"ঝিকরগাছা"],[6123,61,"গৌরীপুর"],[9023,90,"ছাতক"],[9323,93,"দেলদুয়ার"],[2224,22,"কক্সবাজার সদর"],[3224,32,"গাইবান্ধা সদর"],[5924,59,"গজারিয়া"],[6124,61,"হালুয়াঘাট"],[925,9,"চর ফ্যাশন"],[3025,30,"দাগনভূঁঞা"],[7725,77,"বোদা"],[8125,81,"চারঘাট"],[8425,84,"কাউখালী"],[8625,86,"ডামুড্যা"],[8725,87,"দেবহাটা"],[9325,93,"ধনবাড়ী"],[3626,36,"চুনারুঘাট"],[1027,10,"ধুনট"],[1927,19,"চান্দিনা"],[4827,48,"হোসেনপুর"],[8527,85,"গংগাচড়া"],[8827,88,"চৌহালী"],[9027,90,"শান্তিগঞ্জ"],[9127,91,"কোম্পানীগঞ্জ"],[428,4,"বরগুনা সদর"],[5628,56,"হরিরামপুর"],[6428,64,"ধামুইরহাট"],[6528,65,"কালিয়া"],[9328,93,"ঘাটাইল"],[929,9,"দৌলতখান"],[3029,30,"ফেনী সদর"],[3929,39,"ইসলামপুর"],[8229,82,"গোয়ালন্দ"],[8429,84,"বিলাইছড়ি"],[9029,90,"দিরাই"],[2730,27,"চিরিরবন্দর"],[3230,32,"গোবিন্দগঞ্জ"],[3330,33,"গাজীপুর সদর"],[4730,47,"ডুমুরিয়া"],[1831,18,"দামুরহুদা"],[1931,19,"চৌদ্দগ্রাম"],[6131,61,"ঈশ্বরগঞ্জ"],[8131,81,"দূর্গাপুর"],[9131,91,"দক্ষিণ সুরমা"],[632,6,"গৌরনদী"],[3332,33,"কালিয়াকৈর"],[3532,35,"গোপালগঞ্জ সদর"],[9032,90,"ধর্মপাশা"],[1033,10,"দুপচাঁচিয়া"],[1233,12,"আশুগঞ্জ"],[1533,15,"ফটিকছড়ি"],[1933,19,"কুমিল্লা সদর দক্ষিণ"],[4433,44,"কালীগঞ্জ"],[4833,48,"ইটনা"],[5133,51,"কমলনগর"],[5233,52,"হাতীবান্ধা"],[7633,76,"ফরিদপুর"],[9033,90,"দোয়ারাবাজার"],[134,1,"ফকিরহাট"],[3334,33,"কালীগঞ্জ"],[7734,77,"দেবীগঞ্জ"],[8134,81,"গোদাগাড়ী"],[9513,15,"ফটিকছড়ি উত্তর"],[5835,58,"জুড়ী"],[9135,91,"ফেঞ্চুগঞ্জ"],[636,6,"হিজলা"],[1936,19,"দাউদকান্দি"],[3336,33,"কাপাসিয়া"],[3936,39,"জামালপুর সদর "],[7336,73,"জলঢাকা"],[7536,75,"হাতিয়া"],[8436,84,"কাপ্তাই"],[8636,86,"গোসাইরহাট"],[1537,15,"হাটহাজারী"],[7037,70,"গোমস্তাপুর"],[8937,89,"ঝিনাইঘাতি"],[138,1,"কচুয়া"],[2638,26,"কেরানীগঞ্জ"],[2738,27,"ফুলবাড়ী"],[4138,41,"কেশবপুর"],[7238,72,"খালিয়াজুরী"],[7838,78,"বাউফল"],[9138,91,"গোলাপগঞ্জ"],[9338,93,"গোপালপুর"],[5039,50,"দৌলতপুর"],[5239,52,"কালিগঞ্জ"],[7639,76,"ঈশ্বরদী"],[9502,15,"কর্ণফুলি "],[1040,10,"গাবতলী"],[1940,19,"দেবিদ্বার"],[4240,42,"ঝালকাঠী সদর"],[4740,47,"দিঘলিয়া"],[5440,54,"কালকিনী"],[7240,72,"কলমাকান্দা"],[3041,30,"ফুলগাজী"],[6941,69,"গুরুদাসপুর"],[9141,91,"গোয়াইনঘাট"],[9506,54,"ডাসার"],[4442,44,"কোটচাঁদপুর"],[4842,48,"করিমগঞ্জ"],[8542,85,"কাউনিয়া"],[2743,27,"ঘোড়াঘাট"],[3543,35,"কাশিয়ানী"],[4243,42,"কাঠালিয়া"],[4643,46,"দিঘিনালা"],[5143,51,"লক্ষ্ণীপুর সদর"],[8743,87,"কলারোয়া"],[5944,59,"লৌহজং"],[6944,69,"লালপুর"],[8844,88,"কামারখন্দ"],[9505,36,"হবিগঞ্জ সদর"],[1345,13,"ফরিদগঞ্জ"],[2245,22,"কুতুবদিয়া"],[4845,48,"কটিয়াদী"],[7345,73,"কিশোরগঞ্জ"],[5646,56,"মানিকগঞ্জ সদর"],[447,4,"বেতাগী"],[1347,13,"হাইমচর"],[1547,15,"লোহাগড়া"],[2747,27,"হাকিমপুর"],[2947,29,"ফরিদপুর সদর"],[3847,38,"জয়পুরহাট সদর"],[4147,41,"যশোর সদর"],[5747,57,"গাংনী"],[6447,64,"মান্দা"],[7247,72,"কেন্দুয়া"],[7547,75,"কবিরহাট"],[7947,79,"কাউখালী"],[8247,82,"কালুখালী"],[8447,84,"জুরাইছড়ি"],[8747,87,"কালীগঞ্জ"],[9047,90,"জগন্নাথপুর"],[9347,93,"কালিহাতী"],[9503,46,"গুইমারা "],[1349,13,"হাজীগঞ্জ"],[2249,22,"মহেশখালী"],[4649,46,"খাগরাছড়ি সদর"],[4849,48,"কিশোরগঞ্জ সদর"],[8549,85,"রংপুর সদর"],[6450,64,"মহাদেবপুর"],[8850,88,"কাজীপুর"],[9050,90,"জামালগঞ্জ"],[351,3,"লামা"],[651,6,"বরিশাল সদর"],[3051,30,"পরশুরাম"],[3551,35,"কোটালিপাড়া"],[9451,94,"হরিপুর"],[9511,22,"মাতামুহুরী"],[4952,49,"কুড়িগ্রাম সদর"],[6152,61,"ময়মনসিংহ সদর"],[6552,65,"লোহাগড়া"],[6852,68,"মনোহরদী"],[7852,78,"দশমিনা"],[1553,15,"মিরশরাই"],[4753,47,"কয়রা"],[8153,81,"মোহনপুর"],[9153,91,"জৈন্তাপুর"],[954,9,"লালমোহন"],[1054,10,"কাহালু"],[1954,19,"হোমনা"],[4854,48,"কুলিয়ার চর"],[5454,54,"মাদারীপুর সদর"],[1855,18,"জীবননগর"],[5255,52,"লালমনিরহাট সদর"],[6155,61,"তারাকান্দা"],[6955,69,"নলডাঙ্গা "],[7655,76,"পাবনা সদর"],[7855,78,"দুমকী"],[156,1,"মোল্লাহাট"],[2256,22,"পেকুয়া"],[2756,27,"কাহারোল"],[2956,29,"মধুখালী"],[5856,58,"কমলগঞ্জ"],[5956,59,"মুন্সীগঞ্জ সদর"],[7056,70,"নাচোল"],[7256,72,"মদন "],[5557,55,"মাগুরা সদর"],[7857,78,"গলাচিপা"],[9357,93,"মধুপুর"],[158,1,"মোংলা"],[1358,13,"কচুয়া"],[3558,35,"মুকসুদপুর"],[3858,38,"কালাই"],[3958,39,"মাদারগঞ্জ"],[5158,51,"রায়পুর"],[6758,67,"নারায়াণগঞ্জ সদর"],[7958,79,"মঠবাড়ীয়া"],[8458,84,"লংগদু"],[8558,85,"মিঠাপুকুর"],[4859,48,"মিঠামইন"],[9159,91,"কানাইঘাট"],[160,1,"মোড়লগঞ্জ"],[2760,27,"খানসামা"],[5760,57,"মুজিবনগর"],[6460,64,"নওগাঁ সদর"],[6860,68,"নরসিংদী সদর"],[9495,91,"ওসমানীনগর"],[1561,15,"পটিয়া"],[3861,38,"ক্ষেতলাল"],[3961,39,"মেলান্দহ"],[4161,41,"মনিরামপুর"],[4661,46,"লক্ষীছড়ি"],[4961,49,"নাগেশ্বরী"],[8861,88,"রায়গঞ্জ"],[9516,10,"মোকামতলা"],[662,6,"মেহেন্দীগঞ্জ"],[2662,26,"নবাবগঞ্জ"],[2962,29,"নগরকান্দা"],[9162,91,"সিলেট সদর"],[1263,12,"কসবা"],[5063,50,"খোক্‌সা"],[6863,68,"পলাশ"],[6963,69,"নাটোর সদর"],[7263,72,"মোহনগঞ্জ"],[2764,27,"দিনাজপুর সদর"],[4764,47,"পাইকগাছা"],[6864,68,"রায়পুরা"],[7364,73,"নীলফামারী সদর"],[965,9,"মনপুরা"],[4665,46,"মহালছড়ি"],[5165,51,"রামগঞ্জ"],[5865,58,"কুলাউড়া"],[6165,61,"মুক্তাগাছা"],[8665,86,"নড়িয়া"],[2266,22,"রামু"],[5566,55,"মোহাম্মদপুর"],[7066,70,"চাপাই নবাবগঞ্জ সদর"],[7866,78,"কলা পাড়া"],[9366,93,"মির্জাপুর"],[1067,10,"নন্দীগ্রাম"],[1967,19,"কুমিল্লা আদর্শ সদর"],[3267,32,"পলাশবাড়ী"],[4667,46,"মানিকছড়ি"],[8867,88,"শাহাজাদপুর"],[8967,89,"নকলা"],[3668,36,"লাখাই"],[6768,67,"রূপগঞ্জ"],[669,6,"মুলাদী"],[2769,27,"নবাবগঞ্জ"],[4769,47,"ফুলতলা"],[6469,64,"নিয়ামতপুর"],[8669,86,"শরিয়তপুর সদর"],[1570,15,"রাংগুনীয়া"],[4670,46,"মাটিরাংগা"],[5270,52,"পাটগ্রাম"],[5670,56,"সাটুরিয়া"],[8970,89,"নালিতাবাড়ী"],[3671,36,"মাধবপুর"],[4471,44,"মহেশপুর"],[5071,50,"কুমারখালী"],[1972,19,"লাকসাম"],[2672,26,"সাভার"],[6172,61,"নান্দাইল"],[7672,76,"সাঁথিয়া"],[8172,81,"পবা"],[173,1,"রামপাল"],[373,3,"নাইক্ষ্যংছড়ি"],[4273,42,"নলছিটি"],[5173,51,"রামগতী"],[7773,77,"পঞ্চগড় সদর"],[8273,82,"পাংশা"],[8573,85,"পীরগাছা"],[9504,19,"লালমাই"],[1574,15,"রাউজান"],[1974,19,"মনোহরগঞ্জ"],[3874,38,"পাঁচবিবি"],[5874,58,"মৌলভীবাজার সদর"],[5974,59,"সিরাজদিখান"],[7274,72,"নেত্রকোনা সদর"],[1975,19,"মেঘনা"],[4775,47,"রূপসা"],[6475,64,"পত্নীতলা"],[8475,84,"নানিয়ারচর"],[1376,13,"মতলব দক্ষিন"],[4876,48,"নিক্‌লী"],[6576,65,"নড়াইল সদর"],[6876,68,"শিবপুর"],[7876,78,"মির্জাগঞ্জ"],[7976,79,"নাজিরপুর"],[8276,82,"রাজবাড়ী সদর"],[8576,85,"পীরগঞ্জ"],[9376,93,"নাগরপুর"],[177,1,"শরণখোলা"],[2777,27,"পার্বতীপুর"],[3677,36,"নবীগঞ্জ"],[4677,46,"পানছড়ি"],[4977,49,"রাজারহাট"],[1578,15,"সন্দ্বীপ"],[5678,56,"শিবালয়"],[8478,84,"রাজস্থালী"],[8878,88,"সিরাজগঞ্জ সদর"],[1379,13,"মতলব উত্তর"],[4879,48,"পাকুন্দিয়া"],[4979,49,"রৌমারী"],[5079,50,"কুষ্টিয়া সদর"],[6479,64,"পোরশা"],[4480,44,"শৈলকুপা"],[4680,46,"রামগড়"],[5480,54,"রাজৈর"],[5880,58,"রাজনগর"],[7580,75,"সেনবাগ"],[7980,79,"পিরোজপুর সদর"],[1081,10,"সারিয়াকান্দি"],[1981,19,"মুরাদনগর"],[6181,61,"ফুলপুর"],[1582,15,"সাতকানিয়া"],[3282,32,"সাদুল্লাপুর"],[5682,56,"শিংগাইর"],[8182,81,"পুঠিয়া"],[8782,87,"সাতক্ষীরা সদর"],[9482,94,"পীরগঞ্জ"],[5883,58,"শ্রীমঙ্গল"],[7283,72,"পূর্বধলা"],[7583,75,"সোনাইমুড়ি"],[7683,76,"সুজানগর"],[2984,29,"সদরপুর"],[4284,42,"রাজাপুর"],[5984,59,"শ্রীনগর"],[485,4,"পাথরঘাটা"],[1085,10,"শাজাহানপুর"],[1285,12,"নবীনগর"],[3985,39,"সরিষাবাড়ী"],[5585,55,"শালিখা"],[6485,64,"রাণীনগর"],[7385,73,"সৈয়দপুর"],[7585,75,"সুবর্ণচর"],[9385,93,"সখিপুর"],[1586,15,"সীতাকুন্ড"],[3386,33,"শ্রীপুর"],[6486,64,"সাপাহার"],[8786,87,"শ্যামনগর"],[9086,90,"শুল্লা"],[9486,94,"রানীশংকাইল"],[1987,19,"নাঙ্গলকোট"],[5487,54,"শিবচর"],[5787,57,"মেহেরপুর সদর"],[7587,75,"নোয়াখালী সদর"],[7987,79,"স্বরূপকাঠি"],[8487,84,"রাঙ্গামাটি সদর"],[1088,10,"শেরপুর"],[3288,32,"সাঘাটা"],[7088,70,"শিবগঞ্জ"],[8988,89,"শেরপুর সদর"],[389,3,"রোয়াংছড়ি"],[8889,88,"তাড়াশ"],[9089,90,"সুনামগঞ্জ সদর"],[9510,94,"রুহিয়া"],[1290,12,"নাসিরনগর"],[2290,22,"টেকনাফ"],[2990,29,"সালথা"],[4190,41,"শার্শা"],[7790,77,"তেঁতুলিয়া"],[7990,79,"জিয়ানগর"],[8790,87,"তালা"],[8990,89,"শ্রীবর্দি"],[391,3,"রুমা"],[991,9,"তজুমুদ্দিন"],[3291,32,"সুন্দরগঞ্জ"],[3591,35,"টুংগীপাড়া"],[6991,69,"সিংড়া"],[4892,48,"তারাইল"],[8592,85,"তারাগঞ্জ"],[9092,90,"তাহিরপুর"],[9501,4,"তালতলী"],[694,6,"উজিরপুর"],[1094,10,"শিবগঞ্জ"],[1294,12,"সরাইল"],[1994,19,"তিতাস"],[2294,22,"উখিয়া"],[3094,30,"সোনাগাজী"],[4794,47,"তেরখাদা"],[4994,49,"উলিপুর"],[5094,50,"মিরপুর"],[5994,59,"টংগীবাড়ী"],[6194,61,"ত্রিশাল"],[8194,81,"তানোর"],[8694,86,"জাজিরা"],[8894,88,"উল্লাপাড়া"],[9194,91,"জকিগঞ্জ"],[9494,94,"ঠাকুরগাঁও সদর"],[395,3,"থান্‌চি"],[1095,10,"সোনাতলা"],[1395,13,"শাহরাস্তি"],[5595,55,"শ্রীপুর"],[7895,78,"পটুয়াখালী সদর"],[9395,93,"টাঙ্গাইল সদর"],[9500,78,"রাঙ্গাবালি "]],"unions":[[480000,4800,"কিশোরগঞ্জ সিটি কর্পোরেশন"],[13410,134,"বাহিরদিয়া-মানসা"],[16010,160,"বহরবুনিয়া"],[17310,173,"বাইনতলা"],[61010,610,"বানারীপাড়া"],[69410,694,"বামরাইল"],[106710,1067,"ভাতগ্রাম"],[109510,1095,"বালুয়া "],[153710,1537,"বুড়িশ্চর"],[154710,1547,"আমিরাবাদ"],[193110,1931,"আলকরা"],[194010,1940,"বড়শালঘর"],[198110,1981,"আকুবপুর"],[199410,1994,"বলরামপুর"],[221610,2216,"বদরখালী"],[261410,2614,"আমতা"],[267210,2672,"সাভার"],[290310,2903,"আলফাডাংগা"],[295610,2956,"বাগাট"],[299010,2990,"আটঘর"],[323010,3230,"দরবস্ত"],[333210,3332,"কালিয়াকৈর"],[355810,3558,"ভাবড়াশুর"],[387410,3874,"আওলাই"],[398510,3985,"আওনা"],[410410,4104,"বাঘুটিয়া"],[414710,4147,"আরবপুর"],[416110,4161,"ভোজগাতী"],[441410,4414,"ভায়না"],[443310,4433,"বারবাজার"],[447110,4471,"আজমপুর"],[448010,4480,"আবাইপুর"],[471710,4717,"বাজুয়া"],[475310,4753,"আমাদী"],[497710,4977,"বিদ্যানন্দ"],[520210,5202,"ভাদাই"],[545410,5454,"বাহাদুরপুর"],[556610,5566,"বাবুখালী"],[559510,5595,"আমলসার"],[574710,5747,"বামন্দী"],[586510,5865,"ভুকশিমইল"],[588010,5880,"ফতেপুর"],[592410,5924,"বালুয়াকান্দি"],[611610,6116,"বাঘবেড়"],[640310,6403,"আহসানগঞ্জ"],[640610,6406,"আধাইপুর"],[642810,6428,"আগ্রাদ্বিগুন"],[646910,6469,"বাহাদুরপুর"],[648510,6485,"বড়গাছা"],[686410,6864,"আমীরগঞ্জ"],[687610,6876,"আয়ুবপুর"],[703710,7037,"আলী নগর"],[708810,7088,"বিনোদপুর"],[725610,7256,"ফতেপুর"],[726310,7263,"বড়কাশিয়া-বিরামপুর"],[750710,7507,"আলাইয়ার পুর"],[752110,7521,"চরএলাহী"],[763310,7633,"বনওয়ারীনগর"],[783810,7838,"আদাবাড়িয়া"],[785210,7852,"আলীপুর"],[786610,7866,"বালিয়াতলী"],[789510,7895,"আউলিয়াপুর"],[797610,7976,"দীর্ঘা"],[840710,8407,"আমতলী"],[888910,8889,"বারুহাস"],[908910,9089,"কুরবান নগর"],[909210,9092,"বালিজুরী"],[912010,9120,"অলংকারী"],[914110,9141,"আলীর গাঁও"],[934710,9347,"কালিহাতী"],[937610,9376,"বেকড়া আটগ্রাম"],[940810,9408,"আমজানখোর"],[949575,4740,"আড়ংঘাটা"],[949686,9511,"বদরখালী"],[949708,9514,"আকুবপুর"],[708811,7088,"চককীর্ত্তি"],[720411,7204,"বানিয়াজান"],[720911,7209,"আসমা"],[724011,7240,"বড়খাপন"],[724711,7247,"আশুজিয়া"],[736411,7364,"চাপড়া সরমজানী"],[752111,7521,"চর  ফকিরা"],[762211,7622,"ছাইকোলা"],[777311,7773,"অমরখানা"],[783811,7838,"বগা"],[785711,7857,"আমখোলা"],[786611,7866,"চাকামইয়া"],[789511,7895,"বদরপুর"],[791411,7914,"ভান্ডারিয়া"],[813111,8131,"দেলুয়াবাড়ী"],[840711,8407,"বাঘাইছড়ি"],[863611,8636,"আলাওলপুর"],[866511,8665,"ভোজেশ্বর"],[878611,8786,"আটুলিয়া"],[879011,8790,"ধানদিয়া"],[898811,8988,"বাজিত খিলা"],[902311,9023,"ভাতগাঁও"],[902711,9027,"দরগাপাশা"],[910811,9108,"বালাগঞ্জ"],[911711,9117,"আলী নগর"],[912711,9127,"ইসলামপুর পশ্চিম"],[930911,9309,"বাসাইল"],[932311,9323,"আটিয়া"],[949564,1975,"ভাওরখোলা"],[949653,9506,"ডাসার"],[949666,9507,"জালালাবাদ"],[949672,9141,"বিছানাকান্দি"],[949709,9514,"আন্দিকোট"],[16011,160,"বলইবুনিয়া"],[17311,173,"বাঁশতলী"],[44711,447,"বেতাগী সানকিপুর"],[48511,485,"চরদুয়ানী"],[66911,669,"বাটামারা"],[91811,918,"ওয়েস্টার্ন পাড়া"],[92511,925,"আবুবকরপুর"],[104011,1040,"বালিয়াদিঘী"],[108111,1081,"ভেলাবাড়ী"],[109411,1094,"আটমুল"],[134511,1345,"বালিথুবা (পঃ)"],[134711,1347,"আলগী দূর্গাপুর(উত্তর)"],[137911,1379,"বাগানবাড়ী"],[150811,1508,"বাহারছড়া"],[153311,1533,"আবদুল্লাহপুর"],[153711,1537,"ছিবাতলী"],[157411,1574,"বাগোয়ান"],[157811,1578,"আমানউল্ল্যাহ"],[182311,1823,"আলোকদিয়া"],[183111,1831,"দামুড়হুদা"],[190911,1909,"আড্ডা"],[191811,1918,"বাকশীমুল"],[194011,1940,"ইউসুফপুর"],[198111,1981,"আন্দিকোট"],[198711,1987,"আদ্রা দক্ষিণ"],[224911,2249,"বড় মহেশখালী"],[225611,2256,"বারবাকিয়া"],[261411,2614,"বাইশাকান্দা"],[263811,2638,"আগানগর"],[266211,2662,"আগলা"],[271011,2710,"বিনাইল"],[299011,2990,"বল্লভদী"],[322111,3221,"এরেন্ডাবাড়ী"],[323011,3230,"ফুলবাড়ী"],[329111,3291,"বামনডাংগা"],[330011,3300,"গাজীপুর সিটি কর্পোরেশন"],[353211,3532,"বোড়াশী"],[354311,3543,"বেথুড়ী"],[355811,3558,"বহুগ্রাম"],[360511,3605,"বাহুবল"],[361111,3611,"বানিয়াচং উত্তর পূর্ব"],[390711,3907,"বগারচর"],[395811,3958,"আদার ভিটা"],[414711,4147,"বসুন্দিয়া"],[416111,4161,"চালুয়াহাটি"],[441911,4419,"দোগাছি"],[447111,4471,"বাঁশবাড়িয়া"],[471211,4712,"আমিরপুর"],[473011,4730,"আটলিয়া"],[475311,4753,"বাগালী"],[480211,4802,"আদমপুর"],[485411,4854,"ছয়সূতী"],[485911,4859,"বৈরাটী"],[490911,4909,"অষ্টমীরচর"],[496111,4961,"বল্লভেরখাস"],[497911,4979,"বন্দবেড়"],[503911,5039,"আদাবাড়িয়া"],[515811,5158,"বামনী"],[520211,5202,"ভেলাবাড়ী"],[544011,5440,"আলী নগর"],[545411,5454,"ছিলারচর"],[548711,5487,"বন্দরখোলা"],[558511,5585,"আড়পাড়া"],[562211,5622,"বালিয়াখোড়া"],[562811,5628,"আজিমনগর"],[564611,5646,"বেতিলা-মিতরা"],[567811,5678,"আরুয়া"],[586511,5865,"বরমচাল"],[597411,5974,"বালুচর"],[598411,5984,"আটপাড়া"],[599411,5994,"আবদুল্লাপুর"],[612011,6120,"আছিম পাটুলী"],[612211,6122,"বারবাড়ীয়া"],[613111,6131,"আঠারবাড়ী"],[618111,6181,"বালিয়া"],[657611,6576,"আউড়িয়া"],[680711,6807,"আমলাব"],[60712,607,"ভরপাশা"],[91812,918,"আলী নগর"],[108112,1081,"বোহাইল"],[123312,1233,"আড়াইসিধা"],[128512,1285,"বড়িকান্দি"],[150812,1508,"বৈলছড়ি"],[156112,1561,"আশিয়া"],[157412,1574,"বিনাজুরি"],[158212,1582,"আমিলাইশ"],[190912,1909,"আদ্রা"],[193312,1933,"বাঘমারা উত্তর"],[197512,1975,"বড়কান্দা"],[221612,2216,"বমুবিলছড়ি"],[302512,3025,"দাগনভূঁঞা"],[322412,3224,"বাদীয়াখালী"],[329112,3291,"বেলকা"],[448012,4480,"বগুড়া"],[496112,4961,"বামনডাংগা"],[544012,5440,"বালিগ্রাম"],[612212,6122,"চর আলগী"],[618112,6181,"বালিখা"],[644712,6447,"ভালাইন"],[647512,6475,"আকবরপুর"],[686412,6864,"আদিয়াবাদ"],[699112,6991,"চামারী"],[721812,7218,"বাকল জোড়া"],[736412,7364,"চড়াইখোলা"],[750712,7507,"আমানউল্যাপুর"],[772512,7725,"বড়শশী"],[827612,8276,"আলীপুর"],[861412,8614,"আর্শিনগর"],[866512,8665,"ভূমখাড়া"],[869412,8694,"বড় গোপালপুর"],[886712,8867,"বেলতৈল"],[889412,8894,"বাংগালা"],[893712,8937,"ধানশাইল"],[934712,9347,"বাল্লা"],[937612,9376,"ভাদ্রা"],[949530,9504,"বাঘমারা দক্ষিণ"],[949569,6155,"বালিখা"],[949578,3611,"বানিয়াচং উত্তর পশ্চিম"],[949595,1918,"ভারেল্লা দক্ষিণ"],[949608,1807,"আইলহাঁস"],[949636,4243,"ঠডুট"],[949637,9141,"মধ্য জাফলং"],[949639,1040,"সুখান পুকুর"],[949640,314,"জামছড়ি"],[949641,9494,"সেনুয়া"],[949642,9385,"হাতেয়া রাজবাড়ি"],[949644,1823,"গড়াইটুপি"],[949646,1823,"জামালগঞ্জ উত্তর"],[949648,5787,"বরাদি"],[949649,925,"ওমরপুর"],[949650,965,"কলাতলি"],[949652,7895,"মৌকরন"],[949654,9506,"বালিগ্রাম"],[949734,9510,"সেনুয়া"],[723813,7238,"চাকুয়া"],[724713,7247,"বলাইশিমুল"],[727413,7274,"আমতলা"],[728313,7283,"আগিয়া"],[731213,7312,"বালাপাড়া"],[733613,7336,"বালাগ্রাম"],[758013,7580,"অর্জুন তলা"],[758313,7583,"অম্বর নগর"],[762213,7622,"বিলচলন"],[770413,7704,"আলোয়াখোয়া"],[779013,7790,"বাংলাবান্ধা"],[787613,7876,"আমড়াগাছিয়া"],[789513,7895,"ছোটবিঘাই"],[815313,8153,"বাকশিমইল"],[818213,8182,"বানেশ্বর"],[845813,8458,"আটারকছড়া"],[848713,8487,"বন্দুকভাংগা"],[874313,8743,"চন্দনপুর"],[874713,8747,"ভাড়াশিমলা"],[878213,8782,"আগরদাড়ী"],[881113,8811,"বড়ধুল"],[886113,8861,"ব্রহ্মগাছা"],[898813,8988,"বলাইর চর"],[902313,9023,"ছাতক"],[905013,9050,"বেহেলী"],[910813,9108,"বোয়ালজুর"],[912713,9127,"ইসলামপুর (পূর্ব)"],[913813,9138,"পশ্চিম আমুড়া"],[915913,9159,"বড়চতুল"],[931913,9319,"অর্জুনা"],[936613,9366,"আজগানা"],[938513,9385,"বহেড়াতৈল"],[945113,9451,"আমগাঁও"],[949413,9494,"আখানগর"],[949531,9504,"বাঘমারা উত্তর"],[949546,7866,"চম্পাপুর"],[949566,6155,"বানিহালা"],[949612,2956,"আড়পাড়া"],[949638,9141,"গোয়াইনঘাট সদর"],[949647,5787,"শ্যামপুর"],[949655,9506,"গোপালপুর"],[949681,9510,"আখানগর"],[949702,9513,"বাগানবাজার"],[949710,9514,"বাংগরা (পূর্ব)"],[40913,409,"আমতলী"],[60213,602,"বাগধা"],[60313,603,"আগরপুর"],[60713,607,"চরাদি"],[63613,636,"বড়জালিয়া"],[66213,662,"আলিমাবাদ"],[92513,925,"আবদুল্লাহপুর"],[100613,1006,"আদমদীঘি"],[103313,1033,"চামরুল"],[105413,1054,"বীরকেদার"],[128513,1285,"বিদ্যাকুট"],[129413,1294,"অরুয়াইল"],[134513,1345,"বালিথুবা (পূর্ব)"],[135813,1358,"আশ্রাফপুর"],[137913,1379,"ফরাজীকান্দি"],[151813,1518,"বৈলতলী"],[153313,1533,"বাগানবাজার"],[154713,1547,"আধুনগর"],[157813,1578,"আজিমপুর"],[180713,1807,"বেলগাছী"],[192713,1927,"কেরণখাল"],[197413,1974,"বাইশগাঁও"],[198113,1981,"বাংগরা (পূর্ব)"],[224513,2245,"আলী আকবর ডেইল"],[226613,2266,"চাকমারকূল"],[261813,2618,"বিলাসপুর"],[263813,2638,"বাস্তা"],[266213,2662,"বক্সনগর"],[271213,2712,"ভোগনগর"],[271713,2717,"আজিমপুর"],[272113,2721,"আটগাঁও"],[273013,2730,"আব্দালপুর"],[274713,2747,"আলী হাট"],[276913,2769,"ভাদুরিয়া"],[291013,2910,"আলগী"],[294713,2947,"আলিয়াবাদ"],[304113,3041,"আমজাদহাট"],[326713,3267,"বরিশাল"],[328213,3282,"বনগ্রাম"],[328813,3288,"ভরতখালী"],[333213,3332,"আটাবহ"],[333613,3336,"বারিষাব"],[353213,3532,"বৌলতলী"],[354313,3543,"ফুকরা"],[355113,3551,"আমতলী"],[360213,3602,"আজমিরীগঞ্জ"],[362613,3626,"আহমদাবাদ"],[366813,3668,"বামৈ"],[367713,3677,"আউশকান্দি"],[392913,3929,"বেলগাছা"],[393613,3936,"বাঁশচড়া"],[419013,4190,"বাগআচঁড়া"],[427313,4273,"ভৈরবপাশা"],[428413,4284,"বড়ইয়া"],[441913,4419,"ফুরসান্দি"],[444213,4442,"বলুহর"],[467013,4670,"আমতলী"],[471713,4717,"বানিশান্তা"],[473013,4730,"ভান্ডারপাড়া"],[477513,4775,"আইজগান্তি"],[479413,4794,"আজগড়া"],[482713,4827,"আড়াই বাড়িয়া"],[484213,4842,"বারঘরিয়া"],[484513,4845,"আচমিতা"],[485913,4859,"ঢাকী"],[489213,4892,"দামিহা"],[490613,4906,"আন্ধারীঝাড়"],[491813,4918,"বড়ভিটা"],[501513,5015,"বাহাদুরপুর"],[503913,5039,"আড়িয়া"],[509413,5094,"আমবাড়ীয়া"],[514313,5143,"ভাঙ্গা খাঁ"],[516513,5165,"ভাদুর"],[517313,5173,"বড়খেরী"],[527013,5270,"বাউরা"],[548013,5480,"আমগ্রাম"],[548713,5487,"বাঁশকান্দি"],[564613,5646,"আটিগ্রাম"],[581413,5814,"বড়লেখা"],[586513,5865,"ভাটেরা"],[587413,5874,"আখাইল কুড়া"],[594413,5944,"বেজগাঁও"],[597413,5974,"বাসাইল"],[598413,5984,"বাঘড়া"],[613113,6131,"বড়হিত"],[617213,6172,"আচারগাঁও"],[618113,6181,"বানিহালা"],[619413,6194,"আমিরাবাড়ী"],[644713,6447,"ভারশোঁ"],[646013,6460,"বক্তারপুর-"],[652813,6528,"বাবরা-হাচলা"],[657613,6576,"বাঁশগ্রাম"],[680713,6807,"বাজনাব"],[694113,6941,"বিয়াঘাট"],[91814,918,"বাপ্তা"],[92514,925,"অধ্যক্ষ নজরুল নগর"],[120414,1204,"আয়ুবপুর"],[123314,1233,"আশুগঞ্জ"],[129014,1290,"বুড়িশ্বর"],[153314,1533,"বক্তপুর"],[158214,1582,"এওচিয়া"],[322414,3224,"বল্লামঝড়"],[367714,3677,"বাউশা"],[411114,4111,"চৌগাছা"],[499414,4994,"বেগমগঞ্জ"],[509414,5094,"আমলা"],[514314,5143,"বশিকপুর"],[516514,5165,"ভাট্টা"],[562814,5628,"বাল্লা"],[578714,5787,"আমদহ"],[587414,5874,"আমতৈল"],[611314,6113,"ভালুকা"],[646014,6460,"বলিহার"],[652814,6528,"বড়নাল-ইলিয়াছাবাদ"],[686414,6864,"অলিপুরা"],[733614,7336,"ডাউয়াবাড়ী"],[772514,7725,"বেংহারী বনগ্রাম"],[827614,8276,"বানীবহ"],[869414,8694,"বড়কান্দি"],[886714,8867,"গালা"],[889414,8894,"বড়হর"],[902314,9023,"চর মহল্লা"],[911714,9117,"মুল্লাপুর"],[934714,9347,"বাংড়া"],[937614,9376,"ভাড়াশিমলা"],[949414,9494,"আকচা"],[949559,1987,"আদ্রা উত্তর"],[949643,9385,"বড় চাওনা"],[949645,1823,"জামালগঞ্জ সদর"],[949656,9506,"নবগ্রাম"],[949693,9512,"বশিকপুর"],[699115,6991,"ছাতারদিঘী"],[727415,7274,"চল্লিশা"],[728315,7283,"বৈরাটী"],[753615,7536,"বুড়ির চর"],[758315,7583,"আমিশা পাড়া"],[760515,7605,"চাঁদভা"],[761615,7616,"চাকলা"],[761915,7619,"অষ্টমনিষা"],[767215,7672,"আর/আতাইকুলা"],[786615,7866,"ডালবুগঞ্জ"],[794715,7947,"আমড়াজুড়ি"],[795815,7958,"আমড়াগাছিয়া"],[799015,7990,"বালিপাড়া"],[842115,8421,"আইবা ছড়া"],[861415,8614,"চরভাগা"],[870415,8704,"আনুলিয়া"],[872515,8725,"দেবহাটা"],[874315,8743,"দেয়াড়া"],[874715,8747,"বিষ্ণুপুর"],[878615,8786,"ভুরুলিয়া"],[879015,8790,"ইসলামকাটি"],[885015,8850,"চর গিরিশ"],[893715,8937,"গৌরীপুর"],[898815,8988,"বেতমারী ঘুঘুরাকান্দি"],[899015,8990,"ভেলুয়া"],[913815,9138,"বাঘা"],[919415,9194,"বারহাল"],[932815,9328,"আনেহলা"],[936615,9366,"আনাইতারা"],[948615,9486,"বাচোর"],[949415,9494,"আউলিয়াপুর"],[949614,9141,"পশ্চিম আলীর গাঁও"],[949621,5994,"বালিগাও"],[949657,9506,"কাজীবাকাই"],[949676,9509,"আউলিয়াপুর"],[11415,114,"চরবানিয়ারী"],[13815,138,"বাধাল"],[31415,314,"বান্দরবান সদর"],[35115,351,"আজিজনগর"],[40915,409,"আরপাংগাশিয়া"],[60215,602,"বাকাল"],[66215,662,"আন্দারমানিক"],[92515,925,"আমিনাবাদ"],[102715,1027,"ভান্ডারবাড়ি"],[109415,1094,"বিহার"],[135815,1358,"বিতারা"],[137915,1379,"দুর্গাপুর"],[139515,1395,"চিতোষী (পূর্ব)"],[150415,1504,"আনোয়ারা"],[156115,1561,"বরলিয়া"],[157015,1570,"বেতাগী সানকিপুর"],[180715,1807,"বারদী"],[191812,1918,"ভারেল্লা উত্তর"],[192715,1927,"বারেরা"],[193115,1931,"বাতিশা"],[195415,1954,"আছাদপুর"],[226615,2266,"ফতেখাঁরকুল"],[229015,2290,"বাহারছড়া"],[229415,2294,"হলদিয়া পালং"],[267215,2672,"আমিন বাজার"],[273015,2730,"আলোক ডিহী"],[275615,2756,"ডাবোর"],[276015,2760,"আলোক ঝাড়ী"],[291015,2910,"আজিমনগর"],[291815,2918,"বোয়ালমারী"],[294715,2947,"অম্বিকাপুর"],[298415,2984,"আকটেরচর"],[309415,3094,"আমিরাবাদ"],[333415,3334,"বাহাদুরসাদী"],[353215,3532,"চন্দ্রদিঘলিয়া"],[355115,3551,"বান্দাবাড়ী"],[381315,3813,"গোপীনাথপুর"],[386115,3861,"আলমপুর"],[392915,3929,"চর গোয়ালিনী"],[410915,4109,"বাসুয়াড়ী"],[424315,4243,"আমুয়া"],[427315,4273,"দপদপিয়া"],[441915,4419,"গান্না"],[464315,4643,"বাবুছড়া"],[464915,4649,"ভাইবোনছড়া"],[466515,4665,"ক্যায়াংঘাট"],[487915,4879,"বুরুদিয়া"],[514315,5143,"ভবানীগঞ্জ"],[517315,5173,"চর আবদুলাহ"],[523315,5233,"বড় খাতা"],[527015,5270,"বুড়িমারী"],[548715,5487,"বহেরাতলা দক্ষিণ"],[564615,5646,"ভাড়ারিয়া"],[581415,5814,"বর্ণি"],[588315,5883,"আশীদ্রোন"],[594415,5944,"বৌলতলী"],[612315,6123,"অচিন্তপুর"],[617215,6172,"বীরবেতাগৈর"],[619415,6194,"বৈলর"],[645015,6450,"ভীমপুর"],[647915,6479,"ছাওড়"],[652815,6528,"বাঐসোনা"],[655215,6552,"দিঘলিয়া"],[670615,6706,"বন্দর"],[686315,6863,"চরসিন্দুর"],[92116,921,"বড়মানিকা"],[92916,929,"ভবানীপুর"],[95416,954,"বদরপুর"],[108516,1085,"আমরুল"],[158616,1586,"বাঁশবাড়িয়া"],[221616,2216,"বড়ইতলী"],[276416,2764,"আস্করপুর"],[277716,2777,"বেলাইচন্ডী"],[299016,2990,"ভাওয়াল"],[323016,3230,"গুমানীগঞ্জ"],[355816,3558,"বাঁশবাড়িয়া"],[367116,3671,"আদাঐর"],[416116,4161,"ঢাকুরিয়া"],[476416,4764,"চাঁদখালী"],[484916,4849,"বিন্নাটি"],[499416,4994,"বজরা"],[507116,5071,"বাগুলাট"],[507916,5079,"আব্দালপুর"],[616516,6165,"বড়গ্রাম"],[686416,6864,"বাঁশগাড়ী"],[765516,7655,"আতাইকুলা"],[827316,8273,"বাহাদুরপুর"],[850316,8503,"কালুপাড়া"],[852716,8527,"আলম বিদিতর"],[857616,8576,"বড় আলমপুর"],[878216,8782,"আলীপুর"],[887816,8878,"বাগবাটী"],[706617,7066,"আলাতুলী"],[708817,7088,"দাইপুকুরিয়া"],[721817,7218,"বিরিশিরি"],[731517,7315,"বামুনিয়া"],[734517,7345,"বাহাগিলী"],[751017,7510,"বদল কোট"],[758317,7583,"বারগাঁও"],[765517,7655,"ভাঁড়ারা"],[767217,7672,"ভুলবাড়ীয়া"],[768317,7683,"আহম্মদপুর"],[795817,7958,"বড়মাছুয়া"],[798017,7980,"দুর্গাপুর"],[798717,7987,"আটঘর-কুড়িয়ানা"],[820717,8207,"বহরপুর"],[854917,8549,"চন্দনপাট"],[855817,8558,"বালুয়া মাশিমপুর"],[857317,8573,"অন্নদানগর"],[861417,8614,"চর কুমারিয়া"],[866917,8669,"আঙ্গারিয়া"],[870417,8704,"আশাশুনি"],[885017,8850,"চালিতা ডাঙ্গা"],[887817,8878,"বহুলী"],[893717,8937,"হাতিবান্দা"],[896717,8967,"বানেশ্বরদী"],[901817,9018,"দক্ষিণ বাদাঘাট"],[902917,9029,"ভাটিপাড়া"],[904717,9047,"আশার কান্দি"],[912717,9127,"ইছাকলস"],[913817,9138,"ভাদেশ্বর"],[932817,9328,"দেউলাবাড়ী"],[933817,9338,"আলমনগর"],[949417,9494,"বেগুনবাড়ী"],[949549,4979,"চর শৌলমারী"],[10817,108,"বারুইপাড়া"],[15617,156,"আটজুড়ি"],[16017,160,"বেংহারী বনগ্রাম"],[17317,173,"ভোজপাতিয়া"],[42817,428,"আয়লা পাতাকাটা"],[104017,1040,"দক্ষিণপাড়া"],[108517,1085,"আড়িয়া"],[108817,1088,"ভবানীপুর"],[121317,1213,"বাসুদেব"],[129017,1290,"ভলাকুট"],[134517,1345,"চরদুঃখিয়া (পূর্ব)"],[137917,1379,"ফতেপুর(পূর্ব)"],[151217,1512,"আহল্লা করলডেংগা"],[153717,1537,"চিকনদন্ডি"],[157017,1570,"চন্দ্রঘোনা"],[194017,1940,"মোহনপুর"],[197217,1972,"বাকই"],[197417,1974,"বিপুলাসার"],[198717,1987,"বাংগড্ডা"],[199417,1994,"ভিটিকান্দি"],[261417,2614,"বালিয়া"],[263817,2638,"হযরতপুর"],[271217,2712,"মরিচা"],[276417,2764,"আউলিয়াপুর"],[276917,2769,"বিনোদ নগর"],[277717,2777,"চন্ডিপুর"],[328217,3282,"ভাতগ্রাম"],[333417,3334,"বক্তারপুর"],[333617,3336,"চাঁনপুর"],[353217,3532,"দুর্গাপুর"],[367117,3671,"বাঘাসুরা"],[384717,3847,"আমদই"],[391517,3915,"বাহাদুরাবাদ"],[393617,3936,"ঘোড়াধাপ"],[396117,3961,"আদ্রা"],[411117,4111,"ধুলিয়ানী"],[413817,4138,"বিদ্যানন্দকাটি"],[419017,4190,"বাহাদুরপুর"],[424017,4240,"বাসন্ডা"],[447117,4471,"ফতেপুর"],[467017,4670,"বড়নাল"],[474017,4740,"বারাকপুর"],[480617,4806,"বলিয়ার্দী"],[483317,4833,"বাদলা"],[484217,4842,"দেহুন্দা"],[484917,4849,"বৌলাই"],[495217,4952,"বেলগাছা"],[506317,5063,"আমবাড়ীয়া"],[507117,5071,"চাঁনপুর"],[507917,5079,"আইলচারা"],[523917,5239,"ভোটমারী"],[545417,5454,"ধুরইল"],[561017,5610,"বাচামারা"],[568217,5682,"বলধারা"],[585617,5856,"আদমপুর"],[586517,5865,"ব্রাহ্মন বাজার"],[611317,6113,"ভরাডোবা"],[612017,6120,"বাক্‌তা"],[612417,6124,"আমতৈল"],[616517,6165,"বাঁশাটী"],[647517,6475,"আমাইড়"],[648617,6486,"আইহাই"],[694417,6944,"আড়বাব"],[108518,1085,"আশেকপুর"],[126318,1263,"বাদৈর"],[128518,1285,"বীরগাঁও"],[132218,1322,"আশিকাটি"],[134918,1349,"বড়কূল (পূর্ব)"],[150818,1508,"চাম্বল"],[154718,1547,"বড়হাতীয়া"],[156118,1561,"বড়উঠান"],[157418,1574,"চিকদাইর"],[190918,1909,"আগানগর"],[191518,1915,"ব্রাক্ষ্মণ পাড়া"],[198118,1981,"বাংগরা (পশ্চিম)"],[224918,2249,"ছোট মহেশখালী"],[267218,2672,"আশুলিয়া"],[329118,3291,"চন্ডিপুর"],[361118,3611,"বানিয়াচং দক্ষিণ পূর্ব"],[448018,4480,"ধলহরাচন্দ্র"],[496118,4961,"বেরুবাড়ী"],[507918,5079,"আলমপুর"],[544018,5440,"বাঁশগাড়ী"],[548718,5487,"বহেরাতলা উত্তর"],[599415,5994,"আড়িয়ল"],[612218,6122,"দত্তের বাজার"],[612318,6123,"ভাংনামারী"],[618118,6181,"ভাইটকান্দি"],[655218,6552,"ইতনা"],[701818,7018,"ভোলাহাট"],[706618,7066,"বালিয়াডাংগা"],[736418,7364,"চওড়া বড়গাছা"],[824718,8247,"বোয়ালিয়া"],[850318,8503,"বিষ্ণুপুর"],[866518,8665,"বিঝারী"],[949522,9502,"বড়উঠান"],[949554,4138,"হাসানপুর"],[949598,9131,"কামালবাজার"],[949711,9514,"বাংগরা (পশ্চিম)"],[949718,9515,"দত্তের বাজার"],[705619,7056,"ফতেপুর"],[706619,7066,"বারঘরিয়া"],[731219,7312,"ডিমলা"],[731519,7315,"ভোগডাবুড়ী"],[751019,7510,"হাট পুকুরিয়া ঘাটলা বাগ"],[753619,7536,"হার্নি-চানন্দী"],[758019,7580,"বীজ বাগ"],[768319,7683,"দুলাই"],[773419,7734,"চিলাহাটী"],[785519,7855,"আঙ্গারিয়া"],[798719,7987,"বলদিয়া"],[820719,8207,"বালিয়াকান্দি"],[822919,8229,"ছোট ভাকলা"],[842519,8425,"বেতবুনিয়া"],[843619,8436,"চন্দ্রঘোনা"],[844719,8447,"বনযোগীছড়া"],[847519,8475,"বুড়ীঘাট"],[852719,8527,"বড়বিল"],[854919,8549,"দর্শনা"],[857319,8573,"ছাওলা"],[866919,8669,"বিনোদপুর"],[884419,8844,"ভদ্রঘাট"],[886119,8861,"চান্দাইকোনা"],[896719,8967,"চন্দ্রকোনা"],[902919,9029,"চরনারচর"],[904719,9047,"হলদিপর"],[915919,9159,"দক্ষিণ বাণীগ্রাম"],[919419,9194,"বারঠাকুরী"],[949599,4769,"আটরা গিলাতলা"],[949703,9513,"ভুজপুর"],[11419,114,"বড়বাড়িয়া"],[17719,177,"ধানসাগর"],[37319,373,"বাইশারী"],[38919,389,"আলেক্ষ্যং"],[39119,391,"গ্যালেংগা"],[39519,395,"বলিপাড়া"],[42819,428,"বদরখালী"],[92119,921,"দেউলা"],[92519,925,"আসলামপুর"],[92919,929,"চরখলিফা"],[95419,954,"চরভুতা"],[99119,991,"বড় মলংচড়া"],[102719,1027,"চৌকিবাড়ী"],[105419,1054,"দুর্গাপুর"],[108119,1081,"চালুয়াবাড়ী"],[108519,1085,"চুপীনগর"],[108819,1088,"বিশালপুর"],[120219,1202,"আখাউড়া (দক্ষিণ)"],[129419,1294,"চুন্টা"],[150419,1504,"বৈরাগ"],[151219,1512,"আমুচিয়া"],[151819,1518,"বরকল"],[153319,1533,"ভুজপুর"],[156119,1561,"ভাটিখাইন"],[158619,1586,"বাড়বকুন্ড"],[185519,1855,"আন্দুলবাড়ীয়া"],[193119,1931,"চিওড়া"],[197519,1975,"চন্দনপুর"],[226619,2266,"গর্জনিয়া"],[271719,2717,"ভান্ডারা"],[274319,2743,"বুলাকীপুর"],[292119,2921,"চরভদ্রাসন"],[298419,2984,"ভাষাণচর"],[309419,3094,"বগাদানা"],[326719,3267,"বেতকাপা"],[328819,3288,"বোনারপাড়া"],[333219,3332,"বোয়ালী"],[359119,3591,"বর্ণি"],[362619,3626,"চুনারুঘাট"],[384719,3847,"বম্বু"],[386119,3861,"বড়তারা"],[393619,3936,"দিগপাইত"],[396119,3961,"চরবানি পাকুড়িয়া"],[410919,4109,"বন্দবিলা"],[413819,4138,"গৌরিঘোনা"],[424019,4240,"বিনয়কাঠী"],[466719,4667,"বাটনাতলী"],[467719,4677,"চেংগী"],[484519,4845,"বেংহারী বনগ্রাম"],[487919,4879,"চন্ডিপাশা"],[490619,4906,"ভুরুঙ্গামারী"],[490819,4908,"রাজিবপুর"],[495219,4952,"ভোগডাংগা"],[516519,5165,"ভোলাকোট"],[523319,5233,"ভেলাগুড়ি"],[527019,5270,"দহগ্রাম"],[548019,5480,"বদরপাশা"],[561019,5610,"বাঘুটিয়া"],[567019,5670,"বালিয়াটি"],[568219,5682,"বায়রা"],[578719,5787,"আমঝুপি"],[585619,5856,"আলী নগর"],[588319,5883,"ভুনবীর"],[619419,6194,"বালিপাড়া"],[645019,6450,"চান্দাশ"],[690919,6909,"বাগাতিপাড়া"],[694419,6944,"বিলমাড়ীয়া"],[37376,373,"সোনাইছড়ি"],[60720,607,"চরামদ্দি"],[132220,1322,"কল্যানপুর"],[134920,1349,"বড়কুল (পশ্চিম)"],[139520,1395,"চিতোষী (পঃ)"],[157820,1578,"বাউরিয়া"],[192720,1927,"মহিচাইল"],[195420,1954,"ভাষানিয়া"],[222420,2224,"ভারুয়াখালী"],[266220,2662,"বান্দুরা"],[291820,2918,"চাঁনপুর"],[302920,3029,"বালিগাঁও"],[354320,3543,"হাতিয়াড়া"],[443320,4433,"জামাল"],[473020,4730,"ধামালিয়া"],[503920,5039,"বোয়ালিয়া"],[514320,5143,"চন্দ্রগঞ্জ"],[525520,5255,"বড়বাড়ী"],[595620,5956,"আধোরা"],[597420,5974,"বয়রাগাদি"],[598420,5984,"বাড়ৈখালী"],[612420,6124,"ভূবনকুড়া"],[644720,6447,"বিষ্ণুপুর"],[657620,6576,"ভদ্রবিলা"],[675820,6758,"আলীরটেক"],[680720,6807,"বেলাব"],[686020,6860,"আলোকবালী"],[696320,6963,"বড় হরিশপুর"],[706620,7066,"চর অনুপনগর"],[724720,7247,"চিরাং"],[789520,7895,"ইটবাড়িয়া"],[811220,8112,"আউচপাড়া"],[827320,8273,"হাবাসপুর"],[878220,8782,"বৈকারী"],[898820,8988,"ভাতশালা"],[901820,9018,"ধনপুর"],[910820,9495,"বুরুঙ্গা বাজার"],[913820,9138,"বুধবারী বাজার"],[949597,6172,"চরবেতাগৈর"],[949603,2947,"চাঁদপুর"],[949669,9508,"দক্ষিণ বংশীকুন্ডা "],[949694,9512,"চন্দ্রগঞ্জ"],[703721,7037,"বাংগাবাড়ী"],[725621,7256,"গোবিন্দশ্রী"],[726321,7263,"বড়তলি-বানিহারী"],[733621,7336,"ধর্মপাল"],[758321,7583,"বজরা"],[758721,7587,"আন্ডারচর"],[761621,7616,"ঢালার চর"],[763921,7639,"দাশুড়িয়া"],[772521,7725,"বোদা"],[785221,7852,"বহরমপুর"],[797621,7976,"দেউলবাড়ী দোবড়া"],[811021,8110,"আড়ানী"],[827621,8276,"বরাট"],[852721,8527,"বেতগাড়ী"],[855821,8558,"বড়বালা"],[869421,8694,"বড় কৃষ্ণ নগর"],[882721,8827,"বাঘুটিয়া"],[886721,8867,"গাড়াদহ"],[888921,8889,"দেশীগ্রাম"],[889421,8894,"বড় পাংগাশী"],[903221,9032,"সুখাইড় রাজাপুর (দক্ষিণ)"],[903321,9033,"বোগলা বাজার"],[912021,9120,"বিশ্বনাথ"],[914121,9141,"ফতেপুর"],[932521,9325,"বলিভদ্র"],[933821,9338,"ধোপাকান্দি"],[934721,9347,"বীর বাসিন্দা"],[935721,9357,"আলোকদিয়া"],[937621,9376,"দপ্তিয়র"],[940821,9408,"বড়বাড়ী"],[949421,9494,"বালিয়া"],[949581,3644,"ব্রাহ্মণডোরা"],[949667,9507,"পোকখালী"],[949677,9509,"বালিয়া"],[13421,134,"বেতাগা"],[61021,610,"বাইশারী"],[69421,694,"বড়াকোঠা"],[91821,918,"চর সামাইয়া"],[96521,965,"৪নং দক্ষিন সাকুচিয়া"],[106721,1067,"ভাট্টা"],[129021,1290,"চাপরতলা"],[137921,1379,"এখলাছপুর"],[156121,1561,"ছনহরা"],[157021,1570,"রাজানগর"],[158221,1582,"বাজালিয়া"],[193621,1936,"উত্তর দাউদকান্দি"],[197521,1975,"চালিভাংগা"],[261821,2618,"কুসুমহাটি"],[290321,2903,"বানা"],[295621,2956,"ডুমাইন"],[322421,3224,"বোয়ালী"],[338621,3386,"বরমী"],[353221,3532,"গোবরা"],[367721,3677,"দেবপাড়া"],[387421,3874,"আটাপুর"],[398521,3985,"ভাটারা"],[410421,4104,"প্রেমবাগ"],[427321,4273,"কুলকাঠী"],[441421,4414,"চাঁনপুর"],[441921,4419,"ঘোরশাল"],[471721,4717,"লাউডোব"],[481121,4811,"আগানগর"],[497721,4977,"চাকিরপশার"],[509421,5094,"বহলবাড়ীয়া"],[548721,5487,"ভদ্রাসন"],[555721,5557,"আঠারখাদা"],[556621,5566,"বালিদিয়া"],[559521,5595,"দারিয়াপুর"],[562821,5628,"বলড়া"],[574721,5747,"ধানখোলা"],[587421,5874,"চাঁদনীঘাট"],[588021,5880,"কামারচাক"],[592421,5924,"বাউশিয়া"],[612421,6124,"বিলডোরা"],[640321,6403,"ভোঁপাড়া"],[640621,6406,"বদলগাছি"],[642821,6428,"আলমপুর"],[646021,6460,"বর্ষাইল-"],[646921,6469,"ভাবিচা"],[648521,6485,"একডালা"],[685221,6852,"বড়চাপা"],[686021,6860,"আমদিয়া"],[687621,6876,"বাঘাব"],[691521,6915,"বড়াইগ্রাম"],[128522,1285,"বিটঘর"],[132222,1322,"বাগাদী"],[155322,1553,"ধূম"],[195422,1954,"দুলালপুর"],[196722,1967,"আমড়াতলী"],[198122,1981,"চাপিতলা"],[221622,2216,"ভেওলা মাণিকচর"],[222422,2224,"চৌফলদন্ডী"],[267222,2672,"বেংহারী বনগ্রাম"],[296222,2962,"চর যশোরদী"],[302922,3029,"ধলিয়া"],[323022,3230,"হরিরামপুর"],[355822,3558,"বাটিকামারী"],[364422,3644,"গোপায়া"],[416122,4161,"দুর্বাডাঙ্গা"],[475322,4753,"দক্ষিণ বেদকাশী"],[480222,4802,"গুটগ্পৃম"],[499422,4994,"বুড়াবুড়ি"],[595622,5956,"বজ্রযোগিনী"],[612322,6123,"বোকাইনগর"],[618122,6181,"বিসকা"],[676822,6768,"ভোলাব"],[706622,7066,"চরবাগডাংগা"],[785722,7857,"বকুলবাড়িয়া"],[811022,8110,"বাজুবাঘা"],[811222,8112,"বড়বিহানালী"],[813422,8134,"বাসুদেবপুর"],[857622,8576,"বড় দরগা"],[949532,9504,"বাকই উত্তর"],[949561,9135,"উত্তর কুশিয়ারা"],[949574,6155,"বিসকা"],[949582,9505,"গোপায়া"],[949618,7976,"কলার দোয়ানিয়া"],[949674,1823,"মাখালডাঙ্গা"],[949687,9511,"ভেওলা মাণিকচর"],[949712,9514,"চাপিতলা"],[699123,6991,"চৌগ্রাম"],[708823,7088,"ধাইনগর"],[720423,7204,"দুওজ"],[720923,7209,"বারহাট্টা"],[724023,7240,"কাইলাটী"],[727423,7274,"দক্ষিণ বিশিউরা"],[728323,7283,"বিশকাকুনী"],[738523,7385,"বাংগালীপুর"],[752123,7521,"চর হাজারী"],[754723,7547,"বাটইয়া"],[758723,7587,"অশ্বদিয়া"],[777323,7773,"চাকলাহাট"],[786623,7866,"মহিপুর"],[791423,7914,"ভিটাবাড়িয়া"],[811023,8110,"বাউসা"],[813123,8131,"পানানগর"],[840723,8407,"বঙ্গলতলী"],[842923,8429,"বিলাইছড়ি"],[847823,8478,"বাংগালহালিয়া ইউনিয়ন"],[854223,8542,"হারাগাছ"],[854923,8549,"হরিদেবপুর"],[862523,8625,"দারুল আমান"],[863623,8636,"গোসাইরহাট"],[874323,8743,"লাংগলঝাড়া"],[874723,8747,"চাম্পাফুল"],[878623,8786,"বুড়িগোয়ালীনি"],[879023,8790,"জালালপুর"],[882723,8827,"ঘোরজান"],[903223,9032,"চামরদানী"],[908623,9086,"আটগাঁও"],[913523,9135,"ফেঞ্চুগঞ্জ"],[932323,9323,"দেলদুয়ার"],[936623,9366,"বহুরিয়া"],[948223,9482,"বৈরচুনা"],[949504,6955,"বিপ্রবেলঘরিয়া"],[949704,9513,"দাঁতমারা"],[15823,158,"চাঁদপাই"],[16023,160,"বাড়ৈখালী"],[40923,409,"আঠারগাছিয়া"],[41923,419,"বামনা"],[44723,447,"বিবিচিনি"],[48523,485,"কাকচিড়া"],[63223,632,"বার্থী"],[66223,662,"ভাষানচর"],[66923,669,"চরকালেখা"],[96523,965,"হাজির হাট"],[102023,1020,"এরুলিয়া"],[109423,1094,"বুড়িগঞ্জ"],[120423,1204,"দড়িয়াদৌলত"],[134523,1345,"চরদুঃখিয়া (পঃ)"],[134723,1347,"আলগীদূর্গাপুর(দক্ষিণ)"],[135823,1358,"গোহট (উত্তর )"],[137923,1379,"গজরা"],[153323,1533,"দাঁতমারা"],[153723,1537,"দক্ষিন মাদার্শা"],[180723,1807,"বাংগাবাড়ী"],[182323,1823,"বেগমপুর"],[183123,1831,"পারকৃষ্ণপুর মদনা"],[192723,1927,"বরকরই"],[194023,1940,"বরকামতা"],[224923,2249,"ধলঘাটা"],[261423,2614,"ভাড়ারিয়া"],[271023,2710,"মুকুন্দপুর"],[273023,2730,"অমরপুর"],[294723,2947,"চরমাধবদিয়া"],[302923,3029,"ধর্মপুর"],[305123,3051,"চিথলিয়া"],[322123,3221,"ফজলুপুর"],[355123,3551,"ঘাঘর"],[360523,3605,"ভাদেশ্বর"],[390723,3907,"বকসীগঞ্জ"],[392923,3929,"চরপুটিমারী"],[393623,3936,"ইটাইল"],[395823,3958,"বালিজুরী"],[414723,4147,"চাঁচড়া"],[447123,4471,"যাদবপুর"],[466123,4661,"বর্মাছড়ি"],[467023,4670,"বেলছড়ি"],[471223,4712,"বালিয়াডাংগা"],[480223,4802,"অষ্টগ্রাম সদর"],[485423,4854,"ফরিদপুর"],[487623,4876,"ছাতিরচর"],[490923,4909,"চিলমারী"],[497923,4979,"দাঁতভাংগা"],[514323,5143,"চর রমনী মোহন"],[515823,5158,"উত্তর চর আবাবিল"],[516523,5165,"চন্ডিপুর"],[517323,5173,"চর আলেকজান্ডার"],[523923,5239,"চলবলা"],[545423,5454,"দুধখালি"],[555723,5557,"বেরইল পলিতা"],[558523,5585,"বুনাগাতি"],[562223,5622,"বানিয়াজুরী"],[564623,5646,"দিঘী"],[567823,5678,"মহাদেবপুর"],[583523,5835,"ফুলতলা"],[595623,5956,"বাংলাবাজার"],[599423,5994,"আউটশাহী"],[612023,6120,"বালিয়ান"],[615223,6152,"আকুয়া"],[617223,6172,"চন্ডিপাশা"],[647923,6479,"গাংগুরিয়া"],[652823,6528,"হামিদপুর"],[655223,6552,"জয়পুর"],[670223,6702,"আড়াইহাজার"],[686023,6860,"চরদিঘলদী"],[686423,6864,"চান্দেরকান্দি"],[691523,6915,"চান্দাই"],[696323,6963,"বিপ্র বেলঘরিয়া"],[155324,1553,"দুর্গাপুর"],[156124,1561,"চরলক্ষ্যা"],[193324,1933,"বারপাড়া"],[364424,3644,"লস্করপুর"],[670424,6704,"বৈদ্যের বাজার"],[750724,7507,"বেগমগঞ্জ"],[811224,8112,"বাসুপাড়া"],[935724,9357,"অরণখোলা"],[949523,9502,"চরলক্ষ্যা"],[949588,9505,"লস্করপুর"],[721825,7218,"চন্ডিগড়"],[734525,7345,"বড়ভিটা"],[736425,7364,"গোড়গ্রাম"],[758725,7587,"বিনোদপুর"],[762225,7622,"ধন্থিয়া বামনগ্রাম"],[765525,7655,"চরতারাপুর"],[767225,7672,"ধোপাদহ"],[795825,7958,"বেতমোর-রাজপাড়া"],[798025,7980,"কদমতলা"],[813425,8134,"চর আষাড়িয়াদহ"],[827325,8273,"যশাই"],[850325,8503,"দামোদরপুর"],[859225,8592,"আলমপুর"],[861425,8614,"ছয়গাঁও"],[866525,8665,"চামটা"],[870425,8704,"বড়দল"],[885025,8850,"গান্ধাইল"],[887825,8878,"কালিয়া হরিপুর"],[893725,8937,"ঝিনাইগাতী"],[911725,9117,"চারখাই"],[913825,9138,"ঢাকা দক্ষিণ"],[932525,9325,"বানিয়াজান"],[932825,9328,"দেওপাড়া"],[934725,9347,"দশকিয়া"],[948225,9482,"ভোমরাদহ"],[949695,9512,"চর শাহী"],[10825,108,"বেমরতা"],[102025,1020,"ফাঁপোড়"],[108125,1081,"চন্দনবাইশা"],[134925,1349,"গন্ধব্যপুর (উত্তর)"],[137925,1379,"ইসলামাবাদ"],[150825,1508,"ছনুয়া"],[154725,1547,"চরম্বা"],[157025,1570,"হোসনাবাদ"],[157425,1574,"ডাবুয়া"],[157825,1578,"দীর্ঘাপাড়"],[190925,1909,"ভবানীপুর"],[193625,1936,"বিটেশ্বর"],[195425,1954,"জয়পুর"],[263825,2638,"কলাতিয়া"],[271225,2712,"মাহমুদপুর"],[273825,2738,"আলাদিপুর"],[276425,2764,"চেহেল গাজী"],[276925,2769,"দাউদপুর"],[277725,2777,"হাবড়া"],[291025,2910,"চুমুরদী"],[291825,2918,"চতুল"],[302925,3029,"ফরহাদনগর"],[328225,3282,"দামোদরপুর"],[329125,3291,"ছাপরহাটী"],[333025,3330,"বাড়ীয়া"],[333625,3336,"দুর্গাপুর"],[338625,3386,"গাজীপুর"],[361125,3611,"বানিয়াচং দক্ষিণ পশ্চিম"],[367125,3671,"বাহাড়া"],[381325,3813,"আক্কেলপুর"],[411125,4111,"হাকিমপুর"],[412325,4123,"বাকড়া"],[419025,4190,"বেনাপোল"],[448025,4480,"দিগনগর"],[464925,4649,"গোলাবাড়ি"],[480625,4806,"দিঘীর পাড়"],[483325,4833,"বড়িবাড়ি"],[484225,4842,"গুনধর"],[484925,4849,"চৌদ্দশত"],[496125,4961,"ভিতরবন্দ"],[506325,5063,"বেতবাড়ীয়া"],[507125,5071,"চাপড়া সরমজানী"],[507925,5079,"বারখাদা"],[514325,5143,"চর শাহী"],[544025,5440,"চরদৌলতখান"],[555725,5557,"বগিয়া"],[568225,5682,"চান্দহর"],[611325,6113,"বিরুনীয়া"],[612225,6122,"গফরগাঁও"],[615225,6152,"অষ্টধার"],[616525,6165,"দাওগাঁও"],[647525,6475,"দিবর"],[675825,6758,"বক্তাবলী"],[676825,6768,"ভুলতা"],[680725,6807,"বিন্নাবাইদ"],[686025,6860,"চিনিশপুর"],[123326,1233,"চর চারতলা"],[441926,4419,"হলিধানি"],[483326,4833,"চৌগাংগা"],[548726,5487,"ভান্ডারী কান্দি"],[670226,6702,"বিশনন্দী"],[696326,6963,"ব্রক্ষপুর"],[855826,8558,"বড় হযরতপুর"],[949426,9494,"বারগাঁও"],[949505,6955,"ব্রহ্মপুর"],[949678,9509,"বারগাঁও"],[949735,1349,"১৩ নং অলিপুর"],[949736,1202,"বরিশল"],[706627,7066,"দেবীনগর"],[723827,7238,"গাজীপুর"],[724727,7247,"দলপা"],[738527,7385,"বোতলাগাড়ী"],[754727,7547,"চাপরাশির হাট"],[770427,7704,"বলরামপুর"],[779027,7790,"ভজনপুর"],[785727,7857,"বড় বাইসদিয়া"],[787627,7876,"দেউলী সুবিদখালী"],[789527,7895,"জৈনকাঠী"],[815327,8153,"ধুরইল"],[817227,8172,"বড়গাছি"],[818227,8182,"বেলপুকুরিয়া"],[819427,8194,"বাধাইড়"],[845827,8458,"ভাসান্যাদম"],[848727,8487,"বালুখালী"],[854227,8542,"কাউনিয়া বালাপাড়া"],[878227,8782,"বল্লী"],[881127,8811,"বেলকুচি"],[882727,8827,"খাস কাউলিয়া"],[898827,8988,"চর মোচারিয়া"],[903327,9033,"দোয়ারা বাজার"],[905027,9050,"ভীমখালি"],[908927,9089,"গৌরারং-"],[910827,9495,"দয়ামীর"],[915327,9153,"চারিকাটা"],[931927,9319,"অলোয়া"],[938527,9385,"গজারিয়া"],[945127,9451,"বকুয়া"],[949509,9500,"বড়বাইশদিয়া"],[949524,9502,"চরপাথরঘাটা"],[15827,158,"বুড়িরডাংগা"],[35127,351,"ফাইতং"],[60327,603,"চাঁদপাশা"],[60727,607,"দাড়িয়াল"],[63627,636,"ধুলখোলা"],[100627,1006,"চম্পাপুর"],[103327,1033,"দুপচাঁচিয়া"],[104027,1040,"দূর্গাহাটা"],[128527,1285,"ইব্রাহিমপুর"],[132227,1322,"বালিয়া"],[155327,1553,"হাইতকান্দি"],[156127,1561,"চরপাথরঘাটা"],[157027,1570,"ইসলামপুর"],[180727,1807,"চিৎলা"],[198127,1981,"দারোরা"],[221627,2216,"চিরিংগা"],[224527,2245,"বড়ঘোপ"],[266227,2662,"বাহ্রা"],[267227,2672,"ভাকুর্তা"],[271222,2712,"বীরগণ্জ"],[272127,2721,"ছাতইল"],[296227,2962,"ডাংগী"],[304127,3041,"আনন্দপুর"],[323027,3230,"কামারদহ"],[354327,3543,"কাশিয়ানী"],[355827,3558,"দিগনগর"],[360227,3602,"বদলপুর"],[366827,3668,"বুল্লা"],[410427,4104,"সুন্দলী"],[416127,4161,"হরিদাসকাটি"],[428427,4284,"গালুয়া"],[444227,4442,"দোড়া"],[473027,4730,"ডমুরুয়া"],[476427,4764,"দেলুটি"],[477527,4775,"ঘাটভোগ"],[479427,4794,"বারাসাত"],[482727,4827,"গোবিন্দপুর"],[485927,4859,"ঘাগড়া"],[487627,4876,"দামপাড়া"],[489227,4892,"ধলা"],[491827,4918,"ভাংগামোড়"],[501527,5015,"বাহিরচর"],[503927,5039,"চিলমারী"],[527027,5270,"জগতবেড়"],[555727,5557,"চাউলিয়া"],[597427,5974,"চিত্রকোট"],[598427,5984,"ভাগ্যকুল"],[612327,6123,"ডৌহাখলা"],[615227,6152,"বয়ড়া"],[618127,6181,"বওলা"],[644727,6447,"গনেশপুর"],[657627,6576,"বিছালী"],[670427,6704,"বারদী"],[685227,6852,"চালাকচর"],[686427,6864,"চাঁনপুর"],[694127,6941,"চাপিলা"],[13828,138,"ধোপাখালী"],[15628,156,"চুনখোলা"],[42828,428,"বরগুনা"],[92128,921,"গংগাপুর"],[92528,925,"চর কলমী"],[92928,929,"চরপাতা"],[95428,954,"ধলীগৌর নগর"],[102728,1027,"চিকাশী"],[105428,1054,"জামগ্রাম"],[108828,1088,"গাড়ীদহ"],[120728,1207,"বুধন্তি"],[129428,1294,"কালিকচ্ছ"],[150428,1504,"বারখাইন"],[151228,1512,"চরনদ্বীপ"],[151828,1518,"বরমা"],[153328,1533,"পানানগর"],[155328,1553,"হিংগুলী"],[158628,1586,"বারৈয়ঢালা"],[193328,1933,"বেলঘর (উ‌ত্তর)"],[195428,1954,"চান্দের চর"],[226628,2266,"ঈদগড়"],[271728,2717,"বিরল"],[273828,2738,"বেতদিঘী"],[298428,2984,"চরবিষ্ণুপুর"],[309428,3094,"চর চান্দিয়া"],[326728,3267,"হরিনাথপুর"],[328828,3288,"ঘুড়িদহ"],[333228,3332,"চাপাইর"],[338628,3386,"গোসিংগা"],[359128,3591,"ডমুরুয়া"],[362628,3626,"দেওরগাছ"],[364428,3644,"লোকড়া"],[384728,3847,"ভাদসা"],[386128,3861,"বড়াইল"],[396128,3961,"দুরমুট"],[410928,4109,"দরাজহাট"],[413828,4138,"কেশবপুর"],[424028,4240,"গাবখান ধানসিড়ি"],[484528,4845,"চাঁনপুর"],[487928,4879,"চরফরাদী"],[490628,4906,"বলদিয়া"],[495228,4952,"ঘোগাদহ"],[515828,5158,"দক্ষিণ চর আবাবিল"],[523328,5233,"ডাউয়াবাড়ী"],[548028,5480,"বাজিতপুর"],[561028,5610,"চকমিরপুর"],[567028,5670,"বরাইদ"],[576028,5760,"বাগোয়ান"],[585628,5856,"ইসলামপুর (পূর্ব)"],[588328,5883,"কালাপুর"],[595628,5956,"চরকেওয়ার"],[619428,6194,"ধানীখোলা"],[645028,6450,"চেরাগপুর"],[694428,6944,"চংধুপইল"],[731228,7312,"গয়াবাড়ী"],[731528,7315,"বোড়াগাড়ী"],[750728,7507,"ছয়ানী"],[751028,7510,"খিল পাড়া"],[753628,7536,"চর ঈশ্বর"],[758028,7580,"ছাতার পাইয়া"],[768328,7683,"হাটখালি"],[773428,7734,"দন্ডপাল"],[798728,7987,"দৈহারী"],[813428,8134,"দেওপাড়া"],[857328,8573,"ইটাকুমারী"],[857628,8576,"ভেন্ডাবাড়ী"],[861428,8614,"চর সেনসাস"],[866928,8669,"চন্দ্রপুর"],[886128,8861,"ধামাই নগর"],[896728,8967,"চর অষ্টধর"],[902928,9029,"দিরাই সরমঙ্গল"],[919428,9194,"বীরশ্রী"],[935728,9357,"আউশনারা"],[949533,9504,"বেলঘর দক্ষিণ"],[949589,9505,"লোকড়া"],[696329,6963,"ছাতনি"],[708829,7088,"দূর্লভপুর"],[733629,7336,"গোলমুন্ডা"],[758529,7585,"চর আমান উল্যা"],[772529,7725,"চন্দনবাড়ী"],[783829,7838,"বাউফল"],[786629,7866,"ধুলাসার"],[827629,8276,"বসন্তপুর"],[869429,8694,"বিলাসপুর"],[886729,8867,"জালালপুর"],[889429,8894,"দুর্গানগর"],[915329,9153,"চিকনাগুল"],[934729,9347,"দুর্গাপুর"],[949534,9504,"বেলঘর উত্তর"],[949543,7990,"চন্ডিপুর"],[949547,9500,"মৌডুবী"],[15829,158,"চিলা"],[16029,160,"চিংড়াখালী"],[91829,918,"শিবপুর"],[129029,1290,"চাতলপাড়"],[153729,1537,"ধলই"],[155329,1553,"ইছাখালী"],[158229,1582,"চরতী"],[261429,2614,"চৌহাট"],[367729,3677,"দিঘলবাক"],[391529,3915,"চরআমখাওয়া"],[412329,4123,"গঙ্গানন্দপুর"],[414729,4147,"চুড়ামনকাটি"],[447129,4471,"কাজীরবেড়"],[509429,5094,"বারুইপাড়া"],[523929,5239,"চন্দ্রপুর"],[525529,5255,"গোকুন্ডা"],[545429,5454,"ঘটমাঝি"],[562829,5628,"বায়রা"],[581429,5814,"দক্ষিন শাহবাজপুর"],[583529,5835,"গোয়াল বাড়ী"],[587429,5874,"একাটুনা"],[612029,6120,"ভবানীপুর"],[615229,6152,"ভাবখালী"],[646029,6460,"বোয়ালিয়া"],[670229,6702,"ব্রাহ্মন্দী"],[686029,6860,"হাজীপুর"],[108530,1085,"গোহাইল"],[120430,1204,"পাহাড়িয়াকান্দি"],[134930,1349,"গন্ধব্যপুর(দক্ষিণ)"],[137930,1379,"জহিরাবাদ"],[156130,1561,"ধলঘাট"],[157030,1570,"কোদালা"],[157830,1578,"গাছুয়া"],[191530,1915,"দুলালপুর"],[193630,1936,"উওর ইলিয়টগঞ্জ"],[291830,2918,"দাদপুর"],[302930,3029,"ফাজিলপুর"],[353230,3532,"গোপীনাথপুর"],[514330,5143,"চররুহিতা"],[686430,6864,"চরআড়ালিয়া"],[824730,8247,"কালিকাপুর"],[897030,8970,"বাঘবেড়"],[913130,9131,"দাউদপুর"],[949563,8429,"বড়থলি"],[699131,6991,"ডাহিয়া"],[703731,7037,"বোয়ালিয়া"],[725631,7256,"চানগাওঁ"],[726331,7263,"গাগলাজুর"],[727431,7274,"কাইলাটী"],[728331,7283,"ধলামূলগাওঁ"],[736431,7364,"ইটাখোলা"],[758331,7583,"চাষীরহাট"],[758531,7585,"চর বাটা"],[760531,7605,"দেবোত্তর"],[761631,7616,"হাটুরিয়া নাকালিয়া"],[761931,7619,"ভাংগুড়া"],[763331,7633,"বৃলাহিড়ীবাড়ী"],[763931,7639,"লক্ষীকুন্ডা"],[785231,7852,"বাঁশবাড়িয়া"],[789531,7895,"বড়বিঘাই"],[794731,7947,"চিরাপাড়া-পারসাতুরিয়া"],[797631,7976,"মালিখালী"],[811231,8112,"দ্বীপপুর"],[812531,8125,"ভায়ালক্ষীপুর"],[842131,8421,"বড় হরিণা"],[850331,8503,"গোপালপুর"],[852731,8527,"গংগাচড়া"],[854931,8549,"মমিনপুর"],[866531,8665,"চর আত্রা"],[872531,8725,"কুলিয়া"],[874331,8743,"হেলাতলা"],[874731,8747,"দক্ষিণ শ্রীপুর"],[878631,8786,"গাবুরা"],[879031,8790,"খলিলনগর"],[882731,8827,"খাসপুকুরিয়া"],[888931,8889,"মাধাই নগর"],[899031,8990,"গড়জরিপা"],[912031,9120,"দৌলতপুর"],[914131,9141,"পূর্ব জাফলং"],[915331,9153,"দরবস্ত"],[936631,9366,"বানাইল"],[940831,9408,"বড় পলাশবাড়ী"],[948631,9486,"ধর্মগড়"],[949431,9494,"চিলারং"],[949535,9504,"ভুলাইন দক্ষিণ"],[949570,6155,"ঢাকুয়া"],[949688,9511,"ঢেমুশিয়া"],[949726,9516,"দেউলী সুবিদখালী"],[11431,114,"চিতলমারী"],[13431,134,"ফকিরহাট"],[30431,304,"আলীকদম"],[31431,314,"কুহালং"],[35131,351,"ফাঁসিয়াখালী"],[61031,610,"বিশারকান্দি"],[63231,632,"বাটাজোর"],[66231,662,"বিদ্যানন্দপুর"],[69431,694,"গুঠিয়া"],[106731,1067,"বুড়ইল"],[108131,1081,"ফুলবাড়ী"],[109431,1094,"দেউলী সুবিদখালী"],[109531,1095,"দিগদাইড়"],[126331,1263,"বায়েক"],[132231,1322,"বিষ্ণুপুর"],[135831,1358,"গোহট (দক্ষিণ )"],[150831,1508,"গন্ডামারা"],[157431,1574,"পূর্ব গুজরা"],[180731,1807,"ডাউকী"],[190937,1909,"বাউকসার"],[191831,1918,"বুড়িচং"],[192731,1927,"জোয়াগ"],[193331,1933,"ভুলাইন (দক্ষিণ)"],[197431,1974,"হাসনাবাদ"],[198131,1981,"ছালিয়াকান্দি"],[221631,2216,"ঢেমুশিয়া"],[229031,2290,"হ্নীলা"],[229431,2294,"জালিয়া পালং"],[261831,2618,"মাহমুদপুর"],[273031,2730,"আউলিয়া পুকুর"],[275631,2756,"মুকুন্দপুর"],[276031,2760,"আংগার পাড়া"],[290331,2903,"বুড়াইচ"],[291031,2910,"চান্দ্রা"],[294731,2947,"ডিগ্রীরচর"],[295631,2956,"গাজনা"],[329131,3291,"দহবন্দ"],[355131,3551,"হিরন"],[361131,3611,"বরইউরি"],[381331,3813,"রায়কালী"],[387431,3874,"আয়মারসুলপুর"],[392931,3929,"চিনাডুলী"],[398531,3985,"ডোয়াইল"],[424331,4243,"আওরাবুনিয়া"],[427331,4273,"কুশংগল"],[441431,4414,"দৌলতপুর"],[441931,4419,"হরিশংকরপুর"],[448031,4480,"দুধসর"],[464331,4643,"বোয়ালখালী"],[466531,4665,"মহালছড়ি"],[496131,4961,"হাসনাবাদ"],[497731,4977,"ছিনাই"],[506331,5063,"গোপগ্রাম"],[507931,5079,"গোস্বামী দূর্গাপুর"],[517331,5173,"চর আলগী"],[523331,5233,"ফকিরপাড়া"],[544031,5440,"ডাসার"],[548031,5480,"হরিদাসদি মহেন্দ্রদি"],[548731,5487,"চরজানাজাত"],[556631,5566,"বিনোদপুর"],[559531,5595,"গয়েশপুর"],[564631,5646,"গড়পাড়া"],[581431,5814,"দক্ষিনভাগ(দক্ষিন)"],[588031,5880,"মনসুর নগর"],[592431,5924,"ভবের চর"],[594431,5944,"গাওদিয়া"],[599431,5994,"বেতকা"],[611631,6116,"দক্ষিণ মাইজপাড়া"],[612231,6122,"যশরা"],[612331,6123,"গৌরীপুর"],[615231,6152,"বোরর চর"],[617231,6172,"গাংগাইল"],[618131,6181,"ঢাকুয়া"],[640331,6403,"বিশা"],[640631,6406,"বালুভড়া"],[642831,6428,"আড়ানগর"],[646931,6469,"চন্দননগর"],[647931,6479,"ঘাটনগর"],[648531,6485,"গোনা"],[652831,6528,"চাঁচুড়ি"],[655231,6552,"কাশীপুর"],[670231,6702,"দুপ্তারা"],[670631,6706,"ধামগড়"],[675831,6758,"এনায়েতনগর"],[676831,6768,"দাউদপুর"],[680731,6807,"চর উজিলাব"],[686331,6863,"ডাংগা"],[687631,6876,"চক্রধা"],[65132,651,"চাঁদপুরা"],[120732,1207,"চান্দুরা"],[137932,1379,"কলাকান্দা"],[154732,1547,"চুনতি"],[157032,1570,"লালানগর"],[384732,3847,"চক বরকত"],[785732,7857,"চালিতাবুনিয়া"],[827632,8276,"চন্দনী"],[855832,8558,"বালারহাট"],[861432,8614,"দক্ষিণ তারাবুনিয়া"],[903332,9033,"দোহালীয়া"],[916232,9162,"হাটখোলা"],[949510,9500,"চালিতাবুনিয়া"],[706633,7066,"গোবরাতলা"],[724733,7247,"গড়াডুবা"],[758533,7585,"চর ক্লার্ক"],[789533,7895,"কালিকাপুর"],[878233,8782,"বাঁশদহা"],[898833,8988,"চর পক্ষীমারী"],[902733,9027,"জয়কলস"],[908933,9089,"জাহাঙ্গীর নগর-"],[909233,9092,"শ্রীপুর দক্ষিণ"],[910833,9108,"দেওয়ান বাজার"],[949536,9504,"ভুলাইন উত্তর"],[949675,1823,"নেহালপুর"],[60733,607,"দুধল"],[65133,651,"চন্দ্রমোহন"],[104033,1040,"গাবতলী"],[153333,1533,"ধর্মপুর"],[193333,1933,"ভুলইন (উত্তর)"],[221633,2216,"ডুলাহাজারা"],[266233,2662,"বারুয়াখালী"],[267233,2672,"বিরুলিয়া"],[296233,2962,"ফুলসুতী"],[323033,3230,"কামদিয়া"],[354333,3543,"মামুদপুর"],[355833,3558,"গোবিন্দপুর"],[416133,4161,"হরিহরনগর"],[443333,4433,"সুন্দরপুর দুর্গাপুর"],[473033,4730,"গুটুদিয়া"],[476433,4764,"গদাইপুর"],[499433,4994,"দলদলিয়া"],[503933,5039,"দৌলতপুর"],[516533,5165,"দরবেশপুর"],[555733,5557,"গোপালগ্রাম"],[597433,5974,"ইছাপুরা"],[598433,5984,"বীরতারা"],[612433,6124,"ধারা"],[615233,6152,"চর ঈশ্বরদিয়া"],[644733,6447,"কালিকাপুর"],[657633,6576,"চন্ডিবরপুর"],[685233,6852,"চন্দনবাড়ী"],[686433,6864,"চরমধুয়া"],[10834,108,"বিষ্ণুপুর"],[65134,651,"চরবাড়ীয়া"],[102034,1020,"গোকুল"],[137634,1376,"খাদেরগাঁও"],[157034,1570,"মরিয়মনগর"],[193634,1936,"দক্ষিন ইলিয়টগঞ্জ"],[198734,1987,"বক্সগঞ্জ"],[263834,2638,"কালিন্দী"],[271234,2712,"মোহনপুর"],[276434,2764,"ফাজিলপুর"],[277734,2777,"হামিদপুর"],[328234,3282,"ধাপেরহাট"],[333634,3336,"ঘাগুটিয়া"],[353234,3532,"হরিদাশপুর"],[367134,3671,"বুল্লা"],[411134,4111,"জগদীশপুর"],[419034,4190,"ডিহি"],[480634,4806,"দিলাল পুর"],[484234,4842,"গুজাদিয়া"],[484934,4849,"দানাপাটুলী"],[507134,5071,"যদুবয়রা"],[568234,5682,"চারিগ্রাম"],[611334,6113,"ডাকাতিয়া"],[616534,6165,"দুল্লা"],[647534,6475,"ঘোষনগর"],[670434,6704,"জামপুর"],[734534,7345,"চাঁদখানা"],[762234,7622,"ফৈলজানা"],[765534,7655,"দাপুনিয়া"],[767234,7672,"ধুলাউড়ি"],[785734,7857,"চর মন্তজ"],[795834,7958,"দাউদখালী"],[798034,7980,"কলাখালী"],[870434,8704,"বুধহাটা"],[885034,8850,"কাজিপুর"],[887834,8878,"কাওয়াকোলা"],[897034,8970,"যোগানিয়া"],[901834,9018,"ফতেপুর"],[911734,9117,"দুবাগ"],[916234,9162,"জালালাবাদ"],[932834,9328,"ধলাপাড়া"],[936634,9366,"বাশতৈল"],[948234,9482,"দৌলতপুর"],[949511,9500,"চরমোন্তাজ"],[708835,7088,"ঘোড়াপাখিয়া"],[720435,7204,"লুনেশ্বর"],[720935,7209,"বাউসী"],[724035,7240,"কলমাকান্দা"],[752135,7521,"চর কাঁকড়া"],[754735,7547,"ধানশালিক"],[758335,7583,"দেওটি"],[758535,7585,"চর জব্বর"],[777335,7773,"হাফিজাবাদ"],[783835,7838,"দাসপাড়া"],[786635,7866,"লালুয়া"],[791435,7914,"ধাওয়া"],[813135,8131,"ঝালুকা"],[817235,8172,"দামকুড়া"],[827335,8273,"কলিমহর"],[840735,8407,"সার্বেয়াতলী"],[857635,8576,"চৈত্রকোল"],[862535,8625,"ধানকাটি"],[863635,8636,"ইদিলপুর"],[903235,9032,"বংশীকুন্ডা দক্ষিণ"],[930935,9309,"ফুলকী"],[932335,9323,"দেউলি"],[949527,9503,"গুইমারা"],[949544,7990,"ইন্দুরকানি সদর"],[949593,8110,"চকরাজাপুর"],[949633,9357,"বেরীবাইদ "],[10835,108,"ডেমা"],[16035,160,"দৈবজ্ঞহাটি"],[44735,447,"বুড়ামজুমদার"],[48535,485,"কালমেঘা"],[66935,669,"গাছুয়া"],[134535,1345,"ফরিদগঞ্জ (দঃ)"],[134735,1347,"চরভৈরবী"],[134935,1349,"হাজীগঞ্জ"],[153735,1537,"ফতেপুর"],[155335,1553,"করেরহাট"],[157835,1578,"হারামিয়া"],[183135,1831,"হাউলী"],[193335,1933,"বিজয় পুর"],[194035,1940,"ধামতী(উত্তর)"],[197235,1972,"গোবিন্দপুর"],[199435,1994,"জগতপুর"],[222435,2224,"ঈদগাঁও"],[261435,2614,"ধামরাই"],[271035,2710,"দিওড়"],[291835,2918,"ঘোষপুর"],[322135,3221,"ফুলছড়ি"],[360535,3605,"লামাতাসি"],[390735,3907,"বাট্টাজোড়"],[393635,3936,"কেন্দুয়া"],[395835,3958,"চর পাকেরদহ"],[412335,4123,"গদখালী"],[414735,4147,"দেয়াড়া"],[447135,4471,"মান্দারবাড়ীয়া"],[467035,4670,"গুইমারা"],[471235,4712,"বটিয়াঘাটা"],[480235,4802,"বাংগাল পাড়া"],[481135,4811,"গজারিয়া"],[485435,4854,"গোবরিয়া আবদুল্লাপুর"],[497935,4979,"যাদুরচর"],[514335,5143,"দালাল বাজার"],[515835,5158,"উত্তর চর বংশী"],[523935,5239,"দলগ্রাম"],[545435,5454,"ঝাউদি"],[558535,5585,"ধনেশ্বরগাতি"],[562235,5622,"বড়টিয়া"],[567835,5678,"শিমুলিয়া"],[586535,5865,"হাজীপুর"],[612035,6120,"দেওখোলা"],[691535,6915,"গোপালপুর"],[91836,918,"দনিয়া(পার্ট)"],[120436,1204,"ছয়ফুল্লাকান্দি (পশ্চিম)"],[120736,1207,"চর ইসলামপুর"],[128536,1285,"জিনোদপুর"],[129036,1290,"ধরমন্ডল"],[158236,1582,"ঢেমশা"],[198136,1981,"ধামঘর"],[322436,3224,"ঘাগোয়া"],[391536,3915,"চিকাজানী"],[427336,4273,"মোল্লারহাট"],[509436,5094,"ছাতিয়ান"],[525536,5255,"হারাটি"],[548736,5487,"দত্ত পাড়া"],[562836,5628,"চালা"],[587436,5874,"গিয়াসনগর"],[611636,6116,"ধোবাউড়া"],[618136,6181,"গালাগাঁও"],[646036,6460,"শৈলগাছী"],[696336,6963,"দিঘাপাটিয়া"],[733636,7336,"গোলনা"],[758536,7585,"চর জুবলী"],[777336,7773,"ধাক্কামারা"],[827636,8276,"দাদসী"],[886736,8867,"কৈজুরী"],[889436,8894,"হাটিকুমরুল"],[908936,9089,"কাঠইর-"],[913136,9131,"বরই কান্দি"],[913836,9138,"শরীফগঞ্জ"],[936636,9366,"ভাওড়া"],[937636,9376,"ধুবড়িয়া"],[949436,9494,"দেবীপুর"],[949568,6155,"গালাগাও"],[949679,9509,"দেবীপুর"],[701837,7018,"দলদলী"],[736437,7364,"কচুকাটা"],[758537,7585,"চর ওয়াপদা"],[785737,7857,"চরবিশ্বাস"],[811237,8112,"গোয়ালকান্দি"],[850337,8503,"গোপীনাথপুর"],[855837,8558,"ভাংনী"],[866537,8665,"ডিঙ্গামানিক"],[882737,8827,"উমরপুর"],[913137,9131,"জালালপুর"],[939537,9395,"বাঘিল"],[949545,373,"নাইক্ষ্যংছিড় সদর"],[949558,1987,"বটতলী"],[949602,1909,"সাকপুর"],[949719,9515,"লংগাইর"],[108137,1081,"হাটশেরপুর"],[126337,1263,"বিনাউটি"],[157437,1574,"গহিরা"],[295637,2956,"জাহাপুর"],[329137,3291,"ধোপাডাংগা"],[361137,3611,"দৌলতপুর"],[448037,4480,"মনোহরপুর"],[496137,4961,"কচাকাটা"],[506337,5063,"জানিপুর"],[507937,5079,"হরিনারায়নপুর"],[544037,5440,"এনায়েতনগর"],[612237,6122,"লংগাইর"],[675837,6758,"ফতুল্লা"],[686437,6864,"চরসুবুদ্দি"],[13838,138,"গজালিয়া"],[15638,156,"গাঙনী"],[17738,177,"খোন্তাকাটা"],[37338,373,"দোছড়ি"],[38938,389,"নোয়াপতং"],[39138,391,"পাইন্দু"],[39538,395,"রেমাক্রী"],[42838,428,"বুড়িরচর"],[63238,632,"চাঁদশী"],[92138,921,"হাসান নগর"],[92538,925,"চর মাদ্রাজ"],[92938,929,"হাজীপুর"],[95438,954,"ফরাজগঞ্জ"],[99138,991,"চাঁচড়া"],[102738,1027,"ধুনট ইউপি"],[105438,1054,"কাহালু"],[108538,1085,"খরনা"],[108838,1088,"খামারকান্দি"],[123338,1233,"দুর্গাপুর"],[129438,1294,"নোয়াগাঁও"],[137938,1379,"মোহনপুর"],[150438,1504,"বারাসাত"],[151238,1512,"পূর্ব গোমদন্ডী"],[151838,1518,"ধোপাছড়ি"],[153338,1533,"দৌলতপুর"],[158638,1586,"ভাটিয়ারী"],[185538,1855,"বাঁকা"],[193138,1931,"ঘোলপাশা"],[193638,1936,"গোয়ালমারী"],[222438,2224,"ইসলামপুর"],[226638,2266,"জোয়ারিয়ানালা"],[271738,2717,"বিজোড়া"],[273838,2738,"দৌলতপুর"],[274338,2743,"ঘোড়াঘাট"],[292138,2921,"চরহরিরামপুর"],[298438,2984,"চর মানাইর"],[302538,3025,"জায়লস্কর"],[309438,3094,"চর দরবেশ"],[326738,3267,"হোসেনপুর"],[328838,3288,"হলদিয়া"],[333238,3332,"ঢালজোড়া"],[338638,3386,"কাওরাইদ"],[353238,3532,"জালালাবাদ"],[359138,3591,"গোপালপুর"],[362638,3626,"গাজীপুর"],[364438,3644,"নেজামপুর"],[384738,3847,"ধলাহার"],[385838,3858,"আহম্মেদাবাদ"],[396138,3961,"ফুলকোচা"],[410938,4109,"ধলগ্রাম"],[413838,4138,"মজিদপুর"],[424038,4240,"গাভারামচন্দ্রপুর"],[467738,4677,"লতিবান"],[468038,4680,"হাফছড়ি"],[476938,4769,"দামোদর"],[484538,4845,"জালালপুর"],[487638,4876,"গুরই"],[487938,4879,"এগারসিন্দুর"],[490638,4906,"বঙ্গসোনাহাট"],[495238,4952,"হলোখানা"],[515838,5158,"দক্ষিণ চরবংশী"],[516538,5165,"ইছাপুরা"],[523338,5233,"গড্ডিমারী"],[548038,5480,"হোসেনপুর"],[561038,5610,"চরকাটারী"],[567038,5670,"দরগ্রাম"],[578738,5787,"বুড়িপোতা"],[585638,5856,"কমলগঞ্জ"],[588338,5883,"কালিঘাট"],[595638,5956,"শিলই"],[619438,6194,"হরিরামপুর"],[645038,6450,"এনায়েতপুর"],[690938,6909,"দয়ারামপুর"],[694438,6944,"দুয়ারিয়া"],[705638,7056,"কসবা মাজাইল"],[731238,7312,"ঝুনাগাছ চাপানী"],[731538,7315,"ডোমার"],[750738,7507,"দুর্গাপুর"],[751038,7510,"মাহমুদপুর"],[753638,7536,"চর কিং"],[758038,7580,"ডমুরুয়া"],[768338,7683,"মানিকহাট"],[773438,7734,"দেবীডুবা"],[798738,7987,"গুয়ারেখা"],[813438,8134,"গোদাগাড়ী"],[822938,8229,"দৌলতদিয়া"],[842538,8425,"ফটিকছড়ি"],[843638,8436,"চিৎমরম"],[844738,8447,"দুমদুম্যা"],[847538,8475,"ঘিলাছড়ি"],[857338,8573,"কৈকুড়ী"],[866938,8669,"চিকন্দি"],[884438,8844,"জামতৈল"],[886138,8861,"ধানগড়া"],[896738,8967,"গণপদ্দী"],[897038,8970,"কাকরকান্দি"],[902338,9023,"দোলারবাজার"],[902938,9029,"জগদল"],[903238,9032,"ধর্মপাশা"],[904738,9047,"কলকলিয়া"],[915938,9159,"ঝিঙ্গাবাড়ী"],[916238,9162,"কান্দিগাঁও"],[919438,9194,"কসকনকপুর"],[932538,9325,"বীরতারা"],[949528,9503,"হাফছড়ি"],[949584,9505,"নেজামপুর"],[699139,6991,"হাতিয়ানদহ"],[706639,7066,"ইসলামপুর"],[727439,7274,"কালিয়ারা গাবরাগাতি"],[728339,7283,"ঘাগড়া"],[785739,7857,"চরকাজল"],[812539,8125,"চারঘাট"],[854939,8549,"পশুরাম"],[874339,8743,"জালালাবাদ"],[874739,8747,"ধলবাড়ীয়া"],[878639,8786,"ঈশ্বরীপুর"],[879039,8790,"খলিশখালী"],[899039,8990,"গোশাইপুর"],[908939,9089,"লক্ষ্মণশ্রী-"],[936639,9366,"ভাতগ্রাম"],[939539,9395,"দাইন্যা"],[949515,9501,"বড়বগী"],[949590,9494,"ঢোলার হাট"],[949617,9328,"সাগরিদঘী"],[949682,9510,"ঢোলার হাট"],[949689,9511,"পূর্ব বড় ভেওলা"],[40939,409,"বড় বগী"],[66239,662,"চাঁনপুর"],[109439,1094,"কিচক"],[135839,1358,"কচুয়া (উত্তর)"],[156139,1561,"হাবিলাস দ্বীপ"],[180739,1807,"গাঙনী"],[192739,1927,"বরকইট"],[193339,1933,"চৌয়ারা"],[221639,2216,"পূর্ব বড় ভেওলা"],[229039,2290,"সেন্টমার্টিন"],[267239,2672,"ধামসোনা"],[273039,2730,"ভিয়াইল"],[291039,2910,"ঘারুয়া"],[294739,2947,"গেরদা"],[299039,2990,"গট্টি"],[323039,3230,"কাটাবাড়ী"],[355139,3551,"কলাবাড়ী"],[355839,3558,"গোহালা"],[392939,3929,"গাইবান্ধা"],[416139,4161,"ঝাঁপা"],[476439,4764,"গড়ইখালী"],[499439,4994,"ধামশ্রেণী"],[517339,5173,"চর বাদাম"],[564639,5646,"হাটিপাড়া"],[581439,5814,"দাসের বাজার"],[594439,5944,"হলদিয়া"],[599439,5994,"ধীপুর"],[617239,6172,"জাহাঙ্গীরপুর"],[648639,6486,"গোয়ালা"],[652839,6528,"জয়নগর"],[655239,6552,"কোটাকোল"],[670239,6702,"ফতেপুর"],[676839,6768,"গোলাকান্দাইল"],[60340,603,"দেহেরগতি"],[60740,607,"দূর্গাপাশা"],[66240,662,"গোবিন্দপুর"],[100640,1006,"ছাতিয়ানগ্রাম"],[103340,1033,"গোবিন্দপুর"],[128540,1285,"কাইতলা দক্ষিন "],[157840,1578,"হরিশপুর"],[158240,1582,"ধর্মপুর"],[198140,1981,"জাহাপুর"],[224540,2245,"দক্ষিণ ধুরুং"],[266240,2662,"চুড়াইন"],[272140,2721,"ঈশানিয়া"],[274740,2747,"বোয়ালদাড়"],[291840,2918,"গুনবহা"],[305140,3051,"বক্সমাহমুদ"],[354340,3543,"মহেষপুর"],[366840,3668,"করাব"],[428440,4284,"মঠবাড়ী"],[443340,4433,"কাষ্টভাঙ্গা"],[444240,4442,"এলাঙ্গী"],[473040,4730,"খর্নিয়া"],[479440,4794,"মধুপুর"],[482740,4827,"জিনারী"],[485940,4859,"গোপদিঘী"],[489240,4892,"দিগদাইড়"],[491840,4918,"ফুলবাড়ী"],[501540,5015,"চাঁদগ্রাম"],[503940,5039,"হোগলবাড়ীয়া"],[514340,5143,"দত্তপাড়া"],[527040,5270,"জোংড়া"],[555740,5557,"হাজীপুর"],[597440,5974,"জৈনসার"],[598440,5984,"হাঁসাড়া"],[612440,6124,"ধুরইল"],[613140,6131,"ঈশ্বরগঞ্জ"],[615240,6152,"চর-নিলক্ষিয়া"],[618140,6181,"কাকনী"],[644740,6447,"কাঁশোপাড়া"],[657640,6576,"হবখালী"],[685240,6852,"চরমান্দালিয়া"],[686440,6864,"ডৌকারচর"],[694140,6941,"ধারাবারিষা"],[723840,7238,"খালিয়াজুরী"],[724740,7247,"গন্ডা"],[738540,7385,"কামারপুকুর"],[758740,7587,"চর মটুয়া"],[770440,7704,"ধামোর"],[779040,7790,"ভজনপুর দেবনগর"],[787640,7876,"কাকড়াবুনিয়া"],[789540,7895,"কমলাপুর"],[815340,8153,"ঘাসিগ্রাম"],[818240,8182,"ভালুকগাছি"],[819440,8194,"চান্দুড়িয়া"],[827340,8273,"কসবা মাজাইল"],[845840,8458,"বগাচতর"],[848740,8487,"জীবতলী"],[854240,8542,"কুর্শা"],[862540,8625,"ইসলামপুর"],[878240,8782,"ভোমরা"],[881140,8811,"ভাংগাবাড়ি"],[898840,8988,"চর শেরপুর"],[910840,9495,"গোয়ালা বাজার"],[916240,9162,"খাদিমনগর"],[931940,9319,"ফলদা"],[938540,9385,"হাতিবান্দা"],[945140,9451,"ভাতুরিয়া"],[949551,304,"নয়াপাড়া"],[949567,6155,"কাকনী"],[949577,7619,"মন্ডতোষ"],[949696,9512,"দত্তপাড়া"],[708841,7088,"কানসাট"],[783841,7838,"ধুলিয়া"],[789541,7895,"ভূরিয়া"],[857641,8576,"চতরা"],[897041,8970,"কলসপাড়"],[932341,9323,"ডুবাইল"],[939541,9395,"গালা"],[16041,160,"হোগলাবুনিয়া"],[17341,173,"গৌরম্ভা"],[134541,1345,"গোবিন্দপুর (উঃ)"],[153741,1537,"ফরহাদাবাদ"],[155341,1553,"কাটাছড়া"],[194041,1940,"সুলতানপুর"],[261441,2614,"গাংগুটিয়া"],[393641,3936,"লক্ষীরচর"],[412341,4123,"হাজিরবাগ"],[414741,4147,"ফতেহপুর"],[520241,5202,"দুর্গাপুর"],[545441,5454,"কালিকাপুর"],[586541,5865,"জায়চন্ডী"],[612041,6120,"এনায়েতপুর"],[686041,6860,"করিমপুর"],[13442,134,"লখপুর"],[61042,610,"চাখার"],[69442,694,"হারতা"],[109542,1095,"জোড়গাছা"],[123342,1233,"লালপুর"],[128542,1285,"কাইতলা উত্তর"],[153342,1533,"হারুয়ালছড়ি"],[156142,1561,"হাইদগাঁও"],[193142,1931,"গুনবতী"],[197442,1974,"ঝলম(উত্তর)"],[222442,2224,"ইসলামাবাদ"],[261842,2618,"মুকসুদপুর"],[290342,2903,"গোপালপুর"],[295642,2956,"কামারখালী"],[387442,3874,"বাগজানা"],[398542,3985,"কামরাবাদ"],[410442,4104,"পায়রা"],[427342,4273,"মগড়"],[441442,4414,"ফলসী"],[441942,4419,"কালীচরণপুর"],[466742,4667,"যোগ্যাছোলা"],[471742,4717,"দাকোপ"],[497742,4977,"ঘড়িয়ালডাঙ্গা"],[516542,5165,"কাঞ্চনপুর"],[548742,5487,"দ্বিতীয় খন্ড"],[556642,5566,"দীঘা"],[559542,5595,"কাদিরপাড়া"],[574742,5747,"কাথুলী"],[588042,5880,"মুন্সি বাজার"],[592442,5924,"গজারিয়া"],[611642,6116,"গামারীতলা"],[640342,6403,"হাটকালুপাড়া"],[640642,6406,"বিলাশবাড়ী"],[642842,6428,"ধামইরহাট"],[646942,6469,"হাজীনগর"],[648542,6485,"কালিগ্রাম"],[687642,6876,"দুলালপুর"],[690942,6909,"ফাগুয়াড় দিয়াড়"],[703742,7037,"চৌডালা"],[725642,7256,"কাইটাইল"],[726342,7263,"মাঘান-সিয়াদার"],[750742,7507,"একলাশ পুর"],[761642,7616,"জাতসাখিনী"],[763342,7633,"ডেমরা"],[763942,7639,"মুলাডুলি"],[785242,7852,"বেতাগী সানকিপুর"],[797642,7976,"মাটিভাংগা"],[852742,8527,"গজঘন্টা"],[888942,8889,"মাগুড়া বিনোদ"],[902342,9023,"খুরমা (দক্ষিণ)"],[912042,9120,"দেওকলস"],[914142,9141,"পশ্চিম জাফলং"],[916242,9162,"খাদিম পাড়া"],[940842,9408,"ভানোর"],[949442,9494,"গড়েয়া"],[949542,1855,"হাসাদাহ"],[949631,9357,"কুড়ালিয়া"],[949705,9513,"হারুয়ালছড়ি"],[696343,6963,"হালসা"],[734543,7345,"গাড়াগ্রাম"],[758543,7585,"মাহমুদপুর"],[762243,7622,"গুনাইগাছা"],[765543,7655,"দোগাছি"],[767243,7672,"গৌরীগ্রাম"],[777343,7773,"গরিনাবাড়ী"],[795843,7958,"ধানীসাফা"],[799043,7990,"পাড়েরহাট"],[817243,8172,"দর্শনপাড়া"],[827643,8276,"খানখানাপুর"],[855843,8558,"চেংমারী"],[861443,8614,"ডি. এম. খালী"],[869443,8694,"জয়নগর"],[870443,8704,"দুর্গাপুর"],[885043,8850,"খাস রাজবাড়ী"],[886743,8867,"কায়েমপুর"],[887843,8878,"খোকশাবাড়ী"],[889443,8894,"মোহনপুর"],[893743,8937,"কাংশা"],[909243,9092,"বড়দল দক্ষিণ"],[911743,9117,"কুড়ার বাজার"],[913843,9138,"ফুলবাড়ী"],[932843,9328,"দিঘলকান্দি"],[934743,9347,"গোহালিয়া বাড়ী"],[937643,9376,"গয়হাটা"],[948243,9482,"হাজীপুর"],[949516,9501,"ছোটবগী"],[949663,9507,"ঈদগাঁও"],[40943,409,"ছোটবগী"],[65143,651,"চরকাউয়া"],[108543,1085,"খোট্রাপাড়া"],[120743,1207,"চম্পক নগর"],[129043,1290,"ফান্দাউক"],[137643,1376,"নারায়নপুর"],[154743,1547,"কলাউজান"],[157043,1570,"পদুয়া"],[197543,1975,"গোবিন্দপুর"],[198743,1987,"ঢালুয়া"],[263843,2638,"কোন্ডা"],[271243,2712,"নিজপাড়া"],[276443,2764,"কামালপুর"],[276943,2769,"গোলাপগঞ্জ"],[277743,2777,"হরিরামপুর"],[302943,3029,"কালীদহ"],[322443,3224,"গিদারী"],[328243,3282,"ফরিদপুর"],[333643,3336,"কাপাসিয়া"],[353243,3532,"কাজুলিয়া"],[367143,3671,"ছাতিয়াইন"],[367743,3677,"গজনাইপুর"],[391543,3915,"চুকাইবাড়ী"],[411143,4111,"স্বরুপদাহ"],[419043,4190,"গোগা"],[480643,4806,"গাজির চর"],[483343,4833,"ধনপুর"],[484243,4842,"জাফ্রাবাদ"],[484943,4849,"যশোদল"],[506343,5063,"জয়ন্তি হাজরা"],[507143,5071,"জগন্নাথপুর"],[509443,5094,"চিথলিয়া"],[525543,5255,"খুনিয়াগাছ"],[562843,5628,"ধুলশুড়া"],[568243,5682,"ধল্যা"],[587443,5874,"কামালপুর"],[611343,6113,"ধীতপুর"],[616543,6165,"ঘোগা"],[646043,6460,"চন্ডিপুর"],[647543,6475,"কৃষ্ণপুর"],[670443,6704,"কাচঁপুর"],[108144,1081,"কামালপুর"],[150844,1508,"কালিপুর"],[157444,1574,"হলদিয়া"],[190944,1909,"গালিমপুর"],[191544,1915,"চান্দলা"],[221644,2216,"ফাঁশিয়াখালী"],[299044,2990,"যদুনন্দী"],[323044,3230,"কোচাশহর"],[329144,3291,"হরিপুর"],[355844,3558,"জলিরপাড়"],[361144,3611,"কাগাপাসা"],[416144,4161,"কাশিমনগর"],[448044,4480,"ফুলহরি"],[476444,4764,"হরিঢালী"],[496144,4961,"কালীগঞ্জ"],[499444,4994,"ধরণীবাড়ী"],[507944,5079,"হাটশহরিপুর"],[544044,5440,"গোপালপুর"],[612244,6122,"মশাখালী"],[686444,6864,"হাইরমারা"],[706644,7066,"ঝিলিম"],[736444,7364,"খোকশাবাড়ী"],[785744,7857,"ছোট বাইসদিয়া"],[811244,8112,"গোবিন্দপাড়া"],[866544,8665,"ফতেজংগপুর"],[949512,9500,"ছোট বাইশদিয়া"],[949560,9135,"উত্তর ফেঞ্চুগঞ্জ"],[949720,9515,"মশাখালী"],[750745,7507,"গোপালপুর"],[754745,7547,"ধানসিঁড়ি"],[758745,7587,"দাদপুর"],[827645,8276,"খানগঞ্জ"],[913145,9131,"কুচাই"],[915345,9153,"ফতেপুর"],[949573,6155,"কামারগাও"],[949601,5094,"ধুবইল"],[949697,9512,"দিঘলী"],[120445,1204,"রূপসদী (পশ্চিম)"],[128545,1285,"কৃষ্ণনগর"],[197445,1974,"ঝলম(দক্ষিণ)"],[198145,1981,"যাত্রাপুর"],[199445,1994,"জিয়ারকান্দি"],[222445,2224,"জালালাবাদ"],[514345,5143,"দিঘলী"],[613145,6131,"জাটিয়া"],[618145,6181,"কামারগাঁ"],[847846,8478,"ঘিলাছড়ি ইউনিয়ন"],[699147,6991,"ইটালী"],[708847,7088,"মোবারকপুর"],[720447,7204,"স্বরমুশিয়া"],[720947,7209,"চিরাম"],[724047,7240,"খারনৈই"],[724747,7247,"কান্দিউড়া"],[727447,7274,"লক্ষ্ণিগঞ্জ"],[731247,7312,"খালিশা চাপানী"],[731547,7315,"গোমনাতি"],[751047,7510,"নোয়াখলা"],[752147,7521,"চর পার্বতী"],[753647,7536,"হরনি"],[758047,7580,"কাবিলপুর"],[758547,7585,"পূর্ব চর চরবাটা"],[758747,7587,"ধর্মপুর"],[760547,7605,"একদন্ত"],[761647,7616,"কৈটোলা"],[761947,7619,"দিলপাশার"],[768347,7683,"নাজিরগঞ্জ"],[773447,7734,"দেবীগঞ্জ"],[777347,7773,"হাড়িভাষা"],[783847,7838,"কাছিপাড়া"],[785547,7855,"লেবুখালী"],[786647,7866,"লতাচাপলী"],[791447,7914,"গৌরীপুর"],[794747,7947,"কাউখালী"],[798747,7987,"জলাবাড়ী"],[812547,8125,"ইউসুফপুর"],[813147,8131,"জয়নগর"],[813447,8134,"গোগ্রাম"],[820747,8207,"ইসলামপুর (পূর্ব)"],[840747,8407,"খেদারমারা"],[842147,8421,"বরকল"],[842947,8429,"ফারুয়া"],[857347,8573,"কল্যানী"],[857647,8576,"কাবিলপুর"],[859247,8592,"ইকরচালী"],[862547,8625,"কনেশ্বর"],[863647,8636,"কোদালপুর"],[866947,8669,"চিতলিয়া"],[872547,8725,"নওয়াপাড়া"],[874347,8743,"জয়নগর"],[874747,8747,"কৃষ্ণনগর"],[878247,8782,"ব্রহ্মরাজপুর"],[878647,8786,"কৈখালী"],[879047,8790,"খেশরা"],[882747,8827,"সদিয়া চাঁদপুর"],[886147,8861,"ধুবিল"],[896747,8967,"গৌড়দ্বার"],[898847,8988,"ধলা"],[899047,8990,"কাকিলাকুড়া"],[902347,9023,"ইসলামপুর"],[902947,9029,"করিমপুর"],[903247,9032,"জয়শ্রী"],[904747,9047,"মীরপুর"],[908647,9086,"বাহাড়া"],[912747,9127,"দক্ষিণ রনিখাই"],[913547,9135,"ঘিলাছড়া"],[915947,9159,"কানাইঘাট"],[919447,9194,"কাজলসার"],[930947,9309,"হাবলা"],[932347,9323,"এলাসিন"],[932547,9325,"যদুনাথপুর"],[936647,9366,"ফতেপুর"],[939547,9395,"ঘারিন্দা"],[948647,9486,"হোসেনগাঁও"],[949447,9494,"জগন্নাথপুর"],[949514,7852,"চরবোরহান"],[949562,4906,"চর ভুরুংগামারী"],[949613,2956,"কোড়কদি"],[949727,9516,"ময়দানহাটা"],[11447,114,"হিজলা"],[13847,138,"গোপালপুর"],[15647,156,"গাওলা"],[16047,160,"হোগলাপাশা"],[17347,173,"হুড়কা"],[31447,314,"রাজবিলা"],[35147,351,"গজালিয়া"],[40947,409,"চাওড়া"],[41947,419,"বুকাবুনিয়া"],[42847,428,"ঢালুয়া"],[44747,447,"হোসনাবাদ"],[48547,485,"কাঁঠালতলী"],[60247,602,"গৈলা"],[60747,607,"ফরিদপুর"],[66247,662,"চর এক্করিয়া"],[66947,669,"কাজিরচর"],[92147,921,"কাচিয়া"],[92547,925,"চর মানিকা"],[92947,929,"মদনপুর"],[95447,954,"কলমা"],[96547,965,"মনপুরা"],[102047,1020,"লাহিড়ীপাড়া"],[102747,1027,"এলাঙ্গী"],[104047,1040,"কাগইল"],[105447,1054,"কালাই"],[108847,1088,"খাঁনপুর"],[109447,1094,"ময়দানহাটা"],[128547,1285,"লাউরফতেপুর"],[129447,1294,"পাকশিমুল"],[134547,1345,"গোবিন্দপুর (দঃ)"],[134747,1347,"হাইমচর"],[135847,1358,"কচুয়া (দক্ষিণ)"],[150447,1504,"বুরুমছড়া"],[151247,1512,"কধুরখীল"],[151847,1518,"দোহাজারী"],[153347,1533,"জাপতনগর"],[153747,1537,"গড়দুয়ারা"],[155347,1553,"খৈয়াছড়া"],[158247,1582,"কালিয়াইশ"],[158647,1586,"কুমিরা"],[180747,1807,"হারদি"],[182347,1823,"কুতুবপুর"],[183147,1831,"জুড়ানপুর"],[192747,1927,"এতবারপুর"],[193147,1931,"জগন্নাথদীঘি"],[193647,1936,"জিংলাতলী"],[194047,1940,"ফতেহাবাদ"],[195447,1954,"ঘাগুটিয়া"],[222447,2224,"ঝিলংজা"],[224947,2249,"হোয়ানক"],[226647,2266,"কচ্ছপিয়া"],[229047,2290,"সাবরাং"],[229447,2294,"রাজা পালং"],[261447,2614,"যাদবপুর"],[266247,2662,"গালিমপুর"],[271047,2710,"জোতবানী"],[271747,2717,"ধামোর"],[273047,2730,"ফতেজংপুর"],[273847,2738,"এলুয়ারী"],[275647,2756,"রামচন্দ্রপুর"],[276047,2760,"ভাবকী"],[291047,2910,"হামিরদী"],[294747,2947,"ঈশান গোপালপুর"],[298447,2984,"চরনাছিরপুর"],[301447,3014,"ঘোপাল"],[302947,3029,"কাজির বাগ"],[305147,3051,"মির্জানগর"],[309447,3094,"চরমজলিশপুর"],[322147,3221,"গজারিয়া"],[326747,3267,"কিশোরগাড়ী"],[328847,3288,"জুমারবাড়ী"],[333247,3332,"ফুলবাড়ীয়া"],[338647,3386,"মাওনা"],[353247,3532,"করপাড়া"],[354347,3543,"নিজামকান্দি"],[355147,3551,"কান্দি"],[360547,3605,"মীরপুর"],[362647,3626,"মিরাশী"],[364447,3644,"নূরপুর"],[381347,3813,"রুকিন্দীপুর"],[384747,3847,"দোগাছি"],[386147,3861,"তুলশীগঙ্গা"],[390747,3907,"ধানুয়া কামালপুর"],[392947,3929,"গোয়ালের চর"],[393647,3936,"মেষ্টা"],[395847,3958,"গুনারীতলা"],[396147,3961,"ঘোষের পাড়া"],[410947,4109,"দোহাকুলা"],[412347,4123,"ঝিকরগাছা"],[413847,4138,"মঙ্গলকোট"],[414747,4147,"হৈবতপুর"],[424347,4243,"চেচরীরামপুর"],[441947,4419,"কুমড়াবাড়ীয়া"],[443347,4433,"কোলা"],[464347,4643,"দিঘীনালা"],[464947,4649,"কমলছড়ি"],[466147,4661,"দুল্যাতলী"],[466547,4665,"মাইচছড়ি"],[467047,4670,"গোমতি"],[471247,4712,"ভান্ডারকোট"],[473047,4730,"মাগুরখালী"],[480247,4802,"দেওঘর"],[481147,4811,"কালিকা প্রসাদ"],[483347,4833,"এলংজুরী"],[484547,4845,"করগাঁও"],[487647,4876,"জারইতলা"],[487947,4879,"হোসেন্দী"],[490947,4909,"নয়ারহাট"],[495247,4952,"যাত্রাপুর"],[503947,5039,"খলিসাকুন্ডী"],[506347,5063,"খোকসা"],[513347,5133,"চর ফলকন"],[515847,5158,"চর মোহনা"],[516547,5165,"করপাড়া"],[523347,5233,"গোতামারী"],[523947,5239,"গোড়ল"],[545447,5454,"কেন্দুয়া"],[548047,5480,"ইশিবপুর"],[548747,5487,"কাদির পুর"],[555747,5557,"হাজরাপুর"],[558547,5585,"গংগারামপুর"],[562247,5622,"ঘিওর"],[567047,5670,"দিঘলিয়া"],[567847,5678,"শিবালয়"],[576047,5760,"দারিয়াপুর"],[583547,5835,"জায়ফর নগর"],[585647,5856,"মাধবপুর"],[588347,5883,"মির্জাপুর"],[594447,5944,"কলমা"],[595647,5956,"মহাকালী"],[597447,5974,"কেয়াইন"],[598447,5984,"কোলাপাড়া"],[599447,5994,"দিঘির পাড়"],[611647,6116,"গোয়াতলা"],[612047,6120,"ফুলবাড়ীয়া"],[612447,6124,"গাজির ভিটা"],[615247,6152,"দাপুনিয়া"],[617247,6172,"খারুয়া"],[619447,6194,"কানিহারী"],[644747,6447,"কসব"],[645047,6450,"হাতুড়"],[647947,6479,"মশিদপুর"],[652847,6528,"কলাবাড়ীয়া"],[655247,6552,"লাহুড়িয়া"],[657647,6576,"কলোড়া"],[670247,6702,"হাইজাদী"],[670647,6706,"কলাগাছিয়া"],[675847,6758,"গোগনগর"],[685247,6852,"দৌলতপুর"],[686047,6860,"কাঁঠালীয়া"],[686347,6863,"গজারিয়া"],[686447,6864,"মহেষপুর"],[691547,6915,"জোয়াড়ী"],[694447,6944,"দুড়দুড়িয়া"],[121348,1213,"নাটাই (দক্ষিণ)"],[949635,9357,"ফুলবাগচালা "],[750749,7507,"নরোত্তমপুর"],[855849,8558,"দুর্গাপুর"],[949572,6155,"কামারিয়া"],[198149,1981,"কামাল্লা"],[612349,6123,"মইলাকান্দা"],[618149,6181,"কামারিয়া"],[121350,1213,"সুহিলপুর (দক্ষিণ)"],[126350,1263,"গোপীনাথপুর"],[134950,1349,"কালোচোঁ (উত্তর)"],[150850,1508,"কাঁথারিয়া"],[151250,1512,"পশ্চিম গোমদন্ডী"],[157450,1574,"কদলপুর"],[190950,1909,"চিতড্ডা"],[191550,1915,"সিদলাই"],[195450,1954,"ঘারমোড়া"],[221650,2216,"হারবাং"],[267250,2672,"কাউন্দিয়া"],[296250,2962,"কাইচাইল"],[323050,3230,"মহিমাগঞ্জ"],[329150,3291,"কঞ্চিবাড়ী"],[355850,3558,"কাশালিয়া"],[361150,3611,"খাগাউড়া"],[416150,4161,"খাঁনপুর"],[448050,4480,"হাকিমপুর"],[476450,4764,"কপিলমুনি"],[496150,4961,"কেদার"],[499450,4994,"দুর্গাপুর"],[507950,5079,"বটতৈল\n"],[514350,5143,"হজির পাড়া"],[612250,6122,"নিগুয়ারী"],[686450,6864,"মরজাল"],[736450,7364,"কুন্দপুকুর"],[758750,7587,"এওজবালিয়া"],[785750,7857,"চিকনিকান্দি"],[811250,8112,"গণিপুর"],[827350,8273,"মাছপাড়া"],[866550,8665,"ঘড়িষার"],[893750,8937,"মালিঝিকান্দা"],[908950,9089,"মোহনপুর"],[913150,9131,"লালা বাজার"],[949540,1855,"রায়পুর "],[949670,9508,"মধ্যনগর"],[949698,9512,"হজির পাড়া"],[949721,9515,"নিগুয়ারী"],[696351,6963,"কাপুরিয়া"],[721851,7218,"দুর্গাপুর"],[733651,7336,"কৈমারী"],[734551,7345,"কিশোরগঞ্জ"],[762251,7622,"হান্ডিয়াল"],[765551,7655,"গয়েশপুর"],[767251,7672,"করমজা"],[772551,7725,"ঝলইশালশিরি"],[795851,7958,"হলতা-গুলিশাখালী"],[799051,7990,"পত্তাশী"],[817251,8172,"হড়গ্রাম"],[827651,8276,"মিজানপুর"],[861451,8614,"কাঁচিকাটা"],[863651,8636,"কুচাইপট্রি"],[869451,8694,"কুন্ডের চর"],[878251,8782,"ফিংড়ী"],[885051,8850,"মাইজবাড়ী"],[886751,8867,"খুকনী"],[887851,8878,"মেছড়া"],[889451,8894,"পঞ্চক্রোশী"],[897051,8970,"নালিতাবাড়ী"],[910851,9495,"উমরপুর"],[911751,9117,"লাউতা"],[913851,9138,"গোলাপগঞ্জ"],[932851,9328,"দিগড়"],[948251,9482,"জাবরহাট"],[10851,108,"গোটাপাড়া"],[65151,651,"চরমোনাই"],[91851,918,"ইলিশা"],[92551,925,"ঢালচর"],[108551,1085,"মাদলা"],[129051,1290,"গোয়ালনগর"],[157051,1570,"পারুয়া"],[158251,1582,"কাঞ্চনা"],[180751,1807,"কালিদাসপুর"],[193651,1936,"গৌরীপুর"],[196751,1967,"দক্ষিণ দূর্গাপুর"],[198751,1987,"দৌলখাড়"],[263851,2638,"রোহিতপুর"],[271251,2712,"পলাশবাড়ী"],[276951,2769,"জয়পুর"],[277751,2777,"মন্মথপুর"],[302951,3029,"লেমুয়া"],[322451,3224,"কামারজানি"],[328251,3282,"ইদিলপুর"],[333651,3336,"কড়িহাতা"],[353251,3532,"কাঠি"],[367151,3671,"চৌমুহনী"],[367751,3677,"ইনাতগঞ্জ"],[391551,3915,"ডাংধরা"],[411151,4111,"নারায়নপুর"],[419051,4190,"কায়বা"],[480651,4806,"হালিমপুর"],[483351,4833,"ইতনা"],[484251,4842,"জয়কা"],[484951,4849,"কর্শাকড়িয়াইল"],[507151,5071,"কয়া"],[525551,5255,"কুলাঘাট"],[562851,5628,"গালা"],[568251,5682,"জয়মন্টপ"],[587451,5874,"কনকপুর"],[611351,6113,"হবির বাড়ী"],[616551,6165,"কাশিমপুর"],[646051,6460,"দুবলহাটী"],[647551,6475,"মাটিন্দর"],[670451,6704,"মোগরা পাড়া"],[13452,134,"মুলঘর"],[61052,610,"ইলুহার"],[69452,694,"জল্ল্ল্লা"],[109552,1095,"মধুপুর"],[120752,1207,"সিংগার বিল"],[153352,1533,"কাঞ্চন নগর"],[156152,1561,"জংগলখাইন"],[193152,1931,"কালিকাপুর"],[197252,1972,"লাকসাম (পূর্ব)"],[261852,2618,"নারিশা"],[290352,2903,"পাঁচুরিয়া"],[295652,2956,"কামালদিয়া"],[387452,3874,"বালীঘাটা"],[398552,3985,"মহাদান"],[410452,4104,"চলিশিয়া"],[427352,4273,"নাচন মহল"],[441452,4414,"জোড়াদাহ"],[441952,4419,"মধুহাটি"],[471752,4717,"কৈলাশগঞ্জ"],[497752,4977,"নাজিমখান"],[515852,5158,"চরপাতা"],[548752,5487,"কাঠাল বাড়ি"],[556652,5566,"মাহমুদপুর"],[559552,5595,"নাকোল"],[574752,5747,"কাজিপুর"],[588052,5880,"পাঁচগাঁও"],[592452,5924,"গুয়াগাছিয়া"],[611652,6116,"ঘোষগাঁও"],[640352,6403,"কালিকাপুর"],[640652,6406,"পাহাড়পুর"],[642852,6428,"ইসবপুর"],[646952,6469,"নিয়ামতপুর"],[648552,6485,"কাশিমপুর"],[687652,6876,"যোশর"],[703752,7037,"গোমস্তাপুর"],[725652,7256,"মদন"],[750752,7507,"হাজীপুর"],[761652,7616,"মাসুমদিয়া"],[763352,7633,"ফরিদপুর"],[763952,7639,"পাকশী"],[785252,7852,"দশমিনা"],[797652,7976,"নাজিরপুর"],[852752,8549,"খলেয়া"],[888952,8889,"নওগাঁ"],[902352,9023,"জাউয়া বাজার"],[912052,9120,"দশঘর"],[914152,9141,"লেংগুড়া"],[915352,9153,"জৈন্তাপুর"],[940852,9408,"চাড়োল"],[949452,9494,"জামালপুর"],[708853,7088,"মনাকষা"],[773453,7734,"চেংঠী হাজরা ডাংগা"],[783853,7838,"কালাইয়া"],[939553,9395,"হুগড়া"],[16053,160,"জিউধরা"],[17353,173,"মল্লিকের বেড়"],[92553,925,"এওয়াজপুর"],[134553,1345,"গুপটি (পূর্ব)"],[153753,1537,"গুমানমর্দন"],[155353,1553,"মায়ানী"],[194053,1940,"গুনাইঘর(উত্তর)"],[197453,1974,"খিলা"],[197553,1975,"লুটেরচর"],[261453,2614,"কুল্যা"],[393653,3936,"নুরুন্দি"],[412353,4123,"মাগুড়া বিনোদ"],[414753,4147,"ইচালী"],[447153,4471,"নাটিমা"],[523953,5239,"কাকিনা"],[545453,5454,"খোয়াজপুর"],[586553,5865,"কাদির পুর"],[612053,6120,"কালাদহ"],[686053,6860,"নুরালাপুর"],[60354,603,"কেদারপুর"],[60754,607,"গারুড়িয়া"],[63654,636,"গুয়াবাড়িয়া"],[100654,1006,"কুন্দগ্রাম"],[103354,1033,"গুনাহার"],[104054,1040,"মহিষাবান"],[120454,1204,"মানিকপুর"],[132254,1322,"চন্দ্রদিঘলিয়া"],[158254,1582,"কেঁওচিয়া"],[198154,1981,"মুরাদনগর"],[224554,2245,"কৈয়ারবিল"],[266254,2662,"যন্ত্রাইল"],[272154,2721,"মুর্শিদহাট"],[304154,3041,"দরবারপুর"],[354354,3543,"ওড়াকান্দি"],[360254,3602,"জলসুখা"],[366854,3668,"লাখাই"],[428454,4284,"রাজাপুর"],[443354,4433,"মালিয়াট"],[473054,4730,"মাগুরাঘোনা"],[477554,4775,"নাইহাটি"],[479454,4794,"সাচিয়াদাহ"],[482754,4827,"পুমদী"],[485954,4859,"কাটখাল"],[489254,4892,"জাউয়া বাজার"],[491854,4918,"কাশীপুর"],[501554,5015,"ধরমপুর"],[503954,5039,"মরিচা"],[527054,5270,"কুচলীবাড়ী"],[555754,5557,"জগদল"],[597454,5974,"কোলা"],[598454,5984,"কুকুটিয়া"],[613154,6131,"মাইজবাগ"],[615254,6152,"ঘাগড়া"],[618154,6181,"পয়ারী"],[644754,6447,"কুসুম্বা"],[657654,6576,"মাইজপাড়া"],[685254,6852,"একদুয়ারিয়া"],[686454,6864,"মির্জানগর"],[723854,7238,"কৃষ্ণপুর"],[727454,7274,"মদনপুর"],[738554,7385,"খাতামধুপুর"],[770454,7704,"মির্জাপুর"],[779054,7790,"বুড়াবুড়ি"],[787654,7876,"মাধব খালী"],[789554,7895,"লোহালিয়া"],[815354,8153,"জাহানাবাদ"],[817254,8172,"হরিয়ান"],[818254,8182,"জিউপাড়া"],[819454,8194,"কলমা"],[845854,8458,"গুলশাখালী"],[848754,8487,"কুতুকছড়ি"],[854254,8542,"সারাই"],[855854,8558,"ইমাদপুর"],[857654,8576,"কুমেদপুর"],[878254,8782,"ধুলিহর"],[881154,8811,"দৌলতপুর"],[898854,8988,"গাজীর খামার"],[905054,9050,"ফেনারাবাক"],[931954,9319,"গাবসারা"],[938554,9385,"যাদবপুর"],[945154,9451,"ডাংগীপাড়া"],[699155,6991,"কলম"],[706655,7066,"মহারাজপুর"],[727455,7274,"মেদনী"],[728355,7283,"গোহালাকান্দা"],[754755,7547,"ঘোষবাগ"],[785755,7857,"ডাকুয়া"],[786655,7866,"ধানখালী"],[811055,8110,"গড়গড়ি"],[824755,8247,"মাজবাড়ী"],[874355,8743,"যুগীখালী"],[874755,8747,"কুশলিয়া"],[878655,8786,"কাশিমাড়ী"],[879055,8790,"কুমিরা"],[897055,8970,"নয়াবিল"],[899055,8990,"খড়িয়া কাজির চর"],[908955,9089,"মোল্লাপাড়া-"],[910855,9495,"উসমানপুর"],[916255,9162,"মোগলগাঁও"],[936655,9366,"গোড়াই"],[948655,9486,"কাশীপুর"],[949525,9502,"জুলধা"],[949660,5079,"কাঞ্চনপুর"],[949701,9512,"কুশাখালী"],[63255,632,"খাঞ্জাপুর"],[66255,662,"চর গোপালপুর"],[91855,918,"পশ্চিম ইলিশা"],[108155,1081,"কাজলা"],[109455,1094,"মাজিহট্র"],[134955,1349,"কালোচোঁ (দক্ষিণ)"],[135855,1358,"কাদলা"],[153355,1533,"খিরাম"],[156155,1561,"জুলধা"],[157855,1578,"কালাপানিয়া"],[180755,1807,"জামজামি"],[192755,1927,"গল্লাই"],[221655,2216,"কাকারা"],[225655,2256,"উজানটিয়া"],[273055,2730,"ইসবপুর"],[291055,2910,"কালামৃধা"],[294755,2947,"কৈজুরী"],[296255,2962,"লস্করদিয়া"],[323055,3230,"নাকাই"],[355155,3551,"কুশলা"],[355855,3558,"খান্দারপাড়া"],[392955,3929,"ইসলামপুর"],[416155,4161,"খেদাপাড়া"],[475355,4753,"কয়রা"],[499455,4994,"গুনাইগাছ"],[514355,5143,"কুশাখালী"],[517355,5173,"চর গাজী"],[564655,5646,"জাগীর"],[583555,5835,"পশ্চিম জুরী"],[594455,5944,"কনকসার"],[599455,5994,"হাসাইল বানারী"],[617255,6172,"মোয়াজ্জেমপুর"],[647955,6479,"নিতপুর"],[655255,6552,"লক্ষ্মীপাশা"],[670255,6702,"কালাপাহাড়িয়া"],[676855,6768,"কায়েতপাড়া"],[108156,1081,"কর্নিবাড়ী"],[108556,1085,"মাঝিড়া"],[120756,1207,"হরষপুর"],[126356,1263,"কাইয়ূমপুর"],[137656,1376,"নায়েরগাঁও(উওর )"],[150856,1508,"খানখানাবাদ"],[157456,1574,"নোয়াজিশপুর"],[190956,1909,"ঝলম"],[191556,1915,"মাধবপুর"],[302556,3025,"মাতুভূঁঞা"],[329156,3291,"কাপাসিয়া"],[353256,3532,"লতিবপুর"],[361156,3611,"মক্রমপুর"],[448056,4480,"কাঁচেরকোল"],[507956,5079,"জিয়ারখী"],[544056,5440,"কয়ারিয়া"],[612256,6122,"পাইথল"],[701856,7018,"গোহালবাড়ী"],[750756,7507,"জীরতলী"],[811256,8112,"হামিরকুৎসা"],[857656,8576,"মদনখালী"],[866556,8665,"জপসা"],[870456,8704,"কাদাকাটি"],[885056,8850,"মনসুর নগর"],[949651,662,"দক্ষিণ উলানিয়া"],[949722,9515,"পাইথল"],[705657,7056,"নাচোল"],[731257,7312,"খগা খড়িবাড়ী"],[731557,7315,"হরিণচড়া"],[751057,7510,"পাঁচগাঁও"],[753657,7536,"জাহাজমারা"],[758057,7580,"কাদরা"],[768357,7683,"রানীনগর"],[773457,7734,"পামুলী"],[798757,7987,"সমুদয়কাঠী"],[813457,8134,"মাটিকাটা"],[819457,8194,"কামারগাঁ"],[820757,8207,"জামালপুর"],[822957,8229,"দেবগ্রাম"],[842557,8425,"ঘাগড়া"],[843657,8436,"কাপ্তাই"],[844757,8447,"জুরাছড়ি"],[847557,8475,"নানিয়ারচর"],[857357,8573,"কান্দি"],[866957,8669,"ডোমসার"],[884457,8844,"ঝাঐল"],[886157,8861,"ঘুড়কা"],[896757,8967,"নকলা"],[902357,9023,"কালারুকা-"],[902957,9029,"কুলঞ্জ"],[903257,9032,"মধ্যনগর"],[904757,9047,"পাইলগাও"],[912757,9127,"উত্তর রনিখাই"],[919457,9194,"খলাছড়া"],[932557,9325,"ধোপাখালী"],[949585,9505,"পৈল"],[13857,138,"কচুয়া"],[17757,177,"রায়েন্দা"],[37357,373,"ঘুমধুম"],[38957,389,"রোয়াংছড়ি"],[39157,391,"রেমাক্রী প্রাংশা"],[39557,395,"থানছি"],[42857,428,"ফুলঝুড়ি"],[92157,921,"কুতুবা"],[92557,925,"হাজারীগঞ্জ"],[92957,929,"মেদুয়া"],[95457,954,"লালমোহন"],[99157,991,"চাঁনপুর"],[102757,1027,"গোপালনগর"],[105457,1054,"মালঞ্চা"],[108857,1088,"কুসুম্বি"],[120257,1202,"ধরখার"],[150457,1504,"বটতলী"],[151257,1512,"পোপাদিয়া"],[153357,1533,"লেলাং"],[158657,1586,"মুরাদপুর"],[185557,1855,"সীমান্ত"],[193157,1931,"কনকাপৈত"],[198757,1987,"হেসাখাল"],[226657,2266,"খুনিয়া পালং"],[271757,2717,"ধর্মপুর"],[274357,2743,"পালশা"],[292157,2921,"চরঝাউকান্দা"],[298457,2984,"ঢেউখালী"],[301457,3014,"মহামায়া"],[309457,3094,"মংগলকান্দি"],[326757,3267,"মহদীপুর"],[328857,3288,"কচুয়া"],[333257,3332,"মধ্যপাড়া"],[338657,3386,"প্রহলাদপুর"],[362657,3626,"পাইকপাড়া"],[364457,3644,"পৈল"],[386157,3861,"মামুদপুর"],[396157,3961,"ঝাউগড়া"],[410957,4109,"জামদিয়া"],[413857,4138,"পাঁজিয়া"],[424057,4240,"কেওড়া"],[467757,4677,"লোগাং"],[468057,4680,"পাতাছড়া"],[474057,4740,"দিঘলিয়া"],[476957,4769,"জামিরা"],[487657,4876,"কারপাশা"],[487957,4879,"জাংগালিয়া"],[490657,4906,"জয়মনিরহাট"],[490857,4908,"কোদালকাটি"],[495257,4952,"কাঠালবাড়ী"],[506357,5063,"উসমানপুর"],[516557,5165,"লামচর"],[523357,5233,"নওদাবাস"],[548057,5480,"কবিরাজপুর"],[561057,5610,"ধামশ্বর"],[567057,5670,"ধানকোড়া"],[578757,5787,"কুতুবপুর"],[585657,5856,"মুন্সীবাজার"],[588357,5883,"রাজঘাট"],[595657,5956,"মোল্লাকান্দি"],[619457,6194,"কাঁঠাল"],[645057,6450,"খাজুর"],[686457,6864,"মির্জাপুর"],[690957,6909,"পাঁকা"],[694457,6944,"অর্জ্জুনপুর বরমহাটি"],[91858,918,"কাচিয়া"],[128558,1285,"নাটঘর"],[129058,1290,"গোকর্ণ"],[132258,1322,"হানারচর"],[156158,1561,"কচুয়াই"],[158258,1582,"খাগরিয়া"],[193358,1933,"গলিয়ারা দক্ষিণ"],[198158,1981,"নবীপুর(পূর্ব)"],[322458,3224,"খোলাহাটী"],[367758,3677,"কালিয়ার ভাংগা"],[391558,3915,"দেওয়ানগঞ্জ"],[441958,4419,"মহারাজপুর"],[509458,5094,"কুর্শা"],[548758,5487,"কুতুবপুর"],[562858,5628,"গোপীনাথপুর"],[587458,5874,"খলিলপুর"],[612358,6123,"মাওহা"],[618158,6181,"ফুলপুর"],[646058,6460,"হাপানিয়া"],[696358,6963,"খাজুরিয়া"],[733658,7336,"কাঠালী"],[772558,7725,"কাজলদিঘী কালিয়াগঞ্জ"],[827658,8276,"মুলঘর"],[857658,8576,"মিঠিপুর"],[869458,8694,"মূলনা"],[886758,8867,"নরিনা"],[889458,8894,"পুর্নিমাগাতি"],[933858,9338,"হাদিরা"],[934758,9347,"কোকডহরা"],[937658,9376,"মামুদ নগর"],[949458,9494,"মাহমুদপুর"],[949506,6955,"খাজুরা"],[708859,7088,"নয়ালাভাংগা"],[720459,7204,"সুখারী"],[720959,7209,"রায়পুর"],[724059,7240,"লেংগুড়া"],[752159,7521,"মুছাপুর"],[758359,7583,"জয়াগ"],[777359,7773,"কামাত কাজলদিঘী"],[783859,7838,"কালিশুরী"],[786659,7866,"মিঠাগঞ্জ"],[791459,7914,"ইকড়ি"],[813159,8131,"কিসমতগনকৈড়"],[840759,8407,"মারিশ্যা"],[862559,8625,"পূর্ব ডামুড্যা"],[863659,8636,"নাগের পাড়া"],[930959,9309,"কাঞ্চনপুর"],[932359,9323,"ফাজিল হাটি"],[939559,9395,"করটিয়া"],[15859,158,"মিঠাখালী"],[16059,160,"খাউলিয়া"],[44759,447,"কাজিরাবাদ"],[48559,485,"নাচনাপাড়া"],[66959,669,"মুলাদী"],[120459,1204,"দড়িকান্দি"],[121359,1213,"মাছিহাতা"],[134559,1345,"গুপটি (পঃ)"],[134759,1347,"গাজীপুর"],[153759,1537,"হাটহাজারী"],[155359,1553,"মীরসরাই"],[182359,1823,"মমিনপুর"],[183159,1831,"কার্পাসডাঙ্গা"],[194059,1940,"বনকোট/গুনাইঘর(দক্ষিণ)"],[197459,1974,"লছমনপুর"],[222459,2224,"খুরুস্কুল"],[224959,2249,"কালারমার ছড়া"],[261459,2614,"কুশুড়া"],[271059,2710,"কাটলা"],[322159,3221,"কঞ্চিপাড়া"],[360559,3605,"পুটিজুরী"],[390759,3907,"মেরুরচর"],[393659,3936,"রানাগাছা"],[395859,3958,"জোড়খালী"],[412359,4123,"নাভারণ"],[447159,4471,"নেপা"],[467059,4670,"মাটিরাঙ্গা"],[471259,4712,"গংগারামপুর"],[480259,4802,"কলমা"],[481159,4811,"সাদেকপুর"],[485459,4854,"উসমানপুর"],[490959,4909,"রমনা"],[515859,5158,"কেরোয়া"],[520259,5202,"কমলাবাড়ী"],[545459,5454,"কুনিয়া"],[558559,5585,"শালিখা"],[562259,5622,"নালী"],[567859,5678,"তেওতা"],[586559,5865,"কর্মধা"],[612059,6120,"কুশমাইল"],[680759,6807,"নারায়নপুর"],[686059,6860,"মহিষাশুড়া"],[691559,6915,"জোনাইল"],[10860,108,"যাত্রাপুর"],[65160,651,"জাগুয়া"],[102060,1020,"নামুজা"],[128560,1285,"নবীনগর (পশ্চিম)"],[134960,1349,"হাটিলা (পশ্চিম)"],[137660,1376,"উপাদী(উত্তর)"],[139560,1395,"মেহের (উঃ)"],[157060,1570,"পোমরা"],[198760,1987,"জোড্ডা পশ্চিম"],[263860,2638,"শাক্তা"],[271260,2712,"পাল্টাপুর"],[276460,2764,"শংকরপুর"],[277760,2777,"মমিনপুর"],[291860,2918,"ময়না"],[302960,3029,"মোটবী"],[328260,3282,"জামালপুর"],[333460,3334,"জামালপুর"],[333660,3336,"রায়েদ"],[353260,3532,"মাঝিগাতী"],[367160,3671,"ধর্মঘর"],[411160,4111,"পাশাপোল"],[419060,4190,"লছমনপুর"],[480660,4806,"হিলচিয়া"],[483360,4833,"জয়সিদ্ধি"],[484260,4842,"কাদির জঙ্গল"],[484960,4849,"লতিবাবাদ"],[514360,5143,"লাহারকান্দি"],[568260,5682,"জামির্তা"],[611360,6113,"কাচিনা"],[616560,6165,"খেরুয়াজানি"],[647560,6475,"নজিপুর"],[670460,6704,"নোয়াগাঁও"],[694160,6941,"খুবজীপুর"],[734560,7345,"মাগুড়া বিনোদ"],[758760,7587,"কাদির হানিফ"],[762260,7622,"হরিপুর"],[765560,7655,"হেমায়েতপুর"],[767260,7672,"কাশিনাথপুর"],[795860,7958,"মঠবাড়ীয়া"],[824760,8247,"মদাপুর"],[845860,8458,"কালাপাকুজ্জ্যা"],[855860,8558,"গোপালপুর"],[861460,8614,"মহিষার"],[870460,8704,"খাজরা"],[885060,8850,"নাটুয়ারপাড়া"],[887860,8878,"রতনকান্দি"],[893760,8937,"নলকুড়া"],[910860,9108,"পশ্চিম গৌরিপুর"],[911760,9117,"মাথিউরা"],[913160,9131,"মোগলা বাজার"],[913860,9138,"লক্ষ্মীপাশা"],[932860,9328,"ঘাটাইল"],[948260,9482,"খনগাঁও"],[724761,7247,"মাসকা"],[789561,7895,"লাউকাঠী"],[817261,8172,"হরিপুর"],[878261,8782,"ঘোনা"],[898861,8988,"কামারের চর"],[902761,9027,"পাথরিয়া"],[903361,9033,"লক্ষ্মীপুর"],[60761,607,"কবাই"],[104061,1040,"নারুয়ামালা"],[121361,1213,"মজলিশপুর"],[153361,1533,"নানুপুর"],[193161,1931,"কাশিনগর"],[221661,2216,"কৈয়ারবিল"],[266261,2662,"জয়কৃষ্ণপুর"],[299061,2990,"মাঝারদিয়া"],[323061,3230,"রাজাহার"],[354361,3543,"পারুলিয়া"],[355861,3558,"মহারাজপুর"],[416161,4161,"কুলটিয়া"],[443361,4433,"নিয়ামতপুর"],[473061,4730,"রঘুনাথপুর"],[476461,4764,"লস্কর"],[499461,4994,"হাতিয়া"],[503961,5039,"মথুরাপুর"],[555761,5557,"কছুন্দি"],[597461,5974,"লতব্দী"],[598461,5984,"পাটাভোগ"],[612461,6124,"হালুয়াঘাট"],[619461,6194,"মঠবাড়ী"],[644761,6447,"মৈনম"],[657661,6576,"মূলিয়া"],[685261,6852,"গোতাশিয়া"],[686461,6864,"মির্জারচর"],[128562,1285,"নবীনগর (পূর্ব)"],[154762,1547,"লোহাগড়া"],[182362,1823,"পদ্মবিলা"],[191562,1915,"মালাপাড়া"],[199462,1994,"কলাকান্দি"],[224962,2249,"কুতুবজোম"],[855862,8558,"কাফ্রিখাল"],[866962,8669,"মাহমুদপুর"],[699163,6991,"লালোর"],[703763,7037,"পার্বতীপুর"],[725663,7256,"মাঘান-সিয়াদার"],[726363,7263,"সমাজসহিলদেও"],[727463,7274,"মৌগাতি"],[728363,7283,"হোগলা"],[736463,7364,"পঞ্চপুকুর"],[750763,7507,"কাদির পুর"],[760563,7605,"লক্ষ্মীপুর"],[761663,7616,"নতুন ভারেঙ্গা"],[761963,7619,"খানমরিচ"],[763363,7633,"হাদল"],[763963,7639,"সাহা পুর"],[794763,7947,"সয়না রঘুনাথপুর"],[797663,7976,"সেখমাটিয়া"],[811063,8110,"মনিগ্রাম"],[811263,8112,"ঝিকরা"],[842163,8421,"ভুষন ছড়া"],[850363,8503,"কুতুবপুর"],[852763,8527,"কোলকোন্দ"],[854963,8549,"সদ্যপুস্করনী"],[857663,8576,"পাঁচগাছী"],[859263,8592,"হাড়িয়ারকুঠি"],[866563,8665,"কেদারপুর"],[872563,8725,"পারুলিয়া"],[874363,8743,"কেড়াগাছি"],[874763,8747,"মথুরেশপুর"],[878663,8786,"মুন্সিগঞ্জ"],[879063,8790,"মাগুড়া বিনোদ"],[888963,8889,"সগুনা"],[899063,8990,"কুড়িকাহনিয়া"],[912063,9120,"খাজাঞ্চি"],[914163,9141,"নন্দিরগাঁও"],[915363,9153,"নিজপাট"],[936663,9366,"জামুর্কী"],[940863,9408,"ধনতলা"],[948663,9486,"লেহেম্বা"],[949463,9494,"নারগুন"],[949723,9515,"পাঁচবাগ"],[949728,9516,"মোকামতলা"],[11463,114,"সন্তোষপুর"],[13463,134,"নলধা-মৌভোগ"],[30463,304,"চৈক্ষ্যং"],[31463,314,"সুয়ালক"],[35163,351,"লামা সদর"],[40963,409,"গুলিশাখালী"],[61063,610,"সলিয়াবাকপুর"],[63263,632,"মাহিলাড়া"],[66263,662,"দড়িরচর খাজুরিয়া"],[69463,694,"ওটরা"],[92563,925,"জাহানপুর"],[108163,1081,"কুতুবপুর"],[109463,1094,"মোকামতলা"],[126363,1263,"কসবা (পশ্চিম)"],[132263,1322,"ইব্রাহিমপুর"],[135863,1358,"কড়ইয়া"],[150863,1508,"পুঁইছড়ী"],[157463,1574,"নোয়াপাড়া"],[180763,1807,"জেহালা"],[190963,1909,"খোশবাস (উত্তর)"],[191863,1918,"ময়নামতি"],[192763,1927,"দোল্লাই নবাবপুর"],[197263,1972,"মুদাফফরগঞ্জ দক্ষিণ"],[197463,1974,"মৈশাতুয়া"],[198163,1981,"নবীপুর(পশ্চিম)"],[229063,2290,"টেকনাফ"],[229463,2294,"রত্না পালং"],[261863,2618,"নয়াবাড়ী"],[273063,2730,"নশরতপুর"],[275663,2756,"রসুল পুর"],[276063,2760,"ভেড়ভেড়ী"],[291063,2910,"কাউলীবেড়া"],[294763,2947,"কানাইপুর"],[295663,2956,"মেগচামী"],[329163,3291,"রামজীবন"],[355163,3551,"পিঞ্জুরী"],[361163,3611,"মান্দারী"],[381363,3813,"সোনামুখী"],[387463,3874,"ধরঞ্জি"],[392963,3929,"কুলকান্দি"],[398563,3985,"পিংনা"],[410463,4104,"সিদ্দিপাশা"],[424063,4240,"নথুল্লাবাদ"],[424363,4243,"কাঁঠালীয়া"],[441463,4414,"কাপাসাটিয়া"],[441963,4419,"নলডাঙ্গা"],[448063,4480,"মির্জাপুর"],[464363,4643,"কবাখালী"],[464963,4649,"খাগড়াছড়ি"],[466563,4665,"মুবাছড়ি"],[466763,4667,"মানিকছড়ি"],[471763,4717,"কামারখোলা"],[496163,4961,"নারায়নপুর"],[507963,5079,"ঝাউদিয়া"],[513363,5133,"চর কাদিরা"],[544063,5440,"কাজীবাকাই"],[548763,5487,"মাদবরের চর"],[556663,5566,"নহাটা"],[559563,5595,"সব্দালপুর"],[574763,5747,"মটমুড়া"],[581463,5814,"নিজবাহাদুরপুর"],[588063,5880,"রাজনগর"],[592463,5924,"হোসেন্দী"],[594463,5944,"খিদিরপাড়া"],[599463,5994,"যশলং"],[612263,6122,"পাঁচবাগ"],[613163,6131,"মগটুলা"],[617263,6172,"মুশুল্লী"],[618163,6181,"রহিমগঞ্জ"],[619463,6194,"মোক্ষপুর"],[640363,6403,"মনিয়ারী"],[640663,6406,"কোলা"],[642863,6428,"জাহানপুর"],[646963,6469,"পারইল"],[648563,6485,"মিরাট"],[648663,6486,"পাতাড়ী"],[652863,6528,"খাশিয়াল"],[655263,6552,"লোহাগড়া"],[670263,6702,"খাগকান্দা"],[670663,6706,"মদনপুর"],[675863,6758,"কাশীপুর"],[676863,6768,"মুড়াপাড়া"],[687663,6876,"জয়নগর"],[102064,1020,"নিশিন্দারা"],[137964,1379,"সাদুল্লাপুর"],[156164,1561,"কাশিয়াইশ"],[193664,1936,"মারুকা"],[302964,3029,"পাচঁগাছিয়া"],[353264,3532,"নিজড়া"],[686464,6864,"মুছাপুর"],[909264,9092,"তাহিরপুর সদর"],[910864,9495,"পশ্চিম পৈলনপুর"],[949557,1987,"জোড্ডা পূর্ব"],[696365,6963,"লক্ষ্মীপুর খোলাবাড়ীয়া"],[708865,7088,"পাঁকা"],[733665,7336,"খুটামারা"],[758765,7587,"কালাদরাফ"],[777365,7773,"মাগুড়া বিনোদ"],[783865,7838,"কনকদিয়া"],[817265,8172,"হুজুরীপাড়া"],[827365,8273,"মৌরাট"],[827665,8276,"পাঁচুরিয়া"],[855865,8558,"খোড়াগাছ"],[869465,8694,"নাওডোবা"],[886765,8867,"পোরজনা"],[889465,8894,"রামকৃষ্ণপুর"],[913165,9131,"মোল্লার গাঁও"],[932365,9323,"লাউহাটি"],[933865,9338,"হেমনগর"],[934765,9347,"নাগবাড়ী"],[937665,9376,"মোকনা"],[939565,9395,"কাতুলী"],[16065,160,"মোড়েলগঞ্জ"],[91865,918,"উত্তর দিঘলদী"],[126365,1263,"খাড়েরা"],[129065,1290,"গুনিয়াউক"],[134565,1345,"পাইকপাড়া (উঃ)"],[134965,1349,"হাটিলা (পূর্ব)"],[139565,1395,"মেহের (দঃ)"],[153765,1537,"মেখল"],[155365,1553,"মিঠানালা"],[157865,1578,"মগধরা"],[158265,1582,"মার্দাশা"],[194065,1940,"জাফরগঞ্জ"],[196765,1967,"জগন্নাথপুর"],[261465,2614,"নান্নার"],[322465,3224,"কুপতালা"],[367765,3677,"করগাঁও"],[391565,3915,"হাতীভাংগা"],[393665,3936,"রশিদপুর"],[412365,4123,"নির্বাসখোলা"],[414765,4147,"কাশিমপুর"],[447165,4471,"পান্তাপাড়া"],[509465,5094,"মালিহাদ"],[517365,5173,"চর পোড়াগাছা"],[523965,5239,"মদাতী"],[525565,5255,"মোগলহাট"],[562865,5628,"হারুকান্দি"],[586565,5865,"কুলাউড়া"],[587465,5874,"মনুমুখ"],[646065,6460,"হাঁসাইগাড়ী"],[686065,6860,"মেহেরপাড়া"],[11466,114,"কলাতলা"],[13866,138,"মঘিয়া"],[42866,428,"গৌরীচন্না"],[92166,921,"পক্ষিয়া"],[92566,925,"জিন্নাগড়"],[95466,954,"লর্ডহার্ডিঞ্জ"],[102766,1027,"গোসাইবাড়ী"],[105466,1054,"মুরইল"],[108866,1088,"মির্জাপুর"],[120766,1207,"পাহাড়পুর"],[150466,1504,"চাতরী"],[151266,1512,"সারোয়াতলী"],[151866,1518,"হাসিমপুর"],[153366,1533,"নারায়ন হাট"],[158666,1586,"ছলিমপুর"],[226666,2266,"কাউয়ারখোপ"],[271766,2717,"ফরক্কাবাদ"],[273866,2738,"কাজিহাল"],[298466,2984,"কৃষ্ণপুর"],[309466,3094,"মতিগঞ্জ"],[326766,3267,"মনোহরপুর"],[328866,3288,"কামালের পাড়া"],[333266,3332,"মৌচাক"],[338666,3386,"রাজাবাড়ী"],[359166,3591,"কুশলী"],[362666,3626,"রানীগাঁও"],[364466,3644,"রাজিউড়া"],[384766,3847,"জামালপুর"],[385866,3858,"মাত্রাই"],[396166,3961,"কুলিয়া"],[410966,4109,"জহুরপুর"],[413866,4138,"সাগরদাড়ি"],[424066,4240,"কির্ত্তিপাশা"],[427366,4273,"নলছিটি"],[474066,4740,"গাজীরহাট"],[484566,4845,"লোহাজুড়ী"],[487966,4879,"নারান্দী"],[490666,4906,"পাইকের ছড়া"],[516566,5165,"নোয়াগাঁও"],[523366,5233,"পাটিকাপাড়া"],[548066,5480,"কদমবাড়ী"],[561066,5610,"জিয়নপুর"],[567066,5670,"ফুকুর হাটি"],[585666,5856,"পতন উষার"],[588366,5883,"সাতগাঁও"],[619466,6194,"রামপুর"],[645066,6450,"মহাদেবপুর"],[694466,6944,"ঈশ্বরদী"],[731266,7312,"নাউতারা"],[731566,7315,"জোড়াবাড়ী"],[750766,7507,"কুতুবপুর"],[751066,7510,"পরকোট"],[753666,7536,"নলচিরা"],[758066,7580,"কেশার পাড়"],[768366,7683,"সাগরকান্দি"],[773466,7734,"শালডাংগা"],[798766,7987,"সারেংকাঠী"],[813466,8134,"মোহনপুর"],[820766,8207,"জংগল"],[857366,8573,"পারুল"],[866966,8669,"পালং"],[886166,8861,"নলকা"],[896766,8967,"পাঠাকাটা"],[902966,9029,"রফিনগর"],[903266,9032,"পাইকুরাটি"],[904766,9047,"পাটলী"],[915966,9159,"লক্ষ্মীপ্রসাদ পশ্চিম"],[919466,9194,"মানিকপুর"],[935766,9357,"গোলাবাড়ি"],[949498,9141,"ডৌবাড়ি"],[949586,9505,"রাজিউড়া"],[949706,9513,"নারায়ন হাট"],[706667,7066,"নারায়নপুর"],[723867,7238,"মেন্দিপুর"],[724767,7247,"মোজাফরপুর"],[738567,7385,"কাশিরাম বেলপুকুর"],[770467,7704,"রাধানগর"],[779067,7790,"শালবাহান"],[785767,7857,"গলাচিপা"],[787667,7876,"মজিদবাড়িয়া"],[789567,7895,"মাদারবুনিয়া"],[815367,8153,"মৌগাছি"],[818267,8182,"পুঠিয়া"],[845867,8458,"লংগদু"],[848767,8487,"মগবান"],[854267,8542,"শহীদবাগ"],[855867,8558,"লতিবপুর"],[878267,8782,"ঝাউডাংগা"],[881167,8811,"ধুকুরিয়াবেড়া"],[898867,8988,"কামারিয়া"],[903367,9033,"মান্নারগাও"],[905067,9050,"জামালগঞ্জ"],[910867,9108,"পূর্ব পৈলনপুর"],[931967,9319,"গোবিন্দাসী"],[936667,9366,"লতিবপুর"],[938567,9385,"কাকড়াজান"],[945167,9451,"গেদুড়া"],[949634,9357,"কুরাগাছা "],[949658,9050,"জামালগঞ্জ সদর"],[60367,603,"মাধবপাশা"],[60767,607,"কলসকাঠী"],[63667,636,"হরিনাথপুর"],[100667,1006,"নশরতপুর"],[103367,1033,"তালোড়া"],[104067,1040,"নশিপুর"],[128567,1285,"রসুল্লাবাদ"],[132267,1322,"মৈশাদী"],[156167,1561,"কেলিশহর"],[198167,1981,"পাহাড়পুর"],[199467,1994,"কড়িকান্দি"],[221667,2216,"খুটাখালী"],[224567,2245,"লেমশীখালী"],[266267,2662,"কৈলাইল"],[272167,2721,"নাফানগর"],[296267,2962,"কোদালিয়া শহীদ নগর"],[304167,3041,"ফুলগাজী"],[323067,3230,"রাখালবুরুজ"],[333067,3330,"মির্জাপুর"],[354367,3543,"পুইশুর"],[355867,3558,"মোচনা"],[360267,3602,"কাকাইলছেও"],[366867,3668,"মোড়াকরি"],[416167,4161,"মনিরামপুর"],[428467,4284,"সাটুরিয়া"],[444267,4442,"কুশনা"],[473067,4730,"রংপুর"],[476467,4764,"লতাচাপলী"],[477567,4775,"শ্রীফলতলা"],[479467,4794,"ছাগলাদাহ"],[482767,4827,"সাহেদল"],[485967,4859,"কেওয়ারজোড়"],[489267,4892,"রাউতি"],[491867,4918,"নাওডাঙ্গা"],[501567,5015,"জুনিয়াদহ"],[503967,5039,"পেয়ারপুর"],[527067,5270,"পাটগ্রাম"],[555767,5557,"কুচিয়ামোড়া"],[583567,5835,"পূর্ব জুরী"],[597467,5974,"মধ্যপাড়া"],[598467,5984,"রাঢ়ীখাল"],[612467,6124,"জুগলী"],[613167,6131,"রাজিবপুর"],[615267,6152,"খাগডহর"],[618167,6181,"রামভদ্রপুর"],[644767,6447,"মান্দা"],[685267,6852,"কাচিকাটা"],[694167,6941,"মশিন্দা"],[35168,351,"রূপসীপাড়া"],[120468,1204,"ফরদাবাদ "],[196768,1967,"কালীর বাজার "],[333081,3330,"পিরুজালী"],[441968,4419,"পদ্মকর"],[548768,5487,"নিলখী"],[949468,9494,"রহিমানপুর"],[949594,1972,"মুদাফফরগঞ্জ উত্তর"],[949606,2717,"রাজারামপুর"],[721869,7218,"গাওকান্দিয়া"],[734569,7345,"নিতাই"],[753669,7536,"নিঝুমদ্বীপ"],[765569,7655,"মালঞ্চী"],[767269,7672,"ক্ষেতুপাড়া"],[785769,7857,"গজালিয়া"],[795869,7958,"মিরুখালী"],[798069,7980,"শংকরপাশা"],[811269,8112,"যোগীপাড়া"],[850369,8503,"লোহানীপাড়া"],[857669,8576,"পীরগঞ্জ"],[861469,8614,"নারায়নপুর"],[866569,8665,"মোক্তারের চর"],[870469,8704,"কুল্যা"],[885069,8850,"নিশ্চিন্তপুর"],[887869,8878,"সয়দাবাদ"],[897069,8970,"নন্নী"],[913869,9138,"লক্ষণাবন্দ"],[932869,9328,"জামুরিয়া"],[948269,9482,"কোষারাণীগঞ্জ"],[949550,7364,"৪নং পলাশবাড়ী"],[949622,1933,"গলিয়ারা উত্তর"],[949690,9511,"কোনাখালী"],[10869,108,"কাড়া পাড়া"],[65169,651,"কাশীপুর"],[102069,1020,"নুনগোলা"],[126369,1263,"কুটি"],[150869,1508,"পুকুরিয়া"],[157069,1570,"দক্ষিন রাজানগর"],[157469,1574,"পাহাড়তলী"],[158269,1582,"নলুয়া"],[190969,1909,"খোশবাস(দক্ষিণ)"],[191869,1918,"মোকাম"],[198769,1987,"মৌকরা"],[199469,1994,"মজিদপুর"],[221669,2216,"কোনাখালী"],[263869,2638,"শুভাঢ্যা"],[271269,2712,"শতগ্রাম"],[276469,2764,"শশরা"],[276969,2769,"কুশদহ"],[277769,2777,"মোস্তফাপুর"],[302569,3025,"পূর্ব চন্দ্রপুর"],[328269,3282,"খোর্দ্দ কোমরপুর"],[329169,3291,"শান্তিরাম"],[333047,3330,"ভাওয়াল গড়"],[333469,3334,"জাংগালিয়া"],[333669,3336,"সনমানিয়া"],[353269,3532,"পাইক কান্দি"],[361169,3611,"মুরাদপুর"],[367169,3671,"জগদীশপুর"],[411169,4111,"পাতিবিলা"],[419069,4190,"নেজামপুর"],[448069,4480,"নিত্যানন্দপুর"],[471769,4717,"পানখালী"],[480669,4806,"হুমাইপুর"],[484969,4849,"মহিনন্দ"],[496169,4961,"নেওয়াশী"],[507169,5071,"নন্দলালপুর"],[544069,5440,"লক্ষ্মীপুর"],[568269,5682,"জামশা"],[574769,5747,"রায়পুর"],[611369,6113,"মল্লিক বাড়ী"],[612269,6122,"রসুল পুর"],[616569,6165,"কুমারগাতা"],[647569,6475,"নির্মইল"],[670469,6704,"পিরোজপুর"],[92570,925,"কুকরী মুকুরী"],[95470,954,"পশ্চিম চর উমেদ"],[134970,1349,"উত্তর রাজারগাঁও"],[156170,1561,"খরনা"],[157870,1578,"মাইটভাংগা"],[197470,1974,"নাথেরপেটুয়া"],[226670,2266,"রশিদ নগর"],[514370,5143,"মান্দারী"],[750770,7507,"মীর ওয়ারিশ পুর"],[754770,7547,"নরোত্তমপুর"],[762270,7622,"মথুরাপুর"],[819470,8194,"পাঁচন্দর"],[824770,8247,"মৃগী"],[910870,9108,"পূর্ব গৌরীপুর"],[915970,9159,"সাতবাঁক(পূর্বের দীঘির পাড় পশ্চিম)"],[949552,304,"কুরুকপাতা"],[949699,9512,"মান্দারী"],[699171,6991,"রামানন্দ খাজুরা"],[708871,7088,"ছত্রাজিতপুর"],[720471,7204,"শুনই"],[720971,7209,"সাহতা"],[724071,7240,"নাজিরপুর"],[728371,7283,"জারিয়া"],[752171,7521,"রামপুর"],[777371,7773,"পঞ্চগড়"],[783871,7838,"কেশবপুর"],[786671,7866,"নীলগঞ্জ"],[791471,7914,"নদমুলা-শিয়ালকাঠী"],[812571,8125,"নিমপাড়া"],[813171,8131,"মাড়িয়া"],[840771,8407,"রুপকারী"],[842971,8429,"কেংড়াছড়ি"],[847871,8478,"গাইন্দ্যা ইউনিয়ন"],[854971,8549,"সাতগড়া"],[859271,8592,"কুর্শা"],[862571,8625,"শিধলকুড়া"],[863671,8636,"নলমুড়ি"],[874371,8743,"কেরালকাতা"],[874771,8747,"মৌতলা"],[878671,8786,"নূরনগর"],[879071,8790,"নগরঘাটা"],[882771,8827,"স্থল"],[899071,8990,"রাণীশিমুল"],[908671,9086,"হবিবপুর"],[909271,9092,"বাদাঘাট"],[912771,9127,"তেলিখাল"],[913571,9135,"মাইজ গাঁও"],[930971,9309,"কাশিল"],[932371,9323,"পাথরাইল"],[936671,9366,"মহেড়া"],[939571,9395,"কাকুয়া"],[948671,9486,"নন্দুয়ার"],[949659,9050,"জামালগঞ্জ উত্তর"],[16071,160,"নিশানবাড়ীয়া"],[17371,173,"পেড়িখালী"],[40971,409,"হলদিয়া"],[41971,419,"ডৌয়াতলা"],[44771,447,"মোকামিয়া"],[48571,485,"পাথরঘাটা"],[63271,632,"নলচিরা"],[66271,662,"জাংগালিয়া"],[66971,669,"নাজিরপুর"],[96571,965,"৩নং উত্তর সাকুচিয়া"],[109471,1094,"পীরব"],[134571,1345,"পাইকপাড়া (দঃ)"],[134771,1347,"নীলকমল"],[135871,1358,"সাচার"],[153371,1533,"পাইন্দং"],[153771,1537,"মির্জাপুর"],[155371,1553,"মঘাদিয়া"],[180771,1807,"খাদিমপুর"],[182371,1823,"শংকরচন্দ্র"],[183171,1831,"কুড়ালগাছি"],[192771,1927,"মাধাইয়া"],[193171,1931,"মুন্সীরহাট"],[194071,1940,"এলাহাবাদ"],[197571,1975,"মানিকারচর"],[222471,2224,"পি,এম, খালী"],[224971,2249,"মাতারবাড়ী"],[261471,2614,"রোয়াইল"],[271071,2710,"খাঁনপুর"],[273071,2730,"পুনট্রি"],[291071,2910,"মানিকদহ"],[294771,2947,"কৃষ্ণনগর"],[322171,3221,"উদাখালী"],[355171,3551,"রাধাগঞ্জ"],[360571,3605,"সাতকাপন"],[390771,3907,"নিলক্ষিয়া"],[392971,3929,"নোয়ার পাড়া"],[393671,3936,"শাহবাজপুর"],[395871,3958,"কড়ইচড়া"],[412371,4123,"পানিসারা"],[414771,4147,"কচুয়া"],[466171,4661,"লক্ষ্মীছড়ি"],[471271,4712,"জলমা"],[480271,4802,"কাস্তল"],[481171,4811,"শিবপুর"],[484271,4842,"কিরাটন"],[485471,4854,"রামদী"],[490971,4909,"রাণীগঞ্জ"],[497971,4979,"রৌমারী"],[506371,5063,"শোমসপুর"],[513371,5133,"চর কালকিনি"],[515871,5158,"রায়পুর"],[520271,5202,"মহিষখোচা"],[545471,5454,"মুস্তফাপুর"],[558571,5585,"শতখালী"],[562271,5622,"পয়লা"],[564671,5646,"কৃষ্ণপুর"],[567871,5678,"উলাইল"],[586571,5865,"পৃথিম পাশা"],[594471,5944,"কুমারভোগ"],[599471,5994,"কামারখাড়া"],[617271,6172,"নান্দাইল"],[648671,6486,"সাপাহার"],[652871,6528,"মাউলী"],[655271,6552,"মল্লিকপুর"],[670271,6702,"মাহমুদপুর"],[680771,6807,"পাটুলী"],[686471,6864,"নিলক্ষ্মীয়া"],[691571,6915,"মাঝগাঁও"],[120772,1207,"পত্তন"],[128572,1285,"রতনপুর"],[191872,1918,"পীরযাত্রাপুর"],[198172,1981,"বাবুটিপাড়া"],[221672,2216,"লক্ষ্যারচর"],[267272,2672,"পাথালিয়া"],[296272,2962,"পুড়াপাড়া"],[323072,3230,"শালমারা"],[355872,3558,"ননীক্ষির"],[416172,4161,"মনোহরপুর"],[475372,4753,"মহারাজপুর"],[480672,4806,"কৈলাগ"],[499472,4994,"পান্ডুল"],[612372,6123,"রামগোপালপুর"],[618172,6181,"রামপুর"],[785772,7857,"গোলখালী"],[811272,8112,"কাচারী কোয়ালীপাড়া"],[855872,8558,"মিলনপুর"],[897072,8970,"মরিচপুরান"],[908972,9089,"রঙ্গার চর-"],[915972,9159,"লক্ষ্মী প্রসাদ পূর্ব"],[949571,6155,"রামপুর"],[696373,6963,"মধ্যনগর"],[703773,7037,"রাধানগর"],[725673,7256,"নায়েকপুর"],[726373,7263,"সুয়াইর"],[736473,7364,"লক্ষীচাপ"],[758373,7583,"নদনা"],[761673,7616,"পুরান ভারেঙ্গা"],[763973,7639,"ছলিমপুর"],[772573,7725,"ময়দানদিঘী"],[797673,7976,"শাখারীকাঠী"],[852773,8527,"লক্ষ্মীটারী"],[869473,8694,"পালের চর"],[886773,8867,"পোতাজিয়া"],[888973,8889,"তালম"],[889473,8894,"সলংগা"],[912073,9120,"লামাকাজী"],[914173,9141,"রুস্তমপুর"],[933873,9338,"ঝাঐল"],[934773,9347,"নারান্দিয়া"],[937673,9376,"নাগরপুর"],[940873,9408,"দুওসুও"],[949473,9494,"রায়পুর"],[949507,6955,"মাধনগর"],[13473,134,"পিলজংগ"],[61073,610,"সৈয়দকাঠী"],[69473,694,"সাতলা"],[91873,918,"রাজাপুর"],[92573,925,"মুজিব নগর"],[102073,1020,"রাজাপুর"],[106773,1067,"নন্দীগ্রাম"],[109573,1095,"সোনাতলা"],[129073,1290,"হরিপুর"],[137973,1379,"ষাটনল"],[154773,1547,"পদুয়া"],[156173,1561,"কোলাগাঁও"],[193373,1933,"পূর্ব জোড়কানন"],[193673,1936,"মোহাম্মদপুর পশ্চিম"],[198773,1987,"মক্রবপুর"],[261873,2618,"রাইপাড়া"],[295673,2956,"নওয়াপাড়া"],[302573,3025,"রাজাপুর"],[322473,3224,"লক্ষ্মীপুর"],[353273,3532,"রঘুনাথপুর"],[367773,3677,"কুর্শি"],[387473,3874,"কুসুম্বা"],[398573,3985,"পোগলদিঘা"],[410473,4104,"শ্রীধরপুর"],[427373,4273,"রানাপাশা"],[441473,4414,"রঘুনাথপুর"],[441973,4419,"পাগলাকানাই"],[471773,4717,"সুতারখালী"],[497773,4977,"রাজারহাট"],[509473,5094,"ফুলবাড়ীয়া"],[525573,5255,"মহেন্দ্রনগর"],[548773,5487,"পাঁচ্চর"],[556673,5566,"পলাশবাড়িয়া"],[559573,5595,"শ্রীকোল"],[562873,5628,"কাঞ্চনপুর"],[574773,5747,"সাহারবাটী"],[588073,5880,"টেংরা"],[592473,5924,"ইমামপুর"],[611673,6116,"পোড়া কান্দুলিয়া"],[640373,6403,"পাঁচুপুর"],[640673,6406,"মথুরাপুর"],[646073,6460,"কীর্ত্তিপুর"],[646973,6469,"রসুল পুর"],[648573,6485,"পারইল"],[687673,6876,"মাছিমপুর"],[60774,607,"নলুয়া"],[104074,1040,"নেপালতলী"],[123374,1233,"তালশহর (পশ্চিম)"],[266274,2662,"কলাকোপা"],[304174,3041,"জি এম হাট"],[354374,3543,"রাজপাট"],[443374,4433,"রায়গ্রাম"],[473074,4730,"রুদাঘরা"],[503974,5039,"ফিলিপনগর"],[523374,5233,"সানিয়াজান"],[555774,5557,"মঘী"],[597474,5974,"মালখানগর"],[598474,5984,"শ্রীনগর"],[612474,6124,"কৈচাপুর"],[615274,6152,"কুষ্টিয়া"],[644774,6447,"নুরুল্যাবাদ"],[657674,6576,"শাহাবাদ"],[685274,6852,"ক্ষিদিরপুর"],[686474,6864,"পলাশতলী"],[724774,7247,"নওয়াপাড়া"],[789574,7895,"মরিচবুনিয়া"],[878274,8782,"কুশখালী"],[898874,8988,"লছমনপুর"],[701875,7018,"জামবাড়িয়া"],[736475,7364,"রামনগর"],[758775,7587,"নিয়াজপুর"],[785775,7857,"কলাগাছিয়া"],[789575,7895,"পটুয়াখালী"],[811275,8112,"মাড়িয়া"],[827375,8273,"বাবুপাড়া"],[850375,8503,"মধুপুর"],[857675,8576,"রায়পুর"],[897075,8970,"পোড়াগাঁও"],[913175,9131,"সিলাম"],[949576,4740,"যোগীপোল"],[949632,9357,"মহিষমারা "],[949668,9508,"চামরদানী"],[108175,1081,"নারচী"],[128575,1285,"ছলিমগঞ্জ"],[134975,1349,"বাকিলা"],[150875,1508,"সাধনপুর"],[157475,1574,"রাউজান"],[157875,1578,"মুছাপুর"],[190975,1909,"পয়ালগাছা"],[191875,1918,"রাজাপুর"],[291875,2918,"পরমেশ্বরদী"],[329175,3291,"সর্বানন্দ"],[361175,3611,"পৈলারকান্দি"],[448075,4480,"সারুটিয়া"],[464975,4649,"পেরাছড়া"],[496175,4961,"নুনখাওয়া"],[499475,4994,"সাহেবের আলগা"],[507975,5079,"মজমপুর"],[514375,5143,"উত্তর হামছাদী"],[544075,5440,"নবগ্রাম"],[612275,6122,"রাওনা"],[13876,138,"রাড়ীপাড়া"],[15676,156,"কোদালিয়া "],[17776,177,"সাউথ খালী"],[38976,389,"তারাছা"],[39176,391,"রুমা"],[39576,395,"তিন্দু"],[42876,428,"কেওড়াবুনিয়া"],[92176,921,"সাচরা"],[92576,925,"নীলকমল"],[92976,929,"উত্তর জয়নগর"],[95476,954,"রমাগঞ্জ"],[99176,991,"সোনাপুর"],[102776,1027,"কালেরপাড়া"],[105476,1054,"নাহরট্র"],[120276,1202,"মনিয়ন্ধ"],[129476,1294,"সরাইল"],[132276,1322,"রাজরাজেশ্বর"],[150476,1504,"হাইলধর"],[151276,1512,"শাকপুরা"],[151876,1518,"জোয়ারা"],[153376,1533,"রাংগামাটিয়া"],[156176,1561,"কুসুমপুরা"],[158276,1582,"পুরানগড়"],[185576,1855,"উথুলী"],[195476,1954,"মাথাভাংগা"],[198176,1981,"পূর্বধইর(পূর্ব)"],[226676,2266,"রাজারকূল"],[271776,2717,"মঙ্গলপুর"],[273876,2738,"খয়েরবাড়ী"],[274376,2743,"সিংড়া"],[292176,2921,"গাজীরটেক"],[298476,2984,"নারিকেলবাড়ীয়া"],[301476,3014,"পাঠান নগর"],[309476,3094,"নবাবপুর"],[326776,3267,"পবনাপুর"],[328876,3288,"পদুমশহর"],[333276,3332,"শ্রীফলতলী"],[359176,3591,"পাটগাতী"],[362676,3626,"সানখলা"],[364476,3644,"রিচি"],[384776,3847,"মোহাম্মদাবাদ"],[385876,3858,"পুনট"],[396176,3961,"মাহমুদপুর"],[410976,4109,"নারিকেলবাড়ীয়া"],[413876,4138,"সুফলাকাঠি"],[424076,4240,"নবগ্রাম"],[467076,4670,"তবলছড়ি"],[467776,4677,"পানছড়ি"],[468076,4680,"রামগড়"],[476976,4769,"ফুলতলা"],[484576,4845,"মসুয়া"],[487676,4876,"নিকলী"],[490676,4906,"পাথর ডুবি"],[490876,4908,"মোহনগঞ্জ"],[495276,4952,"মোগলবাসা"],[523376,5233,"সিংগীমারী"],[548076,5480,"খালিয়া"],[561076,5610,"কালিয়া হরিপুর"],[567076,5670,"হরগজ"],[576076,5760,"মহাজনপুর"],[585676,5856,"রহিমপুর"],[588376,5883,"সিন্দুর খাঁন"],[595676,5956,"পঞ্চসার"],[613176,6131,"সরিষা"],[618176,6181,"রুপসী"],[619476,6194,"সাখুয়া"],[645076,6450,"রাইগাঁ"],[690976,6909,"জামনগর"],[694476,6944,"কদমচিলান"],[705676,7056,"নেজামপুর"],[731276,7312,"পশ্চিম ছাতনাই"],[731576,7315,"কেতকীবাড়ী"],[751076,7510,"রাম নারায়ণপুর"],[753676,7536,"সোনাদিয়া"],[758076,7580,"মোহাম্মদপুর"],[768376,7683,"সাতবাড়ীয়া"],[773476,7734,"সোনাহার মল্লিকাদহ"],[798776,7987,"সোহাগদল"],[813476,8134,"পাকড়ী"],[822976,8229,"উজানচর"],[842576,8425,"কলমপতি"],[843676,8436,"রাইখালী"],[844776,8447,"মৈদং"],[847576,8475,"সাবেক্ষ্যং"],[857376,8573,"পীরগাছা"],[866976,8669,"রুদ্রকর"],[884476,8844,"দৌলতপুর"],[886176,8861,"পাঙ্গাসী"],[896776,8967,"টালকি"],[902376,9023,"নোয়ারাই"],[902976,9029,"রাজানগর"],[903276,9032,"সেলবরষ"],[904776,9047,"রাণীগঞ্জ"],[915976,9159,"দীঘির পাড় পূর্ব"],[919476,9194,"সুলতানপুর"],[949587,9505,"রিচি"],[949665,9507,"ইসলামাবাদ"],[949713,9514,"পূর্বধইর(পূর্ব)"],[708877,7088,"শাহবাজপুর"],[721877,7218,"কাকৈরগড়া"],[758377,7583,"নাটেশ্বর"],[762277,7622,"মূলগ্রাম"],[765577,7655,"মালিগাছা"],[767277,7672,"নাগডেমরা"],[783877,7838,"মদনপুরা"],[795877,7958,"সাপলেজা"],[798077,7980,"শারিকতলা-ডুমরিতলা"],[819477,8194,"সরনজাই"],[852777,8527,"নোহালী"],[861477,8614,"রামভদ্রপুর"],[870477,8704,"প্রতাপনগর"],[885077,8850,"সোনামুখী"],[887877,8878,"শিয়ালকোল -"],[897077,8970,"রাজনগর"],[901877,9018,"পলাশ"],[908977,9089,"সুরমা-"],[911777,9117,"মুড়িয়া"],[913877,9138,"উত্তর বাদেপাশা"],[932877,9328,"লোকেরপাড়া"],[939577,9395,"মগড়া"],[948277,9482,"পীরগঞ্জ"],[949580,1349,"দ্বাদশগ্রাম"],[10877,108,"খাঁনপুর"],[16077,160,"পঞ্চকরণ"],[17377,173,"রাজনগর"],[65177,651,"রায়পাশা-কড়াপুর"],[102077,1020,"সাবগ্রাম"],[108877,1088,"শাহ-বন্দেগী"],[120477,1204,"উজানচর (পূর্ব)"],[123377,1233,"শরীফ পুর"],[134577,1345,"রুপসা (উঃ)"],[153777,1537,"নাংগলমোড়া"],[155377,1553,"উসমানপুর"],[157077,1570,"রাংগুনিয়া"],[194077,1940,"রাজামেহার"],[197277,1972,"কান্দিরপাড়"],[199477,1994,"নারান্দিয়া"],[261477,2614,"সানোরা"],[263877,2638,"তারানগর"],[271277,2712,"সাতৈর"],[276477,2764,"শেখপুরা"],[276977,2769,"মাহমুদপুর"],[277777,2777,"পলাশবাড়ী"],[302577,3025,"রামনগর"],[328277,3282,"কামার পাড়া"],[333677,3336,"সিংহশ্রী"],[353277,3532,"সাহা পুর"],[367177,3671,"আন্দিউড়া"],[393677,3936,"শরীফ পুর"],[411177,4111,"ফুলসারা"],[414777,4147,"লেবুতলা"],[419077,4190,"পুটখালী"],[447177,4471,"শ্যামকুড়"],[480677,4806,"মাইজচর"],[484277,4842,"নিয়ামতপুর"],[484977,4849,"মাইজখাপন"],[506377,5063,"শিমুলিয়া"],[507177,5071,"পান্টি"],[520277,5202,"পলাশী"],[545477,5454,"পাঁচখোলা"],[568277,5682,"শায়েস্তা"],[581477,5814,"সুজানগর"],[586577,5865,"রাউৎগাঁও"],[611377,6113,"মেদুয়ারী"],[612077,6120,"নওগাঁ"],[616577,6165,"মানকোন"],[642877,6428,"খেলনা"],[647577,6475,"পাটীচরা"],[670477,6704,"সাদিপুর"],[686077,6860,"নজরপুর"],[225678,2256,"মগনামা"],[267278,2672,"সাভার ক্যান্টনমেন্ট"],[299078,2990,"রামকান্তপুর"],[323078,3230,"সাপমারা"],[355878,3558,"পশারগাতী"],[416178,4161,"মশ্বিমনগর"],[475378,4753,"মহেশ্বরীপুর"],[499478,4994,"তবকপুর"],[686478,6864,"পাড়াতলী"],[785778,7857,"পানপট্টি"],[855878,8558,"মির্জাপুর"],[902778,9027,"শিমুলবাক"],[903378,9033,"পান্ডারগাও"],[935778,9357,"মির্জাবাড়ী"],[949671,9508,"উত্তর বংশীকুন্ডা "],[699179,6991,"শেরকোল"],[727479,7274,"রৌহা"],[728379,7283,"খলিশাউর"],[760579,7605,"মাজপাড়া"],[761979,7619,"পারভাংগুড়া"],[794779,7947,"শিয়ালকাঠী"],[811079,8110,"পাকুড়িয়া"],[842179,8421,"সুবলং"],[854979,8549,"তম্পদ"],[859279,8592,"সয়ার"],[872579,8725,"সখিপুর"],[874379,8743,"কুশোডাংগা"],[874779,8747,"নলতা"],[878679,8786,"পদ্মপুকুর"],[879079,8790,"সরুলিয়া"],[899079,8990,"সিংগাবরুনা"],[948679,9486,"নেকমরদ"],[949479,9494,"রাজাগাঁও"],[949517,9501,"কড়াইবাড়ীয়া"],[949529,9503,"সিন্দুকছড়ি"],[949683,9510,"রাজাগাঁও"],[11479,114,"শিবপুর"],[31479,314,"টংকাবতী"],[35179,351,"সারাই"],[40979,409,"কড়ইবাড়িয়া"],[60279,602,"রাজিহার"],[66279,662,"লতা"],[109479,1094,"রায়নগর"],[135879,1358,"পাথৈর"],[180779,1807,"খাসকররা"],[192779,1927,"মাইজখার"],[229079,2290,"হোয়াইক্যং"],[229479,2294,"ফালংখালী"],[273079,2730,"সাইতাড়া"],[275679,2756,"সুন্দরপুর"],[276079,2760,"গোয়াল ডিহি"],[291079,2910,"নাছিরাবাদ"],[294779,2947,"মাচ্চার"],[355179,3551,"রামশীল"],[381379,3813,"তিলকপুর"],[392979,3929,"পলবান্ধা"],[424379,4243,"পাটিখালঘাটা"],[441979,4419,"পোড়াহাতি"],[464379,4643,"মেরুং"],[466579,4665,"সিন্দুকছড়ি"],[513379,5133,"চর লরেঞ্চ"],[548779,5487,"সন্যাসীর চর"],[599479,5994,"কাঠাদিয়া শিমুলিয়া"],[617279,6172,"রাজগাতি"],[648679,6486,"শিরন্টি"],[652879,6528,"পহরডাঙ্গা"],[655279,6552,"নলদী"],[670279,6702,"সদাসদি"],[670679,6706,"মুছাপুর"],[675879,6758,"কুতুবপুর"],[676879,6768,"রূপগঞ্জ"],[686379,6863,"জিনারদী"],[91880,918,"দক্ষিন দিঘলদী"],[129080,1290,"কুন্দপুকুর"],[139580,1395,"রায়শ্রী (উঃ)"],[153380,1533,"রোসাংগিরী"],[154780,1547,"পুটিবিলা"],[193380,1933,"পশ্চিম জোড়কানন"],[198780,1987,"পেরিয়া"],[221680,2216,"সাহারবিল"],[322480,3224,"মালিবাড়ী"],[367780,3677,"নবীগঞ্জ"],[509480,5094,"পোড়াদহ"],[514380,5143,"পাবর্তীনগর"],[562880,5628,"লেছড়াগঞ্জ"],[581480,5814,"দক্ষিনভাগ (উত্তর)"],[587480,5874,"মোস্তফাপুর"],[733680,7336,"মীরগঞ্জ"],[750780,7507,"রাজগঞ্জ"],[758780,7587,"নোয়াখালী"],[772580,7725,"মাড়েয়া বামনহাট"],[827380,8273,"পাট্টা"],[827680,8276,"রামকান্তপুর"],[869480,8694,"পূর্ব নাওডোবা"],[886780,8867,"রূপবাটি"],[889480,8894,"সলপ"],[901880,9018,"সলুকাবাদ"],[932580,9325,"মুশুদ্দি"],[933880,9338,"মির্জাপুর"],[934780,9347,"পাইকড়া"],[937680,9376,"পাকুটিয়া"],[939580,9395,"মাহমুদনগর"],[949691,9511,"সাহারবিল"],[723881,7238,"নগর"],[724781,7247,"পাইকুরা"],[770481,7704,"তোড়িয়া"],[779081,7790,"তেতুলিয়া"],[785581,7855,"মুরাদিয়া"],[787681,7876,"মির্জাগঞ্জ"],[813481,8134,"গোদাগাড়ী"],[815381,8153,"রায়ঘাটি"],[818281,8182,"শিলমাড়িয়া"],[819481,8194,"তালন্দ"],[845881,8458,"মাইনীমূখ"],[848781,8487,"সাপছড়ি"],[854281,8542,"টেপা মধুপুর"],[878281,8782,"লাবসা"],[881181,8811,"রাজাপুর"],[898881,8988,"পাকুড়িয়া"],[903381,9033,"সুরমা-"],[905081,9050,"সাচনা বাজার"],[910881,9495,"সাদিপুর"],[931981,9319,"নিকরাইল"],[938581,9385,"কালিয়া"],[945181,9451,"হরিপুর"],[949714,9514,"পূর্ব ধইর(পশ্চিম)"],[60381,603,"রহমতপুর"],[60781,607,"নিয়ামতি"],[63681,636,"হিজলা গৌরবদী"],[100681,1006,"সান্তাহার"],[103381,1033,"জিয়ানগর"],[104081,1040,"রামেশ্বরপুর"],[109581,1095,"পাকুল্লা"],[120481,1204,"ছলিমাবাদ"],[121381,1213,"তালশহর (পূর্ব)"],[128581,1285,"বড়াইল"],[132281,1322,"শাহমাহমুদপুর"],[150481,1504,"জুঁইদন্ডী"],[198181,1981,"পূর্ব ধইর(পশ্চিম)"],[224581,2245,"উত্তর ধুরুং"],[266281,2662,"নয়নশ্রী"],[272181,2721,"রণগাঁও"],[274781,2747,"খট্টা মাধবপাড়া"],[304181,3041,"মুন্সীরহাট"],[354381,3543,"রাতইল"],[360281,3602,"শিবপাশা"],[366881,3668,"মুড়িয়াউক"],[428481,4284,"শুক্তাগড়"],[443381,4433,"রাখালগাছী"],[444281,4442,"সব্দালপুর"],[473081,4730,"সাহস"],[477581,4775,"টি. এস. বাহিরদিয়া"],[479481,4794,"তেরখাদা"],[482781,4827,"সিধলা"],[485981,4859,"মিঠামইন"],[489281,4892,"তালজাংগা"],[491881,4918,"শিমুলবাড়ী"],[501581,5015,"মোকারিমপুর"],[503981,5039,"প্রাগপুর"],[513381,5133,"চর মার্টিন"],[527081,5270,"শ্রীরামপুর"],[597481,5974,"রাজানগর"],[598481,5984,"ষোলঘর"],[612381,6123,"সহনাটি"],[612481,6124,"নড়াইল"],[618181,6181,"ছনধরা"],[644781,6447,"পরানপুর"],[657681,6576,"শেখহাটী"],[685281,6852,"লেবুতলা"],[686481,6864,"রাধানগর"],[694181,6941,"নাজিরপুর"],[102082,1020,"শাখারিয়া"],[126382,1263,"মেহারী"],[137682,1376,"নায়েরগাঁও(দক্ষিণ)"],[139582,1395,"রায়শ্রী (দঃ)"],[150882,1508,"সরল"],[190982,1909,"লক্ষ্মীপুর"],[191582,1915,"সাহেবাবাদ"],[197482,1974,"সরশপুর"],[302982,3029,"ছনুয়া"],[329182,3291,"সোনারায়"],[353282,3532,"সাতপাড়"],[361182,3611,"পুকড়া"],[496182,4961,"রায়গঞ্জ"],[507982,5079,"মনোহরদিয়া"],[544082,5440,"রমজানপুর"],[612282,6122,"সালটিয়া"],[736482,7364,"সংগলসী"],[811282,8112,"নরদাস"],[850382,8503,"রাধানগর"],[857682,8576,"রামনাথপুর"],[866582,8665,"নশাসন"],[909282,9092,"বড়দল"],[949579,1936,"দৌলতপুর"],[949609,9385,"দাড়িয়াপুর"],[706683,7066,"রাণীহাটি"],[720483,7204,"তেলিগাতী"],[720983,7209,"সিংধা"],[724083,7240,"পোগলা"],[752183,7521,"সিরাজপুর"],[777383,7773,"সাতমেরা"],[783883,7838,"নওমালা"],[786683,7866,"টিয়াখালী"],[791483,7914,"তেলিখালী"],[813183,8131,"নওয়াপাড়া"],[840783,8407,"সাজেক"],[855883,8558,"ময়েনপুর"],[862583,8625,"সিড্যা"],[863683,8636,"সামন্তসার"],[930983,9309,"কাউলজানী"],[934783,9347,"পারখী"],[939583,9395,"ছলিমপুর"],[949513,9500,"রাঙ্গাবালি"],[949537,9504,"পেরুল দক্ষিণ"],[949592,6528,"পাঁচগ্রাম"],[949610,9385,"বহুরিয়া"],[15883,158,"সোনাইলতলা"],[16083,160,"পুটিখালী"],[17383,173,"রামপাল"],[44783,447,"সরিষামুড়ি"],[48583,485,"রায়হানপুর"],[66983,669,"সফিপুর"],[120483,1204,"সোনারামপুর"],[121383,1213,"রামরাইল"],[123383,1233,"তারুয়া"],[128583,1285,"সাতমোড়া"],[134583,1345,"রুপসা (দঃ)"],[155383,1553,"সাহেরখালী"],[158283,1582,"ছদাহা"],[182383,1823,"তিতুদহ"],[183183,1831,"নতিপোতা"],[193383,1933,"পেরুল (দক্ষিণ)"],[194083,1940,"ভানী"],[222483,2224,"পোকখালী"],[224983,2249,"শাপলাপুর"],[225683,2256,"পেকুয়া"],[261483,2614,"সোমবাগ"],[267283,2672,"শিমুলিয়া"],[271083,2710,"পলি প্রয়াগপুর"],[296283,2962,"রামনগর"],[322183,3221,"উড়িয়া"],[323083,3230,"শাখাহার"],[355883,3558,"রাঘদী"],[360583,3605,"স্নান ঘাট"],[390783,3907,"সাধুরপাড়া"],[393683,3936,"শ্রীপুর"],[395883,3958,"সিধুলী"],[412383,4123,"শংকরপুর"],[414783,4147,"নরেন্দ্রপুর"],[416183,4161,"নেহালপুর"],[447183,4471,"এস,বি,কে"],[467083,4670,"তাইন্দং"],[471283,4712,"সুরখালী"],[476483,4764,"রাড়ুলী"],[480283,4802,"খয়েরপুর আবদুল্লাপুর"],[481183,4811,"শিমুলকান্দি"],[485483,4854,"শলুয়া"],[490983,4909,"থানাহাট"],[497983,4979,"শৌলমারী"],[499483,4994,"থেতরাই"],[513383,5133,"হাজির হাট"],[515883,5158,"সোনাপুর"],[520283,5202,"সাপ্টীবাড়ী"],[525583,5255,"পঞ্চগ্রাম"],[545483,5454,"পেয়ারপুর"],[558583,5585,"তালখড়ি"],[562283,5622,"সিংজুরী"],[567883,5678,"উথুলী"],[583583,5835,"সাগর নাল"],[612083,6120,"পুটিজানা"],[680783,6807,"সল্লাবাদ"],[686083,6860,"পাইকারচর"],[691583,6915,"নগর"],[13484,134,"শুভদিয়া"],[61084,610,"উদয়কাঠী"],[69484,694,"শিকারপুর"],[106784,1067,"থালতা মাঝগ্রাম"],[109584,1095,"তেকানী- চুকাইনগর"],[193684,1936,"মোহাম্মদপুর পূর্ব"],[197284,1972,"আজগরা"],[261884,2618,"সুতারপাড়া"],[273884,2738,"শিবনগর"],[290384,2903,"টগরবন্দ"],[295684,2956,"রায়পুর"],[387484,3874,"মোহাম্মদপুর"],[398584,3985,"সাতপোয়া"],[410484,4104,"শুভরাড়া"],[427384,4273,"সিদ্ধকাঠী"],[441484,4414,"তাহেরহুদা"],[441984,4419,"সাগান্না"],[471784,4717,"তিলডাংগা"],[497784,4977,"উমর মজিদ"],[556684,5566,"রাজাপুর"],[559584,5595,"শ্রীপুর"],[574784,5747,"ষোলটাকা"],[588084,5880,"উত্তরভাগ"],[592484,5924,"টেংগারচর"],[612484,6124,"শাকুয়াই"],[640384,6403,"সাহাগোলা"],[640684,6406,"মিঠিপুর"],[642884,6428,"উমার"],[646984,6469,"শ্রীমন্তপুর"],[648584,6485,"রানীনগর"],[686484,6864,"রায়পুরা"],[687684,6876,"পুটিয়া"],[703784,7037,"রহনপুর"],[725684,7256,"তিয়শ্রী"],[726384,7263,"তেতুলিয়া"],[750784,7507,"রসুল পুর"],[761684,7616,"রুপপুর"],[763384,7633,"পুংগুলী"],[763984,7639,"সাঁড়া"],[785284,7852,"রণগোপালদী"],[797684,7976,"শ্রীরামকাঠী"],[852784,8527,"মর্ণেয়া"],[888984,8889,"তাড়াশ"],[912084,9120,"রামপাশা"],[914184,9141,"তোয়াকুল"],[940884,9408,"পাড়িয়া"],[949484,9494,"রুহিয়া"],[949684,9510,"রুহিয়া"],[731285,7312,"পূর্ব ছাতনাই"],[731585,7315,"পাংগা মটুকপুর"],[751085,7510,"সাহা পুর"],[753685,7536,"সুখচর"],[758085,7580,"নবী পুর"],[758785,7587,"নোয়ান্নাই"],[768385,7683,"ভায়না"],[773485,7734,"সুন্দর দিঘী"],[798785,7987,"সুটিয়াকাঠী"],[811285,8112,"সোনাডাংগা"],[813485,8134,"রিশিকুল"],[820785,8207,"নারুয়া"],[824785,8247,"রতনদিয়া"],[857385,8573,"তাম্বুলপুর"],[866985,8669,"শৌলপাড়া"],[886185,8861,"সোনাখাড়া"],[896785,8967,"উরফা"],[902385,9023,"গোবিন্দগঞ্জ সৈদেরগাঁও"],[902985,9029,"তাড়ল"],[903285,9032,"সুখাইড় রাজাপুর (উত্তর)"],[904785,9047,"সৈয়দপুর"],[913185,9131,"তেতলী"],[915985,9159,"রাজাগঞ্জ"],[919485,9194,"জকিগঞ্জ"],[932585,9325,"পাইস্কা"],[949526,9502,"শিকলবাহা"],[949600,5440,"পূর্ব এনােয়েতনগর"],[949664,9507,"ইসলামপুর"],[949707,9513,"সুয়াবিল"],[949715,9514,"রামচন্দ্রপুর(উত্তর)"],[15685,156,"কুলিয়া"],[42885,428,"এম,বালিয়াতলী"],[92585,925,"নুরাবাদ"],[92985,929,"দক্ষিন জয়নগর"],[99185,991,"শম্ভুপুর"],[102785,1027,"মথুরাপুর"],[105485,1054,"পাইকারচর"],[108885,1088,"সীমাবাড়ী"],[120285,1202,"মোগড়া"],[129485,1294,"শাহবাজপুর"],[132285,1322,"রামপুর"],[139585,1395,"সুচিপাড়া (উঃ)"],[150485,1504,"পরৈকোড়া"],[151285,1512,"শ্রীপুর-খরনদ্বীপ"],[151885,1518,"কাঞ্চনাবাদ"],[153385,1533,"সুয়াবিল"],[156185,1561,"শিকলবাহা"],[157885,1578,"রহমতপুর"],[158685,1586,"সোনাইছড়ি"],[193185,1931,"শুভপুর"],[193685,1936,"পদুয়া"],[195485,1954,"নিলখী"],[198185,1981,"রামচন্দ্রপুর(উত্তর)"],[199485,1994,"সাতানী"],[226685,2266,"দক্ষিণ মিঠাছড়ি"],[271785,2717,"রাণীপুকুর"],[291885,2918,"রুপাপাত"],[298485,2984,"সদরপুর"],[301485,3014,"রাধানগর"],[309485,3094,"সোনাগাজী"],[322485,3224,"মোল্লার চর"],[326785,3267,"পলাশবাড়ী"],[328885,3288,"সাঘাটা"],[333285,3332,"সূত্রাপুর"],[338685,3386,"তেলীহাটি"],[362685,3626,"সাটিয়াজুরী"],[364485,3644,"শায়েস্তাগঞ্জ"],[384785,3847,"পুরানাপৈল"],[385885,3858,"উদয়পুর"],[396185,3961,"নাংলা"],[410985,4109,"রায়পুর"],[413885,4138,"ত্রিমোহিনী"],[424085,4240,"পোনাবালিয়া"],[474085,4740,"সেনহাটি"],[481185,4811,"শ্রীনগর"],[484585,4845,"মুমুরদিয়া"],[487685,4876,"সিংপুর"],[487985,4879,"পাটুয়াভাঙ্গা"],[490685,4906,"শিলখুড়ি"],[495285,4952,"পাঁচগাছী"],[514385,5143,"শাকচর"],[523385,5233,"সিন্দুর্না"],[548085,5480,"পাইকপাড়া"],[561085,5610,"খলশী"],[567085,5670,"সাটুরিয়া"],[576085,5760,"মোনাখালী"],[581485,5814,"উত্তর শাহবাজপুর"],[585685,5856,"শমশেরনগর"],[588385,5883,"শ্রীমংগল"],[595685,5956,"রামপাল"],[612385,6123,"সিধলা"],[613185,6131,"সোহাগী"],[619485,6194,"ত্রিশাল"],[645085,6450,"সফাপুর"],[694485,6944,"লালপুর"],[10886,108,"রাখালগাছী"],[65186,651,"শায়েস্তাবাদ"],[102086,1020,"শেখেরকোলা"],[121386,1213,"সাদেকপুর"],[128586,1285,"শিবপুর"],[137686,1376,"উপাদী(দক্ষিণ)"],[157086,1570,"সরফভাটা"],[193686,1936,"পশ্চিম পাঁচগাছিয়া"],[198786,1987,"রায়কোট দক্ষিণ"],[263886,2638,"তেঘরিয়া"],[271286,2712,"শিবরামপুর"],[276486,2764,"সুন্দরবন"],[276986,2769,"পুটিমারা"],[277786,2777,"রামপুর"],[302986,3029,"শর্শদী"],[328286,3282,"নলডাংগা"],[333686,3336,"তরগাঁও"],[353286,3532,"শুকতাইল"],[367186,3671,"নওয়াপাড়া"],[411186,4111,"সিংহঝুলি"],[419086,4190,"শার্শা"],[480686,4806,"পিরোজপুর"],[483386,4833,"মৃগা"],[484286,4842,"নোয়াবাদ"],[484986,4849,"মাড়িয়া"],[507186,5071,"সদকী"],[568286,5682,"সিংগাইর"],[611386,6113,"রাজৈ"],[647586,6475,"পত্নীতলা"],[670486,6704,"শম্ভুপুরা"],[721886,7218,"কুল্লাগড়া"],[734586,7345,"পুটিমারী"],[762286,7622,"নিমাইচড়া"],[767286,7672,"নন্দনপুর"],[795886,7958,"টিকিকাটা"],[798086,7980,"শিকদার মল্লিক"],[843686,8436,"ওয়াগ্গা"],[861486,8614,"সখিপুর"],[870486,8704,"শোভনালী"],[885086,8850,"শুভগাছা"],[897086,8970,"রামচন্দ্রকুড়া মন্ডলিয়া পাড়া"],[899086,8990,"শ্রীবরদী"],[903386,9033,"বাংলাবাজার"],[911786,9117,"শেওলা"],[932886,9328,"রসুলপুর"],[948286,9482,"সৈয়দপুর"],[949539,1855,"মনোহরপুর"],[949553,4138,"সাতবািড়য়া"],[949591,9494,"রুহিয়া পশ্চিম"],[949685,9510,"রুহিয়া পশ্চিম"],[696387,6963,"পিপরুল"],[699187,6991,"তাজপুর"],[727487,7274,"সিংহেরবাংলা"],[728387,7283,"নারান্দিয়া"],[733687,7336,"শিমুলবাড়ী"],[750787,7507,"শরীফ পুর"],[772587,7725,"পাঁচপীর"],[812587,8125,"শলুয়া"],[817287,8172,"পারিলা"],[827687,8276,"শহীদ ওয়াহাবপুর"],[854987,8549,"তপধান"],[869487,8694,"সেনের চর"],[874387,8743,"কয়লা"],[874787,8747,"রতনপুর"],[878687,8786,"রমজাননগর"],[879087,8790,"তাল সদর"],[886787,8867,"হাবিবুল্লানগর"],[889487,8894,"উধুনিয়া"],[934787,9347,"সল্লা"],[936687,9366,"তরফপুর"],[937687,9376,"সহবতপুর"],[948687,9486,"রাতোর"],[949508,6955,"পিপরুল"],[949538,9504,"পেরুল উ‌ত্তর"],[949729,9516,"সৈয়দপুর"],[40987,409,"কুকুয়া"],[60287,602,"রত্নপুর"],[66287,662,"মেহেন্দিগঞ্জ"],[91887,918,"ভেদুরিয়া"],[109487,1094,"সৈয়দপুর"],[129087,1290,"নাসিরনগর"],[135887,1358,"সহদেবপুর (পূর্ব)"],[158287,1582,"সাতকানিয়া"],[180787,1807,"কুমারী"],[192787,1927,"বাতাঘাসি"],[193387,1933,"পেরুল (উ‌ত্তর)"],[197287,1972,"উত্তরদা"],[221687,2216,"সুরাজপুর মাণিকপুর"],[273087,2730,"সাতনালা"],[291087,2910,"নুরুল্যাহগঞ্জ"],[294787,2947,"নর্থ চ্যানেল"],[322487,3224,"রামচন্দ্রপুর"],[355187,3551,"সাদুল্লাপুর"],[367787,3677,"পানিউন্দা"],[391587,3915,"পাররাম রামপুর"],[392987,3929,"পাথর্শী"],[466787,4667,"তিনটহরী"],[509487,5094,"সদরপুর"],[513387,5133,"পাটারির হাট"],[514387,5143,"তেওয়ারী গঞ্জ"],[517387,5173,"চর রমিজ"],[562887,5628,"রামকৃষ্ণপুর"],[564687,5646,"নবগ্রাম"],[587487,5874,"নাজিরাবাদ"],[594487,5944,"মেদেনীমন্ডল"],[599487,5994,"পাঁচগাঁও"],[617287,6172,"শেরপুর"],[646087,6460,"শিকারপুর"],[647987,6479,"তেতুলিয়া"],[652887,6528,"পেড়লী"],[655287,6552,"নোয়াগ্রাম"],[670287,6702,"সাতগ্রাম"],[60788,607,"পাদ্রীশিবপুর"],[92588,925,"রসুলপুর"],[104088,1040,"সোনারায়"],[108188,1081,"সারিয়াকান্দি"],[120488,1204,"তেজখালী"],[121388,1213,"সুলতানপুর"],[128588,1285,"শ্যামগ্রাম"],[150888,1508,"শেখেরখীল"],[156188,1561,"শোভনদন্ডী"],[157488,1574,"উরকিরচর"],[190988,1909,"শিলমুড়ি উত্তর"],[191588,1915,"শশীদল"],[261488,2614,"সুয়াপুর"],[266288,2662,"শিকারীপাড়া"],[329188,3291,"শ্রীপুর"],[354388,3543,"সাজাইল"],[361188,3611,"সুজাতপুর"],[443388,4433,"শিমলা রোকনপুর"],[448088,4480,"ত্রিবেণী"],[473088,4730,"শরাফপুর"],[496188,4961,"রামখানা"],[503988,5039,"রামকৃষ্ণপুর"],[507988,5079,"পাটিকাবাড়ী"],[544088,5440,"সাহেবরামপুর"],[555788,5557,"রাঘবদাইড়"],[597488,5974,"রশুনিয়া"],[598488,5984,"শ্যামসিদ্ধি"],[612288,6122,"টাংগাবো"],[615288,6152,"পরানগঞ্জ"],[644788,6447,"প্রসাদপুর"],[657688,6576,"শিঙ্গাশোলপুর"],[724788,7247,"রোয়াইল বাড়ী আমতলা"],[736488,7364,"সোনারায়"],[785588,7855,"পাংগাসিয়া"],[811288,8112,"শ্রীপুর"],[850388,8503,"রামনাথপুর"],[857688,8576,"শানেরহাট"],[866588,8665,"নওয়াপাড়া"],[898888,8988,"রৌহা"],[910888,9495,"তাজপুর"],[949596,1831,"নাটুদাহ"],[949724,9515,"টাংগাবো"],[706689,7066,"শাহজাহানপুর"],[708889,7088,"শ্যামপুর"],[783889,7838,"নাজিরপুর"],[855889,8558,"পায়রাবন্দ"],[902789,9027,"পশ্চিম বীরগাও"],[949489,9494,"সালন্দর"],[949556,1987,"রায়কোট উত্তর"],[15889,158,"সুন্দরবন"],[16089,160,"রামচন্দ্রপুর"],[134589,1345,"সুবিদপুর (পূর্ব)"],[153789,1537,"শিকারপুর"],[155389,1553,"ওয়াহেদপুর"],[194089,1940,"রসুল পুর"],[225689,2256,"রাজাখালী"],[267289,2672,"তেঁতুলঝোড়া"],[299089,2990,"সোনাপুর"],[323089,3230,"শিবপুর"],[393689,3936,"তিতপাল্লা"],[412389,4123,"শিমুলিয়া"],[414789,4147,"নওয়াপাড়া"],[416189,4161,"রোহিতা"],[441989,4419,"সাধুহাটি"],[447189,4471,"স্বরুপপুর"],[467789,4677,"উল্টাছড়ি"],[476489,4764,"সোলাদানা"],[514389,5143,"টুমচর"],[520289,5202,"সারপুকুর"],[545489,5454,"রাস্তি"],[548789,5487,"শিরুয়াইল"],[586589,5865,"শরীফ পুর"],[612089,6120,"রাধাকানাই"],[686089,6860,"পাঁচদোনা"],[120290,1202,"আখাউড়া (উত্তর)"],[128590,1285,"শ্রীরামপুর"],[129490,1294,"শাহজাদাপুর"],[132290,1322,"সাখুয়া"],[137990,1379,"সুলতানাবাদ"],[139590,1395,"সুচিপাড়া (দঃ)"],[153390,1533,"সমিতিরহাট"],[157890,1578,"সন্তোষপুর"],[193190,1931,"শ্রীপুর"],[193690,1936,"বারপাড়া"],[196790,1967,"পাঁচথুবি"],[198190,1981,"রামচন্দ্রপুর(দক্ষিণ)"],[291890,2918,"সাতৈর"],[302590,3025,"সিন্দুরপুর"],[353290,3532,"উলপুর"],[367790,3677,"বড় ভাকৈর পূর্ব"],[507190,5071,"সাদিপুর"],[514390,5143,"দক্ষিণ হামছাদী"],[613190,6131,"তারুন্দিয়া"],[618190,6181,"সিংহেশ্বর"],[758790,7587,"পূর্ব চর মটুয়া"],[827390,8273,"সরিষা"],[902390,9023,"ছৈলা আফজলাবাদ"],[902790,9027,"পশ্চিম পাগলা"],[903290,9032,"বংশীকুন্ডা উত্তর"],[916290,9162,"টুকের বাজার"],[939590,9395,"পোড়াবাড়ী"],[949548,925,"আহাম্মদপুর"],[949518,9501,"নিশানবাড়ীয়া"],[949616,9328,"লক্ষিন্দর"],[949716,9514,"টনকী"],[40991,409,"নিশানবাড়ীয়া"],[120791,1207,"ইছাপুরা"],[156191,1561,"দক্ষিণ ভূর্ষি"],[158291,1582,"সোনাকানিয়া"],[198191,1981,"টনকী"],[480291,4802,"পূর্ব অষ্টগ্রাম"],[513391,5133,"তোরাবগঞ্জ"],[686491,6864,"শ্রীনগর"],[157892,1578,"সারিকাইত"],[414792,4147,"রামনগর"],[902392,9023,"সিংচাপইর"],[902792,9027,"পূর্ব বীরগাও"],[903392,9033,"নরসিংপুর"],[909292,9092,"শ্রীপুর উত্তর"],[935792,9357,"শোলাকুড়ি"],[785593,7855,"শ্রীরামপুর"],[121393,1213,"নাটাই (উত্তর)"],[225693,2256,"শীলখালী"],[10894,108,"ষাটগম্বুজ"],[17394,173,"উজলকুড়"],[40994,409,"পঞ্চ করালিয়া"],[60794,607,"রঙ্গশ্রী"],[63294,632,"সরিকল"],[63694,636,"মেমানিয়া"],[65194,651,"টুংগীবাড়ীয়া"],[66294,662,"উত্তর উলানিয়া"],[69494,694,"শোলক"],[91894,918,"ভেলুমিয়া"],[109494,1094,"শিবগঞ্জ"],[120494,1204,"বাঞ্ছারামপুর (উত্তর)"],[121394,1213,"বুধল"],[126394,1263,"মূলগ্রাম"],[129094,1290,"পূর্বভাগ"],[129494,1294,"উত্তর পানিশ্বর"],[132294,1322,"তরপুরচন্ডী"],[135894,1358,"সহদেবপুর (পশ্চিম)"],[137994,1379,"ফতেপুর(পশ্চিম)"],[150894,1508,"শীলকুপ"],[156194,1561,"জিরি"],[157094,1570,"শিলক"],[157494,1574,"পশ্চিম গুজরা"],[158294,1582,"পশ্চিম ঢেমশা"],[180794,1807,"নাগদাহ"],[190994,1909,"শিলমুড়ি দক্ষিণ"],[191894,1918,"ষোলনল"],[192794,1927,"সুহিলপুর"],[193694,1936,"সুন্দলপুর"],[196794,1967,"উত্তর দূর্গাপুর"],[197494,1974,"উত্তর হাওলা"],[198194,1981,"শ্রীকাইল"],[198794,1987,"সাতবাড়ীয়া"],[221694,2216,"পশ্চিম বড় ভেওলা"],[261494,2614,"সুতিপাড়া"],[263894,2638,"জিনজিরা"],[266294,2662,"শোল্লা"],[267294,2672,"ইয়ারপুর"],[271294,2712,"সুজালপুর"],[273094,2730,"তেতুলিয়া"],[275694,2756,"তরগাঁও"],[276094,2760,"খামার পাড়া"],[276494,2764,"উথরাইল"],[276994,2769,"শালখুরিয়া"],[291094,2910,"তুজারপুর"],[296294,2962,"তালমা"],[302594,3025,"ইয়াকুবপুর"],[322494,3224,"সাহা পাড়া"],[323094,3230,"তালুক কানুপুর"],[328294,3282,"রসুল পুর"],[329194,3291,"তারাপুর"],[333494,3334,"মোক্তারপুর"],[333694,3336,"টোক"],[353294,3532,"উরফি"],[354394,3543,"সিংগাবরুনা"],[355194,3551,"শুয়াগ্রাম"],[355894,3558,"উজানী"],[361194,3611,"সুবিদপুর"],[367194,3671,"শাহজাহানপুর"],[367794,3677,"বড় ভাকৈর পশ্চিম"],[392994,3929,"সাপধরী"],[411194,4111,"সুখপুকুরিয়া"],[416194,4161,"শ্যামকুড়"],[419094,4190,"উলশী"],[424394,4243,"শৌলজালিয়া"],[427394,4273,"সুবিদপুর"],[441994,4419,"সুরাট"],[443394,4433,"ত্রিলোচনপুর"],[448094,4480,"উমেদপুর"],[473094,4730,"শোভনা"],[475394,4753,"উত্তর বেদকাশী"],[480694,4806,"সরারচর"],[483394,4833,"রায়টুটী"],[484294,4842,"সুতার পাড়া"],[484994,4849,"রশিদাবাদ"],[489294,4892,"তাড়াইল সাচাইল"],[496194,4961,"সন্তোষপুর"],[503994,5039,"রিফায়েতপুর"],[507194,5071,"শিলাইদহ"],[507994,5079,"উজানগ্রাম"],[509494,5094,"তালবাড়িয়া"],[525594,5255,"রাজপুর"],[544094,5440,"শিকারমঙ্গল"],[545494,5454,"শিরখাড়া"],[548794,5487,"উমেদপুর"],[555794,5557,"ছত্রাজিতপুর"],[562894,5628,"সুতালড়ী"],[564694,5646,"পুটাইল"],[568294,5682,"তালেবপুর"],[574794,5747,"তেঁতুলবাড়িয়া"],[581494,5814,"তালিমপুর"],[587494,5874,"আপার কাগাবলা"],[594494,5944,"তেউটিয়া"],[597494,5974,"শেখরনগর"],[598494,5984,"তন্তর"],[599494,5994,"সোনারং টংগীবাড়ী"],[611394,6113,"উথুরা"],[612094,6120,"রাংগামাটিয়া"],[612294,6122,"উস্থি"],[612494,6124,"স্বদেশী"],[613194,6131,"উচাখিলা"],[615294,6152,"সিরতা"],[616594,6165,"তারাটী"],[617294,6172,"সিংরইল"],[618194,6181,"তারাকান্দা"],[644794,6447,"তেতুলিয়া"],[646094,6460,"তিলকপুর"],[647594,6475,"শিহাড়া"],[648694,6486,"তিলনা"],[652894,6528,"পুরুলিয়া"],[655294,6552,"শালনগর"],[657694,6576,"তুলারামপুর"],[670294,6702,"উচিৎপুর"],[670494,6704,"সনমান্দি"],[685294,6852,"শুকুন্দি"],[686494,6864,"উত্তর বাখরনগর"],[687694,6876,"সাধারচর"],[696394,6963,"ভেবাড়ীয়া"],[699194,6991,"শুকাস"],[706694,7066,"সুন্দরপুর"],[724794,7247,"সান্দিকোনা"],[727494,7274,"ঠাকুরাকোনা"],[728394,7283,"পুর্বধলা"],[733694,7336,"শৌলমারী"],[734594,7345,"রণচণ্ডী"],[736494,7364,"টুপামারী"],[758394,7583,"সোনাপুর"],[762294,7622,"পার্শ্বডাঙ্গা"],[765594,7655,"সাদুল্লাপুর"],[772594,7725,"সাকোয়া"],[779094,7790,"তিরনইহাট"],[785794,7857,"রতনদীতালতলী"],[795894,7958,"তুষখালী"],[798094,7980,"টোনা"],[811294,8112,"শুভডাংগা"],[812594,8125,"সারদা"],[827694,8276,"সুলতানপুর"],[854994,8549,"উত্তম"],[855894,8558,"রানীপুকুর"],[861494,8614,"উত্তর তারাবুনিয়া"],[866594,8665,"রাজনগর"],[869494,8694,"জাজিরা"],[870494,8704,"শ্রীউলা"],[874394,8743,"সোনাবাড়ীয়া"],[874794,8747,"তারালী"],[878294,8782,"শিবপুর"],[878694,8786,"শ্যামনগর"],[879094,8790,"তেতুলিয়া"],[885094,8850,"তেকানী"],[886794,8867,"সোনাতনী"],[887894,8878,"ছোনগাছা"],[889494,8894,"উল্লাপাড়া"],[897094,8970,"রুপনারায়নকুড়া"],[899094,8990,"তাতীহাটি"],[902394,9023,"খুরমা (উত্তর)"],[902794,9027,"পূর্ব পাগলা"],[911794,9117,"তিলপাড়া"],[932894,9328,"সন্ধানপুর"],[933894,9338,"নগদা শিমলা"],[934794,9347,"সহদেবপুর"],[936694,9366,"উয়ার্শী"],[937694,9376,"ছলিমাবাদ"],[948294,9482,"সেনগাও"],[949494,9494,"শুখানপুকুরী"],[949519,9501,"পচাঁকোড়ালিয়া"],[949565,6155,"তারাকান্দা"],[949680,9509,"শুখানপুকুরী"],[949692,9511,"পশ্চিম বড় ভেওলা"],[949717,9514,"শ্রীকাইল"],[949725,9515,"উস্থি"],[949730,9516,"শিবগঞ্জ"],[949731,9516,"স্বর্ণগ্রাম"],[949732,9516,"রহবল"],[949733,9516,"জগন্নাথপুর"],[708895,7088,"উজিরপুর"],[724095,7240,"রংছাতি"],[731295,7312,"টেপা খড়িবাড়ী"],[731595,7315,"সোনারায়"],[753695,7536,"তমরুদ্দিন"],[754795,7547,"সুন্দলপুর"],[768395,7683,"তাঁতিবন্দ"],[773495,7734,"টেপ্রীগঞ্জ"],[783895,7838,"সুর্যমনি"],[798795,7987,"স্বরুপকাঠী"],[820795,8207,"নবাবপুর"],[824795,8247,"সাওরাইল"],[857695,8576,"টুকুরিয়া"],[866995,8669,"তুলাসার"],[908695,9086,"শাল্লা"],[916295,9162,"টুলটিকর"],[949520,9501,"শারিকখালী"],[949555,8894,"কয়রা"],[949583,9505,"তেঘরিয়া"],[949611,4147,"উপশহর"],[949620,6852,"কৃষ্ণপুর"],[949700,9512,"উত্তর জয়পুর"],[15695,156,"উদয়পুর"],[16095,160,"তেলিগাতী"],[40995,409,"সারিক্ষালী"],[41995,419,"রমনা"],[42895,428,"নলটোনা"],[92195,921,"টবগী"],[92595,925,"ওসমানগঞ্জ"],[92995,929,"সৈয়দপুর"],[102795,1027,"নিমগাছি"],[108895,1088,"সুঘাট"],[134595,1345,"সুবিদপুর (পঃ)"],[139595,1395,"টামটা দক্ষিন"],[150495,1504,"রায়পুর"],[151895,1518,"সাতবাড়ীয়া"],[153395,1533,"সুন্দরপুর"],[153795,1537,"উত্তর মাদার্শা"],[155395,1553,"জোরারগঞ্জ"],[158695,1586,"সৈয়দপুর"],[193195,1931,"উজিরপুর"],[194095,1940,"সুবিল"],[197595,1975,"রাধানগর"],[271795,2717,"শহরগ্রাম"],[291895,2918,"শেখর"],[301495,3014,"শুভপুর"],[328895,3288,"মুক্তিনগর"],[362695,3626,"উবাহাটা"],[364495,3644,"তেঘরিয়া"],[385895,3858,"জিন্দারপুর"],[393695,3936,"তুলশীরচর"],[396195,3961,"নয়ানগর"],[424095,4240,"শেখেরহাট"],[484595,4845,"সহশ্রাম ধুলদিয়া"],[487995,4879,"সুখিয়া"],[490695,4906,"তিলাই"],[513395,5133,"সাহেবের হাট"],[514395,5143,"উত্তর জয়পুর"],[523395,5233,"টংভাংগা"],[523995,5239,"তুষভান্ডার"],[548095,5480,"রাজৈর"],[567095,5670,"তিল্লী"],[578795,5787,"পিরোজপুর"],[586595,5865,"টিলাগাঁও"],[645095,6450,"উত্তরগ্রাম"],[652895,6528,"সালামাবাদ"],[686095,6860,"শীলমান্দি"],[694495,6944,"ওয়ালিয়া"],[40996,409,"সোনাকাটা"],[120796,1207,"বিষ্ণুপুর"],[157896,1578,"উড়িরচর"],[225696,2256,"টৈটং"],[333496,3334,"নাগরী"],[949521,9501,"সোনাকাটা"],[949541,1855,"কে ডি কে"],[949604,7838,"চন্দ্রদ্বীপ"],[949605,2717,"পলাশবাড়ী"],[949607,1395,"টামটা উত্তর"],[949619,1855,"কেডিকে"],[333497,3334,"তুমুলিয়া"],[396197,3961,"শ্যামপুর"],[471797,4717,"খুলনা রেঞ্জ"],[153798,1537,"চট্টগ্রাম ক্যান্টনমেন্ট"],[949495,662,"শ্রীপুর"],[949496,662,"জয়নগর"],[949497,662,"মেহেন্দিগঞ্জ"],[949499,8134,"কাকনহাট"],[949615,9328,"সংগ্রামপুর"],[598499,5984,"শেখরনগর"]]};
const BN_D = {'০':'0','১':'1','২':'2','৩':'3','৪':'4','৫':'5','৬':'6','৭':'7','৮':'8','৯':'9'};
const EN_D = {'0':'০','1':'১','2':'২','3':'৩','4':'৪','5':'৫','6':'৬','7':'৭','8':'৮','9':'৯'};
const toEn = s => String(s==null?'':s).replace(/[০-৯]/g, d=>BN_D[d]);
const toBn = s => String(s==null?'':s).replace(/[0-9]/g, d=>EN_D[d]);
const $ = id => document.getElementById(id);
const $$ = (s, r=document) => Array.from(r.querySelectorAll(s));
// UX-002: ?draft=<id> — সংরক্ষিত আবেদন সম্পাদনা (সার্ভার থেকে লোড)।
const EDIT_DRAFT_ID = <?php echo (int) $editDraftId; ?>;
// OTP যাচাইয়ের স্পষ্ট অবস্থা — জমার গেট এটাই দেখে (fieldset.disabled
// নয়: এডিট মোডে ধাপ ২–৩ সম্পাদনার জন্য খোলা থাকে, তবু জমা OTP-গেটেড)।
let otpVerified = false;

// ---- PayStation ক্যাপচা (BDRIS-পদ্ধতি: টোকেন ব্রাউজারে মিন্ট হয়,
// প্রক্সি শুধু ফরওয়ার্ড করে; টোকেন ছাড়া কোনো জমা হবে না) ----
const VWB_PROXY = 'lib/vwb_api.php';
let captchaHomepageToken = '', captchaHomepageAt = 0;
function captchaLoaded(){ return typeof window.grecaptcha !== 'undefined' && window.grecaptcha && typeof window.grecaptcha.execute === 'function'; }
async function mintCaptcha(action, timeoutMs){
  timeoutMs = timeoutMs || 12000;
  const start = Date.now();
  while(!captchaLoaded() && Date.now() - start < 5000){ await new Promise(r=>setTimeout(r,200)); }
  if(!captchaLoaded()) throw new Error('ক্যাপচা লোড হয়নি — পাতাটি রিফ্রেশ করে আবার চেষ্টা করুন। (PayStation ক্যাপচা এই ডোমেইনে চলছে কি না, এখনো যাচাই হয়নি।)');
  let token;
  try{
    token = await Promise.race([
      window.grecaptcha.execute(action),
      new Promise((_, rej)=>setTimeout(()=>rej(new Error('ক্যাপচা টোকেন নেওয়া যায়নি (সময় শেষ)। আবার চেষ্টা করুন।')), timeoutMs))
    ]);
  }catch(err){
    // PayStation লোডারের ফলব্যাক grecaptcha স্ট্রিং দিয়ে reject করে
    // ('captcha_not_loaded' / 'captcha_service_unavailable') — স্ট্রিংয়ের
    // .message থাকে না, তাই আসল Error-এ বদলে নেওয়া হলো।
    throw (err instanceof Error) ? err : new Error(typeof err === 'string' ? err : 'ক্যাপচা টোকেন নেওয়া যায়নি।');
  }
  if(!token) throw new Error('ক্যাপচা টোকেন পাওয়া যায়নি। আবার চেষ্টা করুন।');
  return token;
}
// ক্যাপচা এরর কোড → পরিষ্কার বাংলা বার্তা (স্ট্রিং reject-ও ধরা হয়)
function captchaErrText(err){
  const code = (err instanceof Error) ? err.message : (typeof err === 'string' ? err : '');
  if(code==='captcha_not_loaded') return 'ক্যাপচা চালু হয়নি — PayStation ক্যাপচা এই ডোমেইনে চলছে না (অনুমোদিত তালিকায় নেই)।';
  if(code==='captcha_service_unavailable') return 'ক্যাপচা সার্ভারে সংযোগ পাওয়া যাচ্ছে না — একটু পর আবার চেষ্টা করুন।';
  if(err instanceof Error && err.message) return err.message;
  if(typeof err === 'string' && err) return err;
  return 'OTP পাঠানো যায়নি। আবার চেষ্টা করুন।';
}
async function homepageCaptchaToken(){
  if(captchaHomepageToken && Date.now() - captchaHomepageAt < 60000) return captchaHomepageToken;
  captchaHomepageToken = await mintCaptcha('homepage');
  captchaHomepageAt = Date.now();
  return captchaHomepageToken;
}
// নেটিভ পাতার ধাঁচে প্রতি ৯০ সেকেন্ডে homepage টোকেন নবায়ন
setInterval(()=>{ mintCaptcha('homepage').then(t=>{ captchaHomepageToken = t; captchaHomepageAt = Date.now(); }).catch(()=>{}); }, 90000);
window.addEventListener('load', ()=>{ mintCaptcha('homepage').then(t=>{ captchaHomepageToken = t; captchaHomepageAt = Date.now(); }).catch(()=>{}); });

// ---- প্রক্সি কল (BDRIS-পদ্ধতি: একই পাতা থেকে AJAX, বাংলায় ভুল বার্তা) ----
async function vwbProxy(action, data){
  let res;
  try{
    res = await fetch(VWB_PROXY, {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({action, data: data || {}})});
  }catch(e){
    throw new Error('সার্ভারে সংযোগ ব্যর্থ — ইন্টারনেট দেখে আবার চেষ্টা করুন।');
  }
  let j = null;
  try{ j = await res.json(); }catch(e){ /* raw response */ }
  if(j === null) throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি (HTTP '+res.status+')।');
  return j;
}

function fillSelect(sel, rows, placeholder){
  sel.innerHTML = '';
  const o0 = document.createElement('option'); o0.value='0'; o0.textContent=placeholder; sel.appendChild(o0);
  rows.forEach(r=>{ const o=document.createElement('option'); o.value=r[0]; o.textContent=r[2]!==undefined?r[2]:r[1]; sel.appendChild(o); });
}
function geoFill(prefix){
  const div=$(prefix+'Division'), dis=$(prefix+'District'), upa=$(prefix+'Upazila'), uni=$(prefix+'Union');
  const divKey = prefix==='dd' ? 'ddDivision' : 'ddDivisionPresent';
  fillSelect(div, GEO.divisions.map(d=>[d[0], d[1]]), 'বিভাগ নির্বাচন করুন');
  const distRows = id => GEO.districts.filter(d=>d[1]===id);
  const upaRows = id => GEO.upazilas.filter(u=>u[1]===id);
  const uniRows = id => GEO.unions.filter(u=>u[1]===id);
  div.addEventListener('change', ()=>{
    fillSelect(dis, distRows(+div.value).map(d=>[d[0],d[2]]), 'জেলা নির্বাচন করুন');
    fillSelect(upa, [], 'উপজেলা নির্বাচন করুন'); fillSelect(uni, [], 'ইউনিয়ন নির্বাচন করুন');
  });
  dis.addEventListener('change', ()=>{
    fillSelect(upa, upaRows(+dis.value).map(u=>[u[0],u[2]]), 'উপজেলা নির্বাচন করুন');
    fillSelect(uni, [], 'ইউনিয়ন নির্বাচন করুন');
  });
  upa.addEventListener('change', ()=> fillSelect(uni, uniRows(+upa.value).map(u=>[u[0],u[2]]), 'ইউনিয়ন নির্বাচন করুন'));
}
// present-address selects use ...Present ids; permanent use dd* ids
(function initGeo(){
  // present
  const pDiv=$('ddDivisionPresent'), pDis=$('ddDistrictPresent'), pUpa=$('ddUpazilaPresent'), pUni=$('ddUnionPresent');
  fillSelect(pDiv, GEO.divisions.map(d=>[d[0],d[1]]), 'বিভাগ নির্বাচন করুন');
  pDiv.addEventListener('change', ()=>{ fillSelect(pDis, GEO.districts.filter(d=>d[1]===+pDiv.value).map(d=>[d[0],d[2]]), 'জেলা নির্বাচন করুন'); fillSelect(pUpa, [], 'উপজেলা নির্বাচন করুন'); fillSelect(pUni, [], 'ইউনিয়ন নির্বাচন করুন'); });
  pDis.addEventListener('change', ()=>{ fillSelect(pUpa, GEO.upazilas.filter(u=>u[1]===+pDis.value).map(u=>[u[0],u[2]]), 'উপজেলা নির্বাচন করুন'); fillSelect(pUni, [], 'ইউনিয়ন নির্বাচন করুন'); });
  pUpa.addEventListener('change', ()=>{ fillSelect(pUni, GEO.unions.filter(u=>u[1]===+pUpa.value).map(u=>[u[0],u[2]]), 'ইউনিয়ন নির্বাচন করুন'); });
  // permanent
  const dDiv=$('ddDivision'), dDis=$('ddDistrict'), dUpa=$('ddUpazila'), dUni=$('ddUnion');
  fillSelect(dDiv, GEO.divisions.map(d=>[d[0],d[1]]), 'বিভাগ নির্বাচন করুন');
  dDiv.addEventListener('change', ()=>{ fillSelect(dDis, GEO.districts.filter(d=>d[1]===+dDiv.value).map(d=>[d[0],d[2]]), 'জেলা নির্বাচন করুন'); fillSelect(dUpa, [], 'উপজেলা নির্বাচন করুন'); fillSelect(dUni, [], 'ইউনিয়ন নির্বাচন করুন'); });
  dDis.addEventListener('change', ()=>{ fillSelect(dUpa, GEO.upazilas.filter(u=>u[1]===+dDis.value).map(u=>[u[0],u[2]]), 'উপজেলা নির্বাচন করুন'); fillSelect(dUni, [], 'ইউনিয়ন নির্বাচন করুন'); });
  dUpa.addEventListener('change', ()=>{ fillSelect(dUni, GEO.unions.filter(u=>u[1]===+dUpa.value).map(u=>[u[0],u[2]]), 'ইউনিয়ন নির্বাচন করুন'); });
  // family members 1-15
  const fm=$('ddFamilymember');
  for(let i=1;i<=15;i++){ const o=document.createElement('option'); o.value=i; o.textContent=toBn(i); fm.appendChild(o); }
  // গ্রাম: ওয়ার্ড সিলেক্ট করলে ড্রপডাউন (BDRIS-স্টাইল)
  $('ddWardPresent').addEventListener('change', ()=>fillVillageSelect('Present'));
  $('ddUnionPresent').addEventListener('change', ()=>{ $('ddWardPresent').value='0'; fillVillageSelect('Present'); });
  $('ddWard').addEventListener('change', ()=>fillVillageSelect(''));
  $('ddUnion').addEventListener('change', ()=>{ $('ddWard').value='0'; fillVillageSelect(''); });
  $('ddVillagePresent').addEventListener('change', ()=>onVillageChange('Present'));
  $('ddVillage').addEventListener('change', ()=>onVillageChange(''));
  // ঠিকানা অটো-ফিল: রাজশাহী > বগুড়া > সোনাতলা > বালুয়া (দুই ঠিকানাতেই)
  fillGeoChain('Present', 50, 10, 1095, 109510);
  fillGeoChain('', 50, 10, 1095, 109510);
})();

// ---- গ্রাম (BDRIS-স্টাইল): ওয়ার্ড সিলেক্ট করলে গ্রামের ড্রপডাউন ----
// বালুয়া ইউনিয়ন (সোনাতলা, বগুড়া; ইউনিয়ন ID 109510)-এর ২৭ গ্রাম —
// Repdoc BDRIS টুলের voterAreas তালিকা থেকে নেওয়া। অন্য ইউনিয়নে শুধু
// "অন্যান্য (নিজে লিখুন)" থাকে।
const BALUA_UNION_ID = 109510;
const VILLAGES = {
1:[['বাগবাড়ী','Bagbari'],['কুশারঘোপ','Kusharghop'],['চক সৈয়দপুর','Chak Sayedpur'],['জনার্দনপুর','Jonardanpur'],['মোকন্দপুর','Mokondopur'],['রাখালগাছী','Rakhalgachi']],
2:[['দীঘিরপাড়া','Dighirpara'],['দাউদপুর','Daudpur'],['আগাবরগাছা','Agaborgacha'],['কর্ণীপাড়া','Kornipara'],['পুরকায়েত','Purkayet']],
3:[['গবারপাড়া','Gobarpara'],['ছোট বালুয়া','Choto Balua']],
4:[['উত্তর আটকরিয়া','Uttor Atkoria'],['ঝিনারপাড়া','Jhinarpara']],
5:[['দক্ষিণ আটকরিয়া','Dokkhin Atkoria'],['বামুনিয়া','Bamunia']],
6:[['উত্তর দিঘলকান্দি','Uttor Digholkandi'],['বালুয়াপাড়া','Baluapara'],['হাড়িয়াকান্দি','Hariakandi']],
7:[['পাতিলাকুড়া','Patilakura'],['রশিদপুর','Roshidpur'],['রশিনাবাড়ী','Roshinabari']],
8:[['ধর্মকুল','Dhormokul'],['পুগলিয়া','Puglia'],['মহিষাবাড়ী','Mohishabari']],
9:[['নগরপাড়া','Nogorpara'],['বড় বালুয়া','Boro Balua'],['সমজাতাইড়','Somjatair']]
};
function fillVillageSelect(pfx){
  // pfx: '' = স্থায়ী (ddWard/ddVillage/tbVillageCustom/ddUnion),
  // 'Present' = বর্তমান (ddWardPresent/ddVillagePresent/tbVillagePresentCustom/ddUnionPresent)
  const wardSel = $('ddWard'+pfx), vilSel = $('ddVillage'+pfx), custom = $('tbVillage'+pfx+'Custom');
  const unionVal = +$('ddUnion'+pfx).value;
  const ward = +wardSel.value;
  vilSel.innerHTML = '';
  const ph = document.createElement('option'); ph.value='0';
  ph.textContent = ward ? 'গ্রাম নির্বাচন করুন' : 'আগে ওয়ার্ড নির্বাচন করুন';
  vilSel.appendChild(ph);
  if(ward){
    const list = unionVal===BALUA_UNION_ID ? (VILLAGES[ward]||[]) : [];
    list.forEach(v=>{ const o=document.createElement('option'); o.value=v[0]; o.textContent=v[0]; vilSel.appendChild(o); });
    const o=document.createElement('option'); o.value='__other'; o.textContent='অন্যান্য (নিজে লিখুন)'; vilSel.appendChild(o);
  }
  vilSel.disabled = !ward;
  custom.hidden = true; custom.value='';
}
function onVillageChange(pfx){
  const vilSel=$('ddVillage'+pfx), custom=$('tbVillage'+pfx+'Custom');
  const other = vilSel.value==='__other';
  custom.hidden = !other;
  if(other) custom.focus();
}
function villageValue(pfx){
  const vilSel=$('ddVillage'+pfx), custom=$('tbVillage'+pfx+'Custom');
  if(vilSel.value==='__other') return custom.value.trim();
  return vilSel.value==='0' ? '' : vilSel.value;
}
function checkVillage(pfx, errId, show){
  const bad = !villageValue(pfx);
  if(show!==false){
    setErr(errId, bad ? 'গ্রাম নির্বাচন করুন।' : '');
    markInvalid($('ddVillage'+pfx), bad);
    markInvalid($('tbVillage'+pfx+'Custom'), bad);
  }
  return !bad;
}
// ঠিকানা অটো-ফিল: বালুয়া ইউনিয়ন (রাজশাহী > বগুড়া > সোনাতলা > বালুয়া)
// দুই ঠিকানাতেই আগে থেকে বসানো থাকে; ওয়ার্ড ও গ্রাম আবেদনকারী অনুযায়ী বাছতে হয়।
function fillGeoChain(pfx, divId, distId, upaId, uniId){
  const div=$('ddDivision'+pfx), dis=$('ddDistrict'+pfx), upa=$('ddUpazila'+pfx), uni=$('ddUnion'+pfx);
  div.value=divId;
  fillSelect(dis, GEO.districts.filter(d=>d[1]===divId).map(d=>[d[0],d[2]]), 'জেলা নির্বাচন করুন');
  dis.value=distId;
  fillSelect(upa, GEO.upazilas.filter(u=>u[1]===distId).map(u=>[u[0],u[2]]), 'উপজেলা নির্বাচন করুন');
  upa.value=upaId;
  fillSelect(uni, GEO.unions.filter(u=>u[1]===upaId).map(u=>[u[0],u[2]]), 'ইউনিয়ন নির্বাচন করুন');
  uni.value=uniId;
}

// ---- validation helpers ----
function mobileDigits(v){
  let t = toEn(v).replace(/\D/g,'');
  if(t.indexOf('8801')===0 && t.length>=13) t = '0'+t.substring(3);
  return t.substring(0,11);
}
function validMobile(v){ return /^01\d{9}$/.test(mobileDigits(v)); }
function setErr(id, msg){
  const e=$(id); if(e) e.textContent = msg||'';
  // UX-102: ভুলের লেখাটা সংশ্লিষ্ট ঘরের সঙ্গে যুক্ত করুন (aria-describedby)।
  // প্রায় সব ভুলের id '<ঘরের id>Error' ধাঁচের; গ্রামের নিজে-লেখা ঘরের
  // ভুল (tbVillage…Error) গ্রামের সিলেক্টের সঙ্গে যুক্ত হয়।
  let fieldId = id.replace(/Error$/, '');
  let field = $(fieldId);
  if(!field && fieldId.indexOf('tbVillage') === 0){
    field = $('ddVillage' + (fieldId.indexOf('Present') !== -1 ? 'Present' : ''));
  }
  if(field && /^(INPUT|SELECT|TEXTAREA)$/.test(field.tagName)){
    if(msg) field.setAttribute('aria-describedby', id);
    else field.removeAttribute('aria-describedby');
  }
}
function markInvalid(el, bad){ if(el){ el.classList.toggle('invalid', !!bad); el.setAttribute('aria-invalid', bad ? 'true' : 'false'); } }
function calcAge(dobStr){
  if(!dobStr) return NaN;
  const p = toEn(dobStr).split('-'); if(p.length<3) return NaN;
  const born = new Date(+p[0], +p[1]-1, +p[2]); if(isNaN(born)) return NaN;
  const today = new Date(); let age = today.getFullYear()-born.getFullYear();
  const m = today.getMonth()-born.getMonth();
  if(m<0 || (m===0 && today.getDate()<born.getDate())) age--;
  return age;
}
function checkMobileInput(input, errId, strict){
  const digits = mobileDigits(input.value);
  if(input.value !== digits) input.value = digits;
  let msg='';
  if((digits.length>=1 && digits[0]!=='0') || (digits.length>=2 && digits[1]!=='1') || (strict && !/^01\d{9}$/.test(digits)))
    msg='মোবাইল নম্বর ০১ দিয়ে শুরু হতে হবে এবং ১১ সংখ্যার হতে হবে।';
  setErr(errId, msg); markInvalid(input, msg); return !msg;
}
function checkDob(strict){
  const dob = $('applicationDob').value; const age = calcAge(dob);
  let msg='';
  if(!dob) msg = strict ? 'জন্ম তারিখ দিন।' : '';
  else if(isNaN(age)) msg='জন্ম তারিখ সঠিক নয়।';
  else if(age<20 || age>=50) msg='বয়সসীমা ২০ হতে ৪৯ বছর। আপনার বয়স '+toBn(age)+' বছর।';
  setErr('applicationDobError', msg); markInvalid($('applicationDob'), msg);
  $('age').value = (!isNaN(age) && age>=0) ? toBn(age)+' বছর' : '';
  return !msg;
}
function checkNid(){
  const el=$('applicationNid'); const v=toEn(el.value).replace(/\D/g,''); el.value=v;
  let msg='';
  if(!v) msg='জাতীয় পরিচয় নম্বর দিন।';
  else if(v.length!==10 && v.length!==17) msg='NID ১০ বা ১৭ সংখ্যার হতে হবে।';
  setErr('applicationNidError', msg); markInvalid(el, msg); return !msg;
}
function checkSelect(id, errId, label, show){
  const el=$(id); const bad = !el.value || el.value==='0';
  if(show!==false){ setErr(errId, bad ? label+' নির্বাচন করুন।' : ''); markInvalid(el, bad); }
  return !bad;
}
function checkText(id, errId, label, show){
  const el=$(id); const bad = !el.value.trim();
  if(show!==false){ setErr(errId, bad ? label+' দিন।' : ''); markInvalid(el, bad); }
  return !bad;
}
$('applicationNumber').addEventListener('input', e=>checkMobileInput(e.target,'applicationNumberError',false));
$('shopNumber').addEventListener('input', e=>checkMobileInput(e.target,'shopNumberError',false));
$('applicationNid').addEventListener('input', ()=>{ const el=$('applicationNid'); el.value=toEn(el.value).replace(/\D/g,'').substring(0,17); });
$('applicationDob').addEventListener('change', ()=>checkDob(false));

// ---- ধাপ ১: টাইপ, ঘোষণা ----
$$('input[name="applicationType"]').forEach(r=>r.addEventListener('change', ()=>{
  const shop = $('applicationTypeShop').checked;
  $('shopNumberWrap').hidden = !shop;
}));
$('declarationAccepted').addEventListener('change', ()=>{
  const ok = $('declarationAccepted').checked;
  $('btnSendOtp').disabled = !ok;
  $('submitHint').style.display = ok ? 'none' : '';
});
$('applicantNameEn').addEventListener('input', e=>{ $('applicantAccountName').value = e.target.value; });

// ---- OTP ----
let resendLeft = 0, resendTimer = null;
function startResend(){
  resendLeft = 60; const btn=$('btnResendOtp'); btn.disabled=true;
  $('resendTimer').textContent = toBn(resendLeft);
  clearInterval(resendTimer);
  resendTimer = setInterval(()=>{
    resendLeft--;
    if(resendLeft<=0){ clearInterval(resendTimer); btn.disabled=false; btn.innerHTML='কোড আবার পাঠান'; }
    else $('resendTimer').textContent = toBn(resendLeft);
  }, 1000);
}
function validateStep1(){
  let ok = true;
  if($('applicationTypeShop').checked) ok = checkMobileInput($('shopNumber'),'shopNumberError',true) && ok;
  ok = checkMobileInput($('applicationNumber'),'applicationNumberError',true) && ok;
  ok = checkText('applicantNameEn','applicantNameEnError','নাম (ইংরেজি)') && ok;
  ok = checkNid() && ok;
  ok = checkDob(true) && ok;
  if(!$('declarationAccepted').checked){ $('btnSendOtp').disabled=true; ok=false; }
  return ok;
}
let otpCaptureHtml = '';
async function sendOtp(){
  if(!validateStep1()){ document.querySelector('.err:not(:empty)')?.scrollIntoView({behavior:'smooth', block:'center'}); return false; }
  const btn = $('btnSendOtp');
  btn.disabled = true;
  btn.innerHTML = '<span class="material-symbols-outlined">sms</span> OTP পাঠানো হচ্ছে…';
  setErr('sendOtpError', '');
  try{
    const token = await homepageCaptchaToken();
    const data = {
      applicationType: document.querySelector('input[name="applicationType"]:checked')?.value || '1',
      shopNumber: $('shopNumber').value,
      applicationNumber: $('applicationNumber').value,
      applicantNameEn: $('applicantNameEn').value,
      applicationNid: $('applicationNid').value,
      applicationDob: $('applicationDob').value,
      applicantGender: 'female',
      divisionIdPresent: $('ddDivisionPresent').value,
      districtIdPresent: $('ddDistrictPresent').value,
      upazilaIdPresent: $('ddUpazilaPresent').value,
      unionIdPresent: $('ddUnionPresent').value,
      declarationAccepted: $('declarationAccepted').checked ? '1' : '0',
      recaptchaResponse: token
    };
    const res = await vwbProxy('generateOtp', data);
    if(!res.ok){
      throw new Error(res.errorMsg || ('OTP পাঠানো যায়নি (HTTP '+(res.http||'?')+')।'));
    }
    otpCaptureHtml = res.body || '';
    $('otpPanel').hidden = false;
    $('otpCaptureWrap').hidden = false;
    $('otpSentTo').textContent = 'মোবাইল '+$('applicationNumber').value+' নম্বরে ৪ সংখ্যার কোড পাঠানো হয়েছে। কোডটি এখানে বসান।';
    btn.innerHTML = '<span class="material-symbols-outlined">sms</span> OTP পাঠানো হয়েছে';
    $$('#otpBoxes input')[0].focus();
    startResend();
    $('otpPanel').scrollIntoView({behavior:'smooth', block:'center'});
    return true;
  }catch(err){
    btn.disabled = false;
    btn.innerHTML = '<span class="material-symbols-outlined">sms</span> OTP পাঠান';
    setErr('sendOtpError', captchaErrText(err));
    return false;
  }
}
$('btnSendOtp').addEventListener('click', sendOtp);
const otpInputs = $$('#otpBoxes input');
otpInputs.forEach((inp, i)=>{
  inp.addEventListener('input', ()=>{
    inp.value = toEn(inp.value).replace(/\D/g,'').substring(0,1);
    if(inp.value && i<3) otpInputs[i+1].focus();
  });
  inp.addEventListener('keydown', e=>{
    if(e.key==='Backspace' && !inp.value && i>0) otpInputs[i-1].focus();
  });
});
$('btnResendOtp').addEventListener('click', async ()=>{
  otpInputs.forEach(o=>o.value=''); otpInputs[0].focus();
  // আবার generateOtp (নতুন ক্যাপচা টোকেনসহ)। আসল resend নিয়ম OTP
  // পাতার কপি থেকে জানা যাবে; আপাতত ৬০ সেকেন্ডের গার্ড।
  await sendOtp();
});
$('btnVerifyOtp').addEventListener('click', async ()=>{
  const code = otpInputs.map(o=>o.value).join('');
  if(code.length<4){ setErr('otpError','৪ সংখ্যার কোডটি পুরো বসান।'); return; }
  setErr('otpError','');
  const btn = $('btnVerifyOtp');
  btn.disabled = true;
  try{
    const res = await vwbProxy('verifyOtp', {otp: code});
    if(res.ok){
      // এন্ডপয়েন্ট শেখার পর: সফল হলে ধাপ ২ খুলবে + applicantInformation দিয়ে প্রি-ফিল।
      unlockStep2();
    }else{
      setErr('otpError', res.errorMsg || 'OTP যাচাই হয়নি। আবার চেষ্টা করুন।');
    }
  }catch(err){
    setErr('otpError', err && err.message ? err.message : 'OTP যাচাই হয়নি। আবার চেষ্টা করুন।');
  }finally{
    btn.disabled = false;
  }
});
$('btnDownloadOtpPage').addEventListener('click', ()=>{
  if(!otpCaptureHtml){ setErr('otpError','OTP পাতার কপি পাওয়া যায়নি — আগে OTP পাঠান।'); return; }
  const blob = new Blob([otpCaptureHtml], {type:'text/html;charset=utf-8'});
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'vwb-otp-page-capture.html';
  document.body.appendChild(a); a.click(); a.remove();
  setTimeout(()=>URL.revokeObjectURL(a.href), 5000);
});
function unlockStep2(){
  otpVerified = true; // জমার গেটের স্পষ্ট অবস্থা — শুধু সফল OTP যাচাইয়ে true
  $('btnSave').disabled = false; // এডিট মোডে বোতাম নিজে বন্ধ ছিল; যাচাই হলে খুলবে
  $('sec2').classList.remove('locked');
  $('sec2Fields').disabled = false;
  $('sec2Lock').style.display='none';
  $('stepPill1').classList.remove('active'); $('stepPill1').classList.add('done');
  $('stepPill1').querySelector('.no').textContent='✓';
  $('stepPill2').classList.add('active');
  const chips = [
    ['NID', $('applicationNid').value],
    ['জন্মতারিখ', $('applicationDob').value],
    ['মোবাইল', $('applicationNumber').value],
    ['নাম (EN)', $('applicantNameEn').value],
    ['বয়স', $('age').value],
  ];
  $('identityChips').innerHTML = chips.map(c=>'<span class="chip">'+c[0]+': <b>'+c[1]+'</b></span>').join('');
  $('sec2').scrollIntoView({behavior:'smooth'});
}

// ---- বর্তমান ঠিকানার অনুরূপ ----
$('sameAsPresent').addEventListener('change', ()=>{
  if(!$('sameAsPresent').checked) return;
  const map = [['ddDivisionPresent','ddDivision'],['ddDistrictPresent','ddDistrict'],['ddUpazilaPresent','ddUpazila'],['ddUnionPresent','ddUnion']];
  // copy division then cascade
  $('ddDivision').value = $('ddDivisionPresent').value;
  $('ddDivision').dispatchEvent(new Event('change'));
  setTimeout(()=>{
    $('ddDistrict').value = $('ddDistrictPresent').value;
    $('ddDistrict').dispatchEvent(new Event('change'));
    setTimeout(()=>{
      $('ddUpazila').value = $('ddUpazilaPresent').value;
      $('ddUpazila').dispatchEvent(new Event('change'));
      setTimeout(()=>{
        $('ddUnion').value = $('ddUnionPresent').value;
        $('ddUnion').dispatchEvent(new Event('change'));
        setTimeout(()=>{
          $('ddWard').value = $('ddWardPresent').value;
          $('ddWard').dispatchEvent(new Event('change'));
          setTimeout(()=>{
            const pv = $('ddVillagePresent').value;
            if(pv==='__other'){ $('ddVillage').value='__other'; onVillageChange(''); $('tbVillageCustom').value=$('tbVillagePresentCustom').value; }
            else if(pv && pv!=='0'){ $('ddVillage').value = pv; }
          }, 60);
        }, 60);
      }, 60);
    }, 60);
  }, 60);
  $('tbPermanentPostalCode').value = $('tbPresentPostalCode').value;
  $('tbPermanentAddress').value = $('tbPresentAddress').value;
});

// ---- ধাপ ৩: পেমেন্ট ----
$('ddApplicantPaymentType').addEventListener('change', ()=>{
  const v = $('ddApplicantPaymentType').value;
  $('mbpWrap').hidden = v!=='2';
  $('bankWrap').hidden = v!=='1';
  $('branchWrap').hidden = v!=='1';
});
// ধাপ ২-এর কোনো ঘর বদলালে ধাপ ৩ আনলক চেক
$('sec2Fields').addEventListener('input', checkStep2Done);
$('sec2Fields').addEventListener('change', checkStep2Done);
// UX-101: ধাপ ২-এর আনলক চেক নীরবে হয় (step2Valid(false)) — প্রতিটা
// অক্ষরে সব ঘরে লাল দাগ পড়বে না। ভুলের লেখা দেখা যাবে শুধু ওই ঘর থেকে
// বেরোনোর সময় (blur) আর জমা দেওয়ার সময়।
function step2Valid(show){
  const s = show !== false;
  let ok = true;
  ok = checkText('applicantNameBan','applicantNameBanError','নাম (বাংলা)', s) && ok;
  ok = checkText('fatherName','fatherNameError','পিতার নাম', s) && ok;
  ok = checkText('motherName','motherNameError','মাতার নাম', s) && ok;
  ok = checkText('parentsName','parentsNameError','স্বামী/অভিভাবকের নাম', s) && ok;
  ok = checkSelect('ddReligion','ddReligionError','ধর্ম', s) && ok;
  ok = checkSelect('ddDivision','ddDivisionError','বিভাগ', s) && ok;
  ok = checkSelect('ddDistrict','ddDistrictError','জেলা', s) && ok;
  ok = checkSelect('ddUpazila','ddUpazilaError','উপজেলা', s) && ok;
  ok = checkSelect('ddUnion','ddUnionError','ইউনিয়ন', s) && ok;
  ok = checkSelect('ddWard','ddWardError','ওয়ার্ড', s) && ok;
  ok = checkVillage('','tbVillageError', s) && ok;
  ok = checkText('tbPermanentAddress','tbPermanentAddressError','বাড়ির ঠিকানা', s) && ok;
  ok = checkSelect('ddDivisionPresent','ddDivisionPresentError','বিভাগ', s) && ok;
  ok = checkSelect('ddDistrictPresent','ddDistrictPresentError','জেলা', s) && ok;
  ok = checkSelect('ddUpazilaPresent','ddUpazilaPresentError','উপজেলা', s) && ok;
  ok = checkSelect('ddUnionPresent','ddUnionPresentError','ইউনিয়ন', s) && ok;
  ok = checkSelect('ddWardPresent','ddWardPresentError','ওয়ার্ড', s) && ok;
  ok = checkVillage('Present','tbVillagePresentError', s) && ok;
  ok = checkText('tbPresentAddress','tbPresentAddressError','বর্তমান ঠিকানার বাড়ির ঠিকানা', s) && ok;
  ok = checkSelect('ddMaritalStatus','ddMaritalStatusError','বৈবাহিক অবস্থা', s) && ok;
  ok = checkSelect('ddFamilymember','ddFamilymemberError','পরিবারের সদস্য সংখ্যা', s) && ok;
  ok = checkSelect('ddFamilyOccuption','ddFamilyOccuptionError','পেশা', s) && ok;
  ok = checkSelect('ddHomeWallType','ddHomeWallTypeError','ঘরের দেয়ালের ধরন', s) && ok;
  ok = checkSelect('ddLandSize','ddLandSizeError','জমির পরিমাণ', s) && ok;
  return ok;
}
function checkStep2Done(){
  if($('sec2Fields').disabled) return;
  if(step2Valid(false)){
    $('sec3').classList.remove('locked');
    $('sec3Fields').disabled = false;
    $('sec3Lock').style.display='none';
    $('stepPill2').classList.remove('active'); $('stepPill2').classList.add('done');
    $('stepPill2').querySelector('.no').textContent='✓';
    $('stepPill3').classList.add('active');
  }
}
// ধাপ ২-এর ঘর থেকে বেরোনোর সময় শুধু ওই ঘরটার ভুল দেখানো হয়।
$('sec2Fields').addEventListener('focusout', function(e){ validateStep2Field(e.target); });
function validateStep2Field(el){
  if(!el || !el.id) return;
  switch(el.id){
    case 'applicantNameBan': checkText('applicantNameBan','applicantNameBanError','নাম (বাংলা)'); break;
    case 'fatherName': checkText('fatherName','fatherNameError','পিতার নাম'); break;
    case 'motherName': checkText('motherName','motherNameError','মাতার নাম'); break;
    case 'parentsName': checkText('parentsName','parentsNameError','স্বামী/অভিভাবকের নাম'); break;
    case 'ddReligion': checkSelect('ddReligion','ddReligionError','ধর্ম'); break;
    case 'ddDivisionPresent': checkSelect('ddDivisionPresent','ddDivisionPresentError','বিভাগ'); break;
    case 'ddDistrictPresent': checkSelect('ddDistrictPresent','ddDistrictPresentError','জেলা'); break;
    case 'ddUpazilaPresent': checkSelect('ddUpazilaPresent','ddUpazilaPresentError','উপজেলা'); break;
    case 'ddUnionPresent': checkSelect('ddUnionPresent','ddUnionPresentError','ইউনিয়ন'); break;
    case 'ddWardPresent': checkSelect('ddWardPresent','ddWardPresentError','ওয়ার্ড'); break;
    case 'ddVillagePresent': case 'tbVillagePresentCustom': checkVillage('Present','tbVillagePresentError'); break;
    case 'tbPresentAddress': checkText('tbPresentAddress','tbPresentAddressError','বর্তমান ঠিকানার বাড়ির ঠিকানা'); break;
    case 'ddDivision': checkSelect('ddDivision','ddDivisionError','বিভাগ'); break;
    case 'ddDistrict': checkSelect('ddDistrict','ddDistrictError','জেলা'); break;
    case 'ddUpazila': checkSelect('ddUpazila','ddUpazilaError','উপজেলা'); break;
    case 'ddUnion': checkSelect('ddUnion','ddUnionError','ইউনিয়ন'); break;
    case 'ddWard': checkSelect('ddWard','ddWardError','ওয়ার্ড'); break;
    case 'ddVillage': case 'tbVillageCustom': checkVillage('','tbVillageError'); break;
    case 'tbPermanentAddress': checkText('tbPermanentAddress','tbPermanentAddressError','বাড়ির ঠিকানা'); break;
    case 'ddMaritalStatus': checkSelect('ddMaritalStatus','ddMaritalStatusError','বৈবাহিক অবস্থা'); break;
    case 'ddFamilymember': checkSelect('ddFamilymember','ddFamilymemberError','পরিবারের সদস্য সংখ্যা'); break;
    case 'ddFamilyOccuption': checkSelect('ddFamilyOccuption','ddFamilyOccuptionError','পেশা'); break;
    case 'ddHomeWallType': checkSelect('ddHomeWallType','ddHomeWallTypeError','ঘরের দেয়ালের ধরন'); break;
    case 'ddLandSize': checkSelect('ddLandSize','ddLandSizeError','জমির পরিমাণ'); break;
  }
}

// ---- জমা ----
$('vwbOnePage').addEventListener('submit', async e=>{
  e.preventDefault();
  if(!otpVerified){ alert('আগে OTP যাচাই করুন।'); return; }
  // বয়স গেট (২০–৪৯) — নেটিভ applicationSubmit()-এর প্রথম চেক
  const ageNow = calcAge($('applicationDob').value);
  if(isNaN(ageNow) || ageNow < 20 || ageNow >= 50){
    setErr('applicationDobError', 'বয়সসীমা ২০ হতে ৪৯ বছর।');
    document.querySelector('.err:not(:empty)')?.scrollIntoView({behavior:'smooth', block:'center'}); return;
  }
  let ok = step2Valid();
  const acc = $('accountNo').value.trim().replace(/[০-৯]/g, d=>'০১২৩৪৫৬৭৮৯'.indexOf(d)).replace(/\D/g,'');
  const prov = $('ddApplicantMbp').value;
  const accLenOk = prov==='2' ? (acc.length===11||acc.length===12) : acc.length===11;
  if(!prov){ setErr('accountNoError','মোবাইল ব্যাংকিং প্রদানকারী বাছুন।'); markInvalid($('ddApplicantMbp'), true); ok=false; }
  else if(!acc){ setErr('accountNoError','হিসাব নম্বর দিন।'); markInvalid($('accountNo'), true); ok=false; }
  else if(acc.indexOf('01')!==0 || !accLenOk){ setErr('accountNoError', prov==='2' ? 'রকেট হিসাব নং ০১ দিয়ে ১১ অথবা ১২ সংখ্যার হতে হবে।' : 'বিকাশ/নগদ হিসাব নং ০১ দিয়ে ১১ সংখ্যার হতে হবে।'); markInvalid($('accountNo'), true); ok=false; }
  else { setErr('accountNoError',''); markInvalid($('accountNo'), false); markInvalid($('ddApplicantMbp'), false); }
  if(!$('guarantee').checked || !$('agreement').checked){
    setErr('consentError','অঙ্গীকার ও সম্মতি — দুটোতেই টিক দিতে হবে।'); ok=false;
  } else setErr('consentError','');
  if(!ok){ document.querySelector('.err:not(:empty)')?.scrollIntoView({behavior:'smooth', block:'center'}); return; }
  // লাইভ জমা (BDRIS-পদ্ধতি: বয়স → ভ্যালিডেশন → পেমেন্ট যাচাই → জমা)
  const getSel = id => { const s=$(id); return s.options[s.selectedIndex]?.textContent || ''; };
  const rows = [
    ['নাম (ইংরেজি)', $('applicantNameEn').value],
    ['নাম (বাংলা)', $('applicantNameBan').value],
    ['NID', $('applicationNid').value],
    ['জন্মতারিখ', $('applicationDob').value + ' (বয়স ' + $('age').value + ')'],
    ['মোবাইল', $('applicationNumber').value],
    ['ধর্ম', getSel('ddReligion')],
    ['বর্তমান ঠিকানা', getSel('ddDivisionPresent')+', '+getSel('ddDistrictPresent')+', '+getSel('ddUpazilaPresent')+', '+getSel('ddUnionPresent')+', ওয়ার্ড-'+$('ddWardPresent').value+', গ্রাম: '+villageValue('Present')],
    ['স্থায়ী ঠিকানা', getSel('ddDivision')+', '+getSel('ddDistrict')+', '+getSel('ddUpazila')+', '+getSel('ddUnion')+', ওয়ার্ড-'+$('ddWard').value+', গ্রাম: '+villageValue('')],
    ['বৈবাহিক অবস্থা', getSel('ddMaritalStatus')],
    ['পরিবারের সদস্য', getSel('ddFamilymember')],
    ['পেশা', getSel('ddFamilyOccuption')],
    ['জমি', getSel('ddLandSize')],
    ['পেমেন্ট', getSel('ddApplicantPaymentType') || '—'],
    ['প্রদানকারী', getSel('ddApplicantMbp') || '—'],
    ['হিসাব নং', acc],
  ];
  const btnSave = $('btnSave');
  btnSave.disabled = true;
  btnSave.innerHTML = '<span class="material-symbols-outlined">send</span> জমা দেওয়া হচ্ছে…';
  setErr('submitError', '');
  try{
    const token = await mintCaptcha('otp_verification');
    const payload = collectSubmitPayload(token, acc);
    const res = await vwbProxy('submitForm', payload);
    if(res.isError){
      setErr('submitError', res.errorMsg || 'জমা হয়নি — আবার চেষ্টা করুন।');
      return;
    }
    $('successSummary').innerHTML = rows.map(r=>'<div><span>'+r[0]+'</span><b>'+r[1]+'</b></div>').join('');
    $('successPanel').hidden = false;
    $('stepPill3').classList.remove('active'); $('stepPill3').classList.add('done');
    $('stepPill3').querySelector('.no').textContent='✓';
    // সংরক্ষণ (BDRIS-এর cache/apps পদ্ধতি) — ব্যর্থ হলেও জমা আটকাবে না
    try{
      const saved = await vwbProxy('saveApp', {
        name_en: $('applicantNameEn').value,
        name_bn: $('applicantNameBan').value,
        nid: $('applicationNid').value,
        dob: $('applicationDob').value,
        age: $('age').value,
        mobile: $('applicationNumber').value,
        provider: getSel('ddApplicantMbp'),
        account_no: acc,
        address_present: getSel('ddDivisionPresent')+', '+getSel('ddDistrictPresent')+', '+getSel('ddUpazilaPresent')+', '+getSel('ddUnionPresent')+', ওয়ার্ড-'+$('ddWardPresent').value+', গ্রাম: '+villageValue('Present'),
        address_permanent: getSel('ddDivision')+', '+getSel('ddDistrict')+', '+getSel('ddUpazila')+', '+getSel('ddUnion')+', ওয়ার্ড-'+$('ddWard').value+', গ্রাম: '+villageValue(''),
        application_no: '',
        deadline: '',
        submitted_at: new Date().toISOString()
      });
      if(saved.ok) $('saveAppNote').textContent = 'সংরক্ষিত রেফারেন্স: ' + saved.ref;
    }catch(e){ /* নীরবে এড়িয়ে যান */ }
    // জমা হয়ে গেছে — খসড়া আর দরকার নেই
    dropDraft(); hideDraftBar();
    $('successPanel').scrollIntoView({behavior:'smooth'});
  }catch(err){
    setErr('submitError', err && err.message ? err.message : 'এখন অনেক আবেদন আসছে। একটু পর আবার চেষ্টা করুন।');
  }finally{
    btnSave.disabled = false;
    btnSave.innerHTML = '<span class="material-symbols-outlined">send</span> আবেদন জমা দিন';
  }
});
function collectSubmitPayload(recaptchaToken, acc){
  const data = {};
  new FormData($('vwbOnePage')).forEach((v, k)=>{ if(typeof v === 'string') data[k] = v; });
  // নেটিভ পেলোডের অতিরিক্ত ফিল্ড (ম্যাপিং রিপোর্ট §৩)
  const nid = toEn($('applicationNid').value).replace(/\D/g,'');
  data.datOfBirth_str = $('applicationDob').value;
  data.identificationNumber = nid;
  data.identificationNumber10 = nid.length === 10 ? nid : '';
  data.identificationNumber17 = nid.length === 17 ? nid : '';
  data.mobileNumber = $('applicationNumber').value;
  data.shopMobileNo = $('shopNumber').value || '';
  data.familyMember = $('ddFamilymember').value;
  data.age = String(calcAge($('applicationDob').value));
  data.permanentAddress = $('tbPermanentAddress').value;
  data.guardianType = document.querySelector('input[name="guardianType"]:checked')?.value || '1';
  data.accountNo = acc;
  data.nidPhotoData = window.__vwbNidPhoto || '';
  data.isAdmin = '1';
  data.recaptchaResponse = recaptchaToken;
  return data;
}
// ---- সরকারি প্রিন্ট ভিউ ----
$('btnOfficialPrint').addEventListener('click', async ()=>{
  const btn = $('btnOfficialPrint');
  btn.disabled = true;
  setErr('printError', '');
  try{
    const token = await mintCaptcha('otp_verification');
    const res = await vwbProxy('print', {nid: $('applicationNid').value, captchaToken: token});
    if(!res.ok || !res.body){ throw new Error('প্রিন্ট ভিউ পাওয়া যায়নি। আবার চেষ্টা করুন।'); }
    window.__vwbPrintHtml = res.body;
    $('printBody').innerHTML = res.body;
    openPrintModal();
  }catch(err){
    setErr('printError', err && err.message ? err.message : 'প্রিন্ট ভিউ পাওয়া যায়নি।');
  }finally{ btn.disabled = false; }
});
// UX-108: প্রিন্ট মোডাল — ডায়ালগ ভূমিকা (HTML-এ), Esc-তে বন্ধ, ফোকাস
// আটকে রাখা (trap) আর বন্ধ হলে ফোকাস ফেরত। ড্রয়ারের ধাঁচ (vwb-shell.js)
// অনুসরণ করা হয়েছে।
let printModalReturnFocus = null;
function openPrintModal(){
  printModalReturnFocus = document.activeElement;
  $('printModal').hidden = false;
  $('btnClosePrint').focus();
}
function closePrintModal(){
  $('printModal').hidden = true;
  if(printModalReturnFocus && typeof printModalReturnFocus.focus === 'function') printModalReturnFocus.focus();
  printModalReturnFocus = null;
}
document.addEventListener('keydown', function(e){
  if($('printModal').hidden) return;
  if(e.key === 'Escape'){ e.preventDefault(); closePrintModal(); return; }
  if(e.key !== 'Tab') return;
  const items = Array.from($('printModal').querySelectorAll('button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')).filter(function(el){ return el.offsetParent !== null; });
  if(!items.length) return;
  const first = items[0], last = items[items.length - 1];
  if(e.shiftKey && document.activeElement === first){ e.preventDefault(); last.focus(); }
  else if(!e.shiftKey && document.activeElement === last){ e.preventDefault(); first.focus(); }
});
$('btnClosePrint').addEventListener('click', closePrintModal);
$('btnPrintView').addEventListener('click', ()=>{
  const html = window.__vwbPrintHtml || '';
  if(!html) return;
  const w = window.open('', '_blank');
  if(!w){ setErr('printError','পপ-আপ বন্ধ আছে — ব্রাউজার সেটিংসে অনুমতি দিন।'); return; }
  w.document.write(html); w.document.close(); w.focus(); w.print();
});

// ---- খসড়া Repdoc-এ সংরক্ষণ (Phase 1 API: lib/vwb_applications.php) ----
// ফরমের ঘর → API-র নাম (vwb_app_field_map + extension/govt-field-map.js —
// কোনো নাম বানানো নয়)। OTP-র ঘর (applicationType/shopNumber) ও হিসাব করা
// বয়স API-তে যায় না; OTP কোড / ক্যাপচা টোকেনও পাঠানো হয় না।
// সফল হলে বিস্তারিত পাতায় (view.php?id=) যাবে, না হলে তালিকায়।
const VWB_APPS_API = 'lib/vwb_applications.php';
function collectApiFields(){
  const val = id => { const el = $(id); return el ? el.value : ''; };
  const chk = id => { const el = $(id); return el && el.checked ? '1' : '0'; };
  const radio = name => { const c = document.querySelector('input[name="'+name+'"]:checked'); return c ? c.value : ''; };
  const fields = {
    applicationNumber: val('applicationNumber'),
    applicantNameEn: val('applicantNameEn'),
    applicationNid: val('applicationNid'),
    applicationDob: val('applicationDob'),
    declarationAccepted: chk('declarationAccepted'),
    applicantNameBan: val('applicantNameBan'),
    fatherName: val('fatherName'),
    motherName: val('motherName'),
    guardianType: radio('guardianType'),
    parentsName: val('parentsName'),
    religion: val('ddReligion'),
    divisionIdPresent: val('ddDivisionPresent'),
    districtIdPresent: val('ddDistrictPresent'),
    upazilaIdPresent: val('ddUpazilaPresent'),
    unionIdPresent: val('ddUnionPresent'),
    ddWardPresent: val('ddWardPresent'),
    ddVillagePresent: villageValue('Present'),
    tbPresentPostalCode: val('tbPresentPostalCode'),
    tbPresentAddress: val('tbPresentAddress'),
    sameAsPresent: chk('sameAsPresent'),
    divisionId: val('ddDivision'),
    districtId: val('ddDistrict'),
    upazilaId: val('ddUpazila'),
    unionId: val('ddUnion'),
    ddWard: val('ddWard'),
    ddVillage: villageValue(''),
    tbPermanentPostalCode: val('tbPermanentPostalCode'),
    tbPermanentAddress: val('tbPermanentAddress'),
    familyMember: val('ddFamilymember'),
    familyOccupation: val('ddFamilyOccuption'),
    homeWallType: val('ddHomeWallType'),
    landSize: val('ddLandSize'),
    maritalStatus: val('ddMaritalStatus'),
    paymentTypeId: val('ddApplicantPaymentType') || '2',
    mobileBankingProviderId: val('ddApplicantMbp'),
    bankId: val('ddApplicantBank'),
    branchId: val('ddApplicantBranch'),
    accountNo: mobileDigits(val('accountNo')),
    applicantAccountName: val('applicantAccountName'),
    guarantee: chk('guarantee'),
    agreement: chk('agreement'),
  };
  ['isAnyGovsubsidy','permanentIncome','hasToilet','hasElectricityInVill','hasElectricity','hasFan','hasTubewell','childGoToSchool','hasUnmarriedGirl','hasAbnormalChild','hasAcidSurvivor','isMigrantWoman'].forEach(n=>{ fields[n] = radio(n); });
  return fields;
}
async function vwbAppsApiPost(action, body){
  const res = await fetch(VWB_APPS_API + '?action=' + encodeURIComponent(action), {method:'POST', headers:{'Content-Type':'application/json'}, credentials:'same-origin', body: JSON.stringify(body || {})});
  let j = null;
  try{ j = await res.json(); }catch(e){ /* raw response */ }
  if(j === null) throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি (HTTP '+res.status+')।');
  return j;
}
let vwbSavedAppId = 0; // এই পাতায় একবার সংরক্ষণ হলে পরের সংরক্ষণ আপডেট হবে
async function saveDraftToServer(){
  // পরিচয়ের মূল ঘরগুলো আগে যাচাই (API-র নিয়মই — NID, জন্মতারিখ, মোবাইল, নাম)
  let ok = true;
  ok = checkMobileInput($('applicationNumber'),'applicationNumberError',true) && ok;
  if(!$('applicantNameEn').value.trim() && !$('applicantNameBan').value.trim()){
    setErr('applicantNameEnError','আবেদনকারীর নাম (বাংলা অথবা ইংরেজি) দিন।'); markInvalid($('applicantNameEn'), true); ok=false;
  } else { setErr('applicantNameEnError',''); markInvalid($('applicantNameEn'), false); }
  ok = checkNid() && ok;
  ok = checkDob(true) && ok;
  if(!ok){ document.querySelector('.err:not(:empty)')?.scrollIntoView({behavior:'smooth', block:'center'}); return; }
  const btn = $('btnSaveDraft');
  btn.disabled = true;
  const oldHtml = btn.innerHTML;
  btn.innerHTML = '<span class="material-symbols-outlined">save</span> সংরক্ষণ হচ্ছে…';
  setErr('saveDraftError', '');
  try{
    const metaRes = await fetch(VWB_APPS_API + '?action=meta', {credentials:'same-origin'});
    const meta = await metaRes.json().catch(()=>null);
    const csrf = meta && meta.csrf_token;
    if(!csrf) throw new Error('নিরাপত্তা টোকেন পাওয়া যায়নি। পাতা রিফ্রেশ করে আবার চেষ্টা করুন।');
    const body = {csrf_token: csrf, fields: collectApiFields()};
    if(vwbSavedAppId > 0) body.id = vwbSavedAppId;
    const j = await vwbAppsApiPost('save', body);
    if(!j.ok) throw new Error(j.message || 'খসড়া সংরক্ষণ হয়নি।');
    vwbSavedAppId = j.id;
    vwbToast('খসড়া সংরক্ষণ হয়েছে — বিস্তারিত পাতায় যাচ্ছি…');
    const target = (j.id > 0) ? ('view.php?id=' + j.id) : 'list.php';
    setTimeout(()=>{ window.location.href = target; }, 900);
  }catch(err){
    // যাচাই ব্যর্থ হলে API-র বাংলা বার্তা দেখানো হয়, তথ্য যেমন ছিল তেমনই থাকে।
    setErr('saveDraftError', err && err.message ? err.message : 'খসড়া সংরক্ষণ হয়নি। আবার চেষ্টা করুন।');
    $('saveDraftError').scrollIntoView({behavior:'smooth', block:'center'});
  }finally{
    btn.disabled = false;
    btn.innerHTML = oldHtml;
  }
}
$('btnSaveDraft').addEventListener('click', saveDraftToServer);

// ---- ফরমের খসড়া অটো-সেভ (BDRIS-পদ্ধতি: localStorage; সবসময় চালু) ----
// OTP কোড, ক্যাপচা টোকেন বা সার্ভার-ভরা লুকানো ঘর কখনো খসড়ায় যায় না।
const DRAFT_KEY='vwbDraftV1';
const draftFields=['applicationTypeShop','shopNumber','applicationNumber','applicantNameEn','applicationNid','applicationDob','ddDivisionPresent','ddDistrictPresent','ddUpazilaPresent','ddUnionPresent','declarationAccepted','applicantNameBan','fatherName','motherName','parentsName','ddReligion','ddMaritalStatus','ddWard','ddVillage','ddDivision','ddDistrict','ddUpazila','ddUnion','age','ddFamilyOccuption','ddFamilymember','ddHomeWallType','ddLandSize','guarantee','sameAsPresent','ddWardPresent','ddVillagePresent','ddApplicantPaymentType','ddApplicantMbp','ddApplicantBank','ddApplicantBranch','accountNo','applicantAccountName','agreement','tbPresentAddress','tbPermanentAddress','tbPresentPostalCode','tbPermanentPostalCode','tbVillageCustom','tbVillagePresentCustom'];
const draftRadios=['guardianType','isAnyGovsubsidy','permanentIncome','hasToilet','hasElectricityInVill','hasElectricity','hasFan','hasTubewell','childGoToSchool','hasUnmarriedGirl','hasAbnormalChild','hasAcidSurvivor','isMigrantWoman'];
let draftDirty=false;
function draftHasData(d){return !!(d&&d.fields&&Object.keys(d.fields).some(function(k){return String(d.fields[k]||'').trim()!==''}))}
function readDraft(){try{const raw=localStorage.getItem(DRAFT_KEY);if(!raw)return null;const d=JSON.parse(raw);return d&&d.fields?d:null}catch(e){return null}}
function dropDraft(){try{localStorage.removeItem(DRAFT_KEY)}catch(e){}}
function draftStamp(ms){try{return new Date(Number(ms)||Date.now()).toLocaleString('bn-BD',{dateStyle:'short',timeStyle:'short'})}catch(e){return new Date(Number(ms)||Date.now()).toLocaleString()}}
function hideDraftBar(){const b=$('draftBar');if(b)b.hidden=true}
function showDraftBar(d){const b=$('draftBar');if(!b)return;const w=$('draftTimeWrap');const t=$('draftTime');const ms=Number(d&&d.at);if(w){if(ms>0){if(t)t.textContent=draftStamp(ms);w.hidden=false}else{w.hidden=true}}b.hidden=false}
function clearDraft(ask){if(ask&&!window.confirm('সংরক্ষিত খসড়া মুছে ফেলবেন?'))return;dropDraft();hideDraftBar();vwbToast('খসড়া মুছে ফেলা হয়েছে')}
$('btnClearDraft').addEventListener('click', ()=>clearDraft(true));
function vwbToast(msg){
  const t=$('vwbToast');if(!t)return;
  t.textContent=msg;t.classList.add('show');
  clearTimeout(window.__vwbToastTimer);
  window.__vwbToastTimer=setTimeout(()=>t.classList.remove('show'),4200);
}
let vwbChipTimer=0;
function vwbSaveChip(state){
  const chip=$('autosaveChip');if(!chip)return;
  const ic=$('autosaveChipIcon'), tx=$('autosaveChipText');
  chip.classList.remove('is-saving','is-saved');
  clearTimeout(vwbChipTimer);
  if(state==='saving'){chip.classList.add('is-saving');if(ic)ic.innerHTML='<span class="material-symbols-outlined">sync</span>';if(tx)tx.textContent='সেভ হচ্ছে…'}
  else if(state==='saved'){chip.classList.add('is-saved');if(ic)ic.innerHTML='<span class="material-symbols-outlined">check</span>';if(tx)tx.textContent='অটো-সেভ হয়েছে';vwbChipTimer=setTimeout(()=>vwbSaveChip('idle'),4000)}
  else{if(ic)ic.innerHTML='<span class="material-symbols-outlined">cloud_done</span>';if(tx)tx.textContent='অটো-সেভ চালু'}
}
function saveDraft(){
  try{
    const f={};
    draftFields.forEach(function(id){
      const e=$(id);if(!e||e.disabled)return;
      f[id]=(e.type==='checkbox'||e.type==='radio')?(e.checked?'1':'0'):e.value;
    });
    draftRadios.forEach(function(name){
      const c=document.querySelector('input[name="'+name+'"]:checked');
      if(c)f['radio:'+name]=c.value;
    });
    const d={v:1,at:Date.now(),fields:f};
    if(draftHasData(d)){vwbSaveChip('saving');localStorage.setItem(DRAFT_KEY,JSON.stringify(d));setTimeout(()=>vwbSaveChip('saved'),450)}
    else{dropDraft();vwbSaveChip('idle')}
  }catch(e){}
}
function scheduleDraft(){draftDirty=true}
$('vwbOnePage').addEventListener('input', scheduleDraft);
$('vwbOnePage').addEventListener('change', scheduleDraft);
setInterval(function(){if(draftDirty){draftDirty=false;saveDraft()}},1000);
window.addEventListener('pagehide', function(){if(draftDirty)saveDraft()});
// ---- খসড়া পুনরুদ্ধার (জিও চেইন নির্ভরতার ক্রমে, change ছড়িয়ে) ----
function setSelectVal(id, val){
  const el=$(id);if(!el)return false;
  const ok=Array.from(el.options).some(o=>o.value===String(val));
  if(!ok)return false;
  el.value=String(val);
  return true;
}
function applyGeoChain(pfx, f){
  const div='ddDivision'+pfx, dis='ddDistrict'+pfx, upa='ddUpazila'+pfx, uni='ddUnion'+pfx;
  const ward='ddWard'+pfx, vil='ddVillage'+pfx, cus='tbVillage'+pfx+'Custom';
  [div,dis,upa,uni].forEach(function(id){
    if(id in f && setSelectVal(id,f[id])) $(id).dispatchEvent(new Event('change'));
  });
  if(ward in f && setSelectVal(ward,f[ward])) $(ward).dispatchEvent(new Event('change'));
  if(vil in f && setSelectVal(vil,f[vil])) $(vil).dispatchEvent(new Event('change'));
  if(vil in f && f[vil]==='__other' && cus in f){const c=$(cus);if(c)c.value=f[cus];}
}
function applyDraft(d){
  const f=(d&&d.fields)||{};
  ['shopNumber','applicationNumber','applicantNameEn','applicationNid','applicationDob'].forEach(function(id){const e=$(id);if(e&&id in f)e.value=f[id]});
  if('applicationTypeShop' in f){const e=$('applicationTypeShop');e.checked=f.applicationTypeShop==='1';e.dispatchEvent(new Event('change'));}
  if('declarationAccepted' in f){const e=$('declarationAccepted');e.checked=f.declarationAccepted==='1';e.dispatchEvent(new Event('change'));}
  ['applicantNameBan','fatherName','motherName','parentsName','age'].forEach(function(id){const e=$(id);if(e&&id in f)e.value=f[id]});
  ['ddReligion','ddMaritalStatus','ddFamilymember','ddFamilyOccuption','ddHomeWallType','ddLandSize'].forEach(function(id){if(id in f)setSelectVal(id,f[id])});
  ['ddApplicantMbp','ddApplicantBank','ddApplicantBranch'].forEach(function(id){if(id in f)setSelectVal(id,f[id])});
  ['accountNo','applicantAccountName'].forEach(function(id){const e=$(id);if(e&&id in f)e.value=f[id]});
  ['tbPresentAddress','tbPermanentAddress','tbPresentPostalCode','tbPermanentPostalCode','tbVillageCustom','tbVillagePresentCustom'].forEach(function(id){const e=$(id);if(e&&id in f)e.value=f[id]});
  draftRadios.forEach(function(name){
    const k='radio:'+name;
    if(!(k in f))return;
    document.querySelectorAll('input[name="'+name+'"]').forEach(function(r){if(r.value===String(f[k])){r.checked=true;r.dispatchEvent(new Event('change'));}});
  });
  if('ddApplicantPaymentType' in f)setSelectVal('ddApplicantPaymentType',f.ddApplicantPaymentType);
  ['guarantee','agreement'].forEach(function(id){const e=$(id);if(e&&id in f)e.checked=f[id]==='1'});
  // sameAsPresent: শুধু টিক বসানো — change ছড়ানো নয়, নইলে স্থায়ী ঠিকানার
  // খসড়া মান বর্তমান ঠিকানা দিয়ে চাপা পড়ে যেত।
  if('sameAsPresent' in f)$('sameAsPresent').checked=f.sameAsPresent==='1';
  applyGeoChain('Present', f);
  applyGeoChain('', f);
  checkDob(false); // জন্মতারিখ থেকে বয়স আবার হিসাব
}
// ---- সংরক্ষিত আবেদন সম্পাদনা (?draft=<id>, UX-002) ----
// API-র get অ্যাকশন থেকে আবেদন এনে ফরমের সব ঘরে বসানো হয় — geo চেইন
// (বিভাগ > জেলা > উপজেলা > ইউনিয়ন > ওয়ার্ড > গ্রাম), রেডিও, পেমেন্টসহ।
// এডিট মোডে ধাপ ২–৩ সম্পাদনার জন্য খোলা থাকে (enableEditMode), কিন্তু
// জমার গেট OTP-তেই থাকে: otpVerified না হলে জমা বোতাম বন্ধ থাকে আর
// submit হ্যান্ডলার আটকায়। প্রথম সংরক্ষণেই একই রেকর্ড আপডেট হবে
// (vwbSavedAppId বসানো হয়), নতুন খসড়া তৈরি হবে না।
function setVillageFromName(pfx, name){
  if(!name) return;
  const vilSel = $('ddVillage'+pfx), custom = $('tbVillage'+pfx+'Custom');
  if(!vilSel) return;
  if(setSelectVal('ddVillage'+pfx, name)){ vilSel.dispatchEvent(new Event('change')); return; }
  // নাম তালিকায় নেই (অন্য ইউনিয়ন / নিজে লেখা) — "অন্যান্য" + নিজে লেখা
  if(setSelectVal('ddVillage'+pfx, '__other')){
    vilSel.dispatchEvent(new Event('change'));
    if(custom) custom.value = name;
  }
}
function applySavedApplication(app){
  const setVal = (id, v)=>{
    const el = $(id);
    if(!el || v === undefined || v === null || v === '') return;
    if(el.tagName === 'SELECT'){ setSelectVal(id, v); return; }
    el.value = String(v);
  };
  const setRadio = (name, v)=>{
    if(v === undefined || v === null || v === '') return;
    document.querySelectorAll('input[name="'+name+'"]').forEach(function(r){
      if(r.value === String(v)){ r.checked = true; r.dispatchEvent(new Event('change')); }
    });
  };
  const setChk = (id, v)=>{ const el = $(id); if(el) el.checked = String(v) === '1'; };
  // ধাপ ১
  setVal('applicationNumber', app.applicationNumber);
  setVal('applicantNameEn', app.applicantNameEn);
  setVal('applicationNid', app.applicationNid);
  setVal('applicationDob', app.applicationDob);
  setChk('declarationAccepted', app.declarationAccepted);
  if(app.applicantNameEn) $('applicantAccountName').value = app.applicantNameEn;
  // ধাপ ২ — ব্যক্তিগত
  setVal('applicantNameBan', app.applicantNameBan);
  setVal('fatherName', app.fatherName);
  setVal('motherName', app.motherName);
  setRadio('guardianType', app.guardianType);
  setVal('parentsName', app.parentsName);
  setVal('ddReligion', app.religion);
  setVal('ddMaritalStatus', app.maritalStatus);
  setVal('ddFamilymember', app.familyMember);
  setVal('ddFamilyOccuption', app.familyOccupation);
  setVal('ddHomeWallType', app.homeWallType);
  setVal('ddLandSize', app.landSize);
  // ঠিকানা — geo চেইন (নির্ভরতার ক্রমে, change ছড়িয়ে)
  setVal('tbPresentPostalCode', app.tbPresentPostalCode);
  setVal('tbPresentAddress', app.tbPresentAddress);
  setVal('tbPermanentPostalCode', app.tbPermanentPostalCode);
  setVal('tbPermanentAddress', app.tbPermanentAddress);
  const f = {};
  const geoKeys = [
    ['ddDivisionPresent', app.divisionIdPresent], ['ddDistrictPresent', app.districtIdPresent],
    ['ddUpazilaPresent', app.upazilaIdPresent], ['ddUnionPresent', app.unionIdPresent],
    ['ddWardPresent', app.ddWardPresent], ['ddVillagePresent', app.ddVillagePresent],
    ['ddDivision', app.divisionId], ['ddDistrict', app.districtId],
    ['ddUpazila', app.upazilaId], ['ddUnion', app.unionId],
    ['ddWard', app.ddWard], ['ddVillage', app.ddVillage],
  ];
  geoKeys.forEach(function(kv){ if(kv[1] !== undefined && kv[1] !== null && kv[1] !== '') f[kv[0]] = kv[1]; });
  applyGeoChain('Present', f);
  applyGeoChain('', f);
  setVillageFromName('Present', app.ddVillagePresent);
  setVillageFromName('', app.ddVillage);
  // প্রশ্ন (রেডিও)
  ['isAnyGovsubsidy','permanentIncome','hasToilet','hasElectricityInVill','hasElectricity','hasFan','hasTubewell','childGoToSchool','hasUnmarriedGirl','hasAbnormalChild','hasAcidSurvivor','isMigrantWoman'].forEach(function(n){ setRadio(n, app[n]); });
  // sameAsPresent: শুধু টিক বসানো — change ছড়ানো নয়, নইলে স্থায়ী
  // ঠিকানার মান বর্তমান ঠিকানা দিয়ে চাপা পড়ে যেত (applyDraft-এর মতো)।
  if(app.sameAsPresent !== undefined && app.sameAsPresent !== null && app.sameAsPresent !== '') $('sameAsPresent').checked = String(app.sameAsPresent) === '1';
  // ধাপ ৩ — পেমেন্ট
  if(app.paymentTypeId) setSelectVal('ddApplicantPaymentType', app.paymentTypeId);
  if(app.mobileBankingProviderId) setSelectVal('ddApplicantMbp', app.mobileBankingProviderId);
  if(app.bankId) setSelectVal('ddApplicantBank', app.bankId);
  if(app.branchId) setSelectVal('ddApplicantBranch', app.branchId);
  setVal('accountNo', app.accountNo);
  setVal('applicantAccountName', app.applicantAccountName);
  setChk('guarantee', app.guarantee);
  setChk('agreement', app.agreement);
  checkDob(false); // জন্মতারিখ থেকে বয়স আবার হিসাব
}
// এডিট মোডে ধাপ ২–৩ সম্পাদনার জন্য খোলা হয় — শুধু ?draft= থাকলে।
// জমার গেট এতে খোলে না: btnSave বন্ধই থাকে, OTP যাচাই হলে (unlockStep2)
// খুলবে; submit হ্যান্ডলারও otpVerified দেখে আটকায়।
function enableEditMode(){
  $('sec2').classList.remove('locked');
  $('sec3').classList.remove('locked');
  $('sec2Fields').disabled = false;
  $('sec3Fields').disabled = false;
  $('sec2Lock').style.display='none';
  $('sec3Lock').style.display='none';
  $('btnSave').disabled = true; // জমা OTP-গেটেড — যাচাই না হওয়া পর্যন্ত বন্ধ
}
async function loadEditDraft(){
  const id = EDIT_DRAFT_ID;
  if(!id) return false;
  try{
    const res = await fetch(VWB_APPS_API + '?action=get&id=' + id, {credentials:'same-origin'});
    const j = await res.json().catch(()=>null);
    if(!j || !j.ok || !j.application) throw new Error((j && j.message) || 'আবেদনটি খোলা যায়নি।');
    if(j.meta && j.meta.status && j.meta.status !== 'pending'){
      setErr('saveDraftError', 'জমা দেওয়া আবেদন সম্পাদনা করা যায় না।');
      $('saveDraftError').scrollIntoView({behavior:'smooth', block:'center'});
      return false;
    }
    applySavedApplication(j.application);
    vwbSavedAppId = id; // প্রথম সংরক্ষণেই একই রেকর্ড আপডেট হবে
    enableEditMode(); // এডিট মোড: ধাপ ২–৩ সম্পাদনার জন্য খোলা, জমা OTP-গেটেড
    const bt = $('draftBarText');
    if(bt) bt.textContent = 'সংরক্ষিত আবেদন সম্পাদনা করছেন — ধাপ ২–৩-ও সম্পাদনা করা যাবে। সংশোধন শেষে "খসড়া সংরক্ষণ করুন" চাপুন; জমা দিতে OTP যাচাই লাগবে।';
    const w = $('draftTimeWrap'); if(w) w.hidden = true;
    const b = $('draftBar'); if(b) b.hidden = false;
    vwbToast('সংরক্ষিত আবেদন খুলেছে');
    return true;
  }catch(err){
    setErr('saveDraftError', err && err.message ? err.message : 'আবেদনটি খোলা যায়নি।');
    return false;
  }
}
(async function restoreVwbDraft(){
  // ?draft= থাকলে সার্ভারের রেকর্ডই প্রাধান্য পাবে — localStorage খসড়া নয়।
  if(EDIT_DRAFT_ID > 0){ await loadEditDraft(); return; }
  const d=readDraft();
  if(!d||!draftHasData(d))return;
  applyDraft(d);
  showDraftBar(d);
  vwbToast('খসড়া পুনরুদ্ধার হয়েছে');
})();
</script>
</body>
</html>
