<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 15:00 mobile video size komano 2026-12-24. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1224-slot15') { http_response_code(404); exit('Not found'); }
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
[{"slug": "mobile-video-size-komano-niyom", "title": "মোবাইলে ভিডিওর সাইজ (MB) কমানোর নিয়ম", "excerpt": "ট্রিম, রেজোলিউশন কমানো ও এডিটরে এক্সপোর্ট — মান ঠিক রেখে মোবাইলে ভিডিওর MB সাইজ কমানোর তিন উপায়, WhatsApp/আবেদনের জন্য সঠিক ভারসাম্য ও অচেনা সাইটের ঝুঁকি।", "content_html": "<p>WhatsApp-এ ভিডিও পাঠাতে গেলে বা অনলাইন আবেদনে ভিডিও আপলোড করতে গেলে বড় ফাইল আটকে যায় — তখন দরকার হয় <strong>মোবাইলে ভিডিওর সাইজ (MB) কমানো</strong>। মান একদম নষ্ট না করে সাইজ কমানোর তিনটি সহজ উপায় আছে: <strong>অপ্রয়োজনীয় অংশ কেটে ফেলা (ট্রিম), রেজোলিউশন কমানো, আর এডিটর অ্যাপে কম বিটরেটে এক্সপোর্ট করা</strong>। মূল ভিডিওটি মুছবেন না — সবসময় কপি বানিয়ে কাজ করুন, যাতে মান পছন্দ না হলে আবার চেষ্টা করা যায়।</p>\n<h2>আগে বুঝুন: ভিডিওর সাইজ কেন বড় হয়</h2>\n<ul>\n<li><strong>দৈর্ঘ্য:</strong> ভিডিও যত লম্বা, সাইজ তত বড়। শুরু-শেষের অপ্রয়োজনীয় অংশ কাটলেই সাইজ সরাসরি কমে।</li>\n<li><strong>রেজোলিউশন:</strong> 4K বা 1080p (Full HD) ভিডিওর সাইজ 720p-এর চেয়ে অনেক বেশি। ফোনে দেখা বা WhatsApp-এ পাঠানোর জন্য বেশিরভাগ ক্ষেত্রে <strong>720p-ই যথেষ্ট</strong>।</li>\n<li><strong>বিটরেট:</strong> প্রতি সেকেন্ডে কত তথ্য রাখা হচ্ছে — বিটরেট কমালে সাইজ কমে, তবে বেশি কমালে ছবি ঘোলা/ব্লকি হয়ে যায়।</li>\n<li>কাজ শুরুর আগে গ্যালারিতে ভিডিওটির বর্তমান সাইজ দেখে নিন (ভিডিও খুলে ⋮ মেনু → Details/তথ্য — ব্র্যান্ডভেদে নাম বদলাতে পারে), তাহলে কতটা কমাতে হবে বুঝতে পারবেন।</li>\n</ul>\n<h2>উপায় ১: Google Photos দিয়ে ট্রিম করে সাইজ কমানো</h2>\n<ul>\n<li><strong>ধাপ ১:</strong> Google Photos অ্যাপে ভিডিওটি খুলুন।</li>\n<li><strong>ধাপ ২:</strong> <strong>Edit</strong> বোতামে চাপ দিন। Google-এর অফিসিয়াল হেল্প অনুযায়ী এখান থেকে ভিডিও ট্রিম, মিউট বা ফ্রেম এক্সপোর্ট করা যায়।</li>\n<li><strong>ধাপ ৩:</strong> টাইমলাইনের দুই পাশের <strong>ট্রিম হ্যান্ডেল টেনে</strong> শুধু দরকারি অংশটুকু রাখুন — শুরু ও শেষের ফাঁকা/অপ্রয়োজনীয় অংশ বাদ দিন।</li>\n<li><strong>ধাপ ৪:</strong> <strong>Save copy</strong> চাপুন — এতে মূল ভিডিও অক্ষত রেখে ছোট কপি তৈরি হবে।</li>\n<li>মনে রাখুন: ট্রিমে শুধু দৈর্ঘ্য কমে, রেজোলিউশন একই থাকে। ভিডিও লম্বা হলে এটাই সবচেয়ে নিরাপদ প্রথম ধাপ।</li>\n</ul>\n<h2>উপায় ২: ফোনের গ্যালারি এডিটরে রেজোলিউশন কমানো</h2>\n<ul>\n<li>অনেক ফোনের নিজস্ব গ্যালারি এডিটরে ভিডিও সেভ করার সময় রেজোলিউশন বেছে নেওয়ার অপশন থাকে (যেমন 1080p থেকে 720p বা 480p)। ভিডিও খুলে <strong>Edit → ⋮ মেনু → Resize/আকার</strong> জাতীয় অপশন খুঁজুন — <strong>ব্র্যান্ড ও মডেলভেদে এই অপশনের নাম ও জায়গা বদলায়, সব ফোনে নাও থাকতে পারে</strong>।</li>\n<li>WhatsApp বা মেসেঞ্জারে পাঠানোর জন্য <strong>720p</strong> সাধারণত ভালো ভারসাম্য — সাইজ অনেক কমে, ফোনের পর্দায় মানও ঠিক থাকে।</li>\n<li>শুধু প্রমাণ হিসেবে পাঠালে (যেমন কাজের ভিডিও) 480p-তেও চলতে পারে, তবে লেখা বা ছোট বিবরণ পড়া কঠিন হয়ে যায়।</li>\n<li>সেভ করার সময় <strong>“Save as copy / কপি হিসেবে সেভ”</strong> বেছে নিন, মূল ফাইলের ওপর লিখে ফেলবেন না।</li>\n</ul>\n<h2>উপায় ৩: এডিটর অ্যাপে কম রেজোলিউশনে এক্সপোর্ট</h2>\n<ul>\n<li>গ্যালারিতে রেজোলিউশনের অপশন না থাকলে CapCut-এর মতো এডিটর অ্যাপে ভিডিও নিয়ে এক্সপোর্টের সময় রেজোলিউশন (720p) ও ফ্রেম রেট কমিয়ে সেভ করা যায়। বিস্তারিত ধাপ: <a href=\"/blogs/capcut-mobile-video-edit-tutorial/\">মোবাইলে CapCut দিয়ে ভিডিও এডিট টিউটোরিয়াল</a>।</li>\n<li>এক্সপোর্টের পর নতুন ফাইলের সাইজ ও মান দুটোই যাচাই করুন — মান বেশি খারাপ হলে এক ধাপ বেশি রেজোলিউশনে আবার এক্সপোর্ট করুন।</li>\n<li>ছবির সাইজ (KB) কমানোর দরকার হলে দেখুন: <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ KB-তে কমানোর নিয়ম</a>।</li>\n</ul>\n<h2>মান ও সাইজের ভারসাম্য: কোনটা বেছে নেবেন</h2>\n<ul>\n<li><strong>WhatsApp/মেসেঞ্জারে পাঠানো:</strong> ট্রিম + 720p — বেশিরভাগ ক্ষেত্রে যথেষ্ট।</li>\n<li><strong>আবেদন/ফর্মে আপলোড:</strong> আগে ফর্মে দেওয়া সর্বোচ্চ সাইজের সীমা দেখুন, তারপর সেই অনুযায়ী রেজোলিউশন নামান; লেখা পড়া যায় এমন মান রাখুন।</li>\n<li><strong>নিজের সংরক্ষণের জন্য:</strong> মূল ভিডিও যেমন আছে তেমনই রাখুন; জায়গা বাঁচাতে চাইলে ব্যাকআপের ব্যবস্থা দেখুন: <a href=\"/blogs/whatsapp-chat-backup-google-drive-niyom/\">WhatsApp চ্যাট ব্যাকআপ Google Drive-এ রাখার নিয়ম</a>।</li>\n<li>একবার সাইজ কমিয়ে সেভ করা ভিডিওর মান পরে আর ফেরত আনা যায় না — তাই মূল কপি সবসময় আলাদা রাখুন।</li>\n</ul>\n<h2>অচেনা অ্যাপ/সাইটে ব্যক্তিগত ভিডিও আপলোডের ঝুঁকি</h2>\n<ul>\n<li>“ভিডিও কমপ্রেস” লিখে সার্চ করলে অনেক অচেনা ওয়েবসাইট আসে। পারিবারিক বা ব্যক্তিগত ভিডিও সেসব সাইটে আপলোড করলে কপি কোথায় থাকল, কে দেখতে পেল — জানার উপায় থাকে না। ফোনের নিজস্ব এডিটর বা পরিচিত অ্যাপেই কাজ সারুন।</li>\n<li>অচেনা অ্যাপ ইনস্টল করলে অপ্রয়োজনীয় অনুমতি (কন্টাক্ট, SMS ইত্যাদি) চাইলে দেবেন না — ভিডিও এডিটের জন্য এসব লাগে না।</li>\n<li>কোনো অ্যাপ বা সাইট সাইজ কমানোর নামে <strong>PIN, OTP বা পাসওয়ার্ড</strong> চাইলে কখনো দেবেন না।</li>\n<li>অন্যের ভিডিও ছোট করে দিলে কাজ শেষে নিজের ফোন থেকে তার কপি মুছে ফেলা ভালো অভ্যাস।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. মান না কমিয়ে কি ভিডিওর সাইজ কমানো যায়?</summary><p>পুরোপুরি নয় — সাইজ কমাতে গেলে দৈর্ঘ্য, রেজোলিউশন বা বিটরেটের কোনো না কোনোটা কমাতেই হয়। তবে অপ্রয়োজনীয় অংশ ট্রিম করলে মান একই থাকে, আর 1080p থেকে 720p নামালে ফোনের পর্দায় পার্থক্য প্রায় বোঝাই যায় না, অথচ সাইজ অনেক কমে।</p></details>\n<details><summary>২. Google Photos দিয়ে ট্রিম করলে মূল ভিডিও কি মুছে যায়?</summary><p>না। Google-এর অফিসিয়াল হেল্প অনুযায়ী Edit থেকে ট্রিম হ্যান্ডেল টেনে অংশ বেছে Save copy চাপলে মূল ভিডিও অক্ষত রেখে নতুন ছোট কপি তৈরি হয়।</p></details>\n<details><summary>৩. WhatsApp-এ পাঠানোর জন্য কোন রেজোলিউশন ভালো?</summary><p>বেশিরভাগ ক্ষেত্রে 720p ভালো ভারসাম্য — সাইজ কম থাকে, ফোনে দেখতেও পরিষ্কার লাগে। তার আগে শুরু-শেষের অপ্রয়োজনীয় অংশ ট্রিম করে নিলে সাইজ আরও কমে।</p></details>\n<details><summary>৪. ফোনের গ্যালারিতে রেজোলিউশন কমানোর অপশন না থাকলে কী করব?</summary><p>ব্র্যান্ডভেদে গ্যালারি এডিটরের অপশন বদলায়, সব ফোনে রেজোলিউশন বেছে নেওয়ার সুবিধা থাকে না। তখন CapCut-এর মতো এডিটর অ্যাপে ভিডিও নিয়ে এক্সপোর্টের সময় 720p বেছে সেভ করুন।</p></details>\n<details><summary>৫. অনলাইন “ভিডিও কমপ্রেসর” সাইট ব্যবহার করা কি নিরাপদ?</summary><p>ব্যক্তিগত ভিডিওর ক্ষেত্রে ঝুঁকিপূর্ণ — আপলোড করা ফাইলের কপি কোথায় থাকে তা জানা যায় না। ফোনের নিজস্ব এডিটর বা পরিচিত অ্যাপ ব্যবহার করুন, আর কোনো সাইট PIN/OTP/পাসওয়ার্ড চাইলে কখনো দেবেন না।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/capcut-mobile-video-edit-tutorial/\">মোবাইলে CapCut দিয়ে ভিডিও এডিট টিউটোরিয়াল</a></li><li><a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ KB-তে কমানোর নিয়ম</a></li><li><a href=\"/blogs/whatsapp-chat-backup-google-drive-niyom/\">WhatsApp চ্যাট ব্যাকআপ Google Drive-এ রাখার নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Google Photos Help — “Edit your videos with Google Photos” (support.google.com/photos/answer/10729480): ভিডিও খুলে Edit থেকে ট্রিম হ্যান্ডেল টেনে অংশ বেছে Save copy করার ধাপ; ২৪ ডিসেম্বর ২০২৬ যাচাই করা। গ্যালারি এডিটর ও এডিটর অ্যাপের মেনুর নাম/অপশন ব্র্যান্ড, মডেল ও সংস্করণভেদে বদলাতে পারে।</em></p>\n", "cover_image": "blogs/uploads/159-video-size-cover.webp", "cover_alt": "ভিডিও সাইজ কমানো গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "মোবাইলে ভিডিওর সাইজ কমানোর নিয়ম | Repdoc", "meta_desc": "মান নষ্ট না করে মোবাইলে ভিডিওর MB সাইজ কমান — Google Photos ট্রিম, 720p রেজোলিউশন ও এডিটর এক্সপোর্টের ধাপসহ।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "ভিডিও সাইজ কমানো, video compress, ভিডিও ট্রিম, Google Photos, CapCut, WhatsApp ভিডিও", "related": ["capcut-mobile-video-edit-tutorial", "chobir-size-komano-kb-niyom", "whatsapp-chat-backup-google-drive-niyom"]}]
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
