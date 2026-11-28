<?php
declare(strict_types=1);
// Temp read-only inspection: Pdf Tools job dirs + recent conversion history. Removed after.
if (($_GET['k'] ?? '') !== 'a19183522c7d5bdfbd5cd7c6') { http_response_code(404); exit; }
if (time() - (int) filemtime(__FILE__) > 1800) { http_response_code(410); exit; }
header('Content-Type: text/plain; charset=utf-8');
require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/pdf_tools.php';
$base = pdf_tools_jobs_dir();
echo 'jobs dir: ' . $base . "\n";
$now = time();
foreach (glob($base . '/*', GLOB_ONLYDIR) ?: [] as $udir) {
    foreach (glob($udir . '/*', GLOB_ONLYDIR) ?: [] as $jdir) {
        $age = $now - filemtime($jdir);
        $files = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($jdir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) { $files[] = str_replace($jdir . '/', '', $f->getPathname()) . ' (' . $f->getSize() . 'B)'; }
        echo basename($udir) . '/' . basename($jdir) . ' age=' . $age . 's: ' . implode(', ', $files) . "\n";
    }
}
try {
    pdf_tools_ensure_table();
    $rows = repdoc_db()->query('SELECT id, user_id, tool_key, filename, records, created_at FROM pdf_conversions ORDER BY id DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
    echo "recent conversions:\n";
    foreach ($rows as $r) { echo json_encode($r, JSON_UNESCAPED_UNICODE) . "\n"; }
} catch (Throwable $e) { echo 'history read failed: ' . $e->getMessage() . "\n"; }
