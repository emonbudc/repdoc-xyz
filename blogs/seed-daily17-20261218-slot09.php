<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 09:00 chobi theke lekha copy ocr niyom 2026-12-18. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1218-slot09') { http_response_code(404); exit('Not found'); }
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
[{"slug": "chobi-theke-lekha-copy-ocr-niyom", "title": "ছবি থেকে লেখা কপি করার নিয়ম: Google Lens দিয়ে বাংলা লেখা তোলা", "excerpt": "Google Lens দিয়ে ছবি, স্ক্রিনশট ও কাগজ থেকে বাংলা লেখা কপি, অনুবাদ ও সেভ করার ধাপে ধাপে নিয়ম — Select text, Translate ও সাধারণ ভুলের সমাধানসহ।", "content_html": "<p>কাগজের নোটিশ, বইয়ের পৃষ্ঠা, দোকানের সাইনবোর্ড কিংবা কারও পাঠানো স্ক্রিনশট — ছবিতে থাকা লেখা হাতে টাইপ করতে গেলে সময়ও যায়, ভুলও হয়। Google Lens দিয়ে ছবির লেখা সরাসরি কপি করে নোট, মেসেজ বা ডকুমেন্টে বসানো যায়। এই পদ্ধতিকে সাধারণভাবে OCR বলা হয়। নিচে মোবাইলে ধাপে ধাপে পুরো নিয়ম দেওয়া হলো।</p>\n<h2>Google Lens কোথায় পাবেন</h2>\n<p>Android ফোনে Google অ্যাপ খুললে সার্চ বারের ডান পাশে Lens আইকন (ছোট ক্যামেরা চিহ্ন) থাকে। এছাড়া Google Photos অ্যাপে যেকোনো ছবি খুললেও Lens বাটন পাওয়া যায়। iPhone-এও Google অ্যাপ বা Google Photos থেকে Lens ব্যবহার করা যায়, তবে ফোনের নিজের ক্যামেরা অ্যাপ থেকে সরাসরি Lens পাওয়া যায় না।</p>\n<h2>ছবি থেকে লেখা কপি করার ধাপ</h2>\n<ol><li>1. Google অ্যাপ খুলে সার্চ বারের Lens আইকনে ট্যাপ করুন।</li><li>2. \"Search with your camera\" অংশে <strong>Search</strong> অপশন বেছে নিন।</li><li>3. সরাসরি কাগজের ছবি তুলতে ক্যামেরা ধরে শাটার বাটনে ট্যাপ করুন। আগে তোলা ছবি বা স্ক্রিনশট হলে নিচের <strong>Screenshots</strong> অংশ থেকে ছবিটি বেছে নিন।</li><li>4. লেখার ওপর ট্যাপ করুন, অথবা সিলেকশন বক্সের কোণ টেনে নির্দিষ্ট অংশ ঘিরে ধরুন।</li><li>5. <strong>Select text</strong> বাটনে ট্যাপ করুন। লেখার চারপাশে একটি মেনু আসবে।</li><li>6. মেনু থেকে <strong>Copy</strong> চাপলেই লেখা কপি হয়ে যাবে। এরপর নোট, WhatsApp, Messenger বা ডকুমেন্টে পেস্ট করুন।</li></ol>\n<p>একই মেনুতে আরও অপশন থাকে — <strong>Listen</strong> চাপলে লেখা শুনতে পারবেন, <strong>Translate</strong> চাপলে অনুবাদ পাবেন, আর লেখাটি ফোন নম্বর হলে কল বা কন্টাক্টে সেভ করার, ইমেইল হলে মেইল পাঠানোর এবং ওয়েব লিংক হলে সরাসরি খোলার অপশনও আসতে পারে।</p>\n<h2>Google Photos থেকে লেখা তোলা</h2>\n<p>গ্যালারিতে থাকা পুরোনো ছবির জন্য এই পদ্ধতি সুবিধাজনক:</p>\n<ol><li>1. Google Photos অ্যাপে ছবিটি খুলুন।</li><li>2. Lens বাটনে ট্যাপ করুন (কোনো ফোনে <strong>More</strong> মেনুর ভেতরে Google Lens থাকতে পারে)।</li><li>3. ছবির লেখার ওপর ট্যাপ করে যেসব শব্দ দরকার সেগুলো সিলেক্ট করুন।</li><li>4. <strong>Copy text</strong> চেপে কপি করে যেখানে দরকার পেস্ট করুন।</li></ol>\n<h2>বাংলা লেখা কপি করার সময় খেয়াল রাখুন</h2>\n<p>ছাপানো বাংলা লেখা Lens সাধারণত ভালোই ধরতে পারে, তবে কয়েকটি বিষয়ে সতর্ক থাকতে হয়:</p>\n<ul><li><strong>আলো ও ঝাপসা:</strong> অন্ধকারে তোলা বা ঝাপসা ছবিতে যুক্তাক্ষর ও মাত্রা ভুল হতে পারে। দিনের আলোয়, কাগজ সোজা রেখে ছবি তুলুন।</li><li><strong>হাতের লেখা:</strong> পরিষ্কার হাতের লেখা কিছুটা ধরা পড়লেও ভুলের সম্ভাবনা বেশি। কপি করার পর অবশ্যই মিলিয়ে দেখুন।</li><li><strong>সংখ্যা যাচাই:</strong> NID নম্বর, মোবাইল নম্বর বা টাকার অঙ্কের মতো গুরুত্বপূর্ণ সংখ্যা কপি করার পর মূল কাগজের সঙ্গে অক্ষরে অক্ষরে মিলিয়ে নিন। একটি সংখ্যা ভুল হলেই আবেদন বা লেনদেনে সমস্যা হতে পারে।</li><li><strong>লাইন ভাঙা:</strong> বইয়ের দুই কলামের লেখা একসঙ্গে সিলেক্ট করলে লাইনের ক্রম এলোমেলো হতে পারে। কলাম অনুযায়ী আলাদা করে সিলেক্ট করুন।</li></ul>\n<h2>ছবির লেখা অনুবাদ করা</h2>\n<p>ইংরেজি নোটিশ বা পণ্যের লেবেল বাংলায় বুঝতে Lens-এর <strong>Translate</strong> অপশন কাজে লাগে। Lens খুলে নিচের মোডগুলো থেকে Translate বেছে নিন, ক্যামেরা লেখার দিকে ধরুন বা সংরক্ষিত ছবি বেছে নিন। ভাষার ড্রপডাউনে একদিকে মূল ভাষা (বা Detect language) ও অন্যদিকে বাংলা বেছে দিলে অনুবাদ মূল লেখার ওপরেই দেখা যাবে। Google জানিয়েছে, Lens Google Translate-এর সব ভাষাতেই অনুবাদ করতে পারে।</p>\n<h2>লেখা সেভ ও শেয়ার করা</h2>\n<p>কপি করা লেখা সরাসরি Google Docs, নোট অ্যাপ বা মেসেজে পেস্ট করে সেভ রাখুন। দোকানের কাজে কাস্টমারের কাগজ থেকে নাম-ঠিকানা তুললে কপি করা লেখা আগে নিজের নোটে রেখে যাচাই করে তারপর ফরমে বসান — এতে টাইপের ভুল অনেক কমে। কাগজের ছবি থেকে পুরো ডকুমেন্ট PDF বানাতে চাইলে আমাদের <a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a> গাইডটি দেখুন, আর ছবি ছাড়া মুখে বলে বাংলা লিখতে চাইলে <a href=\"/blogs/mobile-voice-diye-bangla-typing-niyom/\">মোবাইলে ভয়েস দিয়ে বাংলা টাইপিংয়ের নিয়ম</a> কাজে লাগবে। PDF-এর ভেতরে সই বা লেখা যোগ করতে হলে <a href=\"/blogs/mobile-pdf-edit-sign-korar-niyom/\">মোবাইলে PDF এডিট ও সই করার নিয়ম</a> গাইডটি অনুসরণ করুন।</p>\n<h2>সাধারণ ভুল ও সমাধান</h2>\n<ul><li><strong>Select text বাটন আসছে না:</strong> ছবিটি আরও কাছ থেকে, সোজা করে আবার তুলুন। লেখা খুব ছোট হলে Lens ধরতে পারে না।</li><li><strong>ভুল ভাষা ধরছে:</strong> Translate মোডে ভাষা নিজে বেছে দিন; বাংলা লেখার ক্ষেত্রে মূল ভাষা Bengali সেট করুন।</li><li><strong>অর্ধেক লেখা কপি হচ্ছে:</strong> সিলেকশন বক্সের কোণ টেনে পুরো অংশ ঘিরে ধরুন, তারপর Select text চাপুন।</li><li><strong>ইন্টারনেট ছাড়া কাজ করছে না:</strong> Lens-এর ফল পেতে সাধারণত ইন্টারনেট সংযোগ লাগে। সংযোগ চালু করে আবার চেষ্টা করুন।</li></ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. Google Lens দিয়ে কি বাংলা লেখা কপি করা যায়?</summary><p>হ্যাঁ, ছাপানো বাংলা লেখা Lens দিয়ে সিলেক্ট করে কপি করা যায়। তবে যুক্তাক্ষর বা ঝাপসা ছবিতে ভুল হতে পারে, তাই কপির পর মিলিয়ে দেখা জরুরি।</p></details>\n<details><summary>২. স্ক্রিনশট থেকে লেখা তোলা যায় কি?</summary><p>যায়। Lens খুলে Screenshots অংশ থেকে স্ক্রিনশটটি বেছে নিলেই একইভাবে Select text করে কপি করা যায়। Google Photos থেকেও স্ক্রিনশট খুলে Lens ব্যবহার করা যায়।</p></details>\n<details><summary>৩. iPhone-এ Google Lens কীভাবে ব্যবহার করব?</summary><p>iPhone-এ Google অ্যাপ বা Google Photos অ্যাপ থেকে Lens ব্যবহার করা যায়। ফোনের নিজের ক্যামেরা অ্যাপ থেকে সরাসরি Lens পাওয়া যায় না।</p></details>\n<details><summary>৪. ছবির ইংরেজি লেখা বাংলায় অনুবাদ করা যাবে কি?</summary><p>যাবে। Lens-এর Translate মোডে মূল ভাষা ও বাংলা বেছে দিলে অনুবাদ ছবির লেখার ওপরেই দেখা যাবে।</p></details>\n<details><summary>৫. কপি করা লেখায় ভুল থাকলে কী করব?</summary><p>পেস্ট করার পর মূল ছবির সঙ্গে মিলিয়ে ভুল শব্দ ও সংখ্যা ঠিক করুন। ছবি ঝাপসা হলে ভালো আলোতে সোজা করে আবার ছবি তুলে চেষ্টা করুন।</p></details>\n</div>\n<h2>অফিসিয়াল তথ্যসূত্র</h2>\n<ul><li><a href=\"https://support.google.com/websearch/answer/14516623?hl=en&ref_topic=3180360&sjid=4931250012887183312-EU#zippy=%2Cselect-text\">Google Lens-এ লেখা সিলেক্ট করা — Google Search Help</a></li><li><a href=\"https://support.google.com/photos/answer/7539151?hl=en-IN\">ছবি ও চারপাশের তথ্য পাওয়া (Google Lens) — Google Photos Help</a></li></ul>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a></li><li><a href=\"/blogs/mobile-voice-diye-bangla-typing-niyom/\">মোবাইলে ভয়েস দিয়ে বাংলা টাইপিংয়ের নিয়ম</a></li><li><a href=\"/blogs/mobile-pdf-edit-sign-korar-niyom/\">মোবাইলে PDF এডিট ও সই করার নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্য যাচাই করা হয়েছে ১৮ ডিসেম্বর ২০২৬। অ্যাপের বাটন ও অপশনের অবস্থান আপডেট অনুযায়ী বদলাতে পারে।</em></p>", "cover_image": "blogs/uploads/51-chobi-theke-lekha-copy-cover.webp", "cover_alt": "ছবি থেকে লেখা কপি করার নিয়ম গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "ছবি থেকে লেখা কপি করার নিয়ম: Google Lens দিয়ে বাংলা লেখা তোলা | Repdoc", "meta_desc": "Google Lens দিয়ে ছবি ও স্ক্রিনশট থেকে বাংলা লেখা কপি করুন ধাপে ধাপে — Select text, অনুবাদ, সেভ ও ভুল ঠিক করার নিয়ম জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "Google Lens, ছবি থেকে লেখা কপি, OCR, বাংলা লেখা তোলা, মোবাইল টিপস", "related": ["mobile-scan-pdf-banano-niyom", "mobile-voice-diye-bangla-typing-niyom", "mobile-pdf-edit-sign-korar-niyom"]}]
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
