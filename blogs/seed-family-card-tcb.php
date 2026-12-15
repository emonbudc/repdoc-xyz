<?php
declare(strict_types=1);
/** ONE-TIME seed — ফ্যামিলি কার্ড বনাম টিসিবি স্মার্ট কার্ড গাইড (2026-12-15), sarkari-seba, official_topic family-card + VWB backlink. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-family-card-tcb') { http_response_code(404); exit('Not found'); }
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
echo $catId > 0 ? "category sarkari-seba id=$catId\n" : "CATEGORY MISSING\n";
if ($catId === 0) exit;
$postJson = <<<'POST_JSON'
{
 "slug": "family-card-vs-tcb-smart-card-guide",
 "title": "ফ্যামিলি কার্ড ও টিসিবি স্মার্ট কার্ড: কোনটা কী?",
 "excerpt": "টিসিবি স্মার্ট ফ্যামিলি কার্ডে কম দামে তেল-ডাল-চিনি, আর নতুন ফ্যামিলি কার্ডে নারী প্রধানের নামে মাসে ২,৫০০ টাকা — কারা পাবেন, কারা পাবেন না, জরিপে নির্বাচন কীভাবে হবে।",
 "content_html": "<p>এখন দুই ধরনের “ফ্যামিলি কার্ড” নিয়ে কথা হচ্ছে। দুটি আলাদা কর্মসূচি:</p>\n<ul>\n<li><strong>টিসিবি স্মার্ট ফ্যামিলি কার্ড</strong> — কম দামে তেল, ডাল, চিনি কেনার কার্ড।</li>\n<li><strong>নতুন ফ্যামিলি কার্ড</strong> — গরিব পরিবারের নারী প্রধানের নামে মাসে <strong>২,৫০০ টাকা</strong> নগদ সহায়তা। টাকা সরাসরি তাঁর মোবাইল ওয়ালেট (যেমন বিকাশ) বা ব্যাংক হিসাবে যায়।</li>\n</ul>\n<h2>এক নজরে</h2>\n<table>\n<thead><tr><th>বিষয়</th><th>টিসিবি স্মার্ট ফ্যামিলি কার্ড</th><th>নতুন ফ্যামিলি কার্ড</th></tr></thead>\n<tbody>\n<tr><td>সুবিধা</td><td>কম দামে তেল, ডাল, চিনি (কোনো মাসে চাল)</td><td>মাসে ২,৫০০ টাকা নগদ</td></tr>\n<tr><td>কারা পাবেন</td><td>স্থানীয় সরকারের তালিকায় নির্বাচিত নিম্ন আয়ের পরিবার</td><td>জরিপের স্কোরে যোগ্য গরিব পরিবারের নারী প্রধান</td></tr>\n<tr><td>আবেদন</td><td>খোলা আবেদন নেই, তালিকা অনুযায়ী</td><td>অনলাইন আবেদন নেই, বাড়ি বাড়ি জরিপে নির্বাচন</td></tr>\n<tr><td>পরিচালনা</td><td>টিসিবি (বাণিজ্য মন্ত্রণালয়)</td><td>সমাজকল্যাণ মন্ত্রণালয়</td></tr>\n</tbody>\n</table>\n<h2>কারা নতুন ফ্যামিলি কার্ড পাবেন</h2>\n<p>কার্ড দেওয়া হয় গরিব পরিবারের নারী প্রধানের (মায়ের) নামে, যাতে টাকাটা সরাসরি নারীর হাতে পৌঁছায়। বাড়ি বাড়ি জরিপে পরিবারের আর্থিক অবস্থার স্কোর হিসাব করে যোগ্য পরিবার বাছাই করা হয়। নীতিমালা অনুযায়ী পর্যায়ক্রমে প্রায় ২ কোটি নারী পরিবার প্রধানকে এই সহায়তার আওতায় আনার লক্ষ্য রয়েছে।</p>\n<h2>কারা নতুন ফ্যামিলি কার্ড পাবেন না</h2>\n<p>ফ্যামিলি কার্ড বাস্তবায়ন নীতিমালা, ২০২৬ অনুযায়ী নিচের যেকোনো একটি থাকলে পরিবারটি এই কার্ড পাবে না:</p>\n<ol>\n<li>জরিপের হিসাবে পরিবারের আর্থিক অবস্থার স্কোর নির্ধারিত সীমার উপরে হলে</li>\n<li>পরিবারে নিয়মিত সরকারি বেতন থাকলে (এমপিওভুক্ত শিক্ষকসহ)</li>\n<li>পরিবারে নিয়মিত সরকারি পেনশন থাকলে</li>\n<li>ব্যাংক বা সঞ্চয়পত্রে ৫ লাখ টাকার বেশি সঞ্চয় থাকলে</li>\n<li>বিআরটিএ-নিবন্ধিত তিন বা চার চাকার গাড়ি থাকলে</li>\n<li>ট্রেড লাইসেন্সসহ ব্যবসা প্রতিষ্ঠান থাকলে</li>\n<li>নিয়মিত আয়কর দিলে</li>\n<li>বসতভিটাসহ আধা একর বা তার বেশি জমি থাকলে</li>\n</ol>\n<h2>টিসিবি কার্ড থাকলে কী হবে</h2>\n<p>একই পরিবার দুটি সুবিধা একসঙ্গে পাবে না। <strong>নতুন ফ্যামিলি কার্ডে যোগ দিলে পরিবারের টিসিবি স্মার্ট কার্ডের সুবিধা বাতিল বা স্থগিত হয়ে যাবে।</strong> কিছু অন্য ভাতার ক্ষেত্রেও একই নিয়ম প্রযোজ্য।</p>\n<h2>নির্বাচন কীভাবে হবে — অনলাইনে আবেদন নয়</h2>\n<ul>\n<li>ফ্যামিলি কার্ডের জন্য <strong>অনলাইনে আবেদন করার কোনো ব্যবস্থা নেই</strong>। কেউ অনলাইনে “রেজিস্ট্রেশন” করে দেওয়ার কথা বললে তা ভুয়া।</li>\n<li>সরকারের তথ্য সংগ্রহকারীরা বাড়ি বাড়ি গিয়ে পরিবারের তথ্য নিচ্ছেন। সেই তথ্য যাচাই করে যোগ্য পরিবার বাছাই করা হবে।</li>\n<li>সারা দেশে তথ্য সংগ্রহ <strong>১৭ ডিসেম্বর ২০২৬-এর মধ্যে</strong> শেষ করার নির্দেশ দেওয়া হয়েছে। তথ্য সংগ্রহকারী এখনো আপনার বাড়িতে না এলে ইউনিয়ন পরিষদ কার্যালয়ে যোগাযোগ করুন।</li>\n<li>জরিপের সময় নারী প্রধানের এনআইডি হাতের কাছে রাখুন এবং সঠিক তথ্য দিন। ভুল বা লুকানো তথ্য ধরা পড়লে পরিবার তালিকা থেকে বাদ পড়তে পারে।</li>\n</ul>\n<h2>টিসিবি স্মার্ট কার্ডে এখন যা পাওয়া যায়</h2>\n<p>সর্বশেষ প্রকাশিত দাম অনুযায়ী প্রতি মাসে:</p>\n<table>\n<thead><tr><th>পণ্য</th><th>পরিমাণ</th><th>দাম</th></tr></thead>\n<tbody>\n<tr><td>সয়াবিন তেল</td><td>২ লিটার</td><td>লিটারপ্রতি ১০০ টাকা</td></tr>\n<tr><td>মসুর ডাল</td><td>২ কেজি</td><td>কেজিপ্রতি ৬০ টাকা</td></tr>\n<tr><td>চিনি</td><td>১ কেজি</td><td>৭০ টাকা</td></tr>\n</tbody>\n</table>\n<p>সব মিলিয়ে মাসে ৩৯০ টাকা। কোনো কোনো মাসে কেজিপ্রতি ৩০ টাকায় চালও দেওয়া হয়েছে, সরবরাহ থাকলে। প্রতি মাসে কোন পণ্য দেওয়া হবে, টিসিবি বিক্রির আগে জানিয়ে দেয়।</p>\n<h2>সাধারণ প্রশ্ন</h2>\n<div class=\"blog-faq\"><details open><summary>অনলাইনে আবেদন করা যাবে কি?</summary><p>না। ফ্যামিলি কার্ডের জন্য অনলাইনে আবেদনের কোনো ব্যবস্থা নেই। বাড়ি বাড়ি জরিপের তথ্য যাচাই করে যোগ্য পরিবার বাছাই করা হবে।</p></details><details><summary>মাসে কত টাকা পাওয়া যাবে?</summary><p>নির্বাচিত পরিবারের নারী প্রধান মাসে ২,৫০০ টাকা পাবেন, সরাসরি তাঁর মোবাইল ওয়ালেট বা ব্যাংক হিসাবে।</p></details><details><summary>টিসিবি কার্ড থাকলে কী হবে?</summary><p>নতুন ফ্যামিলি কার্ডে যোগ দিলে পরিবারের টিসিবি স্মার্ট কার্ডের সুবিধা বাতিল বা স্থগিত হয়ে যাবে। দুটি সুবিধা একসঙ্গে পাওয়া যাবে না।</p></details><details><summary>কারা ফ্যামিলি কার্ড পাবেন না?</summary><p>নীতিমালা, ২০২৬ অনুযায়ী আটটি শর্তের যেকোনো একটি থাকলে পাবেন না — যেমন পরিবারে নিয়মিত সরকারি বেতন বা পেনশন, ৫ লাখ টাকার বেশি সঞ্চয়, নিবন্ধিত গাড়ি, ট্রেড লাইসেন্সসহ ব্যবসা, নিয়মিত আয়কর, কিংবা বসতভিটাসহ আধা একর বা বেশি জমি।</p></details><details><summary>জরিপকারী বাড়িতে না এলে কী করব?</summary><p>১৭ ডিসেম্বর ২০২৬-এর মধ্যে সারা দেশে তথ্য সংগ্রহ শেষ করার নির্দেশ আছে। তথ্য সংগ্রহকারী এখনো না এলে ইউনিয়ন পরিষদ কার্যালয়ে যোগাযোগ করুন।</p></details></div>\n<h2>সতর্কতা</h2>\n<p>ফ্যামিলি কার্ড বা টিসিবি স্মার্ট কার্ডের নামে অচেনা লিংকে ক্লিক করে NID নম্বর, OTP, PIN কিংবা ব্যাংক/মোবাইল ব্যাংকিংয়ের তথ্য দেবেন না। আবেদন বা কার্ড পাইয়ে দেওয়ার নামে কেউ টাকা চাইলে টাকা দেবেন না, আর NID বা প্রয়োজনীয় কাগজের মূল কপি কারও হাতে দেবেন না। সন্দেহ হলে আগে সংশ্লিষ্ট সরকারি দপ্তর/ইউনিয়ন পরিষদ থেকে যাচাই করে নিন।</p>\n<h2>তথ্যসূত্র</h2>\n<ul>\n<li>সমাজকল্যাণ মন্ত্রণালয়: <a href=\"https://msw.gov.bd\" rel=\"noopener\">https://msw.gov.bd</a></li>\n<li>সামাজিক সুরক্ষা কর্মসূচি (ক্যাবিনেট বিভাগ): <a href=\"https://socialprotection.gov.bd\" rel=\"noopener\">https://socialprotection.gov.bd</a></li>\n<li>Orthoneeti গাইড (তথ্য যাচাই: ১৭ নভেম্বর ২০২৬) ও ডিসেম্বর ২০২৬-এর সংবাদ প্রতিবেদন</li>\n</ul>\n<p><em>নোট: এই লেখা সাধারণ তথ্যের জন্য, সরকারি বিজ্ঞপ্তি নয়। নিয়ম, দাম ও নির্বাচন সরকার নির্ধারণ করে এবং বদলাতে পারে; চূড়ান্ত তথ্যের জন্য ইউনিয়ন পরিষদ কার্যালয়ে যোগাযোগ করুন।</em></p>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/vwb-abedon-guide/\">ভিডব্লিউবি (VWB) আবেদন গাইড</a></li><li><a href=\"/blogs/category/sarkari-seba/\">সরকারি সেবা ক্যাটাগরির সব গাইড</a></li></ul>",
 "cover_image": "blogs/uploads/family-card-vs-tcb-card-cover-5.webp",
 "cover_alt": "ফ্যামিলি কার্ড বনাম টিসিবি কার্ড গাইডের কভার",
 "status": "published",
 "featured": 0,
 "meta_title": "ফ্যামিলি কার্ড বনাম টিসিবি স্মার্ট কার্ড — কোনটা কী, কারা পাবেন | Repdoc",
 "meta_desc": "নতুন ফ্যামিলি কার্ডে মাসে ২,৫০০ টাকা নারী প্রধানের নামে, টিসিবি স্মার্ট কার্ডে কম দামে তেল-ডাল-চিনি। কারা পাবেন না (৮ শর্ত), অনলাইন আবেদন নেই — জরিপে নির্বাচন, দুটি একসঙ্গে নয়।",
 "official_topic": "family-card",
 "related_tool_label": "",
 "related_tool_url": "",
 "tags": "ফ্যামিলি কার্ড, টিসিবি স্মার্ট কার্ড, ফ্যামিলি কার্ড বনাম টিসিবি কার্ড, মাসে ২৫০০ টাকা, সামাজিক সুরক্ষা, সরকারি সেবা"
}
POST_JSON;
$p = json_decode($postJson, true);
if (!is_array($p)) { echo "JSON DECODE FAILED\n"; exit; }
$p['category_id'] = $catId;
$p['published_at'] = date('Y-m-d H:i:s');
$urls = [];
$st = $db->prepare('SELECT id FROM blog_posts WHERE slug = ?');
$st->execute([$p['slug']]);
$existing = (int) ($st->fetchColumn() ?: 0);
if ($existing > 0) { echo "post exists id=$existing\n"; $urls[] = repdoc_canonical('blogs/' . $p['slug'] . '/'); }
else {
    $id = blog_admin_save_post($p, 0);
    echo $id > 0 ? "post created id=$id\n" : "post FAILED\n";
    if ($id > 0) $urls[] = repdoc_canonical('blogs/' . $p['slug'] . '/');
}
$newLi = '<li><a href="/blogs/family-card-vs-tcb-smart-card-guide/">ফ্যামিলি কার্ড ও টিসিবি স্মার্ট কার্ড: কোনটা কী?</a></li>';
foreach (['vwb-abedon-guide'] as $slug) {
    $post = blog_post_by_slug($slug, true);
    if (!$post) { echo "NOT FOUND $slug\n"; continue; }
    $c = (string) $post['content_html'];
    if (strpos($c, 'href="/blogs/family-card-vs-tcb-smart-card-guide/"') !== false) { echo "SKIP linked $slug\n"; continue; }
    $pos = strpos($c, '<h2>সম্পর্কিত গাইড</h2>');
    if ($pos === false) $pos = strpos($c, '<h2>আরও পড়ুন</h2>');
    if ($pos !== false) {
        $ulEnd = strpos($c, '</ul>', $pos);
        if ($ulEnd === false) { echo "ABORT no list $slug\n"; continue; }
        $c = substr($c, 0, $ulEnd) . $newLi . substr($c, $ulEnd);
    } else {
        $c .= "\n<h2>সম্পর্কিত গাইড</h2>\n<ul>" . $newLi . '</ul>' . "\n";
    }
    $d = $post; unset($d['cat_slug'], $d['cat_name']);
    $d['content_html'] = $c;
    $d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
    $saved = blog_admin_save_post($d, (int) $post['id']);
    echo ($saved > 0 ? "BACKLINK $slug\n" : "SAVE FAILED $slug\n");
    if ($saved > 0) $urls[] = repdoc_canonical('blogs/' . $slug . '/');
}
$urls[] = repdoc_canonical('blogs/category/sarkari-seba/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit($urls);
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
echo "DONE\n";
