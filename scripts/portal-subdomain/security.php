<?php
declare(strict_types=1);

/**
 * Repdoc — portal subdomain Security Center page (deployed copy).
 *
 * This file deploys to public_html/portal.repdoc.xyz/security.php —
 * the subdomain's own document root. The canonical source of the same
 * wrapper is kept at scripts/portal-subdomain/security.php. All
 * rendering lives in the main portal page (admin/portal/security.php)
 * so the two entry points never drift.
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__));
}
require REPDOC_ROOT . '/admin/portal/security.php';
