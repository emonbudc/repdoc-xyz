<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

require __DIR__ . '/../guard.php';
require_once __DIR__ . '/../house-ad.php';

function fx_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fx_bn($v): string
{
    return strtr((string)$v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

if ((string)($_GET['ajax'] ?? '') === '1') {
    define('BIRTH_SEARCH', true);
    require __DIR__ . '/data/api.php';
    exit;
}

$manifest = [];
$manifestFile = __DIR__ . '/data/_manifest.json';
if (is_file($manifestFile)) {
    $decoded = json_decode((string)@file_get_contents($manifestFile), true);
    if (is_array($decoded)) {
        $manifest = $decoded;
    }
}
$totals = is_array($manifest['totals'] ?? null) ? $manifest['totals'] : [];
$books = is_array($manifest['pdfs'] ?? null) ? $manifest['pdfs'] : [];
$bookCount = count($books);
$union = (string)($books[0]['meta']['union'] ?? 'বালুয়া ইউনিয়ন পরিষদ');
$statRecords = (int)($totals['records'] ?? 0);
$statMale = (int)($totals['male'] ?? 0);
$statFemale = (int)($totals['female'] ?? 0);
$statPages = (int)($totals['pages'] ?? 0);
$generatedAt = (string)($manifest['generated_at'] ?? '');
?>
<?php
// ── Shell context (presentation only; guard.php already ran) ──
$fxMe = function_exists('current_user') ? current_user() : null;
$fxIsAdmin = function_exists('is_admin') ? is_admin() : false;
$fxName = $fxMe
    ? (trim((string)($fxMe['fullname'] ?? '')) !== '' ? (string)$fxMe['fullname'] : (string)($fxMe['email'] ?? ''))
    : '';
$fxPhoto = ($fxMe && function_exists('repdoc_profile_photo_url')) ? repdoc_profile_photo_url((int)($fxMe['id'] ?? 0)) : '';
$fxAvatar = 'https://repdoc.xyz' . ($fxPhoto !== '' ? $fxPhoto : repdoc_url($fxIsAdmin ? 'admin/assets/image/avatar.svg?v=2' : 'src/assets/image/avatar-udc.svg?v=2')); // absolute apex: tools-host /admin/* 301 chain broke the avatar on phones
$fxPanelHome = $fxIsAdmin ? repdoc_url('admin/index.php') : repdoc_url('Entrepreneur/panel/index.php');
$fxProfile = $fxIsAdmin ? repdoc_url('admin/profile.php') : repdoc_url('Entrepreneur/panel/profile.php');
$fxRoleTag = $fxIsAdmin ? 'Admin' : 'UDC Panel';
$fxLogout = repdoc_url('public/logout.php');
$fxSite = repdoc_url('');

// Footer last-updated date (owner rule): latest mtime of this page,
// the shared shell CSS and the shell JS, in Bangla (Dhaka).
$fxUpdatedTs = max(
    (int)@filemtime(__FILE__),
    (int)@filemtime(dirname(__DIR__) . '/assets/bdris-redesign.css'),
    (int)@filemtime(dirname(__DIR__) . '/assets/bdris-shell.js')
);
if ($fxUpdatedTs <= 0) {
    $fxUpdatedTs = time();
}
$fxUpdatedDt = (new DateTimeImmutable('@' . $fxUpdatedTs))->setTimezone(new DateTimeZone('Asia/Dhaka'));
$fxBnMonths = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
$fxUpdated = strtr(
    $fxUpdatedDt->format('j') . ' ' . $fxBnMonths[(int)$fxUpdatedDt->format('n') - 1] . ' ' . $fxUpdatedDt->format('Y'),
    ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']
);
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0A2540">
<title>জন্ম রেকর্ড অনুসন্ধান — Repdoc</title>
<link rel="icon" href="../assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="../assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="../assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<link rel="stylesheet" href="../assets/bdris-redesign.css?v=29">
<script>/* Rail state before paint, so the sidebar never flashes wide. */
try { if (localStorage.getItem('bdris-tools-rail') === '1') document.documentElement.classList.add('bt-rail'); } catch (e) {}</script>
</head>
<body class="bt-form bt-find">
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar <?php echo $fxIsAdmin ? 'bt-sidebar-admin' : 'bt-sidebar-udc'; ?>" id="btSidebar" aria-label="<?php echo fx_h($fxRoleTag); ?> panel">
  <?php if ($fxIsAdmin) { ?>
  <div class="bt-brand-row">
    <a class="bt-brand" href="<?php echo fx_h($fxPanelHome); ?>" aria-label="Repdoc Admin — প্যানেল হোম">
      <img src="../assets/repdoc/logo.png" alt="Repdoc" height="30">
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
  <a class="bt-brand-udc" href="<?php echo fx_h($fxPanelHome); ?>" aria-label="Repdoc UDC Panel — প্যানেল হোম">
    <img src="../assets/repdoc/logo.png" alt="Repdoc" height="28">
  </a>
  <p class="bt-side-caption">UDC Panel</p>
  <?php } ?>

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link" href="../index.php"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link" href="../form.php"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link" href="../death.php"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link" href="../correction.php"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link" href="../saved.php"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    <?php echo bd_sidebar_link('../'); ?>
    <a class="bt-link" href="../merge.php"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link is-active" href="index.php" aria-current="page"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    <?php if ($fxIsAdmin) { ?><a class="bt-link" href="../find-v2/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ V2</span></a><?php } ?>
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="/genaretor/birth/"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="/genaretor/birth-v2/"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="/genaretor/death/"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
    <p class="bt-side-label">টুলস</p>
    <a class="bt-link" href="/tools/nid/"><span class="mi" aria-hidden="true">face</span><span class="bt-link-label">এনআইডি ফেস ভেরিফিকেশন</span></a>
  </nav>

  <div class="bt-side-user">
    <a class="bt-side-profile" href="<?php echo fx_h($fxProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
    <img class="bt-avatar" src="<?php echo fx_h($fxAvatar); ?>" alt="" aria-hidden="true">
    <span class="bt-who"><strong><?php echo fx_h($fxName); ?></strong><span><?php echo fx_h($fxRoleTag); ?></span></span>
    </a>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="<?php echo fx_h($fxSite); ?>" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="<?php echo fx_h($fxLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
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
    <a class="bt-topbar-brand" href="<?php echo fx_h($fxPanelHome); ?>" aria-label="Repdoc <?php echo fx_h($fxRoleTag); ?> — প্যানেল হোম">
      <img src="../assets/repdoc/logo.png" alt="Repdoc" height="30">
    </a>
    <p class="bt-topbar-title"><?php echo $fxIsAdmin ? '' : 'UDC<span class="bt-crumb-sep">/</span>'; ?><span class="bt-crumb-cur">জন্ম রেকর্ড অনুসন্ধান</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="index.php" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান" aria-current="page"><span class="mi" aria-hidden="true">search</span></a>
      <a class="bt-topbar-user" href="<?php echo fx_h($fxProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
        <img class="bt-avatar" src="<?php echo fx_h($fxAvatar); ?>" alt="" aria-hidden="true">
        <span class="bt-who"><strong><?php echo fx_h($fxName); ?></strong></span>
      </a>
      <a class="bt-icon-btn" href="<?php echo fx_h($fxLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>

<main class="bt-main" id="fxApp">
<div class="bt-marquee-wrap"><?php require __DIR__ . '/../marquee.php'; ?></div>

<form id="searchForm" autocomplete="off">
<section class="card fx-search-card"><div class="card-body">
<div class="fx-search-row">
<span class="mi fx-search-ic" aria-hidden="true">search</span>
<input type="search" enterkeyhint="search" id="q" name="q" placeholder="নাম, নিবন্ধন নম্বর, পিতা-মাতার নাম বা ঠিকানা লিখুন" aria-label="নাম, নিবন্ধন নম্বর, পিতা-মাতার নাম বা ঠিকানা লিখুন">
<button type="submit" class="btn btn-main fx-search-btn find-submit" id="findSubmit"><span class="mi" aria-hidden="true">search</span><span>খুঁজুন</span></button>
</div>
</div></section>

<section class="card"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">filter_alt</span></span><h2>ফিল্টার</h2></div><div class="card-body">
<div class="grid2">
<label class="field"><span class="bd-sr-only">নাম</span><input type="text" id="name" name="name" placeholder="নাম"></label>
<label class="field"><span class="bd-sr-only">নিবন্ধন নম্বর</span><input type="text" id="reg_no" name="reg_no" inputmode="numeric" placeholder="নিবন্ধন নম্বর"></label>
<label class="field"><span class="bd-sr-only">পিতার নাম</span><input type="text" id="father" name="father" placeholder="পিতার নাম"></label>
<label class="field"><span class="bd-sr-only">মাতার নাম</span><input type="text" id="mother" name="mother" placeholder="মাতার নাম"></label>
<label class="field"><span class="bd-sr-only">জন্ম তারিখ</span><input type="text" id="dob" name="dob" placeholder="জন্ম তারিখ — DD/MM/YYYY — বাংলা (০-৯) বা ইংরেজি (0-9) সংখ্যা"></label>
<label class="field"><span class="bd-sr-only">লিঙ্গ</span><select id="gender" name="gender"><option value="">লিঙ্গ — সবাই</option><option value="MALE">পুরুষ</option><option value="FEMALE">মহিলা</option></select></label>
<label class="field"><span class="bd-sr-only">ওয়ার্ড নির্বাচন করুন</span><select id="ward" name="ward" aria-label="ওয়ার্ড নির্বাচন করুন"><option value="">ওয়ার্ড নির্বাচন করুন</option><option value="1">ওয়ার্ড-১</option><option value="2">ওয়ার্ড-২</option><option value="3">ওয়ার্ড-৩</option><option value="4">ওয়ার্ড-৪</option><option value="5">ওয়ার্ড-৫</option><option value="6">ওয়ার্ড-৬</option><option value="7">ওয়ার্ড-৭</option><option value="8">ওয়ার্ড-৮</option><option value="9">ওয়ার্ড-৯</option></select></label>
<label class="field"><span class="bd-sr-only">বইয়ের পৃষ্ঠা</span><input type="text" id="record_page" name="record_page" inputmode="numeric" placeholder="বইয়ের পৃষ্ঠা"></label>
</div>
<div class="fx-filter-actions"><button type="reset" class="btn btn-ghost"><span class="mi" aria-hidden="true">filter_alt_off</span>সব মুছুন</button><span class="fx-hint">ফিল্ডে লিখে Enter চাপলেও খোঁজা যাবে</span></div>
</div></section>
</form>

<div class="sec-head"><h2 id="resultTitle">সর্বশেষ রেকর্ড</h2><span class="sp"></span><span class="fx-meta" id="resultMeta" role="status" aria-live="polite">রেকর্ড লোড হচ্ছে…</span><label class="fx-perpage"><span>প্রতি পৃষ্ঠায়</span><select class="mini-select" id="perPage"><option value="20">২০</option><option value="50">৫০</option><option value="100">১০০</option></select></label><button type="button" class="btn btn-ghost btn-sm" id="printBtn"><span class="mi" aria-hidden="true">print</span>প্রিন্ট</button></div>
<section class="panel-card" id="results">
<div class="table-wrap"><table><thead><tr><th>নিবন্ধন নম্বর</th><th>নাম</th><th>জন্ম তারিখ</th><th>লিঙ্গ</th><th>পিতা</th><th>মাতা</th><th>ওয়ার্ড</th><th>পৃষ্ঠা</th><th></th></tr></thead><tbody id="resultBody"></tbody></table></div>
<div class="fx-empty-state" id="resultEmpty" hidden>
<span class="fx-es-ic"><span class="mi" aria-hidden="true">search_off</span></span>
<span class="fx-es-title">কোনো রেকর্ড পাওয়া যায়নি</span>
<span class="fx-es-sub">নাম/নম্বরের বানান ও জন্ম তারিখ মিলিয়ে আবার চেষ্টা করুন — জন্ম তারিখে বাংলা বা ইংরেজি, দুই ধরনের সংখ্যাই চলবে।</span>
<span class="fx-es-actions"><button type="button" class="btn btn-ghost" id="findClear"><span class="mi" aria-hidden="true">filter_alt_off</span>ফিল্টার পরিষ্কার করুন</button></span>
</div>
<div class="fx-empty-state err" id="resultError" hidden role="alert">
<span class="fx-es-ic"><span class="mi" aria-hidden="true">error</span></span>
<span class="fx-es-title">খুঁজতে সমস্যা হয়েছে</span>
<span class="fx-es-sub" id="resultErrorTxt">সার্ভার থেকে উত্তর পাওয়া যায়নি, অথবা ইনপুটে ভুল আছে। তথ্য ঠিক আছে কিনা দেখে আবার চেষ্টা করুন।</span>
<span class="fx-es-actions"><button type="button" class="btn btn-main" id="findRetry"><span class="mi" aria-hidden="true">refresh</span>আবার চেষ্টা করুন</button></span>
</div>
<div class="pager" id="pager" hidden><span class="pager-info" id="pagerInfo"></span><div class="pager-btns" id="pagerBtns"></div></div>
</section>

<?php bt_house_ad('find'); ?>
</main>

  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="../assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS টুলস</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="../../../index.php">হোম</a><a href="../index.php">BDRIS টুলস</a><a href="../saved.php">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: <?php echo fx_h($fxUpdated); ?></span></div></div></footer>
</div>
</div>

<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a href="../index.php"><span class="mi" aria-hidden="true">grid_view</span>ড্যাশবোর্ড</a>
  <a href="../form.php"><span class="mi" aria-hidden="true">child_care</span>জন্ম</a>
  <a href="../correction.php"><span class="mi" aria-hidden="true">edit_note</span>সংশোধন</a>
  <a href="../death.php"><span class="mi" aria-hidden="true">church</span>মৃত্যু</a>
  <a href="../saved.php"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত</a>
</nav>

<dialog class="fx-dialog" id="detailDialog"><div class="dialog-head"><h3 id="detailTitle">রেকর্ডের বিস্তারিত</h3><button type="button" class="dialog-close" id="detailClose" aria-label="বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button></div><div class="detail-body"><div class="detail-grid" id="detailGrid"></div></div><div class="dialog-foot"><button type="button" class="btn btn-ghost" id="detailClose2">বন্ধ করুন</button><a class="btn btn-main" href="../correction.php"><span class="mi" aria-hidden="true">edit_note</span>সংশোধন শুরু করুন</a></div></dialog>

<script>
(function () {
  var sidebar = document.getElementById('btSidebar');
  var scrim = document.getElementById('btScrim');
  var menuBtn = document.getElementById('btMenuBtn');
  function setDrawer(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('is-open', open);
    if (scrim) scrim.hidden = !open;
    if (menuBtn) menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (menuBtn) menuBtn.addEventListener('click', function () {
    setDrawer(!sidebar.classList.contains('is-open'));
  });
  if (scrim) scrim.addEventListener('click', function () { setDrawer(false); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') setDrawer(false);
  });
  var railBtn = document.getElementById('btRailBtn');
  var collapse = document.getElementById('btCollapse');
  function setRail(on) {
    document.documentElement.classList.toggle('bt-rail', on);
    if (railBtn) railBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
    try { localStorage.setItem('bdris-tools-rail', on ? '1' : '0'); } catch (e) {}
  }
  if (railBtn) railBtn.addEventListener('click', function () {
    setRail(!document.documentElement.classList.contains('bt-rail'));
  });
  if (collapse) collapse.addEventListener('click', function () { setRail(true); });
  var navSearch = document.getElementById('btNavSearch');
  if (navSearch) navSearch.addEventListener('input', function () {
    var q = navSearch.value.trim().toLowerCase();
    document.querySelectorAll('.bt-nav .bt-link').forEach(function (a) {
      var label = a.querySelector('.bt-link-label');
      var t = label ? label.textContent.toLowerCase() : '';
      a.style.display = !q || t.indexOf(q) !== -1 ? '' : 'none';
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && navSearch && document.activeElement !== navSearch && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
      e.preventDefault();
      navSearch.focus();
    }
  });
})();
</script>
<script>
(function () {
    var form = document.getElementById('searchForm');
    var results = document.getElementById('results');
    var body = document.getElementById('resultBody');
    var emptyBox = document.getElementById('resultEmpty');
    var errorBox = document.getElementById('resultError');
    var errorTxt = document.getElementById('resultErrorTxt');
    var submitBtn = document.getElementById('findSubmit');
    var pager = document.getElementById('pager');
    var pagerInfo = document.getElementById('pagerInfo');
    var pagerBtns = document.getElementById('pagerBtns');
    var resultTitle = document.getElementById('resultTitle');
    var resultMeta = document.getElementById('resultMeta');
    var perPage = document.getElementById('perPage');
    var dialog = document.getElementById('detailDialog');
    var detailGrid = document.getElementById('detailGrid');
    var detailClose = document.getElementById('detailClose');
    var printBtn = document.getElementById('printBtn');
    var controller = null;
    var lastResults = [];
    var lastPage = 1;
    var lastPages = 0;
    var searched = false;

    function bn(value) {
        var digits = '০১২৩৪৫৬৭৮৯';
        return String(value === null || value === undefined ? '' : value).replace(/[0-9]/g, function (d) {
            return digits.charAt(Number(d));
        });
    }

    function esc(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function show(value) {
        var s = String(value === null || value === undefined ? '' : value).trim();
        return s === '' || s === 'N/A' ? '—' : s;
    }

    function gender(value) {
        var g = String(value || '').toUpperCase();
        if (g === 'MALE') { return 'পুরুষ'; }
        if (g === 'FEMALE') { return 'মহিলা'; }
        return show(value);
    }

    var searchKeys = ['q', 'name', 'reg_no', 'father', 'mother', 'dob', 'gender', 'ward', 'record_page', 'page', 'per_page', 'ajax'];

    function collect(page) {
        var params = new URLSearchParams();
        var data = new FormData(form);
        data.forEach(function (value, key) {
            var text = String(value).trim();
            if (text !== '' && text !== '0') {
                params.set(key, text);
            }
        });
        params.set('page', String(page || 1));
        params.set('per_page', perPage.value);
        return params;
    }

    function endpoint(params) {
        var url = new URL(window.location.href);
        url.hash = '';
        searchKeys.forEach(function (key) {
            url.searchParams.delete(key);
        });
        url.searchParams.set('ajax', '1');
        params.forEach(function (value, key) {
            url.searchParams.set(key, value);
        });
        return url.toString();
    }

    function prefill() {
        var url = new URL(window.location.href);
        searchKeys.forEach(function (key) {
            if (key === 'page' || key === 'per_page' || key === 'ajax') { return; }
            var value = url.searchParams.get(key);
            var field = form.elements.namedItem(key);
            if (value !== null && field) {
                field.value = value;
            }
        });
        var pp = url.searchParams.get('per_page');
        if (pp === '20' || pp === '50' || pp === '100') {
            perPage.value = pp;
        }
        return Math.max(1, Number(url.searchParams.get('page')) || 1);
    }

    function syncUrl(params) {
        var url = new URL(window.location.href);
        url.hash = '';
        searchKeys.forEach(function (key) {
            url.searchParams.delete(key);
        });
        params.forEach(function (value, key) {
            url.searchParams.set(key, value);
        });
        if (url.toString() !== window.location.href) {
            window.history.replaceState(null, '', url.toString());
        }
    }

    function renderPager(page, pages, total) {
        if (pages <= 1) {
            pager.hidden = true;
            return;
        }
        pager.hidden = false;
        var from = (page - 1) * Number(perPage.value) + 1;
        var to = Math.min(total, page * Number(perPage.value));
        pagerInfo.textContent = bn(from) + '–' + bn(to) + ' / ' + bn(total) + ' রেকর্ড';
        var start = Math.max(1, page - 2);
        var end = Math.min(pages, start + 4);
        start = Math.max(1, end - 4);
        var html = '<button type="button" class="pg" data-page="' + (page - 1) + '"' + (page <= 1 ? ' disabled' : '') + '>আগের</button>';
        if (start > 1) {
            html += '<button type="button" class="pg" data-page="1">১</button>';
            if (start > 2) { html += '<button type="button" class="pg" disabled>…</button>'; }
        }
        for (var i = start; i <= end; i++) {
            html += '<button type="button" class="pg' + (i === page ? ' active' : '') + '" data-page="' + i + '">' + bn(i) + '</button>';
        }
        if (end < pages) {
            if (end < pages - 1) { html += '<button type="button" class="pg" disabled>…</button>'; }
            html += '<button type="button" class="pg" data-page="' + pages + '">' + bn(pages) + '</button>';
        }
        html += '<button type="button" class="pg" data-page="' + (page + 1) + '"' + (page >= pages ? ' disabled' : '') + '>পরের</button>';
        pagerBtns.innerHTML = html;
    }

    function renderRows(rows) {
        errorBox.hidden = true;
        if (!rows.length) {
            body.innerHTML = '';
            emptyBox.hidden = false;
            return;
        }
        emptyBox.hidden = true;
        var html = '';
        rows.forEach(function (r, index) {
            var g = gender(r.gender);
            html += '<tr data-detail="' + index + '" tabindex="0" role="button" aria-label="' + esc(show(r.name)) + ' — বিস্তারিত দেখুন">';
            html += '<td class="app" data-l="নিবন্ধন নম্বর">' + esc(show(r.reg_no)) + '</td>';
            html += '<td class="name">' + esc(show(r.name)) + (g !== '—' ? '<span class="fx-gender-badge">' + esc(g) + '</span>' : '') + '</td>';
            html += '<td class="muted" data-l="জন্ম তারিখ">' + esc(show(r.dob)) + '</td>';
            html += '<td data-l="লিঙ্গ">' + esc(g) + '</td>';
            html += '<td data-l="পিতা">' + esc(show(r.father)) + '</td>';
            html += '<td data-l="মাতা">' + esc(show(r.mother)) + '</td>';
            html += '<td class="muted" data-l="ওয়ার্ড">' + esc(show(r.ward)) + '</td>';
            html += '<td class="muted" data-l="পৃষ্ঠা">' + esc(bn(show(r.page))) + '</td>';
            html += '<td><button type="button" class="row-link link-btn" data-detail="' + index + '">বিস্তারিত</button></td>';
            html += '</tr>';
        });
        body.innerHTML = html;
    }

    function setLoading(loading) {
        results.classList.toggle('results-loading', loading);
        results.setAttribute('aria-busy', loading ? 'true' : 'false');
        if (submitBtn) {
            submitBtn.disabled = loading;
            submitBtn.classList.toggle('is-loading', loading);
            submitBtn.innerHTML = loading
                ? '<span class="bd-spinner" aria-hidden="true"></span><span>খোঁজা হচ্ছে…</span>'
                : '<span class="mi" aria-hidden="true">search</span><span>খুঁজুন</span>';
        }
        if (loading) {
            resultMeta.textContent = 'খোঁজা হচ্ছে…';
        }
    }

    function search(page) {
        page = Math.max(1, Number(page) || 1);
        lastPage = page;
        if (controller) { controller.abort(); }
        controller = new AbortController();
        setLoading(true);
        var params = collect(page);
        syncUrl(params);
        fetch(endpoint(params), {
            signal: controller.signal,
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            return response.text().then(function (text) {
                var data = null;
                try {
                    data = JSON.parse(text);
                } catch (error) {
                    throw new Error('সার্ভার সঠিক ফলাফল ফেরত দেয়নি (HTTP ' + response.status + ')');
                }
                if (!response.ok || !data || !data.ok) {
                    throw new Error(data && data.error ? data.error : 'অনুসন্ধান ব্যর্থ হয়েছে');
                }
                return data;
            });
        }).then(function (data) {
            lastResults = Array.isArray(data.results) ? data.results : [];
            lastPages = Number(data.pages) || 0;
            searched = true;
            resultTitle.textContent = Object.keys(data.query || {}).length ? 'অনুসন্ধানের ফলাফল' : 'সর্বশেষ রেকর্ড';
            resultMeta.textContent = bn(data.total) + 'টি রেকর্ড পাওয়া গেছে · ' + bn(data.took_ms) + ' মিলিসেকেন্ড';
            renderRows(lastResults);
            renderPager(Number(data.page) || 1, lastPages, Number(data.total) || 0);
        }).catch(function (error) {
            if (error && error.name === 'AbortError') { return; }
            lastResults = [];
            body.innerHTML = '';
            emptyBox.hidden = true;
            errorTxt.textContent = (error.message || 'সার্ভার থেকে উত্তর পাওয়া যায়নি।') + ' তথ্য ঠিক আছে কিনা দেখে আবার চেষ্টা করুন।';
            errorBox.hidden = false;
            pager.hidden = true;
            resultTitle.textContent = 'অনুসন্ধানের ফলাফল';
            resultMeta.textContent = 'সমস্যা হয়েছে';
        }).finally(function () {
            setLoading(false);
        });
    }

    function openDetail(index) {
        var r = lastResults[index];
        if (!r) { return; }
        var fields = [
            ['person', 'নাম', r.name],
            ['badge', 'নিবন্ধন নম্বর', r.reg_no],
            ['calendar_month', 'জন্ম তারিখ', r.dob],
            ['wc', 'লিঙ্গ', gender(r.gender)],
            ['person', 'পিতার নাম', r.father],
            ['person', 'মাতার নাম', r.mother],
            ['place', 'জন্মস্থান', r.birth_place],
            ['home', 'ঠিকানা', r.address],
            ['location_on', 'ওয়ার্ড', r.ward],
            ['event', 'নিবন্ধনের তারিখ', r.reg_date],
            ['description', 'সনদের তারিখ', r.certificate_date],
            ['menu_book', 'বই', r.source_file],
            ['description', 'পৃষ্ঠা', r.page ? bn(r.page) : ''],
            ['format_list_numbered', 'সারি', r.row ? bn(r.row) : '']
        ];
        var html = '';
        fields.forEach(function (f) {
            html += '<div class="detail-cell"><span class="d-label"><span class="mi" aria-hidden="true">' + f[0] + '</span>' + esc(f[1]) + '</span><span class="d-value">' + esc(show(f[2])) + '</span></div>';
        });
        detailGrid.innerHTML = html;
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
            detailClose.focus();
        } else {
            dialog.setAttribute('open', 'open');
        }
    }

    if (typeof dialog.showModal !== 'function') {
        dialog.style.display = 'block';
        dialog.style.position = 'fixed';
        dialog.style.left = '50%';
        dialog.style.top = '50%';
        dialog.style.transform = 'translate(-50%,-50%)';
        dialog.style.zIndex = '50';
        dialog.style.background = '#fff';
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        search(1);
        document.getElementById('results').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    form.addEventListener('reset', function () {
        window.setTimeout(function () { search(1); }, 0);
    });

    perPage.addEventListener('change', function () {
        search(1);
    });

    pagerBtns.addEventListener('click', function (event) {
        var button = event.target.closest('button[data-page]');
        if (!button || button.disabled) { return; }
        search(Number(button.getAttribute('data-page')));
        document.getElementById('results').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    body.addEventListener('click', function (event) {
        var row = event.target.closest('[data-detail]');
        if (!row) { return; }
        openDetail(Number(row.getAttribute('data-detail')));
    });

    body.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' && event.key !== ' ') { return; }
        var row = event.target.closest('tr[data-detail]');
        if (!row) { return; }
        event.preventDefault();
        openDetail(Number(row.getAttribute('data-detail')));
    });

    document.getElementById('findRetry').addEventListener('click', function () {
        search(lastPage);
    });

    document.getElementById('findClear').addEventListener('click', function () {
        form.reset();
        search(1);
    });

    detailClose.addEventListener('click', function () {
        dialog.close();
    });

    document.getElementById('detailClose2').addEventListener('click', function () {
        dialog.close();
    });

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) { dialog.close(); }
    });

    printBtn.addEventListener('click', function () {
        window.print();
    });

    search(prefill());
})();
</script>
<script src="../assets/bdris-shell.js?v=2"></script>
</body>
</html>
