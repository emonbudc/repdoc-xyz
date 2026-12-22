<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

/**
 * BDRIS Tools — village settings page (owner order 2026-12-12).
 * Sidebar entry next to খসড়া on every BDRIS/generator/NID page.
 * Manages the user's own saved villages per office via the existing
 * villages.php Ajax API (src/user_villages.php). Balua's hardcoded
 * ward -> village list is untouched and not editable here.
 */

require __DIR__ . '/guard.php';

function vs_h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$vsMe = current_user();
$vsIsAdmin = is_admin();
$vsName = $vsMe
    ? (trim((string) ($vsMe['fullname'] ?? '')) !== '' ? (string) $vsMe['fullname'] : (string) ($vsMe['email'] ?? ''))
    : '';
$vsPhoto = $vsMe ? repdoc_profile_photo_url((int) ($vsMe['id'] ?? 0)) : '';
$vsAvatar = 'https://repdoc.xyz' . ($vsPhoto !== '' ? $vsPhoto : repdoc_url($vsIsAdmin ? 'admin/assets/image/avatar.svg?v=2' : 'src/assets/image/avatar-udc.svg?v=2'));
$vsPanelHome = $vsIsAdmin ? repdoc_url('admin/index.php') : repdoc_url('Entrepreneur/panel/index.php');
$vsProfile = $vsIsAdmin ? repdoc_url('admin/profile.php') : repdoc_url('Entrepreneur/panel/profile.php');
$vsRoleTag = $vsIsAdmin ? 'Admin' : 'UDC Panel';
$vsLogout = repdoc_url('public/logout.php');
$vsSite = repdoc_url('');

// Offices (Sonatola lock, same source as the forms). Balua (1356)
// keeps its hardcoded list, so it is not offered for editing here.
$vsOffices = [];
$vsRaw = @file_get_contents(__DIR__ . '/sonatola-offices.json');
$vsDecoded = $vsRaw !== false ? json_decode($vsRaw, true) : null;
foreach ((array) ($vsDecoded['offices'] ?? []) as $o) {
    $oid = (int) ($o['id'] ?? 0);
    if ($oid > 0 && $oid !== 1356) {
        $vsOffices[] = ['id' => $oid, 'bn' => (string) ($o['bn'] ?? '')];
    }
}
if (!$vsOffices) {
    $vsOffices = [
        ['id' => 1357, 'bn' => 'দিগদাইড়'], ['id' => 1358, 'bn' => 'জোড়গাছা'],
        ['id' => 1359, 'bn' => 'মধুপুর'], ['id' => 1361, 'bn' => 'পাকুল্লা'],
        ['id' => 1360, 'bn' => 'সোনাতলা'], ['id' => 635, 'bn' => 'সোনাতলা পৌরসভা'],
        ['id' => 1362, 'bn' => 'তেকানী চুকাইনগর'],
    ];
}

