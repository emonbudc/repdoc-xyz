<?php
// Retired diagnostic (2026-12-08) — diagnosis complete; the apps index has
// one home (main tree cache) and the Tool Manager reads it directly.
http_response_code(404);
echo 'Not Found';
