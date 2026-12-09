<?php
declare(strict_types=1);

/**
 * ONE-TIME content update — point the bdris-tools-ki post's five
 * screenshot <img> srcs at the re-cropped -v2 files (2026-12-09).
 * The v2 names also bypass stale Cloudflare edge caches of the
 * first-crop files. Exact replacements only, each must occur once.
 * Token-guarded; replaced by a 404 stub right after the live run.
 */

if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-shotsv2-2026-bdris-tools') {
    http_response_code(404);
    exit('Not found');
}

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }

$slug = 'bdris-tools-ki';
$post = blog_post_by_slug($slug, true);
if (!$post) { echo "POST NOT FOUND: $slug\n"; exit; }
$id = (int) $post['id'];
$content = (string) $post['content_html'];

$applied = 0;
foreach (['dashboard', 'form', 'correction', 'death', 'saved'] as $name) {
    $old = '/blogs/uploads/shot-33-' . $name . '.webp';
    $new = '/blogs/uploads/shot-33-' . $name . '-v2.webp';
    $n = substr_count($content, $old);
    if ($n !== 1) {
        echo "ABORT src count=$n (need exactly 1): $old\n";
        continue;
    }
    $content = str_replace($old, $new, $content);
    $applied++;
    echo "APPLIED: $name -> v2\n";
}
if ($applied === 0) { echo "NOTHING APPLIED - no save\n"; exit; }

$tags = array_map(static fn($t) => (string) $t['name'], blog_post_tags($id));
$data = $post;
unset($data['cat_slug'], $data['cat_name']);
$data['content_html'] = $content;
$data['tags'] = implode(',', $tags);
$saved = blog_admin_save_post($data, $id);
echo $saved > 0 ? "saved: post id=$id swaps=$applied\n" : "SAVE FAILED\n";
echo "DONE\n";
