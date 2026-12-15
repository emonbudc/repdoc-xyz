<?php
// Temporary DB upload endpoint. Self-deletes via stub after use.
$TOKEN = 'e89c239558113b91909c9c770a58a0a641f7de80061caafc';
if (!isset($_SERVER['HTTP_X_TOKEN']) || !hash_equals($TOKEN, $_SERVER['HTTP_X_TOKEN'])) {
    http_response_code(404); exit;
}
$dir = __DIR__ . '/love/brn-search-v2';
$tmp = $dir . '/brn.db.new';
$live = $dir . '/brn.db';
$action = $_GET['a'] ?? '';
header('Content-Type: application/json');
if ($action === 'chunk') {
    $offset = (int)($_GET['o'] ?? -1);
    if ($offset < 0) { http_response_code(400); exit; }
    $data = file_get_contents('php://input');
    $fh = fopen($tmp, 'c+b');
    fseek($fh, $offset);
    fwrite($fh, $data);
    fclose($fh);
    echo json_encode(['ok'=>true,'offset'=>$offset,'len'=>strlen($data),'size'=>filesize($tmp)]);
} elseif ($action === 'status') {
    echo json_encode(['ok'=>true,'new_size'=>file_exists($tmp)?filesize($tmp):0,
      'live_size'=>file_exists($live)?filesize($live):0]);
} elseif ($action === 'finalize') {
    $expect = $_GET['sha'] ?? '';
    $hash = hash_file('sha256', $tmp);
    if (!hash_equals($expect, $hash)) {
        echo json_encode(['ok'=>false,'error'=>'hash mismatch','hash'=>$hash]); exit;
    }
    $bak = $live . '.bak-' . date('YmdHis');
    if (file_exists($live)) rename($live, $bak);
    rename($tmp, $live);
    $count = null; $max = null;
    try {
        $pdo = new PDO('sqlite:' . $live);
        $row = $pdo->query('SELECT COUNT(*) c, MAX(ubrn) m FROM records')->fetch(PDO::FETCH_ASSOC);
        $count = (int)$row['c']; $max = $row['m'];
    } catch (Exception $e) {}
    echo json_encode(['ok'=>true,'hash'=>$hash,'size'=>filesize($live),
      'backup'=>basename($bak),'records'=>$count,'max_ubrn'=>$max]);
} elseif ($action === 'slicehash') {
    $offset = (int)($_GET['o'] ?? 0);
    $len = (int)($_GET['l'] ?? 8388608);
    $srcFile = isset($_GET['f']) ? $dir . '/' . basename($_GET['f']) : $tmp;
    $fh = @fopen($srcFile, 'rb');
    if (!$fh) { echo json_encode(['ok'=>false,'error'=>'fopen failed','tmp_exists'=>file_exists($tmp)]); exit; }
    fseek($fh, $offset);
    $data = fread($fh, $len);
    fclose($fh);
    echo json_encode(['ok'=>true,'offset'=>$offset,'len'=>strlen($data),
      'sha'=>md5($data)]);
} elseif ($action === 'swap') {
    $expectSize = (int)($_GET['size'] ?? 0);
    if (filesize($tmp) !== $expectSize) {
        echo json_encode(['ok'=>false,'error'=>'size mismatch']); exit;
    }
    $count = null; $max = null;
    try {
        $pdo = new PDO('sqlite:' . $tmp);
        $row = $pdo->query('SELECT COUNT(*) c, MAX(ubrn) m FROM records')->fetch(PDO::FETCH_ASSOC);
        $count = (int)$row['c']; $max = $row['m'];
        $pdo = null;
    } catch (Exception $e) {
        echo json_encode(['ok'=>false,'error'=>'sqlite check failed']); exit;
    }
    $bak = $live . '.bak-' . date('YmdHis');
    if (file_exists($live)) rename($live, $bak);
    rename($tmp, $live);
    echo json_encode(['ok'=>true,'size'=>filesize($live),
      'backup'=>basename($bak),'records'=>$count,'max_ubrn'=>$max]);
} elseif ($action === 'list') {
    $out = [];
    foreach (scandir($dir) as $f) {
        if ($f === '.' || $f === '..') continue;
        $out[] = ['name'=>$f,'size'=>filesize($dir.'/'.$f)];
    }
    echo json_encode(['ok'=>true,'dir'=>$dir,'files'=>$out]);
} elseif ($action === 'restore') {
    $src = $dir . '/' . basename($_GET['f'] ?? '');
    if (!file_exists($src)) { echo json_encode(['ok'=>false,'error'=>'src missing']); exit; }
    $count = null; $max = null;
    try {
        $pdo = new PDO('sqlite:' . $src);
        $row = $pdo->query('SELECT COUNT(*) c, MAX(ubrn) m FROM records')->fetch(PDO::FETCH_ASSOC);
        $count = (int)$row['c']; $max = $row['m'];
        $pdo = null;
    } catch (Exception $e) {
        echo json_encode(['ok'=>false,'error'=>'sqlite check failed']); exit;
    }
    if (file_exists($live) && filesize($live) === 0) unlink($live);
    rename($src, $live);
    echo json_encode(['ok'=>true,'size'=>filesize($live),'records'=>$count,'max_ubrn'=>$max]);
} else {
    http_response_code(400);
}
