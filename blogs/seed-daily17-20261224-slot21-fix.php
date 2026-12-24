<?php
declare(strict_types=1);
/** ONE-TIME fix — daily17 slot21 category/official_topic (deploy-lag ran pre-fix seed). Stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1224-slot21-fix') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['tips']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category tips id=$catId\n";
if ($catId === 0) exit;
$up = $db->prepare('UPDATE blog_posts SET category_id = ?, official_topic = ? WHERE slug = ?');
$up->execute([$catId, 'google-translate', 'google-translate-camera-bangla-niyom']);
echo "updated rows=" . $up->rowCount() . "\n";
$chk = $db->prepare('SELECT id, category_id, official_topic FROM blog_posts WHERE slug = ?');
$chk->execute(['google-translate-camera-bangla-niyom']);
echo json_encode($chk->fetch(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE) . "\n";
$urls = [
    repdoc_canonical('blogs/google-translate-camera-bangla-niyom/'),
    repdoc_canonical('blogs/category/tips/'),
    repdoc_canonical('blogs/category/sarkari-seba/'),
    repdoc_canonical('blogs/'),
];
$res = repdoc_indexnow_submit($urls);
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
