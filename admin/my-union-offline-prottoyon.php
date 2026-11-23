<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$mudMode = 'prottoyon';
$mudLabel = 'Offline Prottoyon';
$mudSubtitle = 'সনদ, প্রত্যয়ন ও প্রতিবেদন তৈরি করুন';
$mudIcon = 'id';
$mudTemplatesLabel = 'Templates';

admin_page_start('My Union — ' . $mudLabel, 'my-union-offline-prottoyon.php');
require __DIR__ . '/includes/my-union-doc-editor.php';
admin_page_end();
