<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 15:00 zoom meeting join 2026-12-25. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1225-slot15') { http_response_code(404); exit('Not found'); }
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
[{"slug": "zoom-meeting-join-korar-niyom", "title": "Zoom মিটিংয়ে জয়েন করার নিয়ম: মোবাইল ও কম্পিউটার", "excerpt": "Zoom লিংক বা মিটিং আইডি ও পাসকোড দিয়ে মোবাইল-কম্পিউটারে জয়েন, অ্যাপ ছাড়া ব্রাউজারে জয়েন, মাইক-ক্যামেরা ও শব্দের সমস্যার সমাধান জানুন।", "content_html": "<p>অনলাইন ক্লাস, অফিস মিটিং বা প্রশিক্ষণের জন্য হোস্ট <strong>Zoom মিটিংয়ের লিংক</strong> পাঠালে অনেকেই বুঝতে পারেন না — অ্যাপ লাগবে কি না, পাসকোড কোথায় দেবেন, মাইক-ক্যামেরা কীভাবে চালু করবেন। ভালো খবর হলো, অংশগ্রহণকারী হিসেবে জয়েন করতে সাধারণত <strong>Zoom অ্যাকাউন্ট লাগে না</strong>; লিংক অথবা মিটিং আইডি ও পাসকোড থাকলেই হয়। এই গাইডে মোবাইল ও কম্পিউটার থেকে জয়েনের ধাপ, অ্যাপ ছাড়া ব্রাউজারে জয়েন, মাইক-ক্যামেরা ও নাম বদলানো এবং শব্দ না এলে করণীয় সাজানো হয়েছে।</p>\n<h2>জয়েনের আগে যা লাগবে</h2>\n<ul>\n<li><strong>মিটিং লিংক</strong> — হোস্টের পাঠানো লিংক (ই-মেইল, SMS বা মেসেজে আসতে পারে), অথবা</li>\n<li><strong>মিটিং আইডি</strong> — প্রতিটি মিটিংয়ের আলাদা ৯, ১০ বা ১১ অঙ্কের নম্বর, আর থাকলে <strong>পাসকোড</strong>।</li>\n<li>মোবাইলে <strong>Zoom অ্যাপ</strong> থাকলে ভালো; কম্পিউটারে অ্যাপ বা ব্রাউজার — দুটোতেই জয়েন করা যায় (শর্ত নিচে)।</li>\n<li>কথা বলতে হলে <strong>মাইক</strong> ও নিজেকে দেখাতে হলে <strong>ক্যামেরা</strong> ব্যবহারের অনুমতি (permission) দিতে হতে পারে।</li>\n</ul>\n<p>খেয়াল রাখুন: হোস্ট যদি শুধু সাইন-ইন করা ব্যবহারকারীদের জন্য মিটিং সীমাবদ্ধ করে রাখেন, তাহলে অ্যাকাউন্টে সাইন-ইন না করে জয়েন করা যাবে না — সেক্ষেত্রে হোস্টের নির্দেশনা মেনে চলুন।</p>\n<h2>লিংক দিয়ে জয়েন করার ধাপ</h2>\n<ol>\n<li>হোস্টের পাঠানো <strong>মিটিং লিংকে ক্লিক/ট্যাপ</strong> করুন।</li>\n<li>মোবাইলে অ্যাপ থাকলে সরাসরি অ্যাপ খুলবে; কম্পিউটারে ব্রাউজার অ্যাপ খোলা/ডাউনলোডের অনুমতি চাইতে পারে — অ্যাপে জয়েন করতে চাইলে <strong>Open/Allow</strong> দিন।</li>\n<li>নিজের <strong>নাম</strong> লিখুন (ক্লাস/অফিসের ক্ষেত্রে রোল বা পদবিসহ নাম দিলে হোস্টের চিনতে সুবিধা হয়)।</li>\n<li>পাসকোড চাইলে হোস্টের দেওয়া <strong>পাসকোড</strong> বসিয়ে Join করুন। লিংকের ভেতরে পাসকোড থাকলে অনেক সময় আলাদা করে চায় না।</li>\n<li><strong>Waiting Room</strong> চালু থাকলে হোস্ট অনুমতি (admit) না দেওয়া পর্যন্ত অপেক্ষা করতে হবে — এই পর্দা দেখালে বেরিয়ে যাবেন না, কিছুক্ষণ অপেক্ষা করুন।</li>\n<li>জয়েনের পর অডিওতে যোগ দিতে চাইলে <strong>Join Audio / Join with Computer Audio</strong> জাতীয় অপশন বেছে নিন; না হলে অন্যের কথা শুনতে পাবেন না।</li>\n</ol>\n<h2>মিটিং আইডি দিয়ে জয়েন</h2>\n<ol>\n<li>মোবাইল/কম্পিউটারের Zoom অ্যাপ খুলে <strong>Join</strong> বাটনে ট্যাপ/ক্লিক করুন, অথবা ব্রাউজারে <a href=\"https://zoom.us/join\">zoom.us/join</a> পেজে যান।</li>\n<li>হোস্টের দেওয়া <strong>মিটিং আইডি</strong> বসিয়ে Join করুন।</li>\n<li>নাম লিখুন এবং পাসকোড চাইলে তা বসিয়ে আবার Join করুন।</li>\n<li>মাইক/ক্যামেরা চালু করে জয়েন করবেন কি না, সেই অপশনগুলো দেখে নিন — ক্লাসে সাধারণত মাইক বন্ধ (mute) রেখে জয়েন করাই ভালো।</li>\n</ol>\n<h2>অ্যাপ ছাড়া ব্রাউজারে জয়েন</h2>\n<p>কম্পিউটারে অ্যাপ ডাউনলোড না করেও ব্রাউজার থেকে জয়েন করা যায়, তবে তা হোস্টের সেটিংয়ের ওপর নির্ভর করে:</p>\n<ol>\n<li>মিটিং লিংকে ক্লিক করুন; অ্যাপ খোলা/ডাউনলোডের পপ-আপ এলে <strong>Cancel</strong> করুন।</li>\n<li>পেজের নিচের দিকে <strong>Join from your browser</strong> লিংক থাকলে তাতে ক্লিক করুন।</li>\n<li>নাম ও পাসকোড (চাইলে) দিয়ে Join করুন এবং ব্রাউজার মাইক-ক্যামেরার অনুমতি চাইলে প্রয়োজন অনুযায়ী Allow করুন।</li>\n</ol>\n<p>ওই লিংক না দেখালে বুঝতে হবে হোস্ট ব্রাউজার থেকে জয়েনের অপশন চালু রাখেননি — তখন অ্যাপ ডাউনলোড/খুলেই জয়েন করতে হবে। মোবাইল ব্রাউজারে Zoom-এর সুবিধা সীমিত, তাই মোবাইলে অ্যাপ ব্যবহার করাই ভালো।</p>\n<h2>মাইক, ক্যামেরা ও নাম বদলানো</h2>\n<ul>\n<li><strong>মাইক বন্ধ/চালু:</strong> মিটিং পর্দার নিচের মাইক আইকনে ট্যাপ/ক্লিক করলেই mute/unmute হয়। কথা না বললে মাইক বন্ধ রাখুন, এতে আশপাশের শব্দ অন্যদের বিরক্ত করবে না।</li>\n<li><strong>ক্যামেরা চালু/বন্ধ:</strong> ভিডিও আইকন (Start Video/Stop Video) দিয়ে নিয়ন্ত্রণ করুন।</li>\n<li><strong>নাম বদলানো:</strong> Participants তালিকায় নিজের নামের পাশের অপশন থেকে Rename করা যায় — তবে হোস্ট অংশগ্রহণকারীদের নাম বদলানোর অনুমতি বন্ধ রাখলে এই অপশন পাবেন না।</li>\n<li>হোস্ট চাইলে অংশগ্রহণকারীদের mute করা, ভিডিও বন্ধ করা বা unmute/ভিডিও শুরুর অনুমতি সীমাবদ্ধ করতে পারেন — তাই কোনো অপশন কাজ না করলে আগে হোস্টের নির্দেশনা দেখুন।</li>\n</ul>\n<h2>শব্দ না এলে বা কথা শোনা না গেলে</h2>\n<ul>\n<li>প্রথমে দেখুন আপনি <strong>Join Audio</strong> করেছেন কি না এবং মাইক <strong>mute</strong> হয়ে আছে কি না।</li>\n<li>মোবাইল/কম্পিউটারের <strong>ভলিউম</strong> ও হেডফোন/স্পিকার ঠিকমতো লাগানো আছে কি না যাচাই করুন।</li>\n<li>অ্যাপ/ব্রাউজারকে <strong>মাইক ও ক্যামেরার অনুমতি</strong> দেওয়া না থাকলে কথা যাবে না — ডিভাইসের Settings থেকে Zoom/ব্রাউজারের permission চালু করুন।</li>\n<li>ইন্টারনেট দুর্বল হলে ভিডিও বন্ধ করে শুধু অডিওতে থাকুন; তাতেও না হলে মিটিং থেকে বেরিয়ে আবার জয়েন করে দেখুন।</li>\n<li>ক্লাসের নোট বা অ্যাসাইনমেন্ট কম্পিউটারে লিখতে হলে কাজে লাগবে: <a href=\"/blogs/google-docs-bangla-typing-tutorial/\">Google Docs-এ বাংলা টাইপিং টিউটোরিয়াল</a>। মোবাইলের পর্দা রেকর্ড করে রাখতে চাইলে দেখুন: <a href=\"/blogs/mobile-screen-recording-korar-niyom/\">মোবাইলে স্ক্রিন রেকর্ডিং করার নিয়ম</a>। পড়াশোনায় AI সহায়ক ব্যবহারে দেখুন: <a href=\"/blogs/notebooklm-diye-porashona-tutorial/\">NotebookLM দিয়ে পড়াশোনার টিউটোরিয়াল</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. Zoom মিটিংয়ে জয়েন করতে কি অ্যাকাউন্ট লাগে?</summary><p>সাধারণত না — অংশগ্রহণকারী হিসেবে লিংক অথবা মিটিং আইডি ও পাসকোড দিয়েই অতিথি হিসেবে জয়েন করা যায়। তবে হোস্ট শুধু সাইন-ইন করা ব্যবহারকারীদের অনুমতি দিয়ে রাখলে অ্যাকাউন্টে সাইন-ইন করতে হবে।</p></details>\n<details><summary>২. মিটিং আইডি ও পাসকোড কোথায় পাব?</summary><p>হোস্টের পাঠানো আমন্ত্রণেই (লিংক, ই-মেইল বা মেসেজে) মিটিং আইডি ও পাসকোড থাকে। মিটিং আইডি ৯, ১০ বা ১১ অঙ্কের হয়। না পেলে হোস্টের কাছ থেকে জেনে নিন।</p></details>\n<details><summary>৩. অ্যাপ ছাড়া ব্রাউজারে জয়েন করা যায় কি?</summary><p>যায়, যদি হোস্ট Join from your browser অপশন চালু রাখেন। লিংকে ক্লিক করে অ্যাপের পপ-আপ Cancel করে পেজের নিচের Join from your browser লিংকে ক্লিক করুন। লিংকটি না থাকলে অ্যাপ দিয়েই জয়েন করতে হবে।</p></details>\n<details><summary>৪. Waiting Room পর্দায় আটকে আছি, কী করব?</summary><p>হোস্ট Waiting Room চালু রাখলে তাঁর অনুমতি (admit) ছাড়া মিটিংয়ে ঢোকা যায় না। পর্দা ছেড়ে যাবেন না; হোস্ট অনুমতি দিলেই স্বয়ংক্রিয়ভাবে মিটিংয়ে ঢুকে যাবেন। বেশি দেরি হলে হোস্টকে মেসেজে জানান।</p></details>\n<details><summary>৫. আমার কথা কেউ শুনতে পাচ্ছে না কেন?</summary><p>সাধারণ কারণ: Join Audio করা হয়নি, মাইক mute আছে, অথবা অ্যাপ/ব্রাউজারকে মাইকের অনুমতি দেওয়া হয়নি। এই তিনটি যাচাই করুন; হোস্ট unmute-এর অনুমতি বন্ধ রাখলেও কথা বলা যাবে না, সেক্ষেত্রে হোস্টের অনুমতির অপেক্ষা করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/google-docs-bangla-typing-tutorial/\">Google Docs-এ বাংলা টাইপিং টিউটোরিয়াল</a></li><li><a href=\"/blogs/mobile-screen-recording-korar-niyom/\">মোবাইলে স্ক্রিন রেকর্ডিং করার নিয়ম</a></li><li><a href=\"/blogs/notebooklm-diye-porashona-tutorial/\">NotebookLM দিয়ে পড়াশোনার টিউটোরিয়াল</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Zoom অফিসিয়াল সাপোর্ট — অ্যাকাউন্ট ছাড়া মিটিংয়ে জয়েন ও অংশগ্রহণকারী ব্যবস্থাপনার নির্দেশনা (support.zoom.com) এবং zoom.us/join; ২৫ ডিসেম্বর ২০২৬ যাচাই করা। অপশনের নাম ও অবস্থান অ্যাপের সংস্করণ ও হোস্টের সেটিং অনুযায়ী কিছুটা বদলাতে পারে।</em></p>\n", "cover_image": "blogs/uploads/176-zoom-meeting-cover.webp", "cover_alt": "Zoom মিটিংয়ে জয়েন করার গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Zoom মিটিংয়ে জয়েন করার নিয়ম (মোবাইল ও কম্পিউটার) | Repdoc", "meta_desc": "Zoom মিটিং লিংক বা আইডি-পাসকোড দিয়ে জয়েনের ধাপ, অ্যাপ ছাড়া ব্রাউজারে জয়েন, Waiting Room, মাইক-ক্যামেরা ও শব্দ না এলে করণীয় জানুন।", "official_topic": "zoom", "related_tool_label": "", "related_tool_url": "", "tags": "Zoom মিটিং, অনলাইন ক্লাস, মিটিং আইডি, পাসকোড, ভিডিও কল", "related": ["google-docs-bangla-typing-tutorial", "mobile-screen-recording-korar-niyom", "notebooklm-diye-porashona-tutorial"]}]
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
