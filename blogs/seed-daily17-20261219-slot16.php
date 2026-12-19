<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 16:00 jatiyo joruri seba 999 333 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot16') { http_response_code(404); exit('Not found'); }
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
[{"slug": "jatiyo-joruri-seba-999-333-niyom", "title": "জাতীয় জরুরি সেবা ৯৯৯ ও সরকারি তথ্য সেবা ৩৩৩ ব্যবহারের নিয়ম", "excerpt": "বিপদে ৯৯৯ (পুলিশ, ফায়ার সার্ভিস, অ্যাম্বুলেন্স — বিনা মূল্যে, ২৪ ঘণ্টা) আর সরকারি তথ্য-অভিযোগে ৩৩৩: কোন পরিস্থিতিতে কোন নম্বর, ফোনে কী বলবেন, ভুয়া কলের সতর্কতা।", "content_html": "<p>রাত-বিরাতে দুর্ঘটনা, আগুন, চুরি-ডাকাতি বা হঠাৎ অসুস্থতা — গ্রামে হোক বা শহরে, দুটি নম্বর মনে রাখলেই বেশিরভাগ জরুরি ও সরকারি তথ্যের দরকার মেটে: <strong>৯৯৯ (জাতীয় জরুরি সেবা)</strong> আর <strong>৩৩৩ (সরকারি তথ্য ও সেবা)</strong>। কোন পরিস্থিতিতে কোন নম্বরে ফোন করবেন, ফোনে কী কী তথ্য বলতে হবে আর ভুয়া কল কেন বিপজ্জনক — এই গাইডে সহজ করে সাজানো হলো।</p>\n<h2>৯৯৯: জাতীয় জরুরি সেবা — কখন ফোন করবেন</h2>\n<p>বাংলাদেশ জাতীয় তথ্য বাতায়ন অনুযায়ী ৯৯৯ দেশের জাতীয় জরুরি সেবা নম্বর; পুলিশের অধীনে পরিচালিত এই কল সেন্টারে ফোন করে <strong>পুলিশ, ফায়ার সার্ভিস ও অ্যাম্বুলেন্স</strong> সেবা কিংবা এ-সংক্রান্ত তথ্য পাওয়া যায়। দিনরাত ২৪ ঘণ্টা চালু, যেকোনো ফোন থেকে বিনা মূল্যে কল করা যায়।</p>\n<ul>\n<li><strong>পুলিশি জরুরি:</strong> চুরি, ডাকাতি, ছিনতাই, মারামারি, নারী-শিশু নির্যাতনের ঘটনা ঘটতে দেখলে বা নিজে বিপদে পড়লে।</li>\n<li><strong>ফায়ার সার্ভিস:</strong> বাসা-দোকানে আগুন, গ্যাস লিক, দুর্ঘটনায় আটকে পড়া মানুষ উদ্ধার।</li>\n<li><strong>অ্যাম্বুলেন্স:</strong> দুর্ঘটনায় আহত বা গুরুতর অসুস্থ রোগীকে হাসপাতালে নিতে। মনে রাখুন, ৯৯৯-এ কল বিনা মূল্যে হলেও অ্যাম্বুলেন্সের ভাড়া সাধারণত সেবাদাতা প্রতিষ্ঠান অনুযায়ী দিতে হয় — অপারেটরের কাছে আগেই জেনে নিন।</li>\n</ul>\n<h2>৯৯৯-এ ফোন করার ধাপ: কী বলবেন</h2>\n<ol>\n<li>যেকোনো মোবাইল বা ল্যান্ডফোন থেকে <strong>999</strong> ডায়াল করুন।</li>\n<li>প্রথমেই বলুন <strong>কী ঘটেছে</strong> এবং কোন সেবা দরকার (পুলিশ/ফায়ার/অ্যাম্বুলেন্স)।</li>\n<li><strong>সঠিক ঠিকানা/অবস্থান</strong> বলুন: জেলা, উপজেলা, ইউনিয়ন/ওয়ার্ড, গ্রাম বা মহল্লা, কাছের পরিচিত জায়গা (বাজার, স্কুল, মসজিদ, বড় রাস্তা)। সেবা দ্রুত পৌঁছানো সবচেয়ে বেশি নির্ভর করে এই তথ্যের ওপর।</li>\n<li>কতজন আহত বা বিপদে আছেন, ঘটনা এখনো চলছে কি না — অপারেটরের প্রশ্নের উত্তর শান্তভাবে দিন।</li>\n<li>নিজের নাম ও যে নম্বর থেকে ফোন করছেন সেটি সচল রাখুন, যাতে সেবাদাতা দল প্রয়োজনে আবার যোগাযোগ করতে পারে। অপারেটর না বলা পর্যন্ত লাইন কাটবেন না।</li>\n</ol>\n<h2>৩৩৩: সরকারি তথ্য, সেবা ও অভিযোগ</h2>\n<p>জরুরি নয়, কিন্তু সরকারি সেবা নিয়ে তথ্য বা অভিযোগ দরকার — তখন ৩৩৩। জাতীয় হেল্পলাইন ৩৩৩ থেকে সরকারি সেবা পাওয়ার পদ্ধতি, বিভিন্ন জেলা-উপজেলার তথ্য, সরকারি কর্মকর্তাদের যোগাযোগের তথ্য জানা যায়; সামাজিক সমস্যার প্রতিকারে জেলা প্রশাসক ও উপজেলা নির্বাহী অফিসারের কাছে অভিযোগও পৌঁছে দেওয়া হয়। যেকোনো মোবাইল থেকে 333 ডায়াল করা যায়; টেলিফোন বা বিদেশ থেকে লং কোড <strong>09666789333</strong>। কল চার্জ অপারেটর ও সময় অনুযায়ী বদলাতে পারে, তাই কল শুরুর ঘোষণা শুনে নিন।</p>\n<ul>\n<li><strong>তথ্য:</strong> কোন সেবা কোথায়, কী কাগজে পাওয়া যায়; অফিস ও কর্মকর্তার যোগাযোগ।</li>\n<li><strong>অভিযোগ/প্রতিকার:</strong> বাল্যবিবাহ, মাদক, ইভটিজিংসহ সামাজিক সমস্যায় প্রশাসনের হস্তক্ষেপ চাইতে।</li>\n<li><strong>দুর্যোগে সহায়তা:</strong> বন্যা-ঝড়ে জেলা/উপজেলা প্রশাসনের সহায়তা চাইতে।</li>\n</ul>\n<p>তবে প্রাণঘাতী জরুরি পরিস্থিতিতে ৩৩৩ নয় — সরাসরি ৯৯৯-এ ফোন করুন।</p>\n<h2>কোনটা কখন: এক নজরে</h2>\n<ul>\n<li><strong>আগুন, দুর্ঘটনা, অপরাধ ঘটছে, রোগী গুরুতর</strong> → ৯৯৯ (বিনা মূল্যে, ২৪ ঘণ্টা)।</li>\n<li><strong>সরকারি সেবার তথ্য, কর্মকর্তার নম্বর, সামাজিক সমস্যার অভিযোগ</strong> → ৩৩৩।</li>\n<li><strong>ভূমি সেবার অভিযোগ</strong> হলে আলাদা হটলাইনও আছে — দেখুন <a href=\"/blogs/bhumi-seba-hotline-obhijog-niyom/\">ভূমি সেবা হটলাইনে অভিযোগের নিয়ম</a>।</li>\n<li><strong>গ্রামের ছোটখাটো বিরোধ</strong> মীমাংসায় দেখুন <a href=\"/blogs/gram-adalat-obhijog-korar-niyom/\">গ্রাম আদালতে অভিযোগ করার নিয়ম</a>।</li>\n</ul>\n<h2>সতর্কতা: ভুয়া কল ও প্রতারণা</h2>\n<ul>\n<li>মজা করে বা ভুয়া তথ্য দিয়ে ৯৯৯/৩৩৩-এ কল করবেন না — এতে প্রকৃত বিপদে থাকা মানুষের সেবা দেরি হয় এবং ভুয়া কল আইনত দণ্ডনীয় হতে পারে। শিশুদের নম্বর দুটি শেখানোর সময় এই কথাটাও শেখান।</li>\n<li>৯৯৯ বা ৩৩৩-এর নাম করে কেউ টাকা, OTP বা PIN চাইলে দেবেন না — সরকারি জরুরি সেবা থেকে এমন কিছু চাওয়া হয় না।</li>\n<li>নম্বর দুটি নিজের ও পরিবারের ফোনে সেভ করে রাখুন এবং বাসার বয়স্কদেরও জানিয়ে রাখুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ৯৯৯-এ কল করতে কি টাকা লাগে?</summary><p>না। জাতীয় তথ্য বাতায়ন অনুযায়ী যেকোনো ফোন থেকে বিনা মূল্যে ৯৯৯-এ কল করা যায়, সেবাটি দিনরাত ২৪ ঘণ্টা চালু। তবে অ্যাম্বুলেন্স নিলে তার ভাড়া সেবাদাতা অনুযায়ী দিতে হতে পারে।</p></details>\n<details><summary>২. ৯৯৯ আর ৩৩৩-এর পার্থক্য কী?</summary><p>৯৯৯ জরুরি সেবার জন্য — পুলিশ, ফায়ার সার্ভিস, অ্যাম্বুলেন্স। ৩৩৩ সরকারি তথ্য, সেবা পাওয়ার পদ্ধতি ও সামাজিক সমস্যার অভিযোগের জন্য। প্রাণঘাতী বিপদে সবসময় ৯৯৯।</p></details>\n<details><summary>৩. বিদেশ থেকে ৩৩৩-এ কল করা যাবে?</summary><p>হ্যাঁ, টেলিফোন বা বিদেশ থেকে লং কোড 09666789333 নম্বরে কল করা যায়। দেশের ভেতরে যেকোনো মোবাইল থেকে শুধু 333 ডায়াল করলেই হবে।</p></details>\n<details><summary>৪. ৯৯৯-এ ফোন করে কী তথ্য দিতে হবে?</summary><p>কী ঘটেছে, কোন সেবা দরকার, ঘটনাস্থলের সঠিক ঠিকানা (জেলা-উপজেলা-গ্রাম/মহল্লা ও কাছের পরিচিত জায়গা), কতজন বিপদে আছেন এবং নিজের সচল মোবাইল নম্বর। অপারেটরের প্রশ্নের উত্তর দিয়ে লাইন সচল রাখুন।</p></details>\n<details><summary>৫. ইউনিয়ন পরিষদের সনদ বা সেবার তথ্য ৩৩৩-এ পাওয়া যাবে?</summary><p>সরকারি সেবা পাওয়ার পদ্ধতি ও সংশ্লিষ্ট কর্মকর্তার যোগাযোগের তথ্য ৩৩৩ থেকে জানা যায়। সনদের বিস্তারিত নিয়ম জানতে পড়ুন <a href=\"/blogs/nagorik-sonod-charitrik-sonod-pawar-niyom/\">নাগরিক ও চারিত্রিক সনদ পাওয়ার নিয়ম</a>।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul>\n<li><a href=\"/blogs/gram-adalat-obhijog-korar-niyom/\">গ্রাম আদালতে অভিযোগ করার নিয়ম</a></li>\n<li><a href=\"/blogs/bhumi-seba-hotline-obhijog-niyom/\">ভূমি সেবা হটলাইনে অভিযোগের নিয়ম</a></li>\n<li><a href=\"/blogs/nagorik-sonod-charitrik-sonod-pawar-niyom/\">নাগরিক ও চারিত্রিক সনদ পাওয়ার নিয়ম</a></li>\n<li><a href=\"/blogs/category/sarkari-seba/\">সরকারি সেবা ক্যাটাগরির সব গাইড</a></li>\n</ul>\n<p><em>তথ্য বাংলাদেশ জাতীয় তথ্য বাতায়নের জরুরি হটলাইন পাতা ও ৩৩৩-এর অফিসিয়াল ওয়েবসাইট থেকে যাচাই করা। কল চার্জ ও সেবার পরিধি সময়ে সময়ে বদলাতে পারে; সর্বশেষ তথ্যের জন্য অফিসিয়াল সূত্র দেখুন। তথ্য যাচাই: ১৯ ডিসেম্বর ২০২৬।</em></p>", "cover_image": "blogs/uploads/75-joruri-seba-cover.webp", "cover_alt": "জরুরি সেবা ৯৯৯ ও ৩৩৩ গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "জরুরি সেবা ৯৯৯ ও তথ্য সেবা ৩৩৩-এর নিয়ম | Repdoc", "meta_desc": "৯৯৯-এ পুলিশ, ফায়ার সার্ভিস ও অ্যাম্বুলেন্স বিনা মূল্যে; ৩৩৩-এ সরকারি তথ্য ও অভিযোগ। কোন পরিস্থিতিতে কোন নম্বরে ফোন করবেন ও কী বলবেন জানুন।", "official_topic": "joruri-seba", "related_tool_label": "", "related_tool_url": "", "tags": "৯৯৯, জাতীয় জরুরি সেবা, ৩৩৩, সরকারি তথ্য সেবা, জরুরি হটলাইন", "related": ["gram-adalat-obhijog-korar-niyom", "bhumi-seba-hotline-obhijog-niyom", "nagorik-sonod-charitrik-sonod-pawar-niyom"]}]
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
