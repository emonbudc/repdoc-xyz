<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 12:00 facebook monetization joggota check niyom 2026-12-18. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1218-slot12') { http_response_code(404); exit('Not found'); }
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
[{"slug": "facebook-monetization-joggota-check-niyom", "title": "Facebook মনিটাইজেশন যোগ্যতা যাচাই করার নিয়ম: স্ট্যাটাস দেখুন নিজেই", "excerpt": "Facebook পেজ বা Professional Mode প্রোফাইলে মনিটাইজেশন স্ট্যাটাস যাচাইয়ের নিয়ম — invite-only Content Monetization, যোগ্যতার শর্ত, পলিসি ইস্যু ও পেআউট সেটআপসহ।", "content_html": "<p>Facebook পেজ বা প্রোফাইলে ভিডিও-রিলস দিয়ে আয় করা যাবে কিনা, তা যাচাই করার সঠিক জায়গা হলো Meta-র নিজের ড্যাশবোর্ড — কোনো তৃতীয় পক্ষের ওয়েবসাইট বা কারও দেওয়া লিংক নয়। বর্তমানে Facebook Content Monetization প্রোগ্রামটি <strong>invite-only</strong>, অর্থাৎ Meta নিজে যোগ্য ক্রিয়েটরদের আমন্ত্রণ পাঠায়। নিচে মোবাইল ও কম্পিউটার দুইভাবেই স্ট্যাটাস যাচাইয়ের নিয়ম, যোগ্যতার শর্ত এবং পলিসি ইস্যু থাকলে করণীয় দেওয়া হলো।</p>\n<h2>আগে জানুন: এখনকার মনিটাইজেশন ব্যবস্থা</h2>\n<p>Meta জানিয়েছে, In-stream Ads, Ads on Reels ও Performance Bonus প্রোগ্রাম ৩১ আগস্ট ২০২৫-এ বন্ধ হয়ে গেছে। এখন যোগ্য ক্রিয়েটরদের Facebook Content Monetization প্রোগ্রামে আমন্ত্রণ জানানো হয়। এই প্রোগ্রামে পাবলিক রিলস, ছবি, স্টোরি ও টেক্সট পোস্টের পারফরম্যান্সের ভিত্তিতে আয় হয় — কনটেন্টে বিজ্ঞাপন বসানোর ভিত্তিতে নয়। পুরোনো গাইডে থাকা ফলোয়ার বা ওয়াচ-টাইমের নির্দিষ্ট সংখ্যা এই প্রোগ্রামের জন্য Meta প্রকাশ করেনি, তাই সেই সংখ্যা ধরে অপেক্ষা করা ঠিক নয়।</p>\n<h2>মোবাইলে মনিটাইজেশন স্ট্যাটাস যাচাই</h2>\n<ol><li>1. Facebook অ্যাপে নিজের পেজ বা Professional Mode চালু থাকা প্রোফাইলে যান।</li><li>2. <strong>Professional dashboard</strong> (কোনো অ্যাকাউন্টে Creator Dashboard নামেও দেখাতে পারে) খুলুন।</li><li>3. <strong>Monetize / Monetization</strong> অংশে ট্যাপ করুন।</li><li>4. এখানে কোন প্রোগ্রামে আপনি যোগ্য, কোনটিতে এখনো যোগ্য নন এবং কোনো পলিসি ইস্যু আছে কিনা তা দেখা যাবে।</li><li>5. Content Monetization-এ আমন্ত্রণ পেয়ে থাকলে <strong>Get Started</strong> বাটন দেখা যাবে; সেখান থেকে শর্তাবলি মেনে Payout details দিয়ে সেটআপ সম্পন্ন করতে হয়।</li></ol>\n<h2>কম্পিউটারে Meta Business Suite দিয়ে যাচাই</h2>\n<ol><li>1. কম্পিউটারে <strong>Meta Business Suite</strong> খুলুন এবং সঠিক পেজটি বেছে নিন।</li><li>2. বাম পাশে <strong>Monetization</strong>-এ ক্লিক করুন। না দেখলে <strong>All tools</strong> থেকে Monetization বেছে নিন।</li><li>3. <strong>Status</strong> অংশে মনিটাইজেশন লঙ্ঘনের সারসংক্ষেপ দেখা যাবে।</li><li>4. <strong>View Page eligibility</strong>-তে ক্লিক করলে কোন প্রোগ্রামে যোগ্য আর কোনটিতে এখনো যোগ্য নন, তার বিস্তারিত তালিকা পাবেন। যোগ্য প্রোগ্রামের পাশে <strong>Set up</strong> বাটন থাকবে।</li></ol>\n<h2>যোগ্যতার মূল শর্ত</h2>\n<ul><li><strong>পেজ বা Professional Mode প্রোফাইল:</strong> সাধারণ ব্যক্তিগত প্রোফাইলে (Professional Mode ছাড়া) মনিটাইজেশন হয় না। প্রোফাইলে আগে Professional Mode চালু করতে হয়।</li><li><strong>আমন্ত্রণ:</strong> Content Monetization বর্তমানে invite-only। আমন্ত্রণ আসে Facebook অ্যাপ, ইমেইল, Meta Business Suite বা Professional dashboard-এর মতো অফিসিয়াল চ্যানেলে।</li><li><strong>পলিসি মেনে চলা:</strong> পেজ বা প্রোফাইলকে Meta-র Partner Monetization Policies ও Content Monetization Policies মেনে চলতে হয়। কপিরাইট লঙ্ঘন, অন্যের কনটেন্ট হুবহু তুলে দেওয়া বা ভুয়া এনগেজমেন্ট থাকলে যোগ্যতা নষ্ট হতে পারে।</li><li><strong>যোগ্য দেশ ও পেমেন্ট তথ্য:</strong> বসবাসের দেশ ও পেমেন্ট অ্যাকাউন্ট মনিটাইজেশনের জন্য যোগ্য হতে হয়; নিজের অ্যাকাউন্টের ক্ষেত্রে ড্যাশবোর্ডে দেখানো স্ট্যাটাসই চূড়ান্ত।</li><li><strong>কনটেন্টের শর্ত:</strong> রিলস কমপক্ষে ১০ সেকেন্ড ও স্টোরি কমপক্ষে ৫ সেকেন্ড হতে হয়। কোনো কনটেন্ট ৫ সেকেন্ডের কম দেখা হলে তা আয়ের জন্য যোগ্য হয় না।</li></ul>\n<h2>আমন্ত্রণ না পেলে কী করবেন</h2>\n<p>আমন্ত্রণ না পেলে ড্যাশবোর্ডের Monetization অংশ থেকে আগ্রহ প্রকাশের ফরম (interest form) পূরণ করা যায়। তবে Meta স্পষ্ট জানিয়েছে — এটি কোনো আবেদন নয় এবং ফরম পূরণ করলেই আমন্ত্রণ পাওয়া যাবে এমন নিশ্চয়তা নেই। এর মধ্যে নিজের অরিজিনাল কনটেন্ট নিয়মিত পাবলিকভাবে প্রকাশ করা, পলিসি মেনে চলা এবং অ্যাকাউন্ট সুরক্ষিত রাখাই সবচেয়ে কার্যকর প্রস্তুতি। ভিডিও এডিটের কাজ সহজ করতে আমাদের <a href=\"/blogs/capcut-mobile-video-edit-tutorial/\">মোবাইলে CapCut দিয়ে ভিডিও এডিটের টিউটোরিয়াল</a> দেখতে পারেন।</p>\n<h2>পলিসি ইস্যু থাকলে করণীয়</h2>\n<ul><li>ড্যাশবোর্ডের Status / Policy issues অংশে কোন কনটেন্ট বা কারণে ইস্যু এসেছে তা দেখুন।</li><li>কপিরাইট দাবি থাকলে সেই কনটেন্টের মালিকানা যাচাই করুন; অন্যের কনটেন্ট হলে সরিয়ে ফেলুন বা বৈধ অনুমতি থাকলে আপিল করুন।</li><li>অরিজিনাল নয় এমন কনটেন্ট বারবার প্রকাশ করলে মনিটাইজেশন সুবিধা বন্ধ হতে পারে — নিজের তৈরি বা অর্থপূর্ণভাবে সম্পাদিত কনটেন্ট প্রকাশ করুন।</li><li>অ্যাকাউন্ট হ্যাক বা সন্দেহজনক লগইন থাকলে আগে অ্যাকাউন্ট সুরক্ষিত করুন; প্রয়োজনে <a href=\"/blogs/facebook-account-hack-uddhar-niyom/\">Facebook অ্যাকাউন্ট হ্যাক হলে উদ্ধারের নিয়ম</a> গাইডটি অনুসরণ করুন।</li></ul>\n<h2>আয় তোলার সেটআপের ধারণা</h2>\n<p>আমন্ত্রণ পেয়ে সেটআপ শুরু করলে প্রথমে Terms and Conditions মেনে নিতে হয়, তারপর Payout details (পেমেন্ট পাওয়ার তথ্য) দিয়ে <strong>Complete setup</strong> করতে হয়। সেটআপ ও পেআউট অনবোর্ডিং সম্পন্ন হলেই যোগ্য কনটেন্ট থেকে আয় জমা হতে থাকে। আয়ের পরিমাণ যোগ্য ভিউ ও ওয়াচ-টাইমসহ নানা বিষয়ের ওপর নির্ভর করে এবং Meta-র হিসাব অনুযায়ী নির্ধারিত হয় — নির্দিষ্ট কোনো রেট Meta প্রকাশ করে না, তাই কারও দেওয়া আয়ের হিসাবের ওপর ভরসা করবেন না।</p>\n<h2>প্রতারণা থেকে সতর্ক থাকুন</h2>\n<p>Meta সতর্ক করেছে, আমন্ত্রণের নামে Messenger বা অন্য মাধ্যমে সন্দেহজনক লিংক পাঠানো হতে পারে। আসল আমন্ত্রণ Facebook অ্যাপ, Meta Business Suite বা Professional dashboard-এর মনিটাইজেশন অংশেই দেখা যায়। মনিটাইজেশন চালু করে দেওয়ার নামে কেউ টাকা, পাসওয়ার্ড বা OTP চাইলে দেবেন না। WhatsApp-এর নতুন সুবিধা ও নিরাপত্তা সম্পর্কে জানতে <a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a> গাইডটিও কাজে লাগবে।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. কত ফলোয়ার হলে Facebook মনিটাইজেশন পাওয়া যায়?</summary><p>বর্তমান Content Monetization প্রোগ্রামের জন্য Meta কোনো নির্দিষ্ট ফলোয়ার বা ভিউ সংখ্যা প্রকাশ করেনি। প্রোগ্রামটি invite-only; যোগ্য ক্রিয়েটরদের Meta নিজে আমন্ত্রণ পাঠায়।</p></details>\n<details><summary>২. মনিটাইজেশন স্ট্যাটাস কোথায় দেখব?</summary><p>মোবাইলে Professional dashboard-এর Monetization অংশে, আর কম্পিউটারে Meta Business Suite-এর Monetization থেকে View Page eligibility-তে ক্লিক করে স্ট্যাটাস দেখা যায়।</p></details>\n<details><summary>৩. আমন্ত্রণ না পেলে কি আবেদন করা যায়?</summary><p>ড্যাশবোর্ড থেকে আগ্রহ প্রকাশের ফরম পূরণ করা যায়, তবে Meta জানিয়েছে এটি আবেদন নয় এবং আমন্ত্রণের নিশ্চয়তা দেয় না।</p></details>\n<details><summary>৪. সাধারণ প্রোফাইলে কি মনিটাইজেশন হয়?</summary><p>না, প্রোফাইলের ক্ষেত্রে আগে Professional Mode চালু করতে হয়। পেজের ক্ষেত্রে সরাসরি পেজ থেকেই স্ট্যাটাস যাচাই করা যায়।</p></details>\n<details><summary>৫. রিলস কত সেকেন্ডের হলে আয়ের যোগ্য হয়?</summary><p>Meta-র তথ্য অনুযায়ী রিলস কমপক্ষে ১০ সেকেন্ড ও স্টোরি কমপক্ষে ৫ সেকেন্ড হতে হয়; ৫ সেকেন্ডের কম ওয়াচ-টাইম হলে তা আয়ের জন্য যোগ্য হয় না।</p></details>\n</div>\n<h2>অফিসিয়াল তথ্যসূত্র</h2>\n<ul><li><a href=\"https://www.facebook.com/business/help/1049081556813520\">Facebook Content Monetization সম্পর্কে — Meta Business Help Center</a></li><li><a href=\"https://www.facebook.com/business/help/321041698514182\">পেজ বা প্রোফাইলের মনিটাইজেশন যোগ্যতা যাচাই — Meta Business Help Center</a></li></ul>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/capcut-mobile-video-edit-tutorial/\">মোবাইলে CapCut দিয়ে ভিডিও এডিটের টিউটোরিয়াল</a></li><li><a href=\"/blogs/facebook-account-hack-uddhar-niyom/\">Facebook অ্যাকাউন্ট হ্যাক হলে উদ্ধারের নিয়ম</a></li><li><a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্য যাচাই করা হয়েছে ১৮ ডিসেম্বর ২০২৬। Meta-র প্রোগ্রাম ও ড্যাশবোর্ডের অপশন সময়ে সময়ে বদলাতে পারে; নিজের অ্যাকাউন্টের ড্যাশবোর্ডে দেখানো স্ট্যাটাসই চূড়ান্ত।</em></p>", "cover_image": "blogs/uploads/54-facebook-monetization-cover.webp", "cover_alt": "Facebook মনিটাইজেশন যোগ্যতা যাচাই করার নিয়ম গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Facebook মনিটাইজেশন যোগ্যতা যাচাই করার নিয়ম | Repdoc", "meta_desc": "Facebook মনিটাইজেশন স্ট্যাটাস যাচাই করুন Professional dashboard ও Meta Business Suite থেকে — invite-only শর্ত, পলিসি ইস্যু ও পেআউট সেটআপ জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "Facebook মনিটাইজেশন, Content Monetization, মনিটাইজেশন যোগ্যতা, Professional Mode, Meta Business Suite", "related": ["capcut-mobile-video-edit-tutorial", "facebook-account-hack-uddhar-niyom", "whatsapp-notun-feature-bebohar-niyom"]}]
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
