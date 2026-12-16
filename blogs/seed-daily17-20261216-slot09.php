<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 09:00 chatgpt bangla tutorial 2026-12-16. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1216-slot09') { http_response_code(404); exit('Not found'); }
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
[{"slug": "chatgpt-diye-bangla-lekha-dorkhast-tutorial", "title": "ChatGPT দিয়ে বাংলায় লেখা, দরখাস্ত ও চিঠি তৈরি — মোবাইলে ধাপে ধাপে", "excerpt": "মোবাইলে ChatGPT দিয়ে বাংলায় দরখাস্ত, চিঠি ও নোটিশের খসড়া তৈরির নিয়ম: অ্যাকাউন্ট খোলা, ভালো প্রম্পট, উদাহরণ, ভুল যাচাই ও সতর্কতা — ধাপে ধাপে টিউটোরিয়াল।", "content_html": "<p>কম্পিউটার দোকান বা ইউনিয়ন পরিষদ অফিসে প্রতিদিন দরখাস্ত, চিঠি, নোটিশ কিংবা সিভির লেখা সাজাতে হয়। আগে এগুলোর খসড়া করতে অনেক সময় লাগত। এখন <strong>ChatGPT</strong> দিয়ে মোবাইল থেকেই বাংলায় দরখাস্ত ও চিঠির প্রথম খসড়া কয়েক মিনিটে তৈরি করা যায় — তবে ঠিকভাবে নির্দেশ (প্রম্পট) দিতে জানতে হবে এবং শেষ লেখাটা নিজে যাচাই করে নিতে হবে। এই টিউটোরিয়ালে অ্যাকাউন্ট খোলা থেকে শুরু করে ভালো প্রম্পট লেখা, দরখাস্ত-চিঠির উদাহরণ, ভুল যাচাই আর সতর্কতা ধাপে ধাপে দেখানো হলো।</p>\n<h2>এক নজরে: ChatGPT দিয়ে যা যা করা যায়</h2>\n<table>\n<thead><tr><th>কাজ</th><th>কীভাবে সাহায্য করে</th></tr></thead>\n<tbody>\n<tr><td>দরখাস্ত/আবেদনপত্র</td><td>বিষয়, কারণ ও তথ্য দিলে আনুষ্ঠানিক বাংলায় খসড়া সাজিয়ে দেয়</td></tr>\n<tr><td>চিঠি ও নোটিশ</td><td>অফিসিয়াল চিঠি, সভার নোটিশ, বিজ্ঞপ্তির ভাষা ঠিক করে দেয়</td></tr>\n<tr><td>লেখা সংশোধন</td><td>বানান, বাক্য গঠন ও ভাষা সহজ/আনুষ্ঠানিক করে দেয়</td></tr>\n<tr><td>সারসংক্ষেপ</td><td>লম্বা লেখা ছোট করে মূল কথা বের করে দেয়</td></tr>\n<tr><td>অনুবাদ</td><td>বাংলা থেকে ইংরেজি বা ইংরেজি থেকে বাংলা অনুবাদ করে</td></tr>\n</tbody>\n</table>\n<h2>ধাপ ১: অ্যাকাউন্ট খোলা ও অ্যাপ নামানো</h2>\n<ol><li>মোবাইলের ব্রাউজারে <strong>chatgpt.com</strong> খুলুন, অথবা Google Play Store / App Store থেকে OpenAI-এর অফিসিয়াল <strong>ChatGPT</strong> অ্যাপ নামান। ডেভেলপারের নাম <strong>OpenAI</strong> কি না যাচাই করুন — একই নামে ভুয়া অ্যাপ থাকতে পারে।</li></ol>\n<ol><li>ইমেইল দিয়ে, অথবা Google/Microsoft/Apple অ্যাকাউন্ট দিয়ে সাইন আপ করুন। অ্যাকাউন্ট থাকলে আপনার আগের চ্যাটগুলো সংরক্ষিত থাকে, পরে আবার খুলে কাজ করা যায়।</li></ol>\n<ol><li>লগইন হয়ে গেলে নিচের লেখার বাক্সে বাংলায়ই লিখতে পারবেন। বাংলা কিবোর্ড না থাকলে ইংরেজি হরফে বাংলিশ লিখলেও ChatGPT সাধারণত বুঝে নেয়, তবে বাংলা হরফে লিখলে উত্তর বেশি নির্ভুল হয়।</li></ol>\n<h2>ধাপ ২: ভালো প্রম্পট লেখার নিয়ম</h2>\n<p>ChatGPT কত ভালো লেখা দেবে, তা নির্ভর করে আপনি কত পরিষ্কার নির্দেশ দিচ্ছেন তার ওপর। ভালো প্রম্পটে চারটি জিনিস থাকবে:</p>\n<ul>\n<li><strong>কী চাই:</strong> দরখাস্ত, চিঠি, নোটিশ — লেখার ধরন স্পষ্ট বলুন।</li>\n<li><strong>কার কাছে/কার জন্য:</strong> যেমন ইউনিয়ন পরিষদ চেয়ারম্যান বরাবর, প্রধান শিক্ষক বরাবর।</li>\n<li><strong>মূল তথ্য:</strong> নাম, ঠিকানা, তারিখ, কারণ — যা যা লেখায় থাকতে হবে।</li>\n<li><strong>ভাষা ও আকার:</strong> \"আনুষ্ঠানিক বাংলায়, এক পৃষ্ঠার মধ্যে লিখে দাও\" — এভাবে বলে দিন।</li>\n</ul>\n<p>একবারে মনমতো না হলে আবার নির্দেশ দিন: \"আরও ছোট করো\", \"ভাষা আরও সহজ করো\", \"তারিখটা বদলে দাও\" — একই চ্যাটে এভাবে ঠিক করে নেওয়া যায়।</p>\n<h2>ধাপ ৩: দরখাস্ত ও চিঠির উদাহরণ প্রম্পট</h2>\n<p>নিচের প্রম্পটগুলো কপি করে নিজের তথ্য বসিয়ে ব্যবহার করতে পারবেন:</p>\n<ul>\n<li><strong>ছুটির দরখাস্ত:</strong> \"আমি একজন ইউনিয়ন পরিষদের অফিস সহকারী। পারিবারিক কারণে আগামী ২০ থেকে ২২ ডিসেম্বর পর্যন্ত তিন দিনের ছুটি চেয়ে চেয়ারম্যান বরাবর আনুষ্ঠানিক বাংলায় একটি দরখাস্ত লিখে দাও। নাম ও পদের জায়গা খালি রেখো।\"</li>\n<li><strong>সনদের আবেদন:</strong> \"নাগরিক সনদ পাওয়ার জন্য ইউনিয়ন পরিষদ চেয়ারম্যান বরাবর একটি আবেদনপত্র লিখে দাও। আবেদনকারীর নাম, পিতার নাম, গ্রাম, ওয়ার্ড ও জাতীয় পরিচয়পত্র নম্বরের জায়গা খালি রেখো।\"</li>\n<li><strong>নোটিশ:</strong> \"আগামী শুক্রবার সকাল ১০টায় ইউনিয়ন পরিষদ কার্যালয়ে মাসিক সভা হবে — এই মর্মে একটি অফিস নোটিশ আনুষ্ঠানিক বাংলায় লিখে দাও।\"</li>\n<li><strong>লেখা ঠিক করা:</strong> \"নিচের লেখাটির বানান ও বাক্য ঠিক করে আনুষ্ঠানিক বাংলায় সাজিয়ে দাও: [আপনার লেখা বসান]\"</li>\n</ul>\n<p>চাকরির আবেদনের ক্ষেত্রে যোগদানপত্রের ধরন জানতে আমাদের গাইড দেখুন: <a href=\"/blogs/joining-letter-guide/\">যোগদানপত্র লেখার নিয়ম</a>। আর সিভি বানাতে দেখুন: <a href=\"/blogs/professional-cv-banano-guide/\">প্রফেশনাল সিভি বানানোর গাইড</a>। ছবি এডিটের কাজে AI ব্যবহার করতে চাইলে দেখুন: <a href=\"/blogs/gemini-diye-chobi-edit-tutorial/\">Gemini দিয়ে ছবি তৈরি ও এডিট টিউটোরিয়াল</a>।</p>\n<h2>ধাপ ৪: ভুল তথ্য যাচাই — সবচেয়ে জরুরি ধাপ</h2>\n<p>ChatGPT মাঝে মাঝে আত্মবিশ্বাসের সঙ্গে ভুল তথ্য লিখতে পারে — ভুল তারিখ, ভুল নামের বানান, এমনকি না-থাকা নিয়মও বানিয়ে বলতে পারে। তাই:</p>\n<ul>\n<li>নাম, তারিখ, টাকার অঙ্ক, আইনের ধারা — প্রতিটি তথ্য মূল কাগজের সঙ্গে মিলিয়ে নিন।</li>\n<li>সরকারি সেবার নিয়ম-ফি জানতে ChatGPT-এর উত্তরের ওপর ভরসা না করে সংশ্লিষ্ট <strong>.gov.bd</strong> অফিসিয়াল ওয়েবসাইটে যাচাই করুন।</li>\n<li>প্রিন্ট করার আগে পুরো লেখাটা একবার নিজে পড়ে নিন। দোকানের গ্রাহকের লেখা হলে গ্রাহককেও দেখিয়ে নিন।</li>\n</ul>\n<h2>ফ্রি সংস্করণ ও সীমা</h2>\n<p>ChatGPT-এর ফ্রি সংস্করণ দিয়েই দৈনন্দিন লেখার কাজ চালানো যায়; তবে ফ্রি সংস্করণে ব্যবহারের সীমা থাকে এবং সীমা শেষ হলে কিছুক্ষণ অপেক্ষা করতে হতে পারে। পেইড সংস্করণে সীমা বেশি ও বাড়তি সুবিধা থাকে। প্ল্যান ও সীমা সময়ে সময়ে বদলায় — সর্বশেষ তথ্য অফিসিয়াল ওয়েবসাইট chatgpt.com ও OpenAI-এর হেল্প সেন্টারে দেখে নিন। কারো কথায় টাকা দিয়ে \"প্রিমিয়াম অ্যাকাউন্ট\" কিনতে যাবেন না; কিনতে হলে অফিসিয়াল অ্যাপ/ওয়েবসাইট থেকেই কিনুন।</p>\n<h2>সতর্কতা: ব্যক্তিগত তথ্য দেবেন না</h2>\n<ul>\n<li>জাতীয় পরিচয়পত্র নম্বর, জন্ম নিবন্ধন নম্বর, ব্যাংক/মোবাইল ব্যাংকিং পিন, পাসওয়ার্ড বা OTP কখনোই ChatGPT-তে লিখবেন না। দরখাস্তে এসবের জায়গা খালি রেখে পরে নিজে হাতে/কম্পিউটারে বসান।</li>\n<li>গ্রাহকের ব্যক্তিগত কাগজপত্রের ছবি আপলোড করার আগে ভাবুন — দরকার না হলে আপলোড করবেন না।</li>\n<li>অন্যের লেখা হুবহু নিজের নামে চালাবেন না; খসড়া হিসেবে নিয়ে নিজের ভাষায় সাজান।</li>\n<li>ভুয়া ওয়েবসাইট থেকে সাবধান: আসল ঠিকানা শুধু <strong>chatgpt.com</strong>। লিংক পেয়ে লগইন করতে যাবেন না।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. ChatGPT কি বাংলায় লিখতে পারে?</summary><p>হ্যাঁ। বাংলায় নির্দেশ দিলে বাংলায়ই দরখাস্ত, চিঠি ও লেখা তৈরি করে দেয়। আনুষ্ঠানিক ভাষা চাইলে প্রম্পটে \"আনুষ্ঠানিক বাংলায়\" লিখে দিন।</p></details><details><summary>২. ChatGPT ব্যবহার করতে কি টাকা লাগে?</summary><p>ফ্রি সংস্করণ দিয়েই দৈনন্দিন লেখার কাজ করা যায়, তবে ব্যবহারের সীমা থাকে। পেইড সংস্করণে সীমা ও সুবিধা বেশি। সর্বশেষ প্ল্যানের তথ্য অফিসিয়াল ওয়েবসাইটে দেখুন।</p></details><details><summary>৩. মোবাইলে ChatGPT ব্যবহার করা যাবে?</summary><p>হ্যাঁ। ব্রাউজারে chatgpt.com খুলে, অথবা Play Store/App Store থেকে OpenAI-এর অফিসিয়াল অ্যাপ নামিয়ে মোবাইলেই ব্যবহার করা যায়।</p></details><details><summary>৪. ChatGPT-এর লেখা কি হুবহু জমা দেওয়া যাবে?</summary><p>না। নাম, তারিখ ও তথ্য যাচাই করে, নিজের প্রয়োজনমতো ঠিক করে তারপর জমা দিন। ভুল তথ্য থাকতে পারে বলে যাচাই ছাড়া জমা দেওয়া ঠিক নয়।</p></details><details><summary>৫. দরখাস্তে জাতীয় পরিচয়পত্র নম্বর কি ChatGPT-কে দেব?</summary><p>দেবেন না। নম্বরের জায়গা খালি রেখে খসড়া নিন, পরে নিজে বসান। পিন, পাসওয়ার্ড বা OTP-ও কখনো দেবেন না।</p></details></div>\n<h2>তথ্যসূত্র</h2>\n<ul><li>ChatGPT অফিসিয়াল ওয়েবসাইট: <a href=\"https://chatgpt.com\" rel=\"noopener\">https://chatgpt.com</a> (যাচাই: ১৬ ডিসেম্বর ২০২৬)</li><li>OpenAI হেল্প সেন্টার: <a href=\"https://help.openai.com\" rel=\"noopener\">https://help.openai.com</a> (যাচাই: ১৬ ডিসেম্বর ২০২৬)</li></ul>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/gemini-diye-chobi-edit-tutorial/\">Gemini দিয়ে ছবি তৈরি ও এডিট টিউটোরিয়াল</a></li><li><a href=\"/blogs/professional-cv-banano-guide/\">প্রফেশনাল সিভি বানানোর গাইড</a></li><li><a href=\"/blogs/joining-letter-guide/\">যোগদানপত্র লেখার নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য। ChatGPT-এর প্ল্যান ও সীমা বদলাতে পারে — সর্বশেষ তথ্য অফিসিয়াল ওয়েবসাইটে দেখুন।</em></p>", "cover_image": "blogs/uploads/17-chatgpt-bangla-lekha-cover.webp", "cover_alt": "ChatGPT দিয়ে বাংলা লেখা গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "ChatGPT দিয়ে বাংলায় দরখাস্ত ও চিঠি লেখার নিয়ম | Repdoc", "meta_desc": "মোবাইলে ChatGPT দিয়ে বাংলায় দরখাস্ত, চিঠি ও নোটিশ তৈরির ধাপ, উদাহরণ প্রম্পট, ভুল যাচাই ও সতর্কতা জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "ChatGPT, বাংলা লেখা, দরখাস্ত, টেক টিউটোরিয়াল", "related": ["gemini-diye-chobi-edit-tutorial", "professional-cv-banano-guide", "joining-letter-guide"]}]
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
    if ($existing > 0) echo "exists {$p['slug']} id=$existing\n";
    else { $id = blog_admin_save_post($p, 0); echo ($id > 0 ? "created {$p['slug']} id=$id\n" : "FAILED {$p['slug']}\n"); }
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
// Fix broken characters in slot08 post (id 55)
$fix = blog_post_by_slug('khotiane-nam-bhul-songshodhon-mis-case-guide', true);
if ($fix) {
    $c = (string) $fix['content_html'];
    $c2 = str_replace(['হওয়া ���চিত', '��মি কার', 'না���জারি'], ['হওয়া উচিত', 'জমি কার', 'নামজারি'], $c);
    if ($c2 !== $c) {
        $d = $fix; unset($d['cat_slug'], $d['cat_name']);
        $d['content_html'] = $c2;
        $d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $fix['id'])));
        $saved = blog_admin_save_post($d, (int) $fix['id']);
        echo ($saved > 0 ? "FIXED broken chars id55\n" : "FIX SAVE FAILED\n");
        if ($saved > 0) $urls[] = repdoc_canonical('blogs/khotiane-nam-bhul-songshodhon-mis-case-guide/');
    } else echo "id55 no broken pattern matched\n";
}
$urls[] = repdoc_canonical('blogs/category/tips/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
