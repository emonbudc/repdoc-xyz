<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 23:00 prathomik upobritti taka jachai niyom 2026-12-17. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1217-slot23') { http_response_code(404); exit('Not found'); }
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
[{"slug": "prathomik-upobritti-taka-jachai-niyom", "title": "প্রাথমিক উপবৃত্তির টাকা যাচাই ও না এলে করণীয়", "excerpt": "প্রাথমিক শিক্ষা উপবৃত্তির (PESP) টাকা অভিভাবকের মোবাইল ব্যাংকিং হিসাবে এসেছে কি না যাচাই, হিসাব মেলানোর শর্ত এবং টাকা না এলে স্কুল ও শিক্ষা অফিসে করণীয়।", "content_html": "<p>সরকারি প্রাথমিক বিদ্যালয়ের শিক্ষার্থীদের জন্য <strong>প্রাথমিক শিক্ষা উপবৃত্তি কার্যক্রম (PESP)</strong>-এর টাকা এখন স্কুল থেকে নগদে দেওয়া হয় না — সরাসরি অভিভাবকের মোবাইল ব্যাংকিং হিসাবে পাঠানো হয়। তাই কিস্তি ছাড়ার সময় এলে অনেক অভিভাবকই বুঝতে পারেন না টাকা এসেছে কি না, আর না এলে কোথায় যোগাযোগ করবেন। এই গাইডে টাকা যাচাইয়ের উপায়, হিসাব মেলানোর নিয়ম এবং টাকা না এলে করণীয় ধাপে ধাপে সাজানো হলো।</p>\n<h2>এক নজরে</h2>\n<table><tr><th>বিষয়</th><th>তথ্য</th></tr><tr><td>কার্যক্রম</td><td>প্রাথমিক শিক্ষা উপবৃত্তি (PESP) — প্রাথমিক শিক্ষা অধিদপ্তর (DPE) ও প্রাথমিক ও গণশিক্ষা মন্ত্রণালয়ের অধীনে</td></tr><tr><td>টাকা যেখানে আসে</td><td>অভিভাবকের (সাধারণত মায়ের) নামে নিবন্ধিত মোবাইল ব্যাংকিং হিসাব</td></tr><tr><td>তালিকা ও তথ্য</td><td>বিদ্যালয়ের মাধ্যমে উপবৃত্তির সফটওয়্যার/MIS-এ তোলা হয়; অভিভাবকের আলাদা অনলাইন আবেদন লাগে না</td></tr><tr><td>টাকা না এলে প্রথম যোগাযোগ</td><td>শিক্ষার্থীর বিদ্যালয়ের প্রধান শিক্ষক</td></tr></table>\n<h2>টাকা এসেছে কি না যাচাই করবেন কীভাবে</h2>\n<ol><li><strong>সঠিক নম্বরে দেখুন:</strong> বিদ্যালয়ে যে মোবাইল নম্বর দেওয়া হয়েছে, টাকা সেই নম্বরের হিসাবেই আসে। অন্য নম্বরের হিসাবে খুঁজলে টাকা দেখা যাবে না।</li><li><strong>ব্যালেন্স ও লেনদেন দেখুন:</strong> মোবাইল ব্যাংকিং অ্যাপে লগইন করে ব্যালেন্সের পাশাপাশি লেনদেনের বিবরণী (স্টেটমেন্ট) দেখুন — সেখানে টাকার উৎস ও তারিখ দেখা যায়। অ্যাপ না থাকলে সংশ্লিষ্ট সেবার USSD কোড ডায়াল করে ব্যালেন্স যাচাই করা যায়; কোডটি সেবাদাতার অফিসিয়াল অ্যাপ/ওয়েবসাইট থেকে মিলিয়ে নিন।</li><li><strong>এসএমএস মিলিয়ে নিন:</strong> টাকা জমা হলে সাধারণত নিবন্ধিত নম্বরে এসএমএস আসে। এসএমএস না এলেও হিসাবে টাকা জমা হতে পারে, তাই এসএমএসের অপেক্ষায় না থেকে ব্যালেন্স দেখে নিশ্চিত হোন।</li><li><strong>পরিমাণ মেলান:</strong> উপবৃত্তির হার শ্রেণি ও পরিবারের শিক্ষার্থী সংখ্যা অনুযায়ী নির্ধারিত হয় এবং কিস্তিতে একসঙ্গে পাঠানো হতে পারে। প্রচলিত হারে প্রাক-প্রাথমিকে মাসে ৭৫ টাকা ও ১ম–৫ম শ্রেণিতে মাসে ১৫০ টাকার কথা জানা যায়, তবে হার ও কিস্তির সময় বদলাতে পারে — আপনার সন্তানের ক্ষেত্রে প্রযোজ্য পরিমাণ বিদ্যালয় থেকে নিশ্চিত হয়ে নিন।</li></ol>\n<h2>হিসাব মেলানোর শর্ত</h2>\n<ul><li><strong>অভিভাবকের নিজের হিসাব:</strong> মোবাইল ব্যাংকিং হিসাব অভিভাবকের নিজের জাতীয় পরিচয়পত্র দিয়ে খোলা হতে হয়; সাধারণত মায়ের হিসাবেই টাকা পাঠানো হয়।</li><li><strong>সিম ও হিসাব একই ব্যক্তির:</strong> সাম্প্রতিক নির্দেশনায় মোবাইল সিম ও মোবাইল ব্যাংকিং হিসাব একই ব্যক্তির জাতীয় পরিচয়পত্রে নিবন্ধিত থাকার ওপর জোর দেওয়া হয়েছে। সিম একজনের, হিসাব আরেকজনের হলে যাচাইয়ে টাকা আটকে যেতে পারে।</li><li><strong>হিসাব সচল রাখুন:</strong> হিসাব বন্ধ, সীমা পূর্ণ বা দীর্ঘদিন অব্যবহৃত থাকলে টাকা ফেরত (বাউন্সব্যাক) যেতে পারে।</li><li><strong>তথ্য হালনাগাদ:</strong> নম্বর বদলালে সঙ্গে সঙ্গে বিদ্যালয়ে জানিয়ে উপবৃত্তির তালিকায় নম্বর সংশোধন করিয়ে নিন।</li></ul>\n<h2>টাকা না এলে করণীয়</h2>\n<ol><li><strong>প্রধান শিক্ষকের কাছে যান:</strong> সন্তানের নাম উপবৃত্তির তালিকায় আছে কি না এবং তালিকায় মোবাইল নম্বর ও অভিভাবকের তথ্য ঠিক আছে কি না যাচাই করুন। বেশিরভাগ সমস্যার সমাধান এখানেই হয়।</li><li><strong>তথ্য সংশোধন করান:</strong> নম্বর ভুল, নামের অমিল বা হিসাবের তথ্য ভুল থাকলে বিদ্যালয়ের মাধ্যমে সংশোধনের আবেদন করুন। তথ্য ঠিক হলে বকেয়া টাকা পরের কিস্তির সঙ্গে আসতে পারে — বিদ্যালয় থেকে নিশ্চিত হয়ে নিন।</li><li><strong>উপজেলা শিক্ষা অফিস:</strong> বিদ্যালয়ে সমাধান না হলে উপজেলা/থানা প্রাথমিক শিক্ষা অফিসে যোগাযোগ করুন।</li><li><strong>কিস্তির সময় জানুন:</strong> সব বিদ্যালয়ে একই দিনে টাকা পৌঁছায় না; কিস্তি ছাড়ার পরও কিছুদিন লাগতে পারে। অন্য স্কুলে টাকা এসেছে মানেই আপনার স্কুলের কিস্তি ছাড়া হয়েছে — এমন নয়।</li></ol>\n<h2>সাধারণ ভুল ও সতর্কতা</h2>\n<ul><li><strong>অন্যের হিসাব দেওয়া:</strong> দোকানদার বা অন্য কারও নম্বর দিলে টাকা সেই হিসাবেই যাবে এবং পরে উদ্ধার কঠিন।</li><li><strong>PIN/OTP বলা:</strong> উপবৃত্তির টাকা ছাড়ার নামে কেউ ফোন করে PIN বা OTP চাইলে দেবেন না — সরকারি দপ্তর বা মোবাইল ব্যাংকিং সেবাদাতা কখনো PIN/OTP চায় না।</li><li><strong>টাকা দাবি করা দালাল:</strong> তালিকায় নাম তোলা বা টাকা ছাড়ানোর নামে কেউ টাকা চাইলে বিদ্যালয়/শিক্ষা অফিসে জানান।</li><li><strong>উপস্থিতি ও ফলাফল:</strong> উপবৃত্তি চালু রাখতে নিয়মিত উপস্থিতিসহ নির্ধারিত শর্ত পূরণ করতে হয়; শর্ত না মিললে নাম তালিকা থেকে বাদ যেতে পারে।</li></ul>\n<h2>সাধারণ প্রশ্ন (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. প্রাথমিক উপবৃত্তির টাকা কোথায় আসে?</summary><p>অভিভাবকের (সাধারণত মায়ের) নামে নিবন্ধিত মোবাইল ব্যাংকিং হিসাবে সরাসরি পাঠানো হয়। বিদ্যালয় থেকে নগদ টাকা দেওয়া হয় না।</p></details><details><summary>২. টাকা এসেছে কি না বুঝব কীভাবে?</summary><p>বিদ্যালয়ে দেওয়া নম্বরের মোবাইল ব্যাংকিং হিসাবে ব্যালেন্স ও লেনদেনের বিবরণী দেখুন। টাকা জমা হলে সাধারণত এসএমএসও আসে।</p></details><details><summary>৩. উপবৃত্তি মাসে কত টাকা?</summary><p>প্রচলিত হারে প্রাক-প্রাথমিকে মাসে ৭৫ টাকা ও ১ম–৫ম শ্রেণিতে মাসে ১৫০ টাকার কথা জানা যায়; কিস্তিতে একসঙ্গে পাঠানো হতে পারে। হার বদলাতে পারে বলে বিদ্যালয় থেকে প্রযোজ্য পরিমাণ নিশ্চিত হয়ে নিন।</p></details><details><summary>৪. টাকা না এলে প্রথমে কোথায় যাব?</summary><p>শিক্ষার্থীর বিদ্যালয়ের প্রধান শিক্ষকের কাছে। তালিকায় নাম, মোবাইল নম্বর ও অভিভাবকের তথ্য ঠিক আছে কি না সেখানেই যাচাই ও সংশোধন হয়।</p></details><details><summary>৫. সিম ও মোবাইল ব্যাংকিং হিসাব আলাদা ব্যক্তির হলে কি সমস্যা হয়?</summary><p>হ্যাঁ, যাচাইয়ে টাকা আটকে যেতে পারে। সিম ও হিসাব একই অভিভাবকের জাতীয় পরিচয়পত্রে নিবন্ধিত রাখুন এবং তথ্য বিদ্যালয়ে হালনাগাদ করুন।</p></details></div>\n<h2>তথ্যসূত্র</h2>\n<ul><li>প্রাথমিক শিক্ষা অধিদপ্তর (DPE) — উপবৃত্তিসহ প্রাথমিক শিক্ষার নোটিশ ও নির্দেশনা (dpe.gov.bd)</li><li>প্রাথমিক ও গণশিক্ষা মন্ত্রণালয় — নীতিমালা ও নির্দেশনা (mopme.gov.bd)</li></ul>\n<p>তথ্য যাচাই করা হয়েছে ১৭ ডিসেম্বর ২০২৬। উপবৃত্তির হার, কিস্তির সময় ও শর্ত বদলাতে পারে — সর্বশেষ নির্দেশনা বিদ্যালয় বা উপজেলা প্রাথমিক শিক্ষা অফিস থেকে নিশ্চিত হয়ে নিন।</p>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/prathomik-bidyaloy-bhorti-kagojpotro-guide/\">প্রাথমিক বিদ্যালয়ে ভর্তির কাগজপত্র</a></li><li><a href=\"/blogs/school-bhorti-lottery-folafol-jachai-niyom/\">স্কুল ভর্তি লটারির ফলাফল যাচাই</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>", "cover_image": "blogs/uploads/48-prathomik-upobritti-cover.webp", "cover_alt": "প্রাথমিক উপবৃত্তির টাকা যাচাই গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "প্রাথমিক উপবৃত্তির টাকা যাচাই ও না এলে করণীয় | Repdoc", "meta_desc": "প্রাথমিক উপবৃত্তির টাকা মোবাইল ব্যাংকিংয়ে এসেছে কি না যাচাই করুন, সিম-হিসাব মেলানোর শর্ত জানুন, টাকা না এলে প্রধান শিক্ষক ও উপজেলা শিক্ষা অফিসে করণীয়।", "official_topic": "shikkha", "related_tool_label": "", "related_tool_url": "", "tags": "প্রাথমিক উপবৃত্তি, PESP, উপবৃত্তির টাকা, মোবাইল ব্যাংকিং", "related": ["prathomik-bidyaloy-bhorti-kagojpotro-guide", "school-bhorti-lottery-folafol-jachai-niyom", "bkash-nagad-account-nirapod-rakhar-niyom", "boyosko-bhata-abedon-niyom-joggota"]}]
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
