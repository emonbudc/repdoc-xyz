<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 14:00 shostho dadosh upobritti 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot14') { http_response_code(404); exit('Not found'); }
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
[{"slug": "shostho-dadosh-upobritti-abedon-niyom", "title": "ষষ্ঠ থেকে দ্বাদশ শ্রেণির উপবৃত্তি আবেদন: শেষ সময় ও নিয়ম", "excerpt": "ষষ্ঠ থেকে দ্বাদশ শ্রেণির উপবৃত্তির তথ্য এন্ট্রির শেষ সময় ২০ ডিসেম্বর ২০২৬। কারা আবেদন করতে পারবেন, প্রতিষ্ঠানের মাধ্যমে আবেদনের ধাপ ও প্রয়োজনীয় তথ্য জানুন।", "content_html": "<p>ষষ্ঠ থেকে দ্বাদশ শ্রেণির শিক্ষার্থীদের উপবৃত্তির তথ্য এন্ট্রি নিয়ে শেষ মুহূর্তের তাড়া চলছে। শিক্ষা মন্ত্রণালয়ের মাধ্যমিক ও উচ্চশিক্ষা বিভাগের ১২ ডিসেম্বর ২০২৬-এর নির্দেশনা ও প্রধানমন্ত্রীর শিক্ষা সহায়তা ট্রাস্টের বিজ্ঞপ্তির খবর অনুযায়ী, <strong>শিক্ষাপ্রতিষ্ঠান পর্যায় থেকে HSP-MIS সফটওয়্যারে তথ্য এন্ট্রি করে উপজেলায় পাঠানোর শেষ সময় ২০ ডিসেম্বর ২০২৬</strong> (আগে ছিল ১২ ডিসেম্বর)। অর্থাৎ হাতে সময় খুবই কম — নিজের প্রতিষ্ঠানে আপনার তথ্য এন্ট্রি হয়েছে কি না, আজই যাচাই করুন। এই গাইডে কারা আবেদন করতে পারবেন, আবেদনের ধাপ ও প্রয়োজনীয় তথ্য সাজানো হলো।</p>\n<h2>কারা আবেদন করতে পারবেন</h2>\n<ul>\n<li><strong>ষষ্ঠ থেকে দশম শ্রেণি, দ্বাদশ শ্রেণি ও আলিম দ্বিতীয় বর্ষ:</strong> শুধু ছাত্রীরা আবেদন করতে পারবেন।</li>\n<li><strong>একাদশ শ্রেণি ও আলিম প্রথম বর্ষ:</strong> ছাত্র ও ছাত্রী উভয়েই আবেদন করতে পারবেন।</li>\n<li>সমন্বিত উপবৃত্তি কর্মসূচির আওতায় স্কুল, কলেজ ও মাদ্রাসার ছাত্রীদের শতভাগ উপবৃত্তির উদ্যোগের কথা নির্দেশনায় বলা হয়েছে; ছাত্রদের ক্ষেত্রে দারিদ্র্য ও মেধার ভিত্তিতে নির্বাচন হবে।</li>\n<li>উপবৃত্তির টাকার পরিমাণ এই নির্দেশনার খবরে উল্লেখ নেই — কারও কথায় নির্দিষ্ট অঙ্ক ধরে নেবেন না; প্রতিষ্ঠান বা উপজেলা শিক্ষা অফিস থেকে জেনে নিন।</li>\n</ul>\n<h2>আবেদন করবেন যেভাবে</h2>\n<ol>\n<li><strong>নিজের শিক্ষাপ্রতিষ্ঠানে যোগাযোগ করুন:</strong> শিক্ষার্থী নিজে অনলাইনে আবেদন করেন না — প্রতিষ্ঠান থেকে নির্ধারিত ফরম সংগ্রহ করে পূরণ করে জমা দিতে হয়। সহায়তার জন্য প্রতিষ্ঠানপ্রধান এবং উপজেলা ও জেলা শিক্ষা কর্মকর্তাদের সঙ্গে যোগাযোগ করতে বলা হয়েছে।</li>\n<li><strong>ফরম সঠিক তথ্যে পূরণ করুন:</strong> নাম, জন্মনিবন্ধন নম্বর, অভিভাবকের তথ্য ও হিসাবের তথ্য ভুল হলে টাকা পেতে সমস্যা হতে পারে — জমা দেওয়ার আগে মিলিয়ে দেখুন।</li>\n<li><strong>বাছাই ও তথ্য এন্ট্রি:</strong> প্রতিষ্ঠানের বাছাই কমিটি যাচাই শেষে HSP-MIS সফটওয়্যারে তথ্য এন্ট্রি দিয়ে উপজেলায় পাঠায়। এই ধাপের শেষ সময় ২০ ডিসেম্বর ২০২৬।</li>\n<li><strong>সুপারিশ ও চূড়ান্ত অনুমোদন:</strong> উপজেলা উপদেষ্টা কমিটির যাচাই-বাছাই শেষে সুপারিশকৃত শিক্ষার্থীদের তথ্য চূড়ান্ত অনুমোদনের জন্য পাঠানোর শেষ সময় ২২ ডিসেম্বর ২০২৬ বলে বিজ্ঞপ্তির খবরে বলা হয়েছে।</li>\n<li>পুরো কার্যক্রম অনলাইনভিত্তিক; আবেদনের হার্ড কপি ট্রাস্টে পাঠানোর প্রয়োজন নেই।</li>\n</ol>\n<h2>প্রয়োজনীয় তথ্য হাতের কাছে রাখুন</h2>\n<ul>\n<li>শিক্ষার্থীর ১৭ ডিজিটের জন্মনিবন্ধন নম্বর ও জন্মনিবন্ধন সনদ। জন্মনিবন্ধন নিয়ে সমস্যা থাকলে <a href=\"/blogs/jonmo-nibondhon-abedon-guide/\">জন্ম নিবন্ধন আবেদনের গাইড</a> দেখুন।</li>\n<li>বাবা-মা/অভিভাবকের জাতীয় পরিচয়পত্রের (NID) তথ্য।</li>\n<li>উপবৃত্তির টাকা পাওয়ার জন্য ব্যাংক হিসাব, এজেন্ট ব্যাংকিং বা মোবাইল ব্যাংকিংয়ের সঠিক তথ্য — প্রতিষ্ঠান যেভাবে চায় সেভাবে দিন।</li>\n<li>পরিবারের আর্থিক অবস্থাসংক্রান্ত তথ্য ফরমে চাওয়া হতে পারে; সত্য তথ্য দিন, কারণ যাচাইয়ে অমিল পেলে আবেদন বাতিল হতে পারে।</li>\n</ul>\n<h2>শেষ সময়ের আগে করণীয়</h2>\n<ul>\n<li>আজই প্রতিষ্ঠানে গিয়ে নিশ্চিত হোন আপনার ফরম জমা হয়েছে এবং তথ্য এন্ট্রির তালিকায় নাম আছে কি না।</li>\n<li>নামের বানান, জন্মতারিখ ও হিসাব নম্বরে ভুল থাকলে ২০ ডিসেম্বরের আগেই সংশোধনের জন্য প্রতিষ্ঠানকে জানান।</li>\n<li>কেউ টাকার বিনিময়ে আবেদন বা নাম তোলার প্রস্তাব দিলে সতর্ক থাকুন — আবেদন প্রতিষ্ঠানের মাধ্যমেই হয়, PIN/OTP কারও সঙ্গে শেয়ার করবেন না।</li>\n<li>প্রাথমিকের উপবৃত্তি নিয়ে জানতে <a href=\"/blogs/prathomik-upobritti-taka-jachai-niyom/\">প্রাথমিক উপবৃত্তির টাকা যাচাইয়ের গাইড</a> এবং ভর্তি সংক্রান্ত তথ্যের জন্য <a href=\"/blogs/school-bhorti-lottery-folafol-jachai-niyom/\">স্কুল ভর্তি লটারির ফলাফল যাচাই</a> ও <a href=\"/blogs/nu-honours-bhorti-abedon-niyom/\">জাতীয় বিশ্ববিদ্যালয় অনার্স ভর্তি গাইড</a> দেখতে পারেন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ষষ্ঠ থেকে দ্বাদশ শ্রেণির উপবৃত্তির শেষ সময় কবে?</summary><p>শিক্ষাপ্রতিষ্ঠান পর্যায় থেকে HSP-MIS-এ তথ্য এন্ট্রি করে উপজেলায় পাঠানোর শেষ সময় ২০ ডিসেম্বর ২০২৬; সুপারিশকৃত তালিকা চূড়ান্ত অনুমোদনের জন্য পাঠানোর শেষ সময় ২২ ডিসেম্বর ২০২৬ বলে বিজ্ঞপ্তির খবরে বলা হয়েছে।</p></details>\n<details><summary>২. ছাত্ররা কি আবেদন করতে পারবেন?</summary><p>একাদশ শ্রেণি ও আলিম প্রথম বর্ষে ছাত্র-ছাত্রী উভয়েই পারবেন। ষষ্ঠ থেকে দশম, দ্বাদশ ও আলিম দ্বিতীয় বর্ষে শুধু ছাত্রীরা; ছাত্রদের উপবৃত্তি দারিদ্র্য ও মেধার ভিত্তিতে নির্বাচিত হয়।</p></details>\n<details><summary>৩. আবেদন কি নিজে অনলাইনে করা যায়?</summary><p>না। নিজের শিক্ষাপ্রতিষ্ঠান থেকে ফরম নিয়ে জমা দিতে হয়; প্রতিষ্ঠান যাচাই শেষে HSP-MIS-এ তথ্য এন্ট্রি দেয়।</p></details>\n<details><summary>৪. উপবৃত্তি কত টাকা পাওয়া যাবে?</summary><p>এই নির্দেশনার খবরে টাকার পরিমাণ উল্লেখ করা হয়নি। নির্দিষ্ট অঙ্ক কারও কথায় ধরে না নিয়ে প্রতিষ্ঠান বা উপজেলা শিক্ষা অফিস থেকে জেনে নিন।</p></details>\n<details><summary>৫. তথ্য এন্ট্রিতে ভুল থাকলে কী করব?</summary><p>২০ ডিসেম্বর ২০২৬-এর আগেই প্রতিষ্ঠানপ্রধানকে জানিয়ে সংশোধন করান; সময় পেরিয়ে গেলে উপজেলা শিক্ষা কর্মকর্তার পরামর্শ নিন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/prathomik-upobritti-taka-jachai-niyom/\">প্রাথমিক উপবৃত্তির টাকা যাচাইয়ের নিয়ম</a></li><li><a href=\"/blogs/school-bhorti-lottery-folafol-jachai-niyom/\">স্কুল ভর্তি লটারির ফলাফল যাচাই</a></li><li><a href=\"/blogs/nu-honours-bhorti-abedon-niyom/\">জাতীয় বিশ্ববিদ্যালয় অনার্স ভর্তি আবেদন</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্য যাচাই করা হয়েছে ১৯ ডিসেম্বর ২০২৬ (শিক্ষা মন্ত্রণালয়ের মাধ্যমিক ও উচ্চশিক্ষা বিভাগ shed.gov.bd ও মাধ্যমিক ও উচ্চশিক্ষা অধিদপ্তর dshe.gov.bd লাইভ যাচাই; সময়সীমা ও যোগ্যতা মন্ত্রণালয়ের নির্দেশনা ও ট্রাস্টের বিজ্ঞপ্তির প্রকাশিত খবর অনুযায়ী)। চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের; সর্বশেষ নির্দেশনার জন্য নিজ প্রতিষ্ঠান ও উপজেলা শিক্ষা অফিসে যোগাযোগ করুন।</em></p>", "cover_image": "blogs/uploads/73-upobritti-abedon-cover.webp", "cover_alt": "উপবৃত্তি আবেদন শেষ সময় গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "ষষ্ঠ থেকে দ্বাদশ শ্রেণির উপবৃত্তি আবেদন: শেষ সময় ও নিয়ম | Repdoc", "meta_desc": "ষষ্ঠ-দ্বাদশ শ্রেণির উপবৃত্তি আবেদনের শেষ সময় ২০ ডিসেম্বর ২০২৬। কারা পারবেন, ফরম ও তথ্য এন্ট্রির ধাপ, প্রয়োজনীয় কাগজ জানুন।", "official_topic": "shikkha", "related_tool_label": "", "related_tool_url": "", "tags": "উপবৃত্তি আবেদন, ষষ্ঠ দ্বাদশ উপবৃত্তি, HSP-MIS, ছাত্রী উপবৃত্তি, শিক্ষা উপবৃত্তি", "related": ["prathomik-upobritti-taka-jachai-niyom", "school-bhorti-lottery-folafol-jachai-niyom", "nu-honours-bhorti-abedon-niyom"]}]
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
