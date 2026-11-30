<?php
declare(strict_types=1);

/**
 * Repdoc — portal subdomain Cloudflare page, portal/ path copy
 * (deployed copy).
 *
 * This file deploys to public_html/portal.repdoc.xyz/portal/cloudflare.php.
 * The admin layout and the portal tabs link to the portal pages as
 * "portal/<page>.php" (relative to admin/), so on the subdomain those
 * links land in this folder — this wrapper keeps that navigation on
 * the subdomain instead of bouncing to repdoc.xyz. The canonical
 * source is kept at scripts/portal-subdomain/portal/cloudflare.php.
 * All rendering lives in admin/portal/cloudflare.php.
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__, 2));
}
require REPDOC_ROOT . '/admin/portal/cloudflare.php';
