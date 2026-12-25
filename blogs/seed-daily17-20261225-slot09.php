<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 09:00 whatsapp status privacy 2026-12-25. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1225-slot09') { http_response_code(404); exit('Not found'); }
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
[{"slug": "whatsapp-status-privacy-setting-niyom", "title": "WhatsApp স্ট্যাটাস প্রাইভেসি সেটিং করার নিয়ম", "excerpt": "WhatsApp স্ট্যাটাস কারা দেখবেন তা ঠিক করুন: My contacts except দিয়ে নির্দিষ্টজনকে বাদ, Only share with দিয়ে শুধু নির্দিষ্টজনকে দেখানো, প্রোফাইল ছবি ও লাস্ট সিন প্রাইভেসি এবং ব্লক-রিপোর্টের পার্থক্য।", "content_html": "<p>WhatsApp স্ট্যাটাস ডিফল্টভাবে <strong>আপনার সব কন্টাক্ট</strong> দেখতে পান — পরিবার, অফিসের সহকর্মী, দোকানের কাস্টমার সবাই একই তালিকায়। কিন্তু <strong>Status Privacy</strong> সেটিং দিয়ে ঠিক করা যায় কারা দেখবেন: নির্দিষ্ট কয়েকজনকে <strong>বাদ</strong> দেওয়া যায়, আবার শুধু <strong>নির্দিষ্ট কয়েকজনকেই</strong> দেখানো যায়। এই গাইডে স্ট্যাটাস প্রাইভেসির অপশন, ধাপে ধাপে সেটিং, প্রোফাইল ছবি ও লাস্ট সিন প্রাইভেসি এবং ব্লক ও রিপোর্টের পার্থক্য — WhatsApp-এর অফিসিয়াল হেল্প সেন্টারের তথ্য অনুযায়ী সাজানো হয়েছে। মেনুর নাম অ্যাপের সংস্করণভেদে সামান্য বদলাতে পারে।</p>\n<h2>স্ট্যাটাস প্রাইভেসির অপশনগুলো</h2>\n<ul>\n<li><strong>My contacts:</strong> আপনার সব কন্টাক্ট স্ট্যাটাস দেখতে পাবেন। এটি ডিফল্ট সেটিং।</li>\n<li><strong>My contacts except…:</strong> সব কন্টাক্ট দেখতে পাবেন, শুধু আপনার বেছে দেওয়া নির্দিষ্ট ব্যক্তিরা বাদ। অফিসের বস বা নির্দিষ্ট আত্মীয়কে লুকাতে চাইলে এটাই সহজ পথ।</li>\n<li><strong>Only share with…:</strong> শুধু বেছে দেওয়া নির্দিষ্ট কন্টাক্টরাই দেখতে পাবেন, বাকি কেউ নয়। ঘনিষ্ঠ কয়েকজনের জন্য পোস্ট করলে এটি ব্যবহার করুন।</li>\n<li><strong>Close friends:</strong> ঘনিষ্ঠদের আলাদা তালিকা; তাঁরা স্ট্যাটাসের চারপাশে বেগুনি রিং, অডিয়েন্সের নাম ও ইমোজি দেখতে পাবেন, কিন্তু তালিকায় আর কে আছে তা জানতে পারবেন না। এই অপশন সবার অ্যাপে নাও থাকতে পারে।</li>\n</ul>\n<h2>স্ট্যাটাস প্রাইভেসি সেট করার ধাপ</h2>\n<ol>\n<li>WhatsApp খুলে <strong>Updates</strong> ট্যাবে যান।</li>\n<li>মেনু (তিন ডট/প্রাইভেসি আইকন) থেকে <strong>Status Privacy</strong> বেছে নিন। খুঁজে না পেলে <strong>Settings &gt; Privacy &gt; Status</strong> পথে যান।</li>\n<li>উপরের অপশনগুলোর একটি বেছে নিন; <strong>My contacts except…</strong> বা <strong>Only share with…</strong> বেছে নিলে কন্টাক্টের তালিকা থেকে নাম টিক দিয়ে সেভ করুন।</li>\n<li>চাইলে <strong>Allow sharing</strong> চালু রাখতে পারেন — যাঁরা স্ট্যাটাস দেখতে পাচ্ছেন, তাঁরা তা রিশেয়ার/ফরোয়ার্ড করতে পারবেন। Facebook/Instagram Story-তে স্বয়ংক্রিয় শেয়ারের অপশনও এখানেই থাকে; দরকার না হলে বন্ধ রাখুন।</li>\n</ol>\n<p><strong>গুরুত্বপূর্ণ:</strong> প্রাইভেসি সেটিং বদলালে <strong>আগে দেওয়া স্ট্যাটাসে</strong> তা প্রযোজ্য হয় না — পুরনো স্ট্যাটাস আগের অডিয়েন্সই দেখতে পাবেন। ভুল অডিয়েন্সে গিয়ে থাকলে স্ট্যাটাসটি মুছে, সেটিং ঠিক করে আবার দিন। আরও WhatsApp ফিচার জানতে: <a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a>।</p>\n<h2>মেনশন ও গ্রুপ স্ট্যাটাসে সতর্কতা</h2>\n<ul>\n<li>স্ট্যাটাসে কাউকে <strong>মেনশন</strong> করলে তিনি অডিয়েন্সে না থাকলেও স্ট্যাটাসটি দেখতে পাবেন; গ্রুপ মেনশন করলে <strong>গ্রুপের সব সদস্য</strong> দেখতে পাবেন। মেনশন করা ব্যক্তি/গ্রুপ স্ট্যাটাসটি নিজেদের অডিয়েন্সের কাছে রিশেয়ারও করতে পারেন — তবে রিশেয়ারে আপনার নাম, প্রোফাইল তথ্য বা নম্বর দেখা যায় না।</li>\n<li><strong>গ্রুপে স্ট্যাটাস</strong> পোস্ট করলে তা গ্রুপের সব সদস্যের কাছে দৃশ্যমান, আপনার স্ট্যাটাস প্রাইভেসি সেটিং যাই হোক।</li>\n<li>কেউ স্ট্যাটাস দেখার পর সেই কন্টাক্ট মুছে ফেললেও স্ট্যাটাসের মেয়াদ শেষ না হওয়া পর্যন্ত দর্শকের তালিকায় তাঁর নাম থেকে যায়।</li>\n<li><strong>Read receipts</strong> বন্ধ থাকলে কে স্ট্যাটাস দেখেছেন তা আপনি দেখতে পাবেন না; আবার অন্যের read receipts বন্ধ থাকলে তিনিও আপনার দর্শক-তালিকায় নাও আসতে পারেন।</li>\n</ul>\n<h2>প্রোফাইল ছবি ও লাস্ট সিন প্রাইভেসি</h2>\n<ol>\n<li><strong>Settings &gt; Privacy</strong>-তে যান।</li>\n<li><strong>Profile photo</strong>-তে বেছে নিন: <strong>Everyone</strong> (সবাই), <strong>My contacts</strong>, <strong>My contacts except…</strong> অথবা <strong>Nobody</strong> (কেউ নয়)। ডিফল্টভাবে প্রোফাইল ছবি যেকোনো ব্যবহারকারী দেখতে পান — অজানা নম্বর থেকে লুকাতে চাইলে My contacts বা Nobody করুন।</li>\n<li><strong>Last seen and online</strong>-এও একই ধরনের অপশন থেকে বেছে নিন কারা শেষ কখন অনলাইন ছিলেন তা দেখতে পাবেন। ডিফল্টভাবে স্ট্যাটাস, About ও লাস্ট সিন কন্টাক্টরা দেখতে পান।</li>\n<li>একই Privacy পর্দায় <strong>About</strong>, গ্রুপে কে যোগ করতে পারবেন, অজানা কলারদের নীরব করা (Silence unknown callers) ও ব্লক করা কন্টাক্টের তালিকাও পাবেন। একবারে সব যাচাই করতে <strong>Privacy Checkup</strong> ব্যবহার করা যায়।</li>\n</ol>\n<h2>ব্লক ও রিপোর্টের পার্থক্য</h2>\n<ul>\n<li><strong>ব্লক:</strong> কাউকে ব্লক করলে তাঁর মেসেজ, কল ও স্ট্যাটাস আপডেট আপনি আর পাবেন না; আপনার লাস্ট সিন, অনলাইন অবস্থা, স্ট্যাটাস আপডেট ও প্রোফাইল ছবির পরিবর্তনও তিনি দেখতে পাবেন না। শুধু স্ট্যাটাস লুকাতে চাইলে ব্লক না করে <strong>My contacts except…</strong>-ই যথেষ্ট — ব্লক আরও কড়া ব্যবস্থা।</li>\n<li><strong>রিপোর্ট:</strong> স্প্যাম, প্রতারণা বা হয়রানির ক্ষেত্রে রিপোর্ট করলে বিষয়টি WhatsApp-এর কাছে যায় এবং অ্যাকাউন্টের বিরুদ্ধে ব্যবস্থা হতে পারে। অজানা নম্বরের স্ক্যামে কী করবেন জানতে: <a href=\"/blogs/whatsapp-ajana-nombor-scam-block-report-niyom/\">WhatsApp-এ অজানা নম্বরের স্ক্যামে ব্লক ও রিপোর্টের নিয়ম</a>।</li>\n<li>চ্যানেল চালালে তার প্রাইভেসি আলাদা বিষয়: <a href=\"/blogs/whatsapp-channel-khola-niyom/\">WhatsApp চ্যানেল খোলার নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. নির্দিষ্ট একজনকে স্ট্যাটাস দেখানো বন্ধ করব কীভাবে?</summary><p>Updates ট্যাব থেকে Status Privacy-তে গিয়ে My contacts except… বেছে সেই ব্যক্তিকে টিক দিয়ে সেভ করুন। তিনি বাকি সবকিছু আগের মতোই পাবেন, শুধু আপনার নতুন স্ট্যাটাস দেখতে পাবেন না।</p></details>\n<details><summary>২. সেটিং বদলালে আগের স্ট্যাটাসও লুকিয়ে যাবে কি?</summary><p>না। WhatsApp জানায়, প্রাইভেসি সেটিংয়ের পরিবর্তন আগে শেয়ার করা স্ট্যাটাসে প্রযোজ্য হয় না। দরকার হলে স্ট্যাটাসটি মুছে সেটিং ঠিক করে আবার দিন।</p></details>\n<details><summary>৩. Only share with… আর My contacts except…-এর পার্থক্য কী?</summary><p>Only share with…-এ শুধু বেছে দেওয়া কয়েকজনই দেখতে পান; My contacts except…-এ বেছে দেওয়া কয়েকজন বাদে সব কন্টাক্ট দেখতে পান। ঘনিষ্ঠ ছোট তালিকা হলে প্রথমটি, কয়েকজনকে লুকাতে হলে দ্বিতীয়টি সুবিধাজনক।</p></details>\n<details><summary>৪. প্রোফাইল ছবি অজানা নম্বর থেকে লুকাব কীভাবে?</summary><p>Settings &gt; Privacy &gt; Profile photo-তে My contacts বা Nobody বেছে নিন। ডিফল্টভাবে প্রোফাইল ছবি সবাই দেখতে পান, তাই এই সেটিং বদলানো জরুরি হতে পারে।</p></details>\n<details><summary>৫. ব্লক করলে কি তিনি আমার স্ট্যাটাস দেখতে পাবেন?</summary><p>না। ব্লক করা ব্যক্তি আপনার স্ট্যাটাস আপডেট, লাস্ট সিন, অনলাইন অবস্থা ও প্রোফাইল ছবির পরিবর্তন দেখতে পান না; তাঁর মেসেজ-কলও আপনার কাছে আসে না।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a></li><li><a href=\"/blogs/whatsapp-channel-khola-niyom/\">WhatsApp চ্যানেল খোলার নিয়ম</a></li><li><a href=\"/blogs/whatsapp-ajana-nombor-scam-block-report-niyom/\">WhatsApp-এ অজানা নম্বরের স্ক্যামে ব্লক ও রিপোর্টের নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: WhatsApp হেল্প সেন্টার — How to manage status privacy (faq.whatsapp.com/502161774931737) এবং About reporting and blocking on WhatsApp (faq.whatsapp.com/414631957536067); ২৫ ডিসেম্বর ২০২৬ যাচাই করা। মেনুর নাম ও অপশন অ্যাপের সংস্করণ ও প্ল্যাটফর্মভেদে বদলাতে পারে; নিজের অ্যাপের Privacy পর্দায় দেখানো অপশনই চূড়ান্ত।</em></p>\n", "cover_image": "blogs/uploads/170-whatsapp-status-privacy-cover.webp", "cover_alt": "WhatsApp স্ট্যাটাস প্রাইভেসি গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "WhatsApp স্ট্যাটাস প্রাইভেসি সেটিং করার নিয়ম | Repdoc", "meta_desc": "WhatsApp স্ট্যাটাস নির্দিষ্ট ব্যক্তির কাছ থেকে লুকানো বা শুধু নির্দিষ্টজনকে দেখানোর নিয়ম, প্রোফাইল ছবি ও লাস্ট সিন প্রাইভেসি এবং ব্লক ও রিপোর্টের পার্থক্য জানুন।", "official_topic": "whatsapp", "related_tool_label": "", "related_tool_url": "", "tags": "WhatsApp স্ট্যাটাস, স্ট্যাটাস প্রাইভেসি, প্রোফাইল ছবি প্রাইভেসি, লাস্ট সিন, ব্লক রিপোর্ট", "related": ["whatsapp-notun-feature-bebohar-niyom", "whatsapp-channel-khola-niyom", "whatsapp-ajana-nombor-scam-block-report-niyom"]}]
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
