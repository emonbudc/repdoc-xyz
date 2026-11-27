<?php
declare(strict_types=1);

/**
 * Repdoc — legacy redirect stub.
 *
 * Meta Pixel settings moved into the SEO page (admin/seo.php, Settings
 * tab) on 2026-11-27; the storage file (love/meta_pixel_settings.json)
 * and repdoc_meta_pixel_id() are unchanged. This stub keeps old links
 * and bookmarks working; the admin guard still applies via the layout
 * include. The file is kept (not deleted) because the host deploy does
 * not propagate GitHub file deletions.
 */

require_once __DIR__ . '/includes/layout.php';

redirect('seo.php?tab=settings');
