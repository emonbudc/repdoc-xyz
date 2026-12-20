<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 16:00 bkash agent account 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot16') { http_response_code(404); exit('Not found'); }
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
[{"slug": "bkash-agent-account-kholar-niyom", "title": "বিকাশ এজেন্ট অ্যাকাউন্ট খোলার নিয়ম ও যোগ্যতা", "excerpt": "দোকান থেকে বিকাশ এজেন্ট হতে কারা পারবেন, কী কী কাগজপত্র লাগে, আবেদনের ধাপ এবং প্রতারণা থেকে বাঁচার সতর্কতা জানুন।", "content_html": "<p>দোকান থেকে <strong>বিকাশ এজেন্ট</strong> হিসেবে ক্যাশ ইন (গ্রাহকের অ্যাকাউন্টে টাকা জমা) ও ক্যাশ আউট (গ্রাহকের নগদ টাকা তোলা) সেবা দিতে চাইলে ব্যক্তিগত বিকাশ অ্যাকাউন্ট দিয়ে হবে না — আলাদা <strong>এজেন্ট অ্যাকাউন্ট</strong> লাগে, যা বিকাশের অনুমোদন ও চুক্তির মাধ্যমে চালু হয়। এই গাইডে কারা আবেদন করতে পারবেন, সাধারণত কী কী কাগজপত্র লাগে, আবেদনের ধাপ এবং প্রতারণা থেকে বাঁচার সতর্কতা সাজিয়ে দেওয়া হয়েছে। মনে রাখবেন, এলাকায় নতুন এজেন্ট নেওয়া হবে কি না তা চাহিদা ও বিকাশের সিদ্ধান্তের ওপর নির্ভর করে — আবেদন করলেই অনুমোদন নিশ্চিত নয়।</p>\n<h2>কারা বিকাশ এজেন্ট হতে পারবেন</h2>\n<ul>\n<li><strong>প্রাপ্তবয়স্ক বাংলাদেশি নাগরিক</strong> বৈধ জাতীয় পরিচয়পত্রসহ।</li>\n<li><strong>স্থায়ী দোকান বা ব্যবসার জায়গা</strong> থাকতে হবে, যেখানে গ্রাহক সহজে এসে লেনদেন করতে পারেন; বাসা থেকে এজেন্ট ব্যবসা চালানো যায় না।</li>\n<li>ব্যবসার নামে <strong>হালনাগাদ ট্রেড লাইসেন্স</strong> — মেয়াদোত্তীর্ণ লাইসেন্সে আবেদন আটকে যেতে পারে। ট্রেড লাইসেন্স না থাকলে আগে দেখুন: <a href=\"/blogs/trade-license-online-korar-niyom/\">ট্রেড লাইসেন্স অনলাইনে করার নিয়ম</a>।</li>\n<li>এজেন্ট লেনদেনের জন্য নিজের নামে নিবন্ধিত <strong>আলাদা মোবাইল সিম</strong>; ব্যক্তিগত বিকাশ নম্বর এজেন্ট অ্যাকাউন্ট হিসেবে ব্যবহার করা যায় না।</li>\n<li>লেনদেন চালানোর মতো <strong>পুঁজি</strong>: ক্যাশ আউটের জন্য দোকানে নগদ টাকা এবং ক্যাশ ইনের জন্য এজেন্ট ওয়ালেটে ই-মানি — দুই দিকেই টাকা রাখতে হয়। কত পুঁজি লাগবে তা এলাকা ও লেনদেনের চাপ অনুযায়ী বদলায়, তাই নির্দিষ্ট অঙ্ক ধরে এগোবেন না; ডিস্ট্রিবিউটরের কাছ থেকে জেনে নিন।</li>\n</ul>\n<h2>প্রয়োজনীয় কাগজপত্র</h2>\n<p>সাধারণত যেসব কাগজপত্র চাওয়া হয়:</p>\n<ul>\n<li>হালনাগাদ ট্রেড লাইসেন্সের কপি</li>\n<li>মালিকের জাতীয় পরিচয়পত্রের (NID) কপি</li>\n<li>পাসপোর্ট সাইজের ছবি</li>\n<li>দোকানের ঠিকানা ও ব্যবসার তথ্য</li>\n<li>এজেন্ট সিমের নম্বর (নিজের NID-তে নিবন্ধিত)</li>\n<li>কোনো কোনো ক্ষেত্রে ই-টিআইএন (e-TIN) সার্টিফিকেট, নমিনির কাগজপত্র বা ব্যাংক অ্যাকাউন্টের তথ্যও চাওয়া হতে পারে</li>\n</ul>\n<p>কাগজপত্রের চূড়ান্ত তালিকা এলাকা ও সময়ভেদে বদলাতে পারে। আবেদনের আগে এলাকার অনুমোদিত বিকাশ ডিস্ট্রিবিউটর বা বিকাশ হেল্পলাইন <strong>১৬২৪৭</strong>-এ ফোন করে তালিকাটি নিশ্চিত হয়ে নিন।</p>\n<h2>আবেদনের ধাপ</h2>\n<ol>\n<li><strong>আবেদন করুন:</strong> বিকাশের অফিসিয়াল ওয়েবসাইট <a href=\"https://www.bkash.com\" rel=\"noopener\">bkash.com</a>-এর মাধ্যমে এজেন্ট হওয়ার আগ্রহ জানান, অথবা সরাসরি এলাকার অনুমোদিত বিকাশ ডিস্ট্রিবিউটর অফিসে যোগাযোগ করুন।</li>\n<li><strong>কাগজপত্র জমা দিন:</strong> ট্রেড লাইসেন্স, NID, ছবি ও এজেন্ট সিমের তথ্য জমা দিন।</li>\n<li><strong>যাচাই:</strong> বিকাশ বা ডিস্ট্রিবিউটরের প্রতিনিধি দোকান পরিদর্শন করে তথ্য ও জায়গা যাচাই করেন; এলাকায় নতুন এজেন্টের প্রয়োজন আছে কি না, তাও এই ধাপে দেখা হয়।</li>\n<li><strong>চুক্তি ও অ্যাকাউন্ট চালু:</strong> অনুমোদন পেলে চুক্তিপত্রে সই করে এজেন্ট অ্যাকাউন্ট (এজেন্ট সিম) চালু করা হয় এবং এজেন্ট অ্যাপ ব্যবহারের নির্দেশনা দেওয়া হয়।</li>\n<li><strong>লেনদেন শুরু:</strong> এজেন্ট ওয়ালেটে ই-মানি ও দোকানে নগদ টাকা রেখে ক্যাশ ইন-ক্যাশ আউট সেবা শুরু করুন। দোকানটি গ্রাহকের কাছে সহজে খুঁজে পাওয়ার জন্য <a href=\"/blogs/google-maps-dokan-jog-korar-niyom/\">গুগল ম্যাপে দোকান যোগ করার নিয়ম</a>ও কাজে লাগতে পারে।</li>\n</ol>\n<h2>কমিশন ও খরচ নিয়ে সতর্কতা</h2>\n<p>এজেন্টের আয় আসে ক্যাশ ইন ও ক্যাশ আউটসহ বিভিন্ন লেনদেনের কমিশন থেকে। কমিশনের হার ও শর্ত বিকাশ নির্ধারণ করে এবং সময়ে সময়ে বদলাতে পারে — ইন্টারনেটে ঘুরে বেড়ানো পুরনো হার বা মাসিক আয়ের হিসাব ধরে সিদ্ধান্ত নেবেন না। চুক্তির আগে ডিস্ট্রিবিউটরের কাছ থেকে বর্তমান কমিশন কাঠামো, ই-মানি নেওয়ার পদ্ধতি এবং কোনো জামানত বা ফি থাকলে তার লিখিত তথ্য জেনে নিন।</p>\n<h2>প্রতারণা থেকে সাবধান</h2>\n<ul>\n<li>“এজেন্টশিপ পাইয়ে দেব” বলে কেউ <strong>অগ্রিম টাকা</strong> চাইলে সেটি প্রতারণা হতে পারে — টাকা দেওয়ার আগে হেল্পলাইন ১৬২৪৭-এ যাচাই করুন। আবেদন শুধু অফিসিয়াল ওয়েবসাইট বা অনুমোদিত ডিস্ট্রিবিউটরের মাধ্যমে করুন।</li>\n<li>বিকাশ কখনো ফোন, মেসেজ বা সোশ্যাল মিডিয়ায় আপনার <strong>PIN বা OTP</strong> চায় না। “অ্যাকাউন্ট আপডেট করতে হবে” বা “ভুল করে টাকা পাঠিয়েছি, ফেরত দিন” — এমন ফোনে PIN/OTP দেবেন না, টাকাও ফেরত পাঠাবেন না; নিজে হেল্পলাইনে যাচাই করুন।</li>\n<li>অন্যের নামে নিবন্ধিত এজেন্ট সিম কেনা বা ভাড়া নেওয়া ঝুঁকিপূর্ণ ও নিয়মবহির্ভূত — ওই সিমে প্রতারণা হলে আইনি দায় আপনার ওপরও আসতে পারে।</li>\n<li>নিজের ব্যক্তিগত অ্যাকাউন্টের নিরাপত্তার নিয়মগুলোও মেনে চলুন: <a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ-নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ব্যক্তিগত বিকাশ নম্বর দিয়ে এজেন্ট ব্যবসা করা যাবে কি?</summary><p>না। এজেন্ট লেনদেনের জন্য আলাদা এজেন্ট অ্যাকাউন্ট (এজেন্ট সিম) লাগে, যা বিকাশের অনুমোদন ও চুক্তির মাধ্যমে চালু হয়।</p></details>\n<details><summary>২. দোকান ছাড়া বাসা থেকে এজেন্ট হওয়া যাবে কি?</summary><p>সাধারণত না। স্থায়ী দোকান বা ব্যবসার জায়গা ও হালনাগাদ ট্রেড লাইসেন্স লাগে, এবং প্রতিনিধি দোকান যাচাই করেন।</p></details>\n<details><summary>৩. আবেদন কোথায় করব?</summary><p>বিকাশের অফিসিয়াল ওয়েবসাইট bkash.com-এর মাধ্যমে আগ্রহ জানানো যায়, অথবা এলাকার অনুমোদিত বিকাশ ডিস্ট্রিবিউটর অফিসে যোগাযোগ করা যায়। সন্দেহ হলে হেল্পলাইন ১৬২৪৭-এ যাচাই করুন।</p></details>\n<details><summary>৪. কত টাকা পুঁজি লাগবে?</summary><p>নির্দিষ্ট অঙ্ক সবার জন্য এক নয়। ক্যাশ আউটের জন্য নগদ টাকা ও ক্যাশ ইনের জন্য ই-মানি — দুটোই লাগে; প্রয়োজন এলাকার লেনদেনের চাপ অনুযায়ী বদলায়। ডিস্ট্রিবিউটরের কাছ থেকে জেনে নিন।</p></details>\n<details><summary>৫. কেউ এজেন্টশিপের জন্য অগ্রিম টাকা চাইলে কী করব?</summary><p>টাকা দেবেন না। এটি প্রতারণা হতে পারে। বিকাশ হেল্পলাইন ১৬২৪৭-এ ফোন করে যাচাই করুন এবং শুধু অফিসিয়াল মাধ্যমেই আবেদন করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ-নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a></li><li><a href=\"/blogs/trade-license-online-korar-niyom/\">ট্রেড লাইসেন্স অনলাইনে করার নিয়ম</a></li><li><a href=\"/blogs/google-maps-dokan-jog-korar-niyom/\">গুগল ম্যাপে দোকান যোগ করার নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: বিকাশের অফিসিয়াল ওয়েবসাইট (<a href=\"https://www.bkash.com\" rel=\"noopener\">bkash.com</a>), বিকাশ Security Tips পেজ (<a href=\"https://www.bkash.com/en/page/security-tips\" rel=\"noopener\">bkash.com/en/page/security-tips</a>) ও হেল্পলাইন ১৬২৪৭, লাইভ যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬। এজেন্ট নেওয়ার শর্ত, কাগজপত্রের তালিকা ও কমিশন কাঠামো বিকাশ যেকোনো সময় বদলাতে পারে — আবেদনের আগে ডিস্ট্রিবিউটর বা হেল্পলাইন থেকে চূড়ান্ত তথ্য নিশ্চিত করুন।</em></p>\n", "cover_image": "blogs/uploads/92-bkash-agent-cover.webp", "cover_alt": "বিকাশ এজেন্ট অ্যাকাউন্ট গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "বিকাশ এজেন্ট অ্যাকাউন্ট খোলার নিয়ম | Repdoc", "meta_desc": "বিকাশ এজেন্ট হওয়ার যোগ্যতা, ট্রেড লাইসেন্সসহ প্রয়োজনীয় কাগজপত্র, আবেদনের ধাপ ও প্রতারণা সতর্কতা জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "বিকাশ এজেন্ট, এজেন্ট অ্যাকাউন্ট, বিকাশ এজেন্টশিপ, ক্যাশ ইন ক্যাশ আউট", "related": ["bkash-nagad-account-nirapod-rakhar-niyom", "trade-license-online-korar-niyom", "google-maps-dokan-jog-korar-niyom"]}]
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
