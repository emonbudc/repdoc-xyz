<?php
declare(strict_types=1);
// Temp: run the Pdf Tools library install (PyMuPDF) on the host. Key-gated, removed after.
if (($_GET['k'] ?? '') !== '1cc5c22e0b98483e6bad1077') { http_response_code(404); exit; }
if (time() - (int) filemtime(__FILE__) > 1800) { http_response_code(410); exit; }
header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(280);
require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/pdf_tools.php';
$res = pdf_tools_install();
echo "install log tail:\n" . $res['log'] . "\n";
$st = $res['status'];
echo 'python: ' . $st['python'] . "\n";
echo 'pypdf: ' . ($st['pypdf_ok'] ? $st['pypdf'] : 'FAIL ' . $st['pypdf']) . "\n";
echo 'fitz: ' . ($st['fitz_ok'] ? $st['fitz'] : 'FAIL ' . $st['fitz']) . "\n";
echo 'ready: ' . ($st['ready'] ? 'yes' : 'no') . "\n";
