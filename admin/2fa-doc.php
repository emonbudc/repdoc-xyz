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
function repdoc_2fa_doc_fail(): never
{
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="bn"><meta charset="utf-8">'
       . '<title>ডকুমেন্ট পাওয়া যায়নি</title>'
       . '<p style="font:16px/1.7 system-ui,sans-serif;max-width:520px;margin:80px auto;text-align:center">'
       . 'ডকুমেন্টটি পাওয়া যায়নি — আবেদনটি হয়তো ইতিমধ্যে নিষ্পত্তি হয়ে গেছে, অথবা লিংকটি ভুল।<br><br>'
       . '<a href="users.php">ব্যবহারকারী পেজে ফিরুন</a></p></html>';
    exit;
}

if (!in_array($kind, ['nid', 'selfie'], true) || $requestId <= 0) {
    repdoc_2fa_doc_fail();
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
if ($rel !== '') {
    $meDoc = current_user();
    repdoc_totp_reset_audit($requestId, 0, (int) ($meDoc['id'] ?? 0), 'view_' . $kind);
}
$full = $rel !== '' ? repdoc_totp_reset_doc_full_path($rel) : null;
if ($full === null) {
    repdoc_2fa_doc_fail();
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
