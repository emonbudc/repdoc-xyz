<?php
declare(strict_types=1);

/**
 * Repdoc — portal subdomain overview (deployed copy).
 *
 * This file deploys to public_html/portal.repdoc.xyz/index.php — the
 * subdomain's own document root — where it is the DirectoryIndex.
 * The canonical source of the same wrapper is kept at
 * scripts/portal-subdomain/index.php. All rendering lives in the main
 * portal page (admin/portal/index.php) so the two entry points — the
 * subdomain and repdoc.xyz/admin/portal/ — never drift.
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__));
}
require REPDOC_ROOT . '/admin/portal/index.php';
