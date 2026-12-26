<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 13:00 cumilla university admission 2026-12-26. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1226-slot13') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['chakri-bhorti']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category chakri-bhorti id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "cumilla-bishwabidyaloy-bhorti-abedon-niyom-2026-27", "title": "কুমিল্লা বিশ্ববিদ্যালয় ভর্তি ২০২৬-২৭: আবেদনের নিয়ম, আসন ও ফি", "excerpt": "কুমিল্লা বিশ্ববিদ্যালয়ে ২০২৬-২৭ ভর্তি আবেদন শেষ ৩১ ডিসেম্বর ২০২৬। তিন ইউনিটে ১,০৬০ আসন, GPA শর্ত, ফি ১,০০০/১,১৫০ টাকা ও cou-admission.com-এ আবেদনের ধাপ জানুন।", "content_html": "<p><strong>কুমিল্লা বিশ্ববিদ্যালয়ের (কুবি) ২০২৬-২৭ শিক্ষাবর্ষে স্নাতক (সম্মান) প্রথম বর্ষে</strong> অনলাইনে আবেদন চলছে — <strong>শেষ তারিখ ৩১ ডিসেম্বর ২০২৬</strong>। আবেদনের তারিখ দুই দফা পেছানো হলেও শেষ দিন বদলায়নি, তাই পুরনো পোস্ট/স্ক্রিনশটের তারিখ দেখে বিভ্রান্ত হবেন না। বিশ্ববিদ্যালয়ের ভর্তি পোর্টাল <strong>cou-admission.com</strong>-এ ইউনিটভিত্তিক আসন ও ন্যূনতম GPA প্রকাশ করা হয়েছে — তিন ইউনিটে মোট <strong>১,০৬০টি আসন</strong> (পোর্টালের বিভাগভিত্তিক তালিকা যোগ করে পাওয়া)। এই গাইডে যোগ্যতা, আসন, ফি, পরীক্ষার তারিখ ও আবেদনের ধাপ সাজানো হয়েছে; আবেদনের আগে পোর্টাল ও মূল বিজ্ঞপ্তির শর্ত নিজে মিলিয়ে নিন। গুচ্ছভুক্ত বিশ্ববিদ্যালয়ের আবেদন আলাদা — দেখুন: <a href=\"/blogs/gst-guccho-bhorti-abedon-niyom-2026/\">GST গুচ্ছ ভর্তি আবেদনের নিয়ম</a>।</p>\n<h2>এক নজরে কুবি ভর্তি ২০২৬-২৭</h2>\n<ul>\n<li><strong>অনলাইন আবেদন:</strong> ১৫ ডিসেম্বর থেকে <strong>৩১ ডিসেম্বর ২০২৬</strong> পর্যন্ত (দিন-রাত যেকোনো সময়, বন্ধের দিনেও)। শেষ মুহূর্তের ভিড় এড়াতে আগেভাগে শেষ করুন।</li>\n<li><strong>আবেদনের ওয়েবসাইট:</strong> cou-admission.com (বিশ্ববিদ্যালয়ের ভর্তি পোর্টাল); মূল ওয়েবসাইট cou.ac.bd। পুরনো বছরের লিংক/বুকমার্ক ব্যবহার করবেন না।</li>\n<li><strong>মোট আসন:</strong> ১,০৬০টি — A ইউনিটে ৩৫০, B ইউনিটে ৪৭০, C ইউনিটে ২৪০ (পোর্টালের বিভাগভিত্তিক আসন যোগ করে)। কোটার আসন ও বিভাগভিত্তিক বণ্টন পোর্টালেই চূড়ান্ত।</li>\n<li><strong>ভর্তি পরীক্ষা:</strong> A ইউনিট ৫ ফেব্রুয়ারি ২০২৭ সকাল ১১টা, B ইউনিট ৬ ফেব্রুয়ারি বিকাল সাড়ে ৩টা, C ইউনিট ৭ ফেব্রুয়ারি বিকাল সাড়ে ৩টা (১৩ ডিসেম্বরের বিজ্ঞপ্তি অনুযায়ী; প্রবেশপত্রে দেওয়া সময়ই শেষ কথা)।</li>\n<li><strong>পরীক্ষাকেন্দ্র:</strong> কুমিল্লার পাশাপাশি অন্য শহরেও কেন্দ্র রাখার কথা বিজ্ঞপ্তিতে এসেছে — আবেদনের সময় পোর্টালে দেখানো কেন্দ্রের তালিকা থেকেই বেছে নিন।</li>\n</ul>\n<h2>ইউনিট ও অনুষদ</h2>\n<ul>\n<li><strong>A ইউনিট (বিজ্ঞান ও প্রকৌশল):</strong> গণিত, পদার্থবিজ্ঞান, পরিসংখ্যান, রসায়ন, ফার্মেসি, কম্পিউটার সায়েন্স অ্যান্ড ইঞ্জিনিয়ারিং (CSE), তথ্য ও যোগাযোগ প্রযুক্তি (ICT) — ৭টি বিভাগ, ৩৫০ আসন।</li>\n<li><strong>B ইউনিট (কলা ও মানবিক, সামাজিক বিজ্ঞান, আইন):</strong> ইংরেজি, বাংলা, লোক প্রশাসন, অর্থনীতি, নৃবিজ্ঞান, প্রত্নতত্ত্ব, গণযোগাযোগ ও সাংবাদিকতা, আইন — ৮টি বিভাগ, ৪৭০ আসন।</li>\n<li><strong>C ইউনিট (ব্যবসায় শিক্ষা):</strong> ব্যবস্থাপনা শিক্ষা, হিসাববিজ্ঞান ও তথ্য ব্যবস্থা, বিপণন, অর্থায়ন ও ব্যাংকিং — ৪টি বিভাগ, ২৪০ আসন।</li>\n</ul>\n<h2>আবেদনের যোগ্যতা (GPA)</h2>\n<p>ভর্তি পোর্টালে প্রকাশিত ন্যূনতম GPA (SSC ও HSC আলাদা এবং মোট):</p>\n<ul>\n<li><strong>HSC বিজ্ঞান বিভাগ:</strong> A ইউনিটে SSC ৩.০০, HSC ৩.০০, মোট ৬.৫০; B ও C ইউনিটে SSC ২.৭৫, HSC ২.৭৫, মোট ৬.০০। বিজ্ঞান বিভাগের শিক্ষার্থী তিন ইউনিটেই আবেদন করতে পারবেন (শর্ত পূরণ সাপেক্ষে)।</li>\n<li><strong>HSC ব্যবসায় শিক্ষা বিভাগ:</strong> B ও C ইউনিটে SSC ২.৭৫, HSC ২.৭৫, মোট ৫.৫০।</li>\n<li><strong>HSC মানবিক বিভাগ:</strong> B ও C ইউনিটে SSC ২.৭৫, HSC ২.৭৫, মোট ৫.৫০।</li>\n<li>বিজ্ঞপ্তি অনুযায়ী HSC/আলিম/সমমান ২০২৫ বা ২০২৬ এবং SSC/দাখিল/সমমান ২০২২, ২০২৩ বা ২০২৪ সালে উত্তীর্ণরা আবেদন করতে পারবেন — নিজের পাসের সাল ও GPA পোর্টালে মিলিয়ে তারপর ফি দিন।</li>\n</ul>\n<h2>আবেদন ফি</h2>\n<ul>\n<li>প্রতি ইউনিটে আবেদন ফি <strong>১,০০০ টাকা</strong>; কুমিল্লার বাইরের কেন্দ্র বেছে নিলে <strong>১,১৫০ টাকা</strong> (বিজ্ঞপ্তি অনুযায়ী)। এর সঙ্গে পেমেন্ট মাধ্যমের চার্জ যোগ হতে পারে — পেমেন্ট পর্দায় দেখানো মোট টাকাই যাচাই করে পরিশোধ করুন।</li>\n<li>একাধিক ইউনিটে আবেদন করলে প্রতিটি ইউনিটের ফি আলাদাভাবে দিতে হবে। ফি জমা না হলে আবেদন সম্পূর্ণ ধরা হবে না।</li>\n</ul>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li><strong>cou-admission.com</strong> পোর্টালে গিয়ে নিজের HSC বিভাগ (বিজ্ঞান/ব্যবসায় শিক্ষা/মানবিক) বেছে নিন — পোর্টালেই ওই বিভাগের জন্য খোলা ইউনিট, GPA শর্ত ও আসন দেখা যাবে।</li>\n<li>যোগ্যতা মিললে আবেদন ফরমে SSC ও HSC-এর তথ্য (রোল, রেজিস্ট্রেশন, বোর্ড, পাসের সাল, GPA) হুবহু সনদ অনুযায়ী দিন; সচল মোবাইল নম্বর ও ই-মেইল দিন — প্রবেশপত্র ও ফলাফলের খবর এখানেই আসবে।</li>\n<li>পোর্টালের নির্দেশনা অনুযায়ী ছবি (ও চাইলে স্বাক্ষর) আপলোড করুন। ছবির মাপ/KB ঠিক করতে দেখুন: <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a>।</li>\n<li>ইউনিট ও পরীক্ষাকেন্দ্র বেছে সব তথ্য আবার যাচাই করে সাবমিট করুন, তারপর নির্ধারিত মাধ্যমে ফি পরিশোধ করুন।</li>\n<li>আবেদন সম্পন্ন হলে কনফার্মেশন/আবেদনপত্রের কপি ডাউনলোড করে সংরক্ষণ করুন; প্রবেশপত্র প্রকাশের তারিখ পোর্টাল ও cou.ac.bd-তে নজর রাখুন।</li>\n</ol>\n<h2>সাধারণ ভুল ও সতর্কতা</h2>\n<ul>\n<li><strong>তারিখের বিভ্রান্তি:</strong> আবেদন শুরুর তারিখ দুই দফা বদলেছে (১৫ নভেম্বর → ১০ ডিসেম্বর → ১৫ ডিসেম্বর), কিন্তু শেষ তারিখ ৩১ ডিসেম্বরই আছে। পুরনো স্ক্রিনশট নয়, পোর্টালের তথ্যই মানুন।</li>\n<li><strong>ভুল ওয়েবসাইট:</strong> ভর্তির নামে ভুয়া পেজ/লিংক ছড়াতে পারে। শুধু cou-admission.com ও cou.ac.bd ব্যবহার করুন; অপরিচিত কাউকে ব্যক্তিগত নম্বরে টাকা পাঠাবেন না, <strong>PIN/OTP</strong> কাউকে দেবেন না।</li>\n<li><strong>তথ্যের ভুল:</strong> রোল/রেজিস্ট্রেশন নম্বর বা GPA-তে ভুল থাকলে আবেদন বাতিল হতে পারে — সাবমিটের আগে সনদ দেখে মিলিয়ে নিন।</li>\n<li>আসনসংখ্যা নিয়ে বিভিন্ন প্রতিবেদনে ভিন্ন সংখ্যা এসেছে; এই গাইডে পোর্টালের বিভাগভিত্তিক তালিকা যোগ করে ১,০৬০ ধরা হয়েছে। চূড়ান্ত আসন ও কোটা বিশ্ববিদ্যালয়ের বিজ্ঞপ্তিতেই নিশ্চিত করুন।</li>\n<li>সমস্যা হলে ভর্তি হেল্পলাইন: ০১৫৫৭-৩৩০৩৮১, ০১৫৫৭-৩৩০৩৮২, ০১৭০৯-১৩৩৮৫৬ (পোর্টালে প্রকাশিত)।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. কুমিল্লা বিশ্ববিদ্যালয়ে আবেদনের শেষ তারিখ কবে?</summary><p>২০২৬-২৭ শিক্ষাবর্ষে অনলাইন আবেদন ১৫ ডিসেম্বর থেকে ৩১ ডিসেম্বর ২০২৬ পর্যন্ত চলবে, cou-admission.com পোর্টালে।</p></details>\n<details><summary>২. মোট আসন কতটি?</summary><p>ভর্তি পোর্টালের বিভাগভিত্তিক তালিকা অনুযায়ী তিন ইউনিটে মোট ১,০৬০টি — A ইউনিটে ৩৫০, B ইউনিটে ৪৭০ ও C ইউনিটে ২৪০।</p></details>\n<details><summary>৩. আবেদন ফি কত?</summary><p>প্রতি ইউনিটে ১,০০০ টাকা; কুমিল্লার বাইরের কেন্দ্র বেছে নিলে ১,১৫০ টাকা (বিজ্ঞপ্তি অনুযায়ী), পেমেন্ট চার্জ আলাদা যোগ হতে পারে।</p></details>\n<details><summary>৪. ভর্তি পরীক্ষা কবে হবে?</summary><p>A ইউনিট ৫ ফেব্রুয়ারি ২০২৭ সকাল ১১টা, B ইউনিট ৬ ফেব্রুয়ারি বিকাল সাড়ে ৩টা এবং C ইউনিট ৭ ফেব্রুয়ারি বিকাল সাড়ে ৩টা — প্রবেশপত্রের সময়ই চূড়ান্ত।</p></details>\n<details><summary>৫. মানবিক বিভাগ থেকে কোন ইউনিটে আবেদন করা যাবে?</summary><p>B ও C ইউনিটে; SSC ও HSC প্রতিটিতে ন্যূনতম GPA ২.৭৫ এবং মোট ৫.৫০ লাগবে (পোর্টালে প্রকাশিত শর্ত অনুযায়ী)।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/gst-guccho-bhorti-abedon-niyom-2026/\">GST গুচ্ছ ভর্তি আবেদনের নিয়ম</a></li><li><a href=\"/blogs/chattogram-bishwabidyaloy-bhorti-abedon-niyom/\">চট্টগ্রাম বিশ্ববিদ্যালয় ভর্তি আবেদনের নিয়ম</a></li><li><a href=\"/blogs/sust-bhorti-abedon-niyom-2026-27/\">শাবিপ্রবি (SUST) ভর্তি আবেদনের নিয়ম</a></li><li><a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a></li><li><a href=\"/blogs/category/chakri-bhorti/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: কুমিল্লা বিশ্ববিদ্যালয় ভর্তি পোর্টাল (cou-admission.com) ও মূল ওয়েবসাইট (cou.ac.bd) — ২৬ ডিসেম্বর ২০২৬ যাচাই করা; তারিখ/ফি ১৩ ডিসেম্বর ২০২৬-এর ভর্তি বিজ্ঞপ্তি অনুযায়ী। শর্ত বদলালে বিশ্ববিদ্যালয়ের বিজ্ঞপ্তিই চূড়ান্ত। Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করা যায়; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</em></p>\n", "cover_image": "blogs/uploads/187-cumilla-bishwabidyaloy-bhorti-cover.webp", "cover_alt": "কুমিল্লা বিশ্ববিদ্যালয় ভর্তি গাইডের কভার", "cat": "chakri-bhorti", "status": "published", "featured": 0, "meta_title": "কুমিল্লা বিশ্ববিদ্যালয় ভর্তি ২০২৬-২৭: আবেদন | Repdoc", "meta_desc": "কুমিল্লা বিশ্ববিদ্যালয় ভর্তি ২০২৬-২৭: আবেদনের শেষ তারিখ ৩১ ডিসেম্বর, ১,০৬০ আসন, ইউনিটভিত্তিক GPA, ফি ও পরীক্ষার তারিখ জানুন।", "official_topic": "cou-bhorti", "related_tool_label": "", "related_tool_url": "", "tags": "কুমিল্লা বিশ্ববিদ্যালয় ভর্তি, কুবি ভর্তি, বিশ্ববিদ্যালয় ভর্তি, cou-admission", "related": ["gst-guccho-bhorti-abedon-niyom-2026", "chattogram-bishwabidyaloy-bhorti-abedon-niyom", "sust-bhorti-abedon-niyom-2026-27", "chobir-size-komano-kb-niyom"]}]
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
$urls[] = repdoc_canonical('blogs/category/chakri-bhorti/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
