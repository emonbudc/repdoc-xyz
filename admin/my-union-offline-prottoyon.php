<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$mudMode = 'prottoyon';
$mudLabel = 'অফলাইন প্রত্যয়ন';
$mudSubtitle = 'সনদ, প্রত্যয়ন ও প্রতিবেদন তৈরি করুন';
$mudIcon = 'id';
$mudTemplatesLabel = 'টেমপ্লেট বেছে নিন…';

admin_page_start('আমার ইউনিয়ন — ' . $mudLabel, 'my-union-offline-prottoyon.php');
require __DIR__ . '/includes/my-union-doc-editor.php';
admin_page_end();
