<?php
if (!hash_equals('3d2bde31ae099d56e25f85209567afb24eb23364386835cabe8b26354b916c89', hash('sha256', (string)($_GET['t'] ?? '')))) { http_response_code(404); exit; }
header('Content-Type: text/plain');
foreach (['python3','python'] as $bin) {
  $which = trim((string)shell_exec('command -v '.escapeshellarg($bin).' 2>/dev/null'));
  $ver = trim((string)shell_exec(escapeshellarg($bin).' --version 2>&1'));
  echo $bin . ' which=' . ($which ?: 'NOT_FOUND') . ' version=' . ($ver ?: 'NONE') . "\n";
}
echo 'php=' . PHP_VERSION . "\n";
