<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 22:00 bangladesh bank AD 2026-12-23. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1223-slot22') { http_response_code(404); exit('Not found'); }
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
[{"slug": "bangladesh-bank-sohokari-porichalok-abedon-niyom", "title": "বাংলাদেশ ব্যাংক সহকারী পরিচালক আবেদনের নিয়ম ২০২৬", "excerpt": "বাংলাদেশ ব্যাংকে সহকারী পরিচালক ১৫০ পদে আবেদন চলছে ২৭ ডিসেম্বর ২০২৬ পর্যন্ত। যোগ্যতা, বয়স, ২০০ টাকা ফি, Bangla QR পেমেন্ট ও Payment Verification-এর নিয়ম অফিসিয়াল বিজ্ঞপ্তি থেকে।", "content_html": "<p>বাংলাদেশ ব্যাংকে <strong>সহকারী পরিচালক</strong> পদে নিয়োগের আবেদন চলছে। মানবসম্পদ বিভাগ-১-এর ২৬ নভেম্বর ২০২৬ তারিখের বিজ্ঞপ্তি নং ৯০/২০২৬ অনুযায়ী এই পদে ১৫০টি শূন্য পদে (পদসংখ্যা কম/বেশি হতে পারে) স্থায়ী বাংলাদেশি নাগরিকদের কাছ থেকে অনলাইনে আবেদন চাওয়া হয়েছে। আবেদনের শেষ তারিখ <strong>২৭ ডিসেম্বর ২০২৬</strong> — হাতে সময় কম, তাই যোগ্যতা মিললে দেরি না করে অফিসিয়াল e-Recruitment পোর্টালে আবেদন শেষ করুন। এই গাইডের সব তথ্য অফিসিয়াল বিজ্ঞপ্তি থেকে যাচাই করা।</p>\n<h2>এক নজরে</h2>\n<ul>\n<li><strong>পদ:</strong> সহকারী পরিচালক, ১৫০টি পদ (পদসংখ্যা কম/বেশি হতে পারে), নবম গ্রেড।</li>\n<li><strong>বেতন স্কেল:</strong> জাতীয় বেতন স্কেল ২০২৬ অনুযায়ী ৪৪,০০০ টাকা থেকে ধাপে ধাপে ১,০৫,৯০০ টাকা, সঙ্গে নিয়মানুযায়ী অন্যান্য সুবিধা।</li>\n<li><strong>আবেদনের সময়:</strong> ৩০ নভেম্বর থেকে ২৭ ডিসেম্বর ২০২৬ পর্যন্ত, অনলাইনে erecruitment.bb.org.bd পোর্টালে।</li>\n<li><strong>আবেদন ফি:</strong> অফেরতযোগ্য ২০০ টাকা, Bangla QR-এর মাধ্যমে।</li>\n<li><strong>ফি পরিশোধ ও Payment Verification-এর শেষ সময়:</strong> ৩০ ডিসেম্বর ২০২৬ রাত ১১টা ৫৯ মিনিট।</li>\n<li><strong>বয়স:</strong> ১ নভেম্বর ২০২৬ তারিখে ২১ থেকে ৩২ বছরের মধ্যে হতে হবে; কম বা বেশি হলে গ্রহণযোগ্য নয়।</li>\n</ul>\n<h2>শিক্ষাগত যোগ্যতা</h2>\n<ul>\n<li>স্বীকৃত বোর্ড থেকে এইচএসসি/সমমান পাসের পর স্বীকৃত বিশ্ববিদ্যালয় থেকে ৪ বছর মেয়াদি স্নাতক ডিগ্রি, অথবা যেকোনো বিষয়ে স্নাতকোত্তর ডিগ্রি (স্নাতকোত্তরের ক্ষেত্রে স্নাতক ও স্নাতকোত্তর মিলিয়ে মেয়াদ কমপক্ষে ৪ বছর হতে হবে)।</li>\n<li>এসএসসি ও তদূর্ধ্ব পরীক্ষাগুলোর মধ্যে অন্তত ২টিতে প্রথম বিভাগ/শ্রেণি বা সমমানের GPA থাকতে হবে।</li>\n<li>শিক্ষাজীবনের কোনো পর্যায়ে তৃতীয় বিভাগ/শ্রেণি বা সমমানের GPA থাকা যাবে না।</li>\n<li>স্নাতকোত্তর বা ৪ বছর মেয়াদি স্নাতকের ফল ২৭ ডিসেম্বর ২০২৬ তারিখের মধ্যে প্রকাশিত হতে হবে এবং আবেদনে ফল প্রকাশের তারিখ উল্লেখ করতে হবে।</li>\n<li>GPA-র সমমান হিসাব (যেমন ৪.০০ স্কেলে ৩.০০ বা তার বেশি প্রথম শ্রেণি) বিজ্ঞপ্তিতে দেওয়া আছে; বিদেশি ডিগ্রির ক্ষেত্রে সমমানের সনদ লাগবে — নিজের ক্ষেত্রে বিজ্ঞপ্তি মিলিয়ে নিন।</li>\n</ul>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li>অফিসিয়াল পোর্টাল <strong>erecruitment.bb.org.bd</strong>-তে ঢুকে সহকারী পরিচালক পদের বিজ্ঞপ্তি (৯০/২০২৬) খুলে পুরোটা পড়ুন; আবেদনের নিয়মাবলি পোর্টালেই দেওয়া আছে।</li>\n<li><strong>Apply Online</strong> থেকে Online Application Form পূরণ করুন — নাম, জন্মতারিখ, শিক্ষাগত তথ্য ও ফল প্রকাশের তারিখ সনদ অনুযায়ী হুবহু দিন।</li>\n<li>Applicant CV-র নির্ধারিত জায়গায় <strong>স্বাক্ষর</strong> এবং সম্প্রতি তোলা <strong>সাদা পটভূমির Formal রঙিন ছবি</strong> আপলোড করুন।</li>\n<li>ফরম জমা দিলে পর্দায় <strong>Tracking Number</strong>সহ বার্তা আসবে; নির্দেশনা অনুযায়ী Bangla QR স্ক্যান করে ২০০ টাকা ফি পরিশোধ করুন।</li>\n<li>Tracking Numberসহ Applicant CV প্রিন্ট করে সংরক্ষণ করুন। বার্তা না এলে পোর্টালের Apply → Applicant CV → View Print থেকে প্রিন্ট করা যায়।</li>\n<li>সবশেষে পোর্টালের <strong>Miscellaneous Tools → Payment Verification</strong> থেকে পেমেন্ট যাচাই সম্পন্ন করুন — শেষ সময় ৩০ ডিসেম্বর ২০২৬ রাত ১১টা ৫৯ মিনিট।</li>\n</ol>\n<p>ভবিষ্যতের সব যোগাযোগে Job ID ও Tracking Number উল্লেখ করতে হবে, তাই দুটোই যত্নে রেখে দিন।</p>\n<h2>ফি ও পেমেন্ট যাচাই — সবচেয়ে জরুরি ধাপ</h2>\n<p>শুধু ফরম জমা দিলেই আবেদন সম্পূর্ণ হয় না। বিজ্ঞপ্তি অনুযায়ী ফি পরিশোধ ও Payment Verification — দুটোই ৩০ ডিসেম্বর ২০২৬ রাত ১১টা ৫৯ মিনিটের মধ্যে শেষ করতে হবে। ফি অফেরতযোগ্য ২০০ টাকা এবং তা Bangla QR-এর মাধ্যমেই দিতে হবে। শেষ দিনের ভিড়ে পোর্টাল ধীর হয়ে যেতে পারে, তাই আবেদন ও যাচাই দুটোই আগেভাগে শেষ করুন। কেউ ফোন বা মেসেজে PIN/OTP চাইলে দেবেন না — বাংলাদেশ ব্যাংক কখনো PIN/OTP চায় না, আর পোর্টাল ছাড়া অন্য কোনো নম্বরে ফি পাঠাবেন না।</p>\n<h2>পরীক্ষা সম্পর্কে</h2>\n<p>পরীক্ষার তারিখ, কেন্দ্র ও প্রবেশপত্রসংক্রান্ত তথ্য এই বিজ্ঞপ্তিতে দেওয়া হয়নি — সেগুলো পরে e-Recruitment পোর্টালেই প্রকাশিত হবে। আবেদন শেষে নিয়মিত পোর্টালের নোটিশ দেখুন এবং Tracking Number দিয়ে নিজের আবেদনের অবস্থা মিলিয়ে নিন। অন্য কারও পাঠানো স্ক্রিনশটের ওপর নির্ভর না করে অফিসিয়াল পোর্টালের তথ্যই চূড়ান্ত ধরুন।</p>\n<h2>আবেদনের আগে যা মিলিয়ে নেবেন</h2>\n<ul>\n<li>১ নভেম্বর ২০২৬ তারিখে বয়স ২১–৩২-এর মধ্যে আছে কি না হিসাব করুন — বয়স হিসাবের নিয়ম দেখুন <a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাবের নিয়ম</a> গাইডে।</li>\n<li>অন্তত ২টি পরীক্ষায় প্রথম বিভাগ/সমমান এবং কোনো পর্যায়ে তৃতীয় বিভাগ নেই — এই শর্ত দুটি মিলিয়ে নিন।</li>\n<li>ছবি সাদা পটভূমির Formal রঙিন হতে হবে; ছবির সাইজ নিয়ে সমস্যা হলে দেখুন <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a>।</li>\n<li>ব্যাংক হিসাব খোলার নিয়ম জানতে দেখুন <a href=\"/blogs/bank-account-online-kholar-niyom/\">অনলাইনে ব্যাংক হিসাব খোলার নিয়ম</a>; আরেকটি চলমান নিয়োগের গাইড <a href=\"/blogs/bpsc-non-cadre-niyog-abedon-niyom-2026/\">BPSC নন-ক্যাডার নিয়োগ আবেদনের নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. বাংলাদেশ ব্যাংক সহকারী পরিচালক পদের আবেদনের শেষ তারিখ কবে?</summary><p>বিজ্ঞপ্তি নং ৯০/২০২৬ অনুযায়ী অনলাইন আবেদন করা যাবে ৩০ নভেম্বর থেকে ২৭ ডিসেম্বর ২০২৬ পর্যন্ত, erecruitment.bb.org.bd পোর্টালে। ফি পরিশোধ ও Payment Verification-এর শেষ সময় ৩০ ডিসেম্বর ২০২৬ রাত ১১টা ৫৯ মিনিট।</p></details>\n<details><summary>২. কয়টি পদে নিয়োগ হবে ও বেতন কত?</summary><p>সহকারী পরিচালক পদে ১৫০টি পদ (পদসংখ্যা কম/বেশি হতে পারে), নবম গ্রেড। জাতীয় বেতন স্কেল ২০২৬ অনুযায়ী বেতন ৪৪,০০০ টাকা থেকে ধাপে ধাপে ১,০৫,৯০০ টাকা, সঙ্গে নিয়মানুযায়ী অন্যান্য সুবিধা।</p></details>\n<details><summary>৩. আবেদন ফি কত ও কীভাবে দিতে হবে?</summary><p>অফেরতযোগ্য ফি ২০০ টাকা, Bangla QR-এর মাধ্যমে পরিশোধ করতে হবে। এরপর পোর্টালের Miscellaneous Tools → Payment Verification থেকে যাচাই সম্পন্ন করতে হবে ৩০ ডিসেম্বর ২০২৬ রাত ১১টা ৫৯ মিনিটের মধ্যে।</p></details>\n<details><summary>৪. বয়স ও শিক্ষাগত যোগ্যতা কী লাগবে?</summary><p>১ নভেম্বর ২০২৬ তারিখে বয়স ২১–৩২ বছরের মধ্যে হতে হবে। এইচএসসির পর ৪ বছর মেয়াদি স্নাতক বা স্নাতকোত্তর ডিগ্রি লাগবে, এসএসসি ও তদূর্ধ্ব অন্তত ২টি পরীক্ষায় প্রথম বিভাগ/সমমান থাকতে হবে এবং কোনো পর্যায়ে তৃতীয় বিভাগ থাকা যাবে না। ডিগ্রির ফল ২৭ ডিসেম্বর ২০২৬-এর মধ্যে প্রকাশিত হতে হবে।</p></details>\n<details><summary>৫. ছবি ও স্বাক্ষরের শর্ত কী?</summary><p>Applicant CV-র নির্ধারিত জায়গায় স্বাক্ষর এবং সম্প্রতি তোলা সাদা পটভূমির Formal রঙিন ছবি আপলোড করতে হবে। ছবির মাপ বা ফাইল সাইজের শর্ত বিজ্ঞপ্তিতে বলা হয়নি — আপলোডের সময় পোর্টালে দেখানো নির্দেশনা মেনে চলুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/bank-account-online-kholar-niyom/\">অনলাইনে ব্যাংক হিসাব খোলার নিয়ম</a></li><li><a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাবের নিয়ম</a></li><li><a href=\"/blogs/bpsc-non-cadre-niyog-abedon-niyom-2026/\">BPSC নন-ক্যাডার নিয়োগ আবেদনের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: বাংলাদেশ ব্যাংক মানবসম্পদ বিভাগ-১-এর বিজ্ঞপ্তি নং ৯০/২০২৬ (২৬ নভেম্বর ২০২৬), অফিসিয়াল e-Recruitment পোর্টাল erecruitment.bb.org.bd থেকে; ২৩ ডিসেম্বর ২০২৬ তারিখে যাচাই করা। শর্ত বা তারিখ কর্তৃপক্ষ বদলাতে পারে — আবেদনের আগে অফিসিয়াল পোর্টালে বিজ্ঞপ্তি মিলিয়ে নিন।</em></p>\n", "cover_image": "blogs/uploads/149-bangladesh-bank-niyog-cover.webp", "cover_alt": "বাংলাদেশ ব্যাংক নিয়োগ গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "বাংলাদেশ ব্যাংক সহকারী পরিচালক আবেদন ২০২৬: শেষ তারিখ ও নিয়ম | Repdoc", "meta_desc": "বাংলাদেশ ব্যাংক সহকারী পরিচালক ১৫০ পদে আবেদনের শেষ তারিখ ২৭ ডিসেম্বর ২০২৬। যোগ্যতা, বয়সসীমা, ২০০ টাকা ফি ও পেমেন্ট যাচাইয়ের নিয়ম জানুন।", "official_topic": "bb-niyog", "related_tool_label": "", "related_tool_url": "", "tags": "বাংলাদেশ ব্যাংক নিয়োগ, সহকারী পরিচালক, ব্যাংক চাকরি, erecruitment", "related": ["bank-account-online-kholar-niyom", "sarkari-chakri-boyosh-hishab-niyom", "bpsc-non-cadre-niyog-abedon-niyom-2026"]}]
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
