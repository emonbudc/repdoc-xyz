<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 07:00 mrittu nibondhon sonod 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot07') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['sarkari-seba']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category sarkari-seba id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "mrittu-nibondhon-sonod-tolar-niyom", "title": "মৃত্যু নিবন্ধন সনদ তোলার নিয়ম ও প্রয়োজনীয় কাগজপত্র", "excerpt": "মৃত্যুর ৪৫ দিনের মধ্যে নিবন্ধন, BDRIS-এ অনলাইন আবেদনের ধাপ, প্রয়োজনীয় কাগজপত্র, ফি ও সনদে ভুল থাকলে সংশোধনের নিয়ম — ধাপে ধাপে সম্পূর্ণ গাইড।", "content_html": "<p>পরিবারের কেউ মারা গেলে শোকের মধ্যেই ওয়ারিশ সনদ, ব্যাংক হিসাব, জমি নামজারি কিংবা পেনশন-ভাতার কাজে প্রথম যে কাগজটি চাওয়া হয়, তা হলো <strong>মৃত্যু নিবন্ধন সনদ</strong>। জন্ম নিবন্ধনের মতোই মৃত্যু নিবন্ধনও এখন অনলাইনে আবেদন করা যায় BDRIS পোর্টালে, আর সনদ পাওয়া যায় নিজের ইউনিয়ন পরিষদ, পৌরসভা বা সিটি কর্পোরেশন কার্যালয় থেকে। এই গাইডে কোথায় ও কত দিনের মধ্যে নিবন্ধন করতে হয়, কী কী কাগজ লাগে, অনলাইন আবেদনের ধাপ এবং সনদে ভুল থাকলে করণীয় সাজানো হয়েছে।</p>\n<h2>মৃত্যু নিবন্ধন কেন ও কত দিনের মধ্যে</h2>\n<p>জন্ম ও মৃত্যু নিবন্ধন আইন, ২০০৪ অনুযায়ী মৃত্যুর তথ্য <strong>৪৫ দিনের মধ্যে</strong> নিবন্ধকের কাছে দেওয়ার বাধ্যবাধকতা রয়েছে। সময়মতো নিবন্ধন করলে পরে ওয়ারিশ নির্ধারণ, সম্পত্তি বণ্টন, ব্যাংক ও বিমার দাবি, ভাতা বন্ধ বা হস্তান্তরের মতো কাজে ঝামেলা কমে। দেরি হয়ে গেলেও নিবন্ধন করা যায়, তবে তখন অতিরিক্ত কাগজপত্র ও যাচাই লাগতে পারে — তাই যত দ্রুত সম্ভব আবেদন করাই ভালো।</p>\n<h2>কোথায় নিবন্ধন করবেন</h2>\n<ul>\n<li><strong>গ্রামাঞ্চলে:</strong> মৃত ব্যক্তির স্থায়ী ঠিকানার ইউনিয়ন পরিষদ কার্যালয়ে (নিবন্ধক সাধারণত ইউপি সচিব)।</li>\n<li><strong>শহরে:</strong> পৌরসভা বা সিটি কর্পোরেশনের সংশ্লিষ্ট ওয়ার্ড কার্যালয়ে।</li>\n<li><strong>অনলাইনে আবেদন:</strong> BDRIS পোর্টালের মৃত্যু নিবন্ধন অংশে (<a href=\"https://bdris.gov.bd/dr/application\">bdris.gov.bd/dr/application</a>) ফরম পূরণ করে সাবমিট করা যায়; এরপর আবেদনের প্রিন্ট কপি ও কাগজপত্র নিয়ে সংশ্লিষ্ট কার্যালয়ে যেতে হয়।</li>\n</ul>\n<h2>প্রয়োজনীয় কাগজপত্র</h2>\n<p>এলাকা ও পরিস্থিতিভেদে তালিকায় সামান্য ভিন্নতা থাকতে পারে, তবে সাধারণত যেসব কাগজ চাওয়া হয়:</p>\n<ul>\n<li>মৃত ব্যক্তির জাতীয় পরিচয়পত্র বা জন্ম নিবন্ধন সনদের কপি (থাকলে)</li>\n<li>হাসপাতালে মৃত্যু হলে হাসপাতালের মৃত্যু সনদ (Death Certificate); বাড়িতে মৃত্যু হলে চিকিৎসকের সনদ বা স্থানীয় জনপ্রতিনিধির প্রত্যয়ন চাওয়া হতে পারে</li>\n<li>আবেদনকারীর জাতীয় পরিচয়পত্রের কপি ও সচল মোবাইল নম্বর</li>\n<li>মৃত ব্যক্তির পিতা-মাতা ও স্বামী/স্ত্রীর নামসহ সঠিক তথ্য</li>\n</ul>\n<p>কাগজপত্র ও ফি সম্পর্কে রেজিস্ট্রার জেনারেলের কার্যালয়ের অফিসিয়াল নোটিশ রয়েছে — যাওয়ার আগে সেটি ও নিজের কার্যালয়ের তালিকা মিলিয়ে নিন। ফির পরিমাণ নোটিশ ও কার্যালয় অনুযায়ী নির্ধারিত হয়, তাই বাইরের কোনো অঙ্ক ধরে এগোবেন না; রসিদ ছাড়া অতিরিক্ত টাকা দেবেন না।</p>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li>BDRIS পোর্টালে (<a href=\"https://bdris.gov.bd\">bdris.gov.bd</a>) গিয়ে মৃত্যু নিবন্ধনের আবেদন অংশটি বেছে নিন।</li>\n<li>মৃত ব্যক্তির নাম (বাংলা ও ইংরেজি), লিঙ্গ, জন্মতারিখ, মৃত্যুর তারিখ ও স্থান, পিতা-মাতার নাম, স্থায়ী ও বর্তমান ঠিকানা নির্ভুলভাবে বসান। জাতীয় পরিচয়পত্র বা জন্ম নিবন্ধন নম্বর থাকলে তা দিন — নামের বানান সেই কাগজের সঙ্গে মিলিয়ে লিখুন।</li>\n<li>আবেদনকারীর তথ্য ও মোবাইল নম্বর দিয়ে ফরম সাবমিট করুন। সাবমিটের পর একটি আবেদন নম্বরসহ প্রিন্ট কপি পাওয়া যাবে — সেটি সংরক্ষণ করুন।</li>\n<li>প্রিন্ট কপি ও প্রয়োজনীয় কাগজপত্র নিয়ে সংশ্লিষ্ট ইউনিয়ন পরিষদ/পৌরসভা/সিটি কর্পোরেশন কার্যালয়ে জমা দিন।</li>\n<li>যাচাই শেষে নিবন্ধক সনদ ইস্যু করবেন। সনদ হাতে পেয়ে নাম, তারিখ ও নিবন্ধন নম্বর সঙ্গে সঙ্গে মিলিয়ে দেখুন।</li>\n</ol>\n<h2>সনদে ভুল থাকলে সংশোধন</h2>\n<p>নাম, জন্মতারিখ বা মৃত্যুর তারিখে ভুল থাকলে পরে ওয়ারিশ ও সম্পত্তির কাজে বড় ঝামেলা হয়। ভুল ধরা পড়লে প্রমাণক কাগজসহ (জাতীয় পরিচয়পত্র, হাসপাতালের সনদ ইত্যাদি) যে কার্যালয় থেকে সনদ নিয়েছেন সেখানেই সংশোধনের আবেদন করুন। কোন ভুল কোন পর্যায়ে সংশোধন হয়, তা কার্যালয় থেকে জেনে নিন — নিজে থেকে সনদে কোনো কাটাছেঁড়া করবেন না।</p>\n<h2>সতর্কতা</h2>\n<ul>\n<li>শুধু অফিসিয়াল পোর্টাল (bdris.gov.bd) ও রেজিস্ট্রার জেনারেলের কার্যালয়ের ওয়েবসাইট (orgbdr.gov.bd) ব্যবহার করুন; অজানা লিংক বা দালালের মাধ্যমে আবেদন করতে যাবেন না।</li>\n<li>সমস্যা হলে রেজিস্ট্রার জেনারেলের কার্যালয়ের কলসেন্টার <strong>১৬১৫২</strong> নম্বরে যোগাযোগ করা যায়।</li>\n<li>সনদের একাধিক ফটোকপি ও স্ক্যান কপি সংরক্ষণ করুন — ব্যাংক, ভূমি অফিসসহ নানা জায়গায় বারবার লাগবে। ওয়ারিশ সনদের নিয়ম জানতে পড়ুন <a href=\"/blogs/warish-sonod-guide/\">ওয়ারিশ সনদ পাওয়ার নিয়ম</a>, আর জন্ম নিবন্ধনের জন্য দেখুন <a href=\"/blogs/jonmo-nibondhon-abedon-guide/\">জন্ম নিবন্ধন আবেদনের নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. মৃত্যু নিবন্ধন কত দিনের মধ্যে করতে হয়?</summary><p>জন্ম ও মৃত্যু নিবন্ধন আইন, ২০০৪ অনুযায়ী মৃত্যুর ৪৫ দিনের মধ্যে তথ্য দেওয়ার বাধ্যবাধকতা রয়েছে। দেরি হলেও নিবন্ধন করা যায়, তবে অতিরিক্ত কাগজ ও যাচাই লাগতে পারে।</p></details>\n<details><summary>২. মৃত্যু নিবন্ধনের আবেদন কোথায় করব?</summary><p>অনলাইনে BDRIS পোর্টালের bdris.gov.bd/dr/application ঠিকানায় আবেদন করা যায়। এরপর প্রিন্ট কপি ও কাগজপত্র নিয়ে নিজের ইউনিয়ন পরিষদ, পৌরসভা বা সিটি কর্পোরেশন কার্যালয়ে জমা দিতে হয়; সনদ সেখান থেকেই ইস্যু হয়।</p></details>\n<details><summary>৩. মৃত্যু নিবন্ধনে কী কী কাগজ লাগে?</summary><p>সাধারণত মৃত ব্যক্তির জাতীয় পরিচয়পত্র বা জন্ম নিবন্ধনের কপি, হাসপাতালের মৃত্যু সনদ বা চিকিৎসক/জনপ্রতিনিধির প্রত্যয়ন এবং আবেদনকারীর জাতীয় পরিচয়পত্রের কপি চাওয়া হয়। এলাকাভেদে তালিকা ভিন্ন হতে পারে, তাই কার্যালয় থেকে মিলিয়ে নিন।</p></details>\n<details><summary>৪. মৃত্যু নিবন্ধনের ফি কত?</summary><p>ফি রেজিস্ট্রার জেনারেলের কার্যালয়ের নোটিশ ও সংশ্লিষ্ট কার্যালয় অনুযায়ী নির্ধারিত হয়। অফিসিয়াল নোটিশ দেখে ও রসিদ নিয়ে ফি পরিশোধ করুন; রসিদ ছাড়া অতিরিক্ত টাকা দেবেন না।</p></details>\n<details><summary>৫. সনদে নাম বা তারিখ ভুল থাকলে কী করব?</summary><p>প্রমাণক কাগজসহ যে কার্যালয় থেকে সনদ নিয়েছেন সেখানেই সংশোধনের আবেদন করুন। কোন ভুল কোন পর্যায়ে সংশোধন হয় তা কার্যালয় থেকে জেনে নিন এবং সনদে নিজে কাটাছেঁড়া করবেন না।</p></details>\n</div>\n<h2>তথ্যসূত্র</h2>\n<ul>\n<li>রেজিস্ট্রার জেনারেলের কার্যালয়, জন্ম ও মৃত্যু নিবন্ধন (orgbdr.gov.bd) — কাগজপত্র ও ফি-সংক্রান্ত নোটিশ এবং কলসেন্টার ১৬১৫২।</li>\n<li>BDRIS পোর্টাল (bdris.gov.bd) — মৃত্যু নিবন্ধনের অনলাইন আবেদন।</li>\n<li>জন্ম ও মৃত্যু নিবন্ধন আইন, ২০০৪ (bdlaws.minlaw.gov.bd) — ৪৫ দিনের মধ্যে তথ্য দেওয়ার বাধ্যবাধকতা।</li>\n</ul>\n<p><em>নিয়ম, কাগজপত্র ও ফি সময়ে সময়ে বদলাতে পারে। আবেদনের আগে অফিসিয়াল ওয়েবসাইট ও নিজের কার্যালয় থেকে সর্বশেষ নিয়ম মিলিয়ে নিন। এই লেখা সাধারণ ধারণার জন্য।</em></p>\n<h2>সম্পর্কিত গাইড</h2>\n<ul>\n<li><a href=\"/blogs/jonmo-nibondhon-abedon-guide/\">জন্ম নিবন্ধন আবেদনের নিয়ম</a></li>\n<li><a href=\"/blogs/warish-sonod-guide/\">ওয়ারিশ সনদ পাওয়ার নিয়ম</a></li>\n<li><a href=\"/blogs/nagorik-sonod-charitrik-sonod-pawar-niyom/\">নাগরিক ও চারিত্রিক সনদ পাওয়ার নিয়ম</a></li>\n<li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li>\n</ul>\n<p><em>তথ্য যাচাই করা হয়েছে ১৯ ডিসেম্বর ২০২৬।</em></p>", "cover_image": "blogs/uploads/66-mrittu-nibondhon-sonod-cover.webp", "cover_alt": "মৃত্যু নিবন্ধন সনদ গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "মৃত্যু নিবন্ধন সনদ তোলার নিয়ম ও কাগজপত্র | Repdoc", "meta_desc": "মৃত্যু নিবন্ধন কোথায় ও কত দিনে করবেন, BDRIS অনলাইন আবেদনের ধাপ, প্রয়োজনীয় কাগজপত্র আর সনদে ভুল থাকলে করণীয় জানুন।", "official_topic": "death-registration", "related_tool_label": "", "related_tool_url": "", "tags": "মৃত্যু নিবন্ধন, মৃত্যু সনদ, BDRIS, ওয়ারিশ সনদ, ইউনিয়ন পরিষদ", "related": ["jonmo-nibondhon-abedon-guide", "warish-sonod-guide", "nagorik-sonod-charitrik-sonod-pawar-niyom"]}]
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
