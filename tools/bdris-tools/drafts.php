<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

/**
 * BDRIS Tools — dedicated server-drafts page + Ajax endpoint
 * (owner decision 2026-12-12).
 *
 * This page is the ONLY place a server draft can be deleted from
 * (the forms' list popup opens/switches only, and the form's
 * "ব্রাউজার খসড়া মুছুন" clears just the local copy). The single
 * exception is a successful submit removing its own draft.
 * Birth + correction combined: unlimited drafts per user, 3-day
 * expiry from creation — enforced in src/bdris_drafts.php.
 */

require __DIR__ . '/guard.php';

function dr_h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dr_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$drUid = bt_my_user_id();
$drAction = (string) ($_GET['action'] ?? '');

// Pending Muse file thumbnail (own file only, login guard above).
if ($drAction === 'claude_thumb') {
    $row = function_exists('md_file_row') ? md_file_row($drUid, (int) ($_GET['id'] ?? 0)) : null;
    $path = is_array($row) ? (string) ($row['file_path'] ?? '') : '';
    if ($row === null || $path === '' || !is_file($path)
        || !in_array((string) ($row['status'] ?? ''), ['pending', 'confirmed', 'attached'], true)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'ছবি পাওয়া যায়নি';
        exit;
    }
    header('Content-Type: ' . ((string) ($row['mime'] ?? '') !== '' ? (string) $row['mime'] : 'image/jpeg'));
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

if ($drAction === 'csrf') {
    // Fresh-token fetch for the silent CSRF retry (generator
    // pattern): login guard above already ran; returning the
    // session's own current token, no rotation.
    dr_json(['ok' => true, 'csrf_token' => csrf_token()]);
}

if ($drAction !== '') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify_request()) {
        dr_json(['ok' => false, 'code' => 'csrf', 'message' => 'নিরাপত্তা টোকেন মেলেনি — আবার চেষ্টা করুন।'], 403);
    }
    if ($drAction === 'list') {
        $kind = (string) ($_POST['kind'] ?? '');
        dr_json([
            'ok' => true,
            'drafts' => bd_list($drUid, $kind),
            'count' => bd_count($drUid),
            'limit' => BD_DRAFT_LIMIT,
        ]);
    }
    if ($drAction === 'get') {
        $draft = bd_get($drUid, (int) ($_POST['id'] ?? 0));
        if ($draft === null) {
            dr_json(['ok' => false, 'code' => 'not_found', 'message' => 'খসড়াটি পাওয়া যায়নি।'], 404);
        }
        dr_json(['ok' => true, 'draft' => $draft, 'count' => bd_count($drUid), 'limit' => BD_DRAFT_LIMIT]);
    }
    if ($drAction === 'save') {
        $fields = json_decode((string) ($_POST['fields'] ?? ''), true);
        $res = bd_save(
            $drUid,
            (string) ($_POST['kind'] ?? ''),
            (int) ($_POST['id'] ?? 0),
            is_array($fields) ? $fields : null,
            (string) ($_POST['office'] ?? ''),
            (int) ($_POST['base_ts'] ?? 0)
        );
        $res['limit'] = BD_DRAFT_LIMIT;
        dr_json($res, $res['ok'] ? 200 : 409);
    }
    if ($drAction === 'delete') {
        $ok = bd_delete($drUid, (int) ($_POST['id'] ?? 0));
        dr_json([
            'ok' => $ok,
            'code' => $ok ? 'deleted' : 'not_found',
            'message' => $ok ? 'খসড়া মুছে ফেলা হয়েছে' : 'খসড়াটি পাওয়া যায়নি।',
            'count' => bd_count($drUid),
            'limit' => BD_DRAFT_LIMIT,
        ], $ok ? 200 : 404);
    }
    if ($drAction === 'claude_create') {
        // New empty draft + one-draft Muse link (15 minutes).
        $drKind = (string) ($_POST['kind'] ?? 'birth') === 'correction' ? 'correction' : 'birth';
        $res = function_exists('md_create_link') ? md_create_link($drUid, $drKind, (int) ($_POST['draft_id'] ?? 0)) : ['ok' => false, 'code' => 'unavailable'];
        if (empty($res['ok'])) {
            $msg = match ((string) ($res['code'] ?? '')) {
                'disabled' => 'এই সুবিধাটি এখন বন্ধ আছে।',
                default => 'লিংক তৈরি করা যায়নি — আবার চেষ্টা করুন।',
            };
            dr_json(['ok' => false, 'code' => (string) ($res['code'] ?? 'unavailable'), 'message' => $msg,
                'count' => $res['count'] ?? bd_count($drUid), 'limit' => BD_DRAFT_LIMIT], 409);
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
            || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'tools.repdoc.xyz');
        $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/tools/bdris-tools/drafts.php'))), '/');
        $url = ($https ? 'https' : 'http') . '://' . $host . $dir . '/claude-relay.php?t=' . $res['raw'];
        dr_json([
            'ok' => true, 'draft_id' => (int) $res['draft_id'], 'url' => $url,
            'qr_svg' => function_exists('pr_qr_svg') ? pr_qr_svg($url) : '',
            'expires_at' => (string) $res['expires_at'], 'ttl' => MD_LINK_TTL, 'kind' => (string) ($res['kind'] ?? $drKind),
            'count' => (int) $res['count'], 'limit' => BD_DRAFT_LIMIT,
        ]);
    }
    if ($drAction === 'claude_status') {
        $status = function_exists('md_status_for_draft')
            ? md_status_for_draft($drUid, (int) ($_POST['draft_id'] ?? 0))
            : ['ok' => false];
        $status['count'] = bd_count($drUid);
        $status['limit'] = BD_DRAFT_LIMIT;
        dr_json($status);
    }
    if ($drAction === 'claude_cancel') {
        $ok = function_exists('md_cancel_link') && md_cancel_link($drUid, (int) ($_POST['draft_id'] ?? 0));
        dr_json(['ok' => $ok, 'message' => $ok ? 'লিংক বাতিল করা হয়েছে' : 'বাতিল করার মতো লিংক পাওয়া যায়নি',
            'count' => bd_count($drUid), 'limit' => BD_DRAFT_LIMIT], $ok ? 200 : 404);
    }
    if ($drAction === 'claude_reject') {
        $ok = function_exists('md_reject_file') && md_reject_file($drUid, (int) ($_POST['file_id'] ?? 0));
        dr_json(['ok' => $ok, 'message' => $ok ? 'ছবিটি বাদ দেওয়া হয়েছে' : 'ছবিটি পাওয়া যায়নি'], $ok ? 200 : 404);
    }
    dr_json(['ok' => false, 'code' => 'unknown', 'message' => 'অজানা অনুরোধ।'], 400);
}

