<?php
declare(strict_types=1);

/**
 * Repdoc — serve the signed-in user's own profile photo.
 *
 * Photos live in the private love/uploads tree, so they are streamed
 * through here. Only the owner can fetch their own photo — no user id
 * is accepted from the request.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';

$user = current_user();
if ($user === null) {
    http_response_code(404);
    exit;
}

$path = repdoc_user_photo_path((int) $user['id']);
$full = $path !== '' ? repdoc_profile_photo_full_path($path, (int) $user['id']) : '';
if ($full === '') {
    http_response_code(404);
    exit;
}

$info = @getimagesize($full);
$mime = is_array($info) ? (string) ($info['mime'] ?? 'image/jpeg') : 'image/jpeg';
if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
    $mime = 'image/jpeg';
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($full));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($full);
exit;
