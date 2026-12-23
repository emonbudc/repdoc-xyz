<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

require __DIR__ . '/guard.php';
require_once __DIR__ . '/house-ad.php';

function ix_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ix_bn($v): string
{
    return strtr((string)$v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function ix_time_bn(string $v): string
{
    // Stored as "d/m/Y, h:i A" (English digits) — the preview shows
    // the same moment in Bengali digits with a day-part word.
    $dt = DateTime::createFromFormat('d/m/Y, h:i A', trim($v));
    if (!$dt instanceof DateTime) {
        return $v;
    }
    $h = (int)$dt->format('G');
    if ($h >= 5 && $h < 12) {
        $part = 'সকাল';
    } elseif ($h >= 12 && $h < 15) {
        $part = 'দুপুর';
    } elseif ($h >= 15 && $h < 18) {
        $part = 'বিকাল';
    } elseif ($h >= 18 && $h < 20) {
        $part = 'সন্ধ্যা';
    } else {
        $part = 'রাত';
    }
    return ix_bn($dt->format('d/m/Y')) . ', ' . $part . ' ' . ix_bn($dt->format('h:i'));
}

function ix_apps(): array
{
    $rows = bt_apps_list(true);
    foreach ($rows as &$row) {
        $row['key'] = (string)($row['key'] ?? '');
    }
    unset($row);
    return $rows;
}

$apps = ix_apps();
// Per-user scoping: counts and recent list cover only the signed-in
// user's own applications.
$ixMyId = bt_my_user_id();
$apps = array_values(array_filter($apps, function ($row) use ($ixMyId) {
    return (int)($row['user_id'] ?? 0) === $ixMyId;
}));
$total = count($apps);
$birthCount = 0;
$deathCount = 0;
$correctionCount = 0;
foreach ($apps as $appRow) {
    $kind = (string)($appRow['kind'] ?? 'birth');
    if ($kind === 'death') {
        $deathCount++;
    } elseif ($kind === 'correction') {
        $correctionCount++;
    } else {
        $birthCount++;
    }
}
$recent = array_slice($apps, 0, 5);
$kindLabel = function (string $kind): string {
    return $kind === 'death' ? 'মৃত্যু' : ($kind === 'correction' ? 'সংশোধন' : 'জন্ম');
};
$kindClass = function (string $kind): string {
    return $kind === 'death' ? 'death' : ($kind === 'correction' ? 'correction' : 'birth');
};
$appLink = function (array $row): string {
    $key = (string)($row['key'] ?? $row['application'] ?? '');
    return $key !== '' ? 'saved.php?id=' . rawurlencode($key) : 'saved.php';
};

// ── Shell context (presentation only; reads the existing session) ──
// Admins get the admin-flavoured shell, entrepreneurs the UDC one —
// same structure, only the role tag, panel-home link and caption vary.
$ixMe = current_user();
$ixIsAdmin = is_admin();
$ixName = $ixMe
    ? (trim((string)($ixMe['fullname'] ?? '')) !== '' ? (string)$ixMe['fullname'] : (string)($ixMe['email'] ?? ''))
    : '';
$ixPhoto = $ixMe ? repdoc_profile_photo_url((int)($ixMe['id'] ?? 0)) : '';
$ixAvatar = 'https://repdoc.xyz' . ($ixPhoto !== '' ? $ixPhoto : repdoc_url($ixIsAdmin ? 'admin/assets/image/avatar.svg?v=2' : 'src/assets/image/avatar-udc.svg?v=2')); // absolute apex: tools-host /admin/* 301 chain broke the avatar on phones
$ixPanelHome = $ixIsAdmin ? repdoc_url('admin/index.php') : repdoc_url('Entrepreneur/panel/index.php');
$ixProfile = $ixIsAdmin ? repdoc_url('admin/profile.php') : repdoc_url('Entrepreneur/panel/profile.php');
$ixRoleTag = $ixIsAdmin ? 'Admin' : 'UDC Panel';
$ixLogout = repdoc_url('public/logout.php');
$ixSite = repdoc_url('');

// Footer last-updated date (owner rule): latest mtime of this page,
// the shared shell CSS and the shell JS, in Bangla (Dhaka).
$ixUpdatedTs = max(
    (int)@filemtime(__FILE__),
    (int)@filemtime(__DIR__ . '/assets/bdris-redesign.css'),
    (int)@filemtime(__DIR__ . '/assets/bdris-shell.js')
);
if ($ixUpdatedTs <= 0) {
    $ixUpdatedTs = time();
}
$ixUpdatedDt = (new DateTimeImmutable('@' . $ixUpdatedTs))->setTimezone(new DateTimeZone('Asia/Dhaka'));
$ixBnMonths = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
$ixUpdated = strtr(
    $ixUpdatedDt->format('j') . ' ' . $ixBnMonths[(int)$ixUpdatedDt->format('n') - 1] . ' ' . $ixUpdatedDt->format('Y'),
    ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']
);
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0A2540">
<title>Repdoc — জন্ম, মৃত্যু ও সংশোধন আবেদন</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<link rel="stylesheet" href="assets/bdris-redesign.css?v=31">
<script>/* Rail state before paint, so the sidebar never flashes wide. */
try { if (localStorage.getItem('bdris-tools-rail') === '1') document.documentElement.classList.add('bt-rail'); } catch (e) {}</script>
</head>
<body>
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar <?php echo $ixIsAdmin ? 'bt-sidebar-admin' : 'bt-sidebar-udc'; ?>" id="btSidebar" aria-label="<?php echo ix_h($ixRoleTag); ?> panel">
  <?php if ($ixIsAdmin) { ?>
  <div class="bt-brand-row">
    <a class="bt-brand" href="<?php echo ix_h($ixPanelHome); ?>" aria-label="Repdoc <?php echo ix_h($ixRoleTag); ?> — প্যানেল হোম">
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
  <a class="bt-brand-udc" href="<?php echo ix_h($ixPanelHome); ?>" aria-label="Repdoc UDC Panel — প্যানেল হোম">
    <img src="assets/repdoc/logo.png" alt="Repdoc" height="28">
  </a>
  <p class="bt-side-caption">UDC Panel</p>
  <?php } ?>

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link is-active" href="index.php" aria-current="page"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link" href="form.php"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link" href="death.php"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link" href="correction.php"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link" href="saved.php"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    <?php echo bd_sidebar_link(''); ?>
    <a class="bt-link" href="merge.php"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="find/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    <?php if ($ixIsAdmin) { ?><a class="bt-link" href="find-v2/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ V2</span></a><?php } ?>
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="/genaretor/birth/"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="/genaretor/birth-v2/"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="/genaretor/death/"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
    <p class="bt-side-label">টুলস</p>
    <a class="bt-link" href="/tools/nid/"><span class="mi" aria-hidden="true">face</span><span class="bt-link-label">এনআইডি ফেস ভেরিফিকেশন</span></a>
  </nav>

  <div class="bt-side-user">
    <a class="bt-side-profile" href="<?php echo ix_h($ixProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
    <img class="bt-avatar" src="<?php echo ix_h($ixAvatar); ?>" alt="" aria-hidden="true">
    <span class="bt-who"><strong><?php echo ix_h($ixName); ?></strong><span><?php echo ix_h($ixRoleTag); ?></span></span>
    </a>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="<?php echo ix_h($ixSite); ?>" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="<?php echo ix_h($ixLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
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
    <a class="bt-topbar-brand" href="<?php echo ix_h($ixPanelHome); ?>" aria-label="Repdoc <?php echo ix_h($ixRoleTag); ?> — প্যানেল হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="28">
    </a>
    <p class="bt-topbar-title"><?php if (!$ixIsAdmin) { ?>UDC<span class="bt-crumb-sep">/</span><?php } ?><span class="bt-crumb-cur">ড্যাশবোর্ড</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="find/index.php" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান"><span class="mi" aria-hidden="true">search</span></a>
      <a class="bt-topbar-user" href="<?php echo ix_h($ixProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
        <img class="bt-avatar" src="<?php echo ix_h($ixAvatar); ?>" alt="" aria-hidden="true">
        <span class="bt-who"><strong><?php echo ix_h($ixName); ?></strong></span>
      </a>
      <a class="bt-icon-btn" href="<?php echo ix_h($ixLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>

  <main class="bt-main">
    <div class="bt-marquee-wrap"><?php require __DIR__ . '/marquee.php'; ?></div>
    <?php echo bdris_closed_banner_html(); ?>

    <section class="svc-grid" aria-label="সেবা">
      <a class="svc-card feature birth" href="form.php">
        <span class="svc-icon"><span class="mi" aria-hidden="true">child_care</span></span>
        <span class="svc-kicker">নতুন আবেদন</span>
        <h3>জন্ম নিবন্ধন</h3>
        <span class="svc-foot">ফর্ম পূরণ করুন<span class="mi" aria-hidden="true">arrow_forward</span></span>
      </a>
      <a class="svc-card correction" href="correction.php">
        <span class="svc-icon"><span class="mi" aria-hidden="true">edit_note</span></span>
        <span class="svc-kicker">বর্তমান সনদ</span>
        <h3>সংশোধন আবেদন</h3>
        <span class="svc-foot">আবেদন করুন<span class="mi" aria-hidden="true">arrow_forward</span></span>
      </a>
      <a class="svc-card death" href="death.php">
        <span class="svc-icon"><span class="mi" aria-hidden="true">church</span></span>
        <span class="svc-kicker">নতুন আবেদন</span>
        <h3>মৃত্যু নিবন্ধন</h3>
        <span class="svc-foot">ফর্ম পূরণ করুন<span class="mi" aria-hidden="true">arrow_forward</span></span>
      </a>
      <a class="svc-card saved" href="saved.php">
        <span class="svc-icon"><span class="mi" aria-hidden="true">folder_open</span></span>
        <span class="svc-kicker">জমা দেওয়া আবেদন</span>
        <h3>সংরক্ষিত আবেদন</h3>
        <span class="svc-foot">তালিকা দেখুন<span class="mi" aria-hidden="true">arrow_forward</span></span>
      </a>
    </section>

    <?php bt_house_ad('dashboard-cards'); ?>

    <div class="sec-head">
      <h2>সাম্প্রতিক আবেদন</h2>
      <div class="sp"></div>
      <a class="link" href="saved.php">সব দেখুন <span class="mi" aria-hidden="true">arrow_forward</span></a>
    </div>
    <section class="panel-card">
      <?php if ($recent) { ?>
      <div class="table-wrap" id="dashRecentWrap"><table><thead><tr><th>আবেদন নম্বর</th><th>নাম</th><th>ধরন</th><th>জমার সময়</th><th>কার্যালয়</th><th></th></tr></thead><tbody>
      <?php foreach ($recent as $row) { $kind = (string)($row['kind'] ?? 'birth'); $name = trim((string)($row['name_bn'] ?? $row['name_en'] ?? '')); ?>
      <tr data-href="<?php echo ix_h($appLink($row)); ?>"><td data-l="আবেদন নম্বর"><?php echo ix_h((string)($row['application'] ?? '—')); ?></td><td class="name"><span class="nm"><?php echo ix_h($name !== '' ? $name : '—'); ?></span></td><td><span class="badge <?php echo ix_h($kindClass($kind)); ?>"><?php echo ix_h($kindLabel($kind)); ?></span></td><td data-l="জমার সময়"><?php echo ix_h(ix_time_bn((string)($row['submitted_at'] ?? '')) ?: '—'); ?></td><td data-l="কার্যালয়"><?php echo ix_h((string)($row['office'] ?? '—')); ?></td><td><a class="row-link" href="<?php echo ix_h($appLink($row)); ?>">বিস্তারিত</a></td></tr>
      <?php } ?>
      </tbody></table></div>
      <?php } else { ?>
      <div class="sv-empty-state">
        <span class="sv-es-ic"><span class="mi" aria-hidden="true">folder_open</span></span>
        <span class="sv-es-title">কোনো সাম্প্রতিক আবেদন নেই</span>
        <span class="sv-es-sub">এখনো কোনো আবেদন জমা পড়েনি। নতুন আবেদন শুরু করুন।</span>
        <span class="sv-es-actions"><a class="bd-btn bd-btn-main" href="form.php"><span class="mi" aria-hidden="true">add</span>নতুন জন্ম আবেদন</a></span>
      </div>
      <?php } ?>
    </section>

    <?php bt_house_ad('dashboard-recent'); ?>
  </main>
  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS টুলস</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="../../index.php">হোম</a><a href="index.php">BDRIS টুলস</a><a href="saved.php">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: <?php echo ix_h($ixUpdated); ?></span></div></div></footer>
</div>
</div>

<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a class="is-active" href="index.php" aria-current="page"><span class="mi" aria-hidden="true">grid_view</span>ড্যাশবোর্ড</a>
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

  /* Sidebar menu filter (same behaviour as the panel layouts). */
  /* Mobile line-rows: whole recent row taps through to detail. */
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (!window.matchMedia || !window.matchMedia('(max-width: 720px)').matches) return;
    var row = e.target && e.target.closest ? e.target.closest('#dashRecentWrap tr[data-href]') : null;
    if (!row || (e.target.closest && e.target.closest('a, button'))) return;
    location.href = row.getAttribute('data-href');
  });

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
    document.addEventListener('keydown', function (e) {
      if (e.key === '/' && !/^(input|textarea|select)$/i.test((e.target && e.target.tagName) || '')) {
        e.preventDefault();
        search.focus();
      }
    });
  }
})();
</script>
<script src="assets/bdris-shell.js?v=2"></script>
</body>
</html>
