<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 07:00 jonmo nibondhon qr jachai 2026-12-23. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1223-slot07') { http_response_code(404); exit('Not found'); }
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
[{"slug": "jonmo-nibondhon-qr-jachai-niyom", "title": "জন্ম নিবন্ধন সনদ QR কোড দিয়ে অনলাইনে যাচাই করার নিয়ম", "excerpt": "ডিজিটাল জন্ম নিবন্ধন সনদের QR স্ক্যান করে বা everify.bdris.gov.bd-তে ১৭ ডিজিটের নম্বর ও জন্মতারিখ দিয়ে সরকারি ডেটাবেজে যাচাইয়ের ধাপ, তথ্য না মিললে করণীয় ও প্রতারণা সতর্কতা।", "content_html": "<p>স্কুল ভর্তি, পাসপোর্ট বা চাকরির আবেদনের আগে জন্ম নিবন্ধন সনদটি <strong>সরকারি ডেটাবেজে আছে কি না</strong> এবং কাগজের সনদের তথ্যের সঙ্গে মিলছে কি না, তা নিজেই যাচাই করা যায়। ডিজিটাল সনদে থাকা <strong>QR কোড স্ক্যান</strong> করা সবচেয়ে সহজ উপায়; QR না থাকলে বা স্ক্যান না হলে রেজিস্ট্রার জেনারেলের কার্যালয়ের অফিসিয়াল যাচাই পোর্টাল <strong>everify.bdris.gov.bd</strong>-তে ১৭ ডিজিটের নম্বর ও জন্মতারিখ দিয়েও একই যাচাই করা যায়। এই গাইডে দুই উপায়ের ধাপ, ফলাফল পড়ার নিয়ম এবং তথ্য না মিললে করণীয় সাজানো হয়েছে।</p>\n<h2>কোন সনদে QR কোড থাকে</h2>\n<ul>\n<li>ইউনিয়ন পরিষদ, পৌরসভা বা সিটি কর্পোরেশন থেকে ইস্যু করা <strong>ডিজিটাল (কম্পিউটারাইজড) জন্ম নিবন্ধন সনদে</strong> সাধারণত QR কোড থাকে।</li>\n<li>পুরোনো হাতে লেখা সনদে QR থাকে না এবং নম্বরও ১৭ ডিজিটের কম হতে পারে — সেক্ষেত্রে অনলাইন যাচাই নাও হতে পারে (নিচে করণীয় দেখুন)।</li>\n<li>QR থাকা মানেই সনদ আসল নয় — <strong>স্ক্যান করে সরকারি ডেটাবেজের তথ্যের সঙ্গে মিলিয়ে দেখাটাই</strong> আসল যাচাই।</li>\n</ul>\n<h2>QR কোড স্ক্যান করে যাচাইয়ের ধাপ</h2>\n<ol>\n<li>মোবাইলের <strong>ক্যামেরা অ্যাপ</strong> খুলে সনদের QR কোডের দিকে ধরুন; অনেক ফোনে ক্যামেরা নিজে থেকেই লিংক চিনে নেয়। ক্যামেরায় না হলে ফোনের বিল্ট-ইন QR স্ক্যানার ব্যবহার করুন।</li>\n<li>স্ক্রিনে যে <strong>লিংক</strong> আসবে, খোলার আগে ঠিকানাটি দেখে নিন — লিংকটি সরকারি <strong>.gov.bd</strong> ডোমেইনের (bdris.gov.bd সংশ্লিষ্ট) হতে হবে। অপরিচিত বা সন্দেহজনক ঠিকানা হলে খুলবেন না, নম্বর-তারিখও দেবেন না।</li>\n<li>লিংক খুললে যাচাই পাতায় সনদের তথ্য দেখা যাবে, অথবা নম্বর ও জন্মতারিখ দিয়ে যাচাই করতে বলা হতে পারে — পাতার নির্দেশনা অনুসরণ করুন।</li>\n<li>দেখানো <strong>নাম (বাংলা ও ইংরেজি), জন্মতারিখ, পিতা-মাতার নাম ও নিবন্ধন নম্বর</strong> কাগজের সনদের সঙ্গে একে একে মিলিয়ে নিন।</li>\n</ol>\n<h2>QR ছাড়া everify-তে সরাসরি যাচাই</h2>\n<ol>\n<li>ব্রাউজারের অ্যাড্রেস বারে নিজে লিখে <strong>everify.bdris.gov.bd</strong> খুলুন — সার্চে আসা একই রকম দেখতে অন্য সাইটে নম্বর দেবেন না।</li>\n<li><strong>Birth Registration Number</strong> ঘরে সনদের <strong>১৭ ডিজিটের নম্বর</strong> ফাঁকা বা ড্যাশ ছাড়া ইংরেজি সংখ্যায় লিখুন।</li>\n<li><strong>Date of Birth</strong> ঘরে জন্মতারিখ <strong>YYYY-MM-DD</strong> (সাল-মাস-দিন) ক্রমে দিন; যেমন ৫ মার্চ ২০০১ হলে 2001-03-05।</li>\n<li>ছোট যোগ-বিয়োগের <strong>ক্যাপচা</strong> অঙ্কের উত্তর দিয়ে <strong>Search</strong> চাপুন।</li>\n<li>রেকর্ড থাকলে নিবন্ধিত তথ্য পর্দায় আসবে; কাগজের সনদের সঙ্গে মিলিয়ে নিন। নাম দিয়ে খোঁজার ব্যবস্থা এই পোর্টালে নেই — নম্বর ও জন্মতারিখ দুটোই লাগবে।</li>\n</ol>\n<h2>তথ্য না মিললে বা রেকর্ড না পেলে করণীয়</h2>\n<ul>\n<li>প্রথমে <strong>নম্বর ও তারিখের টাইপো</strong> যাচাই করুন — একটি ডিজিট ভুল হলেই রেকর্ড আসবে না। তারিখটি সনদ থেকে নিন, NID বা অন্য কাগজ থেকে নয়।</li>\n<li>নম্বর <strong>১৭ ডিজিটের কম</strong> হলে বা রেকর্ড অনলাইনে না থাকলে মূল সনদ নিয়ে <strong>যে অফিস থেকে নিবন্ধন হয়েছে</strong> (ইউনিয়ন পরিষদ/পৌরসভা/সিটি কর্পোরেশন) সেখানে যান; রেকর্ড অনলাইনে তোলা ও নতুন সনদের বিষয়ে নিবন্ধকই সিদ্ধান্ত দেবেন।</li>\n<li>নাম, জন্মতারিখ বা পিতা-মাতার নামে <strong>ভুল থাকলে</strong> সংশোধনের আবেদন করতে হয় — দেখুন: <a href=\"/blogs/jonmo-nibondhon-songshodhon-guide/\">জন্ম নিবন্ধন সংশোধনের নিয়ম</a>।</li>\n<li>পিতা-মাতার কাগজ না থাকলে আবেদনের পথ নিয়ে গাইড: <a href=\"/blogs/jonmo-nibondhon-pita-matar-kagoj-na-thakle-guide/\">পিতা-মাতার কাগজ ছাড়া জন্ম নিবন্ধন গাইড</a>।</li>\n</ul>\n<h2>ভুয়া সনদ ও প্রতারণা থেকে সতর্কতা</h2>\n<ul>\n<li>QR স্ক্যানে খোলা লিংক <strong>.gov.bd না হলে</strong> সেটিকে সরকারি যাচাই ধরে নেবেন না।</li>\n<li>যাচাইয়ের জন্য কেউ <strong>টাকা, PIN বা OTP</strong> চাইলে দেবেন না — Repdoc বা সরকারি অফিস কেউ PIN/OTP চায় না।</li>\n<li>নিজের বা সন্তানের <strong>১৭ ডিজিটের নম্বর ও জন্মতারিখ</strong> অপরিচিত ওয়েবসাইট, ফেসবুক গ্রুপ বা অজানা ব্যক্তিকে দেবেন না — দুটো একসঙ্গে পেলে পুরো রেকর্ড দেখা যায়।</li>\n<li>অন্যের সনদ যাচাই করলে তাঁর <strong>সম্মতি</strong> নিন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. QR কোড স্ক্যান করলেই কি সনদ আসল প্রমাণ হয়?</summary><p>না। QR স্ক্যানে খোলা সরকারি (.gov.bd) পাতার তথ্য কাগজের সনদের সঙ্গে মিললেই যাচাই সম্পূর্ণ হয়। লিংক সরকারি ডোমেইনের না হলে সতর্ক থাকুন।</p></details>\n<details><summary>২. সনদে QR কোড না থাকলে কী করব?</summary><p>everify.bdris.gov.bd-তে ১৭ ডিজিটের নম্বর ও জন্মতারিখ (YYYY-MM-DD) দিয়ে যাচাই করুন। নম্বর ১৭ ডিজিটের কম হলে নিবন্ধক অফিসে গিয়ে রেকর্ড অনলাইনে তোলার বিষয়ে খোঁজ নিন।</p></details>\n<details><summary>৩. যাচাইয়ে কী কী তথ্য দেখা যায়?</summary><p>সাধারণত নাম (বাংলা ও ইংরেজি), জন্মতারিখ, জন্মস্থান, পিতা-মাতার নাম, নিবন্ধন নম্বর ও নিবন্ধনের তথ্য দেখা যায়।</p></details>\n<details><summary>৪. রেকর্ড পাওয়া যাচ্ছে না মানেই কি সনদ ভুয়া?</summary><p>সবসময় নয়। নম্বর/তারিখের টাইপো, তারিখের ফরম্যাট ভুল, অথবা পুরোনো রেকর্ড অনলাইনে না তোলা থাকলেও রেকর্ড আসে না। আগে টাইপো যাচাই করে, তারপর নিবন্ধক অফিসে খোঁজ নিন।</p></details>\n<details><summary>৫. নাম দিয়ে জন্ম নিবন্ধন খোঁজা যায় কি?</summary><p>না। অফিসিয়াল যাচাই পোর্টালে নাম, NID বা মোবাইল নম্বর দিয়ে খোঁজার ব্যবস্থা নেই — ১৭ ডিজিটের নম্বর ও জন্মতারিখ দুটোই লাগে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/jonmo-nibondhon-pita-matar-kagoj-na-thakle-guide/\">পিতা-মাতার কাগজ ছাড়া জন্ম নিবন্ধন গাইড</a></li><li><a href=\"/blogs/nagorik-sonod-online-jachai-qr-niyom/\">নাগরিক সনদ অনলাইনে QR দিয়ে যাচাই</a></li><li><a href=\"/blogs/jonmo-nibondhon-bangla-english-copy-niyom/\">জন্ম নিবন্ধনের বাংলা ও ইংরেজি কপি</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: রেজিস্ট্রার জেনারেলের কার্যালয়, জন্ম ও মৃত্যু নিবন্ধন — everify.bdris.gov.bd ও bdris.gov.bd, ২৩ ডিসেম্বর ২০২৬ যাচাই করা। পোর্টালের পাতা ও ধাপ সময়ে সময়ে বদলাতে পারে — চূড়ান্ত তথ্যের জন্য অফিসিয়াল পোর্টাল ও নিবন্ধক অফিসই প্রযোজ্য। Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করা যায়; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</em></p>\n", "cover_image": "blogs/uploads/134-jonmo-qr-jachai-cover.webp", "cover_alt": "জন্ম নিবন্ধন QR যাচাই গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "জন্ম নিবন্ধন QR কোড দিয়ে যাচাই করার নিয়ম | Repdoc", "meta_desc": "জন্ম নিবন্ধন সনদের QR স্ক্যান ও everify.bdris.gov.bd-তে ১৭ ডিজিটের নম্বর দিয়ে যাচাইয়ের ধাপ, রেকর্ড না পেলে করণীয় এবং ভুয়া সনদ চেনার সতর্কতা।", "official_topic": "birth-registration", "related_tool_label": "", "related_tool_url": "", "tags": "জন্ম নিবন্ধন, QR যাচাই, everify, BDRIS, জন্ম সনদ যাচাই", "related": ["jonmo-nibondhon-pita-matar-kagoj-na-thakle-guide", "nagorik-sonod-online-jachai-qr-niyom", "jonmo-nibondhon-bangla-english-copy-niyom", "jonmo-nibondhon-songshodhon-guide"]}]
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
