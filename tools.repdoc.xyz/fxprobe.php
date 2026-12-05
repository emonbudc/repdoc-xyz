<?php
// TEMPORARY diagnostic (2026-12-05) — locates the BDRIS apps index and the
// fake-down settings file as THIS subdomain tree sees them. Behind the
// subdomain login guard (gate.php auto_prepend). To be replaced by a 404
// stub in the follow-up fix commit.
declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');

function fx_probe_line(string $label, string $path): void
{
    $exists = is_file($path);
    $count = '';
    if ($exists && str_ends_with($path, 'index.json')) {
        $data = json_decode((string) @file_get_contents($path), true);
        $count = ' rows=' . (is_array($data) ? count($data) : 'invalid-json');
    }
    if ($exists && str_ends_with($path, '.json') && !str_ends_with($path, 'index.json')) {
        $count = ' content=' . substr((string) @file_get_contents($path), 0, 120);
    }
    echo $label, "\n  path: ", $path, "\n  real: ", ($exists ? (realpath($path) ?: 'exists') : 'MISSING'), $count, "\n";
}

echo "docroot (__DIR__): ", __DIR__, "\nreal: ", (realpath(__DIR__) ?: ''), "\n\n";

fx_probe_line('apps index via subdomain tools/', __DIR__ . '/tools/bdris-tools/cache/apps/index.json');
fx_probe_line('apps index via ../ (main tree)', __DIR__ . '/../tools/bdris-tools/cache/apps/index.json');
fx_probe_line('apps index via ../../ (two up)', __DIR__ . '/../../tools/bdris-tools/cache/apps/index.json');

echo "\n";
fx_probe_line('settings via ../love', __DIR__ . '/../love/bdris_tools_settings.json');
fx_probe_line('settings via love/ here', __DIR__ . '/love/bdris_tools_settings.json');
fx_probe_line('settings via ../../love', __DIR__ . '/../../love/bdris_tools_settings.json');

echo "\nsrc locations:\n";
foreach ([
    __DIR__ . '/../src/bdris_tools.php',
    __DIR__ . '/src/bdris_tools.php',
    __DIR__ . '/../../src/bdris_tools.php',
] as $p) {
    echo '  ', $p, ' => ', is_file($p) ? (realpath($p) ?: 'exists') : 'MISSING', "\n";
}
