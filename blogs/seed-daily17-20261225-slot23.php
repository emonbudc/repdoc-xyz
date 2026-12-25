<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 23:00 sust bhorti 2026-12-25. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1225-slot23') { http_response_code(404); exit('Not found'); }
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
[{"slug": "sust-bhorti-abedon-niyom-2026-27", "title": "শাবিপ্রবি ভর্তি আবেদন ২০২৬-২৭: নিয়ম, ফি ও শেষ তারিখ", "excerpt": "শাবিপ্রবি ভর্তি ২০২৬-২৭: আবেদনের শেষ তারিখ ২ জানুয়ারি ২০২৭, A/B ইউনিটের ফি ও পরীক্ষার তারিখ, GPA শর্ত এবং অনলাইন আবেদনের ধাপ।", "content_html": "<p>শাহজালাল বিজ্ঞান ও প্রযুক্তি বিশ্ববিদ্যালয়ে (শাবিপ্রবি, সিলেট) ২০২৬-২৭ শিক্ষাবর্ষে স্নাতক পর্যায়ে ভর্তির অনলাইন আবেদন চলছে। আবেদন করা যাবে <strong>২০ ডিসেম্বর ২০২৬ থেকে ২ জানুয়ারি ২০২৭ রাত ১১টা ৫৯ মিনিট পর্যন্ত</strong>, শুধু অফিসিয়াল ভর্তি পোর্টাল <strong>admission.sust.edu.bd</strong>-এ। ভর্তি পরীক্ষা <strong>A ইউনিটের ১৭ জানুয়ারি ২০২৭</strong> এবং <strong>B ইউনিটের ১৮ জানুয়ারি ২০২৭</strong>, দুদিনই বিকেল ২টা ৩০ থেকে ৪টা পর্যন্ত। আবেদন ফি সাধারণ ক্ষেত্রে <strong>১,২৫০ টাকা</strong>, স্থাপত্য (ARC)সহ A ইউনিট গ্রুপ-২-এ <strong>১,৪০০ টাকা</strong>। এই গাইডে যোগ্যতা, ইউনিট, ফি ও আবেদনের ধাপ অফিসিয়াল পোর্টালের তথ্য অনুযায়ী সাজানো হয়েছে; আবেদনের আগে পোর্টালে নিজের শর্ত মিলিয়ে নেওয়া বাধ্যতামূলক।</p>\n<h2>এক নজরে ভর্তি তথ্য</h2>\n<ul>\n<li><strong>আবেদনের সময়:</strong> ২০ ডিসেম্বর ২০২৬ – ২ জানুয়ারি ২০২৭ রাত ১১টা ৫৯ মিনিট, শুধু অনলাইনে admission.sust.edu.bd পোর্টালে।</li>\n<li><strong>পরীক্ষা:</strong> A ইউনিট ১৭ জানুয়ারি ২০২৭ (রবিবার) বিকেল ২:৩০–৪:০০; B ইউনিট ১৮ জানুয়ারি ২০২৭ (সোমবার) বিকেল ২:৩০–৪:০০। পরীক্ষার দিন বিকেল ২টার মধ্যে নির্ধারিত আসনে বসতে হবে।</li>\n<li><strong>ফি:</strong> A ইউনিট গ্রুপ-১ ও B ইউনিটে ১,২৫০ টাকা; স্থাপত্য বিভাগসহ A ইউনিট গ্রুপ-২-এ ১,৪০০ টাকা।</li>\n<li><strong>অতিরিক্ত ফি:</strong> GCE A-Level/IAL আবেদনকারীদের ইউনিটপ্রতি অতিরিক্ত ৫০০ টাকা এবং ঢাকায় পরীক্ষাকেন্দ্র বেছে নিলে ইউনিটপ্রতি অতিরিক্ত ৩০০ টাকা দিতে হবে।</li>\n<li><strong>প্রবেশপত্র:</strong> পরীক্ষার ৭২ ঘণ্টা আগে থেকে আসনবিন্যাস ও প্রবেশপত্র ডাউনলোড করা যাবে; সাদা A4 অফসেট কাগজে রঙিন প্রিন্ট নিয়ে যেতে হবে।</li>\n</ul>\n<h2>আবেদনের যোগ্যতা</h2>\n<ul>\n<li><strong>এইচএসসি/সমমান:</strong> ২০২৫ বা ২০২৬ সালে পাস এবং ন্যূনতম GPA ৩.০০।</li>\n<li><strong>এসএসসি/সমমান:</strong> ২০২৩ বা ২০২৪ সালে পাস এবং ন্যূনতম GPA ৩.০০। ডিপ্লোমা-ইন-ইঞ্জিনিয়ারিং প্রার্থীদের ক্ষেত্রে এসএসসি/সমমান ২০২১ বা ২০২২ সালে পাস হতে হবে।</li>\n<li><strong>GCE:</strong> A-Level/IAL ২০২৫ বা ২০২৬ সালে অন্তত ৩টি পাস, যার মধ্যে অন্তত একটি B; O-Level/IGCSE ২০২৩ বা ২০২৪ সালে অন্তত ৫টি পাস, যার মধ্যে অন্তত দুটি B।</li>\n<li>বিভাগভিত্তিক বিষয়ের শর্তসহ বিস্তারিত যোগ্যতা অফিসিয়াল ভর্তি নির্দেশিকায় (প্রসপেক্টাসে) দেওয়া আছে — আবেদনের আগে সেখান থেকে নিজের বিভাগের শর্ত যাচাই করুন। অন্য বিশ্ববিদ্যালয়ের ভর্তির সঙ্গে তুলনা করতে দেখুন: <a href=\"/blogs/gst-guccho-bhorti-abedon-niyom-2026/\">গুচ্ছ ভর্তি আবেদনের নিয়ম</a> ও <a href=\"/blogs/chattogram-bishwabidyaloy-bhorti-abedon-niyom/\">চট্টগ্রাম বিশ্ববিদ্যালয় ভর্তি আবেদনের নিয়ম</a>।</li>\n</ul>\n<h2>কোন ইউনিটে কোন বিভাগ</h2>\n<ul>\n<li><strong>A ইউনিট গ্রুপ-১ (ফি ১,২৫০ টাকা):</strong> বিজ্ঞান ও প্রযুক্তি অনুষদগুলোর বিভাগসমূহ — পোর্টালে বিভাগের কোড হিসেবে ADE, BMB, CEE, CEP, CHE, CSE, CYE, EEE, FES, FET, GEB, GEE, IPE, MAT, MEE, OCG, PHY, PME, STA ও SWE দেওয়া আছে।</li>\n<li><strong>A ইউনিট গ্রুপ-২ (ফি ১,৪০০ টাকা):</strong> গ্রুপ-১-এর সব বিভাগের সঙ্গে স্থাপত্য (ARC)। স্থাপত্য প্রার্থীদের মূল MCQ পরীক্ষার পর একই কক্ষে অতিরিক্ত ১ ঘণ্টার অঙ্কন পরীক্ষা দিতে হবে।</li>\n<li><strong>B ইউনিট (ফি ১,২৫০ টাকা):</strong> AIS, ANP, BNG, BUS, ECO, ENG, PAD, PSS, SCW ও SOC কোডের বিভাগসমূহ।</li>\n<li>কোডের পূর্ণ নাম ও বিভাগভিত্তিক আসন অফিসিয়াল পোর্টাল/প্রসপেক্টাসে যাচাই করে তবেই ইউনিট বেছে নিন; ভুল ইউনিটে আবেদন করলে পরে বদলানো যাবে কি না, তা পোর্টালের নির্দেশনাতেই চূড়ান্ত।</li>\n</ul>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li>ব্রাউজারে অফিসিয়াল পোর্টাল <strong>admission.sust.edu.bd</strong>-এ যান এবং আবেদনের নির্দেশনা পুরোটা পড়ে নিন।</li>\n<li>নিজের শিক্ষাগত তথ্য দিয়ে আবেদন ফরম পূরণ করুন এবং পছন্দের <strong>ইউনিট (A গ্রুপ-১/গ্রুপ-২ অথবা B)</strong> ও পরীক্ষাকেন্দ্র বেছে নিন। ঢাকা কেন্দ্র বেছে নিলে ইউনিটপ্রতি অতিরিক্ত ৩০০ টাকা যোগ হবে।</li>\n<li>পোর্টালের নির্দেশনা অনুযায়ী ছবি ও প্রয়োজনীয় তথ্য দিন। ছবির ফাইল সাইজ কমানোর দরকার হলে দেখুন: <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a>।</li>\n<li>পোর্টালে দেখানো পদ্ধতিতে <strong>আবেদন ফি পরিশোধ</strong> করুন এবং পেমেন্ট সম্পন্ন হওয়ার প্রমাণ/আবেদনের কপি সংরক্ষণ করুন। ফি জমা না হলে আবেদন সম্পূর্ণ ধরা হবে না।</li>\n<li>পরীক্ষার ৭২ ঘণ্টা আগে পোর্টাল থেকে <strong>আসনবিন্যাস ও প্রবেশপত্র</strong> ডাউনলোড করে সাদা A4 অফসেট কাগজে রঙিন প্রিন্ট নিন; পরীক্ষার দিন বিকেল ২টার মধ্যে আসনে বসুন।</li>\n</ol>\n<h2>বিশেষ ক্যাটাগরির আবেদনকারীদের জন্য</h2>\n<ul>\n<li><strong>GCE, ডিপ্লোমা-ইন-ইঞ্জিনিয়ারিং ও বিদেশে পড়া বাংলাদেশি শিক্ষার্থী:</strong> সমমান যাচাইয়ের জন্য গ্রেডশিট/সনদসহ প্রয়োজনীয় কাগজপত্র পোর্টালে দেওয়া ইমেইলে <strong>২৫ ডিসেম্বর ২০২৬-এর মধ্যে</strong> পাঠানোর নির্দেশনা অফিসিয়াল পোর্টালে দেওয়া আছে — এই তারিখ পেরিয়ে গেলে সরাসরি বিশ্ববিদ্যালয়ের ভর্তি দপ্তরে যোগাযোগ করুন।</li>\n<li><strong>বিদেশি নাগরিক ও আন্তর্জাতিক অলিম্পিয়াড পদকপ্রাপ্ত:</strong> প্রয়োজনীয় কাগজপত্র ইমেইলে পাঠানোর শেষ তারিখ <strong>৩১ জানুয়ারি ২০২৭</strong>।</li>\n<li>ইমেইল ঠিকানা ও কাগজপত্রের তালিকা অফিসিয়াল পোর্টাল থেকেই নিন; অন্য কোনো ঠিকানায় কাগজপত্র পাঠাবেন না।</li>\n</ul>\n<h2>সতর্কতা</h2>\n<ul>\n<li>ভর্তি পাইয়ে দেওয়ার নামে কেউ টাকা চাইলে দেবেন না — আবেদন ও পরীক্ষা সম্পূর্ণ অফিসিয়াল পোর্টালের মাধ্যমে হয়।</li>\n<li>শেষ দিন ২ জানুয়ারির ভিড়ে সার্ভার ধীর হতে পারে — আগেই আবেদন ও ফি জমা শেষ করুন।</li>\n<li>আবেদনের তথ্য, ইউজার আইডি ও পাসওয়ার্ড যত্নে রাখুন; কারো সঙ্গে PIN/OTP ভাগ করবেন না।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. শাবিপ্রবি ভর্তি আবেদনের শেষ তারিখ কবে?</summary><p>২ জানুয়ারি ২০২৭ রাত ১১টা ৫৯ মিনিট পর্যন্ত admission.sust.edu.bd পোর্টালে অনলাইনে আবেদন করা যাবে।</p></details>\n<details><summary>২. আবেদন ফি কত টাকা?</summary><p>A ইউনিট গ্রুপ-১ ও B ইউনিটে ১,২৫০ টাকা; স্থাপত্য বিভাগসহ A ইউনিট গ্রুপ-২-এ ১,৪০০ টাকা। ঢাকা কেন্দ্রে ইউনিটপ্রতি অতিরিক্ত ৩০০ টাকা এবং GCE A-Level/IAL প্রার্থীদের ইউনিটপ্রতি অতিরিক্ত ৫০০ টাকা লাগবে।</p></details>\n<details><summary>৩. ভর্তি পরীক্ষা কবে হবে?</summary><p>A ইউনিটের পরীক্ষা ১৭ জানুয়ারি ২০২৭ এবং B ইউনিটের পরীক্ষা ১৮ জানুয়ারি ২০২৭, দুদিনই বিকেল ২টা ৩০ থেকে ৪টা পর্যন্ত।</p></details>\n<details><summary>৪. ন্যূনতম GPA কত লাগবে?</summary><p>এসএসসি/সমমানে (২০২৩/২০২৪) ও এইচএসসি/সমমানে (২০২৫/২০২৬) আলাদাভাবে ন্যূনতম GPA ৩.০০ করে থাকতে হবে; বিভাগভিত্তিক বিষয়ের শর্ত প্রসপেক্টাসে যাচাই করুন।</p></details>\n<details><summary>৫. প্রবেশপত্র কবে ও কীভাবে পাব?</summary><p>পরীক্ষার ৭২ ঘণ্টা আগে থেকে পোর্টালে আসনবিন্যাস ও প্রবেশপত্র পাওয়া যাবে; সাদা A4 অফসেট কাগজে রঙিন প্রিন্ট নিয়ে পরীক্ষার দিন বিকেল ২টার মধ্যে আসনে বসতে হবে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/gst-guccho-bhorti-abedon-niyom-2026/\">গুচ্ছ ভর্তি আবেদনের নিয়ম</a></li><li><a href=\"/blogs/chattogram-bishwabidyaloy-bhorti-abedon-niyom/\">চট্টগ্রাম বিশ্ববিদ্যালয় ভর্তি আবেদনের নিয়ম</a></li><li><a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: অফিসিয়াল ভর্তি পোর্টাল admission.sust.edu.bd (২৫ ডিসেম্বর ২০২৬ লাইভ যাচাই করা)। বিভাগভিত্তিক শর্ত, আসন ও পরীক্ষার নির্দেশনা অফিসিয়াল পোর্টাল/প্রসপেক্টাসেই চূড়ান্ত — আবেদনের আগে সেখানে মিলিয়ে নিন; তারিখ বদলালে পোর্টালের নোটিশই প্রযোজ্য হবে।</em></p>\n", "cover_image": "blogs/uploads/184-sust-bhorti-cover.webp", "cover_alt": "শাবিপ্রবি ভর্তি আবেদন গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "শাবিপ্রবি ভর্তি আবেদন ২০২৬-২৭: নিয়ম ও শেষ তারিখ | Repdoc", "meta_desc": "শাবিপ্রবি ভর্তি আবেদনের শেষ তারিখ ২ জানুয়ারি ২০২৭। A ইউনিট পরীক্ষা ১৭ জানুয়ারি, B ইউনিট ১৮ জানুয়ারি; ফি ১,২৫০–১,৪০০ টাকা, GPA শর্ত জানুন।", "official_topic": "sust-bhorti", "related_tool_label": "", "related_tool_url": "", "tags": "শাবিপ্রবি ভর্তি, SUST admission, বিশ্ববিদ্যালয় ভর্তি", "related": ["gst-guccho-bhorti-abedon-niyom-2026", "chattogram-bishwabidyaloy-bhorti-abedon-niyom", "chobir-size-komano-kb-niyom"]}]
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
