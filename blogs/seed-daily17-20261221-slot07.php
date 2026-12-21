<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 07:00 voter thikana 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot07') { http_response_code(404); exit('Not found'); }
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
[{"slug": "voter-thikana-poriborton-niyom", "title": "ভোটার এলাকা ও ঠিকানা পরিবর্তন (স্থানান্তর) করার নিয়ম", "excerpt": "ফরম-১৩ দিয়ে ভোটার এলাকা স্থানান্তরের নিয়ম: কোথায় জমা, প্রয়োজনীয় কাগজপত্র, ফি ও সময়, আর স্মার্ট কার্ডে ঠিকানা বদলায় কি না।", "content_html": "<p>বাসা বদল, বিয়ে বা চাকরির কারণে নতুন এলাকায় স্থায়ীভাবে থাকা শুরু করলে ভোটার তালিকায় নামটাও নতুন এলাকায় নেওয়া দরকার — না হলে ভোট দিতে পুরনো এলাকায় যেতে হয়, আর অনেক সেবায় ঠিকানার অমিলে ঝামেলা হয়। এই কাজটিকে বলে <strong>ভোটার এলাকা স্থানান্তর</strong>। এই গাইডে কোন ফরমে, কোথায় আবেদন করতে হয়, কী কী কাগজ লাগে এবং স্মার্ট কার্ডের ঠিকানা বদলায় কি না — সব ধাপে ধাপে সাজানো হয়েছে। নতুন ভোটার হওয়ার নিয়ম দেখুন: <a href=\"/blogs/notun-voter-talika-halnagad-smart-card-koroniyo/\">নতুন ভোটার তালিকা হালনাগাদ ও স্মার্ট কার্ড</a>।</p>\n<h2>ভোটার এলাকা স্থানান্তর কাদের জন্য</h2>\n<ul>\n<li>যিনি আগের ভোটার এলাকা ছেড়ে <strong>নতুন এলাকায় স্থায়ীভাবে বসবাস</strong> শুরু করেছেন এবং সেখানেই ভোট দিতে চান।</li>\n<li>একই ভোটার এলাকার ভেতরে শুধু বাসা/রাস্তার ঠিকানা বা বানানে ভুল থাকলে সেটি স্থানান্তর নয় — সেটি সাধারণ <strong>তথ্য সংশোধনের</strong> আবেদন। নাম, জন্মতারিখ ইত্যাদি সংশোধনও আলাদা প্রক্রিয়া।</li>\n<li>নিজের ক্ষেত্রে কোনটি প্রযোজ্য, আবেদনের আগে নির্বাচন অফিস বা হেল্পলাইনে নিশ্চিত হয়ে নিন।</li>\n</ul>\n<h2>কোন ফরম, কোথায় জমা দেবেন</h2>\n<p>ভোটার এলাকা স্থানান্তরের আবেদন হয় নির্বাচন কমিশনের নির্ধারিত <strong>ফরম-১৩</strong>-এ। সবচেয়ে গুরুত্বপূর্ণ বিষয়: আবেদন জমা দিতে হয় <strong>নতুন এলাকার উপজেলা বা থানা নির্বাচন অফিসে</strong> — পুরনো এলাকার অফিসে নয়। ফরমটি ওই অফিস থেকেই সংগ্রহ করা যায়; নির্বাচন কমিশনের ওয়েবসাইটেও ফরমের তালিকা থাকে। ক্ষেত্রবিশেষে অন্য ফরম প্রযোজ্য হতে পারে বলে অফিসে জেনে নেওয়াই নিরাপদ।</p>\n<h2>প্রয়োজনীয় কাগজপত্র</h2>\n<ul>\n<li><strong>পূরণকৃত ফরম-১৩:</strong> নাম ও জাতীয় পরিচয়পত্র নম্বর কার্ডের মতোই লিখুন; পুরনো ও নতুন ঠিকানা পূর্ণাঙ্গভাবে (জেলা, উপজেলা/থানা, ইউনিয়ন/ওয়ার্ড, গ্রাম/মহল্লা, বাড়ি/হোল্ডিং, ডাকঘর) দিন।</li>\n<li><strong>জাতীয় পরিচয়পত্রের ফটোকপি</strong> (কার্ড হারিয়ে গেলে আগে দেখুন: <a href=\"/blogs/nid-hariye-gele-koroniyo-guide/\">NID হারিয়ে গেলে করণীয়</a>)।</li>\n<li><strong>নতুন ঠিকানায় বসবাসের প্রমাণ:</strong> যেমন বিদ্যুৎ/গ্যাস/পানির বিলের কপি, বাড়ি ভাড়ার চুক্তি বা রশিদ, হোল্ডিং ট্যাক্সের রশিদ, কিংবা নাগরিক সনদ (দেখুন: <a href=\"/blogs/nagorik-sonod-charitrik-sonod-pawar-niyom/\">নাগরিক ও চারিত্রিক সনদ পাওয়ার নিয়ম</a>)।</li>\n<li>ফরমের সত্যায়ন অংশে নতুন এলাকার <strong>স্থানীয় জনপ্রতিনিধি</strong> (ইউনিয়ন পরিষদ চেয়ারম্যান/পৌর মেয়র/ওয়ার্ড কাউন্সিলর) অথবা প্রথম শ্রেণির গেজেটেড কর্মকর্তার স্বাক্ষর ও সিল লাগতে পারে — ফরমের নির্দেশনা অনুযায়ী নিন।</li>\n</ul>\n<h2>আবেদনের ধাপ</h2>\n<ol>\n<li>নতুন এলাকার উপজেলা/থানা নির্বাচন অফিস থেকে ফরম-১৩ সংগ্রহ করুন (বা কমিশনের ওয়েবসাইটের ফরম তালিকা থেকে নামান)।</li>\n<li>ফরমে ব্যক্তিগত তথ্য, পুরনো ভোটার এলাকা ও নতুন ঠিকানা সতর্কভাবে পূরণ করে স্বাক্ষর ও তারিখ দিন।</li>\n<li>প্রয়োজনীয় সত্যায়ন নিন এবং পরিচয়পত্রের ফটোকপি ও বসবাসের প্রমাণ সংযুক্ত করুন।</li>\n<li>সব কাগজসহ <strong>নতুন এলাকার নির্বাচন অফিসে</strong> জমা দিন এবং জমার প্রমাণ/রসিদ থাকলে সংরক্ষণ করুন।</li>\n<li>অফিস যাচাই শেষে অনুমোদন দিলে নতুন এলাকার ভোটার তালিকায় নাম উঠবে; পরবর্তী নির্বাচনে সেখানেই ভোট দিতে পারবেন।</li>\n</ol>\n<h2>ফি ও সময়</h2>\n<p>স্থানান্তরের ফরমের জন্য সাধারণত সরকারি ফি লাগে না বলে জানা যায়; তবু আবেদনের সময় অফিসে নিশ্চিত হয়ে নিন। কেউ ব্যক্তিগত নম্বরে টাকা, PIN বা OTP চাইলে দেবেন না — নির্বাচন কমিশন বা Repdoc কেউ PIN/OTP চায় না। নিষ্পত্তির সময় অফিস ও যাচাইয়ের ওপর নির্ভর করে বদলায়, নির্দিষ্ট দিন ধরে নেবেন না। নির্বাচনের আগে নির্দিষ্ট সময়ে স্থানান্তর সাময়িকভাবে বন্ধ থাকতে পারে — ভোটের আগে হলে অফিসের নোটিশ দেখে নিন।</p>\n<h2>স্মার্ট কার্ডে ঠিকানা বদলাবে কি</h2>\n<p>ভোটার এলাকা স্থানান্তর হলেই হাতে থাকা স্মার্ট কার্ডে নতুন ঠিকানা ছাপা হয়ে আসে না। অনুমোদনের পর অনলাইন পরিচয়পত্র অ্যাকাউন্টে হালনাগাদ তথ্য দেখা যেতে পারে; নতুন ঠিকানাসহ কার্ড হাতে পেতে হলে আলাদাভাবে <strong>কার্ড রি-ইস্যু</strong> প্রক্রিয়া অনুসরণ করতে হয়, যেখানে নির্ধারিত ফি প্রযোজ্য হতে পারে — হালনাগাদ ফি ও নিয়ম জাতীয় পরিচয়পত্র সেবা পোর্টালে দেখে নিন।</p>\n<h2>সাধারণ ভুল ও সতর্কতা</h2>\n<ul>\n<li>পুরনো এলাকার অফিসে আবেদন জমা দেওয়া — জমা হবে নতুন এলাকার অফিসে।</li>\n<li>বসবাসের প্রমাণ ছাড়া বা পুরনো ঠিকানার বিল দিয়ে আবেদন করা।</li>\n<li>নাম/জন্মতারিখ সংশোধনকেও ফরম-১৩ দিয়ে হবে ভাবা — সেগুলো আলাদা সংশোধন প্রক্রিয়া।</li>\n<li>ভুয়া ওয়েবসাইটে পরিচয়পত্র নম্বর বা OTP দেওয়া — ঠিকানা নিজে টাইপ করে অফিসিয়াল পোর্টালে ঢুকুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ভোটার এলাকা বদলাতে কোন ফরম লাগে?</summary><p>নির্বাচন কমিশনের ফরম-১৩। ক্ষেত্রবিশেষে অন্য ফরম প্রযোজ্য হতে পারে, তাই আবেদনের আগে নতুন এলাকার নির্বাচন অফিসে নিশ্চিত হয়ে নিন।</p></details>\n<details><summary>২. আবেদন কোথায় জমা দিতে হয়?</summary><p>নতুন এলাকার উপজেলা বা থানা নির্বাচন অফিসে — যেখানে এখন বসবাস করেন। পুরনো এলাকার অফিসে নয়।</p></details>\n<details><summary>৩. কী কী কাগজ লাগবে?</summary><p>পূরণকৃত ফরম-১৩, জাতীয় পরিচয়পত্রের ফটোকপি এবং নতুন ঠিকানায় বসবাসের প্রমাণ (ইউটিলিটি বিল, ভাড়ার চুক্তি/রশিদ, হোল্ডিং ট্যাক্স রশিদ বা নাগরিক সনদ)। ফরম অনুযায়ী সত্যায়নও লাগতে পারে।</p></details>\n<details><summary>৪. স্থানান্তরে ফি লাগে কি?</summary><p>ফরমের জন্য সাধারণত সরকারি ফি লাগে না বলে জানা যায়; আবেদনের সময় অফিসে নিশ্চিত হোন। কেউ PIN/OTP বা ব্যক্তিগত নম্বরে টাকা চাইলে দেবেন না।</p></details>\n<details><summary>৫. স্মার্ট কার্ডে নতুন ঠিকানা আসবে কি?</summary><p>স্থানান্তরেই কার্ড বদলে যায় না। নতুন ঠিকানাসহ কার্ড পেতে আলাদা রি-ইস্যু প্রক্রিয়া লাগে, যেখানে নির্ধারিত ফি প্রযোজ্য হতে পারে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/notun-voter-talika-halnagad-smart-card-koroniyo/\">নতুন ভোটার তালিকা হালনাগাদ ও স্মার্ট কার্ড</a></li><li><a href=\"/blogs/nid-hariye-gele-koroniyo-guide/\">NID হারিয়ে গেলে করণীয়</a></li><li><a href=\"/blogs/nagorik-sonod-charitrik-sonod-pawar-niyom/\">নাগরিক ও চারিত্রিক সনদ পাওয়ার নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: বাংলাদেশ নির্বাচন কমিশন সচিবালয় (ecs.gov.bd) ও জাতীয় পরিচয়পত্র সেবা পোর্টাল (services.nidw.gov.bd), ২১ ডিসেম্বর ২০২৬ যাচাই করা। ফরম, ফি ও সময় বদলাতে পারে — চূড়ান্ত তথ্যের জন্য নির্বাচন অফিস ও অফিসিয়াল পোর্টালই প্রযোজ্য। হেল্পলাইন: ১০৫।</em></p>\n", "cover_image": "blogs/uploads/100-voter-thikana-cover.webp", "cover_alt": "ভোটার ঠিকানা পরিবর্তন গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "ভোটার এলাকা ও ঠিকানা পরিবর্তনের নিয়ম | Repdoc", "meta_desc": "ভোটার স্থানান্তর ফরম-১৩: নতুন এলাকার নির্বাচন অফিসে জমা, কাগজপত্র, বসবাসের প্রমাণ, ফি-সময় ও স্মার্ট কার্ডের ঠিকানা নিয়ে পূর্ণ গাইড।", "official_topic": "nid", "related_tool_label": "", "related_tool_url": "", "tags": "ভোটার স্থানান্তর, ফরম-১৩, ঠিকানা পরিবর্তন, নির্বাচন কমিশন", "related": ["notun-voter-talika-halnagad-smart-card-koroniyo", "nid-hariye-gele-koroniyo-guide", "nagorik-sonod-charitrik-sonod-pawar-niyom"]}]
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
