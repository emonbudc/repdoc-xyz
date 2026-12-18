<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 15:00 printer print somadhan 2026-12-18. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1218-slot15') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['tips']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category tips id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "printer-print-na-hole-somadhan", "title": "প্রিন্টার প্রিন্ট না হলে সমাধান: দোকানের সাধারণ সমস্যা ও ঠিক করার নিয়ম", "excerpt": "প্রিন্ট কিউ আটকে যাওয়া, কাগজ জ্যাম, ড্রাইভার ও ডিফল্ট প্রিন্টার, PDF প্রিন্ট সেটিংস এবং কালি-টোনারের সমস্যার ধাপে ধাপে সমাধান — কম্পিউটার দোকানের জন্য।", "content_html": "<p>কম্পিউটার দোকানে সবচেয়ে বেশি যে সমস্যাটা কাজ থামিয়ে দেয়, তা হলো প্রিন্টার প্রিন্ট না করা — প্রিন্ট দিলে কিউতে আটকে থাকে, কাগজ জ্যাম হয়, অথবা কম্পিউটার প্রিন্টারটাই খুঁজে পায় না। বেশিরভাগ ক্ষেত্রেই কারণ ছোট: আটকে যাওয়া প্রিন্ট জব, ভুল ডিফল্ট প্রিন্টার, কাগজের সাইজ মিল না খাওয়া, কিংবা পুরনো ড্রাইভার। এই গাইডে ধাপে ধাপে সাজানো হয়েছে কোন লক্ষণে কোন সমাধান আগে চেষ্টা করবেন, যাতে গ্রাহক দাঁড়িয়ে থাকা অবস্থায় দ্রুত প্রিন্ট চালু করা যায়। Windows-এর অফিসিয়াল নির্দেশনা Microsoft Support-এ পাবেন — <a href=\"https://support.microsoft.com/en-us/windows/install-the-latest-driver-for-your-printer-4ff66446-a2ab-b77f-46f4-a6d3fe4bf661\">প্রিন্টার ড্রাইভার আপডেটের অফিসিয়াল পেজ</a> এবং <a href=\"https://support.microsoft.com/en-us/topic/bb0de80a-8c4a-4938-a36a-f89a859113f0\">Print Spooler সমস্যার সমাধান</a>।</p>\n<h2>১. প্রথমে এই ৫টি জিনিস যাচাই করুন</h2>\n<ul>\n<li>প্রিন্টার চালু আছে কিনা এবং ডিসপ্লে বা লাইটে কোনো এরর (কাগজ নেই, কালি শেষ, ঢাকনা খোলা) দেখাচ্ছে কিনা</li>\n<li>কাগজের ট্রেতে কাগজ আছে কিনা এবং কাগজ ঠিকমতো বসানো হয়েছে কিনা</li>\n<li>USB কেবল দুই দিকেই শক্ত করে লাগানো আছে কিনা; Wi-Fi প্রিন্টার হলে কম্পিউটার ও প্রিন্টার একই নেটওয়ার্কে আছে কিনা</li>\n<li>প্রিন্ট দেওয়ার সময় সঠিক প্রিন্টার সিলেক্ট করা হয়েছে কিনা — অনেক সময় ভুল করে \"Microsoft Print to PDF\" সিলেক্ট হয়ে থাকে</li>\n<li>প্রিন্টারটি ডিফল্ট হিসেবে সেট করা আছে কিনা</li>\n</ul>\n<p>এই যাচাইয়েই অর্ধেক সমস্যা ধরা পড়ে। এরপরও প্রিন্ট না হলে প্রিন্টার বন্ধ করে কিছুক্ষণ অপেক্ষা করে আবার চালু করুন এবং কম্পিউটার রিস্টার্ট দিয়ে একবার টেস্ট প্রিন্ট দিন।</p>\n<h2>২. প্রিন্ট কিউ আটকে গেলে</h2>\n<p>একটা নষ্ট বা অর্ধেক প্রিন্ট জব কিউয়ের সামনে আটকে থাকলে পেছনের সব প্রিন্টও থেমে যায়। সমাধান:</p>\n<ol>\n<li>Settings থেকে Bluetooth &amp; devices &gt; Printers &amp; scanners-এ যান (Windows 10-এ Devices &gt; Printers &amp; scanners)।</li>\n<li>আপনার প্রিন্টার সিলেক্ট করে Open print queue খুলুন।</li>\n<li>আটকে থাকা প্রতিটি জবের ওপর রাইট-ক্লিক করে Cancel করুন, যতক্ষণ না কিউ খালি হয়।</li>\n<li>কিউ খালি হলে নতুন করে এক পৃষ্ঠা টেস্ট প্রিন্ট দিন।</li>\n</ol>\n<p>জব ক্যানসেল না হলে Print Spooler সার্ভিস রিস্টার্ট করতে হয়: Windows key + R চেপে services.msc লিখে Enter দিন, তালিকা থেকে Print Spooler খুঁজে রাইট-ক্লিক করে Restart করুন। Microsoft-এর অফিসিয়াল পেজে এই ধাপগুলো বিস্তারিত দেওয়া আছে।</p>\n<h2>৩. কাগজ জ্যাম ও কাগজের সাইজ সেটিংস</h2>\n<p>কাগজ জ্যাম হলে জোর করে টানবেন না — কাগজ ছিঁড়ে ভেতরে থেকে গেলে সমস্যা আরও বাড়ে। প্রিন্টার বন্ধ করে, ম্যানুয়ালে বলা ঢাকনাগুলো খুলে, কাগজ যেদিকে যাচ্ছিল সেদিকেই ধীরে টেনে বের করুন। ছেঁড়া টুকরো থাকলে সব বের করে তারপর প্রিন্টার চালু করুন।</p>\n<p>বারবার জ্যাম বা \"paper size mismatch\" এরর এলে সেটিংস মেলান: ট্রেতে যে সাইজের কাগজ (A4, Legal, Letter) দেওয়া আছে, প্রিন্ট সেটিংসেও সেই সাইজ সিলেক্ট থাকতে হবে। দোকানে Legal কাগজে দলিল প্রিন্টের সময় A4 সিলেক্ট থাকলে লেখা কেটে যায় বা প্রিন্টার থেমে যায়। প্রিন্ট দেওয়ার আগে Print Preview-তে পেজ সাইজ ও মার্জিন দেখে নেওয়ার অভ্যাস করুন।</p>\n<h2>৪. ড্রাইভার ও ডিফল্ট প্রিন্টার ঠিক করা</h2>\n<p>Windows আপডেটের পর বা নতুন কম্পিউটারে প্রিন্টার না চললে সাধারণত ড্রাইভারই কারণ। Microsoft-এর পরামর্শ অনুযায়ী প্রথমে Windows Update দিয়ে সর্বশেষ ড্রাইভার নেওয়ার চেষ্টা করুন; না পেলে প্রিন্টার নির্মাতার অফিসিয়াল ওয়েবসাইট থেকে আপনার মডেলের ড্রাইভার ডাউনলোড করুন। অজানা ওয়েবসাইট থেকে ড্রাইভার নামাবেন না — ভুয়া ড্রাইভার সাইট থেকে ভাইরাস ঢোকার ঘটনা অনেক।</p>\n<p>একই প্রিন্টারের একাধিক কপি (যেমন \"Copy 1\") তৈরি হয়ে গেলে পুরনো ও অকেজো কপিগুলো Printers &amp; scanners থেকে Remove করে দিন, তারপর আসল প্রিন্টারটিকে Set as default করুন। এতে প্রিন্ট ভুল প্রিন্টারে যাওয়ার ঝামেলা কমে।</p>\n<h2>৫. PDF প্রিন্টের সেটিংস</h2>\n<p>PDF প্রিন্টে লেখা ছোট বা কেটে গেলে প্রিন্ট ডায়ালগে Scale অপশন দেখুন: সাধারণ ডকুমেন্টে \"Fit\" বা \"Actual size\" — কোনটা লাগবে তা কাগজের সাইজ অনুযায়ী বেছে নিন। স্ক্যান করা PDF-তে পেজের চারপাশে বড় সাদা মার্জিন থাকলে Fit দিলে লেখা আরও ছোট হয়ে যায়; সেক্ষেত্রে Actual size বা কাস্টম স্কেল ভালো কাজ করে। প্রিন্টের আগে Preview দেখে নিলে কাগজ নষ্ট কম হয়। PDF নিয়ে আরও কাজের নিয়ম জানতে আমাদের PDF গাইডগুলো দেখুন।</p>\n<h2>৬. কালি ও টোনার সতর্কতা</h2>\n<ul>\n<li>প্রিন্ট হালকা বা একদিকে ফাঁকা এলে কালি/টোনার শেষের দিকে হতে পারে; প্রিন্টারের সেটিংস থেকে কালির মাত্রা যাচাই করুন।</li>\n<li>কার্টিজ বদলানোর পর প্রিন্টারের নির্দেশনা অনুযায়ী হেড ক্লিনিং বা অ্যালাইনমেন্ট চালান, তবে বারবার ক্লিনিং চালালে কালি দ্রুত শেষ হয়।</li>\n<li>অনেক দিন প্রিন্টার বন্ধ থাকলে কালি শুকিয়ে নজল বন্ধ হয়ে যেতে পারে — সপ্তাহে অন্তত একবার টেস্ট প্রিন্ট দেওয়ার অভ্যাস রাখুন।</li>\n<li>সস্তা নকল কালি ব্যবহারে প্রিন্ট হেড নষ্ট হওয়ার ঝুঁকি থাকে; দোকানের কাজের জন্য নির্ভরযোগ্য কালি ব্যবহার করুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. প্রিন্ট দিলে কিউতে আটকে থাকে, প্রিন্ট হয় না — কী করব?</summary><p>প্রথমে Printers &amp; scanners থেকে প্রিন্ট কিউ খুলে আটকে থাকা সব জব Cancel করুন। তাতে না হলে services.msc থেকে Print Spooler সার্ভিস Restart করুন, তারপর টেস্ট প্রিন্ট দিন।</p></details>\n<details><summary>২. প্রিন্টার Offline দেখাচ্ছে কেন?</summary><p>কেবল ঢিলা থাকলে, Wi-Fi নেটওয়ার্ক বদলে গেলে বা প্রিন্টার বন্ধ থাকলে Offline দেখায়। প্রিন্টার চালু করে কেবল/নেটওয়ার্ক যাচাই করুন, প্রিন্টারটিকে ডিফল্ট সেট করুন, দরকার হলে Remove করে আবার Add করুন।</p></details>\n<details><summary>৩. ড্রাইভার কোথা থেকে ডাউনলোড করব?</summary><p>প্রথমে Windows Update দিয়ে চেষ্টা করুন। না পেলে শুধু প্রিন্টার নির্মাতার অফিসিয়াল ওয়েবসাইট থেকে আপনার মডেলের ড্রাইভার নামান; অজানা সাইটের ড্রাইভার ব্যবহার করবেন না।</p></details>\n<details><summary>৪. কাগজ জ্যাম হলে কীভাবে বের করব?</summary><p>প্রিন্টার বন্ধ করে ম্যানুয়ালে বলা ঢাকনা খুলুন এবং কাগজ যেদিকে যাচ্ছিল সেদিকে ধীরে টেনে বের করুন। জোরে টানলে কাগজ ছিঁড়ে ভেতরে থেকে যেতে পারে।</p></details>\n<details><summary>৫. PDF প্রিন্টে লেখা কেটে যাচ্ছে, সমাধান কী?</summary><p>প্রিন্ট সেটিংসে কাগজের সাইজ (A4/Legal) ট্রের কাগজের সঙ্গে মেলান এবং Scale-এ Fit বা Actual size বেছে Preview দেখে প্রিন্ট দিন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/pdf-rojer-5-kaj/\">PDF দিয়ে রোজের ৫টি কাজ</a></li><li><a href=\"/blogs/computer-bangla-font-install-bijoy-unijoy-somosya/\">কম্পিউটারে বাংলা ফন্ট ও বিজয়-ইউনিজয় সমস্যা</a></li><li><a href=\"/blogs/mobile-pdf-edit-sign-korar-niyom/\">মোবাইলে PDF এডিট ও সাইন করার নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্য যাচাই করা হয়েছে ১৮ ডিসেম্বর ২০২৬। এই লেখা সাধারণ ধারণার জন্য; আপনার প্রিন্টার মডেলের ক্ষেত্রে নির্মাতার ম্যানুয়াল ও Microsoft Support-এর সর্বশেষ নির্দেশনাই প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/57-printer-print-cover.webp", "cover_alt": "প্রিন্টার প্রিন্ট না হলে সমাধান গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "প্রিন্টার প্রিন্ট না হলে সমাধান | Repdoc", "meta_desc": "প্রিন্ট কিউ আটকে গেলে, কাগজ জ্যাম, ড্রাইভার ও ডিফল্ট প্রিন্টার সমস্যার সমাধান ধাপে ধাপে জানুন — দোকানের প্রিন্টার ঠিক করার সম্পূর্ণ গাইড।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "প্রিন্টার সমস্যা, প্রিন্ট কিউ, কাগজ জ্যাম, প্রিন্টার ড্রাইভার, Print Spooler", "related": ["pdf-rojer-5-kaj", "computer-bangla-font-install-bijoy-unijoy-somosya", "mobile-pdf-edit-sign-korar-niyom"]}]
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
$urls[] = repdoc_canonical('blogs/category/tips/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
