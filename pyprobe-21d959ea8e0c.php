<?php
declare(strict_types=1);
// Temporary host-capability probe (python / pdftotext availability).
// Key-gated and self-expiring; removed right after the check.
if (($_GET['k'] ?? '') !== 'a591f2b7e485df1e1cdcf5fe') { http_response_code(404); exit; }
if (time() - (int) filemtime(__FILE__) > 1800) { http_response_code(410); exit; }
header('Content-Type: text/plain; charset=utf-8');
$disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
$canExec = function_exists('shell_exec') && !in_array('shell_exec', $disabled, true);
echo 'php: ' . PHP_VERSION . "\n";
echo 'os: ' . php_uname('s') . ' ' . php_uname('r') . "\n";
echo 'disable_functions: ' . (ini_get('disable_functions') ?: '(none)') . "\n";
echo 'shell_exec usable: ' . ($canExec ? 'yes' : 'no') . "\n";
if ($canExec) {
    $cmds = [
        'which python3'   => 'which python3 2>&1',
        'python3 version' => 'python3 --version 2>&1',
        'which python'    => 'which python 2>&1',
        'python version'  => 'python --version 2>&1',
        'which pdftotext' => 'which pdftotext 2>&1',
        'pdftotext ver'   => 'pdftotext -v 2>&1 | head -1',
        'pypdf'           => 'python3 -c "import pypdf; print(pypdf.__version__)" 2>&1',
        'PyPDF2'          => 'python3 -c "import PyPDF2; print(PyPDF2.__version__)" 2>&1',
        'pdfminer'        => 'python3 -c "import pdfminer; print(pdfminer.__version__)" 2>&1',
        'fitz'            => 'python3 -c "import fitz; print(fitz.__doc__)" 2>&1 | head -1',
    ];
    foreach ($cmds as $label => $cmd) {
        $r = shell_exec($cmd);
        echo $label . ': ' . trim((string) $r) . "\n";
    }
}
