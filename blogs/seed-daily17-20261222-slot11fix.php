<?php
declare(strict_types=1);
/** ONE-TIME fix — slot11 official_topic hajj (id 160). Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot11fix') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$topic = repdoc_official_topic_normalize('hajj');
echo "normalized=" . var_export($topic, true) . "\n";
if ($topic === null) exit;
$st = $db->prepare("UPDATE blog_posts SET official_topic = ? WHERE slug = ?");
$st->execute([$topic, 'hajj-2027-visa-passport-prostuti-koroniyo']);
echo "updated=" . $st->rowCount() . "\nDONE\n";
