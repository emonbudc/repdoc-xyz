<?php
declare(strict_types=1);
// Temporary probe #2: can pip install a py3.6-compatible PDF lib on this host?
if (($_GET['k'] ?? '') !== 'd4e16c322d02bfbc1c270fc6') { http_response_code(404); exit; }
if (time() - (int) filemtime(__FILE__) > 1800) { http_response_code(410); exit; }
header('Content-Type: text/plain; charset=utf-8');
echo 'max_execution_time: ' . ini_get('max_execution_time') . "\n";
echo 'pip version: ' . trim((string) shell_exec('python3 -m pip --version 2>&1')) . "\n";
$base = __DIR__ . '/love/pylibs_probe';
$cmd = 'python3 -m pip install --no-cache-dir --target ' . escapeshellarg($base) . ' "PyPDF2==2.12.1" 2>&1 | tail -3';
echo 'install: ' . trim((string) shell_exec($cmd)) . "\n";
$test = 'PYTHONPATH=' . escapeshellarg($base) . ' python3 -c "import PyPDF2; r=PyPDF2.PdfReader; print(\'import ok\', PyPDF2.__version__)" 2>&1';
echo 'import test: ' . trim((string) shell_exec($test)) . "\n";
// self-clean the probe install
shell_exec('rm -rf ' . escapeshellarg($base));
echo 'cleaned: ' . (is_dir($base) ? 'NO' : 'yes') . "\n";
