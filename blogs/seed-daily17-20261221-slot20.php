<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 20:00 biman ticket 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot20') { http_response_code(404); exit('Not found'); }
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
[{"slug": "bimaner-ticket-online-katar-niyom", "title": "অনলাইনে বিমানের টিকিট কাটার নিয়ম", "excerpt": "এয়ারলাইনের অফিসিয়াল ওয়েবসাইটে ফ্লাইট খোঁজা, নামের বানান, পেমেন্ট ও ই-টিকিট, Manage Booking-এ তারিখ বদল, রিফান্ডের নিয়ম ও প্রতারণা সতর্কতা।", "content_html": "<p>বিমানের টিকিট এখন এয়ারলাইনের নিজের ওয়েবসাইট থেকেই কাটা যায় — এজেন্সিতে না গিয়ে ফ্লাইট খোঁজা, ভাড়া তুলনা করা, পেমেন্ট ও ই-টিকিট পাওয়া সবই অনলাইনে। তবে নামের বানান, ভাড়ার শর্ত (fare rules) আর তারিখ বদল/ফেরতের নিয়ম না বুঝে পেমেন্ট করলে পরে ঝামেলা হয়। এই গাইডে বিমান বাংলাদেশ এয়ারলাইন্সের অফিসিয়াল তথ্যের ভিত্তিতে অনলাইনে টিকিট কাটার ধাপ, পেমেন্ট, ই-টিকিট, Manage Booking দিয়ে তারিখ বদল এবং প্রতারণা থেকে বাঁচার নিয়ম সাজানো হয়েছে। অন্য এয়ারলাইনের ক্ষেত্রেও ধাপগুলো প্রায় একই, তবে শর্ত এয়ারলাইনভেদে ভিন্ন। ট্রেনের টিকিটের নিয়ম দেখুন: <a href=\"/blogs/train-ticket-online-katar-niyom/\">অনলাইনে ট্রেনের টিকিট কাটার নিয়ম</a>।</p>\n<h2>টিকিট কাটার আগে যা ঠিক রাখবেন</h2>\n<ul>\n<li><strong>নামের বানান:</strong> আন্তর্জাতিক ফ্লাইটে পাসপোর্টে যেভাবে নাম আছে, টিকিটে হুবহু সেভাবেই লিখুন; দেশীয় ফ্লাইটে জাতীয় পরিচয়পত্রের বানান অনুসরণ করুন। বিমানের FAQ অনুযায়ী ভুল নামে টিকিট ইস্যু হলে তা বাতিল/রিফান্ড করে (প্রযোজ্য চার্জসহ) সঠিক নামে নতুন টিকিট কাটতে হতে পারে।</li>\n<li><strong>তারিখ ও রুট:</strong> যাওয়া-আসা (round trip) নাকি একমুখী (one way), যাত্রীর সংখ্যা (প্রাপ্তবয়স্ক/শিশু/শিশুশাবক আলাদা করে) আগে ঠিক করুন।</li>\n<li><strong>ইমেইল ও মোবাইল:</strong> ই-টিকিট ও ফ্লাইট বদলের নোটিশ এই ইমেইলেই যাবে — নিজের চালু ইমেইল দিন, অন্যেরটা নয়।</li>\n<li>পাসপোর্টের মেয়াদ ও গন্তব্য দেশের ভিসা/প্রবেশের শর্ত যাচাই করুন; টিকিট থাকলেই প্রবেশের নিশ্চয়তা মেলে না।</li>\n</ul>\n<h2>অনলাইনে টিকিট কাটার ধাপ</h2>\n<ol>\n<li>এয়ারলাইনের <strong>অফিসিয়াল ওয়েবসাইটে</strong> যান (বিমানের ক্ষেত্রে biman-airlines.com) এবং ফ্লাইট সার্চ/বুকিং অপশন খুলুন।</li>\n<li>রুট, তারিখ ও যাত্রীর সংখ্যা দিয়ে <strong>Search</strong> করুন; ফ্লাইটের সময়, যাত্রাবিরতি (layover) ও মোট ভাড়া মিলিয়ে দেখুন।</li>\n<li>ভাড়ার ধরন বাছাইয়ের আগে <strong>fare rules</strong> পড়ুন — চেক-ইন ব্যাগেজ কত কেজি, তারিখ বদল ও রিফান্ডে কত কাটা যাবে, তা এখানেই লেখা থাকে। সবচেয়ে সস্তা ভাড়ায় সাধারণত শর্ত কঠিন হয়।</li>\n<li>যাত্রীর তথ্য পাসপোর্ট/পরিচয়পত্র অনুযায়ী হুবহু লিখুন এবং যোগাযোগের ইমেইল-মোবাইল দিন।</li>\n<li>পেমেন্টের আগে শেষ পর্দায় নাম, তারিখ, রুট ও মোট টাকা আবার মিলিয়ে নিন। বিমানের ক্ষেত্রে অসমাপ্ত বুকিং ধরে রাখার আলাদা সময়সীমা নেই — চলমান সেশনেই পেমেন্ট শেষ করতে হয়, নইলে সেশন শেষ হয়ে যেতে পারে।</li>\n<li>পেমেন্ট সফল হলে <strong>ই-টিকিট</strong> ইমেইলে পাঠানো হয়। PNR/বুকিং রেফারেন্স ও টিকিট নম্বর সংরক্ষণ করুন, সম্ভব হলে PDF ডাউনলোড করে রাখুন।</li>\n</ol>\n<h2>পেমেন্ট ও ই-টিকিট</h2>\n<ul>\n<li>বিমানের FAQ অনুযায়ী পেমেন্টের মাধ্যম হিসেবে সমর্থিত ক্রেডিট/ডেবিট কার্ড, Visa, Mastercard, বিকাশ ও নগদ থাকতে পারে — <strong>চেকআউটে যে মাধ্যমগুলো দেখাবে, সেগুলোই ওই বুকিংয়ের জন্য প্রযোজ্য</strong>। অন্য এয়ারলাইনে মাধ্যম ভিন্ন হতে পারে।</li>\n<li>অনলাইনে টিকিট ইস্যু হলে রিজার্ভেশন ও টিকিটের বিবরণ বুকিংয়ের সময় দেওয়া ইমেইলে পাঠানো হয়; যাত্রার জন্য ডিজিটাল বা ছাপানো কপি সঙ্গে রাখুন।</li>\n<li>টিকিট ইস্যুর পর সাধারণত <strong>reconfirmation লাগে না</strong>, তবে ফ্লাইটের সময় বদলাতে পারে — যাত্রার আগে Manage Booking-এ অবস্থা দেখে নিন।</li>\n<li>পেমেন্ট কেটে গেছে কিন্তু ই-টিকিট আসেনি — এমন হলে আবার টিকিট না কেটে আগে ইমেইলের spam ফোল্ডার দেখুন, তারপর এয়ারলাইনের কল সেন্টার/সেলস কাউন্টারে পেমেন্টের প্রমাণসহ যোগাযোগ করুন।</li>\n</ul>\n<h2>তারিখ বদল ও রিফান্ড</h2>\n<ul>\n<li>বিমানের অনলাইন টিকিটের তারিখ বদলাতে <strong>Manage Booking</strong>-এ ছয় অক্ষরের PNR/বুকিং রেফারেন্স ও যাত্রীর শেষ নাম (last name) দিয়ে বুকিং খুলে <strong>Exchange</strong> বেছে নতুন তারিখ নিন; প্রযোজ্য ভাড়ার পার্থক্য/ফি পেমেন্ট করতে হতে পারে।</li>\n<li>ভাড়ার পার্থক্য, ট্যাক্স, সার্ভিস চার্জ ও বদলের ফি টিকিটের <strong>fare rules</strong> অনুযায়ী হিসাব হয় — সবার জন্য এক নিয়ম নয়।</li>\n<li>রিফান্ড/বদল সাধারণত <strong>যেখান থেকে টিকিট কাটা, সেখান দিয়েই</strong> করতে হয়: সেলস কাউন্টার/কল সেন্টারের টিকিট সেখানেই, ট্রাভেল এজেন্টের টিকিট এজেন্টের মাধ্যমে, আর যোগ্য অনলাইন টিকিটের রিফান্ড অনলাইন রিফান্ড আবেদন ফরমে।</li>\n<li>আংশিক ব্যবহৃত টিকিটের রিফান্ডে ভ্রমণ করা অংশের ভাড়া, প্রযোজ্য ট্যাক্স ও রিফান্ড চার্জ fare rules অনুযায়ী কাটা যেতে পারে।</li>\n<li>না জানিয়ে ফ্লাইট মিস করলে (no-show) অনেক ভাড়ায় রিফান্ড পাওয়া যায় না — যেতে না পারলে আগেই এয়ারলাইনকে জানান।</li>\n</ul>\n<h2>প্রতারণা থেকে বাঁচুন</h2>\n<ul>\n<li>শুধু এয়ারলাইনের অফিসিয়াল ওয়েবসাইট/অ্যাপ বা অনুমোদিত এজেন্ট থেকে কিনুন; সোশ্যাল মিডিয়ায় অস্বাভাবিক সস্তা অফার ও ব্যক্তিগত মোবাইল ব্যাংকিং নম্বরে টাকা পাঠানো থেকে বিরত থাকুন।</li>\n<li>কার্ডের PIN, OTP বা CVV কেউ ফোনে চাইলে দেবেন না — এয়ারলাইন এসব চায় না।</li>\n<li>টিকিট পাওয়ার পর PNR দিয়ে এয়ারলাইনের Manage Booking-এ নিজে যাচাই করুন যে বুকিংটি সত্যিই আছে এবং নাম-তারিখ ঠিক আছে।</li>\n<li>বাসের টিকিট অনলাইনে কাটার নিয়ম দেখুন: <a href=\"/blogs/bus-ticket-online-katar-niyom/\">অনলাইনে বাসের টিকিট কাটার নিয়ম</a>। পাসপোর্টের অবস্থা যাচাই: <a href=\"/blogs/e-passport-status-check-niyom/\">ই-পাসপোর্ট স্ট্যাটাস চেক করার নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. অনলাইনে টিকিট কাটলে ই-টিকিট কীভাবে পাব?</summary><p>পেমেন্ট সফল ও টিকিট ইস্যু হলে রিজার্ভেশন ও টিকিটের বিবরণ বুকিংয়ের সময় দেওয়া ইমেইলে পাঠানো হয়। PNR ও টিকিট নম্বর সংরক্ষণ করে ডিজিটাল বা ছাপানো কপি সঙ্গে রাখুন।</p></details>\n<details><summary>২. টিকিটে নামের বানান ভুল হলে কী হবে?</summary><p>বিমানের FAQ অনুযায়ী ভুল নামের টিকিট বাতিল/রিফান্ড করে (প্রযোজ্য চার্জসহ) সঠিক নামে নতুন টিকিট কাটতে হতে পারে। তাই পেমেন্টের আগে পাসপোর্ট/পরিচয়পত্রের সঙ্গে বানান মিলিয়ে নিন।</p></details>\n<details><summary>৩. তারিখ বদলাতে কত টাকা লাগবে?</summary><p>নির্দিষ্ট অঙ্ক নেই — ভাড়ার পার্থক্য, ট্যাক্স, সার্ভিস চার্জ ও বদলের ফি আপনার টিকিটের fare rules অনুযায়ী হিসাব হয়। Manage Booking-এ Exchange করতে গেলে প্রযোজ্য অঙ্ক দেখানো হয়।</p></details>\n<details><summary>৪. রিফান্ড কোথায় আবেদন করব?</summary><p>যেখান থেকে টিকিট কাটা, সেখান দিয়ে: অনলাইন টিকিটের যোগ্য রিফান্ড অনলাইন ফরমে, সেলস কাউন্টার/কল সেন্টারের টিকিট সেখানেই, এজেন্টের টিকিট এজেন্টের মাধ্যমে।</p></details>\n<details><summary>৫. বিকাশ/নগদে পেমেন্ট করা যাবে কি?</summary><p>বিমানের FAQ অনুযায়ী কার্ডের পাশাপাশি বিকাশ ও নগদ থাকতে পারে; চেকআউটে যে মাধ্যমগুলো দেখাবে, সেগুলোই ওই বুকিংয়ের জন্য প্রযোজ্য।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/train-ticket-online-katar-niyom/\">অনলাইনে ট্রেনের টিকিট কাটার নিয়ম</a></li><li><a href=\"/blogs/bus-ticket-online-katar-niyom/\">অনলাইনে বাসের টিকিট কাটার নিয়ম</a></li><li><a href=\"/blogs/e-passport-status-check-niyom/\">ই-পাসপোর্ট স্ট্যাটাস চেক করার নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: বিমান বাংলাদেশ এয়ারলাইন্সের অফিসিয়াল FAQ (biman-airlines.com/faq, ২১ ডিসেম্বর ২০২৬ যাচাই)। ভাড়া, ফি ও শর্ত এয়ারলাইন ও fare rules অনুযায়ী ভিন্ন হয় — পেমেন্টের আগে অফিসিয়াল ওয়েবসাইটে যাচাই করুন।</em></p>", "cover_image": "blogs/uploads/113-biman-ticket-cover.webp", "cover_alt": "অনলাইনে বিমানের টিকিট কাটার নিয়ম গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "অনলাইনে বিমানের টিকিট কাটার নিয়ম | Repdoc", "meta_desc": "অনলাইনে বিমানের টিকিট কাটার ধাপ, পাসপোর্ট অনুযায়ী নামের বানান, পেমেন্ট ও ই-টিকিট, তারিখ বদল ও রিফান্ডের নিয়ম এবং প্রতারণা থেকে বাঁচার উপায় জানুন।", "official_topic": "biman", "related_tool_label": "", "related_tool_url": "", "tags": "বিমানের টিকিট, অনলাইন টিকিট, ই-টিকিট, Manage Booking, রিফান্ড", "related": ["train-ticket-online-katar-niyom", "bus-ticket-online-katar-niyom", "e-passport-status-check-niyom"]}]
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
