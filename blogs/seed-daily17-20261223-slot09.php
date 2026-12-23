<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 09:00 mobile call recording 2026-12-23. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1223-slot09') { http_response_code(404); exit('Not found'); }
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
[{"slug": "mobile-call-recording-chalu-niyom", "title": "মোবাইলে কল রেকর্ডিং চালু করার নিয়ম ও সতর্কতা: অটো রেকর্ডিং, রেকর্ডিং খুঁজে পাওয়া", "excerpt": "Android ফোনে কল রেকর্ডিং চালুর ধাপ, অটো রেকর্ডিং সেটিং, রেকর্ডিং কোথায় থাকে ও কীভাবে শুনবেন, Record অপশন না থাকলে করণীয় এবং গোপনীয়তা-আইনি সতর্কতা — Google-এর অফিসিয়াল হেল্প অনুযায়ী।", "content_html": "<p>দোকানের অর্ডার, টাকা-পয়সার কথা বা প্রতারণার প্রমাণ রাখতে অনেকেই <strong>মোবাইলে কল রেকর্ডিং</strong> চালু করতে চান, কিন্তু অপশনটা কোথায় তা খুঁজে পান না। সত্যি হলো — সব ফোনে এই অপশন থাকে না; <strong>ফোনের মডেল, দেশ/অঞ্চল ও অপারেটরের ওপর</strong> নির্ভর করে কল রেকর্ডিং পাওয়া যাবে কি না। এই গাইডে Google Phone অ্যাপ ও ব্র্যান্ডের নিজস্ব ডায়ালারে কল রেকর্ডিং চালুর ধাপ, রেকর্ডিং খুঁজে পাওয়ার উপায়, অপশন না থাকলে করণীয় এবং গোপনীয়তা-আইনি সতর্কতা সাজানো হয়েছে।</p>\n<h2>আগে জানুন: আপনার ফোনে অপশনটি আছে কি না</h2>\n<ul>\n<li>Google-এর অফিসিয়াল হেল্প অনুযায়ী Phone অ্যাপে কল রেকর্ড করতে হলে: <strong>non-Pixel ফোনে Android 9 বা তার পরের সংস্করণ</strong>, Pixel ফোনে <strong>Pixel 6 বা পরের মডেল ও Android 14+</strong>, Phone অ্যাপের <strong>সর্বশেষ সংস্করণ</strong> এবং কল রেকর্ডিং সমর্থিত <strong>দেশ/অঞ্চল</strong> লাগবে। সব দেশে এই সুবিধা নেই এবং ফিচার অঞ্চলভেদে বদলায়।</li>\n<li>শুধু <strong>নির্দিষ্ট ডিভাইস ও অপারেটরই</strong> কল রেকর্ডিং সমর্থন করে — তাই একই ব্র্যান্ডের এক মডেলে অপশন থাকলেও আরেকটিতে নাও থাকতে পারে।</li>\n<li>অনেক ব্র্যান্ডের (যেমন Samsung, Xiaomi, Oppo/Vivo, Realme) নিজস্ব ডায়ালারে আলাদা করে কল রেকর্ডিং থাকে; মেনুর নাম ও জায়গা ব্র্যান্ড ও সফটওয়্যার সংস্করণভেদে বদলাতে পারে।</li>\n</ul>\n<h2>একটি কল রেকর্ড করার ধাপ (Google Phone অ্যাপ)</h2>\n<ol>\n<li>Phone অ্যাপ থেকে কল করুন বা কল রিসিভ করুন এবং <strong>অপর পক্ষ কল ধরার পর</strong> অপেক্ষা করুন — কল ধরা না হলে রেকর্ডিং শুরু করা যায় না।</li>\n<li>চলমান কলের স্ক্রিনে <strong>Record</strong> বোতামে চাপ দিন (Pixel ফোনে <strong>Call Assist → Call Recording</strong>)।</li>\n<li>রেকর্ডিং শুরু ও বন্ধ — দুই সময়ই <strong>দুই পক্ষকেই ঘোষণা শুনিয়ে জানানো হয়</strong> যে কল রেকর্ড হচ্ছে/বন্ধ হয়েছে। অর্থাৎ এই পদ্ধতিতে গোপনে রেকর্ড করা যায় না।</li>\n<li>বন্ধ করতে <strong>Stop recording</strong> চাপুন (Pixel-এ Call Assist → Stop)।</li>\n</ol>\n<p>মনে রাখুন: কল <strong>হোল্ডে থাকলে</strong> বা <strong>কনফারেন্স কল</strong> তৈরি করলে রেকর্ডিং করা যায় না।</p>\n<h2>অটো রেকর্ডিং চালু করা (যদি অপশন থাকে)</h2>\n<ol>\n<li>Phone অ্যাপ খুলুন → <strong>More options (তিন ডট) → Settings → Call recording</strong>।</li>\n<li><strong>Always record</strong> অংশে <strong>Numbers not in your contacts</strong> (অচেনা নম্বর) চালু করতে পারেন, অথবা <strong>Selected numbers</strong>-এ নির্দিষ্ট কন্টাক্ট বেছে দিতে পারেন।</li>\n<li>ব্র্যান্ডের নিজস্ব ডায়ালারে সাধারণত <strong>Phone → Settings → Record calls / Call recording → Auto record</strong> ধরনের মেনু থাকে — নাম মডেলভেদে আলাদা হতে পারে।</li>\n</ol>\n<p>সতর্কতা: <strong>অটো রেকর্ডিং ও অটো ডিলিট সব বাজারে/অঞ্চলে পাওয়া যায় না</strong> — মেনু না থাকলে সেটি আপনার ফোন/অঞ্চলের সীমাবদ্ধতা, লুকানো সেটিং নয়।</p>\n<h2>রেকর্ডিং কোথায় থাকে, কীভাবে শুনবেন</h2>\n<ul>\n<li>Google Phone অ্যাপের রেকর্ডিং <strong>শুধু ফোনেই থাকে</strong> — বাইরে কোথাও সেভ বা ব্যাকআপ হয় না।</li>\n<li>শুনতে: Phone অ্যাপ → <strong>Home</strong> → যাঁর কল রেকর্ড করেছেন তাঁর নামে চাপ দিন → সর্বশেষ কল হলে প্লেয়ার থেকে, আগের কল হলে <strong>History</strong> থেকে বেছে <strong>Play</strong> করুন। প্রয়োজনে <strong>Share</strong> করে অন্য অ্যাপে পাঠানো যায়।</li>\n<li><strong>কল লগ মুছে ফেললে সেই কলের রেকর্ডিংও মুছে যায়</strong> — দরকারি রেকর্ডিং আগেই শেয়ার করে নিরাপদ জায়গায় রাখুন।</li>\n<li>ব্র্যান্ডের ডায়ালারে রেকর্ডিং সাধারণত Phone অ্যাপের রেকর্ডিং তালিকা বা ফাইল ম্যানেজারের নির্দিষ্ট ফোল্ডারে থাকে — জায়গাটি মডেলভেদে বদলায়, ডায়ালারের সেটিংসে দেখে নিন।</li>\n</ul>\n<h2>Record অপশন না থাকলে করণীয়</h2>\n<ul>\n<li>Phone অ্যাপ ও ফোনের সফটওয়্যার <strong>সর্বশেষ সংস্করণে আপডেট</strong> করে আবার দেখুন; ফোনের নিজস্ব ডায়ালার ব্যবহার করছেন কি না নিশ্চিত করুন।</li>\n<li>তবু না থাকলে ধরে নিন আপনার <strong>মডেল/অঞ্চল/অপারেটরে</strong> সুবিধাটি সমর্থিত নয়।</li>\n<li>Play Store-এর থার্ড-পার্টি \"call recorder\" অ্যাপের ওপর ভরসা করবেন না — আধুনিক Android-এ এসব অ্যাপ সাধারণত অপর পক্ষের আওয়াজ ঠিকমতো ধরতে পারে না, আর অচেনা অ্যাপকে কন্টাক্ট/মাইক্রোফোনের অনুমতি দেওয়া <strong>গোপনীয়তার ঝুঁকি</strong>।</li>\n<li>জরুরি কথার প্রমাণ রাখতে হলে রেকর্ডিংয়ের বদলে <strong>SMS/WhatsApp-এ লিখিতভাবে নিশ্চিত</strong> করে রাখা অনেক ক্ষেত্রে বেশি নির্ভরযোগ্য। অচেনা নম্বরের প্রতারণা ঠেকাতে দেখুন: <a href=\"/blogs/whatsapp-ajana-nombor-scam-block-report-niyom/\">WhatsApp-এ অজানা নম্বরের স্ক্যাম ব্লক ও রিপোর্ট</a>।</li>\n</ul>\n<h2>গোপনীয়তা ও আইনি সতর্কতা</h2>\n<ul>\n<li>Google-এর হেল্পেই বলা আছে — <strong>কিছু আইনে কলের সব পক্ষের সম্মতি</strong> লাগে রেকর্ড করতে। প্রথমবার রেকর্ড করার সময় স্থানীয় আইন মানার সতর্কবার্তাও দেখানো হয়।</li>\n<li>কারও সঙ্গে ব্যক্তিগত কথা রেকর্ড করে <strong>অনুমতি ছাড়া প্রকাশ/ছড়িয়ে দেওয়া</strong> উচিত নয় — এতে গোপনীয়তা লঙ্ঘন ও আইনি ঝামেলা হতে পারে। রেকর্ডিং শুধু নিজের প্রয়োজনে (অর্ডার, হিসাব, প্রতারণার প্রমাণ) রাখুন।</li>\n<li>স্ক্রিন রেকর্ডিং দরকার হলে দেখুন: <a href=\"/blogs/mobile-screen-recording-korar-niyom/\">মোবাইলে স্ক্রিন রেকর্ডিং করার নিয়ম</a>; ফোন হারালে করণীয়: <a href=\"/blogs/hariye-jawa-phone-khuje-pawar-niyom/\">হারিয়ে যাওয়া ফোন খুঁজে পাওয়ার নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. সব Android ফোনে কি কল রেকর্ডিং থাকে?</summary><p>না। Google-এর অফিসিয়াল হেল্প অনুযায়ী নির্দিষ্ট ডিভাইস, অপারেটর ও সমর্থিত দেশ/অঞ্চল লাগে; non-Pixel ফোনে Android 9+, Pixel-এ Pixel 6+ ও Android 14+ এবং Phone অ্যাপের সর্বশেষ সংস্করণ দরকার।</p></details>\n<details><summary>২. অপর পক্ষ কি জানতে পারবে যে কল রেকর্ড হচ্ছে?</summary><p>Google Phone অ্যাপে রেকর্ডিং শুরু ও বন্ধ — দুই সময়ই দুই পক্ষকে ঘোষণা শুনিয়ে জানানো হয়। তাই এই পদ্ধতিতে গোপনে রেকর্ড করা যায় না।</p></details>\n<details><summary>৩. অটো কল রেকর্ডিং কীভাবে চালু করব?</summary><p>Phone অ্যাপে More options → Settings → Call recording → Always record অংশে অচেনা নম্বর বা নির্দিষ্ট কন্টাক্ট বেছে চালু করা যায়। তবে অটো রেকর্ডিং সব অঞ্চলে পাওয়া যায় না — মেনু না থাকলে আপনার ফোন/অঞ্চলে সুবিধাটি নেই।</p></details>\n<details><summary>৪. রেকর্ড করা কল কোথায় পাব?</summary><p>Google Phone অ্যাপে Home থেকে সংশ্লিষ্ট কলারের নামে চাপ দিয়ে প্লেয়ার বা History থেকে শোনা যায়। রেকর্ডিং শুধু ফোনেই থাকে, ব্যাকআপ হয় না; কল লগ মুছলে রেকর্ডিংও মুছে যায়।</p></details>\n<details><summary>৫. Record বোতাম না থাকলে থার্ড-পার্টি অ্যাপ ব্যবহার করব?</summary><p>পরামর্শ নয়। আধুনিক Android-এ থার্ড-পার্টি অ্যাপ সাধারণত অপর পক্ষের আওয়াজ ধরতে পারে না এবং অচেনা অ্যাপে অনুমতি দেওয়া গোপনীয়তার ঝুঁকি। আগে Phone অ্যাপ আপডেট করে দেখুন; না হলে লিখিতভাবে (SMS/WhatsApp) কথা নিশ্চিত করে রাখুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/mobile-screen-recording-korar-niyom/\">মোবাইলে স্ক্রিন রেকর্ডিং করার নিয়ম</a></li><li><a href=\"/blogs/whatsapp-ajana-nombor-scam-block-report-niyom/\">WhatsApp-এ অজানা নম্বরের স্ক্যাম ব্লক ও রিপোর্ট</a></li><li><a href=\"/blogs/hariye-jawa-phone-khuje-pawar-niyom/\">হারিয়ে যাওয়া ফোন খুঁজে পাওয়ার নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Google Phone অ্যাপ অফিসিয়াল হেল্প — \"Use the Phone app to record calls\" (support.google.com/phoneapp/answer/9803950); ২৩ ডিসেম্বর ২০২৬ যাচাই করা। ব্র্যান্ডভেদে মেনুর নাম ও ধাপ বদলাতে পারে এবং সুবিধাটি সব ফোন/অঞ্চলে নেই — আপনার ফোনের সেটিংসই চূড়ান্ত।</em></p>\n", "cover_image": "blogs/uploads/136-call-recording-cover.webp", "cover_alt": "কল রেকর্ডিং চালু গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "মোবাইলে কল রেকর্ডিং চালু করার নিয়ম | Repdoc", "meta_desc": "মোবাইলে কল রেকর্ডিং চালু ও অটো রেকর্ডিং সেটিং, রেকর্ডিং খুঁজে পাওয়ার উপায়, অপশন না থাকলে করণীয় এবং গোপনীয়তার সতর্কতা জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "কল রেকর্ডিং, call recording, Android, Phone অ্যাপ, অটো রেকর্ডিং", "related": ["mobile-screen-recording-korar-niyom", "whatsapp-ajana-nombor-scam-block-report-niyom", "hariye-jawa-phone-khuje-pawar-niyom"]}]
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
