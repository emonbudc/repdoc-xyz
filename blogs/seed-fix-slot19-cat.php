<?php
declare(strict_types=1);
/** ONE-TIME fix — move dan-sodka post id 185 to islamic-masala category. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1223-slot19fix') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['islamic-masala']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category islamic-masala id=$catId\n";
if ($catId === 0) exit;
$post = blog_post_by_slug('dan-sodkar-fojilot-gopon-dan-masala', true);
if (!$post) { echo "NOT FOUND\n"; exit; }
echo "post id=" . (int) $post['id'] . " old_category_id=" . (int) ($post['category_id'] ?? 0) . "\n";
$d = $post; unset($d['cat_slug'], $d['cat_name']);
$d['category_id'] = $catId;
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
echo ($saved > 0 ? "MOVED to islamic-masala\n" : "SAVE FAILED\n");
$res = repdoc_indexnow_submit([repdoc_canonical('blogs/dan-sodkar-fojilot-gopon-dan-masala/'), repdoc_canonical('blogs/category/islamic-masala/'), repdoc_canonical('blogs/category/sarkari-seba/')]);
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
