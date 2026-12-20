<?php
/**
 * VWB আবেদন — বিস্তারিত (Repdoc VWB rebuild, Phase 2, plan §6).
 *
 * Admin-only + admin-granted (lib/guard.php). Read-only summary of one
 * application from the Phase 1 API (get) + সরাসরি আবেদন button (shared
 * assets/direct-apply.js). Edit opens index.php?draft=<id> (UX-002):
 * the form loads the saved record pre-filled and saving updates it.
 */
declare(strict_types=1);
require_once __DIR__ . '/lib/guard.php';
require_once __DIR__ . '/lib/vwb_applications.php';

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

$id = (int) ($_GET['id'] ?? 0);
$metaRes = vwb_app_dispatch('meta', [], 'GET');
$meta = $metaRes['body'] ?? [];
$opts = $meta['options'] ?? vwb_app_options();
$questions = $meta['questions'] ?? vwb_app_questions();
$declarations = $meta['declarations'] ?? [];
$directFee = (int) ($meta['direct_fee'] ?? VWB_APP_DIRECT_FEE);
$feeBn = vwb_app_to_bengali_digits((string) $directFee);
// Admin is exempt (Boss decision 2026-12-12): meta already returns the
// applicable fee (0 for admin), so the notice follows the role.
$feeNotice = $directFee > 0
    ? 'সরাসরি আবেদনে সফল জমা হলে ব্যালেন্স থেকে ৳' . $feeBn . ' কাটা হবে। খসড়া সংরক্ষণে কোনো ফি নেই।'
    : 'অ্যাডমিনের জন্য কোনো ফি নেই — সরাসরি আবেদনে সফল জমা হলে ব্যালেন্স থেকে কিছু কাটা হবে না। খসড়া সংরক্ষণে কোনো ফি নেই।';

$getRes = $id > 0 ? vwb_app_dispatch('get', ['id' => $id], 'GET') : ['http' => 404, 'body' => ['ok' => false]];
$app = ($getRes['body']['application'] ?? null);
$appMeta = ($getRes['body']['meta'] ?? null);
$notFound = $app === null;

function vwb_view_e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

/** Resolve a geo id to its Bangla name via the static Balua chain. */
function vwb_view_geo(string $level, int $parent, int $id): string
{
    $res = vwb_app_dispatch('geo', ['level' => $level, 'parent' => $parent], 'GET');
    foreach (($res['body']['items'] ?? []) as $item) {
        if ((int) $item['id'] === $id) {
            return (string) $item['name_bn'];
        }
    }
    return (string) $id;
}

function vwb_view_yesno($v): string
{
    if ($v === 1 || $v === '1') return 'হ্যাঁ';
    if ($v === 0 || $v === '0') return 'না';
    return 'উত্তর হয়নি';
}

