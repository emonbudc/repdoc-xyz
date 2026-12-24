<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 22:00 dudok niyog 2026-12-24. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1224-slot22') { http_response_code(404); exit('Not found'); }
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
[{"slug": "dudok-niyog-abedon-niyom-2026", "title": "দুদক নিয়োগ বিজ্ঞপ্তি ২০২৬: ১৫৯ পদে আবেদনের নিয়ম ও শেষ তারিখ", "excerpt": "দুদকে ১১–১৬ গ্রেডের ৬ পদে ১৫৯ জন নিয়োগ, আবেদন ৩১ ডিসেম্বর বিকেল ৫টা পর্যন্ত acc.teletalk.com.bd-তে। ফি, যোগ্যতা ও ধাপ জানুন।", "content_html": "<p>দুর্নীতি দমন কমিশন (দুদক) <strong>১১ থেকে ১৬তম গ্রেডের ৬টি পদে মোট ১৫৯ জন</strong> নিয়োগের বিজ্ঞপ্তি দিয়েছে। অফিসিয়াল টেলিটক আবেদন পোর্টালে বিজ্ঞপ্তির স্মারক নং <strong>০৪.০১.০০০০.১০৪.৯৯.০০৯.২৬.৫০১১৭</strong> (তারিখ ৩ ডিসেম্বর ২০২৬) দেখা যাচ্ছে; আবেদন শুরু হয়েছে <strong>৯ ডিসেম্বর ২০২৬ সকাল ১০টায়</strong> এবং শেষ সময় <strong>৩১ ডিসেম্বর ২০২৬ বিকেল ৫টা</strong>। একজন প্রার্থী <strong>একটি পদেই</strong> আবেদন করতে পারবেন, আর আবেদন শুধু অনলাইনেই করা যাবে। এই গাইডে পদ, যোগ্যতা, ফি ও আবেদনের ধাপ সাজানো হয়েছে — চূড়ান্ত শর্ত অফিসিয়াল বিজ্ঞপ্তিতেই মিলিয়ে নিন।</p>\n<h2>এক নজরে দুদক নিয়োগ ২০২৬</h2>\n<ul>\n<li><strong>প্রতিষ্ঠান:</strong> দুর্নীতি দমন কমিশন (দুদক), প্রধান কার্যালয়, ঢাকা।</li>\n<li><strong>মোট পদ:</strong> ৬টি পদের ক্যাটাগরিতে ১৫৯টি শূন্যপদ (১১–১৬তম গ্রেড)।</li>\n<li><strong>আবেদনের মাধ্যম:</strong> শুধু অনলাইনে — acc.teletalk.com.bd।</li>\n<li><strong>আবেদনের সময়:</strong> ৯ ডিসেম্বর ২০২৬ সকাল ১০টা থেকে ৩১ ডিসেম্বর ২০২৬ বিকেল ৫টা পর্যন্ত।</li>\n<li><strong>একজন প্রার্থী একটি পদেই</strong> আবেদন করতে পারবেন — তাই পছন্দের পদটি আগে ঠিক করে নিন।</li>\n</ul>\n<p>খেয়াল করুন: একই পোর্টালে ১০ ডিসেম্বর ২০২৬ তারিখের আরেকটি বিজ্ঞপ্তিও (স্মারক শেষাংশ ৫০৮৫৯) চলমান আছে, যার আবেদনের শেষ সময় ১৪ জানুয়ারি ২০২৭। এই গাইডটি ৩ ডিসেম্বরের ১৫৯ পদের বিজ্ঞপ্তি নিয়ে — আবেদনের সময় স্মারক নম্বর মিলিয়ে সঠিক বিজ্ঞপ্তিটি বেছে নিন।</p>\n<h2>কোন কোন পদে নিয়োগ</h2>\n<p>বিজ্ঞপ্তির পদগুলোর মধ্যে রয়েছে <strong>সহকারী পরিদর্শক, হিসাবরক্ষক, সাঁটলিপিকার-কাম-কম্পিউটার অপারেটর, সাঁটমুদ্রাক্ষরিক-কাম-কম্পিউটার অপারেটর, ডাটা এন্ট্রি/কন্ট্রোল অপারেটর</strong> ও <strong>ক্যাশিয়ার</strong>। পদভেদে শিক্ষাগত যোগ্যতা আলাদা — কয়েকটি পদে স্নাতক এবং কয়েকটিতে উচ্চ মাধ্যমিক পাস চাওয়া হয়েছে; কোন পদে ঠিক কী যোগ্যতা, বয়সসীমা ও অভিজ্ঞতা লাগবে তা অফিসিয়াল বিজ্ঞপ্তির পদভিত্তিক শর্তে দেখে নিন। বয়স হিসাবের ক্ষেত্রে সরকারি চাকরির বয়স গণনার সাধারণ নিয়ম জানতে দেখুন: <a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাব করার নিয়ম</a>।</p>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li><strong>acc.teletalk.com.bd</strong> ওয়েবসাইটে যান এবং ৩ ডিসেম্বর ২০২৬ তারিখের বিজ্ঞপ্তি (স্মারক শেষাংশ ৫০১১৭) বেছে নিন। বিজ্ঞপ্তির PDF ডাউনলোড করে পুরোটা পড়ে নিন।</li>\n<li><strong>Application Form</strong> অপশনে গিয়ে পছন্দের <strong>একটি পদ</strong> নির্বাচন করুন।</li>\n<li>নাম, জন্মতারিখ, শিক্ষাগত যোগ্যতা, ঠিকানা ও সচল মোবাইল নম্বরসহ সব তথ্য সনদ অনুযায়ী নির্ভুলভাবে পূরণ করুন।</li>\n<li>ছবি (<strong>৩০০×৩০০ পিক্সেল</strong>) ও স্বাক্ষর (<strong>৩০০×৮০ পিক্সেল</strong>) নির্ধারিত মাপে স্ক্যান করে আপলোড করুন। ছবির মাপ ঠিক করতে দেখুন: <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ (KB) কমানোর নিয়ম</a>।</li>\n<li>সব তথ্য যাচাই করে Submit করুন; আবেদনপত্রের <strong>প্রিন্ট কপি সংরক্ষণ</strong> করুন — পরবর্তী ধাপে User ID লাগবে।</li>\n<li>নির্ধারিত সময়ের মধ্যে টেলিটক প্রি-পেইড নম্বর থেকে SMS-এ পরীক্ষার ফি জমা দিন (নিচের অংশ দেখুন)।</li>\n</ol>\n<h2>আবেদন ফি ও জমা দেওয়ার নিয়ম</h2>\n<ul>\n<li>বিজ্ঞপ্তির <strong>১–২ নং পদের জন্য ফি ১৬৮ টাকা</strong> এবং <strong>৩–৬ নং পদের জন্য ১১২ টাকা</strong> (অফেরতযোগ্য), টেলিটক প্রি-পেইড মোবাইল থেকে SMS-এর মাধ্যমে জমা দিতে হয়।</li>\n<li>আবেদন Submit করার <strong>৭২ ঘণ্টার মধ্যে</strong> ফি জমা দিতে হবে; ফি জমা না হলে আবেদন সম্পূর্ণ হবে না। শেষ দিনে আবেদন করলেও ফি জমার সময়সীমা বিজ্ঞপ্তি অনুযায়ী মিলিয়ে নিন।</li>\n<li>টেলিটকে SMS ফি পাঠানোর সাধারণ নিয়ম জানতে দেখুন: <a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a>।</li>\n</ul>\n<h2>সতর্কতা</h2>\n<ul>\n<li>শেষ মুহূর্তের ভিড় এড়াতে ৩১ ডিসেম্বরের আগেই আবেদন ও ফি জমা সেরে ফেলুন; নির্ধারিত সময়ের পরে বা অসম্পূর্ণ আবেদন গ্রহণযোগ্য হবে না।</li>\n<li>আবেদন শুধু অফিসিয়াল পোর্টাল acc.teletalk.com.bd থেকেই করুন। চাকরি পাইয়ে দেওয়ার নামে কেউ টাকা চাইলে বা আপনার <strong>PIN/OTP</strong> চাইলে দেবেন না — দুদক বা টেলিটক কখনো PIN/OTP চায় না।</li>\n<li>পরীক্ষা সংক্রান্ত সব তথ্য দুদকের অফিসিয়াল ওয়েবসাইট <strong>www.acc.org.bd</strong>-তে প্রকাশিত হবে; প্রবেশপত্রের খবর সেখানেই খোঁজ রাখুন।</li>\n<li>অন্য সরকারি নিয়োগের আবেদন পদ্ধতি তুলনা করতে দেখুন: <a href=\"/blogs/bpsc-non-cadre-niyog-abedon-niyom-2026/\">বিপিএসসি নন-ক্যাডার নিয়োগ আবেদনের নিয়ম ২০২৬</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. দুদকে কত পদে নিয়োগ হচ্ছে?</summary><p>৩ ডিসেম্বর ২০২৬ তারিখের বিজ্ঞপ্তিতে ১১–১৬তম গ্রেডের ৬টি পদে মোট ১৫৯ জন নিয়োগ দেওয়া হবে। একই পোর্টালে ১০ ডিসেম্বরের আরেকটি আলাদা বিজ্ঞপ্তিও চলমান আছে — স্মারক নম্বর মিলিয়ে নিন।</p></details>\n<details><summary>২. আবেদনের শেষ তারিখ কবে?</summary><p>৩১ ডিসেম্বর ২০২৬ বিকেল ৫টা পর্যন্ত acc.teletalk.com.bd-তে অনলাইনে আবেদন করা যাবে। আবেদন শুরু হয়েছে ৯ ডিসেম্বর ২০২৬ সকাল ১০টায়।</p></details>\n<details><summary>৩. একাধিক পদে আবেদন করা যাবে কি?</summary><p>না। একজন প্রার্থী একটি পদেই আবেদন করতে পারবেন, তাই যোগ্যতা মিলিয়ে পছন্দের পদটি বেছে নিন।</p></details>\n<details><summary>৪. আবেদন ফি কত ও কীভাবে দেব?</summary><p>১–২ নং পদের জন্য ১৬৮ টাকা এবং ৩–৬ নং পদের জন্য ১১২ টাকা, টেলিটক প্রি-পেইড নম্বর থেকে SMS-এ জমা দিতে হয়। Submit করার ৭২ ঘণ্টার মধ্যে ফি জমা না হলে আবেদন সম্পূর্ণ হবে না।</p></details>\n<details><summary>৫. ছবি ও স্বাক্ষরের মাপ কত?</summary><p>ছবি ৩০০×৩০০ পিক্সেল এবং স্বাক্ষর ৩০০×৮০ পিক্সেল মাপে স্ক্যান করে আবেদনের সঙ্গে আপলোড করতে হবে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a></li><li><a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাব করার নিয়ম</a></li><li><a href=\"/blogs/bpsc-non-cadre-niyog-abedon-niyom-2026/\">বিপিএসসি নন-ক্যাডার নিয়োগ আবেদনের নিয়ম ২০২৬</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: দুর্নীতি দমন কমিশনের অফিসিয়াল টেলিটক আবেদন পোর্টাল acc.teletalk.com.bd (বিজ্ঞপ্তি স্মারক ০৪.০১.০০০০.১০৪.৯৯.০০৯.২৬.৫০১১৭, ৩ ডিসেম্বর ২০২৬; আবেদন ৯–৩১ ডিসেম্বর ২০২৬) ও www.acc.org.bd; ২৪ ডিসেম্বর ২০২৬ যাচাই করা। পদভিত্তিক যোগ্যতা, বয়স ও ফি-র চূড়ান্ত শর্ত অফিসিয়াল বিজ্ঞপ্তিতেই মিলিয়ে নিন। Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করা যায়; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</em></p>\n", "cover_image": "blogs/uploads/166-dudok-niyog-cover.webp", "cover_alt": "দুদক নিয়োগ আবেদন গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "দুদক নিয়োগ ২০২৬: ১৫৯ পদে আবেদন, শেষ ৩১ ডিসেম্বর | Repdoc", "meta_desc": "দুদক নিয়োগ বিজ্ঞপ্তি ২০২৬: ৬ পদে ১৫৯ জন, আবেদন acc.teletalk.com.bd-তে ৩১ ডিসেম্বর বিকেল ৫টা পর্যন্ত। ফি ১৬৮/১১২ টাকা, ছবি-স্বাক্ষরের মাপ ও ধাপ।", "official_topic": "dudok-niyog", "related_tool_label": "", "related_tool_url": "", "tags": "দুদক নিয়োগ, ACC job circular, দুর্নীতি দমন কমিশন চাকরি, টেলিটক আবেদন", "related": ["teletalk-chakrir-abedon-fee-porishodh-niyom", "sarkari-chakri-boyosh-hishab-niyom", "bpsc-non-cadre-niyog-abedon-niyom-2026"]}]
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
