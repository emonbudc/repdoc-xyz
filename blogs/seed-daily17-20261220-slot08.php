<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 08:00 khas jomi bondobosto 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot08') { http_response_code(404); exit('Not found'); }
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
[{"slug": "khas-jomi-bondobosto-abedon-niyom", "title": "খাস জমি বন্দোবস্ত পাওয়ার আবেদন ও যোগ্যতা: ভূমিহীনদের জন্য নিয়ম", "excerpt": "খাস জমি কারা পেতে পারেন, কোথায় ও কী কাগজে আবেদন, কতটুকু জমি ও খরচ, যাচাই-বাছাই প্রক্রিয়া এবং দালালের প্রতারণা থেকে সতর্কতা — ধাপে ধাপে গাইড।", "content_html": "<p>সরকারের মালিকানাধীন <strong>খাস জমি</strong> প্রকৃত ভূমিহীন পরিবারের মধ্যে বন্দোবস্ত দেওয়া হয় <strong>কৃষি খাসজমি ব্যবস্থাপনা ও বন্দোবস্ত নীতিমালা, ১৯৯৭</strong> (পরবর্তী সংশোধনীসহ) অনুযায়ী। এটি কেনাবেচার জমি নয় — আবেদন, যাচাই-বাছাই ও কমিটির অনুমোদনের মাধ্যমে বন্দোবস্ত হয়, আর বন্দোবস্ত পাওয়া জমি <strong>বিক্রি বা হস্তান্তর করা যায় না</strong>। কারা আবেদন করতে পারবেন, কোথায় ও কী কাগজে আবেদন করবেন এবং দালালের প্রতারণা থেকে কীভাবে বাঁচবেন — এই গাইডে ধাপে ধাপে সাজানো হয়েছে।</p>\n<h2>খাস জমি কী</h2>\n<p>যে জমির মালিক সরকার এবং যা সরকার নিজের হাতে রেখেছে, তাকে খাস জমি বলে। জেলা প্রশাসক (কালেক্টর) এই জমির ব্যবস্থাপক; উপজেলা পর্যায়ে সহকারী কমিশনার (ভূমি) বা এসি ল্যান্ড এবং ইউনিয়ন ভূমি অফিস দৈনন্দিন কাজ দেখে। গ্রামাঞ্চলের চাষযোগ্য <strong>কৃষি খাস জমি</strong> ভূমিহীনদের বন্দোবস্ত দেওয়া হয়; শহর/পৌর এলাকার অকৃষি খাস জমির বন্দোবস্ত আলাদা নীতিমালায় (১৯৯৫) বাজারমূল্যভিত্তিক সালামিতে হয়। নদী, খাল, বিল, রাস্তা, খেলার মাঠের মতো জনসাধারণের ব্যবহারের জমি বন্দোবস্তযোগ্য নয়।</p>\n<h2>কারা আবেদন করতে পারবেন</h2>\n<p>কৃষি খাস জমি পাবেন প্রকৃত ভূমিহীন ও কৃষিনির্ভর পরিবার — যাদের কৃষিজমি নেই এবং বসতভিটা নেই বা সামান্য মাত্র আছে। আবেদনকারী বেশি হলে নীতিমালা অনুযায়ী মোটামুটি এই ক্রমে অগ্রাধিকার দেওয়া হয়:</p>\n<ol>\n<li>দুঃস্থ ও ভূমিহীন মুক্তিযোদ্ধা পরিবার;</li>\n<li>নদীভাঙনে ভিটেমাটি হারানো বাস্তুহারা পরিবার;</li>\n<li>সক্ষম পুত্রসহ বিধবা বা স্বামী-পরিত্যক্তা অসহায় নারীর পরিবার;</li>\n<li>বসতবাড়ি ও কৃষিজমি — দুটোই নেই এমন কৃষিনির্ভর পরিবার;</li>\n<li>বসতভিটা থাকলেও কৃষিজমি নেই এমন পরিবার;</li>\n<li>সরকারি অধিগ্রহণের ফলে ভূমিহীন হয়ে পড়া পরিবার।</li>\n</ol>\n<p>সাধারণত একই ইউনিয়ন/উপজেলার বাসিন্দা পরিবারই সেই এলাকার খাস জমির জন্য আবেদন করে থাকে। নিজের বা পরিবারের নামে জমি থাকলে ভূমিহীন হিসেবে আবেদন করা যাবে না — যাচাইয়ে ধরা পড়লে আবেদন বাতিল হবে।</p>\n<h2>কতটুকু জমি, কত বছরের জন্য</h2>\n<ul>\n<li><strong>পরিমাণ:</strong> ২০২২ সালের সংশোধনী অনুযায়ী প্রাপ্যতা সাপেক্ষে সমতল এলাকায় পরিবারপ্রতি সর্বোচ্চ <strong>০.৩৩ একর</strong> এবং উপকূলীয় চর অঞ্চলে সর্বোচ্চ <strong>০.৫০ একর</strong> পর্যন্ত জমি বন্দোবস্ত দেওয়া যায় (ভূমি মন্ত্রণালয়ের ভূমিপিডিয়া — bhumipedia.land.gov.bd-তে সংশোধনীটি প্রকাশিত)। এলাকায় খাস জমি না থাকলে আবেদন করলেও জমি পাওয়া যাবে না — প্রাপ্যতাই মূল শর্ত।</li>\n<li><strong>মেয়াদ:</strong> ৯৯ বছরের বন্দোবস্ত; বন্দোবস্তগ্রহীতার মৃত্যুর পর বৈধ ওয়ারিশরা ভোগদখল করতে পারেন।</li>\n<li><strong>সালামি:</strong> কৃষি খাস জমিতে নামমাত্র/প্রতীকী সালামি (সাধারণত ১ টাকা) ও কবুলিয়ত দলিল রেজিস্ট্রির সামান্য খরচ লাগে। এর বাইরে কেউ বড় অঙ্কের টাকা চাইলে সেটি সরকারি খরচ নয়।</li>\n<li><strong>যৌথ নাম:</strong> স্বামী-স্ত্রী দুজনের যৌথ নামে কবুলিয়ত দলিল হয়; বিধবা/বিপত্নীক একক নামে আবেদন করতে পারেন।</li>\n<li><strong>বিক্রি নিষেধ:</strong> বন্দোবস্তের জমি বিক্রি, দান বা হস্তান্তর করা যায় না; শর্ত ভঙ্গ করলে বন্দোবস্ত বাতিল হতে পারে।</li>\n</ul>\n<h2>কোথায় ও কীভাবে আবেদন করবেন</h2>\n<ol>\n<li><strong>খাস জমি আছে কি না জানুন:</strong> নিজের ইউনিয়ন ভূমি অফিসে খোঁজ নিন আপনার এলাকায় বন্দোবস্তযোগ্য (অবণ্টিত) খাস জমি আছে কি না। জমি না থাকলে আবেদনে লাভ নেই।</li>\n<li><strong>নির্ধারিত ফরমে আবেদন:</strong> ভূমিহীনদের বন্দোবস্তের নির্ধারিত আবেদন ফরম ভূমি মন্ত্রণালয়ের ওয়েবসাইটের (minland.gov.bd) ফরমসমূহ অংশে পাওয়া যায়; ফরম সংগ্রহ করে সহকারী কমিশনার (ভূমি) অফিসে জমা দিন। স্বামী-স্ত্রী যৌথভাবে আবেদন ও স্বাক্ষর করবেন।</li>\n<li><strong>কাগজপত্র:</strong> সাধারণত জাতীয় পরিচয়পত্রের কপি, ছবি এবং ভূমিহীনতার প্রমাণ/সনদ (ইউনিয়ন পরিষদ চেয়ারম্যানের সনদ) লাগে — অফিসভেদে চাহিদা বদলাতে পারে, জমা দেওয়ার আগে এসি ল্যান্ড অফিস থেকে হালনাগাদ তালিকা জেনে নিন।</li>\n<li><strong>যাচাই-বাছাই:</strong> ইউনিয়ন ভূমি সহকারী কর্মকর্তা ও এসি ল্যান্ড সরেজমিনে তদন্ত করে প্রকৃত ভূমিহীন কি না যাচাই করেন; উপজেলা খাস জমি বন্দোবস্ত কমিটি তালিকা চূড়ান্ত করে জেলা প্রশাসকের অনুমোদনের জন্য পাঠায়।</li>\n<li><strong>কবুলিয়ত ও দখল:</strong> অনুমোদনের পর কবুলিয়ত দলিল সম্পাদন ও রেজিস্ট্রি হয়, এরপর নামজারি করে নিজের নামে খতিয়ান ও দখল বুঝে নিন। নামজারির নিয়ম জানতে দেখুন <a href=\"/blogs/e-namjari-online-abedon-niyom/\">ই-নামজারি অনলাইন আবেদনের নিয়ম</a>।</li>\n</ol>\n<p>সরকারি পরিকল্পনায় খাসজমি বন্দোবস্ত প্রক্রিয়া সফটওয়্যারের মাধ্যমে করার কথা ভূমি তথ্য বাতায়নে (land.gov.bd) উল্লেখ আছে; আপনার উপজেলায় অনলাইন আবেদন চালু হয়েছে কি না এসি ল্যান্ড অফিস বা <a href=\"https://land.gov.bd\">land.gov.bd</a> থেকে জেনে নিন।</p>\n<h2>দালাল ও প্রতারণা থেকে সতর্ক থাকুন</h2>\n<ul>\n<li>খাস জমি কারো কাছ থেকে <strong>কেনা যায় না</strong> — কেউ খাস জমি বিক্রির কথা বলে টাকা চাইলে সেটি প্রতারণা। বন্দোবস্ত পাওয়া জমির মালিকও তা বিক্রি করতে পারেন না।</li>\n<li>কৃষি খাস জমিতে সালামি নামমাত্র; \"অফিস খরচ\" বা \"কমিটি ম্যানেজ\" নামে বড় টাকা চাইলে দেবেন না। সরকারি ফি দিলে রসিদ বুঝে নিন।</li>\n<li>Repdoc বা সরকারি অফিসের কেউ আপনার মোবাইল ব্যাংকিংয়ের PIN বা OTP চাইবে না — কেউ চাইলে দেবেন না।</li>\n<li>অভিযোগ থাকলে ভূমি সেবা হটলাইনে জানান — নিয়ম দেখুন <a href=\"/blogs/bhumi-seba-hotline-obhijog-niyom/\">ভূমি সেবা হটলাইন ও অভিযোগের নিয়ম</a>। জমি কেনার আগে যাচাইয়ের জন্য দেখুন <a href=\"/blogs/jomi-kenar-age-checklist-jachai/\">জমি কেনার আগে চেকলিস্ট ও যাচাই</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. খাস জমি বন্দোবস্ত কারা পেতে পারেন?</summary><p>প্রকৃত ভূমিহীন ও কৃষিনির্ভর পরিবার — যাদের কৃষিজমি নেই এবং বসতভিটা নেই বা সামান্য আছে। আবেদনকারী বেশি হলে মুক্তিযোদ্ধা, নদীভাঙনে বাস্তুহারা, বিধবা/স্বামী-পরিত্যক্তা নারীর পরিবারসহ নীতিমালার অগ্রাধিকার ক্রম অনুযায়ী বাছাই হয়।</p></details>\n<details><summary>২. কোথায় আবেদন করতে হবে?</summary><p>নির্ধারিত ফরমে (minland.gov.bd-এর ফরমসমূহ অংশে পাওয়া যায়) উপজেলার সহকারী কমিশনার (ভূমি) অফিসে আবেদন জমা দিতে হয়। তার আগে ইউনিয়ন ভূমি অফিসে জেনে নিন এলাকায় বন্দোবস্তযোগ্য খাস জমি আছে কি না।</p></details>\n<details><summary>৩. কতটুকু জমি পাওয়া যায়?</summary><p>২০২২ সালের সংশোধনী অনুযায়ী প্রাপ্যতা সাপেক্ষে সমতলে পরিবারপ্রতি সর্বোচ্চ ০.৩৩ একর এবং উপকূলীয় চর অঞ্চলে সর্বোচ্চ ০.৫০ একর পর্যন্ত।</p></details>\n<details><summary>৪. খরচ কত লাগে?</summary><p>কৃষি খাস জমিতে সালামি নামমাত্র (সাধারণত ১ টাকা), সঙ্গে কবুলিয়ত দলিল রেজিস্ট্রির সামান্য খরচ। এর বাইরে বড় অঙ্কের টাকা চাইলে সতর্ক হোন — সেটি সরকারি খরচ নয়।</p></details>\n<details><summary>৫. বন্দোবস্ত পাওয়া জমি কি বিক্রি করা যায়?</summary><p>না। বন্দোবস্তের জমি বিক্রি, দান বা হস্তান্তর করা যায় না; ওয়ারিশরা ভোগদখল করতে পারেন। কেউ এমন জমি বিক্রির প্রস্তাব দিলে তা প্রতারণা।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/bhumi-seba-hotline-obhijog-niyom/\">ভূমি সেবা হটলাইন ও অভিযোগের নিয়ম</a></li><li><a href=\"/blogs/e-namjari-online-abedon-niyom/\">ই-নামজারি অনলাইন আবেদনের নিয়ম</a></li><li><a href=\"/blogs/jomi-kenar-age-checklist-jachai/\">জমি কেনার আগে চেকলিস্ট ও যাচাই</a></li><li><a href=\"/blogs/category/land-deeds/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্য যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬ (ভূমি মন্ত্রণালয় minland.gov.bd, ভূমিপিডিয়া bhumipedia.land.gov.bd ও land.gov.bd)। এই লেখা সাধারণ ধারণার জন্য; নীতিমালার সর্বশেষ সংশোধনী ও সংশ্লিষ্ট অফিসের নির্দেশনা প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/84-khas-jomi-bondobosto-cover.webp", "cover_alt": "খাস জমি বন্দোবস্ত গাইডের কভার", "cat": "land-deeds", "status": "published", "featured": 0, "meta_title": "খাস জমি বন্দোবস্ত আবেদন ও যোগ্যতা | Repdoc", "meta_desc": "ভূমিহীন পরিবার খাস জমি বন্দোবস্ত পাওয়ার যোগ্যতা, এসি ল্যান্ড অফিসে আবেদনের নিয়ম, সর্বোচ্চ পরিমাণ, সালামি ও প্রতারণা সতর্কতা জানুন।", "official_topic": "land", "related_tool_label": "", "related_tool_url": "", "tags": "খাস জমি, বন্দোবস্ত, ভূমিহীন, এসি ল্যান্ড, কবুলিয়ত", "related": ["bhumi-seba-hotline-obhijog-niyom", "e-namjari-online-abedon-niyom", "jomi-kenar-age-checklist-jachai"]}]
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
$urls[] = repdoc_canonical('blogs/category/land-deeds/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
