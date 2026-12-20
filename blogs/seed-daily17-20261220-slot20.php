<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 20:00 epassport status 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot20') { http_response_code(404); exit('Not found'); }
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
[{"slug": "e-passport-status-check-niyom", "title": "ই-পাসপোর্টের আবেদনের অবস্থা (স্ট্যাটাস) যাচাই করার নিয়ম", "excerpt": "epassport.gov.bd পোর্টালে OID বা Application ID ও জন্মতারিখ দিয়ে ই-পাসপোর্টের স্ট্যাটাস যাচাইয়ের ধাপ, স্ট্যাটাসের অর্থ ও আটকে গেলে করণীয়।", "content_html": "<p>ই-পাসপোর্টের আবেদন জমা দেওয়ার পর সবচেয়ে সাধারণ প্রশ্ন — <strong>পাসপোর্ট কবে পাব, আবেদন এখন কোন অবস্থায় আছে?</strong> অফিসে না গিয়েই সরকারি পোর্টালে অনলাইনে আবেদনের অবস্থা (স্ট্যাটাস) দেখা যায়। এই গাইডে ধাপে ধাপে নিয়ম, স্ট্যাটাসের অর্থ এবং আটকে গেলে করণীয় সাজানো হয়েছে। আবেদনের পুরো নিয়ম আগে দেখুন: <a href=\"/blogs/e-passport-online-abedon-guide/\">ই-পাসপোর্ট অনলাইন আবেদনের নিয়ম</a>।</p>\n<h2>স্ট্যাটাস যাচাইয়ে যা লাগবে</h2>\n<ul>\n<li><strong>Online Registration ID (OID)</strong> — অনলাইনে আবেদন জমা দেওয়ার পর পাওয়া নম্বর, আবেদনের সারসংক্ষেপ (summary/PDF)-এ থাকে; অথবা</li>\n<li><strong>Application ID</strong> — ছবি ও ফিঙ্গারপ্রিন্ট (বায়োমেট্রিক) দেওয়ার পর অফিস থেকে দেওয়া <strong>ডেলিভারি স্লিপে</strong> ছাপা নম্বর।</li>\n<li>আবেদনপত্রে দেওয়া <strong>জন্মতারিখ</strong> হুবহু একইভাবে।</li>\n</ul>\n<p>শুধু নাম ও জন্মতারিখ দিয়ে স্ট্যাটাস খোঁজা যায় না — দুটি নম্বরের যেকোনো একটি লাগবেই। তাই ডেলিভারি স্লিপটি যত্নে রাখুন; পাসপোর্ট সংগ্রহের সময়ও এটি লাগবে।</p>\n<h2>অনলাইনে স্ট্যাটাস দেখার ধাপ</h2>\n<ol>\n<li>সরকারি পোর্টাল <strong>epassport.gov.bd</strong>-তে যান। ঠিকানাটি নিজে টাইপ করুন এবং শেষে <strong>.gov.bd</strong> আছে কি না দেখে নিন — একই রকম দেখতে ভুয়া সাইটে তথ্য দেবেন না।</li>\n<li>উপরের মেনু থেকে <strong>CHECK STATUS</strong>-এ ক্লিক করুন (সরাসরি পেজ: epassport.gov.bd/authorization/application-status)।</li>\n<li><strong>Online Registration ID</strong> ঘরে OID নম্বরটি দিন, অথবা <strong>OR</strong>-এর নিচের <strong>Application ID</strong> ঘরে ডেলিভারি স্লিপের নম্বরটি দিন — দুটির একটিই যথেষ্ট।</li>\n<li><strong>Select date of birth</strong> ঘরে আবেদনের জন্মতারিখ দিন (দিন/মাস/বছর — DD/MM/YYYY)।</li>\n<li><strong>“I am human”</strong> ক্যাপচা টিক দিয়ে নীল <strong>Check</strong> বাটনে ক্লিক করুন।</li>\n<li>আবেদনের বর্তমান অবস্থা স্ক্রিনে দেখা যাবে।</li>\n</ol>\n<p>স্ট্যাটাস যাচাইয়ে আলাদা কোনো ফি লাগে না এবং লগইনও করতে হয় না। কেউ স্ট্যাটাস দেখিয়ে দেওয়ার নামে টাকা, PIN বা OTP চাইলে দেবেন না — পাসপোর্ট অধিদপ্তর এসব চায় না। আবেদনে দেওয়া মোবাইল নম্বরে গুরুত্বপূর্ণ ধাপে SMS আসতে পারে, তাই নম্বরটি সচল রাখুন।</p>\n<h2>স্ট্যাটাসের অর্থগুলো</h2>\n<p>পোর্টালে দেখানো শব্দ সময়ে সময়ে বদলাতে পারে, তবে সাধারণত আবেদন নিচের ধাপগুলো পার হয়:</p>\n<ul>\n<li><strong>Enrolment সম্পন্ন / প্রক্রিয়াধীন:</strong> ছবি-ফিঙ্গারপ্রিন্ট নেওয়া হয়েছে, আবেদন যাচাই ও ছাপার প্রক্রিয়ায় আছে।</li>\n<li><strong>Dispatched / Shipped:</strong> পাসপোর্ট ছাপা হয়ে ঢাকা থেকে আপনার অফিসের দিকে পাঠানো হয়েছে, এখনো পৌঁছায়নি।</li>\n<li><strong>Ready for Issuance:</strong> পাসপোর্ট অফিসে পৌঁছেছে এবং সংগ্রহের জন্য প্রস্তুত — ডেলিভারি স্লিপ ও NID নিয়ে অফিসে যান।</li>\n<li><strong>Issued:</strong> পাসপোর্ট হস্তান্তর হয়ে গেছে।</li>\n</ul>\n<h2>পুলিশ ভেরিফিকেশন এখন আর নেই</h2>\n<p>আগে বায়োমেট্রিকের পর পুলিশ ভেরিফিকেশনে অনেক আবেদন আটকে থাকত। স্বরাষ্ট্র মন্ত্রণালয়ের সুরক্ষা সেবা বিভাগের ১৮ ফেব্রুয়ারি ২০২৫-এর পরিপত্র অনুযায়ী এখন নতুন ই-পাসপোর্ট <strong>জাতীয় পরিচয়পত্র (NID)-এর তথ্যের ভিত্তিতে</strong> দেওয়া হয়; অপ্রাপ্তবয়স্ক ও প্রবাসীদের ক্ষেত্রে অনলাইন জন্ম নিবন্ধন যাচাই হয় — আলাদা পুলিশ ভেরিফিকেশন লাগে না। তাই আবেদনের তথ্য NID-এর সঙ্গে হুবহু মিলিয়ে দেওয়া জরুরি; NID হারিয়ে গেলে করণীয় দেখুন: <a href=\"/blogs/nid-hariye-gele-koroniyo-guide/\">NID হারিয়ে গেলে করণীয়</a>। ফেব্রুয়ারি ২০২৫-এর আগের পুরনো আবেদনে পুলিশ ভেরিফিকেশন সংক্রান্ত স্ট্যাটাস দেখালে সংশ্লিষ্ট অফিসে স্লিপ ও NID নিয়ে যোগাযোগ করুন।</p>\n<h2>ডেলিভারি স্লিপের তারিখ ও সংগ্রহ</h2>\n<ul>\n<li>ডেলিভারি স্লিপে সম্ভাব্য ডেলিভারির তারিখ ছাপা থাকে; তবে ছাপা ও পরিবহনের কারণে তারিখের আগে-পরে হতে পারে — অফিসে যাওয়ার আগে স্ট্যাটাসে <strong>Ready for Issuance</strong> দেখে নিন।</li>\n<li>সংগ্রহের সময় মূল ডেলিভারি স্লিপ ও NID সঙ্গে নিন।</li>\n<li>অন্য কেউ আপনার হয়ে সংগ্রহ করলে তার নিজের NID সঙ্গে নিতে হতে পারে — অফিসভেদে নিয়ম যাচাই করে যান।</li>\n</ul>\n<h2>স্ট্যাটাস না মিললে বা আটকে থাকলে</h2>\n<ul>\n<li>নম্বর ও জন্মতারিখ আবেদনের সঙ্গে হুবহু মিলছে কি না আবার দেখুন — দিন-মাস উল্টে গেলে ফলাফল আসবে না।</li>\n<li>ডেলিভারি স্লিপ হারিয়ে গেলে যে আঞ্চলিক পাসপোর্ট অফিসে বায়োমেট্রিক দিয়েছেন, সেখানে NID ও ফি জমার রসিদ নিয়ে গিয়ে Application ID জানতে চান।</li>\n<li>দীর্ঘদিন স্ট্যাটাস একই জায়গায় আটকে থাকলে স্লিপ ও NID নিয়ে সংশ্লিষ্ট পাসপোর্ট অফিসে যোগাযোগ করুন; পোর্টালের CONTACT পেজে যোগাযোগের তথ্য পাওয়া যাবে।</li>\n<li>বিদেশ যাওয়ার আগে পুলিশ ক্লিয়ারেন্স লাগলে দেখুন: <a href=\"/blogs/police-clearance-certificate-online-abedon/\">পুলিশ ক্লিয়ারেন্স সার্টিফিকেট অনলাইন আবেদন</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. স্ট্যাটাস যাচাই করতে কি ফি লাগে?</summary><p>না, epassport.gov.bd পোর্টালে স্ট্যাটাস যাচাইয়ে আলাদা ফি লাগে না এবং লগইনও লাগে না। কেউ টাকা চাইলে সতর্ক থাকুন।</p></details>\n<details><summary>২. শুধু নাম আর জন্মতারিখ দিয়ে স্ট্যাটাস দেখা যাবে?</summary><p>না। Online Registration ID (OID) অথবা ডেলিভারি স্লিপের Application ID — যেকোনো একটি নম্বর ও জন্মতারিখ লাগবে।</p></details>\n<details><summary>৩. ডেলিভারি স্লিপ হারিয়ে গেলে কী করব?</summary><p>যে অফিসে বায়োমেট্রিক দিয়েছেন সেখানে NID ও ফি জমার রসিদ নিয়ে যান; অফিস থেকে Application ID জানা যাবে।</p></details>\n<details><summary>৪. এখন কি পুলিশ ভেরিফিকেশন লাগে?</summary><p>নতুন আবেদনে লাগে না। ১৮ ফেব্রুয়ারি ২০২৫-এর পরিপত্র অনুযায়ী পাসপোর্ট NID-এর তথ্যের ভিত্তিতে দেওয়া হয় (অপ্রাপ্তবয়স্ক ও প্রবাসীদের ক্ষেত্রে অনলাইন জন্ম নিবন্ধন)।</p></details>\n<details><summary>৫. Ready for Issuance দেখালে কী নিয়ে অফিসে যাব?</summary><p>মূল ডেলিভারি স্লিপ ও NID নিয়ে সংশ্লিষ্ট পাসপোর্ট অফিসে যান।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/e-passport-online-abedon-guide/\">ই-পাসপোর্ট অনলাইন আবেদনের নিয়ম</a></li><li><a href=\"/blogs/police-clearance-certificate-online-abedon/\">পুলিশ ক্লিয়ারেন্স সার্টিফিকেট অনলাইন আবেদন</a></li><li><a href=\"/blogs/nid-hariye-gele-koroniyo-guide/\">NID হারিয়ে গেলে করণীয়</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: ই-পাসপোর্ট অনলাইন পোর্টাল epassport.gov.bd-এর Check Status পেজ (২০ ডিসেম্বর ২০২৬ যাচাই করা; পেজে সর্বশেষ হালনাগাদ ৩ জুন ২০২৬), স্বরাষ্ট্র মন্ত্রণালয়ের সুরক্ষা সেবা বিভাগের ১৮ ফেব্রুয়ারি ২০২৫-এর পরিপত্র। নিয়ম বদলাতে পারে — চূড়ান্ত তথ্যের জন্য পোর্টাল ও সংশ্লিষ্ট অফিসের নির্দেশনাই প্রযোজ্য।</em></p>\n", "cover_image": "blogs/uploads/96-epassport-status-cover.webp", "cover_alt": "ই-পাসপোর্ট স্ট্যাটাস যাচাই গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "ই-পাসপোর্ট স্ট্যাটাস যাচাই করার নিয়ম | Repdoc", "meta_desc": "অনলাইনে ই-পাসপোর্টের আবেদনের অবস্থা দেখুন: OID/Application ID ও জন্মতারিখ দিয়ে ধাপে ধাপে স্ট্যাটাস যাচাই, অর্থ ও করণীয়।", "official_topic": "passport", "related_tool_label": "", "related_tool_url": "", "tags": "ই-পাসপোর্ট, পাসপোর্ট স্ট্যাটাস, epassport, ডেলিভারি স্লিপ", "related": ["e-passport-online-abedon-guide", "police-clearance-certificate-online-abedon", "nid-hariye-gele-koroniyo-guide"]}]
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
