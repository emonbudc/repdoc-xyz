<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 19:00 mohorana masala 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot19') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['islamic-masala']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category islamic-masala id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "mohorana-porishodh-masala-niyom", "title": "মোহরানা পরিশোধের মাসয়ালা ও স্ত্রীর হক", "excerpt": "মোহরানা স্ত্রীর হক — অঙ্ক নির্ধারণে সুন্নাহর নির্দেশনা, নগদ ও বাকি অংশ, কিস্তি, মাফের শর্ত ও কাবিননামায় লেখার নিয়ম কুরআন-হাদিসের রেফারেন্সসহ।", "content_html": "<p>মোহরানা (দেনমোহর) বিয়ের আনুষ্ঠানিকতা বা লোকদেখানো অঙ্ক নয় — এটি <strong>স্ত্রীর নিজের হক ও সম্পদ</strong>, যা স্বামীকে পরিশোধ করতেই হয়। অনেক পরিবারে অঙ্ক বড় করে কাবিননামায় লিখে রাখা হয়, কিন্তু পরিশোধের কথা ওঠে না; আবার কোথাও স্ত্রীকে চাপ দিয়ে মাফ করিয়ে নেওয়া হয়। এই গাইডে মোহরানা কার হক, অঙ্ক নির্ধারণে সুন্নাহর নির্দেশনা, নগদ ও বাকি অংশ, কিস্তিতে পরিশোধ, মাফের শর্ত এবং কাবিননামায় লেখার নিয়ম কুরআন-হাদিসের রেফারেন্সসহ সাজানো হয়েছে। কাবিননামার কপি তোলার নিয়ম দেখুন: <a href=\"/blogs/bibaho-nibondhon-kabinnama-copy-tolar-niyom/\">বিবাহ নিবন্ধন ও কাবিননামার কপি তোলার নিয়ম</a>।</p>\n<h2>মোহরানা স্ত্রীর হক — কুরআনের নির্দেশ</h2>\n<ul>\n<li>আল্লাহ বলেন: <strong>\"তোমরা নারীদের তাদের মোহরানা খুশিমনে (হক হিসেবে) দিয়ে দাও। তবে তারা যদি নিজেরা সন্তুষ্টচিত্তে এর কিছু অংশ তোমাদের জন্য ছেড়ে দেয়, তাহলে তা তৃপ্তির সঙ্গে ভোগ করো\"</strong> (সূরা আন-নিসা ৪:৪)।</li>\n<li>মোহরকে কুরআনে <strong>ফরিদা</strong> অর্থাৎ নির্ধারিত কর্তব্য বলা হয়েছে (সূরা আন-নিসা ৪:২৪)। একই আয়াতে আছে, মোহর নির্ধারণের পর দুই পক্ষ পারস্পরিক সম্মতিতে কিছু ঠিক করলে তাতে দোষ নেই।</li>\n<li>মোহর স্ত্রীর নিজের সম্পদ — বাবা-মা, অভিভাবক বা স্বামীর পরিবারের কেউ তা নিজের মনে করে নিতে পারে না। স্ত্রী নিজে চাইলে তা থেকে কাউকে দিতে পারেন, সেটি তাঁর সিদ্ধান্ত।</li>\n<li>স্বামী-স্ত্রীর মিলনের আগে তালাক হয়ে গেলে নির্ধারিত মোহরের <strong>অর্ধেক</strong> দেওয়ার কথা কুরআনে আছে, যদি না স্ত্রী তা ছেড়ে দেন (সূরা আল-বাকারা ২:২৩৭)। এমন পরিস্থিতিতে বিস্তারিত জানতে নির্ভরযোগ্য আলেমের পরামর্শ নিন।</li>\n</ul>\n<h2>অঙ্ক নির্ধারণে সুন্নাহর নির্দেশনা</h2>\n<ul>\n<li>রাসূলুল্লাহ ﷺ বলেছেন: <strong>\"সর্বোত্তম বিয়ে হলো যা সবচেয়ে সহজ (কম খরচে সম্পন্ন হয়)\"</strong> (আবু দাউদ ২১১৭)।</li>\n<li>উমর (রা.) বলেছেন: নারীদের মোহরানায় <strong>বাড়াবাড়ি করো না</strong>; তা যদি দুনিয়ায় সম্মানের বা আল্লাহর কাছে তাকওয়ার বিষয় হতো, রাসূলুল্লাহ ﷺ-ই এর সবচেয়ে বেশি হকদার হতেন — অথচ তিনি তাঁর স্ত্রীদের বা কন্যাদের মোহর বারো উকিয়ার বেশি দেননি (তিরমিযী ১১১৪)।</li>\n<li>ব্যবহারিক শিক্ষা: অঙ্ক এমন রাখুন যা <strong>স্বামীর সাধ্যের মধ্যে সত্যিই পরিশোধযোগ্য</strong>। পরিশোধের ইচ্ছা ছাড়া বড় অঙ্ক লিখে রাখা স্ত্রীর হক আদায় নয়, বরং ঋণের বোঝা ঝুলিয়ে রাখা।</li>\n<li>অঙ্ক নির্ধারণে কনের মতামতকে গুরুত্ব দিন — মোহর তাঁরই হক।</li>\n</ul>\n<h2>নগদ ও বাকি অংশ</h2>\n<p>কাবিননামায় মোহরানার দুটি অংশ লেখা থাকে:</p>\n<ul>\n<li><strong>প্রদেয় (নগদ) অংশ:</strong> বিয়ের সময় বা স্ত্রী চাইলে পরিশোধের অংশ। বিয়ের সময় কিছু পরিশোধ করা হলে তা কাবিননামায় উল্লেখ থাকতে হবে।</li>\n<li><strong>বাকি (স্থগিত) অংশ:</strong> পরে পরিশোধের জন্য রাখা অংশ। এটি মাফ হয়ে যায় না — স্বামীর ওপর ঋণ হিসেবে থেকে যায়; তালাক বা স্বামীর মৃত্যু হলে তা তৎক্ষণাৎ পরিশোধযোগ্য পাওনায় পরিণত হয়।</li>\n<li>বাংলাদেশের <strong>মুসলিম পারিবারিক আইন অধ্যাদেশ, ১৯৬১-এর ১০ ধারা</strong> অনুযায়ী, কাবিননামা বা বিয়ের চুক্তিতে মোহর পরিশোধের ধরন উল্লেখ না থাকলে পুরো মোহর <strong>চাওয়ামাত্র পরিশোধযোগ্য</strong> বলে ধরা হয়।</li>\n<li>টাকার বদলে গয়না বা সম্পত্তি মোহর হিসেবে দিলে তার বিবরণ ও মূল্য কাবিননামায় স্পষ্ট লিখতে হবে, যাতে পরে বিরোধ না হয়।</li>\n</ul>\n<h2>পরিশোধের সময় ও কিস্তি</h2>\n<ol>\n<li>সবচেয়ে উত্তম হলো বিয়ের সময়ই পুরো মোহর বা অন্তত প্রদেয় অংশ পরিশোধ করে দেওয়া।</li>\n<li>একবারে সম্ভব না হলে <strong>স্ত্রীর সম্মতিতে কিস্তির ব্যবস্থা</strong> করা যায় — কিস্তির অঙ্ক ও সময় লিখিতভাবে ঠিক করে রাখা ভালো, যাতে হিসাব পরিষ্কার থাকে।</li>\n<li>স্ত্রী দাবি করলে প্রদেয় অংশ পরিশোধে অযথা দেরি করা উচিত নয়; অপরিশোধিত মোহর স্বামীর ওপর ঋণ হিসেবে থেকে যায়।</li>\n<li>পরিশোধের প্রমাণ (রসিদ, ব্যাংক/মোবাইল ব্যাংকিংয়ের রেকর্ড) সংরক্ষণ করুন — দুই পক্ষের জন্যই এটি সুরক্ষা।</li>\n</ol>\n<h2>মাফ চাওয়া যাবে কি না</h2>\n<ul>\n<li>কুরআন ৪:৪ অনুযায়ী মোহরের অংশ ছেড়ে দেওয়ার সিদ্ধান্ত <strong>শুধু স্ত্রীর নিজের, নিজের সন্তুষ্টিতে</strong> হতে হবে।</li>\n<li>বিয়ের আসরে বা পরিবারের চাপে, লোকলজ্জায় বা সম্পর্ক নষ্টের ভয়ে মাফ করিয়ে নেওয়া এই আয়াতের চেতনার পরিপন্থী — এমন মাফ নৈতিকভাবে গ্রহণযোগ্য নয়।</li>\n<li>স্বামীর কর্তব্য হলো পরিশোধের নিয়ত ও চেষ্টা রাখা; মাফ পাওয়ার আশায় অঙ্ক বড় করে লিখে রাখা ঠিক নয়।</li>\n<li>স্ত্রী নিজে থেকে খুশিমনে কিছু ছেড়ে দিলে তা গ্রহণ করা জায়েজ (সূরা আন-নিসা ৪:৪)।</li>\n</ul>\n<h2>কাবিননামায় যা খেয়াল করবেন</h2>\n<ul>\n<li>মোট মোহরের অঙ্ক <strong>অঙ্কে ও কথায়</strong> মিলিয়ে লিখুন; নগদ ও বাকি অংশ আলাদা করে উল্লেখ করুন।</li>\n<li>বিয়ের সময় পরিশোধিত অংশ থাকলে তা স্পষ্ট লিখুন — পরে \"দেওয়া হয়েছে\" বলে দাবি করলেও লিখিত প্রমাণ না থাকলে বিরোধ হয়।</li>\n<li>গয়না/সম্পত্তি মোহরের অংশ হলে বিবরণ ও সম্মত মূল্য লিখুন।</li>\n<li>নিবন্ধিত কাবিননামার কপি দুই পক্ষের কাছেই সংরক্ষণ করুন। সন্তানের আকিকা ও নাম রাখার মাসয়ালা দেখুন: <a href=\"/blogs/akika-korbani-nam-rakhar-niyom-masala/\">আকিকা ও নাম রাখার নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. মোহরানা কার হক?</summary><p>স্ত্রীর নিজের হক ও সম্পদ। আল্লাহ নারীদের মোহরানা খুশিমনে দিয়ে দিতে বলেছেন (সূরা আন-নিসা ৪:৪) এবং মোহরকে নির্ধারিত কর্তব্য বলেছেন (৪:২৪)।</p></details>\n<details><summary>২. মোহরানার অঙ্ক কত হওয়া উচিত?</summary><p>নির্দিষ্ট অঙ্ক বাধ্যতামূলক নয়; সুন্নাহর নির্দেশনা হলো সহজ ও সাধ্যের মধ্যে রাখা (আবু দাউদ ২১১৭) এবং বাড়াবাড়ি না করা (তিরমিযী ১১১৪)। পরিশোধযোগ্য অঙ্কই উত্তম।</p></details>\n<details><summary>৩. কিস্তিতে মোহর পরিশোধ করা যাবে কি?</summary><p>স্ত্রীর সম্মতিতে কিস্তির ব্যবস্থা করা যায়। কিস্তির অঙ্ক ও সময় লিখিতভাবে ঠিক করে পরিশোধের প্রমাণ সংরক্ষণ করা ভালো।</p></details>\n<details><summary>৪. স্ত্রীকে দিয়ে মোহর মাফ করানো যাবে কি?</summary><p>শুধু স্ত্রী নিজে সন্তুষ্টচিত্তে ছেড়ে দিলে তা গ্রহণযোগ্য (সূরা আন-নিসা ৪:৪)। চাপ, লোকলজ্জা বা ভয়ে মাফ করিয়ে নেওয়া ঠিক নয়।</p></details>\n<details><summary>৫. কাবিননামায় পরিশোধের ধরন লেখা না থাকলে কী হবে?</summary><p>মুসলিম পারিবারিক আইন অধ্যাদেশ, ১৯৬১-এর ১০ ধারা অনুযায়ী পুরো মোহর চাওয়ামাত্র পরিশোধযোগ্য বলে ধরা হয়। তাই নগদ ও বাকি অংশ কাবিননামায় স্পষ্ট লেখা জরুরি।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/bibaho-nibondhon-kabinnama-copy-tolar-niyom/\">বিবাহ নিবন্ধন ও কাবিননামার কপি তোলার নিয়ম</a></li><li><a href=\"/blogs/akika-korbani-nam-rakhar-niyom-masala/\">আকিকা ও নাম রাখার নিয়ম</a></li><li><a href=\"/blogs/romjaner-age-jakater-hishab-guide/\">রমজানের আগে যাকাতের হিসাব</a></li><li><a href=\"/blogs/category/islamic-masala/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: সূরা আন-নিসা ৪:৪ ও ৪:২৪, সূরা আল-বাকারা ২:২৩৭, আবু দাউদ ২১১৭, তিরমিযী ১১১৪ (sunnah.com-এ যাচাই করা) এবং মুসলিম পারিবারিক আইন অধ্যাদেশ, ১৯৬১-এর ১০ ধারা (২১ ডিসেম্বর ২০২৬ যাচাই)। এটি সাধারণ তথ্যের জন্য; ব্যক্তিগত পরিস্থিতিতে নির্ভরযোগ্য আলেম ও প্রয়োজনে আইনজীবীর পরামর্শ নিন — এটি ফতোয়া নয়।</em></p>", "cover_image": "blogs/uploads/112-mohorana-cover.webp", "cover_alt": "মোহরানা পরিশোধের মাসয়ালা গাইডের কভার", "cat": "islamic-masala", "status": "published", "featured": 0, "meta_title": "মোহরানা পরিশোধের মাসয়ালা: স্ত্রীর হক | Repdoc", "meta_desc": "মোহরানা কেন স্ত্রীর হক, অঙ্ক নির্ধারণে সুন্নাহর নির্দেশনা, নগদ-বাকি অংশ, কিস্তিতে পরিশোধ, মাফের শর্ত ও কাবিননামায় লেখার নিয়ম জানুন।", "official_topic": "islamic", "related_tool_label": "", "related_tool_url": "", "tags": "মোহরানা, দেনমোহর, স্ত্রীর হক, কাবিননামা, ইসলামিক মাসয়ালা", "related": ["bibaho-nibondhon-kabinnama-copy-tolar-niyom", "akika-korbani-nam-rakhar-niyom-masala", "romjaner-age-jakater-hishab-guide"]}]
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
