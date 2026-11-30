<?php
declare(strict_types=1);

/**
 * Repdoc — portal subdomain Cloudflare page (deployed copy).
 *
 * This file deploys to public_html/portal.repdoc.xyz/cloudflare.php —
 * the subdomain's own document root. The canonical source of the same
 * wrapper is kept at scripts/portal-subdomain/cloudflare.php. All
 * rendering lives in the main portal page (admin/portal/cloudflare.php)
 * so the two entry points never drift.
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__));
}
require REPDOC_ROOT . '/admin/portal/cloudflare.php';
