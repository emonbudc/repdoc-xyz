<?php
declare(strict_types=1);

/**
 * Pdf Tools — JSON result download (tools host). The auth/stream logic
 * lives in pdf_tools_send_download(); config.php deliberately leaves
 * this endpoint unguarded so the token path can run.
 */

require_once __DIR__ . '/config.php';

pdf_tools_send_download(
    (string) ($_GET['tool'] ?? ''),
    (string) ($_GET['job'] ?? ''),
    (string) ($_GET['t'] ?? '')
);
