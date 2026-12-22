<?php
declare(strict_types=1);

/**
 * RETIRED 2026-12-22. This was a temporary admin-only read endpoint
 * used once to check Jahid's মোস্তাকিম হোসেন draft ward/village fill.
 * The file stays only because FTP deploy deletions may not
 * propagate — it serves no data to anyone.
 */
http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['ok' => false, 'message' => 'gone'], JSON_UNESCAPED_UNICODE);
