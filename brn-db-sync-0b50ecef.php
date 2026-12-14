<?php
// অস্থায়ী DB সিংক endpoint — কাজ শেষে মুছে ফেলা হবে।
header('Content-Type: application/json');
$hash = '1d45799ae6a3892b22a3948ee3dd818a075fdaeae5a116dae27f0df625586090';
$given = $_SERVER['HTTP_X_SYNC_TOKEN'] ?? '';
if (!hash_equals($hash, hash('sha256', $given))) {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit;
}
$dir = __DIR__ . '/love/brn-search-v2';
$part = $dir . '/brn.db.part';
$db = $dir . '/brn.db';
$action = $_GET['action'] ?? '';
if ($action === 'chunk') {
    $index = intval($_GET['index'] ?? -1);
    $offset = intval($_GET['offset'] ?? -1);
    if ($index < 0 || $offset < 0) { http_response_code(400); echo json_encode(['error'=>'index/offset']); exit; }
    $data = file_get_contents('php://input');
    $fh = fopen($part, 'c+b');
    flock($fh, LOCK_EX);
    fseek($fh, $offset);
    fwrite($fh, $data);
    flock($fh, LOCK_UN);
    fclose($fh);
    clearstatcache(true, $part);
    echo json_encode(['ok'=>true,'index'=>$index,'size'=>filesize($part)]);
} elseif ($action === 'finalize') {
    $expect = $_GET['sha256'] ?? '';
    $actual = is_file($part) ? hash_file('sha256', $part) : '';
    if (!$expect || !hash_equals($expect, $actual)) {
        http_response_code(400);
        echo json_encode(['error'=>'sha256 mismatch','actual'=>$actual]);
        exit;
    }
    $backup = null;
    if (is_file($db)) {
        $backup = $db . '.bak-' . date('Ymd-His');
        copy($db, $backup);
    }
    rename($part, $db);
    @chmod($db, 0640);
    $out = ['ok'=>true,'size'=>filesize($db),'backup'=>$backup ? basename($backup) : null];
    try {
        $pdo = new PDO('sqlite:' . $db);
        $out['records'] = intval($pdo->query('SELECT COUNT(*) FROM records')->fetchColumn());
        $out['max_ubrn'] = $pdo->query('SELECT MAX(ubrn) FROM records')->fetchColumn();
    } catch (Throwable $e) {
        $out['db_error'] = $e->getMessage();
    }
    echo json_encode($out);
} elseif ($action === 'hash') {
    $t = microtime(true);
    $h = is_file($part) ? hash_file('sha256', $part) : '';
    echo json_encode(['sha256'=>$h,'seconds'=>round(microtime(true)-$t,2)]);
} elseif ($action === 'swap') {
    $expect = $_GET['sha256'] ?? '';
    if (!$expect) { http_response_code(400); echo json_encode(['error'=>'sha256 required']); exit; }
    // hash আগের ধাপে যাচাই করা; এখানে শুধু rename (copy নয়, তাই দ্রুত)
    $backup = null;
    if (is_file($db)) {
        $backup = $db . '.bak-' . date('Ymd-His');
        rename($db, $backup);
    }
    rename($part, $db);
    @chmod($db, 0640);
    clearstatcache(true, $db);
    echo json_encode(['ok'=>true,'size'=>filesize($db),'backup'=>$backup ? basename($backup) : null]);
} elseif ($action === 'verify') {
    $out = ['size'=>is_file($db) ? filesize($db) : null];
    try {
        $pdo = new PDO('sqlite:' . $db);
        $out['records'] = intval($pdo->query('SELECT COUNT(*) FROM records')->fetchColumn());
        $out['max_ubrn'] = $pdo->query('SELECT MAX(ubrn) FROM records')->fetchColumn();
        $out['new_serial'] = intval($pdo->query("SELECT COUNT(*) FROM records WHERE substr(ubrn,12,7) > '0125648'")->fetchColumn());
    } catch (Throwable $e) {
        $out['db_error'] = $e->getMessage();
    }
    echo json_encode($out);
} elseif ($action === 'status') {
    echo json_encode([
        'db_exists' => is_file($db),
        'db_size' => is_file($db) ? filesize($db) : null,
        'part_size' => is_file($part) ? filesize($part) : null,
    ]);
} else {
    http_response_code(400);
    echo json_encode(['error'=>'unknown action']);
}
