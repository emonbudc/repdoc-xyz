<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 15:00 lomba screenshot 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot15') { http_response_code(404); exit('Not found'); }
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
[{"slug": "mobile-lomba-screenshot-tolar-niyom", "title": "মোবাইলে লম্বা (স্ক্রলিং) স্ক্রিনশট তোলার নিয়ম: Android ও Samsung", "excerpt": "Android ফোনে Capture more ও Samsung Galaxy-তে Scroll Capture দিয়ে লম্বা চ্যাট/ওয়েবপেজের স্ক্রিনশট এক ছবিতে তোলার ধাপ, অপশন না পেলে বিকল্প ও সতর্কতা।", "content_html": "<p>লম্বা চ্যাট, ওয়েবপেজ বা রসিদের পুরোটা এক ছবিতে পাঠাতে হলে <strong>লম্বা (স্ক্রলিং) স্ক্রিনশট</strong> সবচেয়ে সুবিধাজনক — একের পর এক আলাদা স্ক্রিনশট পাঠাতে হয় না। বেশিরভাগ আধুনিক Android ফোনেই এই অপশন থাকে, তবে নাম ও ধাপ ব্র্যান্ডভেদে বদলায়। এই গাইডে Google-এর অফিসিয়াল নির্দেশনা অনুযায়ী সাধারণ Android পদ্ধতি, Samsung Galaxy-র Scroll Capture এবং অপশন না পেলে বিকল্প উপায় সাজানো হয়েছে।</p>\n<h2>Android 12 বা তার পরের ফোনে সাধারণ নিয়ম (Capture more)</h2>\n<p>Google-এর Android হেল্প অনুযায়ী এই ধাপগুলো <strong>Android 12 ও তার পরের সংস্করণে, স্ক্রল করা যায় এমন বেশিরভাগ স্ক্রিনে</strong> কাজ করে:</p>\n<ol>\n<li>যে পেজ/চ্যাটের স্ক্রিনশট নেবেন, সেটি খুলে <strong>শুরুর জায়গায়</strong> স্ক্রল করে রাখুন।</li>\n<li><strong>Power + Volume Down</strong> বাটন একসঙ্গে চাপুন — সাধারণ স্ক্রিনশট উঠবে।</li>\n<li>নিচে আসা প্রিভিউতে <strong>Capture more</strong> অপশনে ট্যাপ করুন।</li>\n<li><strong>Crop গাইডলাইন</strong> টেনে যতটুকু অংশ রাখতে চান ঠিক করুন — পেজটি নিচের দিকে বাড়তে থাকবে।</li>\n<li>শেষ হলে <strong>Save</strong> করুন। ছবিটি Gallery/Photos-এর <strong>Screenshots</strong> ফোল্ডারে পাবেন।</li>\n</ol>\n<p>কোনো কোনো ফোনে Power বাটন চেপে ধরে <strong>Screenshot</strong> অপশন থেকেও শুরু করা যায়। অপশনের নাম ব্র্যান্ড ও সফটওয়্যার সংস্করণভেদে আলাদা হতে পারে।</p>\n<h2>Samsung Galaxy ফোনে Scroll Capture</h2>\n<p>Samsung-এর অফিসিয়াল নির্দেশনা অনুযায়ী Galaxy ফোনে ফিচারটির নাম <strong>Scroll Capture</strong>:</p>\n<ol>\n<li>আগে টুলবার চালু আছে কি না দেখুন: <strong>Settings → Advanced features → Screenshots and screen recorder → Show toolbar after capturing</strong> চালু করুন (কিছু মডেলে মেনুটির নাম শুধু Screen capture হতে পারে)।</li>\n<li>স্ক্রল করা যায় এমন পেজ খুলে <strong>Power + Volume Down</strong> একসঙ্গে চেপে স্ক্রিনশট নিন।</li>\n<li>টুলবার এলে <strong>Scroll Capture আইকনে</strong> ট্যাপ করুন — স্ক্রিন নিজে নিজে নিচে স্ক্রল করে আরও অংশ যোগ করবে।</li>\n<li>আরও লম্বা করতে আইকনটি আবার ট্যাপ করুন, অথবা <strong>চেপে ধরে রাখুন</strong>।</li>\n<li>শেষ হলে টুলবারের <strong>বাইরে যেকোনো জায়গায় ট্যাপ</strong> করুন — ছবিটি Gallery-তে সেভ হয়ে যাবে।</li>\n</ol>\n<p>Samsung জানিয়েছে, সেভ হওয়ার আগে ছবিটি স্বয়ংক্রিয়ভাবে রিসাইজ হতে পারে এবং একবারে কতটুকু স্ক্রল হবে তা পেজের কনটেন্টের ওপর নির্ভর করে।</p>\n<h2>অপশন না পেলে যা করবেন</h2>\n<ul>\n<li><strong>পেজটি স্ক্রল হয় কি না নিশ্চিত হোন:</strong> হোম স্ক্রিন বা স্থির পেজে লম্বা স্ক্রিনশটের অপশন আসে না।</li>\n<li><strong>অ্যাপভেদে সীমাবদ্ধতা:</strong> কিছু অ্যাপ স্ক্রিনশট বা স্ক্রলিং ক্যাপচার বন্ধ রাখতে পারে; সেক্ষেত্রে ওই অ্যাপে অপশন দেখা যাবে না।</li>\n<li><strong>Settings-এ খুঁজুন:</strong> ফোনের Settings-এ গিয়ে “screenshot” লিখে সার্চ করলে সংশ্লিষ্ট অপশন (টুলবার/জেসচার) পাওয়া যায় — জায়গাটি ব্র্যান্ডভেদে আলাদা।</li>\n<li><strong>বিকল্প:</strong> অপশন একেবারেই না থাকলে পরপর কয়েকটি সাধারণ স্ক্রিনশট নিয়ে পাঠান, অথবা পেজটি PDF হিসেবে সেভ/শেয়ার করুন — মোবাইলে PDF বানানোর নিয়ম দেখুন: <a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a>। ভিডিও আকারে দেখাতে চাইলে: <a href=\"/blogs/mobile-screen-recording-korar-niyom/\">মোবাইলে স্ক্রিন রেকর্ডিং করার নিয়ম</a>।</li>\n</ul>\n<h2>সম্পাদনা ও শেয়ার করার আগে সতর্কতা</h2>\n<ul>\n<li>লম্বা স্ক্রিনশটে প্রায়ই <strong>মোবাইল নম্বর, ঠিকানা, ব্যালান্স, OTP বা ব্যক্তিগত চ্যাট</strong> ঢুকে যায় — পাঠানোর আগে ছবিটি বড় করে দেখে অপ্রয়োজনীয় অংশ <strong>ক্রপ বা ঢেকে (মার্কআপ)</strong> দিন।</li>\n<li>ছবি থেকে লেখা কপি করার দরকার হলে দেখুন: <a href=\"/blogs/chobi-theke-lekha-copy-ocr-niyom/\">ছবি থেকে লেখা কপি করার নিয়ম</a>।</li>\n<li>অপরিচিত কাউকে স্ক্রিনশট পাঠানোর আগে যাচাই করুন — প্রতারকেরা ভুয়া পেমেন্ট স্ক্রিনশট বানিয়ে ঠকাতে পারে, আবার আপনার পাঠানো ছবির তথ্য দিয়েও প্রতারণা হতে পারে। কেউ <strong>PIN/OTP</strong> চাইলে কখনো দেবেন না।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. লম্বা স্ক্রিনশট তোলার অপশন কোথায় পাব?</summary><p>সাধারণ স্ক্রিনশট (Power + Volume Down) তোলার পর নিচে আসা প্রিভিউ/টুলবারেই অপশনটি থাকে — Android-এ Capture more, Samsung Galaxy-তে Scroll Capture আইকন। পেজটি স্ক্রল করা গেলেই কেবল অপশনটি দেখা যায়।</p></details>\n<details><summary>২. কোন Android সংস্করণ থেকে এই সুবিধা আছে?</summary><p>Google-এর নির্দেশনা অনুযায়ী Capture more ধাপগুলো Android 12 ও তার পরের সংস্করণে স্ক্রলযোগ্য বেশিরভাগ স্ক্রিনে কাজ করে। কিছু ব্র্যান্ড নিজস্ব ফিচার হিসেবে আগের সংস্করণেও এটি দিয়েছে।</p></details>\n<details><summary>৩. Samsung ফোনে টুলবার না এলে কী করব?</summary><p>Settings → Advanced features → Screenshots and screen recorder-এ গিয়ে Show toolbar after capturing চালু করুন। কিছু মডেলে মেনুটির নাম Screen capture হতে পারে।</p></details>\n<details><summary>৪. লম্বা স্ক্রিনশট কোথায় সেভ হয়?</summary><p>Gallery/Photos অ্যাপের Screenshots ফোল্ডারে। Samsung-এর ক্ষেত্রে সেভের আগে ছবিটি স্বয়ংক্রিয়ভাবে রিসাইজ হতে পারে।</p></details>\n<details><summary>৫. কোনো অ্যাপে অপশন না এলে উপায় কী?</summary><p>কিছু অ্যাপ স্ক্রিনশট/স্ক্রলিং ক্যাপচার বন্ধ রাখে। সেক্ষেত্রে পরপর সাধারণ স্ক্রিনশট নিন, পেজটি PDF হিসেবে শেয়ার করুন, অথবা স্ক্রিন রেকর্ডিং করে পাঠান।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/mobile-screen-recording-korar-niyom/\">মোবাইলে স্ক্রিন রেকর্ডিং করার নিয়ম</a></li><li><a href=\"/blogs/chobi-theke-lekha-copy-ocr-niyom/\">ছবি থেকে লেখা কপি করার নিয়ম</a></li><li><a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Google Android হেল্প — <a href=\"https://support.google.com/android/answer/9075928\">Take a screenshot or record your screen on your Android device</a> এবং Samsung অফিসিয়াল সাপোর্ট — <a href=\"https://www.samsung.com/ph/support/mobile-devices/how-to-use-scroll-capture-on-a-galaxy-smartphone/\">How to use Scroll Capture on a Galaxy smartphone</a>; যাচাই করা হয়েছে ২২ ডিসেম্বর ২০২৬। মেনুর নাম ও ধাপ ব্র্যান্ড, মডেল ও সফটওয়্যার সংস্করণভেদে বদলাতে পারে।</em></p>\n", "cover_image": "blogs/uploads/125-lomba-screenshot-cover.webp", "cover_alt": "লম্বা স্ক্রিনশট তোলার গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "মোবাইলে লম্বা স্ক্রিনশট তোলার নিয়ম | Repdoc", "meta_desc": "Android-এ Capture more ও Samsung-এ Scroll Capture দিয়ে লম্বা (স্ক্রলিং) স্ক্রিনশট তোলার ধাপে ধাপে নিয়ম, অপশন না পেলে বিকল্প উপায় জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "লম্বা স্ক্রিনশট, স্ক্রলিং স্ক্রিনশট, Android, Samsung Scroll Capture", "related": ["mobile-screen-recording-korar-niyom", "chobi-theke-lekha-copy-ocr-niyom", "mobile-scan-pdf-banano-niyom"]}]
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
