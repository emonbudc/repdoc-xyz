<?php
declare(strict_types=1);

/**
 * ONE-TIME setup for the portal.repdoc.xyz subdomain docroot.
 *
 * The subdomain docroot (public_html/portal.repdoc.xyz) needs four
 * symlinks into the main tree so the gate's /public/login path, the
 * admin layout's assets and the favicon resolve on the subdomain:
 *
 *   src         -> ../src           (public_html/src)
 *   public      -> ../public        (public_html/public)
 *   assets      -> ../admin/assets  (public_html/admin/assets)
 *   favicon.ico -> ../favicon.ico   (public_html/favicon.ico)
 *
 * This file lives at the MAIN docroot on purpose: the portal docroot's
 * own gate (.htaccess auto_prepend + a [F] rule for setup-links.php)
 * makes a web-triggered setup file inside that docroot unreachable.
 *
 * Guarded by a one-time key: only the sha256 hash of the key is stored
 * here. On a successful run the script deletes itself; remove it from
 * the repo right after use as well.
 */

$expectedHash = 'a427663edb7c968fbcb26fb9f5d5819e75cfec90d99f3e3dc0d921f9eefda2f2';

header('Content-Type: text/plain; charset=utf-8');

$key = (string) ($_GET['key'] ?? '');
if ($key === '' || !hash_equals($expectedHash, hash('sha256', $key))) {
    http_response_code(404);
    echo "not found\n";
    exit;
}

$root       = __DIR__;
$portalDir  = $root . '/portal.repdoc.xyz';
$links = [
    'src'         => $root . '/src',
    'public'      => $root . '/public',
    'assets'      => $root . '/admin/assets',
    'favicon.ico' => $root . '/favicon.ico',
];

if (!is_dir($portalDir)) {
    http_response_code(500);
    echo "FAIL: portal docroot not found: {$portalDir}\n";
    exit;
}

echo "portal docroot: {$portalDir}\n";
$allOk = true;
foreach ($links as $name => $target) {
    $linkPath = $portalDir . '/' . $name;
    if (!file_exists($target) && !is_link($target)) {
        echo "FAIL {$name}: target missing: {$target}\n";
        $allOk = false;
        continue;
    }
    if (is_link($linkPath)) {
        $current = readlink($linkPath);
        $ok = $current === $target;
        echo ($ok ? "OK (already) " : "FAIL ") . "{$name} -> {$current}" . ($ok ? "" : " (expected {$target})") . "\n";
        $allOk = $allOk && $ok;
        continue;
    }
    if (file_exists($linkPath)) {
        echo "FAIL {$name}: a real file/dir already exists at {$linkPath}, skipped\n";
        $allOk = false;
        continue;
    }
    if (@symlink($target, $linkPath) && is_link($linkPath)) {
        echo "CREATED {$name} -> " . readlink($linkPath) . "\n";
    } else {
        echo "FAIL {$name}: symlink() failed\n";
        $allOk = false;
    }
}

echo $allOk ? "RESULT: all links OK\n" : "RESULT: some links failed — see above\n";

// One-time use: remove this file so it can never run again.
if (@unlink(__FILE__)) {
    echo "self-delete: done (this file no longer exists on the host)\n";
} else {
    echo "self-delete: FAILED — delete portal-setup-links.php manually (cPanel File Manager)\n";
}
