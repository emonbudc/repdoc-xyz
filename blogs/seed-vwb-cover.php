<?php
declare(strict_types=1);

/**
 * ONE-TIME update — replace vwb-abedon-guide cover with v2
 * (owner instruction 2026-12-12: old cover logic was wrong —
 * rice sack at application stage). Token-guarded; 404 stub after run.
 */

if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-cover-2026-vwb') {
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

$post = blog_post_by_slug('vwb-abedon-guide', true);
if (!$post) { echo "POST NOT FOUND\n"; exit; }
$id = (int) $post['id'];
$tags = array_map(static fn($t) => (string) $t['name'], blog_post_tags($id));
$data = $post;
unset($data['cat_slug'], $data['cat_name']);
$data['cover_image'] = 'blogs/uploads/cover-34-vwb-v2.webp';
$data['cover_alt'] = 'ইউনিয়ন ডিজিটাল সেন্টারে শাড়ি পরা আবেদনকারী নারী হাতে জাতীয় পরিচয়পত্র ও মোবাইল ফোন নিয়ে বসে আছেন, পাশে নারী উদ্যোক্তা ল্যাপটপে অনলাইন আবেদন ফরম দেখাচ্ছেন, ডেস্কে আবেদন ফরমের কাগজ, জানালা দিয়ে গ্রামের বাড়ি ও সবুজ মাঠ — নেভি-নীল ফ্ল্যাট ইলাস্ট্রেশন, ছবিতে কোনো লেখা নেই';
$data['tags'] = implode(',', $tags);
$saved = blog_admin_save_post($data, $id);
echo $saved > 0 ? "COVER UPDATED: vwb-abedon-guide id=$id\n" : "SAVE FAILED\n";

if ($saved > 0) {
    $res = repdoc_indexnow_submit([
        repdoc_canonical('blogs/vwb-abedon-guide/'),
        repdoc_canonical('blogs/'),
        repdoc_canonical(''),
    ]);
    echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}
echo "DONE\n";
