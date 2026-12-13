<?php
declare(strict_types=1);
// One-time DKIM key install endpoint — used 2026-12-13, now disabled.
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
echo 'Gone';
