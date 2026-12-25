<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 12:00 telegram account 2026-12-25. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1225-slot12') { http_response_code(404); exit('Not found'); }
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
[{"slug": "telegram-account-khola-nirapotta-niyom", "title": "Telegram অ্যাকাউন্ট খোলা ও নিরাপদ রাখার নিয়ম", "excerpt": "Telegram অ্যাকাউন্ট খোলার ধাপ, টু-স্টেপ ভেরিফিকেশন ও প্রাইভেসি সেটিং এবং ভুয়া চ্যানেলের প্রতারণা চেনার উপায় — Telegram-এর অফিসিয়াল FAQ অনুযায়ী।", "content_html": "<p>চাকরির খবর, পড়াশোনার নোট আর বিভিন্ন চ্যানেলের আপডেট পেতে এখন অনেকেই Telegram ব্যবহার করছেন। কিন্তু অ্যাকাউন্ট খোলার পর নিরাপত্তা সেটিং ঠিক না থাকলে ভুয়া চ্যানেলের প্রতারণা, এমনকি অ্যাকাউন্ট হাতছাড়া হওয়ার ঝুঁকিও থাকে। Telegram-এর অফিসিয়াল FAQ অনুযায়ী অ্যাকাউন্ট মূলত মোবাইল নম্বরভিত্তিক, আর লগইন কোডের পাশাপাশি আলাদা পাসওয়ার্ড (টু-স্টেপ ভেরিফিকেশন) চালু রাখাই অ্যাকাউন্ট সুরক্ষার প্রধান উপায়। এই গাইডে অ্যাকাউন্ট খোলার ধাপ, ইউজারনেম ও প্রাইভেসি সেটিং, টু-স্টেপ ভেরিফিকেশন চালু করা এবং ভুয়া চ্যানেল চেনার উপায় দেওয়া হয়েছে।</p>\n<h2>Telegram অ্যাকাউন্ট খোলার ধাপ</h2>\n<ol>\n<li><strong>অফিসিয়াল অ্যাপ নামান:</strong> Google Play Store বা App Store থেকে Telegram অ্যাপ ইনস্টল করুন। অজানা ওয়েবসাইট থেকে APK নামাবেন না — ভুয়া অ্যাপে লগইন তথ্য চুরি হতে পারে।</li>\n<li><strong>মোবাইল নম্বর দিন:</strong> অ্যাপ খুলে নিজের সচল মোবাইল নম্বর দিন। প্রতিটি মোবাইল নম্বরের জন্য আলাদা অ্যাকাউন্ট হয় — নম্বর বদলালে সেটিংস থেকে নম্বর পরিবর্তন করা যায়, অ্যাকাউন্টের চ্যাট ও কন্টাক্ট থেকে যায় (Telegram FAQ)।</li>\n<li><strong>লগইন কোড বসান:</strong> নম্বরে আসা কোডটি অ্যাপে বসান। এই কোড শুধু আপনার নিজের লগইনের জন্য — <strong>কাউকে কোড দেবেন না</strong>, পরিচিত কেউ চাইলেও না।</li>\n<li><strong>নাম ও ছবি সেট করুন:</strong> নিজের নাম লিখুন; চাইলে প্রোফাইল ছবি দিন। এরপর নিচের নিরাপত্তা সেটিংগুলো একে একে চালু করুন।</li>\n</ol>\n<h2>টু-স্টেপ ভেরিফিকেশন চালু করুন (সবচেয়ে জরুরি)</h2>\n<p>শুধু SMS কোডের ওপর নির্ভর করলে কোড কোনোভাবে অন্যের হাতে গেলেই অ্যাকাউন্ট খুলে ফেলা যায়। Telegram-এর অফিসিয়াল FAQ-তে বলা হয়েছে, বাড়তি সুরক্ষার জন্য আলাদা পাসওয়ার্ড চালু করা উচিত:</p>\n<ol>\n<li><strong>Settings &gt; Privacy and Security &gt; 2-Step Verification</strong>-এ যান।</li>\n<li>শক্তিশালী একটি পাসওয়ার্ড সেট করুন — অন্য কোথাও ব্যবহার করা পাসওয়ার্ড দেবেন না। চালু হলে নতুন ডিভাইসে লগইনে <strong>SMS কোড ও পাসওয়ার্ড দুটোই</strong> লাগবে।</li>\n<li><strong>রিকভারি ইমেইল</strong> যোগ করুন — পাসওয়ার্ড ভুলে গেলে এই ইমেইল দিয়েই অ্যাক্সেস ফেরত পাওয়া যাবে। সেই ইমেইল অ্যাকাউন্টেও শক্তিশালী পাসওয়ার্ড ও টু-স্টেপ ভেরিফিকেশন চালু রাখুন (Telegram FAQ)।</li>\n<li>একই <strong>Privacy and Security</strong> মেনু থেকে অ্যাপের জন্য <strong>প্যাসকোড লক</strong>-ও চালু রাখুন, যাতে আনলক করা ফোন অন্যের হাতে গেলেও চ্যাট পড়া না যায়।</li>\n</ol>\n<h2>ইউজারনেম ও প্রাইভেসি সেটিং</h2>\n<ul>\n<li><strong>ইউজারনেম:</strong> ইউজারনেম সেট করলে নম্বর না জানিয়েই অন্যরা আপনাকে খুঁজে মেসেজ করতে পারবেন। তবে ইউজারনেম থাকলে অপরিচিতরাও সহজে মেসেজ পাঠাতে পারেন — প্রয়োজন না হলে ইউজারনেম না রাখাই ভালো।</li>\n<li><strong>মোবাইল নম্বর কারা দেখবেন:</strong> ডিফল্টভাবে আপনার নম্বর শুধু যাদের আপনি কন্টাক্টে যোগ করেছেন তারাই দেখতে পান। <strong>Settings &gt; Privacy and Security &gt; Phone Number</strong> থেকে এটি আরও সীমিত করা যায়। তবে যারা আগেই আপনার নম্বর সেভ করে রেখেছেন, তারা নম্বর দেখতেই পাবেন (Telegram FAQ)।</li>\n<li><strong>লাস্ট সিন ও প্রোফাইল ছবি:</strong> একই Privacy and Security মেনু থেকে Last Seen ও প্রোফাইল ছবি কারা দেখবেন, তা সীমিত করে রাখুন।</li>\n</ul>\n<h2>ভুয়া চ্যানেল ও প্রতারণা চেনার উপায়</h2>\n<ul>\n<li><strong>কোড চাওয়া মানেই প্রতারণা:</strong> Telegram স্পষ্ট জানিয়েছে — তারা কখনো আপনার টু-স্টেপ ভেরিফিকেশন পাসওয়ার্ড বা কোনো ভেরিফিকেশন কোড চাইবে না। কেউ কোড চাইলে, সে নিজেকে Telegram-এর লোক বা পরিচিত বন্ধু বললেও, কোড দেবেন না।</li>\n<li><strong>ভুয়া চাকরি/লটারি চ্যানেল:</strong> সরকারি চাকরি বা ভর্তির খবর পেতে চ্যানেলের পোস্টের ওপর ভরসা না করে সংশ্লিষ্ট প্রতিষ্ঠানের অফিসিয়াল ওয়েবসাইটে বিজ্ঞপ্তি যাচাই করুন। আবেদনের নামে টাকা বা ব্যক্তিগত তথ্য চাইলে সতর্ক হোন।</li>\n<li><strong>অচেনা লিংক:</strong> ভোট দেওয়া, পুরস্কার পাওয়া বা অ্যাকাউন্ট যাচাইয়ের নামে পাঠানো লিংকে নম্বর ও কোড বসাবেন না — এভাবেই অ্যাকাউন্ট হাতছাড়া হয়।</li>\n<li><strong>সার্ভিস নোটিফিকেশন চেনা:</strong> Telegram-এর অফিসিয়াল সার্ভিস নোটিফিকেশন আসে ভেরিফায়েড 'Telegram' চ্যাট থেকে; একই নামের অন্য চ্যাট থেকে কোড চাওয়া হলে তা ভুয়া।</li>\n</ul>\n<h2>সাধারণ ভুল যেগুলো এড়াবেন</h2>\n<ul>\n<li><strong>কোড শেয়ার করা:</strong> পরিচিতের অ্যাকাউন্ট হ্যাক হয়ে সেই অ্যাকাউন্ট থেকে কোড চাওয়া হতে পারে — কোড কারও সঙ্গে শেয়ার করবেন না।</li>\n<li><strong>রিকভারি ইমেইল না দেওয়া:</strong> টু-স্টেপ পাসওয়ার্ড ভুলে গেলে রিকভারি ইমেইল ছাড়া অ্যাকাউন্ট ফেরত পাওয়া কঠিন হয়ে যায়।</li>\n<li>অ্যাকাউন্টের নিরাপত্তা নিয়ে আরও পড়ুন: <a href=\"/blogs/google-account-2-step-verification-chalu/\">Google অ্যাকাউন্টে টু-স্টেপ ভেরিফিকেশন চালু করার নিয়ম</a> ও <a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ-নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. Telegram অ্যাকাউন্ট খুলতে কী লাগে?</summary><p>একটি সচল মোবাইল নম্বরই যথেষ্ট। অফিসিয়াল অ্যাপে নম্বর দিয়ে লগইন কোড বসালেই অ্যাকাউন্ট তৈরি হয়। প্রতিটি নম্বরের জন্য আলাদা অ্যাকাউন্ট হয়।</p></details>\n<details><summary>২. টু-স্টেপ ভেরিফিকেশন কোথা থেকে চালু করব?</summary><p>Settings &gt; Privacy and Security &gt; 2-Step Verification থেকে। চালু হলে নতুন ডিভাইসে লগইনে SMS কোডের পাশাপাশি আপনার সেট করা পাসওয়ার্ডও লাগবে।</p></details>\n<details><summary>৩. কেউ লগইন কোড চাইলে কী করব?</summary><p>কখনোই দেবেন না। Telegram জানিয়েছে, তারা কখনো আপনার পাসওয়ার্ড বা ভেরিফিকেশন কোড চাইবে না। কোড চাওয়া মানেই প্রতারণার চেষ্টা।</p></details>\n<details><summary>৪. মোবাইল নম্বর অপরিচিতদের কাছ থেকে লুকাব কীভাবে?</summary><p>Settings &gt; Privacy and Security &gt; Phone Number থেকে নম্বর দেখার অনুমতি সীমিত করুন। ডিফল্টভাবে শুধু আপনার যোগ করা কন্টাক্টরাই নম্বর দেখতে পান; যারা আগেই নম্বর সেভ করেছেন তারা দেখতে পাবেন।</p></details>\n<details><summary>৫. টু-স্টেপ পাসওয়ার্ড ভুলে গেলে কী হবে?</summary><p>রিকভারি ইমেইল দেওয়া থাকলে সেই ইমেইলের মাধ্যমে অ্যাক্সেস ফেরত পাওয়া যাবে। তাই পাসওয়ার্ড সেটের সময়ই রিকভারি ইমেইল যোগ করে রাখুন এবং সেই ইমেইলও সুরক্ষিত রাখুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/whatsapp-channel-khola-niyom/\">WhatsApp চ্যানেল খোলার নিয়ম</a></li><li><a href=\"/blogs/google-account-2-step-verification-chalu/\">Google অ্যাকাউন্টে টু-স্টেপ ভেরিফিকেশন</a></li><li><a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ-নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Telegram অফিসিয়াল FAQ (telegram.org/faq) — টু-স্টেপ ভেরিফিকেশন, নম্বর প্রাইভেসি ও কোড-সতর্কতা অংশ; ২৫ ডিসেম্বর ২০২৬ যাচাই করা। অ্যাপের সংস্করণভেদে মেনুর নামে সামান্য পার্থক্য থাকতে পারে।</em></p>\n", "cover_image": "blogs/uploads/173-telegram-account-cover.webp", "cover_alt": "Telegram অ্যাকাউন্ট খোলা ও নিরাপদ রাখার নিয়ম গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Telegram অ্যাকাউন্ট খোলা ও নিরাপদ রাখার নিয়ম | Repdoc", "meta_desc": "Telegram অ্যাকাউন্ট খোলা, টু-স্টেপ ভেরিফিকেশন চালু, নম্বর প্রাইভেসি ও ভুয়া চ্যানেল চেনার উপায় জানুন — অফিসিয়াল FAQ অনুযায়ী।", "official_topic": "telegram", "related_tool_label": "", "related_tool_url": "", "tags": "Telegram, টেলিগ্রাম, টু-স্টেপ ভেরিফিকেশন, অ্যাকাউন্ট নিরাপত্তা, প্রাইভেসি", "related": ["whatsapp-channel-khola-niyom", "google-account-2-step-verification-chalu", "bkash-nagad-account-nirapod-rakhar-niyom"]}]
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
