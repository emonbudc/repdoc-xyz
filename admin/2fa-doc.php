<?php
declare(strict_types=1);

/**
 * Admin-only: stream one identity document attached to a 2FA reset
 * request (love/uploads/2fa-reset/…, web-blocked). Mirrors
 * admin/entrepreneur-doc.php: ?request_id=<id>&kind=nid|selfie.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/totp.php';
require_admin();

$requestId = (int) ($_GET['request_id'] ?? 0);
$kind = (string) ($_GET['kind'] ?? '');
if (!in_array($kind, ['nid', 'selfie'], true) || $requestId <= 0) {
    http_response_code(404);
    exit('Not found');
}

$db = repdoc_db();
$row = null;
if ($db) {
    try {
        $st = $db->prepare('SELECT nid_path, selfie_path FROM twofa_reset_requests WHERE id = ? LIMIT 1');
        $st->execute([$requestId]);
        $row = $st->fetch() ?: null;
    } catch (Throwable $e) {
        $row = null;
    }
}

$rel = $row ? (string) ($row[$kind . '_path'] ?? '') : '';
$full = $rel !== '' ? repdoc_totp_reset_doc_full_path($rel) : null;
if ($full === null) {
    http_response_code(404);
    exit('Not found');
}

$finfo = @finfo_open(FILEINFO_MIME_TYPE);
$mime = $finfo ? (string) @finfo_file($finfo, $full) : '';
if ($finfo) {
    finfo_close($finfo);
}
if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
    $mime = 'application/octet-stream';
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($full));
header('Content-Disposition: inline; filename="2fa-' . $kind . '-' . $requestId . '.' . pathinfo($full, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($full);
exit;
