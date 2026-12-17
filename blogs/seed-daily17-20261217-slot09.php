<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 09:00 voice bangla typing tutorial 2026-12-17. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1217-slot09') { http_response_code(404); exit('Not found'); }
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
[{"slug": "mobile-voice-diye-bangla-typing-niyom", "title": "মোবাইলে ভয়েস দিয়ে বাংলা টাইপিং করার নিয়ম (Gboard)", "excerpt": "মুখে বললেই বাংলা লেখা: Gboard সেটআপ, বাংলা ভাষা যোগ, মাইকে বলে লেখার ধাপ, যতিচিহ্নের কৌশল ও মাইক কাজ না করলে সমাধান — ধাপে ধাপে টিউটোরিয়াল।", "content_html": "<p>লম্বা বাংলা লেখা মোবাইলে টাইপ করা অনেকের কাছেই ঝামেলার — বিশেষ করে যুক্তাক্ষর আর যতিচিহ্ন খুঁজতে গিয়ে গতি কমে যায়। এর সহজ সমাধান হলো ভয়েস টাইপিং: মুখে বললেই লেখা হয়ে যাবে। Google-এর কিবোর্ড Gboard দিয়ে অ্যান্ড্রয়েড ফোনে বাংলায় ভয়েস টাইপিং করা যায়, আলাদা কোনো অ্যাপ কেনার দরকার নেই। এই লেখায় Gboard সেটআপ, বাংলা ভাষা যোগ করা, ভয়েসে লেখার ধাপ, যতিচিহ্ন বলার কৌশল এবং মাইক কাজ না করলে সমাধান — সব ধাপে ধাপে দেওয়া হলো।</p>\n<h2>এক নজরে</h2>\n<table><tr><th>বিষয়</th><th>তথ্য</th></tr><tr><td>কোন কিবোর্ড লাগবে</td><td>Gboard (Google-এর অফিসিয়াল কিবোর্ড, Play Store থেকে ফ্রি)</td></tr><tr><td>কীভাবে লিখবেন</td><td>কিবোর্ডের ওপরের মাইক আইকনে চাপ দিয়ে বাংলায় বললেই লেখা হবে</td></tr><tr><td>বাংলা ভাষা</td><td>Gboard সেটিংস থেকে বাংলা কিবোর্ড যোগ করে নিতে হবে</td></tr><tr><td>ইন্টারনেট</td><td>সাধারণত ইন্টারনেট সংযোগ লাগে; কিছু ফোনে অফলাইন সুবিধা থাকতে পারে</td></tr><tr><td>খরচ</td><td>ফ্রি — Gboard-এর ভয়েস টাইপিংয়ে আলাদা চার্জ নেই</td></tr></table>\n<h2>ধাপ ১: Gboard ইনস্টল ও চালু করা</h2>\n<p>অনেক অ্যান্ড্রয়েড ফোনে Gboard আগে থেকেই থাকে। না থাকলে Play Store থেকে <strong>Gboard</strong> ইনস্টল করুন। তারপর যেকোনো লেখার জায়গায় (যেমন মেসেজ বা নোট অ্যাপে) চাপ দিয়ে কিবোর্ড খুলুন। অন্য কিবোর্ড আসলে কিবোর্ডের নিচে থাকা গ্লোব (পৃথিবী) আইকন চেপে ধরে Gboard বেছে নিন, অথবা ফোনের Settings থেকে ডিফল্ট কিবোর্ড হিসেবে Gboard সেট করুন। মেনুর নাম ফোন ও অ্যান্ড্রয়েড সংস্করণ অনুযায়ী কিছুটা আলাদা হতে পারে।</p>\n<h2>ধাপ ২: বাংলা ভাষা যোগ করা</h2>\n<ol><li>কিবোর্ড খুলে ওপরের সারিতে থাকা সেটিংস (গিয়ার) আইকনে চাপ দিন।</li><li><strong>Languages</strong> অপশনে যান।</li><li><strong>Add keyboard</strong> চেপে তালিকা থেকে <strong>বাংলা</strong> বেছে নিন এবং Done চাপুন।</li><li>এবার কিবোর্ডে গ্লোব আইকন চেপে বাংলা ভাষায় সুইচ করুন — স্পেস বারে ভাষার নাম দেখা যাবে।</li></ol>\n<p>ভয়েস টাইপিং কোন ভাষায় হবে, তা নির্ভর করে কিবোর্ডে তখন কোন ভাষা সক্রিয় আছে তার ওপর। তাই বলার আগে বাংলা সক্রিয় আছে কিনা নিশ্চিত হয়ে নিন।</p>\n<h2>ধাপ ৩: ভয়েস দিয়ে বাংলা লেখা</h2>\n<ol><li>যেখানে লিখতে চান সেই লেখার জায়গায় চাপ দিন, কিবোর্ড আসবে।</li><li>কিবোর্ডের ওপরে থাকা <strong>মাইক আইকনে</strong> চাপ দিন।</li><li>প্রথমবার মাইক্রোফোন ব্যবহারের অনুমতি চাইলে অনুমতি দিন।</li><li>\"Speak now\" বা শোনার ইঙ্গিত এলে স্বাভাবিক গতিতে, স্পষ্ট করে বাংলায় বলুন — বলার সঙ্গে সঙ্গে লেখা আসতে থাকবে।</li><li>শেষ হলে আবার মাইক আইকনে চাপ দিয়ে বন্ধ করুন, তারপর লেখাটা একবার পড়ে ভুল থাকলে ঠিক করে নিন।</li></ol>\n<p>Google-এর অফিসিয়াল হেল্প অনুযায়ী, যেখানে কিবোর্ড দিয়ে লেখা যায় প্রায় সব জায়গাতেই এভাবে বলে লেখা যায়। তবে সব ভাষায় ভয়েস টাইপিং কাজ নাও করতে পারে এবং কিছু ধাপ অ্যান্ড্রয়েড ৭.০ বা তার পরের সংস্করণে প্রযোজ্য।</p>\n<h2>যতিচিহ্ন বলার কৌশল</h2>\n<p>Google-এর হেল্পে বলা আছে, কিছু বাক্যাংশ বলে যতিচিহ্ন যোগ করা যায় — যেমন ইংরেজিতে \"full stop\", \"comma\", \"question mark\", \"new line\", \"new paragraph\"। তবে যতিচিহ্নের এই সুবিধা সব ভাষায় নাও থাকতে পারে, বাংলায় কাজ করা ফোন ও সংস্করণভেদে ভিন্ন হতে পারে। বাস্তবসম্মত উপায় হলো:</p>\n<ul><li>একটানা লম্বা বাক্য না বলে ছোট ছোট বাক্যে, থেমে থেমে বলুন — এতে ভুল কম হয়।</li><li>দাঁড়ি (।), কমা বা প্রশ্নবোধক চিহ্ন দরকার হলে পরে কিবোর্ডে এক চাপে বসিয়ে নিন।</li><li>নতুন লাইন বা অনুচ্ছেদের জন্য এন্টার চাপুন।</li><li>নাম, নম্বর ও ইংরেজি শব্দ ভয়েসে ভুল হওয়ার সম্ভাবনা বেশি — এগুলো টাইপ করে বসানোই ভালো।</li></ul>\n<h2>ভালো ফল পাওয়ার টিপস</h2>\n<ul><li><strong>শান্ত জায়গায় বলুন:</strong> আশপাশের শব্দ বেশি হলে লেখায় ভুল বাড়ে।</li><li><strong>ফোন মুখের কাছে রাখুন,</strong> তবে একদম গায়ে লাগিয়ে নয়; স্বাভাবিক স্বরে বলুন, চিৎকার করার দরকার নেই।</li><li><strong>আঞ্চলিক টান কমিয়ে</strong> প্রমিত উচ্চারণে বললে চেনার হার বাড়ে।</li><li><strong>বলার পর যাচাই করুন:</strong> বিশেষ করে দরখাস্ত, নোটিশ বা অফিসিয়াল লেখায় নাম-তারিখ-সংখ্যা মিলিয়ে নিন।</li><li>লম্বা লেখা একবারে না বলে অনুচ্ছেদ ধরে ধরে বলুন, মাঝে সংরক্ষণ করুন।</li></ul>\n<h2>মাইক আইকন না এলে বা কাজ না করলে</h2>\n<ol><li><strong>ভয়েস টাইপিং চালু আছে কিনা দেখুন:</strong> Gboard সেটিংসে <strong>Voice typing</strong> অপশনে গিয়ে ভয়েস টাইপিং চালু (on) আছে কিনা নিশ্চিত করুন।</li><li><strong>মাইক্রোফোনের অনুমতি:</strong> ফোনের Settings → Apps → Gboard → Permissions → Microphone-এ অনুমতি দেওয়া আছে কিনা দেখুন।</li><li><strong>ইন্টারনেট সংযোগ:</strong> ডেটা বা Wi-Fi চালু আছে কিনা যাচাই করুন; সংযোগ দুর্বল হলে লেখা আসতে দেরি বা ভুল হতে পারে।</li><li><strong>Gboard আপডেট:</strong> Play Store থেকে Gboard সর্বশেষ সংস্করণে আপডেট করুন।</li><li><strong>ভাষা মিলিয়ে নিন:</strong> কিবোর্ডে বাংলা সক্রিয় না থাকলে বাংলা কথা ইংরেজি অক্ষরে আসতে পারে — গ্লোব আইকন দিয়ে ভাষা বদলে নিন।</li><li>তবু না হলে ফোন একবার রিস্টার্ট করে আবার চেষ্টা করুন।</li></ol>\n<h2>সতর্কতা</h2>\n<ul><li>ভয়েস টাইপিংয়ে বলা কথা লেখায় রূপান্তরের জন্য Google-এর সেবা ব্যবহৃত হয় — পিন, পাসওয়ার্ড, OTP বা জাতীয় পরিচয়পত্র নম্বরের মতো সংবেদনশীল তথ্য ভয়েসে বলবেন না, টাইপ করেও সাবধানে বসান।</li><li>অন্যের সামনে ব্যক্তিগত বা অফিসিয়াল তথ্য জোরে বলে লিখলে তা শোনা যাওয়ার ঝুঁকি থাকে — জায়গা বুঝে ব্যবহার করুন।</li><li>ভয়েসে লেখা হুবহু জমা দেবেন না; ভুল শব্দ বসে যেতে পারে বলে শেষবার পড়ে নেওয়া জরুরি।</li></ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. মোবাইলে ভয়েস দিয়ে বাংলা লেখা যাবে?</summary><p>হ্যাঁ। অ্যান্ড্রয়েড ফোনে Gboard কিবোর্ডে বাংলা ভাষা যোগ করে মাইক আইকনে চাপ দিয়ে বাংলায় বললেই লেখা হয়ে যাবে।</p></details><details><summary>২. Gboard কি ফ্রি?</summary><p>হ্যাঁ, Gboard Play Store থেকে ফ্রি ইনস্টল করা যায় এবং ভয়েস টাইপিংয়েও আলাদা চার্জ নেই।</p></details><details><summary>৩. ভয়েস টাইপিংয়ে ইন্টারনেট লাগে?</summary><p>সাধারণত ইন্টারনেট সংযোগ লাগে। কিছু ফোনে অফলাইন সুবিধা থাকতে পারে, তবে তা ফোন ও সংস্করণ অনুযায়ী ভিন্ন।</p></details><details><summary>৪. দাঁড়ি-কমা কি মুখে বলে দেওয়া যাবে?</summary><p>Google-এর হেল্প অনুযায়ী কিছু ভাষায় যতিচিহ্নের বাক্যাংশ বলা যায়, তবে সব ভাষায় এই সুবিধা নাও থাকতে পারে। বাংলায় দাঁড়ি-কমা পরে কিবোর্ডে বসিয়ে নেওয়াই নির্ভরযোগ্য উপায়।</p></details><details><summary>৫. মাইক আইকন দেখা যাচ্ছে না, কী করব?</summary><p>Gboard সেটিংসে Voice typing চালু আছে কিনা এবং ফোনের Settings থেকে Gboard-কে মাইক্রোফোনের অনুমতি দেওয়া আছে কিনা যাচাই করুন। Gboard আপডেট করলেও অনেক সময় সমস্যা মেটে।</p></details></div>\n<h2>তথ্যসূত্র</h2>\n<ul><li>Gboard অফিসিয়াল হেল্প — Type with your voice: <a href=\"https://support.google.com/gboard/answer/2781851\" rel=\"noopener\">https://support.google.com/gboard/answer/2781851</a> (যাচাই: ১৭ ডিসেম্বর ২০২৬)</li></ul>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/chatgpt-diye-bangla-lekha-dorkhast-tutorial/\">ChatGPT দিয়ে বাংলায় লেখা, দরখাস্ত ও চিঠি তৈরি</a></li><li><a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a></li><li><a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য। ফোন, অ্যান্ড্রয়েড ও Gboard-এর সংস্করণ অনুযায়ী মেনু ও সুবিধা বদলাতে পারে — সর্বশেষ তথ্য Google-এর অফিসিয়াল হেল্পে দেখুন।</em></p>", "cover_image": "blogs/uploads/34-voice-bangla-typing-cover.webp", "cover_alt": "ভয়েসে বাংলা টাইপিং গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "মোবাইলে ভয়েস দিয়ে বাংলা টাইপিং করার নিয়ম | Repdoc", "meta_desc": "Gboard দিয়ে মোবাইলে ভয়েসে বাংলা টাইপিং: সেটআপ, বাংলা ভাষা যোগ, যতিচিহ্ন বলার কৌশল ও মাইক সমস্যার সমাধান জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "ভয়েস টাইপিং, বাংলা টাইপিং, Gboard, টেক টিউটোরিয়াল", "related": ["chatgpt-diye-bangla-lekha-dorkhast-tutorial", "mobile-scan-pdf-banano-niyom", "whatsapp-notun-feature-bebohar-niyom"]}]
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
