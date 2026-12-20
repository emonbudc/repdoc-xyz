<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 17:00 warish sutre namjari 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot17') { http_response_code(404); exit('Not found'); }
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
[{"slug": "warish-sutre-namjari-niyom", "title": "ওয়ারিশ সূত্রে জমি নামজারি করার নিয়ম", "excerpt": "মালিক মারা গেলে ওয়ারিশদের যৌথ নামজারি বণ্টননামা ছাড়াই করার নিয়ম, কাগজপত্র, অনলাইন আবেদনের ধাপ ও সরকারি ফি ১,১৭০ টাকার হিসাব।", "content_html": "<p>জমির মালিক মারা গেলে খতিয়ানে তাঁর নামই থেকে যায়। ওয়ারিশরা নিজেদের নামে <strong>নামজারি (মিউটেশন)</strong> না করলে জমি বিক্রি, নিজের নামে খাজনা পরিশোধ কিংবা ব্যাংক ঋণের কাগজে জটিলতা তৈরি হয়। সুখবর হলো — সব ওয়ারিশ একসঙ্গে আবেদন করলে এখন <strong>বণ্টননামা দলিল ছাড়াই যৌথ নামজারি</strong> করা যায়; ইউনিয়ন পরিষদ, পৌরসভা বা সিটি করপোরেশনের ওয়ারিশ সনদই মূল ভিত্তি। এই গাইডে কাগজপত্র, অনলাইনে আবেদনের ধাপ, সরকারি ফি ও আপত্তি উঠলে করণীয় সরকারি সূত্র যাচাই করে সাজানো হয়েছে। এটি সাধারণ তথ্য, আইনি পরামর্শ নয় — জটিল ক্ষেত্রে ভূমি অফিস বা আইনজীবীর পরামর্শ নিন।</p>\n<h2>যৌথ নামজারি বনাম আলাদা খতিয়ান</h2>\n<ul>\n<li><strong>যৌথ নামজারি:</strong> সব ওয়ারিশ এক খতিয়ানে যার যার আইনগত হিস্যাসহ নাম ওঠে। ভূমি মন্ত্রণালয়ের ১১ ফেব্রুয়ারি ২০২৫-এর পরিপত্র অনুযায়ী এ ক্ষেত্রে নিবন্ধিত বণ্টননামা দলিল বাধ্যতামূলক নয়; ওয়ারিশ সনদের ভিত্তিতে আবেদন করা যায়, শুধু বণ্টননামা না থাকার কারণে যৌথ আবেদন নামঞ্জুর না করার নির্দেশ রয়েছে।</li>\n<li><strong>আলাদা খতিয়ান:</strong> জমি ভাগ করে প্রত্যেকে পৃথক খতিয়ান চাইলে রাষ্ট্রীয় অধিগ্রহণ ও প্রজাস্বত্ব আইন, ১৯৫০-এর ১৪৩খ ধারা অনুযায়ী সব ওয়ারিশের নিবন্ধিত আপোষ বণ্টননামা দলিল লাগে।</li>\n<li>কোন পথ নেবেন তা পরিবারের সম্মতির ওপর নির্ভর করে; পরে ভাগাভাগি হলেও যৌথ খতিয়ান থেকে আলাদা করা যায়।</li>\n</ul>\n<h2>কী কী কাগজ লাগবে</h2>\n<ul>\n<li>মৃত মালিকের <strong>মৃত্যু নিবন্ধন সনদ</strong>।</li>\n<li>ইউনিয়ন পরিষদ/পৌরসভা/সিটি করপোরেশন থেকে নেওয়া <strong>ওয়ারিশ সনদ</strong> — সব ওয়ারিশের নাম আছে কিনা মিলিয়ে নিন; কারো নাম বাদ গেলে পরে আপত্তি উঠতে পারে।</li>\n<li>মৃত মালিকের নামে থাকা সর্বশেষ <strong>খতিয়ান</strong> (জরিপ বা আগের নামজারি খতিয়ান) ও হালনাগাদ খাজনার দাখিলা (থাকলে)।</li>\n<li>সব ওয়ারিশের <strong>জাতীয় পরিচয়পত্র</strong> (প্রাপ্তবয়স্কদের) বা জন্ম নিবন্ধন সনদ ও ছবি।</li>\n<li>মৃত মালিক জমি কিনে থাকলে সেই <strong>দলিলের কপি</strong>; বণ্টননামা থাকলে তাও যুক্ত করুন।</li>\n</ul>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li>ভূমি মন্ত্রণালয়ের ই-নামজারি পোর্টাল <strong>mutation.land.gov.bd</strong>-তে মোবাইল নম্বর দিয়ে নিবন্ধন/লগইন করুন (নিকটস্থ ইউনিয়ন ডিজিটাল সেন্টার থেকেও আবেদন করা যায়)।</li>\n<li>নামজারির ধরন হিসেবে <strong>উত্তরাধিকার</strong> বেছে জমির বিবরণ (জেলা, উপজেলা, মৌজা, খতিয়ান, দাগ, পরিমাণ) দিন।</li>\n<li>সব ওয়ারিশের তথ্য ও হিস্যা একসঙ্গে দিন; কাগজপত্রের স্ক্যান কপি আপলোড করুন।</li>\n<li>আবেদন ফি অনলাইনে পরিশোধ করে জমা দিন এবং <strong>আবেদন নম্বর</strong> সংরক্ষণ করুন — অবস্থা এই নম্বর দিয়েই পোর্টালে দেখা যায়।</li>\n<li>শুনানি/তদন্তের নোটিশ এলে নির্ধারিত তারিখে মূল কাগজ নিয়ে হাজির হোন; অনলাইন শুনানির সুযোগ থাকলে পোর্টালের নির্দেশনা অনুসরণ করুন।</li>\n<li>আবেদন মঞ্জুর হলে ডিসিআর ফি অনলাইনে দিয়ে কিউআর কোডযুক্ত <strong>নতুন খতিয়ান ও ডিসিআর</strong> ডাউনলোড/প্রিন্ট করুন।</li>\n</ol>\n<h2>সরকারি ফি ও সময়</h2>\n<ul>\n<li>আবেদনের সময়: কোর্ট ফি <strong>২০ টাকা</strong> + নোটিশ জারি ফি <strong>৫০ টাকা</strong> = ৭০ টাকা।</li>\n<li>মঞ্জুরের পর: রেকর্ড সংশোধন ও ডিসিআর/খতিয়ান সরবরাহ মিলিয়ে <strong>১,১০০ টাকা</strong>।</li>\n<li>সব মিলিয়ে সরকারি ফি <strong>১,১৭০ টাকা</strong>, পুরোটাই অনলাইনে পরিশোধযোগ্য — এর বাইরে বাড়তি টাকা সরকারি ফি নয়।</li>\n<li>নিষ্পত্তির নির্ধারিত সময় সাধারণত <strong>২৮ দিন</strong>; আপত্তি, কাগজের ঘাটতি বা মাঠ তদন্তে বেশি সময় লাগতে পারে।</li>\n</ul>\n<h2>আপত্তি উঠলে বা আবেদন আটকালে</h2>\n<ul>\n<li>ওয়ারিশ সনদে নাম বাদ বা হিস্যা নিয়ে মতবিরোধ থাকলে আগে সনদ সংশোধন/পরিবারিক সম্মতি ঠিক করুন; প্রয়োজনে বণ্টননামা দলিল করে আলাদা খতিয়ানের পথ নিন।</li>\n<li>খতিয়ানে নাম/দাগে ভুল থাকলে মিস কেস বা সংশোধনের পথ লাগতে পারে — সম্পর্কিত গাইড দেখুন।</li>\n<li>আবেদন নামঞ্জুর হলে কারণ জেনে নির্ধারিত সময়ে রিভিউ/আপিলের সুযোগ আছে কিনা ভূমি অফিসে নিশ্চিত করুন।</li>\n<li>কেউ বাড়তি টাকা চাইলে ভূমি সেবা হটলাইন <strong>১৬১২২</strong>-এ অভিযোগ জানাতে পারেন।</li>\n</ul>\n<h2>সতর্কতা</h2>\n<ul>\n<li>সব ওয়ারিশকে বাদ দিয়ে একা আবেদন করলে পরে খতিয়ান বাতিলের ঝুঁকি থাকে — সবাইকে অন্তর্ভুক্ত করুন।</li>\n<li>ফি শুধু সরকারি পোর্টালে অনলাইনে দিন, রসিদ/আবেদন নম্বর সংরক্ষণ করুন। Repdoc বা কোনো প্রতিষ্ঠানের কেউ আপনার PIN বা OTP চাইবে না।</li>\n<li>নামজারি হয়ে গেলে নিজের নামে খাজনা হালনাগাদ করে দাখিলা সংগ্রহ করুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. বণ্টননামা ছাড়া কি ওয়ারিশ নামজারি হয়?</summary><p>হ্যাঁ, সব ওয়ারিশ একসঙ্গে আবেদন করলে যৌথ খতিয়ানে নামজারি বণ্টননামা ছাড়াই ওয়ারিশ সনদের ভিত্তিতে করা যায়। আলাদা খতিয়ান চাইলে নিবন্ধিত বণ্টননামা দলিল লাগবে।</p></details>\n<details><summary>২. ওয়ারিশ সনদ কোথা থেকে নেব?</summary><p>মৃত ব্যক্তির স্থায়ী ঠিকানার ইউনিয়ন পরিষদ, পৌরসভা বা সিটি করপোরেশন থেকে। সনদে সব ওয়ারিশের নাম ও সম্পর্ক ঠিক আছে কিনা যাচাই করুন।</p></details>\n<details><summary>৩. মোট খরচ কত?</summary><p>সরকারি ফি মোট ১,১৭০ টাকা — আবেদনে ৭০ টাকা, মঞ্জুরের পর ডিসিআরসহ ১,১০০ টাকা। পুরোটা অনলাইনে দিতে হয়।</p></details>\n<details><summary>৪. কতদিন লাগে?</summary><p>নির্ধারিত সময় সাধারণত ২৮ দিন, তবে আপত্তি বা কাগজের ঘাটতি থাকলে বেশি লাগতে পারে। আবেদন নম্বর দিয়ে পোর্টালে অবস্থা দেখুন।</p></details>\n<details><summary>৫. একজন ওয়ারিশ রাজি না হলে কী হবে?</summary><p>যৌথ আবেদনে সব ওয়ারিশের তথ্য লাগে। মতবিরোধ থাকলে পারিবারিক আলোচনা, বণ্টননামা বা প্রয়োজনে আইনি পরামর্শের পথ নিতে হতে পারে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/e-namjari-online-abedon-niyom/\">ই-নামজারি অনলাইন আবেদনের নিয়ম</a></li><li><a href=\"/blogs/bontonnama-dolil-uttoradhikar-jomi/\">বণ্টননামা দলিল ও উত্তরাধিকার জমি</a></li><li><a href=\"/blogs/warish-sonod-guide/\">ওয়ারিশ সনদ গাইড</a></li><li><a href=\"/blogs/mrittu-nibondhon-sonod-tolar-niyom/\">মৃত্যু নিবন্ধন সনদ তোলার নিয়ম</a></li><li><a href=\"/blogs/category/land-deeds/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: ভূমি মন্ত্রণালয়ের ই-নামজারি পোর্টাল mutation.land.gov.bd ও land.gov.bd-এর ফি তালিকা (কোর্ট ফি ২০ + নোটিশ ৫০ + ডিসিআর ১,১০০ টাকা) এবং যৌথ ওয়ারিশ নামজারিতে বণ্টননামা সংক্রান্ত ১১ ফেব্রুয়ারি ২০২৫-এর পরিপত্রের প্রতিবেদন; যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬। ফি ও নির্দেশনা বদলাতে পারে — আবেদনের আগে পোর্টালে সর্বশেষ তথ্য দেখে নিন।</em></p>", "cover_image": "blogs/uploads/93-warish-namjari-cover.webp", "cover_alt": "ওয়ারিশ সূত্রে নামজারি গাইডের কভার", "cat": "land-deeds", "status": "published", "featured": 0, "meta_title": "ওয়ারিশ সূত্রে জমি নামজারি করার নিয়ম | Repdoc", "meta_desc": "বণ্টননামা ছাড়া যৌথ ওয়ারিশ নামজারির নিয়ম, ওয়ারিশ সনদসহ কাগজপত্র, mutation.land.gov.bd-তে আবেদনের ধাপ ও ১,১৭০ টাকা সরকারি ফি জানুন।", "official_topic": "land", "related_tool_label": "", "related_tool_url": "", "tags": "ওয়ারিশ নামজারি, যৌথ নামজারি, ওয়ারিশ সনদ, ই-নামজারি, জমি", "related": ["e-namjari-online-abedon-niyom", "bontonnama-dolil-uttoradhikar-jomi", "warish-sonod-guide", "mrittu-nibondhon-sonod-tolar-niyom"]}]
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
