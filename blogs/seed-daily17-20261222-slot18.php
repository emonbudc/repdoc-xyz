<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 18:00 app cache storage 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot18') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['tips']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category tips id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "android-app-cache-porishkar-storage-khali", "title": "Android ফোনে অ্যাপের ক্যাশ পরিষ্কার করে জায়গা খালি করার নিয়ম", "excerpt": "Clear cache বনাম Clear storage-এর পার্থক্য, নিরাপদে অ্যাপের ক্যাশ পরিষ্কারের ধাপ এবং Free up space দিয়ে ফোনের স্টোরেজ খালি করার উপায়।", "content_html": "<p>ফোনে <strong>“Storage full”</strong> বার্তা এলে অনেকেই প্রথমে অ্যাপের <strong>Clear cache</strong> আর <strong>Clear storage (কিছু ফোনে Clear data)</strong> — এই দুটি বাটনের মধ্যে গুলিয়ে ফেলেন। দুটি পাশাপাশি থাকলেও কাজ একেবারে আলাদা: একটি শুধু অস্থায়ী ফাইল মোছে, অন্যটি অ্যাপের সব তথ্য স্থায়ীভাবে মুছে দেয়। ভুল বাটনে চাপ দিলে লগইন, সেটিংস এমনকি অ্যাপের ভেতরে রাখা তথ্যও হারাতে পারে। এই গাইডে Google-এর অফিসিয়াল Android নির্দেশনা অনুযায়ী পার্থক্য, নিরাপদে ক্যাশ পরিষ্কারের ধাপ এবং জায়গা খালি করার অন্য উপায় সাজানো হয়েছে।</p>\n<h2>ক্যাশ বনাম অ্যাপ ডেটা: পার্থক্যটা আগে বুঝুন</h2>\n<ul>\n<li><strong>Clear cache:</strong> Google-এর ভাষায় এটি <strong>অস্থায়ী (temporary) ডেটা</strong> মুছে দেয়। পরের বার অ্যাপ খুলতে কিছুটা ধীর হতে পারে, কারণ অ্যাপকে আবার সেই অস্থায়ী ফাইল তৈরি করতে হয়। সাধারণত এতে লগইন বা নিজের তথ্য মোছে না।</li>\n<li><strong>Clear storage / Clear data:</strong> এটি <strong>অ্যাপের সব ডেটা স্থায়ীভাবে মুছে দেয়</strong>। Google পরামর্শ দিয়েছে, এই বাটন ব্যবহারের আগে সম্ভব হলে অ্যাপের ভেতর থেকেই অপ্রয়োজনীয় ডেটা মুছুন। লগইন, সেটিংস ও অ্যাপে সংরক্ষিত তথ্য হারানোর ঝুঁকি থাকে বলে এটি শেষ উপায় হিসেবে রাখুন।</li>\n</ul>\n<p>মনে রাখবেন, ক্যাশ পরিষ্কার করলে কিছু জায়গা খালি হয় ঠিকই, কিন্তু অ্যাপ ব্যবহারের সঙ্গে সঙ্গে ক্যাশ আবার জমতে থাকে — তাই এটি স্থায়ী সমাধান নয়।</p>\n<h2>কোন অ্যাপ বেশি জায়গা খাচ্ছে, আগে দেখুন</h2>\n<ol>\n<li>ফোনের <strong>Settings</strong> খুলুন।</li>\n<li><strong>Storage</strong>-এ যান।</li>\n<li>ক্যাটাগরি অনুযায়ী দেখুন কোন অংশে (অ্যাপ, ছবি-ভিডিও, ডাউনলোড ইত্যাদি) কত জায়গা গেছে।</li>\n</ol>\n<p>Google জানিয়েছে, <strong>Storage</strong> হলো যেখানে ছবি-গানের মতো ডেটা থাকে, আর <strong>Memory (RAM)</strong> হলো যেখানে অ্যাপ চলে — দুটি এক নয়। জায়গা খালি করতে হলে Storage-এর দিকেই নজর দিতে হবে। ফোন ধীর চললে দেখুন: <a href=\"/blogs/android-phone-slow-druto-korar-upay/\">Android ফোন ধীর হলে দ্রুত করার উপায়</a>।</p>\n<h2>নিরাপদে অ্যাপের ক্যাশ পরিষ্কারের ধাপ</h2>\n<p>Google Pixel-এর অফিসিয়াল নির্দেশনা অনুযায়ী সাধারণ ধাপগুলো হলো (ব্র্যান্ডভেদে মেনুর নাম কিছুটা বদলাতে পারে):</p>\n<ol>\n<li>ফোনের <strong>Settings</strong> অ্যাপ খুলুন।</li>\n<li><strong>Apps → See all apps</strong>-এ যান।</li>\n<li>যে অ্যাপের ক্যাশ পরিষ্কার করবেন, সেটি বেছে নিন।</li>\n<li><strong>Storage &amp; cache</strong>-এ ট্যাপ করুন (কিছু ফোনে শুধু <strong>Storage</strong>)।</li>\n<li><strong>Clear cache</strong> বাটনে চাপ দিন — <strong>Clear storage/Clear data নয়</strong>।</li>\n</ol>\n<p>যে অ্যাপগুলো বেশি ব্যবহার হয় (ভিডিও, সামাজিক যোগাযোগ, ব্রাউজার), সেগুলোর ক্যাশই সাধারণত বড় হয়। একে একে কয়েকটি বড় অ্যাপের ক্যাশ পরিষ্কার করলেই অনেকটা জায়গা খালি হতে পারে।</p>\n<h2>ক্যাশের বাইরে জায়গা খালি করার উপায়</h2>\n<ul>\n<li><strong>Free up space:</strong> Settings → Storage → Free up space-এ গেলে সম্প্রতি ব্যবহার না করা ছবি, ভিডিও ও অ্যাপের তালিকা থেকে বেছে <strong>Move files to Trash/Bin</strong> করা যায় (ক্যাটাগরিতে কিছু না থাকলে Browse অপশন দেখুন)।</li>\n<li><strong>ডাউনলোড করা ফাইল:</strong> দরকার নেই এমন ডাউনলোড মুছে ফেলুন; অন্য অ্যাপ থেকে ডাউনলোড করা সিনেমা/গান/মিডিয়া ওই অ্যাপের ভেতর থেকেই মুছতে হয়।</li>\n<li><strong>ব্যাকআপ করা ছবি:</strong> Google Photos-এ ব্যাকআপ থাকলে ফোনের কপি মুছে জায়গা খালি করা যায়; বিস্তারিত দেখুন: <a href=\"/blogs/google-photos-storage-full-koroniyo/\">Google Photos স্টোরেজ ফুল হলে করণীয়</a>।</li>\n<li><strong>অব্যবহৃত অ্যাপ:</strong> ব্যবহার হয় না এমন অ্যাপ আনইনস্টল করুন; পরে দরকার হলে আবার ডাউনলোড করা যায়, কেনা অ্যাপ আবার কিনতে হয় না। কিছু ফোনে অব্যবহৃত অ্যাপ <strong>archive</strong> করার সুবিধাও থাকে — এতে অ্যাপ সরলেও ব্যক্তিগত ডেটা থেকে যায়।</li>\n<li>ব্যাটারি দ্রুত শেষ হওয়ার সমস্যা থাকলে দেখুন: <a href=\"/blogs/mobile-battery-druto-sesh-koroniyo/\">মোবাইলের ব্যাটারি দ্রুত শেষ হলে করণীয়</a>।</li>\n</ul>\n<h2>সতর্কতা</h2>\n<ul>\n<li><strong>Clear storage/Clear data</strong> চাপার আগে নিশ্চিত হোন অ্যাপের গুরুত্বপূর্ণ তথ্য (লগইন, ড্রাফট, অফলাইন ফাইল) অন্য কোথাও সংরক্ষিত আছে কি না — মুছে গেলে ফেরত পাওয়া নাও যেতে পারে।</li>\n<li>অজানা “ক্লিনার/বুস্টার” অ্যাপের বিজ্ঞাপনে ভরসা করবেন না; ফোনের নিজের Settings দিয়েই উপরের কাজগুলো করা যায়। কোনো অ্যাপ <strong>PIN/OTP</strong> চাইলে কখনো দেবেন না।</li>\n<li>বারবার Storage full হলে শুধু ক্যাশ নয়, বড় ভিডিও ও ডাউনলোডের দিকেই আগে নজর দিন — সেখানেই সাধারণত সবচেয়ে বেশি জায়গা আটকে থাকে।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. Clear cache করলে কি লগইন বা তথ্য মুছে যাবে?</summary><p>সাধারণত না। Google-এর নির্দেশনা অনুযায়ী Clear cache শুধু অস্থায়ী ডেটা মোছে; পরের বার অ্যাপ খুলতে কিছুটা ধীর হতে পারে। লগইনসহ সব ডেটা মোছে Clear storage/Clear data — সেটি আলাদা বাটন।</p></details>\n<details><summary>২. Clear storage আর Clear data কি একই?</summary><p>হ্যাঁ, ব্র্যান্ডভেদে নাম বদলায় — কোথাও Clear storage, কোথাও Clear data। দুটোই অ্যাপের সব ডেটা স্থায়ীভাবে মুছে দেয়, তাই শেষ উপায় হিসেবে ব্যবহার করুন।</p></details>\n<details><summary>৩. ক্যাশ পরিষ্কারের পর আবার ভরে যায় কেন?</summary><p>ক্যাশ হলো অ্যাপের অস্থায়ী ফাইল, যা ব্যবহারের সঙ্গে সঙ্গে আবার তৈরি হয়। তাই ক্যাশ পরিষ্কার সাময়িক জায়গা খালি করে; স্থায়ী সমাধানে বড় ফাইল, ডাউনলোড ও অব্যবহৃত অ্যাপ সরাতে হয়।</p></details>\n<details><summary>৪. কোন অ্যাপ বেশি জায়গা নিচ্ছে কীভাবে বুঝব?</summary><p>Settings → Storage-এ গিয়ে ক্যাটাগরি অনুযায়ী ব্যবহার দেখুন। তারপর Settings → Apps → See all apps থেকে সন্দেহভাজন অ্যাপের Storage &amp; cache পেজে তার মোট আকার দেখা যায়।</p></details>\n<details><summary>৫. সব অ্যাপের ক্যাশ একসঙ্গে পরিষ্কার করা যায় কি?</summary><p>সাধারণ Android-এ এক বাটনে সব অ্যাপের ক্যাশ পরিষ্কারের নির্ভরযোগ্য অপশন নেই; বড় অ্যাপগুলোর ক্যাশ একে একে পরিষ্কার করাই নিরাপদ। Settings → Storage → Free up space থেকে অপ্রয়োজনীয় ফাইল বেছে মুছেও জায়গা খালি করা যায়।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/android-phone-slow-druto-korar-upay/\">Android ফোন ধীর হলে দ্রুত করার উপায়</a></li><li><a href=\"/blogs/google-photos-storage-full-koroniyo/\">Google Photos স্টোরেজ ফুল হলে করণীয়</a></li><li><a href=\"/blogs/mobile-battery-druto-sesh-koroniyo/\">মোবাইলের ব্যাটারি দ্রুত শেষ হলে করণীয়</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Google Android হেল্প — <a href=\"https://support.google.com/android/answer/7431795\">Free up storage on your Android device</a> এবং Google Pixel হেল্প — <a href=\"https://support.google.com/pixelphone/answer/2840863\">Free up space on a Pixel phone</a>; যাচাই করা হয়েছে ২২ ডিসেম্বর ২০২৬। মেনুর নাম ও ধাপ ব্র্যান্ড, মডেল ও সফটওয়্যার সংস্করণভেদে বদলাতে পারে।</em></p>\n", "cover_image": "blogs/uploads/128-app-cache-cover.webp", "cover_alt": "ফোনের জায়গা খালি করার গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Android অ্যাপের ক্যাশ পরিষ্কার করে জায়গা খালি | Repdoc", "meta_desc": "Android ফোনে Clear cache ও Clear storage-এর পার্থক্য জেনে নিরাপদে ক্যাশ পরিষ্কার এবং স্টোরেজ খালি করার ধাপে ধাপে নিয়ম জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "অ্যাপ ক্যাশ, Clear cache, Android স্টোরেজ, ফোনের জায়গা খালি", "related": ["android-phone-slow-druto-korar-upay", "google-photos-storage-full-koroniyo", "mobile-battery-druto-sesh-koroniyo"]}]
POSTS_JSON;
$posts = json_decode($postsJson, true);
if (!is_array($posts)) { echo "JSON DECODE FAILED\n"; exit; }
$urls = [];
foreach ($posts as $p) {
    $related = $p['related'] ?? []; unset($p['related'], $p['cat']);
    if (empty($p['official_topic'])) unset($p['official_topic']);
    $p['category_id'] = $catId;
    $p['published_at'] = date('Y-m-d H:i:s');
    $st = $db->prepare('SELECT id FROM blog_posts WHERE slug = ?');
    $st->execute([$p['slug']]);
    $existing = (int) ($st->fetchColumn() ?: 0);
    if ($existing > 0) echo "exists " . $p['slug'] . " id=$existing\n";
    else { $id = blog_admin_save_post($p, 0); echo ($id > 0 ? "created " . $p['slug'] . " id=$id\n" : "FAILED " . $p['slug'] . "\n"); }
    $urls[] = repdoc_canonical('blogs/' . $p['slug'] . '/');
    $newLi = '<li><a href="/blogs/' . $p['slug'] . '/">' . $p['title'] . '</a></li>';
    foreach ($related as $slug) {
        $post = blog_post_by_slug($slug, true);
        if (!$post) { echo "NOT FOUND $slug\n"; continue; }
        $c = (string) $post['content_html'];
        if (strpos($c, 'href="/blogs/' . $p['slug'] . '/"') !== false) { echo "SKIP linked $slug\n"; continue; }
        $pos = strpos($c, '<h2>সম্পর্কিত গাইড</h2>');
        if ($pos === false) $pos = strpos($c, '<h2>আরও পড়ুন</h2>');
        if ($pos !== false) {
            $ulEnd = strpos($c, '</ul>', $pos);
            if ($ulEnd === false) continue;
            $c = substr($c, 0, $ulEnd) . $newLi . substr($c, $ulEnd);
        } else $c .= "\n<h2>সম্পর্কিত গাইড</h2>\n<ul>" . $newLi . '</ul>' . "\n";
        $d = $post; unset($d['cat_slug'], $d['cat_name']);
        $d['content_html'] = $c;
        $d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
        $saved = blog_admin_save_post($d, (int) $post['id']);
        echo ($saved > 0 ? "BACKLINK $slug\n" : "SAVE FAILED $slug\n");
        if ($saved > 0) $urls[] = repdoc_canonical('blogs/' . $slug . '/');
    }
}
$urls[] = repdoc_canonical('blogs/category/tips/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
