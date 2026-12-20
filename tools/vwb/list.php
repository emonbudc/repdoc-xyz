<?php
/**
 * VWB আবেদনসমূহ — তালিকা (Repdoc VWB rebuild, Phase 2, plan §6).
 *
 * Admin-only + admin-granted (lib/guard.php). Server-side render from the
 * Phase 1 API (meta + list). Direct-apply button uses the shared
 * assets/direct-apply.js (balance + extension + pending checks, plan §7).
 * Fee notice appears above the list and under every direct-apply button.
 * NID is shown masked (last 4 only, plan §6).
 */
declare(strict_types=1);
require_once __DIR__ . '/lib/guard.php';
require_once __DIR__ . '/lib/vwb_applications.php';

$metaRes = vwb_app_dispatch('meta', [], 'GET');
$meta = $metaRes['body'] ?? [];
$listRes = vwb_app_dispatch('list', [], 'GET');
$apps = ($listRes['body']['applications'] ?? []);
$isAdmin = is_admin();
$balance = (int) ($meta['balance'] ?? 0);
// UX-111: লগইন করা ব্যবহারকারীর আসল নাম + ভূমিকা (হার্ডকোড করা "Admin" নয়)।
$vwbUser = function_exists('current_user') ? current_user() : null;
$vwbUserName = trim((string) ($vwbUser['fullname'] ?? ''));
if ($vwbUserName === '') {
    $vwbUserName = trim((string) ($vwbUser['email'] ?? ''));
}
if ($vwbUserName === '') {
    $vwbUserName = 'অপারেটর';
}
$vwbUserRoleLabel = $isAdmin ? 'অ্যাডমিন' : 'অপারেটর';
$directFee = (int) ($meta['direct_fee'] ?? VWB_APP_DIRECT_FEE);
$feeBn = vwb_app_to_bengali_digits((string) $directFee);
// Admin is exempt (Boss decision 2026-12-12): meta already returns the
// applicable fee (0 for admin), so the notice follows the role.
$feeNotice = $directFee > 0
    ? 'সরাসরি আবেদনে সফল জমা হলে ব্যালেন্স থেকে ৳' . $feeBn . ' কাটা হবে। খসড়া সংরক্ষণে কোনো ফি নেই।'
    : 'অ্যাডমিনের জন্য কোনো ফি নেই — সরাসরি আবেদনে সফল জমা হলে ব্যালেন্স থেকে কিছু কাটা হবে না। খসড়া সংরক্ষণে কোনো ফি নেই।';

function vwb_list_status_badge(string $status): string
{
    $map = [
        'pending' => ['খসড়া', 'badge-pending'],
        'submitted' => ['জমা দেওয়া', 'badge-submitted'],
        'failed' => ['ব্যর্থ', 'badge-failed'],
    ];
    [$label, $cls] = $map[$status] ?? [$status, 'badge-pending'];
    return '<span class="badge ' . $cls . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
}

