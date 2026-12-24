<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 19:00 shaban maser amol 2026-12-24. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1224-slot19') { http_response_code(404); exit('Not found'); }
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
[{"slug": "shaban-maser-amol-fojilot-masala", "title": "শাবান মাসের আমল ও ফজিলত: নফল রোজা ও শবে বরাতের মাসয়ালা", "excerpt": "শাবানে নফল রোজার ফজিলত, কাজা রোজা আদায়, রমজানের প্রস্তুতি এবং শবে বরাত নিয়ে হাদিসের মান ও মতভেদ — রেফারেন্স নম্বরসহ।", "content_html": "<p>রজবের পর <strong>শাবান মাস</strong> আসে রমজানের ঠিক আগের মাস হিসেবে। এই মাসে নফল রোজার ফজিলত সহিহ হাদিসে স্পষ্টভাবে এসেছে, আবার শবে বরাত (১৫ শাবানের রাত) নিয়ে প্রচলিত কিছু বর্ণনার মান নিয়ে মুহাদ্দিসদের মধ্যে মতভেদও রয়েছে। এই গাইডে রেফারেন্স নম্বর ও হাদিসের মানসহ <strong>শাবান মাসের আমল</strong> সাজানো হয়েছে, যাতে কোনটি প্রমাণিত আর কোনটি বিতর্কিত তা আলাদা করে বোঝা যায়। মনে রাখবেন, এটি সাধারণ তথ্যের জন্য — <strong>ফতোয়া নয়</strong>; নিজের বিশেষ অবস্থার মাসয়ালা জানতে নির্ভরযোগ্য আলেমের কাছে জিজ্ঞাসা করুন।</p>\n<h2>শাবানে নফল রোজার ফজিলত</h2>\n<ul>\n<li>আয়েশা (রা.) বলেছেন: রাসূলুল্লাহ (সা.) রমজান ছাড়া কোনো মাসের পুরো রোজা রাখতেন না, আর <strong>শাবানের চেয়ে বেশি রোজা অন্য কোনো মাসে রাখতে তাঁকে দেখা যায়নি</strong>। (<strong>সহিহ বুখারি: ১৯৬৯; সহিহ মুসলিম: ১১৫৬</strong>) অন্য বর্ণনায় এসেছে, তিনি শাবানের প্রায় পুরোটাই রোজা রাখতেন, অল্প কয়েক দিন ছাড়া।</li>\n<li>উসামা ইবনে জায়েদ (রা.) শাবানে বেশি রোজা রাখার কারণ জিজ্ঞাসা করলে রাসূলুল্লাহ (সা.) বলেন: এটি রজব ও রমজানের মাঝখানের এমন একটি মাস, যার ব্যাপারে মানুষ গাফেল থাকে; <strong>এই মাসে আমলসমূহ রাব্বুল আলামিনের কাছে পেশ করা হয়</strong>, আর তিনি পছন্দ করেন তাঁর আমল রোজা অবস্থায় পেশ হোক। (<strong>সুনানে নাসায়ি: ২৩৫৭</strong>; সংস্করণভেদে নম্বরে সামান্য পার্থক্য থাকতে পারে)</li>\n<li>অর্থাৎ শাবানে সামর্থ্য অনুযায়ী নফল রোজা রাখা প্রমাণিত সুন্নত আমল — তবে পুরো মাস রোজা রাখা বাধ্যতামূলক নয়, এবং অসুস্থতা বা দুর্বলতা থাকলে নিজের অবস্থা অনুযায়ী সিদ্ধান্ত নিন।</li>\n<li>আগের মাসের আমল জানতে দেখুন: <a href=\"/blogs/rojob-maser-amol-fojilot-masala/\">রজব মাসের আমল ও ফজিলত</a>।</li>\n</ul>\n<h2>রমজানের প্রস্তুতি হিসেবে শাবানের আমল</h2>\n<ul>\n<li><strong>কাজা রোজা আদায়:</strong> আয়েশা (রা.) বলেছেন, রমজানের কাজা রোজা তিনি শাবানেই আদায় করতে পারতেন। (<strong>সহিহ বুখারি: ১৯৫০; সহিহ মুসলিম: ১১৪৬</strong>) তাই আগের রমজানের কাজা রোজা থাকলে নতুন রমজান আসার আগেই শাবানে তা শেষ করে নেওয়া উত্তম; কাজা রোজার বিস্তারিত বিধান নিয়ে মতভেদ থাকায় নিজের ক্ষেত্রে আলেমের পরামর্শ নিন।</li>\n<li><strong>কুরআন তিলাওয়াত ও নামাজে অভ্যস্ত হওয়া:</strong> রমজানে তারাবিহ ও তিলাওয়াতের জন্য শাবান থেকে ধীরে ধীরে অভ্যাস গড়লে রমজানে চাপ কমে। রাতের নামাজের নিয়ম দেখুন: <a href=\"/blogs/tahajjud-namajer-niyom-fojilot/\">তাহাজ্জুদ নামাজের নিয়ম ও ফজিলত</a>।</li>\n<li><strong>জাকাতের হিসাব প্রস্তুত রাখা:</strong> অনেকে রমজানে জাকাত আদায় করেন; শাবানেই সম্পদের হিসাব গুছিয়ে রাখলে রমজানে সহজ হয়। হিসাবের নিয়ম দেখুন: <a href=\"/blogs/romjaner-age-jakater-hishab-guide/\">রমজানের আগে জাকাতের হিসাব</a>।</li>\n<li><strong>শাবানের মাঝামাঝির পর রোজা:</strong> “শাবান অর্ধেক হয়ে গেলে রোজা রেখো না” মর্মে একটি বর্ণনা এসেছে (<strong>সুনানে আবু দাউদ: ২৩৩৭; জামে তিরমিজি: ৭৩৮</strong>), তবে এর সনদ ও অর্থ নিয়ে আলেমদের মধ্যে মতভেদ রয়েছে — কেউ এটিকে দুর্বল বলেছেন, কেউ সহিহ ধরে নতুন করে নফল রোজা শুরু না করার অর্থ নিয়েছেন। কাজা রোজা ও নিয়মিত অভ্যাসের রোজা এর আওতায় পড়ে না বলে অনেক আলেম মত দিয়েছেন।</li>\n<li>রমজানের এক-দুই দিন আগে রোজা রেখে রমজানকে এগিয়ে আনার ব্যাপারে নিষেধাজ্ঞা এসেছে, তবে কারো নিয়মিত রোজার দিন সেদিন পড়লে ব্যতিক্রম রয়েছে। (<strong>সহিহ বুখারি: ১৯১৪</strong>)</li>\n</ul>\n<h2>শবে বরাত নিয়ে মতভেদ</h2>\n<ul>\n<li>১৫ শাবানের রাতে আল্লাহ তাআলা সৃষ্টির দিকে দৃষ্টি দিয়ে শিরককারী ও বিদ্বেষ পোষণকারী ছাড়া সবাইকে ক্ষমা করেন — এই মর্মের বর্ণনা সুনানে ইবনে মাজাহতে এসেছে (<strong>ইবনে মাজাহ: ১৩৯০</strong>)। এর সনদকে কেউ দুর্বল বলেছেন, আবার একাধিক সূত্র মিলিয়ে কেউ কেউ একে গ্রহণযোগ্য (হাসান) বলেছেন — অর্থাৎ <strong>মুহাদ্দিসদের মধ্যে মতভেদ রয়েছে</strong>।</li>\n<li>আয়েশা (রা.)-এর বাকি কবরস্থানে যাওয়ার বর্ণনা (<strong>জামে তিরমিজি: ৭৩৯; ইবনে মাজাহ: ১৩৮৯</strong>) তিরমিজি নিজেই উল্লেখ করেছেন যে ইমাম বুখারি একে <strong>দুর্বল</strong> বলেছেন।</li>\n<li>“এই রাতে নামাজ পড়ো ও দিনে রোজা রাখো” মর্মের বর্ণনা (<strong>ইবনে মাজাহ: ১৩৮৮</strong>) মুহাদ্দিসদের কাছে <strong>অত্যন্ত দুর্বল, কারো মতে জাল</strong> — তাই শুধু এই বর্ণনার ভিত্তিতে ১৫ শাবানের দিনের রোজাকে বিশেষ সুন্নত বলা যায় না। তবে ১৫ শাবান আইয়ামে বিজের (১৩, ১৪, ১৫ তারিখ) অন্তর্ভুক্ত, সেই হিসেবে রোজা রাখলে তা সাধারণ নফল রোজা হিসেবে গণ্য হবে।</li>\n<li>এই রাতে নির্দিষ্ট সংখ্যার বিশেষ নামাজ, হালুয়া-রুটি বা আতশবাজির মতো প্রচলিত রীতির পক্ষে সহিহ হাদিসে প্রমাণ পাওয়া যায় না। কেউ ব্যক্তিগতভাবে এই রাতে সাধারণ নফল নামাজ, দোয়া ও ইস্তিগফার করলে তা নিয়ে আলেমদের মধ্যে আলোচনা রয়েছে — নিজের আমলের ব্যাপারে নির্ভরযোগ্য আলেমের মতামত অনুসরণ করুন এবং এ নিয়ে ঝগড়া-বিবাদে জড়াবেন না।</li>\n</ul>\n<h2>প্রচলিত ভুল ধারণা</h2>\n<ul>\n<li><strong>ভুল:</strong> শাবানের ১৫ তারিখের রোজা ফরজ বা ওয়াজিব। <strong>সঠিক:</strong> এটি নফল; বিশেষ ফজিলতের বর্ণনাটি অত্যন্ত দুর্বল।</li>\n<li><strong>ভুল:</strong> শবে বরাতে ভাগ্য লেখা হয় বলে কুরআনে বলা হয়েছে। <strong>সঠিক:</strong> সূরা আদ-দুখানের “বরকতময় রাত” বলতে অধিকাংশ মুফাসসিরের মতে লাইলাতুল কদর বোঝানো হয়েছে; শবে বরাতের পক্ষে এটি নিশ্চিত প্রমাণ নয়।</li>\n<li><strong>ভুল:</strong> শাবানে পুরো মাস রোজা না রাখলে গুনাহ হবে। <strong>সঠিক:</strong> রাসূলুল্লাহ (সা.) বেশি রোজা রাখতেন, কিন্তু পুরো মাস সম্পূর্ণ করতেন না (বুখারি: ১৯৬৯); সামর্থ্য অনুযায়ী রাখাই সুন্নতের অনুসরণ।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. শাবান মাসে রোজা রাখার ফজিলত কী?</summary><p>আয়েশা (রা.)-এর বর্ণনায় রাসূলুল্লাহ (সা.) শাবানে অন্য যেকোনো মাসের চেয়ে বেশি নফল রোজা রাখতেন (সহিহ বুখারি: ১৯৬৯; সহিহ মুসলিম: ১১৫৬)। এই মাসে আমল পেশ করা হয় বলেও হাদিসে এসেছে (সুনানে নাসায়ি: ২৩৫৭)।</p></details>\n<details><summary>২. শবে বরাতের রাতের ফজিলতের হাদিস কি সহিহ?</summary><p>এই রাতের ক্ষমার বর্ণনা (ইবনে মাজাহ: ১৩৯০) নিয়ে মুহাদ্দিসদের মতভেদ রয়েছে — কেউ দুর্বল, কেউ একাধিক সূত্রে হাসান বলেছেন। আর “রাতে নামাজ পড়ো, দিনে রোজা রাখো” বর্ণনাটি (ইবনে মাজাহ: ১৩৮৮) অত্যন্ত দুর্বল, কারো মতে জাল।</p></details>\n<details><summary>৩. ১৫ শাবানে রোজা রাখা যাবে কি?</summary><p>১৫ শাবান আইয়ামে বিজের দিন, তাই সাধারণ নফল রোজা হিসেবে রাখা যায়। তবে শুধু এই দিনের বিশেষ ফজিলতের বর্ণনাটি অত্যন্ত দুর্বল, তাই একে বিশেষ সুন্নত মনে করা ঠিক নয়।</p></details>\n<details><summary>৪. শাবানে কাজা রোজা আদায় করা যাবে কি?</summary><p>হ্যাঁ। আয়েশা (রা.) রমজানের কাজা রোজা শাবানে আদায় করতেন (সহিহ বুখারি: ১৯৫০)। নতুন রমজানের আগেই কাজা শেষ করে নেওয়া উত্তম; নিজের বিশেষ অবস্থার জন্য আলেমের পরামর্শ নিন।</p></details>\n<details><summary>৫. শাবানের মাঝামাঝির পর নফল রোজা রাখা যাবে কি?</summary><p>এ বিষয়ে বর্ণনা (আবু দাউদ: ২৩৩৭; তিরমিজি: ৭৩৮) ও তার অর্থ নিয়ে আলেমদের মতভেদ রয়েছে। কাজা রোজা ও নিয়মিত অভ্যাসের রোজা এর আওতায় পড়ে না বলে অনেক আলেম মত দিয়েছেন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/rojob-maser-amol-fojilot-masala/\">রজব মাসের আমল ও ফজিলত</a></li><li><a href=\"/blogs/romjaner-age-jakater-hishab-guide/\">রমজানের আগে জাকাতের হিসাব</a></li><li><a href=\"/blogs/tahajjud-namajer-niyom-fojilot/\">তাহাজ্জুদ নামাজের নিয়ম ও ফজিলত</a></li><li><a href=\"/blogs/category/islamic-masala/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: সহিহ বুখারি: ১৯১৪, ১৯৫০, ১৯৬৯; সহিহ মুসলিম: ১১৪৬, ১১৫৬; সুনানে নাসায়ি: ২৩৫৭; সুনানে আবু দাউদ: ২৩৩৭; জামে তিরমিজি: ৭৩৮, ৭৩৯ (৭৩৯ দুর্বল বলে তিরমিজি উল্লেখ করেছেন); সুনানে ইবনে মাজাহ: ১৩৮৮ (অত্যন্ত দুর্বল/জাল মর্মে মত), ১৩৮৯, ১৩৯০ (মান নিয়ে মতভেদ); ২৪ ডিসেম্বর ২০২৬ যাচাই করা। এই লেখা সাধারণ তথ্যের জন্য, ফতোয়া নয় — নিজের বিশেষ অবস্থার মাসয়ালার জন্য নির্ভরযোগ্য আলেমের কাছে জিজ্ঞাসা করুন।</em></p>\n", "cover_image": "blogs/uploads/163-shaban-maser-amol-cover.webp", "cover_alt": "শাবান মাসের আমল গাইডের কভার", "cat": "islamic-masala", "status": "published", "featured": 0, "meta_title": "শাবান মাসের আমল ও ফজিলত | Repdoc", "meta_desc": "শাবানে নফল রোজা, কাজা রোজা ও শবে বরাতের হাদিসের মান জানুন — কুরআন-হাদিসের রেফারেন্সসহ, মতভেদের উল্লেখসহ।", "official_topic": "islamic", "related_tool_label": "", "related_tool_url": "", "tags": "শাবান মাস, শাবানের রোজা, শবে বরাত, নফল রোজা, রমজানের প্রস্তুতি", "related": ["rojob-maser-amol-fojilot-masala", "romjaner-age-jakater-hishab-guide", "tahajjud-namajer-niyom-fojilot"]}]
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
