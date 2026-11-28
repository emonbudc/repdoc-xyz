<?php
declare(strict_types=1);
// Temp diagnostic v4: synthetic job with Bengali filename + ~2.5MB body.
if (($_GET['k'] ?? '') !== 'a19183522c7d5bdfbd5cd7c6') { http_response_code(404); exit; }
if (time() - (int) filemtime(__FILE__) > 3600) { http_response_code(410); exit; }
header('Content-Type: text/plain; charset=utf-8');
require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/pdf_tools.php';
$base = pdf_tools_jobs_dir();
$jid = bin2hex(random_bytes(8));
$dir = $base . '/1/' . $jid;
@mkdir($dir . '/out', 0770, true);
file_put_contents($dir . '/job.json', json_encode(['orig_name' => 'জন্ম বই ১২.pdf', 'size' => 123, 'created' => time()], JSON_UNESCAPED_UNICODE));
$rec = ['name' => 'মোঃ আব্দুল্লাহ আল ইমন', 'father' => 'মোঃ আব্দুল করিম', 'address' => 'বালুয়াহাট, সোনাতলা, বগুড়া'];
$data = ['file' => 'জন্ম বই ১২.pdf', 'records' => array_fill(0, 2500, $rec)];
file_put_contents($dir . '/out/input.json', json_encode($data, JSON_UNESCAPED_UNICODE));
repdoc_session();
$_SESSION['repdoc_user_id'] = 1;
$_SESSION['repdoc_email'] = 'probe@repdoc.xyz';
$_SESSION['repdoc_fullname'] = 'Probe';
$_SESSION['repdoc_role'] = 'admin';
session_write_close();
echo 'cookie=' . session_name() . '=' . session_id() . "\n";
echo 'job=' . $jid . "\n";
echo 'bodysize=' . filesize($dir . '/out/input.json') . "\n";
