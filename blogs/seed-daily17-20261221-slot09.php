<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 09:00 google docs bangla typing 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot09') { http_response_code(404); exit('Not found'); }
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
[{"slug": "google-docs-bangla-typing-tutorial", "title": "Google Docs-এ বাংলা টাইপিং ও ভয়েস টাইপিং টিউটোরিয়াল", "excerpt": "ফন্ট ইনস্টল ছাড়াই Google Docs-এ কিবোর্ড ও ভয়েসে বাংলা লেখা, বাংলা ফন্ট বাছাই, PDF/Word ডাউনলোড ও নিরাপদ শেয়ারের ধাপে ধাপে নিয়ম।", "content_html": "<p>কম্পিউটারে বাংলা ফন্ট বা কিবোর্ড সেটআপ না থাকলেও <strong>Google Docs</strong>-এ বাংলা দরখাস্ত, চিঠি বা নোট লেখা যায় — কিবোর্ড দিয়েও, মুখে বলেও (ভয়েস টাইপিং)। কোনো সফটওয়্যার ইনস্টল লাগে না, লেখা Google Drive-এ নিজে নিজেই সেভ হয়, আর শেষে PDF বা Word ফাইল ডাউনলোড করে প্রিন্ট/শেয়ার করা যায়। এই টিউটোরিয়ালে ধাপে ধাপে পুরো প্রক্রিয়াটা সাজানো হয়েছে।</p>\n<h2>শুরু করার আগে যা লাগবে</h2>\n<ul>\n<li>একটি <strong>Google অ্যাকাউন্ট</strong> (Gmail থাকলেই হবে)।</li>\n<li>কম্পিউটারে <strong>Chrome, Edge বা Safari</strong>-এর হালনাগাদ সংস্করণ — ভয়েস টাইপিংয়ের জন্য Google-এর অফিসিয়াল হেল্পে এই ব্রাউজারগুলোর কথা বলা আছে।</li>\n<li>ভয়েস টাইপিংয়ের জন্য সচল <strong>মাইক্রোফোন</strong> ও ইন্টারনেট সংযোগ।</li>\n</ul>\n<h2>ধাপ ১: Docs খুলে নতুন ডকুমেন্ট বানান</h2>\n<ol>\n<li>ব্রাউজারে <strong>docs.google.com</strong>-এ গিয়ে Google অ্যাকাউন্টে সাইন ইন করুন।</li>\n<li><strong>Blank</strong> (খালি ডকুমেন্ট) বেছে নিন, ওপরে ডকুমেন্টের নাম দিন — যেমন “ছুটির দরখাস্ত”।</li>\n<li>লেখা শুরু করলেই তা Drive-এ অটো-সেভ হতে থাকে; আলাদা করে সেভ বাটন চাপতে হয় না।</li>\n</ol>\n<h2>ধাপ ২: কিবোর্ডে বাংলা লেখা (Input Tools)</h2>\n<p>কম্পিউটারে বাংলা কিবোর্ড থাকলে সরাসরি টাইপ করুন। না থাকলে Docs-এর নিজের <strong>Input Tools</strong> ব্যবহার করুন:</p>\n<ol>\n<li>মেনু থেকে <strong>File → Language</strong>-এ গিয়ে <strong>বাংলা</strong> বেছে নিন। নন-ল্যাটিন ভাষা বাছলে টুলবারে Input Tools মেনু দেখা যাবে (শর্টকাট: <strong>Ctrl + Alt + Shift + K</strong>)।</li>\n<li><strong>Phonetic input</strong> বাছলে ইংরেজি হরফে উচ্চারণ লিখলেই বাংলা শব্দের প্রস্তাব আসবে — যেমন “ami” লিখলে “আমি”। সঠিক প্রস্তাবটিতে ক্লিক করুন।</li>\n<li>চাইলে <strong>Keyboard input</strong>-এ পর্দার ভার্চুয়াল কিবোর্ড দিয়েও অক্ষর বসানো যায়।</li>\n</ol>\n<p>কম্পিউটারে স্থায়ীভাবে বাংলা ফন্ট/কিবোর্ড সেটআপ করতে চাইলে দেখুন: <a href=\"/blogs/computer-bangla-font-install-bijoy-unijoy-somosya/\">কম্পিউটারে বাংলা ফন্ট ইনস্টল ও বিজয়-ইউনিজয় সমস্যা</a>।</p>\n<h2>ধাপ ৩: বাংলা ফন্ট বাছাই</h2>\n<p>লেখা সিলেক্ট করে টুলবারের ফন্ট তালিকা থেকে বাংলা ফন্ট বেছে নিন — Docs-এ সাধারণত <strong>Noto Sans Bengali</strong>, <strong>Hind Siliguri</strong> জাতীয় ফন্ট পাওয়া যায় (তালিকা বদলাতে পারে)। “Add fonts” থেকে আরও ফন্ট যোগ করা যায়। প্রিন্টের জন্য পরিষ্কার, বড় আকারের (১২–১৪ পয়েন্ট) ফন্ট ভালো। মনে রাখবেন: Word (.docx) ডাউনলোড করে অন্য কম্পিউটারে খুললে সেখানে ওই ফন্ট না থাকলে লেখা অন্য ফন্টে দেখাতে পারে — চূড়ান্ত কপি পাঠাতে <strong>PDF</strong> নিরাপদ।</p>\n<h2>ধাপ ৪: ভয়েস টাইপিংয়ে মুখে বলে বাংলা লেখা</h2>\n<ol>\n<li>ডকুমেন্ট খুলে মেনু থেকে <strong>Tools → Voice typing</strong> বেছে নিন; মাইক্রোফোনের বাক্স আসবে।</li>\n<li>বাক্সের ভাষা তালিকা থেকে <strong>বাংলা (বাংলাদেশ)</strong> বেছে নিন — ভাষা না বদলালে ইংরেজি হিসেবে শুনে ভুল লিখবে।</li>\n<li>মাইক্রোফোন আইকনে ক্লিক করে পরিষ্কার উচ্চারণে, স্বাভাবিক গতিতে বলুন। ব্রাউজার মাইক্রোফোনের অনুমতি চাইলে <strong>Allow</strong> দিন।</li>\n<li>শেষ হলে আবার মাইক্রোফোনে ক্লিক করে বন্ধ করুন, তারপর পুরো লেখাটা পড়ে ভুল শব্দ ঠিক করুন — নাম, তারিখ ও সংখ্যায় ভুল হওয়ার সম্ভাবনা বেশি।</li>\n</ol>\n<p>মোবাইলে মুখে বলে বাংলা লিখতে চাইলে দেখুন: <a href=\"/blogs/mobile-voice-diye-bangla-typing-niyom/\">মোবাইলে ভয়েস দিয়ে বাংলা টাইপিং</a>। দরখাস্তের খসড়া সাজাতে AI-এর সাহায্য নেওয়ার নিয়ম: <a href=\"/blogs/chatgpt-diye-bangla-lekha-dorkhast-tutorial/\">ChatGPT দিয়ে বাংলা লেখা ও দরখাস্ত</a>।</p>\n<h2>ধাপ ৫: PDF/Word ডাউনলোড ও শেয়ার</h2>\n<ul>\n<li><strong>ডাউনলোড:</strong> File → Download → <strong>PDF document (.pdf)</strong> অথবা <strong>Microsoft Word (.docx)</strong> বেছে নিন।</li>\n<li><strong>শেয়ার:</strong> ওপরের <strong>Share</strong> বাটনে নির্দিষ্ট ব্যক্তির ইমেইল দিয়ে Viewer/Commenter/Editor অধিকার দিন। “লিংক যার কাছে আছে সবাই দেখতে পারবে” জাতীয় সেটিং ব্যক্তিগত কাগজের জন্য এড়িয়ে চলুন।</li>\n<li><strong>প্রিন্ট:</strong> File → Print; প্রিন্টের আগে পৃষ্ঠা সেটআপ (A4) ও মার্জিন দেখে নিন।</li>\n</ul>\n<h2>সাধারণ সমস্যা ও সমাধান</h2>\n<ul>\n<li><strong>ভয়েস টাইপিং মেনু নেই/কাজ করছে না:</strong> হালনাগাদ Chrome/Edge/Safari ব্যবহার করুন, মাইক্রোফোন চালু ও ব্রাউজারে অনুমতি দেওয়া আছে কি না দেখুন। অফিসের Workspace অ্যাকাউন্টে অ্যাডমিন ফিচারটি বন্ধ রাখতে পারেন — Google-এর হেল্পে এ কথা বলা আছে।</li>\n<li><strong>বাংলা বললেও ইংরেজি লিখছে:</strong> Voice typing বাক্সের ভাষা বাংলা করা হয়নি — ধাপ ৪ অনুযায়ী বদলে নিন।</li>\n<li><strong>যুক্তাক্ষর ভাঙছে:</strong> বাংলা ফন্ট (Noto Sans Bengali/Hind Siliguri) বেছে নিন; পুরনো Bijoy-ধাঁচের লেখা কপি-পেস্ট করলে এমন হতে পারে, সেক্ষেত্রে Unicode-এ নতুন করে লিখুন।</li>\n<li><strong>লেখা হারিয়ে যাওয়ার ভয়:</strong> Docs অটো-সেভ করে; File → Version history থেকে আগের সংস্করণও ফেরত আনা যায়।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. Google Docs-এ বাংলা লিখতে কি ফন্ট ইনস্টল করতে হয়?</summary><p>না। Docs-এর নিজের বাংলা ফন্ট ও Input Tools দিয়েই ব্রাউজারে বাংলা লেখা যায়; কম্পিউটারে আলাদা ফন্ট ইনস্টল বাধ্যতামূলক নয়।</p></details>\n<details><summary>২. ভয়েস টাইপিংয়ে বাংলা বললে কি বাংলাতেই লিখবে?</summary><p>Voice typing বাক্সে ভাষা “বাংলা (বাংলাদেশ)” বেছে নিলে বাংলা লিখবে। ভাষা ইংরেজি থাকলে ভুল লিখবে, তাই শুরুতেই ভাষা বদলে নিন।</p></details>\n<details><summary>৩. কোন ব্রাউজারে ভয়েস টাইপিং কাজ করে?</summary><p>Google-এর অফিসিয়াল হেল্প অনুযায়ী হালনাগাদ Chrome, Edge ও Safari-তে কাজ করে; মাইক্রোফোন চালু ও অনুমতি দেওয়া থাকতে হবে।</p></details>\n<details><summary>৪. লেখা PDF বা Word ফাইলে নামাব কীভাবে?</summary><p>File → Download থেকে PDF document (.pdf) বা Microsoft Word (.docx) বেছে নিলেই ফাইল ডাউনলোড হবে।</p></details>\n<details><summary>৫. দরখাস্ত অন্য কাউকে পাঠাতে PDF নাকি Word ভালো?</summary><p>চূড়ান্ত কপির জন্য PDF ভালো — ফন্ট ও সাজানো ঠিক থাকে। সম্পাদনার দরকার হলে Word (.docx) বা Share দিয়ে Editor অধিকার দিন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/chatgpt-diye-bangla-lekha-dorkhast-tutorial/\">ChatGPT দিয়ে বাংলা লেখা ও দরখাস্ত</a></li><li><a href=\"/blogs/mobile-voice-diye-bangla-typing-niyom/\">মোবাইলে ভয়েস দিয়ে বাংলা টাইপিং</a></li><li><a href=\"/blogs/computer-bangla-font-install-bijoy-unijoy-somosya/\">কম্পিউটারে বাংলা ফন্ট ইনস্টল ও বিজয়-ইউনিজয় সমস্যা</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Google Docs Editors Help — Type &amp; edit with your voice, Translate documents or write in a different language, Download a file (support.google.com), ২১ ডিসেম্বর ২০২৬ যাচাই করা। মেনু ও ফিচার বদলাতে পারে — চূড়ান্ত তথ্যের জন্য অফিসিয়াল হেল্পই প্রযোজ্য।</em></p>\n", "cover_image": "blogs/uploads/102-google-docs-bangla-cover.webp", "cover_alt": "Google Docs বাংলা টাইপিং গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Google Docs বাংলা টাইপিং ও ভয়েস টাইপিং | Repdoc", "meta_desc": "Google Docs-এ বাংলা টাইপিং: Input Tools-এ ফনেটিক লেখা, বাংলা ভয়েস টাইপিং চালু, ফন্ট বাছাই, PDF/Word ডাউনলোড ও শেয়ারের পূর্ণ টিউটোরিয়াল।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "Google Docs, বাংলা টাইপিং, ভয়েস টাইপিং, দরখাস্ত", "related": ["chatgpt-diye-bangla-lekha-dorkhast-tutorial", "mobile-voice-diye-bangla-typing-niyom", "computer-bangla-font-install-bijoy-unijoy-somosya"]}]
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
