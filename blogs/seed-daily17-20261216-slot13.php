<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 13:00 mouja map guide 2026-12-16. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1216-slot13') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['land-deeds']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category land-deeds id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "mouja-map-online-dekha-tolar-niyom", "title": "মৌজা ম্যাপ অনলাইনে দেখা ও তোলার নিয়ম — দাগ, শিট ও সার্টিফাইড কপি", "excerpt": "dlrms.land.gov.bd থেকে মৌজা ম্যাপ খোঁজা, দাগ নম্বর মেলানো, সঠিক শিট বেছে সার্টিফাইড কপির আবেদন ও ফির নিয়ম ধাপে ধাপে জানুন।", "content_html": "<p>খতিয়ানে জমির মালিক ও পরিমাণ লেখা থাকে, কিন্তু জমিটি মাঠে ঠিক কোথায়, কোন দাগের পাশে কোন দাগ, পাশে রাস্তা বা খাল আছে কি না — তা বোঝা যায় <strong>মৌজা ম্যাপ (নকশা)</strong> থেকে। জমি কেনার আগে, সীমানা নিয়ে বিরোধ মেটাতে কিংবা নামজারির কাজে ম্যাপ মিলিয়ে দেখা জরুরি। এখন সরকারি পোর্টাল থেকেই মৌজা ম্যাপ খোঁজা ও সার্টিফাইড কপির আবেদন করা যায় — এই গাইডে ধাপে ধাপে পুরো নিয়ম দেওয়া হলো।</p>\n<h2>এক নজরে: মৌজা ম্যাপ কোথায় পাবেন</h2>\n<table>\n<thead><tr><th>বিষয়</th><th>তথ্য</th></tr></thead>\n<tbody>\n<tr><td>ম্যাপ খোঁজা ও সার্টিফাইড কপির আবেদন</td><td>ভূমি রেকর্ড ও ম্যাপ সেবা — dlrms.land.gov.bd</td></tr>\n<tr><td>ডিজিটাল নকশা দেখা</td><td>ভূমি নকশা — map.land.gov.bd</td></tr>\n<tr><td>সব সেবার প্রবেশদ্বার</td><td>ভূমি তথ্য বাতায়ন — land.gov.bd</td></tr>\n<tr><td>খুঁজতে যা লাগবে</td><td>বিভাগ, জেলা, উপজেলা, জরিপের ধরন, মৌজা (জেএল নম্বরসহ), শিট ও দাগ নম্বর</td></tr>\n<tr><td>ফি</td><td>শিট অনুযায়ী নির্ধারিত সরকারি ফি; আবেদনের সময় পোর্টালে দেখানো অঙ্কই চূড়ান্ত</td></tr>\n<tr><td>সহায়তা</td><td>ভূমিসেবা হেল্পলাইন ১৬১২২</td></tr>\n</tbody>\n</table>\n<h2>মৌজা ম্যাপ কী</h2>\n<p>মৌজা হলো ভূমি রাজস্ব ও জরিপের সর্বনিম্ন ভৌগোলিক একক — সাধারণত এক বা একাধিক গ্রাম নিয়ে গঠিত। মৌজা ম্যাপে ওই মৌজার প্রতিটি জমির টুকরো আলাদা <strong>দাগ নম্বর</strong> দিয়ে আঁকা থাকে, সঙ্গে থাকে সীমানা, রাস্তা, খাল ও অন্যান্য চিহ্ন। বড় মৌজার ম্যাপ একাধিক <strong>শিটে</strong> ভাগ করা থাকে; প্রতিটি মৌজার একটি <strong>জেএল (J.L.) নম্বর</strong> থাকে।</p>\n<p>মনে রাখুন: অনলাইনে ম্যাপ <strong>দেখা</strong> আর <strong>সার্টিফাইড কপি</strong> নেওয়া দুটি আলাদা বিষয়। প্রিভিউ দেখে দাগের অবস্থান বোঝা যায়, কিন্তু অফিস বা আদালতে জমা দেওয়ার জন্য সার্টিফাইড কপি লাগে।</p>\n<h2>অনলাইনে মৌজা ম্যাপ খোঁজার ধাপ</h2>\n<ol>\n<li>ব্রাউজারে <strong>dlrms.land.gov.bd</strong> (ভূমি রেকর্ড ও ম্যাপ সেবা) খুলুন। land.gov.bd-এর সেবার তালিকা থেকেও \"ভূমি রেকর্ড ও ম্যাপ\" সেবায় যাওয়া যায়।</li>\n<li><strong>মৌজা ম্যাপ</strong> অংশে যান।</li>\n<li>পর্যায়ক্রমে বেছে নিন: <strong>বিভাগ → জেলা → উপজেলা/থানা → জরিপের ধরন → মৌজা</strong>। জরিপের ধরন হতে পারে সিএস, আরএস, বিএস/বিআরএসসহ এলাকাভেদে প্রযোজ্য জরিপ।</li>\n<li>মৌজা বেছে নিলে জেএল নম্বর ও শিটের তালিকা দেখা যাবে। আপনার দাগ যে শিটে পড়েছে, সেই শিটটি বেছে নিন।</li>\n<li>প্রিভিউতে দাগের আকার, আশপাশের দাগ, রাস্তা ও জলাশয় দেখে অবস্থান মিলিয়ে নিন।</li>\n</ol>\n<p>শুধু ডিজিটাল নকশা দেখতে চাইলে land.gov.bd-এর তালিকাভুক্ত <strong>\"ভূমি নকশা\" (map.land.gov.bd)</strong> সেবাটিও ব্যবহার করা যায়; তবে সেখানে সব এলাকার তথ্য সমানভাবে পাওয়া যাবে এমন নিশ্চয়তা নেই — এলাকার তথ্য ডিজিটাল করা হয়েছে কি না, তার ওপর প্রাপ্যতা নির্ভর করে।</p>\n<h2>দাগ নম্বর মেলানো</h2>\n<ul>\n<li>দলিল বা খতিয়ানে যে <strong>জরিপের</strong> দাগ নম্বর আছে, ম্যাপও সেই জরিপেরই বেছে নিন। এক জরিপের দাগ নম্বর অন্য জরিপের ম্যাপে মিলবে না — এটাই সবচেয়ে সাধারণ ভুল।</li>\n<li>দাগ নম্বর জানা না থাকলে আগে খতিয়ান অনুসন্ধান করে দাগ নম্বর বের করে নিন।</li>\n<li>ম্যাপে দাগের আকার ও প্রতিবেশী দাগগুলো মাঠের অবস্থানের সঙ্গে মিলিয়ে দেখুন; রাস্তা, খাল বা পুকুরের মতো স্থায়ী চিহ্ন মেলাতে সাহায্য করে।</li>\n</ul>\n<h2>সার্টিফাইড কপি কোথায় পাবেন</h2>\n<ol>\n<li>dlrms.land.gov.bd-তে মৌজা ও শিট বেছে প্রয়োজনীয় শিটটি ঝুড়ি/কার্টে যোগ করুন। পুরো মৌজার সব শিট কিনতে হয় না — আপনার দাগ যে শিটে, শুধু সেটিই নিন।</li>\n<li>চেকআউটে আবেদনকারীর তথ্য ও ডেলিভারির ঠিকানা দিন।</li>\n<li>ফি <strong>অনলাইনে</strong> পরিশোধ করুন (মোবাইল ব্যাংকিং/কার্ডসহ পোর্টালে দেখানো মাধ্যম)। আবেদন ও ফি অনলাইনেই নেওয়া হয় — নগদে কারো হাতে টাকা দেবেন না।</li>\n<li>আবেদনের পর সংশ্লিষ্ট দপ্তর ম্যাপ প্রস্তুত করে ডাকযোগে পাঠায়। পোর্টালের <strong>\"আবেদনের অবস্থা\"</strong> অংশে আবেদন নম্বর দিয়ে অবস্থা দেখা যায়।</li>\n</ol>\n<h2>মৌজা ম্যাপের ফি</h2>\n<p>মৌজা ম্যাপের ফি <strong>প্রতি শিট</strong> হিসেবে নির্ধারিত; ডাকযোগে নিলে ডাক মাশুল আলাদা যোগ হয়। ফির অঙ্ক সরকারি নির্দেশনায় সময়ে সময়ে পুনর্নির্ধারণ হয়, তাই এই লেখায় নির্দিষ্ট অঙ্ক বসানো হলো না — <strong>আবেদনের সময় পোর্টালের ঝুড়িতে যে মোট অঙ্ক দেখাবে, সেটাই চূড়ান্ত</strong>। টাকা দেওয়ার আগে শিট সংখ্যা ও মোট অঙ্ক মিলিয়ে নিন। নির্ধারিত ফির বাইরে অতিরিক্ত টাকা চাওয়া হলে ভূমিসেবা হেল্পলাইন <strong>১৬১২২</strong>-এ অভিযোগ করা যায়।</p>\n<h2>খতিয়ানের সঙ্গে মিলিয়ে দেখা</h2>\n<p>ম্যাপ হাতে পেলে শুধু দাগ দেখলেই হবে না — খতিয়ানের সঙ্গে মিলিয়ে দেখুন:</p>\n<ul>\n<li>মৌজার নাম ও জেএল নম্বর খতিয়ানের সঙ্গে মিলছে কি না</li>\n<li>জরিপের ধরন (সিএস/আরএস/বিএস ইত্যাদি) একই কি না</li>\n<li>খতিয়ানের দাগ নম্বর ও জমির পরিমাণ ম্যাপের দাগের সঙ্গে সঙ্গতিপূর্ণ কি না</li>\n<li>দাগের শ্রেণি ও অবস্থান (রাস্তার পাশে, খালের ধারে ইত্যাদি) বাস্তবের সঙ্গে মেলে কি না</li>\n</ul>\n<p>কোনো অমিল থাকলে জমি কেনা বা নামজারির আগে সংশ্লিষ্ট ভূমি অফিসে যাচাই করে নিন। ম্যাপ বা খতিয়ান একা মালিকানার পূর্ণ প্রমাণ নয় — দলিলের ধারাবাহিকতাসহ সব কাগজ মিলিয়ে দেখা উচিত।</p>\n<h2>সতর্কতা</h2>\n<ul>\n<li>শুধু সরকারি ঠিকানা ব্যবহার করুন: dlrms.land.gov.bd, map.land.gov.bd ও land.gov.bd। একই রকম দেখতে ভুয়া সাইটে ফি দেবেন না।</li>\n<li>ভুল জরিপ বা ভুল শিট বেছে ফি দিলে সেই শিট কাজে নাও লাগতে পারে — ফি দেওয়ার আগে মৌজা, জেএল, জরিপ ও শিট আবার মিলিয়ে নিন।</li>\n<li>অনলাইন প্রিভিউ সার্টিফাইড কপি নয়; দাপ্তরিক কাজে সার্টিফাইড কপিই জমা দিন।</li>\n<li>নির্ধারিত ফির বাইরে কেউ টাকা চাইলে দেবেন না; প্রয়োজনে ১৬১২২ নম্বরে জানান।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. মৌজা ম্যাপ অনলাইনে কোথায় পাব?</summary><p>ভূমি রেকর্ড ও ম্যাপ সেবায় (dlrms.land.gov.bd) মৌজা ম্যাপ অংশে বিভাগ, জেলা, উপজেলা, জরিপ ও মৌজা বেছে খুঁজতে হয়। ডিজিটাল নকশা দেখার জন্য map.land.gov.bd-ও আছে।</p></details><details><summary>২. আমার দাগ কোন শিটে আছে বুঝব কীভাবে?</summary><p>মৌজা বেছে নিলে শিটের তালিকা আসে। দাগ নম্বর জানা থাকলে প্রিভিউ দেখে কোন শিটে দাগটি পড়েছে মিলিয়ে নিন; শুধু সেই শিটের জন্যই আবেদন করুন।</p></details><details><summary>৩. দাগ নম্বর ম্যাপে মিলছে না কেন?</summary><p>সাধারণত ভুল জরিপ বেছে নেওয়ার কারণে। দলিল/খতিয়ানে যে জরিপের দাগ, ম্যাপও সেই জরিপের বেছে নিন।</p></details><details><summary>৪. সার্টিফাইড কপি কীভাবে হাতে পাব?</summary><p>অনলাইনে আবেদন ও ফি পরিশোধের পর ম্যাপ প্রস্তুত করে ডাকযোগে পাঠানো হয়। আবেদনের অবস্থা পোর্টালেই দেখা যায়।</p></details><details><summary>৫. ফি কত লাগবে?</summary><p>প্রতি শিটের নির্ধারিত সরকারি ফি, ডাকযোগে নিলে ডাক মাশুলসহ। অঙ্ক পুনর্নির্ধারণ হতে পারে বলে আবেদনের সময় পোর্টালে দেখানো মোট অঙ্কটাই ধরে নিন।</p></details></div>\n<h2>তথ্যসূত্র</h2>\n<ul><li>ভূমি তথ্য বাতায়ন (ভূমি রেকর্ড ও ম্যাপ, ভূমি নকশা সেবা ও হেল্পলাইন ১৬১২২): <a href=\"https://land.gov.bd/\" rel=\"noopener\">https://land.gov.bd/</a> (যাচাই: ১৬ ডিসেম্বর ২০২৬)</li><li>ভূমি রেকর্ড ও ম্যাপ সেবা: <a href=\"https://dlrms.land.gov.bd/\" rel=\"noopener\">https://dlrms.land.gov.bd/</a></li><li>ভূমি নকশা: <a href=\"https://map.land.gov.bd/\" rel=\"noopener\">https://map.land.gov.bd/</a></li></ul>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/khatian-jachai-guide/\">খতিয়ান যাচাই গাইড</a></li><li><a href=\"/blogs/jomi-porimap-simana-guide/\">জমির পরিমাপ ও সীমানা গাইড</a></li><li><a href=\"/blogs/online-e-porcha-khotian-tolar-niyom-guide/\">অনলাইনে পর্চা/খতিয়ান তোলার নিয়ম</a></li><li><a href=\"/blogs/khotiane-nam-bhul-songshodhon-mis-case-guide/\">খতিয়ানে নাম ভুল সংশোধন (মিস কেস) গাইড</a></li><li><a href=\"/blogs/category/land-deeds/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য। সর্বশেষ সরকারি নির্দেশনা প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/21-mouja-map-cover.webp", "cover_alt": "মৌজা ম্যাপ অনলাইনে দেখা ও তোলার গাইডের কভার", "cat": "land-deeds", "status": "published", "featured": 0, "meta_title": "মৌজা ম্যাপ অনলাইনে দেখা ও তোলার নিয়ম | Repdoc", "meta_desc": "মৌজা ম্যাপ অনলাইনে দেখার ধাপ, দাগ ও শিট মেলানো, সার্টিফাইড কপির আবেদন, ফি ও খতিয়ানের সঙ্গে মিলিয়ে দেখার নিয়ম জানুন।", "official_topic": "land", "related_tool_label": "", "related_tool_url": "", "tags": "মৌজা ম্যাপ, ভূমি সেবা, দাগ নম্বর, খতিয়ান", "related": ["khatian-jachai-guide", "jomi-porimap-simana-guide", "online-e-porcha-khotian-tolar-niyom-guide", "khotiane-nam-bhul-songshodhon-mis-case-guide"]}]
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
$urls[] = repdoc_canonical('blogs/category/land-deeds/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
