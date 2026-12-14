<?php
// sync complete — self-remove
@unlink(__FILE__);
http_response_code(404);
