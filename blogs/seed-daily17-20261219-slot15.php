<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 15:00 chobir size komano kb 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot15') { http_response_code(404); exit('Not found'); }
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
[{"slug": "chobir-size-komano-kb-niyom", "title": "মোবাইলে ছবির সাইজ কমানোর নিয়ম: আবেদনের ছবি ও স্বাক্ষর KB-তে", "excerpt": "চাকরি-ভর্তির আবেদনে ছবি ও স্বাক্ষর নির্দিষ্ট পিক্সেল ও KB-তে বানানোর নিয়ম — মোবাইলে ক্রপ, রিসাইজ, KB কমানো ও আপলোডের আগে যাচাই, মান নষ্ট না করে।", "content_html": "<p>সরকারি চাকরি, ভর্তি বা উপবৃত্তির অনলাইন আবেদনে সবচেয়ে বেশি আটকায় <strong>ছবি ও স্বাক্ষরের সাইজে</strong> — ফর্ম বলে ছবি এত KB-র মধ্যে হতে হবে, অথচ মোবাইলে তোলা ছবি কয়েক MB। আবার শুধু KB কমালেই হয় না, অনেক পোর্টালে পিক্সেল মাপও নির্দিষ্ট থাকে। এই গাইডে মোবাইলেই ছবি ক্রপ, রিসাইজ ও KB কমানোর ধাপ, স্বাক্ষরের ছবি প্রস্তুত করা এবং আপলোডের আগে যাচাইয়ের নিয়ম সাজানো হলো — মান নষ্ট না করে।</p>\n<h2>প্রথমে সার্কুলারের মাপ জানুন</h2>\n<p>ছবি-স্বাক্ষরের মাপ <strong>সার্কুলার ও পোর্টালভেদে ভিন্ন</strong> — এক জায়গার মাপ অন্য জায়গায় চলবে এমন ধরে নেবেন না। আবেদন শুরুর আগে সার্কুলার বা পোর্টালের নির্দেশনায় তিনটি জিনিস দেখে নিন:</p>\n<ul>\n<li><strong>পিক্সেল মাপ:</strong> যেমন অনেক টেলিটক-ভিত্তিক চাকরির আবেদনে ছবি ৩০০×৩০০ পিক্সেল ও স্বাক্ষর ৩০০×৮০ পিক্সেল চাওয়া হয় — তবে আপনার সার্কুলারে ভিন্ন মাপ থাকলে সেটাই চূড়ান্ত।</li>\n<li><strong>ফাইলের সর্বোচ্চ (ও কখনো সর্বনিম্ন) KB:</strong> ওই ধরনের আবেদনে সাধারণত ছবি সর্বোচ্চ ১০০ KB ও স্বাক্ষর সর্বোচ্চ ৬০ KB-র কথা থাকে; এটিও সার্কুলার অনুযায়ী বদলাতে পারে।</li>\n<li><strong>ফরম্যাট:</strong> সাধারণত JPG/JPEG; PNG দিলে অনেক ফর্ম নেয় না।</li>\n</ul>\n<h2>ভালো ছবি তোলা: ক্রপের আগের ধাপ</h2>\n<ul>\n<li>সাদা বা হালকা একরঙা ব্যাকগ্রাউন্ডের সামনে, দিনের আলোয়, মুখের দিকে সরাসরি তাকিয়ে ছবি তুলুন। সানগ্লাস, টুপি বা মুখ ঢাকা ছবি চলবে না।</li>\n<li>ক্যামেরা চোখের সমান উচ্চতায় রাখুন, মাথা ও কাঁধ ফ্রেমে রাখুন — পরে বর্গাকার (১:১) ক্রপে মাথা কেটে যাবে না এমন জায়গা রাখুন।</li>\n<li>পুরোনো ছবির ছবি (ছাপানো ছবি আবার তোলা) ঝাপসা হয়; সম্ভব হলে নতুন ছবি তুলুন। সাম্প্রতিক ছবি চাওয়া হলে সার্কুলারের সময়সীমা মানুন।</li>\n</ul>\n<h2>মোবাইলে ক্রপ ও রিসাইজের ধাপ</h2>\n<ol>\n<li><strong>ক্রপ:</strong> গ্যালারির এডিট অপশনে গিয়ে ক্রপ অনুপাত ১:১ (বর্গাকার) বেছে মুখ মাঝখানে রেখে ক্রপ করুন। মাথার ওপরে সামান্য জায়গা রাখুন, থুতনি যেন কেটে না যায়।</li>\n<li><strong>রিসাইজ:</strong> গ্যালারিতে পিক্সেল মাপ বদলানোর অপশন না থাকলে বিশ্বস্ত ছবি-রিসাইজ অ্যাপ বা ওয়েব টুলে সার্কুলারের পিক্সেল মাপ (যেমন ৩০০×৩০০) বসিয়ে রিসাইজ করুন। অচেনা সাইটে ব্যক্তিগত ছবি আপলোডের আগে সতর্ক থাকুন — সম্ভব হলে ফোনের অ্যাপেই করুন।</li>\n<li><strong>KB কমানো:</strong> রিসাইজের পরও KB বেশি থাকলে JPG কোয়ালিটি ধাপে ধাপে কমিয়ে (যেমন ৯০ → ৮০ → ৭০) সেভ করুন এবং প্রতিবার ফাইলের সাইজ দেখুন। একবারে খুব কম কোয়ালিটি দিলে মুখ ঝাপসা হয়ে যায়।</li>\n<li><strong>সাইজ যাচাই:</strong> ফাইল ম্যানেজারে ছবির Details/Properties-এ KB ও পিক্সেল মাপ মিলিয়ে দেখুন। সীমার ঠিক কিনারায় না রেখে কিছুটা কম রাখুন, যাতে আপলোডে আটকায় না।</li>\n</ol>\n<h2>স্বাক্ষরের ছবি প্রস্তুত করা</h2>\n<ol>\n<li>সাদা কাগজে কালো কালির কলমে স্পষ্ট করে স্বাক্ষর করুন — যেভাবে সব কাগজে করেন, ঠিক সেভাবে।</li>\n<li>ভালো আলোয় সোজা করে ছবি তুলুন, ছায়া যেন না পড়ে।</li>\n<li>স্বাক্ষরের চারপাশের অতিরিক্ত সাদা অংশ ক্রপ করে ফেলুন, তারপর সার্কুলারের মাপে (অনেক ক্ষেত্রে ৩০০×৮০ পিক্সেল, লম্বা ফালির মতো) রিসাইজ করুন। পুরো পাতা রিসাইজ করলে স্বাক্ষর ছোট্ট দাগ হয়ে যাবে।</li>\n<li>KB সীমার মধ্যে এনে JPG হিসেবে সেভ করুন; কালি যেন হালকা বা ভাঙা না দেখায়।</li>\n</ol>\n<h2>মান নষ্ট না করার কৌশল</h2>\n<ul>\n<li>আসল বড় ছবিটা আলাদা রেখে কপি নিয়ে কাজ করুন — ভুল হলে আবার শুরু করা যাবে।</li>\n<li>একই ছবি বারবার কমপ্রেস করবেন না; প্রতিবার মান কমে। প্রতিবার আসল ছবি থেকে নতুন করে বানান।</li>\n<li>KB কমাতে গিয়ে ছবি অতিরিক্ত ছোট (খুব কম KB) করবেন না — মুখ চেনা না গেলে আবেদন বাতিল হতে পারে, কিছু পোর্টালে সর্বনিম্ন সাইজও থাকে।</li>\n<li>ব্যাকগ্রাউন্ড বদলাতে হলে আগে বদলে তারপর রিসাইজ করুন; এ বিষয়ে দেখুন <a href=\"/blogs/mobile-chobir-background-bodol-passport-photo/\">মোবাইলে ছবির ব্যাকগ্রাউন্ড বদলানোর গাইড</a>।</li>\n</ul>\n<h2>আপলোডের আগে শেষ যাচাই</h2>\n<ul>\n<li>ফর্মে আপলোডের পর প্রিভিউতে ছবি ও স্বাক্ষর ঠিকমতো দেখা যাচ্ছে কি না দেখুন — উল্টো, কাটা বা ঝাপসা হলে জমা দেওয়ার আগেই বদলান।</li>\n<li>ভুল ছবি আপলোড হয়ে গেলে অনেক পোর্টালে ফি দেওয়ার আগে নতুন করে আবেদন করা যায়, ফি দেওয়ার পর আর বদলানো যায় না — তাই ফি দেওয়ার আগেই প্রিভিউ মিলিয়ে নিন। টেলিটকে ফি দেওয়ার নিয়ম জানতে পড়ুন <a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটক চাকরির আবেদন ফি পরিশোধের নিয়ম</a>।</li>\n<li>ছবি থেকে লেখা তুলতে হলে দেখুন <a href=\"/blogs/chobi-theke-lekha-copy-ocr-niyom/\">ছবি থেকে লেখা কপি (OCR) করার নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. চাকরির আবেদনে ছবির মাপ কত হতে হয়?</summary><p>সার্কুলারভেদে ভিন্ন। অনেক টেলিটক-ভিত্তিক আবেদনে ছবি ৩০০×৩০০ পিক্সেল (সর্বোচ্চ ১০০ KB) ও স্বাক্ষর ৩০০×৮০ পিক্সেল (সর্বোচ্চ ৬০ KB) চাওয়া হয়, তবে আপনার সার্কুলারের নির্দেশনাই চূড়ান্ত — সেটি মিলিয়ে ছবি বানান।</p></details>\n<details><summary>২. শুধু KB কমালেই কি হবে, পিক্সেল মাপ লাগবে না?</summary><p>না। যেসব পোর্টালে পিক্সেল মাপ নির্দিষ্ট, সেখানে KB ঠিক থাকলেও মাপ না মিললে আপলোড আটকাতে পারে। ক্রপ → রিসাইজ → KB কমানো, এই ক্রমে করুন।</p></details>\n<details><summary>৩. ছবি PNG ফরম্যাটে দিলে চলবে?</summary><p>সাধারণত JPG/JPEG চাওয়া হয়। সার্কুলারে ফরম্যাটের কথা থাকলে সেটাই মানুন; না থাকলে JPG-ই নিরাপদ।</p></details>\n<details><summary>৪. KB কমাতে গিয়ে ছবি ঝাপসা হয়ে যাচ্ছে, কী করব?</summary><p>আসল বড় ছবি থেকে আবার শুরু করুন: আগে সঠিক পিক্সেলে রিসাইজ, তারপর JPG কোয়ালিটি অল্প অল্প করে কমান। একই ফাইল বারবার কমপ্রেস করলে মান আরও খারাপ হয়।</p></details>\n<details><summary>৫. ভুল ছবি আপলোড হয়ে গেলে কী করব?</summary><p>ফি দেওয়ার আগে প্রিভিউতে ধরা পড়লে ছবি বদলে নিন বা পোর্টালের নিয়ম অনুযায়ী নতুন আবেদন করুন। ফি দেওয়ার পর সাধারণত আর বদলানো যায় না, তাই জমা ও ফি দেওয়ার আগে প্রিভিউ ভালো করে দেখুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul>\n<li><a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটক চাকরির আবেদন ফি পরিশোধের নিয়ম</a></li>\n<li><a href=\"/blogs/mobile-chobir-background-bodol-passport-photo/\">মোবাইলে ছবির ব্যাকগ্রাউন্ড বদল ও পাসপোর্ট ছবি</a></li>\n<li><a href=\"/blogs/chobi-theke-lekha-copy-ocr-niyom/\">ছবি থেকে লেখা কপি (OCR) করার নিয়ম</a></li>\n<li><a href=\"/blogs/category/tips/\">টেক টিপস ক্যাটাগরির সব গাইড</a></li>\n</ul>\n<p><em>ছবি-স্বাক্ষরের মাপ ও KB সীমা সার্কুলার ও পোর্টাল অনুযায়ী বদলায়; উদাহরণের মাপগুলো প্রচলিত টেলিটক-ভিত্তিক আবেদনের ধরন থেকে দেওয়া। আবেদনের আগে নিজের সার্কুলার ও অফিসিয়াল পোর্টালের (যেমন alljobs.teletalk.com.bd) নির্দেশনা মিলিয়ে নিন। তথ্য যাচাই: ১৯ ডিসেম্বর ২০২৬।</em></p>", "cover_image": "blogs/uploads/74-chobir-size-cover.webp", "cover_alt": "ছবির সাইজ কমানো গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "মোবাইলে ছবির সাইজ কমানোর নিয়ম (KB) | Repdoc", "meta_desc": "আবেদনের ছবি ৩০০×৩০০ ও স্বাক্ষর নির্দিষ্ট KB-তে বানাবেন কীভাবে? মোবাইলে ক্রপ, রিসাইজ ও KB কমানোর ধাপ মান নষ্ট না করে জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "ছবির সাইজ কমানো, ছবি রিসাইজ, স্বাক্ষর রিসাইজ, চাকরির আবেদন ছবি, KB কমানো", "related": ["teletalk-chakrir-abedon-fee-porishodh-niyom", "mobile-chobir-background-bodol-passport-photo", "chobi-theke-lekha-copy-ocr-niyom"]}]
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
