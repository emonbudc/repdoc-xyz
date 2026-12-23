<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 15:00 windows update 2026-12-23. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1223-slot15') { http_response_code(404); exit('Not found'); }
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
[{"slug": "windows-update-atke-gele-samadhan", "title": "কম্পিউটারে Windows আপডেট আটকে গেলে সমাধান: নিরাপদ রিস্টার্ট, স্টোরেজ ও ট্রাবলশুটার", "excerpt": "Windows আপডেট একই শতাংশে আটকে থাকলে জোর করে বন্ধ করবেন না। অন্তত ২০ মিনিট অপেক্ষা, নিরাপদ রিস্টার্ট, স্টোরেজ খালি করা ও Windows Update ট্রাবলশুটার চালানোর অফিসিয়াল নিয়ম।", "content_html": "<p>দোকান বা অফিসের কম্পিউটারে <strong>Windows আপডেট</strong> শুরু হয়ে অনেকক্ষণ একই শতাংশে আটকে থাকলে অনেকে জোর করে পাওয়ার বাটন চেপে বন্ধ করে দেন — এতে সিস্টেম নষ্ট হওয়ার ঝুঁকি থাকে। Microsoft-এর অফিসিয়াল নির্দেশনা অনুযায়ী বেশিরভাগ ক্ষেত্রে ধৈর্য ধরে অপেক্ষা, পর্যাপ্ত ফাঁকা জায়গা নিশ্চিত করা আর <strong>Windows Update ট্রাবলশুটার</strong> চালালেই সমস্যা মেটে। এই গাইডে আপডেট সত্যিই আটকে আছে কি না বোঝার উপায়, নিরাপদে অপেক্ষা ও রিস্টার্টের নিয়ম, স্টোরেজ খালি করা এবং ট্রাবলশুটার চালানোর ধাপ সাজানো হয়েছে।</p>\n<h2>আপডেট সত্যিই আটকে আছে কি না বুঝবেন কীভাবে</h2>\n<ul>\n<li>আপডেটের শতাংশ অনেকক্ষণ এক জায়গায় থাকলেও ভেতরে কাজ চলতে পারে — বিশেষ করে বড় আপডেটে একই শতাংশে দীর্ঘ সময় থাকা স্বাভাবিক।</li>\n<li>Microsoft-এর নির্দেশনা: আপডেট আটকে আছে মনে হলে নিজে রিস্টার্ট করার আগে <strong>অন্তত ২০ মিনিট</strong> অপেক্ষা করুন; মাঝপথে আপডেট বাধা দিলে ডিভাইসের ক্ষতি হতে পারে।</li>\n<li>ল্যাপটপ হলে চার্জার লাগিয়ে রাখুন; ব্যাটারি কম থাকলে আপডেট থেমে যেতে পারে।</li>\n<li>ইন্টারনেট সংযোগ ঠিক আছে কি না দেখুন — ডাউনলোড পর্যায়ে নেট গেলে শতাংশ এগোবে না।</li>\n</ul>\n<h2>প্রথম করণীয়: অপেক্ষা ও নিরাপদ রিস্টার্ট</h2>\n<ol>\n<li>কম্পিউটার চালু রেখে অন্তত ২০–৩০ মিনিট অপেক্ষা করুন; এই সময়ে পাওয়ার বাটন চেপে জোর করে বন্ধ করবেন না।</li>\n<li>তবু না এগোলে স্বাভাবিক নিয়মে রিস্টার্ট করুন: <strong>Start &gt; Power &gt; Restart</strong> (বা Update and restart)।</li>\n<li>রিস্টার্টের পর <strong>Start &gt; Settings &gt; Windows Update</strong>-এ গিয়ে আপডেটের অবস্থা দেখুন এবং প্রয়োজনে <strong>Check for updates</strong> চাপুন।</li>\n<li>তারিখ ও সময় ঠিক আছে কি না যাচাই করুন (<strong>Settings &gt; Time &amp; language</strong>) — ভুল তারিখ-সময়ে আপডেট এরর দেখাতে পারে।</li>\n</ol>\n<h2>স্টোরেজ (ফাঁকা জায়গা) খালি করুন</h2>\n<p>ড্রাইভে জায়গা কম থাকলে Windows আপডেট ইনস্টল হতে সমস্যা হয়। Microsoft-এর পরামর্শ অনুযায়ী:</p>\n<ol>\n<li><strong>File Explorer &gt; This PC</strong>-তে গিয়ে সিস্টেম ড্রাইভে কতটা জায়গা ফাঁকা আছে দেখুন।</li>\n<li><strong>Start &gt; Settings &gt; System &gt; Storage &gt; Cleanup recommendations</strong> থেকে অপ্রয়োজনীয় টেম্পোরারি ফাইল পরিষ্কার করুন।</li>\n<li>বড় ফাইল অন্য ড্রাইভ বা বাইরের স্টোরেজে সরিয়ে নিন, অব্যবহৃত অ্যাপ আনইনস্টল করুন।</li>\n<li>Recycle Bin খালি করুন — তবে দরকারি ফাইল আছে কি না আগে দেখে নিন।</li>\n</ol>\n<h2>Windows Update ট্রাবলশুটার চালান</h2>\n<p>আপডেট ডাউনলোড বা ইনস্টলে এরর কোড এলে Microsoft-এর অফিসিয়াল ট্রাবলশুটার অনেক সাধারণ সমস্যা নিজে ঠিক করে দেয়:</p>\n<ol>\n<li><strong>Start &gt; Settings &gt; System &gt; Troubleshoot &gt; Other troubleshooters</strong>-এ যান।</li>\n<li><strong>Windows Update</strong>-এর পাশে <strong>Run</strong> চাপুন এবং প্রক্রিয়া শেষ হতে দিন।</li>\n<li>ট্রাবলশুটার শেষ হলে ডিভাইস <strong>রিস্টার্ট</strong> করুন।</li>\n<li>আবার <strong>Settings &gt; Windows Update &gt; Check for updates</strong> দিয়ে আপডেট ইনস্টল করুন।</li>\n<li>সমস্যা থাকলে ট্রাবলশুটার আবার চালিয়ে অতিরিক্ত এরর আছে কি না দেখুন।</li>\n</ol>\n<h2>গুরুত্বপূর্ণ ফাইলের ব্যাকআপ সতর্কতা</h2>\n<ul>\n<li>আপডেটের আগে দোকানের হিসাব, ডকুমেন্ট ও ছবির ব্যাকআপ অন্য ড্রাইভ বা ক্লাউডে রাখুন — আপডেট ব্যর্থ হলে যাতে কাজ না আটকায়।</li>\n<li>আপডেট চলাকালে অপ্রয়োজনীয় USB ডিভাইস (পেনড্রাইভ, বাইরের হার্ডডিস্ক) খুলে রাখুন।</li>\n<li>বারবার ব্যর্থ হলে বা এরর কোড বদলাতে থাকলে নিজে সিস্টেম ফাইল মুছতে যাবেন না; Microsoft Support-এর অফিসিয়াল নির্দেশনা অনুসরণ করুন বা অভিজ্ঞ টেকনিশিয়ানের সাহায্য নিন।</li>\n<li>আপডেট পুরোপুরি বন্ধ করা যায় না — নিরাপত্তার জন্য আপডেট শেষ পর্যন্ত ইনস্টল করতেই হয়; প্রয়োজনে <strong>Pause updates</strong> দিয়ে সাময়িক বিরতি বা সুবিধাজনক সময়ে রিস্টার্টের সময় ঠিক করে নিন।</li>\n</ul>\n<p>কম্পিউটারে বাংলা ফন্ট নিয়ে সমস্যা হলে দেখুন: <a href=\"/blogs/computer-bangla-font-install-bijoy-unijoy-somosya/\">কম্পিউটারে বাংলা ফন্ট ইনস্টল ও বিজয়-ইউনিজয় সমস্যার সমাধান</a>। প্রিন্ট না হলে দেখুন: <a href=\"/blogs/printer-print-na-hole-somadhan/\">প্রিন্টার প্রিন্ট না হলে সমাধান</a>।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. Windows আপডেট একই শতাংশে অনেকক্ষণ আটকে থাকলে কী করব?</summary><p>প্রথমে অন্তত ২০ মিনিট অপেক্ষা করুন — বড় আপডেটে একই শতাংশে দীর্ঘ সময় থাকা স্বাভাবিক, আর মাঝপথে জোর করে বন্ধ করলে সিস্টেমের ক্ষতি হতে পারে। তবু না এগোলে Start &gt; Power &gt; Restart দিয়ে স্বাভাবিক রিস্টার্ট করুন।</p></details>\n<details><summary>২. Windows Update ট্রাবলশুটার কোথায় পাব?</summary><p>Start &gt; Settings &gt; System &gt; Troubleshoot &gt; Other troubleshooters-এ গিয়ে Windows Update-এর পাশে Run চাপুন। শেষ হলে রিস্টার্ট করে আবার Check for updates দিন।</p></details>\n<details><summary>৩. স্টোরেজ কম থাকলে আপডেট আটকে যায় কি?</summary><p>হ্যাঁ, ড্রাইভে জায়গা কম থাকলে আপডেট ইনস্টলে সমস্যা হয়। Settings &gt; System &gt; Storage &gt; Cleanup recommendations থেকে টেম্পোরারি ফাইল পরিষ্কার করুন এবং বড় ফাইল অন্য ড্রাইভে সরান।</p></details>\n<details><summary>৪. আপডেট চলাকালে কম্পিউটার বন্ধ করা যাবে কি?</summary><p>না — আপডেটের মাঝপথে বাধা দিলে ডিভাইসের ক্ষতি হতে পারে। ল্যাপটপে চার্জার লাগিয়ে রাখুন এবং আপডেট শেষ হওয়া পর্যন্ত অপেক্ষা করুন।</p></details>\n<details><summary>৫. Windows আপডেট কি পুরোপুরি বন্ধ করা যায়?</summary><p>না, নিরাপত্তার জন্য আপডেট শেষ পর্যন্ত ইনস্টল করতেই হয়। তবে Settings &gt; Windows Update থেকে Pause updates দিয়ে সাময়িক বিরতি দেওয়া বা সুবিধাজনক সময়ে রিস্টার্টের সময় ঠিক করা যায়।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/computer-bangla-font-install-bijoy-unijoy-somosya/\">কম্পিউটারে বাংলা ফন্ট ইনস্টল ও বিজয়-ইউনিজয় সমস্যা</a></li><li><a href=\"/blogs/printer-print-na-hole-somadhan/\">প্রিন্টার প্রিন্ট না হলে সমাধান</a></li><li><a href=\"/blogs/google-drive-file-share-link-permission-niyom/\">Google Drive ফাইল শেয়ার ও লিংক পারমিশনের নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Microsoft Support — “Windows Update Troubleshooter” (support.microsoft.com/en-us/windows/experience/windows-update-troubleshooter), “Free up drive space in Windows” (support.microsoft.com/help/12425) ও “Windows Update: FAQ” (support.microsoft.com/en-us/ph/6527); ২৩ ডিসেম্বর ২০২৬ তারিখে যাচাই করা।</em></p>\n", "cover_image": "blogs/uploads/142-windows-update-cover.webp", "cover_alt": "Windows আপডেট আটকে গেলে সমাধান গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Windows আপডেট আটকে গেলে সমাধান | Repdoc", "meta_desc": "Windows আপডেট আটকে গেলে কী করবেন: নিরাপদে অপেক্ষা ও রিস্টার্ট, স্টোরেজ খালি করা এবং Windows Update ট্রাবলশুটার চালানোর Microsoft-এর অফিসিয়াল নিয়ম জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "Windows আপডেট, Windows Update, কম্পিউটার সমস্যা, ট্রাবলশুটার, টিউটোরিয়াল", "related": ["computer-bangla-font-install-bijoy-unijoy-somosya", "printer-print-na-hole-somadhan", "google-drive-file-share-link-permission-niyom"]}]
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
