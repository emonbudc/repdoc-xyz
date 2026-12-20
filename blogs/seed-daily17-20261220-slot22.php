<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 22:00 bank account online 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot22') { http_response_code(404); exit('Not found'); }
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
[{"slug": "bank-account-online-kholar-niyom", "title": "অনলাইনে ব্যাংক অ্যাকাউন্ট খোলার নিয়ম ও কাগজপত্র (e-KYC)", "excerpt": "ঘরে বসে e-KYC দিয়ে অনলাইনে ব্যাংক অ্যাকাউন্ট খোলার কাগজপত্র, অ্যাপে খোলার ধাপ, সরল e-KYC লেনদেনের সীমা ও PIN/OTP প্রতারণা সতর্কতা।", "content_html": "<p>ব্যাংকের শাখায় না গিয়েও এখন অনেক ব্যাংকে <strong>অনলাইনে (অ্যাপ বা ওয়েবসাইটে) ব্যাংক অ্যাকাউন্ট খোলা</strong> যায়। এর ভিত্তি হলো <strong>e-KYC</strong> — ইলেকট্রনিকভাবে গ্রাহকের পরিচয় যাচাই। বাংলাদেশ ব্যাংকের হালনাগাদ e-KYC নির্দেশিকা (মার্চ ২০২৬, কার্যকর ১ সেপ্টেম্বর ২০২৬ থেকে) অনুযায়ী বৈধ জাতীয় পরিচয়পত্র (NID) থাকলে ডিজিটালভাবে পরিচয় যাচাই করে হিসাব খোলা যায়; প্রবাসী বাংলাদেশিরাও (NRB) বৈধ NID থাকলে ব্যাংকের অ্যাপ/ওয়েব প্ল্যাটফর্মে এই সুবিধা পেতে পারেন। এই গাইডে কাগজপত্র, ধাপ, লেনদেনের সীমা ও প্রতারণা থেকে বাঁচার নিয়ম সাজানো হয়েছে।</p>\n<h2>অনলাইন অ্যাকাউন্ট কী, কারা খুলতে পারবেন</h2>\n<ul>\n<li>e-KYC মূলত <strong>বৈধ NID থাকা ব্যক্তির</strong> জন্য; প্রতিষ্ঠান বা আইনি কাঠামোর ক্ষেত্রে প্রচলিত KYC পদ্ধতি প্রযোজ্য।</li>\n<li>পরিচয় যাচাই হয় নির্বাচন কমিশনের তথ্যভান্ডারের সঙ্গে মিলিয়ে — <strong>NID নম্বর ও জন্মতারিখ, লাইভ ছবি/মুখ মেলানো (face-matching)</strong> বা ক্ষেত্রবিশেষে আঙুলের ছাপ।</li>\n<li>দুই ধরনের যাচাই আছে: <strong>সরল (Simplified) e-KYC</strong> — কম ঝুঁকি ও সীমিত লেনদেনের জন্য; আর <strong>নিয়মিত (Regular) e-KYC</strong> — বেশি লেনদেনের হিসাবের জন্য, যেখানে ঝুঁকি মূল্যায়ন ও বাড়তি তথ্য লাগতে পারে।</li>\n<li>কারিগরি কারণে অনলাইনে যাচাই ব্যর্থ হলে ব্যাংক প্রচলিত (শাখাভিত্তিক) KYC পদ্ধতিতে হিসাব খুলতে পারে।</li>\n</ul>\n<h2>সাধারণ কাগজপত্র ও তথ্য যা লাগতে পারে</h2>\n<ul>\n<li>নিজের <strong>বৈধ জাতীয় পরিচয়পত্র (NID)</strong> — নম্বর ও জন্মতারিখ হুবহু মিলতে হবে। NID হারিয়ে গেলে আগে দেখুন: <a href=\"/blogs/nid-hariye-gele-koroniyo-guide/\">NID হারিয়ে গেলে করণীয়</a>।</li>\n<li>নিজের নামে সক্রিয় <strong>মোবাইল নম্বর</strong> (OTP যাচাইয়ের জন্য) ও ব্যবহারযোগ্য ই-মেইল।</li>\n<li>ক্যামেরাযুক্ত স্মার্টফোন — <strong>লাইভ সেলফি</strong> তোলার জন্য; পুরনো ছবি দিয়ে সাধারণত হয় না।</li>\n<li><strong>নমিনির তথ্য</strong> — নাম, জন্মতারিখ, ছবি ও পরিচয়পত্র (প্রাপ্তবয়স্ক নমিনির NID; অপ্রাপ্তবয়স্ক হলে জন্মনিবন্ধন)।</li>\n<li>নিয়মিত/বেশি লেনদেনের হিসাবে <strong>ঠিকানার প্রমাণ, আয়ের উৎস ও e-TIN</strong> চাওয়া হতে পারে — ব্যাংক ও হিসাবের ধরনভেদে ভিন্ন। TIN খোলার নিয়ম: <a href=\"/blogs/tin-certificate-online-khola-ereturn-guide/\">অনলাইনে TIN সার্টিফিকেট খোলা ও e-Return গাইড</a>।</li>\n</ul>\n<h2>অ্যাপে অ্যাকাউন্ট খোলার সাধারণ ধাপ</h2>\n<ol>\n<li>ব্যাংকের <strong>অফিসিয়াল অ্যাপ বা ওয়েবসাইটে</strong> যান — সামাজিক যোগাযোগমাধ্যমের অজানা লিংক থেকে নয়। অ্যাপটি ব্যাংকের অফিসিয়াল পেজ থেকে দেওয়া লিংক/স্টোর থেকে নামান।</li>\n<li><strong>Open Account / হিসাব খুলুন</strong> অপশনে গিয়ে হিসাবের ধরন বেছে নিন (সঞ্চয়ী, ডিজিটাল সঞ্চয়ী ইত্যাদি)। শর্ত, চার্জ ও সীমা আগে পড়ুন।</li>\n<li><strong>মোবাইল নম্বর</strong> দিয়ে OTP যাচাই করুন। OTP শুধু অ্যাপের ভেতরেই বসাবেন — কাউকে বলবেন না।</li>\n<li><strong>NID নম্বর ও জন্মতারিখ</strong> দিন; প্রয়োজনে NID-র দুই পাশের ছবি তুলুন।</li>\n<li><strong>লাইভ সেলফি</strong> তুলুন — ভালো আলোতে, মুখ স্পষ্ট রেখে; NID-র ছবির সঙ্গে মুখ মেলানো হবে।</li>\n<li>ঠিকানা, পেশা, আয়ের উৎস (প্রযোজ্য ক্ষেত্রে) ও <strong>নমিনির তথ্য</strong> পূরণ করুন।</li>\n<li>সব তথ্য মিলিয়ে জমা দিন। যাচাই সফল হলে হিসাব নম্বর ও নিশ্চিতকরণ বার্তা পাবেন; কোনো ক্ষেত্রে শাখা/প্রতিনিধির বাড়তি যাচাই লাগতে পারে।</li>\n<li>হিসাব চালু হলে অ্যাপের <strong>PIN/পাসওয়ার্ড</strong> নিজে সেট করুন এবং কার্ড/চেকবই পাওয়ার নিয়ম ব্যাংকের নির্দেশনা অনুযায়ী অনুসরণ করুন।</li>\n</ol>\n<p>মেনুর নাম ও ধাপের ক্রম ব্যাংকভেদে আলাদা হতে পারে — কোনো ধাপে আটকে গেলে ব্যাংকের অফিসিয়াল হেল্পলাইন/শাখায় যোগাযোগ করুন।</p>\n<h2>লেনদেনের সীমা (সরল e-KYC)</h2>\n<p>বাংলাদেশ ব্যাংকের নির্দেশিকা অনুযায়ী সরল e-KYC হিসাবে লেনদেনের সীমা থাকে। ব্যাংক হিসাবের ক্ষেত্রে সাধারণত: <strong>নগদ লেনদেন একবারে সর্বোচ্চ ১ লাখ টাকা, মাসে মোট ৩ লাখ টাকা; স্থানান্তর (transfer) একবারে সর্বোচ্চ ২.৫ লাখ টাকা, মাসে মোট ৫ লাখ টাকা</strong>। বৈদেশিক রেমিট্যান্স ও সরকারি ভাতা (G2P) জমায় এই সীমা প্রযোজ্য নয় বলে নির্দেশিকায় উল্লেখ আছে। তবে ব্যাংক ও হিসাবের ধরন অনুযায়ী প্রকৃত সীমা এর চেয়ে কমও হতে পারে — হিসাব খোলার সময় অ্যাপে দেখানো সীমাই চূড়ান্ত। বেশি লেনদেন দরকার হলে নিয়মিত e-KYC/পূর্ণ যাচাইয়ে হিসাব আপগ্রেড করার নিয়ম ব্যাংক থেকে জেনে নিন।</p>\n<h2>প্রতারণা থেকে সতর্ক থাকুন</h2>\n<ul>\n<li>ব্যাংক বা বাংলাদেশ ব্যাংকের কেউ ফোন/মেসেজে আপনার <strong>PIN, OTP, পাসওয়ার্ড বা কার্ডের গোপন নম্বর চাইবে না</strong> — কেউ চাইলে দেবেন না, সঙ্গে সঙ্গে ব্যাংকের অফিসিয়াল নম্বরে জানান।</li>\n<li>“অ্যাকাউন্ট খুলে দিচ্ছি” বলে অপরিচিত কাউকে <strong>NID-র ছবি, সেলফি বা OTP</strong> পাঠাবেন না — আপনার নামে হিসাব খুলে অপরাধে ব্যবহার হতে পারে।</li>\n<li>অ্যাকাউন্ট খোলার নামে <strong>আগে টাকা পাঠাতে</strong> বললে সেটি প্রতারণার লক্ষণ।</li>\n<li>মোবাইল ব্যাংকিং অ্যাকাউন্ট নিরাপদ রাখার নিয়মও দেখুন: <a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ/নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. শাখায় না গিয়েই কি সত্যিই ব্যাংক অ্যাকাউন্ট খোলা যায়?</summary><p>হ্যাঁ, অনেক ব্যাংকে e-KYC পদ্ধতিতে অ্যাপ/ওয়েবসাইট থেকে NID ও লাইভ সেলফি যাচাই করে হিসাব খোলা যায়। তবে সব ব্যাংক/সব হিসাবের ধরনে এই সুবিধা নাও থাকতে পারে, আর যাচাই ব্যর্থ হলে শাখায় যেতে হতে পারে।</p></details>\n<details><summary>২. অনলাইনে অ্যাকাউন্ট খুলতে কী কী লাগবে?</summary><p>মূলত বৈধ NID, নিজের সক্রিয় মোবাইল নম্বর, লাইভ সেলফির জন্য ক্যামেরাযুক্ত ফোন ও নমিনির তথ্য। নিয়মিত/বেশি লেনদেনের হিসাবে ঠিকানার প্রমাণ, আয়ের উৎস ও e-TIN-ও চাওয়া হতে পারে।</p></details>\n<details><summary>৩. সরল e-KYC হিসাবে লেনদেনের সীমা কত?</summary><p>বাংলাদেশ ব্যাংকের নির্দেশিকা অনুযায়ী ব্যাংক হিসাবে নগদ একবারে ১ লাখ ও মাসে ৩ লাখ টাকা, স্থানান্তর একবারে ২.৫ লাখ ও মাসে ৫ লাখ টাকা পর্যন্ত। ব্যাংকভেদে প্রকৃত সীমা কম হতে পারে — অ্যাপে দেখানো সীমা যাচাই করুন।</p></details>\n<details><summary>৪. প্রবাসীরা কি অনলাইনে অ্যাকাউন্ট খুলতে পারবেন?</summary><p>বৈধ NID থাকলে এবং সংশ্লিষ্ট ব্যাংকের অ্যাপ/ওয়েব ব্যবস্থা থাকলে প্রবাসী বাংলাদেশিরা e-KYC-তে হিসাব খুলতে পারেন; বাড়তি তথ্য/কাগজ বাংলাদেশ ব্যাংক ও BFIU-র নির্দেশনা অনুযায়ী লাগতে পারে।</p></details>\n<details><summary>৫. কেউ ফোন করে OTP বা PIN চাইলে কী করব?</summary><p>কখনোই দেবেন না। ব্যাংক কখনো PIN/OTP চায় না। ফোন কেটে ব্যাংকের অফিসিয়াল হেল্পলাইন নম্বরে নিজে কল করে বিষয়টি জানান।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ/নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a></li><li><a href=\"/blogs/tin-certificate-online-khola-ereturn-guide/\">অনলাইনে TIN সার্টিফিকেট খোলা ও e-Return গাইড</a></li><li><a href=\"/blogs/nid-hariye-gele-koroniyo-guide/\">NID হারিয়ে গেলে করণীয়</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: বাংলাদেশ ব্যাংক — <a href=\"https://www.bb.org.bd/aboutus/regulationguideline/brpd/ekyc2026.pdf\">Guidelines on Electronic Know Your Customer (e-KYC), মার্চ ২০২৬</a> ও <a href=\"https://www.bb.org.bd/mediaroom/circulars/brpd/mar112026brpd-108.pdf\">BRPD-1 সার্কুলার নং ০৮ (১১ মার্চ ২০২৬)</a>; যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬। হিসাবের শর্ত, চার্জ ও সীমা ব্যাংকভেদে ভিন্ন হতে পারে — চূড়ান্ত তথ্যের জন্য সংশ্লিষ্ট ব্যাংকের অফিসিয়াল অ্যাপ/ওয়েবসাইটই প্রযোজ্য।</em></p>", "cover_image": "blogs/uploads/98-bank-account-online-cover.webp", "cover_alt": "অনলাইনে ব্যাংক অ্যাকাউন্ট খোলার গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "অনলাইনে ব্যাংক অ্যাকাউন্ট খোলার নিয়ম ও কাগজপত্র | Repdoc", "meta_desc": "e-KYC দিয়ে অনলাইনে ব্যাংক অ্যাকাউন্ট খুলতে কী লাগবে, অ্যাপে ধাপে ধাপে নিয়ম, লেনদেনের সীমা ও প্রতারণা থেকে বাঁচার উপায় জানুন।", "official_topic": "bank", "related_tool_label": "", "related_tool_url": "", "tags": "ব্যাংক অ্যাকাউন্ট, e-KYC, অনলাইন অ্যাকাউন্ট, বাংলাদেশ ব্যাংক", "related": ["bkash-nagad-account-nirapod-rakhar-niyom", "tin-certificate-online-khola-ereturn-guide", "nid-hariye-gele-koroniyo-guide"]}]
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