$vsUpdatedTs = max(
    (int) @filemtime(__FILE__),
    (int) @filemtime(__DIR__ . '/assets/bdris-redesign.css'),
    (int) @filemtime(__DIR__ . '/assets/bdris-shell.js')
);
if ($vsUpdatedTs <= 0) {
    $vsUpdatedTs = time();
}
$vsUpdatedDt = (new DateTimeImmutable('@' . $vsUpdatedTs))->setTimezone(new DateTimeZone('Asia/Dhaka'));
$vsBnMonths = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
$vsUpdated = bd_bn($vsUpdatedDt->format('j') . ' ' . $vsBnMonths[(int) $vsUpdatedDt->format('n') - 1] . ' ' . $vsUpdatedDt->format('Y'));
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0A2540">
<title>গ্রাম সেটিংস — BDRIS Tools</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<link rel="stylesheet" href="assets/bdris-redesign.css?v=31">
<script>try { if (localStorage.getItem('bdris-tools-rail') === '1') document.documentElement.classList.add('bt-rail'); } catch (e) {}</script>
<style>
.vs-tools{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:14px}
.vs-tools select{min-height:44px;border:1px solid #d7deeb;border-radius:10px;padding:0 12px;font:inherit;font-weight:600;background:#fff}
.vs-list{display:grid;gap:10px}
.vs-row{display:flex;gap:10px;align-items:center;justify-content:space-between;border:1px solid #e3e9f4;border-radius:12px;padding:12px 14px;background:#fff}
.vs-row-main{min-width:0}
.vs-row-name{font-weight:700}
.vs-row-meta{font-size:13px;color:#5b6579;font-weight:500;margin-top:2px}
.vs-row-actions{display:flex;gap:6px;flex:none}
.vs-empty{border:1px dashed #c9d4e8;border-radius:12px;padding:22px;text-align:center;color:#5b6579;font-weight:600}
.vs-form{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.vs-form label{display:grid;gap:4px;font-size:13px;font-weight:700;color:#3d4659}
.vs-form input{min-height:44px;border:1px solid #d7deeb;border-radius:10px;padding:0 12px;font:inherit;font-size:16px;background:#fff}
@media(max-width:640px){.vs-form{grid-template-columns:1fr}.vs-row{flex-direction:column;align-items:stretch}}
</style>
</head>
<body class="bt-form">
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar <?php echo $vsIsAdmin ? 'bt-sidebar-admin' : 'bt-sidebar-udc'; ?>" id="btSidebar" aria-label="<?php echo vs_h($vsRoleTag); ?> panel">
  <?php if ($vsIsAdmin) { ?>
  <div class="bt-brand-row">
    <a class="bt-brand" href="<?php echo vs_h($vsPanelHome); ?>" aria-label="Repdoc <?php echo vs_h($vsRoleTag); ?> — প্যানেল হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="30">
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
  <a class="bt-brand-udc" href="<?php echo vs_h($vsPanelHome); ?>" aria-label="Repdoc UDC Panel — প্যানেল হোম">
    <img src="assets/repdoc/logo.png" alt="Repdoc" height="28">
  </a>
  <p class="bt-side-caption">UDC Panel</p>
  <?php } ?>

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link" href="index.php"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link" href="form.php"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link" href="death.php"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link" href="correction.php"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link" href="saved.php"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    <?php echo bd_sidebar_link('', false, true); ?>
    <a class="bt-link" href="merge.php"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="find/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    <?php if ($vsIsAdmin) { ?><a class="bt-link" href="find-v2/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ V2</span></a><?php } ?>
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="/genaretor/birth/"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="/genaretor/birth-v2/"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="/genaretor/death/"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
    <p class="bt-side-label">টুলস</p>
    <a class="bt-link" href="/tools/nid/"><span class="mi" aria-hidden="true">face</span><span class="bt-link-label">এনআইডি ফেস ভেরিফিকেশন</span></a>
  </nav>

  <div class="bt-side-user">
    <a class="bt-side-profile" href="<?php echo vs_h($vsProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
    <img class="bt-avatar" src="<?php echo vs_h($vsAvatar); ?>" alt="" aria-hidden="true">
    <span class="bt-who"><strong><?php echo vs_h($vsName); ?></strong><span><?php echo vs_h($vsRoleTag); ?></span></span>
    </a>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="<?php echo vs_h($vsSite); ?>" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="<?php echo vs_h($vsLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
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
    <a class="bt-topbar-brand" href="<?php echo vs_h($vsPanelHome); ?>" aria-label="Repdoc <?php echo vs_h($vsRoleTag); ?> — প্যানেল হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="30">
    </a>
    <p class="bt-topbar-title"><?php echo $vsIsAdmin ? '' : 'UDC<span class="bt-crumb-sep">/</span>'; ?><span class="bt-crumb-cur">গ্রাম সেটিংস</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="find/index.php" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান"><span class="mi" aria-hidden="true">search</span></a>
      <a class="bt-topbar-user" href="<?php echo vs_h($vsProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
        <img class="bt-avatar" src="<?php echo vs_h($vsAvatar); ?>" alt="" aria-hidden="true">
        <span class="bt-who"><strong><?php echo vs_h($vsName); ?></strong></span>
      </a>
      <a class="bt-icon-btn" href="<?php echo vs_h($vsLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>

  <main class="bt-main">
    <div class="bt-marquee-wrap"><?php require __DIR__ . '/marquee.php'; ?></div>

    <section class="card">
      <div class="card-head">
        <span class="card-ic"><span class="mi" aria-hidden="true">settings</span></span>
        <h2>গ্রাম সেটিংস</h2>
        <span class="card-sub">বালুয়ার বাইরের কার্যালয়ের জন্য নিজের গ্রাম সংরক্ষণ করুন — ফর্মে ড্রপডাউন থেকে বাছলেই ওয়ার্ড ও ডাকঘর বসে যাবে</span>
      </div>
      <div class="card-body">
        <div class="vs-tools">
          <label for="vsOffice" style="font-weight:700">কার্যালয়</label>
          <select id="vsOffice" aria-label="কার্যালয় নির্বাচন করুন">
            <?php foreach ($vsOffices as $o) { ?>
            <option value="<?php echo (int) $o['id']; ?>"><?php echo vs_h($o['bn']); ?></option>
            <?php } ?>
          </select>
          <button type="button" class="btn btn-main" id="vsAdd"><span class="mi" aria-hidden="true">add</span>নতুন গ্রাম যোগ করুন</button>
        </div>
        <div class="vs-list" id="vsList" aria-live="polite">
          <div class="vs-empty">লোড হচ্ছে…</div>
        </div>
      </div>
    </section>
  </main>
  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS টুলস</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="../../index.php">হোম</a><a href="index.php">BDRIS টুলস</a><a href="saved.php">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: <?php echo vs_h($vsUpdated); ?></span></div></div></footer>
</div>
</div>

<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a href="index.php"><span class="mi" aria-hidden="true">grid_view</span>ড্যাশবোর্ড</a>
  <a href="form.php"><span class="mi" aria-hidden="true">child_care</span>জন্ম</a>
  <a href="correction.php"><span class="mi" aria-hidden="true">edit_note</span>সংশোধন</a>
  <a href="death.php"><span class="mi" aria-hidden="true">church</span>মৃত্যু</a>
  <a href="saved.php"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত</a>
</nav>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<div class="bd-modal-overlay" id="vsFormPop" hidden>
  <div class="bd-modal" role="dialog" aria-modal="true" aria-labelledby="vsFormTitle">
    <div class="bd-modal-head">
      <h3 class="bd-modal-title" id="vsFormTitle">নতুন গ্রাম যোগ করুন</h3>
      <button type="button" class="bd-modal-x" id="vsFormClose" aria-label="বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button>
    </div>
    <div class="vs-form">
      <label>গ্রামের নাম (বাংলা)<input id="vsVillageBn" placeholder="যেমন: চরপাড়া" autocomplete="off"></label>
      <label>গ্রামের নাম (English)<input id="vsVillageEn" placeholder="e.g. Charpara" autocomplete="off"></label>
      <label>ওয়ার্ড নম্বর<input id="vsWard" inputmode="numeric" placeholder="যেমন: ৩" autocomplete="off"></label>
      <label>পোস্ট কোড<input id="vsPostCode" inputmode="numeric" placeholder="যেমন: ৫৮২৬" autocomplete="off"></label>
      <label>ডাকঘর (বাংলা)<input id="vsPostBn" placeholder="ডাকঘরের নাম বাংলায়" autocomplete="off"></label>
      <label>ডাকঘর (English)<input id="vsPostEn" placeholder="Post office in English" autocomplete="off"></label>
    </div>
    <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px;flex-wrap:wrap">
      <button type="button" class="btn btn-ghost" id="vsFormBack">ফিরে যান</button>
      <button type="button" class="btn btn-main" id="vsFormSave"><span class="mi" aria-hidden="true">save</span>সংরক্ষণ করুন</button>
    </div>
  </div>
</div>

<div class="bd-modal-overlay" id="vsConfirmPop" hidden>
  <div class="bd-modal" role="alertdialog" aria-modal="true" aria-labelledby="vsConfirmTitle">
    <h3 class="bd-modal-title" id="vsConfirmTitle">গ্রাম মুছবেন?</h3>
    <p id="vsConfirmMsg" style="margin:8px 0 16px;font-size:14px;font-weight:600;line-height:1.55;color:#3d4659"></p>
    <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
      <button type="button" class="btn btn-ghost" id="vsConfirmBack">ফিরে যান</button>
      <button type="button" class="btn btn-main" id="vsConfirmGo"><span class="mi" aria-hidden="true">delete</span>মুছুন</button>
    </div>
  </div>
</div>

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
  function setRail(on) {
    document.documentElement.classList.toggle('bt-rail', on);
    try { localStorage.setItem('bdris-tools-rail', on ? '1' : '0'); } catch (e) {}
    var rb = document.getElementById('btRailBtn');
    if (rb) rb.setAttribute('aria-pressed', on ? 'true' : 'false');
    var cb = document.getElementById('btCollapse');
    if (cb) cb.innerHTML = '<span class="mi" aria-hidden="true">' + (on ? 'chevron_right' : 'chevron_left') + '</span>';
  }
  var railBtn = document.getElementById('btRailBtn');
  if (railBtn) railBtn.addEventListener('click', function () {
    setRail(!document.documentElement.classList.contains('bt-rail'));
  });
  var collapseBtn = document.getElementById('btCollapse');
  if (collapseBtn) collapseBtn.addEventListener('click', function () {
    setRail(!document.documentElement.classList.contains('bt-rail'));
  });
  if (document.documentElement.classList.contains('bt-rail')) setRail(true);
  var search = document.getElementById('btNavSearch');
  if (search) {
    var links = Array.prototype.slice.call(document.querySelectorAll('.bt-nav .bt-link'));
    var labels = Array.prototype.slice.call(document.querySelectorAll('.bt-nav .bt-side-label'));
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      links.forEach(function (a) {
        a.style.display = q === '' || a.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      });
      labels.forEach(function (p) { p.style.display = q === '' ? '' : 'none'; });
    });
  }
})();
</script>
<script src="assets/bdris-shell.js?v=2"></script>
<script>
(function(){
'use strict';
var CSRF=<?php echo json_encode(csrf_token(), JSON_UNESCAPED_UNICODE); ?>;
var BN='০১২৩৪৫৬৭৮৯';
function bn(v){return String(v).replace(/\d/g,function(d){return BN.charAt(Number(d))})}
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
var toastEl=document.getElementById('toast'),toastTimer=0;
function toast(msg,isErr){
  if(!toastEl)return;
  toastEl.textContent=msg;
  toastEl.classList.toggle('is-error',!!isErr);
  toastEl.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer=setTimeout(function(){toastEl.classList.remove('show')},3600);
}
var villages=[],editingId=0,pendingDelete=null;
var officeSel=document.getElementById('vsOffice');
function api(action,data){
  var fd=new FormData();fd.set('csrf_token',CSRF);
  Object.keys(data||{}).forEach(function(k){fd.set(k,data[k])});
  return fetch('villages.php?action='+encodeURIComponent(action),{method:'POST',headers:{'Accept':'application/json'},body:fd})
    .then(function(r){
      var fresh=r.headers.get('X-CSRF-Token');
      if(fresh)CSRF=fresh;
      return r.json().catch(function(){throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি')});
    });
}
function render(){
  var box=document.getElementById('vsList');
  if(!villages.length){
    box.innerHTML='<div class="vs-empty">এই কার্যালয়ে এখনো কোনো গ্রাম সংরক্ষিত নেই। "নতুন গ্রাম যোগ করুন" চাপুন।</div>';
    return;
  }
  box.innerHTML=villages.map(function(v){
    var meta='ওয়ার্ড '+bn(v.ward_no)+' · ডাকঘর: '+esc(v.post_bn)+(v.post_code?' ('+bn(v.post_code)+')':'')+' · '+esc(v.village_en)+(v.builtin?' · স্থায়ী তালিকা':'');
    return '<div class="vs-row"><div class="vs-row-main"><div class="vs-row-name">'+esc(v.village_bn)+'</div>'
      +'<div class="vs-row-meta">'+meta+'</div></div>'
      +(v.builtin?'':'<div class="vs-row-actions">'
      +'<button type="button" class="btn btn-ghost btn-sm" data-vs-edit="'+v.id+'"><span class="mi" aria-hidden="true">edit</span>সম্পাদনা</button>'
      +'<button type="button" class="btn btn-ghost btn-sm" data-vs-delete="'+v.id+'"><span class="mi" aria-hidden="true">delete</span>মুছুন</button>'
      +'</div>')+'</div>';
  }).join('');
  box.querySelectorAll('[data-vs-edit]').forEach(function(b){
    b.addEventListener('click',function(){openForm(villages.filter(function(v){return v.id===Number(b.getAttribute('data-vs-edit'))})[0])});
  });
  box.querySelectorAll('[data-vs-delete]').forEach(function(b){
    b.addEventListener('click',function(){
      pendingDelete=villages.filter(function(v){return v.id===Number(b.getAttribute('data-vs-delete'))})[0]||null;
      document.getElementById('vsConfirmMsg').textContent='“'+((pendingDelete&&pendingDelete.village_bn)||'')+'” গ্রামটি মুছে যাবে।';
      document.getElementById('vsConfirmPop').hidden=false;
    });
  });
}
function load(){
  document.getElementById('vsList').innerHTML='<div class="vs-empty">লোড হচ্ছে…</div>';
  api('list',{office_id:officeSel.value}).then(function(j){
    if(j&&j.ok){villages=j.villages||[];render()}
    else document.getElementById('vsList').innerHTML='<div class="vs-empty">লোড করা যায়নি। পেজটি রিফ্রেশ করুন।</div>';
  }).catch(function(){
    document.getElementById('vsList').innerHTML='<div class="vs-empty">লোড করা যায়নি। পেজটি রিফ্রেশ করুন।</div>';
  });
}
function setVal(id,v){document.getElementById(id).value=v||''}
function openForm(v){
  editingId=v?v.id:0;
  document.getElementById('vsFormTitle').textContent=v?'গ্রাম সম্পাদনা করুন':'নতুন গ্রাম যোগ করুন';
  setVal('vsVillageBn',v&&v.village_bn);setVal('vsVillageEn',v&&v.village_en);
  setVal('vsWard',v?bn(v.ward_no):'');setVal('vsPostCode',v?bn(v.post_code):'');
  setVal('vsPostBn',v&&v.post_bn);setVal('vsPostEn',v&&v.post_en);
  document.getElementById('vsFormPop').hidden=false;
  document.getElementById('vsVillageBn').focus();
}
function closeForm(){document.getElementById('vsFormPop').hidden=true;editingId=0}
document.getElementById('vsAdd').addEventListener('click',function(){openForm(null)});
document.getElementById('vsFormClose').addEventListener('click',closeForm);
document.getElementById('vsFormBack').addEventListener('click',closeForm);
officeSel.addEventListener('change',load);
document.getElementById('vsFormSave').addEventListener('click',function(){
  var btn=this;
  var ward=document.getElementById('vsWard').value.replace(/[০-৯]/g,function(d){return String(BN.indexOf(d))});
  btn.disabled=true;btn.classList.add('btn-busy');
  api('save',{
    id:String(editingId),office_id:officeSel.value,ward_no:ward,
    village_bn:document.getElementById('vsVillageBn').value.trim(),
    village_en:document.getElementById('vsVillageEn').value.trim(),
    post_bn:document.getElementById('vsPostBn').value.trim(),
    post_en:document.getElementById('vsPostEn').value.trim(),
    post_code:document.getElementById('vsPostCode').value.trim()
  }).then(function(j){
    btn.disabled=false;btn.classList.remove('btn-busy');
    if(j&&j.ok){closeForm();toast(j.message||'গ্রাম সংরক্ষিত হয়েছে');load()}
    else toast((j&&j.message)||'সংরক্ষণ হয়নি',true);
  }).catch(function(){
    btn.disabled=false;btn.classList.remove('btn-busy');
    toast('সংরক্ষণ হয়নি। আবার চেষ্টা করুন।',true);
  });
});
document.getElementById('vsConfirmBack').addEventListener('click',function(){
  document.getElementById('vsConfirmPop').hidden=true;pendingDelete=null;
});
document.getElementById('vsConfirmGo').addEventListener('click',function(){
  if(!pendingDelete)return;
  var btn=this;btn.disabled=true;btn.classList.add('btn-busy');
  api('delete',{id:String(pendingDelete.id)}).then(function(j){
    btn.disabled=false;btn.classList.remove('btn-busy');
    document.getElementById('vsConfirmPop').hidden=true;
    if(j&&j.ok){toast('গ্রাম মুছে ফেলা হয়েছে');load()}
    else toast((j&&j.message)||'মোছা যায়নি',true);
    pendingDelete=null;
  }).catch(function(){
    btn.disabled=false;btn.classList.remove('btn-busy');
    toast('মোছা যায়নি। আবার চেষ্টা করুন।',true);
  });
});
document.addEventListener('keydown',function(e){
  if(e.key==='Escape'){closeForm();document.getElementById('vsConfirmPop').hidden=true}
});
load();
})();
</script>
</body>
</html>
