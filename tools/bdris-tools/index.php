<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

require __DIR__ . '/guard.php';

function ix_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ix_bn($v): string
{
    return strtr((string)$v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function ix_apps(): array
{
    $dir = __DIR__ . '/cache/apps/';
    $rows = [];
    $index = $dir . 'index.json';
    if (is_file($index)) {
        $data = json_decode((string)@file_get_contents($index), true);
        if (is_array($data)) {
            foreach ($data as $key => $row) {
                if (!is_array($row)) {
                    continue;
                }
                $row['key'] = (string)($row['key'] ?? $key);
                $rows[] = $row;
            }
        }
    }
    if (!$rows) {
        foreach (glob($dir . '*.json') ?: [] as $file) {
            if (basename($file) === 'index.json') {
                continue;
            }
            $row = json_decode((string)@file_get_contents($file), true);
            if (!is_array($row)) {
                continue;
            }
            $row['key'] = preg_replace('/\.json$/', '', basename($file));
            $rows[] = $row;
        }
    }
    usort($rows, function ($a, $b) {
        return strcmp((string)($b['submitted_iso'] ?? $b['submitted_at'] ?? ''), (string)($a['submitted_iso'] ?? $a['submitted_at'] ?? ''));
    });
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
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0b57d0">
<title>Repdoc — জন্ম, মৃত্যু ও সংশোধন আবেদন</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--blue:#0b57d0;--blue-dark:#093b9c;--blue-deep:#061c54;--blue-soft:#eef4ff;--ink:#12233f;--muted:#66758c;--line:#dfe7f2;--surface:#fff;--page:#f4f7fc;--green:#12a065;--orange:#d38212;--radius:16px;--shadow:0 12px 32px -24px rgba(16,48,110,.35);--font-bn:'Anek Bangla','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif;--font-en:'Inter',system-ui,-apple-system,'Segoe UI',sans-serif}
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
.hero-banner{background:linear-gradient(112deg,#083ea9 0%,#0b57d0 55%,#1d7ae6 100%);color:#fff;padding:46px 0 68px;position:relative;overflow:hidden}
.hero-banner:before{content:"";position:absolute;inset:0;background:radial-gradient(420px 220px at 80% -20%,rgba(255,255,255,.22),transparent 70%),radial-gradient(300px 200px at 12% 120%,rgba(0,20,80,.28),transparent 70%)}
.hero-inner{display:flex;align-items:center;justify-content:space-between;gap:28px;position:relative;z-index:1}
.hero-copy h1{font-size:34px;line-height:1.32;margin:0 0 8px;font-weight:700;letter-spacing:-.3px}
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
.quick-search{display:flex;align-items:center;gap:4px;flex:1 1 250px;min-width:200px;max-width:350px;background:#f8fbff;border:1px solid #d5e2f6;border-radius:999px;padding:3px 3px 3px 14px;transition:border-color .15s,box-shadow .15s,background .15s}
.quick-search:focus-within{background:#fff;border-color:#8db4ea;box-shadow:0 0 0 3px rgba(11,87,208,.12)}
.quick-search input{flex:1;min-width:0;border:0;background:transparent;font-family:inherit;font-size:12.5px;color:var(--ink);outline:none;padding:6px 0}
.quick-search input::placeholder{color:#9aa8bd}
.quick-search button{display:inline-flex;align-items:center;gap:5px;border:1px solid var(--blue);background:var(--blue);color:#fff;border-radius:999px;padding:7px 12px;font-family:inherit;font-size:12px;font-weight:600;cursor:pointer;white-space:nowrap}
.quick-search button:hover{background:#0d5edc}
.quick-search .ico{width:13px;height:13px}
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
.service-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
.service-card{position:relative;display:flex;gap:14px;background:#fff;border:1px solid var(--line);border-radius:17px;padding:18px;text-decoration:none;color:inherit;box-shadow:var(--shadow);overflow:hidden;transition:transform .16s,box-shadow .16s,border-color .16s}
.service-card:hover{transform:translateY(-2px);border-color:#b8ccec;box-shadow:0 22px 42px -32px rgba(16,48,110,.55);color:inherit}
.service-card:before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:var(--blue)}
.service-card.birth:before{background:#12a065}
.service-card.death:before{background:#d38212}
.service-card.correction:before{background:#0b57d0}
.service-card.search:before{background:#0f8a7a}
.service-icon{width:46px;height:46px;border-radius:13px;background:var(--blue-soft);color:var(--blue);display:grid;place-items:center;flex:0 0 auto}
.service-card.birth .service-icon{background:#eaf8f1;color:#0a8a57}
.service-card.death .service-icon{background:#fdf3e7;color:#b87412}
.service-card.correction .service-icon{background:#eef4ff;color:#0b57d0}
.service-card.search .service-icon{background:#e9f7f4;color:#0f8a7a}
.service-icon .ico{width:22px;height:22px}
.service-body{min-width:0;flex:1}
.service-kicker{display:block;font-size:10.5px;font-weight:700;letter-spacing:.5px;color:var(--muted);text-transform:uppercase}
.service-body h3{font-size:16px;margin:3px 0 5px;color:#12233f}
.service-body p{margin:0;font-size:12px;line-height:1.6;color:var(--muted)}
.service-foot{display:inline-flex;align-items:center;gap:5px;margin-top:11px;font-size:12px;font-weight:600;color:var(--blue)}
.service-foot .ico{width:13px;height:13px}
.feature-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.feature-card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px;box-shadow:var(--shadow)}
.feature-card .feature-ico{width:36px;height:36px;border-radius:10px;background:var(--blue-soft);color:var(--blue);display:grid;place-items:center;margin-bottom:10px}
.feature-card .feature-ico .ico{width:18px;height:18px}
.feature-card h3{font-size:13.5px;margin:0 0 4px;color:#142747}
.feature-card p{margin:0;font-size:11.5px;line-height:1.6;color:var(--muted)}
.steps{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;list-style:none;margin:0;padding:0}
.steps li{position:relative;background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px;box-shadow:var(--shadow)}
.steps li:after{content:"";position:absolute;top:28px;right:-9px;width:12px;height:2px;background:#dbe5f3}
.steps li:last-child:after{display:none}
.step-no{display:inline-grid;place-items:center;width:27px;height:27px;border-radius:50%;background:linear-gradient(160deg,#1a73e8,#0b57d0);color:#fff;font-family:var(--font-en);font-size:12px;font-weight:700;margin-bottom:8px;box-shadow:0 6px 12px -8px rgba(11,87,208,.9)}
.steps h3{font-size:13.5px;margin:0 0 4px;color:#142747}
.steps p{margin:0;font-size:11.5px;line-height:1.6;color:var(--muted)}
.panel-card{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow);overflow:hidden;margin-bottom:28px}
.panel-head{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:16px 18px;border-bottom:1px solid #eef3fa;background:linear-gradient(180deg,#fbfdff,#f7faff)}
.panel-head h2{font-size:15.5px;margin:0;color:#142747}
.panel-head p{margin:2px 0 0;font-size:11.5px;color:var(--muted)}
.panel-head .actions{margin:0}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:12.5px;min-width:720px}
thead th{background:#eef4ff;color:#284a82;text-align:left;font-size:11.5px;letter-spacing:.2px;padding:11px 12px;border-bottom:1px solid #dce7f6;white-space:nowrap}
tbody td{padding:11px 12px;border-bottom:1px solid #eef3fa;vertical-align:top}
tbody tr:last-child td{border-bottom:0}
tbody tr:hover{background:#f8fbff}
td.app{font-weight:700;color:#0b3fae;font-family:var(--font-en)}
td.name{font-weight:600}
.muted{color:var(--muted)}
.badge{display:inline-block;font-size:10.5px;font-weight:700;line-height:1;border-radius:999px;padding:4px 8px;letter-spacing:.2px}
.badge.birth{background:#eaf3ee;color:#0a5a3f}
.badge.death{background:#fdf0e6;color:#8a4b16}
.badge.correction{background:#e8f0fa;color:#1d4f8a}
.row-link{font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap;color:var(--blue)}
.empty{padding:28px 18px;text-align:center;color:var(--muted);font-size:12.5px}
.cta-band{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;background:linear-gradient(112deg,#072c78,#0a3a9e 60%,#0b4bb8);color:#fff;border-radius:18px;padding:24px 26px;margin:0 0 28px;box-shadow:0 22px 44px -30px rgba(6,28,84,.75)}
.cta-band:after{content:"";position:absolute;right:-70px;top:-90px;width:260px;height:260px;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,.16),transparent 62%)}
.cta-band>div{position:relative;z-index:1}
.cta-band h2{font-size:21px;margin:4px 0 5px}
.cta-band p{margin:0;color:#d7e5ff;font-size:12.5px}
.cta-actions{display:flex;gap:9px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;border:1px solid transparent;border-radius:999px;padding:10px 16px;font-family:inherit;font-size:12.5px;font-weight:600;line-height:1;cursor:pointer;text-decoration:none;transition:background .15s,border-color .15s,box-shadow .15s,transform .06s}
.btn:active{transform:translateY(1px)}
.btn-main{background:linear-gradient(180deg,#1a73e8,#0b57d0);border-color:#0b57d0;color:#fff;box-shadow:0 10px 20px -14px rgba(11,87,208,.9)}
.btn-main:hover{background:linear-gradient(180deg,#2b82f0,#0d5edc);color:#fff}
.btn-ghost{background:#fff;border-color:#cfdcf0;color:#153a7a;box-shadow:0 1px 2px rgba(15,40,80,.04)}
.btn-ghost:hover{background:#f5f9ff;border-color:#b8ccec;color:#0b3fae}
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
@media(max-width:980px){.main-nav{gap:12px}.main-nav a:nth-child(4){display:none}.stats-grid{grid-template-columns:1fr 1fr}.feature-grid{grid-template-columns:1fr 1fr}.steps{grid-template-columns:1fr 1fr}.steps li:after{display:none}.service-grid{grid-template-columns:1fr 1fr}.service-card{max-width:none}}
@media(max-width:820px){.main-nav{display:none}.head-inner{min-height:68px;justify-content:space-between}.hero-banner{padding:34px 0 58px}.hero-copy h1{font-size:27px}.hero-art{max-width:32%}.hero-inner{gap:20px}}
@media(max-width:640px){.wrap{width:calc(100% - 22px)}.brand img{height:35px}.brand-copy small{display:none}.login-pill{padding:8px 13px;font-size:12px}.hero-inner{display:block}.hero-art{display:none}.hero-banner{padding:28px 0 50px}.hero-copy h1{font-size:23px}.hero-copy p{font-size:13px}.hero-actions .btn{flex:1;justify-content:center}.quickbar{margin-top:-28px;padding:12px}.qb-note small{display:none}.qb-links{width:100%}.qb-link{flex:1;justify-content:center}.quick-search{flex:1 1 100%;max-width:none;width:100%}.stats-grid{grid-template-columns:1fr 1fr;gap:10px;margin:16px 0 24px}.stat-card{padding:12px}.stat-card strong{font-size:19px}.feature-grid,.steps,.service-grid{grid-template-columns:1fr}.section-head h2{font-size:18px}.panel-head{padding:14px 15px}.cta-band{padding:20px}.cta-actions .btn{flex:1;justify-content:center}.footer-inner{display:block;text-align:center}.footer-brand{justify-content:center;margin-bottom:10px}.footer-nav{justify-content:center;margin:10px 0}.footer-tag{text-align:center}}
@media print{:root{--font-bn:'Hind Siliguri','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif}.site-head,.hero-banner,.quickbar,.site-footer,.cta-band,.actions{display:none!important}body{background:#fff;background-image:none}.wrap{width:100%;max-width:none;margin:0}main{padding:0}.service-card,.feature-card,.steps li,.panel-card,.stat-card{box-shadow:none!important;border-color:#ccc!important}.table-wrap{overflow:visible!important}table{min-width:0!important}}
</style>
</head>
<body>
<?php require __DIR__ . '/marquee.php'; ?>
<header class="site-head"><div class="wrap head-inner"><a class="brand" href="index.php" aria-label="Repdoc"><img src="assets/repdoc/logo.png" alt="Repdoc" width="120" height="40" decoding="async"><span class="brand-copy"><strong>Repdoc</strong><small>সনদপত্রের সহজ সমাধান</small></span></a><nav class="main-nav" aria-label="প্রধান মেনু"><a class="active" href="index.php" aria-current="page"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>হোম</a><a href="saved.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg>সংরক্ষিত আবেদন</a><a href="find/index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M8 11h6"/></svg>জন্ম সার্চ</a><a href="death.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>মৃত্যু নিবন্ধন</a><a href="correction.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>সংশোধন আবেদন</a></nav><a class="login-pill" href="form.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>নতুন আবেদন</a></div></header>
<section class="hero-banner"><div class="wrap hero-inner"><div class="hero-copy"><h1>সনদপত্রের জন্য<br>আবেদন করুন</h1><p>জন্ম, মৃত্যু ও সংশোধন—সব আবেদন এক জায়গায়। সহজ ফর্ম, নিরাপদ সংযুক্তি এবং সংরক্ষিত রেকর্ডের সম্পূর্ণ ব্যবস্থাপনা।</p><div class="hero-actions"><a class="btn btn-white" href="form.php">জন্ম নিবন্ধন শুরু করুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a><a class="btn btn-clear" href="saved.php">সংরক্ষিত আবেদন</a></div></div><svg class="hero-art" viewBox="0 0 300 140" fill="none" aria-hidden="true"><path d="M18 121h264" stroke="rgba(255,255,255,.35)" stroke-width="2" stroke-linecap="round"/><path d="M36 121V78l22-13 22 13v43M46 121V92h24v29M88 121V66l18-10 18 10v55M96 121V92h20v29M188 121V84l16-9 16 9v37M196 121V98h16v23" stroke="rgba(255,255,255,.3)" stroke-width="2"/><rect x="118" y="14" width="92" height="112" rx="8" fill="#fff" opacity=".97"/><rect x="132" y="31" width="64" height="7" rx="3.5" fill="#d9e7ff"/><rect x="132" y="47" width="49" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="60" width="64" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="73" width="57" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="86" width="40" height="6" rx="3" fill="#d9e7ff"/><circle cx="230" cy="82" r="28" fill="#12a065"/><path d="m217 82 9 9 17-18" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/></svg></div></section>
<div class="wrap"><div class="quickbar"><div class="qb-note"><span class="qb-badge"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v2a1 1 0 0 0 1 1h2l4 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M16 9a4 4 0 0 1 0 6"/><path d="M19 6a8 8 0 0 1 0 12"/></svg></span><div><strong>আপনার প্রয়োজনীয় সেবা বেছে নিন</strong><small>জন্ম, মৃত্যু ও সংশোধন আবেদন এক জায়গায়</small></div></div><form class="quick-search" action="find/index.php" method="get" role="search"><input type="search" name="q" placeholder="নাম বা নিবন্ধন নম্বর..." aria-label="জন্ম রেকর্ড খুঁজুন"><button type="submit"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>খুঁজুন</button></form><div class="qb-links"><a class="qb-link primary" href="form.php">জন্ম নিবন্ধন</a><a class="qb-link" href="death.php">মৃত্যু নিবন্ধন</a><a class="qb-link" href="correction.php">সংশোধন</a><a class="qb-link" href="find/index.php">জন্ম সার্চ</a></div></div></div>
<main><div class="wrap">
<div class="stats-grid">
<div class="stat-card"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg></span><div><span>মোট সংরক্ষিত</span><strong><?php echo ix_bn($total); ?></strong></div></div>
<div class="stat-card birth"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.5-7-10a7 7 0 0 1 14 0c0 5.5-7 10-7 10Z"/><circle cx="12" cy="11" r="2.5"/></svg></span><div><span>জন্ম নিবন্ধন</span><strong><?php echo ix_bn($birthCount); ?></strong></div></div>
<div class="stat-card death"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg></span><div><span>মৃত্যু নিবন্ধন</span><strong><?php echo ix_bn($deathCount); ?></strong></div></div>
<div class="stat-card correction"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 20 9-9-4-4-9 9-1 5z"/><path d="m14 8 4 4"/></svg></span><div><span>সংশোধন আবেদন</span><strong><?php echo ix_bn($correctionCount); ?></strong></div></div>
</div>
<section class="section"><div class="section-head"><div><span class="eyebrow">আমাদের সেবা</span><h2>কোন সেবা প্রয়োজন?</h2><p>প্রয়োজনীয় আবেদন বেছে নিন এবং সরাসরি ফর্ম পূরণ শুরু করুন।</p></div><a class="btn btn-ghost" href="saved.php">সব আবেদন দেখুন</a></div>
<div class="service-grid">
<a class="service-card birth" href="form.php"><span class="service-icon"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.5-7-10a7 7 0 0 1 14 0c0 5.5-7 10-7 10Z"/><circle cx="12" cy="11" r="2.5"/></svg></span><span class="service-body"><span class="service-kicker">নতুন আবেদন</span><h3>জন্ম নিবন্ধন</h3><p>শিশুর তথ্য, পিতা-মাতা, ঠিকানা ও সংযুক্তিসহ জন্ম সনদের আবেদন সম্পন্ন করুন।</p><span class="service-foot">ফর্ম পূরণ করুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></span></span></a>
<a class="service-card death" href="death.php"><span class="service-icon"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg></span><span class="service-body"><span class="service-kicker">নতুন আবেদন</span><h3>মৃত্যু নিবন্ধন</h3><p>মৃত ব্যক্তির তথ্য, মৃত্যুর তারিখ ও প্রয়োজনীয় কাগজপত্রসহ নিবন্ধন করুন।</p><span class="service-foot">ফর্ম পূরণ করুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></span></span></a>
<a class="service-card search" href="find/index.php"><span class="service-icon"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M8 11h6"/></svg></span><span class="service-body"><span class="service-kicker">রেকর্ড আর্কাইভ</span><h3>জন্ম রেকর্ড অনুসন্ধান</h3><p>পুরনো জন্ম নিবন্ধন বইয়ে নাম, নিবন্ধন নম্বর বা পিতা-মাতার নাম দিয়ে রেকর্ড খুঁজুন।</p><span class="service-foot">রেকর্ড খুঁজুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></span></span></a>
<a class="service-card correction" href="correction.php"><span class="service-icon"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 20 9-9-4-4-9 9-1 5z"/><path d="m14 8 4 4"/></svg></span><span class="service-body"><span class="service-kicker">বর্তমান সনদ</span><h3>সংশোধন আবেদন</h3><p>নাম, জন্ম তারিখ বা অন্যান্য তথ্য সংশোধনের জন্য আবেদন জমা দিন।</p><span class="service-foot">আবেদন করুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></span></span></a>
</div></section>
<section class="section"><div class="section-head"><div><span class="eyebrow">কেন Repdoc</span><h2>সহজ, নিরাপদ ও সংরক্ষিত</h2><p>আবেদনের প্রতিটি ধাপে সহায়তা, নিরাপদ ফাইল সংযুক্তি এবং পরে ব্যবহারের জন্য রেকর্ড।</p></div></div>
<div class="feature-grid">
<div class="feature-card"><span class="feature-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h10"/></svg></span><h3>সহজ ধাপে ফর্ম</h3><p>স্পষ্ট বিভাগে সাজানো ফর্ম, যাচাই ও পর্যালোচনা একসাথে।</p></div>
<div class="feature-card"><span class="feature-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span><h3>নিরাপদ যাচাই</h3><p>মোবাইল ওটিপি যাচাই এবং সুরক্ষিত ফাইল আপলোড ব্যবস্থা।</p></div>
<div class="feature-card"><span class="feature-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg></span><h3>সংরক্ষিত রেকর্ড</h3><p>সফল আবেদনপত্র ও বিস্তারিত তথ্য পরে দেখার সুবিধা।</p></div>
<div class="feature-card"><span class="feature-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg></span><h3>প্রিন্ট ও PDF</h3><p>আবেদনপত্র প্রিন্ট করুন অথবা PDF হিসেবে সংরক্ষণ করুন।</p></div>
</div></section>
<section class="section"><div class="section-head"><div><span class="eyebrow">প্রক্রিয়া</span><h2>আবেদন করবেন যেভাবে</h2><p>মাত্র কয়েকটি ধাপে আবেদন সম্পন্ন করুন।</p></div></div>
<ol class="steps">
<li><span class="step-no">১</span><h3>সেবা নির্বাচন</h3><p>জন্ম, মৃত্যু বা সংশোধন—প্রয়োজনীয় আবেদন বেছে নিন।</p></li>
<li><span class="step-no">২</span><h3>তথ্য পূরণ</h3><p>নির্দেশনা অনুযায়ী সঠিক তথ্য ও সংযুক্তি দিন।</p></li>
<li><span class="step-no">৩</span><h3>যাচাই ও জমা</h3><p>মোবাইল ওটিপি যাচাই করে আবেদন জমা দিন।</p></li>
<li><span class="step-no">৪</span><h3>সংরক্ষণ ও প্রিন্ট</h3><p>সফল আবেদন সংরক্ষণ করুন এবং প্রিন্ট বা PDF নিন।</p></li>
</ol></section>
<section class="panel-card"><div class="panel-head"><div><span class="eyebrow">সংরক্ষিত</span><h2>সাম্প্রতিক আবেদন</h2><p>সর্বশেষ জমা হওয়া আবেদনের সারসংক্ষেপ</p></div><div class="actions"><a class="btn btn-ghost" href="saved.php">সব দেখুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a></div></div>
<?php if ($recent) { ?>
<div class="table-wrap"><table><thead><tr><th>আবেদন নম্বর</th><th>নাম</th><th>ধরন</th><th>জমার সময়</th><th>কার্যালয়</th><th></th></tr></thead><tbody>
<?php foreach ($recent as $row) { $kind = (string)($row['kind'] ?? 'birth'); $name = trim((string)($row['name_bn'] ?? $row['name_en'] ?? '')); ?>
<tr><td class="app"><?php echo ix_h((string)($row['application'] ?? '—')); ?></td><td class="name"><?php echo ix_h($name !== '' ? $name : '—'); ?></td><td><span class="badge <?php echo ix_h($kindClass($kind)); ?>"><?php echo ix_h($kindLabel($kind)); ?></span></td><td class="muted"><?php echo ix_h((string)($row['submitted_at'] ?? '—')); ?></td><td class="muted"><?php echo ix_h((string)($row['office'] ?? '—')); ?></td><td><a class="row-link" href="<?php echo ix_h($appLink($row)); ?>">বিস্তারিত</a></td></tr>
<?php } ?>
</tbody></table></div>
<?php } else { ?>
<div class="empty">এখনো কোনো আবেদন সংরক্ষিত হয়নি। প্রথম আবেদন সম্পন্ন করলে এখানে দেখা যাবে।</div>
<?php } ?>
</section>
<section class="cta-band"><div><span class="eyebrow" style="background:rgba(255,255,255,.14);color:#fff">শুরু করুন</span><h2>আজই আপনার আবেদন সম্পন্ন করুন</h2><p>জন্ম নিবন্ধন, মৃত্যু নিবন্ধন ও সংশোধন—সবকিছু এক জায়গায়।</p></div><div class="cta-actions"><a class="btn btn-white" href="form.php">নতুন আবেদন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a><a class="btn btn-clear" href="saved.php">সংরক্ষিত আবেদন</a></div></section>
</div></main>
<footer class="site-footer"><div class="wrap footer-inner"><div class="footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" width="114" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS আবেদন ব্যবস্থাপনা</small></div></div><nav class="footer-nav" aria-label="ফুটার মেনু"><a href="index.php">হোম</a><a href="saved.php">সংরক্ষিত আবেদন</a><a href="form.php">জন্ম নিবন্ধন</a><a href="death.php">মৃত্যু নিবন্ধন</a><a href="correction.php">সংশোধন আবেদন</a><a href="find/index.php">জন্ম সার্চ</a></nav><div class="footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div></div></footer>
</body>
</html>
