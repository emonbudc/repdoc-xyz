<?php
declare(strict_types=1);

/**
 * ONE-TIME seed — BDRIS Tools কি? (2026-12-09) in category টুল গাইড
 * (tool-guide), official_topic birth-registration, featured=1 (homepage
 * hero + blog index featured slot take the newest featured post).
 * Owner-approved copy 2026-12-09; independent review 91/100, zero P0.
 * Idempotent: existing slug is reported, never duplicated.
 * Token-guarded; replaced by a 404 stub right after the live run.
 */

if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-bdris-tools') {
    http_response_code(404);
    exit('Not found');
}

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) {
    require_once dirname(__DIR__) . '/src/indexnow.php';
}
if (!function_exists('repdoc_canonical')) {
    require_once dirname(__DIR__) . '/src/seo.php';
}

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }

/* Category টুল গাইড (tool-guide) — must already exist. */
$catId = 0;
try {
    $st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
    $st->execute(['tool-guide']);
    $catId = (int) ($st->fetchColumn() ?: 0);
    echo $catId > 0 ? "category exists: tool-guide id=$catId\n" : "CATEGORY MISSING\n";
} catch (Throwable $e) {
    echo 'category error: ' . $e->getMessage() . "\n";
}
if ($catId === 0) { exit; }

