<?php
declare(strict_types=1);

$key = 'probe_9f3a71c2d8';
if (!hash_equals($key, (string) ($_GET['k'] ?? ''))) {
    http_response_code(404);
    exit;
}

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

echo 'PHP=' . PHP_VERSION . "\n";
echo 'SAPI=' . PHP_SAPI . "\n";
echo 'disable_functions=' . ini_get('disable_functions') . "\n";
echo 'open_basedir=' . ini_get('open_basedir') . "\n";
echo 'allow_url_fopen=' . ini_get('allow_url_fopen') . "\n";
echo 'gd=' . (extension_loaded('gd') ? 'yes' : 'no') . "\n";
echo 'curl=' . (extension_loaded('curl') ? 'yes' : 'no') . "\n";
echo 'proc_open=' . (function_exists('proc_open') && !in_array('proc_open', explode(',', (string) ini_get('disable_functions')), true) ? 'yes' : 'no') . "\n";
echo 'shell_exec=' . (function_exists('shell_exec') ? 'yes' : 'no') . "\n";
echo 'sys_get_temp_dir=' . sys_get_temp_dir() . ' writable=' . (is_writable(sys_get_temp_dir()) ? 'yes' : 'no') . "\n";
echo 'dir_writable=' . (is_writable(__DIR__) ? 'yes' : 'no') . "\n";

function probe_run(array $cmd): string
{
    if (!function_exists('proc_open')) {
        return 'no proc_open';
    }
    $p = @proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($p)) {
        return 'spawn failed';
    }
    $out = (string) stream_get_contents($pipes[1]);
    $err = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $rc = proc_close($p);
    return 'rc=' . $rc . ' out=' . trim($out) . ' err=' . trim($err);
}

foreach (['python3', 'python'] as $bin) {
    echo $bin . '_version=' . probe_run([$bin, '-V']) . "\n";
}

$py = "import sys\n"
    . "mods=[]\n"
    . "for m in ('ddddocr','onnxruntime','numpy','PIL','cv2'):\n"
    . "    try:\n"
    . "        __import__(m); mods.append(m+'=ok')\n"
    . "    except Exception as e:\n"
    . "        mods.append(m+'=missing')\n"
    . "print(sys.version.split()[0], ' '.join(mods))\n";
echo 'py_mods=' . probe_run(['python3', '-c', $py]) . "\n";
