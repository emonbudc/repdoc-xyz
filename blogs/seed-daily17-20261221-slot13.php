<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 13:00 dolil tallashi 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot13') { http_response_code(404); exit('Not found'); }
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
[{"slug": "dolil-tallashi-encumbrance-certificate-niyom", "title": "দলিল তল্লাশি ও দায়মুক্তির সনদ তোলার নিয়ম", "excerpt": "জমি কেনা/ব্যাংক ঋণের আগে সাব-রেজিস্ট্রি অফিসে দলিল তল্লাশি ও দায়মুক্তির সনদ (NEC) তোলার নিয়ম, কত বছরের রেকর্ড, ফি ও রিপোর্ট পড়ার উপায়।", "content_html": "<p>জমি কেনা বা ব্যাংক ঋণের আগে শুধু বিক্রেতার হাতে থাকা দলিল দেখলেই হয় না — ওই জমি আগে কারও কাছে <strong>বিক্রি, বন্ধক (mortgage) বা হস্তান্তর</strong> হয়েছে কি না, তা সাব-রেজিস্ট্রি অফিসের রেকর্ডে খুঁজে দেখতে হয়। এই খোঁজকেই বলে <strong>দলিল তল্লাশি</strong>, আর তল্লাশির পর দায়/বন্ধক না থাকলে যে সনদ দেওয়া হয় তাকে বলে <strong>দায়মুক্তির সনদ বা Non-Encumbrance Certificate (NEC)</strong>। এই গাইডে তল্লাশি কোথায় ও কীভাবে করতে হয়, কত বছরের রেকর্ড দেখা হয়, ফি ও সময়ের ধারণা এবং রিপোর্ট পড়ার নিয়ম সাজানো হয়েছে। কেনার আগের পুরো যাচাই দেখুন: <a href=\"/blogs/jomi-kenar-age-checklist-jachai/\">জমি কেনার আগে যাচাইয়ের চেকলিস্ট</a>।</p>\n<h2>দলিল তল্লাশি ও দায়মুক্তির সনদ কী</h2>\n<ul>\n<li><strong>তল্লাশি:</strong> সংশ্লিষ্ট সাব-রেজিস্ট্রি অফিসের সূচিবহি (index) ও রেজিস্টার বহিতে নির্দিষ্ট মৌজা, খতিয়ান, দাগ ও মালিকের নাম ধরে নির্দিষ্ট সময়ের মধ্যে নিবন্ধিত দলিল খোঁজা।</li>\n<li><strong>দায়মুক্তির সনদ (NEC):</strong> তল্লাশিতে ওই সময়ের মধ্যে বিক্রি, বন্ধক বা অন্য দায়ের দলিল না পাওয়া গেলে জেলা/সাব-রেজিস্ট্রার অফিস থেকে দেওয়া লিখিত সনদ।</li>\n<li>ব্যাংক ঋণের ক্ষেত্রে ব্যাংক নিজের শর্ত অনুযায়ী নির্দিষ্ট বছরের তল্লাশিসহ NEC চাইতে পারে — যেমন বাংলাদেশ হাউজ বিল্ডিং ফাইনান্স কর্পোরেশনের (বিএইচবিএফসি) প্রকাশিত তালিকায় <strong>১২ বছরের তল্লাশিসহ নির্দায় সার্টিফিকেট (NEC)</strong> চাওয়া হয়েছে। কত বছর লাগবে তা ব্যাংক/ক্রেতার সিদ্ধান্ত অনুযায়ী বদলাতে পারে।</li>\n<li>NEC শুধু তল্লাশি করা <strong>সময় ও অফিসের রেকর্ডের</strong> ভিত্তিতে দেওয়া হয় — এর বাইরের পুরনো দলিল, আদালতের মামলা বা দখলসংক্রান্ত বিরোধ এতে ধরা নাও পড়তে পারে। তাই খতিয়ান, নামজারি ও মাঠপর্যায়ের দখল আলাদাভাবে যাচাই করতে হয়।</li>\n</ul>\n<h2>কোথায় আবেদন করবেন</h2>\n<ol>\n<li>জমি যে এলাকায়, সেই এলাকার <strong>সাব-রেজিস্ট্রি অফিসে</strong> আবেদন করতে হয় — দলিল সেখানেই নিবন্ধিত ও সংরক্ষিত থাকে। পুরনো দলিল অন্য অফিসে নিবন্ধিত হয়ে থাকলে সেই অফিসেও তল্লাশি লাগতে পারে।</li>\n<li>অফিসে <strong>তল্লাশি/পরিদর্শনের নির্ধারিত ফরম</strong> পাওয়া যায়; ফরমে আবেদনকারীর নাম-ঠিকানা, মৌজা, খতিয়ান ও দাগ নম্বর, মালিকের নাম এবং কত সাল থেকে কত সাল পর্যন্ত তল্লাশি চান তা স্পষ্ট লিখুন।</li>\n<li>সঙ্গে রাখুন: সর্বশেষ দলিল ও বায়া দলিলের কপি, খতিয়ান/পর্চার কপি এবং মালিকের নামের সঠিক বানান। নামের বানান ভিন্ন হলে (যেমন মোঃ/মোহাম্মদ) সূচিতে খুঁজে পাওয়া কঠিন হতে পারে — সম্ভাব্য বানানগুলো উল্লেখ করুন। দলিলের নকল লাগলে দেখুন: <a href=\"/blogs/dolil-certified-copy-tolar-niyom/\">দলিলের সার্টিফায়েড কপি তোলার নিয়ম</a>।</li>\n<li>নিজে না গিয়ে আইনজীবী বা সনদপ্রাপ্ত দলিল লেখকের মাধ্যমেও তল্লাশি করানো যায়; তাদের পারিশ্রমিক অফিসের ফি থেকে আলাদা — আগেই লিখিতভাবে ঠিক করে নিন।</li>\n</ol>\n<h2>কত বছরের রেকর্ড দেখা হয়</h2>\n<ul>\n<li>সাধারণ কেনাবেচা ও ঋণের ক্ষেত্রে অন্তত <strong>১২ বছর</strong> তল্লাশি চাওয়া হয়; জমির ইতিহাস জটিল হলে বা ব্যাংক চাইলে আরও বেশি বছর (যেমন ২৫ বছর) দেখা হতে পারে।</li>\n<li>বিক্রেতার দলিলের সাল থেকে পেছনের দিকে বায়া দলিলের ধারাবাহিকতা মিলিয়ে দেখুন — মাঝখানে কোনো সাল ফাঁকা থাকলে সেই সময়ে অন্য হস্তান্তর হয়েছে কি না খেয়াল করুন।</li>\n<li>একই দাগে একাধিক খতিয়ান বা আংশিক বিক্রি থাকলে পুরো দাগের তল্লাশি চান, শুধু বিক্রেতার অংশ নয়।</li>\n</ul>\n<h2>ফি ও সময়</h2>\n<ul>\n<li>তল্লাশির সরকারি ফি <strong>কত বছরের রেকর্ড ও কয়টি দলিল পরিদর্শন</strong> করতে হবে তার ওপর নির্ভর করে; অফিস হিসাব করে জানাবে। ফি জমা দিয়ে <strong>রসিদ সংরক্ষণ</strong> করুন এবং রসিদ ছাড়া অতিরিক্ত টাকা দেবেন না।</li>\n<li>সময় অফিস ও রেকর্ডের অবস্থা অনুযায়ী বদলায়। সাব-রেজিস্ট্রার অফিসের নাগরিক সনদে (সিটিজেন চার্টার) সম্পত্তি হস্তান্তরসংক্রান্ত তথ্য সংগ্রহে সাধারণত <strong>১ থেকে ৭ দিন</strong> সময়ের কথা বলা আছে — আপনার অফিসের চার্টার দেখে নিন।</li>\n<li>জরুরি প্রয়োজনে দ্রুত সেবা পাওয়া যায় কি না এবং তাতে বাড়তি ফি লাগে কি না, আবেদনের সময় অফিস থেকে জেনে নিন।</li>\n</ul>\n<h2>রিপোর্ট/সনদ পড়ার নিয়ম</h2>\n<ol>\n<li><strong>সময়কাল মিলিয়ে দেখুন:</strong> সনদে কোন সাল থেকে কোন সাল পর্যন্ত তল্লাশি হয়েছে তা লেখা আছে কি না এবং তা আপনার চাওয়া সময়ের সঙ্গে মেলে কি না।</li>\n<li><strong>জমির বিবরণ মিলান:</strong> মৌজা, খতিয়ান, দাগ ও পরিমাণ আপনার দলিলের সঙ্গে হুবহু মেলে কি না দেখুন। দাগ-খতিয়ান মেলানোর নিয়ম: <a href=\"/blogs/dag-nombor-diye-jomir-malikana-jachai/\">দাগ নম্বর দিয়ে জমির মালিকানা যাচাই</a>।</li>\n<li><strong>পাওয়া দলিলের তালিকা:</strong> তল্লাশিতে কোনো দলিল পাওয়া গেলে তার নম্বর, সাল, দাতা-গ্রহীতার নাম ও দলিলের ধরন (বিক্রি/বন্ধক/দান) বুঝে নিন; প্রয়োজনে সেই দলিলের সার্টিফায়েড কপি তুলে পড়ুন।</li>\n<li><strong>বন্ধক থাকলে:</strong> ব্যাংকে বন্ধক থাকলে ঋণ শোধ ও বন্ধক মুক্তির (redemption) দলিল নিবন্ধিত হয়েছে কি না নিশ্চিত না হয়ে বায়না/রেজিস্ট্রি করবেন না।</li>\n<li>সনদে সাব-রেজিস্ট্রারের <strong>সিল ও স্বাক্ষর</strong> আছে কি না দেখুন এবং মূল কপি নিজের কাছে রাখুন; ব্যাংকে জমা দিলে ফটোকপি সংরক্ষণ করুন।</li>\n<li>রিপোর্টে অস্পষ্ট কিছু থাকলে বায়না দেওয়ার আগেই আইনজীবীর মতামত নিন — তল্লাশি ভালো এলেও খতিয়ান/নামজারি/দখলে গরমিল থাকলে ঝুঁকি থেকে যায়।</li>\n</ol>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. দলিল তল্লাশি কোথায় করতে হয়?</summary><p>জমি যে এলাকায় অবস্থিত, সেই এলাকার সাব-রেজিস্ট্রি অফিসে। পুরনো দলিল অন্য অফিসে নিবন্ধিত হয়ে থাকলে সেখানেও তল্লাশি লাগতে পারে।</p></details>\n<details><summary>২. কত বছরের তল্লাশি করা উচিত?</summary><p>সাধারণত অন্তত ১২ বছর; ব্যাংক ঋণে ব্যাংকের শর্ত অনুযায়ী আরও বেশি হতে পারে। বিএইচবিএফসির তালিকায় ১২ বছরের তল্লাশিসহ NEC চাওয়া হয়েছে।</p></details>\n<details><summary>৩. দায়মুক্তির সনদ (NEC) থাকলেই কি জমি সম্পূর্ণ নিরাপদ?</summary><p>না। NEC শুধু তল্লাশি করা সময় ও অফিসের রেকর্ড অনুযায়ী দায় না থাকার সনদ। খতিয়ান, নামজারি, মামলা ও দখল আলাদাভাবে যাচাই করতে হয়।</p></details>\n<details><summary>৪. তল্লাশির ফি কত?</summary><p>ফি নির্ভর করে কত বছরের রেকর্ড ও কয়টি দলিল দেখতে হবে তার ওপর; অফিস হিসাব করে জানাবে। ফি দিয়ে রসিদ নিন। আইনজীবী/দলিল লেখকের পারিশ্রমিক এর বাইরে।</p></details>\n<details><summary>৫. তল্লাশিতে বন্ধকের দলিল পাওয়া গেলে কী করব?</summary><p>ঋণ শোধ হয়েছে কি না এবং বন্ধক মুক্তির দলিল নিবন্ধিত হয়েছে কি না নিশ্চিত করুন। নিশ্চিত না হয়ে বায়না বা রেজিস্ট্রি করবেন না; প্রয়োজনে আইনজীবীর পরামর্শ নিন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/jomi-kenar-age-checklist-jachai/\">জমি কেনার আগে যাচাইয়ের চেকলিস্ট</a></li><li><a href=\"/blogs/dolil-certified-copy-tolar-niyom/\">দলিলের সার্টিফায়েড কপি তোলার নিয়ম</a></li><li><a href=\"/blogs/dag-nombor-diye-jomir-malikana-jachai/\">দাগ নম্বর দিয়ে জমির মালিকানা যাচাই</a></li><li><a href=\"/blogs/category/land-deeds/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: বাংলাদেশ হাউজ বিল্ডিং ফাইনান্স কর্পোরেশনের প্রকাশিত ঋণের কাগজপত্রের তালিকা (১২ বছরের তল্লাশিসহ NEC) এবং সাব-রেজিস্ট্রার অফিসের নাগরিক সনদ (যাচাই করা হয়েছে ২১ ডিসেম্বর ২০২৬)। ফি, সময় ও প্রয়োজনীয় বছর অফিস/ব্যাংকভেদে বদলাতে পারে; আবেদনের আগে সংশ্লিষ্ট অফিসে জেনে নিন। এটি সাধারণ তথ্যের জন্য, আইনি পরামর্শ নয়।</em></p>", "cover_image": "blogs/uploads/106-dolil-tallashi-cover.webp", "cover_alt": "দলিল তল্লাশির নিয়ম গাইডের কভার", "cat": "land-deeds", "status": "published", "featured": 0, "meta_title": "দলিল তল্লাশি ও দায়মুক্তির সনদ (NEC) নিয়ম | Repdoc", "meta_desc": "সাব-রেজিস্ট্রি অফিসে দলিল তল্লাশি ও দায়মুক্তির সনদ (NEC) কীভাবে তুলবেন: কোথায় আবেদন, কত বছরের রেকর্ড, ফি-সময় ও রিপোর্ট পড়ার নিয়ম জানুন।", "official_topic": "land", "related_tool_label": "", "related_tool_url": "", "tags": "দলিল তল্লাশি, দায়মুক্তির সনদ, NEC, সাব-রেজিস্ট্রি, জমি কেনা", "related": ["jomi-kenar-age-checklist-jachai", "dolil-certified-copy-tolar-niyom", "dag-nombor-diye-jomir-malikana-jachai"]}]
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
