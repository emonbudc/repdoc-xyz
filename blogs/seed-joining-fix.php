<?php
declare(strict_types=1);
/** ONE-TIME fix: set official_topic=chakri on joining-letter-guide (seed ran before registry deploy). Stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-joining-fix') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$post = blog_post_by_slug('joining-letter-guide', true);
if (!$post) { echo "NOT FOUND\n"; exit; }
echo 'topic before: ' . var_export($post['official_topic'] ?? null, true) . "\n";
$d = $post; unset($d['cat_slug'], $d['cat_name']);
$d['official_topic'] = 'chakri';
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
echo ($saved > 0 ? "UPDATED\n" : "FAILED\n");
$res = repdoc_indexnow_submit([repdoc_canonical('blogs/joining-letter-guide/')]);
echo 'indexnow: ' . json_encode($res) . "\nDONE\n";
