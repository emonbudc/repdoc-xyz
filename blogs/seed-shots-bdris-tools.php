<?php
declare(strict_types=1);

/**
 * ONE-TIME content update — insert real BDRIS Tools screenshots into the
 * bdris-tools-ki post (owner instruction 2026-12-09; exception to the
 * no-in-article-images rule for this tool post). Screenshots were taken
 * from the live tool; personal data was cropped out before upload
 * (dashboard: recent-applications list removed; saved: data rows removed,
 * only the summary stats + table header remain).
 * EXACT anchor insertion only: every anchor must occur exactly once,
 * otherwise that figure is skipped loudly — never forced.
 * Token-guarded; replaced by a 404 stub right after the live run.
 */

if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-shots-2026-bdris-tools') {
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

$slug = 'bdris-tools-ki';
$post = blog_post_by_slug($slug, true);
if (!$post) { echo "POST NOT FOUND: $slug\n"; exit; }
$id = (int) $post['id'];
echo "post: $slug id=$id\n";

$content = (string) $post['content_html'];

$fig = static function (string $file, string $alt, string $caption): string {
    return '<figure><img src="/blogs/uploads/' . $file . '" alt="' . $alt . '" loading="lazy"><figcaption>' . $caption . '</figcaption></figure>' . "\n";
};

$jobs = [
    // [anchor, figure-html, marker]
    ['<h2>কেন আলাদা একটা টুল দরকার হলো?</h2>',
     $fig('shot-33-dashboard.webp', 'BDRIS Tools ড্যাশবোর্ডের স্ক্রিনশট — জন্ম নিবন্ধন, সংশোধন আবেদন, মৃত্যু নিবন্ধন ও সংরক্ষিত আবেদনের চারটি কার্ড', 'BDRIS Tools ড্যাশবোর্ড — জন্ম নিবন্ধন, সংশোধন, মৃত্যু নিবন্ধন ও সেভ করা আবেদন, চারটি মূল কাজ এক পর্দায়'),
     'shot-33-dashboard'],
    ['<p><a href="https://repdoc.xyz/tools/bdris-tools/form.php">জন্ম নিবন্ধন আবেদন খুলুন →</a></p>',
     $fig('shot-33-form.webp', 'জন্ম নিবন্ধন আবেদন ফরমের স্ক্রিনশট — নিবন্ধন কার্যালয়, শিশুর তথ্য, জন্মস্থানের ঠিকানা, পিতা ও মাতার তথ্যের ঘর', 'জন্ম নিবন্ধন আবেদন ফরম — কার্যালয় বাছাই থেকে শিশু ও বাবা-মায়ের তথ্য, সব এক ফরমে'),
     'shot-33-form'],
    ['<p><a href="https://repdoc.xyz/tools/bdris-tools/correction.php">সংশোধন আবেদন খুলুন →</a></p>',
     $fig('shot-33-correction.webp', 'জন্ম নিবন্ধন সংশোধন ফরমের স্ক্রিনশট — জন্ম তথ্য সার্চ ও সংশোধনের তথ্যের তালিকা', 'সংশোধন আবেদন — নম্বর দিয়ে রেকর্ড খুঁজে শুধু যেটুকু বদলাতে চান, সেই ঘরগুলোই পূরণ করতে হয়'),
     'shot-33-correction'],
    ['<p><a href="https://repdoc.xyz/tools/bdris-tools/death.php">মৃত্যু নিবন্ধন আবেদন খুলুন →</a></p>',
     $fig('shot-33-death.webp', 'মৃত্যু নিবন্ধন আবেদন ফরমের স্ক্রিনশট — মৃত ব্যক্তির জন্ম তথ্য, মৃত্যুর তথ্য ও মৃত্যুস্থানের ঘর', 'মৃত্যু নিবন্ধন আবেদন ফরম — মৃত ব্যক্তির জন্ম তথ্য যাচাইয়ের পর মৃত্যুর তথ্য দেওয়া হয়'),
     'shot-33-death'],
    ['<p><a href="https://repdoc.xyz/tools/bdris-tools/saved.php">আমার আবেদনগুলো দেখুন →</a></p>',
     $fig('shot-33-saved.webp', 'সেভ করা আবেদনের পেজের স্ক্রিনশট — মোট আবেদন, জন্ম, মৃত্যু ও সংশোধনের পরিসংখ্যান কার্ড', 'সেভ করা আবেদনের পরিসংখ্যান — আবেদনকারীদের ব্যক্তিগত তথ্য (নাম, মোবাইল নম্বর) নিরাপত্তার জন্য এই স্ক্রিনশটে দেখানো হয়নি'),
     'shot-33-saved'],
];

$applied = 0;
foreach ($jobs as [$anchor, $figure, $marker]) {
    if (strpos($content, $marker) !== false) {
        echo "SKIP already present: $marker\n";
        continue;
    }
    $n = substr_count($content, $anchor);
    if ($n !== 1) {
        echo "ABORT anchor count=$n (need exactly 1): $marker\n";
        continue;
    }
    $content = str_replace($anchor, $figure . $anchor, $content);
    $applied++;
    echo "APPLIED: $marker\n";
}
if ($applied === 0) { echo "NOTHING APPLIED - no save\n"; exit; }

$tags = array_map(static fn($t) => (string) $t['name'], blog_post_tags($id));
$data = $post;
unset($data['cat_slug'], $data['cat_name']);
$data['content_html'] = $content;
$data['tags'] = implode(',', $tags);
$saved = blog_admin_save_post($data, $id);
echo $saved > 0 ? "saved: post id=$id figures=$applied\n" : "SAVE FAILED\n";

if ($saved > 0) {
    $res = repdoc_indexnow_submit([repdoc_canonical('blogs/' . $slug . '/')]);
    echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}
echo "DONE\n";
