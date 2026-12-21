<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 16:00 bhata taka asheni 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot16') { http_response_code(404); exit('Not found'); }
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
[{"slug": "bhata-taka-asheni-koroniyo-jachai", "title": "ভাতার টাকা না এলে করণীয়: আবেদন ও পেমেন্টের অবস্থা যাচাই", "excerpt": "বয়স্ক, বিধবা ও প্রতিবন্ধী ভাতার টাকা না এলে হিসাব যাচাই, dss.bhata.gov.bd পোর্টালে আবেদন ও পেমেন্ট ট্র্যাকিং, অভিযোগ ও প্রতারণা সতর্কতা জানুন।", "content_html": "<p>বয়স্ক, বিধবা বা প্রতিবন্ধী <strong>ভাতার টাকা</strong> সময়মতো হিসাবে না এলে দুশ্চিন্তা হওয়াই স্বাভাবিক। তবে সবার হিসাবে একই দিনে টাকা পৌঁছায় না — অর্থ ছাড়, তালিকা যাচাই ও পেমেন্ট হিসাব সচল থাকার ওপর সময় নির্ভর করে। এই গাইডে নিজে নিজে <strong>আবেদন ও পেমেন্টের অবস্থা যাচাই</strong>, হিসাবের সমস্যা ধরার উপায় এবং কোথায় অভিযোগ করবেন তা সাজানো হয়েছে। নির্দিষ্ট তারিখের গুজবে কান দেবেন না — সমাজসেবা অধিদপ্তর বা স্থানীয় সমাজসেবা কার্যালয়ের ঘোষণাই নির্ভরযোগ্য। ভাতার আবেদন নিয়ে জানতে দেখুন: <a href=\"/blogs/boyosko-bhata-abedon-niyom-joggota/\">বয়স্ক ভাতা আবেদনের নিয়ম ও যোগ্যতা</a> এবং <a href=\"/blogs/bidhoba-bhata-abedon-niyom-joggota/\">বিধবা ভাতা আবেদনের নিয়ম ও যোগ্যতা</a>।</p>\n<h2>আগে বুঝুন: টাকা কীভাবে আসে</h2>\n<ul>\n<li>ভাতার টাকা সরকার থেকে সরাসরি উপকারভোগীর <strong>নিজের নামের মোবাইল ব্যাংকিং, এজেন্ট ব্যাংকিং বা ব্যাংক হিসাবে</strong> পাঠানো হয় — মাঝখানে কারও হাতে নগদ দেওয়ার নিয়ম নয়।</li>\n<li>টাকা সাধারণত <strong>কিস্তিতে</strong> পাঠানো হয়; সব এলাকা ও সব উপকারভোগীর জন্য একই নির্দিষ্ট তারিখ ঘোষণা করা হয় না। পাশের এলাকার কেউ পেলেও আপনার হিসাবে একই দিনে নাও আসতে পারে।</li>\n<li>হিসাব <strong>বন্ধ/অসচল</strong> থাকলে, নম্বর বদলে গেলে বা হিসাব অন্যের নামে হলে টাকা আটকে যেতে পারে।</li>\n</ul>\n<h2>ধাপ ১: নিজের হিসাব যাচাই করুন</h2>\n<ol>\n<li>আবেদনের সময় দেওয়া <strong>মোবাইল ব্যাংকিং/ব্যাংক হিসাবটি সচল আছে কি না</strong> দেখুন — ব্যালান্স ও সাম্প্রতিক লেনদেন চেক করুন, SMS না এলেও হিসাবের ভেতরে টাকা জমা হয়ে থাকতে পারে।</li>\n<li>সিম/নম্বরটি <strong>নিজের জাতীয় পরিচয়পত্রে নিবন্ধিত ও চালু</strong> আছে কি না নিশ্চিত করুন; দীর্ঘদিন বন্ধ থাকা সিমে টাকা পৌঁছাতে সমস্যা হতে পারে।</li>\n<li>হিসাবের নম্বর আবেদনে <strong>ভুল লেখা হয়েছিল কি না</strong> মনে করে দেখুন — এক অঙ্ক ভুল হলেই টাকা অন্য হিসাবে যেতে বা ফেরত আসতে পারে।</li>\n</ol>\n<h2>ধাপ ২: অনলাইনে আবেদন ও পেমেন্টের অবস্থা দেখুন</h2>\n<p>সমাজসেবা অধিদপ্তরের ভাতা পোর্টাল <strong>dss.bhata.gov.bd</strong>-এ আবেদন ট্র্যাকিং, পেমেন্ট ট্র্যাকিং ও অভিযোগ জানানোর সেবা রয়েছে:</p>\n<ol>\n<li><strong>আবেদনের অবস্থা:</strong> পোর্টালের অনলাইন আবেদন ট্র্যাকিং অংশে আবেদনের সময় পাওয়া <strong>ট্র্যাকিং আইডি</strong> দিয়ে, অথবা <strong>জাতীয় পরিচয়পত্র/জন্ম নিবন্ধন নম্বর ও জন্মতারিখ</strong> দিয়ে অবস্থা দেখা যায়; পর্দায় দেওয়া ক্যাপচা (যোগফল) পূরণ করে Preview চাপতে হয়।</li>\n<li><strong>পেমেন্ট পাঠানো হয়েছে কি না:</strong> পোর্টালের পেমেন্ট ট্র্যাকিং সেবায় আপনার ভাতার টাকা পাঠানোর অবস্থা যাচাই করা যায়।</li>\n<li>অবস্থা বোঝা না গেলে স্ক্রিনশট/তথ্য নিয়ে স্থানীয় কার্যালয়ে যান (নিচের ধাপ দেখুন)।</li>\n</ol>\n<h2>ধাপ ৩: কোথায় যোগাযোগ ও অভিযোগ করবেন</h2>\n<ul>\n<li><strong>উপজেলা/শহর সমাজসেবা কার্যালয়:</strong> আবেদন ও পেমেন্টের অবস্থা, তালিকায় নাম আছে কি না — এসবের সবচেয়ে নির্ভরযোগ্য তথ্য এখানেই পাওয়া যায়। জাতীয় পরিচয়পত্র ও আবেদনের তথ্য সঙ্গে নিন।</li>\n<li><strong>ইউনিয়ন পরিষদ কার্যালয়:</strong> তালিকা ও স্থানীয় যাচাই সংক্রান্ত তথ্যের জন্য ইউনিয়ন পরিষদে খোঁজ নেওয়া যায়।</li>\n<li><strong>অনলাইন অভিযোগ:</strong> ভাতা পোর্টালেই অভিযোগ (grievance) জানানো ও অভিযোগের অবস্থা ট্র্যাক করার সেবা রয়েছে।</li>\n</ul>\n<h2>নম্বর বা হিসাব বদলে গেলে</h2>\n<ul>\n<li>মোবাইল নম্বর বা পেমেন্ট হিসাব বদলে গেলে <strong>দেরি না করে উপজেলা সমাজসেবা কার্যালয়ে জানান</strong> — পুরনো/বন্ধ নম্বরে টাকা পাঠানো হলে তা আটকে যেতে পারে।</li>\n<li>নতুন হিসাবটি অবশ্যই <strong>নিজের নামে</strong> হতে হবে; ছেলে-মেয়ে বা প্রতিবেশীর নম্বর দিলে সমস্যা হতে পারে।</li>\n<li>নাম, জন্মতারিখ বা ঠিকানায় জাতীয় পরিচয়পত্রের সঙ্গে অমিল থাকলে তাও কার্যালয়ে জানিয়ে সংশোধনের পথ জেনে নিন। প্রতিবন্ধী ভাতা নিয়ে দেখুন: <a href=\"/blogs/protibondhi-bhata-abedon-niyom/\">প্রতিবন্ধী ভাতা আবেদনের নিয়ম</a>।</li>\n</ul>\n<h2>প্রতারণা থেকে সতর্ক থাকুন</h2>\n<ul>\n<li>ভাতা পাইয়ে দেওয়ার কথা বলে <strong>কেউ টাকা চাইলে দেবেন না</strong> — আবেদন ও যাচাইয়ের জন্য কাউকে টাকা দেওয়ার নিয়ম নেই।</li>\n<li>ফোন করে কেউ আপনার মোবাইল ব্যাংকিংয়ের <strong>PIN বা OTP চাইলে কখনো দেবেন না</strong> — সরকারি দপ্তর, ব্যাংক বা মোবাইল ব্যাংকিং প্রতিষ্ঠান কখনো PIN/OTP চায় না।</li>\n<li>ভুয়া ওয়েবসাইট/ফেসবুক পেজের লিংকে ব্যক্তিগত তথ্য দেবেন না; শুধু অফিসিয়াল পোর্টাল <strong>dss.bhata.gov.bd</strong> ও <strong>dss.gov.bd</strong> ব্যবহার করুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ভাতার টাকা কবে আসবে তা কোথায় জানা যাবে?</summary><p>সবার জন্য একই নির্দিষ্ট তারিখ ঘোষণা করা হয় না। সমাজসেবা অধিদপ্তরের ওয়েবসাইট (dss.gov.bd), ভাতা পোর্টাল (dss.bhata.gov.bd) ও স্থানীয় উপজেলা সমাজসেবা কার্যালয়ের ঘোষণাই নির্ভরযোগ্য; সামাজিক যোগাযোগমাধ্যমের তারিখের খবরে ভরসা করবেন না।</p></details>\n<details><summary>২. আবেদনের অবস্থা অনলাইনে কীভাবে দেখব?</summary><p>dss.bhata.gov.bd পোর্টালের অনলাইন আবেদন ট্র্যাকিং অংশে ট্র্যাকিং আইডি দিয়ে, অথবা জাতীয় পরিচয়পত্র/জন্ম নিবন্ধন নম্বর ও জন্মতারিখ দিয়ে, ক্যাপচা পূরণ করে অবস্থা দেখা যায়।</p></details>\n<details><summary>৩. টাকা পাঠানো হয়েছে কি না বুঝব কীভাবে?</summary><p>ভাতা পোর্টালের পেমেন্ট ট্র্যাকিং সেবায় পাঠানোর অবস্থা যাচাই করা যায়। পাশাপাশি নিজের মোবাইল ব্যাংকিং/ব্যাংক হিসাবের ব্যালান্স ও লেনদেনও চেক করুন — SMS না এলেও টাকা জমা থাকতে পারে।</p></details>\n<details><summary>৪. মোবাইল নম্বর বদলে গেলে কী করব?</summary><p>দেরি না করে উপজেলা সমাজসেবা কার্যালয়ে নতুন নম্বর/হিসাবের তথ্য জানান। নতুন হিসাব নিজের নামে হতে হবে, নইলে টাকা আটকে যেতে পারে।</p></details>\n<details><summary>৫. ভাতা পাইয়ে দিতে কেউ টাকা বা PIN/OTP চাইলে কী করব?</summary><p>টাকা দেবেন না এবং PIN/OTP কখনোই শেয়ার করবেন না — এটি প্রতারণা। সরকারি দপ্তর বা ব্যাংক কখনো PIN/OTP চায় না। প্রয়োজনে উপজেলা সমাজসেবা কার্যালয়ে অভিযোগ করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/boyosko-bhata-abedon-niyom-joggota/\">বয়স্ক ভাতা আবেদনের নিয়ম ও যোগ্যতা</a></li><li><a href=\"/blogs/bidhoba-bhata-abedon-niyom-joggota/\">বিধবা ভাতা আবেদনের নিয়ম ও যোগ্যতা</a></li><li><a href=\"/blogs/protibondhi-bhata-abedon-niyom/\">প্রতিবন্ধী ভাতা আবেদনের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: সমাজসেবা অধিদপ্তর — <a href=\"https://dss.gov.bd\">dss.gov.bd</a> এবং ভাতা পোর্টাল <a href=\"https://dss.bhata.gov.bd\">dss.bhata.gov.bd</a> (আবেদন ট্র্যাকিং, পেমেন্ট ট্র্যাকিং ও অভিযোগ সেবা); যাচাই করা হয়েছে ২১ ডিসেম্বর ২০২৬। কিস্তি ছাড়ের সময় এলাকা ও কর্মসূচিভেদে ভিন্ন হতে পারে — চূড়ান্ত তথ্যের জন্য স্থানীয় সমাজসেবা কার্যালয়ের ঘোষণা দেখুন।</em></p>", "cover_image": "blogs/uploads/109-bhata-taka-cover.webp", "cover_alt": "ভাতার টাকা না এলে করণীয় গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "ভাতার টাকা না এলে করণীয় ও যাচাই | Repdoc", "meta_desc": "ভাতার টাকা না এলে কী করবেন: মোবাইল ব্যাংকিং হিসাব যাচাই, dss.bhata.gov.bd-তে আবেদন ও পেমেন্টের অবস্থা দেখা, নম্বর বদল ও অভিযোগের নিয়ম জানুন।", "official_topic": "bhata", "related_tool_label": "", "related_tool_url": "", "tags": "ভাতার টাকা, বয়স্ক ভাতা, বিধবা ভাতা, প্রতিবন্ধী ভাতা, সমাজসেবা অধিদপ্তর", "related": ["boyosko-bhata-abedon-niyom-joggota", "bidhoba-bhata-abedon-niyom-joggota", "protibondhi-bhata-abedon-niyom"]}]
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
