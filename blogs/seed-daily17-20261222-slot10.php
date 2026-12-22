<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 10:00 UDC services 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot10') { http_response_code(404); exit('Not found'); }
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
[{"slug": "union-digital-center-seba-talika", "title": "ইউনিয়ন ডিজিটাল সেন্টার (UDC) থেকে পাওয়া সেবার তালিকা", "excerpt": "UDC থেকে জন্ম নিবন্ধন, সনদ, ভাতা, ই-পর্চা, মোবাইল ব্যাংকিংসহ কোন কোন সেবা পাওয়া যায়, কোনটা অফিসে যেতে হয়, ফি ও অভিযোগের নিয়ম।", "content_html": "<p>জন্ম নিবন্ধন, নাগরিক সনদ, ভাতার আবেদন, জমির পর্চা — কোন সেবা <strong>ইউনিয়ন ডিজিটাল সেন্টারে (UDC)</strong> পাওয়া যায় আর কোনটার জন্য উপজেলা বা জেলা অফিসে যেতে হয়, এ নিয়ে বিভ্রান্তি প্রতিদিনের। UDC হলো ইউনিয়ন পরিষদ এলাকায় সরকারি-বেসরকারি সেবার সমন্বিত কেন্দ্র, যেখানে স্থানীয় উদ্যোক্তা অনলাইন আবেদন ও তথ্যসেবায় সহায়তা করেন। এই গাইডে UDC-র প্রধান সেবাগুলো, কোন সেবা নিজে অনলাইনে করা যায়, ফি নিয়ে সতর্কতা এবং অভিযোগের উপায় সাজানো হয়েছে। মনে রাখুন, <strong>সব কেন্দ্রে সব সেবা নাও থাকতে পারে</strong> — যাওয়ার আগে নিজের ইউনিয়নের কেন্দ্রে সেবাটি চালু আছে কি না জেনে নিন।</p>\n<h2>UDC থেকে পাওয়া প্রধান সরকারি সেবা</h2>\n<ul>\n<li><strong>জন্ম ও মৃত্যু নিবন্ধন:</strong> নতুন জন্ম/মৃত্যু নিবন্ধনের অনলাইন আবেদন ও সনদ সংগ্রহে সহায়তা।</li>\n<li><strong>নাগরিক ও অন্যান্য সনদ:</strong> নাগরিকত্ব, ওয়ারিশ, চারিত্রিক, আয়সহ বিভিন্ন সনদের আবেদন ও প্রিন্টে সহায়তা। বিস্তারিত: <a href=\"/blogs/nagorik-sonod-charitrik-sonod-pawar-niyom/\">নাগরিক ও চারিত্রিক সনদ পাওয়ার নিয়ম</a>।</li>\n<li><strong>সরকারি ফরম ও পরীক্ষার ফলাফল:</strong> বিভিন্ন সরকারি ফরম ডাউনলোড-পূরণ, পাবলিক পরীক্ষার ফলাফল দেখা ও প্রিন্ট।</li>\n<li><strong>ভর্তি ও চাকরির আবেদন:</strong> শিক্ষাপ্রতিষ্ঠান/বিশ্ববিদ্যালয়ে অনলাইন ভর্তির আবেদন এবং সরকারি চাকরির অনলাইন আবেদন ফরম পূরণে সহায়তা।</li>\n<li><strong>ভূমি সংক্রান্ত তথ্য ও আবেদন:</strong> ই-পর্চা (খতিয়ান) ও ই-নামজারির আবেদন/তথ্যে সহায়তা — তবে চূড়ান্ত সিদ্ধান্ত ও শুনানি সংশ্লিষ্ট ভূমি অফিসের। ভূমি সেবায় সমস্যা হলে দেখুন: <a href=\"/blogs/bhumi-seba-hotline-obhijog-niyom/\">ভূমি সেবা হটলাইন ও অভিযোগের নিয়ম</a>।</li>\n<li><strong>পাসপোর্ট ও ভিসা আবেদনে সহায়তা:</strong> অনলাইন ফরম পূরণ ও আবেদনের অবস্থা যাচাইয়ে সহায়তা — পাসপোর্ট ইস্যু ও যাচাই পাসপোর্ট অফিসের কাজ।</li>\n<li><strong>ভাতা ও সামাজিক নিরাপত্তা:</strong> ভাতা সংক্রান্ত অনলাইন আবেদন/তথ্য হালনাগাদে সহায়তা — উপকারভোগী নির্বাচন ও অনুমোদন সংশ্লিষ্ট কর্তৃপক্ষের।</li>\n</ul>\n<h2>বাণিজ্যিক ও তথ্যসেবা</h2>\n<ul>\n<li><strong>মোবাইল ব্যাংকিং ও বিল:</strong> অনেক কেন্দ্রে মোবাইল ব্যাংকিং লেনদেন, বিদ্যুৎ বিল পরিশোধ ও ফ্লেক্সিলোডের সুবিধা থাকে।</li>\n<li><strong>কম্পিউটার সেবা:</strong> কম্পোজ, প্রিন্ট, ফটোকপি, স্ক্যান, লেমিনেটিং, ছবি তোলা ও ই-মেইল/ইন্টারনেট ব্যবহার।</li>\n<li><strong>কম্পিউটার প্রশিক্ষণ:</strong> অনেক কেন্দ্রে স্থানীয় যুবকদের জন্য মৌলিক কম্পিউটার প্রশিক্ষণ দেওয়া হয়।</li>\n<li><strong>জীবন-জীবিকা তথ্য:</strong> কৃষি, স্বাস্থ্য, শিক্ষা, আইন ও মানবাধিকার সংক্রান্ত তথ্যসেবা; কিছু কেন্দ্রে কৃষি পরামর্শ বা টেলিমেডিসিনের সুযোগও থাকতে পারে।</li>\n<li><strong>এজেন্ট ব্যাংকিং ও বীমা:</strong> কিছু কেন্দ্রে নির্দিষ্ট ব্যাংকের এজেন্ট ব্যাংকিং (রেমিট্যান্স, জমা-উত্তোলন) ও জীবন বীমার প্রিমিয়াম জমার সুবিধা থাকে — কেন্দ্রভেদে ভিন্ন।</li>\n</ul>\n<h2>কোন সেবা UDC-তে হবে না, অফিসে যেতে হবে</h2>\n<ul>\n<li>যেসব সেবায় <strong>সরাসরি যাচাই, শুনানি বা কর্মকর্তার সিদ্ধান্ত</strong> লাগে — যেমন নামজারির শুনানি, ভাতার উপকারভোগী অনুমোদন, পাসপোর্টের বায়োমেট্রিক — সেগুলোর চূড়ান্ত ধাপ সংশ্লিষ্ট অফিসেই হয়; UDC আবেদন ও তথ্যে সহায়তা করতে পারে মাত্র।</li>\n<li>জাতীয় পরিচয়পত্রের নিবন্ধন/সংশোধনের চূড়ান্ত কাজ নির্বাচন অফিসের; UDC থেকে তথ্য বা অনলাইন আবেদনে সহায়তা পাওয়া যেতে পারে।</li>\n<li>কোনো সেবা নিয়ে সন্দেহ থাকলে আগে সংশ্লিষ্ট অফিসের নাগরিক সনদ (সিটিজেন চার্টার) দেখে নিন — সেখানে সেবা, প্রয়োজনীয় কাগজ ও নির্ধারিত ফি উল্লেখ থাকে।</li>\n</ul>\n<h2>ফি নিয়ে যা জানা জরুরি</h2>\n<ul>\n<li>UDC উদ্যোক্তা সরকারি কর্মচারী নন; কেন্দ্র চালানোর খরচ মেটাতে সেবার জন্য <strong>সার্ভিস চার্জ</strong> নেওয়া হয়। এর বাইরে সরকারি ফি থাকলে তা আলাদা — দুটো মিলিয়ে মোট কত, কাজ শুরুর আগেই জেনে নিন।</li>\n<li>এই গাইডে কোনো নির্দিষ্ট ফির অঙ্ক বলা হয়নি, কারণ সার্ভিস চার্জ সেবা ও কেন্দ্রভেদে ভিন্ন হতে পারে। সরকারি ফি যাচাই করুন সংশ্লিষ্ট সেবার অফিসিয়াল পোর্টাল বা নাগরিক সনদে।</li>\n<li>টাকা দিলে <strong>রসিদ</strong> নিন; অনলাইন আবেদন হলে আবেদনের কপি/ট্র্যাকিং নম্বর নিজের কাছে রাখুন।</li>\n<li>কেউ PIN/OTP চাইলে দেবেন না — আবেদনের জন্য OTP লাগলে তা নিজে দেখে নিজেই বসান বা উদ্যোক্তার সামনে নিজে টাইপ করুন।</li>\n</ul>\n<h2>অভিযোগের উপায়</h2>\n<ul>\n<li>প্রথমে কেন্দ্রের উদ্যোক্তার কাছে সমস্যাটি জানান; সমাধান না হলে <strong>ইউনিয়ন পরিষদের চেয়ারম্যান/সচিবের</strong> কাছে অভিযোগ করুন।</li>\n<li>গুরুতর অনিয়ম বা অতিরিক্ত টাকা দাবির ক্ষেত্রে <strong>উপজেলা নির্বাহী অফিসারের (UNO)</strong> দপ্তরে লিখিত অভিযোগ করা যায়; রসিদ ও আবেদনের কপি সঙ্গে রাখুন।</li>\n<li>সরকারি সেবা সংক্রান্ত তথ্য ও অভিযোগের জন্য জাতীয় তথ্য সেবা <strong>৩৩৩</strong>-এ কল করা যায়। জরুরি প্রয়োজনে: <a href=\"/blogs/jatiyo-joruri-seba-999-333-niyom/\">জাতীয় জরুরি সেবা ৯৯৯ ও ৩৩৩ ব্যবহারের নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. UDC থেকে কী কী সেবা পাওয়া যায়?</summary><p>জন্ম-মৃত্যু নিবন্ধন, নাগরিকসহ বিভিন্ন সনদ, সরকারি ফরম, পরীক্ষার ফলাফল, ভর্তি ও চাকরির অনলাইন আবেদন, ই-পর্চা/ই-নামজারিতে সহায়তা, মোবাইল ব্যাংকিং, প্রিন্ট-ফটোকপি-স্ক্যান, কম্পিউটার প্রশিক্ষণসহ নানা সরকারি-বাণিজ্যিক সেবা। তবে সব কেন্দ্রে সব সেবা নাও থাকতে পারে।</p></details>\n<details><summary>২. UDC-তে সেবা নিতে কি টাকা লাগে?</summary><p>উদ্যোক্তা সেবার জন্য সার্ভিস চার্জ নেন; সরকারি ফি থাকলে তা আলাদা। মোট কত লাগবে কাজ শুরুর আগেই জেনে নিন এবং রসিদ সংগ্রহ করুন। নির্দিষ্ট অঙ্ক সেবা ও কেন্দ্রভেদে ভিন্ন হতে পারে।</p></details>\n<details><summary>৩. জন্ম নিবন্ধন কি UDC থেকেই করা যায়?</summary><p>অনলাইন আবেদন ও সনদ সংগ্রহে UDC সহায়তা করে। আবেদনের অনুমোদন ও সনদ ইস্যু সংশ্লিষ্ট নিবন্ধন কর্তৃপক্ষের (ইউনিয়ন পরিষদ) কাজ।</p></details>\n<details><summary>৪. সব UDC-তে কি এজেন্ট ব্যাংকিং থাকে?</summary><p>না। এজেন্ট ব্যাংকিং, বীমা বা টেলিমেডিসিনের মতো সেবা কিছু কেন্দ্রে থাকে, সব কেন্দ্রে নয়। যাওয়ার আগে নিজের ইউনিয়নের কেন্দ্রে খোঁজ নিন।</p></details>\n<details><summary>৫. অতিরিক্ত টাকা চাইলে কোথায় অভিযোগ করব?</summary><p>প্রথমে ইউনিয়ন পরিষদের চেয়ারম্যান/সচিবের কাছে, সমাধান না হলে উপজেলা নির্বাহী অফিসারের দপ্তরে লিখিত অভিযোগ করুন। জাতীয় তথ্য সেবা ৩৩৩-এ কল করেও তথ্য ও অভিযোগ জানানো যায়। রসিদ ও আবেদনের কপি প্রমাণ হিসেবে রাখুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/nagorik-sonod-charitrik-sonod-pawar-niyom/\">নাগরিক ও চারিত্রিক সনদ পাওয়ার নিয়ম</a></li><li><a href=\"/blogs/jatiyo-joruri-seba-999-333-niyom/\">জাতীয় জরুরি সেবা ৯৯৯ ও ৩৩৩ ব্যবহারের নিয়ম</a></li><li><a href=\"/blogs/bhumi-seba-hotline-obhijog-niyom/\">ভূমি সেবা হটলাইন ও অভিযোগের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: ইউনিয়ন পরিষদের অফিসিয়াল ওয়েবসাইটে প্রকাশিত ডিজিটাল সেন্টারের সেবার তালিকা — <a href=\"https://dhanshalikup.noakhali.gov.bd/pages/static-pages/6990cf2535ce18e1c0719a52\">ধানশালিক ইউনিয়ন: কি কি সেবা পাবেন</a> (হালনাগাদ ২২ নভেম্বর ২০২৫) এবং অন্যান্য ইউনিয়ন পরিষদের (.gov.bd) সেবা পাতা; যাচাই করা হয়েছে ২২ ডিসেম্বর ২০২৬। সেবার availability ও সার্ভিস চার্জ কেন্দ্রভেদে ভিন্ন হতে পারে — নিজের ইউনিয়নের কেন্দ্র ও সংশ্লিষ্ট অফিসের নাগরিক সনদই চূড়ান্ত।</em></p>\n", "cover_image": "blogs/uploads/120-udc-seba-cover.webp", "cover_alt": "ইউনিয়ন ডিজিটাল সেন্টারের সেবা গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "ইউনিয়ন ডিজিটাল সেন্টার (UDC) সেবার তালিকা | Repdoc", "meta_desc": "ইউনিয়ন ডিজিটাল সেন্টার (UDC) থেকে পাওয়া সরকারি ও বাণিজ্যিক সেবার তালিকা, কোন সেবা অফিসে যেতে হয়, সার্ভিস চার্জ ও অভিযোগের উপায় জানুন।", "official_topic": "prottoyon", "related_tool_label": "", "related_tool_url": "", "tags": "UDC, ইউনিয়ন ডিজিটাল সেন্টার, ডিজিটাল সেন্টার, ইউনিয়ন পরিষদ, সরকারি সেবা", "related": ["nagorik-sonod-charitrik-sonod-pawar-niyom", "jatiyo-joruri-seba-999-333-niyom", "bhumi-seba-hotline-obhijog-niyom"]}]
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
