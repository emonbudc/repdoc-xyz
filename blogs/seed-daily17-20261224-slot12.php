<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 12:00 mobile pdf theke word 2026-12-24. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1224-slot12') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['tips']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category tips id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "mobile-pdf-theke-word-banano-niyom", "title": "মোবাইলে PDF থেকে Word ফাইল বানানোর নিয়ম", "excerpt": "Google Drive ও Docs দিয়ে মোবাইলে PDF থেকে Word (.docx) বানানোর ধাপ, বাংলা লেখা ভাঙলে করণীয়, স্ক্যান করা PDF-এর সীমাবদ্ধতা ও অচেনা সাইটে নথি আপলোডের ঝুঁকি।", "content_html": "<p>দোকানে বা অফিসে প্রায়ই কেউ PDF ফাইল এনে বলেন, “এটা Word বানিয়ে একটু এডিট করে দেন।” কম্পিউটার ছাড়া <strong>মোবাইলে PDF থেকে Word ফাইল বানানো</strong> যায় Google Drive ও Google Docs দিয়েই — অচেনা ওয়েবসাইটে ব্যক্তিগত নথি আপলোড না করে। তবে আগেই জেনে রাখুন: রূপান্তরের পর <strong>বাংলা লেখা ও সাজানো (টেবিল, কলাম, লিস্ট) ভেঙে যেতে পারে</strong>, তাই Word ফাইলটি পাঠানোর আগে পুরোটা মিলিয়ে দেখা জরুরি।</p>\n<h2>আগে বুঝুন: কোন PDF কেমন রূপান্তর হয়</h2>\n<ul>\n<li><strong>লেখা-ভিত্তিক PDF</strong> (কম্পিউটারে তৈরি, লেখা সিলেক্ট/কপি করা যায়): রূপান্তরে লেখা সাধারণত ভালোভাবে আসে, তবে ফন্ট, লাইন ভাঙা ও পৃষ্ঠার সাজ বদলাতে পারে।</li>\n<li><strong>ছবি-ভিত্তিক বা স্ক্যান করা PDF</strong>: এখানে লেখা ছবি হিসেবে থাকে; Google Drive অক্ষর চেনার (OCR) মাধ্যমে লেখা বের করে। ছবি ঝাপসা হলে বা লেখা ছোট হলে ভুল বেশি হয়।</li>\n<li>Google-এর অফিসিয়াল হেল্প অনুযায়ী ভালো ফলের জন্য ফাইল <strong>২ MB বা তার ছোট</strong> হওয়া, লেখা যথেষ্ট বড় ও পৃষ্ঠা সোজা (উল্টো নয়) থাকা ভালো; বোল্ড/ইটালিক/ফন্টের আকার থাকতে পারে, কিন্তু <strong>লিস্ট, টেবিল, কলাম ঠিকমতো ধরা নাও পড়তে পারে</strong>।</li>\n<li>পাসওয়ার্ড-দেওয়া PDF হলে আগে সঠিক পাসওয়ার্ড দিয়ে খুলতে হবে; পাসওয়ার্ড ছাড়া রূপান্তর হবে না।</li>\n</ul>\n<h2>মোবাইলে Google Drive দিয়ে PDF থেকে Word বানানোর ধাপ</h2>\n<ul>\n<li><strong>ধাপ ১:</strong> ফোনে Google Drive অ্যাপ খুলে <strong>+ New → Upload</strong> দিয়ে PDF ফাইলটি আপলোড করুন। নিজের Google অ্যাকাউন্টেই আপলোড করুন, অন্যের অ্যাকাউন্টে নয়।</li>\n<li><strong>ধাপ ২:</strong> Google-এর অফিসিয়াল নির্দেশনায় PDF-কে লেখায় রূপান্তরের কাজটি <strong>কম্পিউটারে drive.google.com</strong> থেকে করতে বলা হয়েছে। মোবাইলে তাই Chrome ব্রাউজারে drive.google.com খুলে মেনু থেকে <strong>Desktop site</strong> চালু করে নিন — তাহলে কম্পিউটারের মতো অপশন পাবেন। (অ্যাপ/ব্রাউজারের সংস্করণভেদে অপশনের জায়গা বদলাতে পারে।)</li>\n<li><strong>ধাপ ৩:</strong> আপলোড করা PDF ফাইলের ওপর ডান-ক্লিকের মেনু (মোবাইলে ফাইলের পাশের ⋮ মেনু) থেকে <strong>Open with → Google Docs</strong> বেছে নিন। কিছুক্ষণ অপেক্ষা করলে PDF-এর লেখা নিয়ে একটি Google Docs ফাইল খুলবে।</li>\n<li><strong>ধাপ ৪:</strong> খোলা Docs ফাইলে পুরো লেখা পড়ে ভুল ঠিক করুন — বিশেষ করে নাম, সংখ্যা, তারিখ ও টেবিল। এই ধাপ বাদ দিলে ভাঙা লেখাই Word ফাইলে যাবে।</li>\n<li><strong>ধাপ ৫:</strong> Word ফাইল নামাতে Docs-এ <strong>File → Download → Microsoft Word (.docx)</strong> বেছে নিন। মোবাইলের Docs অ্যাপে থাকলে ⋮ মেনু → <strong>Share &amp; export → Save as</strong> থেকে Word বেছে নেওয়া যায় (সংস্করণভেদে নাম বদলাতে পারে)।</li>\n<li><strong>ধাপ ৬:</strong> ডাউনলোড করা .docx ফাইলটি ফোনে খুলে শেষবার মিলিয়ে দেখুন, তারপর পাঠান বা প্রিন্ট করুন।</li>\n<li>PDF-এ শুধু সই বা ছোট সংশোধন লাগলে রূপান্তর না করে সরাসরি এডিটের উপায় দেখুন: <a href=\"/blogs/mobile-pdf-edit-sign-korar-niyom/\">মোবাইলে PDF এডিট ও সই করার নিয়ম</a>।</li>\n</ul>\n<h2>বাংলা লেখা ভেঙে গেলে করণীয়</h2>\n<ul>\n<li>রূপান্তরের পর বাংলা যুক্তাক্ষর ভাঙা, কার/ফলা উল্টাপাল্টা বা লাইন এলোমেলো দেখালে সেটি এই পদ্ধতির পরিচিত সীমাবদ্ধতা — পুরো ফাইল আবার টাইপ না করে ভাঙা অংশগুলো Docs-এই ঠিক করে নিন।</li>\n<li>Docs-এ বাংলা টাইপের সেটিং ঠিক রাখতে দেখুন: <a href=\"/blogs/google-docs-bangla-typing-tutorial/\">Google Docs-এ বাংলা টাইপিং টিউটোরিয়াল</a>।</li>\n<li>মূল PDF-এর লেখা যদি ছবি হিসেবে থাকে এবং স্ক্যান ঝাপসা হয়, তাহলে পরিষ্কার করে আবার স্ক্যান করে চেষ্টা করুন: <a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a>।</li>\n<li>গুরুত্বপূর্ণ নথিতে (আবেদন, চুক্তি, সনদ) রূপান্তরিত Word-এর প্রতিটি সংখ্যা ও নাম মূল PDF-এর সঙ্গে মিলিয়ে নিন — OCR একটি অঙ্ক বদলে দিলেও বড় ভুল হতে পারে।</li>\n</ul>\n<h2>ব্যক্তিগত নথি অচেনা সাইটে আপলোডের ঝুঁকি</h2>\n<ul>\n<li>“PDF to Word” লিখে সার্চ করলে অনেক অচেনা ওয়েবসাইট আসে। জাতীয় পরিচয়পত্র, ব্যাংক কাগজ, সনদ বা আবেদনের PDF সেসব সাইটে আপলোড করলে নথির কপি কোথায় থাকল, কে দেখতে পেল — তা জানার উপায় থাকে না।</li>\n<li>নিজের Google অ্যাকাউন্টের Drive ব্যবহার করলে ফাইল আপনার অ্যাকাউন্টেই থাকে; কাজ শেষে Drive থেকে অপ্রয়োজনীয় কপি মুছে ফেলতে পারেন।</li>\n<li>কোনো সাইট বা অ্যাপ PDF রূপান্তরের নামে <strong>PIN, OTP বা পাসওয়ার্ড</strong> চাইলে দেবেন না — রূপান্তরের জন্য এগুলোর দরকার হয় না।</li>\n<li>অন্যের নথি রূপান্তর করে দিলে কাজ শেষে নিজের ফোন/Drive থেকে তার কপি মুছে ফেলা ভালো অভ্যাস।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. মোবাইলে PDF থেকে Word বানাতে কি আলাদা অ্যাপ লাগবে?</summary><p>না। Google Drive-এ PDF আপলোড করে Open with → Google Docs দিয়ে খুললেই লেখা পাওয়া যায়, তারপর File → Download → Microsoft Word (.docx) দিয়ে Word ফাইল নামানো যায়। Google-এর অফিসিয়াল নির্দেশনায় রূপান্তর কম্পিউটারে drive.google.com থেকে করতে বলা হয়েছে, মোবাইলে ব্রাউজারের Desktop site দিয়ে একই কাজ করা যায়।</p></details>\n<details><summary>২. রূপান্তরের পর বাংলা লেখা ভেঙে যায় কেন?</summary><p>PDF থেকে লেখা বের করার সময় ফন্ট ও সাজ সবসময় ঠিকমতো আসে না; ছবি-ভিত্তিক PDF হলে OCR-এ যুক্তাক্ষর ও কার-ফলা ভুল হতে পারে। তাই Word ফাইল পাঠানোর আগে পুরো লেখা মূল PDF-এর সঙ্গে মিলিয়ে ঠিক করে নিতে হয়।</p></details>\n<details><summary>৩. স্ক্যান করা PDF থেকেও কি Word বানানো যাবে?</summary><p>যাবে — Google Drive ছবি থেকে অক্ষর চিনে (OCR) লেখা বের করে। তবে স্ক্যান ঝাপসা হলে ভুল বেশি হয়; Google-এর পরামর্শ অনুযায়ী ফাইল ২ MB বা ছোট, লেখা বড় ও পৃষ্ঠা সোজা থাকলে ফল ভালো হয়। টেবিল, কলাম ও লিস্ট ঠিকমতো নাও আসতে পারে।</p></details>\n<details><summary>৪. টেবিলসহ PDF রূপান্তর করলে টেবিল ঠিক থাকবে?</summary><p>সবসময় নয়। Google-এর অফিসিয়াল হেল্পেই বলা আছে, রূপান্তরে লিস্ট, টেবিল ও কলাম ঠিকমতো ধরা নাও পড়তে পারে। টেবিলের সংখ্যাগুলো Word ফাইলে আবার সাজিয়ে ও মিলিয়ে নিতে হতে পারে।</p></details>\n<details><summary>৫. অচেনা “PDF to Word” ওয়েবসাইট ব্যবহার করা কি নিরাপদ?</summary><p>ব্যক্তিগত নথির ক্ষেত্রে ঝুঁকিপূর্ণ — আপলোড করা ফাইলের কপি কোথায় থাকে তা জানা যায় না। নিজের Google Drive ও Docs দিয়ে রূপান্তর করাই নিরাপদ পথ, আর কোনো সাইট PIN/OTP/পাসওয়ার্ড চাইলে কখনো দেবেন না।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/mobile-pdf-edit-sign-korar-niyom/\">মোবাইলে PDF এডিট ও সই করার নিয়ম</a></li><li><a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a></li><li><a href=\"/blogs/google-docs-bangla-typing-tutorial/\">Google Docs-এ বাংলা টাইপিং টিউটোরিয়াল</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Google Drive Help — “Convert PDF and photo files to text” (support.google.com/drive/answer/176692): PDF/ছবি Google Docs দিয়ে খুলে লেখায় রূপান্তর, ফাইল ২ MB বা ছোট ও লেখা বড়/সোজা থাকার পরামর্শ, টেবিল-কলাম-লিস্ট না-আসার সীমাবদ্ধতা; ২৪ ডিসেম্বর ২০২৬ যাচাই করা। অ্যাপ ও ব্রাউজারের সংস্করণভেদে মেনুর নাম/জায়গা বদলাতে পারে।</em></p>\n", "cover_image": "blogs/uploads/156-pdf-theke-word-cover.webp", "cover_alt": "PDF থেকে Word গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "মোবাইলে PDF থেকে Word বানানোর নিয়ম | Repdoc", "meta_desc": "মোবাইলে Google Drive/Docs দিয়ে PDF থেকে Word ফাইল বানান, বাংলা লেখা ভাঙলে ঠিক করুন এবং ব্যক্তিগত নথি অচেনা সাইটে আপলোডের ঝুঁকি এড়ান।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "PDF থেকে Word, pdf to word, Google Drive, Google Docs, মোবাইলে PDF এডিট, OCR", "related": ["mobile-pdf-edit-sign-korar-niyom", "mobile-scan-pdf-banano-niyom", "google-docs-bangla-typing-tutorial"]}]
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
$urls[] = repdoc_canonical('blogs/category/tips/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
