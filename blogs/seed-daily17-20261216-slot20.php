<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 20:00 driving license guide 2026-12-16. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1216-slot20') { http_response_code(404); exit('Not found'); }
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
[{"slug": "driving-license-online-abedon-niyom", "title": "ড্রাইভিং লাইসেন্স অনলাইন আবেদনের নিয়ম — লার্নার থেকে স্মার্ট কার্ড", "excerpt": "বিএসপি পোর্টালে (bsp.brta.gov.bd) লার্নার লাইসেন্সের আবেদন, কাগজপত্র, পরীক্ষা, স্মার্ট কার্ড ও নবায়ন — ধাপে ধাপে পুরো নিয়ম।", "content_html": "<p>ড্রাইভিং লাইসেন্সের আবেদন এখন আর শুধু অফিসে গিয়ে লাইনে দাঁড়ানোর কাজ নয়। বাংলাদেশ সড়ক পরিবহন কর্তৃপক্ষের (বিআরটিএ) সার্ভিস পোর্টাল <strong>bsp.brta.gov.bd</strong>-তে শিক্ষানবিশ (লার্নার) লাইসেন্স, স্মার্ট কার্ড ড্রাইভিং লাইসেন্স, নবায়ন ও ডুপ্লিকেট লাইসেন্সের আবেদন এবং অনলাইনে ফি দেওয়া যায় — পোর্টালের নিজের বিবরণেই এ কথা বলা আছে। এই গাইডে লার্নার থেকে স্মার্ট কার্ড পর্যন্ত পুরো পথটা ধাপে ধাপে সাজানো হলো।</p>\n<h2>এক নজরে পুরো প্রক্রিয়া</h2>\n<ul>\n<li><strong>ধাপ ১:</strong> বিএসপি পোর্টালে অ্যাকাউন্ট খোলা (এনআইডি + মোবাইল নম্বর)।</li>\n<li><strong>ধাপ ২:</strong> লার্নার লাইসেন্সের অনলাইন আবেদন, কাগজ আপলোড ও ফি জমা।</li>\n<li><strong>ধাপ ৩:</strong> লার্নার নিয়ে প্রশিক্ষণ ও অনুশীলন।</li>\n<li><strong>ধাপ ৪:</strong> নির্ধারিত দিনে বিআরটিএ সার্কেলে দক্ষতা যাচাই পরীক্ষা।</li>\n<li><strong>ধাপ ৫:</strong> পাসের পর চূড়ান্ত লাইসেন্সের ফি জমা, ই-লাইসেন্স ও স্মার্ট কার্ড।</li>\n</ul>\n<h2>কারা আবেদন করতে পারবেন</h2>\n<p>সাধারণভাবে অপেশাদার লাইসেন্সের জন্য বয়স কমপক্ষে ১৮ বছর এবং পেশাদার লাইসেন্সের জন্য ২১ বছর পূর্ণ হতে হয়, আর শিক্ষাগত যোগ্যতা হিসেবে অষ্টম শ্রেণি পাস চাওয়া হয় বলে প্রকাশিত নির্দেশনাগুলোতে উল্লেখ আছে। আবেদনের সময় পোর্টালে দেখানো শর্তই চূড়ান্ত — শর্ত বদলালে পোর্টালের তথ্যই প্রযোজ্য হবে।</p>\n<h2>প্রয়োজনীয় কাগজপত্র</h2>\n<ul>\n<li>জাতীয় পরিচয়পত্র (এনআইডি) — নাম ও জন্মতারিখে ভুল থাকলে আগে সংশোধন করে নিন, কারণ অ্যাকাউন্ট ও লাইসেন্সের তথ্য এনআইডি থেকেই আসে।</li>\n<li>শিক্ষাগত যোগ্যতার সনদ।</li>\n<li>মেডিকেল সার্টিফিকেট (পোর্টাল থেকে ফরম ডাউনলোড করে নিবন্ধিত চিকিৎসকের সইসহ)।</li>\n<li>ঠিকানার প্রমাণ হিসেবে বিদ্যুৎ বিলের কপি (চাওয়া হলে)।</li>\n<li>নিজের নামে নিবন্ধিত সচল মোবাইল নম্বর — ওটিপি ও সব নোটিফিকেশন এই নম্বরেই আসবে।</li>\n</ul>\n<p>কাগজগুলো পরিষ্কার স্ক্যান করে রাখুন; পোর্টালে ফাইলের আকারের সীমা থাকে, তাই বড় ফাইল হলে আগে ছোট করে নিন।</p>\n<h2>ধাপে ধাপে অনলাইন আবেদন</h2>\n<h3>১. বিএসপি পোর্টালে অ্যাকাউন্ট খুলুন</h3>\n<p>bsp.brta.gov.bd-তে গিয়ে নিবন্ধন করুন। এনআইডি নম্বর, জন্মতারিখ ও মোবাইল নম্বর দিয়ে ওটিপি যাচাই করে পাসওয়ার্ড ঠিক করুন। এই অ্যাকাউন্ট দিয়েই পরে আবেদনের অবস্থা দেখা, ফি দেওয়া ও লাইসেন্স ডাউনলোড — সব হবে, তাই পাসওয়ার্ড কারও সঙ্গে ভাগ করবেন না।</p>\n<h3>২. লার্নার লাইসেন্সের আবেদন করুন</h3>\n<p>লগইনের পর ড্যাশবোর্ড থেকে ড্রাইভিং লাইসেন্সের আবেদন বেছে নিন। লাইসেন্সের ধরন (অপেশাদার/পেশাদার) ও শ্রেণি (যেমন মোটরসাইকেল, হালকা যান) ঠিক করে ব্যক্তিগত তথ্য, ঠিকানা ও জরুরি যোগাযোগ পূরণ করুন এবং কাগজপত্র আপলোড করুন। একই আবেদনে একাধিক শ্রেণি নেওয়া যায় — যেমন মোটরসাইকেল ও কার একসঙ্গে।</p>\n<h3>৩. ফি জমা দিয়ে লার্নার সংগ্রহ করুন</h3>\n<p>ফি মোবাইল ব্যাংকিং, কার্ড বা অনলাইন ব্যাংকিংয়ে পোর্টাল থেকেই দেওয়া যায়। ফির অঙ্ক শ্রেণির সংখ্যা ও ধরন অনুযায়ী বদলায় এবং সময়ে সময়ে হালনাগাদ হয় — প্রকাশিত উৎসগুলোতেও ভিন্ন ভিন্ন অঙ্ক দেখা যায়, তাই <strong>জমা দেওয়ার আগে পোর্টালে দেখানো অঙ্কটাই মিলিয়ে নিন</strong>, অন্য কোথাও শোনা সংখ্যা ধরে বাজেট করবেন না। পেমেন্ট সফল হলে ড্যাশবোর্ড থেকে লার্নার লাইসেন্স ডাউনলোড/প্রিন্ট করা যায়।</p>\n<h3>৪. প্রশিক্ষণ ও পরীক্ষা</h3>\n<p>লার্নার হলো শেখার অনুমতিপত্র — এটি নিয়ে প্রশিক্ষকের সঙ্গে অনুশীলন করা যায়, একা গাড়ি চালানো যায় না। লার্নার পাওয়ার পর নির্দিষ্ট অপেক্ষার সময় পার হলে (সাধারণত কমপক্ষে দুই মাস বলে নির্দেশনায় উল্লেখ আছে) দক্ষতা যাচাই পরীক্ষায় বসা যায়; পরীক্ষার তারিখ ও কেন্দ্র আবেদনের তথ্য অনুযায়ী নির্ধারিত হয়। পরীক্ষায় সাধারণত লিখিত/মৌখিক ও ব্যবহারিক অংশ থাকে — ট্রাফিক সাইন, সড়ক আইনের মূল নিয়ম আর নিরাপদে গাড়ি চালানোর দক্ষতা যাচাই করা হয়।</p>\n<h3>৫. পাসের পর স্মার্ট কার্ড ও ই-লাইসেন্স</h3>\n<p>পরীক্ষায় পাস করলে চূড়ান্ত লাইসেন্সের ফি পোর্টালেই জমা দিতে হয়। এরপর ই-ড্রাইভিং লাইসেন্স ডাউনলোড করে ব্যবহার করা যায় এবং স্মার্ট কার্ড ডাকযোগে ঠিকানায় পাঠানো হয়। কার্ড না পৌঁছানো পর্যন্ত ই-লাইসেন্সই প্রমাণ হিসেবে সঙ্গে রাখুন।</p>\n<h2>নবায়ন ও ডুপ্লিকেট</h2>\n<p>মেয়াদ শেষের আগে একই বিএসপি অ্যাকাউন্ট থেকে নবায়নের আবেদন ও ফি দেওয়া যায়। লাইসেন্স হারিয়ে গেলে বা নষ্ট হলে ডুপ্লিকেটের আবেদনও পোর্টালেই করা যায়। মেয়াদ শেষ হয়ে অনেকদিন পার হয়ে গেলে বাড়তি জরিমানা/শর্ত প্রযোজ্য হতে পারে — পোর্টালে নিজের লাইসেন্সের অবস্থা দেখে নিন।</p>\n<h2>সাধারণ ভুল যেগুলোতে আবেদন আটকে যায়</h2>\n<ul>\n<li>এনআইডির নাম/জন্মতারিখের সঙ্গে আবেদনের তথ্য না মেলা।</li>\n<li>অস্পষ্ট স্ক্যান বা ভুল কাগজ আপলোড।</li>\n<li>অন্যের মোবাইল নম্বর দিয়ে অ্যাকাউন্ট খোলা — পরে ওটিপি ও নোটিফিকেশন পাওয়া যায় না।</li>\n<li>ভুল শ্রেণি বেছে ফি জমা দেওয়া।</li>\n<li>দালাল/মধ্যস্থতাকারীর হাতে অ্যাকাউন্টের পাসওয়ার্ড ও ওটিপি তুলে দেওয়া।</li>\n</ul>\n<div class=\"faq\">\n<details><summary>১. ড্রাইভিং লাইসেন্সের আবেদন কোথায় করতে হয়?</summary><p>বিআরটিএ সার্ভিস পোর্টালে (bsp.brta.gov.bd) অনলাইনে। লার্নার, স্মার্ট কার্ড, নবায়ন ও ডুপ্লিকেট — সব সেবার আবেদন ও ফি এই পোর্টালেই দেওয়া যায়।</p></details>\n<details><summary>২. লার্নার লাইসেন্স ছাড়া কি সরাসরি স্মার্ট কার্ডের আবেদন করা যায়?</summary><p>না। আগে লার্নার নিয়ে অনুশীলন ও দক্ষতা যাচাই পরীক্ষায় পাস করতে হয়, তারপর চূড়ান্ত লাইসেন্স হয়।</p></details>\n<details><summary>৩. ফি কত টাকা লাগবে?</summary><p>ফি লাইসেন্সের ধরন ও শ্রেণির সংখ্যা অনুযায়ী বদলায় এবং হালনাগাদ হতে পারে। আবেদনের সময় বিএসপি পোর্টালে দেখানো অঙ্কটাই চূড়ান্ত ধরে জমা দিন।</p></details>\n<details><summary>৪. স্মার্ট কার্ড হাতে না পেলে কি গাড়ি চালানো যাবে?</summary><p>পরীক্ষায় পাস ও চূড়ান্ত ফি জমার পর ই-ড্রাইভিং লাইসেন্স ডাউনলোড করে সঙ্গে রাখা যায়; স্মার্ট কার্ড ডাকযোগে পৌঁছায়।</p></details>\n<details><summary>৫. লাইসেন্সের মেয়াদ শেষ হলে কী করব?</summary><p>একই বিএসপি অ্যাকাউন্ট থেকে অনলাইনে নবায়নের আবেদন ও ফি দেওয়া যায়। দেরি হলে বাড়তি শর্ত প্রযোজ্য হতে পারে, তাই মেয়াদ শেষের আগেই নবায়ন করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/trade-license-online-korar-niyom/\">ট্রেড লাইসেন্স অনলাইনে করার নিয়ম</a></li><li><a href=\"/blogs/e-passport-online-abedon-guide/\">ই-পাসপোর্ট অনলাইন আবেদন গাইড</a></li><li><a href=\"/blogs/nid-boyosh-songshodhon-kagojpotro-guide/\">জাতীয় পরিচয়পত্রে বয়স সংশোধনের কাগজপত্র</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য। ফি, শর্ত ও প্রক্রিয়ার সর্বশেষ নির্দেশনা বিআরটিএ সার্ভিস পোর্টালেই প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/28-driving-license-cover.webp", "cover_alt": "ড্রাইভিং লাইসেন্স অনলাইন আবেদন গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "ড্রাইভিং লাইসেন্স অনলাইন আবেদনের নিয়ম | Repdoc", "meta_desc": "ড্রাইভিং লাইসেন্স অনলাইন আবেদন: বিএসপি পোর্টালে অ্যাকাউন্ট, লার্নার, কাগজপত্র, পরীক্ষা, স্মার্ট কার্ড ও নবায়নের নিয়ম জানুন।", "official_topic": "brta", "related_tool_label": "", "related_tool_url": "", "tags": "ড্রাইভিং লাইসেন্স, বিআরটিএ, লার্নার লাইসেন্স, স্মার্ট কার্ড", "related": ["trade-license-online-korar-niyom", "e-passport-online-abedon-guide", "nid-boyosh-songshodhon-kagojpotro-guide"]}]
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
    if ($existing > 0) echo "exists {$p['slug']} id=$existing\n";
    else { $id = blog_admin_save_post($p, 0); echo ($id > 0 ? "created {$p['slug']} id=$id\n" : "FAILED {$p['slug']}\n"); }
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
