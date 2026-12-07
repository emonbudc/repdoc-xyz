<?php
defined('FF_CACHE') || define('FF_CACHE', __DIR__ . '/cache/');
ini_set('display_errors', '0');
error_reporting(E_ALL);

require __DIR__ . '/guard.php';

$svAjax = (string)($_GET['ajax'] ?? '') === '1';

function sv_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sv_num($v): string
{
    return strtr((string)$v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function sv_apps_dir(): string
{
    $dir = FF_CACHE . 'apps/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

function sv_app_time(array $row): int
{
    $iso = trim((string)($row['submitted_iso'] ?? ''));
    if ($iso !== '') {
        $t = strtotime($iso);
        if ($t !== false) {
            return $t;
        }
    }
    $txt = trim((string)($row['submitted_at'] ?? ''));
    if ($txt !== '') {
        $dt = DateTime::createFromFormat('d/m/Y, h:i A', $txt);
        if ($dt instanceof DateTime) {
            return $dt->getTimestamp();
        }
    }
    $file = sv_apps_dir() . (string)($row['file'] ?? '');
    return is_file($file) ? (int)filemtime($file) : 0;
}

function sv_row_from_details(array $d): array
{
    return [
        'kind' => (string)($d['kind'] ?? 'birth'),
        'user_id' => (int)($d['user_id'] ?? 0),
        'user_name' => (string)($d['user_name'] ?? ''),
        'application' => (string)($d['application'] ?? ''),
        'submitted_at' => (string)($d['submitted_at'] ?? ''),
        'submitted_iso' => (string)($d['submitted_iso'] ?? ''),
        'office' => (string)($d['office'] ?? ''),
        'office_union_id' => (int)($d['office_union_id'] ?? 0),
        'office_union_bn' => (string)($d['office_union_bn'] ?? ''),
        'deadline' => (string)($d['deadline'] ?? ''),
        'live' => !empty($d['live']),
        'live_application_no' => (string)($d['live_application_no'] ?? ''),
        'name_bn' => (string)($d['name_bn'] ?? ''),
        'name_en' => (string)($d['name_en'] ?? ''),
        'dob' => (string)($d['dob'] ?? ''),
        'dod' => (string)($d['dod'] ?? ''),
        'cause' => (string)($d['cause'] ?? ''),
        'gender' => (string)($d['gender'] ?? ''),
        'phone' => (string)($d['phone'] ?? ''),
        'email' => (string)($d['email'] ?? ''),
        'correction_type' => (string)($d['correction_type'] ?? ''),
        'corrected_name_bn' => (string)($d['corrected_name_bn'] ?? ''),
        'corrected_name_en' => (string)($d['corrected_name_en'] ?? ''),
        'corrected_dob' => (string)($d['corrected_dob'] ?? ''),
        'address_correction' => !empty($d['address_correction']),
        'corrected_birth_place_ward' => (string)($d['corrected_birth_place_ward'] ?? ''),
        'corrected_birth_place_village' => (string)($d['corrected_birth_place_village'] ?? ''),
        'corrected_birth_place_village_en' => (string)($d['corrected_birth_place_village_en'] ?? ''),
        'perm_present_correction' => !empty($d['perm_present_correction']),
        'corrected_perm_ward' => (string)($d['corrected_perm_ward'] ?? ''),
        'corrected_perm_village' => (string)($d['corrected_perm_village'] ?? ''),
        'corrected_perm_village_en' => (string)($d['corrected_perm_village_en'] ?? ''),
        'file' => '',
    ];
}

function sv_split_addr(string $addr): array
{
    return array_values(array_filter(array_map('trim', explode(',', $addr)), 'strlen'));
}

function sv_addr_chain(string $addr): array
{
    $p = sv_split_addr($addr);
    $last = $p ? mb_strtolower((string)end($p)) : '';
    if ($last === 'বাংলাদেশ' || $last === 'bangladesh') {
        array_pop($p);
    }
    $last = $p ? (string)end($p) : '';
    if ($last !== '' && preg_match('/(বিভাগ|division)\s*$/iu', $last)) {
        array_pop($p);
    }
    return $p;
}

function sv_print_relation(string $label): string
{
    return [
        'পিতা' => 'Father',
        'মাতা' => 'Mother',
        'নিজ' => 'Self',
        'দাদা' => 'PaternalGrandfather',
        'দাদি' => 'PaternalGrandmother',
        'নানা' => 'MaternalGrandfather',
        'নানি' => 'MaternalGrandmother',
        'অভিভাবক' => 'Guardian',
        'অন্যান্য' => 'Others',
    ][$label] ?? '';
}

function sv_apps_index(bool $all = false): array
{
    $dir = sv_apps_dir();
    $items = [];
    $p = $dir . 'index.json';
    if (is_file($p)) {
        $j = json_decode((string)@file_get_contents($p), true);
        if (is_array($j)) {
            foreach ($j as $key => $row) {
                if (!is_array($row)) {
                    continue;
                }
                $row['key'] = (string)$key;
                $items[] = $row;
            }
        }
    }
    if (!$items) {
        foreach (glob($dir . '*.json') ?: [] as $file) {
            $name = basename($file);
            if ($name === 'index.json') {
                continue;
            }
            $d = json_decode((string)@file_get_contents($file), true);
            if (!is_array($d)) {
                continue;
            }
            $row = sv_row_from_details($d);
            $row['key'] = preg_replace('/\.json$/', '', $name);
            $row['file'] = $name;
            $items[] = $row;
        }
    }
    foreach ($items as &$it) {
        $it['kind'] = (string)($it['kind'] ?? 'birth');
        $it['time'] = sv_app_time($it);
        $it['key'] = (string)($it['key'] ?? '');
    }
    unset($it);
    usort($items, function ($a, $b) {
        return (int)$b['time'] <=> (int)$a['time'];
    });
    // Per-user scoping: by default this page lists only the signed-in
    // user's own applications. Admin "all" mode ($all — requested via
    // ?view=all, honoured only for admins by the caller) skips the
    // filter so the admin can review every user's applications here.
    if ($all) {
        return $items;
    }
    $myId = bt_my_user_id();
    $items = array_values(array_filter($items, function ($it) use ($myId) {
        return (int)($it['user_id'] ?? 0) === $myId;
    }));
    return $items;
}

function sv_app_load(string $key): ?array
{
    if ($key === 'index' || !preg_match('/^[0-9A-Za-z_-]+$/', $key)) {
        return null;
    }
    $p = sv_apps_dir() . $key . '.json';
    if (!is_file($p)) {
        return null;
    }
    $j = json_decode((string)@file_get_contents($p), true);
    if (!is_array($j)) {
        return null;
    }
    // Ownership: only the owner may open a saved application. The one
    // exception is an admin arriving from the Tool Manager with
    // admin_view=1 (view/print review of another user's application).
    if ((int)($j['user_id'] ?? 0) !== bt_my_user_id()) {
        if (!(is_admin() && (string)($_GET['admin_view'] ?? '') === '1')) {
            return null;
        }
    }
    return $j;
}

function sv_icon(string $name): string
{
    $paths = [
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'speaker' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l4 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M16 9a4 4 0 0 1 0 6"/><path d="M19 6a8 8 0 0 1 0 12"/>',
        'doc' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/>',
        'check' => '<path d="m20 6-11 11-5-5"/>',
        'arrow' => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
    ];
    $path = $paths[$name] ?? '';
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

function sv_ajax_out(string $title, string $main, string $typeLinks, bool $print = false, string $layout = 'report'): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'title' => $title,
        'main' => $main,
        'typeLinks' => $typeLinks,
        'print' => $print,
        'layout' => $layout === 'detail' ? 'detail' : 'report',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sv_page_open(string $title, string $layout = 'report', string $quickLinks = ''): void
{
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    $safeTitle = sv_h($title);
    $layout = $layout === 'detail' ? 'detail' : 'report';
    $icoHome = sv_icon('home');
    $icoSaved = sv_icon('file');
    $icoPlus = sv_icon('plus');
    $icoUser = sv_icon('user');
    $icoSpeaker = sv_icon('speaker');
    $icoDoc = sv_icon('doc');
    $icoArrow = sv_icon('arrow');
    $icoCheck = sv_icon('check');
    if ($quickLinks === '') {
        $quickLinks = '<a class="qb-link primary" href="form.php">' . $icoPlus . 'জন্ম নিবন্ধন</a><a class="qb-link" href="death.php">' . $icoDoc . 'মৃত্যু নিবন্ধন</a><a class="qb-link" href="correction.php">' . $icoArrow . 'সংশোধন</a>';
    }
    // Announcement marquee — full-page render only; the ajax path
    // (sv_ajax_out JSON) never reaches this function.
    ob_start();
    require __DIR__ . '/marquee.php';
    $mqHtml = (string)ob_get_clean();
    echo <<<HTML
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0b57d0">
<title>{$safeTitle}</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--blue:#0b57d0;--blue-dark:#093b9c;--blue-deep:#061c54;--blue-soft:#eef4ff;--ink:#12233f;--muted:#66758c;--line:#dfe7f2;--surface:#fff;--page:#f4f7fc;--green:#12a065;--radius:16px;--shadow:0 12px 32px -24px rgba(16,48,110,.35);--font-bn:'Anek Bangla','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif;--font-en:'Inter',system-ui,-apple-system,'Segoe UI',sans-serif}
*{box-sizing:border-box}
body{margin:0;background:var(--page);color:var(--ink);font-family:var(--font-bn);font-size:14px;line-height:1.55}
a{color:var(--blue)}
.wrap{width:min(1120px,calc(100% - 32px));margin:0 auto}
.ico{width:15px;height:15px;flex:0 0 auto;display:inline-block;vertical-align:-2px}
.top{background:#fff;border-bottom:1px solid #e8eef8;position:relative;z-index:3}
.head-inner{display:flex;align-items:center;gap:24px;min-height:76px}
.brand{display:flex;align-items:center;gap:11px;text-decoration:none;flex-shrink:0}
.brand-box{display:flex;flex-direction:column;gap:1px}
.brand img{height:40px;width:auto;display:block}
.brand small{font-size:10px;color:#6c7c94;letter-spacing:.2px;padding-left:2px}
.main-nav{display:flex;align-items:center;gap:18px;margin-left:auto;font-size:12.5px;font-weight:600}
.main-nav a{color:#25324a;text-decoration:none;display:inline-flex;align-items:center;gap:6px;white-space:nowrap}
.main-nav a:hover{color:var(--blue)}
.login-pill{display:inline-flex;align-items:center;justify-content:center;gap:7px;background:linear-gradient(180deg,#1a73e8,#0b57d0);color:#fff;padding:9px 17px;border-radius:999px;font-size:12.5px;font-weight:600;text-decoration:none;white-space:nowrap;box-shadow:0 10px 20px -14px rgba(11,87,208,.9)}
.login-pill:hover{background:linear-gradient(180deg,#2b82f0,#0d5edc);color:#fff}
.login-pill .ico{width:14px;height:14px}
.hero-banner{background:linear-gradient(112deg,#083ea9 0%,#0b57d0 55%,#1d7ae6 100%);color:#fff;padding:40px 0 62px;position:relative;overflow:hidden}
.hero-banner:before{content:"";position:absolute;inset:0;background:radial-gradient(420px 220px at 80% -20%,rgba(255,255,255,.22),transparent 70%),radial-gradient(300px 200px at 12% 120%,rgba(0,20,80,.28),transparent 70%)}
.hero-inner{display:flex;align-items:center;justify-content:space-between;gap:28px;position:relative;z-index:1}
.hero-copy h1{font-size:30px;line-height:1.35;margin:0 0 7px;font-weight:700;letter-spacing:-.2px}
.hero-copy p{margin:0;color:#d9e8ff;font-size:14px;max-width:640px}
.hero-art{width:300px;max-width:36%;height:auto;flex:0 0 auto;opacity:.96}
.quickbar{position:relative;z-index:4;margin-top:-34px;background:#fff;border:1px solid #e2eaf7;border-radius:14px;box-shadow:0 18px 40px -30px rgba(18,47,100,.45);padding:13px 16px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.qb-note{display:flex;align-items:center;gap:11px;min-width:0}
.qb-badge{width:38px;height:38px;border-radius:50%;display:grid;place-items:center;background:#fff7e8;color:#d78b00;flex:0 0 auto}
.qb-badge .ico{width:18px;height:18px}
.qb-note strong{display:block;font-size:13.5px;color:#142747}
.qb-note small{display:block;font-size:11.5px;color:var(--muted)}
.qb-links{display:flex;gap:8px;flex-wrap:wrap}
.qb-link{display:inline-flex;align-items:center;gap:6px;border:1px solid #d5e2f6;background:#f8fbff;color:#1d4ed8;border-radius:999px;padding:8px 13px;font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap}
.qb-link:hover{background:#eef5ff;border-color:#bcd3f4}
.qb-link.primary{background:var(--blue);border-color:var(--blue);color:#fff;box-shadow:0 8px 16px -12px rgba(11,87,208,.8)}
.qb-link.primary:hover{background:#0d5edc}.qb-count{display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:#eef4ff;color:#0b3fae;font-family:var(--font-en);font-size:10px;font-weight:700;margin-left:2px}.qb-link.primary .qb-count{background:rgba(255,255,255,.18);color:#fff}
main{padding:18px 0 36px}
.card{background:var(--surface);border:1px solid var(--line);border-radius:18px;box-shadow:var(--shadow);margin:16px 0;overflow:hidden}
.card-head{padding:20px 22px 0}
.card-head h1{font-size:20px;margin:0 0 4px;color:#112240}
.card-head p{margin:0;color:var(--muted);font-size:12.5px}
.card-body{padding:18px 22px 22px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;border:1px solid transparent;border-radius:999px;padding:10px 16px;font-family:inherit;font-size:12.5px;font-weight:600;line-height:1;cursor:pointer;text-decoration:none;transition:background .15s,border-color .15s,box-shadow .15s}
.btn-main{background:linear-gradient(180deg,#1a73e8,#0b57d0);border-color:#0b57d0;color:#fff;box-shadow:0 10px 20px -14px rgba(11,87,208,.9)}
.btn-main:hover{background:linear-gradient(180deg,#2b82f0,#0d5edc);color:#fff}
.btn-ghost{background:#fff;border-color:#cfdcf0;color:#153a7a;box-shadow:0 1px 2px rgba(15,40,80,.04)}
.btn-ghost:hover{background:#f5f9ff;border-color:#b8ccec;color:#0b3fae}
.tabs{display:flex;gap:8px;flex-wrap:wrap}
.tab{display:inline-flex;align-items:center;border:1px solid #d6e2f4;background:#fff;color:#1d4f9a;border-radius:999px;padding:8px 15px;font-size:12.5px;font-weight:600;text-decoration:none;transition:background .15s,border-color .15s}
.tab:hover{background:#f5f9ff;border-color:#b8ccec}
.tab.active{background:linear-gradient(180deg,#1a73e8,#0b57d0);border-color:#0b57d0;color:#fff;box-shadow:0 8px 16px -12px rgba(11,87,208,.9)}
.dates{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-top:15px;padding-top:15px;border-top:1px dashed #dbe5f3}
.field{display:flex;flex-direction:column;gap:5px;font-size:12px;color:var(--muted);font-weight:600}
.field input{font-family:inherit;font-size:13.5px;color:var(--ink);background:#fff;border:1px solid #cfdcf0;border-radius:9px;padding:8px 11px;min-width:160px;outline:none}
.field input:focus{border-color:#7ea8ea;box-shadow:0 0 0 3px rgba(11,87,208,.10)}
.stats{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px}
.stat{flex:1 1 170px;background:linear-gradient(180deg,#f8fbff,#f2f7ff);border:1px solid #e1eaf8;border-radius:12px;padding:12px 14px}
.stat span{display:block;font-size:11.5px;color:var(--muted);font-weight:600}
.stat strong{display:block;font-size:20px;margin-top:2px;font-family:var(--font-en);color:#0b3fae}
.report-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:20px 0 10px}
.report-bar h2{font-size:15px;margin:0;color:#142747}
.report-bar small{color:var(--muted);font-size:12px}
.actions{display:flex;gap:8px;flex-wrap:wrap}
.table-wrap{overflow-x:auto;border:1px solid #e1e9f5;border-radius:14px}
table{width:100%;border-collapse:collapse;font-size:12.5px;min-width:860px}
thead th{background:#eef4ff;color:#284a82;text-align:left;font-size:11.5px;letter-spacing:.2px;padding:11px 12px;border-bottom:1px solid #dce7f6;white-space:nowrap}
tbody td{padding:10px 12px;border-bottom:1px solid #eef3fa;vertical-align:top}
tbody tr:last-child td{border-bottom:0}
tbody tr:hover{background:#f8fbff}
td.app{font-weight:700;color:#0b3fae;font-family:var(--font-en)}
td.name{font-weight:600}
.muted{color:var(--muted)}
.empty{text-align:center;color:var(--muted);padding:34px 16px;font-size:13px}
.row-link{font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap;color:var(--blue)}
.badge{display:inline-block;margin-top:4px;font-size:10.5px;font-weight:700;line-height:1;border-radius:999px;padding:3px 8px;letter-spacing:.2px}
.badge.birth{background:#eaf3ee;color:#0a5a3f}
.badge.death{background:#fdf0e6;color:#8a4b16}
.badge.correction{background:#e8f0fa;color:#1d4f8a}
.detail-card{background:transparent!important;border:0!important;box-shadow:none!important;overflow:visible!important}
.detail-card>.card-body{padding:0}
.detail-card .card-body{counter-reset:detail-sec}
.hero{background:#fff;color:var(--ink);border:1px solid var(--line);border-radius:16px;padding:16px 18px;margin:0;box-shadow:var(--shadow);display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.hero>div{min-width:150px}
.hero span{display:block;font-size:11.5px;letter-spacing:.2px;color:var(--muted);font-weight:600}
.hero strong{display:block;font-size:20px;margin-top:3px;font-family:var(--font-en);letter-spacing:.2px;color:#0b3fae}
.hero .time{font-size:14px;font-family:var(--font-bn);font-weight:600;color:#1f2f4a}
.sec{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 8px 26px -24px rgba(17,45,96,.45);padding:16px 18px;margin-top:14px}
.sec h2{display:flex;align-items:center;gap:10px;font-size:15.5px;margin:0 0 13px;padding:0;border:0;color:#12233f}
.sec h2:before{counter-increment:detail-sec;content:counter(detail-sec);width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(160deg,#1a73e8,#0b57d0);color:#fff;font-size:12.5px;font-weight:700;font-family:var(--font-en);flex:0 0 auto;box-shadow:0 6px 12px -8px rgba(11,87,208,.9)}
.corr-detail-table{width:100%;border-collapse:separate;border-spacing:0;font-size:12.5px;border:1px solid #e3eaf6;border-radius:10px;overflow:hidden}
.corr-detail-table th,.corr-detail-table td{padding:9px 10px;border-bottom:1px solid #edf1f8;text-align:left;vertical-align:top}
.corr-detail-table thead th{background:#f4f7fd;color:#334;font-size:11.5px}
.corr-detail-table tbody tr:last-child th,.corr-detail-table tbody tr:last-child td{border-bottom:0}
.corr-detail-table tbody th{font-weight:600;color:#243b30;background:#fbfcff}
.corr-detail-table td.cur{color:#5b6b82}
.kv{display:grid;grid-template-columns:190px 1fr;gap:9px 16px;font-size:13px;background:transparent;border:0;border-radius:0;padding:0;margin:0}
.kv span{color:var(--muted);font-size:12.5px;font-weight:600;padding-top:7px}
.kv strong{font-weight:600;color:#142747;background:#f8faff;border:1px solid #e3eaf6;border-radius:9px;padding:7px 10px;word-break:break-word}
.detail-card .actions{background:#fff;border:1px solid var(--line);border-radius:16px;padding:14px 16px;margin-top:14px;box-shadow:var(--shadow)}
.notice{display:flex;align-items:flex-start;gap:9px;font-size:12.5px;line-height:1.6;padding:12px 14px;border-radius:10px;border:1px solid #cfe0ff;background:#eff6ff;color:#1e4f9c;margin-top:16px}
.sv-ajax-bar{position:fixed;top:0;left:0;right:0;height:3px;z-index:80;background:linear-gradient(90deg,#1a73e8,#12a065);transform:scaleX(0);transform-origin:left;transition:transform .18s ease}
.sv-ajax-bar.on{transform:scaleX(.72);transition:transform 1.6s cubic-bezier(.1,.7,.2,1)}
.sv-pending{opacity:.55;pointer-events:none;transition:opacity .15s}
.site-footer{background:linear-gradient(112deg,#072c78,#0a3a9e 60%,#0b4bb8);color:#eaf2ff;padding:28px 0;margin-top:36px}
.footer-inner{display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap}
.footer-brand{display:flex;align-items:center;gap:12px}
.footer-brand img{height:38px;width:auto;filter:brightness(0) invert(1);opacity:.96}
.footer-brand strong{display:block;font-size:15px;color:#fff}
.footer-brand small{display:block;font-size:11px;color:#c7d8fa}
.footer-nav{display:flex;gap:15px;flex-wrap:wrap;font-size:12px}
.footer-nav a{color:#dce9ff;text-decoration:none}
.footer-nav a:hover{color:#fff}
.footer-tag{font-size:12px;text-align:right;color:#d7e5ff;line-height:1.6}
.print-note{display:none}
@media(max-width:980px){.main-nav{gap:12px}.main-nav a:nth-child(4){display:none}}
@media(max-width:820px){.main-nav{display:none}.head-inner{min-height:68px;justify-content:space-between}.hero-banner{padding:32px 0 54px}.hero-copy h1{font-size:25px}.hero-art{max-width:32%}}
@media(max-width:620px){.wrap{width:calc(100% - 22px)}.brand img{height:35px}.brand small{display:none}.login-pill{padding:8px 13px;font-size:12px}.hero-inner{display:block}.hero-art{display:none}.hero-banner{padding:28px 0 50px}.hero-copy h1{font-size:22px}.hero-copy p{font-size:13px}.quickbar{margin-top:-28px;padding:12px}.qb-note small{display:none}.qb-links{width:100%}.qb-link{flex:1;justify-content:center}.kv{grid-template-columns:1fr;gap:4px}.kv span{padding-top:0}.kv strong{margin-bottom:5px}.stats .stat{flex:1 1 calc(50% - 10px)}.card-head,.card-body{padding-left:15px;padding-right:15px}.sec{padding:14px}.footer-inner{display:block;text-align:center}.footer-brand{justify-content:center;margin-bottom:10px}.footer-nav{justify-content:center;margin:10px 0}.footer-tag{text-align:center}.detail-card .actions{padding:12px}}
@media print{:root{--font-bn:'Hind Siliguri','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif}body{background:#fff!important}.site-head,.hero-banner,.quickbar,.site-footer,.tabs,.dates,.report-bar .actions,.actions,.notice,footer{display:none!important}main{padding:0}.wrap{width:100%;max-width:none;margin:0}.card,.detail-card{box-shadow:none!important;border:0!important;background:#fff!important;margin:0!important;border-radius:0!important;overflow:visible!important}.card-head,.card-body{padding:0!important}.detail-card>.card-body{padding:0!important}.sec{border:0!important;border-radius:0!important;box-shadow:none!important;padding:0!important;margin:0 0 14px!important}.sec h2:before{display:none!important}.sec h2{border-bottom:1px solid #bbb;padding-bottom:4px}.kv{grid-template-columns:190px 1fr!important}.kv strong{background:transparent!important;border:0!important;padding:0!important}.hero{box-shadow:none!important;border:0!important;padding:0!important;margin:0 0 12px!important}.hero strong{color:#000!important}.print-note{display:block;margin:0 0 12px;font-size:12px;color:#444}.table-wrap{overflow:visible!important;border-color:#bbb!important}table{min-width:0!important}thead th{background:#fff!important;color:#000!important}tbody td{border-color:#ddd!important}a{color:#000!important;text-decoration:none!important}}
</style>
</head>
<body class="{$layout}">
{$mqHtml}
<header class="top site-head"><div class="wrap head-inner"><a class="brand" href="index.php" aria-label="Repdoc"><span class="brand-box"><img src="assets/repdoc/logo.png" alt="Repdoc" width="120" height="40" decoding="async"><small>সনদপত্রের সহজ সমাধান</small></span></a><nav class="main-nav" aria-label="প্রধান মেনু"><a href="index.php">{$icoHome}হোম</a><a href="find/index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M8 11h6"/></svg>জন্ম সার্চ</a><a href="saved.php">{$icoSaved}সংরক্ষিত আবেদন</a><a href="death.php">{$icoDoc}মৃত্যু নিবন্ধন</a><a href="correction.php">{$icoArrow}সংশোধন আবেদন</a></nav><a class="login-pill" href="form.php">{$icoPlus}নতুন আবেদন</a></div></header>
<section class="hero-banner"><div class="wrap hero-inner"><div class="hero-copy"><h1 id="svHeroTitle">{$safeTitle}</h1><p>সহজ, দ্রুত ও নির্ভরযোগ্য আবেদন ব্যবস্থাপনা</p></div><svg class="hero-art" viewBox="0 0 300 140" fill="none" aria-hidden="true"><path d="M18 121h264" stroke="rgba(255,255,255,.35)" stroke-width="2" stroke-linecap="round"/><path d="M36 121V78l22-13 22 13v43M46 121V92h24v29M88 121V66l18-10 18 10v55M96 121V92h20v29M188 121V84l16-9 16 9v37M196 121V98h16v23" stroke="rgba(255,255,255,.3)" stroke-width="2"/><rect x="118" y="14" width="92" height="112" rx="8" fill="#fff" opacity=".97"/><rect x="132" y="31" width="64" height="7" rx="3.5" fill="#d9e7ff"/><rect x="132" y="47" width="49" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="60" width="64" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="73" width="57" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="86" width="40" height="6" rx="3" fill="#d9e7ff"/><circle cx="230" cy="82" r="28" fill="#12a065"/><path d="m217 82 9 9 17-18" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/></svg></div></section>
<div class="wrap"><div class="quickbar"><div class="qb-note"><span class="qb-badge">{$icoSpeaker}</span><div><strong>সংরক্ষিত আবেদন ও রিপোর্ট</strong><small>ধরন অনুযায়ী সংরক্ষিত আবেদন ফিল্টার করুন</small></div></div><div class="qb-links" id="svTypeLinks">{$quickLinks}</div></div></div>
HTML;
}

function sv_page_close(): void
{
    echo <<<HTML
<footer class="site-footer"><div class="wrap footer-inner"><div class="footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" width="114" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS আবেদন ব্যবস্থাপনা</small></div></div><nav class="footer-nav" aria-label="ফুটার মেনু"><a href="index.php">হোম</a><a href="saved.php">সংরক্ষিত আবেদন</a><a href="form.php">জন্ম নিবন্ধন</a><a href="death.php">মৃত্যু নিবন্ধন</a><a href="correction.php">সংশোধন আবেদন</a></nav><div class="footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div></div></footer>
HTML;
    echo <<<'HTML'
<script>
(function () {
    'use strict';
    var rootMain = document.getElementById('svMain');
    var rootLinks = document.getElementById('svTypeLinks');
    if (!rootMain || !rootLinks) {
        return;
    }
    var seq = 0;
    var bar = document.createElement('div');
    bar.className = 'sv-ajax-bar';
    document.body.appendChild(bar);

    function setBusy(on) {
        var main = document.getElementById('svMain');
        var links = document.getElementById('svTypeLinks');
        if (main) {
            main.classList.toggle('sv-pending', on);
            main.setAttribute('aria-busy', on ? 'true' : 'false');
        }
        if (links) {
            links.classList.toggle('sv-pending', on);
        }
        bar.classList.toggle('on', on);
    }

    function savedUrl(value, base) {
        try {
            var url = new URL(value, base || location.href);
            if (url.origin !== location.origin) {
                return null;
            }
            if (url.pathname.replace(/\/+$/, '') !== location.pathname.replace(/\/+$/, '')) {
                return null;
            }
            return url;
        } catch (err) {
            return null;
        }
    }

    function plainUrl(url) {
        var clean = new URL(url.href);
        clean.searchParams.delete('ajax');
        return clean;
    }

    function script(src) {
        return new Promise(function (resolve, reject) {
            var el = document.createElement('script');
            el.src = src + (src.indexOf('?') === -1 ? '?' : '&') + 'v=' + Date.now();
            el.async = false;
            el.onload = resolve;
            el.onerror = function () { reject(new Error(src)); };
            document.body.appendChild(el);
        });
    }

    function printAssets() {
        var jobs = [];
        if (!window.PDFLib) {
            jobs.push(script('assets/bdris-print/pdf-lib.min.js'));
        }
        if (!window.pdfjsLib) {
            jobs.push(script('assets/bdris-print/pdf.min.js'));
        }
        return Promise.all(jobs).then(function () {
            return script('assets/bdris-print/print.js');
        });
    }

    function apply(data, url, push, scroll) {
        var oldMain = document.getElementById('svMain');
        var oldLinks = document.getElementById('svTypeLinks');
        if (!oldMain || !oldLinks || typeof data.main !== 'string') {
            throw new Error('invalid');
        }
        oldMain.outerHTML = data.main;
        if (typeof data.typeLinks === 'string') {
            oldLinks.innerHTML = data.typeLinks;
        }
        var hero = document.getElementById('svHeroTitle');
        if (hero && data.title) {
            hero.textContent = data.title;
        }
        if (data.title) {
            document.title = data.title;
        }
        document.body.classList.remove('report', 'detail');
        document.body.classList.add(data.layout === 'detail' ? 'detail' : 'report');
        if (push) {
            history.pushState({ sv: 1 }, '', plainUrl(url).href);
        }
        var main = document.getElementById('svMain');
        if (main) {
            main.classList.remove('sv-pending');
            main.setAttribute('aria-busy', 'false');
        }
        var links = document.getElementById('svTypeLinks');
        if (links) {
            links.classList.remove('sv-pending');
        }
        if (data.print) {
            var buttons = document.querySelectorAll('#bdrisPrintNowBtn, #bdrisPrintBtn');
            for (var i = 0; i < buttons.length; i++) {
                buttons[i].disabled = true;
            }
            printAssets().then(function () {
                for (var j = 0; j < buttons.length; j++) {
                    buttons[j].disabled = false;
                }
            }).catch(function () {
                for (var k = 0; k < buttons.length; k++) {
                    buttons[k].disabled = false;
                }
            });
        }
        if (scroll) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    function load(url, push, scroll) {
        var target = plainUrl(url);
        var token = ++seq;
        setBusy(true);
        var request = new URL(target.href);
        request.searchParams.set('ajax', '1');
        fetch(request.href, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('http');
            }
            return response.json();
        }).then(function (data) {
            if (token !== seq) {
                return;
            }
            apply(data, target, push, scroll);
        }).catch(function () {
            if (token === seq) {
                location.href = target.href;
            }
        }).then(function () {
            if (token === seq) {
                setBusy(false);
            }
        });
    }

    function clickable(node) {
        if (!node) {
            return null;
        }
        return node.closest ? node.closest('a') : null;
    }

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        var link = clickable(event.target);
        if (!link || link.target === '_blank' || link.hasAttribute('download')) {
            return;
        }
        var href = link.getAttribute('href') || '';
        if (href === '' || href.charAt(0) === '#') {
            return;
        }
        var url = savedUrl(href);
        if (!url) {
            return;
        }
        event.preventDefault();
        load(url, true, !!link.closest('.row-link'));
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.classList || !form.classList.contains('dates')) {
            return;
        }
        event.preventDefault();
        var url = savedUrl(form.getAttribute('action') || location.href);
        if (!url) {
            return;
        }
        url.search = '';
        var data = new FormData(form);
        data.forEach(function (value, key) {
            if (value !== '') {
                url.searchParams.set(key, value);
            }
        });
        load(url, true, false);
    });

    window.addEventListener('popstate', function () {
        var url = savedUrl(location.href);
        if (url) {
            load(url, false, false);
        }
    });
})();
</script>
</body>
</html>
HTML;
}

$svIsAdmin = is_admin();
$viewAll = $svIsAdmin && (string)($_GET['view'] ?? '') === 'all';
$userFilter = $viewAll && isset($_GET['user']) && $_GET['user'] !== '' ? (int)$_GET['user'] : null;
$items = sv_apps_index($viewAll);
$mode = (string)($_GET['range'] ?? '7');
if (!in_array($mode, ['today', '7', '30', 'date'], true)) {
    $mode = '7';
}
$fromInput = trim((string)($_GET['from'] ?? ''));
$toInput = trim((string)($_GET['to'] ?? ''));
$today = new DateTimeImmutable('today');
if ($mode === 'today') {
    $start = $today;
    $end = $today;
} elseif ($mode === '7') {
    $start = $today->modify('-6 days');
    $end = $today;
} elseif ($mode === '30') {
    $start = $today->modify('-29 days');
    $end = $today;
} else {
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $fromInput);
    $end = DateTimeImmutable::createFromFormat('!Y-m-d', $toInput);
    if (!$start) {
        $start = $today->modify('-6 days');
    }
    if (!$end) {
        $end = $today;
    }
    if ($start > $end) {
        [$start, $end] = [$end, $start];
    }
}
$fromInput = $start->format('Y-m-d');
$toInput = $end->format('Y-m-d');
$startTs = $start->getTimestamp();
$endTs = $end->setTime(23, 59, 59)->getTimestamp();
$report = array_values(array_filter($items, function ($it) use ($startTs, $endTs) {
    return (int)$it['time'] >= $startTs && (int)$it['time'] <= $endTs;
}));
$period = $start->format('d/m/Y') . ' – ' . $end->format('d/m/Y');
// Admin all-mode: per-user summary for the selected period (who filed
// how many, split by kind), then the optional single-user filter. The
// summary is computed BEFORE the filter so it always shows everyone.
$ownerSummary = [];
if ($viewAll) {
    foreach ($report as $it) {
        $uid = (int)($it['user_id'] ?? 0);
        if (!isset($ownerSummary[$uid])) {
            $ownerSummary[$uid] = ['user_id' => $uid, 'name' => '', 'total' => 0, 'birth' => 0, 'death' => 0, 'correction' => 0];
        }
        $ownerSummary[$uid]['total']++;
        $k = (string)($it['kind'] ?? 'birth');
        if ($k === 'death') {
            $ownerSummary[$uid]['death']++;
        } elseif ($k === 'correction') {
            $ownerSummary[$uid]['correction']++;
        } else {
            $ownerSummary[$uid]['birth']++;
        }
        if ($ownerSummary[$uid]['name'] === '' && (string)($it['user_name'] ?? '') !== '') {
            $ownerSummary[$uid]['name'] = (string)$it['user_name'];
        }
    }
    uasort($ownerSummary, static fn($a, $b) => $b['total'] <=> $a['total']);
    if ($userFilter !== null) {
        $report = array_values(array_filter($report, static fn($it) => (int)($it['user_id'] ?? 0) === $userFilter));
    }
}
$birthCount = 0;
$deathCount = 0;
$correctionCount = 0;
foreach ($report as $it) {
    $k = (string)($it['kind'] ?? 'birth');
    if ($k === 'death') {
        $deathCount++;
    } elseif ($k === 'correction') {
        $correctionCount++;
    } else {
        $birthCount++;
    }
}
$reportAll = $report;
$typeFilter = (string)($_GET['type'] ?? 'all');
if (!in_array($typeFilter, ['all', 'birth', 'death', 'correction'], true)) {
    $typeFilter = 'all';
}
$typeLabels = ['all' => 'সব ধরন', 'birth' => 'জন্ম নিবন্ধন', 'death' => 'মৃত্যু নিবন্ধন', 'correction' => 'সংশোধন আবেদন'];
$typeFilterLabel = $typeLabels[$typeFilter];
if ($typeFilter !== 'all') {
    $report = array_values(array_filter($report, function ($it) use ($typeFilter) {
        $kind = (string)($it['kind'] ?? 'birth');
        if (!in_array($kind, ['birth', 'death', 'correction'], true)) {
            $kind = 'birth';
        }
        return $kind === $typeFilter;
    }));
}
$typeUrl = function (string $type) use ($mode, $fromInput, $toInput, $viewAll, $userFilter): string {
    $url = 'saved.php?range=' . rawurlencode($mode) . '&type=' . rawurlencode($type);
    if ($viewAll) {
        $url .= '&view=all';
        if ($userFilter !== null) {
            $url .= '&user=' . $userFilter;
        }
    }
    if ($mode === 'date') {
        $url .= '&from=' . rawurlencode($fromInput) . '&to=' . rawurlencode($toInput);
    }
    return $url;
};
$detailUrl = function (string $key) use ($mode, $typeFilter, $fromInput, $toInput, $viewAll, $userFilter): string {
    $url = 'saved.php?id=' . rawurlencode($key) . '&range=' . rawurlencode($mode) . '&type=' . rawurlencode($typeFilter);
    if ($viewAll) {
        // admin_view=1 is what sv_app_load() requires for an admin to
        // open another user's application.
        $url .= '&view=all&admin_view=1';
        if ($userFilter !== null) {
            $url .= '&user=' . $userFilter;
        }
    }
    if ($mode === 'date') {
        $url .= '&from=' . rawurlencode($fromInput) . '&to=' . rawurlencode($toInput);
    }
    return $url;
};
$ownerUrl = function (int $uid) use ($mode, $typeFilter, $fromInput, $toInput): string {
    $url = 'saved.php?view=all&user=' . $uid . '&range=' . rawurlencode($mode) . '&type=' . rawurlencode($typeFilter);
    if ($mode === 'date') {
        $url .= '&from=' . rawurlencode($fromInput) . '&to=' . rawurlencode($toInput);
    }
    return $url;
};
$viewSuffix = $viewAll ? '&amp;view=all' . ($userFilter !== null ? '&amp;user=' . $userFilter : '') : '';
$typeCounts = ['all' => count($reportAll), 'birth' => $birthCount, 'death' => $deathCount, 'correction' => $correctionCount];
$typeShortLabels = ['all' => 'সব', 'birth' => 'জন্ম', 'death' => 'মৃত্যু', 'correction' => 'সংশোধন'];
$typeQuickLinks = '';
foreach ($typeShortLabels as $typeKey => $typeShortLabel) {
    $active = $typeFilter === $typeKey;
    $typeQuickLinks .= '<a class="qb-link' . ($active ? ' primary' : '') . '" href="' . sv_h($typeUrl($typeKey)) . '">' . $typeShortLabel . '<span class="qb-count">' . sv_num($typeCounts[$typeKey]) . '</span></a>';
}

$viewId = isset($_GET['id']) ? trim((string)$_GET['id']) : '';
if ($viewId !== '') {
    $app = sv_app_load($viewId);
    $viewTitle = $app ? 'সংরক্ষিত আবেদন · ' . (string)($app['application'] ?? '') : 'সংরক্ষিত আবেদন';
    if (!$app) {
        ob_start();
        ?>
        <main id="svMain"><div class="wrap"><div class="card"><div class="card-body"><div class="empty">সংরক্ষিত আবেদনটি পাওয়া যায়নি।</div><div class="actions" style="justify-content:center"><a class="btn btn-main" href="<?php echo sv_h($typeUrl($typeFilter)); ?>">রিপোর্টে ফিরে যান</a></div></div></div></div></main>
        <?php
        $detailMain = ob_get_clean();
        if ($svAjax) {
            sv_ajax_out($viewTitle, $detailMain, $typeQuickLinks, false, 'detail');
        }
        sv_page_open($viewTitle, 'detail', $typeQuickLinks);
        echo $detailMain;
        sv_page_close();
        exit;
    }
    $val = function (string $k, string $fallback = '—') use ($app): string {
        $v = trim((string)($app[$k] ?? ''));
        return $v !== '' ? $v : $fallback;
    };
    $row = function (string $label, string $value): void {
        if (trim($value) === '' || $value === '—') {
            return;
        }
        echo '<span>' . sv_h($label) . '</span><strong>' . sv_h($value) . '</strong>';
    };
    $kindRaw = (string)($app['kind'] ?? 'birth');
    $kind = in_array($kindRaw, ['death', 'correction'], true) ? $kindRaw : 'birth';
    $kindLabel = $kind === 'death' ? 'মৃত্যু নিবন্ধন' : ($kind === 'correction' ? 'সংশোধন আবেদন' : 'জন্ম নিবন্ধন');
    $attachments = is_array($app['attachments'] ?? null) ? $app['attachments'] : [];
    $printData = null;
    if ($kind === 'birth') {
        $addrBnRaw = $val('address_bn', '');
        $addrEnRaw = $val('address_en', '');
        $addrBnParts = sv_addr_chain($addrBnRaw);
        $addrEnParts = sv_addr_chain($addrEnRaw);
        if (count($addrBnParts) > 1) {
            array_pop($addrBnParts);
        }
        if (count($addrEnParts) > 1) {
            array_pop($addrEnParts);
        }
        $addrBn = implode(', ', $addrBnParts);
        $addrEn = implode(', ', $addrEnParts);
        $office = $val('office', '');
        $officeParts = sv_addr_chain($office);
        if (count($officeParts) > 1) {
            array_pop($officeParts);
        }
        $officePrint = implode(', ', $officeParts);
        $bnChain = sv_addr_chain($office !== '' ? $office : $addrBnRaw);
        $enChain = sv_addr_chain($addrEnRaw);
        $bnTail = count($bnChain) >= 3 ? array_slice($bnChain, -3) : ['', '', ''];
        $enTail = count($enChain) >= 3 ? array_slice($enChain, -3) : ['', '', ''];
        $genderRaw = trim((string)($app['gender'] ?? ''));
        $genderPrint = in_array($genderRaw, ['পুরুষ', 'MALE'], true) ? 'Male' : (in_array($genderRaw, ['মহিলা', 'FEMALE'], true) ? 'Female' : 'Other');
        $submitted = trim((string)($app['submitted_at'] ?? ''));
        $printDate = preg_match('~^\d{1,2}/\d{1,2}/\d{4}~', $submitted, $dm) ? $dm[0] : $submitted;
        $applicantName = $val('applicant_name', '');
        if ($applicantName === '') {
            $applicantName = $val('father_bn', '');
        }
        $printData = [
            'applicationNumber' => $val('application', ''),
            'applicationNumber2' => $val('application', ''),
            'nameBangla' => $val('name_bn', ''),
            'nameEnglish' => $val('name_en', ''),
            'dateOfBirth' => $val('dob', ''),
            'gender' => $genderPrint,
            'birthOrder' => $val('th_child', ''),
            'fatherNameBangla' => $val('father_bn', ''),
            'fatherNameEnglish' => $val('father_en', ''),
            'motherNameBangla' => $val('mother_bn', ''),
            'motherNameEnglish' => $val('mother_en', ''),
            'birthPlaceAddressBN' => $addrBn,
            'birthPlaceAddressEN' => $addrEn,
            'permanentAddressBN' => $addrBn,
            'permanentAddressEN' => $addrEn,
            'presentAddressBN' => $addrBn,
            'presentAddressEN' => $addrEn,
            'applicatonDate' => $printDate,
            'applicatonDate2' => $printDate,
            'applicatonDate3' => $printDate,
            'applicatonDate4' => $printDate,
            'applicatonDate5' => $printDate,
            'applicatonDate6' => $printDate,
            'applicantName' => $applicantName,
            'applicantNameFirstPage' => $applicantName,
            'officeAddress' => $officePrint,
            'officeAddress2' => $officePrint,
            'applicantRelation' => sv_print_relation($val('relation', '')),
            'presentAddressWardOrArea' => $enTail[0],
            'presentAddressWardOrAreaBN' => $bnTail[0],
            'permanentAddressWardOrArea' => $enTail[0],
            'permanentAddressWardOrAreaBN' => $bnTail[0],
            'birthAddressWardOrArea' => $enTail[0],
            'birthAddressWardOrAreaBN' => $bnTail[0],
            'presentAddressDistrict' => $enTail[2],
            'presentAddressDistrictBN' => $bnTail[2],
            'permanentAddressDistrict' => $enTail[2],
            'permanentAddressDistrictBN' => $bnTail[2],
            'birthAddressDistrict' => $enTail[2],
            'birthAddressDistrictBN' => $bnTail[2],
        ];
        $printJson = json_encode($printData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    } else {
        $printJson = '';
    }
    ob_start();
    ?>
    <main id="svMain"><div class="wrap">
    <div class="card detail-card"><div class="card-body">
    <div class="hero"><div><span>আবেদন নম্বর</span><strong><?php echo sv_h($val('application')); ?></strong></div><div><span>ধরন</span><strong class="time"><?php echo sv_h($kindLabel); ?></strong></div><div><span>জমার সময়</span><strong class="time"><?php echo sv_h($val('submitted_at')); ?></strong></div></div>
    <?php if ($kind === 'death') { ?>
    <div class="sec"><h2>আবেদনের তথ্য</h2><div class="kv">
    <?php $row('কার্যালয়', $val('office')); $row('লাইভ আবেদন নম্বর', $val('live_application_no')); $row('জমা দেওয়ার শেষ তারিখ', $val('deadline')); $row('সম্পর্ক', $val('relation')); $row('মোবাইল', $val('phone')); $row('ইমেইল', $val('email')); $row('স্থানীয় রেফারেন্স', $val('application')); ?>
    </div></div>
    <div class="sec"><h2>মৃত ব্যক্তির তথ্য</h2><div class="kv">
    <?php $row('নাম (বাংলা)', $val('name_bn')); $row('নাম (English)', $val('name_en')); $row('জন্ম নিবন্ধন নম্বর', $val('brn')); $row('জন্ম তারিখ', $val('dob')); $row('মৃত্যুর তারিখ', $val('dod')); $row('লিঙ্গ', $val('gender')); ?>
    </div></div>
    <div class="sec"><h2>পিতা-মাতার তথ্য</h2><div class="kv">
    <?php $row('পিতার নাম (বাংলা)', $val('father_bn')); $row('পিতার নাম (English)', $val('father_en')); $row('মাতার নাম (বাংলা)', $val('mother_bn')); $row('মাতার নাম (English)', $val('mother_en')); ?>
    </div></div>
    <div class="sec"><h2>মৃত্যুর তথ্য</h2><div class="kv">
    <?php $row('মৃত্যুর কারণ', $val('cause')); $row('স্বামী/স্ত্রীর জন্ম নিবন্ধন নম্বর', $val('spouse_brn')); $row('স্বামী/স্ত্রীর নাম (বাংলা)', $val('spouse_name_bn')); $row('স্বামী/স্ত্রীর নাম (English)', $val('spouse_name_en')); $row('মৃত্যুস্থান', $val('death_place')); $row('মৃত্যুর সময় বসবাসের ঠিকানা', $val('residence')); ?>
    </div></div>
    <div class="sec"><h2>তথ্য প্রদানকারী/আবেদনকারী</h2><div class="kv">
    <?php $row('নাম', $val('applicant_name')); $row('জন্ম নিবন্ধন নম্বর', $val('applicant_brn')); $row('জন্ম তারিখ', $val('applicant_dob')); $row('জাতীয় পরিচয়পত্র নম্বর', $val('applicant_nid')); $row('ঠিকানা', $val('applicant_address')); ?>
    </div></div>
    <div class="sec"><h2>সংযুক্তি</h2><div class="kv">
    <?php
    if ($attachments) {
        foreach ($attachments as $a) {
            $text = trim((string)($a['type_name'] ?? ''));
            $file = trim((string)($a['name'] ?? ''));
            $row('সংযুক্তি', $text !== '' ? mb_substr($text, 0, 120) . ($file !== '' ? ' — ' . $file : '') : $file);
        }
    } else {
        $row('সংযুক্তি', $val('attachments_note'));
    }
    ?>
    </div></div>
    <?php } elseif ($kind === 'correction') { ?>
    <div class="sec"><h2>আবেদনের তথ্য</h2><div class="kv">
    <?php $row('কার্যালয়', $val('office')); $row('লাইভ আবেদন নম্বর', $val('live_application_no')); $row('জমা দেওয়ার শেষ তারিখ', $val('deadline')); $row('সম্পর্ক', $val('relation')); $row('মোবাইল', $val('phone')); $row('ইমেইল', $val('email')); $row('স্থানীয় রেফারেন্স', $val('application')); ?>
    </div></div>
    <div class="sec"><h2>জন্মগ্রহণকারীর তথ্য</h2><div class="kv">
    <?php $row('নাম (বাংলা)', $val('name_bn')); $row('নাম (English)', $val('name_en')); $row('জন্ম নিবন্ধন নম্বর', $val('brn')); $row('জন্ম তারিখ', $val('dob')); $row('লিঙ্গ', $val('gender')); ?>
    </div></div>
    <div class="sec"><h2>পিতা-মাতার তথ্য</h2><div class="kv">
    <?php $row('পিতার নাম (বাংলা)', $val('father_bn')); $row('পিতার নাম (English)', $val('father_en')); $row('মাতার নাম (বাংলা)', $val('mother_bn')); $row('মাতার নাম (English)', $val('mother_en')); ?>
    </div></div>
    <div class="sec"><h2>সংশোধনের অনুরোধ</h2>
    <?php $corrections = is_array($app['corrections'] ?? null) ? $app['corrections'] : []; ?>
    <?php if ($corrections) { ?>
    <div class="table-wrap"><table class="corr-detail-table">
    <thead><tr><th>সংশোধনের ধরন</th><th>বর্তমান তথ্য</th><th>সংশোধিত তথ্য</th><th>কারণ</th></tr></thead>
    <tbody>
    <?php
    $corrLabels = [
        'personNameBn' => 'নাম (বাংলা)', 'personNameEn' => 'নাম (English)', 'personBirthDate' => 'জন্ম তারিখ',
        'gender' => 'লিঙ্গ', 'fatherNameBn' => 'পিতার নাম (বাংলা)', 'fatherNameEn' => 'পিতার নাম (English)',
        'motherNameBn' => 'মাতার নাম (বাংলা)', 'motherNameEn' => 'মাতার নাম (English)', 'thChild' => 'পিতা-মাতার কততম সন্তান',
        'personNationality' => 'জাতীয়তা', 'personNid' => 'জাতীয় পরিচয়পত্র নম্বর', 'passportNumber' => 'পাসপোর্ট নম্বর',
        'fatherNationality' => 'পিতার জাতীয়তা', 'motherNationality' => 'মাতার জাতীয়তা',
    ];
    foreach ($corrections as $c) {
        $cid = (string)($c['id'] ?? '');
        $label = (string)($c['label'] ?? '');
        if ($label === '') $label = $corrLabels[$cid] ?? $cid;
        $current = (string)($c['current'] ?? '');
        $reason = (string)($c['reason'] ?? '');
        echo '<tr><th>' . sv_h($label) . '</th><td class="cur">' . ($current !== '' ? sv_h($current) : '—') . '</td><td>' . sv_h((string)($c['val'] ?? '')) . '</td><td>' . sv_h($reason !== '' ? $reason : 'ভুল লিপিবদ্ধ হয়েছিলো') . '</td></tr>';
    } ?>
    </tbody></table></div>
    <?php } else { ?>
    <div class="kv">
    <?php $row('সংশোধনের ধরন', $val('correction_type')); $row('সংশোধিত নাম (বাংলা)', $val('corrected_name_bn')); $row('সংশোধিত নাম (English)', $val('corrected_name_en')); $row('সংশোধিত জন্ম তারিখ', $val('corrected_dob')); $row('সংশোধিত পিতার নাম', $val('corrected_father_bn')); $row('সংশোধিত মাতার নাম', $val('corrected_mother_bn')); $row('সংশোধিত লিঙ্গ', $val('corrected_gender')); ?>
    </div>
    <?php } ?>
    <div class="kv" style="margin-top:10px">
    <?php
    if ($val('address_correction')) {
        $row('জন্মস্থান সংশোধন', 'হ্যাঁ');
        $row('সংশোধিত জন্মস্থানের ওয়ার্ড', $val('corrected_birth_place_ward'));
        $row('সংশোধিত জন্মস্থানের গ্রাম/এলাকা', $val('corrected_birth_place_village'));
    }
    if ($val('perm_present_correction')) {
        $row('স্থায়ী ও বর্তমান ঠিকানা সংশোধন', 'হ্যাঁ (একই)');
        $row('সংশোধিত স্থায়ী/বর্তমান ওয়ার্ড', $val('corrected_perm_ward'));
        $row('সংশোধিত স্থায়ী/বর্তমান গ্রাম/এলাকা', $val('corrected_perm_village'));
    }
    $row('অতিরিক্ত বিবরণ', $val('correction_details'));
    ?>
    </div></div>
    <div class="sec"><h2>তথ্য প্রদানকারী/আবেদনকারী</h2><div class="kv">
    <?php $row('নাম', $val('applicant_name')); $row('জন্ম নিবন্ধন নম্বর', $val('applicant_brn')); $row('জন্ম তারিখ', $val('applicant_dob')); $row('জাতীয় পরিচয়পত্র নম্বর', $val('applicant_nid')); $row('ঠিকানা', $val('applicant_address')); ?>
    </div></div>
    <div class="sec"><h2>সংযুক্তি</h2><div class="kv">
    <?php
    if ($attachments) {
        foreach ($attachments as $a) {
            $text = trim((string)($a['type_name'] ?? ''));
            $file = trim((string)($a['name'] ?? ''));
            $row('সংযুক্তি', $text !== '' ? mb_substr($text, 0, 120) . ($file !== '' ? ' — ' . $file : '') : $file);
        }
    } else {
        $row('সংযুক্তি', $val('attachments_note'));
    }
    ?>
    </div></div>
    <?php } else { ?>
    <div class="sec"><h2>আবেদনের তথ্য</h2><div class="kv">
    <?php $row('কার্যালয়', $val('office')); $row('নিবন্ধন অফিস (ইউনিয়ন/পৌরসভা)', $val('office_union_bn', '')); $row('জমা দেওয়ার শেষ তারিখ', $val('deadline')); $row('সম্পর্ক', $val('relation')); $row('মোবাইল', $val('phone')); $row('ইমেইল', $val('email')); ?>
    </div></div>
    <div class="sec"><h2>জন্মগ্রহণকারীর তথ্য</h2><div class="kv">
    <?php $row('নাম (বাংলা)', $val('name_bn')); $row('নাম (English)', $val('name_en')); $row('জন্ম তারিখ', $val('dob')); $row('লিঙ্গ', $val('gender')); $row('সন্তান সংখ্যা', $val('th_child')); $row('জাতীয় পরিচয়পত্র', $val('nid')); ?>
    </div></div>
    <div class="sec"><h2>পিতা-মাতার তথ্য</h2><div class="kv">
    <?php $row('পিতার নাম (বাংলা)', $val('father_bn')); $row('পিতার নাম (English)', $val('father_en')); $row('পিতার জন্ম তারিখ', $val('father_dob')); $row('পিতার জন্ম নিবন্ধন নম্বর', $val('father_ubrn')); $row('মাতার নাম (বাংলা)', $val('mother_bn')); $row('মাতার নাম (English)', $val('mother_en')); $row('মাতার জন্ম তারিখ', $val('mother_dob')); $row('মাতার জন্ম নিবন্ধন নম্বর', $val('mother_ubrn')); ?>
    </div></div>
    <div class="sec"><h2>ঠিকানা</h2><div class="kv">
    <?php $row('ঠিকানা (বাংলা)', $val('address_bn')); $row('Address (English)', $val('address_en')); $row('পোস্ট কোড', $val('postcode')); ?>
    </div></div>
    <div class="sec"><h2>সংযুক্তি</h2><div class="kv">
    <?php
    if ($attachments) {
        foreach ($attachments as $a) {
            $label = 'সংযুক্তি #' . (string)($a['type'] ?? '');
            $text = trim((string)($a['type_name'] ?? ''));
            $file = trim((string)($a['name'] ?? ''));
            $value = $text !== '' ? mb_substr($text, 0, 120) . ($file !== '' ? ' — ' . $file : '') : $file;
            $row($label, $value);
        }
    } else {
        echo '<span>সংযুক্তি</span><strong>—</strong>';
    }
    ?>
    </div></div>
    <?php } ?>
    <div class="actions" style="margin-top:18px"><?php if ($kind === 'birth') { ?><button type="button" class="btn btn-main" id="bdrisPrintNowBtn">প্রিন্ট</button><button type="button" class="btn btn-ghost" id="bdrisPrintBtn">PDF ডাউনলোড</button><?php } else { ?><button type="button" class="btn btn-main" onclick="window.print()">প্রিন্ট / PDF</button><?php } ?><?php if ($kind === 'birth' || $kind === 'correction') { ?><a class="btn btn-ghost" href="copy.php?id=<?php echo sv_h($viewId); ?><?php echo (is_admin() && (string)($_GET['admin_view'] ?? '') === '1') ? '&amp;admin_view=1' : ''; ?>" target="_blank" rel="noopener">আবেদন কপি</a><?php } ?><a class="btn btn-ghost" href="<?php echo sv_h($typeUrl($typeFilter)); ?>">রিপোর্টে ফিরে যান</a><?php if (is_admin() && (string)($_GET['admin_view'] ?? '') === '1') { ?><a class="btn btn-ghost" href="https://repdoc.xyz/admin/tool-manager.php?tool=bdris-tools&user=<?php echo (int)($app['user_id'] ?? 0); ?>">Admin তালিকায় ফিরুন</a><?php } ?><a class="btn btn-ghost" href="<?php echo $kind === 'death' ? 'death.php' : ($kind === 'correction' ? 'correction.php' : 'form.php'); ?>">নতুন আবেদন</a></div>
    </div></div>
    </div>
    <?php if ($kind === 'birth') { ?>
    <script type="application/json" id="bdrisPrintData"><?php echo $printJson; ?></script>
    <?php } ?>
    </main>
    <?php
    $detailMain = ob_get_clean();
    if ($svAjax) {
        sv_ajax_out($viewTitle, $detailMain, $typeQuickLinks, $kind === 'birth', 'detail');
    }
    sv_page_open($viewTitle, 'detail', $typeQuickLinks);
    echo $detailMain;
    if ($kind === 'birth') {
        echo '<script src="assets/bdris-print/pdf-lib.min.js"></script><script src="assets/bdris-print/pdf.min.js"></script><script src="assets/bdris-print/print.js"></script>';
    }
    sv_page_close();
    exit;
}

$reportTitle = 'সফল আবেদনসমূহ';
ob_start();
?>
<main id="svMain"><div class="wrap">
<div class="card">
<div class="card-head"><h1>সংরক্ষিত আবেদনের তালিকা</h1><p>তারিখ অনুযায়ী সংরক্ষিত আবেদনের রিপোর্ট তৈরি করুন।</p></div>
<div class="card-body">
<?php if ($svIsAdmin) { ?>
<div class="tabs" style="margin-bottom:10px">
<a class="tab<?php echo !$viewAll ? ' active' : ''; ?>" href="saved.php?range=<?php echo sv_h($mode); ?>&amp;type=<?php echo sv_h($typeFilter); ?>">আমার আবেদন</a>
<a class="tab<?php echo $viewAll ? ' active' : ''; ?>" href="saved.php?view=all&amp;range=<?php echo sv_h($mode); ?>&amp;type=<?php echo sv_h($typeFilter); ?>">সকল আবেদন (অ্যাডমিন)</a>
</div>
<?php } ?>
<div class="tabs">
<a class="tab<?php echo $mode === 'today' ? ' active' : ''; ?>" href="saved.php?range=today&amp;type=<?php echo sv_h($typeFilter); ?><?php echo $viewSuffix; ?>">আজ</a>
<a class="tab<?php echo $mode === '7' ? ' active' : ''; ?>" href="saved.php?range=7&amp;type=<?php echo sv_h($typeFilter); ?><?php echo $viewSuffix; ?>">শেষ ৭ দিন</a>
<a class="tab<?php echo $mode === '30' ? ' active' : ''; ?>" href="saved.php?range=30&amp;type=<?php echo sv_h($typeFilter); ?><?php echo $viewSuffix; ?>">শেষ ৩০ দিন</a>
<a class="tab<?php echo $mode === 'date' ? ' active' : ''; ?>" href="saved.php?range=date&amp;type=<?php echo sv_h($typeFilter); ?>&amp;from=<?php echo sv_h($fromInput); ?>&amp;to=<?php echo sv_h($toInput); ?><?php echo $viewSuffix; ?>">তারিখ অনুযায়ী</a>
</div>
<form method="get" class="dates">
<input type="hidden" name="range" value="date">
<input type="hidden" name="type" value="<?php echo sv_h($typeFilter); ?>">
<?php if ($viewAll) { ?><input type="hidden" name="view" value="all"><?php if ($userFilter !== null) { ?><input type="hidden" name="user" value="<?php echo $userFilter; ?>"><?php } } ?>
<label class="field">শুরুর তারিখ<input type="date" name="from" value="<?php echo sv_h($fromInput); ?>" required></label>
<label class="field">শেষ তারিখ<input type="date" name="to" value="<?php echo sv_h($toInput); ?>" required></label>
<button type="submit" class="btn btn-main">রিপোর্ট তৈরি করুন</button>
</form>
<div class="stats">
<div class="stat"><span>মোট আবেদন</span><strong><?php echo sv_num(count($reportAll)); ?></strong></div>
<div class="stat"><span>জন্ম নিবন্ধন</span><strong><?php echo sv_num($birthCount); ?></strong></div>
<div class="stat"><span>মৃত্যু নিবন্ধন</span><strong><?php echo sv_num($deathCount); ?></strong></div>
<div class="stat"><span>সংশোধন আবেদন</span><strong><?php echo sv_num($correctionCount); ?></strong></div>
<div class="stat"><span>রিপোর্টের সময়কাল</span><strong style="font-size:15px;font-family:var(--font-bn);font-weight:600"><?php echo sv_h($period); ?></strong></div>
<div class="stat"><span>সর্বমোট সংরক্ষিত</span><strong><?php echo sv_num(count($items)); ?></strong></div>
</div>
<?php if ($viewAll && $ownerSummary) { ?>
<div class="report-bar">
<div><h2>ইউজার অনুযায়ী সারাংশ</h2><small>এই সময়কালে কে কয়টি আবেদন করেছে<?php echo $userFilter !== null ? ' · একজন ইউজার নির্বাচিত' : ''; ?></small></div>
<?php if ($userFilter !== null) { ?><div class="actions"><a class="btn btn-ghost" href="saved.php?view=all&amp;range=<?php echo sv_h($mode); ?>&amp;type=<?php echo sv_h($typeFilter); ?><?php echo $mode === 'date' ? '&amp;from=' . sv_h($fromInput) . '&amp;to=' . sv_h($toInput) : ''; ?>">সবাইকে দেখুন</a></div><?php } ?>
</div>
<div class="table-wrap">
<table>
<thead><tr><th>#</th><th>ইউজার</th><th>মোট</th><th>জন্ম</th><th>মৃত্যু</th><th>সংশোধন</th><th></th></tr></thead>
<tbody>
<?php $on = 0; foreach ($ownerSummary as $ow) { $on++; $owName = $ow['name'] !== '' ? $ow['name'] : ('User #' . $ow['user_id']); $owActive = $userFilter !== null && $userFilter === $ow['user_id']; ?>
<tr<?php echo $owActive ? ' style="background:#eef4ff"' : ''; ?>>
<td class="muted"><?php echo sv_num($on); ?></td>
<td class="name"><?php echo sv_h($owName); ?></td>
<td><strong><?php echo sv_num($ow['total']); ?></strong></td>
<td><?php echo sv_num($ow['birth']); ?></td>
<td><?php echo sv_num($ow['death']); ?></td>
<td><?php echo sv_num($ow['correction']); ?></td>
<td><a class="row-link" href="<?php echo sv_h($ownerUrl($ow['user_id'])); ?>">আবেদন দেখুন →</a></td>
</tr>
<?php } ?>
</tbody>
</table>
</div>
<?php } ?>
<div class="report-bar">
<div><h2>আবেদনের তালিকা<?php echo $typeFilter !== 'all' ? ' · ' . sv_h($typeFilterLabel) : ''; ?></h2><small><?php echo sv_h($period); ?><?php echo $typeFilter !== 'all' ? ' · ' . sv_h($typeFilterLabel) : ''; ?></small></div>
<div class="actions"><button type="button" class="btn btn-ghost" onclick="window.print()">প্রিন্ট / PDF</button></div>
</div>
<?php if (!$report) { ?>
<div class="empty"><?php echo $typeFilter === 'all' ? 'এই সময়কালে কোনো সংরক্ষিত আবেদন নেই।' : 'এই সময়কালে নির্বাচিত ধরনের কোনো সংরক্ষিত আবেদন নেই।'; ?></div>
<?php } else { ?>
<div class="table-wrap">
<table>
<thead><tr><th>#</th><th>আবেদন নম্বর</th><th>জমার সময়</th><th>নাম (বাংলা)</th><?php if ($viewAll) { ?><th>ইউজার</th><?php } ?><th>জন্ম/মৃত্যু তারিখ</th><th>মোবাইল</th><th>কার্যালয়</th><th>শেষ তারিখ / কারণ</th><th></th></tr></thead>
<tbody>
<?php $n = 0; foreach ($report as $it) { $n++; $key = (string)($it['key'] ?? ''); if ($key === '') { continue; } $kindRaw = (string)($it['kind'] ?? 'birth'); $kind = in_array($kindRaw, ['death', 'correction'], true) ? $kindRaw : 'birth'; $badge = $kind === 'death' ? 'মৃত্যু' : ($kind === 'correction' ? 'সংশোধন' : 'জন্ম'); $dateVal = $kind === 'death' ? ($it['dod'] ?? '—') : ($it['dob'] ?? '—'); $lastVal = $kind === 'death' ? ($it['cause'] ?? '—') : ($kind === 'correction' ? ($it['correction_type'] ?? '—') : ($it['deadline'] ?? '—')); ?>
<tr>
<td class="muted"><?php echo sv_num($n); ?></td>
<td class="app"><?php echo sv_h((string)($it['application'] ?? '—')); ?><br><span class="badge <?php echo $kind; ?>"><?php echo $badge; ?></span></td>
<td><?php echo sv_h((string)($it['submitted_at'] ?? '—')); ?></td>
<td class="name"><?php echo sv_h((string)($it['name_bn'] ?? '')); ?><?php $en = trim((string)($it['name_en'] ?? '')); echo $en !== '' ? '<br><small class="muted">' . sv_h($en) . '</small>' : ''; ?></td>
<?php if ($viewAll) { ?><td><?php $owCell = trim((string)($it['user_name'] ?? '')); echo sv_h($owCell !== '' ? $owCell : ('User #' . (int)($it['user_id'] ?? 0))); ?></td><?php } ?>
<td><?php echo sv_h((string)$dateVal); ?></td>
<td><?php echo sv_h((string)($it['phone'] ?? '—')); ?></td>
<td><?php echo sv_h((string)($it['office'] ?? '—')); ?><?php $unionBn = trim((string)($it['office_union_bn'] ?? '')); echo $unionBn !== '' ? '<br><small class="muted">' . sv_h($unionBn) . '</small>' : ''; ?></td>
<td><?php echo sv_h((string)$lastVal); ?></td>
<td><a class="row-link" href="<?php echo sv_h($detailUrl($key)); ?>">বিস্তারিত →</a></td>
</tr>
<?php } ?>
</tbody>
</table>
</div>
<?php } ?>
<div class="notice">এই তালিকা শুধু সফলভাবে জমা হওয়া আবেদনের স্থানীয় রেকর্ড। প্রিন্ট করে সংরক্ষণ করতে পারেন।</div>
</div>
</div>
</div></main>
<?php
$reportMain = ob_get_clean();
if ($svAjax) {
    sv_ajax_out($reportTitle, $reportMain, $typeQuickLinks);
}
sv_page_open($reportTitle, 'report', $typeQuickLinks);
echo $reportMain;
sv_page_close();
