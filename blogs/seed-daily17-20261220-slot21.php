<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 21:00 notebooklm 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot21') { http_response_code(404); exit('Not found'); }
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
[{"slug": "notebooklm-diye-porashona-tutorial", "title": "NotebookLM দিয়ে পড়াশোনা ও নোট বানানোর টিউটোরিয়াল", "excerpt": "Google NotebookLM-এ বই/PDF/নোট সোর্স যোগ করে সারাংশ, প্রশ্নোত্তর, ফ্ল্যাশকার্ড ও অডিও ওভারভিউ বানানোর ধাপে ধাপে নিয়ম ও সীমাবদ্ধতা।", "content_html": "<p>বই, PDF, ক্লাস নোট আর ওয়েবপেজ — পড়ার উপকরণ অনেক, কিন্তু সারাংশ বানানো, প্রশ্নোত্তর তৈরি আর রিভিশনেই সময় যায় সবচেয়ে বেশি। Google-এর <strong>NotebookLM</strong> (বর্তমানে Google-এর হেল্প পেজে <strong>Gemini Notebook</strong> নামেও আসে) ঠিক এই কাজের জন্য: আপনি নিজের সোর্স (উপকরণ) যোগ করবেন, আর AI সেই সোর্সের ভিত্তিতেই সারাংশ, উত্তর ও নোট বানিয়ে দেবে। এই গাইডে ছাত্রদের জন্য ধাপে ধাপে পুরো নিয়ম সাজানো হয়েছে। বাংলা লেখার কাজে আরেকটি টুল দেখুন: <a href=\"/blogs/chatgpt-diye-bangla-lekha-dorkhast-tutorial/\">ChatGPT দিয়ে বাংলা লেখা ও দরখাস্ত বানানো</a>।</p>\n<h2>NotebookLM কী, কেন ছাত্রদের জন্য উপযোগী</h2>\n<ul>\n<li>এটি একটি <strong>সোর্স-ভিত্তিক</strong> AI নোটবুক: উত্তর আসে আপনার যোগ করা বই/নোট/PDF থেকে, ফলে উত্তরের পাশে <strong>সাইটেশন (তথ্যসূত্রের উল্লেখ)</strong> দেখে মূল জায়গাটি যাচাই করা যায়।</li>\n<li>একটি বিষয়ের জন্য একটি নোটবুক — যেমন “HSC বাংলা ১ম পত্র”, “বাংলাদেশের ইতিহাস” — এভাবে আলাদা রাখলে উত্তর গোছানো থাকে।</li>\n<li>সাধারণ চ্যাটবটের মতো যেকোনো প্রশ্ন নয়; সোর্সে যা নেই, তা নিয়ে উত্তর সীমিত হতে পারে — পড়াশোনার জন্য এটাই এর শক্তি।</li>\n</ul>\n<h2>শুরু করার ধাপ</h2>\n<ol>\n<li>ব্রাউজারে <strong>notebooklm.google.com</strong>-এ যান এবং নিজের Google অ্যাকাউন্ট দিয়ে সাইন ইন করুন। ঠিকানাটি নিজে টাইপ করুন — একই রকম দেখতে ভুয়া সাইটে পাসওয়ার্ড দেবেন না।</li>\n<li><strong>Create new</strong> / নতুন নোটবুক তৈরি করুন এবং বিষয়ের নাম দিন।</li>\n<li><strong>Add sources</strong> থেকে উপকরণ যোগ করুন (নিচের অংশ দেখুন)।</li>\n<li>সোর্স যোগ হলেই স্বয়ংক্রিয় সারাংশ ও প্রস্তাবিত প্রশ্ন আসতে পারে; চ্যাট ঘরে নিজের প্রশ্ন লিখুন।</li>\n</ol>\n<h2>কী কী সোর্স যোগ করা যায়</h2>\n<p>Google-এর হেল্প অনুযায়ী সাধারণত যোগ করা যায়:</p>\n<ul>\n<li><strong>PDF, Word, PowerPoint, টেক্সট/Markdown</strong> ফাইল এবং Google Docs/Slides/Sheets;</li>\n<li><strong>ওয়েবপেজের লিংক (URL)</strong> এবং ক্যাপশনসহ <strong>পাবলিক YouTube ভিডিও</strong>;</li>\n<li><strong>অডিও ফাইল</strong> (যেমন ক্লাস রেকর্ডিং), ছবি, কপি-পেস্ট করা টেক্সট ও নিজের নোট।</li>\n</ul>\n<p>বিনা পেইড প্ল্যানে সাধারণত প্রতি নোটবুকে <strong>৫০টি পর্যন্ত সোর্স</strong> রাখা যায় এবং একটি সোর্স সর্বোচ্চ প্রায় <strong>৫ লাখ শব্দ / ২০০ MB</strong> হতে পারে — সীমা প্ল্যান ও সময় অনুযায়ী বদলাতে পারে, অ্যাকাউন্টের হেল্প পেজে হালনাগাদ সীমা দেখে নিন। বইয়ের পৃষ্ঠা স্ক্যান করে PDF বানাতে দেখুন: <a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a>।</p>\n<h2>সারাংশ, প্রশ্নোত্তর ও নোট বানানো</h2>\n<ul>\n<li><strong>সারাংশ:</strong> “এই অধ্যায়ের মূল পয়েন্টগুলো বুলেট আকারে দাও” — এভাবে নির্দিষ্ট করে চাইলে গোছানো সারাংশ পাবেন।</li>\n<li><strong>প্রশ্নোত্তর:</strong> “পরীক্ষায় আসতে পারে এমন ১০টি সংক্ষিপ্ত প্রশ্ন ও উত্তর বানাও” বা “এই সংজ্ঞাটি সহজ বাংলায় বোঝাও”।</li>\n<li><strong>নোট সংরক্ষণ:</strong> ভালো উত্তরগুলো <strong>Save to note</strong> করে রাখুন; পরে নোটগুলো থেকেও নতুন সারাংশ/আউটলাইন বানানো যায়।</li>\n<li><strong>Studio প্যানেল:</strong> এখান থেকে রিপোর্ট/স্টাডি গাইড, মাইন্ড ম্যাপ, ফ্ল্যাশকার্ড, কুইজ ইত্যাদি আউটপুট বানানো যায় (ফিচার অ্যাকাউন্ট ও অঞ্চলভেদে ভিন্ন হতে পারে)।</li>\n</ul>\n<h2>অডিও ওভারভিউ: শুনে রিভিশন</h2>\n<p>Studio থেকে <strong>Audio Overview</strong> বানালে আপনার সোর্সের বিষয়বস্তু নিয়ে পডকাস্ট-ধাঁচের আলোচনা তৈরি হয় — হাঁটতে হাঁটতে বা যাতায়াতের সময় রিভিশনের জন্য দারুণ। ফরম্যাট (সংক্ষিপ্ত/গভীর আলোচনা ইত্যাদি) ও ভাষা বেছে নেওয়া যায়; বাংলা আউটপুটের মান সোর্সের ভাষা ও বিষয়ের ওপর নির্ভর করে, তাই গুরুত্বপূর্ণ তথ্য মূল বইয়ে মিলিয়ে নিন।</p>\n<h2>সীমাবদ্ধতা ও সতর্কতা</h2>\n<ul>\n<li><strong>AI ভুল করতে পারে:</strong> সারাংশ বা উত্তরকে চূড়ান্ত সত্য ধরে নেবেন না — সাইটেশন ধরে মূল সোর্স যাচাই করুন, বিশেষ করে তারিখ, সংখ্যা ও সংজ্ঞার ক্ষেত্রে।</li>\n<li><strong>সোর্সের মানই উত্তরের মান:</strong> ভুল বা পুরনো নোট যোগ করলে উত্তরও সেরকমই হবে; বিশ্বস্ত বই/শিক্ষকের নোট ব্যবহার করুন।</li>\n<li><strong>নিজের লেখা নিজে লিখুন:</strong> অ্যাসাইনমেন্ট হুবহু AI দিয়ে লিখিয়ে জমা দেওয়া শিক্ষাপ্রতিষ্ঠানের নিয়মের বিরুদ্ধে হতে পারে — বোঝা ও খসড়ার জন্য ব্যবহার করুন।</li>\n<li><strong>ব্যক্তিগত তথ্য:</strong> NID, পাসওয়ার্ড বা অন্যের ব্যক্তিগত নথি সোর্স হিসেবে আপলোড করবেন না। ছবি সম্পাদনার AI টুল দেখুন: <a href=\"/blogs/gemini-diye-chobi-edit-tutorial/\">Gemini দিয়ে ছবি এডিট করার টিউটোরিয়াল</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. NotebookLM কি ফ্রি ব্যবহার করা যায়?</summary><p>হ্যাঁ, Google অ্যাকাউন্ট দিয়ে বিনা পেইড প্ল্যানে ব্যবহার করা যায়, তবে নোটবুক/সোর্স/ব্যবহারের সীমা থাকে। বেশি সীমা পেইড Google AI প্ল্যানে পাওয়া যায়।</p></details>\n<details><summary>২. বাংলা বই বা নোট দিয়ে কাজ করবে?</summary><p>বাংলা PDF/টেক্সট সোর্স যোগ করে বাংলায় প্রশ্ন করা যায়; ফলাফলের মান স্ক্যানের স্পষ্টতা ও টেক্সটের মানের ওপর নির্ভর করে। ঝাপসা স্ক্যানের বদলে পরিষ্কার PDF দিন।</p></details>\n<details><summary>৩. এক নোটবুকে কয়টি সোর্স রাখা যায়?</summary><p>বিনা পেইড প্ল্যানে সাধারণত ৫০টি পর্যন্ত; সীমা বদলাতে পারে বলে হেল্প পেজে হালনাগাদ তথ্য দেখে নিন।</p></details>\n<details><summary>৪. উত্তর কি শুধু আমার সোর্স থেকেই আসে?</summary><p>মূলত হ্যাঁ — এটাই NotebookLM-এর বৈশিষ্ট্য, এবং উত্তরে সাইটেশন থাকে। তবু গুরুত্বপূর্ণ তথ্য মূল সোর্সে যাচাই করে নিন।</p></details>\n<details><summary>৫. অডিও ওভারভিউ বাংলায় পাওয়া যাবে?</summary><p>ভাষা বেছে নেওয়ার সুযোগ থাকে; বাংলা আউটপুটের প্রাপ্যতা ও মান অ্যাকাউন্ট/সোর্সভেদে ভিন্ন হতে পারে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/chatgpt-diye-bangla-lekha-dorkhast-tutorial/\">ChatGPT দিয়ে বাংলা লেখা ও দরখাস্ত বানানো</a></li><li><a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a></li><li><a href=\"/blogs/gemini-diye-chobi-edit-tutorial/\">Gemini দিয়ে ছবি এডিট করার টিউটোরিয়াল</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Google-এর NotebookLM/Gemini Notebook হেল্প পেজ ও notebooklm.google.com (২০ ডিসেম্বর ২০২৬ যাচাই করা)। ফিচার ও সীমা বদলাতে পারে — চূড়ান্ত তথ্যের জন্য Google-এর হেল্প পেজই প্রযোজ্য।</em></p>\n", "cover_image": "blogs/uploads/97-notebooklm-cover.webp", "cover_alt": "NotebookLM দিয়ে পড়াশোনা গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "NotebookLM দিয়ে পড়াশোনা ও নোট বানানো | Repdoc", "meta_desc": "NotebookLM টিউটোরিয়াল: সোর্স যোগ, সারাংশ ও প্রশ্নোত্তর, Studio নোট, অডিও ওভারভিউ এবং যাচাইয়ের সতর্কতা — ছাত্রদের জন্য ধাপে ধাপে।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "NotebookLM, পড়াশোনা, AI নোট, Gemini Notebook", "related": ["chatgpt-diye-bangla-lekha-dorkhast-tutorial", "mobile-scan-pdf-banano-niyom", "gemini-diye-chobi-edit-tutorial"]}]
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
