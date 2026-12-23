<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 18:00 gboard bangla 2026-12-23. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1223-slot18') { http_response_code(404); exit('Not found'); }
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
[{"slug": "gboard-bangla-keyboard-setting-niyom", "title": "Gboard-এ বাংলা কিবোর্ড সেটিং ও ভয়েস টাইপিং চালু করার নিয়ম", "excerpt": "Gboard-এ বাংলা ভাষা যোগ করা, লেআউট বেছে নেওয়া, স্পেস বার চেপে ধরে ভাষা বদলানো এবং ভয়েস টাইপিং চালু করার নিয়ম Google-এর অফিসিয়াল হেল্প অনুযায়ী।", "content_html": "<p>মোবাইলে বাংলা লিখতে গিয়ে অনেকে কিবোর্ড বদলানো, যুক্তাক্ষর আর ভয়েস টাইপিং নিয়ে সমস্যায় পড়েন। Google-এর <strong>Gboard</strong> কিবোর্ডে বাংলা ভাষা যোগ করে নিলে ফোনের ভাষা না বদলেই বাংলা-ইংরেজি দুটোতেই লেখা যায়, আর মাইক্রোফোন আইকনে চাপ দিয়ে মুখে বলেও বাংলা লেখা তোলা যায় (ভাষাভেদে সুবিধা বদলাতে পারে)। এই গাইডে Google-এর অফিসিয়াল হেল্প অনুযায়ী Gboard-এ বাংলা যোগ করা, লেআউট বেছে নেওয়া, কিবোর্ড বদলানোর শর্টকাট ও ভয়েস টাইপিং চালুর ধাপ সাজানো হয়েছে।</p>\n<h2>Gboard-এ বাংলা ভাষা যোগ করার নিয়ম</h2>\n<p>কিবোর্ড থেকেই সরাসরি যোগ করা যায়:</p>\n<ol>\n<li>যেকোনো অ্যাপে লেখার জায়গায় চাপ দিয়ে কিবোর্ড খুলুন।</li>\n<li>কিবোর্ডের ওপরে <strong>Settings (গিয়ার আইকন)</strong>-এ চাপ দিন।</li>\n<li><strong>Languages &gt; Add keyboard</strong>-এ যান।</li>\n<li>তালিকা থেকে <strong>বাংলা (Bengali)</strong> বেছে নিন।</li>\n<li>পছন্দের <strong>লেআউট</strong> বেছে নিয়ে <strong>Done</strong> চাপুন।</li>\n</ol>\n<p>ফোনের Settings থেকেও করা যায়: <strong>Settings &gt; System &gt; Keyboard &gt; On-screen keyboard &gt; Gboard &gt; Languages</strong> — তারপর ভাষা ও লেআউট বেছে <strong>Done</strong>। মনে রাখবেন, Gboard-এর ভাষা বদলালে ফোনের সিস্টেম ভাষা বদলায় না; কিছু ধাপ Android 7.0 বা তার পরের সংস্করণে কাজ করে, আর ফোনের ব্র্যান্ডভেদে মেনুর নাম কিছুটা বদলাতে পারে।</p>\n<h2>কোন লেআউট বেছে নেবেন</h2>\n<ul>\n<li>লেআউটের তালিকা ফোন ও Gboard সংস্করণভেদে বদলাতে পারে — বাংলা যোগ করার সময় যেসব লেআউট দেখায়, তার মধ্যে যেটিতে আপনি স্বচ্ছন্দ (যেমন অভ্র-ধাঁচের ফোনেটিক বা প্রভাত-ধাঁচের ফিক্সড লেআউট থাকলে সেটি) বেছে নিন।</li>\n<li>ইংরেজি অক্ষরে বাংলা উচ্চারণ লিখে অভ্যস্ত হলে ফোনেটিক ধাঁচের লেআউট সহজ লাগবে; বাংলা অক্ষরের অবস্থান মুখস্থ থাকলে ফিক্সড লেআউটে দ্রুত লেখা যায়।</li>\n<li>একাধিক লেআউট চালু রাখা যায় — পরে কিবোর্ড বদলানোর সময় পছন্দেরটি বেছে নেওয়া যায়।</li>\n<li>যুক্তাক্ষরে সমস্যা হলে: প্রথমে মূল ব্যঞ্জন, তারপর <strong>্ (হসন্ত)</strong>, তারপর পরের ব্যঞ্জন — এই ক্রমে চাপ দিন; সাজেশন বারে সঠিক শব্দ এলে সেটি বেছে নিলেও হয়।</li>\n</ul>\n<h2>বাংলা-ইংরেজি কিবোর্ড বদলানোর শর্টকাট</h2>\n<ol>\n<li>লেখার সময় <strong>স্পেস বারে চেপে ধরে</strong> রাখলেই ভাষা বদলানোর তালিকা আসে — সেখান থেকে বাংলা বা English বেছে নিন।</li>\n<li>আলাদা ভাষা-বদলের কী চাইলে: কিবোর্ডের নিচে বামদিকে কমা (,) কী চেপে ধরে <strong>Settings</strong>-এ যান, তারপর <strong>Preferences &gt; Show language switch key</strong> চালু করুন।</li>\n<li>স্পেস বারে কোন ভাষা চালু আছে তা দেখা যায় — লেখা শুরুর আগে একবার দেখে নিলে ভুল ভাষায় লেখার ঝামেলা কমে।</li>\n</ol>\n<h2>ভয়েস টাইপিং (মুখে বলে লেখা) চালু করা</h2>\n<ol>\n<li>কিবোর্ড খুলে ওপরে <strong>Settings &gt; Voice typing</strong>-এ যান এবং <strong>Voice typing</strong> চালু করুন।</li>\n<li>ফোন মাইক্রোফোনের অনুমতি চাইলে <strong>Allow only while using the app</strong> বেছে নিন। অনুমতি আগে বন্ধ করে থাকলে <strong>Settings &gt; Apps &gt; Gboard &gt; Permissions &gt; Microphone</strong> থেকে চালু করুন।</li>\n<li>লেখার সময় কিবোর্ডের ওপরে <strong>মাইক্রোফোন আইকনে</strong> চাপ দিয়ে কথা বলুন — বলা কথা লেখায় রূপ নেবে।</li>\n<li>Google জানিয়েছে, ভয়েস টাইপিং সব ভাষায় কাজ করে না — বাংলা চালু থাকা অবস্থায় বললে বাংলা লেখা ওঠে কি না নিজের ফোনে পরীক্ষা করে নিন; না উঠলে কিবোর্ডের ভাষা বাংলা করে আবার চেষ্টা করুন।</li>\n<li>দ্রুত সাড়া পেতে একই পেজে <strong>Faster voice typing</strong> অপশন থাকলে চালু করা যায় (সব ফোনে নাও থাকতে পারে)।</li>\n</ol>\n<h2>সাধারণ সমস্যা ও সমাধান</h2>\n<ul>\n<li><strong>Gboard আসছে না:</strong> ফোনে অন্য কিবোর্ড চালু থাকতে পারে। লেখার জায়গায় চাপ দিয়ে কিবোর্ড বদলানোর আইকন থেকে Gboard বেছে নিন, অথবা Play Store থেকে Gboard ইনস্টল করে চালু করুন।</li>\n<li><strong>মাইক্রোফোন আইকন নেই:</strong> ওপরের নিয়মে Voice typing চালু আছে কি না ও মাইক্রোফোনের অনুমতি দেওয়া আছে কি না যাচাই করুন।</li>\n<li><strong>সাজেশনে ভুল শব্দ আসে:</strong> ভুল সাজেশন চেপে ধরে মুছে ফেলা যায়; <strong>Settings &gt; Text correction</strong> থেকে অটো-কারেকশন নিজের পছন্দমতো সাজিয়ে নিন।</li>\n<li><strong>কিবোর্ড ধীর বা আটকে যায়:</strong> <strong>Settings &gt; Apps &gt; Gboard &gt; Storage</strong> থেকে ক্যাশ পরিষ্কার করুন; তাতেও না হলে Gboard আপডেট করুন। ডেটা মুছলে নিজের সেটিংস রিসেট হয়ে যাবে, তাই শেষ উপায় হিসেবে রাখুন।</li>\n<li><strong>গোপনীয়তা:</strong> ভয়েস টাইপিংয়ে বলা কথা লেখায় রূপ নিতে প্রসেস হয় — পাসওয়ার্ড বা গোপন তথ্য মুখে বলে লিখবেন না।</li>\n</ul>\n<p>মুখে বলে বাংলা লেখার বিস্তারিত দেখুন: <a href=\"/blogs/mobile-voice-diye-bangla-typing-niyom/\">মোবাইলে ভয়েস দিয়ে বাংলা টাইপিংয়ের নিয়ম</a>। কম্পিউটারে বাংলা ফন্টের সমস্যা হলে দেখুন: <a href=\"/blogs/computer-bangla-font-install-bijoy-unijoy-somosya/\">কম্পিউটারে বাংলা ফন্ট ইনস্টল ও বিজয়-ইউনিজয় সমস্যা</a>।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. Gboard-এ বাংলা কিবোর্ড কীভাবে যোগ করব?</summary><p>কিবোর্ড খুলে ওপরে Settings (গিয়ার) &gt; Languages &gt; Add keyboard-এ গিয়ে বাংলা (Bengali) ও পছন্দের লেআউট বেছে Done চাপুন। ফোনের Settings &gt; System &gt; Keyboard &gt; On-screen keyboard &gt; Gboard &gt; Languages থেকেও করা যায়।</p></details>\n<details><summary>২. বাংলা যোগ করলে ফোনের ভাষা কি বাংলায় বদলে যাবে?</summary><p>না। Gboard-এর কিবোর্ড ভাষা বদলালে ফোনের সিস্টেম ভাষা বদলায় না — মেনু আগের ভাষাতেই থাকে, শুধু লেখার সময় বাংলা ব্যবহার করা যায়।</p></details>\n<details><summary>৩. লেখার সময় বাংলা থেকে ইংরেজিতে বদলাব কীভাবে?</summary><p>স্পেস বারে চেপে ধরে রাখলেই ভাষার তালিকা আসে, সেখান থেকে বেছে নিন। চাইলে Preferences থেকে Show language switch key চালু করে আলাদা কী-ও রাখা যায়।</p></details>\n<details><summary>৪. Gboard-এ ভয়েস টাইপিং চালু করব কীভাবে?</summary><p>কিবোর্ডের Settings &gt; Voice typing চালু করুন এবং মাইক্রোফোনের অনুমতি দিন (Allow only while using the app)। তারপর কিবোর্ডের ওপরে মাইক্রোফোন আইকনে চাপ দিয়ে কথা বলুন। ভয়েস টাইপিং সব ভাষায় কাজ করে না বলে Google জানিয়েছে।</p></details>\n<details><summary>৫. যুক্তাক্ষর লিখতে গেলে ভুল হয় কেন?</summary><p>যুক্তাক্ষরে ক্রমটি হলো: প্রথম ব্যঞ্জন, তারপর হসন্ত (্), তারপর পরের ব্যঞ্জন। এই ক্রমে চাপ দিলে যুক্তাক্ষর তৈরি হয়; সাজেশন বারে সঠিক শব্দ এলে সেটিও বেছে নেওয়া যায়।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/mobile-voice-diye-bangla-typing-niyom/\">মোবাইলে ভয়েস দিয়ে বাংলা টাইপিংয়ের নিয়ম</a></li><li><a href=\"/blogs/chatgpt-diye-bangla-lekha-dorkhast-tutorial/\">ChatGPT দিয়ে বাংলা লেখা ও দরখাস্ত তৈরির টিউটোরিয়াল</a></li><li><a href=\"/blogs/computer-bangla-font-install-bijoy-unijoy-somosya/\">কম্পিউটারে বাংলা ফন্ট ইনস্টল ও বিজয়-ইউনিজয় সমস্যা</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Google Gboard Help — “Type in a different language” (support.google.com/gboard/answer/7068494) ও “Fix problems with Gboard” (support.google.com/gboard/answer/9058584); ২৩ ডিসেম্বর ২০২৬ তারিখে যাচাই করা। ফোনের ব্র্যান্ড ও সংস্করণভেদে মেনুর নাম বদলাতে পারে।</em></p>\n", "cover_image": "blogs/uploads/145-gboard-bangla-cover.webp", "cover_alt": "Gboard বাংলা কিবোর্ড সেটিং গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Gboard বাংলা কিবোর্ড সেটিং ও ভয়েস টাইপিং | Repdoc", "meta_desc": "Gboard-এ বাংলা কিবোর্ড যোগ করা, লেআউট বেছে নেওয়া, ভাষা বদলানোর শর্টকাট ও ভয়েস টাইপিং চালু করার নিয়ম জানুন Google-এর অফিসিয়াল হেল্প অনুযায়ী।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "Gboard, বাংলা কিবোর্ড, ভয়েস টাইপিং, মোবাইল টিউটোরিয়াল, বাংলা টাইপিং", "related": ["mobile-voice-diye-bangla-typing-niyom", "chatgpt-diye-bangla-lekha-dorkhast-tutorial", "computer-bangla-font-install-bijoy-unijoy-somosya"]}]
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
