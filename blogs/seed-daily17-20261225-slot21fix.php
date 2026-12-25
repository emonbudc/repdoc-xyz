<?php
declare(strict_types=1);
/** ONE-TIME fix — set official_topic microsoft on id 221. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1225-slot21fix') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
$db = repdoc_db();
$post = blog_post_by_slug('windows-password-bhule-gele-uddhar-niyom', true);
if (!$post) { echo "NOT FOUND\n"; exit; }
echo "before official_topic=" . var_export($post['official_topic'] ?? null, true) . "\n";
$d = $post; unset($d['cat_slug'], $d['cat_name']);
$d['official_topic'] = 'microsoft';
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
$after = blog_post_by_slug('windows-password-bhule-gele-uddhar-niyom', true);
echo "saved=$saved after official_topic=" . var_export($after['official_topic'] ?? null, true) . "\nDONE\n";