function vwb_view_status_badge(string $status): string
{
    $map = [
        'pending' => ['খসড়া', 'badge-pending'],
        'submitted' => ['জমা দেওয়া', 'badge-submitted'],
        'failed' => ['ব্যর্থ', 'badge-failed'],
    ];
    [$label, $cls] = $map[$status] ?? [$status, 'badge-pending'];
    return '<span class="badge ' . $cls . '">' . vwb_view_e($label) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0b57d0">
<title>ভিডব্লিউবি আবেদন — বিস্তারিত — Repdoc</title>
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
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:999px;padding:11px 22px;font-family:inherit;font-size:15px;font-weight:700;cursor:pointer;text-decoration:none;min-height:44px}
.btn-primary{background:linear-gradient(180deg,#1a73e8,#0b57d0);color:#fff;box-shadow:0 10px 20px -14px rgba(11,87,208,.9)}
.btn-ghost{background:#fff;border:1px solid #d5e2f6;color:var(--blue);padding:9px 16px;font-size:14px;min-height:44px}
.btn-danger{background:#fff;border:1px solid #fecaca;color:var(--red);padding:9px 16px;font-size:14px;min-height:44px}
.btn:disabled{background:#cbd5e1;color:#64748b;box-shadow:none;cursor:not-allowed}
.notice{background:#fff7ed;border:1px solid #fdba74;border-left:6px solid #c2410c;color:#9a3412;font-weight:600;border-radius:10px;padding:12px 14px;margin:18px 0 0;font-size:14px}
.card{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);padding:22px;margin:18px 0}
.card h2{margin:0 0 4px;font-size:19px;color:var(--blue-deep)}
.card h2 .material-symbols-outlined{color:var(--blue)}
.card .sub{margin:0 0 16px;color:var(--muted);font-size:13.5px}
.kv div{display:flex;justify-content:space-between;gap:12px;border-bottom:1px dashed #d5deea;padding:7px 0;font-size:14.5px}
.kv div:last-child{border-bottom:0}
.kv div span:first-child{color:var(--muted)}
.kv div span:last-child{text-align:right;font-weight:600}
.badge{display:inline-flex;align-items:center;border-radius:999px;padding:3px 11px;font-size:12.5px;font-weight:700;white-space:nowrap}
.badge-pending{background:#fff7ed;color:#9a3412;border:1px solid #fdba74}
.badge-submitted{background:#f0fdf4;color:#15803d;border:1px solid #86efac}
.badge-failed{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
.top-actions{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:18px 0 0}
.balance-chip{display:inline-flex;align-items:center;gap:6px;background:#fff;border:1px solid var(--line);border-radius:999px;padding:8px 14px;font-weight:700;font-size:14px}
.balance-chip .material-symbols-outlined{color:var(--blue);font-size:19px}
.fee-cap{font-size:12.5px;color:var(--muted);width:100%}
.vwb-status{border-radius:10px;padding:12px 14px;margin:18px 0 0;font-size:14px;font-weight:600}
.vwb-status[hidden]{display:none}
.vwb-status-info{background:var(--blue-soft);border:1px solid #d5e2f6;color:#1e3a5f}
.vwb-status-success{background:#f0fdf4;border:1px solid #86efac;color:#14532d}
.vwb-status-error{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
</style>
</head>
<body>
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>
<aside class="bt-sidebar" id="btSidebar" aria-label="VWB প্যানেল">
  <div class="bt-brand-row">
    <a class="bt-brand" href="/" aria-label="Repdoc — হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="30">
      <span class="bt-brand-tag"><?php echo vwb_view_e($vwbUserRoleLabel); ?></span>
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
    <span class="bt-who"><strong><?php echo vwb_view_e($vwbUserName); ?></strong><span><?php echo vwb_view_e($vwbUserRoleLabel); ?></span></span>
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
    <p class="bt-topbar-title"><span class="bt-crumb-cur" id="btCrumbCur">আবেদনের বিস্তারিত</span></p>
    <div class="bt-topbar-right">
      <span class="bt-topbar-user"><span class="bt-avatar" aria-hidden="true"><span class="material-symbols-outlined">person</span></span><span class="bt-who"><strong><?php echo vwb_view_e($vwbUserName); ?></strong><span><?php echo vwb_view_e($vwbUserRoleLabel); ?></span></span></span>
      <a class="bt-icon-btn" href="/public/logout.php" aria-label="লগআউট" title="লগআউট"><span class="material-symbols-outlined" aria-hidden="true">logout</span></a>
    </div>
  </header>
  <main class="bt-main">
<div class="wrap">
<?php if ($notFound): ?>
  <div class="card" style="text-align:center">
    <h2>আবেদন পাওয়া যায়নি</h2>
    <p class="sub">আবেদনটি মুছে ফেলা হয়েছে অথবা দেখার অনুমতি নেই।</p>
    <a class="btn btn-primary" href="list.php">তালিকায় ফিরুন</a>
  </div>
<?php else: ?>
  <?php
    $a = $app;
    $m = $appMeta;
    $isPending = ($m['status'] ?? '') === 'pending';
    $presentDivision = vwb_view_geo('division', 0, (int) ($a['divisionIdPresent'] ?? 0));
    $presentDistrict = vwb_view_geo('district', (int) ($a['divisionIdPresent'] ?? 0), (int) ($a['districtIdPresent'] ?? 0));
    $presentUpazila = vwb_view_geo('upazila', (int) ($a['districtIdPresent'] ?? 0), (int) ($a['upazilaIdPresent'] ?? 0));
    $presentUnion = vwb_view_geo('union', (int) ($a['upazilaIdPresent'] ?? 0), (int) ($a['unionIdPresent'] ?? 0));
    $permDivision = vwb_view_geo('division', 0, (int) ($a['divisionId'] ?? 0));
    $permDistrict = vwb_view_geo('district', (int) ($a['divisionId'] ?? 0), (int) ($a['districtId'] ?? 0));
    $permUpazila = vwb_view_geo('upazila', (int) ($a['districtId'] ?? 0), (int) ($a['upazilaId'] ?? 0));
    $permUnion = vwb_view_geo('union', (int) ($a['upazilaId'] ?? 0), (int) ($a['unionId'] ?? 0));
    $payMethod = (($a['paymentTypeId'] ?? '2') === '1') ? 'ব্যাংক' : 'মোবাইল ব্যাংকিং';
    $payProvider = $opts['mfs_providers'][(string) ($a['mobileBankingProviderId'] ?? '')] ?? ($a['mobileBankingProviderId'] ?? '');
    $guardianType = (($a['guardianType'] ?? '1') === '2') ? 'অভিভাবক' : 'স্বামী';
    // UX-113: ব্যাংক/শাখা নাম দিয়ে দেখানো (সরকারি তালিকা থেকে; না পেলে
    // আগের মতো সংখ্যা-পরিচয় দেখানো হবে)। শুধু ব্যাংক পেমেন্টের ক্ষেত্রেই
    // তালিকা আনা হয় — মোবাইল ব্যাংকিংয়ে এই সারি দেখানোই হয় না।
    $bankLabel = (string) ($a['bankId'] ?? '');
    $branchLabel = (string) ($a['branchId'] ?? '');
    if ($payMethod === 'ব্যাংক') {
        $bankIdNum = (int) ($a['bankId'] ?? 0);
        $branchIdNum = (int) ($a['branchId'] ?? 0);
        if ($bankIdNum > 0) {
            $banksRes = vwb_app_dispatch('banks', [], 'GET');
            foreach (($banksRes['body']['items']['returnObject'] ?? []) as $bItem) {
                if ((int) ($bItem['id'] ?? 0) === $bankIdNum) {
                    $bankLabel = (string) ($bItem['nameInBangla'] ?? $bItem['nameInEnglish'] ?? '');
                    break;
                }
            }
        }
        if ($branchIdNum > 0 && $bankIdNum > 0) {
            $branchesRes = vwb_app_dispatch('branches', ['bank' => $bankIdNum, 'district' => (int) ($a['districtId'] ?? 0)], 'GET');
            foreach (($branchesRes['body']['items']['returnObject'] ?? []) as $brItem) {
                if ((int) ($brItem['id'] ?? 0) === $branchIdNum) {
                    $branchLabel = (string) ($brItem['nameInBangla'] ?? $brItem['nameInEnglish'] ?? '');
                    break;
                }
            }
        }
    }
  ?>
  <div class="top-actions">
    <span class="balance-chip"><span class="material-symbols-outlined">account_balance</span> ব্যালেন্স ৳<?php echo number_format((int) ($m['balance'] ?? 0)); ?></span>
    <a class="btn btn-ghost" href="list.php">← তালিকা</a>
    <?php if ($isPending): ?>
      <a class="btn btn-ghost" href="index.php?draft=<?php echo (int) $m['id']; ?>">সম্পাদনা</a>
      <button type="button" class="btn btn-primary vwb-direct-btn" data-app-id="<?php echo (int) $m['id']; ?>">সরাসরি আবেদন</button>
      <span class="fee-cap"><?php echo vwb_view_e($feeNotice); ?></span>
      <button type="button" class="btn btn-danger vwb-delete-btn" data-app-id="<?php echo (int) $m['id']; ?>">মুছুন</button>
    <?php endif; ?>
  </div>

  <div class="notice"><?php echo vwb_view_e($feeNotice); ?></div>
  <div id="vwbStatus" class="vwb-status vwb-status-info" role="status" aria-live="polite" hidden></div>

  <div class="card">
    <h2><span class="material-symbols-outlined">person</span> পরিচয়</h2>
    <p class="sub"><?php echo vwb_view_status_badge((string) ($m['status'] ?? 'pending')); ?> <?php if (!empty($m['govt_application_no'])): ?>· সরকারি নম্বর: <b><?php echo vwb_view_e((string) $m['govt_application_no']); ?></b><?php endif; ?></p>
    <div class="kv">
      <div><span>নাম (বাংলা)</span><span><?php echo vwb_view_e((string) ($a['applicantNameBan'] ?? '')); ?></span></div>
      <div><span>নাম (ইংরেজি)</span><span><?php echo vwb_view_e((string) ($a['applicantNameEn'] ?? '')); ?></span></div>
      <div><span>NID</span><span><?php echo vwb_view_e(vwb_app_mask_nid((string) ($a['applicationNid'] ?? ''))); ?></span></div>
      <div><span>জন্ম তারিখ</span><span><?php echo vwb_view_e((string) ($a['applicationDob'] ?? '')); ?> (বয়স <?php echo (int) ($m['age'] ?? 0); ?>)</span></div>
      <div><span>মোবাইল</span><span><?php echo vwb_view_e((string) ($a['applicationNumber'] ?? '')); ?></span></div>
      <div><span>বাবার নাম</span><span><?php echo vwb_view_e((string) ($a['fatherName'] ?? '')); ?></span></div>
      <div><span>মায়ের নাম</span><span><?php echo vwb_view_e((string) ($a['motherName'] ?? '')); ?></span></div>
      <div><span>অভিভাবক (<?php echo vwb_view_e($guardianType); ?>)</span><span><?php echo vwb_view_e((string) ($a['parentsName'] ?? '')); ?></span></div>
      <div><span>ধর্ম</span><span><?php echo vwb_view_e($opts['religions'][(string) ($a['religion'] ?? '')] ?? ''); ?></span></div>
      <div><span>বৈবাহিক অবস্থা</span><span><?php echo vwb_view_e($opts['marital_statuses'][(string) ($a['maritalStatus'] ?? '')] ?? ''); ?></span></div>
    </div>
  </div>

  <div class="card">
    <h2><span class="material-symbols-outlined">home</span> ঠিকানা</h2>
    <p class="sub">বর্তমান ঠিকানা</p>
    <div class="kv">
      <div><span>বিভাগ / জেলা</span><span><?php echo vwb_view_e($presentDivision); ?> / <?php echo vwb_view_e($presentDistrict); ?></span></div>
      <div><span>উপজেলা / ইউনিয়ন</span><span><?php echo vwb_view_e($presentUpazila); ?> / <?php echo vwb_view_e($presentUnion); ?></span></div>
      <div><span>ওয়ার্ড / গ্রাম</span><span>ওয়ার্ড <?php echo vwb_view_e((string) ($a['ddWardPresent'] ?? '')); ?> / <?php echo vwb_view_e((string) ($a['ddVillagePresent'] ?? '')); ?></span></div>
      <div><span>পোস্ট কোড</span><span><?php echo vwb_view_e((string) ($a['tbPresentPostalCode'] ?? '')); ?></span></div>
      <div><span>বাড়ি / ঠিকানা</span><span><?php echo vwb_view_e((string) ($a['tbPresentAddress'] ?? '')); ?></span></div>
    </div>
    <p class="sub" style="margin-top:16px">স্থায়ী ঠিকানা<?php echo ((int) ($a['sameAsPresent'] ?? 0) === 1) ? ' (বর্তমান ঠিকানার মতো)' : ''; ?></p>
    <div class="kv">
      <div><span>বিভাগ / জেলা</span><span><?php echo vwb_view_e($permDivision); ?> / <?php echo vwb_view_e($permDistrict); ?></span></div>
      <div><span>উপজেলা / ইউনিয়ন</span><span><?php echo vwb_view_e($permUpazila); ?> / <?php echo vwb_view_e($permUnion); ?></span></div>
      <div><span>ওয়ার্ড / গ্রাম</span><span>ওয়ার্ড <?php echo vwb_view_e((string) ($a['ddWard'] ?? '')); ?> / <?php echo vwb_view_e((string) ($a['ddVillage'] ?? '')); ?></span></div>
      <div><span>পোস্ট কোড</span><span><?php echo vwb_view_e((string) ($a['tbPermanentPostalCode'] ?? '')); ?></span></div>
      <div><span>বাড়ি / ঠিকানা</span><span><?php echo vwb_view_e((string) ($a['tbPermanentAddress'] ?? '')); ?></span></div>
    </div>
  </div>

  <div class="card">
    <h2><span class="material-symbols-outlined">family_restroom</span> পরিবার ও বাড়ি</h2>
    <div class="kv">
      <div><span>পরিবারের সদস্য</span><span><?php echo vwb_view_e((string) ($a['familyMember'] ?? '')); ?> জন</span></div>
      <div><span>উপার্জনকারীর পেশা</span><span><?php echo vwb_view_e($opts['occupations'][(string) ($a['familyOccupation'] ?? '')] ?? ''); ?></span></div>
      <div><span>বাড়ির দেয়াল</span><span><?php echo vwb_view_e($opts['wall_materials'][(string) ($a['homeWallType'] ?? '')] ?? ''); ?></span></div>
      <div><span>জমির পরিমাণ</span><span><?php echo vwb_view_e($opts['land_ownership'][(string) ($a['landSize'] ?? '')] ?? ''); ?></span></div>
    </div>
  </div>

  <div class="card">
    <h2><span class="material-symbols-outlined">payments</span> পেমেন্ট</h2>
    <div class="kv">
      <div><span>মাধ্যম</span><span><?php echo vwb_view_e($payMethod); ?><?php echo $payMethod === 'মোবাইল ব্যাংকিং' ? ' (' . vwb_view_e((string) $payProvider) . ')' : ''; ?></span></div>
      <?php if ($payMethod === 'ব্যাংক'): ?>
      <div><span>ব্যাংক</span><span><?php echo vwb_view_e($bankLabel); ?></span></div>
      <div><span>শাখা</span><span><?php echo vwb_view_e($branchLabel); ?></span></div>
      <?php endif; ?>
      <div><span>অ্যাকাউন্ট নম্বর</span><span><?php echo vwb_view_e((string) ($a['accountNo'] ?? '')); ?></span></div>
      <div><span>অ্যাকাউন্টধারীর নাম</span><span><?php echo vwb_view_e((string) ($a['applicantAccountName'] ?? '')); ?></span></div>
    </div>
  </div>

  <div class="card">
    <h2><span class="material-symbols-outlined">quiz</span> প্রশ্নাবলী</h2>
    <div class="kv">
      <?php foreach ($questions as $q): ?>
      <div><span><?php echo vwb_view_e($q['label']); ?></span><span><?php echo vwb_view_e(vwb_view_yesno($a[$q['form']] ?? null)); ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <h2><span class="material-symbols-outlined">verified</span> ঘোষণা ও সম্মতি</h2>
    <div class="kv">
      <?php foreach ($declarations as $d): ?>
      <div><span><?php echo vwb_view_e($d['label']); ?></span><span><?php echo vwb_view_e(vwb_view_yesno($a[$d['form']] ?? null)); ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <h2><span class="material-symbols-outlined">receipt_long</span> জমা ও ফি</h2>
    <div class="kv">
      <div><span>অবস্থা</span><span><?php echo vwb_view_status_badge((string) ($m['status'] ?? 'pending')); ?></span></div>
      <div><span>সরকারি আবেদন নম্বর</span><span><?php echo vwb_view_e((string) ($m['govt_application_no'] ?? '—')); ?></span></div>
      <div><span>ফি কাটা হয়েছে</span><span><?php echo ((int) ($m['fee_deducted'] ?? 0) === 1) ? 'হ্যাঁ — ৳' . number_format((float) ($m['fee_amount'] ?? 0), 2) : 'না'; ?></span></div>
      <div><span>তৈরি</span><span><?php echo vwb_view_e((string) ($m['created_at'] ?? '')); ?></span></div>
      <div><span>জমা</span><span><?php echo vwb_view_e((string) ($m['submitted_at'] ?? '—')); ?></span></div>
    </div>
  </div>
<?php endif; ?>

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
      if (r && r.ok) window.location.href = 'list.php';
    });
  });
})();
</script>
</body>
</html>
