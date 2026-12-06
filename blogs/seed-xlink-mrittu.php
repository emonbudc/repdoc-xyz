<?php
declare(strict_types=1);

/**
 * ONE-TIME cross-link update — mrittu-nibondhon-guide (2026-12-06, 12-post cadence batch).
 * Loads the post's current content_html from the DB and performs EXACT
 * string replacements only: every anchor must occur exactly once, or
 * that anchor is loudly skipped — never forced. Saves through
 * blog_admin_save_post() with all other fields + tags preserved.
 * Token-guarded; replaced by a 404 stub right after the live run.
 */

if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-xlink-2026-mrittu') {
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

$slug = 'mrittu-nibondhon-guide';
$post = blog_post_by_slug($slug, true);
if (!$post) { echo "POST NOT FOUND: $slug\n"; exit; }
$id = (int) $post['id'];
echo "post: $slug id=$id status=" . (string) $post['status'] . "\n";

$content = (string) $post['content_html'];
$links = [
    ['ওয়ারিশ সনদ তোলা ও সম্পত্তি বণ্টনের কাজ শুরু করা', '<a href="/blogs/warish-sonod-guide/">ওয়ারিশ সনদ</a> তোলা ও সম্পত্তি বণ্টনের কাজ শুরু করা', '/blogs/warish-sonod-guide/', false],
];

$applied = [];
foreach ($links as [$anchor, $repl, $target, $guard]) {
    if ($guard && strpos($content, 'href="' . $target . '"') !== false) {
        echo "SKIP already linked in body: $target\n";
        continue;
    }
    $n = substr_count($content, $anchor);
    if ($n !== 1) {
        echo "ABORT anchor count=$n (need exactly 1): $anchor\n";
        continue;
    }
    $content = str_replace($anchor, $repl, $content);
    $applied[] = $target;
    echo "APPLIED: $anchor -> $target\n";
}
if (!$applied) { echo "NOTHING APPLIED - no save\n"; exit; }

$tags = array_map(static fn($t) => (string) $t['name'], blog_post_tags($id));
$data = $post;
unset($data['cat_slug'], $data['cat_name']);
$data['content_html'] = $content;
$data['tags'] = implode(',', $tags);
$saved = blog_admin_save_post($data, $id);
echo $saved === $id ? "SAVED id=$id\n" : "SAVE FAILED (returned $saved)\n";

$check = blog_post_by_slug($slug, true);
foreach ($applied as $t) {
    echo (strpos((string) $check['content_html'], 'href="' . $t . '"') !== false
        ? "VERIFY OK in DB: $t\n" : "VERIFY FAIL in DB: $t\n");
}
