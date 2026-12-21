<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 12:00 reel copyright 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot12') { http_response_code(404); exit('Not found'); }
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
[{"slug": "facebook-reel-copyright-claim-somadhan", "title": "Facebook রিলে কপিরাইট ক্লেইম এলে সমাধান", "excerpt": "রিলে কপিরাইট ক্লেইম এলে অডিও মিউট/ব্লক কেন হয়, নোটিফিকেশন দেখা, অডিও বদল বা ডিলিটের বিকল্প এবং অধিকার থাকলে ডিসপিউটের নিয়ম।", "content_html": "<p>নিজের বানানো রিলে হঠাৎ <strong>কপিরাইট ক্লেইম</strong> এলে অডিও মিউট হয়ে যেতে পারে, কিছু দেশে ভিডিও ব্লক হতে পারে, এমনকি মনিটাইজেশনেও প্রভাব পড়তে পারে। বেশিরভাগ ক্ষেত্রে কারণ হলো রিলে ব্যবহৃত <strong>গান, ব্যাকগ্রাউন্ড মিউজিক বা অন্যের ভিডিও ক্লিপ</strong> — Meta-র সিস্টেম তা অধিকারধারীর (rights holder) কনটেন্টের সঙ্গে মিলিয়ে ফেলে। এই গাইডে ক্লেইম কেন আসে, নোটিফিকেশন কোথায় দেখবেন, অডিও বদল/মিউট/ডিলিটের বিকল্প, আপিল বা ডিসপিউট কখন করা যায় এবং ভবিষ্যতে এড়ানোর উপায় সাজানো হয়েছে। পেজের আয়ের যোগ্যতা যাচাইয়ের নিয়ম দেখুন: <a href=\"/blogs/facebook-monetization-joggota-check-niyom/\">Facebook মনিটাইজেশন যোগ্যতা চেক করার নিয়ম</a>।</p>\n<h2>কপিরাইট ক্লেইম কী ও কেন আসে</h2>\n<ul>\n<li>Meta-র <strong>Music Guidelines</strong> অনুযায়ী অন্যের গান অনুমতি ছাড়া ব্যবহার করলে অধিকারধারী কনটেন্ট পর্যালোচনা করতে পারেন এবং ভিডিও <strong>ব্লক, মিউট বা সরিয়ে</strong> দেওয়া হতে পারে।</li>\n<li>গানের অংশ যত বেশি ও যত স্পষ্ট, সীমাবদ্ধতার সম্ভাবনা তত বেশি — শুধু কয়েক সেকেন্ড ব্যবহার করলেই নিরাপদ, এমন কোনো নিয়ম নেই।</li>\n<li>দোকান/অনুষ্ঠানে ভিডিও করার সময় পেছনে বাজতে থাকা গানও ধরা পড়তে পারে।</li>\n<li>একই গান এক দেশে চললেও অন্য দেশে মিউট/ব্লক হতে পারে — অধিকার দেশভেদে আলাদা হয়।</li>\n<li>বাণিজ্যিক বা পেজের প্রচারের কাজে গান ব্যবহারে উপযুক্ত লাইসেন্স লাগে; ব্যক্তিগত ব্যবহারের অনুমতি বাণিজ্যিক কাজে নাও চলতে পারে।</li>\n</ul>\n<h2>প্রথমে নোটিফিকেশনটি পড়ুন</h2>\n<ol>\n<li>Facebook অ্যাপে আসা <strong>নোটিফিকেশন</strong> খুলুন — কোন রিলে, কোন অডিও/কনটেন্ট মিলেছে এবং কী ব্যবস্থা নেওয়া হয়েছে (মিউট, ব্লক, মনিটাইজেশন সীমাবদ্ধতা) তা সেখানে লেখা থাকে।</li>\n<li>পেজ হলে <strong>Professional dashboard / Page quality / Account status</strong> অংশেও সতর্কতা দেখা যেতে পারে; মেনুর নাম অ্যাপের সংস্করণ অনুযায়ী বদলাতে পারে।</li>\n<li>নোটিফিকেশনের স্ক্রিনশট ও রিলের লিংক সংরক্ষণ করুন — ডিসপিউট করতে হলে কাজে লাগবে।</li>\n<li>তাড়াহুড়ো করে একই ভিডিও আবার আপলোড করবেন না; একই অডিও আবার ধরা পড়বে।</li>\n</ol>\n<h2>অধিকার না থাকলে: অডিও বদল, মিউট বা ডিলিট</h2>\n<p>গানটি আপনার নিজের নয় এবং ব্যবহারের লাইসেন্সও না থাকলে সবচেয়ে নিরাপদ পথ হলো কনটেন্ট ঠিক করা:</p>\n<ol>\n<li><strong>অডিও বদলে ফেলুন:</strong> নোটিফিকেশন বা রিলের অপশনে অডিও বদলানোর সুযোগ থাকলে Facebook-এর অডিও লাইব্রেরি থেকে অনুমোদিত গান বেছে নিন। সুযোগ না থাকলে নিজের এডিটর থেকে গান সরিয়ে/বদলে নতুন করে আপলোড করুন। ভিডিও এডিটের ধাপ দেখুন: <a href=\"/blogs/capcut-mobile-video-edit-tutorial/\">CapCut দিয়ে মোবাইলে ভিডিও এডিট টিউটোরিয়াল</a>।</li>\n<li><strong>মিউট অবস্থায় রেখে দিন:</strong> ভিডিওর মূল বার্তা ছবি/লেখায় থাকলে মিউট রিল রেখে দেওয়া যায়, তবে দর্শকের অভিজ্ঞতা খারাপ হবে।</li>\n<li><strong>ডিলিট করুন:</strong> পুরো রিলটাই অন্যের কনটেন্ট হলে ডিলিট করে নিজের কনটেন্ট দিয়ে নতুন রিল বানানোই ভালো।</li>\n<li>গানের <strong>গতি/পিচ বদলে</strong> বা ছোট করে কেটে সিস্টেম এড়ানোর চেষ্টা করবেন না — এটি অধিকার লঙ্ঘনই থাকে এবং বারবার হলে পেজ/প্রোফাইলের ওপর ব্যবস্থা নেওয়া হতে পারে।</li>\n</ol>\n<h2>ডিসপিউট বা আপিল কখন করা যায়</h2>\n<p>Meta-র নির্দেশনা অনুযায়ী, আপনার যদি মনে হয় <strong>ব্যবহারের অধিকার আপনার আছে</strong> অথবা ব্যবস্থাটি ভুল হয়েছে, তাহলে পাওয়া নোটিফিকেশনের মাধ্যমেই ডিসপিউট করার সুযোগ থাকতে পারে। ডিসপিউটের যুক্তিসংগত কারণ হতে পারে:</p>\n<ul>\n<li>অডিওটি <strong>আপনার নিজের তৈরি/রেকর্ড করা</strong>;</li>\n<li>আপনার কাছে Facebook-এ ব্যবহারের উপযোগী <strong>লাইসেন্স বা লিখিত অনুমতি</strong> আছে;</li>\n<li>মিলটি ভুল — যেমন নিজের কণ্ঠ বা প্রকৃতির শব্দকে গান বলে ধরা হয়েছে।</li>\n</ul>\n<p>ডিসপিউটে লাইসেন্সের কপি, কেনার রসিদ বা অনুমতির প্রমাণ পরিষ্কারভাবে দিন। অধিকার না থাকলে মিথ্যা দাবি করে ডিসপিউট করবেন না — তাতে সমস্যা বাড়তে পারে। সিদ্ধান্ত আসতে কত সময় লাগবে তা Meta নির্দিষ্ট করে জানায় না; নোটিফিকেশনেই হালনাগাদ পাবেন। প্রোফাইলকে পেজের মতো ব্যবহারের নিয়ম দেখুন: <a href=\"/blogs/facebook-professional-mode-chalu-niyom/\">Facebook Professional Mode চালু করার নিয়ম</a>।</p>\n<h2>ভবিষ্যতে ক্লেইম এড়ানোর উপায়</h2>\n<ul>\n<li><strong>নিজের অডিও ব্যবহার করুন:</strong> নিজের কণ্ঠ, নিজের রেকর্ড করা শব্দ সবচেয়ে নিরাপদ।</li>\n<li>গান লাগলে Facebook-এর <strong>অডিও লাইব্রেরি / Sound Collection</strong> থেকে বেছে নিন এবং ব্যবহারের শর্ত পড়ুন।</li>\n<li>বাইরে থেকে গান কিনলে/লাইসেন্স নিলে <strong>রসিদ ও লাইসেন্সের শর্ত সংরক্ষণ</strong> করুন, যাতে ক্লেইম এলে প্রমাণ দেওয়া যায়।</li>\n<li>অন্যের রিল/ভিডিও ডাউনলোড করে নিজের পেজে আপলোড করবেন না — কৃতিত্ব (credit) দিলেই অনুমতি হয়ে যায় না।</li>\n<li>লাইভ বা দোকানের ভিডিওতে পেছনের গান যতটা সম্ভব এড়িয়ে চলুন।</li>\n<li>আপলোডের পর নোটিফিকেশন খেয়াল করুন; ক্লেইম এলে দ্রুত সিদ্ধান্ত নিন — ফেলে রাখলে মনিটাইজেশনে প্রভাব পড়তে পারে। তবে ক্লেইম সরালেই আয় ফিরবে, এমন প্রতিশ্রুতি কেউ দিতে পারে না; তা পেজের সামগ্রিক অবস্থার ওপর নির্ভর করে।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. রিলে কপিরাইট ক্লেইম এলে প্রথমে কী করব?</summary><p>নোটিফিকেশন খুলে পড়ুন — কোন অডিও মিলেছে ও কী ব্যবস্থা নেওয়া হয়েছে (মিউট/ব্লক/মনিটাইজেশন সীমাবদ্ধতা) জেনে নিন। তারপর সিদ্ধান্ত নিন: অধিকার থাকলে ডিসপিউট, না থাকলে অডিও বদল বা ডিলিট।</p></details>\n<details><summary>২. কয়েক সেকেন্ড গান ব্যবহার করলে কি ক্লেইম আসবে না?</summary><p>এমন কোনো নিরাপদ সীমা Meta জানায়নি। গানের অংশ যত বেশি ও স্পষ্ট, সীমাবদ্ধতার সম্ভাবনা তত বেশি; অল্প অংশেও মিল ধরা পড়তে পারে।</p></details>\n<details><summary>৩. অডিও বদলে দিলে কি ক্লেইম চলে যাবে?</summary><p>ক্লেইমের কারণ অডিও হলে অনুমোদিত/নিজের অডিও দিয়ে বদলে দিলে সাধারণত সমস্যা থাকে না। তবে ভিডিওর ছবি/ক্লিপ অন্যের হলে শুধু অডিও বদলে লাভ হবে না।</p></details>\n<details><summary>৪. কখন ডিসপিউট করা উচিত?</summary><p>যখন অডিও আপনার নিজের তৈরি, আপনার কাছে বৈধ লাইসেন্স/অনুমতি আছে, অথবা মিলটি স্পষ্টতই ভুল — তখন নোটিফিকেশনের মাধ্যমে প্রমাণসহ ডিসপিউট করুন। অধিকার না থাকলে ডিসপিউট করবেন না।</p></details>\n<details><summary>৫. বারবার ক্লেইম এলে পেজের কী হবে?</summary><p>বারবার অধিকার লঙ্ঘন হলে মনিটাইজেশন সীমাবদ্ধতা থেকে শুরু করে পেজ/প্রোফাইলের ওপর কঠোর ব্যবস্থা পর্যন্ত হতে পারে। তাই প্রতিটি রিলে নিজের বা অনুমোদিত অডিও ব্যবহারের অভ্যাস করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/facebook-monetization-joggota-check-niyom/\">Facebook মনিটাইজেশন যোগ্যতা চেক করার নিয়ম</a></li><li><a href=\"/blogs/facebook-professional-mode-chalu-niyom/\">Facebook Professional Mode চালু করার নিয়ম</a></li><li><a href=\"/blogs/capcut-mobile-video-edit-tutorial/\">CapCut দিয়ে মোবাইলে ভিডিও এডিট টিউটোরিয়াল</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Meta-র Music Guidelines এবং <a href=\"https://www.facebook.com/help/\">Facebook Help Center</a> (যাচাই করা হয়েছে ২১ ডিসেম্বর ২০২৬)। মেনুর নাম ও অপশন অ্যাপের সংস্করণ ও অ্যাকাউন্টভেদে বদলাতে পারে; চূড়ান্ত সিদ্ধান্ত Meta ও অধিকারধারীর। এটি সাধারণ তথ্যের জন্য, আইনি পরামর্শ নয়।</em></p>", "cover_image": "blogs/uploads/105-reel-copyright-cover.webp", "cover_alt": "রিলে কপিরাইট ক্লেইম গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "রিলে কপিরাইট ক্লেইমের সমাধান | Repdoc", "meta_desc": "Facebook রিলে কপিরাইট ক্লেইম এলে কী করবেন: নোটিফিকেশন পড়া, অডিও বদল/মিউট/ডিলিট, অধিকার থাকলে ডিসপিউট এবং ভবিষ্যতে ক্লেইম এড়ানোর উপায় জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "Facebook রিল, কপিরাইট ক্লেইম, অডিও মিউট, ডিসপিউট, মনিটাইজেশন", "related": ["facebook-monetization-joggota-check-niyom", "facebook-professional-mode-chalu-niyom", "capcut-mobile-video-edit-tutorial"]}]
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
