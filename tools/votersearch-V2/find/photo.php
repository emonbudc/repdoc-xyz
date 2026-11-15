<?php
declare(strict_types=1);

require __DIR__ . '/../guard.php';

$rel = (string) ($_GET['p'] ?? '');
if ($rel === '' || !preg_match('#^photos/[A-Za-z0-9._\-]+/[A-Za-z0-9._\-]+\.jpe?g$#i', $rel)) {
    http_response_code(404);
    exit;
}

$base = realpath(__DIR__ . '/../photos');
$file = realpath(__DIR__ . '/../' . $rel);

if ($base === false || $file === false || !str_starts_with($file, $base . DIRECTORY_SEPARATOR) || !is_file($file)) {
    http_response_code(404);
    exit;
}

header('Content-Type: image/jpeg');
header('Content-Length: ' . (string) filesize($file));
header('Cache-Control: private, max-age=86400');
header('X-Content-Type-Options: nosniff');
readfile($file);
