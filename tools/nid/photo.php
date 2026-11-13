<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_login();
if (!is_admin() && !is_udc()) {
    http_response_code(403);
    exit;
}
$thumb = ($_GET['thumb'] ?? '') === '1';
$file = REPDOC_LOVE . '/nid/' . ($thumb ? 'face_thumb.jpg' : 'face.jpg');
if (!is_file($file)) {
    $file = REPDOC_ROOT . '/src/assets/image/avatar-udc.png';
}
if (!is_file($file)) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . (str_ends_with(strtolower($file), '.png') ? 'image/png' : 'image/jpeg'));
header('Content-Length: ' . (string) filesize($file));
header('Cache-Control: private, max-age=300, no-transform');
header('X-Content-Type-Options: nosniff');
readfile($file);
