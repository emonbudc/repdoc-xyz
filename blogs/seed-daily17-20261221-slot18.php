<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 18:00 canva poster 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot18') { http_response_code(404); exit('Not found'); }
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
[{"slug": "canva-diye-dokaner-poster-banano", "title": "Canva দিয়ে দোকানের পোস্টার ও ব্যানার বানানোর টিউটোরিয়াল", "excerpt": "Canva দিয়ে দোকানের অফার পোস্টার ও ব্যানার বানানোর ধাপ: টেমপ্লেট ও সাইজ বাছাই, বাংলা লেখা, নিজের ছবি, PNG/PDF ডাউনলোড ও প্রিন্টের প্রস্তুতি।", "content_html": "<p>দোকানের অফার, নতুন পণ্য বা ফেসবুক পেজের পোস্টের ছবি বানাতে এখন আর ডিজাইনার খুঁজতে হয় না — <strong>Canva</strong>-তে তৈরি টেমপ্লেট বেছে লেখা ও ছবি বদলেই পোস্টার/ব্যানার বানানো যায়। Canva-র অফিসিয়াল পোস্টার পেজ অনুযায়ী টেমপ্লেট থেকে শুরু করে ড্র্যাগ-অ্যান্ড-ড্রপ এডিটরে নিজের মতো সাজিয়ে অনলাইনে শেয়ারের জন্য ডাউনলোড করা যায়। এই গাইডে <strong>অ্যাকাউন্ট খোলা, টেমপ্লেট ও সাইজ বাছাই, বাংলা লেখা বসানো, ছবি যোগ, ডাউনলোড ও প্রিন্টের প্রস্তুতি</strong> ধাপে ধাপে সাজানো হয়েছে। দোকান Google Maps-এ যোগ করার নিয়ম দেখুন: <a href=\"/blogs/google-maps-dokan-jog-korar-niyom/\">Google Maps-এ দোকান যোগ করার নিয়ম</a>।</p>\n<h2>শুরু করার আগে যা জানা দরকার</h2>\n<ul>\n<li><strong>ফ্রি ও Pro দুই ধরনেরই টেমপ্লেট/উপাদান আছে:</strong> মুকুট (crown) চিহ্ন থাকলে সেটি সাধারণত Pro/পেইড উপাদান — ফ্রি অ্যাকাউন্টে ব্যবহার করলে ডাউনলোডের সময় পেমেন্ট চাইতে পারে বা ওয়াটারমার্ক আসতে পারে। তাই শর্তহীন “সব ফ্রি” ধরে নেবেন না; মুকুটচিহ্ন ছাড়া টেমপ্লেট বাছাই করুন।</li>\n<li><strong>সাইজ আগে ঠিক করুন:</strong> ফেসবুক পোস্ট, প্রিন্ট পোস্টার আর ব্যানারের সাইজ আলাদা। ভুল সাইজে বানালে পরে লেখা/ছবি আবার সাজাতে হয়।</li>\n<li>নিজের তোলা ছবি ও নিজের লেখা ব্যবহার করাই নিরাপদ; অন্যের ছবি/লোগো অনুমতি ছাড়া বাণিজ্যিক পোস্টারে ব্যবহার করবেন না।</li>\n</ul>\n<h2>ধাপ ১: অ্যাকাউন্ট খুলে সাইজ/টেমপ্লেট বাছাই</h2>\n<ol>\n<li>মোবাইলে Canva অ্যাপ বা ব্রাউজারে <strong>canva.com</strong> খুলে ইমেইল/মোবাইল নম্বর দিয়ে অ্যাকাউন্ট খুলুন বা লগইন করুন।</li>\n<li><strong>Create a design</strong> থেকে উদ্দেশ্য অনুযায়ী সাইজ বাছুন — ফেসবুক পোস্টের জন্য সাধারণত বর্গাকার (যেমন 1080×1080 পিক্সেল), স্টোরির জন্য লম্বা (1080×1920), প্রিন্টের জন্য A4/A3। নির্দিষ্ট মাপ লাগলে <strong>Custom size</strong>-এ প্রস্থ-উচ্চতা বসান।</li>\n<li>টেমপ্লেট খুঁজতে সার্চে লিখুন যেমন “shop offer”, “sale poster”, “restaurant banner”। পছন্দের টেমপ্লেটে ক্লিক করলেই এডিটর খুলবে।</li>\n<li>টেমপ্লেটের রং দোকানের পরিচিত রঙের সঙ্গে মিলিয়ে বদলে নিতে পারেন — প্রতিটি পোস্টারে একই রং/লোগো থাকলে ক্রেতা সহজে চিনতে পারে।</li>\n</ol>\n<h2>ধাপ ২: বাংলা লেখা বসানো</h2>\n<ol>\n<li>টেমপ্লেটের লেখায় ক্লিক করে নিজের লেখা বসান — যেমন দোকানের নাম, অফারের শিরোনাম, দাম/ছাড়, মোবাইল নম্বর ও ঠিকানা। নতুন লেখা যোগ করতে <strong>Text</strong> অপশন থেকে টেক্সট বক্স নিন।</li>\n<li><strong>বাংলা ফন্ট বাছাই:</strong> ফন্টের তালিকায় বাংলা সমর্থন করে এমন ফন্ট বেছে নিন এবং যুক্তাক্ষর (যেমন ক্ষ, জ্ঞ, ষ্ট) ঠিকমতো দেখাচ্ছে কি না জুম করে যাচাই করুন। কোনো অক্ষর ভাঙা/বাক্সের মতো দেখালে ফন্ট বদলে দিন।</li>\n<li>শিরোনাম বড় ও মোটা রাখুন, বিস্তারিত ছোট — দূর থেকে পড়া যায় এমনভাবে সাজান। এক পোস্টারে বেশি লেখা ঠাসবেন না।</li>\n<li>মোবাইল নম্বর ও দামের অঙ্ক দুবার মিলিয়ে দেখুন; ভুল নম্বর ছাপা হলে পুরো পোস্টারই কাজে আসবে না।</li>\n</ol>\n<h2>ধাপ ৩: নিজের ছবি ও লোগো বসানো</h2>\n<ol>\n<li><strong>Uploads</strong> থেকে দোকান/পণ্যের ছবি আপলোড করে পোস্টারে বসান; কোণ ধরে টেনে আকার ঠিক করুন, প্রয়োজনে ক্রপ করুন।</li>\n<li>ঝাপসা ছবি বড় পোস্টারে আরও খারাপ দেখাবে — যতটা সম্ভব পরিষ্কার, আলো-ভালো ছবি ব্যবহার করুন।</li>\n<li>লোগো থাকলে এক কোণে ছোট করে বসান; প্রতিটি পোস্টারে একই জায়গায় রাখলে পরিচিতি তৈরি হয়। ফেসবুক পেজের নাম বদলানোর নিয়ম: <a href=\"/blogs/facebook-page-name-poriborton-niyom/\">Facebook পেজের নাম পরিবর্তনের নিয়ম</a>।</li>\n<li>ছবির পেছনের অংশ সরানো (background remover) জাতীয় কিছু সুবিধা প্ল্যান অনুযায়ী সীমিত হতে পারে — ব্যবহারের আগে মুকুটচিহ্ন/প্ল্যানের শর্ত দেখে নিন। ছবি এডিটের আরেকটি উপায়: <a href=\"/blogs/gemini-diye-chobi-edit-tutorial/\">Gemini দিয়ে ছবি এডিট টিউটোরিয়াল</a>।</li>\n</ol>\n<h2>ধাপ ৪: ডাউনলোড — অনলাইন পোস্ট বনাম প্রিন্ট</h2>\n<ul>\n<li><strong>ফেসবুক/অনলাইন পোস্টের জন্য:</strong> Share → Download থেকে <strong>PNG বা JPG</strong> বেছে ডাউনলোড করুন।</li>\n<li><strong>প্রিন্টের জন্য:</strong> Share → Download থেকে <strong>PDF Print</strong> বাছাই করুন — ছাপার কাজে এটি সাধারণ PDF-এর চেয়ে ভালো মান দেয়। Canva-র অফিসিয়াল পেজেও পোস্টার PDF, JPG বা PNG হিসেবে সংরক্ষণের কথা বলা আছে।</li>\n<li>প্রিন্টের দোকান <strong>crop marks and bleed</strong> চাইলে ডাউনলোডের সময় সেই অপশন চালু করুন (কিছু অপশন প্ল্যান অনুযায়ী সীমিত হতে পারে); না বুঝলে প্রিন্টের দোকানকে জিজ্ঞেস করে নিন কোন ফরম্যাট ও সাইজ লাগবে।</li>\n<li>ব্যানারের ক্ষেত্রে প্রিন্টের দোকান থেকে আগে <strong>ফুট/ইঞ্চিতে মাপ</strong> জেনে সেই অনুপাতে ডিজাইন করুন; ছোট সাইজে বানিয়ে বড় ছাপালে লেখা ঝাপসা হবে।</li>\n</ul>\n<h2>ভালো পোস্টারের ছোট্ট চেকলিস্ট</h2>\n<ul>\n<li>শিরোনাম এক নজরে পড়া যায় কি না, দাম/ছাড় স্পষ্ট কি না।</li>\n<li>মোবাইল নম্বর, ঠিকানা ও অফারের শেষ তারিখ ঠিক আছে কি না।</li>\n<li>বাংলা বানান ও যুক্তাক্ষর ঠিক দেখাচ্ছে কি না — ডাউনলোডের পর ছবিটি বড় করে আবার দেখুন।</li>\n<li>মুকুটচিহ্নের উপাদান থাকলে ডাউনলোডে ওয়াটারমার্ক/পেমেন্ট আসছে কি না।</li>\n<li>ডিজাইনটি Canva-তে সংরক্ষিত থাকে — পরে দাম/তারিখ বদলে আবার ডাউনলোড করা যায়, তাই প্রতিবার নতুন করে বানাতে হয় না।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. Canva দিয়ে পোস্টার বানাতে কি টাকা লাগে?</summary><p>ফ্রি অ্যাকাউন্ট ও মুকুটচিহ্ন ছাড়া টেমপ্লেট/উপাদান ব্যবহার করলে সাধারণত টাকা লাগে না। মুকুটচিহ্নের উপাদান Pro/পেইড — ফ্রি অ্যাকাউন্টে সেগুলো ব্যবহার করলে ডাউনলোডে পেমেন্ট বা ওয়াটারমার্ক আসতে পারে।</p></details>\n<details><summary>২. Canva-তে বাংলা লেখা ভেঙে গেলে কী করব?</summary><p>বাংলা সমর্থন করে এমন ফন্ট বেছে নিন এবং যুক্তাক্ষর ঠিক দেখাচ্ছে কি না জুম করে যাচাই করুন। অক্ষর ভাঙা বা বাক্সের মতো দেখালে ফন্ট বদলে আবার পরীক্ষা করুন।</p></details>\n<details><summary>৩. ফেসবুক পোস্টের জন্য কোন সাইজ নেব?</summary><p>সাধারণ ফেসবুক পোস্টের জন্য বর্গাকার 1080×1080 পিক্সেল ভালো কাজ করে; স্টোরির জন্য 1080×1920। Create a design থেকে সংশ্লিষ্ট সাইজ বা Custom size বেছে নিন।</p></details>\n<details><summary>৪. প্রিন্টের জন্য কোন ফরম্যাটে ডাউনলোড করব?</summary><p>Share → Download থেকে PDF Print বাছাই করুন। প্রিন্টের দোকান crop marks and bleed চাইলে সেই অপশন চালু করুন এবং ব্যানারের মাপ আগে দোকান থেকে জেনে নিন।</p></details>\n<details><summary>৫. নিজের দোকানের ছবি কীভাবে বসাব?</summary><p>Uploads থেকে ছবি আপলোড করে পোস্টারে বসান, আকার ও ক্রপ ঠিক করুন। পরিষ্কার ছবি ব্যবহার করুন — ঝাপসা ছবি বড় পোস্টারে আরও খারাপ দেখাবে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/google-maps-dokan-jog-korar-niyom/\">Google Maps-এ দোকান যোগ করার নিয়ম</a></li><li><a href=\"/blogs/facebook-page-name-poriborton-niyom/\">Facebook পেজের নাম পরিবর্তনের নিয়ম</a></li><li><a href=\"/blogs/gemini-diye-chobi-edit-tutorial/\">Gemini দিয়ে ছবি এডিট টিউটোরিয়াল</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Canva অফিসিয়াল — <a href=\"https://www.canva.com/create/posters/\">Online Poster Maker</a> (টেমপ্লেট থেকে শুরু, ড্র্যাগ-অ্যান্ড-ড্রপ এডিটর, PDF/JPG/PNG ডাউনলোড); যাচাই করা হয়েছে ২১ ডিসেম্বর ২০২৬। ফ্রি/Pro সুবিধা ও টেমপ্লেটের শর্ত Canva-র প্ল্যান অনুযায়ী বদলাতে পারে — ডাউনলোডের আগে মুকুটচিহ্ন ও শর্ত দেখে নিন।</em></p>", "cover_image": "blogs/uploads/111-canva-poster-cover.webp", "cover_alt": "Canva দিয়ে দোকানের পোস্টার বানানোর গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Canva দিয়ে দোকানের পোস্টার বানানো | Repdoc", "meta_desc": "Canva দিয়ে দোকানের পোস্টার ও ব্যানার বানানোর নিয়ম: টেমপ্লেট, বাংলা লেখা, ছবি বসানো, ফেসবুক সাইজ, PDF Print ডাউনলোড ও প্রিন্ট টিপস জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "Canva, পোস্টার বানানো, ব্যানার ডিজাইন, দোকানের অফার, ফেসবুক পোস্ট", "related": ["google-maps-dokan-jog-korar-niyom", "facebook-page-name-poriborton-niyom", "gemini-diye-chobi-edit-tutorial"]}]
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
