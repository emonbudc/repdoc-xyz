<?php
declare(strict_types=1);
// Temp read-only inspection v2: jobs tree (scandir), usage_log, synthetic job lookup test.
if (($_GET['k'] ?? '') !== 'a19183522c7d5bdfbd5cd7c6') { http_response_code(404); exit; }
if (time() - (int) filemtime(__FILE__) > 3600) { http_response_code(410); exit; }
header('Content-Type: text/plain; charset=utf-8');
require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/pdf_tools.php';
echo 'root: ' . pdf_tools_root() . "\n";
$base = pdf_tools_jobs_dir();
echo 'jobs dir: ' . $base . ' exists=' . (is_dir($base) ? 'yes' : 'no') . "\n";
$walk = function ($dir, $depth) use (&$walk) {
    foreach (scandir($dir) ?: [] as $e) {
        if ($e === '.' || $e === '..') continue;
        $p = $dir . '/' . $e;
        echo str_repeat('  ', $depth) . $e . (is_dir($p) ? '/' : ' (' . filesize($p) . 'B)') . ' mtime=' . date('H:i:s', (int) filemtime($p)) . "\n";
        if (is_dir($p) && $depth < 3) $walk($p, $depth + 1);
    }
};
if (is_dir($base)) $walk($base, 0);
try {
    $rows = repdoc_db()->query("SELECT user_id, tool_key, status, detail, created_at FROM usage_log WHERE tool_key LIKE 'pdf%' ORDER BY id DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
    echo "usage_log pdf rows:\n";
    foreach ($rows as $r) { echo json_encode($r, JSON_UNESCAPED_UNICODE) . "\n"; }
    if (!$rows) echo "(none)\n";
} catch (Throwable $e) { echo 'usage_log read failed: ' . $e->getMessage() . "\n"; }
// Synthetic job: prove the download lookup path works on this host.
$uid = 999999; $jid = bin2hex(random_bytes(8));
$dir = $base . '/' . $uid . '/' . $jid;
@mkdir($dir . '/out', 0770, true);
file_put_contents($dir . '/job.json', json_encode(['orig_name' => 'probe.pdf']));
file_put_contents($dir . '/out/input.json', '{"ok":true}');
$found = pdf_tools_job_dir($uid, $jid);
echo 'synthetic job lookup: ' . ($found !== null && is_file($found . '/out/input.json') ? 'OK' : 'FAILED') . "\n";
pdf_tools_rrmdir($base . '/' . $uid);
