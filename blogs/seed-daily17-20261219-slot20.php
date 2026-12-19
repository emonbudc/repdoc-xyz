<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 20:00 medical bhorti folafol 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot20') { http_response_code(404); exit('Not found'); }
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
[{"slug": "medical-bhorti-folafol-jachai-niyom", "title": "মেডিকেল ভর্তি ফলাফল যাচাই ও ভর্তির প্রস্তুতি: MBBS/BDS গাইড", "excerpt": "MBBS/BDS ভর্তি পরীক্ষার ফলাফল DGME/DGHS অফিসিয়াল সাইটে রোল দিয়ে যাচাই, মেধাতালিকা ও কলেজ বরাদ্দ, ভর্তির কাগজপত্র এবং মাইগ্রেশনের ধারণা।", "content_html": "<p>সরকারি ও বেসরকারি মেডিকেল এবং ডেন্টাল কলেজে <strong>MBBS/BDS ভর্তি পরীক্ষার ফলাফল</strong> প্রকাশের পর সবচেয়ে জরুরি কাজ হলো অফিসিয়াল ওয়েবসাইট থেকে নিজের ফল যাচাই করা, মেধাতালিকায় অবস্থান ও বরাদ্দ পাওয়া কলেজ দেখা এবং ভর্তির কাগজপত্র গুছিয়ে রাখা। ফেসবুক পোস্ট বা অচেনা ওয়েবসাইটের তালিকার ওপর ভরসা না করে স্বাস্থ্য শিক্ষা অধিদপ্তর (DGME) ও স্বাস্থ্য অধিদপ্তর (DGHS)-এর অফিসিয়াল সূত্র থেকেই ফল দেখুন। এই গাইডে ফলাফল যাচাই, মেধাতালিকা ও কলেজ বরাদ্দ, ভর্তির প্রস্তুতি এবং মাইগ্রেশনের ধারণা সাজানো হলো।</p>\n<h2>ফলাফল কোথায় ও কীভাবে দেখবেন</h2>\n<ol>\n<li>অফিসিয়াল ওয়েবসাইটে যান: স্বাস্থ্য শিক্ষা অধিদপ্তর <strong>dgme.gov.bd</strong> অথবা স্বাস্থ্য অধিদপ্তর <strong>dghs.gov.bd</strong>। ফলাফল প্রকাশের সময় এসব সাইটে ভর্তি পরীক্ষার ফলাফলের লিংক/নোটিশ দেওয়া হয়; কোনো বছর আলাদা ফলাফল পোর্টালের লিংকও নোটিশে জানানো হতে পারে — নোটিশে দেওয়া লিংকটাই ব্যবহার করুন।</li>\n<li>ফলাফলের লিংকে ক্লিক করে ভর্তি পরীক্ষার <strong>রোল নম্বর</strong> (প্রয়োজনে আবেদনের অন্য তথ্য) দিয়ে সার্চ করুন।</li>\n<li>ফলাফলে সাধারণত প্রাপ্ত নম্বর/স্কোর, মেধাক্রম এবং সরকারি কলেজে প্রাথমিকভাবে নির্বাচিত হলে বরাদ্দ পাওয়া কলেজের নাম দেখা যায়।</li>\n<li>ফলাফলের পেজটি <strong>ডাউনলোড বা স্ক্রিনশট</strong> করে রাখুন। মেধাতালিকা PDF আকারে প্রকাশিত হলে সেটিও সংরক্ষণ করুন।</li>\n<li>সাইটে অতিরিক্ত ভিড়ে পেজ না খুললে কিছুক্ষণ পর আবার চেষ্টা করুন; অন্যের রোল দিয়ে দেখা ফল বা ছড়িয়ে পড়া ছবির ওপর সিদ্ধান্ত নেবেন না।</li>\n</ol>\n<p>ফলাফল প্রকাশের তারিখ ও সময় অফিসিয়াল ঘোষণা ছাড়া নিশ্চিত ধরে নেবেন না — গুজবের তারিখে বারবার সাইট ঘাঁটার বদলে DGME/DGHS-এর নোটিশের দিকে নজর রাখুন।</p>\n<h2>মেধাতালিকা ও কলেজ বরাদ্দ বুঝুন</h2>\n<ul>\n<li>সরকারি মেডিকেল ও ডেন্টাল কলেজের আসনে ভর্তি পরীক্ষার নম্বরের সঙ্গে SSC/সমমান ও HSC/সমমানের GPA থেকে পাওয়া নম্বর যোগ করে তৈরি স্কোরের ভিত্তিতে <strong>মেধা ও পছন্দক্রম</strong> অনুযায়ী প্রাথমিকভাবে নির্বাচন করা হয়।</li>\n<li>প্রাথমিকভাবে নির্বাচিত হওয়া মানেই ভর্তি সম্পন্ন নয় — নির্ধারিত সময়ে বরাদ্দ পাওয়া কলেজে কাগজপত্র যাচাই ও ভর্তি সম্পন্ন করতে হয়। সময়সূচি অফিসিয়াল নোটিশে জানানো হয়।</li>\n<li>সরকারি আসনে না হলেও উত্তীর্ণ প্রার্থীরা বেসরকারি মেডিকেল/ডেন্টাল কলেজে ভর্তির জন্য পরবর্তী অফিসিয়াল নির্দেশনা অনুযায়ী আবেদন করতে পারেন; বেসরকারি কলেজের ফি ও শর্ত কলেজভেদে ভিন্ন, তাই ভর্তির আগে লিখিতভাবে সব খরচ জেনে নিন।</li>\n<li>কোটা ও অন্যান্য বিশেষ শ্রেণির আসনের ক্ষেত্রে নীতিমালা ও নোটিশের শর্ত প্রযোজ্য — নিজের শ্রেণির শর্ত অফিসিয়াল নোটিশে মিলিয়ে দেখুন।</li>\n</ul>\n<h2>ভর্তির কাগজপত্র: আগেই গুছিয়ে রাখুন</h2>\n<p>কলেজভেদে তালিকা সামান্য ভিন্ন হতে পারে, তবে সাধারণত নিচের কাগজপত্র প্রস্তুত রাখতে হয়। চূড়ান্ত তালিকা ভর্তি নোটিশ ও সংশ্লিষ্ট কলেজের নির্দেশনা থেকে মিলিয়ে নিন:</p>\n<ul>\n<li>SSC ও HSC (বা সমমান) পরীক্ষার মূল সনদ, নম্বরপত্র/ট্রান্সক্রিপ্ট ও প্রশংসাপত্র।</li>\n<li>ভর্তি পরীক্ষার প্রবেশপত্র ও ফলাফলের কপি।</li>\n<li>জন্ম নিবন্ধন সনদ এবং জাতীয় পরিচয়পত্র (থাকলে)।</li>\n<li>সদ্য তোলা পাসপোর্ট সাইজের ছবি (নোটিশে বলা সংখ্যা অনুযায়ী)।</li>\n<li>কোটার ক্ষেত্রে প্রযোজ্য প্রমাণপত্র।</li>\n<li>সব মূল কাগজের পাশাপাশি কয়েক সেট ফটোকপি; মূল কাগজ জমা নেওয়া হলে রসিদ বুঝে নিন।</li>\n</ul>\n<p>কাগজপত্রে নামের বানান বা জন্মতারিখে গরমিল থাকলে ভর্তির আগেই সংশ্লিষ্ট বোর্ড/কর্তৃপক্ষের মাধ্যমে সংশোধনের উদ্যোগ নিন। অন্য ভর্তির প্রস্তুতির ধারণা পেতে দেখুন <a href=\"/blogs/nu-honours-bhorti-abedon-niyom/\">জাতীয় বিশ্ববিদ্যালয়ে অনার্স ভর্তি আবেদনের নিয়ম</a>।</p>\n<h2>মাইগ্রেশন: ধারণা ও সতর্কতা</h2>\n<ul>\n<li>ভর্তির পর আসন খালি থাকা সাপেক্ষে পছন্দক্রমের ওপরের কলেজে যাওয়ার সুযোগকে সাধারণভাবে মাইগ্রেশন বলা হয়। এটি হবে কি না, কাদের জন্য প্রযোজ্য এবং আবেদন লাগবে কি না — সবই ওই বছরের অফিসিয়াল নোটিশ অনুযায়ী নির্ধারিত হয়।</li>\n<li>মাইগ্রেশনের আশায় নির্ধারিত সময়ে ভর্তি না হলে বরাদ্দ পাওয়া আসনটিও হারাতে পারেন — আগে ভর্তি নিশ্চিত করুন, তারপর নোটিশ অনুযায়ী মাইগ্রেশনের ধাপ অনুসরণ করুন।</li>\n<li>কেউ টাকার বিনিময়ে কলেজ বদল বা আসন নিশ্চিত করার কথা বললে সতর্ক হোন; ভর্তি সংক্রান্ত সব লেনদেন অফিসিয়াল নির্দেশনা ও কলেজের মাধ্যমে করুন।</li>\n</ul>\n<h2>ফলাফল নিয়ে সাধারণ ভুল</h2>\n<ul>\n<li><strong>ভুয়া ওয়েবসাইট:</strong> ফলাফলের নামে তৈরি অচেনা সাইটে রোল, মোবাইল নম্বর বা পাসওয়ার্ড দেবেন না; ঠিকানা dgme.gov.bd / dghs.gov.bd কি না যাচাই করুন।</li>\n<li><strong>স্কোর বনাম নম্বর:</strong> মেধাক্রম শুধু পরীক্ষার নম্বরে নয়, GPA-সহ মোট স্কোরে নির্ধারিত হয় — অন্যের নম্বরের সঙ্গে তুলনা করে হতাশ হবেন না।</li>\n<li><strong>সময়সীমা মিস:</strong> ভর্তি ও কাগজ জমার তারিখ নোটিশে দেওয়া থাকে; একদিন দেরিতেও আসন বাতিল হতে পারে।</li>\n</ul>\n<p>স্কুল পর্যায়ের ভর্তির ফল যাচাইয়ের ধরন জানতে পড়ুন <a href=\"/blogs/school-bhorti-lottery-folafol-jachai-niyom/\">স্কুল ভর্তি লটারির ফলাফল যাচাইয়ের নিয়ম</a>। ভর্তির পর সিভি বা প্রোফাইল গোছাতে কাজে লাগবে <a href=\"/blogs/professional-cv-banano-guide/\">প্রফেশনাল সিভি বানানোর গাইড</a>।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. মেডিকেল ভর্তি পরীক্ষার ফলাফল কোথায় দেখব?</summary><p>স্বাস্থ্য শিক্ষা অধিদপ্তরের dgme.gov.bd এবং স্বাস্থ্য অধিদপ্তরের dghs.gov.bd ওয়েবসাইটে ফলাফলের লিংক প্রকাশ করা হয়। লিংকে গিয়ে ভর্তি পরীক্ষার রোল নম্বর দিয়ে নিজের ফল দেখুন এবং ডাউনলোড বা স্ক্রিনশট রেখে দিন।</p></details>\n<details><summary>২. মেধাক্রম কীভাবে নির্ধারিত হয়?</summary><p>ভর্তি পরীক্ষার প্রাপ্ত নম্বরের সঙ্গে SSC/সমমান ও HSC/সমমানের GPA থেকে পাওয়া নম্বর যোগ করে মোট স্কোর তৈরি হয়; সেই স্কোরের ভিত্তিতে মেধা ও পছন্দক্রম অনুযায়ী সরকারি কলেজে প্রাথমিক নির্বাচন করা হয়।</p></details>\n<details><summary>৩. প্রাথমিকভাবে নির্বাচিত হলেই কি ভর্তি হয়ে গেল?</summary><p>না। নির্ধারিত সময়ের মধ্যে বরাদ্দ পাওয়া কলেজে মূল কাগজপত্র যাচাই ও ভর্তি সম্পন্ন করতে হয়। সময়সূচি অফিসিয়াল নোটিশে জানানো হয়; দেরি করলে আসন হারানোর ঝুঁকি থাকে।</p></details>\n<details><summary>৪. সরকারি কলেজে না হলে বেসরকারিতে ভর্তি হওয়া যাবে?</summary><p>উত্তীর্ণ প্রার্থীরা বেসরকারি মেডিকেল ও ডেন্টাল কলেজে ভর্তির জন্য পরবর্তী অফিসিয়াল নির্দেশনা অনুযায়ী আবেদন করতে পারেন। ফি ও শর্ত কলেজভেদে ভিন্ন, তাই ভর্তির আগে মোট খরচ লিখিতভাবে জেনে নিন।</p></details>\n<details><summary>৫. মাইগ্রেশনে কলেজ বদলানো যাবে কি?</summary><p>আসন খালি থাকা ও ওই বছরের নীতিমালা অনুযায়ী মাইগ্রেশনের সুযোগ থাকতে পারে; প্রক্রিয়া অফিসিয়াল নোটিশে জানানো হয়। মাইগ্রেশনের আশায় ভর্তি পিছিয়ে দেবেন না — আগে বরাদ্দ পাওয়া কলেজে ভর্তি নিশ্চিত করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul>\n<li><a href=\"/blogs/nu-honours-bhorti-abedon-niyom/\">জাতীয় বিশ্ববিদ্যালয়ে অনার্স ভর্তি আবেদনের নিয়ম</a></li>\n<li><a href=\"/blogs/school-bhorti-lottery-folafol-jachai-niyom/\">স্কুল ভর্তি লটারির ফলাফল যাচাইয়ের নিয়ম</a></li>\n<li><a href=\"/blogs/professional-cv-banano-guide/\">প্রফেশনাল সিভি বানানোর গাইড</a></li>\n<li><a href=\"/blogs/category/sarkari-seba/\">সরকারি সেবা ক্যাটাগরির সব গাইড</a></li>\n</ul>\n<p><em>ফলাফল, মেধাতালিকা, ভর্তির সময়সূচি ও মাইগ্রেশনের চূড়ান্ত নির্দেশনা স্বাস্থ্য শিক্ষা অধিদপ্তর (dgme.gov.bd) ও স্বাস্থ্য অধিদপ্তরের (dghs.gov.bd) অফিসিয়াল নোটিশ অনুযায়ী হবে; এই গাইডে কোনো নির্দিষ্ট তারিখ, আসনসংখ্যা বা ফি দাবি করা হয়নি। তথ্য যাচাই: ১৯ ডিসেম্বর ২০২৬।</em></p>", "cover_image": "blogs/uploads/79-medical-bhorti-folafol-cover.webp", "cover_alt": "মেডিকেল ভর্তি ফলাফল গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "মেডিকেল ভর্তি ফলাফল যাচাইয়ের নিয়ম | Repdoc", "meta_desc": "MBBS/BDS ভর্তি ফলাফল dgme.gov.bd ও dghs.gov.bd-তে যাচাই, মেধাতালিকা, কলেজ বরাদ্দ, ভর্তির কাগজপত্র ও মাইগ্রেশনের নিয়ম জানুন।", "official_topic": "medical-bhorti", "related_tool_label": "", "related_tool_url": "", "tags": "মেডিকেল ভর্তি ফলাফল, MBBS ফলাফল, BDS ফলাফল, মেডিকেল ভর্তি, DGME", "related": ["nu-honours-bhorti-abedon-niyom", "school-bhorti-lottery-folafol-jachai-niyom", "professional-cv-banano-guide"]}]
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
