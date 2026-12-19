<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 13:00 jomir simana amin map 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot13') { http_response_code(404); exit('Not found'); }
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
[{"slug": "jomir-simana-amin-diye-map-niyom", "title": "জমির সীমানা নির্ধারণ: আমিন দিয়ে মাপ ও নকশা মিলানোর নিয়ম", "excerpt": "মৌজা ম্যাপ ও দাগ মিলিয়ে আমিন দিয়ে জমির সীমানা মাপের ধাপ, পিলার বসানো এবং সীমানা বিরোধ হলে ভূমি অফিস ও আদালতের পথ — সহজ বাংলায় গাইড।", "content_html": "<p>গ্রামে জমি নিয়ে সবচেয়ে বেশি ঝামেলা হয় <strong>সীমানা</strong> নিয়ে — পাশের জমির মালিক দুই হাত বেশি দখল করেছেন, নাকি আপনার দাগই আসলে অন্য জায়গায়, তা নিয়ে বছরের পর বছর বিবাদ চলে। অথচ বেশিরভাগ ক্ষেত্রে মৌজা ম্যাপ (নকশা) আর খতিয়ানের দাগ মিলিয়ে অভিজ্ঞ আমিন দিয়ে মাপ দিলেই ছবিটা পরিষ্কার হয়ে যায়। এই গাইডে নকশা দিয়ে দাগ চেনা, আমিন দিয়ে মাপের ধাপ, সীমানা পিলার বসানো এবং বিরোধ হলে ভূমি অফিস ও আদালতের পথ ধাপে ধাপে সাজানো হলো।</p>\n<h2>আগে কাগজ মিলিয়ে নিন: নকশা, খতিয়ান, দাগ</h2>\n<ul>\n<li><strong>মৌজা ম্যাপ/নকশা:</strong> মৌজার প্রতিটি দাগের আকৃতি ও অবস্থান নকশায় আঁকা থাকে। <a href=\"/blogs/mouja-map-online-dekha-tolar-niyom/\">মৌজা ম্যাপ অনলাইনে দেখা ও তোলার নিয়ম</a> গাইডে নকশা সংগ্রহের পথ দেওয়া আছে; ভূমি মন্ত্রণালয়ের পোর্টাল <a href=\"https://land.gov.bd\">land.gov.bd</a> ও ডিজিটাল ল্যান্ড রেকর্ড সিস্টেম <a href=\"https://dlrms.land.gov.bd\">dlrms.land.gov.bd</a>-তেও ভূমি সেবার তথ্য পাওয়া যায়।</li>\n<li><strong>খতিয়ান ও দাগ নম্বর:</strong> আপনার জমির খতিয়ান (CS/RS/BS যেটি প্রযোজ্য) ও দাগ নম্বর ঠিক আছে কি না যাচাই করুন। <a href=\"/blogs/cs-rs-bs-khotian-parthokko-jachai/\">CS, RS, BS খতিয়ানের পার্থক্য</a> ও <a href=\"/blogs/dag-nombor-diye-jomir-malikana-jachai/\">দাগ নম্বর দিয়ে মালিকানা যাচাই</a> গাইড দুটি এখানে কাজে লাগবে।</li>\n<li><strong>দলিলের চৌহদ্দি:</strong> দলিলে জমির চারদিকের সীমানা (উত্তরে/দক্ষিণে কার জমি বা রাস্তা) লেখা থাকে — মাঠে মাপের সময় এটিও মিলিয়ে দেখা হয়।</li>\n</ul>\n<p>মনে রাখবেন, শুধু নকশা দেখে মাঠে সীমানা বোঝা কঠিন — নকশার স্কেল অনুযায়ী মাঠে মাপ বসানো আমিন/সার্ভেয়ারের কাজ। নিজে ফিতা টেনে আন্দাজে পিলার বসালে বিরোধ আরও বাড়তে পারে।</p>\n<h2>আমিন দিয়ে মাপের ধাপ</h2>\n<ol>\n<li><strong>অভিজ্ঞ আমিন/সার্ভেয়ার ঠিক করুন:</strong> এলাকার পরিচিত ও অভিজ্ঞ আমিন নিন; সম্ভব হলে উপজেলা ভূমি অফিস বা সেটেলমেন্ট অফিসের সঙ্গে যুক্ত সার্ভেয়ারের খোঁজ করুন। পারিশ্রমিক আগেই স্পষ্ট করে নিন — এর কোনো একক সরকারি হার নেই, এলাকা ও জমির আকারভেদে ভিন্ন হয়।</li>\n<li><strong>কাগজপত্র দিন:</strong> নকশা, খতিয়ান, দলিলের কপি ও দাগ নম্বর আমিনকে দিন, যাতে তিনি মাপের আগে দাগের অবস্থান বুঝে নিতে পারেন।</li>\n<li><strong>পাশের মালিকদের জানান:</strong> মাপের দিন পাশের জমির মালিক বা তাদের প্রতিনিধিকে উপস্থিত থাকতে বলুন। সবার সামনে মাপ হলে পরে আপত্তি ওঠার সুযোগ কমে।</li>\n<li><strong>স্থায়ী চিহ্ন থেকে শুরু:</strong> আমিন সাধারণত রাস্তা, খাল, পুরনো পিলার বা অন্য স্থায়ী চিহ্ন ধরে নকশার স্কেল অনুযায়ী মাপ শুরু করেন এবং দাগের কোণাগুলো চিহ্নিত করেন।</li>\n<li><strong>কোণায় পিলার/খুঁটি:</strong> চিহ্নিত কোণাগুলোতে সবার সম্মতিতে সীমানা পিলার বসান এবং মাপের বিবরণ (কোন দাগ, কতটুকু, কারা উপস্থিত ছিলেন) লিখে রাখুন; সম্ভব হলে উপস্থিতদের সই নিন ও ছবি তুলে রাখুন।</li>\n</ol>\n<h2>সীমানা পিলার বসানোর সময় সতর্কতা</h2>\n<ul>\n<li>অন্যের জমিতে ঢুকে বা চলাচলের রাস্তা/নালা বন্ধ করে পিলার বসাবেন না — এতে নতুন বিরোধ ও অভিযোগ তৈরি হয়।</li>\n<li>মাপ নিয়ে কারও আপত্তি থাকলে জোর করে পিলার বসানো ঠিক নয়; আগে আপত্তির কারণ শুনুন, প্রয়োজনে আবার মাপ বা সরকারি সার্ভেয়ার দিয়ে যাচাই করুন।</li>\n<li>পিলার বসানোর পর তার অবস্থান (পাশের স্থায়ী চিহ্ন থেকে দূরত্বসহ) নোট করে রাখুন, যাতে পিলার সরে গেলে বা ভেঙে গেলে আবার বসানো যায়।</li>\n</ul>\n<h2>সীমানা বিরোধ হলে করণীয়</h2>\n<ul>\n<li><strong>আলোচনা ও সালিশ:</strong> প্রথমে পাশের মালিকের সঙ্গে বসে নকশা-খতিয়ান দেখিয়ে মীমাংসার চেষ্টা করুন; এলাকার গণ্যমান্য ব্যক্তি বা ইউনিয়ন পরিষদের মাধ্যমে সালিশও অনেক ক্ষেত্রে কাজ করে।</li>\n<li><strong>ভূমি অফিসে অভিযোগ/আবেদন:</strong> মীমাংসা না হলে উপজেলা ভূমি অফিসে (সহকারী কমিশনার, ভূমি) লিখিত অভিযোগ বা সরকারি সার্ভেয়ার দিয়ে মাপের আবেদন করা যায়। ভূমি সেবা সংক্রান্ত সহায়তার জন্য সরকারি হেল্পলাইন <strong>১৬১২২</strong>-এ কল করা যায়।</li>\n<li><strong>আদালত:</strong> দখল বা মালিকানা নিয়ে গুরুতর বিরোধ থাকলে আইনজীবীর পরামর্শে দেওয়ানি আদালতে মামলা (যেমন সীমানা নির্ধারণ বা দখল পুনরুদ্ধার) করা যায়। কোন মামলা প্রযোজ্য, তা কাগজপত্র দেখে আইনজীবীই ঠিক করে দিতে পারবেন।</li>\n<li>বিরোধ চলাকালে জোর করে দখল, গাছ কাটা বা স্থাপনা ভাঙা থেকে বিরত থাকুন — এতে ফৌজদারি ঝামেলাও তৈরি হতে পারে।</li>\n</ul>\n<h2>সাধারণ ভুল</h2>\n<ul>\n<li>শুধু দখল দেখে সীমানা ধরে নেওয়া — দখল আর রেকর্ডের দাগ সবসময় এক নাও হতে পারে।</li>\n<li>পুরনো নকশা দিয়ে মাপ দেওয়া, অথচ পরে নতুন জরিপে দাগ বদলে গেছে কি না যাচাই না করা।</li>\n<li>পাশের মালিককে না জানিয়ে একতরফা মাপ ও পিলার বসানো।</li>\n<li>মাপের কোনো লিখিত বিবরণ না রাখা — পরে আবার একই বিরোধ ফিরে আসে।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. আমিন দিয়ে জমি মাপতে কত খরচ হয়?</summary><p>এর কোনো একক সরকারি হার নেই; জমির আকার, এলাকা ও আমিনের অভিজ্ঞতাভেদে পারিশ্রমিক ভিন্ন হয়। মাপ শুরুর আগেই খরচ স্পষ্ট করে নিন। সরকারি সার্ভেয়ার দিয়ে মাপ চাইলে উপজেলা ভূমি অফিসে আবেদনের নিয়ম ও ফি জেনে নিন।</p></details>\n<details><summary>২. মৌজা ম্যাপ কোথায় পাব?</summary><p>ভূমি সেবার পোর্টাল land.gov.bd ও dlrms.land.gov.bd-তে ভূমি সংক্রান্ত তথ্য ও সেবার নির্দেশনা পাওয়া যায়; নকশা সংগ্রহের বিস্তারিত ধাপ আমাদের মৌজা ম্যাপ গাইডে দেওয়া আছে।</p></details>\n<details><summary>৩. পাশের মালিক মাপে রাজি না হলে কী করব?</summary><p>জোর করে মাপ বা পিলার বসাবেন না। প্রথমে সালিশের চেষ্টা করুন; না হলে উপজেলা ভূমি অফিসে লিখিত অভিযোগ বা সরকারি সার্ভেয়ার দিয়ে মাপের আবেদন করুন। দখল নিয়ে বিরোধ থাকলে আইনজীবীর পরামর্শ নিন।</p></details>\n<details><summary>৪. সীমানা পিলার কে সরিয়ে ফেললে করণীয় কী?</summary><p>প্রথমে মাপের লিখিত বিবরণ ও ছবি দিয়ে স্থানীয়ভাবে মীমাংসার চেষ্টা করুন। না হলে ভূমি অফিসে অভিযোগ করুন; প্রয়োজনে আইনজীবীর পরামর্শে আইনি পদক্ষেপ নেওয়া যায়।</p></details>\n<details><summary>৫. নকশার দাগ আর দখলের জমি না মিললে কোনটি ঠিক?</summary><p>রেকর্ড (নকশা ও খতিয়ান) আর দখল দুটোই গুরুত্বপূর্ণ; অমিল থাকলে আমিন/সার্ভেয়ার দিয়ে মাপ ও কাগজ যাচাই করে কারণ বের করতে হয়। প্রয়োজনে ভূমি অফিস বা আদালতের মাধ্যমে নিষ্পত্তি করতে হয়।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/mouja-map-online-dekha-tolar-niyom/\">মৌজা ম্যাপ অনলাইনে দেখা ও তোলার নিয়ম</a></li><li><a href=\"/blogs/dag-nombor-diye-jomir-malikana-jachai/\">দাগ নম্বর দিয়ে জমির মালিকানা যাচাই</a></li><li><a href=\"/blogs/cs-rs-bs-khotian-parthokko-jachai/\">CS, RS, BS খতিয়ানের পার্থক্য ও যাচাই</a></li><li><a href=\"/blogs/category/land-deeds/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্য যাচাই করা হয়েছে ১৯ ডিসেম্বর ২০২৬ (land.gov.bd ও dlrms.land.gov.bd লাইভ যাচাই)। এই লেখা সাধারণ ধারণার জন্য; নির্দিষ্ট বিরোধে ভূমি অফিস ও আইনজীবীর পরামর্শ নিন।</em></p>", "cover_image": "blogs/uploads/72-jomir-simana-cover.webp", "cover_alt": "জমির সীমানা মাপ গাইডের কভার", "cat": "land-deeds", "status": "published", "featured": 0, "meta_title": "জমির সীমানা নির্ধারণ: আমিন দিয়ে মাপ ও নকশা মিলানোর নিয়ম | Repdoc", "meta_desc": "আমিন দিয়ে জমির সীমানা মাপবেন কীভাবে? মৌজা ম্যাপ, দাগ ও খতিয়ান মিলিয়ে মাপের ধাপ, পিলার বসানো ও বিরোধের সমাধান জানুন।", "official_topic": "land", "related_tool_label": "", "related_tool_url": "", "tags": "জমির সীমানা, আমিন দিয়ে মাপ, মৌজা ম্যাপ, সীমানা পিলার, জমি মাপ", "related": ["mouja-map-online-dekha-tolar-niyom", "dag-nombor-diye-jomir-malikana-jachai", "cs-rs-bs-khotian-parthokko-jachai"]}]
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
