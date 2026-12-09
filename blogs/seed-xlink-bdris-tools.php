<?php
declare(strict_types=1);

/**
 * ONE-TIME cross-link update — add a "আরও পড়ুন" link to the new
 * bdris-tools-ki post from the two closest birth-series guides
 * (jonmo-nibondhon-abedon-guide + jonmo-nibondhon-jachai-guide).
 * EXACT string replacement only: anchor must occur exactly once,
 * otherwise that post is skipped loudly — never forced.
 * Token-guarded; replaced by a 404 stub right after the live run.
 */

if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-xlink-2026-bdris-tools') {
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

$newLi = '<li><a href="/blogs/bdris-tools-ki/">BDRIS Tools কি?</a> — জন্ম নিবন্ধনের আবেদন, সংশোধন ও আবেদন কপি — সব কাজ এক টুলে, সম্পূর্ণ ফ্রি।</li>';

$jobs = [
    'jonmo-nibondhon-abedon-guide' => '<li><a href="/blogs/">ব্লগের সব গাইড</a> — সরকারি সেবা ও দলিল নিয়ে আরও লেখা।</li></ul>',
    'jonmo-nibondhon-jachai-guide' => '<li><a href="/blogs/jonmo-nibondhon-hariye-guide/">জন্ম নিবন্ধন হারিয়ে গেলে কী করবেন</a> — সনদ হারালে বা নষ্ট হলে পুনঃমুদ্রণের ধাপ ও ফি।</li></ul>',
];

$changedUrls = [];
foreach ($jobs as $slug => $anchor) {
    $post = blog_post_by_slug($slug, true);
    if (!$post) { echo "POST NOT FOUND: $slug\n"; continue; }
    $id = (int) $post['id'];
    $content = (string) $post['content_html'];
    if (strpos($content, 'href="/blogs/bdris-tools-ki/"') !== false) {
        echo "SKIP already linked: $slug\n";
        continue;
    }
    $n = substr_count($content, $anchor);
    if ($n !== 1) {
        echo "ABORT anchor count=$n (need exactly 1): $slug\n";
        continue;
    }
    $replacement = substr($anchor, 0, -strlen('</ul>')) . $newLi . '</ul>';
    $content = str_replace($anchor, $replacement, $content);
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
