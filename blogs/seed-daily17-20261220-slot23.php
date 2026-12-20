<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 23:00 bus ticket online 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot23') { http_response_code(404); exit('Not found'); }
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
[{"slug": "bus-ticket-online-katar-niyom", "title": "অনলাইনে বাসের টিকিট কাটার নিয়ম: আসন, পেমেন্ট ও রিফান্ড", "excerpt": "Shohoz, bdtickets ও পরিবহনের নিজস্ব সাইটে অনলাইনে বাসের টিকিট কাটার ধাপ, আসন বাছাই, পেমেন্ট, কাউন্টারে ই-টিকিট দেখানো এবং বাতিল/রিফান্ডের নিয়ম।", "content_html": "<p>কাউন্টারে লাইনে না দাঁড়িয়ে এখন <strong>অনলাইনে বাসের টিকিট</strong> কাটা যায় — টিকিট প্ল্যাটফর্মের ওয়েবসাইট/অ্যাপ থেকে, অনেক পরিবহনের নিজস্ব ওয়েবসাইট/অ্যাপ থেকে, আবার কিছু মোবাইল ব্যাংকিং অ্যাপের ভেতর থেকেও। শীতের ছুটি বা ঈদের মতো চাপের সময়ে আগেভাগে কাটলে পছন্দের আসন পাওয়া সহজ হয়। এই গাইডে কোথা থেকে কাটবেন, ধাপে ধাপে নিয়ম, কাউন্টারে কী দেখাতে হবে এবং ফেরত/পরিবর্তনের নিয়ম সাজানো হয়েছে। ভাড়া রুট, পরিবহন ও বাসের ধরন (AC/নন-AC) অনুযায়ী বদলায় — এখানে কোনো নির্দিষ্ট ভাড়া বলা হয়নি; কেনার সময় পর্দায় দেখানো মোট টাকাই যাচাই করে নিন।</p>\n<h2>কোথা থেকে অনলাইনে বাসের টিকিট কাটা যায়</h2>\n<ul>\n<li><strong>টিকিট প্ল্যাটফর্ম:</strong> Shohoz, bdtickets-এর মতো প্ল্যাটফর্মে অনেক পরিবহনের বাস, সময় ও ভাড়া এক জায়গায় তুলনা করে আসন বেছে কেনা যায়।</li>\n<li><strong>পরিবহনের নিজস্ব ওয়েবসাইট/অ্যাপ:</strong> বড় পরিবহনগুলোর অনেকেই নিজেদের সাইট/অ্যাপে সরাসরি টিকিট বিক্রি করে।</li>\n<li><strong>মোবাইল ব্যাংকিং অ্যাপের ভেতরে:</strong> কিছু অ্যাপে অংশীদার প্ল্যাটফর্মের মাধ্যমে বাসের টিকিট কেনার অপশন থাকে।</li>\n</ul>\n<p>যেখান থেকেই কাটুন, ওয়েবসাইটের ঠিকানা/অ্যাপটি আসল কি না যাচাই করুন — সামাজিক যোগাযোগমাধ্যমে ছড়ানো অজানা লিংক বা ব্যক্তিগত নম্বরে টাকা পাঠিয়ে টিকিট কাটবেন না।</p>\n<h2>শুরু করার আগে যা লাগবে</h2>\n<ul>\n<li>যাত্রার <strong>রুট ও তারিখ</strong> — কোথা থেকে কোথায়, কোন দিন; ফেরত আসার তারিখ থাকলে সেটিও।</li>\n<li>সচল <strong>মোবাইল নম্বর</strong> — OTP ও টিকিটের SMS এই নম্বরেই আসবে, তাই যাত্রীর নিজের নম্বর দেওয়াই ভালো।</li>\n<li>যাত্রীর <strong>নাম</strong> (পরিচয়পত্রের বানান অনুযায়ী দিলে ভালো; কিছু পরিবহন মিলিয়ে দেখতে পারে) ও ব্যবহারযোগ্য ই-মেইল।</li>\n<li>পেমেন্টের মাধ্যম — <strong>মোবাইল ব্যাংকিং, ব্যাংক কার্ড বা ইন্টারনেট ব্যাংকিং</strong>; কোনগুলো চালু আছে তা পেমেন্ট পর্দাতেই দেখা যাবে।</li>\n<li>কোন <strong>কাউন্টার থেকে উঠবেন (boarding point)</strong> আর কোথায় নামবেন (dropping point) — আগেই ঠিক করে রাখুন।</li>\n</ul>\n<h2>অনলাইনে টিকিট কাটার ধাপ</h2>\n<ol>\n<li>প্ল্যাটফর্ম/পরিবহনের <strong>অফিসিয়াল ওয়েবসাইট বা অ্যাপে</strong> যান এবং Bus/বাস টিকিট অপশন বেছে নিন।</li>\n<li><strong>From</strong> (যাত্রা শুরুর স্থান), <strong>To</strong> (গন্তব্য) ও <strong>যাত্রার তারিখ</strong> দিয়ে Search করুন; ফেরত টিকিট একসঙ্গে কাটতে চাইলে ফেরতের তারিখও দিন।</li>\n<li>তালিকা থেকে পরিবহন, ছাড়ার সময়, AC/নন-AC ও ভাড়া দেখে পছন্দের বাসে <strong>View Seats</strong> চাপুন।</li>\n<li>আসন-মানচিত্র থেকে <strong>খালি আসন</strong> বেছে নিন, তারপর <strong>boarding point</strong> (ও থাকলে dropping point) নির্বাচন করুন।</li>\n<li>যাত্রীর <strong>নাম, মোবাইল নম্বর ও ই-মেইল</strong> দিন; নম্বরটি আবার মিলিয়ে দেখুন — ভুল নম্বরে টিকিটের SMS যাবে না।</li>\n<li>মোট টাকা (ভাড়া + প্রসেসিং ফি/অন্যান্য চার্জ থাকলে তা-সহ) দেখে <strong>পেমেন্ট</strong> সম্পন্ন করুন। কিছু প্ল্যাটফর্মে আগে আসন ধরে রেখে (book) পরে পেমেন্টের সুযোগও থাকে — নির্ধারিত সময়ে পেমেন্ট না করলে ধরে রাখা আসন ছেড়ে দেওয়া হতে পারে।</li>\n<li>পেমেন্ট সফল হলে <strong>ই-টিকিট/PNR</strong> SMS ও ই-মেইলে আসবে; অ্যাকাউন্টের My Bookings অংশেও পাওয়া যায়। স্ক্রিনশট তুলে রাখুন।</li>\n</ol>\n<h2>যাত্রার দিন কাউন্টারে কী দেখাবেন</h2>\n<ul>\n<li>মোবাইলে পাওয়া <strong>ই-টিকিট/SMS-এর টিকিট নম্বর (PNR)</strong> ও আসন নম্বর কাউন্টারে দেখান; কিছু পরিবহন কাউন্টার থেকে ছাপানো টিকিট/বোর্ডিং পাস দিয়ে দেয়।</li>\n<li>ছাড়ার সময়ের <strong>আগে পৌঁছান</strong> — কত আগে, তা টিকিট/পরিবহনের নির্দেশনায় দেখে নিন; দেরি হলে বাস অপেক্ষা নাও করতে পারে।</li>\n<li>আসন নম্বর, বাসের নম্বর/কোচ নম্বর ও boarding point টিকিটের সঙ্গে মিলিয়ে তারপর উঠুন।</li>\n</ul>\n<h2>ফেরত ও পরিবর্তনের নিয়ম</h2>\n<p>তারিখ/রুট বদলানো বা টিকিট বাতিলের নিয়ম <strong>প্ল্যাটফর্ম ও পরিবহনভেদে আলাদা</strong>। সাধারণভাবে: কিছু প্ল্যাটফর্মে সরাসরি পরিবর্তনের সুযোগ থাকে না — বাতিল করে নতুন করে কাটতে হয়; বাতিল করা যায় অ্যাকাউন্টের My Bookings থেকে বা কাস্টমার সাপোর্টে যোগাযোগ করে। রিফান্ড পাওয়া যাবে কি না এবং কতটা পাওয়া যাবে তা নির্ভর করে পরিবহনের বাতিল-নীতির ওপর; ছাড়ার অনেক আগে বাতিল করলে রিফান্ডের সুযোগ বেশি থাকে। তাই কেনার আগেই ওই টিকিটের <strong>cancellation/refund policy</strong> পড়ে নিন, আর বাতিলের আগে সাপোর্টে নিশ্চিত হয়ে নিন।</p>\n<h2>ভাড়া ও প্রতারণা থেকে সতর্কতা</h2>\n<ul>\n<li>নন-AC বাসের ভাড়া বিআরটিএর নির্ধারিত হারের আওতায় থাকে; AC/স্লিপার শ্রেণির ভাড়া পরিবহনভেদে আলাদা হতে পারে। কাউন্টারে বিআরটিএ অনুমোদিত ভাড়ার তালিকা টানানোর নিয়ম আছে — অস্বাভাবিক বেশি ভাড়া চাইলে টিকিট/রসিদ রেখে বিআরটিএ বা জাতীয় ভোক্তা অধিকার সংরক্ষণ অধিদপ্তরে অভিযোগ করা যায়।</li>\n<li>টিকিটের নামে অপরিচিত কাউকে <strong>ব্যক্তিগত মোবাইল নম্বরে অগ্রিম টাকা</strong> পাঠাবেন না; পেমেন্ট শুধু প্ল্যাটফর্ম/পরিবহনের অফিসিয়াল পেমেন্ট পর্দাতেই করুন।</li>\n<li>কেউ ফোন করে আপনার <strong>PIN/OTP</strong> চাইলে দেবেন না — টিকিট প্ল্যাটফর্ম বা ব্যাংক কখনো PIN/OTP চায় না।</li>\n<li>ট্রেনে যাওয়ার পরিকল্পনা থাকলে দেখুন: <a href=\"/blogs/train-ticket-online-katar-niyom/\">অনলাইনে ট্রেনের টিকিট কাটার নিয়ম</a>। ছুটির পরিকল্পনায় কাজে লাগবে: <a href=\"/blogs/2027-sarkari-chutir-talika/\">২০২৭ সালের সরকারি ছুটির তালিকা</a>। পথে জরুরি প্রয়োজনে: <a href=\"/blogs/jatiyo-joruri-seba-999-333-niyom/\">জাতীয় জরুরি সেবা ৯৯৯ ও ৩৩৩ ব্যবহারের নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. অনলাইনে বাসের টিকিট কোথা থেকে কাটা যায়?</summary><p>Shohoz, bdtickets-এর মতো টিকিট প্ল্যাটফর্ম, অনেক পরিবহনের নিজস্ব ওয়েবসাইট/অ্যাপ এবং কিছু মোবাইল ব্যাংকিং অ্যাপের ভেতর থেকে কাটা যায়। সবসময় অফিসিয়াল ওয়েবসাইট/অ্যাপ ব্যবহার করুন।</p></details>\n<details><summary>২. অনলাইনে টিকিট কাটতে কী কী লাগবে?</summary><p>রুট ও যাত্রার তারিখ, সচল মোবাইল নম্বর (OTP ও টিকিটের SMS-এর জন্য), যাত্রীর নাম ও ই-মেইল, আর মোবাইল ব্যাংকিং/কার্ড/ইন্টারনেট ব্যাংকিং পেমেন্টের মাধ্যম।</p></details>\n<details><summary>৩. পেমেন্টের পর টিকিট কীভাবে পাব?</summary><p>পেমেন্ট সফল হলে ই-টিকিট/PNR SMS ও ই-মেইলে আসবে এবং অ্যাকাউন্টের My Bookings অংশে থাকবে। যাত্রার দিন কাউন্টারে সেই টিকিট নম্বর দেখালেই হবে; কিছু পরিবহন ছাপানো টিকিট দিয়ে দেয়।</p></details>\n<details><summary>৪. টিকিট বাতিল করলে টাকা ফেরত পাব কি?</summary><p>তা প্ল্যাটফর্ম ও পরিবহনের বাতিল-নীতির ওপর নির্ভর করে — কিছু টিকিট রিফান্ডযোগ্য, কিছু নয়। কেনার আগে cancellation/refund policy পড়ুন এবং ছাড়ার যত আগে সম্ভব বাতিল করুন।</p></details>\n<details><summary>৫. তারিখ বদলাতে চাইলে কী করব?</summary><p>অনেক প্ল্যাটফর্মে সরাসরি তারিখ বদলানো যায় না; সেক্ষেত্রে আগের টিকিট বাতিল করে নতুন তারিখে আবার কাটতে হয়। বাতিলের আগে কাস্টমার সাপোর্টে রিফান্ডের শর্ত নিশ্চিত হয়ে নিন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/train-ticket-online-katar-niyom/\">অনলাইনে ট্রেনের টিকিট কাটার নিয়ম</a></li><li><a href=\"/blogs/2027-sarkari-chutir-talika/\">২০২৭ সালের সরকারি ছুটির তালিকা</a></li><li><a href=\"/blogs/jatiyo-joruri-seba-999-333-niyom/\">জাতীয় জরুরি সেবা ৯৯৯ ও ৩৩৩ ব্যবহারের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: bdtickets-এর অফিসিয়াল নির্দেশিকা — <a href=\"https://cms-blog.bdtickets.com/how-to-book-a-bus-ticket-online-in-bangladesh-with-bdtickets/\">How to Book a Bus Ticket Online in Bangladesh With bdtickets</a> (হালনাগাদ ৭ মে ২০২৬) এবং <a href=\"https://brta.gov.bd/\">বাংলাদেশ সড়ক পরিবহন কর্তৃপক্ষ (বিআরটিএ)</a>; যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬। ভাড়া, চার্জ ও বাতিল/রিফান্ডের শর্ত রুট, প্ল্যাটফর্ম ও পরিবহনভেদে ভিন্ন হতে পারে — কেনার সময় পর্দায় দেখানো তথ্যই চূড়ান্ত।</em></p>", "cover_image": "blogs/uploads/99-bus-ticket-online-cover.webp", "cover_alt": "অনলাইনে বাসের টিকিট কাটার গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "অনলাইনে বাসের টিকিট কাটার নিয়ম ও রিফান্ড | Repdoc", "meta_desc": "অনলাইনে বাসের টিকিট কাটার ধাপে ধাপে নিয়ম: কোথা থেকে কাটবেন, আসন ও boarding point বাছাই, পেমেন্ট, ই-টিকিট এবং বাতিল/রিফান্ডের শর্ত জানুন।", "official_topic": "brta", "related_tool_label": "", "related_tool_url": "", "tags": "বাসের টিকিট, অনলাইন টিকিট, Shohoz, bdtickets, বিআরটিএ", "related": ["train-ticket-online-katar-niyom", "2027-sarkari-chutir-talika", "jatiyo-joruri-seba-999-333-niyom"]}]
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
