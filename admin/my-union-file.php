<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/my_union.php';
require_admin();

$mime = static function (string $path): string {
    if (function_exists('mime_content_type')) {
        $type = @mime_content_type($path);
        if (is_string($type) && $type !== '') return $type;
    }
    return 'application/octet-stream';
};

$send = static function (string $path, bool $inline, string $downloadName = '') use ($mime): never {
    $name = $downloadName !== '' ? $downloadName : basename($path);
    $fallback = (string) preg_replace('/[^\x20-\x7E]/', '_', $name);
    $fallback = str_replace(['"', '\\'], '_', $fallback);

    header('Content-Type: ' . $mime($path));
    header('Content-Length: ' . (string) filesize($path));
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment')
        . '; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, ' . ($inline ? 'max-age=300' : 'no-store'));
    readfile($path);
    exit;
};

$notFound = static function (): never {
    http_response_code(404);
    exit('Not found');
};

$kind = strtolower((string) ($_GET['kind'] ?? ''));

if ($kind === 'photo') {
    $photo = repdoc_union_photo_path();
    if ($photo === '' || !is_file($photo)) $notFound();
    $send($photo, true, 'chairman-photo.' . pathinfo($photo, PATHINFO_EXTENSION));
}

if ($kind === 'program') {
    $dir = repdoc_union_program_dir((string) ($_GET['id'] ?? ''));
    $file = repdoc_union_normalize_path((string) ($_GET['file'] ?? ''));
    if ($dir === null || $file === '' || str_contains($file, '/')) $notFound();
    $abs = realpath($dir . DIRECTORY_SEPARATOR . $file);
    if ($abs === false || !is_file($abs) || !str_starts_with($abs, $dir . DIRECTORY_SEPARATOR)) $notFound();
    $send($abs, false);
}

$rel = repdoc_union_normalize_path((string) ($_GET['path'] ?? ''));
$abs = repdoc_union_resolve_path($rel);
if ($rel === '' || $abs === null || !is_file($abs)) $notFound();
$send($abs, false);
