<?php
declare(strict_types=1);
// Temp: create one token job for download endpoint verification. Removed after.
if (($_GET['k'] ?? '') !== '1f929decd2838927ebdb5aaf') { http_response_code(404); exit; }
if (time() - (int) filemtime(__FILE__) > 1800) { http_response_code(410); exit; }
header('Content-Type: text/plain; charset=utf-8');
require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/pdf_tools.php';
$jid = bin2hex(random_bytes(8));
$tok = bin2hex(random_bytes(16));
$dir = pdf_tools_jobs_dir() . '/1/' . $jid;
@mkdir($dir . '/out', 0770, true);
file_put_contents($dir . '/job.json', json_encode(['orig_name' => 'জন্ম বই ১২.pdf', 'size' => 1, 'created' => time(), 'token' => $tok], JSON_UNESCAPED_UNICODE));
file_put_contents($dir . '/out/input.json', '{"verify":"ok"}');
echo 'job=' . $jid . "\n" . 'token=' . $tok . "\n";
