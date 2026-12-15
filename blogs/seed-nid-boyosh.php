<?php
declare(strict_types=1);
/** ONE-TIME seed — জাতীয় পরিচয়পত্রে বয়স সংশোধনের কাগজপত্র গাইড (2026-12-15), sarkari-seba, official_topic nid + jonmo songshodhon/jachai backlink sweep. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-nid-boyosh') { http_response_code(404); exit('Not found'); }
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
 "slug": "nid-boyosh-songshodhon-kagojpotro-guide",
 "title": "জাতীয় পরিচয়পত্রে বয়স সংশোধনের প্রয়োজনীয় কাগজপত্রসমূহ",
 "excerpt": "এনআইডিতে জন্ম তারিখ ভুল থাকলে SSC সনদ, চাকুরী বই/MPO, জন্ম নিবন্ধনসহ কোন কাগজ লাগবে, সত্যায়ন কারা করবেন, আবেদন কোথায় — নির্বাচন কমিশনের নির্দেশনা অনুযায়ী।",
 "content_html": "<p>জাতীয় পরিচয়পত্রে (এনআইডি) জন্ম তারিখ ভুল থাকলে বয়স সংশোধনের আবেদন করা যায়। তবে শুধু বললেই বয়স বদলায় না — সঠিক বয়সের পক্ষে প্রামাণিক দলিল দিতে হয়, আর সেই দলিল তদন্ত ও পরীক্ষা করেই নির্বাচন কমিশন সিদ্ধান্ত নেয়। কার কোন কাগজ লাগবে, তা নির্ভর করে আবেদনকারীর শিক্ষাগত যোগ্যতা ও পেশার ওপর। নিচের তালিকা নির্বাচন কমিশনের অফিসিয়াল পোর্টালের নির্দেশনা অনুযায়ী সাজানো। তথ্য যাচাই: ১৫ ডিসেম্বর ২০২৬, নির্বাচন কমিশনের জাতীয় পরিচয়পত্র সেবা পোর্টাল (services.nidw.gov.bd) থেকে সরাসরি।</p>\n<h2>এক নজরে: কার কোন কাগজ লাগবে</h2>\n<table>\n<thead><tr><th>আবেদনকারীর ধরন</th><th>প্রয়োজনীয় কাগজপত্র</th></tr></thead>\n<tbody>\n<tr><td>শিক্ষাগত যোগ্যতা ন্যূনতম এসএসসি/সমমান</td><td>এসএসসি/সমমান সনদপত্রের সত্যায়িত ফটোকপি</td></tr>\n<tr><td>এসএসসি নেই, কিন্তু সরকারি/স্বায়ত্তশাসিত/আধা-স্বায়ত্তশাসিত/সংবিধিবদ্ধ সংস্থায় চাকরি করেন</td><td>চাকুরী বই (সার্ভিস বুক) / মান্থলি পেমেন্ট অর্ডার (এমপিও)</td></tr>\n<tr><td>অন্যান্য ক্ষেত্রে</td><td>পাসপোর্ট / জন্ম নিবন্ধন সনদ / ড্রাইভিং লাইসেন্স / ট্রেড লাইসেন্স / কাবিননামার সত্যায়িত অনুলিপি</td></tr>\n<tr><td>এসএসসি সনদ নেই</td><td>সঠিক বয়সের পক্ষে সব দলিল; তদন্ত ও প্রয়োজনে ডাক্তারী পরীক্ষা সাপেক্ষে সিদ্ধান্ত</td></tr>\n<tr><td>প্রামাণিক কোনো দলিলই নেই</td><td>সংশ্লিষ্ট উপজেলা/জেলা নির্বাচন অফিসে আবেদন; তদন্ত সাপেক্ষে ব্যবস্থা</td></tr>\n</tbody>\n</table>\n<h2>এসএসসি বা সমমান পাস থাকলে</h2>\n<p>শিক্ষাগত যোগ্যতা ন্যূনতম এসএসসি/সমমান হলে বয়স/জন্ম তারিখ সংশোধনের প্রধান প্রমাণ হলো <strong>এসএসসি/সমমান পরীক্ষার সনদপত্র</strong>। আবেদনের সঙ্গে সনদের <strong>সত্যায়িত ফটোকপি</strong> জমা দিতে হবে। সনদে যে জন্ম তারিখ আছে, সংশোধন সাধারণত সেই তারিখ অনুযায়ীই চাওয়া যায় — তাই আবেদনের আগে সনদের তারিখ ভালো করে মিলিয়ে নিন। জন্ম তারিখ মিলিয়ে দেখতে <a href=\"/blogs/jonmo-nibondhon-jachai-guide/\">জন্ম নিবন্ধন যাচাইয়ের নিয়ম</a> দেখে নিতে পারেন।</p>\n<h2>এসএসসি না থাকলে, কিন্তু সরকারি চাকরি করলে</h2>\n<p>শিক্ষাগত যোগ্যতা এসএসসি/সমমানের কম হলেও যদি সরকারি, স্বায়ত্তশাসিত, আধা-স্বায়ত্তশাসিত কিংবা সংবিধিবদ্ধ কোনো সংস্থায় চাকরি করেন, তাহলে প্রমাণ হিসেবে <strong>চাকুরী বই (সার্ভিস বুক)</strong> অথবা <strong>মান্থলি পেমেন্ট অর্ডার (এমপিও)</strong> জমা দিতে হবে।</p>\n<h2>অন্যান্য ক্ষেত্রে</h2>\n<p>উপরের দুই ক্ষেত্রের বাইরে হলে নিচের যেকোনো দলিলের <strong>সত্যায়িত অনুলিপি</strong> দিতে হবে:</p>\n<ul>\n<li>পাসপোর্ট</li>\n<li>জন্ম নিবন্ধন সনদ</li>\n<li>ড্রাইভিং লাইসেন্স</li>\n<li>ট্রেড লাইসেন্স</li>\n<li>কাবিননামা</li>\n</ul>\n<p>প্রমাণ হিসেবে জন্ম নিবন্ধন সনদ ব্যবহার করলে সনদের তথ্য আগে ঠিক থাকা জরুরি — দরকার হলে <a href=\"/blogs/jonmo-nibondhon-songshodhon-guide/\">জন্ম নিবন্ধন সংশোধনের ধাপ ও ফি</a> জেনে নিন। এসএসসি/সমমান সনদ না থাকলে সঠিক বয়সের পক্ষে <strong>সব দলিল</strong> উপস্থাপন করে আবেদন করতে হয়। আবেদনের পর বিষয়টি তদন্ত করা হয় এবং প্রয়োজনে <strong>ডাক্তারী পরীক্ষা</strong> সাপেক্ষে সঠিক বয়স নির্ধারণ করে সংশোধন করা হয়।</p>\n<h2>কোনো প্রামাণিক দলিলই না থাকলে</h2>\n<p>জন্ম তারিখ যথাযথভাবে লেখা হয়নি অথচ হাতে প্রামাণিক কোনো দলিল নেই — এমন হলে <strong>সংশ্লিষ্ট উপজেলা/জেলা নির্বাচন অফিসে</strong> আবেদন করতে হবে। তদন্ত সাপেক্ষে প্রয়োজনীয় ব্যবস্থা নেওয়া হবে।</p>\n<h2>কপি সত্যায়ন কারা করতে পারবেন</h2>\n<p>আবেদনের সঙ্গে দেওয়া অনুলিপি নিচের ব্যক্তিরা সত্যায়ন করতে পারবেন:</p>\n<ul>\n<li>সংসদ সদস্য</li>\n<li>স্থানীয় সরকারের নির্বাচিত জনপ্রতিনিধি</li>\n<li>গেজেটেড সরকারি কর্মকর্তা</li>\n<li>মাধ্যমিক ও উচ্চ মাধ্যমিক শিক্ষা প্রতিষ্ঠানের প্রধান</li>\n</ul>\n<h2>ভাতার জন্য বয়স বাড়ানো যায় না</h2>\n<p>বয়স্ক ভাতা বা অন্য কোনো সরকারি সুবিধা পাওয়ার জন্য আইডি কার্ডে বয়স বাড়িয়ে দেওয়ার কোনো সুযোগ নেই। নির্বাচন কমিশনের স্পষ্ট নির্দেশনা: <strong>প্রামাণিক দলিল ছাড়া আইডি কার্ডে দেওয়া বয়স পরিবর্তন সম্ভব নয়</strong>; দলিল থাকলেও তা তদন্ত ও পরীক্ষা করে তবেই ব্যবস্থা নেওয়া হয়। তাই কারো কথায় বা টাকার বিনিময়ে বয়স বাড়িয়ে দেওয়ার প্রতিশ্রুতিতে বিশ্বাস করবেন না।</p>\n<h2>আবেদন কোথায় ও কীভাবে করবেন</h2>\n<p>সংশোধনের আবেদন করা যায়:</p>\n<ul>\n<li><strong>অনলাইনে</strong> — নির্বাচন কমিশনের জাতীয় পরিচয়পত্র সেবা পোর্টালে (services.nidw.gov.bd)। অনলাইন সেবা নিতে আগে ভোটার হতে হবে এবং পোর্টালে রেজিস্ট্রেশন করতে হবে; রেজিস্ট্রেশনের জন্য বর্তমান কার্ডের নম্বর, একটি কার্যকর মোবাইল নম্বর অথবা ইমেইল, জন্মতারিখ ও ঠিকানা সম্পর্কিত তথ্য লাগবে। মোবাইলে এনআইডি ওয়ালেট অ্যাপ দিয়ে মুখমণ্ডল যাচাই (Face Verification) করে প্রোফাইলে লগইন করতে হয়।</li>\n<li><strong>সরাসরি অফিসে</strong> — এনআইডি রেজিস্ট্রেশন উইং অথবা সংশ্লিষ্ট উপজেলা/থানা/জেলা নির্বাচন অফিসে।</li>\n</ul>\n<p>যেখানেই আবেদন করুন, সংশোধনের পক্ষে পর্যাপ্ত উপযুক্ত দলিল আবেদনের সঙ্গে সংযুক্ত করতে হবে।</p>\n<h2>ফি</h2>\n<p>তথ্য সংশোধনের জন্য ফি দিতে হয়। সঠিক ফির অঙ্ক আবেদনের ধরন অনুযায়ী <a href=\"https://services.nidw.gov.bd/nid-pub/fees\" rel=\"noopener\">নির্বাচন কমিশনের ফি হিসাব পেজে</a> জাতীয় পরিচয়পত্র নম্বর দিয়ে হিসাব করে দেখে নিন — আবেদনের আগে অফিসিয়াল পোর্টালেই অঙ্কটি যাচাই করা সবচেয়ে নিরাপদ।</p>\n<h2>আবেদনের আগে দুটি সতর্কতা</h2>\n<ul>\n<li><strong>এক তথ্য শুধু একবারই সংশোধন করা যায়।</strong> যুক্তিযুক্ত না হলে কোনো সংশোধনই গ্রহণযোগ্য হবে না। তাই আবেদনের আগে সঠিক জন্ম তারিখ ও দলিল পুরোপুরি নিশ্চিত হয়ে নিন।</li>\n<li><strong>অসম্পূর্ণ বা ত্রুটিপূর্ণ আবেদন বাতিল বলে গণ্য হবে।</strong> সব কাগজ সত্যায়িত ও স্পষ্ট কপি দিয়ে আবেদন করুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>বয়স সংশোধনে সবচেয়ে শক্ত প্রমাণ কোনটি?</summary><p>এসএসসি/সমমান সনদপত্র। শিক্ষাগত যোগ্যতা ন্যূনতম এসএসসি হলে সনদের সত্যায়িত ফটোকপিই প্রধান দলিল।</p></details><details><summary>এসএসসি সনদ না থাকলে কি বয়স সংশোধন করা যাবে?</summary><p>যাবে। সঠিক বয়সের পক্ষে সব দলিল (জন্ম নিবন্ধন সনদ, পাসপোর্ট, ড্রাইভিং লাইসেন্স, ট্রেড লাইসেন্স, কাবিননামা ইত্যাদির সত্যায়িত অনুলিপি) দিয়ে আবেদন করতে হবে; তদন্ত ও প্রয়োজনে ডাক্তারী পরীক্ষা সাপেক্ষে সিদ্ধান্ত হবে।</p></details><details><summary>আমার কাছে কোনো দলিলই নেই, কী করব?</summary><p>সংশ্লিষ্ট উপজেলা/জেলা নির্বাচন অফিসে আবেদন করুন। তদন্ত সাপেক্ষে প্রয়োজনীয় ব্যবস্থা নেওয়া হবে।</p></details><details><summary>বয়স্ক ভাতা পাওয়ার জন্য বয়স বাড়ানো যাবে কি?</summary><p>না। প্রামাণিক দলিল ছাড়া বয়স পরিবর্তন সম্ভব নয়, আর দলিল থাকলেও তদন্ত ও পরীক্ষা করেই সিদ্ধান্ত হয়।</p></details><details><summary>বয়স কতবার সংশোধন করা যায়?</summary><p>এক তথ্য শুধুমাত্র একবার সংশোধন করা যায়। যুক্তিযুক্ত না হলে সংশোধন গ্রহণযোগ্য হবে না।</p></details><details><summary>এনআইডি বয়স সংশোধনের ফি কত?</summary><p>ফি দিতে হয়। সঠিক অঙ্ক নির্বাচন কমিশনের পোর্টালের \"ফি হিসাব করুন\" পেজে জাতীয় পরিচয়পত্র নম্বর দিয়ে হিসাব করে দেখতে হবে।</p></details></div>\n<h2>তথ্যসূত্র</h2>\n<ul>\n<li>নির্বাচন কমিশন, জাতীয় পরিচয়পত্র সেবা পোর্টাল — সাধারণ জিজ্ঞাসা ও সংশোধন সংক্রান্ত নির্দেশনা: <a href=\"https://services.nidw.gov.bd/nid-pub/faq\" rel=\"noopener\">https://services.nidw.gov.bd/nid-pub/faq</a> (যাচাই: ১৫ ডিসেম্বর ২০২৬)</li>\n<li>একই পোর্টালের ফি হিসাব পেজ: <a href=\"https://services.nidw.gov.bd/nid-pub/fees\" rel=\"noopener\">https://services.nidw.gov.bd/nid-pub/fees</a></li>\n</ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য। আবেদনের সময় নির্বাচন কমিশনের সর্বশেষ নির্দেশনা প্রযোজ্য হবে।</em></p>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/jonmo-nibondhon-songshodhon-guide/\">জন্ম নিবন্ধন সংশোধন গাইড</a></li><li><a href=\"/blogs/jonmo-nibondhon-jachai-guide/\">জন্ম নিবন্ধন যাচাই গাইড</a></li><li><a href=\"/blogs/category/sarkari-seba/\">সরকারি সেবা ক্যাটাগরির সব গাইড</a></li></ul>",
 "cover_image": "blogs/uploads/nid-age-correction-cover-1.webp",
 "cover_alt": "জাতীয় পরিচয়পত্রে বয়স সংশোধনের প্রয়োজনীয় কাগজপত্র",
 "status": "published",
 "featured": 0,
 "meta_title": "জাতীয় পরিচয়পত্রে বয়স সংশোধন: প্রয়োজনীয় কাগজপত্র ও আবেদনের নিয়ম | Repdoc",
 "meta_desc": "এনআইডিতে জন্ম তারিখ ভুল থাকলে বয়স সংশোধনে কোন কাগজ লাগবে — SSC সনদ, চাকুরী বই/MPO, জন্ম নিবন্ধনসহ প্রামাণিক দলিল, সত্যায়ন, আবেদন ও ফি যাচাইয়ের নিয়ম জানুন।",
 "official_topic": "nid",
 "related_tool_label": "",
 "related_tool_url": "",
 "tags": "এনআইডি বয়স সংশোধন, জাতীয় পরিচয়পত্র সংশোধন, জন্ম তারিখ সংশোধন, এনআইডি সংশোধন কাগজপত্র, সরকারি সেবা"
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
$newLi = '<li><a href="/blogs/nid-boyosh-songshodhon-kagojpotro-guide/">জাতীয় পরিচয়পত্রে বয়স সংশোধনের প্রয়োজনীয় কাগজপত্রসমূহ</a></li>';
foreach (['jonmo-nibondhon-songshodhon-guide', 'jonmo-nibondhon-jachai-guide'] as $slug) {
    $post = blog_post_by_slug($slug, true);
    if (!$post) { echo "NOT FOUND $slug\n"; continue; }
    $c = (string) $post['content_html'];
    if (strpos($c, 'href="/blogs/nid-boyosh-songshodhon-kagojpotro-guide/"') !== false) { echo "SKIP linked $slug\n"; continue; }
    if ($slug === 'jonmo-nibondhon-songshodhon-guide') {
        $faqPos = strpos($c, 'এনআইডির সঙ্গে জন্ম নিবন্ধনের তথ্য মিল না থাকলে');
        if ($faqPos !== false) {
            $pEnd = strpos($c, '</p>', $faqPos);
            if ($pEnd !== false) {
                $ctx = ' এনআইডির দিকের কাগজপত্রের জন্য দেখুন: <a href="/blogs/nid-boyosh-songshodhon-kagojpotro-guide/">জাতীয় পরিচয়পত্রে বয়স সংশোধনের কাগজপত্র</a>।';
                $c = substr($c, 0, $pEnd) . $ctx . substr($c, $pEnd);
                echo "CONTEXTUAL FAQ LINK $slug\n";
            }
        } else echo "FAQ ANCHOR NOT FOUND $slug\n";
    }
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
