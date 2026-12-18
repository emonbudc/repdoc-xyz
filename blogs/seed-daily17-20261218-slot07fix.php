<?php
declare(strict_types=1);
/** ONE-TIME fix — set official_topic bibaho on id 88. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1218-slot07fix') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
$db = repdoc_db();
$post = blog_post_by_slug('bibaho-nibondhon-kabinnama-copy-tolar-niyom', true);
if (!$post) { echo "NOT FOUND\n"; exit; }
echo "before official_topic=" . var_export($post['official_topic'] ?? null, true) . "\n";
$d = $post; unset($d['cat_slug'], $d['cat_name']);
$d['official_topic'] = 'bibaho';
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
$after = blog_post_by_slug('bibaho-nibondhon-kabinnama-copy-tolar-niyom', true);
echo "saved=$saved after official_topic=" . var_export($after['official_topic'] ?? null, true) . "\nDONE\n";
