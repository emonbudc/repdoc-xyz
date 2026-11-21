<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$muLabel = 'Members';
$muIcon  = 'a-users';

admin_page_start('My Union — ' . $muLabel, 'my-union-members.php');
require __DIR__ . '/includes/my-union-soon.php';
admin_page_end();
