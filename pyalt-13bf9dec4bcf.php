<?php
declare(strict_types=1);
if (($_GET['k'] ?? '') !== '898f13a4fdcce59a9b164f69') { http_response_code(404); exit; }
if (time() - (int) filemtime(__FILE__) > 1800) { http_response_code(410); exit; }
header('Content-Type: text/plain; charset=utf-8');
foreach (['gs','mutool','qpdf','pdfinfo','python3.8','python3.9','python3.10','python3.11','python3.12'] as $b) {
    $r = trim((string) shell_exec('which ' . $b . ' 2>&1'));
    echo $b . ': ' . ($r !== '' ? $r : '(none)') . "\n";
}
