<?php
declare(strict_types=1);
// Temp: run the Pdf Tools library install on the host (same command as
// admin/pdf-tools-setup.php), then report status. Key-gated, removed after.
if (($_GET['k'] ?? '') !== '33d25280835ef751fc5209f7') { http_response_code(404); exit; }
if (time() - (int) filemtime(__FILE__) > 1800) { http_response_code(410); exit; }
header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(280);
require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/pdf_tools.php';
echo 'timeout binary: ' . trim((string) shell_exec('command -v timeout 2>&1')) . "\n";
$res = pdf_tools_install();
echo "install log tail:\n" . $res['log'] . "\n";
$st = $res['status'];
echo 'python: ' . $st['python'] . "\n";
echo 'pypdf: ' . ($st['pypdf_ok'] ? $st['pypdf'] : 'FAIL ' . $st['pypdf']) . "\n";
echo 'pdfminer: ' . ($st['pdfminer_ok'] ? $st['pdfminer'] : 'FAIL ' . $st['pdfminer']) . "\n";
echo 'ready: ' . ($st['ready'] ? 'yes' : 'no') . "\n";
