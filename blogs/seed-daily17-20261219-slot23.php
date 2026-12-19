<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 23:00 2027 sarkari chutir talika 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot23') { http_response_code(404); exit('Not found'); }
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
[{"slug": "2027-sarkari-chutir-talika", "title": "২০২৭ সালের সরকারি ছুটির তালিকা: সাধারণ ও নির্বাহী আদেশের সব ছুটি", "excerpt": "২০২৭ সালে সাধারণ ১৫ ও নির্বাহী আদেশে ১৪ — মোট ২৯ দিন সরকারি ছুটি। ঈদ, পূজা, জাতীয় দিবসসহ সব তারিখ, ঐচ্ছিক ছুটির নিয়ম ও প্রজ্ঞাপনের তথ্য একসঙ্গে।", "content_html": "<p>২০২৭ সালের সরকারি ছুটির তালিকা জনপ্রশাসন মন্ত্রণালয়ের প্রজ্ঞাপনে প্রকাশিত হয়েছে। প্রজ্ঞাপন অনুযায়ী <strong>সাধারণ ছুটি ১৫ দিন ও নির্বাহী আদেশে সরকারি ছুটি ১৪ দিন — মোট ২৯ দিন</strong>; এর মধ্যে ৭ দিন সাপ্তাহিক ছুটির (শুক্র–শনিবার) দিনে পড়ায় কার্যত ২২ দিন ছুটি পাওয়া যাবে। ঈদুল ফিতরে ৫ দিন, ঈদুল আজহায় ৬ দিন ও শারদীয় দুর্গাপূজায় ২ দিন ছুটি থাকছে। <strong>ঈদসহ চাঁদ-সাপেক্ষ ছুটির তারিখ চাঁদ দেখার ওপর নির্ভর করে এক দিন এদিক-ওদিক হতে পারে</strong> — চূড়ান্ত তারিখের জন্য প্রজ্ঞাপন ও পরবর্তী সরকারি ঘোষণাই মানুন।</p>\n<h2>সাধারণ ছুটি ২০২৭ (১৫ দিন)</h2>\n<table>\n<tr><th>তারিখ</th><th>ছুটি</th></tr>\n<tr><td>২১ ফেব্রুয়ারি</td><td>শহীদ দিবস ও আন্তর্জাতিক মাতৃভাষা দিবস</td></tr>\n<tr><td>৫ মার্চ</td><td>জুমাতুল বিদা</td></tr>\n<tr><td>১০ মার্চ</td><td>ঈদুল ফিতর (চাঁদ দেখা সাপেক্ষে)</td></tr>\n<tr><td>২৬ মার্চ</td><td>স্বাধীনতা ও জাতীয় দিবস</td></tr>\n<tr><td>১৩ এপ্রিল</td><td>চৈত্রসংক্রান্তি (শুধু রাঙামাটি, খাগড়াছড়ি ও বান্দরবান পার্বত্য জেলার জন্য)</td></tr>\n<tr><td>১ মে</td><td>মে দিবস</td></tr>\n<tr><td>১৭ মে</td><td>ঈদুল আজহা (চাঁদ দেখা সাপেক্ষে)</td></tr>\n<tr><td>২০ মে</td><td>বুদ্ধপূর্ণিমা (বৈশাখী পূর্ণিমা)</td></tr>\n<tr><td>৫ আগস্ট</td><td>জুলাই গণ-অভ্যুত্থান দিবস</td></tr>\n<tr><td>১৫ আগস্ট</td><td>ঈদে মিলাদুন্নবী (সা.)</td></tr>\n<tr><td>২৫ আগস্ট</td><td>জন্মাষ্টমী</td></tr>\n<tr><td>১০ অক্টোবর</td><td>দুর্গাপূজা (বিজয়া দশমী)</td></tr>\n<tr><td>৭ নভেম্বর</td><td>জাতীয় বিপ্লব ও সংহতি দিবস</td></tr>\n<tr><td>১৬ ডিসেম্বর</td><td>বিজয় দিবস</td></tr>\n<tr><td>২৫ ডিসেম্বর</td><td>যিশুখ্রিষ্টের জন্মদিন (বড়দিন)</td></tr>\n</table>\n<h2>নির্বাহী আদেশে সরকারি ছুটি ২০২৭ (১৪ দিন)</h2>\n<table>\n<tr><th>তারিখ</th><th>ছুটি</th></tr>\n<tr><td>২৪ জানুয়ারি</td><td>শবে বরাত</td></tr>\n<tr><td>৭ মার্চ</td><td>শবে কদর</td></tr>\n<tr><td>৮, ৯, ১১ ও ১২ মার্চ</td><td>ঈদুল ফিতরের আগের দুই ও পরের দুই দিন</td></tr>\n<tr><td>১৪ এপ্রিল</td><td>বাংলা নববর্ষ</td></tr>\n<tr><td>১৫, ১৬, ১৮, ১৯ ও ২০ মে</td><td>ঈদুল আজহার আগের দুই ও পরের তিন দিন</td></tr>\n<tr><td>১৬ জুন</td><td>আশুরা</td></tr>\n<tr><td>৯ অক্টোবর</td><td>দুর্গাপূজার মহানবমী</td></tr>\n</table>\n<h2>সাধারণ ও নির্বাহী আদেশের ছুটির পার্থক্য</h2>\n<p><strong>সাধারণ ছুটি</strong> সবার জন্য প্রযোজ্য — জাতীয় দিবস ও প্রধান ধর্মীয় উৎসবের দিনগুলো এতে থাকে। <strong>নির্বাহী আদেশের ছুটি</strong> সরকারি কর্মকর্তা-কর্মচারীদের জন্য সরকারের সিদ্ধান্তে দেওয়া হয় — যেমন ঈদের আগে-পরের দিনগুলো। বেসরকারি প্রতিষ্ঠান, ব্যাংক, শিক্ষাপ্রতিষ্ঠান বা নিজস্ব আইনে পরিচালিত অফিসের ছুটি তাদের নিজস্ব নিয়মে হতে পারে; অত্যাবশ্যকীয় সেবায় কর্মরতদের ক্ষেত্রেও আলাদা ব্যবস্থা থাকে। তাই নিজের অফিস/প্রতিষ্ঠানের ছুটির নোটিশ মিলিয়ে নিন।</p>\n<h2>ঐচ্ছিক ছুটির নিয়ম</h2>\n<p>প্রজ্ঞাপনে বিভিন্ন ধর্মীয় সম্প্রদায়ের জন্য ঐচ্ছিক ছুটির তালিকাও আছে। একজন কর্মচারী নিজ ধর্ম অনুযায়ী <strong>বছরে সর্বোচ্চ তিন দিন</strong> ঐচ্ছিক ছুটি ভোগ করতে পারবেন; এজন্য বছরের শুরুতে উপযুক্ত কর্তৃপক্ষের আগাম অনুমোদন নিতে হয়। সাধারণ, নির্বাহী আদেশ ও সাপ্তাহিক ছুটির সঙ্গে যুক্ত করেও ঐচ্ছিক ছুটি নেওয়ার অনুমতি দেওয়া যেতে পারে — শর্ত প্রজ্ঞাপন অনুযায়ী।</p>\n<h2>ছুটির পরিকল্পনায় কাজে লাগবে</h2>\n<ul>\n<li>ঈদের ছুটিতে বাড়ি যাওয়ার পরিকল্পনা থাকলে ট্রেনের টিকিট আগেভাগে কাটুন — দেখুন <a href=\"/blogs/train-ticket-online-katar-niyom/\">অনলাইনে ট্রেনের টিকিট কাটার নিয়ম</a>।</li>\n<li>রমজান ও যাকাতের হিসাব আগেভাগে গুছিয়ে রাখুন — দেখুন <a href=\"/blogs/romjaner-age-jakater-hishab-guide/\">রমজানের আগে যাকাতের হিসাব</a>।</li>\n<li>সন্তানের স্কুল ভর্তির সময়সূচি ছুটির সঙ্গে মিলিয়ে দেখুন — দেখুন <a href=\"/blogs/school-bhorti-lottery-folafol-jachai-niyom/\">স্কুল ভর্তি লটারির ফলাফল যাচাইয়ের নিয়ম</a>।</li>\n<li>চাঁদ-সাপেক্ষ তারিখ বদলালে সরকারি ঘোষণা অনুযায়ী পরিকল্পনা হালনাগাদ করুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ২০২৭ সালে মোট কত দিন সরকারি ছুটি?</summary><p>প্রজ্ঞাপন অনুযায়ী সাধারণ ছুটি ১৫ দিন ও নির্বাহী আদেশে ১৪ দিন — মোট ২৯ দিন। ৭ দিন সাপ্তাহিক ছুটিতে পড়ায় কার্যত ২২ দিন ছুটি পাওয়া যাবে।</p></details>\n<details><summary>২. ২০২৭ সালে ঈদে কত দিন ছুটি?</summary><p>ঈদুল ফিতরে মোট ৫ দিন (১০ মার্চ সাধারণ ছুটি, আগে-পরে নির্বাহী আদেশে ৪ দিন) এবং ঈদুল আজহায় মোট ৬ দিন (১৭ মে সাধারণ ছুটি, আগে-পরে নির্বাহী আদেশে ৫ দিন)। তারিখ চাঁদ দেখা সাপেক্ষে।</p></details>\n<details><summary>৩. ছুটির তালিকা কোথায় পাব?</summary><p>জনপ্রশাসন মন্ত্রণালয়ের ওয়েবসাইটে (mopa.gov.bd) প্রজ্ঞাপন প্রকাশিত হয়; জাতীয় পোর্টাল bangladesh.gov.bd থেকেও সরকারি তথ্য যাচাই করা যায়।</p></details>\n<details><summary>৪. ঐচ্ছিক ছুটি কত দিন নেওয়া যায়?</summary><p>নিজ ধর্ম অনুযায়ী বছরে সর্বোচ্চ তিন দিন, উপযুক্ত কর্তৃপক্ষের আগাম অনুমোদন সাপেক্ষে।</p></details>\n<details><summary>৫. বেসরকারি অফিসেও কি একই ছুটি?</summary><p>প্রজ্ঞাপন সরকারি, আধা-সরকারি ও স্বায়ত্তশাসিত প্রতিষ্ঠানের জন্য। বেসরকারি প্রতিষ্ঠানের ছুটি তাদের নিজস্ব নিয়ম ও শ্রম আইন অনুযায়ী হতে পারে — নিজের প্রতিষ্ঠানের নোটিশ দেখুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/train-ticket-online-katar-niyom/\">অনলাইনে ট্রেনের টিকিট কাটার নিয়ম</a></li><li><a href=\"/blogs/school-bhorti-lottery-folafol-jachai-niyom/\">স্কুল ভর্তি লটারির ফলাফল যাচাইয়ের নিয়ম</a></li><li><a href=\"/blogs/romjaner-age-jakater-hishab-guide/\">রমজানের আগে যাকাতের হিসাব</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্য যাচাই করা হয়েছে ১৯ ডিসেম্বর ২০২৬। ছুটির তারিখ জনপ্রশাসন মন্ত্রণালয়ের প্রজ্ঞাপন অনুযায়ী; চাঁদ-সাপেক্ষ তারিখ ও পরবর্তী সরকারি পরিবর্তন প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/82-2027-sarkari-chuti-cover.webp", "cover_alt": "২০২৭ সালের সরকারি ছুটির তালিকা গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "২০২৭ সালের সরকারি ছুটির তালিকা | Repdoc", "meta_desc": "২০২৭ সালের সরকারি ছুটির পূর্ণ তালিকা: সাধারণ ১৫ দিন, নির্বাহী আদেশে ১৪ দিন, ঈদুল ফিতরে ৫ ও ঈদুল আজহায় ৬ দিন ছুটি — সব তারিখ ও ঐচ্ছিক ছুটির নিয়ম জানুন।", "official_topic": "chuti", "related_tool_label": "", "related_tool_url": "", "tags": "সরকারি ছুটি ২০২৭, ছুটির তালিকা, ঈদের ছুটি, নির্বাহী আদেশের ছুটি, ঐচ্ছিক ছুটি", "related": ["train-ticket-online-katar-niyom", "school-bhorti-lottery-folafol-jachai-niyom", "romjaner-age-jakater-hishab-guide"]}]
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
