<?php
declare(strict_types=1);
/**
 * One-time DB upload endpoint for find-v2 (token-gated, chunked).
 * Deletes itself after a successful install. Do not keep in repo.
 */
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
const FV2_UPLOAD_HASH = '60d74c2fa0dc7cea777cadd48fd2fa83521b17f26b0fd3f65baf8cc75eb0dec1';
function fv2u_fail(int $code, string $msg): void {
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $msg]);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    fv2u_fail(405, 'POST only');
}
$token = (string)($_SERVER['HTTP_X_UPLOAD_TOKEN'] ?? '');
if (!hash_equals(FV2_UPLOAD_HASH, hash('sha256', $token))) {
    fv2u_fail(403, 'forbidden');
}
$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir) && !@mkdir($dataDir, 0755, true)) {
    fv2u_fail(500, 'data dir');
}
$action = (string)($_GET['action'] ?? '');
if ($action === 'chunk') {
    $i = (int)($_GET['i'] ?? -1);
    if ($i < 0 || $i > 999) fv2u_fail(400, 'bad chunk');
    $body = file_get_contents('php://input');
    if ($body === false || $body === '' || strlen($body) > 4 * 1024 * 1024) fv2u_fail(400, 'bad body');
    $part = sprintf('%s/brn.gz.part%04d', $dataDir, $i);
    if (file_put_contents($part, $body) === false) fv2u_fail(500, 'write part');
    echo json_encode(['ok' => true, 'chunk' => $i, 'bytes' => strlen($body)]);
    exit;
}
if ($action === 'finish') {
    $chunks = (int)($_GET['chunks'] ?? 0);
    $sha = strtolower((string)($_GET['sha256'] ?? ''));
    if ($chunks < 1 || $chunks > 1000 || !preg_match('/^[0-9a-f]{64}$/', $sha)) fv2u_fail(400, 'bad finish');
    $gzPath = $dataDir . '/brn.sqlite.gz.tmp';
    $out = fopen($gzPath, 'wb');
    if (!$out) fv2u_fail(500, 'open tmp');
    for ($i = 0; $i < $chunks; $i++) {
        $part = sprintf('%s/brn.gz.part%04d', $dataDir, $i);
        if (!is_file($part)) { fclose($out); fv2u_fail(400, 'missing chunk ' . $i); }
        $in = fopen($part, 'rb');
        stream_copy_to_stream($in, $out);
        fclose($in);
    }
    fclose($out);
    if (!hash_equals($sha, hash_file('sha256', $gzPath))) {
        @unlink($gzPath);
        fv2u_fail(400, 'sha256 mismatch');
    }
    // Protect data dir BEFORE the DB lands.
    if (!is_file($dataDir . '/.htaccess')) {
        @file_put_contents($dataDir . '/.htaccess',
            "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    }
    if (!is_file($dataDir . '/index.html')) {
        @file_put_contents($dataDir . '/index.html', "<!doctype html><title>403</title>Forbidden\n");
    }
    $dbTmp = $dataDir . '/brn.sqlite.tmp';
    $gz = gzopen($gzPath, 'rb');
    $db = fopen($dbTmp, 'wb');
    if (!$gz || !$db) fv2u_fail(500, 'gunzip open');
    while (!gzeof($gz)) {
        $buf = gzread($gz, 1024 * 1024);
        if ($buf === false) fv2u_fail(500, 'gunzip read');
        fwrite($db, $buf);
    }
    gzclose($gz);
    fclose($db);
    $head = file_get_contents($dbTmp, false, null, 0, 16);
    if ($head !== "SQLite format 3\0") {
        @unlink($dbTmp); @unlink($gzPath);
        fv2u_fail(400, 'not sqlite');
    }
    if (!rename($dbTmp, $dataDir . '/brn.sqlite')) fv2u_fail(500, 'rename');
    @chmod($dataDir . '/brn.sqlite', 0644);
    for ($i = 0; $i < $chunks; $i++) {
        @unlink(sprintf('%s/brn.gz.part%04d', $dataDir, $i));
    }
    @unlink($gzPath);
    $size = filesize($dataDir . '/brn.sqlite');
    @unlink(__FILE__); // one-time endpoint removes itself
    echo json_encode(['ok' => true, 'installed' => true, 'db_bytes' => $size]);
    exit;
}
fv2u_fail(400, 'bad action');
