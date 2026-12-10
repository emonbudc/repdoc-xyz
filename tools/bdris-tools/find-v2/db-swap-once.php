<?php
// One-time DB swap endpoint (token-protected, self-deleting).
// Uploads brn-new.db.part in chunks into love/brn-search-v2/, verifies
// sha256 + record count, swaps it in as brn.db, keeps brn-old.db for
// rollback until cleanup. Delete this file from the repo after use.
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');

$token = '4d7bb8d9e44aee7026ad4f7fffa1080c';
if (!hash_equals($token, (string)($_SERVER['HTTP_X_TOKEN'] ?? ''))) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'forbidden']);
    exit;
}

$dir = dirname(__DIR__, 3) . '/love/brn-search-v2';
$part = $dir . '/brn-new.db.part';
$action = (string)($_GET['action'] ?? '');

if ($action === 'chunk') {
    $offset = max(0, (int)($_GET['offset'] ?? 0));
    $body = file_get_contents('php://input');
    if ($body === false || $body === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'empty_chunk']);
        exit;
    }
    if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
    $fh = fopen($part, 'c+b');
    if ($fh === false) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'open_failed']);
        exit;
    }
    flock($fh, LOCK_EX);
    fseek($fh, $offset);
    fwrite($fh, $body);
    fflush($fh);
    $size = fstat($fh)['size'];
    flock($fh, LOCK_UN);
    fclose($fh);
    echo json_encode(['ok' => true, 'size' => $size]);
    exit;
}

if ($action === 'finish') {
    $expectSize = (int)($_GET['size'] ?? 0);
    $expectHash = strtolower((string)($_GET['sha256'] ?? ''));
    if (!is_file($part) || filesize($part) !== $expectSize) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'size_mismatch', 'size' => is_file($part) ? filesize($part) : 0]);
        exit;
    }
    if (!hash_equals($expectHash, hash_file('sha256', $part))) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'hash_mismatch']);
        exit;
    }
    try {
        $pdo = new PDO('sqlite:file:' . $part . '?mode=ro', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $count = (int)$pdo->query('SELECT COUNT(*) FROM records')->fetchColumn();
        $schema = (string)$pdo->query("SELECT value FROM meta WHERE key = 'schema_version'")->fetchColumn();
        $pdo = null;
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'db_check_failed']);
        exit;
    }
    if ($count <= 0) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'empty_db']);
        exit;
    }
    $live = $dir . '/brn.db';
    if (is_file($live)) {
        @unlink($dir . '/brn-old.db');
        if (!rename($live, $dir . '/brn-old.db')) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'backup_rename_failed']);
            exit;
        }
    }
    if (!rename($part, $live)) {
        // Roll back.
        if (is_file($dir . '/brn-old.db')) { @rename($dir . '/brn-old.db', $live); }
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'swap_failed']);
        exit;
    }
    echo json_encode(['ok' => true, 'records' => $count, 'schema_version' => $schema]);
    exit;
}

if ($action === 'cleanup') {
    @unlink($dir . '/brn-old.db');
    @unlink($part);
    echo json_encode(['ok' => true]);
    @unlink(__FILE__);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'bad_action']);
