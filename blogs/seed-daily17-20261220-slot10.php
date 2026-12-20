<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 10:00 jonmo english copy 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot10') { http_response_code(404); exit('Not found'); }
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
[{"slug": "jonmo-nibondhon-bangla-english-copy-niyom", "title": "জন্ম নিবন্ধনের বাংলা-ইংরেজি কপি তোলা ও অনলাইন যাচাইয়ের নিয়ম", "excerpt": "জন্ম নিবন্ধনের ইংরেজি কপি কখন পুনর্মুদ্রণে মেলে আর কখন সংশোধন লাগে, everify-তে যাচাই, কপি তোলার কার্যালয় ও ফি — অফিসিয়াল সূত্র যাচাই করে গাইড।", "content_html": "<p>পাসপোর্ট, স্কুল-কলেজে ভর্তি, বিদেশে পড়াশোনা বা চাকরির আবেদনে অনেক সময় <strong>জন্ম নিবন্ধনের ইংরেজি কপি</strong> চাওয়া হয়। বর্তমান জন্ম নিবন্ধন সনদ সাধারণত বাংলা ও ইংরেজি দুই ভাষাতেই ছাপা হয় — তাই বেশিরভাগ ক্ষেত্রে আলাদা “ইংরেজি সনদ” নয়, দরকার হয় সনদের <strong>পুনর্মুদ্রণ/নকল কপি</strong>। আর নিবন্ধনে ইংরেজি তথ্য ফাঁকা থাকলে বা বানান ভুল থাকলে আগে <strong>তথ্য সংশোধন</strong> করতে হয়। এই গাইডে কোন অবস্থায় কোনটা লাগবে, অনলাইনে যাচাই, কপি তোলার জায়গা ও ফি — রেজিস্ট্রার জেনারেলের কার্যালয় (orgbdr.gov.bd) ও BDRIS (bdris.gov.bd) যাচাই করে সাজানো হয়েছে।</p>\n<h2>আগে বুঝুন: আপনার কেস কোনটা</h2>\n<ul>\n<li><strong>সনদে ইংরেজি নাম-ঠিকানা আছে ও বানান ঠিক:</strong> নতুন আবেদন লাগবে না, নিবন্ধক কার্যালয় থেকে বাংলা-ইংরেজিসহ সনদের নকল/পুনর্মুদ্রণ কপি তুললেই হবে।</li>\n<li><strong>ইংরেজি অংশ ফাঁকা (পুরোনো শুধু-বাংলা নিবন্ধন):</strong> ইংরেজি তথ্য যোগ করা সংশোধন হিসেবে গণ্য হয় — সংশোধনের আবেদন করতে হবে।</li>\n<li><strong>ইংরেজি বানান পাসপোর্ট/সার্টিফিকেটের সঙ্গে মেলে না:</strong> নাম/পিতা-মাতার নামের বানান সংশোধনের আবেদন লাগবে; প্রমাণ হিসেবে যে কাগজের বানান অনুসরণ করবেন (যেমন SSC সার্টিফিকেট, NID বা পাসপোর্ট) সেটি সঙ্গে রাখুন।</li>\n<li><strong>জন্মতারিখও ভুল:</strong> একই আবেদনে জন্মতারিখ সংশোধনও করে নিন, নইলে ফি ও সময় দুটোই বেশি লাগবে।</li>\n</ul>\n<h2>ধাপ ১: অনলাইনে যাচাই করে ইংরেজি অংশ দেখুন</h2>\n<ol>\n<li>ব্রাউজারে <strong>everify.bdris.gov.bd</strong> খুলুন — এটি রেজিস্ট্রার জেনারেলের কার্যালয়ের জন্ম নিবন্ধন যাচাই সেবা, লগইন লাগে না।</li>\n<li>সনদের <strong>১৭ সংখ্যার নিবন্ধন নম্বর</strong> ও <strong>জন্মতারিখ</strong> (YYYY-MM-DD ফরম্যাটে) ইংরেজি সংখ্যায় লিখে ক্যাপচা দিয়ে সার্চ করুন।</li>\n<li>ফলাফলে নিজের নাম, পিতা-মাতার নাম ও ঠিকানার ইংরেজি অংশ মন দিয়ে পড়ুন — আছে কি না, থাকলে বানান ঠিক কি না। এই যাচাই-ই ঠিক করে দেবে পুনর্মুদ্রণ লাগবে নাকি সংশোধন।</li>\n<li>রেকর্ড না মিললে নম্বর ও তারিখ আবার মিলিয়ে দেখুন; নম্বর ১৭ সংখ্যার কম বা পুরোনো হাতে-লেখা হলে নিবন্ধক কার্যালয়ে যোগাযোগ করুন। বিস্তারিত: <a href=\"/blogs/jonmo-nibondhon-jachai-guide/\">জন্ম নিবন্ধন অনলাইনে যাচাই করার নিয়ম</a>।</li>\n</ol>\n<p>মনে রাখুন: everify-র ফলাফল যাচাইয়ের জন্য — সিল-স্বাক্ষরযুক্ত সনদের বিকল্প নয়। অফিস/দূতাবাসে জমা দেওয়ার কপি নিবন্ধক কার্যালয় থেকেই নিতে হয়; নিজে PDF ডাউনলোড করে সই-সিলসহ সনদ পাওয়ার সাধারণ অপশন BDRIS-এ নেই।</p>\n<h2>ধাপ ২: কপি তোলা (ইংরেজি তথ্য ঠিক থাকলে)</h2>\n<ul>\n<li>যে কার্যালয়ে নিবন্ধন হয়েছিল — ইউনিয়ন পরিষদ, পৌরসভা বা সিটি কর্পোরেশনের ওয়ার্ড কার্যালয় — সেখানেই সনদের নকল/পুনর্মুদ্রণ চাইতে হয়।</li>\n<li>সঙ্গে রাখুন: ১৭ সংখ্যার নিবন্ধন নম্বর (পুরোনো সনদ থাকলে সেটি), আবেদনকারীর পরিচয়পত্র; শিশুর ক্ষেত্রে পিতা-মাতার পরিচয়পত্রও লাগতে পারে — কার্যালয়ভেদে চাহিদা বদলাতে পারে, যাওয়ার আগে জেনে নিন।</li>\n<li>সনদ হারিয়ে গেলে একই পুনর্মুদ্রণের পথ — দেখুন <a href=\"/blogs/jonmo-nibondhon-hariye-guide/\">জন্ম নিবন্ধন হারিয়ে গেলে করণীয়</a>। নতুন নিবন্ধনের নিয়ম: <a href=\"/blogs/jonmo-nibondhon-abedon-guide/\">জন্ম নিবন্ধন আবেদনের গাইড</a>।</li>\n</ul>\n<h2>ধাপ ৩: ইংরেজি যোগ/বানান সংশোধন (তথ্য ফাঁকা বা ভুল হলে)</h2>\n<ol>\n<li><strong>bdris.gov.bd</strong>-তে জন্ম নিবন্ধন তথ্য সংশোধনের আবেদন খুলুন (রেজিস্ট্রার জেনারেলের কার্যালয়ের ই-সেবা তালিকাতেও আবেদন, যাচাই ও সংশোধনের লিংক আছে)।</li>\n<li>নিবন্ধন নম্বর ও জন্মতারিখ দিয়ে রেকর্ড খুলে ইংরেজি ঘরগুলো পূরণ করুন — নামের বানান আগে থেকে ঠিক করে নিন, যেন পাসপোর্ট/সার্টিফিকেটের সঙ্গে মেলে। পাসপোর্টের আবেদনে বানানের মিল জরুরি: <a href=\"/blogs/e-passport-online-abedon-guide/\">ই-পাসপোর্ট অনলাইন আবেদনের নিয়ম</a>।</li>\n<li>সংশোধনের কারণ লিখে প্রমাণপত্র যুক্ত করুন, আবেদন সাবমিট করে আবেদনের তথ্য/আইডি সংরক্ষণ করুন এবং প্রয়োজনে ছাপানো আবেদন ও প্রমাণপত্র নিবন্ধক কার্যালয়ে জমা দিন।</li>\n<li>আবেদনের বর্তমান অবস্থা BDRIS থেকে দেখুন; অনুমোদনের পর কার্যালয় থেকে বাংলা-ইংরেজি সনদ সংগ্রহ করুন। সংশোধনের সাধারণ নিয়ম: <a href=\"/blogs/jonmo-nibondhon-songshodhon-guide/\">জন্ম নিবন্ধন সংশোধনের গাইড</a>।</li>\n</ol>\n<h2>ফি কত</h2>\n<p>প্রকাশিত হার অনুযায়ী: বাংলা ও ইংরেজি উভয় ভাষায় সনদের নকল <strong>৫০ টাকা</strong>; জন্মতারিখ ছাড়া অন্য তথ্য সংশোধন (ইংরেজি যোগ/বানানসহ) <strong>৫০ টাকা</strong>; জন্মতারিখ সংশোধন <strong>১০০ টাকা</strong>। সংশোধন অনুমোদনের পরের সনদ সাধারণত বিনা ফিতে দেওয়া হয়। ফি-এর হালনাগাদ হার রেজিস্ট্রার জেনারেলের কার্যালয়ের কাগজপত্র ও ফি-সংক্রান্ত নোটিশে দেখে নিন এবং টাকা দেওয়ার সময় রসিদ চেয়ে নিন — নির্ধারিত হারের বেশি চাইলে কারণ জানতে চান।</p>\n<h2>সতর্কতা</h2>\n<ul>\n<li>নিবন্ধন নম্বর ও জন্মতারিখ অচেনা অ্যাপ/সাইটে দেবেন না — এই দুটি দিয়েই রেকর্ড দেখা যায়। যাচাই শুধু everify.bdris.gov.bd-তে করুন।</li>\n<li>Repdoc বা সরকারি কার্যালয়ের কেউ আপনার PIN বা OTP চাইবে না — কেউ চাইলে দেবেন না।</li>\n<li>Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করা যায়; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ইংরেজি জন্ম নিবন্ধন সনদ কি আলাদাভাবে হয়?</summary><p>বর্তমান সনদ বাংলা ও ইংরেজি দুই ভাষাতেই ছাপা হয়। ইংরেজি তথ্য নিবন্ধনে থাকলে নকল/পুনর্মুদ্রণ কপি তুললেই ইংরেজিসহ সনদ পাবেন; ইংরেজি ফাঁকা থাকলে আগে সংশোধনের মাধ্যমে যোগ করতে হবে।</p></details>\n<details><summary>২. অনলাইনে কি সনদের PDF ডাউনলোড করা যায়?</summary><p>everify.bdris.gov.bd-তে রেকর্ড যাচাই করা যায়, কিন্তু সিল-স্বাক্ষরযুক্ত সনদ নিজে PDF হিসেবে নামানোর সাধারণ অপশন নেই — কপি নিবন্ধক কার্যালয় থেকে নিতে হয়।</p></details>\n<details><summary>৩. ইংরেজি কপির ফি কত?</summary><p>প্রকাশিত হার অনুযায়ী বাংলা-ইংরেজি সনদের নকল ৫০ টাকা। ইংরেজি যোগ বা বানান সংশোধন লাগলে ফি ৫০ টাকা, জন্মতারিখও বদলালে ১০০ টাকা। হালনাগাদ হার অফিসিয়াল নোটিশে যাচাই করে রসিদ নিন।</p></details>\n<details><summary>৪. কোন কার্যালয় থেকে কপি তুলব?</summary><p>যে নিবন্ধক কার্যালয়ে নিবন্ধন হয়েছিল — ইউনিয়ন পরিষদ, পৌরসভা বা সিটি কর্পোরেশনের ওয়ার্ড কার্যালয় — সেখান থেকে। নিবন্ধন নম্বর ও পরিচয়পত্র সঙ্গে রাখুন।</p></details>\n<details><summary>৫. ইংরেজি বানান পাসপোর্টের সঙ্গে না মিললে কী করব?</summary><p>তথ্য সংশোধনের আবেদন করে বানান ঠিক করুন; প্রমাণ হিসেবে পাসপোর্ট/SSC সার্টিফিকেট/NID-এর বানান দেখান। অনুমোদনের পর সংশোধিত সনদ কার্যালয় থেকে সংগ্রহ করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/jonmo-nibondhon-abedon-guide/\">জন্ম নিবন্ধন আবেদনের গাইড</a></li><li><a href=\"/blogs/jonmo-nibondhon-jachai-guide/\">জন্ম নিবন্ধন অনলাইনে যাচাই করার নিয়ম</a></li><li><a href=\"/blogs/jonmo-nibondhon-hariye-guide/\">জন্ম নিবন্ধন হারিয়ে গেলে করণীয়</a></li><li><a href=\"/blogs/e-passport-online-abedon-guide/\">ই-পাসপোর্ট অনলাইন আবেদনের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: রেজিস্ট্রার জেনারেলের কার্যালয়, জন্ম ও মৃত্যু নিবন্ধন — <a href=\"https://orgbdr.gov.bd\">orgbdr.gov.bd</a> (ই-সেবা: আবেদন, যাচাইকরণ, সংশোধন) ও কাগজপত্র-ফি নোটিশ; <a href=\"https://bdris.gov.bd\">bdris.gov.bd</a> ও <a href=\"https://everify.bdris.gov.bd\">everify.bdris.gov.bd</a>; যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬। ফি ও প্রক্রিয়া কর্তৃপক্ষের সিদ্ধান্তে বদলাতে পারে।</em></p>\n", "cover_image": "blogs/uploads/86-jonmo-english-copy-cover.webp", "cover_alt": "জন্ম নিবন্ধন ইংরেজি কপির গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "জন্ম নিবন্ধন ইংরেজি কপি ও অনলাইন যাচাই | Repdoc", "meta_desc": "জন্ম নিবন্ধনের বাংলা-ইংরেজি কপি তোলার নিয়ম, everify.bdris.gov.bd-তে যাচাই, ইংরেজি বানান সংশোধন ও ফি — ধাপে ধাপে জানুন।", "official_topic": "birth-registration", "related_tool_label": "", "related_tool_url": "", "tags": "জন্ম নিবন্ধন, ইংরেজি কপি, জন্ম সনদ, BDRIS, everify", "related": ["jonmo-nibondhon-abedon-guide", "jonmo-nibondhon-jachai-guide", "jonmo-nibondhon-hariye-guide", "e-passport-online-abedon-guide"]}]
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
