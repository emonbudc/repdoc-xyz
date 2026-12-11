<?php
declare(strict_types=1);
/* G1-30: security center lives inside the profile page now. */
header('Location: profile.php#security', true, 302);
exit;
