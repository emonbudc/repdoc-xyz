<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 14:00 school bhorti lottery folafol guide 2026-12-17. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1217-slot14') { http_response_code(404); exit('Not found'); }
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
[{"slug": "school-bhorti-lottery-folafol-jachai-niyom", "title": "স্কুল ভর্তি লটারির ফলাফল যাচাই ও ভর্তির পরের ধাপ", "excerpt": "প্রথম শ্রেণির ভর্তি লটারির ফল gsa.teletalk.com.bd পোর্টালে ইউজার আইডি-পাসওয়ার্ড দিয়ে দেখার ধাপ, নির্বাচিত হলে কাগজপত্র ও ভর্তি নিশ্চিত করা, অপেক্ষমাণ তালিকার নিয়মসহ পুরো গাইড।", "content_html": "<p>প্রথম শ্রেণিতে ভর্তির লটারির ফল বের হলে অভিভাবকদের প্রথম কাজ ফলাফলটা ঠিকভাবে যাচাই করা — সন্তান কোন স্কুলে নির্বাচিত হলো, অপেক্ষমাণ তালিকায় আছে কি না, আর এরপর ভর্তি নিশ্চিত করতে কী করতে হবে। সরকারি ও বেসরকারি বিদ্যালয়ে ভর্তির অফিসিয়াল পোর্টাল gsa.teletalk.com.bd-তে এখন ২০২৭ শিক্ষাবর্ষের ভর্তি চলছে এবং সেখানে প্রথম শ্রেণির লটারির ফলাফল দেখার আলাদা অপশন রয়েছে। এই লেখায় ফল দেখার ধাপ, নির্বাচিত হলে পরের করণীয় আর অপেক্ষমাণ তালিকার নিয়ম সহজভাবে দেওয়া হলো।</p>\n<h2>এক নজরে</h2>\n<table><tr><th>বিষয়</th><th>তথ্য</th></tr><tr><td>ফল দেখার অফিসিয়াল ওয়েবসাইট</td><td>gsa.teletalk.com.bd (সরকারি ও বেসরকারি বিদ্যালয়ে ভর্তি পোর্টাল)</td></tr><tr><td>লটারি কোন শ্রেণির জন্য</td><td>শুধু প্রথম শ্রেণি; দ্বিতীয় থেকে নবম শ্রেণিতে ভর্তি পরীক্ষা/প্রবেশপত্রের আলাদা ব্যবস্থা</td></tr><tr><td>ফল দেখতে যা লাগবে</td><td>অনলাইন আবেদনের সময় পাওয়া ইউজার আইডি ও পাসওয়ার্ড</td></tr><tr><td>সরকারি ও বেসরকারি</td><td>পোর্টালে দুই ধরনের স্কুলের জন্য আলাদা অপশন — আবেদন যেখানে করেছেন সেটি বেছে নিন</td></tr><tr><td>ভর্তি নিশ্চিত করা</td><td>নির্বাচিত স্কুলের নোটিশ অনুযায়ী নির্ধারিত সময়ে কাগজপত্রসহ ভর্তি সম্পন্ন করতে হয়</td></tr></table>\n<h2>লটারির ফলাফল দেখার ধাপ</h2>\n<ol><li>মোবাইল বা কম্পিউটারের ব্রাউজারে <strong>gsa.teletalk.com.bd</strong> ওয়েবসাইটে যান।</li><li>“লটারির ফলাফল” অংশে যান — এটি শুধু প্রথম শ্রেণির জন্য।</li><li>আবেদন সরকারি স্কুলে করে থাকলে “সরকারি বিদ্যালয়”, বেসরকারি স্কুলে করে থাকলে “বেসরকারি বিদ্যালয়” অপশন বেছে নিন।</li><li>অনলাইন আবেদনের সময় পাওয়া <strong>ইউজার আইডি ও পাসওয়ার্ড</strong> দিয়ে লগইন করুন। আইডি-পাসওয়ার্ড সাধারণত আবেদনের ফি পরিশোধের পর এসএমএসে পাঠানো হয় — সেই এসএমএসটি খুঁজে বের করুন।</li><li>লগইন হলে ফলাফল দেখতে পাবেন: সন্তান কোন স্কুলে নির্বাচিত হয়েছে, নাকি অপেক্ষমাণ তালিকায় আছে, নাকি নির্বাচিত হয়নি।</li><li>ফলাফলের পেজটি ডাউনলোড বা প্রিন্ট করে সংরক্ষণ করুন — ভর্তির সময় স্কুলে দেখাতে হতে পারে।</li></ol>\n<p>আবেদনের সময় দেওয়া মোবাইল নম্বরে এসএমএসেও ফল জানানো হতে পারে, তবে এসএমএস দেরিতে আসতে বা না-ও আসতে পারে। তাই এসএমএসের অপেক্ষা না করে পোর্টালে লগইন করে নিজে যাচাই করাই সবচেয়ে নির্ভরযোগ্য।</p>\n<h2>নির্বাচিত হলে পরের ধাপ</h2>\n<p>লটারিতে নির্বাচিত হওয়া মানেই ভর্তি সম্পন্ন নয় — নির্ধারিত সময়ের মধ্যে স্কুলে গিয়ে ভর্তি নিশ্চিত করতে হয়। সময়সীমা ও প্রক্রিয়া স্কুলভেদে আলাদা হতে পারে, তাই প্রথমেই নির্বাচিত স্কুলের নোটিশ দেখুন বা স্কুল অফিসে যোগাযোগ করে ভর্তির তারিখ, ফি ও কাগজপত্রের তালিকা নিশ্চিত হয়ে নিন।</p>\n<p>সাধারণত ভর্তির সময় যেসব কাগজ চাওয়া হতে পারে:</p>\n<ul><li>শিশুর অনলাইন জন্ম নিবন্ধন সনদের কপি</li><li>শিশুর পাসপোর্ট সাইজের ছবি</li><li>পিতা-মাতা/অভিভাবকের জাতীয় পরিচয়পত্রের কপি</li><li>লটারির ফলাফল/আবেদনের কপি (Applicant's Copy)</li><li>টিকা কার্ড বা স্কুলের চাওয়া অন্য কোনো কাগজ (নোটিশ অনুযায়ী)</li></ul>\n<p>এটি সাধারণ ধারণা মাত্র — চূড়ান্ত তালিকা স্কুলের নোটিশেই থাকবে। নির্ধারিত সময়ে ভর্তি নিশ্চিত না করলে আসনটি অপেক্ষমাণ তালিকার পরের শিক্ষার্থীকে দেওয়া হতে পারে, তাই তারিখ কোনোভাবেই মিস করবেন না। জন্ম নিবন্ধন সনদ হাতে না থাকলে আগেভাগেই তৈরি করে রাখুন।</p>\n<h2>অপেক্ষমাণ তালিকায় থাকলে</h2>\n<p>অপেক্ষমাণ (ওয়েটিং) তালিকায় থাকা মানে সুযোগ শেষ নয়। নির্বাচিত শিক্ষার্থীদের কেউ ভর্তি না হলে বা আসন খালি হলে অপেক্ষমাণ তালিকা থেকে ক্রমানুসারে ডাকা হয়। এ সময় যা করবেন:</p>\n<ul><li>পোর্টালে নিজের অপেক্ষমাণ ক্রমিক নম্বরটি দেখে রাখুন।</li><li>সংশ্লিষ্ট স্কুলের নোটিশ বোর্ড ও ওয়েবসাইট/ফেসবুক পেজ নিয়মিত খেয়াল রাখুন — অপেক্ষমাণ তালিকা থেকে ভর্তির তারিখ স্কুলই জানায়।</li><li>আবেদনের মোবাইল নম্বরটি চালু রাখুন, যাতে স্কুল যোগাযোগ করতে পারে।</li><li>কাগজপত্র আগেই গুছিয়ে রাখুন, যাতে ডাক পেলেই দ্রুত ভর্তি সম্পন্ন করা যায়।</li></ul>\n<h2>নির্বাচিত না হলে</h2>\n<p>পছন্দের স্কুলে নির্বাচিত না হলেও হতাশ হওয়ার কিছু নেই। এলাকার অন্য স্কুলে আসন খালি থাকলে সেখানে সরাসরি যোগাযোগ করে ভর্তির সুযোগ আছে কি না জেনে নিন। সরকারি প্রাথমিক বিদ্যালয়ে ভর্তির ক্ষেত্রে সংশ্লিষ্ট বিদ্যালয় ও উপজেলা/থানা শিক্ষা অফিসের নির্দেশনা অনুসরণ করুন। কোনো স্কুলেই আসন নিশ্চিত না হলে পরের ধাপ সম্পর্কে মাধ্যমিক ও উচ্চশিক্ষা অধিদপ্তর (মাউশি) বা স্থানীয় শিক্ষা অফিসের নোটিশ দেখুন।</p>\n<h2>সতর্কতা</h2>\n<ul><li><strong>শুধু অফিসিয়াল পোর্টালে ফল দেখুন:</strong> gsa.teletalk.com.bd ছাড়া অন্য কোনো ওয়েবসাইট বা ফেসবুক পেজের লিংকে ইউজার আইডি-পাসওয়ার্ড দেবেন না।</li><li><strong>টাকার বিনিময়ে আসনের প্রলোভনে পড়বেন না:</strong> লটারির ফল বদলানো বা নিশ্চিত আসনের কথা বলে কেউ টাকা চাইলে তা প্রতারণা — স্কুল কর্তৃপক্ষ বা শিক্ষা অফিসে জানান।</li><li><strong>আইডি-পাসওয়ার্ড সংরক্ষণ করুন:</strong> আবেদনের এসএমএস ও Applicant's Copy ভর্তি সম্পন্ন না হওয়া পর্যন্ত যত্নে রাখুন। পাসওয়ার্ড ভুলে গেলে পোর্টালের নির্দেশনা অনুসরণ করুন বা স্কুল/হেল্পডেস্কে যোগাযোগ করুন।</li><li><strong>তারিখ স্কুলের নোটিশে:</strong> ভর্তির তারিখ, ফি ও কাগজপত্রের চূড়ান্ত তথ্য নির্বাচিত স্কুলের নোটিশ অনুযায়ী হবে — অন্যের মুখের কথায় নির্ভর করবেন না।</li></ul>\n<h2>সাধারণ প্রশ্ন (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. স্কুল ভর্তি লটারির ফল কোথায় দেখব?</summary><p>সরকারি ও বেসরকারি বিদ্যালয়ে ভর্তির অফিসিয়াল পোর্টাল gsa.teletalk.com.bd-তে “লটারির ফলাফল” অপশনে গিয়ে সরকারি/বেসরকারি বেছে ইউজার আইডি ও পাসওয়ার্ড দিয়ে লগইন করলেই ফল দেখা যাবে।</p></details><details><summary>২. ইউজার আইডি ও পাসওয়ার্ড কোথায় পাব?</summary><p>অনলাইন আবেদনের ফি পরিশোধের পর সাধারণত আবেদনে দেওয়া মোবাইল নম্বরে এসএমএসে ইউজার আইডি ও পাসওয়ার্ড পাঠানো হয়। সেই এসএমএস খুঁজুন; না পেলে Applicant's Copy হাতে নিয়ে স্কুল বা পোর্টালের নির্দেশনা অনুসরণ করুন।</p></details><details><summary>৩. লটারি কি সব শ্রেণির জন্য?</summary><p>না। পোর্টাল অনুযায়ী লটারির ফলাফল শুধু প্রথম শ্রেণির জন্য। দ্বিতীয় থেকে নবম শ্রেণিতে ভর্তির ক্ষেত্রে প্রবেশপত্র ডাউনলোডসহ আলাদা ব্যবস্থা রয়েছে।</p></details><details><summary>৪. নির্বাচিত হলে ভর্তি নিশ্চিত করতে কী করতে হবে?</summary><p>নির্বাচিত স্কুলের নোটিশ অনুযায়ী নির্ধারিত সময়ের মধ্যে কাগজপত্রসহ স্কুলে গিয়ে ভর্তি সম্পন্ন করতে হবে। সাধারণত জন্ম নিবন্ধন সনদ, ছবি ও অভিভাবকের পরিচয়পত্রের কপি লাগতে পারে — চূড়ান্ত তালিকা স্কুলের নোটিশে দেখুন।</p></details><details><summary>৫. অপেক্ষমাণ তালিকায় থাকলে কি ভর্তির সুযোগ আছে?</summary><p>হ্যাঁ। নির্বাচিত কেউ ভর্তি না হলে আসন খালি হলে অপেক্ষমাণ তালিকা থেকে ক্রমানুসারে ডাকা হয়। স্কুলের নোটিশ নিয়মিত খেয়াল রাখুন এবং কাগজপত্র গুছিয়ে রাখুন।</p></details></div>\n<h2>সরকারি সেবা ও তথ্যসূত্র</h2>\n<ul><li>সরকারি ও বেসরকারি বিদ্যালয়ে ভর্তি পোর্টাল (লটারির ফলাফল): <a href=\"https://gsa.teletalk.com.bd/\" rel=\"noopener\">https://gsa.teletalk.com.bd/</a></li><li>মাধ্যমিক ও উচ্চশিক্ষা অধিদপ্তর (মাউশি): <a href=\"https://dshe.gov.bd/\" rel=\"noopener\">https://dshe.gov.bd/</a></li><li>প্রাথমিক ও গণশিক্ষা মন্ত্রণালয়: <a href=\"https://mopme.gov.bd/\" rel=\"noopener\">https://mopme.gov.bd/</a></li></ul>\n<p>সূত্রগুলো যাচাই করা হয়েছে ১৭ ডিসেম্বর ২০২৬।</p>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/prathomik-bidyaloy-bhorti-kagojpotro-guide/\">প্রাথমিক বিদ্যালয়ে ভর্তির কাগজপত্র</a></li><li><a href=\"/blogs/jonmo-nibondhon-abedon-guide/\">জন্ম নিবন্ধন আবেদন গাইড</a></li><li><a href=\"/blogs/jonmo-nibondhon-pita-matar-kagoj-na-thakle-guide/\">পিতা-মাতার কাগজ ছাড়া জন্ম নিবন্ধন</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য। সর্বশেষ সরকারি নির্দেশনা প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/39-school-bhorti-lottery-cover.webp", "cover_alt": "স্কুল ভর্তি লটারির ফলাফল গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "স্কুল ভর্তি লটারির ফলাফল যাচাই ও ভর্তির পরের ধাপ | Repdoc", "meta_desc": "স্কুল ভর্তি লটারির ফলাফল gsa.teletalk.com.bd-তে ইউজার আইডি-পাসওয়ার্ড দিয়ে দেখুন। নির্বাচিত হলে কাগজপত্র, ভর্তি নিশ্চিত করা ও অপেক্ষমাণ তালিকার নিয়ম জানুন।", "official_topic": "shikkha", "related_tool_label": "", "related_tool_url": "", "tags": "স্কুল ভর্তি, ভর্তি লটারি, লটারির ফলাফল, প্রথম শ্রেণি ভর্তি, gsa teletalk", "related": ["prathomik-bidyaloy-bhorti-kagojpotro-guide", "jonmo-nibondhon-abedon-guide", "jonmo-nibondhon-pita-matar-kagoj-na-thakle-guide", "jonmo-nibondhon-songshodhon-guide", "nagorik-sonod-charitrik-sonod-pawar-niyom"]}]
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
