<?php
$TOKEN = "211c01ae9e70de00e36cac492e9d7f28a7f8fdff2f813f8b";
if (!hash_equals($TOKEN, (string)($_SERVER["HTTP_X_UP_TOKEN"] ?? ""))) { http_response_code(403); exit("no"); }
$dir = __DIR__ . "/love/brn-search-v2";
$new = $dir . "/brn.db.new";
$cur = $dir . "/brn.db";
$action = $_GET["action"] ?? "";
if ($action === "chunk") {
    $offset = (int)($_GET["offset"] ?? -1);
    $data = file_get_contents("php://input");
    if ($offset < 0 || $data === false || $data === "") { http_response_code(400); exit("bad"); }
    $fh = fopen($new, "c+b");
    if (!$fh) { http_response_code(500); exit("open fail"); }
    flock($fh, LOCK_EX);
    fseek($fh, $offset);
    $written = fwrite($fh, $data);
    fflush($fh); flock($fh, LOCK_UN); fclose($fh);
    echo json_encode(["ok" => true, "written" => $written]);
} elseif ($action === "status") {
    echo json_encode([
        "new_size" => is_file($new) ? filesize($new) : 0,
        "cur_size" => is_file($cur) ? filesize($cur) : 0,
        "new_sha" => is_file($new) ? hash_file("sha256", $new) : null,
    ]);
} elseif ($action === "finalize") {
    $expectSize = (int)($_GET["size"] ?? 0);
    $expectSha = (string)($_GET["sha"] ?? "");
    if (!is_file($new) || filesize($new) !== $expectSize) { http_response_code(409); exit("size mismatch"); }
    if (!hash_equals($expectSha, hash_file("sha256", $new))) { http_response_code(409); exit("sha mismatch"); }
    try {
        $pdo = new PDO("sqlite:" . $new);
        $count = (int)$pdo->query("SELECT COUNT(*) FROM records")->fetchColumn();
        $pdo = null;
    } catch (Throwable $e) { http_response_code(409); exit("db check fail"); }
    if ($count !== 46102) { http_response_code(409); exit("count mismatch " . $count); }
    $bak = $dir . "/brn.db.bak-" . date("YmdHis");
    if (is_file($cur) && !rename($cur, $bak)) { http_response_code(500); exit("backup rename fail"); }
    if (!rename($new, $cur)) {
        if (is_file($bak)) { rename($bak, $cur); }
        http_response_code(500); exit("swap fail, restored");
    }
    echo json_encode(["ok" => true, "count" => $count, "size" => filesize($cur), "bak" => basename($bak)]);
} else { http_response_code(400); echo "unknown"; }
