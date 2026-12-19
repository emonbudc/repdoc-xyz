<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 08:00 dolil certified copy 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot08') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['land-deeds']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category land-deeds id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "dolil-certified-copy-tolar-niyom", "title": "দলিলের সার্টিফাইড কপি তোলার নিয়ম: কোথায় আবেদন, ফি ও সময়", "excerpt": "বায়া দলিলের সার্টিফাইড কপি কোথায় ও কীভাবে তুলবেন, দলিল নম্বর জানা না থাকলে করণীয়, ফি ও সময় সম্পর্কে বাস্তব ধারণা — ধাপে ধাপে গাইড।", "content_html": "<p>জমি কেনাবেচা, নামজারি কিংবা ব্যাংক ঋণের সময় প্রায়ই <strong>বায়া দলিলের সার্টিফাইড কপি</strong> চাওয়া হয়। মূল দলিল হারিয়ে গেলে, নষ্ট হলে বা আগের মালিকের কাছে থাকলে এই কপিই মালিকানার ধারাবাহিকতা প্রমাণের প্রধান ভরসা। এই গাইডে সার্টিফাইড কপি কী, কোথায় ও কীভাবে আবেদন করবেন, দলিল নম্বর-তারিখ জানা না থাকলে কী করবেন এবং ফি ও সময় সম্পর্কে বাস্তব ধারণা সাজানো হয়েছে।</p>\n<h2>সার্টিফাইড কপি কী</h2>\n<p>রেজিস্ট্রি অফিসে সংরক্ষিত মূল দলিলের রেকর্ড (ভলিউম বই) থেকে হুবহু নকল করে সংশ্লিষ্ট কর্মকর্তার সই ও সিলসহ যে কপি দেওয়া হয়, সেটাই সার্টিফাইড কপি। সাধারণ ফটোকপির সঙ্গে এর পার্থক্য হলো — এটি সরকারি রেকর্ড থেকে যাচাই করে দেওয়া হয়, তাই আদালত, ভূমি অফিস ও ব্যাংকে এটি প্রমাণ হিসেবে গ্রহণযোগ্য।</p>\n<h2>কোথায় আবেদন করবেন</h2>\n<ul>\n<li><strong>সাব-রেজিস্ট্রি অফিস:</strong> যে অফিসে দলিলটি রেজিস্ট্রি হয়েছিল, সাধারণত সেখানেই সার্টিফাইড কপির আবেদন করতে হয়।</li>\n<li><strong>জেলা রেকর্ড রুম / জেলা রেজিস্ট্রার অফিস:</strong> পুরনো দলিলের রেকর্ড অনেক ক্ষেত্রে জেলা পর্যায়ে সংরক্ষিত থাকে; সাব-রেজিস্ট্রি অফিসে না পেলে সেখানে খোঁজ নিতে হয়।</li>\n<li>কোন অফিসে যাবেন তা নির্ভর করে দলিলের সাল ও এলাকার ওপর — যাওয়ার আগে সংশ্লিষ্ট অফিসে খোঁজ নিয়ে নেওয়া ভালো।</li>\n</ul>\n<h2>আবেদনের আগে যা জানা দরকার</h2>\n<ul>\n<li>দলিল নম্বর ও রেজিস্ট্রির তারিখ/সাল</li>\n<li>দাতা ও গ্রহীতার নাম</li>\n<li>মৌজা, খতিয়ান ও দাগ নম্বর (জানা থাকলে)</li>\n<li>আবেদনকারীর জাতীয় পরিচয়পত্রের কপি</li>\n</ul>\n<p>দলিল নম্বর জানা না থাকলে হতাশ হওয়ার কিছু নেই — দাতা-গ্রহীতার নাম, মৌজা ও আনুমানিক সাল দিয়ে অফিসের সূচি (ইনডেক্স) খুঁজে দলিল শনাক্ত করা যায়। এতে সময় বেশি লাগতে পারে, তাই হাতে থাকা যেকোনো পুরনো কাগজ (খতিয়ান, নামজারির কপি, পুরনো ফটোকপি) সঙ্গে নিন।</p>\n<h2>আবেদনের ধাপ</h2>\n<ol>\n<li>সংশ্লিষ্ট সাব-রেজিস্ট্রি অফিসে গিয়ে সার্টিফাইড কপির নির্ধারিত ফরমে আবেদন করুন।</li>\n<li>দলিলের বিবরণ (নম্বর, তারিখ, পক্ষদের নাম) যতটা সম্ভব নির্ভুলভাবে লিখুন।</li>\n<li>সরকারি ফি জমা দিয়ে রসিদ সংগ্রহ করুন; রসিদে কপি পাওয়ার সম্ভাব্য তারিখ জেনে নিন।</li>\n<li>নির্ধারিত দিনে রসিদ দেখিয়ে সিল-সইসহ সার্টিফাইড কপি বুঝে নিন এবং পৃষ্ঠা সংখ্যা ও বিবরণ মিলিয়ে দেখুন।</li>\n</ol>\n<h2>ফি ও সময়</h2>\n<p>সার্টিফাইড কপির ফি সরকারি বিধি অনুযায়ী নির্ধারিত এবং দলিলের পৃষ্ঠা সংখ্যা ও খোঁজার প্রয়োজন অনুযায়ী ভিন্ন হতে পারে; সময়ও অফিস ও রেকর্ডের অবস্থাভেদে কম-বেশি হয়। নির্দিষ্ট অঙ্ক এখানে বসানো হলো না, কারণ ফি-র হার সময়ে সময়ে বদলাতে পারে — আবেদনের সময় অফিসের নোটিস বোর্ড বা দায়িত্বপ্রাপ্ত কর্মকর্তার কাছ থেকে হালনাগাদ ফি জেনে রসিদসহ পরিশোধ করুন। রসিদ ছাড়া অতিরিক্ত টাকা দেবেন না।</p>\n<h2>অনলাইনে পাওয়া যায় কি</h2>\n<p>ভূমি সেবার অনেক কিছু এখন অনলাইনে হলেও (যেমন খতিয়ান/পর্চা ও নামজারি <a href=\"https://land.gov.bd\">land.gov.bd</a> পোর্টালে), দলিলের সার্টিফাইড কপি সাধারণত সংশ্লিষ্ট রেজিস্ট্রি অফিস থেকেই সংগ্রহ করতে হয়। কোনো এলাকায় অনলাইন সুবিধা চালু থাকলে তা সংশ্লিষ্ট অফিস বা অফিসিয়াল ওয়েবসাইটে জানানো হয় — তৃতীয় পক্ষের দাবিতে ভরসা না করে অফিসিয়াল সূত্রে যাচাই করুন। ভূমি সেবা সংক্রান্ত সহায়তার জন্য সরকারি হেল্পলাইন <strong>১৬১২২</strong>-এ কল করা যায়।</p>\n<h2>সাধারণ ভুল ও সতর্কতা</h2>\n<ul>\n<li>দলিল নম্বর বা সালে ভুল থাকলে খোঁজে দেরি হয় — আবেদনের আগে কাগজ মিলিয়ে নিন।</li>\n<li>কপি হাতে পেয়ে নাম, দাগ ও পরিমাণ মূল বিবরণের সঙ্গে মিলিয়ে দেখুন; অমিল থাকলে সঙ্গে সঙ্গে অফিসে জানান।</li>\n<li>সার্টিফাইড কপি পেলেই মালিকানা নিশ্চিত হয় না — খতিয়ান, নামজারি ও দখলসহ পুরো কাগজ যাচাই করা জরুরি।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. মূল দলিল হারিয়ে গেলে কি সার্টিফাইড কপি দিয়েই কাজ চলবে?</summary><p>বেশিরভাগ ক্ষেত্রে হ্যাঁ — সার্টিফাইড কপি সরকারি রেকর্ড থেকে দেওয়া হয় বলে নামজারি, ব্যাংক ও আদালতে এটি গ্রহণযোগ্য। তবে প্রতিষ্ঠানভেদে অতিরিক্ত কাগজ চাইতে পারে।</p></details>\n<details><summary>২. দলিল নম্বর জানা না থাকলে কী করব?</summary><p>দাতা-গ্রহীতার নাম, মৌজা ও আনুমানিক সাল দিয়ে অফিসের সূচি খুঁজে দলিল শনাক্ত করা যায়। পুরনো খতিয়ান বা নামজারির কপি থাকলে খোঁজ সহজ হয়।</p></details>\n<details><summary>৩. অন্যের দলিলের সার্টিফাইড কপি তোলা যায় কি?</summary><p>রেজিস্ট্রি রেকর্ড জনসাধারণের পরিদর্শনের জন্য উন্মুক্ত থাকে, তবে আবেদনের নিয়ম ও প্রয়োজনীয় বিবরণ অফিসভেদে ভিন্ন হতে পারে — সংশ্লিষ্ট অফিসে জেনে আবেদন করুন।</p></details>\n<details><summary>৪. ফি কত এবং কত দিন লাগবে?</summary><p>ফি সরকারি বিধি অনুযায়ী ও পৃষ্ঠা সংখ্যাভেদে ভিন্ন হয়, সময়ও অফিসভেদে কম-বেশি হয়। আবেদনের সময় হালনাগাদ ফি জেনে রসিদসহ পরিশোধ করুন এবং পাওয়ার তারিখ রসিদে নিশ্চিত করুন।</p></details>\n<details><summary>৫. সার্টিফাইড কপি আর নকল দলিল কি একই?</summary><p>কথ্য ভাষায় দুটোই প্রায় একই অর্থে ব্যবহৃত হয়। অফিস থেকে সিল-সইসহ দেওয়া যাচাইকৃত কপিই সার্টিফাইড কপি; সিল ছাড়া সাধারণ নকলের আইনি মূল্য নেই।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/jomi-kenar-age-checklist-jachai/\">জমি কেনার আগে চেকলিস্ট ও যাচাই</a></li><li><a href=\"/blogs/saf-kobla-dolil-guide/\">সাফ-কবলা দলিল গাইড</a></li><li><a href=\"/blogs/bainama-dolil-guide/\">বায়নামা দলিল গাইড</a></li><li><a href=\"/blogs/jomi-registry-khoroch-hishab-guide/\">জমি রেজিস্ট্রি খরচের হিসাব</a></li><li><a href=\"/blogs/category/land-deeds/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্য যাচাই করা হয়েছে ১৯ ডিসেম্বর ২০২৬। এই লেখা সাধারণ ধারণার জন্য; সর্বশেষ সরকারি নির্দেশনা প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/67-dolil-certified-copy-cover.webp", "cover_alt": "দলিলের সার্টিফাইড কপি তোলার নিয়ম গাইডের কভার", "cat": "land-deeds", "status": "published", "featured": 0, "meta_title": "দলিলের সার্টিফাইড কপি তোলার নিয়ম: কোথায় আবেদন, ফি ও সময় | Repdoc", "meta_desc": "বায়া দলিলের সার্টিফাইড কপি সাব-রেজিস্ট্রি অফিস থেকে তোলার নিয়ম, দলিল নম্বর জানা না থাকলে করণীয়, ফি ও সময় জানুন সহজ বাংলায়।", "official_topic": "land", "related_tool_label": "", "related_tool_url": "", "tags": "সার্টিফাইড কপি, দলিল, বায়া দলিল, সাব-রেজিস্ট্রি, জমির কাগজ", "related": ["jomi-kenar-age-checklist-jachai", "saf-kobla-dolil-guide", "bainama-dolil-guide", "jomi-registry-khoroch-hishab-guide"]}]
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
$urls[] = repdoc_canonical('blogs/category/land-deeds/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
