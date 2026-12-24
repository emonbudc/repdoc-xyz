<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 14:00 bepza niyog 2026-12-24. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1224-slot14') { http_response_code(404); exit('Not found'); }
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
[{"slug": "bepza-niyog-abedon-niyom-2026", "title": "বেপজা নিয়োগ বিজ্ঞপ্তি ২০২৬: আজই আবেদনের শেষ দিন", "excerpt": "বেপজায় ৩৩২ পদে নিয়োগের অনলাইন আবেদনের শেষ দিন আজ ২৪ ডিসেম্বর বিকাল ৫টা। পদ, যোগ্যতা, বয়স, ফি ও টেলিটক পোর্টালে আবেদনের ধাপ জানুন।", "content_html": "<p>বাংলাদেশ রপ্তানি প্রক্রিয়াকরণ এলাকা কর্তৃপক্ষে (<strong>বেপজা</strong>) রাজস্ব খাতের <strong>৩৩২টি শূন্য পদে</strong> নিয়োগের অনলাইন আবেদনের <strong>শেষ দিন আজ, ২৪ ডিসেম্বর ২০২৬, বিকাল ৫টা</strong>। ১৯ নভেম্বর ২০২৬ তারিখের বিজ্ঞপ্তি (স্মারক নং ০৩.০৬.২৬১৬.৩০৭.১১.০১১.২৬.২৫৫৮) অনুযায়ী আবেদন শুরু হয়েছিল ২৪ নভেম্বর সকাল ১০টায়, আবেদন করা যাবে শুধু অনলাইনে <strong>bepza.teletalk.com.bd</strong> পোর্টালে। অষ্টম শ্রেণি পাস প্রার্থীদের জন্যও পদ আছে। এই গাইডে পদ, যোগ্যতা, বয়স, ফি ও আবেদনের ধাপ সাজানো হয়েছে — শেষ মুহূর্তে ভুল এড়াতে ধাপগুলো মিলিয়ে নিন।</p>\n<h2>এক নজরে পদ ও পদসংখ্যা</h2>\n<ul>\n<li><strong>নিরাপত্তা কর্মকর্তা — ৩টি পদ</strong> (গ্রেড-৯, বেতন স্কেল ৪৪,০০০–১,০৫,৯০০ টাকা)।</li>\n<li><strong>নিরাপত্তা প্রহরী — ২০০টি পদ</strong> (গ্রেড-২০, বেতন স্কেল ২০,০০০–৪৮,৪০০ টাকা)। নির্দিষ্ট সংখ্যক মহিলা নিরাপত্তা প্রহরীও নিয়োগ দেওয়া হবে।</li>\n<li><strong>অফিস সহায়ক — ১২৯টি পদ</strong> (গ্রেড-২০, বেতন স্কেল ২০,০০০–৪৮,৪০০ টাকা)।</li>\n<li>একজন প্রার্থী <strong>শুধু একটি পদে</strong> আবেদন করতে পারবেন; একাধিক পদে আবেদন করলে সব আবেদন বাতিল হবে। ২৩ জুন ২০২৬ তারিখের বিজ্ঞপ্তিতে আবেদনকারীরাও এই বিজ্ঞপ্তির পদে আবেদন করতে পারবেন।</li>\n</ul>\n<h2>শিক্ষাগত যোগ্যতা</h2>\n<ul>\n<li><strong>নিরাপত্তা কর্মকর্তা:</strong> ন্যূনতম স্নাতক ডিগ্রিসহ সেনাবাহিনীর অবসরপ্রাপ্ত মাস্টার ওয়ারেন্ট অফিসার, সিনিয়র ওয়ারেন্ট অফিসার বা ওয়ারেন্ট অফিসার; অথবা বিমান ও নৌবাহিনীর সমমর্যাদাসম্পন্ন অবসরপ্রাপ্ত কর্মকর্তা।</li>\n<li><strong>নিরাপত্তা প্রহরী:</strong> বেসামরিক প্রার্থীর ক্ষেত্রে ন্যূনতম <strong>এসএসসি পাস</strong>; সশস্ত্র বাহিনীর অবসরপ্রাপ্ত প্রার্থীর ক্ষেত্রে সৈনিক, ল্যান্স কর্পোরাল বা সমমর্যাদার পদে <strong>৫ বছরের চাকরির অভিজ্ঞতা</strong>।</li>\n<li><strong>অফিস সহায়ক:</strong> ন্যূনতম <strong>অষ্টম শ্রেণি পাস</strong>।</li>\n<li>ফরমে সর্বশেষ যোগ্যতাসহ সব শিক্ষাগত যোগ্যতার তথ্য দিতে হবে; পরে নতুন সনদ যোগ করার সুযোগ থাকে না।</li>\n</ul>\n<h2>বয়স ও শারীরিক যোগ্যতা</h2>\n<ul>\n<li>বয়স হিসাব হবে <strong>১ নভেম্বর ২০২৬</strong> তারিখে। অফিস সহায়ক ও বেসামরিক নিরাপত্তা প্রহরী প্রার্থীদের বয়স <strong>১৮–৩২ বছর</strong>; সশস্ত্র বাহিনীর অবসরপ্রাপ্ত নিরাপত্তা প্রহরী প্রার্থীদের সর্বোচ্চ <strong>৩৫ বছর</strong>; নিরাপত্তা কর্মকর্তা পদে সর্বোচ্চ <strong>৫৫ বছর</strong>। বয়স প্রমাণে এফিডেভিট গ্রহণযোগ্য নয় — বয়সের হিসাব মিলিয়ে দেখুন: <a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরির বয়স হিসাবের নিয়ম</a>।</li>\n<li>নিরাপত্তা প্রহরী পদের শারীরিক মাপ — <strong>পুরুষ:</strong> উচ্চতা কমপক্ষে ৫ ফুট ৩ ইঞ্চি, ওজন ৫০ কেজি, বুকের মাপ ৩০–৩২ ইঞ্চি; <strong>মহিলা:</strong> উচ্চতা কমপক্ষে ৫ ফুট, ওজন ৪৫ কেজি, বুকের মাপ ২৮–৩০ ইঞ্চি।</li>\n<li>বাংলাদেশের নাগরিক হতে হবে। সরকারি, আধা-সরকারি ও স্বায়ত্তশাসিত প্রতিষ্ঠানে কর্মরতরা যথাযথ কর্তৃপক্ষের অনুমতি নিয়ে আবেদন করবেন এবং মৌখিক পরীক্ষায় অনাপত্তিপত্রের মূল কপি জমা দেবেন।</li>\n</ul>\n<h2>আবেদন ফি</h2>\n<ul>\n<li><strong>নিরাপত্তা কর্মকর্তা:</strong> পরীক্ষার ফি ২০০ টাকা + সার্ভিস চার্জ ২৩ টাকা = <strong>২২৩ টাকা</strong>।</li>\n<li><strong>নিরাপত্তা প্রহরী ও অফিস সহায়ক:</strong> ৫০ + ৬ = <strong>৫৬ টাকা</strong>। অনগ্রসর প্রার্থীদের (ক্ষুদ্র নৃ-গোষ্ঠী, শারীরিক প্রতিবন্ধী ও তৃতীয় লিঙ্গ) জন্য সব পদেই ৫৬ টাকা।</li>\n<li>ফি অফেরতযোগ্য এবং আবেদন Submit করার <strong>৭২ ঘণ্টার মধ্যে</strong> টেলিটক প্রি-পেইড নম্বর থেকে SMS করে জমা দিতে হবে; ফি জমা না হলে আবেদন গৃহীত হবে না। টেলিটক ফি দেওয়ার বিস্তারিত নিয়ম দেখুন: <a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটক চাকরির আবেদন ফি পরিশোধের নিয়ম</a>।</li>\n</ul>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li>আগে হাতের কাছে রাখুন: জাতীয় পরিচয়পত্র বা জন্ম নিবন্ধনের নম্বর, সব পরীক্ষার রোল-বোর্ড-পাসের সাল-ফলাফল, রঙিন ছবি (<strong>৩০০×৩০০ পিক্সেল, সর্বোচ্চ ১০০ KB</strong>), স্বাক্ষরের ছবি (<strong>৩০০×৮০ পিক্সেল, সর্বোচ্চ ৬০ KB</strong>) এবং ফি-র টাকাসহ একটি টেলিটক প্রি-পেইড নম্বর।</li>\n<li><strong>bepza.teletalk.com.bd</strong> সাইটে গিয়ে বিজ্ঞপ্তি ও পদ বেছে আবেদন ফরম পূরণ করুন। নাম, বাবা-মায়ের নাম ও জন্মতারিখ পরিচয়পত্র ও সনদের সঙ্গে হুবহু মিলিয়ে লিখুন।</li>\n<li>ছবি ও স্বাক্ষর নির্ধারিত মাপে আপলোড করুন; Submit-এর আগে Preview-তে সব তথ্য মিলিয়ে নিন — ফি জমার পর আর সংশোধন করা যায় না।</li>\n<li>Submit করে <strong>Applicant's Copy</strong> ডাউনলোড করে রঙিন প্রিন্ট রাখুন; এতেই User ID থাকবে।</li>\n<li>টেলিটক প্রি-পেইড নম্বর থেকে <strong>১৬২২২</strong> নম্বরে প্রথম SMS পাঠান: <strong>BEPZA</strong> লিখে স্পেস দিয়ে User ID। ফিরতি SMS-এ পাওয়া PIN দিয়ে দ্বিতীয় SMS পাঠান: <strong>BEPZA YES PIN</strong>।</li>\n<li>ফি জমা হলে ফিরতি SMS-এ User ID ও Password আসবে — প্রবেশপত্র ডাউনলোডে এগুলো লাগবে, সংরক্ষণ করুন। ফরমে দেওয়া মোবাইল নম্বরটি চালু রাখুন; পরীক্ষার খবর ওই নম্বরেই SMS-এ আসবে।</li>\n</ol>\n<h2>পরীক্ষা ও সতর্কতা</h2>\n<ul>\n<li>লিখিত, শারীরিক সক্ষমতা, স্বাস্থ্যগত ও মৌখিক পরীক্ষা হবে; নিরাপত্তা কর্মকর্তা ও নিরাপত্তা প্রহরী পদে শারীরিক সক্ষমতা ও স্বাস্থ্যগত পরীক্ষা বাধ্যতামূলক। পরীক্ষার তারিখ, সময় ও কেন্দ্র প্রবেশপত্রে এবং <strong>bepza.gov.bd</strong> সাইটে জানানো হবে। পরীক্ষায় অংশ নিতে কোনো টিএ/ডিএ দেওয়া হবে না।</li>\n<li>শেষ দিনের শেষ ঘণ্টায় সার্ভারে চাপ বাড়তে পারে — <strong>বিকাল ৫টার আগেই</strong> ফরম Submit শেষ করুন। ফি জমার ৭২ ঘণ্টা Submit-এর সময় থেকে গণনা হয়, কিন্তু ফরমটি অবশ্যই শেষ সময়ের আগে জমা পড়তে হবে।</li>\n<li>আবেদন ফি ছাড়া আর কোনো টাকা লাগে না। চাকরি পাইয়ে দেওয়ার কথা বলে কেউ টাকা চাইলে তা প্রতারণা; কেউ PIN/OTP চাইলে দেবেন না। সুপারিশ বা তদবির প্রার্থীর অযোগ্যতা হিসেবে গণ্য হবে।</li>\n<li>অন্য সরকারি নিয়োগের আবেদন পদ্ধতি মিলিয়ে দেখতে পারেন: <a href=\"/blogs/nsi-niyog-abedon-niyom-2026/\">এনএসআই নিয়োগ আবেদনের নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. বেপজা নিয়োগে আবেদনের শেষ সময় কখন?</summary><p>আজ ২৪ ডিসেম্বর ২০২৬ বিকাল ৫টা পর্যন্ত অনলাইনে আবেদন করা যাবে। আবেদন শুরু হয়েছিল ২৪ নভেম্বর ২০২৬ সকাল ১০টায়।</p></details>\n<details><summary>২. কোন পদে কতজন নেওয়া হবে?</summary><p>নিরাপত্তা প্রহরী ২০০টি, অফিস সহায়ক ১২৯টি এবং নিরাপত্তা কর্মকর্তা ৩টি — মোট ৩৩২টি পদ।</p></details>\n<details><summary>৩. অষ্টম শ্রেণি পাসে কোন পদে আবেদন করা যাবে?</summary><p>অফিস সহায়ক পদে ন্যূনতম অষ্টম শ্রেণি পাস হলেই আবেদন করা যাবে; বয়স ১ নভেম্বর ২০২৬ তারিখে ১৮–৩২ বছরের মধ্যে হতে হবে।</p></details>\n<details><summary>৪. আবেদন ফি কত ও কীভাবে দিতে হবে?</summary><p>নিরাপত্তা কর্মকর্তা পদে ২২৩ টাকা, নিরাপত্তা প্রহরী ও অফিস সহায়ক পদে ৫৬ টাকা (অনগ্রসর প্রার্থীদের সব পদে ৫৬ টাকা)। Submit-এর ৭২ ঘণ্টার মধ্যে টেলিটক প্রি-পেইড নম্বর থেকে ১৬২২২ নম্বরে দুটি SMS করে ফি জমা দিতে হবে।</p></details>\n<details><summary>৫. একাধিক পদে আবেদন করা যাবে কি?</summary><p>না। একজন প্রার্থী শুধু একটি পদে আবেদন করতে পারবেন; একাধিক পদে আবেদন করলে সব আবেদন বাতিল হবে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটক চাকরির আবেদন ফি পরিশোধের নিয়ম</a></li><li><a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরির বয়স হিসাবের নিয়ম</a></li><li><a href=\"/blogs/nsi-niyog-abedon-niyom-2026/\">এনএসআই নিয়োগ আবেদনের নিয়ম ২০২৬</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: বেপজা নিয়োগ বিজ্ঞপ্তি, স্মারক নং ০৩.০৬.২৬১৬.৩০৭.১১.০১১.২৬.২৫৫৮, ১৯ নভেম্বর ২০২৬ — bepza.gov.bd ও আবেদন পোর্টাল bepza.teletalk.com.bd; ২৪ ডিসেম্বর ২০২৬ যাচাই করা। বিজ্ঞপ্তির কোনো সংশোধনী এলে মূল বিজ্ঞপ্তিই চূড়ান্ত — আবেদনের আগে অফিসিয়াল সাইটে মিলিয়ে নিন। Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করা যায়; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</em></p>\n", "cover_image": "blogs/uploads/158-bepza-niyog-cover.webp", "cover_alt": "বেপজা নিয়োগ আবেদন গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "বেপজা নিয়োগ ২০২৬: ৩৩২ পদে আবেদনের নিয়ম | Repdoc", "meta_desc": "বেপজা নিয়োগ বিজ্ঞপ্তি ২০২৬: নিরাপত্তা প্রহরী ২০০, অফিস সহায়ক ১২৯, নিরাপত্তা কর্মকর্তা ৩ পদে আবেদনের শেষ দিন আজ। যোগ্যতা, বয়স, ফি ও আবেদনের ধাপ।", "official_topic": "chakri", "related_tool_label": "", "related_tool_url": "", "tags": "বেপজা নিয়োগ, BEPZA job circular, সরকারি চাকরি, টেলিটক আবেদন, অফিস সহায়ক", "related": ["teletalk-chakrir-abedon-fee-porishodh-niyom", "sarkari-chakri-boyosh-hishab-niyom", "nsi-niyog-abedon-niyom-2026"]}]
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
