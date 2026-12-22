<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 20:00 police cadet si 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot20') { http_response_code(404); exit('Not found'); }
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
[{"slug": "police-cadet-si-abedon-niyom-2026", "title": "পুলিশ ক্যাডেট সাব-ইন্সপেক্টর (SI) আবেদনের নিয়ম ও শেষ তারিখ ২০২৬", "excerpt": "ক্যাডেট এসআই (নিরস্ত্র) আবেদন শেষ ২৬ ডিসেম্বর ২০২৬ রাত ১১:৫৯ — যোগ্যতা, বয়স, শারীরিক মাপ, ৯৮ ও ২২৩ টাকা ফির এসএমএস নিয়ম ও নির্বাচন ধাপ অফিসিয়াল বিজ্ঞপ্তি থেকে।", "content_html": "<p>বাংলাদেশ পুলিশে <strong>ক্যাডেট সাব-ইন্সপেক্টর (নিরস্ত্র)</strong> পদে নিয়োগ বিজ্ঞপ্তি ২০২৬ প্রকাশিত হয়েছে ৩ ডিসেম্বর ২০২৬। নারী ও পুরুষ উভয় প্রার্থী শুধু অনলাইনে আবেদন করতে পারবেন — আবেদন শুরু <strong>৬ ডিসেম্বর ২০২৬ সকাল ১০টা</strong>, শেষ সময় <strong>২৬ ডিসেম্বর ২০২৬ রাত ১১টা ৫৯ মিনিট</strong>। বিজ্ঞপ্তিতে শূন্য পদের নির্দিষ্ট সংখ্যা উল্লেখ করা হয়নি; কর্তৃপক্ষ পদের সংখ্যা বাড়ানো-কমানোর অধিকার সংরক্ষণ করেছে। শেষ মুহূর্তের প্রযুক্তিগত ঝামেলা এড়াতে দেরি না করে আবেদন সম্পন্ন করুন।</p>\n<h2>এক নজরে</h2>\n<ul>\n<li><strong>পদ:</strong> ক্যাডেট সাব-ইন্সপেক্টর অব পুলিশ (নিরস্ত্র)</li>\n<li><strong>আবেদনের মাধ্যম:</strong> শুধু অনলাইন — police.teletalk.com.bd পোর্টালে</li>\n<li><strong>শেষ তারিখ:</strong> ২৬ ডিসেম্বর ২০২৬, রাত ১১:৫৯</li>\n<li><strong>ফি:</strong> প্রথম ধাপে (শারীরিক মাপ, কাগজপত্র যাচাই ও শারীরিক সক্ষমতা পরীক্ষা) ৯৮ টাকা; ওই ধাপে উত্তীর্ণদের লিখিত ধাপে আরও ২২৩ টাকা — দুটোই অফেরতযোগ্য, টেলিটক প্রি-পেইড এসএমএসে</li>\n<li><strong>প্রশিক্ষণ:</strong> চূড়ান্তভাবে নির্বাচিতদের বাংলাদেশ পুলিশ একাডেমি, সারদা, রাজশাহীতে ১ বছরের মৌলিক প্রশিক্ষণ</li>\n</ul>\n<h2>যোগ্যতা</h2>\n<ul>\n<li><strong>শিক্ষা:</strong> অনুমোদিত বিশ্ববিদ্যালয় থেকে ন্যূনতম স্নাতক বা সমমানের ডিগ্রি।</li>\n<li><strong>বয়স:</strong> ১ সেপ্টেম্বর ২০২৬ তারিখে ১৯ থেকে ২৭ বছর। বীর মুক্তিযোদ্ধা, শহিদ মুক্তিযোদ্ধা বা বীরাঙ্গনার সন্তানের ক্ষেত্রে সর্বোচ্চ ৩২ বছর; কোটা জনপ্রশাসন মন্ত্রণালয়ের ২৩ জুলাই ২০২৪ তারিখের স্মারক অনুযায়ী। বয়স হিসাবের নিয়ম দেখুন: <a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাবের নিয়ম</a>।</li>\n<li><strong>জাতীয়তা ও বৈবাহিক অবস্থা:</strong> জন্মসূত্রে বাংলাদেশের স্থায়ী নাগরিক; অবিবাহিত হতে হবে (তালাকপ্রাপ্ত গ্রহণযোগ্য নয়) এবং শিক্ষানবিশকাল শেষ না হওয়া পর্যন্ত অবিবাহিত থাকতে হবে।</li>\n<li><strong>কম্পিউটার:</strong> কম্পিউটার ব্যবহারের দক্ষতা ও অভিজ্ঞতা থাকতে হবে; শারীরিক মাপ ও কাগজপত্র যাচাইয়ের সময় এমএস অফিস, ওয়েব ব্রাউজিং ও ট্রাবলশুটিংয়ের ওপর কমপক্ষে ৩ সপ্তাহের কম্পিউটার প্রশিক্ষণের সনদের মূল কপি দেখাতে হবে।</li>\n</ul>\n<h2>শারীরিক মাপ</h2>\n<ul>\n<li><strong>উচ্চতা:</strong> পুরুষ কমপক্ষে ৫ ফুট ৬ ইঞ্চি (১.৬৭৬৪ মিটার); নারী কমপক্ষে ৫ ফুট ৪ ইঞ্চি (১.৬২৫৬ মিটার)।</li>\n<li><strong>বুকের মাপ (পুরুষ):</strong> স্বাভাবিক ৩২ ইঞ্চি, সম্প্রসারিত ৩৪ ইঞ্চি; নারীদের ক্ষেত্রে প্রযোজ্য নয়।</li>\n<li><strong>ওজন:</strong> বয়স ও উচ্চতার সঙ্গে অনুমোদিত অনুপাতে; <strong>দৃষ্টিশক্তি:</strong> ৬/৬।</li>\n</ul>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li>police.teletalk.com.bd পোর্টালে গিয়ে ক্যাডেট সাব-ইন্সপেক্টর (নিরস্ত্র) পদের আবেদন ফরম পূরণ করুন; ছবি ও স্বাক্ষর নির্দেশনা অনুযায়ী আপলোড করুন।</li>\n<li>ফরম জমা দিলে একটি <strong>USER ID</strong> পাবেন — লিখে সংরক্ষণ করুন।</li>\n<li>ফরম পূরণের <strong>৭২ ঘণ্টার মধ্যে</strong> টেলিটক প্রি-পেইড নম্বর থেকে দুটি এসএমএসে ৯৮ টাকা ফি পরিশোধ করুন (নিচের ধাপ)। <strong>ফি পরিশোধ না করলে অনলাইন আবেদন গৃহীত হবে না।</strong></li>\n<li>শেষ সময়ের কাছাকাছি ফরম জমা দিলে ৭২ ঘণ্টার ফি-পরিশোধের সময়সীমা ২৬ ডিসেম্বর রাত ১১:৫৯-এর পর পর্যন্ত যাবে কি না, বিজ্ঞপ্তিতে তা স্পষ্ট করা হয়নি — তাই শেষ দিনের অপেক্ষা না করে আগেই ফি দিয়ে আবেদন সম্পন্ন করুন।</li>\n</ol>\n<h2>ফি পরিশোধের এসএমএস নিয়ম</h2>\n<p>দুই ধাপের ফিই টেলিটক প্রি-পেইড নম্বর থেকে <strong>16222</strong> নম্বরে দুটি করে এসএমএস পাঠিয়ে দিতে হয়। সাধারণ টেলিটক ফি-পদ্ধতি দেখুন: <a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a>।</p>\n<ul>\n<li><strong>প্রথম ধাপ (৯৮ টাকা):</strong> প্রথম এসএমএস <strong>SIP USER ID</strong> (যেমন SIP ABCDEF) পাঠান 16222 নম্বরে — নম্বরে কমপক্ষে ৯৮ টাকা ব্যালেন্স থাকতে হবে। ফিরতি এসএমএসে ১০ সংখ্যার PIN NUMBER আসবে; দ্বিতীয় এসএমএসে <strong>SIP YES PIN NUMBER</strong> পাঠালে ফি কেটে USER ID ও PASSWORD জানিয়ে দেওয়া হবে।</li>\n<li><strong>দ্বিতীয় ধাপ (২২৩ টাকা):</strong> শারীরিক সক্ষমতা পরীক্ষায় উত্তীর্ণরা USER ID ও PASSWORD দিয়ে আবার অনলাইনে আবেদন করে একই পদ্ধতিতে (SIP USER ID, তারপর SIP YES PIN NUMBER) ২২৩ টাকা পরিশোধ করবেন।</li>\n<li>USER ID ও PASSWORD কারও সঙ্গে শেয়ার করবেন না; সরকারি ফি ছাড়া চাকরি পাইয়ে দেওয়ার নামে কেউ টাকা চাইলে দেবেন না — পুলিশ কেউ PIN/OTP চাইবে না। থানায় অনলাইন জিডির নিয়ম জানতে দেখুন: <a href=\"/blogs/online-gd-korar-niyom-thana/\">অনলাইন জিডি করার নিয়ম</a>।</li>\n</ul>\n<h2>নির্বাচন প্রক্রিয়া</h2>\n<ol>\n<li><strong>প্রাথমিক বাছাই:</strong> এসএসসি, এইচএসসি ও স্নাতকের ফলাফল এবং উচ্চতার ভিত্তিতে নির্দিষ্ট সংখ্যক প্রার্থীকে শারীরিক মাপ, কাগজপত্র যাচাই ও শারীরিক সক্ষমতা পরীক্ষার (PET) জন্য বাছাই করা হবে; কেন্দ্র, তারিখ ও সময় এসএমএসে জানানো হবে।</li>\n<li><strong>শারীরিক সক্ষমতা পরীক্ষা:</strong> ৭টি ইভেন্ট — দৌড়, লং জাম্প, হাই জাম্প, পুশ-আপ, সিট-আপ, ড্র্যাগিং ও রোপ ক্লাইম্বিং; সঙ্গে প্রয়োজনীয় মূল কাগজপত্র (কম্পিউটার প্রশিক্ষণের সনদসহ) নিতে হবে।</li>\n<li><strong>লিখিত ও মনস্তত্ত্ব পরীক্ষা (মোট ২৫০ নম্বর):</strong> ইংরেজি ও বাংলা রচনা ১০০ নম্বর/৩ ঘণ্টা, সাধারণ জ্ঞান ও গণিত ১০০ নম্বর/৩ ঘণ্টা, মনস্তত্ত্ব ৫০ নম্বর/১ ঘণ্টা।</li>\n<li><strong>কম্পিউটার দক্ষতা পরীক্ষা:</strong> এমএস অফিস, ওয়েব ব্রাউজিং ও ট্রাবলশুটিং।</li>\n<li><strong>বুদ্ধিমত্তা ও মৌখিক পরীক্ষা:</strong> ৫০ নম্বর।</li>\n<li><strong>স্বাস্থ্য পরীক্ষা:</strong> কেন্দ্রীয় পুলিশ হাসপাতাল, রাজারবাগ, ঢাকায়; মেডিকেল বোর্ডের সিদ্ধান্তই চূড়ান্ত।</li>\n<li><strong>চূড়ান্ত মনোনয়ন:</strong> স্বাস্থ্য পরীক্ষায় উপযুক্ত ও পুলিশ ভেরিফিকেশন সন্তোষজনক হলে সারদা পুলিশ একাডেমিতে ১ বছরের মৌলিক প্রশিক্ষণ।</li>\n</ol>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. পুলিশ ক্যাডেট এসআই আবেদনের শেষ তারিখ কবে?</summary><p>২৬ ডিসেম্বর ২০২৬ রাত ১১টা ৫৯ মিনিট। আবেদন শুরু হয়েছে ৬ ডিসেম্বর ২০২৬ সকাল ১০টায়, শুধু police.teletalk.com.bd পোর্টালে অনলাইনে।</p></details>\n<details><summary>২. আবেদনের যোগ্যতা কী?</summary><p>ন্যূনতম স্নাতক বা সমমানের ডিগ্রি, ১ সেপ্টেম্বর ২০২৬ তারিখে বয়স ১৯–২৭ বছর (মুক্তিযোদ্ধা-সন্তানদের সর্বোচ্চ ৩২), অবিবাহিত, এবং কমপক্ষে ৩ সপ্তাহের কম্পিউটার প্রশিক্ষণের সনদ (এমএস অফিস, ওয়েব ব্রাউজিং, ট্রাবলশুটিং) মূল কপি যাচাইয়ের সময় দেখাতে হবে।</p></details>\n<details><summary>৩. উচ্চতা কত লাগবে?</summary><p>পুরুষ কমপক্ষে ৫ ফুট ৬ ইঞ্চি, নারী কমপক্ষে ৫ ফুট ৪ ইঞ্চি। পুরুষের বুকের মাপ স্বাভাবিক ৩২ ও সম্প্রসারিত ৩৪ ইঞ্চি; দৃষ্টিশক্তি ৬/৬।</p></details>\n<details><summary>৪. আবেদন ফি কত ও কীভাবে দেব?</summary><p>প্রথম ধাপে ৯৮ টাকা, শারীরিক পরীক্ষায় উত্তীর্ণদের লিখিত ধাপে ২২৩ টাকা — দুটোই অফেরতযোগ্য। টেলিটক প্রি-পেইড নম্বর থেকে 16222 নম্বরে SIP USER ID, তারপর SIP YES PIN NUMBER এসএমএস পাঠিয়ে ফরম পূরণের ৭২ ঘণ্টার মধ্যে পরিশোধ করতে হয়; ফি না দিলে আবেদন গৃহীত হবে না।</p></details>\n<details><summary>৫. কতজন নিয়োগ পাবেন?</summary><p>বিজ্ঞপ্তিতে শূন্য পদের নির্দিষ্ট সংখ্যা উল্লেখ করা হয়নি; কর্তৃপক্ষ পদের সংখ্যা বাড়ানো-কমানোর অধিকার সংরক্ষণ করেছে। অন্য কোথাও দেখা সংখ্যাকে অফিসিয়াল ধরে নেবেন না।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a></li><li><a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাবের নিয়ম</a></li><li><a href=\"/blogs/online-gd-korar-niyom-thana/\">অনলাইন জিডি করার নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: বাংলাদেশ পুলিশের ক্যাডেট সাব-ইন্সপেক্টর (নিরস্ত্র) নিয়োগ বিজ্ঞপ্তি ২০২৬ (প্রকাশ ৩ ডিসেম্বর ২০২৬) — police.gov.bd নিয়োগ তথ্য পাতা ও police.teletalk.com.bd পোর্টালের অফিসিয়াল বিজ্ঞপ্তি থেকে যাচাই করা হয়েছে ২২ ডিসেম্বর ২০২৬। আবেদনের আগে অফিসিয়াল বিজ্ঞপ্তিটি নিজে পড়ে নিন; শর্ত বদলালে অফিসিয়াল বিজ্ঞপ্তিই প্রযোজ্য হবে।</em></p>\n", "cover_image": "blogs/uploads/130-police-si-cover.webp", "cover_alt": "পুলিশ ক্যাডেট এসআই আবেদন গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "পুলিশ ক্যাডেট SI আবেদন ২০২৬: শেষ তারিখ ও নিয়ম | Repdoc", "meta_desc": "পুলিশ ক্যাডেট সাব-ইন্সপেক্টর আবেদন শেষ ২৬ ডিসেম্বর ২০২৬ — যোগ্যতা, বয়স ১৯–২৭, উচ্চতা, ফি ৯৮/২২৩ টাকার এসএমএস নিয়ম জানুন।", "official_topic": "chakri", "related_tool_label": "", "related_tool_url": "", "tags": "পুলিশ এসআই নিয়োগ, ক্যাডেট সাব-ইন্সপেক্টর, পুলিশ নিয়োগ ২০২৬, টেলিটক আবেদন", "related": ["teletalk-chakrir-abedon-fee-porishodh-niyom", "sarkari-chakri-boyosh-hishab-niyom", "online-gd-korar-niyom-thana"]}]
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
