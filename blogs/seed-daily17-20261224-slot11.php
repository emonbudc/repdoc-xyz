<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 11:00 fojorer namaj 2026-12-24. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1224-slot11') { http_response_code(404); exit('Not found'); }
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
[{"slug": "fojorer-namajer-fojilot-masala", "title": "ফজরের নামাজের ফজিলত ও জামাতে পড়ার মাসয়ালা", "excerpt": "ফজরের দুই রাকাত সুন্নতের ফজিলত, জামাতে ফজর পড়ার সওয়াব, ফজরের পরের আমল এবং ঘুম বা ভুলে কাজা হয়ে গেলে করণীয় — কুরআন ও হাদিসের রেফারেন্স নম্বরসহ।", "content_html": "<p>শীতের ভোরে কম্বল ছেড়ে ফজরে ওঠা অনেকের কাছেই সবচেয়ে কঠিন কাজ। অথচ কুরআন ও হাদিসে <strong>ফজরের নামাজের ফজিলত</strong> বিশেষভাবে উল্লেখ করা হয়েছে — এর আগের দুই রাকাত সুন্নত, জামাতে পড়ার সওয়াব, এমনকি কাজা হয়ে গেলে করণীয় পর্যন্ত। এই গাইডে রেফারেন্স নম্বরসহ সেই ফজিলত ও মাসয়ালাগুলো সাজানো হয়েছে। মনে রাখবেন, এটি সাধারণ তথ্যের জন্য — <strong>ফতোয়া নয়</strong>; নিজের বিশেষ অবস্থার মাসয়ালা জানতে নির্ভরযোগ্য আলেমের কাছে জিজ্ঞাসা করুন।</p>\n<h2>ফজরের সময় ও দুই রাকাত সুন্নতের গুরুত্ব</h2>\n<ul>\n<li>ফজরের ওয়াক্ত শুরু হয় <strong>সুবহে সাদিক</strong> (ভোরের সত্য আলো) থেকে এবং শেষ হয় সূর্যোদয়ের আগে। এলাকা ও ঋতুভেদে সময় বদলায়, তাই স্থানীয় মসজিদের সময়সূচি বা নির্ভরযোগ্য নামাজের ক্যালেন্ডার অনুসরণ করুন।</li>\n<li>ফরজের আগে <strong>দুই রাকাত সুন্নতে মুয়াক্কাদা</strong> পড়া হয়। রাসূলুল্লাহ (সা.) বলেছেন: “ফজরের দুই রাকাত (সুন্নত) দুনিয়া ও তার মধ্যকার সবকিছুর চেয়ে উত্তম।” (<strong>সহিহ মুসলিম: ৭২৫</strong>)</li>\n<li>কুরআনে ফজরের কিরাতের বিশেষ মর্যাদা বলা হয়েছে: “...আর ফজরের কুরআন (নামাজ) কায়েম করুন; নিশ্চয়ই ফজরের কিরাত উপস্থিত (ফেরেশতাদের সাক্ষ্যপ্রাপ্ত)।” (<strong>সূরা আল-ইসরা: ৭৮</strong>)</li>\n<li>রাতের শেষভাগের নামাজের ফজিলত জানতে দেখুন: <a href=\"/blogs/tahajjud-namajer-niyom-fojilot/\">তাহাজ্জুদ নামাজের নিয়ম ও ফজিলত</a>।</li>\n</ul>\n<h2>জামাতে ফজর পড়ার ফজিলত</h2>\n<ul>\n<li>রাসূলুল্লাহ (সা.) বলেছেন: “যে ব্যক্তি এশার নামাজ জামাতে পড়ল, সে যেন অর্ধরাত নামাজ পড়ল; আর যে ফজরের নামাজ জামাতে পড়ল, সে যেন সারা রাত নামাজ পড়ল।” (<strong>সহিহ মুসলিম: ৬৫৬</strong>)</li>\n<li>আরও এসেছে: “যে ব্যক্তি ফজরের নামাজ পড়ল, সে আল্লাহর জিম্মায় (হেফাজতে) থাকল।” (<strong>সহিহ মুসলিম: ৬৫৭</strong>)</li>\n<li>“যে ব্যক্তি দুই ঠান্ডা ওয়াক্তের নামাজ (ফজর ও আসর) পড়বে, সে জান্নাতে প্রবেশ করবে।” (<strong>সহিহ বুখারি: ৫৭৪; সহিহ মুসলিম: ৬৩৫</strong>)</li>\n<li>জামাতের সাধারণ ফজিলতের পাশাপাশি ফজরে মসজিদে যাওয়া কষ্টকর বলেই এর মর্যাদা বেশি বলা হয়। নারীদের ক্ষেত্রে ঘরে নামাজ পড়ার বিধান ও জামাতে যাওয়ার শর্ত নিয়ে আলেমদের মধ্যে আলোচনা রয়েছে — নিজের অবস্থা অনুযায়ী নির্ভরযোগ্য আলেমের পরামর্শ নিন।</li>\n<li>সাপ্তাহিক জামাতের ফজিলত জানতে দেখুন: <a href=\"/blogs/jumar-namajer-niyom-fojilot/\">জুমার নামাজের নিয়ম ও ফজিলত</a>।</li>\n</ul>\n<h2>ফজরের পরের আমল</h2>\n<ul>\n<li>ফরজ নামাজের পর মাসনুন <strong>জিকির ও দোয়া</strong> করা, কুরআন তিলাওয়াত করা — ভোরের এই সময় মনোযোগের জন্য উপযোগী।</li>\n<li>সূর্য ওঠা পর্যন্ত জায়নামাজে বসে জিকির করে এরপর দুই রাকাত নামাজ পড়ার ফজিলতের বর্ণনা তিরমিজিতে এসেছে (<strong>জামে তিরমিজি: ৫৮৬</strong>); এই হাদিসের মান নিয়ে মুহাদ্দিসদের মধ্যে আলোচনা রয়েছে, তাই একে বুখারি-মুসলিমের হাদিসের মতো নিশ্চিত ধরে নেবেন না।</li>\n<li>মনে রাখবেন: সূর্যোদয়ের মুহূর্তে নামাজ পড়া নিষিদ্ধ সময়ের অন্তর্ভুক্ত — ইশরাকের নামাজ পড়তে হলে সূর্য পুরোপুরি ওঠার পরের সময় পর্যন্ত অপেক্ষা করতে হয়। সঠিক সময় স্থানীয় সময়সূচি দেখে নিন।</li>\n</ul>\n<h2>ঘুম বা ভুলের কারণে কাজা হয়ে গেলে</h2>\n<ul>\n<li>রাসূলুল্লাহ (সা.) বলেছেন: “যে ব্যক্তি কোনো নামাজ ভুলে যায়, সে যেন স্মরণ হওয়ার সঙ্গে সঙ্গে তা পড়ে নেয়; এ ছাড়া তার আর কোনো কাফফারা নেই।” (<strong>সহিহ বুখারি: ৫৯৭; সহিহ মুসলিম: ৬৮৪</strong>)</li>\n<li>অর্থাৎ ঘুম থেকে উঠে বা মনে পড়ার সঙ্গে সঙ্গে ফজরের কাজা আদায় করে নিতে হবে; ইচ্ছাকৃতভাবে ছেড়ে দেওয়া আর ঘুম/ভুলের কারণে ছুটে যাওয়া এক বিষয় নয়।</li>\n<li>সুন্নতসহ কাজা আদায়ের ক্রম ও পুরনো কাজা নামাজের হিসাব নিয়ে বিস্তারিত দেখুন: <a href=\"/blogs/kaja-namaj-aday-niyom-masala/\">কাজা নামাজ আদায়ের নিয়ম ও মাসয়ালা</a>।</li>\n<li>প্রতিদিন ঘুমে ফজর ছুটে গেলে তা অভ্যাসে পরিণত হওয়ার আগেই ব্যবস্থা নিন: তাড়াতাড়ি ঘুমানো, অ্যালার্ম দূরে রাখা, পরিবারের কাউকে ডেকে দিতে বলা — এগুলো ব্যবহারিক উপায়।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ফজরের দুই রাকাত সুন্নতের ফজিলত কী?</summary><p>রাসূলুল্লাহ (সা.) বলেছেন, ফজরের দুই রাকাত সুন্নত দুনিয়া ও তার মধ্যকার সবকিছুর চেয়ে উত্তম (সহিহ মুসলিম: ৭২৫)। তাই ফরজের আগে এই দুই রাকাত ছেড়ে না দেওয়ার চেষ্টা করা উচিত।</p></details>\n<details><summary>২. জামাতে ফজর পড়লে কী সওয়াব?</summary><p>হাদিসে এসেছে, জামাতে এশা পড়লে অর্ধরাত এবং জামাতে ফজর পড়লে সারা রাত নামাজ পড়ার মতো সওয়াব (সহিহ মুসলিম: ৬৫৬)। আর ফজর পড়া ব্যক্তি আল্লাহর হেফাজতে থাকে (সহিহ মুসলিম: ৬৫৭)।</p></details>\n<details><summary>৩. ঘুমে ফজর ছুটে গেলে কী করব?</summary><p>ঘুম থেকে ওঠার সঙ্গে সঙ্গে কাজা আদায় করে নিন। হাদিসে এসেছে, ভুলে গেলে বা ঘুমের কারণে নামাজ ছুটে গেলে স্মরণ হওয়ার সঙ্গে সঙ্গে পড়ে নিতে হবে (সহিহ বুখারি: ৫৯৭; সহিহ মুসলিম: ৬৮৪)।</p></details>\n<details><summary>৪. ফজরের ওয়াক্ত কখন শেষ হয়?</summary><p>ফজরের ওয়াক্ত সুবহে সাদিক থেকে সূর্যোদয়ের আগ পর্যন্ত। এলাকা ও ঋতুভেদে সময় বদলায়, তাই স্থানীয় মসজিদের সময়সূচি অনুসরণ করুন।</p></details>\n<details><summary>৫. ফজরের পর সূর্য ওঠা পর্যন্ত বসে থাকার ফজিলত কি সহিহ?</summary><p>এই বর্ণনা জামে তিরমিজিতে (৫৮৬) এসেছে এবং এর মান নিয়ে মুহাদ্দিসদের মধ্যে আলোচনা রয়েছে। জিকির ও তিলাওয়াতে সময় কাটানো ভালো আমল, তবে হাদিসের মানের বিষয়ে নিশ্চিত সিদ্ধান্তের জন্য আলেমের কাছে জানুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/tahajjud-namajer-niyom-fojilot/\">তাহাজ্জুদ নামাজের নিয়ম ও ফজিলত</a></li><li><a href=\"/blogs/jumar-namajer-niyom-fojilot/\">জুমার নামাজের নিয়ম ও ফজিলত</a></li><li><a href=\"/blogs/kaja-namaj-aday-niyom-masala/\">কাজা নামাজ আদায়ের নিয়ম ও মাসয়ালা</a></li><li><a href=\"/blogs/category/islamic-masala/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: আল-কুরআন, সূরা আল-ইসরা: ৭৮; সহিহ বুখারি: ৫৭৪, ৫৯৭; সহিহ মুসলিম: ৬৩৫, ৬৫৬, ৬৫৭, ৬৮৪, ৭২৫; জামে তিরমিজি: ৫৮৬ (মান নিয়ে আলোচনা রয়েছে); ২৪ ডিসেম্বর ২০২৬ যাচাই করা। এই লেখা সাধারণ তথ্যের জন্য, ফতোয়া নয় — নিজের বিশেষ অবস্থার মাসয়ালার জন্য নির্ভরযোগ্য আলেমের কাছে জিজ্ঞাসা করুন।</em></p>\n", "cover_image": "blogs/uploads/155-fojorer-namaj-cover.webp", "cover_alt": "ফজরের ফজিলত গাইডের কভার", "cat": "islamic-masala", "status": "published", "featured": 0, "meta_title": "ফজরের নামাজের ফজিলত ও জামাতের মাসয়ালা | Repdoc", "meta_desc": "ফজরের সুন্নত ও জামাতে পড়ার ফজিলত, ফজরের পরের আমল এবং কাজা হয়ে গেলে করণীয় জানুন — কুরআন ও হাদিসের রেফারেন্সসহ।", "official_topic": "islamic", "related_tool_label": "", "related_tool_url": "", "tags": "ফজরের নামাজ, ফজরের ফজিলত, জামাতে নামাজ, ফজরের সুন্নত, কাজা নামাজ", "related": ["tahajjud-namajer-niyom-fojilot", "jumar-namajer-niyom-fojilot", "kaja-namaj-aday-niyom-masala"]}]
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
