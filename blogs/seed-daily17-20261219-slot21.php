<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 21:00 google maps dokan 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot21') { http_response_code(404); exit('Not found'); }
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
[{"slug": "google-maps-dokan-jog-korar-niyom", "title": "Google Maps-এ নিজের দোকান যোগ করার নিয়ম: ব্যবসার প্রোফাইল গাইড", "excerpt": "Google Maps-এ দোকানের Business Profile বিনামূল্যে তৈরি বা দাবি, ঠিকানা-সময়-ছবি যোগ, যাচাইয়ের ধাপ এবং রিভিউ সামলানোর নিয়ম।", "content_html": "<p>কম্পিউটার দোকান, ফটোকপি-প্রিন্টের দোকান বা যেকোনো ছোট ব্যবসার জন্য <strong>Google Maps-এ দোকানের প্রোফাইল</strong> থাকলে আশপাশের ক্রেতা সার্চ করলেই দোকানের নাম, ঠিকানা, খোলার সময় ও মোবাইল নম্বর দেখতে পান। Google-এর অফিসিয়াল নির্দেশনা অনুযায়ী ব্যবসার প্রোফাইল (Business Profile) যোগ বা দাবি (claim) করা <strong>বিনামূল্যে</strong> করা যায়, আর যাচাই (verification) সম্পন্ন হলে Search ও Maps-এ তথ্য কীভাবে দেখাবে তা মালিক নিজে নিয়ন্ত্রণ করতে পারেন। এই গাইডে প্রোফাইল তৈরি, তথ্য-ছবি যোগ, যাচাইয়ের ধাপ এবং রিভিউ সামলানোর নিয়ম সাজানো হলো।</p>\n<h2>শুরু করার আগে যা লাগবে</h2>\n<ul>\n<li>দোকানের সঠিক নাম, পূর্ণ ঠিকানা (বাজার/রোড/এলাকা/উপজেলা/জেলা), সচল মোবাইল নম্বর ও খোলা-বন্ধের সময়।</li>\n<li>একটি Google অ্যাকাউন্ট (Gmail) — দোকানের কাজে আলাদা অ্যাকাউন্ট ব্যবহার করলে পরে কর্মী বদলালেও নিয়ন্ত্রণ হারানোর ঝুঁকি কমে।</li>\n<li>দোকানের সাইনবোর্ড, সামনের অংশ ও ভেতরের পরিষ্কার ছবি কয়েকটি।</li>\n<li>ব্যবসার কাগজপত্র হাতের কাছে রাখুন; যাচাইয়ের সময় Google ব্যবসার প্রমাণ চাইতে পারে। ট্রেড লাইসেন্সের নিয়ম জানতে পড়ুন <a href=\"/blogs/trade-license-online-korar-niyom/\">ট্রেড লাইসেন্স অনলাইনে করার নিয়ম</a>।</li>\n</ul>\n<h2>নতুন প্রোফাইল তৈরি করার ধাপ</h2>\n<ol>\n<li>ব্রাউজারে <strong>business.google.com/add</strong> ঠিকানায় যান এবং দোকানের Google অ্যাকাউন্ট দিয়ে সাইন ইন করুন।</li>\n<li><strong>Add your business to Google</strong> অপশনে ক্লিক করুন।</li>\n<li>দোকানের নাম ঠিক সাইনবোর্ডের বানানে লিখুন; নামের সঙ্গে অপ্রয়োজনীয় শব্দ বা এলাকার নাম জুড়ে দেবেন না — এতে প্রোফাইল অনুমোদনে সমস্যা হতে পারে।</li>\n<li>সঠিক <strong>ব্যবসার ক্যাটাগরি</strong> বাছুন (যেমন কম্পিউটার দোকানের জন্য প্রাসঙ্গিক ক্যাটাগরি)। Google-এর পরামর্শ: যত নির্দিষ্ট ক্যাটাগরি, লোকাল সার্চে প্রাসঙ্গিকতা তত ভালো।</li>\n<li>ঠিকানা ও Maps-এ পিনের অবস্থান ঠিক করে দিন — পিন যেন দোকানের আসল জায়গাতেই পড়ে। বাসা থেকে সেবা দিলে সেবার এলাকা (service area) দেওয়ার অপশনও থাকতে পারে।</li>\n<li>মোবাইল নম্বর, ওয়েবসাইট (থাকলে), খোলার সময় ও দোকানের সংক্ষিপ্ত বিবরণ যোগ করুন।</li>\n<li>শেষে <strong>যাচাইয়ের (verification) অপশন</strong> বেছে পর্দার নির্দেশনা অনুসরণ করুন।</li>\n</ol>\n<h2>আগে থেকেই Maps-এ দোকান থাকলে: দাবি (claim) করুন</h2>\n<p>অনেক দোকান ক্রেতা বা অন্য কারও যোগ করায় আগে থেকেই Maps-এ থাকে। সেক্ষেত্রে নতুন প্রোফাইল না বানিয়ে সেটি দাবি করুন:</p>\n<ol>\n<li>কম্পিউটার বা মোবাইলের Google Maps-এ দোকানের নাম ও এলাকা দিয়ে সার্চ করুন।</li>\n<li>সঠিক প্রোফাইলটি খুলে <strong>Claim this business / Manage now</strong> অপশনে যান।</li>\n<li>যাচাইয়ের অপশন বেছে নির্দেশনা অনুসরণ করুন। প্রোফাইলটি অন্য কেউ যাচাই করে থাকলে মালিকানা চাওয়ার (request ownership) প্রক্রিয়া অনুসরণ করতে হয়।</li>\n</ol>\n<p>একই দোকানের দুটি প্রোফাইল (duplicate) থাকলে ক্রেতা বিভ্রান্ত হন এবং রিভিউ ভাগ হয়ে যায় — ডুপ্লিকেট দেখলে Google-এর নির্দেশনা অনুযায়ী সমাধান করুন, নতুন আরেকটি বানাবেন না।</p>\n<h2>যাচাই (verification): কী আশা করবেন</h2>\n<ul>\n<li>যাচাইয়ের পদ্ধতি ব্যবসা ও এলাকাভেদে ভিন্ন হতে পারে — পর্দায় যেসব অপশন দেখাবে, সেখান থেকেই বাছতে হবে। অন্য কারও অভিজ্ঞতার পদ্ধতি আপনার ক্ষেত্রে নাও আসতে পারে।</li>\n<li>যাচাই সম্পন্ন হতে সময় লাগতে পারে। Google জানায়, নতুন বা সদ্য যাচাই করা প্রোফাইল সার্চে ধারাবাহিকভাবে দেখাতে <strong>৩০ দিন পর্যন্ত</strong> সময় লাগতে পারে — তাই প্রোফাইল সঙ্গে সঙ্গে না দেখালে বারবার নতুন প্রোফাইল বানাবেন না।</li>\n<li>যাচাইয়ের নামে কেউ টাকা চাইলে বা অচেনা লিংকে পাসওয়ার্ড/কোড দিতে বললে সতর্ক হোন; প্রোফাইল যোগ করা বিনামূল্যে, আর সব কাজ business.google.com ও Maps থেকেই করুন।</li>\n</ul>\n<h2>প্রোফাইল সাজানো: ক্রেতা যা দেখেন</h2>\n<ul>\n<li><strong>ছবি:</strong> সাইনবোর্ডসহ দোকানের সামনে, ভেতরের কাজের জায়গা ও সেবার ছবি দিন। Google-এর পরামর্শ অনুযায়ী সম্পূর্ণ ও সঠিক তথ্য, ছবি এবং নির্দিষ্ট ক্যাটাগরি লোকাল র‍্যাংকিংয়ে সাহায্য করে।</li>\n<li><strong>সময়:</strong> সাপ্তাহিক ছুটি ও বিশেষ দিনের (ঈদ, পূজা, সরকারি ছুটি) সময় আপডেট রাখুন — বন্ধ দোকানে গিয়ে ক্রেতা ফিরে গেলে খারাপ রিভিউ আসে।</li>\n<li><strong>সেবার তালিকা:</strong> ফটোকপি, প্রিন্ট, ছবি তোলা, অনলাইন আবেদন ইত্যাদি সেবা বিবরণে স্পষ্ট করে লিখুন, যাতে সার্চে মিল পায়।</li>\n<li><strong>নম্বর:</strong> যে নম্বরে কল ধরেন সেটাই দিন; WhatsApp নম্বর একই হলে ক্রেতার যোগাযোগ সহজ হয়। WhatsApp-এর নতুন সুবিধা জানতে পড়ুন <a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a>।</li>\n</ul>\n<h2>রিভিউ সামলানো</h2>\n<ul>\n<li>সন্তুষ্ট ক্রেতাকে ভদ্রভাবে রিভিউ দিতে বলুন; টাকা বা ছাড়ের বিনিময়ে রিভিউ কেনা Google-এর নীতির বিরুদ্ধে এবং প্রোফাইলের ক্ষতি করতে পারে।</li>\n<li>প্রতিটি রিভিউয়ের জবাব দিন — ভালো রিভিউতে ধন্যবাদ, খারাপ রিভিউতে শান্তভাবে সমস্যা সমাধানের প্রস্তাব। Google জানায় রিভিউয়ের জবাব দেওয়া লোকাল উপস্থিতিতে সাহায্য করে।</li>\n<li>ভুয়া বা আপত্তিকর রিভিউ দেখলে Maps থেকেই রিপোর্ট করুন; নিজে পাল্টা খারাপ মন্তব্য করবেন না।</li>\n</ul>\n<p>দোকানের অনলাইন উপস্থিতি বাড়াতে Facebook পেজের পাশাপাশি Maps প্রোফাইল রাখলে দুই জায়গা থেকেই ক্রেতা আসেন; পেজ থেকে আয়ের শর্ত জানতে দেখুন <a href=\"/blogs/facebook-monetization-joggota-check-niyom/\">Facebook মনিটাইজেশন যোগ্যতা যাচাইয়ের নিয়ম</a>।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. Google Maps-এ দোকান যোগ করতে টাকা লাগে?</summary><p>না। Google-এর অফিসিয়াল নির্দেশনা অনুযায়ী ব্যবসার প্রোফাইল যোগ বা দাবি করা বিনামূল্যে। কেউ টাকার বিনিময়ে প্রোফাইল করে দেওয়ার কথা বললে সতর্ক হোন এবং নিজের Google অ্যাকাউন্টের নিয়ন্ত্রণ অন্যের হাতে দেবেন না।</p></details>\n<details><summary>২. প্রোফাইল বানানোর পর Maps-এ দেখাচ্ছে না কেন?</summary><p>যাচাই সম্পন্ন না হলে বা সদ্য যাচাই হলে সার্চে ধারাবাহিকভাবে দেখাতে সময় লাগতে পারে — Google-এর মতে ৩০ দিন পর্যন্ত লাগতে পারে। তথ্য সম্পূর্ণ ও সঠিক রাখুন, ছবি যোগ করুন এবং অপেক্ষা করুন; বারবার নতুন প্রোফাইল বানাবেন না।</p></details>\n<details><summary>৩. আমার দোকান আগে থেকেই Maps-এ আছে, কী করব?</summary><p>নতুন প্রোফাইল না বানিয়ে Maps-এ দোকান সার্চ করে Claim this business / Manage now দিয়ে সেটি দাবি করুন এবং যাচাই সম্পন্ন করুন। অন্য কেউ যাচাই করে থাকলে মালিকানা চাওয়ার প্রক্রিয়া অনুসরণ করুন।</p></details>\n<details><summary>৪. যাচাই (verification) কীভাবে হয়?</summary><p>পদ্ধতি ব্যবসা ও এলাকাভেদে ভিন্ন হতে পারে; প্রোফাইল তৈরির সময় পর্দায় যেসব অপশন দেখাবে সেখান থেকে বেছে নির্দেশনা অনুসরণ করতে হয়। যাচাইয়ের কোড বা পাসওয়ার্ড কারও সঙ্গে শেয়ার করবেন না।</p></details>\n<details><summary>৫. খারাপ রিভিউ এলে কী করব?</summary><p>শান্তভাবে জবাব দিয়ে সমস্যাটি জানতে চান ও সমাধানের প্রস্তাব দিন। রিভিউটি ভুয়া বা নীতিবিরুদ্ধ মনে হলে Maps থেকে রিপোর্ট করুন। রিভিউ মুছতে টাকা দেওয়ার প্রস্তাব এড়িয়ে চলুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul>\n<li><a href=\"/blogs/trade-license-online-korar-niyom/\">ট্রেড লাইসেন্স অনলাইনে করার নিয়ম</a></li>\n<li><a href=\"/blogs/facebook-monetization-joggota-check-niyom/\">Facebook মনিটাইজেশন যোগ্যতা যাচাইয়ের নিয়ম</a></li>\n<li><a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a></li>\n<li><a href=\"/blogs/category/tips/\">টেক টিপস ক্যাটাগরির সব গাইড</a></li>\n</ul>\n<p><em>তথ্যসূত্র: Google Business Profile অফিসিয়াল হেল্প (support.google.com/business) — প্রোফাইল যোগ/দাবি বিনামূল্যে, যাচাইয়ের পদ্ধতি ও সার্চে দেখানোর সময় ব্যবসাভেদে ভিন্ন হতে পারে। তথ্য যাচাই: ১৯ ডিসেম্বর ২০২৬।</em></p>", "cover_image": "blogs/uploads/80-google-maps-dokan-cover.webp", "cover_alt": "Google Maps-এ দোকান যোগ করার গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Google Maps-এ দোকান যোগ করার নিয়ম | Repdoc", "meta_desc": "Google Maps-এ নিজের দোকান যোগ করুন বিনামূল্যে: Business Profile তৈরি/দাবি, যাচাই, ছবি-সময় আপডেট ও রিভিউ সামলানোর ধাপ জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "Google Maps দোকান, Business Profile, গুগল ম্যাপে দোকান, দোকানের প্রোফাইল, লোকাল সার্চ", "related": ["trade-license-online-korar-niyom", "facebook-monetization-joggota-check-niyom", "whatsapp-notun-feature-bebohar-niyom"]}]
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