// ── Shell context (same role-aware shell as index.php) ──────────
$drMe = current_user();
$drIsAdmin = is_admin();
$drName = $drMe
    ? (trim((string) ($drMe['fullname'] ?? '')) !== '' ? (string) $drMe['fullname'] : (string) ($drMe['email'] ?? ''))
    : '';
$drPhoto = $drMe ? repdoc_profile_photo_url((int) ($drMe['id'] ?? 0)) : '';
$drAvatar = 'https://repdoc.xyz' . ($drPhoto !== '' ? $drPhoto : repdoc_url($drIsAdmin ? 'admin/assets/image/avatar.svg?v=2' : 'src/assets/image/avatar-udc.svg?v=2'));
$drPanelHome = $drIsAdmin ? repdoc_url('admin/index.php') : repdoc_url('Entrepreneur/panel/index.php');
$drProfile = $drIsAdmin ? repdoc_url('admin/profile.php') : repdoc_url('Entrepreneur/panel/profile.php');
$drRoleTag = $drIsAdmin ? 'Admin' : 'UDC Panel';
$drLogout = repdoc_url('public/logout.php');
$drSite = repdoc_url('');
$drCount = bd_count($drUid);

$drUpdatedTs = max(
    (int) @filemtime(__FILE__),
    (int) @filemtime(__DIR__ . '/assets/bdris-redesign.css'),
    (int) @filemtime(__DIR__ . '/assets/bdris-shell.js')
);
if ($drUpdatedTs <= 0) {
    $drUpdatedTs = time();
}
$drUpdatedDt = (new DateTimeImmutable('@' . $drUpdatedTs))->setTimezone(new DateTimeZone('Asia/Dhaka'));
$drBnMonths = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
$drUpdated = bd_bn($drUpdatedDt->format('j') . ' ' . $drBnMonths[(int) $drUpdatedDt->format('n') - 1] . ' ' . $drUpdatedDt->format('Y'));
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0A2540">
<title>খসড়া — BDRIS Tools</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<link rel="stylesheet" href="assets/bdris-redesign.css?v=33">
<script>/* Rail state before paint, so the sidebar never flashes wide. */
try { if (localStorage.getItem('bdris-tools-rail') === '1') document.documentElement.classList.add('bt-rail'); } catch (e) {}</script>
</head>
<body class="bt-form">
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar <?php echo $drIsAdmin ? 'bt-sidebar-admin' : 'bt-sidebar-udc'; ?>" id="btSidebar" aria-label="<?php echo dr_h($drRoleTag); ?> panel">
  <?php if ($drIsAdmin) { ?>
  <div class="bt-brand-row">
    <a class="bt-brand" href="<?php echo dr_h($drPanelHome); ?>" aria-label="Repdoc <?php echo dr_h($drRoleTag); ?> — প্যানেল হোম">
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
  <a class="bt-brand-udc" href="<?php echo dr_h($drPanelHome); ?>" aria-label="Repdoc UDC Panel — প্যানেল হোম">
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
    <?php echo bd_sidebar_link('', true); ?>
    <a class="bt-link" href="merge.php"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="find/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    <?php if ($drIsAdmin) { ?><a class="bt-link" href="find-v2/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ V2</span></a><?php } ?>
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="/genaretor/birth/"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="/genaretor/birth-v2/"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="/genaretor/death/"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
    <p class="bt-side-label">টুলস</p>
    <a class="bt-link" href="/tools/nid/"><span class="mi" aria-hidden="true">face</span><span class="bt-link-label">এনআইডি ফেস ভেরিফিকেশন</span></a>
  </nav>

  <div class="bt-side-user">
    <a class="bt-side-profile" href="<?php echo dr_h($drProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
    <img class="bt-avatar" src="<?php echo dr_h($drAvatar); ?>" alt="" aria-hidden="true">
    <span class="bt-who"><strong><?php echo dr_h($drName); ?></strong><span><?php echo dr_h($drRoleTag); ?></span></span>
    </a>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="<?php echo dr_h($drSite); ?>" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="<?php echo dr_h($drLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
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
    <a class="bt-topbar-brand" href="<?php echo dr_h($drPanelHome); ?>" aria-label="Repdoc <?php echo dr_h($drRoleTag); ?> — প্যানেল হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="30">
    </a>
    <p class="bt-topbar-title"><?php echo $drIsAdmin ? '' : 'UDC<span class="bt-crumb-sep">/</span>'; ?><span class="bt-crumb-cur">খসড়া</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="find/index.php" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান"><span class="mi" aria-hidden="true">search</span></a>
      <a class="bt-topbar-user" href="<?php echo dr_h($drProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
        <img class="bt-avatar" src="<?php echo dr_h($drAvatar); ?>" alt="" aria-hidden="true">
        <span class="bt-who"><strong><?php echo dr_h($drName); ?></strong></span>
      </a>
      <a class="bt-icon-btn" href="<?php echo dr_h($drLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>

  <main class="bt-main">
    <div class="bt-marquee-wrap"><?php require __DIR__ . '/marquee.php'; ?></div>

    <section class="card">
      <div class="card-head">
        <span class="card-ic"><span class="mi" aria-hidden="true">drafts</span></span>
        <h2>খসড়া <span class="bd-draft-count" data-bd-count-label>(<?php echo bd_bn($drCount); ?>)</span></h2>
        <span class="card-sub">জন্ম, সংশোধন ও এনআইডি মিলিয়ে আনলিমিটেড খসড়া · মেয়াদ তৈরির পর ৩ দিন</span>
      </div>
      <div class="card-body">
        <div class="claude-banner hidden" id="drClaudeBanner" role="status" aria-live="polite"><span class="mi" aria-hidden="true">auto_awesome</span><span id="drClaudeBannerText">Muse থেকে তথ্য এসেছে</span><a class="btn btn-main btn-sm claude-banner-open" id="drClaudeOpen" href="form.php"><span class="mi" aria-hidden="true">folder_open</span>খসড়া খুলুন</a><button type="button" class="x" id="drClaudeBannerX" aria-label="বারটি বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button></div>
        <div class="bd-drafts-page-tools">
          <label class="bd-draft-search"><span class="mi" aria-hidden="true">search</span><input type="search" id="drSearch" placeholder="নাম দিয়ে খুঁজুন" autocomplete="off" aria-label="খসড়া খুঁজুন"></label>
          <div class="bd-drafts-filters" role="group" aria-label="খসড়ার ধরন">
            <button type="button" class="bd-drafts-filter is-active" data-dr-filter="">সব</button>
            <button type="button" class="bd-drafts-filter" data-dr-filter="birth">জন্ম</button>
            <button type="button" class="bd-drafts-filter" data-dr-filter="correction">সংশোধন</button>
            <button type="button" class="bd-drafts-filter" data-dr-filter="nid">এনআইডি</button>
          </div>
          <?php if (function_exists('md_enabled') && md_enabled()): ?>
          <button type="button" class="btn btn-ghost" id="claudeSendBtn"><span class="mi" aria-hidden="true">auto_awesome</span><span>Muse-কে পাঠান (জন্ম)</span></button>
          <button type="button" class="btn btn-ghost" id="claudeSendCorrBtn"><span class="mi" aria-hidden="true">auto_awesome</span><span>Muse-কে পাঠান (সংশোধন)</span></button>
          <?php endif; ?>
        </div>
        <div class="bd-draft-limit-note" id="drLimitNote" hidden></div>
        <div class="bd-drafts-grid" id="drList" aria-live="polite">
          <div class="bd-draft-loading"><span class="bd-spinner" aria-hidden="true"></span>খসড়া লোড হচ্ছে…</div>
        </div>
      </div>
    </section>
  </main>
  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS টুলস</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="../../index.php">হোম</a><a href="index.php">BDRIS টুলস</a><a href="saved.php">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: <?php echo dr_h($drUpdated); ?></span></div></div></footer>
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
<?php if (function_exists('md_modal_html')) { echo md_modal_html(); } ?>
<div class="bd-modal-overlay" id="drConfirmPop" hidden>
  <div class="bd-modal" role="alertdialog" aria-modal="true" aria-labelledby="drConfirmTitle">
    <span class="err-pop-icon" aria-hidden="true"><span class="mi">delete</span></span>
    <h3 class="bd-modal-title" id="drConfirmTitle">খসড়া মুছবেন?</h3>
    <p class="bd-modal-msg" id="drConfirmMsg"></p>
    <div class="bd-modal-actions">
      <button type="button" class="btn btn-ghost" id="drConfirmBack">ফিরে যান</button>
      <button type="button" class="btn btn-main" id="drConfirmGo"><span class="mi" aria-hidden="true">delete</span>খসড়া মুছুন</button>
    </div>
  </div>
