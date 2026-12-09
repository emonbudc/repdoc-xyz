<?php
declare(strict_types=1);

/**
 * BDRIS tools — admin: merge split record parts into all_records.json.
 *
 * The search data is committed as sub-10 MB parts because the host
 * rejects larger uploads. Run this once after deploy; the generated file
 * stays under find/data/ and is denied by .htaccess.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_admin();
repdoc_security_headers();
require_once __DIR__ . '/house-ad.php';

ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

$dataDir  = __DIR__ . '/find/data';
$partsDir = $dataDir . '/parts';
$outFile  = $dataDir . '/all_records.json';
$error    = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify_request()) {
        http_response_code(403);
        $error = 'নিরাপত্তা টোকেন মেলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        $files = glob($partsDir . '/all_records_part_*.json') ?: [];
        sort($files, SORT_STRING);

        if (!$files) {
            $error = 'কোনো রেকর্ড পার্ট পাওয়া যায়নি।';
        } else {
            $records = [];
            foreach ($files as $file) {
                $raw = @file_get_contents($file);
                if ($raw === false) {
                    $error = 'পড়া যায়নি: ' . basename($file);
                    break;
                }
                $chunk = json_decode($raw, true);
                unset($raw);
                if (!is_array($chunk)) {
                    $error = 'অবৈধ JSON: ' . basename($file);
                    break;
                }
                foreach ($chunk as $row) {
                    $records[] = $row;
                }
                unset($chunk);
            }

            if ($error === '') {
                $json = json_encode($records, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($json === false) {
                    $error = 'JSON তৈরি করা যায়নি।';
                } else {
                    $tmp = $outFile . '.tmp.' . bin2hex(random_bytes(4));
                    if (@file_put_contents($tmp, $json) === false) {
                        $error = 'ফাইল লেখা যায়নি — find/data/ লিখনযোগ্য কিনা দেখুন।';
                    } elseif (!@rename($tmp, $outFile)) {
                        $error = 'ফাইল প্রতিস্থাপন করা যায়নি।';
                    } else {
                        flash_set('ok', count($records) . 'টি রেকর্ড মার্জ হয়েছে — সার্চ এখন প্রস্তুত।');
                        redirect('merge.php');
                    }
                    if (is_file($tmp)) {
                        @unlink($tmp);
                    }
                }
            }
        }
    }
}

$flash = flash_get();
$parts = glob($partsDir . '/all_records_part_*.json') ?: [];
sort($parts, SORT_STRING);
$partsBytes = 0;
foreach ($parts as $file) {
    $partsBytes += (int) @filesize($file);
}
$outSize = is_file($outFile) ? (int) @filesize($outFile) : 0;
$outTime = is_file($outFile) ? (int) @filemtime($outFile) : 0;
?>
<?php
// ── Shell context (presentation only; the page is admin-only) ──
$mgMe = function_exists('current_user') ? current_user() : null;
$mgName = $mgMe
    ? (trim((string)($mgMe['fullname'] ?? '')) !== '' ? (string)$mgMe['fullname'] : (string)($mgMe['email'] ?? ''))
    : '';
$mgPhoto = ($mgMe && function_exists('repdoc_profile_photo_url')) ? repdoc_profile_photo_url((int)($mgMe['id'] ?? 0)) : '';
$mgAvatar = $mgPhoto !== '' ? $mgPhoto : repdoc_url('src/assets/image/avatar-udc.svg?v=1');
$mgPanelHome = repdoc_url('admin/index.php');
$mgLogout = repdoc_url('public/logout.php');
$mgSite = repdoc_url('');
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#0A2540">
<title>BDRIS Tools — রেকর্ড মার্জ</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<link rel="stylesheet" href="assets/bdris-redesign.css?v=15">
<script>/* Rail state before paint, so the sidebar never flashes wide. */
try { if (localStorage.getItem('bdris-tools-rail') === '1') document.documentElement.classList.add('bt-rail'); } catch (e) {}</script>
</head>
<body class="bt-saved bt-merge">
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar bt-sidebar-admin" id="btSidebar" aria-label="Admin panel">
  <div class="bt-brand-row">
    <a class="bt-brand" href="<?= e($mgPanelHome) ?>" aria-label="Repdoc Admin — প্যানেল হোম">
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

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link" href="index.php"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link" href="form.php"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link" href="death.php"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link" href="correction.php"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link" href="saved.php"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    <a class="bt-link is-active" href="merge.php" aria-current="page"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="find/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="/genaretor/birth/"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="/genaretor/birth-v2/"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="/genaretor/death/"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
  </nav>

  <div class="bt-side-user">
    <img class="bt-avatar" src="<?= e($mgAvatar) ?>" alt="" aria-hidden="true">
    <span class="bt-who"><strong><?= e($mgName) ?></strong><span>Admin</span></span>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="<?= e($mgSite) ?>" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="<?= e($mgLogout) ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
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
    <a class="bt-topbar-brand" href="<?= e($mgPanelHome) ?>" aria-label="Repdoc Admin — প্যানেল হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="30">
    </a>
    <p class="bt-topbar-title"><span class="bt-crumb-cur">রেকর্ড মার্জ</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="find/index.php" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান"><span class="mi" aria-hidden="true">search</span></a>
      <span class="bt-topbar-user"<?= $mgMe ? ' title="' . e((string)($mgMe['email'] ?? '')) . '"' : '' ?>>
        <img class="bt-avatar" src="<?= e($mgAvatar) ?>" alt="" aria-hidden="true">
        <span class="bt-who"><strong><?= e($mgName) ?></strong></span>
      </span>
      <a class="bt-icon-btn" href="<?= e($mgLogout) ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>

