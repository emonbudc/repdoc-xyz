<?php
declare(strict_types=1);

/**
 * Repdoc — grace notice scheduled-send trigger (2026-12-13).
 * Send completed; this endpoint is permanently disabled.
 */
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
echo 'Gone';
