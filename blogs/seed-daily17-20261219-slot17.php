<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 17:00 bontonnama dolil uttoradhikar 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot17') { http_response_code(404); exit('Not found'); }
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
[{"slug": "bontonnama-dolil-uttoradhikar-jomi", "title": "বণ্টননামা দলিল: উত্তরাধিকার সূত্রে জমি ভাগের নিয়ম ও খরচ", "excerpt": "ওয়ারিশদের মধ্যে জমি ভাগের বণ্টননামা দলিল রেজিস্ট্রি বাধ্যতামূলক। ওয়ারিশ সনদ থেকে রেজিস্ট্রির ধাপ, ৭৮খ ধারায় ফি ৫০০–২,০০০ টাকা ও বণ্টনের পর নামজারির নিয়ম।", "content_html": "<p>বাবা-মা বা অন্য কারও মৃত্যুর পর ওয়ারিশরা নিজেদের মধ্যে জমি ভাগ করে নিলে সেই ভাগ লিখিতভাবে যে দলিলে হয়, সেটাই <strong>বণ্টননামা (বাটোয়ারা) দলিল</strong>। মুখে মুখে ভাগ বা সাদা কাগজে লেখা বণ্টন নিয়ে পরে বিরোধ, বিক্রি ও নামজারিতে জটিলতা তৈরি হয়। এই গাইডে বণ্টননামা কখন লাগে, ওয়ারিশ নির্ধারণ, রেজিস্ট্রির ধাপ, আইনে নির্ধারিত রেজিস্ট্রেশন ফি এবং বণ্টনের পর নামজারির নিয়ম সাজানো হলো।</p>\n<h2>বণ্টননামা দলিল কী ও কখন লাগে</h2>\n<p>উত্তরাধিকার সূত্রে পাওয়া স্থাবর সম্পত্তি ওয়ারিশরা নিজ নিজ ব্যক্তিগত (ধর্মীয়) আইন অনুযায়ী ভাগ করলে সেই ভাগের দলিলই বণ্টননামা। নিবন্ধন আইন, ১৯০৮-এর <strong>১৭(১)(চ) ধারা</strong> অনুযায়ী উত্তরাধিকারের ভিত্তিতে করা এ ধরনের ভাগের দলিল <strong>বাধ্যতামূলকভাবে রেজিস্ট্রি</strong> করতে হয় (bdlaws.minlaw.gov.bd-তে প্রকাশিত আইনের পাঠ অনুযায়ী)।</p>\n<ul>\n<li><strong>কারা করবেন:</strong> সব ওয়ারিশ একসঙ্গে পক্ষ হয়ে; একজন ওয়ারিশ বাদ থাকলে পরে দাবি-বিরোধের ঝুঁকি থাকে।</li>\n<li><strong>কী ভাগ হয়:</strong> জমি, বাড়ি-ভিটা ইত্যাদি স্থাবর সম্পত্তি — কার ভাগে কোন মৌজা-দাগের কতটুকু পড়ল, তা দলিলে স্পষ্ট করে লেখা হয়।</li>\n<li><strong>কেন রেজিস্ট্রি জরুরি:</strong> রেজিস্ট্রিকৃত দলিল ছাড়া নিজের অংশ আলাদাভাবে নামজারি, বিক্রি বা ব্যাংক ঋণের কাগজে সমস্যা হতে পারে।</li>\n</ul>\n<h2>ওয়ারিশ নির্ধারণ: প্রথম ধাপ</h2>\n<ol>\n<li><strong>মৃত্যু সনদ</strong> সংগ্রহ করুন — যার সম্পত্তি ভাগ হচ্ছে তাঁর মৃত্যু নিবন্ধন থাকতে হবে।</li>\n<li><strong>ওয়ারিশ সনদ</strong> নিন ইউনিয়ন পরিষদ, পৌরসভা বা সিটি কর্পোরেশন থেকে — কারা কারা ওয়ারিশ, তা এতে উল্লেখ থাকে। নিয়ম জানতে পড়ুন <a href=\"/blogs/warish-sonod-guide/\">ওয়ারিশ সনদ পাওয়ার নিয়ম</a>।</li>\n<li><strong>প্রত্যেকের অংশ</strong> নিজ নিজ ব্যক্তিগত আইন অনুযায়ী হিসাব করুন। অংশ নিয়ে দ্বিমত থাকলে দলিলের আগেই মীমাংসা করুন; প্রয়োজনে আইনজীবীর পরামর্শ নিন — এই গাইড আইনি পরামর্শের বিকল্প নয়।</li>\n<li><strong>জমির কাগজ মিলিয়ে নিন:</strong> সর্বশেষ খতিয়ান, বায়া দলিল, হালনাগাদ খাজনার দাখিলা; মৌজা, দাগ, পরিমাণ ও মালিকের নাম সব কাগজে মেলে কি না দেখুন।</li>\n</ol>\n<h2>রেজিস্ট্রির ধাপ</h2>\n<ol>\n<li><strong>ভাগে একমত হোন:</strong> কোন ওয়ারিশ কোন দাগের কতটুকু পাবেন, রাস্তা-পুকুর-কবরস্থানের মতো যৌথ অংশ কীভাবে থাকবে — আগেই ঠিক করুন। সীমানা নিয়ে সন্দেহ থাকলে আমিন দিয়ে মেপে নিন।</li>\n<li><strong>দলিলের খসড়া তৈরি:</strong> দলিল লেখকের মাধ্যমে খসড়া বানিয়ে সব ওয়ারিশকে পড়ে শোনান; নাম, দাগ, পরিমাণ, চৌহদ্দি যাচাই করুন।</li>\n<li><strong>সাব-রেজিস্ট্রি অফিসে রেজিস্ট্রি:</strong> জমি যে এলাকায়, সেই সাব-রেজিস্ট্রি অফিসে সব পক্ষ সশরীরে হাজির হয়ে সই ও টিপসই দিয়ে দলিল রেজিস্ট্রি করুন। সঙ্গে ওয়ারিশ সনদ, মৃত্যু সনদ, খতিয়ান-দাখিলা ও জাতীয় পরিচয়পত্র রাখুন; অফিসভেদে অতিরিক্ত কাগজ চাইতে পারে।</li>\n<li><strong>মূল দলিল সংগ্রহ:</strong> রেজিস্ট্রির পর নির্ধারিত সময়ে মূল দলিল তুলে নিরাপদে রাখুন; প্রয়োজনে প্রত্যেক ওয়ারিশ সার্টিফাইড কপি নিতে পারবেন।</li>\n</ol>\n<h2>খরচ: আইনে নির্ধারিত রেজিস্ট্রেশন ফি</h2>\n<p>বণ্টননামায় সাফ-কবলার মতো শতকরা হারে ফি নয়। নিবন্ধন আইন, ১৯০৮-এর <strong>৭৮খ ধারা</strong> অনুযায়ী সম্পত্তির মূল্যায়ন অনুযায়ী রেজিস্ট্রেশন ফি নির্দিষ্ট (bdlaws.minlaw.gov.bd-তে প্রকাশিত আইনের পাঠ থেকে যাচাই করা):</p>\n<ul>\n<li>মূল্যায়ন <strong>৩ লাখ টাকা পর্যন্ত</strong> — ফি ৫০০ টাকা</li>\n<li><strong>৩ লাখের বেশি, ১০ লাখ পর্যন্ত</strong> — ফি ৭০০ টাকা</li>\n<li><strong>১০ লাখের বেশি, ৩০ লাখ পর্যন্ত</strong> — ফি ১,২০০ টাকা</li>\n<li><strong>৩০ লাখের বেশি, ৫০ লাখ পর্যন্ত</strong> — ফি ১,৮০০ টাকা</li>\n<li><strong>৫০ লাখ টাকার বেশি</strong> — ফি ২,০০০ টাকা</li>\n</ul>\n<p>এর বাইরে স্ট্যাম্প শুল্ক, হলফনামা, ই-ফি, নকলের খরচ ও দলিল লেখকের পারিশ্রমিকের মতো খরচ যোগ হতে পারে — এগুলোর পরিমাণ দলিল ও অফিস অনুযায়ী ভিন্ন হতে পারে, তাই রেজিস্ট্রির আগে সাব-রেজিস্ট্রি অফিসের ফি তালিকা থেকে মিলিয়ে নিন এবং প্রতিটি সরকারি ফির রসিদ সংরক্ষণ করুন। জমি রেজিস্ট্রির সাধারণ খরচের ধারণা পেতে পড়ুন <a href=\"/blogs/jomi-registry-khoroch-hishab-guide/\">জমি রেজিস্ট্রি খরচের হিসাব</a>।</p>\n<h2>বণ্টনের পর নামজারি</h2>\n<p>রেজিস্ট্রি হলেই কাজ শেষ নয়। প্রত্যেক ওয়ারিশ নিজের অংশের জন্য আলাদা <strong>নামজারি (মিউটেশন)</strong> করলে তবেই নিজের নামে আলাদা খতিয়ান ও খাজনার হোল্ডিং হবে। অনলাইনে আবেদনের নিয়ম দেখুন <a href=\"/blogs/e-namjari-online-abedon-niyom/\">ই-নামজারি অনলাইন আবেদনের নিয়ম</a>। নামজারির সময় ওয়ারিশ সনদ ও রেজিস্ট্রিকৃত বণ্টননামার কপি লাগে।</p>\n<h2>সাধারণ ভুল ও সতর্কতা</h2>\n<ul>\n<li><strong>ওয়ারিশ বাদ রাখা:</strong> বিবাহিত মেয়ে বা দূরের ওয়ারিশকে বাদ দিয়ে বণ্টন করলে পরে মামলা-বিরোধের ঝুঁকি থাকে। ওয়ারিশ সনদে যারা আছেন, সবাইকে পক্ষ করুন।</li>\n<li><strong>মৌখিক বণ্টন:</strong> বছরের পর বছর মুখে মুখে ভাগ চললেও রেজিস্ট্রিকৃত দলিল না থাকলে বিক্রি-নামজারিতে আটকায়।</li>\n<li><strong>দাগ-পরিমাণের ভুল:</strong> খসড়ায় মৌজা, দাগ, পরিমাণ ও চৌহদ্দি খতিয়ানের সঙ্গে মিলিয়ে দেখুন; ভুল দলিল সংশোধন পরে ঝামেলার।</li>\n<li><strong>ভাগে একমত না হলে:</strong> আপসে না হলে আদালতে বাটোয়ারা মামলার পথ আছে — সে ক্ষেত্রে আইনজীবীর পরামর্শ নিন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. বণ্টননামা দলিল রেজিস্ট্রি করা কি বাধ্যতামূলক?</summary><p>হ্যাঁ। নিবন্ধন আইন, ১৯০৮-এর ১৭(১)(চ) ধারা অনুযায়ী উত্তরাধিকারের ভিত্তিতে নিজ নিজ ব্যক্তিগত আইনে করা স্থাবর সম্পত্তি ভাগের দলিল বাধ্যতামূলকভাবে রেজিস্ট্রি করতে হয়।</p></details>\n<details><summary>২. বণ্টননামা রেজিস্ট্রির ফি কত?</summary><p>নিবন্ধন আইনের ৭৮খ ধারা অনুযায়ী সম্পত্তির মূল্যায়নভেদে ৫০০ থেকে ২,০০০ টাকা: ৩ লাখ পর্যন্ত ৫০০, ১০ লাখ পর্যন্ত ৭০০, ৩০ লাখ পর্যন্ত ১,২০০, ৫০ লাখ পর্যন্ত ১,৮০০, তার বেশি হলে ২,০০০ টাকা। স্ট্যাম্প, হলফনামা, ই-ফি ইত্যাদি অতিরিক্ত খরচ অফিস থেকে মিলিয়ে নিন।</p></details>\n<details><summary>৩. বণ্টননামা করতে কী কী কাগজ লাগে?</summary><p>সাধারণত মৃত্যু সনদ, ওয়ারিশ সনদ, সর্বশেষ খতিয়ান, বায়া দলিল, হালনাগাদ খাজনার দাখিলা ও সব ওয়ারিশের জাতীয় পরিচয়পত্র লাগে। অফিসভেদে অতিরিক্ত কাগজ চাইতে পারে, তাই আগেই সাব-রেজিস্ট্রি অফিসে খোঁজ নিন।</p></details>\n<details><summary>৪. একজন ওয়ারিশ রাজি না হলে কী হবে?</summary><p>সব ওয়ারিশের সম্মতি ছাড়া আপস বণ্টননামা করা যায় না। প্রথমে পারিবারিকভাবে বা স্থানীয় মীমাংসায় চেষ্টা করুন; না হলে আদালতে বাটোয়ারা মামলার পথ খোলা থাকে — আইনজীবীর পরামর্শ নিন।</p></details>\n<details><summary>৫. বণ্টননামার পর নামজারি কেন করতে হয়?</summary><p>নামজারি করলে নিজের অংশের আলাদা খতিয়ান ও খাজনার হোল্ডিং নিজের নামে হয়, ফলে খাজনা দেওয়া, বিক্রি বা অন্য কাজ সহজ হয়। অনলাইন আবেদনের নিয়ম দেখুন <a href=\"/blogs/e-namjari-online-abedon-niyom/\">ই-নামজারি গাইডে</a>।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul>\n<li><a href=\"/blogs/warish-sonod-guide/\">ওয়ারিশ সনদ পাওয়ার নিয়ম</a></li>\n<li><a href=\"/blogs/e-namjari-online-abedon-niyom/\">ই-নামজারি অনলাইন আবেদনের নিয়ম</a></li>\n<li><a href=\"/blogs/jomi-registry-khoroch-hishab-guide/\">জমি রেজিস্ট্রি খরচের হিসাব</a></li>\n<li><a href=\"/blogs/category/land-deeds/\">ভূমি ও দলিল ক্যাটাগরির সব গাইড</a></li>\n</ul>\n<p><em>তথ্য নিবন্ধন আইন, ১৯০৮-এর ১৭(১)(চ) ও ৭৮খ ধারা (bdlaws.minlaw.gov.bd-তে প্রকাশিত আইনের পাঠ) এবং ভূমি সেবা পোর্টাল land.gov.bd থেকে যাচাই করা। স্ট্যাম্পসহ অন্যান্য খরচ ও কাগজপত্রের তালিকা সময় ও অফিস অনুযায়ী বদলাতে পারে; রেজিস্ট্রির আগে সাব-রেজিস্ট্রি অফিস থেকে নিশ্চিত হোন। এটি সাধারণ তথ্য, আইনি পরামর্শ নয়। তথ্য যাচাই: ১৯ ডিসেম্বর ২০২৬।</em></p>", "cover_image": "blogs/uploads/76-bontonnama-dolil-cover.webp", "cover_alt": "বণ্টননামা দলিল গাইডের কভার", "cat": "land-deeds", "status": "published", "featured": 0, "meta_title": "বণ্টননামা দলিল করার নিয়ম ও খরচ | Repdoc", "meta_desc": "উত্তরাধিকার জমি ভাগের বণ্টননামা দলিল রেজিস্ট্রির ধাপ, প্রয়োজনীয় কাগজ, ৭৮খ ধারায় ফি ৫০০–২,০০০ টাকা এবং নামজারির নিয়ম জানুন।", "official_topic": "land", "related_tool_label": "", "related_tool_url": "", "tags": "বণ্টননামা দলিল, বাটোয়ারা দলিল, ওয়ারিশ জমি ভাগ, দলিল রেজিস্ট্রি ফি, উত্তরাধিকার জমি", "related": ["warish-sonod-guide", "e-namjari-online-abedon-niyom", "jomi-registry-khoroch-hishab-guide"]}]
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
