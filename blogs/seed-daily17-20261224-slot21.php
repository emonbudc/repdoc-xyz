<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 21:00 google translate camera 2026-12-24. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1224-slot21') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['sarkari-seba']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category sarkari-seba id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "google-translate-camera-bangla-niyom", "title": "Google Translate ক্যামেরা দিয়ে বাংলা অনুবাদ করার নিয়ম", "excerpt": "সাইনবোর্ড বা ইংরেজি কাগজের লেখা ক্যামেরা ধরে বাংলায় অনুবাদ করুন, অফলাইন ভাষা ডাউনলোডসহ। ধাপ, কপি করা ও ভালো ফলের নিয়ম জানুন।", "content_html": "<p>ইংরেজি সাইনবোর্ড, নোটিশ, ওষুধের লেবেল বা কাগজের লেখা বুঝতে না পারলে পুরো লেখা টাইপ করার দরকার নেই — <strong>Google Translate অ্যাপের ক্যামেরা</strong> দিয়ে ছবি ধরলেই লেখা বাংলায় অনুবাদ করে দেখা যায়। Google-এর অফিসিয়াল হেল্প অনুযায়ী সাইনবোর্ড এমনকি হাতে লেখা নোটের লেখাও ক্যামেরা দিয়ে অনুবাদ করা যায়, আর ভাষা আগে ডাউনলোড করে রাখলে <strong>ইন্টারনেট ছাড়াও</strong> ক্যামেরা অনুবাদ চলে। এই গাইডে ধাপগুলো, অফলাইন সেটিং ও ভালো ফল পাওয়ার নিয়ম সাজানো হয়েছে।</p>\n<h2>ক্যামেরা দিয়ে অনুবাদ করার ধাপ</h2>\n<ol>\n<li>Android ফোন বা ট্যাবলেটে <strong>Google Translate</strong> অ্যাপ খুলুন। অ্যাপ না থাকলে Play Store থেকে Google-এর অফিসিয়াল Translate অ্যাপটি নিন; একই নামের অন্য অ্যাপে ব্যক্তিগত কাগজের ছবি দেবেন না।</li>\n<li>ভাষা বেছে নিন: <strong>From</strong>-এ মূল লেখার ভাষা (যেমন English) অথবা <strong>Detect language</strong>, আর <strong>To</strong>-তে <strong>বাংলা (Bengali)</strong>।</li>\n<li>অ্যাপের হোম স্ক্রিনে <strong>Camera</strong> আইকনে চাপ দিন এবং লেখার দিকে ক্যামেরা ধরুন। অনুবাদ স্ক্রিনে দেখা যাবে।</li>\n<li>অনুবাদ স্থির করে পড়তে চাইলে <strong>Shutter</strong> বোতামে চাপ দিন — ক্যামেরা ভিউয়ের অনুবাদ ফ্রিজ হয়ে থাকবে।</li>\n<li>পুরো পৃষ্ঠা না পড়ে নির্দিষ্ট অংশ বেছে নেওয়া যায়; লেখা লম্বা হলে নিচের কার্ডটি উপরে টেনে পুরোটা দেখুন।</li>\n</ol>\n<h2>অনুবাদ কপি করা ও শোনা</h2>\n<ul>\n<li>ছবির লেখা অনুবাদ হওয়ার পর নির্দিষ্ট অংশ নির্বাচন করে <strong>লেখা কপি করা, শুনে নেওয়া (read aloud)</strong> বা আরও তথ্যের জন্য <strong>Translate Home</strong>-এ পাঠানো যায় — নিচের অপশনগুলো থেকে বেছে নিন।</li>\n<li>ফোনে আগে থেকে থাকা ছবির লেখাও Translate অ্যাপে অনুবাদ করা যায়; তবে সব ডিভাইসে ক্যামেরার সব সুবিধা নাও থাকতে পারে — Google জানিয়েছে, কিছু ডিভাইসে ক্যামেরা দিয়ে লেখা অনুবাদের সুবিধা পাওয়া যায়। অপশন না পেলে অ্যাপ আপডেট করে আবার দেখুন।</li>\n<li>ছবি থেকে শুধু লেখা তুলে (OCR) অন্য কাজে ব্যবহার করতে চাইলে দেখুন: <a href=\"/blogs/chobi-theke-lekha-copy-ocr-niyom/\">ছবি থেকে লেখা কপি (OCR) করার নিয়ম</a>।</li>\n</ul>\n<h2>ইন্টারনেট ছাড়া (অফলাইন) ক্যামেরা অনুবাদ</h2>\n<ol>\n<li>Translate অ্যাপ খুলে <strong>Camera</strong>-তে চাপ দিন।</li>\n<li><strong>Language picker</strong>-এ চাপ দিয়ে যেসব ভাষায় অনুবাদ চান সেগুলো <strong>Download</strong> করুন — ইংরেজি থেকে বাংলার জন্য দুটি ভাষাই ডাউনলোড করে রাখা ভালো।</li>\n<li>ডাউনলোড শেষ হলে ইন্টারনেট সংযোগ না থাকলেও ডাউনলোড করা ভাষাগুলোর ক্যামেরা অনুবাদ কাজ করবে।</li>\n<li>ভ্রমণ বা গ্রামে যাওয়ার আগে Wi-Fi থাকতে ডাউনলোড সেরে রাখুন, যাতে মোবাইল ডেটা খরচ না হয়।</li>\n</ol>\n<h2>ভালো ফল পাওয়ার নিয়ম</h2>\n<ul>\n<li>অনুবাদের মান লেখার স্পষ্টতার ওপর নির্ভর করে — <strong>ছোট, অস্পষ্ট বা সাজানো (stylised) হরফের</strong> অনুবাদ সঠিক নাও হতে পারে, Google নিজেই এই সতর্কতা দিয়েছে।</li>\n<li>শুরুতে <strong>From</strong> ও <strong>To</strong> ভাষা ঠিক আছে কি না মিলিয়ে নিন; ভুল ভাষা বাছলে অনুবাদ আসবে না বা ভুল আসবে।</li>\n<li>সম্ভব হলে <strong>শক্তিশালী নেটওয়ার্ক সংযোগ</strong> ব্যবহার করুন; কম আলোতে <strong>Camera Flash</strong> চালু করুন।</li>\n<li>পরিষ্কার ও প্রচলিত হরফে লেখা থাকলে ফল সবচেয়ে ভালো হয়। ঝাপসা ছবি, বাঁকা কোণ বা হাতে লেখা অস্পষ্ট হলে লেখা বাদ পড়তে বা বদলে যেতে পারে — কাছ থেকে, সোজা করে, পুরো লেখা ফ্রেমে রেখে আবার চেষ্টা করুন।</li>\n</ul>\n<h2>সতর্কতা: অনুবাদে ভুল থাকতে পারে</h2>\n<ul>\n<li>ওষুধের মাত্রা, আইনি কাগজ, টাকা-পয়সা বা তারিখের মতো গুরুত্বপূর্ণ তথ্য শুধু ক্যামেরা অনুবাদের ওপর ভরসা করে সিদ্ধান্ত নেবেন না — মূল লেখা ও সংখ্যাগুলো আলাদা করে মিলিয়ে নিন, দরকারে জানা কারও সাহায্য নিন।</li>\n<li>বাংলা লেখা নিজে টাইপ করতে হলে দেখুন: <a href=\"/blogs/gboard-bangla-keyboard-setting-niyom/\">Gboard বাংলা কীবোর্ড সেটিং করার নিয়ম</a>; লম্বা বাংলা লেখা বা দরখাস্ত সাজাতে: <a href=\"/blogs/chatgpt-diye-bangla-lekha-dorkhast-tutorial/\">ChatGPT দিয়ে বাংলা লেখা ও দরখাস্ত বানানোর নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. Google Translate ক্যামেরা দিয়ে বাংলা অনুবাদ কীভাবে করব?</summary><p>Translate অ্যাপে From-এ মূল ভাষা বা Detect language এবং To-তে বাংলা বেছে Camera-তে চাপ দিন, লেখার দিকে ক্যামেরা ধরুন। অনুবাদ স্থির করে পড়তে Shutter বোতামে চাপ দিন।</p></details>\n<details><summary>২. ইন্টারনেট ছাড়া ক্যামেরা অনুবাদ চলবে কি?</summary><p>হ্যাঁ, ভাষা আগে ডাউনলোড করা থাকলে। Camera থেকে language picker-এ গিয়ে প্রয়োজনীয় ভাষা ডাউনলোড করুন; ডাউনলোড শেষ হলে অফলাইনেও ওই ভাষার ক্যামেরা অনুবাদ কাজ করবে।</p></details>\n<details><summary>৩. অনুবাদ কপি করা যাবে কি?</summary><p>হ্যাঁ। অনুবাদ হওয়ার পর নির্দিষ্ট অংশ নির্বাচন করে লেখা কপি করা, শুনে নেওয়া বা Translate Home-এ পাঠানো যায়।</p></details>\n<details><summary>৪. হাতে লেখা বা ঝাপসা লেখা অনুবাদ হবে কি?</summary><p>হাতে লেখা নোটের লেখাও অনুবাদ করা যায়, তবে মান লেখার স্পষ্টতার ওপর নির্ভর করে। ছোট, অস্পষ্ট বা সাজানো হরফের অনুবাদ সঠিক নাও হতে পারে — পরিষ্কার আলোতে সোজা করে আবার চেষ্টা করুন।</p></details>\n<details><summary>৫. ক্যামেরা অপশন না পেলে কী করব?</summary><p>সব ডিভাইসে ক্যামেরা অনুবাদের সব সুবিধা নাও থাকতে পারে। অ্যাপ আপডেট করুন, ভাষা ঠিক বেছেছেন কি না দেখুন এবং ক্যামেরার অনুমতি (permission) দেওয়া আছে কি না যাচাই করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/chobi-theke-lekha-copy-ocr-niyom/\">ছবি থেকে লেখা কপি (OCR) করার নিয়ম</a></li><li><a href=\"/blogs/gboard-bangla-keyboard-setting-niyom/\">Gboard বাংলা কীবোর্ড সেটিং করার নিয়ম</a></li><li><a href=\"/blogs/chatgpt-diye-bangla-lekha-dorkhast-tutorial/\">ChatGPT দিয়ে বাংলা লেখা ও দরখাস্ত বানানোর নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Google Translate Help — “Translate images” (support.google.com/translate); ২৪ ডিসেম্বর ২০২৬ যাচাই করা। অ্যাপের সংস্করণ ও ডিভাইসভেদে অপশনের জায়গা বদলাতে পারে।</em></p>\n", "cover_image": "blogs/uploads/165-google-translate-camera-cover.webp", "cover_alt": "Google Translate ক্যামেরা দিয়ে বাংলা অনুবাদ গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Google Translate ক্যামেরা দিয়ে বাংলা অনুবাদ | Repdoc", "meta_desc": "Google Translate ক্যামেরা দিয়ে ইংরেজি লেখা বাংলায় অনুবাদ করার ধাপ, অফলাইন ভাষা ডাউনলোড, অনুবাদ কপি করা ও ভালো ফল পাওয়ার নিয়ম।", "official_topic": "google-translate", "related_tool_label": "", "related_tool_url": "", "tags": "Google Translate ক্যামেরা, ক্যামেরা অনুবাদ, বাংলা অনুবাদ, অফলাইন অনুবাদ, ছবি থেকে অনুবাদ", "related": ["chobi-theke-lekha-copy-ocr-niyom", "gboard-bangla-keyboard-setting-niyom", "chatgpt-diye-bangla-lekha-dorkhast-tutorial"]}]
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
$urls[] = repdoc_canonical('blogs/category/sarkari-seba/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
