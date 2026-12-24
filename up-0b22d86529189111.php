<?php
$TOKEN = '3717000678c38d616583ab7d426d1596151d1e6c66ee76cd';
if (!hash_equals($TOKEN, $_SERVER['HTTP_X_UP_TOKEN'] ?? '')) { http_response_code(404); exit; }
$dir = __DIR__ . '/love/brn-search-v2';
$db = $dir . '/brn.db';
$new = $dir . '/brn.db.new';
$a = $_GET['a'] ?? '';
header('Content-Type: application/json');
if ($a === 'chunk') {
    $off = intval($_GET['off'] ?? -1);
    $body = file_get_contents('php://input');
    if ($off < 0 || $body === false) { http_response_code(400); echo json_encode(['ok'=>false]); exit; }
    $fh = fopen($new, 'c+b');
    flock($fh, LOCK_EX);
    fseek($fh, $off);
    fwrite($fh, $body);
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    echo json_encode(['ok'=>true,'off'=>$off,'len'=>strlen($body),'size'=>filesize($new)]);
} elseif ($a === 'status') {
    echo json_encode(['ok'=>true,'new_size'=>file_exists($new)?filesize($new):0,'db_size'=>file_exists($db)?filesize($db):0]);
} elseif ($a === 'verify') {
    $out = ['ok'=>true,'size'=>filesize($new),'sha256'=>hash_file('sha256',$new)];
    try {
        $pdo = new PDO('sqlite:' . $new);
        $out['count'] = intval($pdo->query('SELECT COUNT(*) FROM records')->fetchColumn());
        $out['max_ubrn'] = $pdo->query('SELECT MAX(ubrn) FROM records')->fetchColumn();
    } catch (Exception $e) { $out['ok']=false; $out['err']=$e->getMessage(); }
    echo json_encode($out);
} elseif ($a === 'swap') {
    $bak = $db . '.bak-' . date('Ymd-His');
    if (!rename($db, $bak)) { echo json_encode(['ok'=>false,'err'=>'bak rename']); exit; }
    if (!rename($new, $db)) { rename($bak, $db); echo json_encode(['ok'=>false,'err'=>'swap rename']); exit; }
    echo json_encode(['ok'=>true,'bak'=>basename($bak),'size'=>filesize($db)]);
} else { http_response_code(400); echo json_encode(['ok'=>false]); }
