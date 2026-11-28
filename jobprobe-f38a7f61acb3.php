<?php
declare(strict_types=1);
// Temp diagnostic v3: synthetic job for user 1 + test session for download.php reproduction.
if (($_GET['k'] ?? '') !== 'a19183522c7d5bdfbd5cd7c6') { http_response_code(404); exit; }
if (time() - (int) filemtime(__FILE__) > 3600) { http_response_code(410); exit; }
header('Content-Type: text/plain; charset=utf-8');
require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/pdf_tools.php';
$base = pdf_tools_jobs_dir();
if (($_GET['done'] ?? '') === '1') {
    pdf_tools_rrmdir($base . '/1/probejob0000000001');
    repdoc_session();
    $_SESSION = [];
    session_destroy();
    echo "cleaned\n"; exit;
}
$jid = 'probejob0000000001';
if (!preg_match('/^[a-f0-9]{16}$/', $jid)) { $jid = bin2hex(random_bytes(8)); }
$dir = $base . '/1/' . $jid;
@mkdir($dir . '/out', 0770, true);
file_put_contents($dir . '/job.json', json_encode(['orig_name' => 'Voterlist_3_0fnd.pdf', 'size' => 123, 'created' => time()]));
file_put_contents($dir . '/out/input.json', json_encode(['file' => 'Voterlist_3_0fnd.pdf', 'records' => [['name' => 'পরীক্ষা']]], JSON_UNESCAPED_UNICODE));
repdoc_session();
$_SESSION['repdoc_user_id'] = 1;
$_SESSION['repdoc_email'] = 'probe@repdoc.xyz';
$_SESSION['repdoc_fullname'] = 'Probe';
$_SESSION['repdoc_role'] = 'admin';
session_write_close();
echo 'cookie=' . session_name() . '=' . session_id() . "\n";
echo 'job=' . $jid . "\n";
echo 'jobdir_ok=' . (pdf_tools_job_dir(1, $jid) !== null ? 'yes' : 'no') . "\n";
