<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 18:00 youtube channel khola 2026-12-18. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1218-slot18') { http_response_code(404); exit('Not found'); }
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
[{"slug": "youtube-channel-khola-video-upload-niyom", "title": "YouTube চ্যানেল খোলা ও প্রথম ভিডিও আপলোডের নিয়ম", "excerpt": "Google অ্যাকাউন্ট দিয়ে YouTube চ্যানেল খোলা, নাম-হ্যান্ডেল ও প্রোফাইল সাজানো, প্রথম ভিডিও আপলোড, কপিরাইট সতর্কতা এবং মনিটাইজেশনের অফিসিয়াল শর্ত — ধাপে ধাপে সহজ গাইড।", "content_html": "<p>মোবাইল দিয়েই এখন অনেকেই YouTube চ্যানেল খুলে ভিডিও দিচ্ছেন — কেউ দোকানের পণ্যের ভিডিও, কেউ টিউটোরিয়াল, কেউ আবার এলাকার খবর। কিন্তু চ্যানেল খোলা, নাম-হ্যান্ডেল ঠিক করা, প্রথম ভিডিও আপলোড আর কপিরাইটের নিয়ম না জানলে শুরুতেই ভুল হয়ে যায়। এই গাইডে ধাপে ধাপে দেখানো হলো কীভাবে নিজের Google অ্যাকাউন্ট দিয়ে YouTube চ্যানেল খুলবেন, প্রোফাইল সাজাবেন, প্রথম ভিডিও আপলোড করবেন এবং মনিটাইজেশনের শর্ত কী — সবই YouTube-এর অফিসিয়াল হেল্প পেজ যাচাই করে।</p>\n<p>ভিডিও এডিট শিখতে আগে পড়ুন <a href=\"/blogs/capcut-mobile-video-edit-tutorial/\">মোবাইলে CapCut দিয়ে ভিডিও এডিট টিউটোরিয়াল</a>, আর Facebook-এ আয়ের শর্ত জানতে দেখুন <a href=\"/blogs/facebook-monetization-joggota-check-niyom/\">Facebook মনিটাইজেশন যোগ্যতা যাচাইয়ের নিয়ম</a>।</p>\n<h2>১. YouTube চ্যানেল খোলার ধাপ</h2>\n<p>ভিডিও আপলোড, কমেন্ট বা প্লেলিস্ট বানাতে হলে YouTube চ্যানেল থাকতেই হবে। কম্পিউটার বা মোবাইল ব্রাউজারে:</p>\n<ol>\n<li>নিজের Google অ্যাকাউন্ট দিয়ে YouTube-এ সাইন ইন করুন।</li>\n<li>প্রোফাইল ছবিতে ক্লিক করে <strong>Settings</strong>-এ যান।</li>\n<li><strong>Account</strong> অংশে <strong>Add or manage channel(s)</strong> বেছে নিন।</li>\n<li><strong>Create a channel</strong>-এ ক্লিক করুন।</li>\n<li>প্রোফাইল ছবি, চ্যানেলের নাম ও হ্যান্ডেল (@ দিয়ে শুরু হওয়া অনন্য নাম) দিন।</li>\n<li><strong>Create channel</strong> চাপলেই চ্যানেল তৈরি।</li>\n</ol>\n<p>ব্যবসা বা দোকানের নামে চ্যানেল চাইলে Brand Account দিয়ে আলাদা নামে চ্যানেল খোলা যায়, যাতে একাধিক ম্যানেজার যোগ করা যায়। অফিসিয়াল নির্দেশনা: <a href=\"https://support.google.com/youtube/answer/1646861\" rel=\"noopener\">Create a YouTube channel — YouTube Help</a>।</p>\n<h2>২. নাম, হ্যান্ডেল ও প্রোফাইল সাজানো</h2>\n<ul>\n<li><strong>নাম:</strong> ছোট, মনে রাখার মতো এবং বিষয়ের সঙ্গে মিলিয়ে রাখুন। অন্যের বিখ্যাত চ্যানেলের নাম হুবহু নকল করবেন না।</li>\n<li><strong>হ্যান্ডেল:</strong> @চিহ্নসহ অনন্য ঠিকানা; দর্শক এই হ্যান্ডেল দিয়েই চ্যানেল খুঁজে পাবেন, তাই সহজ বানান বেছে নিন।</li>\n<li><strong>প্রোফাইল ছবি ও ব্যানার:</strong> পরিষ্কার লোগো বা নিজের ছবি দিন; মোবাইলে ছোট দেখালেও যেন চেনা যায়।</li>\n<li><strong>বর্ণনা (About):</strong> চ্যানেলে কী ধরনের ভিডিও পাওয়া যাবে, কত দিন পরপর — দুই-তিন লাইনে লিখে দিন।</li>\n<li><strong>নিরাপত্তা:</strong> Google অ্যাকাউন্টে 2-Step Verification চালু রাখুন; পরে মনিটাইজেশনের আবেদনেও এটি বাধ্যতামূলক শর্তের একটি।</li>\n</ul>\n<h2>৩. প্রথম ভিডিও আপলোডের ধাপ</h2>\n<p>কম্পিউটারে YouTube Studio থেকে: সাইন ইন করে ওপরের ডানদিকে <strong>CREATE → Upload videos</strong>, তারপর ফাইল বেছে নিন। মোবাইলে YouTube অ্যাপে <strong>Create → Video</strong> চেপে ফাইল বেছে <strong>NEXT</strong> দিন। এরপর:</p>\n<ol>\n<li><strong>টাইটেল:</strong> ভিডিওতে আসলে যা আছে তাই লিখুন; দর্শক যে শব্দে খুঁজবেন সেটি রাখুন, অযথা বড় দাবি নয়।</li>\n<li><strong>বর্ণনা:</strong> ভিডিওর বিষয়, ধাপের তালিকা ও দরকারি লিংক দিন।</li>\n<li><strong>থাম্বনেইল:</strong> পরিষ্কার ছবি ও বড় অক্ষরে ৩–৫ শব্দ; মোবাইলের ছোট পর্দায় পড়া যায় এমন।</li>\n<li><strong>দর্শক (Audience):</strong> ভিডিওটি শিশুদের জন্য কিনা সঠিকভাবে বেছে নিন — এটি আইনি বাধ্যবাধকতা।</li>\n<li><strong>Visibility:</strong> প্রথমে Unlisted বা Private রেখে নিজে দেখে নিন, ঠিক থাকলে Public করুন।</li>\n</ol>\n<p>অফিসিয়াল নির্দেশনা: <a href=\"https://support.google.com/youtube/answer/57407\" rel=\"noopener\">Upload YouTube videos — YouTube Help</a>। মনে রাখবেন, ৩ মিনিট বা তার কম দৈর্ঘ্যের বর্গাকার/খাড়া ভিডিও মোবাইল থেকে আপলোড হলে তা Short হিসেবে যাবে।</p>\n<h2>৪. কপিরাইট সতর্কতা</h2>\n<ul>\n<li>অন্যের ভিডিও, গান বা ছবি অনুমতি ছাড়া নিজের চ্যানেলে তুলবেন না — Content ID ধরে ফেললে ভিডিও ব্লক বা আয় বন্ধ হতে পারে, বারবার হলে চ্যানেলই বন্ধ হতে পারে।</li>\n<li>সিনেমার ক্লিপ, টিভি অনুষ্ঠান বা অন্য চ্যানেলের ভিডিও কেটে দিলেও তা নিজের কনটেন্ট হয় না।</li>\n<li>ব্যাকগ্রাউন্ড মিউজিকের জন্য YouTube Audio Library-র অনুমোদিত ট্র্যাক ব্যবহার করুন।</li>\n<li>নিজের তোলা ভিডিও, নিজের কণ্ঠ ও নিজের ব্যাখ্যাই নিরাপদ পথ — মনিটাইজেশন পর্যালোচনাতেও এটাই দেখা হয়।</li>\n</ul>\n<h2>৫. মনিটাইজেশনের শর্ত (YouTube Partner Program)</h2>\n<p>YouTube-এর অফিসিয়াল হেল্প অনুযায়ী Partner Program-এ আবেদনের যোগ্যতা পেতে দুটি পথের একটি পূরণ করতে হয়:</p>\n<ul>\n<li><strong>১,০০০ সাবস্ক্রাইবার</strong> ও শেষ ১২ মাসে <strong>৪,০০০ ঘণ্টা</strong> যোগ্য পাবলিক ওয়াচ টাইম, অথবা</li>\n<li><strong>১,০০০ সাবস্ক্রাইবার</strong> ও শেষ ৯০ দিনে <strong>১ কোটি (10 million)</strong> যোগ্য পাবলিক Shorts ভিউ।</li>\n</ul>\n<p>এছাড়া চ্যানেল মনিটাইজেশন নীতি মানতে হবে, সক্রিয় Community Guidelines strike থাকা যাবে না, Google অ্যাকাউন্টে 2-Step Verification চালু থাকতে হবে এবং AdSense for YouTube অ্যাকাউন্ট যুক্ত করতে হবে (নতুন AdSense শুধু YouTube Studio থেকেই খুলতে হয়)। যোগ্য হলে YouTube Studio-র <strong>Earn</strong> অংশ থেকে আবেদন করা যায়; পর্যালোচনায় সাধারণত প্রায় এক মাস লাগে। বিস্তারিত: <a href=\"https://support.google.com/youtube/answer/72851\" rel=\"noopener\">YouTube Partner Program overview &amp; eligibility</a>।</p>\n<p>সতর্কতা: শর্ত পূরণ মানেই আয় নিশ্চিত নয়, আর কেউ টাকা নিয়ে সাবস্ক্রাইবার/ওয়াচ টাইম বাড়িয়ে দেওয়ার প্রতিশ্রুতি দিলে তা নীতিবিরুদ্ধ — চ্যানেল বন্ধের ঝুঁকি থাকে।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. চ্যানেল খুলতে কি টাকা লাগে?</summary><p>না। Google অ্যাকাউন্ট থাকলেই বিনামূল্যে YouTube চ্যানেল খোলা যায়। কেউ টাকা চাইলে সতর্ক হোন।</p></details>\n<details><summary>২. মোবাইল দিয়েই কি চ্যানেল খোলা ও আপলোড করা যায়?</summary><p>হ্যাঁ। মোবাইল ব্রাউজারে সাইন ইন করে Settings → Account → Add or manage channel(s) থেকে চ্যানেল খোলা যায়, আর YouTube অ্যাপের Create বোতাম দিয়ে ভিডিও আপলোড করা যায়।</p></details>\n<details><summary>৩. অন্যের গান ভিডিওতে দিলে কী হবে?</summary><p>কপিরাইট দাবি (Content ID claim) আসতে পারে — ভিডিওর আয় গানের মালিক পেতে পারেন বা ভিডিও ব্লক হতে পারে। নিরাপদ থাকতে YouTube Audio Library-র ট্র্যাক ব্যবহার করুন।</p></details>\n<details><summary>৪. মনিটাইজেশন পেতে কত সাবস্ক্রাইবার লাগে?</summary><p>অফিসিয়াল শর্ত অনুযায়ী ১,০০০ সাবস্ক্রাইবারের সঙ্গে শেষ ১২ মাসে ৪,০০০ ঘণ্টা যোগ্য ওয়াচ টাইম, অথবা শেষ ৯০ দিনে ১ কোটি যোগ্য Shorts ভিউ লাগে। তারপর YouTube Studio-র Earn অংশ থেকে আবেদন ও পর্যালোচনা হয়।</p></details>\n<details><summary>৫. প্রথম ভিডিও Public করার আগে কী যাচাই করব?</summary><p>টাইটেল-বর্ণনা ঠিক আছে কিনা, থাম্বনেইল পড়া যাচ্ছে কিনা, শব্দ পরিষ্কার কিনা এবং কপিরাইটযুক্ত গান/ক্লিপ আছে কিনা — Unlisted রেখে নিজে দেখে তারপর Public করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/capcut-mobile-video-edit-tutorial/\">মোবাইলে CapCut দিয়ে ভিডিও এডিট টিউটোরিয়াল</a></li><li><a href=\"/blogs/facebook-monetization-joggota-check-niyom/\">Facebook মনিটাইজেশন যোগ্যতা যাচাইয়ের নিয়ম</a></li><li><a href=\"/blogs/gemini-diye-chobi-edit-tutorial/\">Gemini দিয়ে ছবি এডিট টিউটোরিয়াল</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্য যাচাই করা হয়েছে ১৮ ডিসেম্বর ২০২৬ YouTube-এর অফিসিয়াল হেল্প পেজ (support.google.com/youtube) থেকে। এই লেখা সাধারণ ধারণার জন্য; শর্ত ও নীতির সর্বশেষ সংস্করণই প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/60-youtube-channel-khola-cover.webp", "cover_alt": "YouTube চ্যানেল খোলা ও প্রথম ভিডিও আপলোডের নিয়ম গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "YouTube চ্যানেল খোলা ও ভিডিও আপলোডের নিয়ম | Repdoc", "meta_desc": "YouTube চ্যানেল খোলা, হ্যান্ডেল সেটআপ, প্রথম ভিডিও আপলোড ও মনিটাইজেশনের শর্ত (১,০০০ সাবস্ক্রাইবার + ৪,০০০ ঘণ্টা) অফিসিয়াল তথ্যে জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "YouTube চ্যানেল খোলা, ভিডিও আপলোড, YouTube মনিটাইজেশন, Partner Program, কপিরাইট", "related": ["capcut-mobile-video-edit-tutorial", "facebook-monetization-joggota-check-niyom", "gemini-diye-chobi-edit-tutorial"]}]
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
