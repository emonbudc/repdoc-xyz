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
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>BDRIS Tools — রেকর্ড মার্জ</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<style>
:root{--ink:#142747;--muted:#5b708f;--line:#dbe5f3;--brand:#155eef;--ok:#0f7a4d;--bad:#b42318}
*{box-sizing:border-box}
body{margin:0;padding:28px 16px;background:#f4f7fc;color:var(--ink);font:15px/1.65 system-ui,"Noto Sans Bengali",sans-serif}
.wrap{max-width:760px;margin:0 auto}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:22px;box-shadow:0 18px 40px -34px rgba(18,47,100,.45)}
h1{margin:0 0 4px;font-size:22px}
p.lead{margin:0 0 18px;color:var(--muted)}
.alert{border-radius:10px;padding:11px 14px;margin:0 0 16px}
.alert-ok{background:#ecfdf3;color:var(--ok);border:1px solid #b7ebce}
.alert-bad{background:#fef3f2;color:var(--bad);border:1px solid #fecdca}
.kv{display:grid;grid-template-columns:170px 1fr;gap:8px 14px;margin:14px 0 18px}
.kv dt{color:var(--muted)}
.kv dd{margin:0;font-weight:600}
table{width:100%;border-collapse:collapse;margin:0 0 18px;font-size:13.5px}
th,td{padding:8px 6px;border-bottom:1px solid var(--line);text-align:left}
th{color:var(--muted);font-weight:600}
td:last-child,th:last-child{text-align:right;white-space:nowrap}
.btn{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:9px;padding:11px 18px;background:var(--brand);color:#fff;font:inherit;font-weight:700;cursor:pointer;text-decoration:none}
.btn.secondary{background:#eaf0fb;color:var(--brand)}
.actions{display:flex;gap:10px;flex-wrap:wrap}
.note{margin:16px 0 0;color:var(--muted);font-size:13px}
code{background:#eef3fb;padding:1px 5px;border-radius:4px}
</style>
</head>
<body>
<?php require __DIR__ . '/marquee.php'; ?>
<div class="wrap">
<div class="card">
<h1>রেকর্ড মার্জ</h1>
<p class="lead">বিভক্ত পার্টগুলো একত্র করে <code>find/data/all_records.json</code> তৈরি করুন। ডিপ্লয়ের পর একবার চালান।</p>

<?php if ($flash && ($flash['type'] ?? '') === 'ok'): ?>
<div class="alert alert-ok"><?= e((string) $flash['message']) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
<div class="alert alert-bad"><?= e($error) ?></div>
<?php endif; ?>

<dl class="kv">
<dt>পার্ট সংখ্যা</dt><dd><?= count($parts) ?></dd>
<dt>পার্টের মোট আকার</dt><dd><?= number_format($partsBytes / 1048576, 1) ?> MB</dd>
<dt>মার্জ করা ফাইল</dt><dd><?= $outSize > 0 ? number_format($outSize / 1048576, 1) . ' MB' : 'এখনো তৈরি হয়নি' ?></dd>
<dt>সর্বশেষ মার্জ</dt><dd><?= $outTime > 0 ? e(date('Y-m-d H:i:s', $outTime)) : '—' ?></dd>
</dl>

<table>
<thead><tr><th>পার্ট</th><th>আকার</th></tr></thead>
<tbody>
<?php foreach ($parts as $file): ?>
<tr>
<td><?= e(basename($file)) ?></td>
<td><?= number_format(((int) @filesize($file)) / 1048576, 1) ?> MB</td>
</tr>
<?php endforeach; ?>
<?php if (!$parts): ?>
<tr><td colspan="2">কোনো পার্ট পাওয়া যায়নি।</td></tr>
<?php endif; ?>
</tbody>
</table>

<div class="actions">
<form method="post">
<?= csrf_field() ?>
<button type="submit" class="btn">মার্জ করুন</button>
</form>
<a class="btn secondary" href="find/index.php">সার্চে যান</a>
<a class="btn secondary" href="index.php">BDRIS Tools</a>
</div>
<p class="note">মার্জ করা ফাইলটি Git-এ কমিট হয় না; পার্টগুলোই ডিপ্লয় হয়।</p>
</div>
<?php bt_house_ad('merge'); ?>
</div>
</body>
</html>
