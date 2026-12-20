<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 13:00 dolile vul songshodhon 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot13') { http_response_code(404); exit('Not found'); }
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
[{"slug": "dolile-vul-songshodhon-dolil-niyom", "title": "দলিলে ভুল থাকলে ভ্রম সংশোধন দলিল করার নিয়ম", "excerpt": "দলিলে নাম, দাগ বা পরিমাণে ভুল থাকলে ভ্রম সংশোধন দলিলে ঠিক করার ধাপ, কার উপস্থিতি লাগে, খরচ যাচাই ও বিক্রেতা না থাকলে করণীয়।", "content_html": "<p>জমির দলিল রেজিস্ট্রির পর নামের বানান, দাগ নম্বর, খতিয়ান, মৌজা, চৌহদ্দি বা পরিমাণে ভুল ধরা পড়লে নামজারি আটকে যেতে পারে। এমন করণিক বা অনিচ্ছাকৃত ভুল ঠিক করার পরিচিত পথ হলো <strong>ভ্রম সংশোধন দলিল</strong> — মূল দলিলের মৌলিক বিষয় বা স্বত্ব বদল না করে আগের দলিলের ভুল সংশোধন করে নতুন সম্পূরক দলিল রেজিস্ট্রি করা হয়। এই গাইডে কোন ভুল এই পথে ঠিক হয়, কার উপস্থিতি লাগে, সাব-রেজিস্ট্রি অফিসের ধাপ, খরচ যাচাই এবং বিক্রেতা না থাকলে করণীয় সরকারি সূত্র যাচাই করে সাজানো হয়েছে। এটি সাধারণ তথ্য, আইনি পরামর্শ নয় — নিজের ক্ষেত্রে সাব-রেজিস্ট্রার বা আইনজীবীর পরামর্শ নিন।</p>\n<h2>কোন ভুল ভ্রম সংশোধন দলিলে ঠিক হয়</h2>\n<ul>\n<li>নাম, পিতার নাম বা ঠিকানার বানানগত ভুল।</li>\n<li>দাগ নম্বর, খতিয়ান নম্বর, মৌজার নাম বা চৌহদ্দিতে লেখার ভুল।</li>\n<li>জমির পরিমাণ বা তফসিলে করণিক ভুল, যেখানে সংশোধনে মূল লেনদেনের স্বত্ব বদলায় না।</li>\n</ul>\n<p>মনে রাখবেন, ভ্রম সংশোধন দিয়ে সম্পত্তির মালিকানা, ক্রেতা-বিক্রেতা বা মূল শর্ত বদলে ফেলা যায় না। ভুলটি মৌলিক হলে বা অন্য পক্ষ ভুল মানতে রাজি না হলে আদালতের পথ লাগতে পারে — সে ক্ষেত্রে আইনজীবীর পরামর্শ ছাড়া এগোবেন না। খতিয়ানে নামের ভুল হলে পথ আলাদা; দেখুন <a href=\"/blogs/khotiane-nam-bhul-songshodhon-mis-case-guide/\">খতিয়ানে নাম ভুল সংশোধন (মিস কেস) গাইড</a>।</p>\n<h2>কার উপস্থিতি ও সম্মতি লাগে</h2>\n<ul>\n<li>সাধারণত মূল দলিলের <strong>দাতা (বিক্রেতা) ও গ্রহীতা (ক্রেতা) দুই পক্ষেরই</strong> সম্মতি ও উপস্থিতি লাগে, কারণ সংশোধন দলিল দুই পক্ষ মিলে সম্পাদন করেন।</li>\n<li>দুই পক্ষের জাতীয় পরিচয়পত্র, ছবি এবং মূল দলিল বা তার সার্টিফায়েড নকল সঙ্গে রাখুন।</li>\n<li>সাক্ষী লাগতে পারে — অফিসভেদে চাহিদা বদলাতে পারে, যাওয়ার আগে সংশ্লিষ্ট সাব-রেজিস্ট্রি অফিসে জেনে নিন।</li>\n</ul>\n<h2>সাব-রেজিস্ট্রি অফিসে ধাপে ধাপে</h2>\n<ol>\n<li><strong>ভুল চিহ্নিত করুন:</strong> মূল দলিল, খতিয়ান ও নামজারির কাগজ পাশাপাশি রেখে কোন তথ্য ভুল এবং সঠিক তথ্য কী, তা লিখে নিন।</li>\n<li><strong>অফিসে যাচাই:</strong> যে সাব-রেজিস্ট্রি অফিসে মূল দলিল রেজিস্ট্রি হয়েছিল, সেখানে গিয়ে ভুলটি ভ্রম সংশোধনে হবে কিনা এবং কী কী কাগজ লাগবে জেনে নিন।</li>\n<li><strong>সংশোধন দলিল লেখা:</strong> দলিল লেখকের মাধ্যমে মূল দলিলের নম্বর, তারিখ ও ভুল-সঠিক তথ্য স্পষ্ট উল্লেখ করে খসড়া তৈরি করুন; সইয়ের আগে প্রতিটি তথ্য মিলিয়ে পড়ুন।</li>\n<li><strong>রেজিস্ট্রি:</strong> নির্ধারিত দিনে দুই পক্ষ উপস্থিত হয়ে ফি জমা দিয়ে দলিল রেজিস্ট্রি করুন। রেজিস্ট্রেশন বিধিমালা অনুযায়ী মূল দলিল যে রেজিস্টার বহিতে নকল করা হয়েছে, তার মার্জিনে সংশোধনের টীকা লেখার বিধান রয়েছে।</li>\n<li><strong>পরের ধাপ:</strong> সংশোধন দলিলের নকল সংগ্রহ করে নামজারি বা অন্য কাজে মূল দলিলের সঙ্গে জমা দিন। রেজিস্ট্রির পরের করণীয় দেখুন <a href=\"/blogs/registryr-por-koroniyo/\">রেজিস্ট্রির পর করণীয় গাইডে</a>।</li>\n</ol>\n<h2>খরচ: যাচাই করে জানুন</h2>\n<p>ভ্রম সংশোধন দলিলে সাধারণত নির্ধারিত হারে স্ট্যাম্প শুল্ক ও রেজিস্ট্রেশন ফি লাগে; বিভিন্ন সাব-রেজিস্ট্রি অফিসের সরকারি সিটিজেন চার্টারে ভ্রম সংশোধনের জন্য নির্ধারিত স্ট্যাম্প শুল্কের উল্লেখ আছে। তবে হার সময়ে সময়ে বদলাতে পারে এবং দলিলের পৃষ্ঠা অনুযায়ী নকল ফি যোগ হতে পারে, তাই <strong>টাকা জমা দেওয়ার আগে সংশ্লিষ্ট অফিসের হালনাগাদ চার্টার দেখে মোট খরচ নিশ্চিত করুন</strong> এবং রসিদ সংগ্রহ করুন। সাধারণ রেজিস্ট্রি খরচের ধারণা পেতে দেখুন <a href=\"/blogs/jomi-registry-khoroch-hishab-guide/\">জমি রেজিস্ট্রি খরচের হিসাব গাইড</a>।</p>\n<h2>বিক্রেতা মারা গেলে বা রাজি না হলে</h2>\n<ul>\n<li>দাতা বা গ্রহীতা মারা গেলে ওয়ারিশদের দিয়ে সংশোধন দলিল করানো নিয়ে আইনি জটিলতা তৈরি হতে পারে — ভূমি অফিসের সরকারি নোটেও এই জটিলতার কথা উল্লেখ আছে। এ ক্ষেত্রে নিজে সিদ্ধান্ত না নিয়ে আইনজীবী ও সাব-রেজিস্ট্রারের পরামর্শ নিন।</li>\n<li>অন্য পক্ষ রাজি না হলে বা প্রতারণার অভিযোগ থাকলে দেওয়ানি আদালতে দলিল সংশোধনের মামলার পথ থাকতে পারে; সময়সীমা ও প্রমাণ গুরুত্বপূর্ণ, তাই দেরি না করে আইনি পরামর্শ নিন।</li>\n<li>নামজারি আটকে থাকলে ভূমি অফিসে লিখিতভাবে জানিয়ে কোন কাগজে আপত্তি তা জেনে নিন, যাতে সঠিক পথে এগোনো যায়।</li>\n</ul>\n<h2>সতর্কতা</h2>\n<ul>\n<li>সংশোধন দলিলে নতুন ভুল ঢুকলে আবার সংশোধন লাগবে — দাগ, খতিয়ান, পরিমাণ ও নাম অক্ষরে অক্ষরে মিলিয়ে তবেই সই করুন।</li>\n<li>মূল দলিল হারিয়ে গেলে আগে সার্টিফায়েড নকল তুলুন; নকল তোলার নিয়ম জানতে সম্পর্কিত গাইড দেখুন।</li>\n<li>কারো কথায় অতিরিক্ত টাকা দেবেন না; সরকারি ফি অফিসের চার্টার অনুযায়ী জমা দিয়ে রসিদ নিন। Repdoc বা কোনো প্রতিষ্ঠানের কেউ আপনার PIN বা OTP চাইবে না।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ভ্রম সংশোধন দলিল কাকে বলে?</summary><p>আগের রেজিস্ট্রিকৃত দলিলের করণিক ভুল, মূল স্বত্ব না বদলে, সংশোধন করে যে সম্পূরক দলিল রেজিস্ট্রি করা হয় তাকেই ভ্রম সংশোধন দলিল বলে।</p></details>\n<details><summary>২. বিক্রেতা ছাড়া কি সংশোধন দলিল হয়?</summary><p>সাধারণত দুই পক্ষের সম্মতি ও উপস্থিতি লাগে। বিক্রেতা মারা গেলে বা রাজি না হলে আইনি জটিলতা থাকে — সাব-রেজিস্ট্রার ও আইনজীবীর পরামর্শ নিন।</p></details>\n<details><summary>৩. খরচ কত লাগবে?</summary><p>নির্ধারিত স্ট্যাম্প শুল্ক ও রেজিস্ট্রেশন ফি লাগে, হার বদলাতে পারে। সংশ্লিষ্ট সাব-রেজিস্ট্রি অফিসের হালনাগাদ সিটিজেন চার্টার দেখে টাকা জমা দিন ও রসিদ নিন।</p></details>\n<details><summary>৪. সংশোধনের পর নামজারি হবে কি?</summary><p>সংশোধন দলিলের নকল মূল দলিলের সঙ্গে জমা দিলে নামজারির আপত্তি সাধারণত দূর হয়, তবে চূড়ান্ত সিদ্ধান্ত ভূমি অফিসের যাচাইয়ের ওপর নির্ভর করে।</p></details>\n<details><summary>৫. দলিলের মালিকানা বদলাতে কি ভ্রম সংশোধন চলে?</summary><p>না। মালিকানা বা মূল শর্ত বদলাতে হলে নতুন হস্তান্তর দলিল বা আদালতের আদেশ লাগতে পারে; ভ্রম সংশোধন শুধু করণিক ভুলের জন্য।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/khotiane-nam-bhul-songshodhon-mis-case-guide/\">খতিয়ানে নাম ভুল সংশোধন (মিস কেস) গাইড</a></li><li><a href=\"/blogs/saf-kobla-dolil-guide/\">সাফ-কবলা দলিল গাইড</a></li><li><a href=\"/blogs/jomi-registry-khoroch-hishab-guide/\">জমি রেজিস্ট্রি খরচের হিসাব</a></li><li><a href=\"/blogs/registryr-por-koroniyo/\">রেজিস্ট্রির পর করণীয়</a></li><li><a href=\"/blogs/category/land-deeds/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: সাব-রেজিস্ট্রি অফিসের সরকারি সিটিজেন চার্টার (ভ্রম সংশোধনের নির্ধারিত স্ট্যাম্প শুল্ক) ও ভূমি অফিসের সরকারি নোট (নামজারিতে তফসিল ভুলে ভ্রম সংশোধনের পরামর্শ ও ওয়ারিশ জটিলতা); যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬। ফি-র হার ও কাগজের চাহিদা অফিসভেদে বদলাতে পারে — জমা দেওয়ার আগে সংশ্লিষ্ট অফিসে নিশ্চিত করুন।</em></p>", "cover_image": "blogs/uploads/89-dolile-vul-songshodhon-cover.webp", "cover_alt": "দলিলে ভুল সংশোধন গাইডের কভার", "cat": "land-deeds", "status": "published", "featured": 0, "meta_title": "দলিলে ভুল থাকলে ভ্রম সংশোধন দলিল করার নিয়ম | Repdoc", "meta_desc": "ভ্রম সংশোধন দলিলে কোন ভুল ঠিক হয়, কার উপস্থিতি লাগে, সাব-রেজিস্ট্রি অফিসের ধাপ, খরচ যাচাই ও বিক্রেতা না থাকলে করণীয় জানুন।", "official_topic": "land", "related_tool_label": "", "related_tool_url": "", "tags": "ভ্রম সংশোধন দলিল, দলিলে ভুল, সাব-রেজিস্ট্রি, জমি", "related": ["khotiane-nam-bhul-songshodhon-mis-case-guide", "saf-kobla-dolil-guide", "jomi-registry-khoroch-hishab-guide", "registryr-por-koroniyo"]}]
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
