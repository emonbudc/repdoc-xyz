<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 14:00 civil surgeon sylhet niyog 2026-12-25. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1225-slot14') { http_response_code(404); exit('Not found'); }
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
[{"slug": "civil-surgeon-sylhet-niyog-abedon-niyom", "title": "সিলেট সিভিল সার্জন নিয়োগ ২০২৬: ১৭৮ পদে আবেদন, আজই শেষ দিন", "excerpt": "সিলেট সিভিল সার্জন কার্যালয়ে ৮ পদে ১৭৮ জন নিয়োগ, আবেদন আজ ২৫ ডিসেম্বর বিকেল ৪টা পর্যন্ত cssylhet.teletalk.com.bd-তে। পদ, ফি ও ধাপ জানুন।", "content_html": "<p>সিলেট সিভিল সার্জনের কার্যালয় ও এর নিয়ন্ত্রণাধীন প্রতিষ্ঠানগুলোতে <strong>৮ ক্যাটাগরির পদে মোট ১৭৮ জন</strong> নিয়োগের আবেদন চলছে — তবে সময় প্রায় শেষ। অনলাইনে আবেদন জমা দেওয়ার <strong>শেষ সময় আজ ২৫ ডিসেম্বর ২০২৬ বিকেল ৪টা</strong>। সব পদের জন্য প্রার্থীকে <strong>সিলেট জেলার স্থায়ী বাসিন্দা</strong> হতে হবে। এই গাইডে কোন পদে কতজন নেওয়া হবে, কারা আবেদন করতে পারবেন, অনলাইনে আবেদনের ধাপ এবং টেলিটক SMS-এ ফি দেওয়ার নিয়ম সাজানো হয়েছে, যাতে শেষ মুহূর্তে ভুল না হয়।</p>\n<h2>এক নজরে নিয়োগের তথ্য</h2>\n<ul>\n<li><strong>প্রতিষ্ঠান:</strong> সিভিল সার্জনের কার্যালয়, সিলেট (স্বাস্থ্য মন্ত্রণালয়ের অধীন) ও এর নিয়ন্ত্রণাধীন প্রতিষ্ঠানসমূহ</li>\n<li><strong>মোট পদ:</strong> ৮ ক্যাটাগরিতে ১৭৮টি (স্থায়ী রাজস্ব খাত, ১৪তম–২০তম গ্রেড)</li>\n<li><strong>আবেদনের মাধ্যম:</strong> শুধু অনলাইনে — <a href=\"https://cssylhet.teletalk.com.bd\">cssylhet.teletalk.com.bd</a></li>\n<li><strong>আবেদনের সময়:</strong> ২৬ নভেম্বর ২০২৬ সকাল ১০টা থেকে <strong>২৫ ডিসেম্বর ২০২৬ বিকেল ৪টা</strong> পর্যন্ত</li>\n<li><strong>বয়স:</strong> ১ নভেম্বর ২০২৬ তারিখে ১৮–৩২ বছর; বয়সের প্রমাণ হিসেবে হলফনামা গ্রহণযোগ্য নয়</li>\n<li><strong>আবেদন ফি:</strong> ১৪–১৬তম গ্রেডের পদে ১১২ টাকা; অফিস সহায়ক পদে ও অনগ্রসর প্রার্থীদের জন্য ৫৬ টাকা (সার্ভিস চার্জসহ), টেলিটক প্রি-পেইড SMS-এ</li>\n</ul>\n<h2>কোন পদে কতজন</h2>\n<ul>\n<li><strong>স্বাস্থ্য সহকারী — ১৫৫ জন</strong> (সবচেয়ে বেশি পদ এই ক্যাটাগরিতে; সংশ্লিষ্ট ওয়ার্ডের স্থায়ী বাসিন্দা হওয়ার শর্ত বিজ্ঞপ্তিতে দেখে নিন)</li>\n<li><strong>পরিসংখ্যানবিদ — ৬ জন</strong></li>\n<li><strong>অফিস সহকারী কাম কম্পিউটার মুদ্রাক্ষরিক — ৪ জন</strong></li>\n<li><strong>কীটতত্ত্ব টেকনিশিয়ান — ২ জন</strong></li>\n<li><strong>স্টোর কিপার — ২ জন</strong></li>\n<li><strong>কোল্ড চেইন টেকনিশিয়ান — ১ জন</strong></li>\n<li><strong>ওয়ার্ড মাস্টার — ১ জন</strong></li>\n<li><strong>অফিস সহায়ক — ৭ জন</strong></li>\n</ul>\n<p>পদভিত্তিক শিক্ষাগত যোগ্যতা, বেতন স্কেল ও অন্যান্য শর্ত অফিসিয়াল বিজ্ঞপ্তিতে দেওয়া আছে — আবেদনের আগে নিজের পদের যোগ্যতা বিজ্ঞপ্তির সঙ্গে মিলিয়ে নিন। যোগ্যতা না মিললে আবেদন বাতিল হতে পারে এবং ফি ফেরত পাওয়া যায় না। বয়স হিসাবের নিয়ম নিয়ে সন্দেহ থাকলে দেখুন: <a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাব করার নিয়ম</a>।</p>\n<h2>আবেদনের আগে যা প্রস্তুত রাখবেন</h2>\n<ul>\n<li><strong>রঙিন ছবি:</strong> ৩০০×৩০০ পিক্সেল মাপের স্ক্যান/ডিজিটাল ছবি</li>\n<li><strong>স্বাক্ষর:</strong> ৩০০×৮০ পিক্সেল মাপের স্বাক্ষরের ছবি</li>\n<li>জাতীয় পরিচয়পত্র/জন্ম নিবন্ধন নম্বর ও সব শিক্ষাগত সনদের তথ্য (বোর্ড/বিশ্ববিদ্যালয়, পাসের সাল, রোল, ফলাফল)</li>\n<li>সচল মোবাইল নম্বর — পরীক্ষা সংক্রান্ত সব SMS এই নম্বরেই আসবে</li>\n<li>ফি দেওয়ার জন্য <strong>টেলিটক প্রি-পেইড</strong> নম্বরে পর্যাপ্ত ব্যালেন্স (নিজের বা অন্যের নম্বর হলেও চলবে)</li>\n</ul>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li><a href=\"https://cssylhet.teletalk.com.bd\">cssylhet.teletalk.com.bd</a> ওয়েবসাইটে গিয়ে <strong>Application Form</strong> অপশন থেকে পছন্দের পদ বেছে নিন।</li>\n<li>নাম, পিতা-মাতার নাম, জন্মতারিখ ও জাতীয় পরিচয়পত্রের তথ্য সনদ অনুযায়ী হুবহু লিখুন — ভুল তথ্য থাকলে পরে প্রার্থিতা বাতিল হতে পারে।</li>\n<li>শিক্ষাগত যোগ্যতার তথ্য ও প্রযোজ্য কোটা (থাকলে) নির্বাচন করুন।</li>\n<li>৩০০×৩০০ পিক্সেল ছবি ও ৩০০×৮০ পিক্সেল স্বাক্ষর আপলোড করুন।</li>\n<li><strong>Preview</strong> ভালো করে দেখে তারপর Submit করুন। ছবি অস্পষ্ট/ভুল বা তথ্যে ভুল থাকলে ফি দেওয়ার আগেই নতুন করে আবেদন করুন — ফি দেওয়ার পর আর সংশোধন করা যায় না।</li>\n<li>Submit-এর পর <strong>Applicant's Copy</strong> ডাউনলোড করে সংরক্ষণ ও প্রিন্ট করে রাখুন; এতে থাকা <strong>User ID</strong> ফি দেওয়া ও প্রবেশপত্র তোলার কাজে লাগবে।</li>\n</ol>\n<h2>টেলিটক SMS-এ ফি দেওয়ার নিয়ম</h2>\n<p>ফরম Submit করার পর যেকোনো টেলিটক প্রি-পেইড নম্বর থেকে <strong>16222</strong> নম্বরে দুটি SMS পাঠাতে হয়:</p>\n<ol>\n<li><strong>প্রথম SMS:</strong> <code>CSSYLHET</code> লিখে স্পেস দিয়ে User ID পাঠান (যেমন: <code>CSSYLHET ABCDEF</code>)। ফিরতি SMS-এ নাম, ফি-র পরিমাণ ও একটি PIN আসবে।</li>\n<li><strong>দ্বিতীয় SMS:</strong> <code>CSSYLHET YES PIN</code> লিখে পাঠান (যেমন: <code>CSSYLHET YES 12345678</code>)।</li>\n<li>সফল হলে অভিনন্দন বার্তাসহ <strong>User ID ও Password</strong> আসবে — প্রবেশপত্র ডাউনলোডের জন্য এই SMS সংরক্ষণ করুন।</li>\n</ol>\n<p>বিজ্ঞপ্তি অনুযায়ী ফরম Submit-এর <strong>৭২ ঘণ্টার মধ্যে</strong> ফি জমা দিতে হয়, ফি না দিলে আবেদন সম্পূর্ণ হয় না। তবে আজই আবেদনের শেষ দিন বলে ঝুঁকি না নিয়ে <strong>আজই ফি দিয়ে আবেদন সম্পূর্ণ করুন</strong>। টেলিটক ফি নিয়ে বিস্তারিত জানতে দেখুন: <a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a>। অন্য চলমান সরকারি নিয়োগের আবেদন পদ্ধতি মিলিয়ে দেখতে পারেন: <a href=\"/blogs/dudok-niyog-abedon-niyom-2026/\">দুদক নিয়োগ আবেদনের নিয়ম ২০২৬</a>।</p>\n<h2>শেষ মুহূর্তের সতর্কতা</h2>\n<ul>\n<li><strong>বিকেল ৪টার আগেই Submit করুন</strong> — শেষ মুহূর্তে সার্ভারে চাপ বাড়লে ওয়েবসাইট ধীর হয়ে যেতে পারে।</li>\n<li>একটি পদের জন্যই আবেদন করুন; একাধিক পদের লিখিত পরীক্ষা একই সময়ে হতে পারে।</li>\n<li>আবেদনের নামে কেউ ব্যক্তিগত নম্বরে টাকা বা PIN/OTP চাইলে দেবেন না — ফি শুধু 16222 নম্বরে SMS-এর মাধ্যমেই দিতে হয়।</li>\n<li>প্রবেশপত্র ও পরীক্ষার তারিখের নোটিশের জন্য cssylhet.teletalk.com.bd ও সিভিল সার্জন কার্যালয়ের ওয়েবসাইট cs.sylhet.gov.bd নিয়মিত দেখুন এবং মোবাইল নম্বর সচল রাখুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. আবেদনের শেষ সময় কখন?</summary><p>আজ ২৫ ডিসেম্বর ২০২৬ বিকেল ৪টা পর্যন্ত cssylhet.teletalk.com.bd ওয়েবসাইটে অনলাইনে আবেদন জমা দেওয়া যাবে। শেষ মুহূর্তের চাপ এড়াতে আগেই Submit করে ফি দিয়ে দিন।</p></details>\n<details><summary>২. কারা আবেদন করতে পারবেন?</summary><p>সব পদের জন্য সিলেট জেলার স্থায়ী বাসিন্দা হতে হবে এবং ১ নভেম্বর ২০২৬ তারিখে বয়স ১৮–৩২ বছরের মধ্যে থাকতে হবে। পদভিত্তিক শিক্ষাগত যোগ্যতা অফিসিয়াল বিজ্ঞপ্তিতে মিলিয়ে নিন।</p></details>\n<details><summary>৩. কোন পদে কতজন নেওয়া হবে?</summary><p>মোট ১৭৮ জন: স্বাস্থ্য সহকারী ১৫৫, পরিসংখ্যানবিদ ৬, অফিস সহকারী কাম কম্পিউটার মুদ্রাক্ষরিক ৪, কীটতত্ত্ব টেকনিশিয়ান ২, স্টোর কিপার ২, কোল্ড চেইন টেকনিশিয়ান ১, ওয়ার্ড মাস্টার ১ এবং অফিস সহায়ক ৭ জন।</p></details>\n<details><summary>৪. আবেদন ফি কত ও কীভাবে দেব?</summary><p>১৪–১৬তম গ্রেডের পদে ১১২ টাকা, অফিস সহায়ক ও অনগ্রসর প্রার্থীদের জন্য ৫৬ টাকা। টেলিটক প্রি-পেইড নম্বর থেকে 16222 নম্বরে দুটি SMS পাঠিয়ে ফি দিতে হয়: প্রথমে CSSYLHET UserID, পরে CSSYLHET YES PIN।</p></details>\n<details><summary>৫. ছবি ও স্বাক্ষরের মাপ কত?</summary><p>রঙিন ছবি ৩০০×৩০০ পিক্সেল এবং স্বাক্ষর ৩০০×৮০ পিক্সেল মাপে আপলোড করতে হবে। Preview-তে ছবি ও তথ্য ঠিক আছে কি না দেখে তারপর ফি দিন, কারণ ফি দেওয়ার পর সংশোধন করা যায় না।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a></li><li><a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাব করার নিয়ম</a></li><li><a href=\"/blogs/dudok-niyog-abedon-niyom-2026/\">দুদক নিয়োগ আবেদনের নিয়ম ২০২৬</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: সিভিল সার্জনের কার্যালয়, সিলেটের নিয়োগ বিজ্ঞপ্তি (২৩ নভেম্বর ২০২৬ প্রকাশিত) ও অফিসিয়াল টেলিটক আবেদন পোর্টাল cssylhet.teletalk.com.bd এবং কার্যালয়ের ওয়েবসাইট cs.sylhet.gov.bd; ২৫ ডিসেম্বর ২০২৬ যাচাই করা। পদভিত্তিক যোগ্যতা, বয়স ও ফি-র চূড়ান্ত শর্ত অফিসিয়াল বিজ্ঞপ্তিতেই মিলিয়ে নিন। Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করা যায়; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</em></p>\n", "cover_image": "blogs/uploads/175-civil-surgeon-sylhet-cover.webp", "cover_alt": "সিলেট সিভিল সার্জন নিয়োগ আবেদন গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "সিলেট সিভিল সার্জন নিয়োগ ২০২৬: ১৭৮ পদ, আজ শেষ | Repdoc", "meta_desc": "সিলেট সিভিল সার্জন কার্যালয়ে ১৭৮ পদে নিয়োগ, আবেদন আজ ২৫ ডিসেম্বর বিকেল ৪টা পর্যন্ত। কোন পদে কতজন, ফি ১১২/৫৬ টাকা ও আবেদনের ধাপ জানুন।", "official_topic": "chakri", "related_tool_label": "", "related_tool_url": "", "tags": "সিভিল সার্জন সিলেট নিয়োগ, স্বাস্থ্য সহকারী নিয়োগ, সরকারি চাকরি সিলেট, টেলিটক আবেদন", "related": ["teletalk-chakrir-abedon-fee-porishodh-niyom", "sarkari-chakri-boyosh-hishab-niyom", "dudok-niyog-abedon-niyom-2026"]}]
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
