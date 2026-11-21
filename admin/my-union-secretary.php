<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$muLabel = 'Secretary';
$muIcon  = 'a-file';

admin_page_start('My Union — ' . $muLabel, 'my-union-secretary.php');
require __DIR__ . '/includes/my-union-soon.php';
admin_page_end();
