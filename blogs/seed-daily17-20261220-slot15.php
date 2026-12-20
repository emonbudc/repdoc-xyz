<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 15:00 facebook professional mode 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot15') { http_response_code(404); exit('Not found'); }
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
[{"slug": "facebook-professional-mode-chalu-niyom", "title": "ফেসবুক প্রফেশনাল মোড চালু করার নিয়ম ও সুবিধা", "excerpt": "ফেসবুক প্রোফাইলে প্রফেশনাল মোড (pro mode) চালু ও বন্ধ করার ধাপ, ফলোয়ার-ইনসাইটের সুবিধা এবং মনিটাইজেশনের সঙ্গে এর সম্পর্ক জানুন।", "content_html": "<p>ফেসবুক <strong>প্রফেশনাল মোড</strong> (Meta এখন একে <strong>pro mode</strong>-ও বলে) চালু করলে আপনার ব্যক্তিগত প্রোফাইলেই ক্রিয়েটরদের টুল যোগ হয় — নতুন পেজ খুলতে হয় না, আগের বন্ধু, পোস্ট ও ছবি যেমন ছিল তেমনই থাকে। এর বদলে প্রোফাইলে ফলোয়ার, পোস্টের পরিসংখ্যান (ইনসাইট) ও প্রফেশনাল ড্যাশবোর্ডের মতো সুবিধা আসে। এই গাইডে চালু ও বন্ধ করার ধাপ, কী কী বদলায় এবং মনিটাইজেশনের সঙ্গে এর সম্পর্ক সাজিয়ে দেওয়া হয়েছে। মনে রাখবেন, প্রফেশনাল মোড চালু মানেই আয়ের নিশ্চয়তা নয়।</p>\n<h2>প্রফেশনাল মোড চালু করলে কী কী পাবেন</h2>\n<ul>\n<li><strong>ফলোয়ার:</strong> বন্ধু না হয়েও মানুষ আপনার পাবলিক পোস্ট ফলো করতে পারবেন; বন্ধুর সীমা (৫,০০০) আগের মতোই থাকে, ফলোয়ারে সেই সীমা নেই।</li>\n<li><strong>প্রফেশনাল ড্যাশবোর্ড ও ইনসাইট:</strong> পোস্ট ও রিল কতজনের কাছে পৌঁছেছে, কোন কনটেন্ট ভালো চলছে — এসব পরিসংখ্যান দেখা যায়।</li>\n<li><strong>ক্যাটাগরি:</strong> চালু করলে প্রোফাইলের ক্যাটাগরি সাধারণত Digital creator হয়ে যায়; পরে প্রোফাইলের বিবরণ থেকে ক্যাটাগরি বদলে নেওয়া যায়।</li>\n<li><strong>মনিটাইজেশনের সুযোগের দরজা:</strong> যোগ্যতা পূরণ হলে প্রোফাইল থেকেই আয়ের ফিচারের জন্য বিবেচিত হওয়া যায় — তবে সেটি আলাদা শর্তসাপেক্ষ, নিচে বিস্তারিত আছে।</li>\n</ul>\n<h2>মোবাইল অ্যাপে চালু করার ধাপ</h2>\n<ol>\n<li>ফেসবুক অ্যাপ হালনাগাদ (আপডেট) করে নিজের <strong>প্রোফাইলে</strong> যান (মেনু থেকে নিজের নামে ট্যাপ করুন)।</li>\n<li>প্রোফাইলে ছবির ওপরে বা নামের নিচে থাকা <strong>Options</strong> (তিন ডট •••) বোতামে ট্যাপ করুন।</li>\n<li><strong>Turn on professional mode</strong> বা <strong>Turn on pro mode</strong> অপশনটি বেছে নিন। অপশনটি Settings-এ নয়, প্রোফাইলের Options মেনুতেই থাকে।</li>\n<li>পরের স্ক্রিনে কী কী বদলাবে তা পড়ে <strong>Turn on</strong> ট্যাপ করে নিশ্চিত করুন।</li>\n<li>চালু হওয়ার পর প্রোফাইল থেকে <strong>Professional dashboard</strong> খুলে ইনসাইট ও টুলগুলো দেখে নিন; চাইলে ক্যাটাগরি ও বায়ো সাজিয়ে নিন।</li>\n</ol>\n<h2>কম্পিউটারে চালু করার ধাপ</h2>\n<ol>\n<li>facebook.com-এ লগইন করে ওপরের ডানদিকে প্রোফাইল ছবিতে ক্লিক করে নিজের নামে ক্লিক করুন।</li>\n<li>কভার ছবির নিচে <strong>Options</strong> বোতামে ক্লিক করুন।</li>\n<li><strong>Turn on pro mode</strong> বেছে নিয়ে <strong>Turn on</strong> ক্লিক করে নিশ্চিত করুন।</li>\n</ol>\n<p>অ্যাপের সংস্করণ ও ডিভাইসভেদে মেনুর অবস্থান ও লেখা কিছুটা বদলাতে পারে; অপশন খুঁজে না পেলে আগে অ্যাপ আপডেট করুন। প্রোফাইল লক করা থাকলে প্রফেশনাল মোডের অপশন নাও দেখাতে পারে — সেক্ষেত্রে আগে প্রোফাইল আনলক করতে হতে পারে। মেনুতে <strong>Turn off pro mode</strong> দেখালে বুঝবেন মোডটি ইতিমধ্যে চালু আছে।</p>\n<h2>মনিটাইজেশনের সঙ্গে সম্পর্ক</h2>\n<p>প্রফেশনাল মোড চালু করা আর মনিটাইজেশন পাওয়া এক জিনিস নয়। মোডটি শুধু প্রোফাইলকে ক্রিয়েটর টুলের আওতায় আনে; আয়ের ফিচার পেতে Meta-র আলাদা যোগ্যতা ও নীতিমালা (Partner Monetization Policies, Content Monetization Policy) পূরণ করতে হয় এবং অনেক ফিচার আমন্ত্রণভিত্তিক। আপনার প্রোফাইল বা পেজ যোগ্য কিনা যাচাই করতে দেখুন: <a href=\"/blogs/facebook-monetization-joggota-check-niyom/\">ফেসবুক মনিটাইজেশন যোগ্যতা যাচাইয়ের নিয়ম</a>। কেউ টাকার বিনিময়ে মনিটাইজেশন চালু করে দেওয়ার প্রতিশ্রুতি দিলে সতর্ক থাকুন — Repdoc বা Meta-র কেউ আপনার পাসওয়ার্ড, PIN বা OTP চাইবে না।</p>\n<h2>প্রাইভেসি: চালু করার আগে যা ভাববেন</h2>\n<ul>\n<li>ফলোয়াররা আপনার <strong>পাবলিক</strong> পোস্ট দেখতে পাবেন; ব্যক্তিগত পোস্টের অডিয়েন্স Friends করে রাখলে সেগুলো ফলোয়ারদের কাছে যাবে না। পুরনো পাবলিক পোস্টগুলো একবার যাচাই করে নিন।</li>\n<li>প্রোফাইলের ক্যাটাগরি ও ফলোয়ার সংখ্যা প্রকাশ্যে দেখা যেতে পারে।</li>\n<li>পেজের মতো সব ব্যবস্থাপনা টুল প্রফেশনাল মোডে নাও থাকতে পারে; ব্যবসা বা প্রতিষ্ঠানের জন্য আলাদা পেজই উপযুক্ত হতে পারে — পেজের নাম বদলাতে হলে দেখুন: <a href=\"/blogs/facebook-page-name-poriborton-niyom/\">ফেসবুক পেজের নাম পরিবর্তনের নিয়ম</a>।</li>\n</ul>\n<h2>বন্ধ করার নিয়ম ও যা হারাবেন</h2>\n<ol>\n<li>নিজের প্রোফাইলে গিয়ে <strong>Options</strong> (তিন ডট) খুলুন।</li>\n<li><strong>Turn off pro mode</strong> বেছে নিন।</li>\n<li>সতর্কবার্তা পড়ে <strong>Continue</strong>, তারপর <strong>Turn off</strong> ট্যাপ করুন।</li>\n</ol>\n<p>বন্ধ করলে বন্ধু ও পোস্ট থেকে যাবে, কিন্তু বন্ধু নন এমন ফলোয়ার, ইনসাইট ও প্রফেশনাল ড্যাশবোর্ডের টুল হারাতে পারেন; আয় চালু থাকলে ভবিষ্যৎ পেআউটও প্রভাবিত হতে পারে। পরে একই Options মেনু থেকে আবার চালু করা যায়, তবে হারানো ফলোয়ার ফিরে আসার নিশ্চয়তা Meta দেয় না। ভিডিও কনটেন্টের আরেকটি মাধ্যম হিসেবে দেখতে পারেন: <a href=\"/blogs/youtube-channel-khola-video-upload-niyom/\">ইউটিউব চ্যানেল খোলা ও ভিডিও আপলোডের নিয়ম</a>।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. প্রফেশনাল মোড চালু করতে টাকা লাগে কি?</summary><p>না, প্রফেশনাল মোড চালু করা ফ্রি। এটি আপনার বিদ্যমান প্রোফাইলেরই একটি সেটিং; নতুন অ্যাকাউন্ট বা পেজ খুলতে হয় না।</p></details>\n<details><summary>২. চালু করলে আগের বন্ধু ও পোস্ট থাকবে তো?</summary><p>হ্যাঁ, বন্ধু, পোস্ট ও ছবি আগের মতোই থাকে। শুধু প্রোফাইলে ফলোয়ার, ইনসাইট ও প্রফেশনাল ড্যাশবোর্ডের মতো ক্রিয়েটর টুল যোগ হয়।</p></details>\n<details><summary>৩. প্রফেশনাল মোড চালু করলেই কি আয় শুরু হবে?</summary><p>না। আয়ের ফিচারের জন্য Meta-র আলাদা যোগ্যতা ও নীতিমালা পূরণ করতে হয়, অনেক ফিচার আমন্ত্রণভিত্তিক। প্রফেশনাল ড্যাশবোর্ড থেকে নিজের যোগ্যতার অবস্থা যাচাই করুন।</p></details>\n<details><summary>৪. Turn on pro mode অপশন খুঁজে পাচ্ছি না কেন?</summary><p>অপশনটি Settings-এ নয়, নিজের প্রোফাইলের Options (তিন ডট) মেনুতে থাকে। অ্যাপ আপডেট করুন; প্রোফাইল লক করা থাকলে অপশন নাও দেখাতে পারে। মেনুতে Turn off pro mode দেখালে মোড ইতিমধ্যে চালু আছে।</p></details>\n<details><summary>৫. পরে বন্ধ করা যাবে কি?</summary><p>হ্যাঁ, প্রোফাইলের Options মেনু থেকে Turn off pro mode দিয়ে যেকোনো সময় বন্ধ করা যায়। তবে বন্ধু নন এমন ফলোয়ার ও ইনসাইট হারাতে পারেন, তাই সিদ্ধান্তের আগে সতর্কবার্তা পড়ুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/facebook-monetization-joggota-check-niyom/\">ফেসবুক মনিটাইজেশন যোগ্যতা যাচাইয়ের নিয়ম</a></li><li><a href=\"/blogs/facebook-page-name-poriborton-niyom/\">ফেসবুক পেজের নাম পরিবর্তনের নিয়ম</a></li><li><a href=\"/blogs/youtube-channel-khola-video-upload-niyom/\">ইউটিউব চ্যানেল খোলা ও ভিডিও আপলোডের নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Facebook Help Center — প্রোফাইলে pro mode চালু/বন্ধ করার অফিসিয়াল নির্দেশনা (<a href=\"https://www.facebook.com/help\">facebook.com/help</a>) ও Meta Business Help Center (<a href=\"https://www.facebook.com/business/help\">facebook.com/business/help</a>), লাইভ যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬। অ্যাপের সংস্করণভেদে মেনুর লেখা ও অবস্থান বদলাতে পারে; মনিটাইজেশনের যোগ্যতা ও নীতিমালা Meta যেকোনো সময় বদলাতে পারে — চূড়ান্ত তথ্যের জন্য অফিসিয়াল হেল্প সেন্টার দেখুন।</em></p>\n", "cover_image": "blogs/uploads/91-facebook-professional-mode-cover.webp", "cover_alt": "ফেসবুক প্রফেশনাল মোড গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "ফেসবুক প্রফেশনাল মোড চালু করার নিয়ম | Repdoc", "meta_desc": "মোবাইল ও কম্পিউটারে ফেসবুক প্রফেশনাল মোড চালু-বন্ধের ধাপ, ফলোয়ার ও ইনসাইটের সুবিধা এবং মনিটাইজেশনের শর্ত জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "ফেসবুক প্রফেশনাল মোড, pro mode, ফেসবুক মনিটাইজেশন, ক্রিয়েটর", "related": ["facebook-monetization-joggota-check-niyom", "facebook-page-name-poriborton-niyom", "youtube-channel-khola-video-upload-niyom"]}]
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
