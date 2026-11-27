<?php
declare(strict_types=1);

/**
 * Repdoc — backup cron entry point (CLI only).
 *
 * Add ONE cron job in the hosting panel (cPanel → Cron Jobs), e.g.
 * daily at 02:30:
 *   php -q /home/<account>/public_html/scripts/backup.php
 *
 * The exact command for this server is shown on admin/backup.php.
 * Web access is refused here and blocked again in the root .htaccess.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/backup.php';

$result = repdoc_backup_create('cron');
if (!empty($result['ok'])) {
    fwrite(STDOUT, 'repdoc-backup ok set=' . $result['set'] . ' files=' . $result['files'] . ' bytes=' . $result['bytes'] . PHP_EOL);
    exit(0);
}
fwrite(STDERR, 'repdoc-backup FAILED: ' . ($result['error'] ?? 'unknown error') . PHP_EOL);
exit(1);