function vwb_list_e(string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0b57d0">
<title>ভিডব্লিউবি আবেদনসমূহ — Repdoc</title>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
<link rel="stylesheet" href="assets/vwb-shell.css?v=10">
<script>try{if(localStorage.getItem('vwb-rail')==='1')document.documentElement.classList.add('bt-rail');}catch(e){}</script>
<style>
:root{--blue:#0b57d0;--blue-dark:#093b9c;--blue-deep:#061c54;--blue-soft:#eef4ff;--ink:#12233f;--muted:#66758c;--line:#dfe7f2;--surface:#fff;--page:#f4f7fc;--green:#15803d;--orange:#d38212;--red:#b91c1c;--radius:16px;--shadow:0 12px 32px -24px rgba(16,48,110,.35);--font-bn:'Anek Bangla','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif;--font-en:'Inter',system-ui,-apple-system,'Segoe UI',sans-serif}
*{box-sizing:border-box}
body{margin:0;background:var(--page);color:var(--ink);font-family:var(--font-bn);font-size:15px;line-height:1.6;-webkit-font-smoothing:antialiased}
.material-symbols-outlined{font-variation-settings:'FILL' 0,'wght' 500,'GRAD' 0,'opsz' 24;vertical-align:-5px;font-size:21px}
.wrap{max-width:960px;margin:0 auto;padding:0 16px}
.topbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:18px 0 0}
.balance-chip{display:inline-flex;align-items:center;gap:6px;background:#fff;border:1px solid var(--line);border-radius:999px;padding:8px 14px;font-weight:700;font-size:14px}
.balance-chip.low{border-color:#fdba74;background:#fff7ed;color:#9a3412}
.balance-chip .material-symbols-outlined{color:var(--blue);font-size:19px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:999px;min-height:44px;padding:11px 22px;font-family:inherit;font-size:15px;font-weight:700;cursor:pointer;text-decoration:none}
.btn-primary{background:linear-gradient(180deg,#1a73e8,#0b57d0);color:#fff;box-shadow:0 10px 20px -14px rgba(11,87,208,.9)}
.btn-ghost{background:#fff;border:1px solid #d5e2f6;color:var(--blue);padding:9px 16px;font-size:14px;min-height:44px}
.btn-sm{padding:8px 14px;font-size:13.5px;min-height:44px}
.btn-danger{background:#fff;border:1px solid #fecaca;color:var(--red);padding:8px 14px;font-size:13.5px;min-height:44px}
.btn:disabled{background:#cbd5e1;color:#64748b;box-shadow:none;cursor:not-allowed}
.notice{background:#fff7ed;border:1px solid #fdba74;border-left:6px solid #c2410c;color:#9a3412;font-weight:600;border-radius:10px;padding:12px 14px;margin:18px 0 0;font-size:14px}
.card{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);padding:6px 22px;margin:18px 0}
table.apps{width:100%;border-collapse:collapse;font-size:14.5px}
table.apps th,table.apps td{text-align:left;padding:13px 8px;border-bottom:1px solid var(--line);vertical-align:middle}
table.apps th{color:var(--muted);font-size:13px;white-space:nowrap}
table.apps tr:last-child td{border-bottom:0}
.apps .name{font-weight:700}
.apps .sub{color:var(--muted);font-size:13px}
.apps .nid{font-family:var(--font-en);letter-spacing:.4px}
.actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.fee-cap{font-size:12.5px;color:var(--muted);width:100%}
.badge{display:inline-flex;align-items:center;border-radius:999px;padding:3px 11px;font-size:12.5px;font-weight:700;white-space:nowrap}
.badge-pending{background:#fff7ed;color:#9a3412;border:1px solid #fdba74}
.badge-submitted{background:#f0fdf4;color:#15803d;border:1px solid #86efac}
.badge-failed{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
.empty{text-align:center;padding:38px 16px;color:var(--muted)}
.empty .material-symbols-outlined{font-size:44px;color:var(--blue);display:block;margin-bottom:8px}
.vwb-status{border-radius:10px;padding:12px 14px;margin:18px 0 0;font-size:14px;font-weight:600}
.vwb-status[hidden]{display:none}
.vwb-status-info{background:var(--blue-soft);border:1px solid #d5e2f6;color:#1e3a5f}
.vwb-status-success{background:#f0fdf4;border:1px solid #86efac;color:#14532d}
.vwb-status-error{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
@media(max-width:720px){
  table.apps,table.apps tbody,table.apps tr,table.apps td{display:block;width:100%}
  table.apps thead{display:none}
  table.apps tr{border:1px solid var(--line);border-radius:12px;margin:12px 0;padding:6px 14px;background:#fff;box-shadow:0 2px 8px rgba(16,48,110,.08)}
  table.apps td{border-bottom:0;padding:7px 0;display:flex;justify-content:space-between;gap:12px}
  table.apps td:before{content:attr(data-label);color:var(--muted);font-size:13px;font-weight:600;flex:0 0 auto}
  table.apps td.actions-cell{display:block}
  table.apps td.actions-cell:before{display:none}
  .card{padding:6px 12px}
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
      <span class="bt-brand-tag"><?php echo vwb_list_e($vwbUserRoleLabel); ?></span>
    </a>
    <button type="button" class="bt-icon-btn bt-collapse" id="btCollapse" aria-label="সাইডবার ছোট করুন" title="সাইডবার ছোট করুন">
      <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
    </button>
  </div>
  <nav class="bt-nav" aria-label="VWB মেনু">
    <p class="bt-side-label">ভিডব্লিউবি</p>
      <a class="bt-link" href="index.php"><span class="material-symbols-outlined" aria-hidden="true">description</span><span class="bt-link-label">আবেদনের ফরম</span></a>
      <a class="bt-link is-active" href="list.php" aria-current="page"><span class="material-symbols-outlined" aria-hidden="true">list_alt</span><span class="bt-link-label">আবেদনের তালিকা</span></a>
      <a class="bt-link" href="extension.php"><span class="material-symbols-outlined" aria-hidden="true">extension</span><span class="bt-link-label">এক্সটেনশন</span></a>
  </nav>
  <div class="bt-side-user">
    <span class="bt-avatar" aria-hidden="true"><span class="material-symbols-outlined">person</span></span>
    <span class="bt-who"><strong><?php echo vwb_list_e($vwbUserName); ?></strong><span><?php echo vwb_list_e($vwbUserRoleLabel); ?></span></span>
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
    <p class="bt-topbar-title"><span class="bt-crumb-cur" id="btCrumbCur">আবেদনের তালিকা</span></p>
    <div class="bt-topbar-right">
      <span class="bt-topbar-user"><span class="bt-avatar" aria-hidden="true"><span class="material-symbols-outlined">person</span></span><span class="bt-who"><strong><?php echo vwb_list_e($vwbUserName); ?></strong><span><?php echo vwb_list_e($vwbUserRoleLabel); ?></span></span></span>
      <a class="bt-icon-btn" href="/public/logout.php" aria-label="লগআউট" title="লগআউট"><span class="material-symbols-outlined" aria-hidden="true">logout</span></a>
    </div>
  </header>
  <main class="bt-main">
<div class="wrap">
<div class="topbar">
  <span class="balance-chip<?php echo $balance < $directFee ? ' low' : ''; ?>"><span class="material-symbols-outlined">account_balance</span> ব্যালেন্স ৳<?php echo number_format($balance); ?></span>
  <a class="btn btn-primary" href="index.php"><span class="material-symbols-outlined">add</span> নতুন আবেদন</a>
  <a class="btn btn-ghost" href="index.php">আবেদন ফরম</a>
</div>

<div class="notice"><?php echo vwb_list_e($feeNotice); ?></div>
<div id="vwbStatus" class="vwb-status vwb-status-info" role="status" aria-live="polite" hidden></div>

<div class="card">
<?php if (empty($apps)): ?>
  <div class="empty">
    <span class="material-symbols-outlined">inbox</span>
    এখনো কোনো আবেদন সংরক্ষণ করা হয়নি।<br>
    <a class="btn btn-primary" style="margin-top:14px" href="index.php">প্রথম আবেদন তৈরি করুন</a>
  </div>
<?php else: ?>
  <table class="apps">
    <thead><tr>
      <th>আবেদনকারী</th>
      <th>NID</th>
      <th>ওয়ার্ড / গ্রাম</th>
      <?php if ($isAdmin): ?><th>অপারেটর</th><?php endif; ?>
      <th>অবস্থা</th>
      <th>সরকারি নম্বর</th>
      <th>তারিখ</th>
      <th>কাজ</th>
    </tr></thead>
    <tbody>
    <?php foreach ($apps as $a): ?>
      <tr>
        <?php $dispName = $a['name_bn'] !== '' ? $a['name_bn'] : $a['name_en']; ?>
        <td data-label="আবেদনকারী"><span class="name"><?php echo vwb_list_e($dispName); ?></span><?php if ($a['name_en'] !== '' && $a['name_en'] !== $dispName): ?><br><span class="sub"><?php echo vwb_list_e($a['name_en']); ?></span><?php endif; ?></td>
        <td data-label="NID" class="nid"><?php echo vwb_list_e($a['nid_masked']); ?></td>
        <td data-label="ওয়ার্ড / গ্রাম">ওয়ার্ড <?php echo (int) $a['ward']; ?><br><span class="sub"><?php echo vwb_list_e($a['village']); ?></span></td>
        <?php if ($isAdmin): ?><td data-label="অপারেটর"><?php echo vwb_list_e($a['owner_name'] ?? ''); ?><br><span class="sub"><?php echo vwb_list_e($a['owner_email'] ?? ''); ?></span></td><?php endif; ?>
        <td data-label="অবস্থা"><?php echo vwb_list_status_badge((string) $a['status']); ?></td>
        <td data-label="সরকারি নম্বর"><?php echo vwb_list_e($a['govt_application_no'] ?? '—'); ?></td>
        <td data-label="তারিখ"><span class="sub"><?php echo vwb_list_e(date('d/m/Y', strtotime((string) $a['created_at']))); ?></span></td>
        <td class="actions-cell"><div class="actions">
          <a class="btn btn-ghost btn-sm" href="view.php?id=<?php echo (int) $a['id']; ?>">দেখুন</a>
          <?php if ($a['status'] === 'pending'): ?>
            <a class="btn btn-ghost btn-sm" href="index.php?draft=<?php echo (int) $a['id']; ?>">সম্পাদনা</a>
            <button type="button" class="btn btn-primary btn-sm vwb-direct-btn" data-app-id="<?php echo (int) $a['id']; ?>">সরাসরি আবেদন</button>
            <span class="fee-cap"><?php echo $directFee > 0 ? 'সফল জমা হলে ৳' . $feeBn . ' কাটা হবে।' : 'অ্যাডমিন — কোনো ফি নেই।'; ?></span>
            <button type="button" class="btn btn-danger vwb-delete-btn" data-app-id="<?php echo (int) $a['id']; ?>">মুছুন</button>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</div>

</div>
  </main>
  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>ভিডব্লিউবি আবেদন</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="/">হোম</a><a href="index.php">ভিডব্লিউবি আবেদন</a><a href="list.php">আবেদনের তালিকা</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: ১২ ডিসেম্বর ২০২৬</span></div></div></footer>
</div>
</div>
<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a class="" href="index.php"><span class="material-symbols-outlined" aria-hidden="true">description</span>ফরম</a>
  <a class="is-active" href="list.php" aria-current="page"><span class="material-symbols-outlined" aria-hidden="true">list_alt</span>তালিকা</a>
  <a class="" href="extension.php"><span class="material-symbols-outlined" aria-hidden="true">extension</span>এক্সটেনশন</a>
</nav>
<script src="assets/vwb-shell.js"></script>

<script src="assets/direct-apply.js"></script>
<script>
(function () {
  var statusEl = document.getElementById('vwbStatus');
  document.querySelectorAll('.vwb-direct-btn').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      btn.disabled = true;
      try {
        await window.vwbDirectApply(parseInt(btn.dataset.appId, 10), { statusEl: statusEl });
      } finally {
        btn.disabled = false;
      }
    });
  });
  document.querySelectorAll('.vwb-delete-btn').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      var r = await window.vwbDeleteApplication(parseInt(btn.dataset.appId, 10), statusEl);
      if (r && r.ok) window.location.reload();
    });
  });
})();
</script>
</body>
</html>
