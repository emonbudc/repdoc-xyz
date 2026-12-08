<?php
declare(strict_types=1);

/**
 * Repdoc — admin: tool prices (retired page, H3 redesign 2026-12-08).
 *
 * Prices are now edited inline in the Tool Manager (and in the
 * Generator / Prottoyon managers for their own items) — the owner's
 * rule: no separate Tool Prices page. This file stays as a redirect
 * so old bookmarks and links keep working.
 */

require_once __DIR__ . '/includes/layout.php';

redirect('tool-manager.php');
