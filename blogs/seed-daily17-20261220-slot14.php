<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 14:00 prathomik shikkhok niyog 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot14') { http_response_code(404); exit('Not found'); }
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
[{"slug": "prathomik-shikkhok-niyog-abedon-niyom", "title": "প্রাথমিক বিদ্যালয়ে সহকারী শিক্ষক নিয়োগে আবেদনের নিয়ম", "excerpt": "সরকারি প্রাথমিক বিদ্যালয়ে সহকারী শিক্ষক নিয়োগের যোগ্যতা, অনলাইনে আবেদনের ধাপ, ফি পরিশোধ ও প্রবেশপত্র — বিজ্ঞপ্তি যাচাইয়ের সতর্কতাসহ গাইড।", "content_html": "<p>সরকারি প্রাথমিক বিদ্যালয়ে <strong>সহকারী শিক্ষক</strong> নিয়োগ বাংলাদেশের সবচেয়ে বড় সরকারি নিয়োগগুলোর একটি। নিয়োগ দেয় প্রাথমিক শিক্ষা অধিদপ্তর (DPE), আবেদন করতে হয় অনলাইনে টেলিটকের পোর্টালে। তবে প্রতিটি বিজ্ঞপ্তিতে পদসংখ্যা, আবেদনের তারিখ, ফি ও কোন জেলা-উপজেলার প্রার্থীরা আবেদন করতে পারবেন — এসব বদলায়। তাই এই গাইডে সাধারণ যোগ্যতা ও আবেদনের ধাপগুলো সাজিয়ে দেওয়া হয়েছে, কিন্তু <strong>আবেদনের আগে অবশ্যই প্রাথমিক শিক্ষা অধিদপ্তরের ওয়েবসাইটে (dpe.gov.bd) সর্বশেষ বিজ্ঞপ্তিটি নিজে পড়ে নিন</strong> — তারিখ বা ফি এই লেখা থেকে ধরে নেবেন না।</p>\n<h2>যোগ্যতা: সাধারণ শর্ত</h2>\n<ul>\n<li><strong>শিক্ষাগত যোগ্যতা:</strong> সাম্প্রতিক বিজ্ঞপ্তিগুলোতে স্বীকৃত বিশ্ববিদ্যালয় থেকে ন্যূনতম দ্বিতীয় শ্রেণি বা সমমানের সিজিপিএসহ (৪ স্কেলে ন্যূনতম ২.২৫, ৫ স্কেলে ন্যূনতম ২.৮) স্নাতক বা স্নাতক (সম্মান) বা সমমানের ডিগ্রি চাওয়া হয়েছে; শিক্ষাজীবনে কোনো স্তরে তৃতীয় বিভাগ/শ্রেণি গ্রহণযোগ্য নয় — বিজ্ঞপ্তিতে এই শর্ত আছে কিনা যাচাই করুন।</li>\n<li><strong>বয়স:</strong> বিজ্ঞপ্তিতে নির্দিষ্ট তারিখে বয়স গণনা করা হয়; সাম্প্রতিক নিয়োগে সাধারণত সর্বনিম্ন ২১ ও সর্বোচ্চ ৩২ বছর ধরা হয়েছে। আপনার বয়স হিসাব করতে দেখুন: <a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাবের নিয়ম</a>।</li>\n<li><strong>স্থায়ী বাসিন্দা শর্ত:</strong> নিয়োগ প্রক্রিয়া উপজেলা/শিক্ষা থানাভিত্তিক — প্রার্থী যে উপজেলা বা থানার স্থায়ী বাসিন্দা, সাধারণত সে এলাকার শূন্য পদেই তিনি বিবেচিত হন। আবেদনে নিজ জেলা, থানা বা উপজেলা ভুল করলে প্রার্থিতা বাতিল হতে পারে, তাই এই তথ্য সবচেয়ে যত্নে দিন। কোনো কোনো বিজ্ঞপ্তিতে নির্দিষ্ট বিভাগ বা জেলার প্রার্থীদের জন্যই আবেদন খোলা থাকে।</li>\n<li><strong>পদ ও গ্রেড:</strong> সহকারী শিক্ষক পদ জাতীয় বেতন স্কেলের ১৩তম গ্রেডের; বিজ্ঞপ্তিতে উল্লেখিত স্কেলটিই চূড়ান্ত ধরে নিন।</li>\n</ul>\n<h2>আবেদনের আগে যা প্রস্তুত রাখবেন</h2>\n<ul>\n<li>এসএসসি/সমমান, এইচএসসি/সমমান ও স্নাতক ডিগ্রির রোল, বোর্ড/বিশ্ববিদ্যালয়, পাসের বছর ও ফলাফলের তথ্য।</li>\n<li>জাতীয় পরিচয়পত্রের নম্বর ও জন্মতারিখ (সনদের সঙ্গে মিলিয়ে)।</li>\n<li>নির্ধারিত মাপের ছবি ও স্বাক্ষরের স্ক্যান — সাম্প্রতিক বিজ্ঞপ্তিতে ছবি ৩০০×৩০০ পিক্সেল ও স্বাক্ষর ৩০০×৮০ পিক্সেল চাওয়া হয়েছে; চলতি বিজ্ঞপ্তির নির্দেশনা দেখে মাপ ঠিক করুন।</li>\n<li>নিজের নামে থাকা সচল মোবাইল নম্বর — প্রবেশপত্র ও পরীক্ষার তথ্য এই নম্বরে এসএমএসে আসতে পারে, তাই আবেদনের পর নম্বরটি সচল রাখুন।</li>\n<li>ফি পরিশোধের জন্য টেলিটক প্রি-পেইড মোবাইল নম্বর (ফি-র পরিমাণ বিজ্ঞপ্তি অনুযায়ী বদলায়)।</li>\n</ul>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li><strong>বিজ্ঞপ্তি পড়ুন:</strong> dpe.gov.bd-তে প্রকাশিত বিজ্ঞপ্তিতে আপনার জেলা/উপজেলা অন্তর্ভুক্ত কিনা, যোগ্যতা ও শেষ তারিখ নিশ্চিত করুন।</li>\n<li><strong>পোর্টালে যান:</strong> আবেদন করতে হয় <strong>dpe.teletalk.com.bd</strong> পোর্টালে; সেখানে দেওয়া নির্দেশনা অনুসরণ করে Application Form-এ পদের নাম নির্বাচন করুন।</li>\n<li><strong>তথ্য যাচাই করে ফরম পূরণ:</strong> নাম, জন্মতারিখ, জেলা-উপজেলা, শিক্ষাগত তথ্য সনদ অনুযায়ী দিন। ভুল তথ্য দিলে যেকোনো পর্যায়ে প্রার্থিতা বাতিল হতে পারে।</li>\n<li><strong>ছবি ও স্বাক্ষর আপলোড:</strong> নির্ধারিত মাপে আপলোড করে প্রিভিউতে মুখ ও স্বাক্ষর স্পষ্ট দেখা যাচ্ছে কিনা দেখুন।</li>\n<li><strong>সাবমিট ও আবেদনপত্র সংরক্ষণ:</strong> সাবমিটের পর প্রাপ্ত আবেদনপত্রের কপি (ইউজার আইডিসহ) ডাউনলোড/প্রিন্ট করে রাখুন।</li>\n<li><strong>ফি পরিশোধ:</strong> বিজ্ঞপ্তির নির্দেশনা অনুযায়ী নির্ধারিত সময়ের মধ্যে টেলিটক প্রি-পেইড নম্বর থেকে এসএমএসের মাধ্যমে ফি জমা দিন; ফি জমা না হলে আবেদন চূড়ান্তভাবে গৃহীত হয় না। টেলিটকে ফি দেওয়ার সাধারণ নিয়ম: <a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a>।</li>\n</ol>\n<h2>প্রবেশপত্র ও পরীক্ষা</h2>\n<p>পরীক্ষার তারিখ, আসন বিন্যাস ও প্রবেশপত্র ডাউনলোডের তথ্য যথাসময়ে আবেদনে দেওয়া মোবাইল নম্বরে এসএমএস এবং dpe.gov.bd ও dpe.teletalk.com.bd পোর্টালের মাধ্যমে জানানো হয়। সাধারণত প্রথমে লিখিত পরীক্ষা হয় এবং লিখিত পরীক্ষায় নির্বাচিতদের মৌখিক পরীক্ষায় অংশ নিতে হয় — নম্বর বণ্টন ও ধাপ চলতি বিজ্ঞপ্তি অনুযায়ী যাচাই করুন। মৌখিক পরীক্ষার জন্য সিভি প্রস্তুত রাখতে দেখুন: <a href=\"/blogs/professional-cv-banano-guide/\">প্রফেশনাল সিভি বানানোর গাইড</a>।</p>\n<h2>সতর্কতা</h2>\n<ul>\n<li>কেউ চাকরি পাইয়ে দেওয়ার প্রতিশ্রুতি দিয়ে টাকা চাইলে দেবেন না — নিয়োগ হয় মেধা ও বিজ্ঞপ্তির নিয়ম অনুযায়ী। Repdoc বা কোনো প্রতিষ্ঠানের কেউ আপনার PIN বা OTP চাইবে না।</li>\n<li>শুধু dpe.gov.bd ও dpe.teletalk.com.bd-এর তথ্যকেই চূড়ান্ত ধরুন; ফেসবুক পেজ বা তৃতীয় পক্ষের সাইটের তারিখ-ফি ভুল হতে পারে।</li>\n<li>শেষ দিনের ভিড়ে সার্ভার ধীর হতে পারে — শেষ তারিখের আগেই আবেদন ও ফি সম্পন্ন করুন।</li>\n<li>একই বিজ্ঞপ্তিতে একাধিকবার আবেদন করলে প্রার্থিতা বাতিল হতে পারে; ভুল হলে বিজ্ঞপ্তির নির্দেশনা অনুযায়ী করণীয় জেনে নিন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. প্রাথমিক শিক্ষক নিয়োগে আবেদন কোথায় করতে হয়?</summary><p>অনলাইনে dpe.teletalk.com.bd পোর্টালে। বিজ্ঞপ্তি প্রকাশিত হয় প্রাথমিক শিক্ষা অধিদপ্তরের ওয়েবসাইট dpe.gov.bd-তে — আবেদনের আগে সেখান থেকে সর্বশেষ বিজ্ঞপ্তি পড়ে নিন।</p></details>\n<details><summary>২. শিক্ষাগত যোগ্যতা কী লাগে?</summary><p>সাম্প্রতিক বিজ্ঞপ্তিতে ন্যূনতম দ্বিতীয় শ্রেণি বা সমমানের সিজিপিএসহ (৪ স্কেলে ২.২৫, ৫ স্কেলে ২.৮) স্নাতক বা সমমানের ডিগ্রি চাওয়া হয়েছে এবং কোনো স্তরে তৃতীয় বিভাগ গ্রহণযোগ্য নয়। চলতি বিজ্ঞপ্তিতে শর্ত যাচাই করুন।</p></details>\n<details><summary>৩. আবেদন ফি কত?</summary><p>ফি বিজ্ঞপ্তি অনুযায়ী বদলায় এবং টেলিটক প্রি-পেইড নম্বর থেকে এসএমএসে পরিশোধ করতে হয়। চলতি বিজ্ঞপ্তিতে উল্লেখিত পরিমাণ ও সময়সীমা দেখে ফি জমা দিন; ফি জমা না হলে আবেদন চূড়ান্ত হয় না।</p></details>\n<details><summary>৪. অন্য উপজেলার পদে আবেদন করা যায় কি?</summary><p>সাধারণত নিয়োগ উপজেলা/শিক্ষা থানাভিত্তিক — নিজ উপজেলা বা থানার শূন্য পদেই প্রার্থী বিবেচিত হন। আবেদনে জেলা-উপজেলা ভুল করলে প্রার্থিতা বাতিল হতে পারে।</p></details>\n<details><summary>৫. প্রবেশপত্র কীভাবে পাব?</summary><p>পরীক্ষার তারিখ ও প্রবেশপত্র ডাউনলোডের তথ্য আবেদনে দেওয়া মোবাইল নম্বরে এসএমএস এবং dpe.gov.bd ও dpe.teletalk.com.bd পোর্টালে জানানো হয়।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাবের নিয়ম</a></li><li><a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a></li><li><a href=\"/blogs/professional-cv-banano-guide/\">প্রফেশনাল সিভি বানানোর গাইড</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: প্রাথমিক শিক্ষা অধিদপ্তর — <a href=\"https://dpe.gov.bd\">dpe.gov.bd</a> (নিয়োগ বিজ্ঞপ্তি) ও আবেদন পোর্টাল <a href=\"http://dpe.teletalk.com.bd\">dpe.teletalk.com.bd</a> (লাইভ যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬); যোগ্যতা ও প্রক্রিয়ার সাধারণ ধারা সাম্প্রতিক প্রকাশিত বিজ্ঞপ্তির ভিত্তিতে। পদসংখ্যা, তারিখ, ফি ও জেলা-উপজেলার আওতা প্রতিটি বিজ্ঞপ্তিতে বদলায় — আবেদনের আগে চলতি বিজ্ঞপ্তি নিজে পড়ে নিশ্চিত করুন।</em></p>\n", "cover_image": "blogs/uploads/90-prathomik-shikkhok-cover.webp", "cover_alt": "প্রাথমিক শিক্ষক নিয়োগ গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "প্রাথমিক সহকারী শিক্ষক নিয়োগে আবেদনের নিয়ম | Repdoc", "meta_desc": "প্রাথমিক বিদ্যালয়ে সহকারী শিক্ষক নিয়োগের যোগ্যতা, dpe.teletalk.com.bd-তে আবেদনের ধাপ, ফি ও প্রবেশপত্রের নিয়ম জানুন।", "official_topic": "chakri", "related_tool_label": "", "related_tool_url": "", "tags": "প্রাথমিক শিক্ষক নিয়োগ, সহকারী শিক্ষক, DPE, সরকারি চাকরি", "related": ["sarkari-chakri-boyosh-hishab-niyom", "teletalk-chakrir-abedon-fee-porishodh-niyom", "professional-cv-banano-guide"]}]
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
