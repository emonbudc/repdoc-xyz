<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 18:00 capcut mobile video edit tutorial 2026-12-17. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1217-slot18') { http_response_code(404); exit('Not found'); }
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
[{"slug": "capcut-mobile-video-edit-tutorial", "title": "CapCut দিয়ে মোবাইলে ভিডিও এডিট শেখার টিউটোরিয়াল", "excerpt": "CapCut-এ প্রজেক্ট শুরু, কাট-ট্রিম, টেক্সট ও ক্যাপশন, মিউজিক আর রিলস/শর্টসের জন্য সঠিক এক্সপোর্ট সেটিংস — নতুনদের ধাপে ধাপে বাংলা টিউটোরিয়াল।", "content_html": "<p>দোকানের প্রচার, ফেসবুক রিলস, ইউটিউব শর্টস কিংবা পারিবারিক ভিডিও — এখন প্রায় সব ভিডিওই মোবাইলে ধারণ করে মোবাইলেই এডিট করা হয়। CapCut এই কাজের জন্য সবচেয়ে পরিচিত অ্যাপগুলোর একটি: কাট-ট্রিম, টেক্সট ও ক্যাপশন, মিউজিক, ট্রানজিশন আর এক্সপোর্ট — মূল কাজগুলো ফ্রিতেই করা যায়। এই টিউটোরিয়ালে নতুনদের জন্য ধাপে ধাপে পুরো নিয়ম, রিলস/শর্টসের সঠিক সাইজ আর এক্সপোর্ট সেটিংস সহজভাবে দেওয়া হলো।</p>\n<h2>এক নজরে</h2>\n<table><tr><th>বিষয়</th><th>তথ্য</th></tr><tr><td>অ্যাপ</td><td>CapCut (Android/iPhone, ফ্রি; কিছু ফিচার/টেমপ্লেট Pro হতে পারে)</td></tr><tr><td>রিলস/শর্টস সাইজ</td><td>খাড়া 9:16 (1080×1920)</td></tr><tr><td>ইউটিউব ভিডিও সাইজ</td><td>আড়াআড়ি 16:9 (1920×1080)</td></tr><tr><td>এক্সপোর্ট</td><td>সাধারণত 1080p, 30fps যথেষ্ট; বেশি রেজোলিউশন/ফ্রেমরেটে ফাইল বড় হয়</td></tr><tr><td>সতর্কতা</td><td>অ্যাপ শুধু Play Store/App Store বা অফিসিয়াল capcut.com থেকে নিন</td></tr></table>\n<h2>প্রজেক্ট শুরু করা</h2>\n<ol><li>Play Store/App Store থেকে <strong>CapCut</strong> ইনস্টল করুন (প্রকাশক যাচাই করে নিন; একই নামের নকল অ্যাপ এড়িয়ে চলুন)।</li><li>অ্যাপ খুলে <strong>New project</strong>-এ ট্যাপ করুন।</li><li>গ্যালারি থেকে ভিডিও ক্লিপ ও ছবি বেছে <strong>Add</strong> করুন — ক্লিপগুলো টাইমলাইনে পরপর বসে যাবে।</li><li>কোথায় পোস্ট করবেন অনুযায়ী অনুপাত (ratio/format) ঠিক করুন: রিলস/শর্টস হলে <strong>9:16</strong>, ইউটিউব হলে <strong>16:9</strong>, ফেসবুক পোস্ট হলে 1:1 বা 4:5-ও চলে।</li></ol>\n<h2>কাট ও ট্রিম করা</h2>\n<ul><li><strong>ট্রিম:</strong> ক্লিপে ট্যাপ করে দুই প্রান্ত টেনে অপ্রয়োজনীয় শুরু/শেষ কেটে ফেলুন।</li><li><strong>Split (ভাগ করা):</strong> প্লেহেড যেখানে রাখবেন, ক্লিপ বেছে <strong>Split</strong> দিলে ক্লিপ দুই ভাগ হবে; মাঝের বাজে অংশ বেছে Delete করুন।</li><li><strong>গতি বদলানো:</strong> Speed অপশনে ক্লিপ ধীর (slow-motion) বা দ্রুত করা যায়।</li><li><strong>ক্রম বদলানো:</strong> ক্লিপ চেপে ধরে টেনে আগে-পরে সাজানো যায়।</li><li>শেষে CapCut-এর নিজস্ব ending ক্লিপ থাকলে সেটি বেছে মুছে দিন, নইলে ভিডিওর শেষে অপ্রয়োজনীয় অংশ থেকে যাবে।</li></ul>\n<h2>টেক্সট ও ক্যাপশন যোগ করা</h2>\n<ol><li>নিচের মেনু থেকে <strong>Text → Add text</strong> দিয়ে শিরোনাম বা দোকানের নাম-নম্বর লিখুন। বাংলা লেখা সাধারণত ঠিকমতোই বসে; ফন্ট বদলালে যুক্তাক্ষর ভাঙছে কি না প্রিভিউতে দেখে নিন।</li><li>টেক্সটের সময়কাল টাইমলাইনে টেনে ঠিক করুন, যাতে ঠিক মুহূর্তে দেখা যায় ও মিলিয়ে যায়।</li><li>কথা বলা ভিডিওতে <strong>Auto captions</strong> থাকলে তা দিয়ে সাবটাইটেল বানানো যায়; তবে বাংলা ক্যাপশনের নির্ভুলতা সব সময় সমান নয় — প্রকাশের আগে প্রতিটি লাইন পড়ে ভুল ঠিক করে নিন। সুবিধাটি সংস্করণ/অঞ্চলভেদে ফ্রি বা সীমিত হতে পারে।</li></ol>\n<h2>মিউজিক ও সাউন্ড</h2>\n<ul><li><strong>Audio → Music</strong> থেকে অ্যাপের লাইব্রেরির গান যোগ করা যায়; নিজের রেকর্ড করা ভয়েসওভার <strong>Record</strong> দিয়ে বসানো যায়।</li><li>ক্লিপের নিজের শব্দ কমাতে ক্লিপ বেছে <strong>Volume</strong> কমিয়ে দিন, যাতে মিউজিক/ভয়েস স্পষ্ট শোনা যায়।</li><li><strong>কপিরাইট সতর্কতা:</strong> জনপ্রিয় গান সরাসরি বসালে ফেসবুক/ইউটিউব ভিডিও মিউট বা কপিরাইট ক্লেইম দিতে পারে। বাণিজ্যিক প্রচারের ভিডিওতে প্ল্যাটফর্মের নিজস্ব মিউজিক লাইব্রেরি বা রয়্যালটি-ফ্রি গান ব্যবহার করা নিরাপদ।</li></ul>\n<h2>এক্সপোর্ট সেটিংস</h2>\n<ol><li>এডিট শেষে উপরের <strong>Export</strong> (তীর চিহ্ন) বোতামে ট্যাপ করুন।</li><li>রেজোলিউশন সাধারণত <strong>1080p</strong> আর ফ্রেমরেট <strong>30fps</strong> রাখলেই রিলস/শর্টস/ফেসবুকের জন্য যথেষ্ট; মূল ভিডিও 4K না হলে বেশি রেজোলিউশনে মান বাড়ে না, শুধু ফাইল বড় হয়।</li><li>কোনো টেমপ্লেট/ইফেক্টে <strong>Pro</strong> লেখা থাকলে ফ্রি এক্সপোর্টে ওয়াটারমার্ক আসতে বা সাবস্ক্রিপশন চাইতে পারে — এক্সপোর্টের আগে Pro চিহ্নিত উপাদান সরিয়ে ফ্রি বিকল্প বসান।</li><li>এক্সপোর্ট শেষ হলে ভিডিওটি গ্যালারিতে সেভ হয়; পোস্ট করার আগে পুরোটা চালিয়ে দেখে নিন টেক্সট কাটা পড়েছে কি না, শব্দ ঠিক আছে কি না।</li></ol>\n<h2>ভালো ভিডিওর ছোট টিপস</h2>\n<ul><li>প্রথম ২-৩ সেকেন্ডেই মূল কথা/পণ্য দেখান — দর্শক স্ক্রল করে চলে যাওয়ার আগেই আকর্ষণ ধরতে হয়।</li><li>খাড়া ভিডিওতে উপরে-নিচে নিরাপদ জায়গা ছেড়ে টেক্সট বসান, যাতে প্ল্যাটফর্মের বোতাম/ক্যাপশনে ঢাকা না পড়ে।</li><li>একই প্রজেক্ট কপি করে আলাদা সাইজে (9:16 ও 16:9) এক্সপোর্ট করলে এক ভিডিও সব প্ল্যাটফর্মে ব্যবহার করা যায়।</li><li>মূল ক্লিপগুলো মুছবেন না — পরে সংশোধন লাগলে আবার এডিট করা যাবে।</li></ul>\n<h2>সাধারণ প্রশ্ন (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. CapCut কি সম্পূর্ণ ফ্রি?</summary><p>মূল এডিটিং (কাট, টেক্সট, মিউজিক, এক্সপোর্ট) ফ্রিতেই করা যায়। কিছু টেমপ্লেট, ইফেক্ট ও উন্নত ফিচার Pro সাবস্ক্রিপশনের আওতায় থাকতে পারে — Pro চিহ্ন দেখে বেছে নিন।</p></details><details><summary>২. রিলস/শর্টসের জন্য কোন সাইজ নেব?</summary><p>খাড়া 9:16 অনুপাত, এক্সপোর্ট 1080×1920 (1080p)। প্রজেক্ট শুরুতেই অনুপাত ঠিক করে নিলে টেক্সট কাটা পড়ে না।</p></details><details><summary>৩. ভিডিওতে ওয়াটারমার্ক আসছে কেন?</summary><p>সাধারণত Pro টেমপ্লেট/ইফেক্ট ব্যবহার করলে বা শেষের CapCut ending ক্লিপ থেকে গেলে এমন হয়। Pro উপাদান সরিয়ে ফ্রি বিকল্প বসান এবং ending ক্লিপ মুছে আবার এক্সপোর্ট করুন।</p></details><details><summary>৪. বাংলা টেক্সট/ক্যাপশন ঠিকমতো বসে?</summary><p>বাংলা টেক্সট সাধারণত বসে, তবে কিছু ফন্টে যুক্তাক্ষর ভাঙতে পারে — প্রিভিউ দেখে ফন্ট বেছে নিন। Auto captions-এর বাংলা নির্ভুলতা যাচাই করে ভুল লাইন ঠিক করে নিতে হবে।</p></details><details><summary>৫. জনপ্রিয় গান বসালে সমস্যা হবে?</summary><p>হতে পারে — ফেসবুক/ইউটিউব কপিরাইট ক্লেইম বা মিউট করতে পারে। প্রচারের ভিডিওতে প্ল্যাটফর্মের মিউজিক লাইব্রেরি বা রয়্যালটি-ফ্রি গান ব্যবহার করুন।</p></details></div>\n<h2>অফিসিয়াল তথ্যসূত্র</h2>\n<ul><li>CapCut অফিসিয়াল ওয়েবসাইট ও হেল্প: <a href=\"https://www.capcut.com/help\" rel=\"noopener\">https://www.capcut.com/help</a></li><li>CapCut দিয়ে ফ্রিতে ভিডিও বানানোর অফিসিয়াল গাইড: <a href=\"https://www.capcut.com/resource/how-to-make-a-video-for-free-with-capcut\" rel=\"noopener\">https://www.capcut.com/resource/how-to-make-a-video-for-free-with-capcut</a></li></ul>\n<p>সূত্রগুলো যাচাই করা হয়েছে ১৭ ডিসেম্বর ২০২৬।</p>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/gemini-diye-chobi-edit-tutorial/\">Gemini দিয়ে ছবি এডিটের টিউটোরিয়াল</a></li><li><a href=\"/blogs/mobile-chobir-background-bodol-passport-photo/\">মোবাইলে ছবির ব্যাকগ্রাউন্ড বদল ও পাসপোর্ট ছবি</a></li><li><a href=\"/blogs/mobile-pdf-edit-sign-korar-niyom/\">মোবাইলে PDF এডিট ও সাইন করার নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য। অ্যাপের ফিচার ও ফ্রি/Pro সীমা সংস্করণভেদে বদলাতে পারে; সর্বশেষ অফিসিয়াল নির্দেশনা প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/43-capcut-video-edit-cover.webp", "cover_alt": "CapCut দিয়ে মোবাইলে ভিডিও এডিট টিউটোরিয়ালের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "CapCut দিয়ে মোবাইলে ভিডিও এডিট টিউটোরিয়াল | Repdoc", "meta_desc": "CapCut মোবাইল ভিডিও এডিট: প্রজেক্ট, কাট-ট্রিম, টেক্সট-ক্যাপশন, মিউজিক ও 9:16 রিলস এক্সপোর্ট সেটিংস ধাপে ধাপে।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "CapCut, ভিডিও এডিট, রিলস এডিট, মোবাইল ভিডিও, শর্টস", "related": ["gemini-diye-chobi-edit-tutorial", "mobile-chobir-background-bodol-passport-photo", "facebook-account-hack-uddhar-niyom", "mobile-pdf-edit-sign-korar-niyom"]}]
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
