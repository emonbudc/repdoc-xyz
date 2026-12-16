<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 10:00 nagorik sonod guide 2026-12-16. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1216-slot10') { http_response_code(404); exit('Not found'); }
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
[{"slug": "nagorik-sonod-charitrik-sonod-pawar-niyom", "title": "নাগরিক সনদ ও চারিত্রিক সনদ — কোথায়, কীভাবে পাবেন, কী কী লাগে", "excerpt": "নাগরিক সনদ ও চারিত্রিক সনদ কোথা থেকে পাবেন, কী কাগজ লাগে, প্রত্যয়ন পোর্টালে অনলাইন আবেদন, ফি ও সময় — ইউনিয়ন পরিষদ, পৌরসভা ও সিটি কর্পোরেশনের নিয়ম ধাপে ধাপে।", "content_html": "<p>চাকরির আবেদন, শিক্ষাপ্রতিষ্ঠানে ভর্তি, পাসপোর্ট, ব্যাংক হিসাব কিংবা ভোটার নিবন্ধন — এসব কাজে প্রায়ই <strong>নাগরিক সনদ</strong> (কোথাও নাগরিকত্ব সনদ বা জাতীয়তা সনদ নামে পরিচিত) আর <strong>চারিত্রিক সনদ</strong> চাওয়া হয়। দুটোই দেন স্থানীয় সরকার প্রতিষ্ঠান: গ্রামে ইউনিয়ন পরিষদের চেয়ারম্যান, শহরে পৌরসভা বা সিটি কর্পোরেশনের ওয়ার্ড কাউন্সিলরের কার্যালয়। কোথা থেকে, কী কাগজে আর কীভাবে এই দুই সনদ পাবেন — এই লেখায় ধাপে ধাপে তা-ই তুলে ধরা হলো।</p>\n<p>এই গাইডে শুধু <strong>সনদ পাওয়ার নিয়ম</strong> (কোথায়, কী কাগজে, কীভাবে) বলা হয়েছে — প্রত্যয়নপত্রের ফরম্যাট বা নমুনা নয়। ফরম্যাট জানতে দেখুন: <a href=\"/blogs/prottoyonpotro-nite-ki-lage/\">প্রত্যয়নপত্র নিতে কী লাগে</a>।</p>\n<h2>এক নজরে</h2>\n<table>\n<thead><tr><th>বিষয়</th><th>নাগরিক সনদ</th><th>চারিত্রিক সনদ</th></tr></thead>\n<tbody>\n<tr><td>কী প্রত্যয়ন করা হয়</td><td>আবেদনকারী ওই এলাকার বাসিন্দা ও বাংলাদেশের নাগরিক</td><td>আবেদনকারীকে স্থানীয় জনপ্রতিনিধি চেনেন এবং তাঁর চরিত্র/আচরণ সম্পর্কে ভালো ধারণা দেন</td></tr>\n<tr><td>কোথা থেকে পাবেন</td><td>ইউনিয়নে ইউপি চেয়ারম্যানের কার্যালয়; পৌরসভা/সিটি কর্পোরেশনে ওয়ার্ড কাউন্সিলরের কার্যালয়</td><td>একই কার্যালয় থেকে</td></tr>\n<tr><td>প্রধান কাগজ</td><td>জাতীয় পরিচয়পত্র (NID) প্রদর্শন; অনেক জায়গায় NID/জন্ম নিবন্ধনের ফটোকপি</td><td>একই</td></tr>\n<tr><td>ফি</td><td>এলাকাভেদে ভিন্ন — অনেক ইউনিয়নে বিনামূল্যে বা নামমাত্র মূল্যে</td><td>একই</td></tr>\n<tr><td>সময়</td><td>ইউপি সিটিজেন চার্টারে &quot;চাহিবামাত্র (অফিস চলাকালীন)&quot;</td><td>একই</td></tr>\n</tbody>\n</table>\n<h2>দুই সনদের পার্থক্য</h2>\n<p>দুটি সনদের বক্তব্য কাছাকাছি হলেও উদ্দেশ্য আলাদা:</p>\n<ul>\n<li><strong>নাগরিক সনদ</strong> দিয়ে প্রত্যয়ন করা হয় যে আবেদনকারী ওই ইউনিয়ন/ওয়ার্ডের বাসিন্দা এবং বাংলাদেশের নাগরিক। কোথাও এটি &quot;নাগরিকত্ব সনদ&quot; বা &quot;জাতীয়তা সনদ&quot; নামেও দেওয়া হয়।</li>\n<li><strong>চারিত্রিক সনদ</strong> দিয়ে স্থানীয় জনপ্রতিনিধি প্রত্যয়ন করেন যে তিনি আবেদনকারীকে ব্যক্তিগতভাবে চেনেন এবং আবেদনকারীর চরিত্র ও আচরণ সম্পর্কে তাঁর জানামতে কোনো আপত্তিকর তথ্য নেই।</li>\n</ul>\n<p>অনেক ইউনিয়ন পরিষদের সিটিজেন চার্টারে &quot;নাগরিক ও চারিত্রিক সনদ&quot; একই সারিতে একই শর্তে দেখানো হয়েছে — অর্থাৎ একই আবেদনে দুটোই মিলতে পারে, আবার কোথাও আলাদা কাগজে দেওয়া হয়। কোন প্রতিষ্ঠান কোন নামে ও কীভাবে দেয়, তা নিজ এলাকার কার্যালয়ে জেনে নেওয়াই ভালো।</p>\n<h2>কোথা থেকে পাবেন</h2>\n<p>আপনি যে এলাকার বাসিন্দা, সেই এলাকার স্থানীয় সরকার প্রতিষ্ঠানই সনদ দেবে:</p>\n<ul>\n<li><strong>গ্রামে:</strong> নিজ ইউনিয়ন পরিষদ কার্যালয়। সিটিজেন চার্টার অনুযায়ী যোগাযোগের ব্যক্তি <strong>ইউপি সচিব</strong>; সনদে স্বাক্ষর করেন চেয়ারম্যান।</li>\n<li><strong>পৌরসভায়:</strong> নিজ ওয়ার্ডের কাউন্সিলরের কার্যালয়।</li>\n<li><strong>সিটি কর্পোরেশনে:</strong> নিজ ওয়ার্ড কাউন্সিলরের কার্যালয় (ওয়ার্ড সচিব আবেদন প্রক্রিয়া করেন)।</li>\n</ul>\n<h2>কী কী কাগজ লাগে</h2>\n<p>ইউনিয়ন পরিষদের সিটিজেন চার্টার অনুযায়ী ইউনিয়নে বসবাসকারী যেকোনো নাগরিক <strong>জাতীয় পরিচয়পত্র প্রদর্শন</strong> করে এই সনদ নিতে পারেন। বাস্তবে কার্যালয়ভেদে আরও কিছু কাগজ চাওয়া হতে পারে, তাই সঙ্গে রাখুন:</p>\n<ul>\n<li>জাতীয় পরিচয়পত্রের (NID) ফটোকপি; NID না থাকলে জন্ম নিবন্ধন সনদের ফটোকপি</li>\n<li>ওয়ার্ড সদস্যের (মেম্বার) প্রত্যয়ন/সুপারিশ — অনেক ইউনিয়নে আবেদনপত্রে এটি লাগে</li>\n<li>ইউনিয়ন পরিষদের হালনাগাদ কর পরিশোধের রসিদ — কোনো কোনো জায়গায় দেখতে চাওয়া হয়</li>\n<li>পাসপোর্ট সাইজের ছবি (কার্যালয় চাইলে)</li>\n</ul>\n<p>অপ্রাপ্তবয়স্কের ক্ষেত্রে সাধারণত জন্ম নিবন্ধন সনদ ও পিতা-মাতার NID-এর কপি লাগে।</p>\n<h2>আবেদনের ধাপ</h2>\n<ol>\n<li><strong>নিজ এলাকা নিশ্চিত করুন</strong> — আপনি যে ইউনিয়ন/ওয়ার্ডের বাসিন্দা বা ভোটার, সেখানেই আবেদন করুন।</li>\n<li><strong>কাগজপত্র গুছিয়ে নিন</strong> — NID/জন্ম নিবন্ধনের কপিসহ উপরের কাগজগুলো সঙ্গে নিন।</li>\n<li><strong>কার্যালয়ে আবেদন করুন</strong> — ইউপি সচিব বা ওয়ার্ড কার্যালয়ে আবেদন জমা দিন; প্রয়োজনে ওয়ার্ড সদস্যের প্রত্যয়ন নিন।</li>\n<li><strong>যাচাই</strong> — কার্যালয় আপনার তথ্য যাচাই করবে; চেয়ারম্যান/কাউন্সিলর প্রয়োজনে ওয়ার্ড সদস্যের কাছ থেকে তথ্য নিয়ে বা ব্যক্তিগত পরিচিতির ভিত্তিতে শনাক্ত করেন।</li>\n<li><strong>সনদ সংগ্রহ করুন</strong> — অনুমোদনের পর চেয়ারম্যান/কাউন্সিলরের স্বাক্ষরসহ সনদ হাতে পাবেন। নামের বানান, পিতা-মাতার নাম, গ্রাম ও ওয়ার্ড নম্বর মিলিয়ে দেখে নিন।</li>\n</ol>\n<h2>অনলাইনে আবেদন (প্রত্যয়ন পোর্টাল)</h2>\n<p>সরকারের অনলাইন সনদ ব্যবস্থাপনা সিস্টেম <strong>প্রত্যয়ন</strong> (prottoyon.gov.bd) দিয়ে ঘরে বসে আবেদন করা যায় — তবে আপনার ইউনিয়ন/পৌরসভা/ওয়ার্ড কার্যালয় এই সিস্টেমের আওতাভুক্ত থাকলেই কেবল অনলাইনে আবেদন করা যাবে; সব কার্যালয় এখনো আওতাভুক্ত নয়।</p>\n<p>অনলাইন আবেদনের ধাপ:</p>\n<ol>\n<li>prottoyon.gov.bd-তে যান এবং <strong>মোবাইল নম্বর, NID নম্বর ও জন্ম তারিখ</strong> দিয়ে নাগরিক হিসেবে রেজিস্ট্রেশন করুন।</li>\n<li>সেবার তালিকা থেকে প্রয়োজনীয় সনদ (জাতীয়তা/নাগরিকত্ব সনদ বা চারিত্রিক সনদ) বেছে ফরম পূরণ করুন। চারিত্রিক সনদ বর্তমান ঠিকানাতেও আবেদন করা যায়।</li>\n<li>আবেদন জমা দিলেই সিস্টেম সংশ্লিষ্ট কার্যালয়কে অবহিত করে; ওয়ার্ড সচিব ও চেয়ারম্যান স্বাভাবিক প্রক্রিয়ায় যাচাই করেন।</li>\n<li>অনুমোদন বা প্রত্যাখ্যানের সিদ্ধান্ত নোটিফিকেশনে জানানো হয়। অনুমোদিত হলে সিস্টেম সনদের PDF তৈরি করে (QR কোড দিয়ে যাচাইযোগ্য); কার্যালয় সেটি প্রিন্ট করে চেয়ারম্যানের হাতে-কলমে স্বাক্ষরসহ হার্ড কপি ইস্যু করে — সেটি কার্যালয় থেকে সংগ্রহ করতে হয়।</li>\n</ol>\n<p>মনে রাখবেন, প্রত্যয়ন সিস্টেম নিজে সনদ প্রদানকারী কর্তৃপক্ষ নয় — সনদ দেওয়া বা না দেওয়ার সিদ্ধান্ত সম্পূর্ণ চেয়ারম্যান/কাউন্সিলরের। কিছু ইউনিয়ন পরিষদ প্রশাসনিক পরিবর্তনের কারণে সাময়িকভাবে অনলাইন সনদ ইস্যু স্থগিত রেখেছে; অনলাইনে না হলে সরাসরি কার্যালয়ে যোগাযোগ করুন।</p>\n<h2>ফি ও সময়</h2>\n<p>এই সনদের জন্য <strong>সারা দেশে একক কোনো সরকারি ফি নেই</strong> — ফি নির্ধারণ করেন সংশ্লিষ্ট কর্তৃপক্ষ (চেয়ারম্যান/মেয়র/কাউন্সিলর), তাই এলাকাভেদে ফি ভিন্ন হয়। ইউনিয়ন পরিষদের সিটিজেন চার্টারে নাগরিক ও চারিত্রিক সনদের মূল্য লেখা আছে &quot;<strong>ইউনিয়ন পরিষদ কর্তৃক নির্ধারিত নামমাত্র মূল্যে/বিনামূল্যে</strong>&quot; এবং সময় &quot;<strong>চাহিবামাত্র (অফিস চলাকালীন সময়ে)</strong>&quot;।</p>\n<p>অর্থাৎ অনেক ইউনিয়নে এটি বিনামূল্যে বা নামমাত্র ফিতে একই দিনে পাওয়া যায়, আবার কোনো কোনো পৌরসভা/সিটি কর্পোরেশনে নির্দিষ্ট ফি ও কয়েক কার্যদিবস সময় লাগতে পারে। আবেদনের আগে নিজ এলাকার কার্যালয়ের সিটিজেন চার্টার (সেবা প্রদান প্রতিশ্রুতি) দেখে ফি ও সময় জেনে নিন, আর টাকা দিলে অবশ্যই রসিদ নিন।</p>\n<h2>সতর্কতা</h2>\n<ul>\n<li>সনদে নাম, পিতা-মাতার নাম ও ঠিকানার বানান NID/জন্ম নিবন্ধনের সঙ্গে হুবহু মিলিয়ে নিন — এক অক্ষরের ভুলেও পরে চাকরি/ভর্তিতে ঝামেলা হতে পারে।</li>\n<li>নির্ধারিত ফির বাইরে অতিরিক্ত টাকা চাইলে সিটিজেন চার্টার দেখতে চান এবং রসিদ ছাড়া টাকা দেবেন না।</li>\n<li>অন্যের নামে বা ভুয়া তথ্যে সনদ নেওয়া আইনত দণ্ডনীয়; সঠিক তথ্য দিয়েই আবেদন করুন।</li>\n<li>অনলাইনে আবেদন করলে শুধু অফিসিয়াল পোর্টাল (prottoyon.gov.bd) ব্যবহার করুন; অপরিচিত ওয়েবসাইটে NID নম্বর ও ব্যক্তিগত তথ্য দেবেন না।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. নাগরিক সনদ আর চারিত্রিক সনদ কি একই জিনিস?</summary><p>না। নাগরিক সনদে এলাকার বাসিন্দা ও বাংলাদেশের নাগরিক হওয়ার প্রত্যয়ন থাকে; চারিত্রিক সনদে জনপ্রতিনিধি আপনার চরিত্র সম্পর্কে প্রত্যয়ন করেন। তবে অনেক ইউনিয়নে দুটো একই আবেদনে একসঙ্গে দেওয়া হয়।</p></details><details><summary>২. NID না থাকলে কি সনদ পাওয়া যাবে?</summary><p>জন্ম নিবন্ধন সনদের কপি দিয়ে সাধারণত আবেদন করা যায়, বিশেষ করে অপ্রাপ্তবয়স্কদের ক্ষেত্রে। কার্যালয়ভেদে শর্ত ভিন্ন হতে পারে — আগে জেনে নিন।</p></details><details><summary>৩. সনদ পেতে কত টাকা লাগে?</summary><p>সারা দেশে একক ফি নেই। অনেক ইউনিয়নে বিনামূল্যে বা নামমাত্র মূল্যে দেওয়া হয়; পৌরসভা/সিটি কর্পোরেশনে ফি থাকতে পারে। নিজ এলাকার সিটিজেন চার্টার দেখে নিন এবং রসিদ নিন।</p></details><details><summary>৪. কত দিনে সনদ পাওয়া যায়?</summary><p>ইউপি সিটিজেন চার্টারে সময় &quot;চাহিবামাত্র (অফিস চলাকালীন)&quot; — অর্থাৎ সাধারণত একই দিনে। তবে যাচাইয়ের প্রয়োজনে বা কার্যালয়ভেদে বেশি সময় লাগতে পারে।</p></details><details><summary>৫. অনলাইনে আবেদন করলেই কি সনদ ডাউনলোড করা যায়?</summary><p>আপনার এলাকার কার্যালয় প্রত্যয়ন সিস্টেমের আওতাভুক্ত থাকলে অনলাইনে আবেদন করা যায়। অনুমোদনের পর PDF তৈরি হয়, তবে চেয়ারম্যানের স্বাক্ষরসহ হার্ড কপি কার্যালয় থেকে সংগ্রহ করতে হয়।</p></details></div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul>\n<li><a href=\"/blogs/warish-sonod-guide/\">ওয়ারিশ সনদ পাওয়ার নিয়ম</a></li>\n<li><a href=\"/blogs/jonmo-nibondhon-abedon-guide/\">জন্ম নিবন্ধন আবেদনের নিয়ম</a></li>\n<li><a href=\"/blogs/prottoyonpotro-nite-ki-lage/\">প্রত্যয়নপত্র নিতে কী লাগে</a></li>\n<li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li>\n</ul>\n<h2>তথ্যসূত্র</h2>\n<ul>\n<li>প্রত্যয়ন (অনলাইন সনদ ব্যবস্থাপনা সিস্টেম) — সচরাচর জিজ্ঞাসা: <a href=\"https://prottoyon.gov.bd/faq\" rel=\"noopener\">https://prottoyon.gov.bd/faq</a> (যাচাই: ১৬ ডিসেম্বর ২০২৬)</li>\n<li>হাফিজাবাদ ইউনিয়ন পরিষদ (পঞ্চগড়) — সিটিজেন চার্টার: <a href=\"https://hafizabadup.panchagarh.gov.bd/pages/static-pages/69772416c4774958d7c094fb\" rel=\"noopener\">https://hafizabadup.panchagarh.gov.bd/pages/static-pages/69772416c4774958d7c094fb</a> (যাচাই: ১৬ ডিসেম্বর ২০২৬)</li>\n<li>ধূলশুড়া ইউনিয়ন পরিষদ (মানিকগঞ্জ) — সিটিজেন চার্টার: <a href=\"https://dhulsuraup.manikganj.gov.bd/pages/static-pages/6995d1c835ce18e1c07a9fad\" rel=\"noopener\">https://dhulsuraup.manikganj.gov.bd/pages/static-pages/6995d1c835ce18e1c07a9fad</a> (যাচাই: ১৬ ডিসেম্বর ২০২৬)</li>\n</ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য। সর্বশেষ সরকারি নির্দেশনা প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/18-nagorik-sonod-cover.webp", "cover_alt": "নাগরিক ও চারিত্রিক সনদ গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "নাগরিক সনদ ও চারিত্রিক সনদ পাওয়ার নিয়ম | Repdoc", "meta_desc": "নাগরিক ও চারিত্রিক সনদ কোথা থেকে, কী কাগজে পাবেন; প্রত্যয়ন পোর্টালে অনলাইন আবেদন, ফি ও সময় জানুন।", "official_topic": "prottoyon", "related_tool_label": "", "related_tool_url": "", "tags": "নাগরিক সনদ, চারিত্রিক সনদ, ইউনিয়ন পরিষদ, প্রত্যয়ন", "related": ["warish-sonod-guide", "jonmo-nibondhon-abedon-guide", "prottoyonpotro-nite-ki-lage"]}]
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
    if ($existing > 0) echo "exists {$p['slug']} id=$existing\n";
    else { $id = blog_admin_save_post($p, 0); echo ($id > 0 ? "created {$p['slug']} id=$id\n" : "FAILED {$p['slug']}\n"); }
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
// Fix broken characters in earlier posts (id 55, id 56, id 40) if patterns match
foreach ([
    'khotiane-nam-bhul-songshodhon-mis-case-guide' => [['হওয়া ���চিত','��মি কার'],['হওয়া উচিত','জমি কার']],
    'chatgpt-diye-bangla-lekha-dorkhast-tutorial' => [['যোগদানপত্রে�� ধরন'],['যোগদানপত্রের ধরন']],
] as $fixSlug => $pairs) {
    $fix = blog_post_by_slug($fixSlug, true);
    if (!$fix) continue;
    $c = (string) $fix['content_html'];
    $c2 = str_replace($pairs[0], $pairs[1], $c);
    if ($c2 !== $c) {
        $d = $fix; unset($d['cat_slug'], $d['cat_name']);
        $d['content_html'] = $c2;
        $d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $fix['id'])));
        $saved = blog_admin_save_post($d, (int) $fix['id']);
        echo ($saved > 0 ? "FIXED broken chars $fixSlug\n" : "FIX SAVE FAILED $fixSlug\n");
        if ($saved > 0) $urls[] = repdoc_canonical('blogs/' . $fixSlug . '/');
    } else echo "$fixSlug no broken pattern matched\n";
}
$urls[] = repdoc_canonical('blogs/category/sarkari-seba/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
