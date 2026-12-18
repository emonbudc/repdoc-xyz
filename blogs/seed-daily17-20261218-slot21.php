<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 21:00 gmail account recovery 2026-12-18. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1218-slot21') { http_response_code(404); exit('Not found'); }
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
[{"slug": "gmail-account-uddhar-password-reset-niyom", "title": "Gmail অ্যাকাউন্ট উদ্ধার ও পাসওয়ার্ড রিসেট করার নিয়ম", "excerpt": "পাসওয়ার্ড ভুলে গেলে অফিসিয়াল রিকভারি পেজ থেকে Gmail উদ্ধার, রিকভারি ইমেইল-নম্বর সেটআপ, 2-Step Verification এবং সন্দেহজনক লগইনে করণীয় ধাপে ধাপে।", "content_html": "<p>Gmail-এর পাসওয়ার্ড ভুলে যাওয়া বা অ্যাকাউন্টে ঢুকতে না পারা এখন প্রতিদিনের সমস্যা — দোকানে গ্রাহক আসেন মোবাইল বদলানোর পর, কেউ আসেন পাসওয়ার্ড ভুলে, আবার কারও অ্যাকাউন্টে সন্দেহজনক লগইন হয়ে থাকে। মনে রাখুন, Gmail-এর পাসওয়ার্ডই আপনার Google অ্যাকাউন্টের পাসওয়ার্ড, আর এটি উদ্ধারের একমাত্র বৈধ পথ Google-এর নিজের অ্যাকাউন্ট রিকভারি প্রক্রিয়া। Google স্পষ্ট জানিয়েছে, ফোন করে সাইন-ইন সহায়তা পাওয়া যায় না এবং অ্যাকাউন্ট উদ্ধারের দাবি করা কোনো সার্ভিসের সঙ্গে তারা কাজ করে না — তাই কাউকে পাসওয়ার্ড বা ভেরিফিকেশন কোড দেবেন না। অফিসিয়াল রিকভারি পেজ: <a href=\"https://accounts.google.com/signin/recovery\">accounts.google.com/signin/recovery</a>।</p>\n<h2>১. পাসওয়ার্ড ভুলে গেলে রিসেট করার ধাপ</h2>\n<ol>\n<li>যে ফোন বা কম্পিউটারে সাধারণত এই অ্যাকাউন্টে সাইন-ইন করেন, সেই ডিভাইস ও পরিচিত ব্রাউজার থেকে রিকভারি পেজ খুলুন; সম্ভব হলে বাসা বা দোকানের পরিচিত জায়গা থেকেই চেষ্টা করুন।</li>\n<li>আপনার Gmail ঠিকানা (বা অ্যাকাউন্টের ফোন নম্বর) দিয়ে Next চাপুন।</li>\n<li>Google অ্যাকাউন্টটি আপনার কিনা যাচাই করতে কিছু প্রশ্ন করবে — যতটা সম্ভব সব প্রশ্নের উত্তর দিন, কোনোটা এড়িয়ে যাবেন না। শেষ মনে থাকা পাসওয়ার্ড চাইলে সবচেয়ে সাম্প্রতিক যেটি মনে আছে সেটি দিন; বড়-ছোট হাতের অক্ষর খেয়াল করুন।</li>\n<li>রিকভারি ফোন নম্বর বা রিকভারি ইমেইলে কোড এলে সেটি বসান। কোনো একটি পদ্ধতি কাজ না করলে \"Try another way\" চেপে অন্য যাচাই পদ্ধতি বেছে নিন।</li>\n<li>যাচাই সফল হলে নতুন পাসওয়ার্ড বসান — এমন পাসওয়ার্ড যা এই অ্যাকাউন্টে আগে ব্যবহার করেননি এবং অন্য কোথাও ব্যবহার করেন না।</li>\n</ol>\n<p>ইমেইল ঠিকানাটাই ভুলে গেলে সাইন-ইন পেজের \"Forgot email?\" অপশন থেকে রিকভারি ফোন নম্বর বা রিকভারি ইমেইল এবং অ্যাকাউন্টের পুরো নাম দিয়ে ঠিকানা খুঁজে পাওয়া যায়।</p>\n<h2>২. রিকভারি ইমেইল ও ফোন নম্বর সেটআপ</h2>\n<p>অ্যাকাউন্ট ফিরে পাওয়ার পরই সবচেয়ে জরুরি কাজ রিকভারি তথ্য ঠিক করা, যাতে পরের বার আটকাতে না হয়। <a href=\"https://myaccount.google.com\">myaccount.google.com</a>-এ গিয়ে Security অংশে রিকভারি ফোন নম্বর ও রিকভারি ইমেইল যাচাই করুন — দুটোই যেন এখন আপনার হাতে থাকা নম্বর ও অন্য একটি সচল ইমেইল হয়। পুরনো বন্ধ হয়ে যাওয়া নম্বর থাকলে বদলে দিন। একটি বিষয় খেয়াল রাখুন: রিকভারি তথ্য বদলালে তা কার্যকর হতে Google-এর ভাষায় সর্বোচ্চ ৭ দিন পর্যন্ত সময় লাগতে পারে, তাই নম্বর বদলানোর সঙ্গে সঙ্গে পুরনো নম্বর ফেলে দেবেন না।</p>\n<h2>৩. 2-Step Verification চালু করা</h2>\n<p>পাসওয়ার্ড জানা থাকলেও অন্য কেউ যাতে ঢুকতে না পারে, সেজন্য 2-Step Verification (দুই ধাপের যাচাই) চালু করুন। myaccount.google.com-এর Security অংশ থেকে এটি চালু করা যায়; এরপর নতুন ডিভাইসে সাইন-ইন করতে পাসওয়ার্ডের পাশাপাশি ফোনে আসা প্রম্পট বা কোডও লাগবে। চালু করার সময় ব্যাকআপ কোড পেলে সেগুলো নিরাপদ জায়গায় লিখে রাখুন — ফোন হারালে ওই কোডই অ্যাকাউন্টে ঢোকার পথ হবে। দোকানের গ্রাহকের অ্যাকাউন্টে এই সেটিংস করে দিলে ব্যাকআপ কোড গ্রাহককেই বুঝিয়ে দিন, নিজের কাছে রাখবেন না।</p>\n<h2>৪. সন্দেহজনক লগইন হলে করণীয়</h2>\n<ul>\n<li>অচেনা ডিভাইস বা জায়গা থেকে লগইনের সতর্কবার্তা এলে দেরি না করে পাসওয়ার্ড বদলে ফেলুন; পাসওয়ার্ড বদলালে সাধারণত অন্য ডিভাইসগুলো থেকে সাইন-আউট হয়ে যায়।</li>\n<li>myaccount.google.com-এর Security অংশে সাম্প্রতিক কার্যকলাপ ও সাইন-ইন করা ডিভাইসের তালিকা দেখুন; অচেনা ডিভাইস থাকলে সেখান থেকে সাইন-আউট করুন।</li>\n<li>Gmail-এর Settings-এ ফরওয়ার্ডিং ঠিকানা, ফিল্টার ও ডেলিগেট (অন্য কাউকে অ্যাক্সেস দেওয়া) যাচাই করুন — হ্যাকাররা প্রায়ই এখানে নিজের ঠিকানা বসিয়ে রাখে।</li>\n<li>একই পাসওয়ার্ড অন্য অ্যাকাউন্টে (Facebook, ব্যাংকিং অ্যাপ ইত্যাদি) ব্যবহার করে থাকলে সেগুলোর পাসওয়ার্ডও বদলে ফেলুন।</li>\n</ul>\n<h2>৫. যে ভুলগুলো করবেন না</h2>\n<ul>\n<li>অ্যাকাউন্ট উদ্ধার করে দেওয়ার দাবি করা ব্যক্তি বা পেজকে টাকা, পাসওয়ার্ড বা কোড দেবেন না — Google এমন কোনো সার্ভিসের সঙ্গে কাজ করে না।</li>\n<li>অন্যের পাঠানো লিংক থেকে রিকভারি পেজে যাবেন না; ঠিকানা নিজে টাইপ করে ঢুকুন, নইলে ভুয়া পেজে পাসওয়ার্ড চলে যেতে পারে।</li>\n<li>বারবার ভুল তথ্য দিয়ে চেষ্টা চালিয়ে যাবেন না; প্রশ্নের উত্তর যত নির্ভুল হবে, উদ্ধারের সম্ভাবনা তত বাড়বে।</li>\n<li>দোকানে গ্রাহকের অ্যাকাউন্ট উদ্ধারের কাজ করলে নতুন পাসওয়ার্ড গ্রাহককেই বসাতে দিন এবং কাজ শেষে নিজের ডিভাইস থেকে অ্যাকাউন্টটি সাইন-আউট করে দিন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. Gmail-এর পাসওয়ার্ড ভুলে গেছি, কীভাবে ফিরে পাব?</summary><p>accounts.google.com/signin/recovery পেজে গিয়ে ইমেইল ঠিকানা দিন, Google-এর যাচাই প্রশ্নের উত্তর দিন এবং রিকভারি ফোন বা ইমেইলে আসা কোড বসিয়ে নতুন পাসওয়ার্ড সেট করুন। পুরনো পাসওয়ার্ড ফেরত পাওয়া যায় না, নতুন পাসওয়ার্ড বসাতে হয়।</p></details>\n<details><summary>২. রিকভারি নম্বরটাও বন্ধ হয়ে গেছে, তাহলে কী হবে?</summary><p>রিকভারির সময় \"Try another way\" চেপে অন্য যাচাই পদ্ধতি চেষ্টা করুন এবং শেষ মনে থাকা পাসওয়ার্ডসহ সব প্রশ্নের উত্তর যতটা সম্ভব নির্ভুল দিন। পরিচিত ডিভাইস ও জায়গা থেকে চেষ্টা করলে সফল হওয়ার সম্ভাবনা বাড়ে।</p></details>\n<details><summary>৩. রিকভারি তথ্য বদলানোর পর সঙ্গে সঙ্গে কাজ করছে না কেন?</summary><p>Google জানিয়েছে, রিকভারি তথ্যের পরিবর্তন কার্যকর হতে সর্বোচ্চ ৭ দিন পর্যন্ত সময় লাগতে পারে। এই সময়ে পুরনো নম্বর বা ইমেইলেও কোড যেতে পারে, তাই কিছুদিন দুটোই সচল রাখুন।</p></details>\n<details><summary>৪. কেউ টাকা নিয়ে Gmail উদ্ধার করে দেওয়ার কথা বলছে, বিশ্বাস করব?</summary><p>না। Google স্পষ্ট জানিয়েছে তারা অ্যাকাউন্ট বা পাসওয়ার্ড উদ্ধারের দাবি করা কোনো সার্ভিসের সঙ্গে কাজ করে না এবং ফোনেও সাইন-ইন সহায়তা দেয় না। পাসওয়ার্ড বা ভেরিফিকেশন কোড কাউকে দেবেন না।</p></details>\n<details><summary>৫. অ্যাকাউন্ট ফিরে পাওয়ার পর প্রথমে কী করব?</summary><p>শক্তিশালী নতুন পাসওয়ার্ড বসান, রিকভারি ফোন ও ইমেইল হালনাগাদ করুন, 2-Step Verification চালু করে ব্যাকআপ কোড সংরক্ষণ করুন এবং অচেনা ডিভাইস থেকে সাইন-আউট করে Gmail-এর ফরওয়ার্ডিং সেটিংস যাচাই করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/facebook-account-hack-uddhar-niyom/\">Facebook অ্যাকাউন্ট হ্যাক হলে উদ্ধারের নিয়ম</a></li><li><a href=\"/blogs/google-drive-file-share-link-permission-niyom/\">Google Drive ফাইল শেয়ার ও পারমিশনের নিয়ম</a></li><li><a href=\"/blogs/google-photos-storage-full-koroniyo/\">Google Photos স্টোরেজ ফুল হলে করণীয়</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্য যাচাই করা হয়েছে ১৮ ডিসেম্বর ২০২৬। এই লেখা সাধারণ ধারণার জন্য; Google-এর অফিসিয়াল হেল্প ও রিকভারি পেজের সর্বশেষ নির্দেশনাই প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/63-gmail-account-uddhar-cover.webp", "cover_alt": "Gmail অ্যাকাউন্ট উদ্ধার গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Gmail অ্যাকাউন্ট উদ্ধার ও পাসওয়ার্ড রিসেট | Repdoc", "meta_desc": "Gmail পাসওয়ার্ড ভুলে গেলে অফিসিয়াল রিকভারি পেজ থেকে অ্যাকাউন্ট উদ্ধার, রিকভারি তথ্য সেটআপ ও 2-Step Verification চালুর নিয়ম জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "Gmail অ্যাকাউন্ট উদ্ধার, পাসওয়ার্ড রিসেট, Google অ্যাকাউন্ট রিকভারি, 2-Step Verification", "related": ["facebook-account-hack-uddhar-niyom", "google-drive-file-share-link-permission-niyom", "google-photos-storage-full-koroniyo"]}]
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
