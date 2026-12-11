<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$mudMode = 'reports';
$mudLabel = 'রিপোর্ট ও চিঠি';
$mudSubtitle = 'চিঠি, প্রতিবেদন ও আবেদন তৈরি করুন';
$mudIcon = 'file';
$mudTemplatesLabel = 'টেমপ্লেট বেছে নিন…';

admin_page_start('আমার ইউনিয়ন — ' . $mudLabel, 'my-union-reports.php');
require __DIR__ . '/includes/my-union-doc-editor.php';
admin_page_end();
