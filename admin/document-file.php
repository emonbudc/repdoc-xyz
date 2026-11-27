<?php
declare(strict_types=1);

/**
 * Repdoc — admin-only streamer for document-log files kept in love/.
 *
 * Some generators (prottoyon) store the applicant photo under
 * love/uploads/, which the web server blocks from direct access — so the
 * direct URL the Document Logs list used to print always failed (403).
 * This endpoint authenticates an admin, loads the log row, checks the
 * stored path stays inside love/, then streams the file inline. Web-path
 * files (genaretor/... uploads) are not served here; the list links those
 * directly as before.
 */

require_once __DIR__ . '/../src/bootstrap.php';
require_admin();

$logId = (int) ($_GET['log'] ?? 0);
$kind  = (string) ($_GET['kind'] ?? 'photo');
if (!in_array($kind, ['photo', 'signature'], true)) {
    $kind = 'photo';
}

$path = '';
if ($logId > 0 && ($db = repdoc_db())) {
    try {
        $st = $db->prepare('SELECT photo, signature FROM document_logs WHERE id = ?');
        $st->execute([$logId]);
        $row = $st->fetch();
        if (is_array($row)) {
            $path = (string) ($row[$kind] ?? '');
        }
    } catch (Throwable $e) {
        $path = '';
    }
}

// Only love/ paths are private-streamed; anything else is a bad request here.
$full = '';
if ($path !== '' && str_starts_with($path, 'love/')) {
    $root = realpath(REPDOC_ROOT . '/love');
    $real = realpath(REPDOC_ROOT . '/' . ltrim($path, '/'));
    if ($root !== false && $real !== false
        && str_starts_with($real, $root . DIRECTORY_SEPARATOR)
        && is_file($real)) {
        $full = $real;
    }
}

if ($full === '') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'File not found.';
    exit;
}

$mime = '';
try {
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($full);
    }
} catch (Throwable $e) {}
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'], true)) {
    $mime = 'application/octet-stream';
}

$ext = strtolower((string) pathinfo($full, PATHINFO_EXTENSION));
$filename = 'document-' . $logId . '-' . $kind . ($ext !== '' ? '.' . $ext : '');

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($full));
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($full);
exit;
