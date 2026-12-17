<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 15:00 mobile pdf edit sign guide 2026-12-17. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1217-slot15') { http_response_code(404); exit('Not found'); }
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
[{"slug": "mobile-pdf-edit-sign-korar-niyom", "title": "মোবাইলে PDF এডিট ও সাইন (স্বাক্ষর) করার নিয়ম", "excerpt": "Android/iPhone-এ Adobe Acrobat-এর Fill & Sign দিয়ে PDF-এ লেখা বসানো, স্বাক্ষর যোগ করা, পেজ সাজানো ও নিরাপদে পাঠানোর ধাপে ধাপে নিয়ম — ফ্রি অফিসিয়াল অ্যাপেই।", "content_html": "<p>আবেদনপত্র, অঙ্গীকারনামা বা অফিসের কাগজ PDF আকারে এলে অনেক সময় মোবাইল থেকেই তাতে নাম-তারিখ বসানো বা স্বাক্ষর করে ফেরত পাঠাতে হয় — কম্পিউটার বা দোকানে যাওয়ার সুযোগ সব সময় থাকে না। ভালো খবর হলো, Android ও iPhone দুটোতেই বিনামূল্যের অফিসিয়াল অ্যাপ দিয়ে PDF-এ লেখা যোগ করা, স্বাক্ষর বসানো আর পেজ সাজানো যায়। এই লেখায় ধাপে ধাপে পুরো নিয়ম, কোন অ্যাপে কী সুবিধা আর নিরাপত্তার সতর্কতা সহজভাবে দেওয়া হলো।</p>\n<h2>এক নজরে</h2>\n<table><tr><th>কাজ</th><th>সহজ উপায়</th></tr><tr><td>PDF-এ লেখা/নাম/তারিখ বসানো</td><td>Adobe Acrobat Reader অ্যাপের Fill &amp; Sign, অথবা Google Drive-এর annotate অপশন</td></tr><tr><td>স্বাক্ষর বসানো</td><td>Acrobat-এ আঙুলে এঁকে বা ছবি তুলে স্বাক্ষর তৈরি করে বসানো যায়</td></tr><tr><td>হাইলাইট/দাগ দেওয়া</td><td>Google Drive বা Acrobat-এর comment/markup টুল</td></tr><tr><td>পেজ ঘোরানো/সাজানো</td><td>Acrobat-এর organize pages (কিছু সুবিধা পেইড হতে পারে)</td></tr><tr><td>খরচ</td><td>মূল কাজগুলো ফ্রি; উন্নত এডিটিংয়ে সাবস্ক্রিপশন চাইতে পারে</td></tr></table>\n<h2>প্রথমে সঠিক অ্যাপ বেছে নিন</h2>\n<ul><li><strong>Adobe Acrobat Reader</strong> (Android/iPhone, ফ্রি): PDF খোলা, Fill &amp; Sign দিয়ে লেখা ও স্বাক্ষর বসানো, হাইলাইট-কমেন্ট — মোবাইলে PDF সাইনের জন্য সবচেয়ে নির্ভরযোগ্য অফিসিয়াল অ্যাপ।</li><li><strong>Google Drive</strong> (Android-এ সাধারণত আগে থেকেই থাকে): Drive-এ PDF খুলে annotate করে লেখা/দাগ দেওয়া যায়; স্বাক্ষরের জন্য Acrobat বেশি সুবিধাজনক।</li><li><strong>Microsoft OneDrive / Microsoft 365 অ্যাপ</strong>: PDF দেখা ও annotate করার সুবিধা আছে।</li></ul>\n<p>অজানা ওয়েবসাইটে ব্যক্তিগত বা অফিসিয়াল PDF আপলোড করে এডিট করবেন না — নথিতে জাতীয় পরিচয়পত্র নম্বর, স্বাক্ষর বা আর্থিক তথ্য থাকলে তা অন্যের সার্ভারে চলে যায়। অফিসিয়াল অ্যাপ ব্যবহার করাই নিরাপদ।</p>\n<h2>PDF-এ লেখা যোগ করার ধাপ (Acrobat)</h2>\n<ol><li>Play Store/App Store থেকে <strong>Adobe Acrobat Reader</strong> ইনস্টল করুন (প্রকাশক Adobe যাচাই করে নিন)।</li><li>PDF ফাইলটি Acrobat দিয়ে খুলুন — ফাইল ম্যানেজার বা WhatsApp/ইমেইল থেকে ফাইলটি বেছে “Open with Acrobat” দিন।</li><li>নিচের বা উপরের মেনু থেকে <strong>Fill &amp; Sign</strong> অপশনে যান।</li><li>যেখানে লিখতে চান সেখানে ট্যাপ করুন, লেখা বসান। লেখার আকার ও রং টুলবার থেকে বদলানো যায়।</li><li>সব লেখা বসানো হলে সেভ করুন — অ্যাপ সাধারণত নতুন কপি হিসেবে সেভ করে, মূল ফাইল অক্ষত থাকে।</li></ol>\n<h2>স্বাক্ষর বসানোর ধাপ</h2>\n<ol><li>Fill &amp; Sign মোডে <strong>স্বাক্ষর (pen/sign) আইকনে</strong> ট্যাপ করুন।</li><li>প্রথমবার হলে স্বাক্ষর তৈরি করুন: সাদা জায়গায় আঙুল দিয়ে নিজের স্বাক্ষর আঁকুন, অথবা কাগজে করা স্বাক্ষরের ছবি তুলে নিন।</li><li>তৈরি স্বাক্ষরটি ডকুমেন্টে বসিয়ে আঙুল টেনে ঠিক জায়গায় নিন, কোণ টেনে আকার ছোট-বড় করুন।</li><li>নাম ও তারিখের ঘর থাকলে একইভাবে লেখা বসিয়ে দিন।</li><li>সেভ করে নতুন ফাইলটি পাঠান — মূল ফাইলটি নিজের কাছে রেখে দিন।</li></ol>\n<p>মনে রাখবেন, মোবাইলে বসানো এই স্বাক্ষর হলো ছবির মতো ইলেকট্রনিক স্বাক্ষর। যেখানে আইনগত ডিজিটাল সার্টিফিকেটভিত্তিক স্বাক্ষর বা হাতে করা মূল স্বাক্ষর বাধ্যতামূলক, সেখানে সংশ্লিষ্ট কর্তৃপক্ষের নির্দেশনা অনুসরণ করুন — আগেই জেনে নিন মোবাইলের স্বাক্ষর গ্রহণযোগ্য কি না।</p>\n<h2>পেজ সাজানো ও অন্যান্য কাজ</h2>\n<ul><li><strong>পেজ ঘোরানো:</strong> স্ক্যান করা পেজ উল্টো থাকলে Acrobat-এর organize/rotate অপশনে ঠিক করা যায়; কিছু সুবিধা পেইড সংস্করণে থাকতে পারে।</li><li><strong>হাইলাইট ও কমেন্ট:</strong> গুরুত্বপূর্ণ লাইনে হাইলাইট বা পাশে মন্তব্য যোগ করে অন্যের কাছে পাঠানো যায়।</li><li><strong>একাধিক PDF জোড়া দেওয়া:</strong> আবেদনের সঙ্গে সব কাগজ এক ফাইলে পাঠাতে চাইলে merge সুবিধা লাগে — এটি অনেক অ্যাপে পেইড; দরকার হলে অফিসিয়াল অ্যাপের ফ্রি সীমা যাচাই করে নিন।</li><li><strong>সেভ ও শেয়ার:</strong> সেভ করা ফাইল WhatsApp, ইমেইল বা Drive দিয়ে সরাসরি পাঠানো যায়। পাঠানোর আগে ফাইলটি খুলে দেখে নিন স্বাক্ষর ও লেখা ঠিক জায়গায় বসেছে কি না।</li></ul>\n<h2>সতর্কতা</h2>\n<ul><li><strong>অজানা ওয়েবসাইটে আপলোড নয়:</strong> “free PDF editor” নামের অচেনা সাইটে ব্যক্তিগত নথি তুলবেন না।</li><li><strong>স্বাক্ষরের ছবি সুরক্ষিত রাখুন:</strong> নিজের স্বাক্ষরের ছবি অন্যের মোবাইলে বা পাবলিক জায়গায় রাখবেন না; দোকানের কম্পিউটারে কাজ করালে ফাইল মুছে দিয়ে আসুন।</li><li><strong>মূল ফাইল আলাদা রাখুন:</strong> এডিট সব সময় কপিতে করুন, যাতে ভুল হলে আবার শুরু করা যায়।</li><li><strong>গ্রহণযোগ্যতা যাচাই করুন:</strong> সরকারি আবেদন বা দলিলের ক্ষেত্রে মোবাইলের ইলেকট্রনিক স্বাক্ষর চলবে কি না আগেই নিশ্চিত হোন।</li></ul>\n<h2>সাধারণ প্রশ্ন (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. মোবাইলে PDF সাইন করতে কোন অ্যাপ সবচেয়ে ভালো?</summary><p>Adobe Acrobat Reader-এর Fill &amp; Sign সুবিধা ফ্রিতেই লেখা ও স্বাক্ষর বসাতে দেয় এবং এটি Adobe-এর অফিসিয়াল অ্যাপ। Android ও iPhone দুটোতেই পাওয়া যায়।</p></details><details><summary>২. স্বাক্ষর কি আঙুল দিয়ে আঁকতে হবে?</summary><p>আঙুল দিয়ে আঁকা যায়, আবার কাগজে করা স্বাক্ষরের ছবি তুলেও বসানো যায়। কাগজের স্বাক্ষরের ছবি সাধারণত বেশি পরিষ্কার ও স্বাভাবিক দেখায়।</p></details><details><summary>৩. PDF এডিট করলে মূল ফাইল নষ্ট হয়ে যাবে?</summary><p>সাধারণত অ্যাপ নতুন কপি হিসেবে সেভ করে, মূল ফাইল অক্ষত থাকে। তবু সেভের সময় “Save a copy” বেছে নিলে নিশ্চিন্ত থাকা যায়।</p></details><details><summary>৪. মোবাইলের স্বাক্ষর কি সরকারি কাজে চলবে?</summary><p>সব ক্ষেত্রে নয়। এটি ছবিভিত্তিক ইলেকট্রনিক স্বাক্ষর; যেখানে মূল হাতে-করা স্বাক্ষর বা ডিজিটাল সার্টিফিকেট বাধ্যতামূলক, সেখানে কর্তৃপক্ষের নির্দেশনা মানতে হবে। পাঠানোর আগে গ্রহণযোগ্যতা জেনে নিন।</p></details><details><summary>৫. অনলাইন ওয়েবসাইটে PDF এডিট করা কি নিরাপদ?</summary><p>ব্যক্তিগত বা অফিসিয়াল নথির ক্ষেত্রে নিরাপদ নয় — ফাইল অন্যের সার্ভারে আপলোড হয়। অফিসিয়াল অ্যাপ (Acrobat, Google Drive, OneDrive) ব্যবহার করুন।</p></details></div>\n<h2>অফিসিয়াল তথ্যসূত্র</h2>\n<ul><li>Adobe Acrobat — PDF স্বাক্ষর করার অফিসিয়াল নির্দেশনা: <a href=\"https://helpx.adobe.com/acrobat/using/signing-pdfs.html\" rel=\"noopener\">https://helpx.adobe.com/acrobat/using/signing-pdfs.html</a></li><li>Google Drive — PDF-এ annotate করার নির্দেশনা: <a href=\"https://support.google.com/drive/answer/2456903\" rel=\"noopener\">https://support.google.com/drive/answer/2456903</a></li><li>Microsoft OneDrive — অনলাইন PDF এডিটর: <a href=\"https://www.microsoft.com/en-us/microsoft-365/onedrive/online-pdf-editor\" rel=\"noopener\">https://www.microsoft.com/en-us/microsoft-365/onedrive/online-pdf-editor</a></li></ul>\n<p>সূত্রগুলো যাচাই করা হয়েছে ১৭ ডিসেম্বর ২০২৬।</p>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a></li><li><a href=\"/blogs/pdf-rojer-5-kaj/\">PDF দিয়ে রোজের ৫ কাজ</a></li><li><a href=\"/blogs/professional-cv-banano-guide/\">প্রফেশনাল CV বানানোর গাইড</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য। অ্যাপের সুবিধা সংস্করণভেদে বদলাতে পারে; সর্বশেষ অফিসিয়াল নির্দেশনা প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/40-mobile-pdf-edit-sign-cover.webp", "cover_alt": "মোবাইলে PDF এডিট ও সাইন গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "মোবাইলে PDF এডিট ও সাইন করার নিয়ম | Repdoc", "meta_desc": "মোবাইলে PDF-এ লেখা ও স্বাক্ষর বসানোর নিয়ম: Adobe Acrobat Fill & Sign ধাপ, স্বাক্ষরের ছবি, পেজ সাজানো আর নিরাপত্তা সতর্কতা।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "PDF এডিট, PDF সাইন, মোবাইলে স্বাক্ষর, Adobe Acrobat, Fill and Sign", "related": ["mobile-scan-pdf-banano-niyom", "pdf-rojer-5-kaj", "professional-cv-banano-guide", "chatgpt-diye-bangla-lekha-dorkhast-tutorial"]}]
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