<main class="bt-main" id="mgApp">
<div class="bt-marquee-wrap"><?php require __DIR__ . '/marquee.php'; ?></div>

<div class="sv-stats">
<div class="sv-stat"><div class="sv-ic blue"><span class="mi" aria-hidden="true">description</span></div><div style="min-width:0"><div class="sv-sl">পার্ট সংখ্যা</div><div class="sv-sv"><?= count($parts) ?></div></div></div>
<div class="sv-stat"><div class="sv-ic cyan"><span class="mi" aria-hidden="true">storage</span></div><div style="min-width:0"><div class="sv-sl">পার্টের মোট আকার</div><div class="sv-sv"><?= number_format($partsBytes / 1048576, 1) ?> MB</div></div></div>
<div class="sv-stat"><div class="sv-ic green"><span class="mi" aria-hidden="true">folder_zip</span></div><div style="min-width:0"><div class="sv-sl">মার্জ করা ফাইল</div><div class="sv-sv"><?= $outSize > 0 ? number_format($outSize / 1048576, 1) . ' MB' : 'এখনো তৈরি হয়নি' ?></div></div></div>
<div class="sv-stat"><div class="sv-ic amber"><span class="mi" aria-hidden="true">schedule</span></div><div style="min-width:0"><div class="sv-sl">সর্বশেষ মার্জ</div><div class="sv-sv"><?= $outTime > 0 ? e(date('Y-m-d H:i:s', $outTime)) : '—' ?></div></div></div>
</div>

<div class="panel-card">
<div class="table-wrap">
<table>
<thead><tr><th>পার্ট</th><th style="text-align:right">আকার</th></tr></thead>
<tbody>
<?php foreach ($parts as $file): ?>
<tr>
<td><?= e(basename($file)) ?></td>
<td style="text-align:right;white-space:nowrap"><?= number_format(((int) @filesize($file)) / 1048576, 1) ?> MB</td>
</tr>
<?php endforeach; ?>
<?php if (!$parts): ?>
<tr><td colspan="2"><div class="empty">কোনো পার্ট পাওয়া যায়নি</div></td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>

<div class="mg-actions">
<form method="post">
<?= csrf_field() ?>
<button type="submit" class="bd-btn bd-btn-main"><span class="mi" aria-hidden="true">merge_type</span>মার্জ করুন</button>
</form>
<a class="bd-btn bd-btn-ghost" href="find/index.php"><span class="mi" aria-hidden="true">search</span>সার্চে যান</a>
</div>

<?php if ($flash && ($flash['type'] ?? '') === 'ok'): ?>
<div class="mg-msg ok" role="status"><span class="mi" aria-hidden="true">check_circle</span><?= e((string) $flash['message']) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
<div class="mg-msg err" role="alert"><span class="mi" aria-hidden="true">error</span><?= e($error) ?></div>
<?php endif; ?>

<?php bt_house_ad('merge'); ?>
</main>

  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS টুলস</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="../../index.php">হোম</a><a href="index.php">BDRIS টুলস</a><a href="saved.php">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div></div></footer>
</div>
</div>

<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a href="index.php"><span class="mi" aria-hidden="true">grid_view</span>ড্যাশবোর্ড</a>
  <a href="form.php"><span class="mi" aria-hidden="true">child_care</span>জন্ম</a>
  <a href="correction.php"><span class="mi" aria-hidden="true">edit_note</span>সংশোধন</a>
  <a href="death.php"><span class="mi" aria-hidden="true">church</span>মৃত্যু</a>
  <a href="saved.php"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত</a>
</nav>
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
</body>
</html>
