<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 23:00 govt school admission result 2026-12-23. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1223-slot23') { http_response_code(404); exit('Not found'); }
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
[{"slug": "sarkari-school-bhorti-folafol-jachai-niyom", "title": "সরকারি স্কুল ভর্তির ফলাফল যাচাই করার নিয়ম ২০২৭", "excerpt": "২০২৭ শিক্ষাবর্ষে সরকারি স্কুল ভর্তির ফলাফল: প্রথম শ্রেণির লটারির ফল gsa.teletalk.com.bd-তে, দ্বিতীয়–নবম শ্রেণির ফল স্কুলের নোটিশে। ভর্তি নিশ্চিত করা ও অপেক্ষমাণ তালিকার নিয়ম।", "content_html": "<p>২০২৭ শিক্ষাবর্ষে সরকারি স্কুলে ভর্তির ফলাফল খুঁজছেন? প্রথমেই একটি বিষয় পরিষ্কার করে নিন — সরকারি ও বেসরকারি বিদ্যালয়ে ভর্তির অফিসিয়াল পোর্টাল <strong>gsa.teletalk.com.bd</strong>-তে লটারির ফলাফল শুধু <strong>প্রথম শ্রেণির</strong> জন্য আলাদা অপশনে দেওয়া আছে; দ্বিতীয় থেকে নবম শ্রেণির জন্য পোর্টালে রয়েছে প্রবেশপত্র ডাউনলোডের আলাদা ব্যবস্থা। অর্থাৎ শ্রেণি অনুযায়ী ফল দেখার জায়গা আলাদা হতে পারে। এই গাইডে কোন শ্রেণির ফল কোথায় দেখবেন, ভর্তি নিশ্চিত করতে কী লাগবে এবং অপেক্ষমাণ তালিকায় থাকলে করণীয় — সব দেওয়া হলো। ২৩ ডিসেম্বর ২০২৬ তারিখে অফিসিয়াল পোর্টাল যাচাই করে এই লেখা তৈরি; ফল প্রকাশের নির্দিষ্ট তারিখ পোর্টালের হোমপেজে তখন দেখা যায়নি, তাই কোনো তারিখ অনুমান করে লেখা হয়নি — তারিখের জন্য স্কুল ও অধিদপ্তরের নোটিশই চূড়ান্ত।</p>\n<h2>এক নজরে</h2>\n<ul>\n<li><strong>অফিসিয়াল পোর্টাল:</strong> gsa.teletalk.com.bd — শিরোনাম “সরকারি ও বেসরকারি বিদ্যালয়সমূহে ভর্তি – ২০২৭”।</li>\n<li><strong>প্রথম শ্রেণি:</strong> “লটারির ফলাফল” অপশনে সরকারি/বেসরকারি বেছে ইউজার আইডি ও পাসওয়ার্ড দিয়ে লগইন করে ফল দেখুন।</li>\n<li><strong>দ্বিতীয়–নবম শ্রেণি:</strong> পোর্টালে এই শ্রেণিগুলোর জন্য প্রবেশপত্র ডাউনলোডের অপশন রয়েছে (সরকারি বিদ্যালয়); ফলাফলের জন্য সংশ্লিষ্ট স্কুলের নোটিশ ও পোর্টালের নির্দেশনা অনুসরণ করুন।</li>\n<li><strong>ভর্তি নিশ্চিত করা:</strong> নির্বাচিত হওয়ার পর স্কুলের নোটিশ অনুযায়ী নির্ধারিত সময়ে কাগজপত্রসহ ভর্তি সম্পন্ন করতে হয়।</li>\n</ul>\n<h2>প্রথম শ্রেণির লটারির ফলাফল দেখার ধাপ</h2>\n<ol>\n<li>ব্রাউজারে <strong>gsa.teletalk.com.bd</strong>-তে যান।</li>\n<li><strong>“লটারির ফলাফল”</strong> অংশে যান — পোর্টালে লেখা আছে এটি শুধু প্রথম শ্রেণির জন্য।</li>\n<li>আবেদন সরকারি স্কুলে করে থাকলে <strong>“সরকারি বিদ্যালয়”</strong>, বেসরকারি হলে <strong>“বেসরকারি বিদ্যালয়”</strong> বেছে নিন।</li>\n<li>অনলাইন আবেদনের সময় পাওয়া <strong>ইউজার আইডি ও পাসওয়ার্ড</strong> দিয়ে লগইন করুন; আইডি-পাসওয়ার্ড সাধারণত ফি পরিশোধের পর আবেদনের মোবাইলে এসএমএসে পাঠানো হয়।</li>\n<li>ফলাফল দেখুন — কোন স্কুলে নির্বাচিত, অপেক্ষমাণ তালিকায় আছে কি না — এবং পেজটি ডাউনলোড/প্রিন্ট করে রাখুন।</li>\n</ol>\n<p>বিস্তারিত ধাপ ও নির্বাচিত হলে পরের করণীয় দেখুন আমাদের <a href=\"/blogs/school-bhorti-lottery-folafol-jachai-niyom/\">স্কুল ভর্তি লটারির ফলাফল যাচাই গাইডে</a>।</p>\n<h2>দ্বিতীয় থেকে নবম শ্রেণির ফলাফল</h2>\n<p>দ্বিতীয় থেকে নবম শ্রেণিতে ভর্তি লটারিতে হয় না — পোর্টালে এই শ্রেণিগুলোর প্রার্থীদের জন্য সরকারি বিদ্যালয়ের <strong>প্রবেশপত্র ডাউনলোডের</strong> আলাদা অপশন রয়েছে, যা থেকে বোঝা যায় এই ধাপে পরীক্ষা/যাচাইয়ের ব্যবস্থা আছে। ফলাফল প্রকাশের পর তা কোথায় দেখা যাবে — পোর্টালে, স্কুলের নোটিশ বোর্ডে, নাকি দুই জায়গাতেই — তা সংশ্লিষ্ট স্কুলের নোটিশ অনুযায়ী হবে। তাই এই শ্রেণিগুলোর অভিভাবকরা:</p>\n<ul>\n<li>আবেদন করা স্কুলের নোটিশ বোর্ড ও অফিসিয়াল পেজ নিয়মিত দেখুন।</li>\n<li>gsa.teletalk.com.bd পোর্টালে নতুন অপশন/নোটিশ এসেছে কি না খেয়াল রাখুন।</li>\n<li>মাধ্যমিক ও উচ্চশিক্ষা অধিদপ্তরের (dshe.gov.bd) নোটিশ দেখুন — ভর্তি নীতিমালা ও সংশ্লিষ্ট নির্দেশনা সেখানে প্রকাশিত হয়।</li>\n<li>অন্য ওয়েবসাইট বা ফেসবুক পেজে ছড়ানো তারিখের ওপর ভরসা না করে অফিসিয়াল নোটিশ মিলিয়ে নিন।</li>\n</ul>\n<h2>নির্বাচিত হলে ভর্তি নিশ্চিত করার ধাপ</h2>\n<p>ফলে নাম আসা মানেই ভর্তি শেষ নয়। নির্বাচিত স্কুলের নোটিশ অনুযায়ী নির্ধারিত সময়ের মধ্যে স্কুলে গিয়ে ভর্তি নিশ্চিত করতে হয়; সময়মতো ভর্তি না করলে আসন অপেক্ষমাণ তালিকার পরের শিক্ষার্থীকে দেওয়া হতে পারে। সাধারণত যেসব কাগজ চাওয়া হতে পারে:</p>\n<ul>\n<li>শিক্ষার্থীর অনলাইন জন্ম নিবন্ধন সনদের কপি।</li>\n<li>শিক্ষার্থীর পাসপোর্ট সাইজের ছবি।</li>\n<li>পিতা-মাতা/অভিভাবকের জাতীয় পরিচয়পত্রের কপি।</li>\n<li>ফলাফল/আবেদনের কপি (Applicant's Copy) ও প্রবেশপত্র (প্রযোজ্য ক্ষেত্রে)।</li>\n<li>আগের স্কুলের ছাড়পত্র/প্রশংসাপত্র — উপরের শ্রেণিতে ভর্তির ক্ষেত্রে স্কুল চাইতে পারে।</li>\n</ul>\n<p>এটি সাধারণ ধারণা মাত্র; চূড়ান্ত তালিকা, ফি ও তারিখ স্কুলের নোটিশেই থাকবে। প্রাথমিক স্তরের কাগজপত্রের বিস্তারিত দেখুন <a href=\"/blogs/prathomik-bidyaloy-bhorti-kagojpotro-guide/\">প্রাথমিক বিদ্যালয়ে ভর্তির কাগজপত্র গাইডে</a>।</p>\n<h2>অপেক্ষমাণ তালিকায় থাকলে</h2>\n<ul>\n<li>নিজের অপেক্ষমাণ ক্রমিক নম্বরটি জেনে রাখুন।</li>\n<li>নির্বাচিত শিক্ষার্থীদের ভর্তির সময় শেষ হলে খালি আসনে ক্রমানুসারে ডাকা হয় — স্কুলের নোটিশ নিয়মিত দেখুন।</li>\n<li>আবেদনের মোবাইল নম্বর চালু রাখুন এবং কাগজপত্র আগেই গুছিয়ে রাখুন, যাতে ডাক পেলেই দ্রুত ভর্তি করা যায়।</li>\n</ul>\n<h2>সতর্কতা</h2>\n<ul>\n<li>শুধু অফিসিয়াল পোর্টাল gsa.teletalk.com.bd-তে ইউজার আইডি-পাসওয়ার্ড দিন; অন্য লিংকে দেবেন না।</li>\n<li>টাকার বিনিময়ে আসন নিশ্চিত করার প্রলোভন প্রতারণা — স্কুল কর্তৃপক্ষ বা শিক্ষা অফিসে জানান।</li>\n<li>ভর্তির পর উপবৃত্তির তথ্য জানতে দেখুন <a href=\"/blogs/prathomik-upobritti-taka-jachai-niyom/\">প্রাথমিক উপবৃত্তির টাকা যাচাই গাইড</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. সরকারি স্কুল ভর্তির ফলাফল কোথায় দেখব?</summary><p>প্রথম শ্রেণির লটারির ফলাফল অফিসিয়াল পোর্টাল gsa.teletalk.com.bd-এর “লটারির ফলাফল” অপশনে সরকারি/বেসরকারি বেছে ইউজার আইডি ও পাসওয়ার্ড দিয়ে লগইন করে দেখা যাবে। দ্বিতীয়–নবম শ্রেণির ফলের জন্য সংশ্লিষ্ট স্কুলের নোটিশ ও পোর্টালের নির্দেশনা অনুসরণ করুন।</p></details>\n<details><summary>২. লটারি কি সব শ্রেণির জন্য হয়?</summary><p>না। অফিসিয়াল পোর্টাল অনুযায়ী লটারির ফলাফল শুধু প্রথম শ্রেণির জন্য। দ্বিতীয় থেকে নবম শ্রেণির জন্য পোর্টালে প্রবেশপত্র ডাউনলোডের আলাদা ব্যবস্থা রয়েছে।</p></details>\n<details><summary>৩. ফলাফল প্রকাশের তারিখ কবে?</summary><p>২৩ ডিসেম্বর ২০২৬ তারিখে পোর্টালের হোমপেজে ফল প্রকাশের নির্দিষ্ট তারিখ দেখা যায়নি। তারিখ জানতে সংশ্লিষ্ট স্কুলের নোটিশ, dshe.gov.bd-এর নোটিশ ও পোর্টালের নির্দেশনা দেখুন — অন্য সূত্রের তারিখ অফিসিয়াল নোটিশে মিলিয়ে নিন।</p></details>\n<details><summary>৪. নির্বাচিত হলে কী করতে হবে?</summary><p>নির্বাচিত স্কুলের নোটিশ অনুযায়ী নির্ধারিত সময়ে কাগজপত্রসহ স্কুলে গিয়ে ভর্তি নিশ্চিত করতে হবে। সাধারণত জন্ম নিবন্ধন সনদ, ছবি ও অভিভাবকের পরিচয়পত্রের কপি লাগতে পারে; চূড়ান্ত তালিকা স্কুলের নোটিশে দেখুন।</p></details>\n<details><summary>৫. অপেক্ষমাণ তালিকায় থাকলে সুযোগ আছে কি?</summary><p>হ্যাঁ। নির্বাচিত কেউ ভর্তি না হলে খালি আসনে অপেক্ষমাণ তালিকা থেকে ক্রমানুসারে ডাকা হয়। স্কুলের নোটিশ নিয়মিত দেখুন, মোবাইল চালু রাখুন ও কাগজপত্র গুছিয়ে রাখুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/school-bhorti-lottery-folafol-jachai-niyom/\">স্কুল ভর্তি লটারির ফলাফল যাচাই ও ভর্তির পরের ধাপ</a></li><li><a href=\"/blogs/prathomik-bidyaloy-bhorti-kagojpotro-guide/\">প্রাথমিক বিদ্যালয়ে ভর্তির কাগজপত্র</a></li><li><a href=\"/blogs/prathomik-upobritti-taka-jachai-niyom/\">প্রাথমিক উপবৃত্তির টাকা যাচাই ও না এলে করণীয়</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: সরকারি ও বেসরকারি বিদ্যালয়ে ভর্তির অফিসিয়াল পোর্টাল gsa.teletalk.com.bd (২০২৭ শিক্ষাবর্ষ; প্রথম শ্রেণির লটারির ফলাফল ও দ্বিতীয়–নবম শ্রেণির প্রবেশপত্র ডাউনলোড অপশন) এবং মাধ্যমিক ও উচ্চশিক্ষা অধিদপ্তর dshe.gov.bd; ২৩ ডিসেম্বর ২০২৬ তারিখে যাচাই করা। ফল প্রকাশ ও ভর্তির তারিখ কর্তৃপক্ষ/স্কুলের নোটিশ অনুযায়ী হবে।</em></p>\n", "cover_image": "blogs/uploads/150-school-bhorti-folafol-cover.webp", "cover_alt": "স্কুল ভর্তির ফলাফল গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "সরকারি স্কুল ভর্তির ফলাফল ২০২৭: যাচাইয়ের নিয়ম | Repdoc", "meta_desc": "সরকারি স্কুল ভর্তির ফলাফল ২০২৭ যাচাই করুন: প্রথম শ্রেণির লটারি gsa.teletalk.com.bd-তে, ২য়–৯ম শ্রেণি স্কুলের নোটিশে। ভর্তি ও অপেক্ষমাণ তালিকার নিয়ম।", "official_topic": "shikkha", "related_tool_label": "", "related_tool_url": "", "tags": "সরকারি স্কুল ভর্তি, ভর্তির ফলাফল, লটারির ফলাফল, gsa teletalk", "related": ["school-bhorti-lottery-folafol-jachai-niyom", "prathomik-bidyaloy-bhorti-kagojpotro-guide", "prathomik-upobritti-taka-jachai-niyom"]}]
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
