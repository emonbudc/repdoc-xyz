<?php
declare(strict_types=1);
/** ONE-TIME fix — set official_topic=gst on GST post id 186. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1223-slot20fix') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$post = blog_post_by_slug('gst-guccho-bhorti-abedon-niyom-2026', true);
if (!$post) { echo "NOT FOUND\n"; exit; }
echo "post id=" . (int) $post['id'] . " old_official_topic=" . (string) ($post['official_topic'] ?? '') . "\n";
$d = $post; unset($d['cat_slug'], $d['cat_name']);
$d['official_topic'] = 'gst';
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
echo ($saved > 0 ? "SAVED official_topic=gst\n" : "SAVE FAILED\n");
$check = blog_post_by_slug('gst-guccho-bhorti-abedon-niyom-2026', true);
echo "now_official_topic=" . (string) ($check['official_topic'] ?? '') . "\n";
$res = repdoc_indexnow_submit([repdoc_canonical('blogs/gst-guccho-bhorti-abedon-niyom-2026/')]);
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
