<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 14:00 bpsc non-cadre 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot14') { http_response_code(404); exit('Not found'); }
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
[{"slug": "bpsc-non-cadre-niyog-abedon-niyom-2026", "title": "বিপিএসসি নন-ক্যাডার সমন্বিত নিয়োগ ২০২৬: আবেদনের নিয়ম, ফি ও বয়সসীমা", "excerpt": "বিপিএসসি নন-ক্যাডার বিজ্ঞপ্তি (১২৪-১৫৬)/২০২৬-এ ৯ম-১২তম গ্রেডের পদ, আবেদন ৩০ ডিসেম্বর ২০২৬ থেকে ২০ জানুয়ারি ২০২৭, ফি ২০০/১৫০/৫০ টাকা ও বয়সসীমার নিয়ম।", "content_html": "<p>বাংলাদেশ সরকারী কর্ম কমিশন (বিপিএসসি) <strong>নন-ক্যাডার নিয়োগ বিজ্ঞপ্তি নম্বর (১২৪-১৫৬)/২০২৬ (সমন্বিত)</strong> প্রকাশ করেছে — তারিখ ২০ ডিসেম্বর ২০২৬। এই সমন্বিত বিজ্ঞপ্তিতে <strong>৯ম, ১০ম, ১১তম ও ১২তম গ্রেডের</strong> কারিগরি ও অকারিগরি পদ রয়েছে। অনলাইনে আবেদন শুরু হবে <strong>৩০ ডিসেম্বর ২০২৬ দুপুর ১২টা</strong> থেকে, শেষ সময় <strong>২০ জানুয়ারি ২০২৭ সন্ধ্যা ৬টা</strong>। আবেদনের ধাপ, ফি ও বয়সসীমার নিয়ম এই গাইডে অফিসিয়াল বিজ্ঞপ্তি অনুযায়ী সাজানো হয়েছে।</p>\n<p><strong>পদসংখ্যা নিয়ে সতর্কতা:</strong> অফিসিয়াল বিজ্ঞপ্তিতে সর্বমোট পদের সংখ্যা আলাদা করে বলা হয়নি; প্রতিটি পদের বিপরীতে পদসংখ্যা সারণিতে দেওয়া আছে এবং বিজ্ঞপ্তির ২২ নম্বর শর্ত অনুযায়ী পদসংখ্যা বাড়তে বা কমতে পারে। সামাজিক মাধ্যমে ঘুরতে থাকা মোট সংখ্যার ওপর ভরসা না করে নিজের পদের ক্রমিক নম্বর ধরে অফিসিয়াল সারণি দেখুন।</p>\n<h2>কোন কোন গ্রেডের পদ আছে</h2>\n<ul>\n<li><strong>৯ম গ্রেড:</strong> ক্রমিক নম্বর ১২৪-১৪৬ ও ১৫৬ — কারিগরি ও অকারিগরি পদ।</li>\n<li><strong>১০ম গ্রেড:</strong> ক্রমিক নম্বর ১৪৭-১৫৩ — কারিগরি ও অকারিগরি পদ।</li>\n<li><strong>১১তম গ্রেড:</strong> ক্রমিক নম্বর ১৫৪ — কারিগরি পদ।</li>\n<li><strong>১২তম গ্রেড:</strong> ক্রমিক নম্বর ১৫৫ — কারিগরি/পেশাগত পদ।</li>\n</ul>\n<p>প্রতিটি পদের মন্ত্রণালয়/দপ্তর, বেতন স্কেল, শিক্ষাগত যোগ্যতা, অভিজ্ঞতা ও বিষয় কোড বিজ্ঞপ্তির সারণিতে পদভিত্তিক দেওয়া আছে। আবেদনের আগে নিজের যোগ্যতার সঙ্গে পদের শর্ত মিলিয়ে নিন — শর্ত না মিললে আবেদন বাতিল হতে পারে।</p>\n<h2>বয়সসীমা ও যোগ্যতা</h2>\n<ul>\n<li>বয়স গণনা করা হবে <strong>০১ ডিসেম্বর ২০২৬</strong> তারিখে; সারণির ৮ নম্বর কলামে প্রতিটি পদের বিপরীতে বয়সসীমা দেওয়া আছে (পড়া এন্ট্রিগুলোতে <strong>৩২ বছর</strong> দেখা গেছে) — নিজের পদের কলামটি অবশ্যই মিলিয়ে নিন।</li>\n<li>বিজ্ঞপ্তির ২.১ শর্ত অনুযায়ী ০১.১২.২০২৬ তারিখে বয়স সংশ্লিষ্ট পদের বয়সসীমার মধ্যে থাকতে হবে; ২.২-২.৫ শর্তে বয়স সংক্রান্ত আরও বিধান আছে, প্রযোজ্য ক্ষেত্রে সেগুলো পড়ে নিন।</li>\n<li>বয়স হিসাবের নিয়ম নিয়ে দ্বিধা থাকলে দেখুন: <a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাবের নিয়ম</a>।</li>\n<li>শিক্ষাগত যোগ্যতা, অভিজ্ঞতা ও অন্যান্য শর্ত পদভিত্তিক — বিজ্ঞপ্তির সারণি ও শর্তাবলি থেকে যাচাই করুন; অনুমান করে আবেদন করবেন না।</li>\n</ul>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li>টেলিটকের ওয়েব ঠিকানা <strong>bpsc.teletalk.com.bd</strong> অথবা কমিশনের ওয়েবসাইট <strong>bpsc.gov.bd</strong>-তে গিয়ে <strong>Non-cadre</strong> অপশন নির্বাচন করুন।</li>\n<li><strong>বিপিএসসি ফরম-5A</strong> অনলাইনে পূরণ করুন — আবেদন পূরণ শুরু <strong>৩০.১২.২০২৬ দুপুর ১২টা</strong>, শেষ <strong>২০.০১.২০২৭ সন্ধ্যা ৬টা</strong>।</li>\n<li>ফরমে নিজের পদের ক্রমিক নম্বর, ব্যক্তিগত তথ্য, শিক্ষাগত যোগ্যতা ও ছবি/স্বাক্ষর বিজ্ঞপ্তির নির্দেশনা অনুযায়ী দিন; সাবমিটের আগে সব তথ্য আবার মিলিয়ে দেখুন।</li>\n<li>সাবমিটের পর পাওয়া <strong>User ID</strong> সংরক্ষণ করুন — ফি জমা ও পরবর্তী ধাপে এটি লাগবে। আবেদনকারীর কপি (Applicant's Copy) ডাউনলোড করে সংরক্ষণ করুন।</li>\n<li>নির্ধারিত সময়ের মধ্যে টেলিটক প্রি-পেইড মোবাইল থেকে SMS-এ পরীক্ষার ফি জমা দিন (নিচের অংশ দেখুন)।</li>\n</ol>\n<h2>পরীক্ষার ফি ও জমা দেওয়ার নিয়ম</h2>\n<ul>\n<li><strong>৯ম গ্রেড</strong> (ক্রমিক ১২৪-১৪৬, ১৫৬): <strong>২০০ টাকা</strong>।</li>\n<li><strong>১০ম গ্রেড</strong> (ক্রমিক ১৪৭-১৫৩): <strong>২০০ টাকা</strong>।</li>\n<li><strong>১১তম গ্রেড</strong> (ক্রমিক ১৫৪): <strong>১৫০ টাকা</strong>।</li>\n<li><strong>১২তম গ্রেড</strong> (ক্রমিক ১৫৫): <strong>১৫০ টাকা</strong>।</li>\n<li><strong>অনগ্রসর নাগরিক</strong> (সব গ্রেড): <strong>৫০ টাকা</strong>।</li>\n<li>ফি জমা দিতে হবে যেকোনো <strong>টেলিটক প্রি-পেইড মোবাইল নম্বর থেকে SMS পাঠিয়ে 16222 নম্বরে</strong>, বিজ্ঞপ্তির ৭ নম্বর শর্তের পদ্ধতি অনুযায়ী।</li>\n<li>২০ জানুয়ারি ২০২৭ সন্ধ্যা ৬টার মধ্যে User ID পাওয়া প্রার্থীরা পরবর্তী <strong>৭২ ঘণ্টার মধ্যে, অর্থাৎ ২৩ জানুয়ারি ২০২৭ সন্ধ্যা ৬টার মধ্যে</strong> SMS-এ ফি জমা দিতে পারবেন। ফি জমা না হলে আবেদন সম্পূর্ণ হবে না।</li>\n</ul>\n<p>টেলিটকে SMS-এ ফি দেওয়ার সাধারণ পদ্ধতি ও সতর্কতা জানতে দেখুন: <a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a>।</p>\n<h2>হার্ড কপি ও পরবর্তী ধাপ</h2>\n<ul>\n<li>আবেদনকারীর কপি ও সব সনদপত্রের কপি নিজের কাছে সংরক্ষণ করুন; মৌখিক পরীক্ষার পর্যায়ে কাগজপত্র যাচাই হয়, তখন মূল কপি লাগতে পারে।</li>\n<li>হার্ড কপি জমা সংক্রান্ত কোনো নির্দেশনা থাকলে তা বিজ্ঞপ্তির শর্তাবলিতেই থাকবে — নিজের পদের জন্য প্রযোজ্য শর্ত পড়ে নিশ্চিত হোন, অন্য বিজ্ঞপ্তির নিয়ম এখানে ধরে নেবেন না।</li>\n<li>পরীক্ষা সংক্রান্ত পরবর্তী তথ্য কমিশনের ওয়েবসাইট ও SMS-এর মাধ্যমে জানানো হয়; আবেদনে দেওয়া মোবাইল নম্বর সচল রাখুন।</li>\n<li>অন্য সরকারি নিয়োগের আবেদন পদ্ধতি মিলিয়ে দেখতে পারেন: <a href=\"/blogs/prathomik-shikkhok-niyog-abedon-niyom/\">প্রাথমিক শিক্ষক নিয়োগে আবেদনের নিয়ম</a>।</li>\n</ul>\n<h2>সতর্কতা</h2>\n<ul>\n<li>আবেদন ও ফি শুধু অফিসিয়াল পোর্টাল (bpsc.teletalk.com.bd / bpsc.gov.bd) ও টেলিটক SMS-এর মাধ্যমেই করুন; চাকরি পাইয়ে দেওয়ার নামে কেউ অর্থ চাইলে দেবেন না।</li>\n<li>কেউ ফোন করে <strong>PIN/OTP</strong> চাইলে দেবেন না — কমিশন বা টেলিটক কখনো PIN/OTP চায় না।</li>\n<li>শেষ দিনের ভিড় এড়াতে আবেদন শুরুর প্রথম দিকেই ফরম পূরণ ও ফি জমা শেষ করুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. বিপিএসসি নন-ক্যাডার সমন্বিত বিজ্ঞপ্তিতে আবেদন কবে থেকে কবে পর্যন্ত?</summary><p>অনলাইনে বিপিএসসি ফরম-5A পূরণ শুরু ৩০ ডিসেম্বর ২০২৬ দুপুর ১২টা, শেষ ২০ জানুয়ারি ২০২৭ সন্ধ্যা ৬টা। User ID পাওয়া প্রার্থীরা ২৩ জানুয়ারি ২০২৭ সন্ধ্যা ৬টার মধ্যে SMS-এ ফি জমা দিতে পারবেন।</p></details>\n<details><summary>২. কোন কোন গ্রেডের পদ আছে এই বিজ্ঞপ্তিতে?</summary><p>৯ম গ্রেড (ক্রমিক ১২৪-১৪৬ ও ১৫৬), ১০ম গ্রেড (১৪৭-১৫৩), ১১তম গ্রেড (১৫৪) ও ১২তম গ্রেড (১৫৫) — কারিগরি ও অকারিগরি পদ মিলিয়ে। পদভিত্তিক যোগ্যতা বিজ্ঞপ্তির সারণিতে দেখুন।</p></details>\n<details><summary>৩. আবেদন ফি কত টাকা?</summary><p>৯ম ও ১০ম গ্রেডে ২০০ টাকা, ১১তম ও ১২তম গ্রেডে ১৫০ টাকা এবং অনগ্রসর নাগরিকদের সব গ্রেডে ৫০ টাকা। ফি টেলিটক প্রি-পেইড নম্বর থেকে SMS-এ 16222 নম্বরে জমা দিতে হয়।</p></details>\n<details><summary>৪. বয়সসীমা কত এবং কোন তারিখে গণনা হবে?</summary><p>বয়স গণনা হবে ০১ ডিসেম্বর ২০২৬ তারিখে। সারণির ৮ নম্বর কলামে পদভিত্তিক বয়সসীমা দেওয়া আছে (পড়া এন্ট্রিতে ৩২ বছর) — নিজের পদের কলাম মিলিয়ে নিন এবং ২.২-২.৫ শর্তের বিধানও দেখুন।</p></details>\n<details><summary>৫. মোট কতটি পদে নিয়োগ হবে?</summary><p>অফিসিয়াল বিজ্ঞপ্তিতে সর্বমোট পদের সংখ্যা আলাদা করে বলা হয়নি; প্রতিটি পদের বিপরীতে সংখ্যা সারণিতে আছে এবং ২২ নম্বর শর্ত অনুযায়ী পদসংখ্যা বাড়তে বা কমতে পারে। তাই বাইরে ঘুরতে থাকা মোট সংখ্যার ওপর ভরসা না করে অফিসিয়াল সারণি দেখুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাবের নিয়ম</a></li><li><a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a></li><li><a href=\"/blogs/prathomik-shikkhok-niyog-abedon-niyom/\">প্রাথমিক শিক্ষক নিয়োগে আবেদনের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: বাংলাদেশ সরকারী কর্ম কমিশনের অফিসিয়াল ওয়েবসাইটে প্রকাশিত নন-ক্যাডার নিয়োগ বিজ্ঞপ্তি নম্বর (১২৪-১৫৬)/২০২৬ (সমন্বিত), তারিখ ২০ ডিসেম্বর ২০২৬ — <a href=\"https://bpsc.gov.bd/\">bpsc.gov.bd</a> (চলমান নিয়োগ বিজ্ঞপ্তি: নন-ক্যাডার); যাচাই করা হয়েছে ২২ ডিসেম্বর ২০২৬। পদ, যোগ্যতা, ফি ও সময়সীমা সংশোধনীতে বদলাতে পারে — আবেদনের আগে অফিসিয়াল বিজ্ঞপ্তিই চূড়ান্ত।</em></p>\n", "cover_image": "blogs/uploads/124-bpsc-non-cadre-cover.webp", "cover_alt": "বিপিএসসি নন-ক্যাডার নিয়োগ গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "বিপিএসসি নন-ক্যাডার নিয়োগ ২০২৬ আবেদনের নিয়ম | Repdoc", "meta_desc": "বিপিএসসি নন-ক্যাডার সমন্বিত বিজ্ঞপ্তি (১২৪-১৫৬)/২০২৬: আবেদনের সময়সীমা, গ্রেডভিত্তিক ফি, বয়সসীমা ও অনলাইনে ফরম-5A পূরণের ধাপ জানুন।", "official_topic": "chakri", "related_tool_label": "", "related_tool_url": "", "tags": "বিপিএসসি, নন-ক্যাডার নিয়োগ, সরকারি চাকরি, BPSC", "related": ["sarkari-chakri-boyosh-hishab-niyom", "teletalk-chakrir-abedon-fee-porishodh-niyom", "prathomik-shikkhok-niyog-abedon-niyom"]}]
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
