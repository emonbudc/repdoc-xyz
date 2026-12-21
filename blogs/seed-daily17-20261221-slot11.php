<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 11:00 moja masah 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot11') { http_response_code(404); exit('Not found'); }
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
[{"slug": "moja-upor-masah-masala", "title": "মোজার ওপর মাসাহ করার নিয়ম ও শর্ত", "excerpt": "ওজুতে মোজা না খুলে মাসাহ করার শর্ত, মুকিম ও মুসাফিরের মেয়াদ, মাসাহের পদ্ধতি ও ভাঙার কারণ — হাদিসের রেফারেন্সসহ।", "content_html": "<p>শীতে মোজা পরে থাকলে প্রতিবার ওজুতে মোজা খুলে পা ধোয়া কষ্টকর — শরিয়তে এর সহজ বিকল্প হলো <strong>মোজার ওপর মাসাহ</strong> (ভেজা হাত বুলিয়ে দেওয়া)। রাসূলুল্লাহ ﷺ নিজে মোজার (খুফ) ওপর মাসাহ করেছেন এবং সাহাবিদেরও এর অনুমতি দিয়েছেন। তবে মাসাহের কিছু <strong>শর্ত ও নির্দিষ্ট মেয়াদ</strong> আছে; শর্ত না মেনে মাসাহ করলে ওজু শুদ্ধ নাও হতে পারে। এই গাইডে শর্ত, মেয়াদ, মাসাহের পদ্ধতি, মাসাহ ভাঙার কারণ ও সাধারণ ভুলগুলো হাদিসের রেফারেন্সসহ সাজানো হয়েছে। শীতের ওজু-তায়াম্মুমের অন্যান্য মাসয়ালা দেখুন: <a href=\"/blogs/shitkale-oju-tayammum-masala/\">শীতকালে ওজু ও তায়াম্মুমের মাসয়ালা</a>।</p>\n<h2>মোজায় মাসাহের দলিল</h2>\n<ul>\n<li>মুগীরা ইবনে শু'বা (রা.) বর্ণনা করেন: সফরে রাসূলুল্লাহ ﷺ ওজু করার সময় তিনি মোজা খুলে দিতে চাইলে রাসূলুল্লাহ ﷺ বললেন, <strong>\"রেখে দাও, আমি ওজু অবস্থায়ই এ দুটি পরেছি\"</strong> — তারপর তিনি মোজার ওপর মাসাহ করলেন (সহীহ বুখারী ২০৬, সহীহ মুসলিম ২৭৪)।</li>\n<li>মেয়াদ সম্পর্কে আলী (রা.) বলেন: রাসূলুল্লাহ ﷺ <strong>মুসাফিরের জন্য তিন দিন তিন রাত</strong> এবং <strong>মুকিমের (বাড়িতে অবস্থানকারীর) জন্য এক দিন এক রাত</strong> নির্ধারণ করেছেন (সহীহ মুসলিম ২৭৬)।</li>\n<li>সফওয়ান ইবনে আসসাল (রা.) বলেন: সফরে রাসূলুল্লাহ ﷺ আমাদের নির্দেশ দিতেন, জানাবাত (গোসল ফরজ হওয়া) ছাড়া পেশাব-পায়খানা বা ঘুমের কারণে যেন তিন দিন তিন রাত মোজা না খুলি (তিরমিযী ৯৬, নাসায়ী ১২৭)।</li>\n</ul>\n<h2>মাসাহের শর্ত</h2>\n<ol>\n<li><strong>ওজু অবস্থায় মোজা পরতে হবে:</strong> পূর্ণ ওজু (দুই পা ধোয়াসহ) শেষ করে তারপর মোজা পরতে হবে। ওজু ছাড়া পরে থাকলে মাসাহ করা যাবে না — মোজা খুলে পা ধুতে হবে।</li>\n<li><strong>মোজা পাক-পবিত্র হতে হবে:</strong> মোজায় নাপাকি লেগে থাকলে তা পরে নামাজ পড়া যাবে না; আগে ধুয়ে/বদলে নিতে হবে।</li>\n<li><strong>শুধু ছোট নাপাকিতে:</strong> মাসাহ শুধু ওজু ভাঙার (পেশাব, পায়খানা, বায়ু, ঘুম ইত্যাদি) ক্ষেত্রে। গোসল ফরজ হলে (জানাবাত) মোজা খুলে গোসল করতেই হবে (তিরমিযী ৯৬)।</li>\n<li><strong>মেয়াদের মধ্যে হতে হবে:</strong> মুকিমের জন্য এক দিন এক রাত (২৪ ঘণ্টা), মুসাফিরের জন্য তিন দিন তিন রাত (৭২ ঘণ্টা) — মেয়াদ শেষ হলে মোজা খুলে পা ধুয়ে নতুন ওজু করে আবার পরতে হবে।</li>\n<li><strong>মোজা পা ঢেকে রাখবে:</strong> মোজা টাখনুসহ পা ঢেকে রাখে এমন হতে হবে। পাতলা/ছেঁড়া মোজার ক্ষেত্রে আলেমদের মধ্যে মতভেদ আছে — সতর্কতার জন্য মোটা, অছিদ্র মোজায় মাসাহ করা নিরাপদ।</li>\n</ol>\n<h2>মেয়াদ গণনা কখন থেকে</h2>\n<p>অধিকাংশ আলেমের মতে মেয়াদ গণনা শুরু হয় <strong>প্রথমবার মাসাহ করার সময় থেকে</strong> — মোজা পরার সময় বা ওজু ভাঙার সময় থেকে নয়। উদাহরণ: ফজরের ওজু করে মোজা পরলেন, যোহরের ওজুতে দুপুর ১টায় প্রথম মাসাহ করলেন — মুকিম হলে পরদিন দুপুর ১টা পর্যন্ত মাসাহ করা যাবে। মেয়াদ শেষ হয়ে গেলেও তখনকার ওজু সঙ্গে সঙ্গে ভেঙে যায় না বলে অনেক আলেম মত দিয়েছেন; তবে এরপর নতুন ওজুতে আর মাসাহ করা যাবে না, মোজা খুলে পা ধুতে হবে। সফরে নামাজের নিয়ম দেখুন: <a href=\"/blogs/sofore-namaj-kosor-masala/\">সফরে নামাজ কসর করার মাসয়ালা</a>।</p>\n<h2>মাসাহ করার পদ্ধতি</h2>\n<ol>\n<li>স্বাভাবিক নিয়মে ওজু করুন — মুখ, হাত, মাথা মাসাহ পর্যন্ত।</li>\n<li>পায়ের পালা এলে মোজা না খুলে <strong>ভেজা হাত মোজার ওপরের অংশে</strong> পায়ের আঙুলের দিক থেকে টাখনুর দিকে একবার বুলিয়ে দিন — প্রথমে ডান পা, তারপর বাম পা।</li>\n<li>মোজার <strong>নিচের অংশে (তলায়) মাসাহ করা হয় না</strong> — মাসাহ শুধু ওপরের অংশে।</li>\n<li>মাসাহের পর স্বাভাবিক ওজুর দোয়া পড়া যাবে।</li>\n</ol>\n<h2>মাসাহ ভেঙে যায় যেসব কারণে</h2>\n<ul>\n<li><strong>মেয়াদ শেষ হয়ে গেলে</strong> — এরপর মাসাহ আর চলবে না।</li>\n<li><strong>মোজা খুলে ফেললে</strong> — মেয়াদ বাকি থাকলেও খুলে ফেললে আবার পরলে মাসাহের সুযোগ শেষ; পা ধুয়ে ওজু করে নতুন করে পরতে হবে।</li>\n<li><strong>গোসল ফরজ হলে</strong> — মোজা খুলে গোসল করতে হবে।</li>\n<li>ওজু ভাঙার সাধারণ কারণে (পেশাব, বায়ু, ঘুম ইত্যাদি) ওজু ভাঙবে ঠিকই, কিন্তু মেয়াদের মধ্যে থাকলে নতুন ওজুতে আবার মাসাহ করা যাবে।</li>\n</ul>\n<h2>সাধারণ ভুল</h2>\n<ul>\n<li><strong>ওজু ছাড়া মোজা পরে মাসাহ করা</strong> — সবচেয়ে প্রচলিত ভুল; শর্ত হলো ওজু অবস্থায় পরা।</li>\n<li>মেয়াদ শেষের পরও দিনের পর দিন একই মোজায় মাসাহ চালিয়ে যাওয়া।</li>\n<li>মোজার তলায় বা চারদিকে মাসাহ করা — সুন্নাহ হলো শুধু ওপরের অংশে একবার।</li>\n<li>নাপাকি লাগা মোজা পরে নামাজ পড়া।</li>\n<li>নামাজে ভুল হলে দেখুন: <a href=\"/blogs/sajda-sahu-niyom-masala/\">সাজদা সাহুর নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. মোজার ওপর মাসাহ করা কি জায়েজ?</summary><p>হ্যাঁ, রাসূলুল্লাহ ﷺ নিজে মোজার ওপর মাসাহ করেছেন (সহীহ বুখারী ২০৬, সহীহ মুসলিম ২৭৪)। শর্ত হলো ওজু অবস্থায় মোজা পরা, মোজা পাক থাকা, শুধু ছোট নাপাকিতে মাসাহ করা এবং নির্ধারিত মেয়াদের মধ্যে থাকা।</p></details>\n<details><summary>২. কতদিন মাসাহ করা যায়?</summary><p>মুকিমের (বাড়িতে থাকলে) জন্য এক দিন এক রাত (২৪ ঘণ্টা) এবং মুসাফিরের জন্য তিন দিন তিন রাত (৭২ ঘণ্টা) — সহীহ মুসলিম ২৭৬। মেয়াদ গণনা প্রথম মাসাহের সময় থেকে।</p></details>\n<details><summary>৩. ওজু ছাড়া মোজা পরে থাকলে মাসাহ হবে কি?</summary><p>না। মোজা খুলে পূর্ণ ওজু করে তারপর মোজা পরতে হবে; এরপর ওজু ভাঙলে মাসাহ করা যাবে (সহীহ বুখারী ২০৬)।</p></details>\n<details><summary>৪. মাসাহ কোথায় করতে হয় — ওপরে না তলায়?</summary><p>শুধু মোজার ওপরের অংশে, ভেজা হাত পায়ের আঙুলের দিক থেকে টাখনুর দিকে একবার বুলিয়ে। তলায় মাসাহ করা হয় না।</p></details>\n<details><summary>৫. গোসল ফরজ হলে কি মাসাহ চলবে?</summary><p>না। জানাবাত বা গোসল ফরজ হলে মোজা খুলে গোসল করতেই হবে (তিরমিযী ৯৬)। মাসাহ শুধু ওজু ভাঙার ক্ষেত্রে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/shitkale-oju-tayammum-masala/\">শীতকালে ওজু ও তায়াম্মুমের মাসয়ালা</a></li><li><a href=\"/blogs/sofore-namaj-kosor-masala/\">সফরে নামাজ কসর করার মাসয়ালা</a></li><li><a href=\"/blogs/sajda-sahu-niyom-masala/\">সাজদা সাহুর নিয়ম</a></li><li><a href=\"/blogs/category/islamic-masala/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: সহীহ বুখারী ২০৬, সহীহ মুসলিম ২৭৪ ও ২৭৬, তিরমিযী ৯৬ (sunnah.com-এ যাচাই করা, ২১ ডিসেম্বর ২০২৬)। এটি সাধারণ তথ্যের জন্য; ব্যক্তিগত পরিস্থিতি বা মতভেদের বিষয়ে নির্ভরযোগ্য আলেমের কাছে জেনে নিন — এটি ফতোয়া নয়।</em></p>", "cover_image": "blogs/uploads/104-moja-masah-cover.webp", "cover_alt": "মোজায় মাসাহের নিয়ম গাইডের কভার", "cat": "islamic-masala", "status": "published", "featured": 0, "meta_title": "মোজায় মাসাহের নিয়ম: শর্ত ও মেয়াদ | Repdoc", "meta_desc": "মোজার ওপর মাসাহের শর্ত, মুকিমের এক দিন ও মুসাফিরের তিন দিন মেয়াদ, মাসাহের পদ্ধতি এবং মাসাহ ভাঙার কারণ হাদিসের রেফারেন্সসহ জানুন।", "official_topic": "islamic", "related_tool_label": "", "related_tool_url": "", "tags": "মোজায় মাসাহ, ওজু, খুফ, ইসলামিক মাসয়ালা, শীত", "related": ["shitkale-oju-tayammum-masala", "sofore-namaj-kosor-masala", "sajda-sahu-niyom-masala"]}]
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
$urls[] = repdoc_canonical('blogs/category/sarkari-seba/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
