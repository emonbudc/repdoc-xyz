<?php
declare(strict_types=1);

/**
 * Pdf Tools — JSON result download.
 *
 * Two ways in (config.php deliberately leaves this endpoint unguarded):
 *  1. Logged-in owner with an active subscription (the normal flow).
 *  2. The job's one-time token (?t=...) — phone download managers often
 *     fetch the URL WITHOUT the browser's session cookie, so the cookie
 *     alone cannot be the only key.
 *
 * The job is NOT deleted on the first download: some downloaders retry
 * or re-request, and an instant delete turned those into 404s. The job
 * is removed 10 minutes after its first download (the hourly cleanup
 * in pdf_tools.php remains the outer bound).
 */

require_once __DIR__ . '/config.php';

$slug = (string) ($_GET['tool'] ?? '');
$jobId = (string) ($_GET['job'] ?? '');
$token = (string) ($_GET['t'] ?? '');
$defs = pdf_tools_defs();

if (!isset($defs[$slug])) {
    http_response_code(404);
    exit('Not found');
}

$me = current_user();
$dir = null;
if ($me !== null) {
    $gate = pdf_tools_gate($slug);
    if ($gate['ok']) {
        $dir = pdf_tools_job_dir((int) $me['id'], $jobId);
    }
}
$jobMeta = null;
if ($dir !== null) {
    $jobMeta = json_decode((string) @file_get_contents($dir . '/job.json'), true);
}
if ($dir === null && $token !== '') {
    $found = pdf_tools_find_job($jobId);
    if ($found !== null) {
        $meta = json_decode((string) @file_get_contents($found[1] . '/job.json'), true);
        if (is_array($meta) && !empty($meta['token']) && hash_equals((string) $meta['token'], $token)) {
            $dir = $found[1];
            $jobMeta = $meta;
        }
    }
}

$json = $dir !== null ? $dir . '/out/input.json' : null;
if ($dir === null || $json === null || !is_file($json) || !is_array($jobMeta)) {
    http_response_code(404);
    exit('Not found');
}

// Grace window: expire 10 minutes after the first successful download.
$firstAt = (int) ($jobMeta['downloaded_at'] ?? 0);
if ($firstAt > 0 && time() - $firstAt > 600) {
    pdf_tools_rrmdir($dir);
    http_response_code(404);
    exit('Not found');
}
if ($firstAt === 0) {
    $jobMeta['downloaded_at'] = time();
    @file_put_contents($dir . '/job.json', json_encode($jobMeta, JSON_UNESCAPED_UNICODE));
}

$orig = (string) ($jobMeta['orig_name'] ?? 'converted.pdf');
$downloadName = preg_replace('/\.pdf$/i', '', $orig) . '.json';
// RFC 5987: ASCII fallback + UTF-8 filename* (a raw percent-encoded
// filename= is non-standard and breaks some phone downloaders).
$fallback = preg_replace('/[^\x20-\x7E]/', '_', $downloadName);
$fallback = str_replace(['"', '\\'], '_', $fallback);

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($json);
exit;
