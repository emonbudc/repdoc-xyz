<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 22:00 pani unnyon board niyog 2026-12-25. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1225-slot22') { http_response_code(404); exit('Not found'); }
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
[{"slug": "pani-unnyon-board-niyog-abedon-niyom", "title": "পানি উন্নয়ন বোর্ড নিয়োগ বিজ্ঞপ্তি: ৮৭৯ পদে আবেদনের নিয়ম ও শেষ তারিখ", "excerpt": "বাপাউবোতে ৮৭৯ পদে নিয়োগ: পদভিত্তিক যোগ্যতা ও ফি, বয়সসীমা, jobs.bwdb.gov.bd-এ আবেদনের ধাপ এবং আগের আবেদনকারীদের জন্য নির্দেশনা।", "content_html": "<p>বাংলাদেশ পানি উন্নয়ন বোর্ডে (বাপাউবো) <strong>৪টি পদে মোট ৮৭৯ জন</strong> নিয়োগ দেওয়া হবে। সবচেয়ে বেশি পদ ওয়ার্ক অ্যাসিস্ট্যান্টে (৪৬৮টি) এবং অফিস সহায়কে (২৮৪টি); এছাড়া সহকারী পরিচালক (প্রশাসন) ৩০টি ও হিসাব করণিক ৯৭টি পদ রয়েছে। আবেদন চলছে <strong>৩ ডিসেম্বর ২০২৬ সকাল ৯টা থেকে ৪ জানুয়ারি ২০২৭ বিকেল ৪টা পর্যন্ত</strong>, শুধু অনলাইনে বাপাউবোর নিজস্ব নিয়োগ পোর্টালে। গুরুত্বপূর্ণ শর্ত: <strong>আগের বিজ্ঞপ্তিতে যাঁরা এসব পদে আবেদন করেছেন, তাঁদের নতুন করে আবেদন করতে হবে না</strong> — নিজের ইউজার আইডিতে ঢুকে আবেদন গৃহীত আছে কি না যাচাই করে নিন। এই গাইডে পদভিত্তিক যোগ্যতা, ফি, বয়স ও আবেদনের ধাপ সাজানো হয়েছে; আবেদনের আগে অফিসিয়াল বিজ্ঞপ্তিতে নিজের পদ মিলিয়ে নেওয়া বাধ্যতামূলক।</p>\n<h2>এক নজরে নিয়োগ</h2>\n<ul>\n<li><strong>প্রতিষ্ঠান:</strong> বাংলাদেশ পানি উন্নয়ন বোর্ড (বাপাউবো), পানি সম্পদ মন্ত্রণালয়ের অধীন স্বায়ত্তশাসিত প্রতিষ্ঠান।</li>\n<li><strong>মোট পদ:</strong> ৮৭৯টি, ৪টি পদে — সহকারী পরিচালক (প্রশাসন) ৩০, ওয়ার্ক অ্যাসিস্ট্যান্ট ৪৬৮, হিসাব করণিক ৯৭, অফিস সহায়ক ২৮৪। পদসংখ্যা কম-বেশি হতে পারে বলে বিজ্ঞপ্তিতে উল্লেখ আছে।</li>\n<li><strong>আবেদনের সময়:</strong> ৩ ডিসেম্বর ২০২৬ সকাল ৯টা থেকে ৪ জানুয়ারি ২০২৭ বিকেল ৪টা পর্যন্ত, শুধু অনলাইনে।</li>\n<li><strong>আবেদন পোর্টাল:</strong> jobs.bwdb.gov.bd — এই নিয়োগের একমাত্র অফিসিয়াল আবেদন মাধ্যম; হার্ডকপি বা ডাকযোগে আবেদন নেওয়া হবে না।</li>\n<li><strong>বয়স:</strong> ১ নভেম্বর ২০২৬ তারিখে বয়স সর্বোচ্চ ৩২ বছরের মধ্যে হতে হবে; বয়স প্রমাণে এসএসসি বা সমমানের সনদ ছাড়া প্রশংসাপত্র/এফিডেভিট গ্রহণযোগ্য নয়। বয়সের হিসাবের নিয়ম দেখুন: <a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাবের নিয়ম</a>।</li>\n</ul>\n<h2>পদ, গ্রেড ও যোগ্যতা</h2>\n<ul>\n<li><strong>সহকারী পরিচালক (প্রশাসন) — ৩০টি, গ্রেড-৯ (বেতন ৪৪,০০০–১,০৫,৯০০ টাকা):</strong> কোনো পর্যায়ে তৃতীয় শ্রেণি/বিভাগ ছাড়া সম্মানসহ স্নাতকোত্তর ডিগ্রি; এমএস ওয়ার্ড, পাওয়ার পয়েন্ট ও এক্সেল ব্যবহারে দক্ষতা থাকতে হবে।</li>\n<li><strong>ওয়ার্ক অ্যাসিস্ট্যান্ট — ৪৬৮টি, গ্রেড-১৬ (২১,৯০০–৫২,৯০০ টাকা):</strong> এইচএসসি বা সমমান পাস এবং নির্মাণকাজে অন্তত এক বছরের বাস্তব অভিজ্ঞতা।</li>\n<li><strong>হিসাব করণিক — ৯৭টি, গ্রেড-১৬ (২১,৯০০–৫২,৯০০ টাকা):</strong> বাণিজ্য বিভাগ থেকে এইচএসসি বা সমমান পাস; এমএস ওয়ার্ড ও এক্সেল পরিচালনায় দক্ষতা থাকতে হবে।</li>\n<li><strong>অফিস সহায়ক — ২৮৪টি, গ্রেড-২০ (২০,০০০–৪৮,৪০০ টাকা):</strong> এসএসসি বা সমমান পাস।</li>\n<li>৪ জানুয়ারি ২০২৭-এর মধ্যে শিক্ষাগত যোগ্যতার <strong>চূড়ান্ত ফল</strong> পাওয়া প্রার্থীরাই আবেদন করতে পারবেন; ফল প্রকাশ হয়নি (Appeared) এমন প্রার্থীরা যোগ্য নন। সরকারি/আধা-সরকারি/স্বায়ত্তশাসিত প্রতিষ্ঠানে কর্মরতদের কর্তৃপক্ষের অনাপত্তিপত্র নিয়ে আবেদন করতে হবে।</li>\n</ul>\n<h2>আবেদন ফি কত</h2>\n<ul>\n<li><strong>সহকারী পরিচালক (প্রশাসন):</strong> ২০০ টাকা।</li>\n<li><strong>ওয়ার্ক অ্যাসিস্ট্যান্ট ও হিসাব করণিক:</strong> ১০০ টাকা।</li>\n<li><strong>অফিস সহায়ক:</strong> ৫০ টাকা।</li>\n<li>সব ফি <strong>অফেরতযোগ্য</strong> এবং অনলাইনেই পরিশোধ করতে হবে — পোর্টালের নির্দেশনা অনুযায়ী পেমেন্ট সম্পন্ন না হলে আবেদন গৃহীত হবে না। অন্য নিয়োগে টেলিটক SMS ফির নিয়ম জানতে দেখুন: <a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a>।</li>\n</ul>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li>ব্রাউজারে অফিসিয়াল পোর্টাল <strong>jobs.bwdb.gov.bd</strong>-এ যান এবং প্রথমে <strong>Registration</strong> করে ইউজার আইডি ও পাসওয়ার্ড তৈরি করুন। আগের বিজ্ঞপ্তিতে আবেদন করে থাকলে নতুন আবেদন না করে সেই আইডিতে লগইন করে আবেদনের অবস্থা যাচাই করুন।</li>\n<li>লগইন করে পছন্দের <strong>পদ নির্বাচন</strong> করুন এবং ব্যক্তিগত তথ্য, শিক্ষাগত যোগ্যতা ও ঠিকানা নির্ভুলভাবে পূরণ করুন — ভুল/মিথ্যা তথ্য প্রমাণিত হলে যেকোনো পর্যায়ে প্রার্থিতা বাতিল হতে পারে।</li>\n<li><strong>সাদা ব্যাকগ্রাউন্ডে সদ্য তোলা রঙিন ছবি</strong> ও স্বাক্ষর আপলোড করুন; মুখমণ্ডল স্পষ্ট দেখা যেতে হবে, কালো ব্যাকগ্রাউন্ডের ছবি চলবে না। ছবির সাইজ কমানোর নিয়ম: <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a>।</li>\n<li>আবেদনের সময় শিক্ষাগত যোগ্যতার সনদ বা অন্য প্রমাণক <strong>আপলোড করতে হবে না</strong> — সেগুলো মৌখিক পরীক্ষার সময় সত্যায়িত অনুলিপিসহ জমা দিতে হবে।</li>\n<li>ফরম দাখিল করে পোর্টালের নির্দেশনা অনুযায়ী <strong>অনলাইনে ফি পরিশোধ</strong> করুন এবং আবেদনের কপি/পেমেন্টের প্রমাণ সংরক্ষণ করুন। একই ডিভাইসে একই সময়ে একাধিক প্রার্থীর লগইন করে আবেদন না করার পরামর্শ দেওয়া হয়েছে।</li>\n</ol>\n<h2>পরীক্ষা ও প্রবেশপত্র</h2>\n<p>প্রাথমিকভাবে যোগ্য প্রার্থীরা লিখিত পরীক্ষায় অংশ নেবেন; প্রবেশপত্র নিজের ইউজার আইডি ও পাসওয়ার্ড দিয়ে পোর্টাল থেকে ডাউনলোড করে প্রিন্ট করতে হবে। লিখিত পরীক্ষায় উত্তীর্ণরা মৌখিক পরীক্ষায় এবং প্রযোজ্য ক্ষেত্রে ব্যবহারিক পরীক্ষায় অংশ নেবেন — মৌখিক/ব্যবহারিকের জন্য আলাদা প্রবেশপত্র দেওয়া হবে না। পরীক্ষার স্থান, তারিখ ও সময় বাপাউবোর ওয়েবসাইটে প্রকাশ করা হবে। আবেদন বা ফি জমায় সমস্যা হলে অফিস চলাকালে <strong>০২-২২২২৩০৩০৩</strong> নম্বরে যোগাযোগ করা যাবে। অন্য চলমান নিয়োগের উদাহরণ: <a href=\"/blogs/dudok-niyog-abedon-niyom-2026/\">দুদক নিয়োগে আবেদনের নিয়ম</a>।</p>\n<h2>সতর্কতা</h2>\n<ul>\n<li>চাকরি পাইয়ে দেওয়ার নামে কেউ টাকা চাইলে দেবেন না — নিয়োগ সম্পূর্ণ অফিসিয়াল পোর্টাল ও পরীক্ষার মাধ্যমে হয়; আবেদন ফি ছাড়া অন্য কোনো টাকা লাগে না।</li>\n<li>শেষ দিন ৪ জানুয়ারির ভিড়ে সার্ভার ধীর হতে পারে — আগেই আবেদন ও ফি জমা শেষ করুন।</li>\n<li>ইউজার আইডি ও পাসওয়ার্ড যত্নে রাখুন — প্রবেশপত্র ডাউনলোডে এগুলোই লাগবে; কারো সঙ্গে PIN/OTP ভাগ করবেন না।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. পানি উন্নয়ন বোর্ডে মোট কত পদে নিয়োগ হচ্ছে?</summary><p>৪টি পদে মোট ৮৭৯ জন: সহকারী পরিচালক (প্রশাসন) ৩০, ওয়ার্ক অ্যাসিস্ট্যান্ট ৪৬৮, হিসাব করণিক ৯৭ ও অফিস সহায়ক ২৮৪ জন।</p></details>\n<details><summary>২. আবেদনের শেষ তারিখ কবে?</summary><p>৪ জানুয়ারি ২০২৭ বিকেল ৪টা পর্যন্ত jobs.bwdb.gov.bd পোর্টালে অনলাইনে আবেদন করা যাবে।</p></details>\n<details><summary>৩. আবেদন ফি কত টাকা?</summary><p>সহকারী পরিচালক পদে ২০০ টাকা, ওয়ার্ক অ্যাসিস্ট্যান্ট ও হিসাব করণিক পদে ১০০ টাকা এবং অফিস সহায়ক পদে ৫০ টাকা; সবই অফেরতযোগ্য ও অনলাইনে পরিশোধযোগ্য।</p></details>\n<details><summary>৪. আগে আবেদন করে থাকলে কি আবার আবেদন করতে হবে?</summary><p>না। আগের বিজ্ঞপ্তিগুলোর বিপরীতে যাঁরা এসব পদে আবেদন করেছেন, তাঁদের নতুন করে আবেদন লাগবে না; নিজের ইউজার আইডিতে লগইন করে আবেদন গৃহীত আছে কি না যাচাই করে নিন।</p></details>\n<details><summary>৫. বয়সসীমা কত?</summary><p>১ নভেম্বর ২০২৬ তারিখে বয়স সর্বোচ্চ ৩২ বছরের মধ্যে হতে হবে; বয়স প্রমাণে এসএসসি বা সমমানের সনদই গ্রহণযোগ্য।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a></li><li><a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাবের নিয়ম</a></li><li><a href=\"/blogs/dudok-niyog-abedon-niyom-2026/\">দুদক নিয়োগে আবেদনের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: অফিসিয়াল নিয়োগ পোর্টাল jobs.bwdb.gov.bd (২৫ ডিসেম্বর ২০২৬ লাইভ যাচাই করা) এবং ২৫ নভেম্বর ২০২৬-এর নিয়োগ বিজ্ঞপ্তির তথ্য। পদভিত্তিক শর্ত ও পরীক্ষার তারিখ অফিসিয়াল বিজ্ঞপ্তি/পোর্টালেই চূড়ান্ত — আবেদনের আগে সেখানে মিলিয়ে নিন।</em></p>\n", "cover_image": "blogs/uploads/183-pani-unnyon-board-niyog-cover.webp", "cover_alt": "পানি উন্নয়ন বোর্ড নিয়োগ গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "পানি উন্নয়ন বোর্ড নিয়োগ: ৮৭৯ পদে আবেদনের নিয়ম | Repdoc", "meta_desc": "পানি উন্নয়ন বোর্ডে ৮৭৯ পদে নিয়োগ: আবেদনের শেষ তারিখ ৪ জানুয়ারি ২০২৭, ফি ৫০–২০০ টাকা, যোগ্যতা ও অনলাইন আবেদনের ধাপ জানুন।", "official_topic": "bwdb-niyog", "related_tool_label": "", "related_tool_url": "", "tags": "পানি উন্নয়ন বোর্ড নিয়োগ, বাপাউবো, BWDB, সরকারি চাকরি", "related": ["teletalk-chakrir-abedon-fee-porishodh-niyom", "sarkari-chakri-boyosh-hishab-niyom", "dudok-niyog-abedon-niyom-2026"]}]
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
