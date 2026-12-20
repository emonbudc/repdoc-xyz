<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 18:00 hariye jawa phone 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot18') { http_response_code(404); exit('Not found'); }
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
[{"slug": "hariye-jawa-phone-khuje-pawar-niyom", "title": "হারিয়ে যাওয়া ফোন খুঁজে পাওয়ার নিয়ম (Find My Device)", "excerpt": "অ্যান্ড্রয়েড ফোন হারালে Google Find Hub দিয়ে লোকেশন দেখা, শব্দ বাজানো, লক ও মুছে ফেলার ধাপ এবং সিম-অ্যাকাউন্ট সুরক্ষা ও জিডির করণীয়।", "content_html": "<p>ফোন হারালে বা চুরি হলে প্রথম কাজ আতঙ্ক নয় — দ্রুত <strong>লোকেশন দেখা ও ফোন লক করা</strong>। অ্যান্ড্রয়েড ফোনে Google-এর <strong>Find Hub</strong> (আগের নাম Find My Device) দিয়ে অন্য ফোন বা কম্পিউটার থেকে হারানো ফোনের অবস্থান দেখা, শব্দ বাজানো, লক করা, এমনকি সব তথ্য মুছে ফেলা যায়। এই গাইডে আগে থেকে চালু রাখার সেটিং, হারানোর পরের ধাপ এবং সিম ও অ্যাকাউন্ট সুরক্ষার করণীয় সাজানো হয়েছে।</p>\n<h2>আগে থেকে যা চালু রাখবেন</h2>\n<ul>\n<li>ফোনে নিজের <strong>Google অ্যাকাউন্টে সাইন-ইন</strong> থাকলে Find Hub সাধারণত নিজে থেকেই চালু থাকে; তবু Settings থেকে Google / Security অংশে Find Hub বা Find My Device অপশনটি চালু আছে কিনা যাচাই করুন (ব্র্যান্ডভেদে মেনুর নাম বদলাতে পারে)।</li>\n<li><strong>Location (অবস্থান)</strong> চালু রাখুন এবং স্ক্রিন লকে PIN, প্যাটার্ন বা পাসওয়ার্ড দিন — লক ছাড়া ফোন পেলেই যে কেউ সব অ্যাকাউন্টে ঢুকতে পারবে।</li>\n<li>মোবাইল ডেটা বা Wi-Fi সংযোগ থাকলে লোকেশন সবচেয়ে নির্ভুল আসে; ফোন বন্ধ বা অফলাইন থাকলে শেষ জানা অবস্থান দেখাতে পারে।</li>\n</ul>\n<h2>হারানোর পর লোকেশন দেখার ধাপ</h2>\n<ol>\n<li>অন্য ফোনে <strong>Find Hub</strong> অ্যাপ খুলুন, অথবা কম্পিউটার/অন্য ফোনের ব্রাউজারে <strong>android.com/find</strong> ঠিকানায় যান।</li>\n<li>হারানো ফোনে যে Google অ্যাকাউন্ট ছিল, সেটি দিয়ে সাইন-ইন করুন। বন্ধুর ফোন থেকে হলে অতিথি (guest) হিসেবে সাইন-ইনের অপশনও থাকে।</li>\n<li>তালিকা থেকে হারানো ফোনটি বেছে নিন; প্রয়োজনে ফোনের স্ক্রিন লক PIN বা Google পাসওয়ার্ড চাইতে পারে।</li>\n<li>মানচিত্রে ফোনের অবস্থান দেখুন। কাছাকাছি থাকলে দিকনির্দেশ (directions) অনুসরণ করুন; তবে অপরিচিত বা ঝুঁকিপূর্ণ জায়গায় নিজে না গিয়ে পুলিশের সাহায্য নিন।</li>\n</ol>\n<h2>শব্দ বাজানো, লক ও মুছে ফেলা</h2>\n<ul>\n<li><strong>Play sound:</strong> ফোন সাইলেন্ট বা ভাইব্রেশনে থাকলেও পূর্ণ শব্দে প্রায় ৫ মিনিট বাজবে — ঘরের ভেতর কোথাও পড়ে থাকলে খুঁজে পেতে কাজে লাগে।</li>\n<li><strong>Mark as lost:</strong> ফোন PIN/প্যাটার্ন/পাসওয়ার্ড দিয়ে লক হয়ে যাবে; লক স্ক্রিনে যোগাযোগের নম্বর ও বার্তা দেখানো যায়, যাতে সৎ কেউ পেলে ফেরত দিতে পারেন।</li>\n<li><strong>Factory reset (সব মুছে ফেলা):</strong> ফেরত পাওয়ার আশা না থাকলে শেষ উপায় হিসেবে ব্যবহার করুন। এতে ফোনের তথ্য স্থায়ীভাবে মুছে যায় (মেমোরি কার্ডের তথ্য নাও মুছতে পারে) এবং মুছে ফেলার পর Find Hub দিয়ে আর ফোনটির অবস্থান দেখা যাবে না। ফোন ফিরে পেলে আবার চালু করতে Google অ্যাকাউন্টের পাসওয়ার্ড লাগবে।</li>\n</ul>\n<h2>সিম ও অ্যাকাউন্ট সুরক্ষা</h2>\n<ul>\n<li>অপারেটরের কাস্টমার কেয়ারে কল করে <strong>সিম বন্ধ (ব্লক)</strong> করতে বলুন, যাতে আপনার নম্বরে OTP বা কল অন্য কেউ ব্যবহার করতে না পারে; পরে একই নম্বরের সিম আবার তোলা যায়। নিজের নামে কয়টি সিম আছে যাচাই করতে দেখুন: <a href=\"/blogs/nijer-name-koyti-sim-nibondhito-jachai/\">নিজের নামে কয়টি সিম নিবন্ধিত যাচাইয়ের নিয়ম</a>।</li>\n<li>গুরুত্বপূর্ণ অ্যাকাউন্টের <strong>পাসওয়ার্ড বদলান</strong> ও দুই ধাপের যাচাই (2-step verification) চালু করুন। Google অ্যাকাউন্টে ঢুকতে সমস্যা হলে দেখুন: <a href=\"/blogs/gmail-account-uddhar-password-reset-niyom/\">জিমেইল অ্যাকাউন্ট উদ্ধার ও পাসওয়ার্ড রিসেটের নিয়ম</a>।</li>\n<li>ফেসবুকসহ সামাজিক অ্যাকাউন্টে অন্য ডিভাইস থেকে লগআউট করে দিন; সন্দেহ হলে দেখুন: <a href=\"/blogs/facebook-account-hack-uddhar-niyom/\">ফেসবুক অ্যাকাউন্ট হ্যাক হলে উদ্ধারের নিয়ম</a>।</li>\n<li>মোবাইল ব্যাংকিং অ্যাপ থাকলে সংশ্লিষ্ট প্রতিষ্ঠানের হেল্পলাইনে জানিয়ে অ্যাকাউন্টে সতর্কতা/ব্লক চাইুন। কেউ ফোন ফেরতের নামে PIN, OTP বা অগ্রিম টাকা চাইলে দেবেন না — Repdoc বা কোনো প্রতিষ্ঠানের কেউ আপনার PIN বা OTP চাইবে না।</li>\n</ul>\n<h2>পুলিশে জিডি ও আইএমইআই</h2>\n<p>চুরি হলে নিকটস্থ থানায় <strong>সাধারণ ডায়েরি (জিডি)</strong> করুন; ফোনের <strong>IMEI নম্বর</strong> (বাক্স/ক্রয়ের কাগজে থাকে), মডেল ও কেনার প্রমাণ সঙ্গে নিন। জিডির কপি সিম পুনরায় তোলা ও বীমা/অফিসিয়াল কাজে লাগতে পারে। ফোনের শেষ অবস্থান জানা থাকলে তা পুলিশকে জানান, নিজে ঝুঁকি নিয়ে উদ্ধারে যাবেন না।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ফোন বন্ধ থাকলে কি লোকেশন দেখা যাবে?</summary><p>সরাসরি লাইভ লোকেশন দেখা যাবে না, তবে শেষ জানা অবস্থান দেখাতে পারে। ফোন আবার চালু ও অনলাইন হলে লক বা মুছে ফেলার নির্দেশ কার্যকর হতে পারে।</p></details>\n<details><summary>২. Find Hub আগে চালু না থাকলে কী হবে?</summary><p>Google অ্যাকাউন্টে সাইন-ইন থাকলে এটি সাধারণত নিজে থেকেই চালু থাকে। একেবারেই চালু না থাকলে দূর থেকে লোকেশন পাওয়া যাবে না; তখন সিম ব্লক, পাসওয়ার্ড বদল ও জিডিই মূল করণীয়।</p></details>\n<details><summary>৩. সাইলেন্ট থাকলেও কি শব্দ বাজবে?</summary><p>হ্যাঁ, Play sound দিলে ফোন সাইলেন্ট বা ভাইব্রেশনে থাকলেও পূর্ণ শব্দে প্রায় ৫ মিনিট বাজে।</p></details>\n<details><summary>৪. সব মুছে ফেললে কি আর খোঁজা যাবে?</summary><p>না, factory reset-এর পর ফোন Find Hub-এ আর দেখা যাবে না। তাই এটি একেবারে শেষ উপায়; আগে লক করে অপেক্ষা করুন।</p></details>\n<details><summary>৫. আইফোন হারালে কী করব?</summary><p>আইফোনের জন্য Apple-এর Find My সেবা ব্যবহার করতে হয় — অন্য Apple ডিভাইস বা iCloud ওয়েবসাইট থেকে লোকেশন দেখা ও Lost Mode চালু করা যায়।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/gmail-account-uddhar-password-reset-niyom/\">জিমেইল অ্যাকাউন্ট উদ্ধার ও পাসওয়ার্ড রিসেটের নিয়ম</a></li><li><a href=\"/blogs/facebook-account-hack-uddhar-niyom/\">ফেসবুক অ্যাকাউন্ট হ্যাক হলে উদ্ধারের নিয়ম</a></li><li><a href=\"/blogs/nijer-name-koyti-sim-nibondhito-jachai/\">নিজের নামে কয়টি সিম নিবন্ধিত যাচাইয়ের নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Google-এর অফিসিয়াল হেল্প — হারানো অ্যান্ড্রয়েড ডিভাইস খোঁজা, সুরক্ষিত করা বা মুছে ফেলা (<a href=\"https://support.google.com/accounts/answer/6160491?hl=en\">support.google.com</a>), লাইভ যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬। অ্যাপের সংস্করণ ও ব্র্যান্ডভেদে মেনুর নাম বদলাতে পারে; চূড়ান্ত নির্দেশনার জন্য অফিসিয়াল হেল্প পেজ দেখুন।</em></p>\n", "cover_image": "blogs/uploads/94-hariye-jawa-phone-cover.webp", "cover_alt": "হারানো ফোন খুঁজুন গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "হারিয়ে যাওয়া ফোন খুঁজে পাওয়ার নিয়ম | Repdoc", "meta_desc": "Find My Device (Find Hub) দিয়ে হারানো অ্যান্ড্রয়েড ফোনের লোকেশন, লক ও মুছে ফেলার নিয়ম, সিম ব্লক ও পুলিশে জিডির করণীয় জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "হারানো ফোন, Find My Device, Find Hub, ফোন চুরি, অ্যান্ড্রয়েড", "related": ["gmail-account-uddhar-password-reset-niyom", "facebook-account-hack-uddhar-niyom", "nijer-name-koyti-sim-nibondhito-jachai"]}]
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
