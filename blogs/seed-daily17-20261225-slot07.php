<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 07:00 holding tax apotti 2026-12-25. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1225-slot07') { http_response_code(404); exit('Not found'); }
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
[{"slug": "holding-tax-beshi-ele-apotti-hras-niyom", "title": "হোল্ডিং ট্যাক্স বেশি এলে আপত্তি ও হ্রাসের আবেদন নিয়ম", "excerpt": "ইউনিয়ন পরিষদের হোল্ডিং ট্যাক্স মূল্যায়নে ভুল থাকলে লিখিত আপত্তি, সময়ে পরিশোধে ৫% রেয়াত, দুর্দশায় সর্বোচ্চ ১৫% হ্রাস ও ৬ মাস স্থগিত, এবং বকেয়া থাকলে ক্রোক পর্যন্ত আদায়ের বিধান।", "content_html": "<p>ইউনিয়ন পরিষদের <strong>হোল্ডিং ট্যাক্স</strong> (ঘরবাড়ির বার্ষিক মূল্যের ওপর কর) হঠাৎ বেশি এলে প্রথমেই পুরো টাকা দিয়ে দেওয়া বা নোটিশ ফেলে রাখা — কোনোটাই ঠিক পথ নয়। মূল্যায়নে ভুল থাকলে <strong>আপত্তি জানানোর</strong> সুযোগ আছে, দুর্দশাগ্রস্ত হলে <strong>হ্রাস বা আদায় স্থগিতের</strong> বিধানও আছে। এই গাইডে মূল্যায়ন কীভাবে হয়, আপত্তি কোথায় ও কীভাবে জানাবেন, রেয়াত-হ্রাসের শর্ত এবং বকেয়া থাকলে কী হতে পারে — সরকারি ইউনিয়ন ওয়েবসাইটে প্রকাশিত কর আরোপ ও আদায় পদ্ধতি অনুযায়ী সাজানো হয়েছে। পরিশোধের সাধারণ নিয়ম ও রশিদের বিষয়টি আলাদা গাইডে আছে: <a href=\"/blogs/up-holding-tax-porishodh-roshid-niyom/\">ইউপি হোল্ডিং ট্যাক্স পরিশোধ ও রশিদের নিয়ম</a>।</p>\n<h2>হোল্ডিং ট্যাক্স কীভাবে নির্ধারণ হয়</h2>\n<ul>\n<li>হোল্ডিং ট্যাক্স ধার্য হয় <strong>ঘরবাড়ির বার্ষিক মূল্যের</strong> ওপর; সরকারি পদ্ধতি অনুযায়ী হার <strong>সর্বোচ্চ শতকরা ৭ টাকা (৭%)</strong>। আপনার ইউনিয়নে প্রকৃত হার ও মূল্যায়ন এলাকাভেদে ভিন্ন হতে পারে — নিজের ইউনিয়ন পরিষদে যাচাই করুন।</li>\n<li>কর ধার্যের আগে ইউনিয়ন পরিষদ <strong>প্রতি পাঁচ বছরের জন্য কর মূল্যায়ন তালিকা</strong> তৈরি করে; জেলা প্রশাসকের অনুমোদনক্রমে নিযুক্ত এসেসর তালিকা তৈরি করেন, পরিষদের বিশেষ সভায় গৃহীত হওয়ার পর তা জেলা প্রশাসকের অনুমোদনের জন্য পেশ করা হয়।</li>\n<li>অর্থাৎ বিল বেশি আসার কারণ সাধারণত দুটি: <strong>বার্ষিক মূল্য বেশি ধরা</strong> (ঘরের ধরন/আকার ভুল), অথবা <strong>আগের বকেয়া যোগ হওয়া</strong>। আপত্তির আগে কোনটি ঘটেছে তা বিল/রশিদ দেখে বুঝে নিন।</li>\n</ul>\n<h2>মূল্যায়নে ভুল থাকলে আপত্তি জানানোর উপায়</h2>\n<ol>\n<li><strong>বিল ও আগের রশিদ মিলিয়ে দেখুন:</strong> হোল্ডিং নম্বর, মালিকের নাম, ঘরের বিবরণ ও বকেয়ার বছর ঠিক আছে কি না। আগের পরিশোধের রশিদ (ইউপি ফরম নং-১০) থাকলে তা-ই সবচেয়ে বড় প্রমাণ।</li>\n<li><strong>ইউনিয়ন পরিষদ কার্যালয়ে লিখিত আপত্তি দিন:</strong> সরকারি পদ্ধতিতে মূল্যায়ন সম্পর্কে আপত্তি থাকলে তা <strong>বিধি অনুযায়ী নিষ্পত্তি</strong> করার কথা বলা আছে। আপত্তিতে হোল্ডিং নম্বর, ভুলের বিবরণ ও সঠিক তথ্যের প্রমাণ (খতিয়ান/দলিলের কপি, ঘরের ছবি, আগের রশিদ) যুক্ত করুন এবং গ্রহণের স্বীকার/ডায়েরি নম্বর সংরক্ষণ করুন।</li>\n<li><strong>নাম বা মালিকানা বদলে থাকলে</strong> (বিক্রি, উত্তরাধিকার) তা-ও লিখিতভাবে জানান; প্রয়োজনে ওয়ারিশ সনদ লাগতে পারে — দেখুন: <a href=\"/blogs/warish-sonod-tolar-niyom/\">ওয়ারিশ সনদ তোলার নিয়ম</a>।</li>\n<li>কার্যালয়ে সমাধান না হলে <strong>উপজেলা নির্বাহী অফিসার/জেলা প্রশাসকের</strong> কাছে লিখিত অভিযোগের পথ নিন; সাধারণ অভিযোগের মাধ্যম নিয়ে জানতে: <a href=\"/blogs/union-porishod-obhijog-jananor-niyom/\">ইউনিয়ন পরিষদে অভিযোগ জানানোর নিয়ম</a>।</li>\n</ol>\n<h2>রেয়াত, হ্রাস ও স্থগিতের বিধান</h2>\n<ul>\n<li><strong>সময়ে পরিশোধে রেয়াত:</strong> ত্রৈমাসিক বিলে উল্লিখিত তারিখের মধ্যে দাবিকৃত সমুদয় অর্থ পরিশোধ করলে <strong>৫% হারে রেয়াত</strong> দেওয়া যেতে পারে।</li>\n<li><strong>দুর্দশায় হ্রাস:</strong> কর পরিশোধে দুর্দশাগ্রস্ত হবেন বলে পরিষদের কাছে প্রতীয়মান হলে ধার্যকৃত অর্থের <strong>সর্বোচ্চ ১৫% হ্রাস</strong> করা যেতে পারে; এর বেশি হ্রাস প্রয়োজন মনে হলে ১৫% হ্রাসকৃত অর্থ পরিশোধের পর বিষয়টি জেলা প্রশাসকের কাছে পাঠানো হয় এবং তাঁর সিদ্ধান্তই চূড়ান্ত।</li>\n<li><strong>আদায় স্থগিত:</strong> করদাতার দুর্দশা বা অসুবিধার কারণে পরিষদ <strong>সর্বাধিক ৬ মাস</strong> পর্যন্ত কর আদায় স্থগিত রাখতে পারে।</li>\n<li>এসব সুবিধা স্বয়ংক্রিয় নয় — <strong>লিখিত আবেদন ও পরিষদের সিদ্ধান্ত</strong> লাগে; আবেদনের আগে কার্যালয়ে শর্ত যাচাই করে নিন।</li>\n</ul>\n<h2>বকেয়া থাকলে কী হতে পারে</h2>\n<ul>\n<li>নির্ধারিত তারিখের মধ্যে কর পরিশোধে ব্যর্থ হলে পরিষদ <strong>বকেয়া করের তালিকা</strong> তৈরি করে নোটিশ বোর্ডে টাঙিয়ে দেয়।</li>\n<li>নোটিশ বোর্ডে টাঙানোর পর <strong>১৫ দিন</strong> অতিক্রম করলে বকেয়া অর্থ <strong>সরকারি দাবি/ভূমি রাজস্ব হিসেবে</strong>, অথবা <strong>ক্রোক নোটিশ ও অস্থাবর মালামাল বিক্রির</strong> মাধ্যমে আদায় করা যেতে পারে; চেয়ারম্যান ক্রোক পরোয়ানা জারি করেন।</li>\n<li>তাই বিল ভুল মনে হলেও <strong>নীরব থাকা ঝুঁকিপূর্ণ</strong> — আপত্তি লিখিতভাবে জানিয়ে তার প্রমাণ রাখুন, যাতে বকেয়া তালিকায় নাম ওঠার আগেই বিষয়টি নথিভুক্ত থাকে।</li>\n</ul>\n<h2>পরিশোধের সময় যা যাচাই করবেন</h2>\n<ul>\n<li>কর নিন <strong>ইউনিয়ন পরিষদ অফিসে, পরিষদ কর্তৃক ক্ষমতাপ্রাপ্ত ব্যক্তির কাছে, অথবা পরিষদ নির্ধারিত ব্যাংকে</strong> — কে কোথায় আদায় করবেন তা পরিষদ নোটিশের মাধ্যমে জানায়।</li>\n<li>রশিদ হবে <strong>ইউপি ফরম নং-১০</strong>-এ, যাতে চেয়ারম্যান ও আদায়কারীর স্বাক্ষরসহ <strong>কত টাকা পরিশোধ হলো ও কত পাওনা থাকল</strong> তা উল্লেখ থাকবে। ব্যাংকে দিলে ব্যাংক রশিদ দেবে।</li>\n<li>অপরিচিত কেউ বাড়িতে এসে টাকা চাইলে আগে কার্যালয়ে যাচাই করুন; রশিদ ছাড়া টাকা দেবেন না। নাগরিক সনদসহ অন্যান্য সেবার জন্য দেখুন: <a href=\"/blogs/nagorik-sonod-charitrik-sonod-pawar-niyom/\">নাগরিক ও চারিত্রিক সনদ পাওয়ার নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. হোল্ডিং ট্যাক্সের হার কত?</summary><p>সরকারি পদ্ধতি অনুযায়ী ঘরবাড়ির বার্ষিক মূল্যের সর্বোচ্চ ৭% হারে কর ধার্য করা হয়। প্রকৃত মূল্যায়ন ও হার আপনার ইউনিয়ন পরিষদ অনুযায়ী ভিন্ন হতে পারে, কার্যালয়ে যাচাই করুন।</p></details>\n<details><summary>২. বিল বেশি এলে প্রথমে কী করব?</summary><p>বিলের হোল্ডিং নম্বর, ঘরের বিবরণ ও বকেয়ার বছর আগের রশিদের সঙ্গে মিলিয়ে দেখুন। ভুল থাকলে প্রমাণসহ ইউনিয়ন পরিষদ কার্যালয়ে লিখিত আপত্তি দিন এবং গ্রহণের প্রমাণ সংরক্ষণ করুন।</p></details>\n<details><summary>৩. সময়মতো দিলে ছাড় আছে কি?</summary><p>ত্রৈমাসিক বিলে উল্লিখিত তারিখের মধ্যে পুরো দাবিকৃত অর্থ পরিশোধ করলে ৫% হারে রেয়াত দেওয়া যেতে পারে।</p></details>\n<details><summary>৪. টাকা দেওয়ার সামর্থ্য না থাকলে?</summary><p>দুর্দশাগ্রস্ত হলে পরিষদ সর্বোচ্চ ১৫% হ্রাস করতে পারে এবং সর্বাধিক ৬ মাস আদায় স্থগিত রাখতে পারে। এর বেশি হ্রাসের বিষয় জেলা প্রশাসকের সিদ্ধান্তে যায়। লিখিত আবেদন লাগবে।</p></details>\n<details><summary>৫. বকেয়া রেখে দিলে কী হবে?</summary><p>বকেয়া তালিকা নোটিশ বোর্ডে টাঙানো হয়; ১৫ দিন পেরোলে সরকারি দাবি/ভূমি রাজস্ব হিসেবে বা ক্রোক ও অস্থাবর মালামাল বিক্রির মাধ্যমে আদায় করা যেতে পারে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/up-holding-tax-porishodh-roshid-niyom/\">ইউপি হোল্ডিং ট্যাক্স পরিশোধ ও রশিদের নিয়ম</a></li><li><a href=\"/blogs/union-porishod-obhijog-jananor-niyom/\">ইউনিয়ন পরিষদে অভিযোগ জানানোর নিয়ম</a></li><li><a href=\"/blogs/nagorik-sonod-charitrik-sonod-pawar-niyom/\">নাগরিক ও চারিত্রিক সনদ পাওয়ার নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: ইউনিয়ন পরিষদের কর আরোপ ও আদায় পদ্ধতি (সরকারি ইউনিয়ন ওয়েবসাইট baksimoilup.rajshahi.gov.bd); স্থানীয় সরকার বিভাগ (lgd.gov.bd) — ২৫ ডিসেম্বর ২০২৬ যাচাই করা। হার, মূল্যায়ন ও সুবিধার শর্ত এলাকাভেদে ভিন্ন হতে পারে; চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট ইউনিয়ন পরিষদ/কর্তৃপক্ষের। Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করা যায়; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</em></p>\n", "cover_image": "blogs/uploads/168-holding-tax-apotti-cover.webp", "cover_alt": "হোল্ডিং ট্যাক্সে আপত্তি গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "হোল্ডিং ট্যাক্স বেশি এলে আপত্তি ও হ্রাসের নিয়ম | Repdoc", "meta_desc": "হোল্ডিং ট্যাক্সের বিল বেশি এলে মূল্যায়নে আপত্তি, ৫% রেয়াত, ১৫% পর্যন্ত হ্রাস, ৬ মাস স্থগিত ও বকেয়া আদায়ের বিধান জানুন সরকারি পদ্ধতি অনুযায়ী।", "official_topic": "holding-tax", "related_tool_label": "", "related_tool_url": "", "tags": "হোল্ডিং ট্যাক্স, ইউনিয়ন পরিষদ, কর মূল্যায়ন, আপত্তি, রেয়াত", "related": ["up-holding-tax-porishodh-roshid-niyom", "union-porishod-obhijog-jananor-niyom", "nagorik-sonod-charitrik-sonod-pawar-niyom", "warish-sonod-tolar-niyom"]}]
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
