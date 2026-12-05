<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_login();
if (!is_admin() && !is_udc()) {
    redirect(repdoc_url('Entrepreneur/apply/'));
}
repdoc_security_headers();
require __DIR__ . '/afrs.php';

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$panelUrl = repdoc_panel_home();
$me = current_user();
$userId = (int) ($me['id'] ?? 0);
$isAdmin = is_admin();
$toolKey = 'nid_face';
$toolPrices = tool_prices();
$toolRow = $toolPrices[$toolKey] ?? ['price' => 0, 'active' => 1];
$price = (int) ($toolRow['price'] ?? 0);
$toolActive = (int) ($toolRow['active'] ?? 1) === 1;
$balance = user_balance($userId);
$hasSub = user_has_active_subscription($userId);
$subUntil = $hasSub ? user_subscription_until($userId) : null;
$subOnly = repdoc_subscription_only();
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$csrfOk = !$isPost || csrf_verify((string)($_POST['csrf_token'] ?? ''));
$urlValue = $isPost ? trim((string)($_POST['url'] ?? '')) : '';
$formUrl = $urlValue;
if (!$toolActive) {
    $error = 'This tool is currently off. An admin can enable it from the admin panel.';
} elseif ($isPost && !$csrfOk) {
    $error = 'নিরাপত্তা টোকেন মেলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
} else {
    $error = null;
}
$result = null;
$canRun = $toolActive && ($isAdmin || $hasSub || (!$subOnly && ($price <= 0 || $balance >= $price)));

if ($isPost && $csrfOk && $toolActive) {
    set_time_limit(180);
    $started = microtime(true);
    $steps = [];
    $mqttLog = [];
    $job = '';
    $fp = null;
    $buf = '';
    $photoLabel = 'Default photo';
    $charged = 0;
    $chargeError = false;

    try {
        if ($urlValue === '') {
            throw new RuntimeException('Paste a wallet link or upload the QR first.');
        }

        $t = microtime(true);
        $info = afrs_decrypt($urlValue);
        $job = $info['jobId'];
        $steps[] = ['Decrypt link', 'ok', 'Job ' . afrs_mask($job), (int)round((microtime(true) - $t) * 1000)];

        $photoPath = REPDOC_LOVE . '/nid/face.jpg';
        if (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('The photo upload did not complete.');
            }
            if ((int)$_FILES['photo']['size'] > 8 * 1024 * 1024) {
                throw new RuntimeException('Keep the face photo under 8 MB.');
            }
            $tmp = (string)$_FILES['photo']['tmp_name'];
            $infoImg = @getimagesize($tmp);
            if (!$infoImg || ($infoImg['mime'] ?? '') !== 'image/jpeg') {
                throw new RuntimeException('Use a JPEG face photo.');
            }
            $photoPath = $tmp;
            $photoLabel = (string)$_FILES['photo']['name'];
        }

        $bytes = file_get_contents($photoPath);
        if ($bytes === false || strlen($bytes) < 1000) {
            throw new RuntimeException('The face photo could not be read.');
        }

        $charge = charge_tool($toolKey, 'nidface_' . bin2hex(random_bytes(8)));
        if (!$charge['ok']) {
            $chargeError = true;
            throw new RuntimeException((string) $charge['message']);
        }
        $charged = (int) ($charge['charged'] ?? 0);

        $t = microtime(true);
        [$fp, $buf, $mqttError] = afrs_mqtt_connect($job);
        if ($fp) {
            $steps[] = ['Open live status', 'ok', 'Subscribed on MQTT', (int)round((microtime(true) - $t) * 1000)];
        } else {
            $steps[] = ['Open live status', 'warn', (string)$mqttError, (int)round((microtime(true) - $t) * 1000)];
        }

        $t = microtime(true);
        [$code, $body, $curlError] = afrs_put($info['upload'], $bytes);
        if ($code !== 200) {
            throw new RuntimeException('Photo upload failed with HTTP ' . $code . ($curlError !== '' ? ' — ' . $curlError : ''));
        }
        $steps[] = ['Upload face', 'ok', 'HTTP 200 · ' . number_format(strlen($bytes)) . ' bytes', (int)round((microtime(true) - $t) * 1000)];

        $t = microtime(true);
        [$code, $body, $curlError] = afrs_commence($job);
        if ($code !== 202 && $code !== 200) {
            throw new RuntimeException('Commence failed with HTTP ' . $code . ($curlError !== '' ? ' — ' . $curlError : ''));
        }
        $steps[] = ['Commence job', 'ok', 'HTTP ' . $code, (int)round((microtime(true) - $t) * 1000)];

        $final = null;
        if ($fp) {
            $t = microtime(true);
            $final = afrs_mqtt_wait($fp, $buf, 75, $mqttLog);
            afrs_mqtt_close($fp);
            $fp = null;
            $finalState = $final === null ? 'warn' : (strtoupper($final) === 'MATCH' ? 'ok' : 'warn');
            $steps[] = [
                'Face match',
                $finalState,
                $final ?? 'No final status within 75s',
                (int)round((microtime(true) - $t) * 1000),
            ];
        } else {
            $steps[] = ['Face match', 'warn', 'MQTT unavailable — watch the claim tab', 0];
        }

        $result = [
            'job' => $job,
            'final' => $final,
            'steps' => $steps,
            'mqtt' => $mqttLog,
            'elapsed' => microtime(true) - $started,
            'photo' => $photoLabel,
            'charged' => $charged,
            'failed' => false,
        ];
        log_usage($userId, $toolKey, 'ok', 'job:' . afrs_mask($job) . ' final:' . ($final ?? 'none') . ' charged:' . $charged);
        $formUrl = '';
    } catch (Throwable $e) {
        if ($fp) {
            afrs_mqtt_close($fp);
        }
        $error = $e->getMessage();
        $result = [
            'job' => $job,
            'final' => null,
            'steps' => $steps,
            'mqtt' => $mqttLog,
            'elapsed' => microtime(true) - $started,
            'photo' => $photoLabel,
            'charged' => $charged,
            'failed' => true,
        ];
        if (!$chargeError) {
            log_usage($userId, $toolKey, 'error', 'run-failed:' . mb_substr((string) $e->getMessage(), 0, 180));
        }
    }
}

