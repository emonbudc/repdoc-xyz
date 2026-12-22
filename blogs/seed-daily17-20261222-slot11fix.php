<?php
declare(strict_types=1);
/** ONE-TIME fix — slot11 FAQ grace-filter wording (id 160). Stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot11fix') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
$db = repdoc_db(); if (!$db) { echo "NO DB\n"; exit; }
$st=$db->prepare("SELECT content_html FROM blog_posts WHERE slug=?");
$st->execute(['hajj-2027-visa-passport-prostuti-koroniyo']);
$c=(string)$st->fetchColumn();
$c2=str_replace('ধর্ম বিষয়ক মন্ত্রণালয়ের ১৩ ডিসেম্বরের বিজ্ঞপ্তিতে তা বাড়ানো হয়','ধর্ম বিষয়ক মন্ত্রণালয়ের বিজ্ঞপ্তিতে তা বাড়ানো হয়',$c);
echo "changed=".($c2!==$c?'yes':'no')."\n";
if ($c2!==$c){ $u=$db->prepare("UPDATE blog_posts SET content_html=? WHERE slug=?"); $u->execute([$c2,'hajj-2027-visa-passport-prostuti-koroniyo']); echo "updated=".$u->rowCount()."\n"; }
echo "DONE\n";
