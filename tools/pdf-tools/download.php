<?php
declare(strict_types=1);

/**
 * Pdf Tools — one-time JSON download. Login + subscription gated,
 * ownership-checked via the per-user job folder; the job is deleted
 * right after the file is streamed.
 */

require_once __DIR__ . '/config.php';

$slug = (string) ($_GET['tool'] ?? '');
$jobId = (string) ($_GET['job'] ?? '');
$defs = pdf_tools_defs();
$me = current_user();

if (!isset($defs[$slug]) || $me === null) {
    http_response_code(404);
    exit('Not found');
}
$gate = pdf_tools_gate($slug);
if (!$gate['ok']) {
    http_response_code(403);
    exit('Forbidden');
}
$dir = pdf_tools_job_dir((int) $me['id'], $jobId);
$json = $dir !== null ? $dir . '/out/input.json' : null;
if ($json === null || !is_file($json)) {
    http_response_code(404);
    exit('Not found');
}

$jobMeta = json_decode((string) @file_get_contents($dir . '/job.json'), true);
$orig = (string) ($jobMeta['orig_name'] ?? 'converted.pdf');
$downloadName = preg_replace('/\.pdf$/i', '', $orig) . '.json';

header('Content-Type: application/json; charset=utf-8');
header('Content-Length: ' . filesize($json));
header('Content-Disposition: attachment; filename="' . rawurlencode($downloadName) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($json);

// One-time download: remove the whole job (input PDF + output).
pdf_tools_rrmdir($dir);
exit;
