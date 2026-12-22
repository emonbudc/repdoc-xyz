<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 11:00 hajj 2027 preparation 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot11') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['islamic-masala']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category islamic-masala id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "hajj-2027-visa-passport-prostuti-koroniyo", "title": "হজ ২০২৭: চূড়ান্ত নিবন্ধনের পর ভিসা ও পাসপোর্ট প্রস্তুতি", "excerpt": "হজ ২০২৭-এর চূড়ান্ত নিবন্ধন শেষ ১৭ ডিসেম্বর ২০২৬। এরপর পাসপোর্ট জমা, ভিসা প্রক্রিয়া, স্বাস্থ্য পরীক্ষা, টিকা ও প্রশিক্ষণের প্রস্তুতি এবং এজেন্সি সতর্কতা।", "content_html": "<p>২০২৭ সালের হজের <strong>চূড়ান্ত নিবন্ধনের বর্ধিত সময়সীমা শেষ হয়েছে ১৭ ডিসেম্বর ২০২৬</strong> (মূল সময়সীমা ছিল ১০ ডিসেম্বর; ধর্ম বিষয়ক মন্ত্রণালয়ের ১৩ ডিসেম্বরের বিজ্ঞপ্তিতে তা বাড়ানো হয়)। অর্থাৎ যাঁরা সরকারি বা বেসরকারি মাধ্যমে প্যাকেজের অবশিষ্ট অর্থ জমা দিয়ে চূড়ান্ত নিবন্ধন সম্পন্ন করেছেন, তাঁদের জন্য এখন পরের ধাপের প্রস্তুতি — <strong>পাসপোর্ট, ভিসা প্রক্রিয়া, স্বাস্থ্য পরীক্ষা ও টিকা, হজ প্রশিক্ষণ</strong>। এই গাইডে সেই ধাপগুলো ও সতর্কতা সাজানো হয়েছে। মনে রাখুন, তারিখ ও নির্দেশনা মন্ত্রণালয়ের বিজ্ঞপ্তিতে বদলাতে পারে — চূড়ান্ত তথ্যের জন্য <strong>hajj.gov.bd</strong> ও নিজের এজেন্সি/হজ অফিসের নির্দেশনাই প্রামাণ্য।</p>\n<h2>চূড়ান্ত নিবন্ধনের পরের ধাপগুলো</h2>\n<ul>\n<li><strong>নিবন্ধনের কাগজ সংরক্ষণ:</strong> নিবন্ধন সনদ/ভাউচার, ট্র্যাকিং নম্বর ও পেমেন্টের রসিদের কপি (ছবি তুলে মোবাইলেও) যত্নে রাখুন — পরের প্রতিটি ধাপে এগুলো লাগবে।</li>\n<li><strong>পাসপোর্ট জমা:</strong> ভিসা প্রক্রিয়ার জন্য পাসপোর্ট সংশ্লিষ্ট কর্তৃপক্ষ/এজেন্সির কাছে জমা দিতে হয়। কবে ও কোথায় জমা দেবেন, তা নিজের এজেন্সি (বেসরকারি) বা হজ অফিস (সরকারি) থেকে জেনে নিন; জমার রসিদ অবশ্যই নিন।</li>\n<li><strong>বায়োমেট্রিক ও ভিসা প্রক্রিয়া:</strong> সৌদি ভিসার জন্য বায়োমেট্রিকসহ প্রয়োজনীয় প্রক্রিয়া ধাপে ধাপে সম্পন্ন হয় — ডাক পেলে নির্ধারিত তারিখে উপস্থিত থাকুন, দেরি করলে ভিসা প্রক্রিয়া পিছিয়ে যেতে পারে।</li>\n<li><strong>স্বাস্থ্য পরীক্ষা ও টিকা:</strong> নির্ধারিত স্বাস্থ্য পরীক্ষা ও টিকা (যেমন মেনিনজাইটিস/ইনফ্লুয়েঞ্জা — বছরের নির্দেশনা অনুযায়ী) সম্পন্ন করে সনদ সংগ্রহ করুন।</li>\n<li><strong>হজ প্রশিক্ষণ:</strong> সরকারি/এজেন্সির আয়োজিত প্রশিক্ষণে অংশ নিন — হজের আহকাম, সফরের নিয়ম ও ব্যবহারিক নির্দেশনা সেখানে জানানো হয়। সফরে নামাজের মাসয়ালা জানতে দেখুন: <a href=\"/blogs/sofore-namaj-kosor-masala/\">সফরে নামাজ কসর করার মাসয়ালা</a>।</li>\n<li><strong>ফ্লাইট ও আবাসন তথ্য:</strong> ফ্লাইটের তারিখ, মক্কা-মদিনার আবাসন ও গাইড/মুয়াল্লিমের তথ্য এজেন্সি/হজ অফিস থেকে লিখিতভাবে সংগ্রহ করুন। চাঁদ দেখার ওপর নির্ভর করে ২০২৭ সালের হজ সম্ভাব্য <strong>১৫ মে ২০২৭</strong> নাগাদ হতে পারে বলে গাইডলাইনে উল্লেখ আছে — তারিখ নিশ্চিত নয়, চাঁদ দেখার ওপর নির্ভরশীল।</li>\n</ul>\n<h2>পাসপোর্ট নিয়ে যা যাচাই করবেন</h2>\n<ul>\n<li>হজ গাইডলাইন অনুযায়ী পাসপোর্টের <strong>মেয়াদ যথেষ্ট সময় পর্যন্ত</strong> থাকতে হয় — সাধারণত হজের বছরের শেষ পর্যন্ত মেয়াদ থাকার শর্তের কথা বলা হয়। নিজের পাসপোর্টের মেয়াদ সেই শর্ত পূরণ করে কি না এজেন্সি/হজ অফিস থেকে নিশ্চিত হয়ে নিন; মেয়াদ কম থাকলে দ্রুত নবায়নের ব্যবস্থা করুন।</li>\n<li>পাসপোর্টে নামের বানান, জন্মতারিখ ও জাতীয় পরিচয়পত্রের তথ্যের মধ্যে <strong>অমিল</strong> থাকলে এখনই জানান — ভিসা প্রক্রিয়ায় অমিল ধরা পড়লে জটিলতা বাড়ে।</li>\n<li>নতুন পাসপোর্ট বা নবায়নের আবেদনের অবস্থা নিজে যাচাই করতে পারেন: <a href=\"/blogs/e-passport-status-check-niyom/\">ই-পাসপোর্ট আবেদনের স্ট্যাটাস চেক করার নিয়ম</a>।</li>\n<li>পাসপোর্ট অন্যের হাতে দিলে রসিদ নিন এবং পাসপোর্ট নম্বর নিজের কাছে লিখে রাখুন।</li>\n</ul>\n<h2>এজেন্সির সঙ্গে যোগাযোগে সতর্কতা</h2>\n<ul>\n<li>বেসরকারি মাধ্যমে গেলে নিজের এজেন্সি <strong>অনুমোদিত/লাইসেন্সপ্রাপ্ত</strong> কি না hajj.gov.bd-তে যাচাই করুন; প্যাকেজে কী কী অন্তর্ভুক্ত (ফ্লাইট, হোটেলের দূরত্ব, খাবার, কুরবানি ইত্যাদি) লিখিতভাবে নিন।</li>\n<li>প্যাকেজের বাইরে অতিরিক্ত টাকা চাইলে কারণ লিখিতভাবে জানতে চান; যেকোনো পেমেন্টে <strong>রসিদ</strong> নিন, ব্যক্তিগত মোবাইল ব্যাংকিং নম্বরে টাকা পাঠাতে সতর্ক থাকুন।</li>\n<li>কেউ ভিসা/ফ্লাইট নিশ্চিত করার নামে PIN/OTP চাইলে দেবেন না।</li>\n<li>সমস্যা বা তথ্যের জন্য সরকারি হজ কল সেন্টার <strong>১৬১৩৬</strong> নম্বরে যোগাযোগ করা যায় (hajj.gov.bd-তে প্রকাশিত)।</li>\n</ul>\n<h2>যাঁদের চূড়ান্ত নিবন্ধন হয়নি</h2>\n<p>১৭ ডিসেম্বর ২০২৬-এর পর নতুন করে হজ ২০২৭-এর চূড়ান্ত নিবন্ধনের সুযোগ থাকার কথা নয়; কেউ অনিশ্চিত থাকলে hajj.gov.bd বা হজ কল সেন্টার ১৬১৩৬-এ নিজের অবস্থা যাচাই করুন। পরের বছরের জন্য প্রাক-নিবন্ধন সারা বছরই করা যায় — আগ্রহীরা hajj.gov.bd-তে প্রাক-নিবন্ধনের নিয়ম দেখে নিতে পারেন। যাকাতের হিসাব আগেভাগে গুছিয়ে রাখতে দেখুন: <a href=\"/blogs/romjaner-age-jakater-hishab-guide/\">রমজানের আগে যাকাতের হিসাব গাইড</a>।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. হজ ২০২৭-এর চূড়ান্ত নিবন্ধন কবে শেষ হয়েছে?</summary><p>বর্ধিত সময়সীমা অনুযায়ী ১৭ ডিসেম্বর ২০২৬। মূল সময়সীমা ছিল ১০ ডিসেম্বর; ধর্ম বিষয়ক মন্ত্রণালয়ের ১৩ ডিসেম্বরের বিজ্ঞপ্তিতে তা বাড়ানো হয়। সরকারি ও বেসরকারি — দুই মাধ্যমেই এটি প্রযোজ্য ছিল।</p></details>\n<details><summary>২. চূড়ান্ত নিবন্ধনের পর এখন কী করতে হবে?</summary><p>পাসপোর্ট জমা, বায়োমেট্রিক ও ভিসা প্রক্রিয়া, স্বাস্থ্য পরীক্ষা ও টিকা এবং হজ প্রশিক্ষণ — ধাপগুলো এজেন্সি/হজ অফিসের নির্দেশনা অনুযায়ী সম্পন্ন করতে হবে। নিবন্ধনের কাগজ ও ট্র্যাকিং নম্বর যত্নে রাখুন।</p></details>\n<details><summary>৩. পাসপোর্টের মেয়াদ কতদিন থাকতে হবে?</summary><p>গাইডলাইন অনুযায়ী হজের বছরের শেষ পর্যন্ত মেয়াদ থাকার শর্তের কথা সাধারণত বলা হয়। নিজের পাসপোর্টের মেয়াদ শর্ত পূরণ করে কি না এজেন্সি/হজ অফিস থেকে নিশ্চিত হয়ে নিন; কম থাকলে দ্রুত নবায়ন করুন।</p></details>\n<details><summary>৪. হজ ২০২৭ কবে অনুষ্ঠিত হবে?</summary><p>চাঁদ দেখার ওপর নির্ভর করে সম্ভাব্য ১৫ মে ২০২৭ নাগাদ হজ হতে পারে বলে গাইডলাইনে উল্লেখ আছে। তারিখ চাঁদ দেখার ওপর নির্ভরশীল, নিশ্চিত নয়।</p></details>\n<details><summary>৫. তথ্য বা সমস্যার জন্য কোথায় যোগাযোগ করব?</summary><p>সরকারি হজ পোর্টাল hajj.gov.bd এবং হজ কল সেন্টার ১৬১৩৬। বেসরকারি মাধ্যমে গেলে নিজের অনুমোদিত এজেন্সির সঙ্গেও যোগাযোগ রাখুন এবং সব পেমেন্টে রসিদ নিন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/sofore-namaj-kosor-masala/\">সফরে নামাজ কসর করার মাসয়ালা</a></li><li><a href=\"/blogs/romjaner-age-jakater-hishab-guide/\">রমজানের আগে যাকাতের হিসাব গাইড</a></li><li><a href=\"/blogs/e-passport-status-check-niyom/\">ই-পাসপোর্ট স্ট্যাটাস চেক করার নিয়ম</a></li><li><a href=\"/blogs/category/islamic-masala/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: ধর্ম বিষয়ক মন্ত্রণালয়ের বিজ্ঞপ্তি (১৩ ডিসেম্বর ২০২৬ — চূড়ান্ত নিবন্ধনের সময়সীমা ১৭ ডিসেম্বর পর্যন্ত বৃদ্ধি) ও বাংলাদেশ হজ পোর্টাল hajj.gov.bd (কল সেন্টার ১৬১৩৬); যাচাই করা হয়েছে ২২ ডিসেম্বর ২০২৬। তারিখ ও নির্দেশনা বিজ্ঞপ্তিতে বদলাতে পারে — মন্ত্রণালয়/হজ পোর্টাল ও নিজের এজেন্সি/হজ অফিসের সর্বশেষ নির্দেশনাই চূড়ান্ত।</em></p>\n", "cover_image": "blogs/uploads/121-hajj-2027-cover.webp", "cover_alt": "হজ ২০২৭ প্রস্তুতি গাইডের কভার", "cat": "islamic-masala", "status": "published", "featured": 0, "meta_title": "হজ ২০২৭: চূড়ান্ত নিবন্ধনের পর ভিসা-পাসপোর্ট প্রস্তুতি | Repdoc", "meta_desc": "হজ ২০২৭ চূড়ান্ত নিবন্ধনের পর পাসপোর্ট জমা, ভিসা প্রক্রিয়া, স্বাস্থ্য পরীক্ষা, টিকা ও প্রশিক্ষণের ধাপ এবং এজেন্সির সঙ্গে যোগাযোগে সতর্কতা জানুন।", "official_topic": "hajj", "related_tool_label": "", "related_tool_url": "", "tags": "হজ ২০২৭, হজ নিবন্ধন, হজ ভিসা, হজ পাসপোর্ট, hajj.gov.bd", "related": ["sofore-namaj-kosor-masala", "romjaner-age-jakater-hishab-guide", "e-passport-status-check-niyom"]}]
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
$urls[] = repdoc_canonical('blogs/category/islamic-masala/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
