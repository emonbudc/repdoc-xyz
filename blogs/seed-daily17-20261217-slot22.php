<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 22:00 bmet smart card bidesh jawar niyom 2026-12-17. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1217-slot22') { http_response_code(404); exit('Not found'); }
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
[{"slug": "bmet-smart-card-bidesh-jawar-niyom", "title": "BMET স্মার্ট কার্ড: বিদেশ যাওয়ার আগে নিবন্ধন ও ছাড়পত্রের নিয়ম", "excerpt": "employee.oep.gov.bd পোর্টালে বিএমইটি নিবন্ধনের ধাপ, NID ও OTP দিয়ে লগইন, প্রশিক্ষণ-ব্রিফিং, ছাড়পত্রের QR কার্ড সংগ্রহ এবং কার্ডের ফি বাতিলের সতর্কতা।", "content_html": "<p>কাজের ভিসায় বিদেশ যেতে চাইলে শুধু পাসপোর্ট আর ভিসা থাকলেই হয় না — জনশক্তি, কর্মসংস্থান ও প্রশিক্ষণ ব্যুরো (বিএমইটি/BMET)-তে নিবন্ধন এবং বহির্গমন ছাড়পত্র লাগে, যার কার্ডকেই অনেকে BMET স্মার্ট কার্ড বা ম্যানপাওয়ার কার্ড বলেন। এখন নিবন্ধনের কাজ হয় সরকারি বৈদেশিক কর্মসংস্থান প্ল্যাটফর্মের (OEP) কর্মী পোর্টাল <strong>employee.oep.gov.bd</strong>-তে। কাদের লাগে, নিবন্ধনের ধাপ, প্রশিক্ষণ, কার্ড সংগ্রহ ও যাচাইয়ের উপায় — অফিসিয়াল পোর্টাল live যাচাই করে ধাপে ধাপে তুলে ধরা হলো।</p>\n<h2>এক নজরে</h2>\n<table><tr><th>বিষয়</th><th>তথ্য</th></tr><tr><td>নিবন্ধনের ওয়েবসাইট</td><td>employee.oep.gov.bd (OEP কর্মী পোর্টাল, বিএমইটি)</td></tr><tr><td>লগইন</td><td>নিবন্ধিত মোবাইল নম্বর + OTP, অথবা পাসওয়ার্ড</td></tr><tr><td>নিবন্ধনে যা লাগে</td><td>জাতীয় পরিচয়পত্র অনুযায়ী নাম, মোবাইল নম্বর, NID নম্বর, জন্মতারিখ, বিভাগ ও জেলা</td></tr><tr><td>স্মার্ট/ছাড়পত্র কার্ডের ফি</td><td>কার্ডের আলাদা ফি বাতিল — কার্ড বাবদ টাকা চাইলে সতর্ক হোন (নিচে বিস্তারিত)</td></tr><tr><td>সহায়তা</td><td>প্রবাসবন্ধু কল সেন্টার ১৬১৩৫ (টোল ফ্রি); বিএমইটি ০২৪৯৩৫৭৯৭২</td></tr></table>\n<h2>আগে বুঝুন: নিবন্ধন আর ছাড়পত্র এক নয়</h2>\n<ul><li><strong>বিএমইটি নিবন্ধন:</strong> বিদেশে কাজ করতে আগ্রহী হিসেবে সরকারি ডাটাবেজে নাম তোলা। চাকরি বা ভিসা হাতে না থাকলেও আগেভাগে করে রাখা যায়।</li><li><strong>বহির্গমন ছাড়পত্র (স্মার্ট/QR কার্ড):</strong> ভিসা পাওয়ার পর দেশ ছাড়ার চূড়ান্ত অনুমতি। এর আগে মেডিকেল, প্রাক-বহির্গমন প্রশিক্ষণ/ব্রিফিংসহ নির্ধারিত ধাপ শেষ করতে হয় এবং প্রযোজ্য কল্যাণ ফি ও বিমা ফি দিতে হয়। বিমানবন্দরে এই কার্ডই দেখাতে হয়।</li></ul>\n<p>পর্যটক, শিক্ষার্থী বা চিকিৎসার জন্য বিদেশ যাওয়া ব্যক্তিদের এই কার্ড লাগে না — এটি কর্মসংস্থানের জন্য বিদেশগামীদের ক্ষেত্রে প্রযোজ্য।</p>\n<h2>অনলাইনে নিবন্ধনের ধাপ</h2>\n<ol><li><strong>পোর্টালে যান:</strong> employee.oep.gov.bd খুলুন। ঠিকানার শেষে <strong>gov.bd</strong> আছে কি না মিলিয়ে নিন — একই রকম দেখতে ভুয়া সাইট থেকে সাবধান। পোর্টালে বাংলা/English বদলানোর সুবিধা আছে।</li><li><strong>নতুন নিবন্ধন:</strong> অ্যাকাউন্ট না থাকলে নিবন্ধনের অপশনে যান। আগে বিএমইটি নিবন্ধন করা থাকলে মোবাইল নম্বর দিয়ে অ্যাকাউন্ট খোলার পথও পোর্টালে দেওয়া আছে।</li><li><strong>তথ্য যাচাই:</strong> ফরমে জাতীয় পরিচয়পত্র অনুযায়ী ইংরেজিতে নাম, মোবাইল নম্বর, NID নম্বর (১০/১৩/১৭ ডিজিট), জন্মতারিখ, বিভাগ ও জেলা দিন, ক্যাপচা পূরণ করে শর্তাবলিতে সম্মতি দিয়ে যাচাই করুন।</li><li><strong>OTP ও প্রোফাইল:</strong> মোবাইলে আসা OTP দিয়ে যাচাই সম্পন্ন করে প্রোফাইলের বাকি তথ্য পূরণ করুন। নাম, জন্মতারিখ ও NID নম্বর পাসপোর্টের সঙ্গে মিলিয়ে দিন — ভুল হলে পরে ছাড়পত্রে আটকাতে পারে।</li><li><strong>ফি ও কার্ড:</strong> পেমেন্টের ধাপে পোর্টাল যে অঙ্ক দেখাবে, সেটাই সরকারি ফি ধরে পরিশোধ করুন। সাম্প্রতিক সরকারি নির্দেশনাভিত্তিক সংবাদ অনুযায়ী অনলাইন নিবন্ধন ফি ২০০ টাকা এবং পেমেন্টের পর রেজিস্ট্রেশন কার্ড ডাউনলোড করা যায় — টাকা দেওয়ার আগে পোর্টালের অঙ্কটি মিলিয়ে নিন, কারণ ফি বদলাতে পারে।</li></ol>\n<p>নিজে করতে অসুবিধা হলে পোর্টালের <strong>How it works</strong> অংশে বাংলায় ভিডিও টিউটোরিয়াল আছে। এছাড়া নিকটস্থ কারিগরি প্রশিক্ষণ কেন্দ্র (টিটিসি) বা জেলা কর্মসংস্থান ও জনশক্তি অফিসে (ডিইএমও) গিয়েও সহায়তা নেওয়া যায়।</p>\n<h2>ভিসা পাওয়ার পর: প্রশিক্ষণ ও ছাড়পত্র</h2>\n<ul><li><strong>মেডিকেল:</strong> অনুমোদিত মেডিকেল সেন্টার থেকে ফিটনেস পরীক্ষা করাতে হয়; কেন্দ্রের তালিকা ও নিয়ম বিএমইটির ওয়েবসাইটে (bmet.gov.bd) দেখে নিন।</li><li><strong>প্রাক-বহির্গমন প্রশিক্ষণ/ব্রিফিং:</strong> বিদেশ যাওয়ার আগে নির্ধারিত ওরিয়েন্টেশন/ব্রিফিং সম্পন্ন করতে হয়, সাধারণত কারিগরি প্রশিক্ষণ কেন্দ্রে। সনদ ছাড়া ছাড়পত্র আটকে যেতে পারে।</li><li><strong>কল্যাণ ফি ও বিমা:</strong> ছাড়পত্রের সময় ওয়েজ আর্নার্স কল্যাণ বোর্ডের কল্যাণ ফি ও বাধ্যতামূলক বিমা ফি প্রযোজ্য। অঙ্ক সময়ে সময়ে বদলায় — জমা দেওয়ার আগে পোর্টাল বা জেলা অফিস থেকে সর্বশেষ অঙ্ক নিশ্চিত হোন, দালালের মুখের অঙ্কে টাকা দেবেন না।</li><li><strong>কার্ড সংগ্রহ:</strong> ছাড়পত্র অনুমোদন হলে QR-যুক্ত কার্ড পোর্টাল থেকে ডাউনলোড/প্রিন্ট করা যায়; এজেন্সির মাধ্যমে গেলে লাইসেন্সপ্রাপ্ত রিক্রুটিং এজেন্সি কার্ড বুঝিয়ে দেবে। কার্ডে নাম, পাসপোর্ট নম্বর ও গন্তব্য দেশ মিলিয়ে দেখুন।</li></ul>\n<h2>কার্ডের ফি নিয়ে সতর্কতা</h2>\n<p>প্রবাসী কল্যাণ ও বৈদেশিক কর্মসংস্থান মন্ত্রণালয়ের নির্দেশনায় ছাড়পত্র কার্ডের আগের ২৫০ টাকা ফি এবং কার্ড সংশোধনের ২৫০ টাকা ফি বাতিল করা হয়েছে। অর্থাৎ শুধু <strong>কার্ড বানানোর নামে</strong> কেউ টাকা চাইলে সেটি সরকারি ফি নয়। এজেন্সি সার্ভিস চার্জ নিলে রসিদ নিন এবং রসিদে কী বাবদ টাকা নেওয়া হলো তা লিখিয়ে নিন। পাসপোর্ট বা টাকা দেওয়ার আগে রিক্রুটিং এজেন্সির লাইসেন্স সক্রিয় আছে কি না বিএমইটির ওয়েবসাইটে যাচাই করুন।</p>\n<h2>সাধারণ ভুল</h2>\n<ul><li><strong>পুরোনো অ্যাপে নতুন আবেদন:</strong> নতুন নিবন্ধন ও ছাড়পত্রের কাজ এখন সরকারি OEP পোর্টালে হয়; পুরোনো বেসরকারি প্ল্যাটফর্মের নির্দেশনা দেখে আবেদন করলে আটকে যেতে পারে।</li><li><strong>NID ও পাসপোর্টে নামের অমিল:</strong> নিবন্ধনে নাম NID অনুযায়ী দিতে হয়, আবার ভিসা থাকে পাসপোর্ট অনুযায়ী — অমিল থাকলে আগেই সংশোধনের ব্যবস্থা করুন।</li><li><strong>অন্যের মোবাইল নম্বর ব্যবহার:</strong> লগইন OTP নিজের মোবাইলে আসে; দোকান বা দালালের নম্বর দিলে পরে অ্যাকাউন্টে ঢুকতে পারবেন না।</li><li><strong>কার্ডের নামে টাকা দেওয়া:</strong> কার্ডের আলাদা ফি বাতিল; কল্যাণ ফি/বিমা ছাড়া বাড়তি দাবি এলে রসিদ ও লিখিত হিসাব চান।</li><li><strong>ভুয়া ওয়েবসাইটে তথ্য দেওয়া:</strong> NID, OTP বা পাসওয়ার্ড শুধু gov.bd ঠিকানার পোর্টালেই দিন; OTP কাউকে বলবেন না।</li></ul>\n<h2>সাধারণ প্রশ্ন (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. BMET স্মার্ট কার্ড কাদের লাগে?</summary><p>কাজের জন্য বিদেশগামী বাংলাদেশি কর্মীদের। পর্যটক, শিক্ষার্থী বা চিকিৎসার জন্য যাওয়া ব্যক্তিদের এই কার্ড লাগে না।</p></details><details><summary>২. নিবন্ধন কোথায় করতে হয়?</summary><p>সরকারি OEP কর্মী পোর্টাল employee.oep.gov.bd-তে। মোবাইল নম্বর ও OTP দিয়ে লগইন হয়; নতুন নিবন্ধনে NID অনুযায়ী নাম, NID নম্বর, জন্মতারিখ, বিভাগ ও জেলা লাগে।</p></details><details><summary>৩. কার্ডের ফি কত?</summary><p>ছাড়পত্র কার্ডের আগের ২৫০ টাকা ফি ও সংশোধনের ২৫০ টাকা ফি মন্ত্রণালয়ের নির্দেশনায় বাতিল। তবে নিবন্ধন ফি এবং ছাড়পত্রের সময় কল্যাণ ফি ও বিমা ফি প্রযোজ্য হতে পারে — পেমেন্টের আগে পোর্টালে দেখানো অঙ্ক মিলিয়ে নিন।</p></details><details><summary>৪. ভিসা না থাকলে কি নিবন্ধন করা যায়?</summary><p>হ্যাঁ, বিএমইটি নিবন্ধন আগেভাগে করে রাখা যায়। বহির্গমন ছাড়পত্রের কার্ড পেতে ভিসাসহ বাকি ধাপ শেষ করতে হয়।</p></details><details><summary>৫. সমস্যা হলে কোথায় যোগাযোগ করব?</summary><p>প্রবাসবন্ধু কল সেন্টার ১৬১৩৫ (টোল ফ্রি), বিদেশ থেকে +৮৮ ০৯৬১০ ১০২ ০৩০; বিএমইটি ০২৪৯৩৫৭৯৭২। এছাড়া নিকটস্থ টিটিসি বা জেলা কর্মসংস্থান ও জনশক্তি অফিসে যাওয়া যায়।</p></details></div>\n<h2>তথ্যসূত্র</h2>\n<ul><li>বিএমইটি OEP কর্মী পোর্টাল — নিবন্ধন ফরম, OTP লগইন ও বাংলা ভিডিও টিউটোরিয়াল (employee.oep.gov.bd)</li><li>জনশক্তি, কর্মসংস্থান ও প্রশিক্ষণ ব্যুরো — সেবা, নোটিশ ও হেল্পলাইন (bmet.gov.bd)</li></ul>\n<p>তথ্য যাচাই করা হয়েছে ১৭ ডিসেম্বর ২০২৬। ফি ও নিয়ম বদলাতে পারে — টাকা জমা দেওয়ার আগে অফিসিয়াল পোর্টালে সর্বশেষ অঙ্ক ও নির্দেশনা মিলিয়ে নিন।</p>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/police-clearance-certificate-online-abedon/\">পুলিশ ক্লিয়ারেন্স সার্টিফিকেট অনলাইন আবেদন</a></li><li><a href=\"/blogs/e-passport-online-abedon-guide/\">ই-পাসপোর্ট অনলাইন আবেদনের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>", "cover_image": "blogs/uploads/47-bmet-smart-card-cover.webp", "cover_alt": "BMET স্মার্ট কার্ড ও বিদেশ যাওয়ার নিবন্ধন গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "BMET স্মার্ট কার্ড: নিবন্ধন ও ছাড়পত্রের নিয়ম | Repdoc", "meta_desc": "বিএমইটি নিবন্ধন employee.oep.gov.bd-তে ধাপে ধাপে, ছাড়পত্রের স্মার্ট কার্ডের ফি বাতিল, প্রশিক্ষণ ও কার্ড ডাউনলোডের নিয়ম।", "official_topic": "bmet", "related_tool_label": "", "related_tool_url": "", "tags": "BMET স্মার্ট কার্ড, বিএমইটি নিবন্ধন, বহির্গমন ছাড়পত্র, ম্যানপাওয়ার কার্ড", "related": ["police-clearance-certificate-online-abedon", "e-passport-online-abedon-guide", "nagorik-sonod-charitrik-sonod-pawar-niyom", "driving-license-online-abedon-niyom", "tin-certificate-online-khola-ereturn-guide"]}]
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
