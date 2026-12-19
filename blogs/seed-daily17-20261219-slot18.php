<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 18:00 mobile screen recording 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot18') { http_response_code(404); exit('Not found'); }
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
[{"slug": "mobile-screen-recording-korar-niyom", "title": "মোবাইলে স্ক্রিন রেকর্ডিং করার নিয়ম: শব্দসহ রেকর্ড ও শেয়ার", "excerpt": "আলাদা অ্যাপ ছাড়াই অ্যান্ড্রয়েডে স্ক্রিন রেকর্ড করুন — Quick Settings থেকে শুরু, ডিভাইস অডিও ও মাইক্রোফোন, এডিট-শেয়ার এবং গোপনীয়তার সতর্কতা।", "content_html": "<p>টিউটোরিয়াল বানানো, অনলাইন ক্লাস বা মিটিংয়ের গুরুত্বপূর্ণ অংশ ধরে রাখা, কিংবা কোনো সমস্যার প্রমাণ হিসেবে স্ক্রিন দেখানো — সব কাজেই <strong>মোবাইল স্ক্রিন রেকর্ডিং</strong> দরকার হয়। ভালো খবর হলো, বেশিরভাগ আধুনিক অ্যান্ড্রয়েড ফোনেই আলাদা অ্যাপ ছাড়া বিল্ট-ইন স্ক্রিন রেকর্ডার থাকে। এই গাইডে অ্যান্ড্রয়েডে শব্দসহ স্ক্রিন রেকর্ড করার ধাপ, রেকর্ডিং কোথায় পাবেন, এডিট-শেয়ার এবং স্টোরেজ ও গোপনীয়তার সতর্কতা সাজানো হলো।</p>\n<h2>অ্যান্ড্রয়েডে স্ক্রিন রেকর্ড চালু করা</h2>\n<p>Google-এর অফিসিয়াল Pixel Phone Help (support.google.com) অনুযায়ী ধাপগুলো এমন; অন্য ব্র্যান্ডের ফোনে নাম ও জায়গা সামান্য ভিন্ন হতে পারে:</p>\n<ol>\n<li>যে স্ক্রিন বা অ্যাপ রেকর্ড করবেন, সেটি খুলে প্রস্তুত রাখুন।</li>\n<li>স্ক্রিনের ওপর থেকে <strong>দুইবার নিচে সোয়াইপ</strong> করে Quick Settings প্যানেল খুলুন।</li>\n<li><strong>Screen record</strong> (কোনো ফোনে Screen recorder) টাইলে ট্যাপ করুন। টাইলটি না দেখলে পাশে সোয়াইপ করে খুঁজুন; তবু না পেলে <strong>Edit</strong> (পেনসিল আইকন) থেকে Screen record টাইলটি টেনে Quick Settings-এ যোগ করুন।</li>\n<li>শুরুর আগে বেছে নিন: পুরো স্ক্রিন নাকি একটি নির্দিষ্ট অ্যাপ (সব ফোনে এই অপশন থাকে না), শব্দ রেকর্ড হবে কি না, এবং ট্যাপের চিহ্ন (Show touches) দেখাবে কি না — টিউটোরিয়ালের জন্য ট্যাপের চিহ্ন কাজে লাগে।</li>\n<li><strong>Start</strong> চাপুন; ছোট কাউন্টডাউনের পর রেকর্ডিং শুরু হবে।</li>\n<li>থামাতে ওপর থেকে সোয়াইপ করে <strong>Screen recorder নোটিফিকেশনে</strong> ট্যাপ করুন (কোনো ফোনে ভাসমান Stop বোতাম থাকে)।</li>\n</ol>\n<p>পুরোনো অ্যান্ড্রয়েড সংস্করণ বা কিছু মডেলে বিল্ট-ইন রেকর্ডার নাও থাকতে পারে। সেক্ষেত্রে ফোন নির্মাতার অফিসিয়াল সাপোর্ট পেজে নিজের মডেলের নিয়ম দেখে নিন; অচেনা অ্যাপ বসানোর আগে অনুমতি (permission) যাচাই করুন — স্ক্রিন রেকর্ডার অ্যাপ আপনার স্ক্রিনের সবকিছু দেখতে পায়।</p>\n<h2>শব্দসহ রেকর্ড করা</h2>\n<ul>\n<li><strong>Device audio:</strong> ফোনে বাজতে থাকা শব্দ (ভিডিও, গেম, অ্যাপের আওয়াজ) রেকর্ড হয়।</li>\n<li><strong>Microphone:</strong> আপনার নিজের কণ্ঠ রেকর্ড হয় — টিউটোরিয়ালে ধারাভাষ্য দিতে এটি লাগে।</li>\n<li><strong>দুটোই:</strong> অনেক ফোনে ডিভাইস অডিও ও মাইক্রোফোন একসঙ্গে বেছে নেওয়া যায়; অপশনের নাম ফোনভেদে ভিন্ন হতে পারে।</li>\n<li>শব্দ না এলে প্রথমে দেখুন রেকর্ড শুরুর আগের অপশনে অডিও চালু ছিল কি না, মাইক্রোফোনের অনুমতি দেওয়া আছে কি না, এবং ফোন সাইলেন্ট/Do Not Disturb মোডে ছিল কি না। কিছু অ্যাপ (ব্যাংকিং, স্ট্রিমিং) নিরাপত্তা বা কপিরাইট কারণে স্ক্রিন রেকর্ডিংয়ে কালো পর্দা বা শব্দহীন ফল দিতে পারে — এটি অ্যাপের সুরক্ষা, ফোনের ত্রুটি নয়।</li>\n</ul>\n<h2>রেকর্ডিং কোথায় পাবেন, এডিট ও শেয়ার</h2>\n<ul>\n<li>রেকর্ডিং সাধারণত গ্যালারি/Photos অ্যাপে ভিডিও হিসেবে সেভ হয়; অনেক ফোনে আলাদা <strong>Screen recordings</strong> অ্যালবাম বা ফোল্ডার থাকে।</li>\n<li>শুরু-শেষের অপ্রয়োজনীয় অংশ গ্যালারির এডিট অপশনে ট্রিম করে কেটে ফেলুন।</li>\n<li>লেখা, কভার বা কাটছাঁটসহ সাজাতে চাইলে দেখুন <a href=\"/blogs/capcut-mobile-video-edit-tutorial/\">CapCut দিয়ে মোবাইলে ভিডিও এডিটের গাইড</a>।</li>\n<li>ইউটিউবে তুলতে চাইলে ধাপগুলো পাবেন <a href=\"/blogs/youtube-channel-khola-video-upload-niyom/\">ইউটিউব চ্যানেল খোলা ও ভিডিও আপলোডের গাইডে</a>।</li>\n</ul>\n<h2>স্টোরেজ ও গোপনীয়তা: সতর্কতা</h2>\n<ul>\n<li><strong>জায়গা খায়:</strong> লম্বা ও উচ্চ-মানের রেকর্ডিং দ্রুত স্টোরেজ ভরে ফেলে। দরকারি অংশ রেখে বাকিটা মুছুন; জায়গা ফুরালে দেখুন <a href=\"/blogs/google-photos-storage-full-koroniyo/\">Google Photos স্টোরেজ ফুল হলে করণীয়</a>।</li>\n<li><strong>নোটিফিকেশন ফাঁস:</strong> রেকর্ডিং চলাকালে আসা মেসেজ, OTP বা ব্যক্তিগত নোটিফিকেশন ভিডিওতে উঠে যেতে পারে। শেয়ারের আগে পুরো ভিডিও দেখে নিন; সম্ভব হলে রেকর্ডের আগে Do Not Disturb চালু করুন।</li>\n<li><strong>অন্যের সম্মতি:</strong> কারও সঙ্গে কল বা চ্যাট রেকর্ড করে প্রকাশের আগে তাঁর সম্মতি নিন; ব্যক্তিগত তথ্য (নম্বর, ঠিকানা, অ্যাকাউন্টের তথ্য) থাকলে তা ঢেকে বা কেটে তারপর শেয়ার করুন।</li>\n<li><strong>পাসওয়ার্ড-পিন:</strong> রেকর্ডিংয়ের সময় পাসওয়ার্ড বা পিন টাইপ করবেন না; করলে সেই অংশ কেটে ফেলুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. স্ক্রিন রেকর্ডের বোতাম খুঁজে পাচ্ছি না, কী করব?</summary><p>ওপর থেকে দুইবার সোয়াইপ করে Quick Settings খুলুন, টাইলগুলো পাশে সোয়াইপ করে খুঁজুন। না পেলে Edit (পেনসিল) অপশন থেকে Screen record টাইলটি টেনে যোগ করুন। পুরোনো মডেল বা সংস্করণে বিল্ট-ইন রেকর্ডার নাও থাকতে পারে — নির্মাতার সাপোর্ট পেজে মডেল অনুযায়ী দেখে নিন।</p></details>\n<details><summary>২. রেকর্ডিংয়ে শব্দ আসছে না কেন?</summary><p>শুরুর অপশনে Device audio বা Microphone চালু ছিল কি না দেখুন, মাইক্রোফোনের অনুমতি যাচাই করুন। কিছু অ্যাপ সুরক্ষার কারণে শব্দ বা ছবি রেকর্ড হতে দেয় না — সেক্ষেত্রে কালো পর্দা বা শব্দহীন ভিডিও আসতে পারে।</p></details>\n<details><summary>৩. নিজের কণ্ঠসহ টিউটোরিয়াল রেকর্ড করব কীভাবে?</summary><p>রেকর্ড শুরুর আগে অডিও অপশনে Microphone (প্রয়োজনে Device audio-সহ দুটোই) বেছে নিন এবং Show touches চালু রাখুন, যাতে দর্শক ট্যাপের জায়গা বুঝতে পারেন। শান্ত জায়গায় রেকর্ড করলে কণ্ঠ পরিষ্কার আসবে।</p></details>\n<details><summary>৪. রেকর্ড করা ভিডিও কোথায় সেভ হয়?</summary><p>সাধারণত গ্যালারি বা Photos অ্যাপে; অনেক ফোনে Screen recordings নামে আলাদা অ্যালবাম থাকে। সেখানে না পেলে ফাইল ম্যানেজারে Movies বা DCIM ফোল্ডারের ভেতরে খুঁজুন।</p></details>\n<details><summary>৫. রেকর্ডিং শেয়ারের আগে কী যাচাই করব?</summary><p>পুরো ভিডিও একবার দেখুন: নোটিফিকেশন, OTP, মোবাইল নম্বর বা ব্যক্তিগত তথ্য উঠে গেলে সেই অংশ কেটে বা ঢেকে দিন। অন্য কারও কল-চ্যাট থাকলে তাঁর সম্মতি ছাড়া প্রকাশ করবেন না।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul>\n<li><a href=\"/blogs/capcut-mobile-video-edit-tutorial/\">CapCut দিয়ে মোবাইলে ভিডিও এডিট</a></li>\n<li><a href=\"/blogs/youtube-channel-khola-video-upload-niyom/\">ইউটিউব চ্যানেল খোলা ও ভিডিও আপলোড</a></li>\n<li><a href=\"/blogs/google-photos-storage-full-koroniyo/\">Google Photos স্টোরেজ ফুল হলে করণীয়</a></li>\n<li><a href=\"/blogs/category/tips/\">টেক টিপস ক্যাটাগরির সব গাইড</a></li>\n</ul>\n<p><em>ধাপগুলো Google-এর অফিসিয়াল Pixel Phone Help (support.google.com/pixelphone) থেকে যাচাই করা; ফোনের ব্র্যান্ড, মডেল ও অ্যান্ড্রয়েড সংস্করণ অনুযায়ী বোতামের নাম ও অপশন ভিন্ন হতে পারে। তথ্য যাচাই: ১৯ ডিসেম্বর ২০২৬।</em></p>", "cover_image": "blogs/uploads/77-screen-recording-cover.webp", "cover_alt": "মোবাইল স্ক্রিন রেকর্ডিং গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "মোবাইলে স্ক্রিন রেকর্ডিং করার নিয়ম | Repdoc", "meta_desc": "অ্যান্ড্রয়েডে শব্দসহ স্ক্রিন রেকর্ড করার ধাপ, রেকর্ডিং কোথায় পাবেন, এডিট-শেয়ার এবং স্টোরেজ ও গোপনীয়তার সতর্কতা জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "স্ক্রিন রেকর্ডিং, মোবাইল স্ক্রিন রেকর্ড, screen recording, অ্যান্ড্রয়েড টিপস", "related": ["capcut-mobile-video-edit-tutorial", "youtube-channel-khola-video-upload-niyom", "google-photos-storage-full-koroniyo"]}]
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
