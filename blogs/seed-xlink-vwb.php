<?php
declare(strict_types=1);

/**
 * ONE-TIME cross-link update — add a "আরও পড়ুন" link to the new
 * vwb-abedon-guide post from jonmo-nibondhon-abedon-guide and
 * prottoyonpotro-nite-ki-lage (reverse backlinks, cluster pattern).
 * Idempotent: skipped when the link already exists. Inserts into the
 * existing আরও পড়ুন list when present, otherwise appends the section.
 * Token-guarded; replaced by a 404 stub right after the live run.
 */

if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-xlink-2026-vwb') {
    http_response_code(404);
    exit('Not found');
}

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) {
    require_once dirname(__DIR__) . '/src/indexnow.php';
}
if (!function_exists('repdoc_canonical')) {
    require_once dirname(__DIR__) . '/src/seo.php';
}

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }

$newLi = '<li><a href="/blogs/vwb-abedon-guide/">VWB আবেদন ২০২৭-২০২৯</a> — মাসে ৩০ কেজি চালের কার্ডে কারা, কীভাবে আবেদন করবেন।</li>';
$slugs = ['jonmo-nibondhon-abedon-guide', 'prottoyonpotro-nite-ki-lage'];

$changedUrls = [];
foreach ($slugs as $slug) {
    $post = blog_post_by_slug($slug, true);
    if (!$post) { echo "POST NOT FOUND: $slug\n"; continue; }
    $id = (int) $post['id'];
    $content = (string) $post['content_html'];
    if (strpos($content, 'href="/blogs/vwb-abedon-guide/"') !== false) {
        echo "SKIP already linked: $slug\n";
        continue;
    }
    $pos = strpos($content, '<h2>আরও পড়ুন</h2>');
    if ($pos !== false) {
        $ulEnd = strpos($content, '</ul>', $pos);
        if ($ulEnd === false) { echo "ABORT no list end: $slug\n"; continue; }
        $content = substr($content, 0, $ulEnd) . $newLi . substr($content, $ulEnd);
    } else {
        $content .= "\n<h2>আরও পড়ুন</h2>\n<ul>" . $newLi . '</ul>' . "\n";
    }
    $tags = array_map(static fn($t) => (string) $t['name'], blog_post_tags($id));
    $data = $post;
    unset($data['cat_slug'], $data['cat_name']);
    $data['content_html'] = $content;
    $data['tags'] = implode(',', $tags);
    $saved = blog_admin_save_post($data, $id);
    echo $saved > 0 ? "APPLIED: $slug id=$id\n" : "SAVE FAILED: $slug\n";
    if ($saved > 0) {
        $changedUrls[] = repdoc_canonical('blogs/' . $slug . '/');
    }
}

if ($changedUrls) {
    $res = repdoc_indexnow_submit($changedUrls);
    echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}
echo "DONE\n";
