<?php
declare(strict_types=1);

/**
 * Repdoc — legacy redirect stub.
 *
 * The old SEO & Health page was replaced by the single SEO page
 * (admin/seo.php) on 2026-11-27. This stub keeps old links and bookmarks
 * working; the admin guard still applies via the layout include. The
 * file is kept (not deleted) because the host deploy does not propagate
 * GitHub file deletions.
 */

require_once __DIR__ . '/includes/layout.php';

redirect('seo.php');
