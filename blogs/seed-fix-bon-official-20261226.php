<?php
declare(strict_types=1);
/** ONE-TIME fix — set official_topic bon-odhidoptor on post id 225 (registry deploy lag). Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1226-bonfix') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$post = blog_post_by_slug('bon-odhidoptor-niyog-abedon-niyom', true);
if (!$post) { echo "NOT FOUND\n"; exit; }
echo 'before official_topic=' . var_export($post['official_topic'] ?? null, true) . "\n";
$d = $post; unset($d['cat_slug'], $d['cat_name']);
$d['official_topic'] = 'bon-odhidoptor';
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
echo ($saved > 0 ? "SAVED id=$saved\n" : "SAVE FAILED\n");
$res = repdoc_indexnow_submit([repdoc_canonical('blogs/bon-odhidoptor-niyog-abedon-niyom/')]);
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
