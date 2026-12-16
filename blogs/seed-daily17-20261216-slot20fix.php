<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1216-slot20fix') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$post = blog_post_by_slug('driving-license-online-abedon-niyom', true);
if (!$post) { echo "NOT FOUND\n"; exit; }
$c = str_replace('<div class="faq">', '<div class="blog-faq">', (string) $post['content_html']);
$d = $post; unset($d['cat_slug'], $d['cat_name']);
$d['content_html'] = $c;
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
echo ($saved > 0 ? "FIXED id=$saved\n" : "FAILED\n");
