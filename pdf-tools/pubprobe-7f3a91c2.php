<?php
declare(strict_types=1);

/** TEMP live probe for the public Pdf Tools runner — key-gated, delete after use. */

if (($_GET['k'] ?? '') !== 'pubprobe-7f3a91c2') {
    http_response_code(404);
    exit;
}
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/pdf_tools.php';
require_once dirname(__DIR__) . '/src/pdf_tools_public.php';
header('Content-Type: text/plain; charset=utf-8');

$fixture = pdf_tools_py_dir() . '/probe_fixture.pdf';

if (($_GET['cleanup'] ?? '') === '1') {
    $jobId = (string) ($_GET['job'] ?? '');
    $dir = pdf_pub_job_dir($jobId);
    if ($dir !== null) pdf_tools_rrmdir($dir);
    @unlink($fixture);
    echo "cleaned\n";
    exit;
}

if (($_GET['debug'] ?? '') === '1') {
    $jobId = (string) ($_GET['job'] ?? '');
    $dir = pdf_pub_job_dir($jobId);
    $script = pdf_tools_py_dir() . '/pdftool.py';
    echo 'script exists: ' . (is_file($script) ? 'yes ' . filesize($script) : 'NO') . "\n";
    if ($dir !== null) {
        @mkdir($dir . '/out2', 0770, true);
        $cmd = 'PYTHONPATH=' . escapeshellarg(pdf_tools_libs_dir() . ':' . pdf_tools_py_dir())
            . ' timeout 60 python3 ' . escapeshellarg($script) . ' merge --out ' . escapeshellarg($dir . '/out2')
            . ' --options ' . escapeshellarg('{}')
            . ' ' . escapeshellarg($dir . '/in/01.pdf') . ' ' . escapeshellarg($dir . '/in/02.pdf') . ' 2>&1';
        echo "RAW ENGINE OUTPUT:\n" . (string) shell_exec($cmd) . "\n";
    }
    exit;
}

// 1) Fixture: a 2-page PDF made with the host's own PyMuPDF.
$mk = 'PYTHONPATH=' . escapeshellarg(pdf_tools_libs_dir())
    . ' python3 -c ' . escapeshellarg('import fitz; d = fitz.open(); [d.new_page() for _ in range(2)]; d.save(' . var_export($fixture, true) . ')')
    . ' 2>&1';
$mkOut = (string) shell_exec($mk);
if (!is_file($fixture)) {
    echo "FIXTURE FAIL: " . $mkOut . "\n";
    exit;
}

// 2) Fabricate a guest job with two copies, then run the real runner.
$jobId = bin2hex(random_bytes(8));
$dir = pdf_pub_jobs_dir() . '/' . $jobId;
@mkdir($dir . '/in', 0770, true);
copy($fixture, $dir . '/in/01.pdf');
copy($fixture, $dir . '/in/02.pdf');
$token = bin2hex(random_bytes(16));
file_put_contents($dir . '/job.json', json_encode([
    'slug' => 'merge', 'token' => $token, 'created' => time(), 'names' => ['a.pdf', 'b.pdf'],
], JSON_UNESCAPED_UNICODE));

$res = pdf_pub_run('merge', $jobId, 'merge', []);
echo json_encode(['job' => $jobId, 'token' => $token, 'run_ok' => $res['ok'] ?? false, 'items' => $res['items'] ?? ($res['error'] ?? '')], JSON_UNESCAPED_UNICODE) . "\n";
