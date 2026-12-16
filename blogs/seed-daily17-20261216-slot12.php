<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 12:00 mobile scan pdf tutorial 2026-12-16. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1216-slot12') { http_response_code(404); exit('Not found'); }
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
[{"slug": "mobile-scan-pdf-banano-niyom", "title": "মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম — Google Drive দিয়ে ধাপে ধাপে", "excerpt": "স্ক্যানার ছাড়াই অ্যান্ড্রয়েড মোবাইলের Google Drive অ্যাপ দিয়ে কাগজ স্ক্যান করে PDF বানানোর নিয়ম: একাধিক পেজ এক ফাইলে, ভালো স্ক্যানের টিপস, সাইজ কমানো ও নিরাপত্তা।", "content_html": "<p>অনলাইন আবেদন, ভর্তি, চাকরির ফর্ম কিংবা অফিসের কাজে এখন প্রায় প্রতিদিনই কাগজপত্রের <strong>স্ক্যান কপি PDF</strong> আকারে জমা দিতে হয়। স্ক্যানার না থাকলেও সমস্যা নেই — অ্যান্ড্রয়েড মোবাইলের <strong>Google Drive</strong> অ্যাপ দিয়েই পরিষ্কার স্ক্যান করে সরাসরি PDF বানানো যায়, একাধিক পেজ এক ফাইলে রাখা যায়। এই টিউটোরিয়ালে ধাপে ধাপে দেখানো হলো কীভাবে মোবাইলে স্ক্যান করবেন, ভালো স্ক্যানের টিপস, ফাইলের সাইজ কমানো আর সঠিক নাম দিয়ে পাঠানোর নিয়ম।</p>\n<h2>এক নজরে: মোবাইল স্ক্যানে যা যা পাবেন</h2>\n<table>\n<thead><tr><th>সুবিধা</th><th>কীভাবে কাজ করে</th></tr></thead>\n<tbody>\n<tr><td>স্ক্যানার ছাড়াই PDF</td><td>Google Drive অ্যাপের ক্যামেরা দিয়েই কাগজ স্ক্যান হয়ে PDF হয়</td></tr>\n<tr><td>একাধিক পেজ এক ফাইলে</td><td>পেজ যোগ করে সব পেজ একটিমাত্র PDF-এ রাখা যায়</td></tr>\n<tr><td>অটো ক্রপ ও সোজা করা</td><td>কাগজের সীমানা নিজে ধরে বাড়তি অংশ কেটে দেয়</td></tr>\n<tr><td>খুঁজে পাওয়া যায় এমন PDF</td><td>Google-এর অফিসিয়াল হেল্প অনুযায়ী স্ক্যান searchable PDF হিসেবে Drive-এ সেভ হয়</td></tr>\n<tr><td>সরাসরি শেয়ার</td><td>Drive থেকে লিংক বা ফাইল হিসেবে যেকোনো জায়গায় পাঠানো যায়</td></tr>\n</tbody>\n</table>\n<h2>ধাপ ১: Google Drive অ্যাপ খুলুন</h2>\n<ol>\n<li>মোবাইলে <strong>Google Drive</strong> অ্যাপ খুলুন। অ্যাপ না থাকলে Play Store থেকে অফিসিয়াল Google Drive অ্যাপ নামিয়ে নিজের Google অ্যাকাউন্টে সাইন ইন করুন।</li>\n<li>অ্যাপের নিচের ডানদিকে <strong>Camera</strong> আইকনে চাপ দিন। কোনো কোনো সংস্করণে <strong>+ (Plus)</strong> বাটনে চাপ দিয়ে <strong>Scan</strong> বেছে নিতে হয়।</li>\n<li>ক্যামেরা ব্যবহারের অনুমতি চাইলে <strong>Allow</strong> দিন।</li>\n</ol>\n<h2>ধাপ ২: কাগজ স্ক্যান করুন</h2>\n<ol>\n<li>কাগজটি সমতল জায়গায় রেখে মোবাইল ঠিক ওপরে ধরুন। স্ক্রিনে নীল রেখা দিয়ে কাগজের সীমানা দেখাবে — ওই অংশটুকুই স্ক্যান হবে।</li>\n<li><strong>Auto</strong> মোডে সীমানা ঠিক হলেই নিজে ছবি তুলে নেয়; <strong>Manual</strong> মোডে নিজে শাটার বাটনে চাপ দিতে হয়। কাঁপুনি এড়াতে Manual মোডে দুই হাতে স্থির ধরে ছবি তুলুন।</li>\n<li>ছবি তোলার পর প্রিভিউতে ক্রপের কোণ ঠিক করুন, দরকার হলে ঘোরান (rotate) এবং রঙ/ফিল্টার বেছে নিন — লেখা স্পষ্ট বোঝাতে সাধারণত সাদা-কালো বা গ্রেস্কেল ফিল্টার ভালো কাজ করে।</li>\n</ol>\n<h2>ধাপ ৩: একাধিক পেজ এক PDF-এ যোগ করুন</h2>\n<ol>\n<li>প্রথম পেজ ঠিক হলে <strong>Add</strong> (পেজ যোগ) অপশনে চাপ দিয়ে পরের পেজ একইভাবে স্ক্যান করুন।</li>\n<li>সব পেজ শেষ হলে <strong>Done</strong> চাপুন।</li>\n<li>ফাইলের নাম নিজে লিখুন অথবা সাজেস্ট করা নাম বেছে নিন। ফরম্যাট হিসেবে <strong>.pdf</strong> বেছে নিন (এক পেজের ছবি হলে .jpg-ও রাখা যায়)।</li>\n<li>কোন ফোল্ডারে সেভ হবে তা <strong>Location</strong> থেকে বেছে নিয়ে <strong>Save</strong> চাপুন। ফাইলটি আপনার Google Drive-এ সেভ হয়ে যাবে।</li>\n</ol>\n<h2>ভালো স্ক্যানের ৭টি টিপস</h2>\n<ul>\n<li><strong>আলো:</strong> দিনের আলো বা উজ্জ্বল বাতির নিচে স্ক্যান করুন; নিজের ছায়া কাগজে পড়তে দেবেন না।</li>\n<li><strong>পটভূমি:</strong> সাদা কাগজ গাঢ় রঙের টেবিলে রাখলে সীমানা ধরতে সুবিধা হয়।</li>\n<li><strong>কোণ:</strong> মোবাইল কাগজের ঠিক সমান্তরালে ধরুন, বাঁকা হলে লেখা বিকৃত দেখায়।</li>\n<li><strong>স্থিরতা:</strong> ছবি তোলার মুহূর্তে হাত কাঁপালে লেখা ঝাপসা হয় — কনুই টেবিলে ঠেকিয়ে ধরুন।</li>\n<li><strong>পরিষ্কার লেন্স:</strong> ক্যামেরার লেন্স নরম কাপড়ে মুছে নিন।</li>\n<li><strong>পুরো পেজ:</strong> কাগজের চার কোণই যেন ফ্রেমের ভেতরে থাকে; সিল-স্বাক্ষর কেটে গেলে আবেদন বাতিল হতে পারে।</li>\n<li><strong>যাচাই:</strong> সেভের আগে প্রতিটি পেজ জুম করে পড়া যায় কি না দেখে নিন।</li>\n</ul>\n<h2>ফাইলের সাইজ কমানো ও নাম দেওয়া</h2>\n<p>অনেক অনলাইন আবেদনে ফাইলের সর্বোচ্চ সাইজ বেঁধে দেওয়া থাকে (যেমন ১ MB বা ২ MB)। স্ক্যানের PDF বড় হলে:</p>\n<ul>\n<li>রঙিনের বদলে <strong>সাদা-কালো/গ্রেস্কেল</strong> ফিল্টারে স্ক্যান করুন — সাইজ অনেক কমে।</li>\n<li>অপ্রয়োজনীয় পেজ বাদ দিন; শুধু দরকারি পেজগুলোই রাখুন।</li>\n<li>তবু বড় হলে PDF কমপ্রেস করার নির্ভরযোগ্য টুল ব্যবহার করুন, তবে ব্যক্তিগত কাগজ অচেনা ওয়েবসাইটে আপলোড করবেন না।</li>\n</ul>\n<p>ফাইলের নাম অর্থবহ রাখুন — যেমন <strong>nid-scan.pdf</strong>, <strong>jonmo-sonod.pdf</strong> বা <strong>marksheet-ssc.pdf</strong>। বাংলা নামের বদলে ইংরেজি অক্ষর ও হাইফেন ব্যবহার করলে সব সিস্টেমে ফাইল ঠিকমতো খোলে।</p>\n<h2>স্ক্যান কপি পাঠানোর আগে শেষ যাচাই</h2>\n<ul>\n<li>সব পেজ ঠিক ক্রমে আছে তো? কোনো পেজ উল্টো বা বাদ পড়েনি তো?</li>\n<li>নাম, নম্বর, সিল ও স্বাক্ষর স্পষ্ট পড়া যাচ্ছে তো?</li>\n<li>ফাইলের সাইজ আবেদনের শর্তের মধ্যে আছে তো?</li>\n<li>সঠিক ফাইলটাই আপলোড/পাঠাচ্ছেন তো — অন্য কারো কাগজ যেন ভুলে না যায়।</li>\n</ul>\n<h2>সতর্কতা: ব্যক্তিগত কাগজের নিরাপত্তা</h2>\n<ul>\n<li>জাতীয় পরিচয়পত্র, জন্ম নিবন্ধন বা ব্যাংকের কাগজের স্ক্যান অচেনা ওয়েবসাইট/অ্যাপে আপলোড করবেন না।</li>\n<li>Drive-এ সেভ করা ফাইলের শেয়ারিং সেটিং দেখে নিন — যাকে পাঠাচ্ছেন শুধু তিনিই যেন দেখতে পান।</li>\n<li>অন্যের মোবাইলে স্ক্যান করলে কাজ শেষে ফাইলটি সেখান থেকে মুছে দিতে বলুন।</li>\n<li>ভুয়া \"স্ক্যানার\" অ্যাপ থেকে সাবধান: Google Drive-এর নিজের স্ক্যানারই যথেষ্ট, বাড়তি অ্যাপ লাগে না।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. স্ক্যানার ছাড়া মোবাইলে PDF বানানো যায়?</summary><p>হ্যাঁ। অ্যান্ড্রয়েড মোবাইলে Google Drive অ্যাপের Camera/Scan অপশন দিয়েই কাগজ স্ক্যান করে PDF বানানো যায়, আলাদা স্ক্যানার বা অ্যাপ লাগে না।</p></details><details><summary>২. একাধিক পেজ কি এক PDF-এ রাখা যায়?</summary><p>হ্যাঁ। প্রথম পেজ স্ক্যানের পর Add অপশনে চাপ দিয়ে পরের পেজগুলো যোগ করুন; Done চাপলে সব পেজ একটিমাত্র PDF ফাইলে সেভ হবে।</p></details><details><summary>৩. স্ক্যান করা ফাইল কোথায় সেভ হয়?</summary><p>Google Drive-এ সেভ হয়। Save করার সময় Location থেকে পছন্দের ফোল্ডার বেছে নিতে পারবেন; পরে Drive থেকে ডাউনলোড বা শেয়ার করা যায়।</p></details><details><summary>৪. PDF-এর সাইজ বড় হলে কী করব?</summary><p>সাদা-কালো বা গ্রেস্কেল ফিল্টারে আবার স্ক্যান করুন, অপ্রয়োজনীয় পেজ বাদ দিন। তবু বড় হলে নির্ভরযোগ্য টুলে কমপ্রেস করুন — ব্যক্তিগত কাগজ অচেনা সাইটে আপলোড করবেন না।</p></details><details><summary>৫. স্ক্যান ঝাপসা হলে কী করব?</summary><p>ভালো আলোতে, মোবাইল কাগজের সমান্তরালে ও স্থির ধরে আবার স্ক্যান করুন। লেন্স পরিষ্কার করে নিন এবং সেভের আগে জুম করে লেখা পড়া যায় কি না যাচাই করুন।</p></details></div>\n<h2>তথ্যসূত্র</h2>\n<ul><li>Google Drive অফিসিয়াল হেল্প — Scan documents with Google Drive: <a href=\"https://support.google.com/drive/answer/3145835\" rel=\"noopener\">https://support.google.com/drive/answer/3145835</a> (যাচাই: ১৬ ডিসেম্বর ২০২৬)</li></ul>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/pdf-rojer-5-kaj/\">PDF দিয়ে রোজের ৫টি কাজ</a></li><li><a href=\"/blogs/google-photos-storage-full-koroniyo/\">Google Photos স্টোরেজ ফুল হলে করণীয়</a></li><li><a href=\"/blogs/chatgpt-diye-bangla-lekha-dorkhast-tutorial/\">ChatGPT দিয়ে বাংলায় লেখা ও দরখাস্ত তৈরি</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য। অ্যাপের অপশন সংস্করণভেদে বদলাতে পারে — সর্বশেষ তথ্য Google-এর অফিসিয়াল হেল্পে দেখুন।</em></p>", "cover_image": "blogs/uploads/20-mobile-scan-pdf-cover.webp", "cover_alt": "মোবাইলে স্ক্যান করে PDF বানানোর গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম | Repdoc", "meta_desc": "Google Drive দিয়ে মোবাইলে কাগজ স্ক্যান করে PDF বানানোর ধাপ, একাধিক পেজ এক ফাইলে রাখা, সাইজ কমানো ও ভালো স্ক্যানের টিপস জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "মোবাইল স্ক্যান, PDF বানানো, Google Drive, টেক টিউটোরিয়াল", "related": ["pdf-rojer-5-kaj", "google-photos-storage-full-koroniyo", "chatgpt-diye-bangla-lekha-dorkhast-tutorial"]}]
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
    if ($existing > 0) echo "exists {$p['slug']} id=$existing\n";
    else { $id = blog_admin_save_post($p, 0); echo ($id > 0 ? "created {$p['slug']} id=$id\n" : "FAILED {$p['slug']}\n"); }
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
