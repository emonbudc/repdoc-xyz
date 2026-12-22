<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 08:00 orpito sompotti 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot08') { http_response_code(404); exit('Not found'); }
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
[{"slug": "orpito-sompotti-vested-property-jachai", "title": "অর্পিত সম্পত্তি (ভেস্টেড প্রপার্টি) তালিকায় জমি আছে কি না যাচাই", "excerpt": "গেজেটের ‘ক’ তফসিলে জমি আছে কি না যাচাইয়ের ধাপ, ‘খ’ তফসিল বাতিলের অর্থ, ট্রাইব্যুনাল আবেদনের শেষ তারিখ ও কেনার আগের চেকলিস্ট।", "content_html": "<p>জমি কেনার আগে বিক্রেতা বা প্রতিবেশীর মুখে শোনা যায় — “এই জমি অর্পিত (ভেস্টেড) সম্পত্তি”। এই একটি কথাই কেনাবেচা থামিয়ে দেওয়ার জন্য যথেষ্ট, আবার ভুল ধারণায় ভালো জমি হাতছাড়াও হতে পারে। আইন অনুযায়ী সিদ্ধান্ত হয় মুখের কথায় নয়, <strong>সরকারি গেজেটে প্রকাশিত ‘ক’ তফসিলের তালিকা</strong> দিয়ে। এই গাইডে অর্পিত সম্পত্তি কী, তালিকায় জমি আছে কি না কীভাবে যাচাই করবেন, ভুল করে তালিকায় থাকলে করণীয় এবং কেনার আগের চেকলিস্ট সাজানো হয়েছে। জমি কেনার সার্বিক যাচাইয়ের জন্য আগে দেখুন: <a href=\"/blogs/jomi-kenar-age-checklist-jachai/\">জমি কেনার আগে চেকলিস্ট ও যাচাই</a>।</p>\n<h2>অর্পিত সম্পত্তি বলতে কী বোঝায়</h2>\n<p>অর্পিত সম্পত্তি প্রত্যর্পণ আইন, ২০০১ (২০০১ সনের ১৬ নং আইন) অনুযায়ী প্রত্যর্পণযোগ্য অর্পিত সম্পত্তি হলো আগের অর্পিত সম্পত্তি আইনে তত্ত্বাবধায়কের তালিকাভুক্ত সেই সম্পত্তি, যা আইন কার্যকর হওয়ার ঠিক আগে <strong>সরকারের দখলে বা নিয়ন্ত্রণে</strong> ছিল। ২০১১–২০১৩ সালের সংশোধনীতে এই সম্পত্তির মৌজাভিত্তিক তালিকা গেজেটে প্রকাশের ব্যবস্থা হয়।</p>\n<ul>\n<li><strong>‘ক’ তফসিল:</strong> সরকারের দখল/নিয়ন্ত্রণে থাকা প্রত্যর্পণযোগ্য অর্পিত সম্পত্তির গেজেট তালিকা — এটিই এখন কার্যকর তালিকা।</li>\n<li><strong>‘খ’ তফসিল:</strong> আলাদা তালিকা ছিল; ২০১৩ সালের দ্বিতীয় সংশোধনীতে ধারা ২৮ক দিয়ে পুরো ‘খ’ তফসিল এমনভাবে বাতিল হয়েছে, যেন সেই সম্পত্তি কখনো অর্পিত তালিকায় ছিলই না।</li>\n<li>আইনের ধারা ৯(৬) অনুযায়ী <strong>গেজেটে প্রকাশিত তালিকায় না থাকা কোনো সম্পত্তিকে অর্পিত সম্পত্তি বলে গণ্য করা যাবে না</strong>। কেউ জমিকে অর্পিত বললে গেজেটের ‘ক’ তফসিলে সেই দাগের এন্ট্রি দেখাতে বলুন।</li>\n</ul>\n<h2>তালিকায় জমি আছে কি না যাচাইয়ের ধাপ</h2>\n<ol>\n<li>জমির <strong>জেলা, উপজেলা, মৌজা, সাবেক ও হাল খতিয়ান নম্বর, সাবেক ও হাল দাগ নম্বর এবং পরিমাণ</strong> আগে নিশ্চিত করুন — তালিকায় এসব তথ্যই লেখা থাকে। একই দাগের আংশিক জমি তালিকাভুক্ত হতে পারে, তাই পরিমাণ মেলানো জরুরি।</li>\n<li>সংশ্লিষ্ট <strong>জেলা প্রশাসকের কার্যালয় (অর্পিত সম্পত্তি শাখা)</strong> থেকে ওই মৌজার গেজেটভুক্ত ‘ক’ তফসিলের কপি/উদ্ধৃতি সংগ্রহ করুন; আইনে জেলা প্রশাসকের কার্যালয়ে নির্ধারিত মূল্যে তালিকার কপি পাওয়ার বিধান আছে।</li>\n<li>উপজেলা ভূমি অফিস ও ইউনিয়ন ভূমি অফিসে খতিয়ান দেখিয়ে জমিটি সরকারি/অর্পিত হিসেবে চিহ্নিত কি না, খাজনা কার নামে চলছে এবং নামজারি সম্ভব কি না জেনে নিন।</li>\n<li>খতিয়ান, দলিল ও দখলের সঙ্গে গেজেট এন্ট্রি মিলিয়ে দেখুন। মিল না হলে বা আংশিক মিল হলে আইনজীবীর পরামর্শ ছাড়া বায়না করবেন না।</li>\n</ol>\n<p>খাস জমির সঙ্গে অর্পিত জমি গুলিয়ে ফেলবেন না — খাস জমি সরকারি মালিকানাধীন জমি, বন্দোবস্তের নিয়ম আলাদা: <a href=\"/blogs/khas-jomi-bondobosto-abedon-niyom/\">খাস জমি বন্দোবস্ত আবেদনের নিয়ম</a>।</p>\n<h2>নিজের জমি ভুল করে তালিকায় থাকলে করণীয়</h2>\n<p>‘ক’ তফসিলভুক্ত সম্পত্তি ফেরত পেতে মালিককে <strong>অর্পিত সম্পত্তি প্রত্যর্পণ ট্রাইব্যুনালে</strong> আবেদন করতে হতো। আইনের ধারা ১০(১ক) অনুযায়ী আবেদন দায়েরের শেষ তারিখ ছিল <strong>৩১ ডিসেম্বর ২০১৩</strong> — সেই সময়সীমা অনেক আগেই শেষ। তাই এখন নতুন করে প্রত্যর্পণের আবেদন করা যায় না; চলমান বিষয়গুলো মূলত আগের আবেদন, আপিল ও ডিক্রি বাস্তবায়ন।</p>\n<ul>\n<li>আপনার জমি নিয়ে ট্রাইব্যুনাল/আপিল ট্রাইব্যুনালের কোনো রায় বা ডিক্রি থাকলে তার সার্টিফায়েড কপি সংগ্রহ করে জেলা প্রশাসকের কার্যালয়ে বাস্তবায়নের অবস্থা জানুন।</li>\n<li>জমি শুধু পুরোনো ‘খ’ তফসিলে থাকলে তা এখন আর অর্পিত সম্পত্তি নয়; নামজারি/খাজনা নিয়ে ভূমি অফিসে কাগজ দেখিয়ে করণীয় জেনে নিন। তবে মালিকানা নিয়ে অন্য বিরোধ থাকলে তা প্রচলিত দেওয়ানি আইনে মীমাংসা হবে।</li>\n<li>কেউ এখনো জমিকে অর্পিত দাবি করলে গেজেটের ‘ক’ তফসিলের এন্ট্রি চান; এন্ট্রি না থাকলে ধারা ৯(৬)-এর বিধান আইনজীবীর মাধ্যমে ভূমি অফিসে তুলে ধরুন।</li>\n</ul>\n<h2>কেনার আগে যাচাই চেকলিস্ট</h2>\n<ul>\n<li>গেজেটের ‘ক’ তফসিলে মৌজা-দাগ-খতিয়ান-পরিমাণ মিলিয়ে দেখা হয়েছে কি?</li>\n<li>বিক্রেতার নামে হাল খতিয়ান ও নামজারি আছে কি, খাজনার দাখিলা হালনাগাদ কি?</li>\n<li>দলিলের ধারাবাহিকতা (CS/SA/RS/BS খতিয়ান থেকে বর্তমান মালিক পর্যন্ত) মিলেছে কি?</li>\n<li>জমিতে সরকারি ইজারা, দখল বা মামলা চলছে কি না ভূমি অফিস ও সরেজমিনে যাচাই হয়েছে কি?</li>\n<li>দলিল তল্লাশি করে বন্ধক/হস্তান্তরের তথ্য দেখা হয়েছে কি: <a href=\"/blogs/dolil-tallashi-encumbrance-certificate-niyom/\">দলিল তল্লাশি ও এনকামব্রান্স সার্টিফিকেটের নিয়ম</a>।</li>\n</ul>\n<p>‘ক’ তফসিলভুক্ত জমি প্রত্যর্পণ বা অবমুক্তি ছাড়া কেনা অত্যন্ত ঝুঁকিপূর্ণ — এমন জমি কিনলে মালিকানা নিয়ে জটিলতা তৈরি হতে পারে। সন্দেহ থাকলে বায়নার আগেই ভূমি আইনে অভিজ্ঞ আইনজীবী দিয়ে কাগজ যাচাই করান।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. অর্পিত সম্পত্তির তালিকা কোথায় দেখা যায়?</summary><p>সরকারি গেজেটে প্রকাশিত মৌজাভিত্তিক ‘ক’ তফসিলে। সংশ্লিষ্ট জেলা প্রশাসকের কার্যালয় (অর্পিত সম্পত্তি শাখা) থেকে তালিকার কপি/উদ্ধৃতি সংগ্রহ করে সাবেক ও হাল দাগ-খতিয়ান ও পরিমাণ মিলিয়ে দেখতে হয়।</p></details>\n<details><summary>২. ‘খ’ তফসিলে থাকা জমি কি এখনো অর্পিত?</summary><p>না। ২০১৩ সালের দ্বিতীয় সংশোধনীতে ধারা ২৮ক দিয়ে ‘খ’ তফসিল এমনভাবে বাতিল হয়েছে, যেন সেই সম্পত্তি কখনো অর্পিত তালিকায় ছিলই না। তবে মালিকানা নিয়ে অন্য বিরোধ থাকলে তা দেওয়ানি আইনে মীমাংসা হবে।</p></details>\n<details><summary>৩. গেজেট তালিকায় না থাকলেও কি জমিকে অর্পিত বলা যায়?</summary><p>আইনের ধারা ৯(৬) অনুযায়ী গেজেটে প্রকাশিত তালিকায় না থাকা সম্পত্তিকে অর্পিত সম্পত্তি বলে গণ্য করা যাবে না। কেউ দাবি করলে ‘ক’ তফসিলের এন্ট্রি দেখাতে বলুন।</p></details>\n<details><summary>৪. এখন কি ট্রাইব্যুনালে প্রত্যর্পণের আবেদন করা যায়?</summary><p>না, ধারা ১০(১ক) অনুযায়ী আবেদনের শেষ তারিখ ছিল ৩১ ডিসেম্বর ২০১৩। এখন চলমান বিষয় মূলত আগের আবেদন, আপিল ও ডিক্রি বাস্তবায়ন।</p></details>\n<details><summary>৫. ‘ক’ তফসিলভুক্ত জমি কেনা যাবে কি?</summary><p>প্রত্যর্পণ বা অবমুক্তি ছাড়া এমন জমি কেনা অত্যন্ত ঝুঁকিপূর্ণ। কেনার আগে গেজেট তালিকা, খতিয়ান, দলিল ও দখল যাচাই করে আইনজীবীর পরামর্শ নিন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/jomi-kenar-age-checklist-jachai/\">জমি কেনার আগে চেকলিস্ট ও যাচাই</a></li><li><a href=\"/blogs/khas-jomi-bondobosto-abedon-niyom/\">খাস জমি বন্দোবস্ত আবেদনের নিয়ম</a></li><li><a href=\"/blogs/dolil-tallashi-encumbrance-certificate-niyom/\">দলিল তল্লাশি ও এনকামব্রান্স সার্টিফিকেটের নিয়ম</a></li><li><a href=\"/blogs/category/land-deeds/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: অর্পিত সম্পত্তি প্রত্যর্পণ আইন, ২০০১ (bdlaws.minlaw.gov.bd), ভূমি মন্ত্রণালয় (minland.gov.bd) ও ভূমি সেবা পোর্টাল (land.gov.bd), ২২ ডিসেম্বর ২০২৬ যাচাই করা। এটি সাধারণ তথ্য, আইনি পরামর্শ নয় — নির্দিষ্ট জমির ক্ষেত্রে জেলা প্রশাসকের কার্যালয় ও আইনজীবীর পরামর্শই চূড়ান্ত।</em></p>\n", "cover_image": "blogs/uploads/118-orpito-sompotti-cover.webp", "cover_alt": "অর্পিত সম্পত্তি যাচাই গাইডের কভার", "cat": "land-deeds", "status": "published", "featured": 0, "meta_title": "অর্পিত সম্পত্তি তালিকায় জমি যাচাইয়ের নিয়ম | Repdoc", "meta_desc": "অর্পিত (ভেস্টেড) সম্পত্তির ‘ক’ তফসিল গেজেটে জমি যাচাই, ‘খ’ তফসিল বাতিল, ট্রাইব্যুনাল আবেদনের সময়সীমা ও জমি কেনার আগের চেকলিস্ট জানুন।", "official_topic": "land", "related_tool_label": "", "related_tool_url": "", "tags": "অর্পিত সম্পত্তি, ভেস্টেড প্রপার্টি, ক তফসিল, জমি যাচাই, ভূমি", "related": ["jomi-kenar-age-checklist-jachai", "khas-jomi-bondobosto-abedon-niyom", "dolil-tallashi-encumbrance-certificate-niyom"]}]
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
