<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: SAMEORIGIN');
header(
    "Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; " .
    "style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; " .
    "connect-src 'self'; worker-src 'self' blob:; object-src 'none'; " .
    "base-uri 'none'; form-action 'self'; frame-ancestors 'self'"
);
?>
<!doctype html>
<html lang="bn" dir="ltr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0b57d0">
<meta name="robots" content="noindex, nofollow">
<title>ভোটার তালিকা অনুসন্ধান — Repdoc</title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="icon" href="../../public/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="../../public/favicon.png">
<link rel="apple-touch-icon" href="../../public/apple-touch-icon.png">
<link rel="stylesheet" href="assets/fonts/fonts.css?v=1">
<link rel="stylesheet" href="assets/app.css?v=4">
</head>
<body>
<header class="site-head"><div class="wrap head-inner"><a class="brand" href="../../index.php" aria-label="Repdoc"><img src="../../src/assets/image/logo.png" alt="Repdoc" width="120" height="40" decoding="async"><span class="brand-copy"><strong>Repdoc</strong><small>ভোটার ও এনআইডি তথ্য</small></span></a><nav class="main-nav" aria-label="প্রধান মেনু"><a href="../../index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>হোম</a><a href="../nid/index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="11" r="2"/><path d="M6 16c0-1.5 1-2.5 2-2.5s2 1 2 2.5"/><path d="M13 10h5M13 14h4"/></svg>এনআইডি টুল</a><a class="active" href="index.php" aria-current="page"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>ভোটার সার্চ</a></nav><a class="login-pill" href="../votersearch-V2/find/index.php">ভোটার সার্চ V2</a></div></header>
<section class="hero-banner"><div class="wrap hero-inner"><div class="hero-copy"><h1>ভোটার তালিকা<br>রেকর্ড খুঁজুন</h1><p>নাম, ভোটার নম্বর, পিতা-মাতার নাম বা ঠিকানা দিয়ে খুঁজুন — ফলাফলে "বিস্তারিত" চাপলেই কার্ডে সব তথ্য দেখা যাবে।</p><div class="hero-actions"><a class="btn btn-white" href="#search">সার্চ শুরু করুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a><a class="btn btn-clear" href="#results">ফলাফল দেখুন</a></div></div><svg class="hero-art" viewBox="0 0 300 140" fill="none" aria-hidden="true"><circle cx="150" cy="62" r="50" fill="rgba(255,255,255,.09)"/><rect x="80" y="20" width="110" height="110" rx="10" fill="#fff" opacity=".97"/><circle cx="113" cy="52" r="15" fill="#d9e7ff"/><path d="M89 101c0-13 11-21 24-21s24 8 24 21z" fill="#d9e7ff"/><rect x="146" y="38" width="32" height="6" rx="3" fill="#d9e7ff"/><rect x="146" y="52" width="26" height="5" rx="2.5" fill="#d9e7ff"/><rect x="146" y="64" width="30" height="5" rx="2.5" fill="#d9e7ff"/><rect x="146" y="76" width="22" height="5" rx="2.5" fill="#d9e7ff"/><circle cx="210" cy="58" r="33" fill="rgba(255,255,255,.14)" stroke="#fff" stroke-width="5"/><path d="m234 82 24 24" stroke="#fff" stroke-width="8" stroke-linecap="round"/><path d="M196 58h28M210 44v28" stroke="#fff" stroke-width="4" stroke-linecap="round"/></svg></div></section>
<div class="wrap"><div class="quickbar"><div class="qb-note"><span class="qb-badge"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span><div><strong>সংরক্ষিত ভোটার তালিকা আর্কাইভ</strong><small id="builtAt">Local · private</small></div></div><div class="qb-links"><a class="qb-link" href="../nid/index.php">এনআইডি টুল</a><a class="qb-link primary" href="../votersearch-V2/find/index.php">ভোটার সার্চ V2</a></div></div></div>
<main><div class="wrap">
<div class="stats-grid">
<div class="stat-card"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span><div><span>মোট রেকর্ড</span><strong data-stat="records">—</strong></div></div>
<div class="stat-card birth"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5V5a2 2 0 0 1 2-2h13v18H6a2 2 0 0 1-2-1.5z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H19v-5"/><path d="M9 7h6M9 11h4"/></svg></span><div><span>ভোটার এলাকা</span><strong data-stat="areas">—</strong></div></div>
<div class="stat-card death"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/></svg></span><div><span>ইউনিয়ন</span><strong data-stat="unions">—</strong></div></div>
<div class="stat-card correction"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5V5a2 2 0 0 1 2-2h13v18H6a2 2 0 0 1-2-1.5z"/><path d="M9 7h6M9 11h6M9 15h4"/></svg></span><div><span>PDF পৃষ্ঠা</span><strong data-stat="pages">—</strong></div></div>
</div>
<section class="panel-card search-panel" id="search"><div class="panel-head"><div><span class="eyebrow">অনুসন্ধান</span><h2>ভোটার রেকর্ড খুঁজুন</h2><p>যতগুলো ঘর পূরণ করবেন, ফলাফল তত নির্দিষ্ট হবে</p></div></div>
<form class="search-form" id="searchForm" autocomplete="off">
<div class="field full"><label for="q">মূল অনুসন্ধান</label><input type="text" id="q" name="q" placeholder="নাম, ভোটার নম্বর, পিতা/মাতা, বা ঠিকানা লিখুন…" maxlength="120" spellcheck="false"></div>
<div class="field"><label for="unionFilter">ইউনিয়ন</label><select id="unionFilter"><option value="">সব ইউনিয়ন</option></select></div>
<div class="field"><label for="areaFilter">এলাকা</label><select id="areaFilter"><option value="">সব এলাকা</option></select></div>
<div class="field"><label for="genderFilter">লিঙ্গ</label><select id="genderFilter"><option value="">সবাই</option><option value="male">পুরুষ</option><option value="female">মহিলা</option></select></div>
<div class="field"><label for="advName">নাম</label><input type="text" id="advName" maxlength="80" placeholder="যেমন: মোনারুল"></div>
<div class="field"><label for="advVoterNo">ভোটার নম্বর</label><input type="text" id="advVoterNo" maxlength="40" inputmode="numeric" placeholder="যেমন: 101883000224"></div>
<div class="field"><label for="advFather">পিতার নাম</label><input type="text" id="advFather" maxlength="80" placeholder="পিতার নাম"></div>
<div class="field"><label for="advMother">মাতার নাম</label><input type="text" id="advMother" maxlength="80" placeholder="মাতার নাম"></div>
<div class="field"><label for="advAddress">ঠিকানা</label><input type="text" id="advAddress" maxlength="160" placeholder="গ্রাম বা পাড়া"></div>
<div class="field"><label for="advOccupation">পেশা</label><input type="text" id="advOccupation" maxlength="80" placeholder="যেমন: কৃষি"></div>
<div class="field"><label for="advSerialMin">ক্রমিক (শুরু)</label><input type="text" id="advSerialMin" maxlength="12" inputmode="numeric" placeholder="যেমন: 100"></div>
<div class="field"><label for="advSerialMax">ক্রমিক (শেষ)</label><input type="text" id="advSerialMax" maxlength="12" inputmode="numeric" placeholder="যেমন: 500"></div>
<div class="field"><label for="advPage">PDF পৃষ্ঠা</label><input type="text" id="advPage" maxlength="12" inputmode="numeric" placeholder="যেমন: 29"></div>
<div class="form-actions"><button type="reset" class="btn btn-ghost" id="resetBtn">সব মুছুন</button><button type="submit" class="btn btn-main"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>খুঁজুন</button></div>
</form>
</section>
<section class="panel-card" id="results"><div class="panel-head"><div><span class="eyebrow">ফলাফল</span><h2 id="resultTitle">সার্চ ফলাফল</h2><p id="resultMeta">০ জন ভোটার</p></div><div class="actions"><label for="perPage" class="muted" style="font-size:11.5px">প্রতি পৃষ্ঠায়</label><select class="mini-select" id="perPage"><option value="20">২০</option><option value="50">৫০</option></select><button type="button" class="btn btn-ghost" id="printBtn"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>প্রিন্ট</button></div></div>
<div class="suggest" id="suggestAreas"></div>
<div class="table-wrap"><table><thead><tr><th>ভোটার নম্বর</th><th>নাম</th><th>ক্রমিক</th><th>পিতা</th><th>মাতা</th><th>এলাকা</th><th>ইউনিয়ন</th><th>লিঙ্গ</th><th></th></tr></thead><tbody id="resultBody"></tbody></table></div>
<div class="empty" id="resultEmpty"><strong>অনুসন্ধান শুরু করুন</strong>নাম, ভোটার নম্বর, পিতা/মাতার নাম বা ঠিকানা দিয়ে খুঁজুন।</div>
<div class="pager" id="pager" hidden><span class="pager-info" id="pagerInfo"></span><div class="pager-btns" id="pagerBtns"></div></div>
</section>
<section class="cta-band"><div><span class="eyebrow" style="background:rgba(255,255,255,.14);color:#fff">এনআইডি টুল</span><h2>এনআইডি তথ্য যাচাই করুন</h2><p>ভোটার তালিকার তথ্য দিয়ে এনআইডি সংক্রান্ত যাচাই ও তথ্য দেখুন।</p></div><div class="cta-actions"><a class="btn btn-white" href="../nid/index.php">এনআইডি টুল<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a><a class="btn btn-clear" href="#search">আবার সার্চ</a></div></section>
</div></main>
<footer class="site-footer"><div class="wrap footer-inner"><div class="footer-brand"><img src="../../src/assets/image/logo.png" alt="Repdoc" width="114" height="38" loading="lazy"><div><strong>Repdoc</strong><small>ভোটার তালিকা অনুসন্ধান</small></div></div><nav class="footer-nav" aria-label="ফুটার মেনু"><a href="../../index.php">হোম</a><a href="../nid/index.php">এনআইডি টুল</a><a href="index.php">ভোটার সার্চ</a></nav><div class="footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div></div></footer>
<dialog class="detail-dialog" id="detailDialog"><div class="dialog-head"><h3 id="detailTitle">ভোটারের বিস্তারিত</h3><button type="button" class="dialog-close" id="detailClose" aria-label="বন্ধ করুন">×</button></div><div class="detail-body"><div class="detail-top" id="detailTop"></div><div class="detail-grid" id="detailGrid"></div><div class="detail-actions"><button type="button" class="copy-btn" id="copyBtn">তথ্য কপি করুন</button></div></div></dialog>
<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>
<script src="assets/app.js?v=3"></script>
</body>
</html>
