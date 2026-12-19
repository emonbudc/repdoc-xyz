<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 19:00 sofore namaj kosor 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot19') { http_response_code(404); exit('Not found'); }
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
[{"slug": "sofore-namaj-kosor-masala", "title": "সফরে নামাজ কসর করার নিয়ম ও মাসয়ালা", "excerpt": "সফরে যোহর-আসর-ইশা দুই রাকাত কসর পড়ার বিধান, কত দূর গেলে মুসাফির, ১৫ দিনের মেয়াদ, জমা নিয়ে মতভেদ ও সাধারণ ভুল — কুরআন-হাদিসের রেফারেন্সসহ।", "content_html": "<p>শীতের ছুটিতে গ্রামের বাড়ি, আত্মীয়ের বাড়ি কিংবা কাজের সফরে বের হলেই অনেকের প্রশ্ন: <strong>সফরে নামাজ কসর</strong> (সংক্ষিপ্ত) করে পড়ব কি না, কত দূর গেলে কসর হবে, আর দুই নামাজ একত্রে (জমা) পড়া যাবে কি না। এই গাইডে কুরআন ও সহিহ হাদিসের রেফারেন্সসহ কসরের বিধান, শর্ত, কোন নামাজ কসর হবে, মুসাফিরের মেয়াদ এবং সাধারণ ভুলগুলো সাজানো হলো। মনে রাখবেন, এটি সাধারণ তথ্যের জন্য — ব্যক্তিগত মাসয়ালায় নির্ভরযোগ্য আলেমের কাছে জেনে নেওয়াই উত্তম, এটি কোনো ফতোয়া নয়।</p>\n<h2>কসরের বিধান: কুরআন ও হাদিসে যা আছে</h2>\n<p>আল্লাহ তাআলা বলেন: “তোমরা যখন জমিনে সফর করো, তখন নামাজ সংক্ষিপ্ত করলে তোমাদের কোনো গুনাহ নেই…” (<strong>সূরা আন-নিসা, ৪:১০১</strong>)। আয়াতে ভয়ের প্রসঙ্গ থাকায় সাহাবিরা নিরাপদ অবস্থায়ও কসরের কারণ জিজ্ঞেস করেছিলেন; রাসূলুল্লাহ (সা.) বলেছেন, এটি আল্লাহর পক্ষ থেকে সদকা, তাই তাঁর সদকা গ্রহণ করো (<strong>সহিহ মুসলিম: ৬৮৬</strong>)।</p>\n<p>ইবনে উমর (রা.) বলেন, তিনি রাসূলুল্লাহ (সা.)-এর সঙ্গে সফর করেছেন, তিনি সফরে দুই রাকাতের বেশি পড়তেন না (<strong>সহিহ বুখারি: ১১০২</strong>)। আয়েশা (রা.)-এর বর্ণনায় এসেছে, নামাজ প্রথমে দুই রাকাত করে ফরজ হয়েছিল; সফরের নামাজ সেই অবস্থায়ই রয়ে গেছে, আর মুকিমের নামাজ বাড়ানো হয়েছে (<strong>সহিহ বুখারি: ৩৫০</strong>)।</p>\n<p>মাযহাবগতভাবে হানাফি মাযহাবে মুসাফিরের জন্য কসর করা <strong>ওয়াজিব</strong> ধরা হয়; অন্য মাযহাবগুলোতে এটি অনুমোদিত ও উত্তম রুখসত হিসেবে বিবেচিত। ব্যবহারিক দিক থেকে সফরে কসর করাই সুন্নাহসম্মত আমল।</p>\n<h2>কোন নামাজ কসর হবে, কোনটি হবে না</h2>\n<ul>\n<li><strong>যোহর:</strong> ৪ রাকাতের বদলে ২ রাকাত।</li>\n<li><strong>আসর:</strong> ৪ রাকাতের বদলে ২ রাকাত।</li>\n<li><strong>ইশা:</strong> ৪ রাকাতের বদলে ২ রাকাত (বিতর আগের মতোই পড়তে হবে)।</li>\n<li><strong>ফজর:</strong> ২ রাকাতই থাকবে, কসর নেই।</li>\n<li><strong>মাগরিব:</strong> ৩ রাকাতই থাকবে, কসর নেই।</li>\n</ul>\n<p>সুন্নাতে মুয়াক্কাদার ক্ষেত্রে সফরে অনেকেই ছেড়ে দেন; তবে ফজরের আগের দুই রাকাত সুন্নাত ও বিতর ছাড়া উচিত নয় বলে আলেমগণ বলেন। সময় ও সুযোগ থাকলে নফল পড়ায় বাধা নেই।</p>\n<h2>কত দূর গেলে মুসাফির হবেন</h2>\n<p>হানাফি মাযহাব অনুযায়ী প্রায় <strong>৭৭–৭৮ কিলোমিটার</strong> (৪৮ মাইল, তিন দিনের পথের হিসাব) বা তার বেশি দূরত্বের সফরের নিয়তে বের হলে মুসাফিরের বিধান প্রযোজ্য হয়। অন্য মাযহাব ও অনেক আলেমের কাছে দূরত্বের হিসাব কাছাকাছি হলেও কিছুটা ভিন্ন মত আছে; তাই নিজের মাযহাবের নির্ভরযোগ্য আলেমের মত অনুসরণ করুন।</p>\n<ul>\n<li>কসর শুরু হবে নিজ এলাকার বসতি ছেড়ে বের হওয়ার পর থেকে; বাড়িতে থাকা অবস্থায় আগাম কসর পড়া যাবে না।</li>\n<li>গন্তব্যে পৌঁছে যদি সেখানে <strong>১৫ দিন বা তার বেশি</strong> থাকার নিয়ত করেন, হানাফি মতে আপনি মুকিম হয়ে যাবেন এবং পুরো নামাজ পড়তে হবে। ১৫ দিনের কম থাকার নিয়ত হলে মুসাফির হিসেবেই কসর চলবে। অন্য মাযহাবে এই মেয়াদের হিসাব ভিন্ন (যেমন চার দিন) — মতভেদের বিষয়টি জেনে রাখুন।</li>\n<li>নিজ এলাকায় ফিরে বসতিতে প্রবেশ করলেই মুসাফিরের বিধান শেষ, পুরো নামাজ পড়তে হবে।</li>\n</ul>\n<h2>জমা: দুই নামাজ একত্রে পড়া</h2>\n<p>সফরে যোহর-আসর এবং মাগরিব-ইশা একত্রে পড়ার বর্ণনা হাদিসে এসেছে (<strong>সহিহ বুখারি: ১১১২</strong> প্রসঙ্গে আনাস (রা.)-এর বর্ণনা)। এ বিষয়ে মাযহাবগত মতভেদ আছে: মালিকি, শাফেয়ি ও হাম্বলি মাযহাবে সফরে জমা করা বৈধ; হানাফি মাযহাবে আরাফা ও মুযদালিফা ছাড়া প্রকৃত জমা বৈধ নয়, তবে প্রতিটি নামাজ তার ওয়াক্তের শেষ-শুরুর দিকে পড়ে কার্যত কাছাকাছি সময়ে আদায় করা (জমায়ে সুরি) যায়। তাই নিজের মাযহাব অনুযায়ী আমল করুন এবং এ নিয়ে তর্কে জড়াবেন না।</p>\n<h2>সাধারণ ভুল ও সতর্কতা</h2>\n<ul>\n<li><strong>মুকিম ইমামের পেছনে:</strong> মুসাফির যদি মুকিম ইমামের পেছনে নামাজ পড়েন, ইমামের অনুসরণে পুরো ৪ রাকাতই পড়তে হবে; নিজে ইমাম হলে কসর পড়ে সালাম ফিরিয়ে মুকিম মুসল্লিদের বাকি রাকাত পূর্ণ করতে বলা উত্তম।</li>\n<li><strong>কাজা নামাজ:</strong> সফরে কাজা হওয়া নামাজ পরে আদায় করলে কসর হিসেবেই (২ রাকাত) আদায় হবে; বাড়িতে কাজা হওয়া নামাজ সফরে আদায় করলে পুরো পড়তে হবে। কাজার বিস্তারিত জানতে দেখুন <a href=\"/blogs/kaja-namaj-aday-niyom-masala/\">কাজা নামাজ আদায়ের নিয়ম</a>।</li>\n<li><strong>জুমা:</strong> মুসাফিরের ওপর জুমা ফরজ নয়, যোহর কসর পড়লেই চলবে; তবে জুমার জামাতে শরিক হলে জুমাই আদায় হবে। জুমার বিধান দেখুন <a href=\"/blogs/jumar-namajer-niyom-fojilot/\">জুমার নামাজের নিয়ম ও ফজিলত</a>।</li>\n<li><strong>অজু-তায়াম্মুম:</strong> পানি না পেলে বা ব্যবহারে অক্ষম হলে তায়াম্মুমের বিধান প্রযোজ্য; শীতের সফরে এ বিষয়ে দেখুন <a href=\"/blogs/shitkale-oju-tayammum-masala/\">শীতকালে অজু ও তায়াম্মুমের মাসয়ালা</a>।</li>\n<li><strong>যানবাহনে নামাজ:</strong> ট্রেন-বাসে সম্ভব হলে দাঁড়িয়ে কিবলামুখী হয়ে পড়ুন; একান্ত অসম্ভব হলে বসে ইশারায় পড়ার বিষয়ে আলেমের পরামর্শ নিন এবং পরে সতর্কতামূলক পুনরায় পড়া লাগবে কি না জেনে নিন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. সফরে কসর করা কি বাধ্যতামূলক?</summary><p>হানাফি মাযহাবে মুসাফিরের জন্য কসর ওয়াজিব; অন্য মাযহাবগুলোতে এটি অনুমোদিত রুখসত, তবে গ্রহণ করাই উত্তম। রাসূলুল্লাহ (সা.) সফরে নিয়মিত কসর করেছেন (সহিহ বুখারি: ১১০২)।</p></details>\n<details><summary>২. কত কিলোমিটার গেলে কসর পড়ব?</summary><p>হানাফি মতে প্রায় ৭৭–৭৮ কিলোমিটার বা তার বেশি দূরত্বের সফরে বের হলে, নিজ এলাকার বসতি ছাড়ার পর থেকে কসর শুরু হবে। দূরত্ব নিয়ে আলেমদের মধ্যে মতভেদ আছে, নিজের মাযহাবের মত অনুসরণ করুন।</p></details>\n<details><summary>৩. মাগরিব ও ফজরেও কি কসর হবে?</summary><p>না। কসর শুধু চার রাকাতের ফরজে — যোহর, আসর ও ইশা দুই রাকাত করে। ফজর দুই রাকাত ও মাগরিব তিন রাকাতই থাকবে; বিতরও আগের মতো পড়তে হবে।</p></details>\n<details><summary>৪. গন্তব্যে কয়দিন থাকলে পুরো নামাজ পড়তে হবে?</summary><p>হানাফি মতে কোনো জায়গায় ১৫ দিন বা তার বেশি থাকার নিয়ত করলে মুকিম হয়ে পুরো নামাজ পড়তে হবে। অন্য মাযহাবে মেয়াদের হিসাব ভিন্ন, তাই মতভেদ জেনে নিজের মাযহাব অনুযায়ী আমল করুন।</p></details>\n<details><summary>৫. সফরে দুই নামাজ একত্রে (জমা) পড়া যাবে কি?</summary><p>এ বিষয়ে মাযহাবগত মতভেদ আছে। মালিকি, শাফেয়ি ও হাম্বলি মাযহাবে সফরে যোহর-আসর ও মাগরিব-ইশা জমা বৈধ; হানাফি মতে আরাফা-মুযদালিফা ছাড়া প্রকৃত জমা নয়, প্রতিটি নামাজ নিজ ওয়াক্তে পড়তে হয়। নিজের মাযহাব অনুসরণ করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul>\n<li><a href=\"/blogs/kaja-namaj-aday-niyom-masala/\">কাজা নামাজ আদায়ের নিয়ম ও মাসয়ালা</a></li>\n<li><a href=\"/blogs/jumar-namajer-niyom-fojilot/\">জুমার নামাজের নিয়ম ও ফজিলত</a></li>\n<li><a href=\"/blogs/shitkale-oju-tayammum-masala/\">শীতকালে অজু ও তায়াম্মুমের মাসয়ালা</a></li>\n<li><a href=\"/blogs/category/islamic-masala/\">ইসলামিক মাসয়ালা ক্যাটাগরির সব গাইড</a></li>\n</ul>\n<p><em>তথ্যসূত্র: কুরআন ৪:১০১; সহিহ বুখারি ৩৫০, ১১০২, ১১১২; সহিহ মুসলিম ৬৮৬ (Sunnah.com-এ নম্বর যাচাইযোগ্য)। দূরত্ব, মেয়াদ ও জমার বিষয়ে মাযহাবগত মতভেদ উল্লেখ করা হয়েছে; ব্যক্তিগত মাসয়ালায় নির্ভরযোগ্য আলেমের কাছে জেনে নিন — এটি ফতোয়া নয়। তথ্য যাচাই: ১৯ ডিসেম্বর ২০২৬।</em></p>", "cover_image": "blogs/uploads/78-sofore-namaj-kosor-cover.webp", "cover_alt": "সফরে নামাজ কসর গাইডের কভার", "cat": "islamic-masala", "status": "published", "featured": 0, "meta_title": "সফরে নামাজ কসর করার নিয়ম ও মাসয়ালা | Repdoc", "meta_desc": "সফরে নামাজ কসরের বিধান ও শর্ত, কোন নামাজ কসর হবে, মুসাফিরের দূরত্ব-মেয়াদ এবং জমা নিয়ে মাযহাবগত মতভেদ জানুন।", "official_topic": "islamic", "related_tool_label": "", "related_tool_url": "", "tags": "সফরে নামাজ, নামাজ কসর, মুসাফিরের নামাজ, কসর মাসয়ালা", "related": ["kaja-namaj-aday-niyom-masala", "jumar-namajer-niyom-fojilot", "shitkale-oju-tayammum-masala"]}]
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
