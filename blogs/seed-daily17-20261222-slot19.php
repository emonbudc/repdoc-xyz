<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 19:00 mrito doa isale sawab 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot19') { http_response_code(404); exit('Not found'); }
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
[{"slug": "mrito-bektir-jonno-doa-isale-sawab-masala", "title": "মৃত ব্যক্তির জন্য দোয়া ও ইসালে সওয়াবের মাসয়ালা", "excerpt": "মৃতের জন্য দোয়া, সদকা ও সদকায়ে জারিয়া, কবর জিয়ারত এবং কুরআন খতমের সওয়াব নিয়ে মতভেদ — কুরআন-হাদিসের রেফারেন্স নম্বরসহ সহজ গাইড।", "content_html": "<p>প্রিয়জন মারা গেলে জীবিতদের সবচেয়ে বড় উপহার হলো তাঁর জন্য <strong>দোয়া ও ইস্তিগফার</strong> (মাগফিরাত কামনা)। কুরআনে পরবর্তী মুমিনদের দোয়া শেখানো হয়েছে: “হে আমাদের রব! আমাদের ক্ষমা করুন এবং আমাদের সেই ভাইদেরও, যারা ঈমানের ক্ষেত্রে আমাদের অগ্রবর্তী হয়েছেন…” (সূরা আল-হাশর, ৫৯:১০)। নেক আমল করে তার সওয়াব মৃতের জন্য পৌঁছে দেওয়ার নিয়ত করাকে <strong>ইসালে সওয়াব</strong> বলা হয়। এই লেখায় কুরআন-হাদিসের রেফারেন্সসহ কোন আমলগুলোতে আলেমদের ঐকমত্য আছে, আর কোথায় মতভেদ আছে — তা আলাদা করে সাজানো হয়েছে। <strong>এটি ফতোয়া নয়;</strong> নিজের নির্দিষ্ট পরিস্থিতির জন্য বিশ্বস্ত আলেমের কাছে জেনে নিন।</p>\n<h2>মৃতের জন্য দোয়া: সবচেয়ে নিশ্চিত আমল</h2>\n<ul>\n<li><strong>জানাজা ও দাফনের পর দোয়া:</strong> উসমান ইবনু আফফান (রা.) থেকে বর্ণিত, রাসূলুল্লাহ (সা.) মৃতকে দাফন শেষে কবরের পাশে দাঁড়িয়ে বলতেন: “তোমাদের ভাইয়ের জন্য মাগফিরাতের দোয়া করো এবং তার জন্য দৃঢ়তার দোয়া করো, কারণ এখনই তাকে প্রশ্ন করা হবে” (সুনান আবু দাউদ, হাদিস ৩২২১)। জানাজার নিয়ম ও দোয়া দেখুন: <a href=\"/blogs/janajar-namajer-niyom-doa-guide/\">জানাজার নামাজের নিয়ম ও দোয়া গাইড</a>।</li>\n<li><strong>নেক সন্তানের দোয়া:</strong> রাসূলুল্লাহ (সা.) বলেছেন, মানুষ মারা গেলে তার আমল বন্ধ হয়ে যায়, তবে তিনটি ছাড়া — সদকায়ে জারিয়া, উপকারী জ্ঞান এবং নেক সন্তান যে তার জন্য দোয়া করে (সহিহ মুসলিম, হাদিস ১৬৩১)।</li>\n<li>দোয়ার জন্য নির্দিষ্ট দিন, জায়গা বা অনুষ্ঠান শর্ত নয় — নামাজের পর, নির্জনে, যেকোনো সময় মৃতের নাম ধরে মাগফিরাত, রহমত ও জান্নাতের দোয়া করা যায়।</li>\n</ul>\n<h2>সদকা ও সদকায়ে জারিয়া</h2>\n<ul>\n<li><strong>মৃতের পক্ষ থেকে সদকা:</strong> সা'দ ইবনু উবাদা (রা.)-এর মা তাঁর অনুপস্থিতিতে মারা গেলে তিনি জিজ্ঞেস করেন, মায়ের পক্ষ থেকে সদকা করলে মা উপকৃত হবেন কি না। রাসূলুল্লাহ (সা.) বললেন, “হ্যাঁ।” তখন সা'দ (রা.) তাঁর বাগান মায়ের পক্ষ থেকে সদকা করে দেন (সহিহ বুখারি, হাদিস ২৭৫৬)।</li>\n<li><strong>সদকায়ে জারিয়া:</strong> উপকার দীর্ঘদিন চলতে থাকে এমন কাজ — যেমন পানির ব্যবস্থা, গাছ লাগানো, মসজিদ-মাদরাসা বা জনকল্যাণে অংশ নেওয়া, উপকারী বই/জ্ঞান ছড়িয়ে দেওয়া — মৃতের সওয়াবের নিয়তে করা যায় (সহিহ মুসলিম, হাদিস ১৬৩১-এর মূলনীতি)।</li>\n<li><strong>ঋণ পরিশোধ:</strong> মৃতের রেখে যাওয়া ঋণ ও আমানত দ্রুত পরিশোধ করা ওয়ারিশদের গুরুত্বপূর্ণ দায়িত্ব; সদকা-অনুষ্ঠানের আগে ঋণ ও ওয়ারিশদের হক (বিশেষ করে এতিমের সম্পদ) সুরক্ষিত রাখতে হবে।</li>\n</ul>\n<h2>কবর জিয়ারতে দোয়া</h2>\n<p>রাসূলুল্লাহ (সা.) বলেছেন: “তোমরা কবর জিয়ারত করো, কারণ তা মৃত্যুর কথা স্মরণ করিয়ে দেয়” (সহিহ মুসলিম, হাদিস ৯৭৬খ)। জিয়ারতের উদ্দেশ্য মৃত্যুর স্মরণ ও মৃতের জন্য দোয়া; কবরের কাছে গিয়ে মৃতের কাছে চাওয়া নয়, আল্লাহর কাছেই মাগফিরাতের দোয়া করতে হয়। বিস্তারিত দেখুন: <a href=\"/blogs/kobor-jiarot-doa-masala/\">কবর জিয়ারত ও দোয়ার মাসয়ালা</a>।</p>\n<h2>কুরআন তিলাওয়াত ও খতমের সওয়াব: মতভেদের জায়গা</h2>\n<p>তিলাওয়াত, যিকর বা নফল আমলের সওয়াব মৃতকে বখশে দেওয়ার বিষয়ে আলেমদের মধ্যে <strong>পরিচিত মতভেদ</strong> আছে, যা লুকানো ঠিক নয়:</p>\n<ul>\n<li><strong>হানাফি ও হাম্বলি মাযহাবসহ অনেক আলেমের মতে</strong> সদকা ও হজের মতো তিলাওয়াত-যিকরের সওয়াবও নিয়ত করে মৃতের জন্য পৌঁছে দেওয়া যায়।</li>\n<li><strong>শাফেয়ি মাযহাবের প্রসিদ্ধ মত ও কিছু আলেমের মতে</strong> শারীরিক ইবাদতের সওয়াব সরাসরি হস্তান্তর হয় না; তবে তিলাওয়াতের পর মৃতের জন্য দোয়া করা কার্যকর ও সুপারিশকৃত — এ বিষয়ে মতভেদ নেই।</li>\n<li>উভয় মতের আলেমরাই <strong>টাকার বিনিময়ে তিলাওয়াত করানো</strong> এবং শোকের পরিবারকে ঋণে ফেলে লোকদেখানো অনুষ্ঠান করার বিরুদ্ধে সতর্ক করেছেন। নিজে তিলাওয়াত করে শেষে মৃতের জন্য দোয়া করাই সব মতের কাছে গ্রহণযোগ্য পথ।</li>\n</ul>\n<h2>প্রচলিত কিছু ভুল ধারণা</h2>\n<ul>\n<li><strong>নির্দিষ্ট দিন বাধ্যতামূলক নয়:</strong> তৃতীয়, দশম বা চল্লিশতম দিনেই দোয়া-সদকা করতে হবে — এমন বাধ্যবাধকতার প্রমাণ নেই; ইসালে সওয়াব যেকোনো দিন করা যায়। দিন ঠিক করে অনুষ্ঠানকে ধর্মীয় বাধ্যবাধকতা মনে করা থেকে বিরত থাকতে আলেমরা সতর্ক করেন।</li>\n<li><strong>বড় অনুষ্ঠানই বেশি সওয়াব নয়:</strong> সওয়াব নির্ভর করে ইখলাসের ওপর, খরচের আকারের ওপর নয়। গরিব আত্মীয়কে গোপনে সাহায্য বা মৃতের ঋণ শোধ অনেক সময় বড় আয়োজনের চেয়ে উপকারী।</li>\n<li><strong>এতিমের সম্পদ খরচ করা যাবে না:</strong> মৃতের রেখে যাওয়া সম্পদে নাবালক ওয়ারিশের হক থাকলে তা দিয়ে অনুষ্ঠান করা জায়েজ নয় — এ বিষয়ে সতর্ক থাকুন।</li>\n<li>পরিবারে নতুন সন্তান এলে নাম রাখা ও আকিকার নিয়ম দেখুন: <a href=\"/blogs/akika-korbani-nam-rakhar-niyom-masala/\">আকিকা, কুরবানি ও নাম রাখার নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. মৃতের জন্য সবচেয়ে উপকারী আমল কোনটি?</summary><p>দোয়া ও ইস্তিগফার — এ বিষয়ে আলেমদের ঐকমত্য আছে। কুরআন ৫৯:১০-এ পূর্ববর্তী মুমিনদের জন্য মাগফিরাতের দোয়া শেখানো হয়েছে, আর দাফনের পর কবরের পাশে দাঁড়িয়ে মাগফিরাত ও দৃঢ়তার দোয়া করতে বলা হয়েছে (আবু দাউদ ৩২২১)।</p></details>\n<details><summary>২. মৃতের নামে সদকা করলে সওয়াব পৌঁছায় কি?</summary><p>হ্যাঁ। সা'দ ইবনু উবাদা (রা.) মায়ের পক্ষ থেকে সদকা করলে মা উপকৃত হবেন কি না জিজ্ঞেস করলে রাসূলুল্লাহ (সা.) “হ্যাঁ” বলেছেন (সহিহ বুখারি ২৭৫৬)। সদকায়ে জারিয়ার উপকার মৃত্যুর পরও চলতে থাকে (সহিহ মুসলিম ১৬৩১)।</p></details>\n<details><summary>৩. কুরআন খতম করে সওয়াব বখশানো যাবে কি?</summary><p>এ বিষয়ে আলেমদের মতভেদ আছে: হানাফি-হাম্বলিসহ অনেকে জায়েজ বলেন, শাফেয়ি প্রসিদ্ধ মতসহ কেউ কেউ শারীরিক ইবাদতের সওয়াব সরাসরি পৌঁছায় না বলেন, তবে তিলাওয়াতের পর দোয়াকে সবাই কার্যকর বলেন। টাকার বিনিময়ে তিলাওয়াত করানো থেকে বিরত থাকতে উভয় পক্ষই সতর্ক করেছেন।</p></details>\n<details><summary>৪. চল্লিশা বা নির্দিষ্ট দিনে অনুষ্ঠান করা কি জরুরি?</summary><p>না। দোয়া ও সদকা যেকোনো দিন করা যায়; নির্দিষ্ট দিনকে ধর্মীয় বাধ্যবাধকতা মনে করার প্রমাণ নেই। শোকের পরিবারকে ঋণে ফেলে বা এতিমের সম্পদ খরচ করে অনুষ্ঠান করা থেকে বিরত থাকুন।</p></details>\n<details><summary>৫. কবর জিয়ারতে গিয়ে কী করব?</summary><p>মৃত্যুর স্মরণ ও মৃতের জন্য আল্লাহর কাছে মাগফিরাতের দোয়া — এটাই জিয়ারতের উদ্দেশ্য (সহিহ মুসলিম ৯৭৬খ)। মৃতের কাছে কিছু চাওয়া যাবে না; চাইতে হবে আল্লাহর কাছেই।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/janajar-namajer-niyom-doa-guide/\">জানাজার নামাজের নিয়ম ও দোয়া</a></li><li><a href=\"/blogs/kobor-jiarot-doa-masala/\">কবর জিয়ারত ও দোয়ার মাসয়ালা</a></li><li><a href=\"/blogs/akika-korbani-nam-rakhar-niyom-masala/\">আকিকা, কুরবানি ও নাম রাখার নিয়ম</a></li><li><a href=\"/blogs/category/islamic-masala/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: আল-কুরআন সূরা আল-হাশর ৫৯:১০; সহিহ বুখারি হাদিস ২৭৫৬; সহিহ মুসলিম হাদিস ১৬৩১ ও ৯৭৬খ; সুনান আবু দাউদ হাদিস ৩২২১ — রেফারেন্স নম্বর যাচাই করা হয়েছে ২২ ডিসেম্বর ২০২৬। তিলাওয়াতের সওয়াব পৌঁছানো নিয়ে মাযহাবি মতভেদ উপরে উল্লেখ করা হয়েছে। এই লেখা সাধারণ তথ্যের জন্য, ফতোয়া নয় — নির্দিষ্ট মাসয়ালায় বিশ্বস্ত আলেমের পরামর্শ নিন।</em></p>\n", "cover_image": "blogs/uploads/129-mrito-doa-cover.webp", "cover_alt": "মৃতের জন্য দোয়া গাইডের কভার", "cat": "islamic-masala", "status": "published", "featured": 0, "meta_title": "মৃত ব্যক্তির জন্য দোয়া ও ইসালে সওয়াব | Repdoc", "meta_desc": "মৃতের জন্য দোয়া-ইস্তিগফার, সদকা, সদকায়ে জারিয়া, কবর জিয়ারত ও কুরআন খতমের সওয়াব নিয়ে মতভেদসহ কুরআন-হাদিসের রেফারেন্স জানুন।", "official_topic": "islamic", "related_tool_label": "", "related_tool_url": "", "tags": "মৃতের জন্য দোয়া, ইসালে সওয়াব, সদকায়ে জারিয়া, কবর জিয়ারত, কুরআন খতম", "related": ["janajar-namajer-niyom-doa-guide", "kobor-jiarot-doa-masala", "akika-korbani-nam-rakhar-niyom-masala"]}]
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