</div>
<div class="bd-modal-overlay" id="drErrPop" hidden>
  <div class="bd-modal" role="alertdialog" aria-modal="true" aria-labelledby="drErrTitle">
    <span class="err-pop-icon" aria-hidden="true"><span class="mi">error</span></span>
    <h3 class="bd-modal-title" id="drErrTitle">লিংক তৈরি করা যায়নি</h3>
    <p class="bd-modal-msg" id="drErrMsg"></p>
    <div class="bd-modal-actions">
      <button type="button" class="btn btn-ghost" id="drErrBack">বাতিল</button>
      <button type="button" class="btn btn-main" id="drErrGo"><span class="mi" aria-hidden="true">refresh</span>আবার চেষ্টা করুন</button>
    </div>
  </div>
</div>
<style>
.err-pop-icon{display:grid;place-items:center;width:52px;height:52px;border-radius:50%;background:#fdecec;color:#dc2626;margin:0 auto 12px}
.err-pop-icon .mi{font-size:28px}
.bd-modal-msg{margin:8px 0 16px;font-size:14px;font-weight:600;line-height:1.55;color:#3d4659}
.bd-modal-actions{display:flex;gap:8px;justify-content:center;flex-wrap:wrap}
</style>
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
<script src="assets/bd-csrf.js?v=1"></script>
<script src="assets/claude-draft.js?v=7"></script>
<script>
(function(){
'use strict';
var CSRF=<?php echo json_encode(csrf_token(), JSON_UNESCAPED_UNICODE); ?>;
var BN='০১২৩৪৫৬৭৮৯';
function bn(v){return String(v).replace(/\d/g,function(d){return BN.charAt(Number(d))})}
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function stamp(ts){if(!ts)return '—';try{return new Date(ts*1000).toLocaleString('bn-BD',{dateStyle:'short',timeStyle:'short'})}catch(e){return new Date(ts*1000).toLocaleString()}}
function leftLabel(h){h=Math.max(0,parseInt(h,10)||0);var d=Math.floor(h/24),r=h%24;if(d&&r)return bn(d)+' দিন '+bn(r)+' ঘণ্টা';if(d)return bn(d)+' দিন';return bn(r)+' ঘণ্টা'}
var toastEl=document.getElementById('toast'),toastTimer=0;
function toast(msg,isErr){
  if(!toastEl)return;
  toastEl.textContent=msg;
  toastEl.classList.toggle('is-error',!!isErr);
  toastEl.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer=setTimeout(function(){toastEl.classList.remove('show')},3600);
}
var drafts=[],count=0,limit=<?php echo (int) BD_DRAFT_LIMIT; ?>,filter='',pendingDelete=null,receivedId=0;
if(window.BdCsrf)BdCsrf.init(CSRF);
function api(action,data){
  /* Shared token store: adopts every fresh token, retries a
     CSRF failure once silently (see assets/bd-csrf.js). */
  if(window.BdCsrf)return BdCsrf.post(action,data);
  var fd=new FormData();fd.set('csrf_token',CSRF);
  Object.keys(data||{}).forEach(function(k){fd.set(k,data[k])});
  return fetch('drafts.php?action='+encodeURIComponent(action),{method:'POST',headers:{'Accept':'application/json'},body:fd})
    .then(function(r){return r.json().catch(function(){throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি')})});
}
function paintCount(){
  var label=bn(count);
  document.querySelectorAll('[data-bd-count]').forEach(function(el){el.textContent=label});
  document.querySelectorAll('[data-bd-count-label]').forEach(function(el){el.textContent='('+label+')'});
  var note=document.getElementById('drLimitNote');
  note.hidden=true;
}
function cardHtml(d){
  var kindLabel=d.kind==='correction'?'সংশোধন':(d.kind==='nid'?'এনআইডি':'জন্ম');
  var openHref=(d.kind==='nid'?'/genaretor/nid/':(d.kind==='correction'?'correction.php':'form.php'))+'?draft='+d.id;
  var meta=[];
  if(d.dob)meta.push('জন্ম তারিখ: '+esc(d.dob));
  if(d.office)meta.push(esc(d.office));
  meta.push('শেষ সেভ: '+esc(stamp(d.updated_ts)));
  meta.push('<span class="bd-draft-days'+(d.warn?' is-warn':'')+'">মেয়াদ বাকি '+leftLabel(d.hours_left)+'</span>');
  return '<div class="bd-draft-card" data-dr-card="'+d.id+'"><div class="bd-draft-main"><div class="bd-draft-name">'
    +'<span class="bd-draft-kind is-'+esc(d.kind)+'">'+kindLabel+'</span>'+esc(d.title||'নামহীন খসড়া')
    +'</div><div class="bd-draft-meta">'+meta.join(' · ')+'</div></div>'
    +'<div class="bd-draft-actions">'
    +'<a class="btn btn-main btn-sm" href="'+openHref+'"><span class="mi" aria-hidden="true">folder_open</span>খুলুন</a>'
    +(d.kind==='nid'?'':'<button type="button" class="btn btn-ghost btn-sm" data-dr-claude="'+d.id+'" data-dr-kind="'+esc(d.kind)+'"><span class="mi" aria-hidden="true">auto_awesome</span>Muse-কে পাঠান</button>')
    +'<button type="button" class="btn btn-ghost btn-sm" data-dr-delete="'+d.id+'"><span class="mi" aria-hidden="true">delete</span>মুছুন</button>'
    +'</div></div>';
}
function render(){
  var box=document.getElementById('drList');
  var q=(document.getElementById('drSearch').value||'').trim().toLowerCase();
  var rows=drafts.filter(function(d){
    return (!filter||d.kind===filter)&&(!q||(d.title||'').toLowerCase().indexOf(q)!==-1);
  });
  if(!rows.length){
    box.innerHTML='<div class="bd-draft-empty">'+(drafts.length?'খোঁজার সঙ্গে মিলে এমন খসড়া নেই।':'এখনো কোনো খসড়া নেই। জন্ম বা সংশোধন ফর্মে লিখলেই খসড়া অটো-সেভ হবে, এনআইডি পেজে “খসড়া সংরক্ষণ” চাপুন।')+'</div>';
    return;
  }
  box.innerHTML=rows.map(cardHtml).join('');
  if(receivedId){
    var hit=box.querySelector('[data-dr-card="'+receivedId+'"]');
    if(hit)hit.classList.add('is-claude-received');
  }
  box.querySelectorAll('[data-dr-claude]').forEach(function(b){
    b.addEventListener('click',function(){
      if(window.ClaudeDraft)ClaudeDraft.createFor(b,{kind:b.getAttribute('data-dr-kind')||'birth',draftId:Number(b.getAttribute('data-dr-claude'))||0});
    });
  });
  box.querySelectorAll('[data-dr-delete]').forEach(function(b){
    b.addEventListener('click',function(){
      var id=Number(b.getAttribute('data-dr-delete'));
      pendingDelete=drafts.filter(function(d){return d.id===id})[0]||null;
      document.getElementById('drConfirmMsg').textContent='“'+((pendingDelete&&pendingDelete.title)||'নামহীন খসড়া')+'” খসড়াটি সার্ভার থেকে মুছে যাবে। এটি ফেরত আনা যাবে না।';
      document.getElementById('drConfirmPop').hidden=false;
    });
  });
}
function load(){
  api('list',{}).then(function(j){
    if(j&&j.ok){drafts=j.drafts||[];count=j.count;limit=j.limit||0;paintCount();render()}
    else{document.getElementById('drList').innerHTML='<div class="bd-draft-empty">খসড়া লোড করা যায়নি। পেজটি রিফ্রেশ করুন।</div>'}
  }).catch(function(){
    document.getElementById('drList').innerHTML='<div class="bd-draft-empty">খসড়া লোড করা যায়নি। পেজটি রিফ্রেশ করুন।</div>';
  });
}
document.getElementById('drSearch').addEventListener('input',render);
document.querySelectorAll('[data-dr-filter]').forEach(function(b){
  b.addEventListener('click',function(){
    filter=b.getAttribute('data-dr-filter')||'';
    document.querySelectorAll('[data-dr-filter]').forEach(function(x){x.classList.toggle('is-active',x===b)});
    render();
  });
});
document.getElementById('drConfirmBack').addEventListener('click',function(){
  document.getElementById('drConfirmPop').hidden=true;pendingDelete=null;
});
document.getElementById('drConfirmGo').addEventListener('click',function(){
  if(!pendingDelete)return;
  var btn=this;btn.disabled=true;btn.classList.add('btn-busy');
  api('delete',{id:String(pendingDelete.id)}).then(function(j){
    btn.disabled=false;btn.classList.remove('btn-busy');
    document.getElementById('drConfirmPop').hidden=true;
    if(j&&j.ok){
      drafts=drafts.filter(function(d){return d.id!==pendingDelete.id});
      count=j.count;paintCount();render();toast('খসড়া মুছে ফেলা হয়েছে');
    }else toast((j&&j.message)||'খসড়া মোছা যায়নি',true);
    pendingDelete=null;
  }).catch(function(){
    btn.disabled=false;btn.classList.remove('btn-busy');
    toast('খসড়া মোছা যায়নি। আবার চেষ্টা করুন।',true);
  });
});
load();
/* Group B-1: data arriving while on the drafts page shows a
   banner with the draft name + one-tap open (not just a toast),
   and highlights the card. Polling continues with the modal
   closed, so this fires either way. */
function showReceivedBanner(j){
  receivedId=Number(j&&j.draft_id)||receivedId;
  var banner=document.getElementById('drClaudeBanner');
  var text=document.getElementById('drClaudeBannerText');
  var open=document.getElementById('drClaudeOpen');
  if(!banner||!receivedId)return;
  var name=(j&&j.draft_title)||'';
  var pending=Number(j&&j.pending_files||0);
  text.textContent='Muse থেকে তথ্য এসেছে'+(name?' — '+name:'')
    +(pending>0?' ('+bn(pending)+'টি ছবি নিশ্চিতের অপেক্ষায়)':'');
  open.href=((j&&j.draft_kind)==='correction'?'correction.php':'form.php')+'?draft='+receivedId;
  banner.classList.remove('hidden');
  render();
}
document.getElementById('drClaudeBannerX').addEventListener('click',function(){
  document.getElementById('drClaudeBanner').classList.add('hidden');
});
var drErrRetry=null;
document.getElementById('drErrBack').addEventListener('click',function(){
  document.getElementById('drErrPop').hidden=true;drErrRetry=null;
});
document.getElementById('drErrGo').addEventListener('click',function(){
  document.getElementById('drErrPop').hidden=true;
  var fn=drErrRetry;drErrRetry=null;if(fn)fn();
});
if(window.ClaudeDraft){
  ClaudeDraft.init({
    csrf:CSRF, buttonId:'claudeSendBtn', toast:toast,
    onError:function(msg,retry){
      document.getElementById('drErrMsg').textContent=msg;
      drErrRetry=retry;
      document.getElementById('drErrPop').hidden=false;
      document.getElementById('drErrGo').focus();
    },
    onCreated:function(){ load(); },
    onReceived:function(j,first){
      load();
      showReceivedBanner(j);
    },
    onCancelled:function(){ load(); },
    onExpire:function(){ load(); }
  });
  var corrBtn=document.getElementById('claudeSendCorrBtn');
  if(corrBtn)corrBtn.addEventListener('click',function(){ClaudeDraft.createFor(corrBtn,{kind:'correction'})});
}
})();
</script>
</body>
</html>
