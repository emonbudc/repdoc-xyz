<?php
declare(strict_types=1);

/**
 * Repdoc — legacy redirect stub.
 *
 * The BDRIS Tools admin page (Fake Server Down toggle + per-user saved
 * applications review) moved into the Tool Manager on 2026-12-01:
 * admin/tool-manager.php?tool=bdris-tools. This stub keeps old links
 * and bookmarks working; the admin guard still applies via the layout
 * include. The file is kept (not deleted) because the host deploy does
 * not propagate GitHub file deletions.
 */

require_once __DIR__ . '/includes/layout.php';

$q = ['tool' => 'bdris-tools'];
if (isset($_GET['user']) && $_GET['user'] !== '') {
    $q['user'] = (string) $_GET['user'];
}
if (isset($_GET['kind']) && $_GET['kind'] !== '') {
    $q['kind'] = (string) $_GET['kind'];
}
redirect('tool-manager.php?' . http_build_query($q));
