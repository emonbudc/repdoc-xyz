<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$mudMode = 'reports';
$mudLabel = 'Reports And Letters';
$mudSubtitle = 'চিঠি, প্রতিবেদন ও আবেদন তৈরি করুন';
$mudIcon = 'file';
$mudTemplatesLabel = 'Templates';

admin_page_start('My Union — ' . $mudLabel, 'my-union-reports.php');
require __DIR__ . '/includes/my-union-doc-editor.php';
admin_page_end();
