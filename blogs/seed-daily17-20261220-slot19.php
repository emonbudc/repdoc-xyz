<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 19:00 akika nam 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot19') { http_response_code(404); exit('Not found'); }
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
[{"slug": "akika-korbani-nam-rakhar-niyom-masala", "title": "সন্তানের আকিকা ও নাম রাখার নিয়ম (হাদিসের আলোকে)", "excerpt": "নবজাতকের আকিকার সময়, ছেলে-মেয়ের পশুর সংখ্যা, মাথা মুণ্ডন, রুপার ওজন সদকা, নাম রাখা ও গোশত বণ্টনের নিয়ম হাদিসের রেফারেন্সসহ।", "content_html": "<p>সন্তান জন্ম নিলে পরিবারে প্রথম প্রশ্নগুলোর একটি হলো — <strong>আকিকা কবে ও কীভাবে করব, নাম কবে রাখব?</strong> আকিকা হলো নবজাতকের জন্য আল্লাহর শুকরিয়া আদায়ের উদ্দেশ্যে পশু কোরবানি করা। অধিকাংশ আলেমের মতে এটি সুন্নাতে মুয়াক্কাদা (গুরুত্বপূর্ণ সুন্নাত)। এই গাইডে হাদিসের রেফারেন্সসহ সময়, পশুর সংখ্যা, মাথা মুণ্ডন, নাম রাখা ও গোশত বণ্টনের নিয়ম সাজানো হয়েছে।</p>\n<h2>আকিকার সময়: সপ্তম দিন</h2>\n<p>সামুরা ইবনে জুনদুব (রা.) থেকে বর্ণিত, রাসূলুল্লাহ (সা.) বলেছেন: প্রতিটি শিশু তার আকিকার সঙ্গে আবদ্ধ; <strong>সপ্তম দিনে</strong> তার পক্ষ থেকে পশু জবাই করা হবে, তার মাথা মুণ্ডন করা হবে এবং নাম রাখা হবে (সুনান আবু দাউদ: ২৮৩৮; জামে তিরমিজি: ১৫২২)। জন্মের দিনটিকে প্রথম দিন ধরে গণনা করাই প্রচলিত পদ্ধতি — যেমন শুক্রবার জন্ম হলে পরের বৃহস্পতিবার সপ্তম দিন।</p>\n<ul>\n<li>সপ্তম দিনে সম্ভব না হলে পরে যেকোনো সময় আকিকা করা যায়; দেরি হলে গুনাহ হবে না, তবে যত তাড়াতাড়ি সম্ভব করা উত্তম — এমন মতই অধিকাংশ আলেমের।</li>\n<li>অর্থনৈতিক সামর্থ্য না থাকলে ঋণ করে বা চাপ নিয়ে আকিকা করার প্রয়োজন নেই; সামর্থ্য অনুযায়ী পরে করা যায়।</li>\n</ul>\n<h2>পশুর সংখ্যা: ছেলের জন্য দুটি, মেয়ের জন্য একটি</h2>\n<p>আয়েশা (রা.) থেকে বর্ণিত, রাসূলুল্লাহ (সা.) নির্দেশ দিয়েছেন ছেলের পক্ষ থেকে দুটি ছাগল/ভেড়া এবং মেয়ের পক্ষ থেকে একটি ছাগল/ভেড়া আকিকা করতে (জামে তিরমিজি: ১৫১৩)। উম্মে কুরজ (রা.)-এর বর্ণনায়ও একই সংখ্যা এসেছে এবং পশু নর না মাদি — তাতে ক্ষতি নেই বলা হয়েছে (সুনান আবু দাউদ: ২৮৩৫)।</p>\n<ul>\n<li>হানাফি মাজহাবসহ অনেক আলেমের মতে ছেলের জন্য একটি পশু দিলেও আকিকা আদায় হয়ে যায়; দুটি দেওয়া উত্তম। রাসূলুল্লাহ (সা.) হাসান ও হুসাইন (রা.)-এর পক্ষ থেকে একটি করে দুম্বা আকিকা করেছিলেন বলে বর্ণনা আছে।</li>\n<li>পশু সুস্থ ও ত্রুটিমুক্ত হওয়া উচিত; কোরবানির পশুর মতোই বয়স ও যোগ্যতার বিষয়টি স্থানীয় আলেমের কাছে যাচাই করে নিন।</li>\n<li>বড় পশুর ভাগে (গরু/উটের সাত ভাগের এক ভাগ) আকিকা দেওয়ার বিষয়ে আলেমদের মধ্যে মতভেদ আছে; এ বিষয়ে নিজের মাজহাবের নির্ভরযোগ্য আলেমের পরামর্শ নিন।</li>\n</ul>\n<h2>মাথা মুণ্ডন ও রুপার ওজন সদকা</h2>\n<p>আলী (রা.) থেকে বর্ণিত, রাসূলুল্লাহ (সা.) হাসান (রা.)-এর আকিকা একটি ছাগল দিয়ে করেন এবং ফাতিমা (রা.)-কে বলেন: তার মাথা মুণ্ডন করো এবং চুলের ওজনের সমান রুপা সদকা করো (জামে তিরমিজি: ১৫১৯)। চুলের ওজন সাধারণত খুবই কম হয়; রুপার বদলে সমমূল্যের টাকা গরিবকে দেওয়ার প্রচলন আছে। মেয়ের মাথা মুণ্ডনের বিষয়ে আলেমদের মতভেদ রয়েছে — পরিবারের সিদ্ধান্ত ও আলেমের পরামর্শ অনুযায়ী করুন। নবজাতকের মাথায় পশুর রক্ত মাখানোর জাহেলি প্রথা ইসলামে নিষেধ।</p>\n<h2>নাম রাখার নিয়ম</h2>\n<ul>\n<li>নাম জন্মের দিনই রাখা যায়, আবার সপ্তম দিনেও রাখা যায় — দুটোরই প্রমাণ হাদিসে আছে। রাসূলুল্লাহ (সা.) নিজের ছেলের নাম জন্মের রাতেই ইবরাহিম রেখেছিলেন (সহিহ মুসলিম)।</li>\n<li>সুন্দর অর্থবোধক নাম রাখুন। হাদিসে আল্লাহর কাছে সবচেয়ে প্রিয় নাম হিসেবে <strong>আব্দুল্লাহ</strong> ও <strong>আব্দুর রহমান</strong>-এর কথা এসেছে (সহিহ মুসলিম: ২১৩২)। নবী-রাসূল ও সাহাবিদের নামও উত্তম পছন্দ।</li>\n<li>অর্থ খারাপ, অহংকার প্রকাশ পায় বা শিরকের ইঙ্গিত থাকে — এমন নাম এড়িয়ে চলুন। শুধু আধুনিক শোনানোর জন্য অর্থহীন নাম রাখা ঠিক নয়।</li>\n<li>নাম ঠিক হলে জন্ম নিবন্ধনে সেই নামই সঠিক বানানে তুলুন; পরে বানান বদলাতে সংশোধনের ঝামেলা হয়। জন্ম নিবন্ধনের নিয়ম দেখুন: <a href=\"/blogs/jonmo-nibondhon-abedon-guide/\">জন্ম নিবন্ধন আবেদনের নিয়ম</a>।</li>\n</ul>\n<h2>গোশত বণ্টন</h2>\n<p>আকিকার গোশত নিজেরা খাওয়া, আত্মীয়-প্রতিবেশীকে খাওয়ানো ও গরিবকে দেওয়া — সবই করা যায়। কোরবানির মতো তিন ভাগ করা বাধ্যতামূলক নয়; সামর্থ্য ও পরিস্থিতি অনুযায়ী বণ্টন করুন। আকিকার অনুষ্ঠানে অপচয় ও লোকদেখানো আয়োজন এড়িয়ে সরলভাবে করা উত্তম। যাকাতের হিসাব নিয়ে জানতে দেখুন: <a href=\"/blogs/romjaner-age-jakater-hishab-guide/\">যাকাতের হিসাবের গাইড</a>।</p>\n<h2>প্রচলিত ভুল ধারণা</h2>\n<ul>\n<li><strong>আকিকা না দিলে সন্তান অসুস্থ হবে</strong> — এমন নিশ্চিত দাবির প্রমাণ নেই; আকিকা সুন্নাত ও শুকরিয়ার আমল, ভয়ের কারণ নয়।</li>\n<li><strong>সপ্তম দিন পার হলে আর আকিকা হয় না</strong> — ঠিক নয়; পরে যেকোনো সময় করা যায়।</li>\n<li><strong>মেয়ের আকিকা লাগে না</strong> — ঠিক নয়; মেয়ের জন্যও একটি পশুর আকিকার নির্দেশ হাদিসে আছে।</li>\n<li><strong>নাম রাখতে আকিকা পর্যন্ত অপেক্ষা বাধ্যতামূলক</strong> — নয়; জন্মের দিনই নাম রাখা যায়।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. আকিকা কি ফরজ?</summary><p>অধিকাংশ আলেমের মতে আকিকা সুন্নাতে মুয়াক্কাদা, ফরজ নয়। সামর্থ্য থাকলে করা উচিত, না থাকলে গুনাহ হবে না।</p></details>\n<details><summary>২. ছেলের জন্য একটি ছাগল দিলে হবে?</summary><p>হানাফি মাজহাবসহ অনেক আলেমের মতে একটি দিলেও আকিকা আদায় হয়; দুটি দেওয়া উত্তম।</p></details>\n<details><summary>৩. সপ্তম দিন কীভাবে গণনা করব?</summary><p>জন্মের দিনকে প্রথম দিন ধরে সপ্তম দিনে আকিকা করা প্রচলিত; যেমন শুক্রবার জন্ম হলে বৃহস্পতিবার।</p></details>\n<details><summary>৪. বড় হয়ে নিজের আকিকা নিজে দেওয়া যাবে?</summary><p>শৈশবে আকিকা না হয়ে থাকলে বড় হয়ে নিজের পক্ষ থেকে দেওয়ার বিষয়ে আলেমদের মধ্যে মত আছে; নির্ভরযোগ্য আলেমের কাছে জেনে নিন।</p></details>\n<details><summary>৫. আকিকার গোশত কি নিজেরা খাওয়া যাবে?</summary><p>হ্যাঁ, নিজেরা খাওয়া, আত্মীয়দের খাওয়ানো ও গরিবকে দেওয়া — সবই জায়েজ।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/sajda-sahu-niyom-masala/\">সাজদা সাহুর নিয়ম ও মাসআলা</a></li><li><a href=\"/blogs/romjaner-age-jakater-hishab-guide/\">রমজানের আগে যাকাতের হিসাব</a></li><li><a href=\"/blogs/shitkale-oju-tayammum-masala/\">শীতকালে ওজু ও তায়াম্মুমের মাসআলা</a></li><li><a href=\"/blogs/tahajjud-namajer-niyom-fojilot/\">তাহাজ্জুদ নামাজের নিয়ম ও ফজিলত</a></li><li><a href=\"/blogs/category/islamic-masala/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: সুনান আবু দাউদ ২৮৩৫ ও ২৮৩৮, জামে তিরমিজি ১৫১৩, ১৫১৯ ও ১৫২২, সহিহ মুসলিম ২১৩২ (sunnah.com-এ যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬)। এটি সাধারণ তথ্যের জন্য, ফতোয়া নয়; ব্যক্তিগত মাসআলায় নির্ভরযোগ্য আলেমের পরামর্শ নিন।</em></p>\n", "cover_image": "blogs/uploads/95-akika-nam-cover.webp", "cover_alt": "সন্তানের আকিকা ও নাম গাইডের কভার", "cat": "islamic-masala", "status": "published", "featured": 0, "meta_title": "সন্তানের আকিকা ও নাম রাখার নিয়ম | Repdoc", "meta_desc": "আকিকা কবে করবেন, ছেলে ও মেয়ের জন্য কয়টি পশু, মাথা মুণ্ডন ও নাম রাখার নিয়ম — হাদিসের রেফারেন্সসহ সহজ গাইড।", "official_topic": "islamic", "related_tool_label": "", "related_tool_url": "", "tags": "আকিকা, নাম রাখা, নবজাতক, ইসলামিক মাসআলা", "related": ["sajda-sahu-niyom-masala", "romjaner-age-jakater-hishab-guide", "shitkale-oju-tayammum-masala", "tahajjud-namajer-niyom-fojilot"]}]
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
$urls[] = repdoc_canonical('blogs/category/islamic-masala/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
