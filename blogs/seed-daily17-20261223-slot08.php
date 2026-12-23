<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 08:00 porcha dager poriman 2026-12-23. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1223-slot08') { http_response_code(404); exit('Not found'); }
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
[{"slug": "porcha-dager-poriman-kom-beshi-koroniyo", "title": "পর্চায় দাগের জমির পরিমাণ কম-বেশি হলে করণীয়: হিসাব যাচাই ও মিস কেস সংশোধন", "excerpt": "খতিয়ানে দাগের পরিমাণ দলিলের সঙ্গে না মিললে আগে অংশের হিসাব যাচাই, করণিক ভুলে এসিল্যান্ড অফিসে মিস কেস সংশোধন (ফি ২০ টাকা), জরিপ ভুল হলে করণীয় ও কাগজপত্রের তালিকা।", "content_html": "<p>নামজারি বা জমি বিক্রির সময় অনেকেই দেখেন, <strong>পর্চা/খতিয়ানে দাগের জমির পরিমাণ</strong> দলিলের পরিমাণ বা দখলের পরিমাণের সঙ্গে মিলছে না — কোথাও কম, কোথাও বেশি। আগে বুঝতে হবে ভুলটা <strong>হিসাবের, করণিক (লেখার) ভুল, নাকি জরিপের ভুল</strong> — কারণ প্রতিটির সমাধানের পথ আলাদা। এই গাইডে পরিমাণ কম-বেশি হওয়ার কারণ, অংশের হিসাব যাচাই, মিস কেসে সংশোধনের আবেদন এবং জরিপ ভুল হলে করণীয় সাজানো হয়েছে।</p>\n<h2>আগে হিসাবটা যাচাই করুন: দাগের মোট বনাম আপনার অংশ</h2>\n<ul>\n<li>খতিয়ানে একটি দাগের পাশে দুটি তথ্য থাকে — <strong>দাগের মোট পরিমাণ</strong> আর আপনার <strong>অংশ (আনা/গণ্ডা/কড়া বা দশমিক অংশ)</strong>। আপনার জমি = দাগের মোট পরিমাণ × আপনার অংশ। অংশের হিসাব না করে সরাসরি দাগের মোট পরিমাণের সঙ্গে দলিল মেলালে কম-বেশি মনে হতেই পারে।</li>\n<li>একই দাগ একাধিক খতিয়ানে থাকতে পারে (অংশীদারদের আলাদা খতিয়ান) — সব খতিয়ানের অংশ যোগ করলে দাগের মোট পরিমাণের সঙ্গে মিলতে হবে।</li>\n<li>একক মিলিয়ে দেখুন — <strong>শতাংশ, কাঠা, বিঘা, একর</strong> রূপান্তরে ভুল হলেও পরিমাণ কম-বেশি দেখায়। দলিল, পর্চা ও দাখিলায় একই এককে হিসাব করে তুলনা করুন।</li>\n<li>সিএস, আরএস, বিএস/সিটি জরিপে একই জমির দাগ নম্বর ও পরিমাণ বদলাতে পারে — কোন জরিপের পর্চা দেখছেন তা নিশ্চিত করুন: <a href=\"/blogs/cs-rs-bs-khotian-parthokko-jachai/\">সিএস, আরএস ও বিএস খতিয়ানের পার্থক্য</a>।</li>\n</ul>\n<h2>পরিমাণ কম-বেশি হওয়ার সাধারণ কারণ</h2>\n<ul>\n<li><strong>করণিক ভুল:</strong> খতিয়ান লেখা/ছাপা বা অনলাইনে তোলার (ডাটা এন্ট্রি) সময় সংখ্যা ভুল ওঠা — যেমন ৫০ শতাংশের জায়গায় ১৫ শতাংশ।</li>\n<li><strong>অংশের হিসাব ভুল:</strong> ওয়ারিশ/ক্রয়সূত্রে অংশ ভাগের সময় হিসাব গরমিল, বা নামজারিতে ভুল অংশ ওঠা।</li>\n<li><strong>জরিপের ভুল:</strong> মাঠ জরিপে মাপ বা নকশায় (মৌজা ম্যাপে) দাগের আকার ভুল আঁকা।</li>\n<li><strong>দলিলে বেশি লেখা:</strong> বিক্রেতার প্রকৃত অংশের চেয়ে দলিলে বেশি পরিমাণ লেখা থাকলে পর্চায় তা মিলবে না — পর্চার পরিমাণই রেকর্ডের ভিত্তি।</li>\n<li><strong>দখল ও রেকর্ডের ফারাক:</strong> বাস্তবে দখলে বেশি/কম জমি থাকলেও রেকর্ডে পরিমাণ বদলায় না; দখল মাপ দিয়ে রেকর্ড সংশোধন হয় না।</li>\n</ul>\n<h2>করণিক ভুল হলে: মিস কেসে সংশোধন</h2>\n<p>ভুলটি যদি লেখা/এন্ট্রির ভুল হয়, তাহলে <strong>সহকারী কমিশনার (ভূমি) — এসিল্যান্ড অফিসে মিস কেসের মাধ্যমে খতিয়ান সংশোধনের আবেদন</strong> করা যায়। ভূমি মন্ত্রণালয়ের নির্দেশনা অনুযায়ী প্রতিটি সংশোধনের জন্য মিস কেস রেজিস্টারে এন্ট্রি করে, মিস কেস নম্বরসহ বিবরণ সিস্টেমে দিয়ে আদেশের মাধ্যমে খতিয়ান সংশোধন করা হয়; সংশোধিত খতিয়ানের মন্তব্য কলামে মিস কেস নম্বর দেখা যায়। খতিয়ানের নামের ভুলের ক্ষেত্রেও একই পথ — বিস্তারিত: <a href=\"/blogs/khotiane-nam-bhul-songshodhon-mis-case-guide/\">খতিয়ানে নাম ভুল সংশোধন (মিস কেস) গাইড</a>।</p>\n<ol>\n<li>আগে <strong>সার্টিফাইড খতিয়ান/পর্চার কপি</strong> ও সংশ্লিষ্ট দলিল, আগের জরিপের খতিয়ান সংগ্রহ করে ভুলের প্রমাণ সাজান — কোন কাগজে সঠিক পরিমাণ আছে তা স্পষ্ট থাকতে হবে।</li>\n<li>এসিল্যান্ড অফিসে <strong>লিখিত আবেদন</strong> করুন; ভূমি তথ্য বাতায়নের ফি তালিকা অনুযায়ী খতিয়ান সংশোধন আবেদন ফি <strong>২০ টাকা</strong> (ফি বদলাতে পারে — আবেদনের আগে অফিস/অফিসিয়াল সাইটে যাচাই করুন)।</li>\n<li>আবেদনের পর অফিস থেকে <strong>তদন্ত/শুনানির</strong> তারিখ পেতে পারেন — অংশীদার/প্রতিবেশী মালিকদের নোটিশ যেতে পারে, কারণ এক দাগের পরিমাণ বদলালে অন্যের অংশেও প্রভাব পড়তে পারে।</li>\n<li>আদেশ হলে <strong>সংশোধিত খতিয়ানের নতুন কপি</strong> তুলে পরিমাণ ও অংশ মিলিয়ে নিন; পুরোনো QR স্ক্যান করলেও সংশোধিত খতিয়ান পাওয়ার কথা নির্দেশনায় বলা আছে।</li>\n</ol>\n<h2>জরিপের ভুল হলে করণীয়</h2>\n<ul>\n<li>মৌজা ম্যাপে দাগের আকার/মাপই ভুল হলে তা সাধারণ করণিক ভুল নয় — সংশোধনের ক্ষমতা ও পদ্ধতি নির্ভর করে জরিপের পর্যায়ের ওপর। চলমান জরিপে থাকলে <strong>আপত্তি/আপিল</strong> পর্যায়ে, আর চূড়ান্ত প্রকাশিত রেকর্ডে বড় ভুল থাকলে ক্ষেত্রবিশেষে <strong>দেওয়ানি আদালতে রেকর্ড সংশোধনের মামলা</strong> পর্যন্ত যেতে হতে পারে।</li>\n<li>কোন পথ প্রযোজ্য তা আগে <strong>এসিল্যান্ড অফিস ও জেলা প্রশাসকের (রাজস্ব) কার্যালয়ে</strong> খোঁজ নিয়ে, প্রয়োজনে আইনজীবীর পরামর্শে ঠিক করুন — অনুমানের ভিত্তিতে মামলা বা আবেদন করবেন না।</li>\n<li>দাগ ও খতিয়ান নম্বরই না মিললে দেখুন: <a href=\"/blogs/dag-khotian-na-mille-koroniyo/\">দাগ-খতিয়ান না মিললে করণীয়</a>।</li>\n</ul>\n<h2>প্রয়োজনীয় কাগজপত্র</h2>\n<ul>\n<li>সংশ্লিষ্ট খতিয়ান/পর্চার সার্টিফাইড কপি ও মৌজা ম্যাপের কপি (প্রয়োজনে)</li>\n<li>মালিকানার দলিল ও বায়া দলিল, ওয়ারিশ সনদ (ওয়ারিশসূত্রে হলে)</li>\n<li>আগের জরিপের (সিএস/আরএস) খতিয়ান, যেখানে সঠিক পরিমাণ আছে</li>\n<li>নামজারি খতিয়ান ও দাখিলা/খাজনার রসিদ (থাকলে)</li>\n<li>আবেদনকারীর জাতীয় পরিচয়পত্রের কপি ও মোবাইল নম্বর</li>\n</ul>\n<h2>সতর্কতা</h2>\n<ul>\n<li>পরিমাণ সংশোধন না করে <strong>বেশি পরিমাণ লিখে দলিল/বিক্রি</strong> করবেন না — ক্রেতা নামজারিতে আটকে যাবেন, বিরোধ তৈরি হবে।</li>\n<li>সংশোধনের নামে কেউ <strong>অতিরিক্ত টাকা বা PIN/OTP</strong> চাইলে দেবেন না; সরকারি ফি অফিসিয়াল তালিকা অনুযায়ীই দিন এবং রসিদ রাখুন। Repdoc বা সরকারি অফিস কেউ PIN/OTP চায় না।</li>\n<li>অংশীদারদের না জানিয়ে একতরফা সংশোধনের চেষ্টা করবেন না — শুনানিতে আপত্তি উঠলে আবেদন আটকে যেতে পারে।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. পর্চায় দাগের পরিমাণ কম দেখালে প্রথমে কী যাচাই করব?</summary><p>আগে অংশের হিসাব যাচাই করুন — আপনার জমি = দাগের মোট পরিমাণ × আপনার অংশ। একক (শতাংশ/কাঠা/বিঘা) ও কোন জরিপের খতিয়ান দেখছেন তাও মিলিয়ে নিন। হিসাব ঠিক থাকার পরও গরমিল থাকলে তবেই সংশোধনের পথে যান।</p></details>\n<details><summary>২. পরিমাণের করণিক ভুল কোথায় সংশোধন হয়?</summary><p>সহকারী কমিশনার (ভূমি) অফিসে মিস কেসের মাধ্যমে খতিয়ান সংশোধনের আবেদন করা যায়। মিস কেস রেজিস্টারে এন্ট্রি ও আদেশের পর সংশোধিত খতিয়ান পাওয়া যায়, যার মন্তব্য কলামে মিস কেস নম্বর থাকে।</p></details>\n<details><summary>৩. খতিয়ান সংশোধন আবেদনের ফি কত?</summary><p>ভূমি তথ্য বাতায়নের (land.gov.bd) ফি তালিকা অনুযায়ী খতিয়ান সংশোধন আবেদন ফি ২০ টাকা। ফি বদলাতে পারে, তাই আবেদনের আগে অফিসিয়াল সাইট বা এসিল্যান্ড অফিসে যাচাই করে নিন।</p></details>\n<details><summary>৪. দলিলে বেশি জমি লেখা থাকলে পর্চা কি সেই অনুযায়ী বদলাবে?</summary><p>না। বিক্রেতার রেকর্ডভুক্ত অংশের বেশি পরিমাণ দলিলে লিখলেই পর্চা বদলায় না। রেকর্ডে যা আছে তার ভিত্তিতেই নামজারি হয়; বেশি অংশের দাবি থাকলে আইনি পরামর্শ নিন।</p></details>\n<details><summary>৫. মৌজা ম্যাপের মাপই ভুল হলে কী করব?</summary><p>জরিপের মাপ/নকশার ভুল সাধারণ করণিক ভুলের আওতায় নাও পড়তে পারে। জরিপের পর্যায় অনুযায়ী আপত্তি/আপিল বা ক্ষেত্রবিশেষে আদালতের পথ লাগতে পারে — এসিল্যান্ড অফিসে খোঁজ নিয়ে ও আইনজীবীর পরামর্শে সিদ্ধান্ত নিন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/khotiane-nam-bhul-songshodhon-mis-case-guide/\">খতিয়ানে নাম ভুল সংশোধন (মিস কেস)</a></li><li><a href=\"/blogs/dag-khotian-na-mille-koroniyo/\">দাগ-খতিয়ান না মিললে করণীয়</a></li><li><a href=\"/blogs/cs-rs-bs-khotian-parthokko-jachai/\">সিএস, আরএস ও বিএস খতিয়ানের পার্থক্য</a></li><li><a href=\"/blogs/category/land-deeds/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: ভূমি তথ্য বাতায়ন (land.gov.bd) — ভূমিসেবার নির্ধারিত ফি তালিকা ও ভূমিপিডিয়া (bhumipedia.land.gov.bd) — খতিয়ানে করণিক ভুল সংশোধন/বাতিল সংক্রান্ত নির্দেশনা; ২৩ ডিসেম্বর ২০২৬ যাচাই করা। ফি ও পদ্ধতি বদলাতে পারে — চূড়ান্ত তথ্যের জন্য এসিল্যান্ড অফিস ও অফিসিয়াল সাইটই প্রযোজ্য। Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করা যায়; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</em></p>\n", "cover_image": "blogs/uploads/135-porcha-poriman-cover.webp", "cover_alt": "পর্চায় পরিমাণ ভুল গাইডের কভার", "cat": "land-deeds", "status": "published", "featured": 0, "meta_title": "পর্চায় দাগের পরিমাণ কম-বেশি হলে করণীয় | Repdoc", "meta_desc": "পর্চা/খতিয়ানে দাগের জমির পরিমাণ কম-বেশি হলে অংশের হিসাব যাচাই, মিস কেসে সংশোধনের আবেদন ও ফি, জরিপ ভুল হলে করণীয় এবং প্রয়োজনীয় কাগজপত্র জানুন।", "official_topic": "land", "related_tool_label": "", "related_tool_url": "", "tags": "পর্চা, খতিয়ান সংশোধন, মিস কেস, দাগের পরিমাণ, এসিল্যান্ড", "related": ["khotiane-nam-bhul-songshodhon-mis-case-guide", "dag-khotian-na-mille-koroniyo", "cs-rs-bs-khotian-parthokko-jachai"]}]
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
