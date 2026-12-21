<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 15:00 whatsapp backup 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot15') { http_response_code(404); exit('Not found'); }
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
[{"slug": "whatsapp-chat-backup-google-drive-niyom", "title": "WhatsApp চ্যাট ব্যাকআপ Google Drive-এ রাখার নিয়ম ও রিস্টোর", "excerpt": "অ্যান্ড্রয়েডে WhatsApp চ্যাট Google Account-এ ব্যাকআপ চালু, অটো ব্যাকআপ, নতুন ফোনে রিস্টোর, স্টোরেজ ও এনক্রিপ্টেড ব্যাকআপের নিয়ম জানুন।", "content_html": "<p>ফোন বদলালে বা ফোন হারালে <strong>WhatsApp চ্যাট</strong> হারানোর ভয় থাকে। অ্যান্ড্রয়েডে চ্যাট ব্যাকআপ চালু থাকলে আপনার চ্যাট হিস্ট্রি <strong>Google Account-এর ক্লাউড স্টোরেজে</strong> (Google Drive) সংরক্ষিত থাকে, আর নতুন ফোনে একই নম্বর ও একই Google Account দিয়ে তা ফিরিয়ে আনা (রিস্টোর) যায়। WhatsApp-এর অফিসিয়াল হেল্প অনুযায়ী চ্যাট হিস্ট্রি তাদের সার্ভারে থাকে না — তাই ব্যাকআপ না থাকলে WhatsApp নিজেও আপনার চ্যাট ফিরিয়ে দিতে পারবে না। নতুন ফিচার জানতে দেখুন: <a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a>।</p>\n<h2>শুরু করার আগে যা লাগবে</h2>\n<ul>\n<li>ফোনে <strong>Google Account সক্রিয়</strong> থাকতে হবে এবং <strong>Google Play services</strong> ইনস্টল থাকতে হবে।</li>\n<li>ফোনে ব্যাকআপ তৈরির জন্য যথেষ্ট <strong>খালি জায়গা</strong> এবং Google Account-এ যথেষ্ট <strong>খালি স্টোরেজ</strong> থাকতে হবে — ব্যাকআপ Google Account-এর স্টোরেজ ব্যবহার করে।</li>\n<li><strong>শক্ত ও স্থিতিশীল ইন্টারনেট</strong> সংযোগ; ব্যাকআপ ফাইল বড় হতে পারে ও মোবাইল ডেটা খরচ হতে পারে, তাই <strong>Wi-Fi-তে যুক্ত</strong> হয়ে ব্যাকআপ করাই ভালো।</li>\n</ul>\n<h2>Google Account-এ ব্যাকআপ চালু করার ধাপ</h2>\n<ol>\n<li>WhatsApp খুলে <strong>Settings</strong>-এ যান।</li>\n<li><strong>Chats &gt; Chat backup</strong> চাপুন।</li>\n<li><strong>Cloud backup</strong> অপশন থাকলে সেখানে <strong>Google</strong> বেছে <strong>Turn on backups</strong> চাপুন এবং নির্দেশনা অনুসরণ করুন। (WhatsApp-এর নিজস্ব ক্লাউড স্টোরেজ নতুন ফিচার, সবার কাছে এখনো নাও থাকতে পারে।)</li>\n<li>অটো ব্যাকআপের জন্য <strong>Back up</strong> অপশনে <strong>Never</strong> বা <strong>Only when I tap \"Back up\"</strong> ছাড়া অন্য সময়সূচি (যেমন প্রতিদিন/সাপ্তাহিক/মাসিক, অপশন অনুযায়ী) বেছে নিন।</li>\n<li>যে <strong>Google Account-এ</strong> ব্যাকআপ রাখবেন তা নির্বাচন করুন; অ্যাকাউন্ট যুক্ত না থাকলে <strong>Add account</strong> চেপে লগইন করুন। কোন অ্যাকাউন্টে ব্যাকআপ আছে তা মনে রাখুন — রিস্টোরে একই অ্যাকাউন্ট লাগবে।</li>\n<li>প্রয়োজন অনুযায়ী <strong>Include videos in chats</strong> (চ্যাটের ভিডিওসহ ব্যাকআপ), <strong>Back up over mobile data</strong> (Wi-Fi ছাড়াও ব্যাকআপ) ও <strong>Include status archive</strong> চালু/বন্ধ করুন। ভিডিও অন্তর্ভুক্ত করলে ব্যাকআপের আকার অনেক বড় হয়।</li>\n<li>প্রথমবার সঙ্গে সঙ্গে ব্যাকআপ নিতে <strong>Settings &gt; Chats &gt; Chat backup &gt; Back up</strong> চাপুন এবং শেষ হওয়া পর্যন্ত অপেক্ষা করুন।</li>\n</ol>\n<p>অটো ব্যাকআপ <strong>Daily</strong> করা থাকলে প্রতিরাতে লোকাল ব্যাকআপের পর চ্যাট Google Account-এ সংরক্ষিত হয়।</p>\n<h2>নতুন ফোনে চ্যাট রিস্টোর করার নিয়ম</h2>\n<ul>\n<li>রিস্টোর সফল হতে হলে ব্যাকআপ তৈরির <strong>একই ফোন নম্বর</strong> ও <strong>একই ক্লাউড অ্যাকাউন্ট</strong> (Google Account) ব্যবহার করতে হবে।</li>\n<li>নতুন ফোনে সেই Google Account যোগ করে WhatsApp ইনস্টল করুন, একই নম্বর দিয়ে যাচাই (verify) করুন এবং ব্যাকআপ পাওয়া গেলে <strong>Restore</strong> চাপুন; এনক্রিপ্টেড ব্যাকআপ হলে পাসওয়ার্ড/কি দিতে হবে।</li>\n<li>শুধু <strong>সর্বশেষ সফল ব্যাকআপ</strong> থেকেই চ্যাট ও মিডিয়া রিস্টোর হয়; প্রতিটি নতুন Google Account ব্যাকআপ আগেরটিকে প্রতিস্থাপন করে — পুরনো ব্যাকআপ ফিরিয়ে আনার উপায় নেই।</li>\n<li>ফোন বদলানোর আগে পুরনো ফোনে <strong>Back up</strong> চেপে সর্বশেষ ব্যাকআপ নিয়ে নিন, আর রিস্টোর সফল না হওয়া পর্যন্ত পুরনো ফোনের WhatsApp মুছবেন না।</li>\n</ul>\n<h2>স্টোরেজ খেয়াল রাখুন</h2>\n<ul>\n<li>Google Account-এর স্টোরেজ পূর্ণ হলে ব্যাকআপ বন্ধ হয়ে যেতে পারে; জায়গা খালি না করা পর্যন্ত ব্যাকআপ আবার চালু হবে না। স্টোরেজ খালি করার উপায়: <a href=\"/blogs/google-photos-storage-full-koroniyo/\">Google Photos স্টোরেজ ফুল হলে করণীয়</a>।</li>\n<li>দীর্ঘদিন আপডেট না করা ব্যাকআপ Google স্বয়ংক্রিয়ভাবে মুছে ফেলতে পারে — তাই অটো ব্যাকআপ চালু রাখুন এবং মাঝে মাঝে <strong>Chat backup</strong> পর্দায় শেষ ব্যাকআপের সময় দেখে নিন।</li>\n<li>ব্যাকআপের আকার কমাতে ভিডিও অন্তর্ভুক্ত না করা বা বড় মিডিয়া পরিষ্কার করা যেতে পারে। চ্যানেল চালালে দেখুন: <a href=\"/blogs/whatsapp-channel-khola-niyom/\">WhatsApp চ্যানেল খোলার নিয়ম</a>।</li>\n</ul>\n<h2>এনক্রিপ্টেড ব্যাকআপ (End-to-end encrypted backup)</h2>\n<ol>\n<li><strong>Settings &gt; Chats &gt; Chat backup</strong>-এ যান।</li>\n<li><strong>End-to-end encrypted backup</strong> চাপুন।</li>\n<li><strong>Use passkey</strong> বেছে নিন, অথবা <strong>More options</strong> থেকে ৬৪-সংখ্যার এনক্রিপশন কি কিংবা পাসওয়ার্ড তৈরি করুন।</li>\n<li><strong>Create</strong> চেপে এনক্রিপ্টেড ব্যাকআপ তৈরি করুন।</li>\n</ol>\n<p><strong>সতর্কতা:</strong> পাসওয়ার্ড বা কি মনে রাখতেই হবে — ভবিষ্যতে ব্যাকআপ খোলার এটাই একমাত্র উপায়। পাসওয়ার্ড/কি হারালে ব্যাকআপ রিস্টোর করা যাবে না, WhatsApp-ও তা ফিরিয়ে দিতে পারবে না। কি/পাসওয়ার্ড নিরাপদ জায়গায় লিখে রাখুন, কারও সঙ্গে শেয়ার করবেন না।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. WhatsApp চ্যাট ব্যাকআপ কোথায় থাকে?</summary><p>অ্যান্ড্রয়েডে Google Account-এর ক্লাউড স্টোরেজে (Google Drive) থাকে, যা Google পরিচালনা করে এবং আপনার Google স্টোরেজ ব্যবহার করে। WhatsApp-এর নিজস্ব ক্লাউড স্টোরেজ নতুন ফিচার, সবার কাছে এখনো নাও থাকতে পারে।</p></details>\n<details><summary>২. অটো ব্যাকআপ কীভাবে চালু করব?</summary><p>Settings &gt; Chats &gt; Chat backup &gt; Back up-এ গিয়ে Never বা Only when I tap \"Back up\" ছাড়া অন্য সময়সূচি বেছে নিন এবং Google Account নির্বাচন করুন। Daily করা থাকলে প্রতিরাতে ব্যাকআপ হয়।</p></details>\n<details><summary>৩. নতুন ফোনে চ্যাট ফিরিয়ে আনতে কী লাগবে?</summary><p>ব্যাকআপ তৈরির একই ফোন নম্বর ও একই Google Account লাগবে। নতুন ফোনে WhatsApp যাচাইয়ের সময় Restore চাপুন; এনক্রিপ্টেড ব্যাকআপ হলে পাসওয়ার্ড/কি দিতে হবে।</p></details>\n<details><summary>৪. ব্যাকআপ না থাকলে কি WhatsApp চ্যাট ফিরিয়ে দিতে পারবে?</summary><p>না। WhatsApp-এর অফিসিয়াল হেল্প অনুযায়ী চ্যাট হিস্ট্রি তাদের সার্ভারে থাকে না, তাই ব্যাকআপ ছাড়া তারা চ্যাট রিস্টোর করতে পারে না।</p></details>\n<details><summary>৫. এনক্রিপ্টেড ব্যাকআপের পাসওয়ার্ড ভুলে গেলে কী হবে?</summary><p>পাসওয়ার্ড বা ৬৪-সংখ্যার কি-ই ব্যাকআপ খোলার একমাত্র উপায়; হারালে ব্যাকআপ রিস্টোর করা যাবে না। তাই তা নিরাপদ জায়গায় সংরক্ষণ করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a></li><li><a href=\"/blogs/whatsapp-channel-khola-niyom/\">WhatsApp চ্যানেল খোলার নিয়ম</a></li><li><a href=\"/blogs/google-photos-storage-full-koroniyo/\">Google Photos স্টোরেজ ফুল হলে করণীয়</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: WhatsApp অফিসিয়াল হেল্প সেন্টার — <a href=\"https://faq.whatsapp.com/481135090640375/?cms_platform=android&amp;stay\">How to back up your chat history (Android)</a> এবং <a href=\"https://faq.whatsapp.com/1144861179456352\">Back Up or Restore Your Chats</a>; যাচাই করা হয়েছে ২১ ডিসেম্বর ২০২৬। অ্যাপের সংস্করণভেদে অপশনের নাম/অবস্থান কিছুটা বদলাতে পারে।</em></p>", "cover_image": "blogs/uploads/108-whatsapp-backup-cover.webp", "cover_alt": "হোয়াটসঅ্যাপ ব্যাকআপ নিয়ম গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "WhatsApp চ্যাট ব্যাকআপ ও রিস্টোর নিয়ম | Repdoc", "meta_desc": "WhatsApp চ্যাট Google Drive/Google Account-এ ব্যাকআপ চালু, অটো ব্যাকআপের সময়, নতুন ফোনে রিস্টোর ও এনক্রিপ্টেড ব্যাকআপের ধাপে ধাপে নিয়ম জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "WhatsApp ব্যাকআপ, চ্যাট ব্যাকআপ, Google Drive, WhatsApp রিস্টোর, এনক্রিপ্টেড ব্যাকআপ", "related": ["whatsapp-notun-feature-bebohar-niyom", "whatsapp-channel-khola-niyom", "google-photos-storage-full-koroniyo"]}]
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
