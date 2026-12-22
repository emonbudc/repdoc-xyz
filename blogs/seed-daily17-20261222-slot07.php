<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 07:00 bhata mobile number 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot07') { http_response_code(404); exit('Not found'); }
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
[{"slug": "bhata-mobile-nombor-poriborton-niyom", "title": "ভাতার মোবাইল নম্বর পরিবর্তন করার নিয়ম (৩১ ডিসেম্বরের মধ্যে হালনাগাদ)", "excerpt": "নিজ NID-র সিম ও MFS হিসাব MIS-এ হালনাগাদের শেষ সময় ৩১ ডিসেম্বর ২০২৬; ১ জানুয়ারি ২০২৭ থেকে না থাকলে ভাতা নয় — ধাপ, কাগজপত্র ও ব্যতিক্রমসহ পূর্ণ গাইড।", "content_html": "<p>সিম হারানো, নম্বর বন্ধ হয়ে যাওয়া বা অন্যের নামের নম্বরে ভাতার টাকা আসা — এসব ক্ষেত্রে ভাতার মোবাইল নম্বর বদলাতে হয়। এখন এটি আরও জরুরি: সমাজসেবা অধিদপ্তরের নির্দেশনায় <strong>৩১ ডিসেম্বর ২০২৬-এর মধ্যে</strong> প্রত্যেক ভাতাভোগীর নিজ NID দিয়ে নিবন্ধিত সিম ও মোবাইল ব্যাংকিং (MFS) হিসাবের তথ্য MIS-এ হালনাগাদ করতে হবে, আর <strong>১ জানুয়ারি ২০২৭ থেকে নিজ NID-র ব্যাংক হিসাব বা MFS না থাকলে ভাতা প্রদান করা যাবে না</strong> বলে উপজেলা সমাজসেবা অফিসের নোটিশে জানানো হয়েছে। এই গাইডে নম্বর বদলের সঠিক ধাপ, প্রয়োজনীয় কাগজপত্র ও সতর্কতা সাজানো হয়েছে। টাকা না এলে আগে দেখুন: <a href=\"/blogs/bhata-taka-asheni-koroniyo-jachai/\">ভাতার টাকা আসেনি — করণীয় ও যাচাই</a>।</p>\n<h2>আগে যাচাই করুন: নম্বর বদল আদৌ লাগবে কি</h2>\n<ul>\n<li>যাদের ভাতার নম্বর ইতিমধ্যে <strong>নিজ NID দিয়ে নিবন্ধিত</strong>, তাদের পরিবর্তন করার প্রয়োজন নেই — নোটিশে এটি স্পষ্ট বলা হয়েছে।</li>\n<li>নিজ NID দিয়ে কোন কোন নম্বর নিবন্ধিত, তা যাচাই করতে <strong>১৬০০১</strong> নম্বরে NID-র শেষ চার ডিজিট দিয়ে ডায়াল করুন; ফিরতি SMS-এ নিবন্ধিত নম্বরগুলো জানা যাবে।</li>\n<li>শুধু সিম হারালে আর নম্বরটি নিজের NID-তে থাকলে অপারেটরের কাস্টমার কেয়ার থেকে <strong>একই নম্বরের সিম</strong> তুললেই হয় — ভাতার তালিকায় কিছু বদলাতে হয় না।</li>\n</ul>\n<h2>নতুন নম্বর ও হিসাব কার নামে হতে হবে</h2>\n<p>বয়স্ক ভাতা, বিধবা ও স্বামী নিগৃহীতা ভাতা, প্রতিবন্ধী ভাতা, প্রতিবন্ধী শিক্ষা উপবৃত্তি এবং সমন্বিত অনগ্রসর ভাতা ও উপবৃত্তির ক্ষেত্রে নতুন সিম ও MFS হিসাব (বিকাশ, নগদ, রকেট, উপায়, এমক্যাশ) হতে হবে <strong>ভাতাভোগীর নিজ NID দিয়ে নিবন্ধিত</strong>। ব্যাংক হিসাবের ক্ষেত্রেও হিসাবটি নিজ NID-র হতে হবে।</p>\n<ul>\n<li><strong>আঙুলের ছাপ মেলে না বা আঙুল নেই</strong> এমন ভাতাভোগী নিজ NID দিয়ে ব্যাংক হিসাব খুলে (নোটিশে সোনালী, ডাচ-বাংলা, আল-আরাফাহ, ব্যাংক এশিয়া, এনআরবি কমার্শিয়াল ও মধুমতি ব্যাংকের নাম উল্লেখ আছে) সেই তথ্য MIS-এ অন্তর্ভুক্ত করবেন।</li>\n<li><strong>১৮ বছরের নিচে</strong> ভাতাভোগীর ক্ষেত্রে মা, বাবা বা আইনানুগ অভিভাবকের নিজ NID-র সিম ও MFS হিসাব চলবে; সম্পর্ক যাচাই করে তথ্য অন্তর্ভুক্ত করা হয়।</li>\n</ul>\n<h2>নম্বর পরিবর্তনের ধাপ</h2>\n<ol>\n<li>ভাতাভোগীর <strong>নিজ NID দিয়ে নতুন সিম</strong> নিন (আগের নম্বর নিজের নামে থাকলে একই নম্বর তোলাই সহজ)।</li>\n<li>সেই সিমে ভাতাভোগীর নিজের নামে <strong>MFS হিসাব খুলুন</strong> বা নিজ NID-র ব্যাংক হিসাব প্রস্তুত রাখুন।</li>\n<li>কাগজপত্রসহ <strong>উপজেলা/শহর সমাজসেবা অফিসে</strong> যান; অনেক এলাকায় ইউনিয়ন পরিষদেও ফরম জমা নেওয়া হয় — যাওয়ার আগে নিজের ইউনিয়ন পরিষদ বা সমাজসেবা অফিসে জেনে নিন কোথায় জমা দিতে হবে।</li>\n<li>নির্ধারিত ফরম/লিখিত আবেদনে পুরোনো ও নতুন নম্বর, MFS প্রতিষ্ঠানের নাম ও MIS আইডি (জানা থাকলে) সঠিকভাবে লিখে জমা দিন। ফরমে ইউপি চেয়ারম্যান/সদস্যের প্রত্যয়ন লাগতে পারে।</li>\n<li>অফিস যাচাই করে MIS-এ তথ্য হালনাগাদ করবে। জমার প্রমাণ থাকলে সংরক্ষণ করুন এবং <strong>কোন কিস্তি থেকে নতুন নম্বর কার্যকর হবে</strong> জিজ্ঞেস করে নিন।</li>\n<li>পরের কিস্তি নতুন নম্বরে এসেছে কি না মিলিয়ে নিন; না এলে অফিসে লিখিতভাবে জানান।</li>\n</ol>\n<h2>প্রয়োজনীয় কাগজপত্র</h2>\n<ul>\n<li>ভাতাভোগীর <strong>NID-র মূল কপি ও ফটোকপি</strong>।</li>\n<li>ভাতার কার্ড বা উপকারভোগী আইডি/MIS আইডি, থাকলে।</li>\n<li>নতুন সিমসহ ফোন (অফিস যাচাই করতে পারে) এবং নতুন MFS/ব্যাংক হিসাবের নম্বর লেখা কাগজ।</li>\n<li>রঙিন ছবি লাগতে পারে — এলাকাভেদে চাহিদা আলাদা হতে পারে, যাওয়ার আগে জেনে নিন।</li>\n</ul>\n<h2>সময় ও কার্যকর হওয়া</h2>\n<p>হালনাগাদ কার্যকর হতে কতদিন লাগবে, তার নির্দিষ্ট জাতীয় সময়সীমা নোটিশে বলা হয়নি — এটি অফিসের যাচাই ও কিস্তি প্রক্রিয়াকরণের ওপর নির্ভর করে। যে কিস্তির টাকা পাঠানোর প্রক্রিয়া আগেই শুরু হয়ে গেছে, তা পুরোনো নম্বরে যেতে পারে। তাই ডিসেম্বরের মধ্যেই আবেদন শেষ করা নিরাপদ, যাতে জানুয়ারির কিস্তি আটকে না যায়।</p>\n<h2>প্রতারণা সতর্কতা</h2>\n<ul>\n<li>নম্বর বদলের নামে কেউ <strong>PIN, OTP বা টাকা</strong> চাইলে দেবেন না — সমাজসেবা অধিদপ্তর বা Repdoc কেউ PIN/OTP চায় না।</li>\n<li>অপরিচিত নম্বর থেকে ফোন করে ভাতা বন্ধের ভয় দেখিয়ে তথ্য চাওয়া প্রতারণার পরিচিত কৌশল; সন্দেহ হলে সরাসরি সমাজসেবা অফিসে যান।</li>\n<li>নতুন নম্বরটি অন্য কারও হাতে দেবেন না; সিম ও MFS হিসাব ভাতাভোগীর নিজের কাছেই রাখুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ভাতার নম্বর কি অনলাইনে নিজে বদলানো যায়?</summary><p>সাধারণত নয়। নতুন সিম ও হিসাব নিজের NID দিয়ে খুলে উপজেলা/শহর সমাজসেবা অফিসে (কোনো কোনো এলাকায় ইউনিয়ন পরিষদে) আবেদন করতে হয়; অফিস যাচাই করে MIS-এ হালনাগাদ করে।</p></details>\n<details><summary>২. ছেলে/মেয়ের নামের নম্বরে ভাতা নেওয়া যাবে কি?</summary><p>নতুন নির্দেশনা অনুযায়ী ১ জানুয়ারি ২০২৭ থেকে নিজ NID-র ব্যাংক হিসাব বা MFS না থাকলে ভাতা প্রদান করা যাবে না। শুধু ১৮ বছরের নিচে ভাতাভোগীর ক্ষেত্রে অভিভাবকের নম্বর চলবে।</p></details>\n<details><summary>৩. শেষ তারিখ কবে?</summary><p>উপজেলা সমাজসেবা অফিসের নোটিশ অনুযায়ী ৩১ ডিসেম্বর ২০২৬-এর মধ্যে নিজ নামে সিম নিবন্ধন ও MFS হিসাব পরিবর্তন সম্পন্ন করতে অনুরোধ করা হয়েছে।</p></details>\n<details><summary>৪. আঙুলের ছাপ মেলে না, তাহলে কী হবে?</summary><p>নোটিশ অনুযায়ী নিজ NID দিয়ে ব্যাংক হিসাব খুলে সেই তথ্য MIS-এ অন্তর্ভুক্ত করতে হবে। কোন ব্যাংকে খুলবেন, সমাজসেবা অফিসে জেনে নিন।</p></details>\n<details><summary>৫. আমার নম্বর ইতিমধ্যে নিজের NID-তে আছে, কিছু করতে হবে কি?</summary><p>না, পরিবর্তন প্রয়োজন নেই। নিশ্চিত হতে ১৬০০১ নম্বরে NID-র শেষ চার ডিজিট দিয়ে ডায়াল করে নিবন্ধিত নম্বর যাচাই করে নিন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/bhata-taka-asheni-koroniyo-jachai/\">ভাতার টাকা আসেনি — করণীয় ও যাচাই</a></li><li><a href=\"/blogs/boyosko-bhata-abedon-niyom-joggota/\">বয়স্ক ভাতা আবেদনের নিয়ম ও যোগ্যতা</a></li><li><a href=\"/blogs/bidhoba-bhata-abedon-niyom-joggota/\">বিধবা ভাতা আবেদনের নিয়ম ও যোগ্যতা</a></li><li><a href=\"/blogs/protibondhi-bhata-abedon-niyom/\">প্রতিবন্ধী ভাতা আবেদনের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: উপজেলা সমাজসেবা অফিসের নোটিশ (dss.tahirpur.sunamganj.gov.bd) ও সমাজসেবা অধিদপ্তর (dss.gov.bd, dss.bhata.gov.bd), ২২ ডিসেম্বর ২০২৬ যাচাই করা। এলাকাভেদে ফরম ও কাগজপত্রের চাহিদা বদলাতে পারে — চূড়ান্ত তথ্যের জন্য নিজের উপজেলা সমাজসেবা অফিসই প্রযোজ্য।</em></p>\n", "cover_image": "blogs/uploads/117-bhata-number-cover.webp", "cover_alt": "ভাতার নম্বর পরিবর্তন গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "ভাতার মোবাইল নম্বর পরিবর্তনের নিয়ম | Repdoc", "meta_desc": "ভাতার নম্বর বদল: নিজ NID-র সিম ও বিকাশ/নগদ হিসাব, ৩১ ডিসেম্বর ২০২৬-এর মধ্যে MIS হালনাগাদ, প্রয়োজনীয় কাগজপত্র, ব্যতিক্রম ও প্রতারণা সতর্কতা।", "official_topic": "bhata", "related_tool_label": "", "related_tool_url": "", "tags": "ভাতা, মোবাইল নম্বর পরিবর্তন, সমাজসেবা, MIS হালনাগাদ, বয়স্ক ভাতা", "related": ["bhata-taka-asheni-koroniyo-jachai", "boyosko-bhata-abedon-niyom-joggota", "bidhoba-bhata-abedon-niyom-joggota", "protibondhi-bhata-abedon-niyom"]}]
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
