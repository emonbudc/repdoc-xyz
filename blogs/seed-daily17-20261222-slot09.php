<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 09:00 whatsapp scam block 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot09') { http_response_code(404); exit('Not found'); }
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
[{"slug": "whatsapp-ajana-nombor-scam-block-report-niyom", "title": "WhatsApp-এ অজানা নম্বরের কল ও স্ক্যাম মেসেজ ব্লক-রিপোর্ট করার নিয়ম", "excerpt": "অজানা নম্বরের স্ক্যাম মেসেজ চেনা, ব্লক ও রিপোর্টের ধাপ, অজানা কল সাইলেন্ট করা, প্রাইভেসি সেটিংস এবং PIN/OTP চাইলে করণীয়।", "content_html": "<p>অজানা বিদেশি নম্বর থেকে WhatsApp-এ হঠাৎ মেসেজ — “ভুয়া চাকরি”, “লটারি জিতেছেন”, “অ্যাকাউন্ট বন্ধ হয়ে যাবে” — কিংবা বারবার অজানা নম্বরের কল। এসবের বেশিরভাগই প্রতারণার ফাঁদ। ভালো খবর হলো, WhatsApp-এর ভেতরেই <strong>ব্লক, রিপোর্ট, অজানা কল সাইলেন্ট ও প্রাইভেসি সেটিংস</strong> আছে; ঠিকমতো চালু করলে এসব বিরক্তি অনেকটাই থামানো যায়। এই গাইডে অজানা নম্বর চেনার উপায়, ব্লক-রিপোর্টের ধাপ এবং টাকা বা PIN/OTP চাইলে করণীয় সাজানো হয়েছে। WhatsApp-এর অন্যান্য সুবিধা জানতে দেখুন: <a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a>।</p>\n<h2>স্ক্যাম মেসেজ চেনার উপায়</h2>\n<ul>\n<li><strong>অজানা বা বিদেশি নম্বর</strong> থেকে আসা মেসেজ, যেখানে প্রেরক আপনার পরিচিত নন এবং কোনো সাধারণ গ্রুপও নেই।</li>\n<li>অস্বাভাবিক লোভনীয় প্রস্তাব — সহজে বেশি টাকা, লটারি/পুরস্কার, কম পরিশ্রমে চাকরি, বিনিয়োগে নিশ্চিত লাভ।</li>\n<li>তাড়াহুড়া তৈরি করা — “এখনই ক্লিক করুন”, “আজই শেষ সুযোগ”, “অ্যাকাউন্ট বন্ধ হয়ে যাবে” জাতীয় চাপ।</li>\n<li>অপরিচিত <strong>লিংকে ক্লিক</strong> করতে, অ্যাপ ডাউনলোড করতে বা ব্যক্তিগত তথ্য দিতে বলা।</li>\n<li>নিজেকে ব্যাংক, মোবাইল ব্যাংকিং, সরকারি অফিস বা পরিচিত কারো নামে পরিচয় দেওয়া — কিন্তু নম্বরটি অজানা।</li>\n</ul>\n<p>এমন মেসেজ পেলে উত্তর দেওয়ার আগে থামুন। লিংকে ক্লিক করবেন না, ছবি/ফাইল ডাউনলোড করবেন না, আর কোনোভাবেই টাকা পাঠাবেন না।</p>\n<h2>অজানা নম্বর ব্লক ও রিপোর্ট করার ধাপ</h2>\n<ol>\n<li>ওই চ্যাটটি খুলুন এবং ওপরে <strong>নম্বর/নামের ওপর ট্যাপ</strong> করে প্রোফাইল তথ্যে যান।</li>\n<li>নিচে স্ক্রল করে <strong>Block</strong> অপশনে ট্যাপ করুন। স্প্যাম বা প্রতারণামূলক মনে হলে <strong>Report</strong> (বা Block and report / Report and block) বেছে নিন।</li>\n<li>রিপোর্ট করলে WhatsApp ওই প্রেরকের <strong>শেষ সর্বোচ্চ পাঁচটি মেসেজ</strong> (কল হয়ে থাকলে শেষ কলগুলোর সাধারণ তথ্য) পায়; প্রেরককে রিপোর্টের কথা জানানো হয় না।</li>\n<li>ব্লক করার পর ওই নম্বর থেকে আর মেসেজ, কল বা স্ট্যাটাস আসবে না। চাইলে পরে <strong>Settings &gt; Privacy &gt; Blocked</strong> থেকে আনব্লক করা যায়।</li>\n</ol>\n<p>শুধু রিপোর্ট করে ব্লক না করলে ওই নম্বর থেকে মেসেজ আসা বন্ধ হবে না — তাই স্ক্যাম মনে হলে <strong>রিপোর্টের সঙ্গে ব্লকও</strong> করুন। নতুন নম্বর থেকে আবার এলে প্রতিটি নম্বর আলাদাভাবে ব্লক-রিপোর্ট করতে হবে।</p>\n<h2>অজানা নম্বরের কল সাইলেন্ট করা</h2>\n<ol>\n<li>WhatsApp-এর <strong>Settings &gt; Privacy &gt; Calls</strong>-এ যান।</li>\n<li><strong>Silence unknown callers</strong> অপশনটি চালু করুন।</li>\n</ol>\n<p>এরপর পরিচিত তালিকায় (contacts) নেই এমন নম্বরের কল রিং হবে না; কলটি কল তালিকা ও নোটিফিকেশনে দেখা যাবে, যাতে দরকারি কল হলে পরে নিজে যোগাযোগ করতে পারেন। মনে রাখুন, এতে কল পুরোপুরি বন্ধ হয় না — শুধু শব্দ বন্ধ থাকে।</p>\n<h2>প্রাইভেসি সেটিংস শক্ত করুন</h2>\n<ul>\n<li><strong>Settings &gt; Privacy</strong>-তে গিয়ে Last seen, Profile photo, About ও Status <strong>My contacts</strong> বা <strong>Nobody</strong> করে দিন — অজানা নম্বর আপনার ছবি ও তথ্য দেখতে পাবে না।</li>\n<li><strong>Groups</strong> সেটিংসে কারা আপনাকে গ্রুপে যোগ করতে পারবে তা <strong>My contacts</strong> করে রাখুন — অজানা গ্রুপে যোগ করে স্ক্যাম ছড়ানো ঠেকবে। নিজের চ্যানেল নিয়ে জানতে দেখুন: <a href=\"/blogs/whatsapp-channel-khola-niyom/\">WhatsApp চ্যানেল খোলার নিয়ম</a>।</li>\n<li><strong>Privacy &gt; Advanced</strong>-এ <strong>Block unknown account messages</strong> চালু করা যায়; এটি অজানা অ্যাকাউন্ট থেকে অস্বাভাবিক বেশি পরিমাণে মেসেজ এলে সেগুলো আটকে দেয় — সব অজানা মেসেজ বন্ধ করে না।</li>\n<li><strong>Two-step verification</strong> চালু রাখুন (Settings &gt; Account), যাতে কেউ আপনার নম্বর দিয়ে অ্যাকাউন্ট দখল করতে না পারে।</li>\n</ul>\n<h2>টাকা বা PIN/OTP চাইলে করণীয়</h2>\n<ul>\n<li>কেউ নিজেকে ব্যাংক/মোবাইল ব্যাংকিং/সরকারি অফিসের লোক পরিচয় দিয়ে <strong>PIN, OTP বা পাসওয়ার্ড</strong> চাইলে কখনোই দেবেন না — প্রকৃত প্রতিষ্ঠান এগুলো চায় না।</li>\n<li>“আপনার অ্যাকাউন্টে ভুলে টাকা গেছে, ফেরত পাঠান” বা “ফি পাঠালে পুরস্কার পাবেন” — এসব পরিচিত প্রতারণা; টাকা পাঠানোর আগে অফিসিয়াল নম্বরে নিজে ফোন করে যাচাই করুন।</li>\n<li>পরিচিত কারো নামে টাকা চাইলে অন্য মাধ্যমে (সরাসরি কল করে) সেই ব্যক্তির সঙ্গে নিশ্চিত হোন — ছবি ও নাম নকল করা সহজ।</li>\n<li>ইতিমধ্যে টাকা পাঠিয়ে ফেললে দ্রুত সংশ্লিষ্ট ব্যাংক/মোবাইল ব্যাংকিংয়ের অফিসিয়াল হেল্পলাইনে জানান এবং প্রয়োজনে থানায় অভিযোগ করুন; চ্যাটের স্ক্রিনশট ও নম্বর সংরক্ষণ করুন। অ্যাকাউন্ট নিরাপদ রাখার আরও নিয়ম: <a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ-নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. অজানা নম্বর ব্লক করলে সে কি বুঝতে পারবে?</summary><p>WhatsApp সরাসরি জানায় না। তবে আপনার লাস্ট সিন, অনলাইন অবস্থা, প্রোফাইল ছবি ও স্ট্যাটাস সে আর দেখতে পাবে না এবং মেসেজে টিক চিহ্নের ধরন দেখে অনুমান করতে পারে।</p></details>\n<details><summary>২. রিপোর্ট করলে WhatsApp কী তথ্য পায়?</summary><p>ওই প্রেরকের পাঠানো শেষ সর্বোচ্চ পাঁচটি মেসেজ এবং কল হয়ে থাকলে শেষ কলগুলোর সাধারণ তথ্য (কে কল করেছে, কতক্ষণ) WhatsApp পায়। প্রেরককে রিপোর্টের কথা জানানো হয় না।</p></details>\n<details><summary>৩. Silence unknown callers চালু করলে কি সব অজানা কল বন্ধ হয়ে যাবে?</summary><p>না, কল আসবে কিন্তু রিং হবে না; কল তালিকা ও নোটিফিকেশনে দেখা যাবে। পরিচিত তালিকায় থাকা নম্বরের কল স্বাভাবিকভাবেই বাজবে।</p></details>\n<details><summary>৪. ব্লক করা নম্বর নতুন নম্বর থেকে আবার মেসেজ দিলে কী করব?</summary><p>প্রতিটি নতুন নম্বর আলাদাভাবে ব্লক ও রিপোর্ট করুন। পাশাপাশি প্রাইভেসি সেটিংস My contacts করে রাখলে অজানা নম্বর আপনার ছবি-তথ্য দেখতে পাবে না।</p></details>\n<details><summary>৫. কেউ PIN/OTP চাইলে কী করব?</summary><p>কখনোই দেবেন না। ব্যাংক, মোবাইল ব্যাংকিং বা কোনো সরকারি অফিস ফোন/মেসেজে PIN বা OTP চায় না। চ্যাটটি ব্লক-রিপোর্ট করুন এবং প্রয়োজনে অফিসিয়াল নম্বরে নিজে ফোন করে যাচাই করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a></li><li><a href=\"/blogs/whatsapp-channel-khola-niyom/\">WhatsApp চ্যানেল খোলার নিয়ম</a></li><li><a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ-নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: WhatsApp-এর অফিসিয়াল হেল্প সেন্টার (faq.whatsapp.com) — ব্লক ও রিপোর্ট, প্রাইভেসি সেটিংস এবং অজানা অ্যাকাউন্টের মেসেজ ব্লক সংক্রান্ত নির্দেশিকা; ২২ ডিসেম্বর ২০২৬ যাচাই করা। অ্যাপের সংস্করণভেদে মেনুর নাম ও অবস্থান সামান্য বদলাতে পারে।</em></p>\n", "cover_image": "blogs/uploads/119-whatsapp-scam-block-cover.webp", "cover_alt": "WhatsApp স্ক্যাম ব্লক গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "WhatsApp স্ক্যাম মেসেজ ব্লক ও রিপোর্টের নিয়ম | Repdoc", "meta_desc": "WhatsApp-এ অজানা নম্বরের কল ও স্ক্যাম মেসেজ ব্লক-রিপোর্ট করার ধাপ, Silence unknown callers, প্রাইভেসি সেটিংস ও PIN/OTP প্রতারণা থেকে বাঁচার উপায় জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "WhatsApp, স্ক্যাম, ব্লক, রিপোর্ট, প্রাইভেসি, অজানা নম্বর", "related": ["whatsapp-notun-feature-bebohar-niyom", "whatsapp-channel-khola-niyom", "bkash-nagad-account-nirapod-rakhar-niyom"]}]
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
