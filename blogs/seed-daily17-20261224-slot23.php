<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 23:00 buet bhorti 2026-12-24. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1224-slot23') { http_response_code(404); exit('Not found'); }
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
[{"slug": "buet-bhorti-abedon-niyom-2026-27", "title": "বুয়েট ভর্তি আবেদন ২০২৬-২৭: নিয়ম, যোগ্যতা ও শেষ তারিখ", "excerpt": "বুয়েটে ২০২৬-২৭ সেশনে ১,৩০৯ আসনে ভর্তি আবেদন ৭ জানুয়ারি ২০২৭ পর্যন্ত, ফি জমা ৮ জানুয়ারি, পরীক্ষা ১ ফেব্রুয়ারি। যোগ্যতা ও ধাপ জানুন।", "content_html": "<p>বাংলাদেশ প্রকৌশল বিশ্ববিদ্যালয়ে (বুয়েট) <strong>২০২৬-২৭ শিক্ষাবর্ষে প্রথম বর্ষ স্নাতক (সম্মান) শ্রেণিতে ভর্তির অনলাইন আবেদন চলছে</strong>। ভর্তি বিজ্ঞপ্তি অনুযায়ী আবেদন শুরু হয়েছে <strong>১ ডিসেম্বর ২০২৬</strong>, অনলাইনে আবেদনের <strong>শেষ দিন ৭ জানুয়ারি ২০২৭</strong> এবং অনলাইনে <strong>ফি জমা দেওয়ার শেষ দিন ৮ জানুয়ারি ২০২৭</strong>। ভর্তি পরীক্ষা হবে <strong>১ ফেব্রুয়ারি ২০২৭</strong>, মোট আসন <strong>১,৩০৯টি</strong>। তবে আবেদন করলেই সবাই পরীক্ষায় বসতে পারবেন না — বাছাই করা প্রথম <strong>১০,০০০ আবেদনকারী</strong> পরীক্ষায় অংশগ্রহণের সুযোগ পাবেন। এই গাইডে যোগ্যতা, বাছাইয়ের নিয়ম ও আবেদনের ধাপ সাজানো হয়েছে — চূড়ান্ত শর্ত বুয়েটের ওয়েবসাইটে প্রকাশিত ভর্তি নির্দেশিকাতেই মিলিয়ে নিন।</p>\n<h2>এক নজরে বুয়েট ভর্তি ২০২৬-২৭</h2>\n<ul>\n<li><strong>আবেদন শুরু:</strong> ১ ডিসেম্বর ২০২৬ (অনলাইনে, buet.ac.bd)।</li>\n<li><strong>আবেদনের শেষ দিন:</strong> ৭ জানুয়ারি ২০২৭।</li>\n<li><strong>ফি জমার শেষ দিন:</strong> ৮ জানুয়ারি ২০২৭ (অনলাইনে)।</li>\n<li><strong>ভর্তি পরীক্ষা:</strong> ১ ফেব্রুয়ারি ২০২৭।</li>\n<li><strong>মোট আসন:</strong> ১,৩০৯টি — প্রকৌশল বিভাগ, নগর ও অঞ্চল পরিকল্পনা এবং স্থাপত্য বিভাগে ১,৩০৫টি, এর বাইরে ক্ষুদ্র জাতিগোষ্ঠীর প্রার্থীদের জন্য সংরক্ষিত (অতিরিক্ত) ৪টি।</li>\n<li><strong>পরীক্ষায় বসার সুযোগ:</strong> আবেদনকারীদের মধ্য থেকে বাছাই করা প্রথম ১০,০০০ জন।</li>\n</ul>\n<h2>ভর্তি পরীক্ষায় অংশগ্রহণের যোগ্যতা</h2>\n<ul>\n<li><strong>এসএসসি/সমমান:</strong> বিজ্ঞান বিভাগে (গণিত, পদার্থবিজ্ঞান ও রসায়নসহ) ৫.০০-এর স্কেলে ন্যূনতম <strong>জিপিএ ৪.০০</strong> পেয়ে পাস করতে হবে।</li>\n<li><strong>এইচএসসি/সমমান:</strong> ৫.০০-এর স্কেলে <strong>জিপিএ ৫.০০</strong> এবং উচ্চতর গণিত, পদার্থবিজ্ঞান ও রসায়ন — এই তিন বিষয়ের <strong>প্রতিটিতে জিপি ৫.০০</strong> পেয়ে পাস করতে হবে।</li>\n<li><strong>GCE O/A Level:</strong> O Level-এ গণিত, পদার্থবিজ্ঞান, রসায়ন ও ইংরেজিসহ কমপক্ষে পাঁচটি বিষয়ের প্রতিটিতে ন্যূনতম <strong>B গ্রেড</strong> এবং A Level-এ গণিত, পদার্থবিজ্ঞান ও রসায়নের যেকোনো দুটিতে ন্যূনতম <strong>A গ্রেড</strong> ও একটিতে ন্যূনতম <strong>B গ্রেড</strong> থাকতে হবে।</li>\n<li>২০২৩ সালে এসএসসি ও ২০২৫ সালে এইচএসসি উত্তীর্ণদের মধ্যে যাদের সংশোধিত ফলাফল ২ ডিসেম্বর ২০২৫-এর পর শিক্ষা বোর্ড থেকে এসেছে, তারাও যোগ্যতা পূরণ সাপেক্ষে আবেদন করতে পারবেন।</li>\n</ul>\n<h2>১০,০০০ জন বাছাইয়ের নিয়ম</h2>\n<p>যোগ্য আবেদনকারীদের মধ্য থেকে প্রথম ১০,০০০ জনকে ভর্তি পরীক্ষায় বসার সুযোগ দেওয়া হবে। বাছাইয়ে অগ্রাধিকারের ক্রম হিসেবে প্রথমে এইচএসসি/সমমান পরীক্ষায় <strong>উচ্চতর গণিত, পদার্থবিজ্ঞান ও রসায়নের মোট নম্বর</strong> এবং এরপর <strong>উচ্চতর গণিত ও পদার্থবিজ্ঞানের নম্বর</strong> বিবেচনা করা হবে। ১০,০০০তম আবেদনকারীর সঙ্গে ওই তিন বিষয়ের মোট নম্বর সমান হলে সেই নম্বরপ্রাপ্ত সবাই সুযোগ পাবেন। পরীক্ষায় অংশগ্রহণের জন্য যোগ্য বিবেচিত আবেদনকারীদের তালিকা বুয়েটের ওয়েবসাইটে প্রকাশ করা হবে। GCE ধারায় বাছাই করে প্রথম ৩০০ জন পর্যন্ত এবং ক্ষুদ্র জাতিগোষ্ঠীর সব সঠিক আবেদনকারীকে (ন্যূনতম যোগ্যতা পূরণ সাপেক্ষে) পরীক্ষায় অংশগ্রহণের সুযোগ দেওয়া হবে।</p>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li><strong>www.buet.ac.bd</strong> ওয়েবসাইট থেকে স্নাতক শ্রেণিতে ভর্তির নির্দেশিকা (<em>Guidelines for Admission to Undergraduate Program</em>) ডাউনলোড করে পুরোটা পড়ে নিন — আবেদনের শর্ত, ছবি-স্বাক্ষরের মাপ ও ফি জমার পদ্ধতি সেখানেই দেওয়া আছে।</li>\n<li>ওয়েবসাইটে প্রকাশিত নির্দেশনা মোতাবেক অনলাইন আবেদনপত্র যথাযথভাবে পূরণ করে <strong>Submit</strong> করুন।</li>\n<li>Submit শেষে একটি <strong>Application Serial No.</strong> দেওয়া হবে — এটি যত্ন করে সংরক্ষণ করুন।</li>\n<li>ওই সিরিয়াল নম্বরের বিপরীতে বুয়েটের ওয়েবসাইটে বর্ণিত পদ্ধতিতে <strong>৮ জানুয়ারি ২০২৭-এর মধ্যে</strong> আবেদন ফি জমা দিন। ফির পরিমাণ ও জমার মাধ্যম নির্দেশিকায় দেখে নিন; এখানে কোনো নির্দিষ্ট অঙ্ক বলা হয়নি।</li>\n<li>আবেদন ও ফি জমার প্রমাণ সংরক্ষণ করুন এবং যোগ্য প্রার্থীর তালিকা ও প্রবেশপত্রের জন্য বুয়েটের ওয়েবসাইটে খোঁজ রাখুন।</li>\n</ol>\n<p>আবেদনের ছবির মাপ ঠিক করতে কাজে লাগবে: <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ (KB) কমানোর নিয়ম</a>।</p>\n<h2>ভর্তির সর্বনিম্ন যোগ্যতা (পরীক্ষার নম্বর)</h2>\n<ul>\n<li><strong>প্রকৌশল ও নগর ও অঞ্চল পরিকল্পনা বিভাগ:</strong> Module A পরীক্ষায় ন্যূনতম <strong>২০০ নম্বর</strong> পেতে হবে। বায়োমেডিক্যাল কৌশল বিভাগের জন্য এইচএসসিতে জীববিজ্ঞানে ন্যূনতম জিপি ৪.০০ (বা A Level-এ ন্যূনতম B গ্রেড) থাকতে হবে।</li>\n<li><strong>স্থাপত্য বিভাগ:</strong> Module B পরীক্ষায় ন্যূনতম <strong>১৬০ নম্বর</strong> পেতে হবে; মেধামান নির্ধারণে Module A-এর ৩০% ও Module B-এর ৭০% নম্বর যোগ করা হবে।</li>\n</ul>\n<h2>সতর্কতা</h2>\n<ul>\n<li>শেষ দিনের ভিড় ও সার্ভারের চাপ এড়াতে জানুয়ারির শুরুতেই আবেদন ও ফি জমা শেষ করে রাখুন; নির্ধারিত সময়ের পর আবেদন গ্রহণ করা হবে না।</li>\n<li>আবেদন শুধু বুয়েটের অফিসিয়াল ওয়েবসাইট থেকেই করুন। ভর্তি পাইয়ে দেওয়ার নামে কেউ টাকা চাইলে বা আপনার <strong>PIN/OTP</strong> চাইলে দেবেন না।</li>\n<li>তারিখ বা শর্ত বদলাতে পারে — আবেদনের আগে ও পরে বুয়েটের ওয়েবসাইটের নোটিশ মিলিয়ে নিন।</li>\n<li>অন্য বিশ্ববিদ্যালয়ে ভর্তির আবেদন পদ্ধতি তুলনা করতে দেখুন: <a href=\"/blogs/gst-guccho-bhorti-abedon-niyom-2026/\">গুচ্ছ (GST) ভর্তি আবেদনের নিয়ম ২০২৬</a> ও <a href=\"/blogs/hsc-porikkha-form-fillup-niyom/\">এইচএসসি পরীক্ষার ফরম পূরণের নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. বুয়েটে ভর্তি আবেদনের শেষ তারিখ কবে?</summary><p>অনলাইনে আবেদনের শেষ দিন ৭ জানুয়ারি ২০২৭ এবং অনলাইনে ফি জমা দেওয়ার শেষ দিন ৮ জানুয়ারি ২০২৭। আবেদন শুরু হয়েছে ১ ডিসেম্বর ২০২৬।</p></details>\n<details><summary>২. বুয়েটের ভর্তি পরীক্ষা কবে হবে?</summary><p>বিজ্ঞপ্তি অনুযায়ী ভর্তি পরীক্ষা হবে ১ ফেব্রুয়ারি ২০২৭। তারিখ বদলালে বুয়েটের ওয়েবসাইটে নোটিশ প্রকাশ করা হবে।</p></details>\n<details><summary>৩. মোট আসন কতটি?</summary><p>মোট ১,৩০৯টি আসন — সাধারণ আসন ১,৩০৫টি এবং ক্ষুদ্র জাতিগোষ্ঠীর প্রার্থীদের জন্য সংরক্ষিত (অতিরিক্ত) ৪টি।</p></details>\n<details><summary>৪. আবেদন করলেই কি পরীক্ষায় বসা যাবে?</summary><p>না। যোগ্য আবেদনকারীদের মধ্য থেকে বাছাই করা প্রথম ১০,০০০ জন পরীক্ষায় বসার সুযোগ পাবেন। বাছাইয়ে উচ্চতর গণিত, পদার্থবিজ্ঞান ও রসায়নের মোট নম্বরকে অগ্রাধিকার দেওয়া হবে।</p></details>\n<details><summary>৫. আবেদনের যোগ্যতা কী?</summary><p>এসএসসিতে বিজ্ঞান বিভাগে ন্যূনতম জিপিএ ৪.০০ এবং এইচএসসিতে জিপিএ ৫.০০-সহ উচ্চতর গণিত, পদার্থবিজ্ঞান ও রসায়নের প্রতিটিতে জিপি ৫.০০ থাকতে হবে। GCE ধারার জন্য আলাদা গ্রেডের শর্ত আছে — নির্দেশিকায় মিলিয়ে নিন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/gst-guccho-bhorti-abedon-niyom-2026/\">গুচ্ছ (GST) ভর্তি আবেদনের নিয়ম ২০২৬</a></li><li><a href=\"/blogs/hsc-porikkha-form-fillup-niyom/\">এইচএসসি পরীক্ষার ফরম পূরণের নিয়ম</a></li><li><a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ (KB) কমানোর নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: বুয়েটের ২০২৬-২৭ শিক্ষাবর্ষের ভর্তি বিজ্ঞপ্তি ও স্নাতক ভর্তি নির্দেশিকা (www.buet.ac.bd-তে প্রকাশিত); বিজ্ঞপ্তির তথ্য ২৪ ডিসেম্বর ২০২৬ যাচাই করা। তারিখ, ফি ও শর্তের চূড়ান্ত তথ্য বুয়েটের ওয়েবসাইটেই মিলিয়ে নিন। Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করা যায়; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</em></p>\n", "cover_image": "blogs/uploads/167-buet-bhorti-cover.webp", "cover_alt": "বুয়েট ভর্তি আবেদন গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "বুয়েট ভর্তি আবেদন ২০২৬-২৭: শেষ ৭ জানুয়ারি | Repdoc", "meta_desc": "বুয়েট ভর্তি ২০২৬-২৭: ১,৩০৯ আসন, আবেদন ৭ জানুয়ারি ২০২৭ পর্যন্ত, ফি জমা ৮ জানুয়ারি, পরীক্ষা ১ ফেব্রুয়ারি। যোগ্যতা, ১০,০০০ বাছাই ও আবেদনের ধাপ।", "official_topic": "buet-bhorti", "related_tool_label": "", "related_tool_url": "", "tags": "বুয়েট ভর্তি, BUET admission, বিশ্ববিদ্যালয় ভর্তি, ভর্তি পরীক্ষা", "related": ["gst-guccho-bhorti-abedon-niyom-2026", "hsc-porikkha-form-fillup-niyom", "chobir-size-komano-kb-niyom"]}]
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
