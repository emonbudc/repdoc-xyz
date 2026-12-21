<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 17:00 dag khotian na mille 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot17') { http_response_code(404); exit('Not found'); }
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
[{"slug": "dag-khotian-na-mille-koroniyo", "title": "দাগ ও খতিয়ান না মিললে করণীয়: কারণ, যাচাই ও সংশোধনের পথ", "excerpt": "দলিলের দাগ খতিয়ানে না মিললে কারণ, মৌজা ম্যাপ ও খতিয়ান মিলিয়ে যাচাই, মিস কেসে করণিক ভুল সংশোধন, সরকারি ফি ও দালাল সতর্কতা জানুন।", "content_html": "<p>দলিলে লেখা <strong>দাগ নম্বর</strong> খতিয়ানে খুঁজে না পেলে, কিংবা খতিয়ানে ওই দাগে অন্য মালিক/অন্য পরিমাণ দেখালে নামজারি, বিক্রি ও ব্যাংক ঋণ — সবই আটকে যেতে পারে। ই-নামজারির নির্দেশিকাতেও বলা আছে, আবেদনে খতিয়ান নম্বর, দাগ নম্বর ও জমির পরিমাণ দিতে হয় এবং তথ্যের গরমিলে আবেদন নামঞ্জুর হতে পারে। এই গাইডে <strong>দাগ ও খতিয়ান না মেলার সাধারণ কারণ</strong>, মৌজা ম্যাপ ও খতিয়ান মিলিয়ে দেখার উপায় এবং সংশোধনের পথ সাজানো হয়েছে। দাগ দিয়ে মালিকানা যাচাইয়ের নিয়ম দেখুন: <a href=\"/blogs/dag-nombor-diye-jomir-malikana-jachai/\">দাগ নম্বর দিয়ে জমির মালিকানা যাচাই</a>।</p>\n<h2>দাগ ও খতিয়ান না মেলার সাধারণ কারণ</h2>\n<ul>\n<li><strong>লেখার/করণিক ভুল:</strong> দাগ নম্বরের অঙ্ক উল্টে যাওয়া, এক দাগের তথ্য অন্য দাগে বসে যাওয়া, নাম বা পরিমাণে টাইপের ভুল।</li>\n<li><strong>জরিপ বদল:</strong> CS, SA, RS, BS/সিটি জরিপে একই জমির দাগ নম্বর বদলে যায় — পুরনো দলিলের দাগ সর্বশেষ খতিয়ানে হুবহু নাও মিলতে পারে; মৌজা ম্যাপ ও আগের খতিয়ান মিলিয়ে ধারাবাহিকতা বুঝতে হয়।</li>\n<li><strong>দাগ ভাগ/একত্র হওয়া:</strong> বণ্টন, বিক্রি বা নামজারির পর একটি দাগ ভেঙে একাধিক অংশে, কিংবা একাধিক দাগ এক খতিয়ানে আসতে পারে।</li>\n<li><strong>ভুল মৌজা/জেএল নম্বর:</strong> পাশের মৌজার একই দাগ নম্বর দেখে বিভ্রান্তি তৈরি হয় — মৌজার নাম ও জেএল নম্বর মিলিয়ে দেখা জরুরি।</li>\n<li><strong>মালিকানা নিয়ে বিরোধ:</strong> জমি অন্যের নামে রেকর্ড হওয়া বা অংশ কম-বেশি থাকা শুধু লেখার ভুল নয় — এর সমাধানের পথ আলাদা (নিচে দেখুন)।</li>\n</ul>\n<h2>ধাপ ১: মৌজা ম্যাপ ও খতিয়ান মিলিয়ে দেখুন</h2>\n<ol>\n<li><strong>সর্বশেষ খতিয়ানের কপি তুলুন:</strong> অনলাইনে খতিয়ানের কপি পাওয়ার ফি ভূমি মন্ত্রণালয়ের ফি তালিকায় ১০০ টাকা, সার্টিফায়েড কপি ডাকে নিলে ১৪০ টাকা (১০০ + ৪০ ডাক মাশুল)। খতিয়ান তোলার নিয়ম: <a href=\"/blogs/online-e-porcha-khotian-tolar-niyom-guide/\">অনলাইনে ই-পর্চা/খতিয়ান তোলার নিয়ম</a>।</li>\n<li><strong>মৌজা ম্যাপ দেখুন:</strong> ম্যাপে দাগের অবস্থান, আকৃতি ও পাশের দাগগুলো মিলিয়ে দেখলে বোঝা যায় দলিলের জমি আসলে কোন দাগে পড়েছে। মৌজা ম্যাপের ফি ফি-তালিকায় ৬৩০ টাকা (৫২০ + ১১০ ডাক মাশুল)। নিয়ম দেখুন: <a href=\"/blogs/mouja-map-online-dekha-tolar-niyom/\">মৌজা ম্যাপ অনলাইনে দেখা ও তোলার নিয়ম</a>।</li>\n<li><strong>আগের রেকর্ডের সঙ্গে মেলান:</strong> আগের খতিয়ান, দলিলের তফসিল (মৌজা, জেএল, দাগ, পরিমাণ, চৌহদ্দি) ও দাখিলা পাশাপাশি রেখে দেখুন ভুলটা ঠিক কোথায় — দাগে, পরিমাণে, নাকি মালিকের নামে।</li>\n<li>ভুলের ধরন লিখে রাখুন; আবেদনের সময় এই বিবরণই লাগবে।</li>\n</ol>\n<h2>ধাপ ২: করণিক ভুল হলে মিস কেস/সংশোধনের পথ</h2>\n<ul>\n<li>নাম, দাগ নম্বর বা পরিমাণে <strong>স্পষ্ট লেখার (করণিক) ভুল</strong> থাকলে সংশ্লিষ্ট <strong>সহকারী কমিশনার (ভূমি) কার্যালয়ে</strong> সংশোধনের আবেদন করা যায়। ভূমি মন্ত্রণালয়ের ফি তালিকায় <strong>খতিয়ান সংশোধন আবেদন ফি ২০ টাকা</strong>।</li>\n<li>ভূমি মন্ত্রণালয়ের নির্দেশনা অনুযায়ী খতিয়ান সংশোধন/বাতিলের প্রতিটি ক্ষেত্রে <strong>মিস কেস রেজিস্টারে এন্ট্রি</strong> করতে হয়; এরপর মিস কেস নম্বরসহ বিবরণ সিস্টেমে দিয়ে আদেশের মাধ্যমে সংশোধন হয় এবং সংশোধিত খতিয়ানের মন্তব্য কলামে তা দেখা যায়।</li>\n<li>আবেদনের সঙ্গে সাধারণত খতিয়ানের কপি, দলিল, আগের রেকর্ড ও পরিচয়পত্র লাগতে পারে — ভুলের ধরন অনুযায়ী কার্যালয় থেকে তালিকা নিশ্চিত করে নিন। বিস্তারিত: <a href=\"/blogs/khotiane-nam-bhul-songshodhon-mis-case-guide/\">খতিয়ানে নাম ভুল সংশোধন ও মিস কেস</a>।</li>\n<li>কর্তৃপক্ষ যাচাই, প্রয়োজনে নোটিশ ও শুনানির পর আদেশ দিলেই রেকর্ড সংশোধন হয় — শুধু আবেদন করলেই সঙ্গে সঙ্গে বদলে যায় না।</li>\n</ul>\n<h2>মালিকানা বা অংশ নিয়ে বিরোধ থাকলে</h2>\n<p>সংশোধনের ফলে অন্য কারও মালিকানা বা অংশ ক্ষতিগ্রস্ত হওয়ার প্রশ্ন থাকলে, কিংবা জমি অন্যের নামে রেকর্ড হয়ে থাকলে বিষয়টি সাধারণ করণিক ভুলের আওতায় নাও পড়তে পারে। সেক্ষেত্রে জরিপের পর্যায় ও রেকর্ডের ধরন অনুযায়ী ল্যান্ড সার্ভে ট্রাইব্যুনাল বা দেওয়ানি আদালতের পথ লাগতে পারে এবং সময়সীমাও থাকতে পারে। এমন অবস্থায় দেরি না করে অভিজ্ঞ আইনজীবীর পরামর্শ নিন — এই গাইড আইনি পরামর্শের বিকল্প নয়।</p>\n<h2>আমিন দিয়ে মাপ ও দখল যাচাই</h2>\n<ul>\n<li>কাগজে দাগ মিললেও জমির <strong>অবস্থান ও পরিমাণ</strong> নিয়ে সন্দেহ থাকলে মৌজা ম্যাপ ধরে অভিজ্ঞ আমিন/সার্ভেয়ার দিয়ে মাপ করিয়ে নিন; পাশের দাগের মালিকদের উপস্থিতি থাকলে সীমানা নিয়ে পরে বিরোধ কমে।</li>\n<li>মাপের ফল কাগজের পরিমাণের সঙ্গে না মিললে সেই তথ্য সংশোধনের আবেদন/আইনি পরামর্শের সময় কাজে লাগবে।</li>\n</ul>\n<h2>দালাল ও প্রতারণা থেকে সতর্ক থাকুন</h2>\n<ul>\n<li>সরকারি ফি-র বাইরে <strong>অতিরিক্ত টাকা দাবি</strong> করলে রসিদ ছাড়া টাকা দেবেন না; ফি-র সরকারি তালিকা land.gov.bd-তে দেখা যায়।</li>\n<li>“এক দিনে রেকর্ড বদলে দেব” ধরনের প্রতিশ্রুতিতে ভরসা করবেন না — যাচাই, শুনানি ও আদেশ ছাড়া রেকর্ড সংশোধন হয় না।</li>\n<li>আবেদন ও ফি পরিশোধ যতটা সম্ভব নিজে/অফিসিয়াল মাধ্যমেই করুন এবং সব রসিদ ও মিস কেস নম্বর সংরক্ষণ করুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. দলিলের দাগ খতিয়ানে না মিললে প্রথমে কী করব?</summary><p>সর্বশেষ খতিয়ানের কপি ও মৌজা ম্যাপ তুলে দলিলের তফসিলের (মৌজা, জেএল, দাগ, পরিমাণ, চৌহদ্দি) সঙ্গে মিলিয়ে দেখুন ভুলটা কোথায়। জরিপ বদলে দাগ নম্বর বদলে যাওয়াও একটি সাধারণ কারণ।</p></details>\n<details><summary>২. খতিয়ান সংশোধনের সরকারি ফি কত?</summary><p>ভূমি মন্ত্রণালয়ের ফি তালিকা (land.gov.bd/vumisheba-fee) অনুযায়ী খতিয়ান সংশোধন আবেদন ফি ২০ টাকা। খতিয়ানের অনলাইন কপি ১০০ টাকা, সার্টিফায়েড কপি ডাকে নিলে ১৪০ টাকা এবং মৌজা ম্যাপ ৬৩০ টাকা।</p></details>\n<details><summary>৩. মিস কেস কী?</summary><p>খতিয়ান সংশোধন/বাতিলের আবেদন মিস কেস রেজিস্টারে এন্ট্রি করে নম্বর দেওয়া হয়; যাচাই ও শুনানির পর আদেশের মাধ্যমে সংশোধন হয় এবং সংশোধিত খতিয়ানের মন্তব্য কলামে মিস কেস নম্বরসহ বিবরণ দেখা যায়।</p></details>\n<details><summary>৪. জমি অন্যের নামে রেকর্ড হলে কি মিস কেসেই হবে?</summary><p>মালিকানা বা অংশ নিয়ে বিরোধ থাকলে তা সাধারণ করণিক ভুল নাও হতে পারে; রেকর্ডের ধরন অনুযায়ী ল্যান্ড সার্ভে ট্রাইব্যুনাল বা দেওয়ানি আদালতের পথ লাগতে পারে। দেরি না করে আইনজীবীর পরামর্শ নিন।</p></details>\n<details><summary>৫. দাগ-খতিয়ান না মিললে নামজারি করা যাবে কি?</summary><p>ই-নামজারি আবেদনে খতিয়ান নম্বর, দাগ নম্বর ও পরিমাণ দিতে হয় এবং তথ্যের গরমিলে আবেদন নামঞ্জুর হতে পারে। তাই আগে রেকর্ডের অমিলের কারণ বুঝে সংশোধনের পথ নেওয়াই ভালো।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/dag-nombor-diye-jomir-malikana-jachai/\">দাগ নম্বর দিয়ে জমির মালিকানা যাচাই</a></li><li><a href=\"/blogs/mouja-map-online-dekha-tolar-niyom/\">মৌজা ম্যাপ অনলাইনে দেখা ও তোলার নিয়ম</a></li><li><a href=\"/blogs/khotiane-nam-bhul-songshodhon-mis-case-guide/\">খতিয়ানে নাম ভুল সংশোধন ও মিস কেস</a></li><li><a href=\"/blogs/category/land-deeds/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: ভূমি মন্ত্রণালয় — <a href=\"https://land.gov.bd/vumisheba-fee\">ভূমিসেবার ফি তালিকা</a> (খতিয়ান সংশোধন আবেদন ফি ২০ টাকা, অনলাইন কপি ১০০ টাকা, সার্টিফায়েড কপি ১৪০ টাকা, মৌজা ম্যাপ ৬৩০ টাকা), <a href=\"https://bhumipedia.land.gov.bd/last/act/view/832\">খতিয়ানে করণিক ভুল সংশোধন/বাতিল সংক্রান্ত নির্দেশনা</a> (মিস কেস রেজিস্টার) এবং <a href=\"https://mutation.land.gov.bd/nirdeshika\">ই-নামজারি নির্দেশিকা</a>; যাচাই করা হয়েছে ২১ ডিসেম্বর ২০২৬। ভুলের ধরন ও রেকর্ডের পর্যায় অনুযায়ী সংশোধনের পথ ভিন্ন হতে পারে — চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের, প্রয়োজনে আইনজীবীর পরামর্শ নিন।</em></p>", "cover_image": "blogs/uploads/110-dag-khotian-cover.webp", "cover_alt": "দাগ ও খতিয়ান না মিললে করণীয় গাইডের কভার", "cat": "land-deeds", "status": "published", "featured": 0, "meta_title": "দাগ ও খতিয়ান না মিললে করণীয় | Repdoc", "meta_desc": "দাগ ও খতিয়ান না মিললে কী করবেন: সাধারণ কারণ, মৌজা ম্যাপ ও খতিয়ান যাচাই, মিস কেসে সংশোধনের নিয়ম, সরকারি ফি ও সতর্কতা জানুন।", "official_topic": "land", "related_tool_label": "", "related_tool_url": "", "tags": "দাগ নম্বর, খতিয়ান সংশোধন, মিস কেস, মৌজা ম্যাপ, ভূমি সেবা", "related": ["dag-nombor-diye-jomir-malikana-jachai", "mouja-map-online-dekha-tolar-niyom", "khotiane-nam-bhul-songshodhon-mis-case-guide"]}]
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
