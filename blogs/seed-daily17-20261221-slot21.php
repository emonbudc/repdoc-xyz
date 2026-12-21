<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 21:00 google 2-step verification 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot21') { http_response_code(404); exit('Not found'); }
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
[{"slug": "google-account-2-step-verification-chalu", "title": "Google অ্যাকাউন্টে 2-Step Verification চালু করার নিয়ম", "excerpt": "Google অ্যাকাউন্টে 2-Step Verification চালু করার ধাপ, Google প্রম্পট/Authenticator/SMS কোড বাছাই, ব্যাকআপ কোড সংরক্ষণ ও ফোন হারালে করণীয় জানুন।", "content_html": "<p>শুধু পাসওয়ার্ড জানলেই কেউ আপনার <strong>Google অ্যাকাউন্টে</strong> (Gmail, Google Drive, YouTube, Google Photos) ঢুকে যেতে পারে — পাসওয়ার্ড ফাঁস হলেই বিপদ। <strong>2-Step Verification</strong> চালু থাকলে পাসওয়ার্ডের পর আরও একটি ধাপ (ফোনে প্রম্পট, কোড বা পাসকি) লাগে, ফলে পাসওয়ার্ড চুরি হলেও অ্যাকাউন্টে ঢোকা অনেক কঠিন হয়ে যায়। Google-এর অফিসিয়াল হেল্প অনুযায়ী এটি পাসওয়ার্ড চুরির ক্ষেত্রে বাড়তি সুরক্ষার স্তর যোগ করে। এই গাইডে <strong>চালু করার ধাপ, কোন দ্বিতীয় ধাপ বাছবেন, ব্যাকআপ কোড সংরক্ষণ এবং ফোন হারালে করণীয়</strong> সাজানো হয়েছে। অ্যাকাউন্টে ঢুকতে না পারলে দেখুন: <a href=\"/blogs/gmail-account-uddhar-password-reset-niyom/\">Gmail অ্যাকাউন্ট উদ্ধার ও পাসওয়ার্ড রিসেটের নিয়ম</a>।</p>\n<h2>2-Step Verification কী, কেন চালু করবেন</h2>\n<ul>\n<li>চালু থাকলে সাইন ইন করতে লাগে <strong>পাসওয়ার্ড + দ্বিতীয় ধাপ</strong>, অথবা <strong>পাসকি (passkey)</strong> — পাসকি দিয়ে ঢুকলে দ্বিতীয় ধাপ আলাদা করে লাগে না, কারণ ডিভাইসটি আপনার কাছেই আছে তা যাচাই হয়ে যায়।</li>\n<li>দ্বিতীয় ধাপ হিসেবে Google নিজে ঠিক করে কোন যাচাইটি চাইবে — সহজে সাইন ইন ও হ্যাকার ঠেকানো, দুটোই বিবেচনা করে।</li>\n<li>একই সুরক্ষা Facebook-এর জন্যও জরুরি: <a href=\"/blogs/facebook-account-hack-uddhar-niyom/\">Facebook অ্যাকাউন্ট হ্যাক হলে উদ্ধারের নিয়ম</a>। টাকাপয়সার অ্যাকাউন্টের ক্ষেত্রে: <a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ/নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a>।</li>\n</ul>\n<h2>ধাপে ধাপে চালু করার নিয়ম</h2>\n<ol>\n<li>ব্রাউজারে <strong>myaccount.google.com</strong> খুলে নিজের Google অ্যাকাউন্টে সাইন ইন করুন (মোবাইলে Gmail অ্যাপের প্রোফাইল ছবি → <strong>Manage your Google Account</strong> থেকেও যাওয়া যায়)।</li>\n<li><strong>Security &amp; sign-in</strong> (কোনো কোনো অ্যাকাউন্টে শুধু <strong>Security</strong>) অংশে যান।</li>\n<li><strong>How you sign in to Google</strong> অংশে <strong>Turn on 2-Step Verification</strong> বেছে নিন।</li>\n<li>পর্দায় দেখানো ধাপগুলো অনুসরণ করুন — পাসওয়ার্ড আবার চাইতে পারে, তারপর দ্বিতীয় ধাপ (সাধারণত ফোনে Google প্রম্পট বা মোবাইল নম্বর) সেট করে চালু সম্পন্ন করুন।</li>\n<li>অফিস/স্কুলের দেওয়া অ্যাকাউন্ট হলে এই ধাপগুলো কাজ নাও করতে পারে — সেক্ষেত্রে Google-এর পরামর্শ অনুযায়ী অ্যাডমিনিস্ট্রেটরের সঙ্গে যোগাযোগ করুন।</li>\n</ol>\n<p><strong>খেয়াল রাখুন:</strong> নতুন মোবাইল নম্বর যোগ করলে Google সেই নম্বরকে বিশ্বাস করতে <strong>সর্বোচ্চ ৭ দিন</strong> পর্যন্ত সময় নিতে পারে — অন্য কেউ নম্বর যোগ করে থাকলে এই সময়ের মধ্যে আপনি অ্যাকাউন্ট সুরক্ষিত করার সুযোগ পান।</p>\n<h2>কোন দ্বিতীয় ধাপ বাছবেন</h2>\n<ul>\n<li><strong>Google প্রম্পট (সুপারিশকৃত):</strong> সাইন ইন করা ফোনে নোটিফিকেশন আসে — নিজে চেষ্টা করে থাকলে <strong>Yes</strong>, না করে থাকলে <strong>No</strong> চাপুন। কোড টাইপের চেয়ে সহজ এবং SIM swap জাতীয় ফোন-নম্বরভিত্তিক হ্যাক থেকে তুলনামূলক নিরাপদ। বাড়তি সুরক্ষায় PIN বা অন্য নিশ্চিতকরণও চাইতে পারে।</li>\n<li><strong>Authenticator অ্যাপ:</strong> Google Authenticator বা একই ধরনের কোড-তৈরির অ্যাপ — ইন্টারনেট/মোবাইল নেটওয়ার্ক না থাকলেও একবারের কোড পাওয়া যায়, সাইন ইন পর্দায় সেই কোড বসাতে হয়।</li>\n<li><strong>SMS/কলের কোড:</strong> আগে দেওয়া নম্বরে ৬ অঙ্কের কোড আসে। কাজ করে, তবে Google-এর মতে টেক্সট/কলের কোড ফোন-নম্বরভিত্তিক হ্যাকের ঝুঁকিতে থাকে — সম্ভব হলে প্রম্পট বা Authenticator ব্যবহার করুন।</li>\n<li><strong>পাসকি / সিকিউরিটি কী:</strong> ফিঙ্গারপ্রিন্ট, ফেস স্ক্যান বা ডিভাইসের স্ক্রিন লক দিয়ে সাইন ইন; ফিশিং থেকে সবচেয়ে বেশি সুরক্ষা দেয়।</li>\n<li><strong>ব্যাকআপ কোড:</strong> ফোন হারালে ব্যবহারের জন্য ৮ অঙ্কের একবার-ব্যবহারযোগ্য কোডের সেট — নিচে বিস্তারিত।</li>\n</ul>\n<h2>ব্যাকআপ কোড তৈরি করে নিরাপদে রাখুন</h2>\n<ol>\n<li>2-Step Verification সেটিংসে <strong>Backup codes</strong> অংশ থেকে কোডের সেট তৈরি করুন।</li>\n<li>কোডগুলো <strong>প্রিন্ট করে বা ডাউনলোড করে নিরাপদ জায়গায়</strong> রাখুন — শুধু ফোনেই রাখবেন না, ফোন হারালে সেগুলোও হারাবে।</li>\n<li>প্রতিটি কোড <strong>একবারই</strong> ব্যবহার করা যায়। নতুন সেট তৈরি করলে পুরনো কোডগুলো আর কাজ করবে না — তাই নতুন সেটও একইভাবে সংরক্ষণ করুন।</li>\n<li>ব্যাকআপ কোড <strong>কাউকে দেবেন না</strong>। Advanced Protection Program-এ থাকলে ব্যাকআপ কোড ডাউনলোড করা যায় না।</li>\n</ol>\n<h2>ফোন হারালে বা কোড না এলে</h2>\n<ul>\n<li>সাইন ইন পর্দায় <strong>Try another way</strong> বেছে অন্য পদ্ধতি (ব্যাকআপ কোড, Authenticator, অন্য সাইন ইন করা ডিভাইসে প্রম্পট) ব্যবহার করুন।</li>\n<li>নতুন ফোন/নম্বর নিলে 2-Step Verification সেটিংসে গিয়ে নম্বর ও ডিভাইস হালনাগাদ করুন; পুরনো নম্বর আর ব্যবহার না করলে সেটি সরিয়ে দিন।</li>\n<li>নিজের নিয়মিত ব্যবহৃত, অন্যের সঙ্গে ভাগ না করা ডিভাইসে “Don't ask again on this device” টিক দিলে প্রতিবার দ্বিতীয় ধাপ চাইবে না — <strong>শেয়ার করা/অন্যের কম্পিউটারে এই টিক কখনো দেবেন না</strong>।</li>\n</ul>\n<h2>সতর্কতা: কোড কাউকে দেবেন না</h2>\n<ul>\n<li>যাচাই কোড <strong>কারও সঙ্গে শেয়ার করবেন না</strong> — প্রতারকরা কোড নিয়ে অ্যাকাউন্ট দখল করতে পারে। Google কোড যাচাই করতে <strong>ফোন করে না</strong>।</li>\n<li>নিজে সাইন ইন না করে ফোনে প্রম্পট এলে <strong>No</strong> চাপুন এবং পাসওয়ার্ড বদলে ফেলুন — কেউ আপনার পাসওয়ার্ড জেনে ঢোকার চেষ্টা করছে হতে পারে।</li>\n<li>কেউ নিজেকে Google/ব্যাংক/বিকাশের লোক পরিচয় দিয়ে কোড, PIN বা OTP চাইলে দেবেন না।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. 2-Step Verification চালু করলে প্রতিবার কি কোড লাগবে?</summary><p>পাসওয়ার্ড দিয়ে সাইন ইন করলে দ্বিতীয় ধাপ লাগবে। তবে নিজের নিয়মিত ডিভাইসে “Don't ask again on this device” টিক দিলে সেই ডিভাইসে প্রতিবার চাইবে না। পাসকি দিয়ে ঢুকলে আলাদা দ্বিতীয় ধাপ লাগে না।</p></details>\n<details><summary>২. কোন দ্বিতীয় ধাপ সবচেয়ে ভালো?</summary><p>Google প্রম্পট সুপারিশ করে — ট্যাপ করলেই হয় এবং SIM swap জাতীয় হ্যাক থেকে তুলনামূলক নিরাপদ। পাসকি/সিকিউরিটি কী ফিশিং থেকে সবচেয়ে বেশি সুরক্ষা দেয়; Authenticator অফলাইনেও কাজ করে।</p></details>\n<details><summary>৩. ফোন হারিয়ে গেলে অ্যাকাউন্টে ঢুকব কীভাবে?</summary><p>আগে থেকে তৈরি ব্যাকআপ কোড দিয়ে দ্বিতীয় ধাপ সম্পন্ন করা যায়, অথবা সাইন ইন পর্দায় Try another way বেছে অন্য পদ্ধতি ব্যবহার করুন। তাই ব্যাকআপ কোড প্রিন্ট/ডাউনলোড করে ফোনের বাইরে নিরাপদে রাখুন।</p></details>\n<details><summary>৪. SMS কোড কি নিরাপদ?</summary><p>কোড না থাকার চেয়ে ভালো, তবে Google-এর মতে টেক্সট/কলের কোড ফোন-নম্বরভিত্তিক হ্যাকের ঝুঁকিতে থাকে। সম্ভব হলে Google প্রম্পট, Authenticator বা পাসকি ব্যবহার করুন।</p></details>\n<details><summary>৫. অফিস বা স্কুলের অ্যাকাউন্টে চালু করা যাচ্ছে না কেন?</summary><p>কর্মক্ষেত্র/স্কুলের অ্যাকাউন্টে এই ধাপগুলো কাজ নাও করতে পারে, কারণ সেটিংস প্রতিষ্ঠান নিয়ন্ত্রণ করে। Google-এর পরামর্শ অনুযায়ী অ্যাডমিনিস্ট্রেটরের সঙ্গে যোগাযোগ করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/gmail-account-uddhar-password-reset-niyom/\">Gmail অ্যাকাউন্ট উদ্ধার ও পাসওয়ার্ড রিসেটের নিয়ম</a></li><li><a href=\"/blogs/facebook-account-hack-uddhar-niyom/\">Facebook অ্যাকাউন্ট হ্যাক হলে উদ্ধারের নিয়ম</a></li><li><a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ/নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Google অফিসিয়াল হেল্প — <a href=\"https://support.google.com/accounts/answer/185839?hl=en&amp;co=GENIE.Platform%3DDesktop\">Turn on 2-Step Verification</a> (চালু করার ধাপ, Google প্রম্পট, Authenticator, SMS/কল কোড, ব্যাকআপ কোড, ৭ দিনের নম্বর-বিশ্বাসের নিয়ম); যাচাই করা হয়েছে ২১ ডিসেম্বর ২০২৬। সেটিংসের নাম/অপশন অ্যাকাউন্টভেদে কিছুটা আলাদা হতে পারে — পর্দায় দেখানো নির্দেশনাই চূড়ান্ত।</em></p>", "cover_image": "blogs/uploads/114-google-2step-cover.webp", "cover_alt": "Google অ্যাকাউন্টে 2-Step Verification চালু করার গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Google 2-Step Verification চালু করার নিয়ম | Repdoc", "meta_desc": "Google অ্যাকাউন্টে 2-Step Verification চালু করার নিয়ম: Security সেটিংসের ধাপ, প্রম্পট/Authenticator বাছাই, ব্যাকআপ কোড ও ফোন হারালে করণীয়।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "Google অ্যাকাউন্ট, 2-Step Verification, Gmail নিরাপত্তা, Authenticator, ব্যাকআপ কোড", "related": ["gmail-account-uddhar-password-reset-niyom", "facebook-account-hack-uddhar-niyom", "bkash-nagad-account-nirapod-rakhar-niyom"]}]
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