$postJson = <<<'BDRIS_JSON'
{
 "slug": "bdris-tools-ki",
 "title": "BDRIS Tools কি? জন্ম নিবন্ধনের আবেদন থেকে সংশোধন — সব কাজ এক টুলে, তাও আবার সম্পূর্ণ ফ্রি!",
 "excerpt": "BDRIS Tools কি, এতে জন্ম নিবন্ধন আবেদন, সংশোধন, মৃত্যু নিবন্ধন, সেভ করা আবেদন ও আবেদন কপি প্রিন্ট — কী কী করা যায়, কারা ব্যবহার করতে পারবেন ও কীভাবে শুরু করবেন, ধাপে ধাপে জানুন। Repdoc-এর এই টুল সম্পূর্ণ ফ্রি।",
 "content_html": "<p>জন্ম নিবন্ধনের একটা আবেদন করতে গিয়ে ফরম অর্ধেক পূরণের পর পেজ আটকে যাওয়া, আবার গোড়া থেকে শুরু করা, আগের আবেদনটা কোথায় গেল খুঁজে না পাওয়া — ইউনিয়ন পরিষদ আর কম্পিউটার দোকানের অপারেটরদের কাছে এটা প্রতিদিনের গল্প। <strong>BDRIS Tools হলো Repdoc-এর তৈরি একটি অনলাইন টুল, যেখানে জন্ম নিবন্ধন আবেদন, সংশোধন, মৃত্যু নিবন্ধনের আবেদন, আগের আবেদন সংরক্ষণ আর আবেদন কপি প্রিন্ট — জন্ম ও মৃত্যু নিবন্ধনের সব কাজ এক ড্যাশবোর্ড থেকে করা যায়।</strong> আবেদনগুলো যায় সরকারি BDRIS (Birth and Death Registration Information System) সিস্টেমেই, কিন্তু কাজের অভিজ্ঞতাটা অনেক সহজ আর গোছানো। আর সবচেয়ে বড় কথা — <strong>টুলটি ব্যবহার করতে কোনো টাকা লাগে না, সম্পূর্ণ ফ্রি।</strong></p>\n<div class=\"blog-atglance\"><div class=\"blog-atglance-head\"><span class=\"material-icons\">fact_check</span> এক নজরে BDRIS Tools</div><dl><div><dt>BDRIS Tools কি</dt><dd>Repdoc-এর জন্ম ও মৃত্যু নিবন্ধনের কাজের টুল</dd></div><div><dt>কী কী করা যায়</dt><dd>জন্ম নিবন্ধন আবেদন, সংশোধন, মৃত্যু নিবন্ধন, আবেদন সংরক্ষণ ও কপি প্রিন্ট</dd></div><div><dt>কারা ব্যবহার করবেন</dt><dd>ইউনিয়ন পরিষদের উদ্যোক্তা (UDC), কম্পিউটার অপারেটর ও নিবন্ধনের কাজ করেন এমন সবাই</dd></div><div><dt>খরচ</dt><dd>সম্পূর্ণ ফ্রি (সরকারি ফি আগের নিয়মেই প্রযোজ্য)</dd></div><div><dt>কোথায় পাবেন</dt><dd><a href=\"https://repdoc.xyz/tools/bdris-tools/index.php\">BDRIS Tools ড্যাশবোর্ড</a> — Repdoc অ্যাকাউন্টে লগইন করে</dd></div></dl></div>\n<h2>কেন আলাদা একটা টুল দরকার হলো?</h2>\n<p>সরকারি BDRIS ওয়েবসাইটেই সব আবেদন করা যায় — সেটা অস্বীকার করার কিছু নেই। কিন্তু যারা প্রতিদিন অনেকগুলো আবেদন করেন, তাদের সমস্যাগুলো আলাদা:</p>\n<ul><li>লম্বা ফরম পূরণের মাঝখানে সেশন শেষ হয়ে গেলে পুরো কাজ আবার শুরু করতে হয়।</li><li>গতকাল কোন কোন আবেদন করলেন, কোনটা বাকি আছে — সেটার কোনো নিজস্ব তালিকা থাকে না।</li><li>আবেদনের কপি প্রিন্ট করতে গেলে আলাদা ঝামেলা।</li><li>আবেদনকারীর ছবি বা কাগজপত্র মোবাইল থেকে কম্পিউটারে নেওয়ার জন্য ক্যাবল, ব্লুটুথ, হোয়াটসঅ্যাপ — নানা ঘোরাঘুরি।</li></ul>\n<p>BDRIS Tools বানানো হয়েছে ঠিক এই কাজের জায়গাগুলো সহজ করতে — যাতে অপারেটরের সময় বাঁচে, ভুল কমে, আর প্রতিটা আবেদনের হিসাব নিজের কাছেই থাকে।</p>\n<h2>BDRIS Tools দিয়ে যা যা করা যায়</h2>\n<h3>১. জন্ম নিবন্ধন আবেদন</h3>\n<p>নতুন জন্ম নিবন্ধনের পুরো আবেদন ফরম — নিবন্ধনাধীন ব্যক্তির তথ্য, বাবা-মায়ের তথ্য, ঠিকানা, সংযুক্তি, মোবাইলে আসা OTP যাচাইসহ ধাপে ধাপে পূরণ করে সরাসরি জমা দেওয়া যায়।</p>\n<p><a href=\"https://repdoc.xyz/tools/bdris-tools/form.php\">জন্ম নিবন্ধন আবেদন খুলুন →</a></p>\n<p>আবেদনের আগে কাগজপত্র আর নিয়ম গুছিয়ে নিতে পড়ুন: <a href=\"/blogs/jonmo-nibondhon-abedon-guide/\">জন্ম নিবন্ধন আবেদন কীভাবে করবেন — ধাপ, কাগজপত্র ও ফিসহ সম্পূর্ণ গাইড</a></p>\n<h3>২. জন্ম নিবন্ধন সংশোধন</h3>\n<p>নামের বানান, বাবা-মায়ের নাম, জন্মতারিখ বা ঠিকানার ভুল — ১৭ ডিজিটের নম্বর দিয়ে রেকর্ড খুঁজে সংশোধনের আবেদন করা যায়, প্রয়োজনীয় প্রমাণপত্র আপলোডসহ।</p>\n<p><a href=\"https://repdoc.xyz/tools/bdris-tools/correction.php\">সংশোধন আবেদন খুলুন →</a></p>\n<p>বিস্তারিত নিয়ম: <a href=\"/blogs/jonmo-nibondhon-songshodhon-guide/\">জন্ম নিবন্ধন সংশোধন কীভাবে করবেন</a></p>\n<h3>৩. মৃত্যু নিবন্ধনের আবেদন</h3>\n<p>মৃত্যু নিবন্ধনের আবেদনও একই ড্যাশবোর্ড থেকে — আলাদা কোথাও যেতে হয় না।</p>\n<p><a href=\"https://repdoc.xyz/tools/bdris-tools/death.php\">মৃত্যু নিবন্ধন আবেদন খুলুন →</a></p>\n<p>নিয়ম ও সময়সীমা জানতে: <a href=\"/blogs/mrittu-nibondhon-guide/\">মৃত্যু নিবন্ধন কীভাবে করবেন — ৪৫ দিনের নিয়মসহ গাইড</a></p>\n<h3>৪. সেভ করা আবেদন ও আবেদন কপি</h3>\n<p>আপনার করা প্রতিটা আবেদন নিজের অ্যাকাউন্টে সেভ থাকে। যেকোনো সময় তালিকা থেকে খুলে বিস্তারিত দেখা, আর সরকারি ফরমের আদলে (জন্মের জন্য জমনি ফরম-১, সংশোধনের জন্য জমনি ফরম-৮) <strong>আবেদন কপি প্রিন্ট</strong> করা যায় — আবেদনকারীকে দেওয়ার জন্য একদম তৈরি কপি।</p>\n<p><a href=\"https://repdoc.xyz/tools/bdris-tools/saved.php\">আমার আবেদনগুলো দেখুন →</a></p>\n<h3>৫. QR ফটো রিলে — মোবাইলের ছবি সরাসরি ফরমে</h3>\n<p>আবেদনে ছবি বা কাগজপত্র লাগলে কম্পিউটার থেকে QR কোড স্ক্যান করে মোবাইল দিয়ে ছবি তুললেই সেটা ফরমে চলে আসে। ক্যাবল বা অন্য অ্যাপের দরকার নেই। সংশোধনের আবেদনে ধরন অনুযায়ী আলাদা আলাদা সংযুক্তির জায়গাও আছে।</p>\n<h3>৬. জন্ম নিবন্ধন খোঁজা ও যাচাই</h3>\n<p>আগের রেকর্ড খুঁজে বের করা আর আবেদনের তথ্য মিলিয়ে দেখার কাজও টুল থেকেই হয়।</p>\n<p><a href=\"https://repdoc.xyz/tools/bdris-tools/find/\">জন্ম নিবন্ধন খুঁজুন →</a></p>\n<p>সনদ আসল কিনা যাচাইয়ের নিয়ম জানতে পড়ুন: <a href=\"/blogs/jonmo-nibondhon-jachai-guide/\">জন্ম নিবন্ধন অনলাইন যাচাই গাইড</a>। সনদ হারিয়ে গেলে করণীয়: <a href=\"/blogs/jonmo-nibondhon-hariye-guide/\">জন্ম নিবন্ধন হারিয়ে গেলে কী করবেন</a></p>\n<h2>কারা ব্যবহার করতে পারবেন?</h2>\n<p>BDRIS Tools ব্যবহার করতে <strong>Repdoc অ্যাকাউন্ট</strong> লাগে, আর অ্যাকাউন্টে BDRIS Tools-এর অ্যাক্সেস অনুমতি থাকতে হয়। মূলত ইউনিয়ন ডিজিটাল সেন্টারের (UDC) উদ্যোক্তা, ইউনিয়ন পরিষদের অপারেটর এবং যারা নিয়মিত জন্ম-মৃত্যু নিবন্ধনের আবেদনের কাজ করেন — তাদের জন্যই এই টুল। প্রত্যেক ব্যবহারকারী নিজের অ্যাকাউন্টে, নিজের BDRIS সেশন দিয়ে কাজ করেন — একজনের আবেদন আরেকজন দেখতে পান না।</p>\n<h2>কীভাবে শুরু করবেন?</h2>\n<div class=\"blog-howto\"><ol class=\"blog-steps\"><li><strong>অ্যাকাউন্ট খুলুন বা লগইন করুন:</strong> <a href=\"https://repdoc.xyz/public/login/\">Repdoc লগইন পেজ</a> থেকে। নতুন হলে আগে রেজিস্ট্রেশন করুন।</li><li><strong>BDRIS Tools ড্যাশবোর্ড খুলুন:</strong> <a href=\"https://repdoc.xyz/tools/bdris-tools/index.php\">repdoc.xyz/tools/bdris-tools</a></li><li><strong>কাজ বেছে নিন:</strong> জন্ম আবেদন, সংশোধন নাকি মৃত্যু নিবন্ধন।</li><li><strong>ফরম পূরণ করে জমা দিন:</strong> OTP যাচাইয়ের পর আবেদন সেভ হয়ে যাবে আপনার তালিকায়; সেখান থেকে আবেদন কপি প্রিন্ট করে আবেদনকারীকে দিন এবং প্রিন্ট কপিসহ নিবন্ধন কার্যালয়ের পরবর্তী ধাপ সম্পন্ন করুন।</li></ol></div>\n<h2>BDRIS Tools বনাম সরাসরি bdris.gov.bd — পার্থক্য কোথায়?</h2>\n<table><thead><tr><th>বিষয়</th><th>সরাসরি সরকারি সাইট</th><th>Repdoc BDRIS Tools</th></tr></thead><tbody><tr><td>আবেদন জমা পড়ে</td><td>সরকারি BDRIS সিস্টেমে</td><td>একই সরকারি BDRIS সিস্টেমে</td></tr><tr><td>নিজের আবেদনের তালিকা</td><td>থাকে না</td><td>প্রতিটা আবেদন সেভ থাকে</td></tr><tr><td>আবেদন কপি প্রিন্ট</td><td>আলাদা ব্যবস্থা</td><td>তালিকা থেকেই সরাসরি প্রিন্ট</td></tr><tr><td>মোবাইল থেকে ছবি/সংযুক্তি</td><td>কম্পিউটারে নিয়ে আসতে হয়</td><td>QR স্ক্যানে সরাসরি ফরমে</td></tr><tr><td>ব্যবহারের খরচ</td><td>ফ্রি</td><td>ফ্রি</td></tr><tr><td>সনদ দেওয়া ও অনুমোদন</td><td>নিবন্ধন কার্যালয় (ইউনিয়ন পরিষদ/পৌরসভা/সিটি করপোরেশন)</td><td>একই — নিবন্ধন কার্যালয়ই</td></tr></tbody></table>\n<p>পরিষ্কার করে বলা ভালো: <strong>BDRIS Tools কোনো সরকারি ওয়েবসাইট নয়</strong> এবং সনদও এখান থেকে দেওয়া হয় না। এটি Repdoc-এর একটি সহায়ক টুল — আবেদনগুলো সরকারি সিস্টেমেই যায়, আর যাচাই-বাছাই, অনুমোদন ও সনদ দেওয়ার কাজটি আগের মতোই নিবন্ধন কার্যালয় করে। সরকারি ফিও আগের নিয়মেই প্রযোজ্য; ফ্রি হলো শুধু এই টুলের ব্যবহার।</p>\n<h2>সাধারণ প্রশ্ন</h2>\n<div class=\"blog-faq\"><details open><summary>BDRIS Tools কি সরকারি ওয়েবসাইট?</summary><p>না। BDRIS Tools Repdoc-এর তৈরি একটি অনলাইন টুল। তবে এর মাধ্যমে করা আবেদনগুলো সরকারি BDRIS সিস্টেমেই জমা পড়ে। সরকারি সিস্টেমের ঠিকানা bdris.gov.bd।</p></details><details><summary>BDRIS Tools ব্যবহার করতে কত টাকা লাগে?</summary><p>টুলটি সম্পূর্ণ ফ্রি — ব্যবহারের জন্য কোনো চার্জ বা সাবস্ক্রিপশন লাগে না। জন্ম নিবন্ধনের সরকারি ফি (বয়স অনুযায়ী) আগের নিয়মেই নিবন্ধন কার্যালয়ে প্রযোজ্য থাকে।</p></details><details><summary>কারা BDRIS Tools ব্যবহার করতে পারবেন?</summary><p>Repdoc অ্যাকাউন্ট আছে এবং অ্যাকাউন্টে BDRIS Tools-এর অ্যাক্সেস অনুমতি আছে — এমন ব্যবহারকারীরা। মূলত UDC উদ্যোক্তা ও নিবন্ধনের কাজ করা অপারেটরদের জন্য এটি তৈরি।</p></details><details><summary>মোবাইল দিয়ে BDRIS Tools ব্যবহার করা যাবে?</summary><p>হ্যাঁ। টুলটি মোবাইল ও কম্পিউটার — দুটোর ব্রাউজারেই চলে। ছবি বা সংযুক্তির জন্য QR ফটো রিলে সুবিধাও মোবাইল থেকেই কাজ করে।</p></details><details><summary>এখানে আবেদন করলেই কি জন্ম নিবন্ধন সনদ পেয়ে যাব?</summary><p>না। আবেদন এখান থেকে সরকারি সিস্টেমে জমা পড়ে; যাচাই ও অনুমোদনের পর সনদ সংগ্রহ করতে হয় সংশ্লিষ্ট নিবন্ধন কার্যালয় (ইউনিয়ন পরিষদ, পৌরসভা বা সিটি করপোরেশন) থেকে — যেমনটা সরাসরি আবেদন করলেও করতে হয়।</p></details><details><summary>আগে করা আবেদনগুলো পরে খুঁজে পাব কীভাবে?</summary><p>প্রতিটা আবেদন আপনার অ্যাকাউন্টে সেভ থাকে। <a href=\"https://repdoc.xyz/tools/bdris-tools/saved.php\">সেভ করা আবেদন</a> পেজে তালিকা, বিস্তারিত আর আবেদন কপি প্রিন্ট — সব পাবেন।</p></details><details><summary>জন্ম নিবন্ধন সনদ আসল কিনা যাচাই করব কীভাবে?</summary><p>সরকারি যাচাই সেবা everify.bdris.gov.bd-তে ১৭ ডিজিটের জন্ম নিবন্ধন নম্বর ও জন্মতারিখ দিয়ে যাচাই করা যায়। ধাপে ধাপে দেখুন আমাদের <a href=\"/blogs/jonmo-nibondhon-jachai-guide/\">জন্ম নিবন্ধন যাচাই গাইডে</a>।</p></details><details><summary>আমার তথ্য কি নিরাপদ?</summary><p>প্রতিটি ব্যবহারকারী নিজের অ্যাকাউন্ট ও নিজের BDRIS সেশন দিয়ে কাজ করেন; আপনার সেভ করা আবেদন শুধু আপনার অ্যাকাউন্টেই দেখা যায়।</p></details></div>\n<p>আজই শুরু করুন: <a href=\"https://repdoc.xyz/tools/bdris-tools/index.php\">BDRIS Tools ড্যাশবোর্ড খুলুন →</a></p>\n<h2>আরও পড়ুন</h2>\n<ul><li><a href=\"/blogs/jonmo-nibondhon-abedon-guide/\">জন্ম নিবন্ধন আবেদনের সম্পূর্ণ গাইড</a> — নতুন জন্ম নিবন্ধনের ধাপ, কাগজপত্র ও ফি।</li><li><a href=\"/blogs/jonmo-nibondhon-songshodhon-guide/\">জন্ম নিবন্ধন সংশোধনের সম্পূর্ণ গাইড</a> — নাম, জন্মতারিখ বা ঠিকানায় ভুল থাকলে।</li><li><a href=\"/blogs/jonmo-nibondhon-jachai-guide/\">জন্ম নিবন্ধন অনলাইন যাচাই গাইড</a> — সনদ আসল কি না everify-তে চেক করা।</li><li><a href=\"/blogs/jonmo-nibondhon-hariye-guide/\">জন্ম নিবন্ধন হারিয়ে গেলে কী করবেন</a> — সনদ হারালে পুনঃমুদ্রণের ধাপ।</li><li><a href=\"/blogs/mrittu-nibondhon-guide/\">মৃত্যু নিবন্ধন কীভাবে করবেন</a> — ৪৫ দিনের নিয়ম, কাগজপত্র ও ধাপ।</li></ul>\n",
 "cover_image": "blogs/uploads/cover-33-bdris-tools.webp",
 "cover_alt": "ইউনিয়ন পরিষদের অফিসে অপারেটর ল্যাপটপে BDRIS Tools ড্যাশবোর্ডে কাজ করছেন, ডেস্কে জন্ম নিবন্ধনের কাগজপত্র, সনদ ও QR কোডসহ স্মার্টফোন, সামনে সন্তানসহ একটি পরিবার আবেদন কপি নিচ্ছে — নেভি-নীল ফ্ল্যাট ইলাস্ট্রেশন, ছবিতে কোনো লেখা নেই",
 "status": "published",
 "featured": 1,
 "meta_title": "BDRIS Tools কি? জন্ম নিবন্ধনের আবেদন থেকে সংশোধন — সব কাজ এক টুলে, তাও আবার সম্পূর্ণ ফ্রি! | Repdoc",
 "meta_desc": "BDRIS Tools কি, এতে জন্ম নিবন্ধন আবেদন, সংশোধন, মৃত্যু নিবন্ধন, সেভ করা আবেদন ও আবেদন কপি প্রিন্ট — কী কী করা যায়, কারা ব্যবহার করতে পারবেন ও কীভাবে শুরু করবেন, ধাপে ধাপে জানুন। Repdoc-এর এই টুল সম্পূর্ণ ফ্রি।",
 "official_topic": "birth-registration",
 "related_tool_label": "BDRIS Tools — জন্ম নিবন্ধনের সব কাজ এক ড্যাশবোর্ডে",
 "related_tool_url": "https://repdoc.xyz/tools/bdris-tools/index.php",
 "tags": "BDRIS Tools, জন্ম নিবন্ধন, জন্ম নিবন্ধন আবেদন, জন্ম নিবন্ধন সংশোধন, মৃত্যু নিবন্ধন, bdris, birth registration bangladesh"
}

BDRIS_JSON;

$p = json_decode($postJson, true);
if (!is_array($p)) { echo "JSON DECODE FAILED\n"; exit; }
$p['category_id'] = $catId;
$p['published_at'] = date('Y-m-d H:i:s');

try {
    $st = $db->prepare('SELECT id FROM blog_posts WHERE slug = ?');
    $st->execute([$p['slug']]);
    $existing = (int) ($st->fetchColumn() ?: 0);
    if ($existing > 0) {
        echo "post exists: {$p['slug']} id=$existing\n";
    } else {
        $id = blog_admin_save_post($p, 0);
        echo $id > 0 ? "post created: {$p['slug']} id=$id\n" : "post FAILED: {$p['slug']}\n";
    }
} catch (Throwable $e) {
    echo 'post error: ' . $e->getMessage() . "\n";
}

$urls = [
    repdoc_canonical('blogs/' . $p['slug'] . '/'),
    repdoc_canonical('blogs/category/tool-guide/'),
    repdoc_canonical('blogs/'),
    repdoc_canonical(''),
];
$res = repdoc_indexnow_submit($urls);
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
echo "DONE\n";
