<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot11fix') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
$db = repdoc_db(); if (!$db) { echo "NO DB\n"; exit; }
$st=$db->prepare("SELECT content_html, official_topic FROM blog_posts WHERE slug=?");
$st->execute(['hajj-2027-visa-passport-prostuti-koroniyo']);
$r=$st->fetch(PDO::FETCH_ASSOC);
$c=(string)($r['content_html']??'');
echo "len=".strlen($c)." topic=".($r['official_topic']??'null')." details=".substr_count($c,'<details')." faqdiv=".substr_count($c,'blog-faq')."\n";
$pos=strpos($c,'সাধারণ জিজ্ঞাসা'); echo substr($c,$pos,300)."\nDONE\n";
