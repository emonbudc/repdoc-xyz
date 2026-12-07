<?php
// TEMPORARY diagnostic (2026-12-08) — locates the BDRIS apps index as the
// serving tree sees it. Behind the subdomain login guard when reached via
// tools.repdoc.xyz. To be replaced by a 404 stub in the follow-up fix commit.
declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');

echo "SCRIPT_FILENAME: ", ($_SERVER['SCRIPT_FILENAME'] ?? ''), "\n";
echo "DOCUMENT_ROOT: ", ($_SERVER['DOCUMENT_ROOT'] ?? ''), "\n";
echo "HTTP_HOST: ", ($_SERVER['HTTP_HOST'] ?? ''), "\n";
echo "__DIR__: ", __DIR__, "\nrealpath(__DIR__): ", (realpath(__DIR__) ?: ''), "\n";
echo "is_link(__DIR__): ", is_link(__DIR__) ? 'yes' : 'no', "\n\n";

function fx2(string $label, string $path): void
{
    $exists = is_file($path);
    $count = '';
    if ($exists && str_ends_with($path, 'index.json')) {
        $data = json_decode((string) @file_get_contents($path), true);
        $count = ' rows=' . (is_array($data) ? count($data) : 'invalid-json');
    }
    echo $label, "\n  path: ", $path, "\n  real: ", ($exists ? (realpath($path) ?: 'exists') : 'MISSING'), $count, "\n";
}

fx2('apps index via __DIR__/cache', __DIR__ . '/cache/apps/index.json');
fx2('apps index via ../../tools (main tree from docroot)', dirname(__DIR__, 2) . '/tools/bdris-tools/cache/apps/index.json');
fx2('apps index via subdomain docroot tools/', dirname(__DIR__, 2) . '/tools.repdoc.xyz/tools/bdris-tools/cache/apps/index.json');
echo "\ncache dir realpath: ", (realpath(__DIR__ . '/cache') ?: 'MISSING'), "\n";
echo "tools dir is_link: ", is_link(dirname(__DIR__)) ? 'yes' : 'no', " real: ", (realpath(dirname(__DIR__)) ?: ''), "\n";
