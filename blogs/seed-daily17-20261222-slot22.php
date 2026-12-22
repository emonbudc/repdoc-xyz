<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 22:00 hsc form fillup 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot22') { http_response_code(404); exit('Not found'); }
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
[{"slug": "hsc-porikkha-form-fillup-niyom", "title": "এইচএসসি পরীক্ষার ফরম পূরণের নিয়ম ও করণীয় (২০২৭)", "excerpt": "ঢাকা বোর্ডের ঘোষণা: নির্বাচনী পরীক্ষার ফল ২৮ জানুয়ারি ২০২৭-এর মধ্যে, এইচএসসি ফরম পূরণ শুরু ১ ফেব্রুয়ারি। শেষ তারিখ ও ফি এখনো ঘোষণা হয়নি — প্রস্তুতি ও ধাপ জানুন।", "content_html": "<p><strong>এইচএসসি পরীক্ষার ফরম পূরণ</strong> নিয়ে ২০২৭ সালের পরীক্ষার্থীদের জন্য ঢাকা মাধ্যমিক ও উচ্চমাধ্যমিক শিক্ষা বোর্ড তারিখ জানিয়েছে: কলেজগুলোকে <strong>নির্বাচনী (টেস্ট) পরীক্ষার ফল ২৮ জানুয়ারি ২০২৭-এর মধ্যে</strong> প্রকাশ করতে হবে এবং <strong>ফরম পূরণ শুরু হবে ১ ফেব্রুয়ারি ২০২৭</strong> থেকে। বোর্ড জানিয়েছে, ফরম পূরণের বিস্তারিত সময়সূচিসহ পূর্ণাঙ্গ বিজ্ঞপ্তি যথাসময়ে বোর্ডের ওয়েবসাইটে প্রকাশ করা হবে — অর্থাৎ <strong>শেষ তারিখ, বিলম্ব ফি ও ফির পরিমাণ এখনো ঘোষণা হয়নি</strong>। অন্য বোর্ডের তারিখ আলাদা হতে পারে; নিজের বোর্ডের বিজ্ঞপ্তিই চূড়ান্ত। এই গাইডে এখন পর্যন্ত ঘোষিত তথ্য, প্রস্তুতি ও ফরম পূরণের সাধারণ ধাপ সাজানো হয়েছে।</p>\n<h2>এখন পর্যন্ত যা ঘোষণা হয়েছে (ঢাকা বোর্ড)</h2>\n<ul>\n<li><strong>নির্বাচনী পরীক্ষার ফল:</strong> ২৮ জানুয়ারি ২০২৭-এর মধ্যে কলেজকে প্রকাশ করতে হবে। পরীক্ষায় অংশ নিতে ইচ্ছুক শিক্ষার্থীদের নির্বাচনী পরীক্ষায় অংশ নিতে হবে।</li>\n<li><strong>ফরম পূরণ শুরু:</strong> ১ ফেব্রুয়ারি ২০২৭ থেকে।</li>\n<li><strong>পূর্ণাঙ্গ বিজ্ঞপ্তি পরে:</strong> শেষ তারিখ, বিলম্ব ফিসহ সুযোগ ও ফির পরিমাণসহ বিস্তারিত সময়সূচি বোর্ডের ওয়েবসাইটে প্রকাশ করা হবে বলে জানানো হয়েছে। তাই এখন কোথাও নির্দিষ্ট ফি বা শেষ তারিখ দেখলে তা এই বছরের ঘোষিত তথ্য নয় — যাচাই না করে টাকা দেবেন না।</li>\n<li><strong>প্রাইভেট পরীক্ষার্থী:</strong> ঢাকা বোর্ডের HSC Corner-এ ১৫ ডিসেম্বর ২০২৬ তারিখে প্রাইভেট পরীক্ষার্থীদের নিয়মাবলি ও সংশ্লিষ্ট কার্যক্রম নিয়ে আলাদা বিজ্ঞপ্তি প্রকাশিত হয়েছে — প্রাইভেট পরীক্ষার্থীরা অবশ্যই বোর্ডের ওয়েবসাইটে সেই বিজ্ঞপ্তি পড়ে নিন, কারণ আগের বছরের নিয়ম ধরে এগোনো যাবে না।</li>\n</ul>\n<h2>ফরম পূরণের আগে প্রস্তুতি</h2>\n<ul>\n<li><strong>নির্বাচনী পরীক্ষায় উত্তীর্ণ হওয়া:</strong> সাধারণত নির্বাচনী পরীক্ষায় উত্তীর্ণ শিক্ষার্থীদেরই কলেজ ফরম পূরণের জন্য পাঠায়। কোনো বিষয়ে আটকে থাকলে কলেজের সিদ্ধান্ত ও বোর্ডের পূর্ণাঙ্গ বিজ্ঞপ্তির শর্ত দেখুন।</li>\n<li><strong>রেজিস্ট্রেশন কার্ডের তথ্য মেলানো:</strong> নামের বানান, পিতা-মাতার নাম, জন্মতারিখ, গ্রুপ ও বিষয় (চতুর্থ বিষয়সহ) রেজিস্ট্রেশন কার্ডের সঙ্গে মিলিয়ে দেখুন। ভুল থাকলে ফরম পূরণের আগেই কলেজকে জানান — পরে সংশোধন কঠিন ও সময়সাপেক্ষ হতে পারে।</li>\n<li><strong>ছবি:</strong> কলেজ ছবি চাইলে সাম্প্রতিক পাসপোর্ট সাইজের ছবি প্রস্তুত রাখুন; অনলাইনে ছবি আপলোডের মাপ জানতে দেখুন: <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a>।</li>\n<li><strong>বকেয়া ফি:</strong> কলেজের বেতন/অন্যান্য বকেয়া থাকলে আগেই মিটিয়ে নিন, যাতে ফরম পূরণের সময় আটকে না যায়।</li>\n</ul>\n<h2>ফরম পূরণের সাধারণ ধাপ</h2>\n<p>ফরম পূরণের কাজটি <strong>কলেজের মাধ্যমেই</strong> সম্পন্ন হয় — শিক্ষার্থী নিজে বোর্ডের ওয়েবসাইটে গিয়ে ফরম পূরণ করেন না। সাধারণ ধাপগুলো এমন:</p>\n<ol>\n<li>নির্বাচনী পরীক্ষার ফলের পর কলেজ ফরম পূরণের <strong>নিজস্ব সময়সূচি ও ফি</strong> নোটিশে জানায় — বোর্ডের শেষ তারিখের আগেই কলেজ সাধারণত নিজের সময়সীমা বেঁধে দেয়, সেটাই মানতে হবে।</li>\n<li>কলেজের দেওয়া তালিকা/ফরমে নিজের <strong>নাম, রোল, রেজিস্ট্রেশন নম্বর, গ্রুপ ও বিষয়</strong> মিলিয়ে দেখে স্বাক্ষর করুন।</li>\n<li>নির্ধারিত <strong>ফি কলেজের নির্দেশিত পদ্ধতিতে</strong> জমা দিয়ে রসিদ সংরক্ষণ করুন। বোর্ড ফি ও কেন্দ্র ফি গ্রুপভেদে আলাদা হতে পারে; কলেজের বেতন/অন্যান্য খরচ এর বাইরে থাকতে পারে — মোট হিসাব কলেজের নোটিশ থেকেই নিন।</li>\n<li>কলেজ অনলাইনে (বোর্ডের সিস্টেমে) তথ্য পাঠায় ও বোর্ড ফি জমা দেয়।</li>\n<li>পরে কলেজ থেকে <strong>প্রবেশপত্র (অ্যাডমিট কার্ড)</strong> সংগ্রহ করে নাম, রোল, কেন্দ্র ও বিষয় মিলিয়ে দেখুন; ভুল থাকলে সঙ্গে সঙ্গে কলেজকে জানান।</li>\n</ol>\n<p>এসএসসির ক্ষেত্রে একই ধরনের প্রক্রিয়া জানতে দেখুন: <a href=\"/blogs/ssc-porikkha-form-fillup-niyom/\">এসএসসি পরীক্ষার ফরম পূরণের নিয়ম</a>।</p>\n<h2>তথ্য ভুল থাকলে করণীয়</h2>\n<ul>\n<li>ফরম পূরণের <strong>আগে</strong> ভুল ধরা পড়লে কলেজের মাধ্যমে সংশোধনের সুযোগ বেশি থাকে — রেজিস্ট্রেশন কার্ড, এসএসসির সনদ/মার্কশিটের কপি নিয়ে কলেজ অফিসে যান।</li>\n<li>ফরম পূরণের <strong>পরে</strong> ভুল ধরা পড়লে বোর্ডের নির্ধারিত সংশোধনী প্রক্রিয়া অনুসরণ করতে হয়, যার সময়সীমা ও ফি বোর্ডের বিজ্ঞপ্তিতে থাকে — দেরি না করে কলেজকে জানান।</li>\n<li>নাম/জন্মতারিখের মতো তথ্য একবার প্রবেশপত্র ও সনদে ছাপা হয়ে গেলে বদলানো আরও কঠিন, তাই প্রতিটি ধাপে মিলিয়ে দেখাই সবচেয়ে নিরাপদ।</li>\n</ul>\n<h2>সতর্কতা</h2>\n<ul>\n<li>ফি বা তারিখ নিয়ে সামাজিক মাধ্যমে ছড়ানো পোস্টের ওপর ভরসা করবেন না — <strong>নিজের শিক্ষা বোর্ডের ওয়েবসাইট ও কলেজের নোটিশই</strong> একমাত্র নির্ভরযোগ্য সূত্র।</li>\n<li>অপরিচিত কাউকে ফরম পূরণের টাকা দেবেন না; টাকা শুধু কলেজের নির্দেশিত পদ্ধতিতেই জমা দিন এবং রসিদ রাখুন।</li>\n<li>কেউ ফোন করে <strong>PIN/OTP</strong> চাইলে দেবেন না — বোর্ড বা কলেজ কখনো PIN/OTP চায় না।</li>\n<li>এইচএসসির পরের ধাপের প্রস্তুতিতে কাজে লাগবে: <a href=\"/blogs/nu-honours-bhorti-abedon-niyom/\">জাতীয় বিশ্ববিদ্যালয়ে অনার্স ভর্তির আবেদনের নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. এইচএসসি ২০২৭-এর ফরম পূরণ কবে শুরু হবে?</summary><p>ঢাকা বোর্ডের ঘোষণা অনুযায়ী ১ ফেব্রুয়ারি ২০২৭ থেকে। তার আগে কলেজগুলোকে নির্বাচনী পরীক্ষার ফল ২৮ জানুয়ারি ২০২৭-এর মধ্যে প্রকাশ করতে হবে। অন্য বোর্ডের তারিখ আলাদা হতে পারে — নিজের বোর্ডের বিজ্ঞপ্তি দেখুন।</p></details>\n<details><summary>২. ফরম পূরণের শেষ তারিখ ও ফি কত?</summary><p>এখনো ঘোষণা হয়নি। ঢাকা বোর্ড জানিয়েছে, বিস্তারিত সময়সূচিসহ পূর্ণাঙ্গ বিজ্ঞপ্তি যথাসময়ে বোর্ডের ওয়েবসাইটে প্রকাশ করা হবে। ফি গ্রুপভেদে আলাদা হতে পারে; কলেজের নোটিশে মোট হিসাব জানা যাবে।</p></details>\n<details><summary>৩. ফরম পূরণ কি নিজে অনলাইনে করা যায়?</summary><p>না, ফরম পূরণ কলেজের মাধ্যমেই হয়। শিক্ষার্থী কলেজের তালিকায় তথ্য মিলিয়ে স্বাক্ষর করেন ও ফি জমা দেন; কলেজ অনলাইনে বোর্ডে তথ্য পাঠায়।</p></details>\n<details><summary>৪. নির্বাচনী পরীক্ষায় কোনো বিষয়ে ফেল করলে কি ফরম পূরণ করা যাবে?</summary><p>সাধারণত নির্বাচনী পরীক্ষায় উত্তীর্ণদেরই ফরম পূরণের জন্য পাঠানো হয়। ব্যতিক্রম বা শর্ত থাকলে তা বোর্ডের পূর্ণাঙ্গ বিজ্ঞপ্তি ও কলেজের সিদ্ধান্তে জানা যাবে — কলেজ অফিসে খোঁজ নিন।</p></details>\n<details><summary>৫. প্রাইভেট পরীক্ষার্থীদের নিয়ম কি আগের মতোই আছে?</summary><p>ঢাকা বোর্ড ১৫ ডিসেম্বর ২০২৬ তারিখে প্রাইভেট পরীক্ষার্থীদের নিয়মাবলি নিয়ে আলাদা বিজ্ঞপ্তি প্রকাশ করেছে। আগের বছরের নিয়ম ধরে না এগিয়ে বোর্ডের ওয়েবসাইটের HSC Corner থেকে সেই বিজ্ঞপ্তি পড়ে নিন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/ssc-porikkha-form-fillup-niyom/\">এসএসসি পরীক্ষার ফরম পূরণের নিয়ম</a></li><li><a href=\"/blogs/nu-honours-bhorti-abedon-niyom/\">জাতীয় বিশ্ববিদ্যালয়ে অনার্স ভর্তির আবেদনের নিয়ম</a></li><li><a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: ঢাকা মাধ্যমিক ও উচ্চমাধ্যমিক শিক্ষা বোর্ডের ১০ ডিসেম্বর ২০২৬ তারিখের বিজ্ঞপ্তি (নির্বাচনী পরীক্ষার ফল ২৮ জানুয়ারি ২০২৭-এর মধ্যে, ফরম পূরণ শুরু ১ ফেব্রুয়ারি ২০২৭, পূর্ণাঙ্গ বিজ্ঞপ্তি পরে বোর্ডের ওয়েবসাইটে) এবং বোর্ডের অফিসিয়াল ওয়েবসাইটের <a href=\"https://dhakaeducationboard.gov.bd/index.php/site/product/hsccorner\">HSC Corner</a> (প্রাইভেট পরীক্ষার্থীদের বিজ্ঞপ্তি, ১৫ ডিসেম্বর ২০২৬); যাচাই করা হয়েছে ২২ ডিসেম্বর ২০২৬। তারিখ ও ফি বোর্ডভেদে ভিন্ন হতে পারে এবং বদলাতেও পারে — চূড়ান্ত তথ্য নিজের বোর্ডের ওয়েবসাইট ও কলেজের নোটিশ থেকেই নিন।</em></p>\n", "cover_image": "blogs/uploads/132-hsc-form-cover.webp", "cover_alt": "এইচএসসি পরীক্ষার ফরম পূরণের নিয়ম গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "এইচএসসি ফরম পূরণ ২০২৭: তারিখ ও নিয়ম | Repdoc", "meta_desc": "এইচএসসি ২০২৭ ফরম পূরণ শুরু ১ ফেব্রুয়ারি, নির্বাচনী ফল ২৮ জানুয়ারির মধ্যে (ঢাকা বোর্ড)। ফি ও শেষ তারিখের ঘোষণা, প্রস্তুতি, ধাপ ও তথ্য সংশোধনের নিয়ম জানুন।", "official_topic": "shikkha", "related_tool_label": "", "related_tool_url": "", "tags": "এইচএসসি ফরম পূরণ, HSC form fill up, ঢাকা বোর্ড, নির্বাচনী পরীক্ষা", "related": ["ssc-porikkha-form-fillup-niyom", "nu-honours-bhorti-abedon-niyom", "chobir-size-komano-kb-niyom"]}]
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
