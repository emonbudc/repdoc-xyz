<?php
declare(strict_types=1);

/**
 * Repdoc — portal subdomain Domain & Hosting Health page (deployed copy).
 *
 * This file deploys to public_html/portal.repdoc.xyz/domain.php — the
 * subdomain's own document root. The canonical source of the same
 * wrapper is kept at scripts/portal-subdomain/domain.php. All
 * rendering lives in the main portal page (admin/portal/domain.php)
 * so the two entry points never drift.
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__));
}
require REPDOC_ROOT . '/admin/portal/domain.php';
