<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 22:00 train ticket guide 2026-12-16. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1216-slot22') { http_response_code(404); exit('Not found'); }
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
[{"slug": "train-ticket-online-katar-niyom", "title": "ট্রেনের টিকিট অনলাইনে কাটার নিয়ম — Rail Sheba অ্যাপ ও ওয়েবসাইট", "excerpt": "eticket.railway.gov.bd ও Rail Sheba অ্যাপে এনআইডি দিয়ে অ্যাকাউন্ট খোলা, ১০ দিন আগে টিকিট কাটা, পেমেন্ট ও রিফান্ডের নিয়ম ধাপে ধাপে।", "content_html": "<p>শীতের ছুটিতে বাড়ি যাওয়া হোক বা জরুরি কাজে ঢাকা — ট্রেনের টিকিটের জন্য এখন আর স্টেশনের কাউন্টারে লাইনে দাঁড়াতে হয় না। বাংলাদেশ রেলওয়ের অফিসিয়াল ই-টিকিটিং ওয়েবসাইট <strong>eticket.railway.gov.bd</strong> এবং <strong>Rail Sheba</strong> অ্যাপ থেকে ঘরে বসেই আন্তঃনগর ট্রেনের টিকিট কাটা যায়। এই গাইডে অ্যাকাউন্ট খোলা থেকে টিকিট কাটা, পেমেন্ট, রিফান্ড আর সাধারণ সমস্যার সমাধান — সব ধাপে ধাপে সাজানো হলো।</p>\n<h2>এক নজরে মূল নিয়ম</h2>\n<ul>\n<li><strong>কত দিন আগে:</strong> অফিসিয়াল নির্দেশনা অনুযায়ী অনলাইনে যাত্রার <strong>১০ দিন আগে</strong> থেকে টিকিট কেনা যায়।</li>\n<li><strong>অ্যাকাউন্ট:</strong> প্রথমবার মোবাইল নম্বর ও জাতীয় পরিচয়পত্র (এনআইডি) যাচাই করে নিবন্ধন করতে হয় — \"টিকিট যার, ভ্রমণ তার\" নীতির কারণে যাত্রীর নিজের তথ্যেই টিকিট কাটতে হয়।</li>\n<li><strong>পেমেন্ট:</strong> বিকাশ, নগদ, রকেট, উপায়, ট্যাপ (মোবাইল ফাইন্যান্সিয়াল সার্ভিস) অথবা মাস্টারকার্ড, ভিসা, ডিবিবিএল নেক্সাস কার্ড।</li>\n<li><strong>টিকিটের কপি:</strong> ইমেইলে আসে; না এলে স্প্যাম/জাংক ফোল্ডার দেখুন, অথবা লগইন করে Purchase History থেকে ডাউনলোড করুন — কাউন্টার থেকে প্রিন্ট করানোর দরকার নেই।</li>\n</ul>\n<h2>ধাপ ১: অ্যাকাউন্ট খুলুন (এনআইডি যাচাই)</h2>\n<p>eticket.railway.gov.bd-তে গিয়ে Register-এ ক্লিক করুন, অথবা Google Play থেকে বাংলাদেশ রেলওয়ের প্রকাশ করা <strong>Rail Sheba</strong> অ্যাপ নামান। রেলওয়ের সতর্কতা অনুযায়ী, টিকিট বিক্রির দাবি করা ভুয়া অ্যাপ থেকে কিনলে কর্তৃপক্ষ কোনো দায় নেবে না — তাই অ্যাপের প্রকাশক বাংলাদেশ রেলওয়ে কিনা যাচাই করুন এবং ওয়েবসাইটের ঠিকানা .gov.bd দিয়ে শেষ হচ্ছে কিনা মিলিয়ে নিন।</p>\n<ul>\n<li>সচল মোবাইল নম্বর দিন, ওটিপি দিয়ে যাচাই করুন।</li>\n<li>এনআইডি নম্বর ও জন্মতারিখ কার্ডে যেভাবে আছে ঠিক সেভাবে দিন — তথ্য এনআইডি সার্ভার থেকে যাচাই হয়, এক অঙ্ক ভুল হলেই নিবন্ধন আটকে যাবে।</li>\n<li>নাম, ইমেইল ও শক্ত পাসওয়ার্ড দিয়ে নিবন্ধন শেষ করুন। ইমেইল ঠিক থাকলে টিকিটের পিডিএফ কপি সরাসরি ইমেইলেই পাবেন।</li>\n<li>এনআইডির তথ্যে ভুল থাকলে আগে সংশোধন করে নিন, নইলে যাচাই মিলবে না।</li>\n</ul>\n<h2>ধাপ ২: ট্রেন খুঁজে আসন বেছে নিন</h2>\n<p>লগইনের পর কোথা থেকে (From), কোথায় (To), যাত্রার তারিখ ও শ্রেণি দিয়ে সার্চ করুন। ওই রুটের ট্রেন, ছাড়ার সময় ও খালি আসন দেখাবে। আসনের ধরন বুঝে নিন:</p>\n<ul>\n<li><strong>স্নিগ্ধা:</strong> এসি চেয়ার; <strong>এসি-এস:</strong> দিনের এসি আসন, <strong>এসি-বি:</strong> রাতের এসি বার্থ।</li>\n<li><strong>শোভন চেয়ার:</strong> নন-এসি চেয়ার; <strong>শোভন:</strong> নন-এসি বেঞ্চ আসন; <strong>সুলভ:</strong> কাঠের বেঞ্চ আসন।</li>\n<li><strong>প্রথম শ্রেণি:</strong> এফ-চেয়ার, এফ-সিট ও এফ-বার্থ (নন-এসি কেবিন)।</li>\n</ul>\n<p>পছন্দের ট্রেন ও আসন বেছে যাত্রীর তথ্য দিন। এক লেনদেনে সাধারণত সর্বোচ্চ ৪টি আসন নেওয়া যায় বলে প্রকাশিত নির্দেশনায় উল্লেখ আছে; সহযাত্রীদের নাম ঠিকঠাক দিন, কারণ ভ্রমণের সময় প্রত্যেক যাত্রীর সঙ্গে ছবিসহ পরিচয়পত্র রাখতে হয়। অতিরিক্ত কোচ থেকে টিকিট কিনলে শোভন শ্রেণিতে ২০% ও স্নিগ্ধা/উপরের শ্রেণিতে ৩০% অতিরিক্ত চার্জ প্রযোজ্য হয় বলে অফিসিয়াল নির্দেশনায় বলা আছে।</p>\n<h2>ধাপ ৩: পেমেন্ট করুন</h2>\n<p>আসন বেছে নেওয়ার পর নির্দিষ্ট সময়ের মধ্যে পেমেন্ট শেষ করতে হয়, নইলে আসন ছেড়ে দেওয়া হয়। বিকাশ, নগদ, রকেট, উপায়, ট্যাপ অথবা ডেবিট/ক্রেডিট কার্ডে পেমেন্ট করা যায়। পেমেন্টের আগে ট্রেন, তারিখ, শ্রেণি ও যাত্রীর নাম আবার মিলিয়ে নিন — ভুল তারিখের টিকিট ফেরত দিলে কর্তন প্রযোজ্য হয়।</p>\n<p><strong>টাকা কেটেছে কিন্তু টিকিট আসেনি?</strong> সঙ্গে সঙ্গে আবার পেমেন্ট করবেন না। আগে লগইন করে Purchase History দেখুন এবং ইমেইলের স্প্যাম ফোল্ডার চেক করুন। অফিসিয়াল নির্দেশনা অনুযায়ী, পেমেন্ট বা লেনদেন ব্যর্থ হলে কাটা টাকা ব্যাংক বা মোবাইল ব্যাংকিং প্রতিষ্ঠান <strong>৮ কর্মদিবসের মধ্যে</strong> ফেরত দেয়।</p>\n<h2>টিকিট ফেরত ও রিফান্ডের নিয়ম</h2>\n<p>অনলাইনে কেনা টিকিট অনলাইনেই ফেরত দেওয়া যায়: লগইন করে Purchase History থেকে টিকিটটি বেছে Refund চাপুন, মোবাইলে আসা ওটিপি দিয়ে নিশ্চিত করুন। ফেরতের টাকা যে মাধ্যমে পেমেন্ট করেছিলেন সেখানেই ফিরে যায়। কত টাকা কাটবে তা নির্ভর করে যাত্রার কত আগে ফেরত দিচ্ছেন তার ওপর — প্রকাশিত নিয়ম অনুযায়ী সাধারণত:</p>\n<ul>\n<li>যাত্রার ৪৮ ঘণ্টার বেশি আগে: ৪০ টাকা বা ভাড়ার ১০%, যেটি বেশি।</li>\n<li>৪৮ থেকে ২৪ ঘণ্টা আগে: ৪০ টাকা বা ভাড়ার ২৫%, যেটি বেশি।</li>\n<li>২৪ থেকে ১২ ঘণ্টা আগে: ৪০ টাকা বা ভাড়ার ৫০%, যেটি বেশি।</li>\n<li>১২ থেকে ৬ ঘণ্টা আগে: ৪০ টাকা বা ভাড়ার ৭৫%, যেটি বেশি।</li>\n<li>৬ ঘণ্টার কম সময় বাকি থাকলে সাধারণত কোনো টাকা ফেরত পাওয়া যায় না।</li>\n</ul>\n<p>কর্তনের হার বদলাতে পারে — <strong>রিফান্ড নিশ্চিত করার আগে স্ক্রিনে দেখানো কর্তন ও ফেরতের অঙ্কটাই চূড়ান্ত ধরে সিদ্ধান্ত নিন।</strong> উৎসবের অগ্রিম টিকিটের ক্ষেত্রে আলাদা নির্দেশনা প্রযোজ্য হতে পারে, তাই ঈদের সময়ের টিকিট কেনার আগে রেলওয়ের নোটিশ দেখে নিন।</p>\n<h2>সাধারণ সমস্যা ও সতর্কতা</h2>\n<ul>\n<li><strong>আসন দেখাচ্ছে না:</strong> ছুটির মৌসুমে টিকিট ছাড়ার সঙ্গে সঙ্গেই শেষ হয়ে যায়। ১০ দিন আগের তারিখ হিসাব করে টিকিট ছাড়ার সময়েই চেষ্টা করুন, বিকল্প ট্রেন/শ্রেণিও দেখুন।</li>\n<li><strong>ওটিপি আসছে না:</strong> নম্বর ঠিক আছে কিনা ও ফোনে নেটওয়ার্ক আছে কিনা দেখুন; বারবার চেষ্টা না করে কিছুক্ষণ অপেক্ষা করুন।</li>\n<li><strong>ভুয়া ওয়েবসাইট/অ্যাপ:</strong> শুধু eticket.railway.gov.bd ও অফিসিয়াল Rail Sheba অ্যাপ ব্যবহার করুন। কারও কাছে অ্যাকাউন্টের পাসওয়ার্ড বা ওটিপি দেবেন না — টিকিট কেটে দেওয়ার নামে প্রতারণা হয়।</li>\n<li><strong>যাত্রার দিন:</strong> টিকিটের সফট কপি মোবাইলে রাখুন এবং ছবিসহ পরিচয়পত্র সঙ্গে নিন; টিকিটের নামের সঙ্গে যাত্রীর পরিচয় না মিললে জরিমানা হতে পারে।</li>\n</ul>\n<p>অনলাইন পেমেন্টের নিরাপত্তা নিয়ে বিস্তারিত জানতে <a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ-নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a> গাইডটি পড়ুন।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. ট্রেনের টিকিট কত দিন আগে অনলাইনে কাটা যায়?</summary><p>বাংলাদেশ রেলওয়ের অফিসিয়াল নির্দেশনা অনুযায়ী অনলাইনে যাত্রার ১০ দিন আগে থেকে টিকিট কেনা যায়।</p></details><details><summary>২. টিকিট কাটতে কি এনআইডি লাগবেই?</summary><p>প্রথমবার নিবন্ধনের সময় মোবাইল নম্বরের সঙ্গে এনআইডি যাচাই করতে হয়। এনআইডির তথ্যে ভুল থাকলে আগে সংশোধন করে নিন।</p></details><details><summary>৩. কোন কোন মাধ্যমে পেমেন্ট করা যায়?</summary><p>বিকাশ, নগদ, রকেট, উপায়, ট্যাপ এবং মাস্টারকার্ড, ভিসা ও ডিবিবিএল নেক্সাস কার্ডে পেমেন্ট করা যায়।</p></details><details><summary>৪. টাকা কেটেছে কিন্তু টিকিট পাইনি, কী করব?</summary><p>আবার পেমেন্ট না করে Purchase History ও ইমেইলের স্প্যাম ফোল্ডার দেখুন। লেনদেন ব্যর্থ হলে কাটা টাকা ব্যাংক বা মোবাইল ব্যাংকিং প্রতিষ্ঠান ৮ কর্মদিবসের মধ্যে ফেরত দেয়।</p></details><details><summary>৫. টিকিট ফেরত দিলে কত টাকা কাটে?</summary><p>যাত্রার কত আগে ফেরত দিচ্ছেন তার ওপর নির্ভর করে — যত আগে, কর্তন তত কম। রিফান্ড নিশ্চিত করার আগে স্ক্রিনে দেখানো কর্তনের অঙ্ক মিলিয়ে নিন।</p></details></div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ-নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a></li><li><a href=\"/blogs/e-passport-online-abedon-guide/\">ই-পাসপোর্ট অনলাইন আবেদন গাইড</a></li><li><a href=\"/blogs/driving-license-online-abedon-niyom/\">ড্রাইভিং লাইসেন্স অনলাইন আবেদনের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য। টিকিট, ভাড়া ও রিফান্ডের সর্বশেষ নির্দেশনা বাংলাদেশ রেলওয়ের অফিসিয়াল ওয়েবসাইটেই প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/30-train-ticket-cover.webp", "cover_alt": "ট্রেনের টিকিট অনলাইনে কাটার নিয়ম গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "ট্রেনের টিকিট অনলাইনে কাটার নিয়ম | Repdoc", "meta_desc": "ট্রেনের টিকিট অনলাইনে কাটার নিয়ম: এনআইডি দিয়ে নিবন্ধন, ১০ দিন আগে টিকিট, বিকাশ-নগদে পেমেন্ট ও রিফান্ডের নিয়ম জানুন।", "official_topic": "rail", "related_tool_label": "", "related_tool_url": "", "tags": "ট্রেনের টিকিট, বাংলাদেশ রেলওয়ে, Rail Sheba, ই-টিকিট", "related": ["bkash-nagad-account-nirapod-rakhar-niyom", "e-passport-online-abedon-guide", "driving-license-online-abedon-niyom"]}]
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