$final = $result['final'] ?? null;
$isMatch = $final !== null && strtoupper((string)$final) === 'MATCH';
$claimUrl = $final !== null
    ? 'https://services.nidw.gov.bd/nid-pub/claim-account/v2-afrs-check/' . rawurlencode((string)$final)
    : '';

$broker = [];
foreach (($result['mqtt'] ?? []) as $entry) {
    $value = trim((string)($entry[1] ?? ''));
    if ($value === '' || stripos($value, 'Subscribed') !== false) {
        continue;
    }
    if (!in_array($value, $broker, true)) {
        $broker[] = $value;
    }
}
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#0b57d0">
<title>এনআইডি ফেস ভেরিফিকেশন — Repdoc</title>
<link rel="icon" href="../../public/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="../../public/favicon.png">
<link rel="apple-touch-icon" href="../../public/apple-touch-icon.png">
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
@media print{:root{--font-bn:'Hind Siliguri','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif}.site-head,.hero-banner,.quickbar,.site-footer,.cta-band,.search-panel,.pager,.mini-select,.actions{display:none!important}body{background:#fff;background-image:none}.wrap{width:100%;max-width:none;margin:0}main{padding:0}.panel-card,.stat-card{box-shadow:none!important;border-color:#ccc!important}.table-wrap{overflow:visible!important}table{min-width:0!important}}

.tabs{display:flex;gap:6px;background:var(--blue-soft);border:1px solid var(--line);border-radius:12px;padding:5px;width:max-content;margin-bottom:14px}
.tab{border:0;background:transparent;color:var(--muted);font:600 13px var(--font-bn);padding:8px 16px;border-radius:9px;cursor:pointer}
.tab.active{background:#fff;color:var(--blue);box-shadow:0 2px 8px -4px rgba(11,87,208,.4)}
.tab-panel{display:block}
.hidden{display:none!important}
.nid-input{width:100%;min-height:96px;resize:vertical;border:1px solid var(--line);border-radius:12px;padding:12px 14px;font:13px/1.55 var(--font-en);color:var(--ink);background:#fbfdff}
.nid-input:focus{outline:2px solid rgba(11,87,208,.25);border-color:var(--blue)}
.input-wrap{position:relative}
.paste-btn{position:absolute;top:10px;right:10px;border:1px solid var(--line);background:#fff;border-radius:8px;padding:6px 12px;font:600 12px var(--font-bn);color:var(--blue);cursor:pointer}
.dropzone{display:flex;flex-direction:column;align-items:center;gap:6px;border:1.5px dashed #b9cbe8;border-radius:14px;padding:26px 16px;text-align:center;cursor:pointer;background:#f8fbff}
.dropzone.dragover{border-color:var(--blue);background:var(--blue-soft)}
.dropzone strong{font-size:14px}
.dropzone span{color:var(--muted);font-size:12.5px}
.dropzone small{color:#8b98ac;font-size:11px}
.drop-icon{width:44px;height:44px;border-radius:12px;background:var(--blue-soft);color:var(--blue);display:grid;place-items:center}
.qr-preview{max-height:140px;border-radius:10px;border:1px solid var(--line)}
.decode-status{min-height:18px;font-size:12.5px;margin-top:8px;color:var(--muted)}
.decode-status.ok{color:var(--green)}
.decode-status.bad{color:#c0392b}
.photo-row{display:flex;align-items:center;gap:12px;margin-top:16px;padding:12px;border:1px solid var(--line);border-radius:12px;background:#fbfdff}
.photo-thumb{width:46px;height:46px;border-radius:10px;overflow:hidden;background:#eef3fa;flex:0 0 auto}
.photo-thumb img{width:100%;height:100%;object-fit:cover}
.photo-copy{display:flex;flex-direction:column;line-height:1.35;flex:1;min-width:0}
.photo-copy strong{font-size:13px}
.photo-copy span{font-size:11.5px;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ghost-btn{border:1px solid var(--line);background:#fff;border-radius:9px;padding:8px 14px;font:600 12.5px var(--font-bn);color:var(--ink);cursor:pointer}
.cost-line{margin:14px 0;font-size:12.5px;color:var(--muted)}
.cost-line strong{color:var(--ink)}
.cost-line.warn{color:#c0392b}
.run-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;border:0;border-radius:12px;background:linear-gradient(135deg,#0b57d0,#093b9c);color:#fff;font:700 14px var(--font-bn);padding:13px 18px;cursor:pointer}
.run-btn:disabled{opacity:.55;cursor:not-allowed}
.form-foot{display:flex;align-items:center;gap:7px;justify-content:center;margin-top:10px;font-size:11.5px;color:var(--muted)}
.live-dot{width:7px;height:7px;border-radius:50%;background:var(--green)}
.form-error{background:#fdecea;border:1px solid #f5c6c0;color:#a12a1d;border-radius:10px;padding:10px 14px;font-size:13px;margin-bottom:14px}
.result-top{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:6px}
.status-badge{font:700 11.5px var(--font-en);letter-spacing:.4px;text-transform:uppercase;border-radius:999px;padding:5px 11px}
.status-badge.ok{background:#e7f7ef;color:#0d7a4d}
.status-badge.warn{background:#fdf3e7;color:#a8680a}
.status-badge.bad{background:#fdecea;color:#a12a1d}
.status-badge.neutral{background:var(--blue-soft);color:var(--blue)}
.result-time{font-size:12px;color:var(--muted)}
.result-charge{font-size:12px;color:var(--muted);margin-bottom:10px}
.result-title{margin:0 0 6px;font-size:17px}
.job-line{font-size:12.5px;color:var(--muted);margin:10px 0}
.job-line span{font-family:var(--font-en);color:var(--ink);word-break:break-all}
.run-steps{list-style:none;margin:14px 0 0;padding:0;display:flex;flex-direction:column;gap:8px}
.step{display:flex;align-items:flex-start;gap:10px;border:1px solid var(--line);border-radius:10px;padding:10px 12px;background:#fbfdff}
.step-dot{width:8px;height:8px;border-radius:50%;margin-top:6px;background:#c6d3e6;flex:0 0 auto}
.step.ok .step-dot{background:var(--green)}
.step.warn .step-dot{background:var(--orange)}
.step div{flex:1;min-width:0}
.step strong{display:block;font-size:13px}
.step span{font-size:12px;color:var(--muted);word-break:break-word}
.step-time{font-size:11.5px;color:#8b98ac;font-family:var(--font-en);flex:0 0 auto}
.broker-log{margin-top:12px;font-size:12px;color:var(--muted);border-top:1px dashed var(--line);padding-top:10px;word-break:break-word}
.broker-label{font-weight:700;color:var(--ink);margin-right:6px}
.claim-box{margin-top:14px;border:1px solid var(--line);border-radius:12px;padding:14px;background:var(--blue-soft)}
.claim-box strong{font-size:13px}
.claim-box p{margin:4px 0 8px;font-size:12px;color:var(--muted)}
.claim-url{font-family:var(--font-en);font-size:11.5px;word-break:break-all;background:#fff;border:1px solid var(--line);border-radius:8px;padding:8px 10px}
.claim-actions{display:flex;gap:8px;margin-top:10px;flex-wrap:wrap}
.copy-btn{border:1px solid #c9d9f2;background:#fff;color:var(--blue);border-radius:8px;padding:7px 12px;font:600 12px var(--font-bn);cursor:pointer}
.again-link{display:inline-block;margin-top:14px;font-weight:600;color:var(--blue);text-decoration:none;font-size:13px}
.overlay{position:fixed;inset:0;background:rgba(6,20,48,.55);display:grid;place-items:center;z-index:60;padding:20px}
.overlay[hidden]{display:none!important}
.overlay-card{background:#fff;border-radius:16px;padding:26px 30px;text-align:center;max-width:340px;box-shadow:0 24px 60px -30px rgba(0,0,0,.5)}
.overlay-card h3{margin:12px 0 4px;font-size:16px}
.overlay-card p{margin:0;color:var(--muted);font-size:12.5px}
.overlay-note{display:block;margin-top:10px;font-size:11.5px;color:#8b98ac}
.spinner{width:34px;height:34px;border-radius:50%;border:3px solid #dce8fb;border-top-color:var(--blue);animation:spin .9s linear infinite;margin:0 auto}
@keyframes spin{to{transform:rotate(360deg)}}
</style>
<script src="assets/jsQR.js" defer></script>
<script src="assets/app.js" defer></script>
</head>
<body data-has-result="<?= $result ? '1' : '0' ?>">
<header class="site-head"><div class="wrap head-inner"><a class="brand" href="../../index.php" aria-label="Repdoc"><img src="../../src/assets/image/logo.png" alt="Repdoc" width="120" height="40" decoding="async"><span class="brand-copy"><strong>Repdoc</strong><small>ভোটার ও এনআইডি তথ্য</small></span></a><nav class="main-nav" aria-label="প্রধান মেনু"><a href="../../index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>হোম</a><a class="active" href="index.php" aria-current="page"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="11" r="2"/><path d="M6 16c0-1.5 1-2.5 2-2.5s2 1 2 2.5"/><path d="M13 10h5M13 14h4"/></svg>এনআইডি টুল</a><a href="../../votersearch-V2/find/index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>ভোটার সার্চ</a></nav><a class="login-pill" href="<?= e($panelUrl) ?>">ড্যাশবোর্ড</a><?php if ($isAdmin): ?><a class="login-pill" href="<?= e(repdoc_url('admin/tool-manager.php') . '?tool=nid-face') ?>" style="margin-left:8px">সেটিংস</a><?php endif; ?></div></header>
<main>
<section class="hero-banner"><div class="wrap hero-inner"><div class="hero-copy"><h1>এনআইডি ফেস<br>ভেরিফিকেশন</h1><p>ওয়ালেট লিংক পেস্ট করুন বা QR স্ক্রিনশট আপলোড করুন — ফেস ফটোসহ লাইভ স্ট্যাটাস পান।</p><div class="hero-actions"><a class="btn btn-white" href="#runPanel">রান শুরু করুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a><a class="btn btn-clear" href="../../votersearch-V2/find/index.php">ভোটার সার্চ</a></div></div></div></section>
<div class="wrap">
<div class="stats-grid">
<div class="stat-card"><div><span>প্রতি রান</span><strong><?= $hasSub ? 'সাবস্ক্রিপশন' : ($price > 0 ? e(number_format($price)) . ' ক্রেডিট' : 'ফ্রি') ?></strong></div></div>
<div class="stat-card"><div><span>ব্যালেন্স</span><strong><?= $isAdmin ? 'অ্যাডমিন' : e(number_format($balance)) ?></strong></div></div>
<div class="stat-card"><div><span>টুল স্ট্যাটাস</span><strong><?= $toolActive ? 'চালু' : 'বন্ধ' ?></strong></div></div>
</div>
<section class="panel-card" id="runPanel">
<div class="panel-head"><div><span class="eyebrow">এনআইডি টুল</span><h2>ওয়ালেট লিংক দিন</h2><p>লিংক পেস্ট করুন, ফেস ফটো বেছে নিন, তারপর রান করুন।</p></div></div>
<div style="padding:18px">
<?php if ($error && !$result): ?>
<div class="form-error" role="alert"><?= h($error) ?></div>
<?php elseif ($subOnly && !$isAdmin && !$hasSub): ?>
<div class="form-error" role="alert">এই টুলটি এখন সাবস্ক্রিপশন-ভিত্তিক — <a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন কিনুন</a></div>
<?php elseif ($price > 0 && !$isAdmin && !$hasSub && $balance < $price): ?>
<div class="form-error" role="alert">ব্যালেন্স যথেষ্ট নয় — প্রতি রানে <?= number_format($price) ?> ক্রেডিট লাগবে; আপনার ব্যালেন্স <?= number_format($balance) ?>।</div>
<?php endif; ?>
<form method="post" action="index.php" enctype="multipart/form-data" id="runForm" novalidate autocomplete="off">
<?= csrf_field() ?>
<div class="tabs" role="tablist" aria-label="ইনপুট পদ্ধতি">
<button type="button" class="tab active" data-tab="url" role="tab" aria-selected="true">লিংক পেস্ট</button>
<button type="button" class="tab" data-tab="qr" role="tab" aria-selected="false">QR আপলোড</button>
</div>
<div class="tab-panel" data-panel="url">
<div class="input-wrap">
<textarea id="urlInput" name="url" rows="3" spellcheck="false" class="nid-input" aria-label="ওয়ালেট লিংক" placeholder="https://services.nidw.gov.bd/...frs_token=..."><?= h($formUrl) ?></textarea>
<button type="button" class="paste-btn" id="pasteBtn">পেস্ট</button>
</div>
</div>
<div class="tab-panel hidden" data-panel="qr">
<div class="dropzone" id="dropzone" role="button" tabindex="0" aria-label="QR স্ক্রিনশট আপলোড করুন">
<input type="file" id="qrFile" accept="image/*" hidden>
<img class="qr-preview" id="qrPreview" alt="" hidden>
<div class="drop-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8V6a2 2 0 012-2h2M16 4h2a2 2 0 012 2v2M20 16v2a2 2 0 01-2 2h-2M8 20H6a2 2 0 01-2-2v-2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><rect x="8" y="8" width="3" height="3" rx=".6" stroke="currentColor" stroke-width="1.6"/><rect x="13" y="8" width="3" height="3" rx=".6" stroke="currentColor" stroke-width="1.6"/><rect x="8" y="13" width="3" height="3" rx=".6" stroke="currentColor" stroke-width="1.6"/><path d="M13 13h1.5v1.5H13zM16.5 13H16v1.5h.5zM13 16.5h1.5V16H13zM15.5 15.5H16V16h-.5z" fill="currentColor"/></svg></div>
<strong>QR স্ক্রিনশট ছেড়ে দিন</strong>
<span>অথবা ক্লিক করে ছবি বেছে নিন</span>
<small>ড্র্যাগ, ক্লিক বা Ctrl+V পেস্ট · ব্রাউজারেই ডিকোড হয়</small>
</div>
<div class="decode-status" id="decodeStatus" aria-live="polite"></div>
</div>
<div class="photo-row">
<div class="photo-thumb" id="photoThumb"><img src="photo.php?thumb=1" alt="ডিফল্ট ফেস ফটো" width="46" height="46"></div>
<div class="photo-copy"><strong>ফেস ফটো</strong><span id="photoName">ডিফল্ট ফেস ফটো</span></div>
<label class="ghost-btn" for="photoInput">পরিবর্তন</label>
<input type="file" id="photoInput" name="photo" accept="image/jpeg" hidden>
</div>
<div class="cost-line<?= (($price > 0 && !$isAdmin && !$hasSub && $balance < $price) || ($subOnly && !$isAdmin && !$hasSub)) ? ' warn' : '' ?>">
<?php if ($isAdmin): ?>
অ্যাডমিন — কোনো চার্জ নেই
<?php elseif ($hasSub): ?>
সাবস্ক্রিপশন চালু আছে — প্রতি রানে কোনো চার্জ নেই<?php if ($subUntil): ?> · মেয়াদ <strong><?= e(date('d M Y', (int) strtotime((string) $subUntil))) ?></strong> পর্যন্ত<?php endif; ?>
<?php elseif ($subOnly): ?>
এই টুলটি সাবস্ক্রিপশন-ভিত্তিক — <a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন কিনুন</a>
<?php elseif ($price > 0): ?>
প্রতি সাবমিটে <strong><?= number_format($price) ?></strong> ক্রেডিট · ব্যালেন্স <strong><?= number_format($balance) ?></strong>
<?php else: ?>
ফ্রি টুল — কোনো চার্জ নেই
<?php endif; ?>
</div>
<button type="submit" class="run-btn" id="runBtn"<?= $canRun ? '' : ' disabled' ?>>
<span>ফেস স্টেপ চালান</span>
<svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
</button>
<div class="form-foot"><span class="live-dot"></span> এনক্রিপ্টেড টোকেন · সাইনড আপলোড · লাইভ স্ট্যাটাস</div>
</form>
</div>
</section>
<?php if ($result): ?>
<section class="panel-card" id="resultCard">
<div class="panel-head"><div><span class="eyebrow">ফলাফল</span><h2>রানের অবস্থা</h2></div><span class="result-time"><?= h(number_format((float)$result['elapsed'], 1)) ?>s</span></div>
<div style="padding:18px">
<div class="result-top">
<?php if ($error): ?>
<span class="status-badge bad">থেমে গেছে</span>
<?php elseif ($isMatch): ?>
<span class="status-badge ok">ম্যাচ</span>
<?php elseif ($final !== null): ?>
<span class="status-badge warn"><?= h($final) ?></span>
<?php else: ?>
<span class="status-badge neutral">কোনো ফাইনাল নেই</span>
<?php endif; ?>
</div>
<div class="result-charge">
<?php if ((int)($result['charged'] ?? 0) > 0): ?>
চার্জ হয়েছে <?= number_format((int)$result['charged']) ?> ক্রেডিট
<?php elseif ($isAdmin): ?>
অ্যাডমিন — কোনো চার্জ নেই
<?php else: ?>
কোনো চার্জ নেই
<?php endif; ?>
</div>
<?php if ($error): ?>
<h3 class="result-title">রান থেমে গেছে।</h3>
<p class="muted"><?= h($error) ?></p>
<?php elseif ($isMatch): ?>
<h3 class="result-title">ফেস স্টেপ সম্পন্ন।</h3>
<p class="muted">AFRS <strong>MATCH</strong> ফেরত দিয়েছে। ক্লেইম ট্যাবটি এখন এগিয়ে যাওয়ার কথা — সেটি সামনে খোলা রাখুন।</p>
<?php elseif ($final !== null): ?>
<h3 class="result-title">AFRS উত্তর দিয়েছে।</h3>
<p class="muted">ব্রোকার <strong><?= h($final) ?></strong> ফেরত দিয়েছে। ক্লেইম ট্যাবে একই স্ট্যাটাস দেখাবে।</p>
<?php else: ?>
<h3 class="result-title">জব পাঠানো হয়েছে।</h3>
<p class="muted">সময়ের মধ্যে কোনো ফাইনাল MQTT স্ট্যাটাস আসেনি। ক্লেইম ট্যাবটি কিছুক্ষণ লক্ষ্য করুন।</p>
<?php endif; ?>
<?php if (!empty($result['job'])): ?>
<div class="job-line">জব <span><?= h($result['job']) ?></span></div>
<?php endif; ?>
<?php if (!empty($result['steps'])): ?>
<ol class="run-steps">
<?php foreach ($result['steps'] as $step): ?>
<li class="step <?= h($step[1]) ?>">
<span class="step-dot"></span>
<div><strong><?= h($step[0]) ?></strong><span><?= h($step[2]) ?></span></div>
<span class="step-time"><?= (int)$step[3] ?>ms</span>
</li>
<?php endforeach; ?>
</ol>
<?php endif; ?>
<?php if (!empty($broker)): ?>
<div class="broker-log"><span class="broker-label">ব্রোকার</span><?= h(implode(' → ', $broker)) ?></div>
<?php endif; ?>
<?php if ($claimUrl !== ''): ?>
<div class="claim-box">
<strong>ক্লেইম স্ট্যাটাস</strong>
<p>ক্লেইম ট্যাব এই URL পোল করে। ট্যাবটি খোলা ও সামনে রাখুন।</p>
<div class="claim-url"><?= h($claimUrl) ?></div>
<div class="claim-actions">
<button type="button" class="copy-btn" data-copy="<?= h($claimUrl) ?>">URL কপি</button>
<button type="button" class="copy-btn" data-copy="<?= h((string)$result['job']) ?>">জব আইডি কপি</button>
</div>
</div>
<?php endif; ?>
<a class="again-link" href="index.php">আরেকটি লিংক রান করুন</a>
</div>
</section>
<?php endif; ?>
</div>
</main>
<footer class="site-footer"><div class="wrap footer-inner"><div class="footer-brand"><img src="../../src/assets/image/logo.png" alt="Repdoc" width="114" height="38" loading="lazy"><div><strong>Repdoc</strong><small>এনআইডি ফেস ভেরিফিকেশন</small></div></div><nav class="footer-nav" aria-label="ফুটার মেনু"><a href="../../index.php">হোম</a><a href="index.php">এনআইডি টুল</a><a href="../../votersearch-V2/find/index.php">ভোটার সার্চ</a></nav><div class="footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div></div></footer>
<div class="overlay" id="runOverlay" hidden><div class="overlay-card"><div class="spinner" aria-hidden="true"></div><h3>ফেস স্টেপ চলছে</h3><p>ডিক্রিপ্ট → আপলোড → কমেন্স → শোনা।</p><span class="overlay-note">এই ট্যাবটি খোলা রাখুন</span></div></div>
</body>
</html>
