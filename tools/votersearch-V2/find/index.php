<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

require __DIR__ . '/../guard.php';

function fx_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fx_bn($v): string
{
    return strtr((string)$v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

$voterTool = tool_prices()['voter_search'] ?? null;
$voterOff = $voterTool !== null && (int)($voterTool['active'] ?? 1) !== 1;

if ($voterOff) {
    http_response_code(403);
    if ((string)($_GET['ajax'] ?? '') === '1') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'এই টুলটি বর্তমানে বন্ধ আছে।'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    ?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>ভোটার সার্চ — বন্ধ</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f4f7fc;color:#12233f;font:15px/1.6 'Hind Siliguri',system-ui,'Noto Sans Bengali',sans-serif;padding:24px}
.card{background:#fff;border:1px solid #dfe7f2;border-radius:16px;padding:28px;max-width:440px;text-align:center;box-shadow:0 18px 40px -30px rgba(18,47,100,.45)}
h1{margin:0 0 6px;font-size:20px}
p{margin:0 0 16px;color:#66758c}
a{display:inline-block;background:#0b57d0;color:#fff;text-decoration:none;font-weight:600;border-radius:999px;padding:10px 18px}
</style>
</head>
<body>
<div class="card">
<h1>ভোটার সার্চ বর্তমানে বন্ধ</h1>
<p>এই টুলটি অ্যাডমিন সাময়িকভাবে বন্ধ রেখেছেন। কিছুক্ষণ পর আবার চেষ্টা করুন।</p>
<a href="../../../index.php">হোমে ফিরুন</a>
</div>
</body>
</html>
    <?php
    exit;
}

if ((string)($_GET['ajax'] ?? '') === '1') {
    $filterKeys = ['q', 'name', 'voter_no', 'father', 'mother', 'dob', 'gender', 'ward', 'area', 'occupation', 'record_page'];
    $hasFilter = false;
    foreach ($filterKeys as $key) {
        if (trim((string)($_GET[$key] ?? '')) !== '') {
            $hasFilter = true;
            break;
        }
    }
    $requestedPage = max(1, (int)($_GET['page'] ?? 1));

    if ($hasFilter && $requestedPage === 1) {
        $charge = charge_tool('voter_search');
        if (!$charge['ok']) {
            http_response_code($charge['reason'] === 'inactive' ? 403 : 402);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => (string)$charge['message']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
    }

    define('VOTER_SEARCH', true);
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
$sources = is_array($manifest['sources'] ?? null) ? $manifest['sources'] : [];
$firstMeta = is_array($sources[0]['meta'] ?? null) ? $sources[0]['meta'] : [];
$listCount = (int)($totals['files'] ?? count($sources));
$areaCount = (int)($totals['areas'] ?? 0);
$union = (string)($firstMeta['union'] ?? 'বালুয়া');
$upazila = (string)($firstMeta['upazila'] ?? 'সোনাতলা');
$district = (string)($firstMeta['district'] ?? 'বগুড়া');
$statRecords = (int)($totals['records'] ?? 0);
$statMale = (int)($totals['male'] ?? 0);
$statFemale = (int)($totals['female'] ?? 0);
$statPages = (int)($totals['pages'] ?? 0);
$generatedAt = (string)($manifest['generated_at'] ?? '');
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0b57d0">
<title>ভোটার তালিকা অনুসন্ধান — Repdoc</title>
<link rel="icon" href="../../../public/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="../../../public/favicon.png">
<link rel="apple-touch-icon" href="../../../public/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--blue:#0b57d0;--blue-dark:#093b9c;--blue-deep:#061c54;--blue-soft:#eef4ff;--ink:#12233f;--muted:#66758c;--line:#dfe7f2;--surface:#fff;--page:#f4f7fc;--green:#12a065;--orange:#d38212;--radius:16px;--shadow:0 12px 32px -24px rgba(16,48,110,.35);--font-bn:'Hind Siliguri','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif;--font-en:'Inter',system-ui,-apple-system,'Segoe UI',sans-serif}
*{box-sizing:border-box}
html{-webkit-text-size-adjust:100%;scroll-behavior:smooth}
body{margin:0;background:var(--page);color:var(--ink);font-family:var(--font-bn);font-size:14px;line-height:1.55;background-image:radial-gradient(900px 320px at 50% -180px,rgba(11,87,208,.08),transparent 68%),linear-gradient(180deg,#f8fbff 0,#f4f7fc 420px,#f4f7fc 100%);-webkit-font-smoothing:antialiased}
::selection{background:rgba(11,87,208,.14)}
a{color:var(--blue)}
.wrap{width:min(1120px,calc(100% - 32px));margin:0 auto}
.ico{width:15px;height:15px;flex:0 0 auto;display:inline-block;vertical-align:-2px}
.site-head{background:#fff;border-bottom:1px solid #e8eef8;position:relative;z-index:5}
.head-inner{display:flex;align-items:center;gap:24px;min-height:76px}
.brand{display:flex;align-items:center;gap:11px;text-decoration:none;flex:0 0 auto;color:var(--ink);min-width:0}
.brand img{height:40px;width:auto;display:block}
.brand-copy{display:flex;flex-direction:column;gap:1px;min-width:0}
.brand-copy strong{font-size:14px;line-height:1.3;color:#142747;font-weight:700;white-space:nowrap}
.brand-copy small{font-size:10px;color:#6c7c94;letter-spacing:.2px;padding-left:1px;white-space:nowrap}
.main-nav{display:flex;align-items:center;gap:18px;margin-left:auto;font-size:12.5px;font-weight:600}
.main-nav a{color:#25324a;text-decoration:none;display:inline-flex;align-items:center;gap:6px;white-space:nowrap}
.main-nav a:hover,.main-nav a.active{color:var(--blue)}
.login-pill{display:inline-flex;align-items:center;justify-content:center;gap:7px;background:linear-gradient(180deg,#1a73e8,#0b57d0);color:#fff;padding:9px 17px;border-radius:999px;font-size:12.5px;font-weight:600;text-decoration:none;white-space:nowrap;box-shadow:0 10px 20px -14px rgba(11,87,208,.9)}
.login-pill:hover{background:linear-gradient(180deg,#2b82f0,#0d5edc);color:#fff}
.login-pill .ico{width:14px;height:14px}
.hero-banner{background:linear-gradient(112deg,#083ea9 0%,#0b57d0 55%,#1d7ae6 100%);color:#fff;padding:42px 0 64px;position:relative;overflow:hidden}
.hero-banner:before{content:"";position:absolute;inset:0;background:radial-gradient(420px 220px at 80% -20%,rgba(255,255,255,.22),transparent 70%),radial-gradient(300px 200px at 12% 120%,rgba(0,20,80,.28),transparent 70%)}
.hero-inner{display:flex;align-items:center;justify-content:space-between;gap:28px;position:relative;z-index:1}
.hero-copy h1{font-size:32px;line-height:1.32;margin:0 0 8px;font-weight:700;letter-spacing:-.3px}
.hero-copy p{margin:0;color:#d9e8ff;font-size:14.5px;max-width:620px}
.hero-actions{display:flex;gap:9px;flex-wrap:wrap;margin-top:18px}
.btn-white{background:#fff;border-color:#fff;color:#0b4bb8;box-shadow:0 12px 24px -16px rgba(0,0,0,.35)}
.btn-white:hover{background:#eef5ff;color:#083ea9}
.btn-clear{background:rgba(255,255,255,.10);border-color:rgba(255,255,255,.35);color:#fff}
.btn-clear:hover{background:rgba(255,255,255,.18);border-color:rgba(255,255,255,.55)}
.hero-art{width:300px;max-width:36%;height:auto;flex:0 0 auto;opacity:.96}
.quickbar{position:relative;z-index:4;margin-top:-34px;background:#fff;border:1px solid #e2eaf7;border-radius:14px;box-shadow:0 18px 40px -30px rgba(18,47,100,.45);padding:13px 16px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.qb-note{display:flex;align-items:center;gap:11px;min-width:0}
.qb-badge{width:38px;height:38px;border-radius:50%;display:grid;place-items:center;background:#fff7e8;color:#d78b00;flex:0 0 auto}
.qb-badge .ico{width:18px;height:18px}
.qb-note strong{display:block;font-size:13.5px;color:#142747}
.qb-note small{display:block;font-size:11.5px;color:var(--muted)}
.qb-links{display:flex;gap:8px;flex-wrap:wrap}
.qb-link{display:inline-flex;align-items:center;gap:6px;border:1px solid #d5e2f6;background:#f8fbff;color:#1d4ed8;border-radius:999px;padding:8px 13px;font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap}
.qb-link:hover{background:#eef5ff;border-color:#bcd3f4;color:#0b4bb8}
.qb-link.primary{background:var(--blue);border-color:var(--blue);color:#fff;box-shadow:0 8px 16px -12px rgba(11,87,208,.8)}
.qb-link.primary:hover{background:#0d5edc;color:#fff}
main{padding:22px 0 40px}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin:20px 0 28px}
.stat-card{display:flex;align-items:center;gap:11px;background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 15px;box-shadow:var(--shadow)}
.stat-card .stat-ico{width:38px;height:38px;border-radius:10px;background:var(--blue-soft);color:var(--blue);display:grid;place-items:center;flex:0 0 auto}
.stat-card .stat-ico .ico{width:18px;height:18px}
.stat-card.birth .stat-ico{background:#eaf8f1;color:#0a8a57}
.stat-card.death .stat-ico{background:#fdf3e7;color:#b87412}
.stat-card.correction .stat-ico{background:#eef4ff;color:#0b57d0}
.stat-card span{display:block;font-size:11.5px;color:var(--muted);font-weight:600}
.stat-card strong{display:block;font-family:var(--font-en);font-size:21px;line-height:1.2;color:#0b3fae}
.section{margin:0 0 30px}
.section-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin:0 0 13px}
.section-head h2{font-size:20px;margin:3px 0 0;color:#112240;letter-spacing:-.2px}
.section-head p{margin:4px 0 0;color:var(--muted);font-size:12.5px;max-width:620px}
.eyebrow{display:inline-flex;align-items:center;gap:6px;font-family:var(--font-en);font-size:10.5px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:var(--blue);background:var(--blue-soft);border-radius:999px;padding:4px 9px}
.panel-card{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow);overflow:hidden;margin-bottom:28px}
.panel-head{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:16px 18px;border-bottom:1px solid #eef3fa;background:linear-gradient(180deg,#fbfdff,#f7faff)}
.panel-head h2{font-size:15.5px;margin:0;color:#142747}
.panel-head p{margin:2px 0 0;font-size:11.5px;color:var(--muted)}
.panel-head .actions{margin:0;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.search-form{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;padding:18px}
.field{display:flex;flex-direction:column;gap:5px;min-width:0}
.field.full{grid-column:1/-1}
.field label{font-size:11.5px;font-weight:600;color:#284a82}
.field input,.field select{width:100%;border:1px solid #cfdcf0;background:#fbfdff;border-radius:10px;padding:9px 11px;font-family:inherit;font-size:12.5px;color:var(--ink);outline:none;transition:border-color .15s,box-shadow .15s;appearance:none}
.field select{background-image:linear-gradient(45deg,transparent 50%,#6c7c94 50%),linear-gradient(135deg,#6c7c94 50%,transparent 50%);background-position:calc(100% - 16px) 52%,calc(100% - 11px) 52%;background-size:5px 5px,5px 5px;background-repeat:no-repeat;padding-right:30px}
.field input:focus,.field select:focus{border-color:#8db4ea;box-shadow:0 0 0 3px rgba(11,87,208,.12);background:#fff}
.field input::placeholder{color:#9aa8bd}
.form-actions{grid-column:1/-1;display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;padding-top:2px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;border:1px solid transparent;border-radius:999px;padding:10px 16px;font-family:inherit;font-size:12.5px;font-weight:600;line-height:1;cursor:pointer;text-decoration:none;transition:background .15s,border-color .15s,box-shadow .15s,transform .06s}
.btn:active{transform:translateY(1px)}
.btn-main{background:linear-gradient(180deg,#1a73e8,#0b57d0);border-color:#0b57d0;color:#fff;box-shadow:0 10px 20px -14px rgba(11,87,208,.9)}
.btn-main:hover{background:linear-gradient(180deg,#2b82f0,#0d5edc);color:#fff}
.btn-ghost{background:#fff;border-color:#cfdcf0;color:#153a7a;box-shadow:0 1px 2px rgba(15,40,80,.04)}
.btn-ghost:hover{background:#f5f9ff;border-color:#b8ccec;color:#0b3fae}
.btn .ico{width:14px;height:14px}
.mini-select{border:1px solid #cfdcf0;background:#fff;border-radius:9px;padding:7px 9px;font-family:inherit;font-size:12px;color:#153a7a;outline:none}
.mini-select:focus{border-color:#8db4ea;box-shadow:0 0 0 3px rgba(11,87,208,.12)}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:12.5px;min-width:880px}
thead th{background:#eef4ff;color:#284a82;text-align:left;font-size:11.5px;letter-spacing:.2px;padding:11px 12px;border-bottom:1px solid #dce7f6;white-space:nowrap}
tbody td{padding:11px 12px;border-bottom:1px solid #eef3fa;vertical-align:middle}
tbody tr:last-child td{border-bottom:0}
tbody tr:hover{background:#f8fbff}
td.app{font-weight:700;color:#0b3fae;font-family:var(--font-en);white-space:nowrap}
td.name{font-weight:600;min-width:150px}
.muted{color:var(--muted)}
.row-link{font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap;color:var(--blue)}
.link-btn{background:none;border:0;padding:0;cursor:pointer;font-family:inherit}
.link-btn:hover{text-decoration:underline}
.empty{padding:30px 18px;text-align:center;color:var(--muted);font-size:12.5px}
.empty strong{display:block;color:#142747;font-size:14px;margin-bottom:4px}
.results-loading{opacity:.55;pointer-events:none;transition:opacity .15s}
.pager{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:13px 18px;border-top:1px solid #eef3fa;background:#fbfdff}
.pager-info{font-size:11.5px;color:var(--muted)}
.pager-btns{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.pg{min-width:34px;height:32px;display:inline-flex;align-items:center;justify-content:center;padding:0 9px;border-radius:9px;border:1px solid #d5e2f6;background:#f8fbff;color:#1d4ed8;font-family:inherit;font-size:12px;font-weight:600;cursor:pointer;transition:background .15s,border-color .15s}
.pg:hover{background:#eef5ff;border-color:#bcd3f4}
.pg.active{background:var(--blue);border-color:var(--blue);color:#fff}
.pg:disabled{opacity:.45;cursor:not-allowed}
.cta-band{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;background:linear-gradient(112deg,#072c78,#0a3a9e 60%,#0b4bb8);color:#fff;border-radius:18px;padding:24px 26px;margin:0 0 28px;box-shadow:0 22px 44px -30px rgba(6,28,84,.75)}
.cta-band:after{content:"";position:absolute;right:-70px;top:-90px;width:260px;height:260px;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,.16),transparent 62%)}
.cta-band>div{position:relative;z-index:1}
.cta-band h2{font-size:21px;margin:4px 0 5px}
.cta-band p{margin:0;color:#d7e5ff;font-size:12.5px}
.cta-actions{display:flex;gap:9px;flex-wrap:wrap}
.site-footer{background:linear-gradient(112deg,#072c78,#0a3a9e 60%,#0b4bb8);color:#eaf2ff;padding:28px 0;margin-top:36px;font-size:12px}
.footer-inner{display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap}
.footer-brand{display:flex;align-items:center;gap:12px}
.footer-brand img{height:38px;width:auto;filter:brightness(0) invert(1);opacity:.96}
.footer-brand strong{display:block;font-size:15px;color:#fff}
.footer-brand small{display:block;font-size:11px;color:#c7d8fa}
.footer-nav{display:flex;gap:15px;flex-wrap:wrap;font-size:12px}
.footer-nav a{color:#dce9ff;text-decoration:none}
.footer-nav a:hover{color:#fff}
.footer-tag{font-size:12px;text-align:right;color:#d7e5ff;line-height:1.6}
.detail-dialog{border:0;border-radius:16px;padding:0;width:min(760px,calc(100% - 24px));max-height:calc(100% - 40px);box-shadow:0 30px 80px -30px rgba(6,28,84,.6);color:var(--ink);font-family:var(--font-bn)}
.detail-dialog::backdrop{background:rgba(6,20,54,.5)}
.dialog-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:15px 18px;border-bottom:1px solid #eef3fa;background:linear-gradient(180deg,#fbfdff,#f7faff)}
.dialog-head h3{margin:0;font-size:15px;color:#142747}
.dialog-close{width:30px;height:30px;border-radius:9px;border:1px solid #d5e2f6;background:#fff;color:#284a82;font-size:18px;line-height:1;cursor:pointer;display:grid;place-items:center;font-family:inherit}
.dialog-close:hover{background:#eef5ff;border-color:#bcd3f4}
.detail-body{padding:16px 18px 20px;overflow:auto;max-height:calc(100vh - 180px)}
.detail-top{display:flex;gap:16px;align-items:flex-start;margin:0 0 16px;padding:0 0 16px;border-bottom:1px dashed #e8eef8}
.detail-photo{width:110px;height:132px;border-radius:10px;object-fit:cover;background:#eef3fa;border:1px solid #dfe7f2;flex:0 0 auto}
.detail-id strong{display:block;font-size:17px;color:#142747;margin:0 0 3px}
.detail-id span{display:block;font-size:12px;color:var(--muted)}
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 18px;margin:0}
.detail-grid>div{min-width:0;padding-bottom:10px;border-bottom:1px dashed #e8eef8}
.d-label{display:block;font-size:10.5px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;color:var(--muted);margin-bottom:2px}
.d-value{display:block;font-size:13px;color:#142747;overflow-wrap:anywhere}
@media(max-width:980px){.main-nav{gap:12px}.main-nav a:nth-child(4){display:none}.stats-grid{grid-template-columns:1fr 1fr}.search-form{grid-template-columns:1fr 1fr}}
@media(max-width:820px){.main-nav{display:none}.head-inner{min-height:68px;justify-content:space-between}.hero-banner{padding:32px 0 56px}.hero-copy h1{font-size:26px}.hero-art{max-width:32%}.hero-inner{gap:20px}}
@media(max-width:640px){.wrap{width:calc(100% - 22px)}.brand img{height:35px}.brand-copy small{display:none}.login-pill{padding:8px 13px;font-size:12px}.hero-inner{display:block}.hero-art{display:none}.hero-banner{padding:28px 0 50px}.hero-copy h1{font-size:23px}.hero-copy p{font-size:13px}.hero-actions .btn{flex:1;justify-content:center}.quickbar{margin-top:-28px;padding:12px}.qb-note small{display:none}.qb-links{width:100%}.qb-link{flex:1;justify-content:center}.stats-grid{grid-template-columns:1fr 1fr;gap:10px;margin:16px 0 24px}.stat-card{padding:12px}.stat-card strong{font-size:19px}.search-form{grid-template-columns:1fr;padding:14px}.section-head h2{font-size:18px}.panel-head{padding:14px 15px}.cta-band{padding:20px}.cta-actions .btn{flex:1;justify-content:center}.footer-inner{display:block;text-align:center}.footer-brand{justify-content:center;margin-bottom:10px}.footer-nav{justify-content:center;margin:10px 0}.footer-tag{text-align:center}.detail-grid{grid-template-columns:1fr}.detail-top{flex-direction:column;align-items:center;text-align:center}.pager{justify-content:center}.pager-info{width:100%;text-align:center}}
@media print{.site-head,.hero-banner,.quickbar,.site-footer,.cta-band,.search-panel,.pager,.mini-select,.actions{display:none!important}body{background:#fff;background-image:none}.wrap{width:100%;max-width:none;margin:0}main{padding:0}.panel-card,.stat-card{box-shadow:none!important;border-color:#ccc!important}.table-wrap{overflow:visible!important}table{min-width:0!important}}
</style>
</head>
<body>
<header class="site-head"><div class="wrap head-inner"><a class="brand" href="../../../index.php" aria-label="Repdoc"><img src="../../../src/assets/image/logo.png" alt="Repdoc" width="120" height="40" decoding="async"><span class="brand-copy"><strong>Repdoc</strong><small>সনদপত্রের সহজ সমাধান</small></span></a><nav class="main-nav" aria-label="প্রধান মেনু"><a href="../../../index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>হোম</a><a href="../../bdris-tools/find/index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>জন্ম সার্চ</a><a class="active" href="index.php" aria-current="page"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>ভোটার সার্চ</a><a href="../../bdris-tools/index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg>BDRIS Tools</a></nav><a class="login-pill" href="../../bdris-tools/form.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>নতুন আবেদন</a></div></header>
<section class="hero-banner"><div class="wrap hero-inner"><div class="hero-copy"><h1>ভোটার তালিকা<br>রেকর্ড খুঁজুন</h1><p><?php echo fx_h($union); ?> ইউনিয়নের <?php echo fx_bn($listCount); ?>টি ভোটার তালিকা—<?php echo fx_bn($statRecords); ?> জন ভোটারের নাম, ভোটার নম্বর, পিতা-মাতার নাম বা জন্ম তারিখ দিয়ে খুঁজুন।</p><div class="hero-actions"><a class="btn btn-white" href="#search">সার্চ শুরু করুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a><a class="btn btn-clear" href="#results">ফলাফল দেখুন</a></div></div><svg class="hero-art" viewBox="0 0 300 140" fill="none" aria-hidden="true"><circle cx="150" cy="62" r="50" fill="rgba(255,255,255,.09)"/><rect x="80" y="20" width="110" height="110" rx="10" fill="#fff" opacity=".97"/><circle cx="113" cy="52" r="15" fill="#d9e7ff"/><path d="M89 101c0-13 11-21 24-21s24 8 24 21z" fill="#d9e7ff"/><rect x="146" y="38" width="32" height="6" rx="3" fill="#d9e7ff"/><rect x="146" y="52" width="26" height="5" rx="2.5" fill="#d9e7ff"/><rect x="146" y="64" width="30" height="5" rx="2.5" fill="#d9e7ff"/><rect x="146" y="76" width="22" height="5" rx="2.5" fill="#d9e7ff"/><circle cx="210" cy="58" r="33" fill="rgba(255,255,255,.14)" stroke="#fff" stroke-width="5"/><path d="m234 82 24 24" stroke="#fff" stroke-width="8" stroke-linecap="round"/><path d="M196 58h28M210 44v28" stroke="#fff" stroke-width="4" stroke-linecap="round"/></svg></div></section>
<div class="wrap"><div class="quickbar"><div class="qb-note"><span class="qb-badge"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span><div><strong><?php echo fx_bn($areaCount); ?>টি এলাকা, <?php echo fx_bn($listCount); ?>টি তালিকা</strong><small><?php echo fx_h($upazila . ', ' . $district); ?> — সংরক্ষিত ভোটার তালিকা আর্কাইভ</small></div></div><div class="qb-links"><a class="qb-link" href="../../bdris-tools/find/index.php">জন্ম সার্চ</a><a class="qb-link" href="../../bdris-tools/form.php">নতুন আবেদন</a><a class="qb-link" href="../../bdris-tools/saved.php">সংরক্ষিত</a><a class="qb-link primary" href="index.php">ভোটার সার্চ</a></div></div></div>
<main><div class="wrap">
<div class="stats-grid">
<div class="stat-card"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span><div><span>মোট ভোটার</span><strong id="statRecords"><?php echo fx_bn($statRecords); ?></strong></div></div>
<div class="stat-card birth"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg></span><div><span>পুরুষ</span><strong id="statMale"><?php echo fx_bn($statMale); ?></strong></div></div>
<div class="stat-card death"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/><path d="M12 12v6"/></svg></span><div><span>মহিলা</span><strong id="statFemale"><?php echo fx_bn($statFemale); ?></strong></div></div>
<div class="stat-card correction"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5V5a2 2 0 0 1 2-2h13v18H6a2 2 0 0 1-2-1.5z"/><path d="M9 7h6M9 11h6M9 15h4"/></svg></span><div><span>মোট পৃষ্ঠা</span><strong><?php echo fx_bn($statPages); ?></strong></div></div>
</div>
<section class="panel-card search-panel" id="search"><div class="panel-head"><div><span class="eyebrow">অনুসন্ধান</span><h2>ভোটার রেকর্ড খুঁজুন</h2><p>যতগুলো ঘর পূরণ করবেন, ফলাফল তত নির্দিষ্ট হবে</p></div></div>
<form class="search-form" id="searchForm" autocomplete="off">
<div class="field full"><label for="q">মূল অনুসন্ধান</label><input type="text" id="q" name="q" placeholder="নাম, ভোটার নম্বর, পিতা-মাতার নাম, পেশা বা ঠিকানা লিখুন"></div>
<div class="field"><label for="name">নাম</label><input type="text" id="name" name="name" placeholder="যেমন: ছায়দুজ্জামান"></div>
<div class="field"><label for="voter_no">ভোটার নম্বর</label><input type="text" id="voter_no" name="voter_no" inputmode="numeric" placeholder="যেমন: ১০১৮৬৬২১০৪০১"></div>
<div class="field"><label for="father">পিতার নাম</label><input type="text" id="father" name="father" placeholder="পিতার নাম"></div>
<div class="field"><label for="mother">মাতার নাম</label><input type="text" id="mother" name="mother" placeholder="মাতার নাম"></div>
<div class="field"><label for="dob">জন্ম তারিখ</label><input type="text" id="dob" name="dob" inputmode="numeric" placeholder="যেমন: ২২/০৬/১৯৭৮"></div>
<div class="field"><label for="gender">লিঙ্গ</label><select id="gender" name="gender"><option value="">সবাই</option><option value="MALE">পুরুষ</option><option value="FEMALE">মহিলা</option></select></div>
<div class="field"><label for="ward">ওয়ার্ড</label><input type="text" id="ward" name="ward" inputmode="numeric" placeholder="১–৯"></div>
<div class="field"><label for="area">এলাকা</label><input type="text" id="area" name="area" placeholder="যেমন: বাগবাড়ী"></div>
<div class="field"><label for="occupation">পেশা</label><input type="text" id="occupation" name="occupation" placeholder="যেমন: কৃষক"></div>
<div class="field"><label for="record_page">পৃষ্ঠা নম্বর</label><input type="text" id="record_page" name="record_page" inputmode="numeric" placeholder="তালিকার পৃষ্ঠা"></div>
<div class="form-actions"><button type="reset" class="btn btn-ghost">সব মুছুন</button><button type="submit" class="btn btn-main"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>খুঁজুন</button></div>
</form>
</section>
<section class="panel-card" id="results"><div class="panel-head"><div><span class="eyebrow">ফলাফল</span><h2 id="resultTitle">সার্চ ফলাফল</h2><p id="resultMeta">০ জন ভোটার</p></div><div class="actions"><label for="perPage" class="muted" style="font-size:11.5px">প্রতি পৃষ্ঠায়</label><select class="mini-select" id="perPage"><option value="20">২০</option><option value="50">৫০</option><option value="100">১০০</option></select><button type="button" class="btn btn-ghost" id="printBtn"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg>প্রিন্ট</button></div></div>
<div class="table-wrap"><table><thead><tr><th>ভোটার নম্বর</th><th>নাম</th><th>জন্ম তারিখ</th><th>লিঙ্গ</th><th>পিতা</th><th>মাতা</th><th>ওয়ার্ড</th><th>এলাকা</th><th></th></tr></thead><tbody id="resultBody"></tbody></table></div>
<div class="empty" id="resultEmpty" hidden><strong>কোনো রেকর্ড পাওয়া যায়নি</strong>অন্য নাম, ভোটার নম্বর বা তারিখ দিয়ে আবার চেষ্টা করুন।</div>
<div class="pager" id="pager" hidden><span class="pager-info" id="pagerInfo"></span><div class="pager-btns" id="pagerBtns"></div></div>
</section>
<section class="cta-band"><div><span class="eyebrow" style="background:rgba(255,255,255,.14);color:#fff">দরকারি লিংক</span><h2>রেকর্ড পেয়েছেন?</h2><p>জন্ম, মৃত্যু ও সংশোধন—সব আবেদন এক জায়গায় সম্পন্ন করুন।</p></div><div class="cta-actions"><a class="btn btn-white" href="../../bdris-tools/form.php">নতুন আবেদন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a><a class="btn btn-clear" href="../../bdris-tools/find/index.php">জন্ম সার্চ</a></div></section>
</div></main>
<footer class="site-footer"><div class="wrap footer-inner"><div class="footer-brand"><img src="../../../src/assets/image/logo.png" alt="Repdoc" width="114" height="38" loading="lazy"><div><strong>Repdoc</strong><small>ভোটার তালিকা অনুসন্ধান</small></div></div><nav class="footer-nav" aria-label="ফুটার মেনু"><a href="../../../index.php">হোম</a><a href="../../bdris-tools/find/index.php">জন্ম সার্চ</a><a href="../../bdris-tools/form.php">জন্ম নিবন্ধন</a><a href="../../bdris-tools/death.php">মৃত্যু নিবন্ধন</a><a href="../../bdris-tools/correction.php">সংশোধন আবেদন</a><a href="index.php">ভোটার সার্চ</a></nav><div class="footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div></div></footer>
<dialog class="detail-dialog" id="detailDialog"><div class="dialog-head"><h3 id="detailTitle">ভোটারের বিস্তারিত</h3><button type="button" class="dialog-close" id="detailClose" aria-label="বন্ধ করুন">×</button></div><div class="detail-body"><div class="detail-top" id="detailTop"></div><div class="detail-grid" id="detailGrid"></div></div></dialog>
<script>
(function () {
    var form = document.getElementById('searchForm');
    var results = document.getElementById('results');
    var body = document.getElementById('resultBody');
    var emptyBox = document.getElementById('resultEmpty');
    var pager = document.getElementById('pager');
    var pagerInfo = document.getElementById('pagerInfo');
    var pagerBtns = document.getElementById('pagerBtns');
    var resultTitle = document.getElementById('resultTitle');
    var resultMeta = document.getElementById('resultMeta');
    var perPage = document.getElementById('perPage');
    var dialog = document.getElementById('detailDialog');
    var detailTop = document.getElementById('detailTop');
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

    function gender(value, valueBn) {
        if (valueBn) { return valueBn; }
        var g = String(value || '').toUpperCase();
        if (g === 'MALE') { return 'পুরুষ'; }
        if (g === 'FEMALE') { return 'মহিলা'; }
        return show(value);
    }

    function dobEn(value) {
        var s = String(value === null || value === undefined ? '' : value).trim();
        if (s === '') { return ''; }
        s = s.replace(/[০-৯]/g, function (ch) { return String(ch.charCodeAt(0) - 2534); });
        var m = s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
        if (!m) { return s; }
        return m[3] + '-' + ('0' + m[2]).slice(-2) + '-' + ('0' + m[1]).slice(-2);
    }

    function photoUrl(path) {
        var p = String(path || '').trim();
        if (p === '') { return ''; }
        return 'photo.php?p=' + encodeURIComponent(p);
    }

    var searchKeys = ['q', 'name', 'voter_no', 'father', 'mother', 'dob', 'gender', 'ward', 'area', 'occupation', 'record_page', 'page', 'per_page', 'ajax'];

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
        pagerInfo.textContent = bn(from) + '–' + bn(to) + ' / ' + bn(total) + ' ভোটার';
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
        if (!rows.length) {
            body.innerHTML = '';
            emptyBox.hidden = false;
            return;
        }
        emptyBox.hidden = true;
        var html = '';
        rows.forEach(function (r, index) {
            html += '<tr>';
            html += '<td class="app">' + esc(show(r.voter_no)) + '</td>';
            html += '<td class="name">' + esc(show(r.name)) + '</td>';
            html += '<td class="muted">' + esc(dobEn(r.dob)) + '</td>';
            html += '<td>' + esc(gender(r.gender, r.gender_bn)) + '</td>';
            html += '<td>' + esc(show(r.father)) + '</td>';
            html += '<td>' + esc(show(r.mother)) + '</td>';
            html += '<td class="muted">' + esc(show(r.ward)) + '</td>';
            html += '<td class="muted">' + esc(show(r.area)) + '</td>';
            html += '<td><button type="button" class="row-link link-btn" data-detail="' + index + '">বিস্তারিত</button></td>';
            html += '</tr>';
        });
        body.innerHTML = html;
    }

    function setLoading(loading) {
        results.classList.toggle('results-loading', loading);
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
            resultMeta.textContent = bn(data.total) + ' জন ভোটার পাওয়া গেছে · ' + bn(data.took_ms) + ' মিলিসেকেন্ড';
            renderRows(lastResults);
            renderPager(Number(data.page) || 1, lastPages, Number(data.total) || 0);
        }).catch(function (error) {
            if (error && error.name === 'AbortError') { return; }
            lastResults = [];
            body.innerHTML = '';
            emptyBox.hidden = false;
            emptyBox.innerHTML = '<strong>অনুসন্ধান সম্পন্ন হয়নি</strong>' + esc(error.message || 'আবার চেষ্টা করুন।');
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
        var src = photoUrl(r.photo);
        var top = '<img class="detail-photo" src="' + esc(src) + '" alt="" onerror="this.style.visibility=\'hidden\'">';
        top += '<div class="detail-id"><strong>' + esc(show(r.name)) + '</strong><span>ভোটার নম্বর: ' + esc(show(r.voter_no)) + '</span><span>' + esc(show(r.area)) + ' · ওয়ার্ড ' + esc(show(r.ward)) + '</span></div>';
        detailTop.innerHTML = top;
        var fields = [
            ['ভোটার নম্বর', r.voter_no],
            ['এনআইডি', r.nid],
            ['নাম', r.name],
            ['পিতার নাম', r.father],
            ['মাতার নাম', r.mother],
            ['জন্ম তারিখ', dobEn(r.dob)],
            ['লিঙ্গ', gender(r.gender, r.gender_bn)],
            ['পেশা', r.occupation],
            ['ঠিকানা', r.address],
            ['ওয়ার্ড', r.ward],
            ['এলাকা', r.area],
            ['এলাকা নম্বর', r.area_no],
            ['ইউনিয়ন', r.union],
            ['উপজেলা', r.upazila],
            ['জেলা', r.district],
            ['প্রকাশের তারিখ', r.publish_date],
            ['ক্রমিক', r.serial_bn ? bn(r.serial_bn) : (r.serial ? bn(r.serial) : '')],
            ['তালিকার পৃষ্ঠা', r.page ? bn(r.page) : ''],
            ['কলাম', r.column ? bn(r.column) : '']
        ];
        var html = '';
        fields.forEach(function (f) {
            html += '<div><span class="d-label">' + esc(f[0]) + '</span><span class="d-value">' + esc(show(f[1])) + '</span></div>';
        });
        detailGrid.innerHTML = html;
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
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

    function resetResults() {
        lastResults = [];
        lastPage = 1;
        lastPages = 0;
        searched = false;
        body.innerHTML = '';
        emptyBox.hidden = false;
        emptyBox.innerHTML = '<strong>অনুসন্ধান শুরু করুন</strong>নাম, ভোটার নম্বর বা জন্ম তারিখ দিয়ে খুঁজুন।';
        resultTitle.textContent = 'সার্চ ফলাফল';
        resultMeta.textContent = '০ জন ভোটার';
        pager.hidden = true;
    }

    form.addEventListener('reset', function () {
        window.setTimeout(resetResults, 0);
    });

    perPage.addEventListener('change', function () {
        if (searched) { search(1); }
    });

    pagerBtns.addEventListener('click', function (event) {
        var button = event.target.closest('button[data-page]');
        if (!button || button.disabled) { return; }
        search(Number(button.getAttribute('data-page')));
        document.getElementById('results').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    body.addEventListener('click', function (event) {
        var button = event.target.closest('button[data-detail]');
        if (!button) { return; }
        openDetail(Number(button.getAttribute('data-detail')));
    });

    detailClose.addEventListener('click', function () {
        dialog.close();
    });

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) { dialog.close(); }
    });

    printBtn.addEventListener('click', function () {
        window.print();
    });

    prefill();
    resetResults();
})();
</script>
</body>
</html>
