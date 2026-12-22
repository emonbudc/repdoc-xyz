<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 16:00 sonod qr jachai 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot16') { http_response_code(404); exit('Not found'); }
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
[{"slug": "nagorik-sonod-online-jachai-qr-niyom", "title": "নাগরিক সনদ অনলাইনে QR কোড দিয়ে যাচাই করার নিয়ম", "excerpt": "নাগরিক সনদের QR কোড মোবাইলে স্ক্যান করে আসল কি না যাচাইয়ের ধাপ, কোন তথ্য মিলিয়ে দেখবেন, QR কাজ না করলে করণীয় ও ভুয়া সনদ চেনার উপায়।", "content_html": "<p>চাকরি, ভর্তি, ব্যাংক বা পাসপোর্টের কাজে নাগরিক সনদ জমা দিলে প্রতিষ্ঠান অনেক সময় সনদটি <strong>আসল কি না যাচাই</strong> করতে চায়। অনলাইন ব্যবস্থায় ইস্যু করা সনদে সাধারণত <strong>QR কোড</strong> থাকে — মোবাইলে স্ক্যান করলেই যাচাইয়ের লিংক খোলে। এই গাইডে QR স্ক্যান করে যাচাইয়ের ধাপ, যাচাইয়ে কী মিলিয়ে দেখবেন, QR কাজ না করলে করণীয় এবং ভুয়া সনদ চেনার উপায় সাজানো হয়েছে।</p>\n<h2>কোন সনদে QR কোড থাকে</h2>\n<ul>\n<li><strong>অনলাইন পোর্টাল থেকে ইস্যু করা সনদে</strong> — যেমন <a href=\"https://prottoyon.gov.bd/faq\">প্রত্যয়ন (prottoyon.gov.bd)</a> ব্যবস্থায় আবেদন অনুমোদনের পর তৈরি সনদে QR/যাচাইয়ের ব্যবস্থা থাকতে পারে। কোন সনদে কী থাকবে, তা ইস্যুকারী কার্যালয় ও ব্যবস্থার ওপর নির্ভর করে।</li>\n<li><strong>শুধু হাতে লেখা/সিল-স্বাক্ষরের কাগজের সনদে</strong> QR নাও থাকতে পারে — সেক্ষেত্রে যাচাই হয় ইস্যুকারী কার্যালয়ে যোগাযোগ করে।</li>\n<li>সনদ পাওয়ার নিয়ম জানতে দেখুন: <a href=\"/blogs/nagorik-sonod-charitrik-sonod-pawar-niyom/\">নাগরিক ও চারিত্রিক সনদ পাওয়ার নিয়ম</a>।</li>\n</ul>\n<h2>মোবাইলে QR স্ক্যান করে যাচাইয়ের ধাপ</h2>\n<ol>\n<li>মোবাইলের <strong>ক্যামেরা</strong> খুলে সনদের QR কোডের দিকে ধরুন। অনেক ফোনে ক্যামেরা নিজেই লিংক চিনে উপরে দেখায়; না এলে ফোনের নিজস্ব <strong>QR স্ক্যানার</strong> অপশন ব্যবহার করুন — অপরিচিত অ্যাপ ইনস্টল করার দরকার নেই।</li>\n<li>লিংক খোলার <strong>আগে ঠিকানাটি দেখুন</strong> — সরকারি যাচাইয়ের লিংক সাধারণত সংশ্লিষ্ট <strong>.gov.bd</strong> ডোমেইনের হয়। সন্দেহজনক/অচেনা ডোমেইন হলে লিংক খুলবেন না, কার্যালয়ে যাচাই করুন।</li>\n<li>লিংক খুললে যাচাইয়ের পেজে সনদের তথ্য দেখানোর কথা — <strong>নাম, সনদের ধরন/নম্বর, ইস্যুকারী কার্যালয় ও তারিখ</strong> কাগজের সনদের সঙ্গে হুবহু মিলিয়ে দেখুন।</li>\n<li>তথ্য মিললে সনদটি ওই ব্যবস্থায় ইস্যু করা বলে ধরা যায়; <strong>একটি তথ্যও না মিললে</strong> সনদটি গ্রহণ/জমা দেওয়ার আগে ইস্যুকারী কার্যালয়ে নিশ্চিত হোন।</li>\n</ol>\n<h2>QR কাজ না করলে করণীয়</h2>\n<ul>\n<li><strong>ছবি ঝাপসা/কোড কাটা:</strong> ভালো আলোয়, কোড পুরোটা ফ্রেমে রেখে আবার চেষ্টা করুন; ফটোকপিতে QR অনেক সময় পড়া যায় না — মূল কপি বা ডিজিটাল কপি থেকে স্ক্যান করুন।</li>\n<li><strong>লিংক খুলছে না:</strong> ইন্টারনেট সংযোগ দেখুন, কিছুক্ষণ পর আবার চেষ্টা করুন। সরকারি পোর্টাল মাঝে মাঝে ধীর বা সাময়িকভাবে অনুপলব্ধ থাকতে পারে — তখন যাচাই পরে করুন, জরুরি হলে কার্যালয়ে যান।</li>\n<li><strong>QR-ই নেই:</strong> সনদ নম্বর/তারিখ নিয়ে ইস্যুকারী ইউনিয়ন পরিষদ/পৌরসভা কার্যালয়ে সরাসরি যাচাই করুন; প্রতিষ্ঠান চাইলে কার্যালয় থেকে লিখিত নিশ্চয়তা নিন।</li>\n<li>আয়ের সনদ বা একই ব্যক্তির সনদের ক্ষেত্রেও একই নীতি: <a href=\"/blogs/aay-sonod-ekoi-bekti-sonod-niyom/\">আয় সনদ ও একই ব্যক্তির সনদের নিয়ম</a>; ওয়ারিশ সনদে দেখুন <a href=\"/blogs/warish-sonod-guide/\">ওয়ারিশ সনদ গাইড</a>।</li>\n</ul>\n<h2>ভুয়া সনদ চেনার উপায়</h2>\n<ul>\n<li>QR স্ক্যানে <strong>অচেনা ওয়েবসাইট</strong> খোলে, অথবা যাচাইয়ের পেজে <strong>টাকা/PIN/OTP</strong> চাওয়া হয় — সরকারি যাচাইয়ে এসব লাগে না; সঙ্গে সঙ্গে বন্ধ করুন।</li>\n<li>যাচাইয়ের পেজের তথ্যের সঙ্গে কাগজের <strong>নাম/নম্বর/তারিখ মেলে না</strong>, বা পেজে সনদের কোনো রেকর্ডই দেখায় না।</li>\n<li>সনদে <strong>ইস্যুকারী কার্যালয়ের নাম, সিল, স্বাক্ষর ও তারিখ</strong> অস্পষ্ট বা অনুপস্থিত; বানান ও ঠিকানায় অসঙ্গতি।</li>\n<li>দালালের মাধ্যমে, কার্যালয়ে না গিয়ে পাওয়া সনদ — ভুয়া সনদ ব্যবহারে আইনি ঝামেলা হতে পারে, তাই সন্দেহ হলে নিজে কার্যালয়ে যাচাই করুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. নাগরিক সনদের QR কোড কীভাবে যাচাই করব?</summary><p>মোবাইলের ক্যামেরা/QR স্ক্যানার দিয়ে কোডটি স্ক্যান করুন, লিংকের ডোমেইন .gov.bd কি না দেখুন, তারপর যাচাইয়ের পেজের নাম, সনদ নম্বর, কার্যালয় ও তারিখ কাগজের সনদের সঙ্গে মিলিয়ে দেখুন।</p></details>\n<details><summary>২. সব নাগরিক সনদেই কি QR থাকে?</summary><p>না। অনলাইন ব্যবস্থায় ইস্যু করা সনদে QR থাকতে পারে, কিন্তু শুধু কাগজে সিল-স্বাক্ষরে দেওয়া সনদে নাও থাকতে পারে। QR না থাকলে ইস্যুকারী কার্যালয়ে যাচাই করতে হয়।</p></details>\n<details><summary>৩. QR স্ক্যানে অচেনা ওয়েবসাইট খুললে কী করব?</summary><p>লিংকটি ব্যবহার করবেন না এবং কোনো তথ্য/টাকা দেবেন না। সনদটি নিয়ে ইস্যুকারী কার্যালয়ে সরাসরি যাচাই করুন — ভুয়া QR দিয়ে প্রতারণার চেষ্টা হতে পারে।</p></details>\n<details><summary>৪. যাচাইয়ের লিংক না খুললে কি সনদটি ভুয়া?</summary><p>সবসময় নয়। পোর্টাল সাময়িকভাবে ধীর/অনুপলব্ধ থাকতে পারে, আবার ফটোকপির ঝাপসা QR-ও পড়া যায় না। মূল/ডিজিটাল কপি থেকে আবার চেষ্টা করুন; তবু না হলে কার্যালয়ে যাচাই করুন।</p></details>\n<details><summary>৫. প্রতিষ্ঠান সনদ যাচাই চাইলে আমি কী দেব?</summary><p>মূল সনদ বা স্পষ্ট ডিজিটাল কপি দিন যাতে QR স্ক্যান করা যায়। QR না থাকলে সনদ নম্বর ও ইস্যুকারী কার্যালয়ের তথ্য দিন, যাতে প্রতিষ্ঠান কার্যালয়ে যাচাই করতে পারে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/nagorik-sonod-charitrik-sonod-pawar-niyom/\">নাগরিক ও চারিত্রিক সনদ পাওয়ার নিয়ম</a></li><li><a href=\"/blogs/aay-sonod-ekoi-bekti-sonod-niyom/\">আয় সনদ ও একই ব্যক্তির সনদের নিয়ম</a></li><li><a href=\"/blogs/warish-sonod-guide/\">ওয়ারিশ সনদ গাইড</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: প্রত্যয়ন পোর্টাল — <a href=\"https://prottoyon.gov.bd/faq\">prottoyon.gov.bd/faq</a> (অনলাইন সনদ আবেদন ও যাচাইয়ের সরকারি ব্যবস্থা); যাচাই করা হয়েছে ২২ ডিসেম্বর ২০২৬। কোন সনদে QR থাকবে এবং যাচাইয়ের পেজে কী তথ্য দেখাবে, তা ইস্যুকারী কার্যালয় ও ব্যবস্থাভেদে বদলাতে পারে — চূড়ান্ত নিশ্চয়তার জন্য ইস্যুকারী কার্যালয়ই ভরসা।</em></p>\n", "cover_image": "blogs/uploads/126-sonod-qr-jachai-cover.webp", "cover_alt": "নাগরিক সনদ QR যাচাই গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "নাগরিক সনদ QR কোড দিয়ে যাচাই করার নিয়ম | Repdoc", "meta_desc": "নাগরিক সনদের QR কোড স্ক্যান করে অনলাইনে যাচাইয়ের ধাপ, তথ্য মেলানোর নিয়ম, QR কাজ না করলে করণীয় ও ভুয়া সনদ চেনার উপায় জানুন।", "official_topic": "prottoyon", "related_tool_label": "", "related_tool_url": "", "tags": "নাগরিক সনদ যাচাই, QR কোড, সনদ যাচাই, প্রত্যয়ন", "related": ["nagorik-sonod-charitrik-sonod-pawar-niyom", "aay-sonod-ekoi-bekti-sonod-niyom", "warish-sonod-guide"]}]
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
