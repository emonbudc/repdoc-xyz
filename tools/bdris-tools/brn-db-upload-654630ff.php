<?php
// Temporary one-time Search V2 DB upload endpoint (2026-12-20). Neutralised after use.
declare(strict_types=1);
@set_time_limit(0);
header('Content-Type: application/json');
$hash = 'b3c40a8adaf1763d96fb50d32ca3726b2e23e710d651df59aedc656815c92dab';
$tok = $_SERVER['HTTP_X_UPLOAD_TOKEN'] ?? '';
if (!hash_equals($hash, hash('sha256', (string)$tok))) {
    http_response_code(404);
    echo json_encode(['ok' => false]);
    exit;
}
$dir = dirname(__DIR__, 2) . '/love/brn-search-v2';
if (!is_dir($dir)) @mkdir($dir, 0775, true);
$tmp = $dir . '/brn.db.uploading';
$live = $dir . '/brn.db';
$action = $_GET['action'] ?? '';
if ($action === 'chunk') {
    $offset = (int)($_GET['offset'] ?? -1);
    $data = file_get_contents('php://input');
    if ($offset < 0 || $data === false) { http_response_code(400); echo json_encode(['ok'=>false]); exit; }
    $fp = fopen($tmp, 'c+b');
    flock($fp, LOCK_EX);
    fseek($fp, $offset);
    fwrite($fp, $data);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    echo json_encode(['ok' => true, 'offset' => $offset, 'bytes' => strlen($data)]);
    exit;
}
if ($action === 'status') {
    echo json_encode(['ok' => true,
        'tmp_size' => is_file($tmp) ? filesize($tmp) : 0,
        'live_size' => is_file($live) ? filesize($live) : 0]);
    exit;
}
if ($action === 'finalize') {
    $expectSize = (int)($_GET['size'] ?? 0);
    $expectSha = (string)($_GET['sha256'] ?? '');
    if (!is_file($tmp) || filesize($tmp) !== $expectSize) {
        echo json_encode(['ok' => false, 'error' => 'size', 'tmp_size' => is_file($tmp) ? filesize($tmp) : 0]);
        exit;
    }
    $sha = hash_file('sha256', $tmp);
    if (!hash_equals($expectSha, (string)$sha)) {
        echo json_encode(['ok' => false, 'error' => 'sha']);
        exit;
    }
    $count = null;
    try {
        $pdo = new PDO('sqlite:' . $tmp);
        $count = (int)$pdo->query('SELECT COUNT(*) FROM records')->fetchColumn();
        $pdo = null;
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'error' => 'sqlite']);
        exit;
    }
    $bak = null;
    if (is_file($live)) {
        $bak = $dir . '/brn.db.bak-' . date('Ymd-His');
        if (!copy($live, $bak)) { echo json_encode(['ok'=>false,'error'=>'backup']); exit; }
    }
    if (!rename($tmp, $live)) { echo json_encode(['ok'=>false,'error'=>'rename']); exit; }
    echo json_encode(['ok' => true, 'count' => $count, 'live_size' => filesize($live),
        'backup' => $bak ? basename($bak) : null]);
    exit;
}
http_response_code(400);
echo json_encode(['ok' => false]);
