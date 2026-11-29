<?php
declare(strict_types=1);

/**
 * Repdoc — tools subdomain home (deployed copy).
 *
 * This file deploys to public_html/tools.repdoc.xyz/index.php — the
 * subdomain's own document root — where it is the DirectoryIndex.
 * The canonical source of the same wrapper is kept at
 * scripts/tools-subdomain/index.php. All rendering lives in the main
 * dashboard (tools/dashboard.php) so the two never drift.
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__));
}
require REPDOC_ROOT . '/tools/dashboard.php';
