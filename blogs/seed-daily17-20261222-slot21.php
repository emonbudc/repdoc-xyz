<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 21:00 bkash wrong number 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot21') { http_response_code(404); exit('Not found'); }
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
[{"slug": "bkash-vul-nombore-taka-ferot-pawar-upay", "title": "বিকাশে ভুল নম্বরে টাকা পাঠালে ফেরত পাওয়ার উপায়", "excerpt": "বিকাশে ভুল নম্বরে টাকা পাঠালে সঙ্গে সঙ্গে করণীয়, Live Chat ও হেল্পলাইন ১৬২৪৭-এ অভিযোগের অফিসিয়াল ধাপ, ফেরতের বাস্তবতা ও প্রতারণা থেকে সতর্কতা।", "content_html": "<p>বিকাশে <strong>ভুল নম্বরে টাকা পাঠিয়ে</strong> ফেললে প্রথম কয়েক মিনিটই সবচেয়ে গুরুত্বপূর্ণ। সত্যি কথাটা আগে জেনে রাখুন: ভুল নম্বরে চলে যাওয়া টাকা <strong>ফেরত পাওয়ার কোনো নিশ্চয়তা নেই</strong> — প্রাপক টাকা তুলে ফেললে বা ফেরত দিতে রাজি না হলে প্রক্রিয়াটি কঠিন হয়ে যায়। তবে বিকাশের অফিসিয়াল ওয়েবসাইটে এই সমস্যার জন্য আলাদা নির্দেশনা (<strong>Refund for Transaction to Wrong Number</strong>) রয়েছে, আর দ্রুত সঠিক পথে অভিযোগ জানালে ফেরত পাওয়ার সম্ভাবনা বাড়ে। এই গাইডে সেই অফিসিয়াল নির্দেশনা অনুযায়ী সঙ্গে সঙ্গে করণীয়, অভিযোগের ধাপ এবং প্রতারণা থেকে বাঁচার উপায় সাজানো হয়েছে।</p>\n<h2>সঙ্গে সঙ্গে যা করবেন</h2>\n<ol>\n<li><strong>লেনদেনের তথ্য সংগ্রহ করুন:</strong> বিকাশ অ্যাপের হিস্ট্রি/স্টেটমেন্ট বা SMS থেকে <strong>TrxID</strong>, টাকার পরিমাণ, তারিখ ও সময়, আর যে ভুল নম্বরে টাকা গেছে সেই নম্বরটি লিখে রাখুন। স্ক্রিনশট তুলে রাখলে ভালো।</li>\n<li><strong>দেরি না করে বিকাশকে জানান:</strong> নিচের অফিসিয়াল পথে (Live Chat বা হেল্পলাইন <strong>১৬২৪৭</strong>) যোগাযোগ করুন। যত দ্রুত জানাবেন, প্রাপক টাকা তোলার আগেই ব্যবস্থা নেওয়ার সুযোগ তত বেশি থাকতে পারে।</li>\n<li><strong>প্রাপককে ভদ্রভাবে জানান (ঐচ্ছিক):</strong> নম্বরটি সচল থাকলে কল/SMS-এ শান্তভাবে বলুন ভুল করে টাকা গেছে, পরিমাণ ও সময় উল্লেখ করে ফেরতের অনুরোধ করুন। হুমকি বা রাগারাগি করলে ফেরত পাওয়ার সম্ভাবনা কমে। তবে প্রাপক কোনো কোড/PIN চাইলে বা অন্য নম্বরে টাকা পাঠাতে বললে রাজি হবেন না।</li>\n</ol>\n<h2>বিকাশে অভিযোগ জানানোর অফিসিয়াল পথ</h2>\n<p>বিকাশের অফিসিয়াল ওয়েবসাইটের নির্দেশনা অনুযায়ী, ভুল নম্বরে Send Money-সংক্রান্ত সমস্যা জানাতে <strong>Live Chat</strong> বাটনে ক্লিক করে সরাসরি Customer Care Executive-এর সঙ্গে যোগাযোগ করতে হবে এবং <strong>বিকাশ অ্যাকাউন্ট নম্বর ও লেনদেনের বিবরণ</strong> দিতে হবে। এ ছাড়া বিকাশ জানিয়েছে, তাদের কাস্টমার কেয়ার প্রতিনিধিরা <strong>২৪/৭ হেল্পলাইন ১৬২৪৭ ও Live Chat</strong>-এ পাওয়া যায়; e-Appointment ও ই-মেইলের সুযোগও রয়েছে।</p>\n<ol>\n<li>বিকাশ অ্যাপ বা অফিসিয়াল ওয়েবসাইট (<strong>bkash.com</strong>) থেকে <strong>Live Chat</strong> খুলুন, অথবা <strong>১৬২৪৭</strong> নম্বরে কল করুন।</li>\n<li>নিজের বিকাশ অ্যাকাউন্ট নম্বর, ভুল নম্বর, টাকার পরিমাণ, তারিখ-সময় ও <strong>TrxID</strong> দিন।</li>\n<li>প্রতিনিধি পরবর্তী ধাপ যা বলবেন (যেমন কোনো কাগজপত্র বা যাচাই লাগবে কি না) তা লিখে রাখুন এবং অভিযোগের রেফারেন্স থাকলে সংরক্ষণ করুন।</li>\n<li>নির্ধারিত সময়ে সমাধান না হলে একই রেফারেন্স ধরে আবার যোগাযোগ করুন।</li>\n</ol>\n<p>অ্যাকাউন্ট নিরাপদ রাখার সাধারণ নিয়ম জানতে দেখুন: <a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ-নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a>।</p>\n<h2>টাকা ফেরতের বাস্তবতা: সৎভাবে জেনে রাখুন</h2>\n<ul>\n<li><strong>নিশ্চয়তা নেই:</strong> ভুল নম্বরে পাঠানো টাকা ফেরত আসবে কি না তা পরিস্থিতির ওপর নির্ভর করে — টাকা প্রাপকের অ্যাকাউন্টে আছে কি না, তিনি ফেরত দিতে সম্মত কি না, এসবই গুরুত্বপূর্ণ। কেউ ফেরতের গ্যারান্টি দিলে সতর্ক হোন।</li>\n<li><strong>সময়ই মূল বিষয়:</strong> প্রাপক টাকা ক্যাশ আউট করে ফেললে ফেরত পাওয়া অনেক কঠিন হতে পারে, তাই অভিযোগ জানাতে দেরি করবেন না।</li>\n<li><strong>প্রক্রিয়া বদলাতে পারে:</strong> বিকাশের নির্দেশনা ও প্রয়োজনীয় কাগজপত্র সময়ে সময়ে বদলাতে পারে — চূড়ান্ত ধাপ সবসময় ১৬২৪৭/Live Chat থেকেই নিশ্চিত করুন। বড় অঙ্কের টাকা হলে প্রতিনিধির পরামর্শ অনুযায়ী থানায় সাধারণ ডায়েরি (GD) করার প্রয়োজনও হতে পারে।</li>\n</ul>\n<h2>“ফেরত এনে দেব” প্রতারণা থেকে সতর্ক থাকুন</h2>\n<ul>\n<li>ভুল নম্বরে টাকা পাঠানোর খবর ছড়ালেই অনেকে <strong>“টাকা ফেরত এনে দেব”</strong> বলে যোগাযোগ করে অগ্রিম টাকা বা কোড চায় — এটি প্রতারণার পরিচিত ফাঁদ। অপরিচিত কাউকে টাকা দেবেন না।</li>\n<li><strong>কেউ PIN/OTP চাইবে না:</strong> বিকাশের প্রকৃত প্রতিনিধি কখনো আপনার PIN বা OTP/ভেরিফিকেশন কোড চাইবেন না। কেউ চাইলে সঙ্গে সঙ্গে যোগাযোগ বন্ধ করে ১৬২৪৭-এ জানান।</li>\n<li>শুধু <strong>অফিসিয়াল নম্বর ১৬২৪৭</strong> ও bkash.com-এর Live Chat ব্যবহার করুন; সার্চ/সামাজিক মাধ্যমে পাওয়া অজানা “হেল্পলাইন” নম্বরে কল করবেন না।</li>\n<li>এজেন্ট পয়েন্ট থেকে টাকা পাঠিয়ে থাকলে রসিদ/TrxID সংরক্ষণ করুন; এজেন্ট অ্যাকাউন্ট সম্পর্কে জানতে দেখুন: <a href=\"/blogs/bkash-agent-account-kholar-niyom/\">বিকাশ এজেন্ট অ্যাকাউন্ট খোলার নিয়ম</a>। প্রবাস থেকে টাকা পাঠানোর ক্ষেত্রে দেখুন: <a href=\"/blogs/probashi-remittance-pathanor-niyom/\">প্রবাসী রেমিট্যান্স পাঠানোর নিয়ম</a>।</li>\n</ul>\n<h2>ভবিষ্যতে ভুল এড়াতে</h2>\n<ul>\n<li>Send Money করার আগে <strong>নম্বর ও প্রাপকের নাম</strong> পর্দায় মিলিয়ে দেখুন; পরিচিতদের নম্বর অ্যাপে সেভ করে রাখুন।</li>\n<li>নতুন নম্বরে বড় অঙ্ক পাঠানোর আগে প্রাপককে কল করে নম্বরটি নিশ্চিত করুন।</li>\n<li>তাড়াহুড়ো করে বা অন্যের কথায় টাকা পাঠাবেন না — প্রতারণার বেশিরভাগ ঘটনাই তাড়াহুড়োর সুযোগে ঘটে।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ভুল নম্বরে টাকা পাঠালে প্রথমে কী করব?</summary><p>অ্যাপের হিস্ট্রি/SMS থেকে TrxID, পরিমাণ, সময় ও ভুল নম্বরটি সংগ্রহ করে দেরি না করে বিকাশের Live Chat-এ জানান অথবা হেল্পলাইন ১৬২৪৭-এ কল করুন। বিকাশের অফিসিয়াল নির্দেশনা অনুযায়ী Live Chat-এ অ্যাকাউন্ট নম্বর ও লেনদেনের বিবরণ দিতে হয়।</p></details>\n<details><summary>২. টাকা ফেরত পাওয়া কি নিশ্চিত?</summary><p>না, কোনো নিশ্চয়তা নেই। টাকা প্রাপকের অ্যাকাউন্টে থাকা ও তাঁর সম্মতির ওপর অনেক কিছু নির্ভর করে। দ্রুত অভিযোগ জানালে সম্ভাবনা বাড়ে, তাই সময় নষ্ট করবেন না।</p></details>\n<details><summary>৩. প্রাপককে নিজে কল করা কি ঠিক?</summary><p>ভদ্রভাবে অনুরোধ করা যেতে পারে — পরিমাণ ও সময় উল্লেখ করে শান্তভাবে বলুন। তবে প্রাপক PIN/OTP বা অন্য নম্বরে টাকা চাইলে রাজি হবেন না এবং বিকাশের অফিসিয়াল পথেই অভিযোগ এগিয়ে নিন।</p></details>\n<details><summary>৪. বিকাশের অফিসিয়াল হেল্পলাইন নম্বর কোনটি?</summary><p>১৬২৪৭। বিকাশ জানিয়েছে তাদের কাস্টমার কেয়ার ২৪/৭ এই নম্বরে ও Live Chat-এ পাওয়া যায়। অন্য কোনো নম্বরকে বিকাশের হেল্পলাইন বলে দাবি করলে সতর্ক হোন।</p></details>\n<details><summary>৫. কেউ টাকা ফেরত এনে দেওয়ার কথা বলে PIN/OTP চাইলে কী করব?</summary><p>কখনো PIN/OTP দেবেন না। বিকাশের প্রকৃত প্রতিনিধি PIN/OTP চান না। এমন যোগাযোগ পেলে বন্ধ করে ১৬২৪৭-এ জানান এবং অপরিচিত কাউকে অগ্রিম টাকাও দেবেন না।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ-নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a></li><li><a href=\"/blogs/bkash-agent-account-kholar-niyom/\">বিকাশ এজেন্ট অ্যাকাউন্ট খোলার নিয়ম</a></li><li><a href=\"/blogs/probashi-remittance-pathanor-niyom/\">প্রবাসী রেমিট্যান্স পাঠানোর নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: বিকাশের অফিসিয়াল ওয়েবসাইট — <a href=\"https://www.bkash.com/en/customer-service/category/account-management/refund-for-transaction-to-wrong-number\">Refund for Transaction to Wrong Number</a> (Live Chat-এ অ্যাকাউন্ট নম্বর ও লেনদেনের বিবরণ দিয়ে জানানোর নির্দেশনা; কাস্টমার কেয়ার ২৪/৭ হেল্পলাইন ১৬২৪৭ ও Live Chat); যাচাই করা হয়েছে ২২ ডিসেম্বর ২০২৬। টাকা ফেরতের ফলাফল পরিস্থিতিভেদে ভিন্ন হতে পারে — চূড়ান্ত ধাপ বিকাশের অফিসিয়াল চ্যানেল থেকেই নিশ্চিত করুন।</em></p>\n", "cover_image": "blogs/uploads/131-bkash-vul-nombor-cover.webp", "cover_alt": "বিকাশে ভুল নম্বরে টাকা পাঠালে করণীয় গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "বিকাশে ভুল নম্বরে টাকা পাঠালে ফেরতের উপায় | Repdoc", "meta_desc": "বিকাশে ভুল নম্বরে টাকা পাঠালে কী করবেন: TrxID সংগ্রহ, Live Chat ও ১৬২৪৭ হেল্পলাইনে অভিযোগের ধাপ, ফেরতের সম্ভাবনা ও PIN/OTP প্রতারণা থেকে সতর্কতা।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "বিকাশ ভুল নম্বর, টাকা ফেরত, বিকাশ হেল্পলাইন ১৬২৪৭, Send Money ভুল", "related": ["bkash-nagad-account-nirapod-rakhar-niyom", "bkash-agent-account-kholar-niyom", "probashi-remittance-pathanor-niyom"]}]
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
