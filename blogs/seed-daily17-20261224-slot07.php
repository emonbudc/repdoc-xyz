<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 07:00 talak notice sonod 2026-12-24. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1224-slot07') { http_response_code(404); exit('Not found'); }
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
[{"slug": "talak-notice-sonod-tolar-niyom", "title": "তালাক নোটিশ পাঠানো ও তালাক সনদ তোলার নিয়ম", "excerpt": "মুসলিম পারিবারিক আইন অধ্যাদেশের ৭ ধারা অনুযায়ী চেয়ারম্যানের কাছে লিখিত তালাক নোটিশ, স্ত্রীকে কপি, সালিসি পরিষদ, ৯০ দিনে কার্যকর হওয়া এবং নিকাহ রেজিস্ট্রারের কাছে নিবন্ধন ও সনদ তোলার ধাপ।", "content_html": "<p>মুসলিম আইনে স্বামী তালাক উচ্চারণ করলেই আইনত বিবাহ শেষ হয়ে যায় না। <strong>মুসলিম পারিবারিক আইন অধ্যাদেশ, ১৯৬১-এর ৭ ধারা</strong> অনুযায়ী তালাকের পর যত দ্রুত সম্ভব <strong>চেয়ারম্যানের কাছে লিখিত নোটিশ</strong> দিতে হয় এবং স্ত্রীকে তার একটি কপি দিতে হয়। নোটিশ চেয়ারম্যানের কাছে পৌঁছানোর দিন থেকে <strong>৯০ দিন</strong> না পেরোলে তালাক কার্যকর হয় না। এই গাইডে নোটিশ পাঠানোর নিয়ম, সালিসি পরিষদের ধাপ, কার্যকর হওয়ার পর তালাক নিবন্ধন ও সনদ তোলার পথ সাজানো হয়েছে। এটি সাধারণ তথ্য, কোনো নির্দিষ্ট ঘটনার আইনি পরামর্শ নয়।</p>\n<h2>কার কাছে নোটিশ দিতে হয়</h2>\n<ul>\n<li>আইনে <strong>“চেয়ারম্যান”</strong> বলতে ইউনিয়ন পরিষদের চেয়ারম্যান, পৌরসভার চেয়ারম্যান, সিটি কর্পোরেশনের মেয়র/প্রশাসক, অথবা ক্যান্টনমেন্ট এলাকায় সরকার নিযুক্ত ব্যক্তিকে বোঝায় (অধ্যাদেশের ২ ধারা)।</li>\n<li>কোন এলাকার চেয়ারম্যানের কাছে নোটিশ যাবে, তা স্ত্রীর বসবাসের এলাকাসহ ঘটনার বিবরণের ওপর নির্ভর করতে পারে — নোটিশ পাঠানোর আগে সংশ্লিষ্ট ইউনিয়ন পরিষদ/পৌরসভা/সিটি কর্পোরেশন কার্যালয়ে বা একজন আইনজীবীর কাছে যাচাই করে নিন।</li>\n<li>নোটিশ <strong>লিখিত</strong> হতে হবে এবং স্ত্রীকে তার <strong>একটি কপি</strong> সরবরাহ করতে হবে।</li>\n<li>নোটিশ না দিলে শাস্তির বিধান আছে: সর্বোচ্চ <strong>এক বছর বিনাশ্রম কারাদণ্ড, বা সর্বোচ্চ ১০ হাজার টাকা জরিমানা, বা উভয়ই</strong> (৭(২) ধারা)।</li>\n</ul>\n<h2>নোটিশে যা যা রাখা দরকার</h2>\n<p>আইনে নোটিশের নির্দিষ্ট ছক এই ধারায় দেওয়া হয়নি; কার্যালয়ের চাহিদা অনুযায়ী তথ্য বদলাতে পারে। সাধারণত যেসব তথ্য স্পষ্ট থাকা দরকার:</p>\n<ul>\n<li>স্বামী ও স্ত্রীর <strong>পূর্ণ নাম, পিতার নাম ও ঠিকানা</strong> (বর্তমান ও স্থায়ী)।</li>\n<li><strong>বিবাহের তারিখ</strong> এবং থাকলে কাবিননামা/নিকাহ নিবন্ধনের বিবরণ — কপি তুলতে হলে দেখুন: <a href=\"/blogs/bibaho-nibondhon-kabinnama-copy-tolar-niyom/\">বিবাহ নিবন্ধন ও কাবিননামার কপি তোলার নিয়ম</a>।</li>\n<li><strong>তালাক উচ্চারণের তারিখ</strong> ও নোটিশদাতার স্বাক্ষর, মোবাইল নম্বর।</li>\n<li>নোটিশ জমা দেওয়ার <strong>প্রমাণ সংরক্ষণ</strong> করুন — কার্যালয়ের গ্রহণ-স্বীকার/রশিদ, অথবা ডাকযোগে পাঠালে রেজিস্ট্রি ডাকের রশিদ। ৯০ দিনের হিসাব নোটিশ পৌঁছানোর দিন থেকে, তাই এই তারিখটাই সবচেয়ে গুরুত্বপূর্ণ।</li>\n</ul>\n<h2>সালিসি পরিষদ ও মীমাংসার চেষ্টা</h2>\n<ol>\n<li>নোটিশ পাওয়ার <strong>৩০ দিনের মধ্যে</strong> চেয়ারম্যান একটি <strong>সালিসি পরিষদ (Arbitration Council)</strong> গঠন করবেন — চেয়ারম্যান ও দুই পক্ষের একজন করে প্রতিনিধি নিয়ে।</li>\n<li>পরিষদের কাজ দুই পক্ষের মধ্যে <strong>মীমাংসা/পুনর্মিলনের</strong> চেষ্টা করা। ডাক পেলে নির্দিষ্ট তারিখে উপস্থিত থাকুন এবং প্রয়োজনীয় কাগজ সঙ্গে নিন।</li>\n<li>এই সময়ের মধ্যে তালাক <strong>প্রত্যাহার</strong> করা হলে তা কার্যকর হয় না; প্রত্যাহারের পদ্ধতি ও লিখিত প্রমাণের বিষয়ে কার্যালয়/আইনজীবীর পরামর্শ নিন।</li>\n</ol>\n<h2>তালাক কবে কার্যকর হয়</h2>\n<ul>\n<li>আগে প্রত্যাহার না হলে, নোটিশ চেয়ারম্যানের কাছে পৌঁছানোর দিন থেকে <strong>৯০ দিন শেষ না হলে তালাক কার্যকর হয় না</strong> (৭(৩) ধারা)।</li>\n<li>তালাক উচ্চারণের সময় স্ত্রী <strong>গর্ভবতী</strong> থাকলে ৯০ দিন বা গর্ভাবস্থা শেষ হওয়া — <strong>যেটি পরে</strong> — তখন কার্যকর হয় (৭(৫) ধারা)।</li>\n<li>শুধু মুখে বলা, কাগজে সই করা বা কাজীর কাছে যাওয়া দিয়ে এই ৯০ দিনের হিসাব শুরু হয় না — হিসাব শুরু <strong>চেয়ারম্যানের কাছে নোটিশ পৌঁছানো</strong> থেকে।</li>\n</ul>\n<h2>কার্যকর হওয়ার পর: তালাক নিবন্ধন ও সনদ</h2>\n<ol>\n<li>৯০ দিন পেরিয়ে তালাক কার্যকর হলে সংশ্লিষ্ট চেয়ারম্যানের কার্যালয় থেকে <strong>কার্যকর হওয়ার সনদ/প্রত্যয়ন</strong> সংগ্রহের বিষয়ে খোঁজ নিন; আবেদনের ছক ও ফি কার্যালয়ভেদে ভিন্ন হতে পারে, আগে জেনে নিন।</li>\n<li><strong>মুসলিম বিবাহ ও তালাক (নিবন্ধন) আইন, ১৯৭৪-এর ৬ ধারা</strong> অনুযায়ী এলাকার <strong>নিকাহ রেজিস্ট্রার (কাজী)</strong> আবেদনের ভিত্তিতে তালাক নিবন্ধন করতে পারেন; আবেদন সাধারণত যিনি তালাক কার্যকর করেছেন তাঁর মৌখিক আবেদনে হয়।</li>\n<li>স্ত্রীকে ক্ষমতা অর্পণ করা থাকলে (<strong>তালাক-ই-তাফউইজ</strong>) নিবন্ধনের সময় ক্ষমতা অর্পণের নিবন্ধিত দলিল বা বিবাহ নিবন্ধন বইয়ের সত্যায়িত অনুলিপি দেখাতে হয়।</li>\n<li>নিকাহ রেজিস্ট্রার নিবন্ধন করতে অস্বীকার করলে <strong>৩০ দিনের মধ্যে রেজিস্ট্রারের কাছে আপিল</strong> করা যায়; সেই সিদ্ধান্তই চূড়ান্ত (৬(৪) ধারা)।</li>\n<li>সনদ/নকল তোলার সময় সাধারণত লাগতে পারে: নোটিশের কপি ও গ্রহণের প্রমাণ, কাবিননামা, দুই পক্ষের জাতীয় পরিচয়পত্রের কপি, ছবি — কার্যালয়ের চাহিদা অনুযায়ী তালিকা বদলাতে পারে, তাই যাওয়ার আগে ফোনে/সরাসরি জেনে নিন।</li>\n</ol>\n<h2>মোহরানা, ভরণপোষণ ও সন্তান</h2>\n<ul>\n<li>তালাক কার্যকর হলেও <strong>বকেয়া মোহরানা</strong> ও ইদ্দতকালীন <strong>ভরণপোষণের</strong> দাবি আলাদা বিষয়; পরিমাণ কাবিননামা ও ঘটনার ওপর নির্ভর করে — দেখুন: <a href=\"/blogs/mohorana-porishodh-masala-niyom/\">মোহরানা পরিশোধের নিয়ম</a>।</li>\n<li>মোহরানা/ভরণপোষণ/সন্তানের অভিভাবকত্ব নিয়ে বিরোধ হলে <strong>পারিবারিক আদালত</strong> ও আইনজীবীর পথ নিতে হয়; গ্রাম পর্যায়ের বিরোধ নিষ্পত্তি নিয়ে জানতে: <a href=\"/blogs/gram-adalat-obhijog-korar-niyom/\">গ্রাম আদালতে অভিযোগ করার নিয়ম</a>।</li>\n<li>স্ত্রীর পক্ষ থেকে বিবাহ বিচ্ছেদ (খুলা/অর্পিত ক্ষমতা/আদালতের মাধ্যমে) পদ্ধতি আলাদা — নিজের ঘটনা অনুযায়ী আইনজীবীর পরামর্শ ছাড়া সিদ্ধান্ত নেবেন না।</li>\n</ul>\n<h2>সাধারণ ভুল যেগুলো বিপদ ডাকে</h2>\n<ul>\n<li>নোটিশ না দিয়ে শুধু মুখে তালাক বলে <strong>আবার বিয়ে করা</strong> — আগের বিবাহ আইনত বহাল থাকতে পারে।</li>\n<li>৯০ দিন শেষ হওয়ার আগেই তালাক কার্যকর ধরে নেওয়া।</li>\n<li>নোটিশ পাঠিয়ে <strong>রশিদ/প্রমাণ না রাখা</strong>, ফলে পৌঁছানোর তারিখ প্রমাণ করা কঠিন হয়।</li>\n<li>কার্যকর হওয়ার পরও <strong>সনদ/নিবন্ধন না তোলা</strong> — পরে পাসপোর্ট, ব্যাংক, পুনর্বিবাহ বা সন্তানের কাগজে জটিলতা হয়।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. মুখে তিন তালাক বললেই কি বিবাহ শেষ?</summary><p>না। মুসলিম পারিবারিক আইন অধ্যাদেশ, ১৯৬১-এর ৭ ধারা অনুযায়ী চেয়ারম্যানের কাছে লিখিত নোটিশ পৌঁছানোর দিন থেকে ৯০ দিন না পেরোলে (এবং আগে প্রত্যাহার না হলে) তালাক কার্যকর হয় না।</p></details>\n<details><summary>২. নোটিশ কাকে ও কোথায় দিতে হয়?</summary><p>চেয়ারম্যানের কাছে লিখিত নোটিশ দিতে হয় — ইউনিয়ন পরিষদ/পৌরসভার চেয়ারম্যান বা সিটি কর্পোরেশনের মেয়র/প্রশাসক — এবং স্ত্রীকে একটি কপি দিতে হয়। কোন এলাকার কার্যালয়ে যাবে তা ঘটনা অনুযায়ী যাচাই করে নিন।</p></details>\n<details><summary>৩. নোটিশ না দিলে কী হয়?</summary><p>৭(২) ধারা অনুযায়ী সর্বোচ্চ এক বছর বিনাশ্রম কারাদণ্ড, বা সর্বোচ্চ ১০ হাজার টাকা জরিমানা, বা উভয় দণ্ড হতে পারে। পাশাপাশি তালাক কার্যকর হওয়ার হিসাবও শুরু হয় না।</p></details>\n<details><summary>৪. সালিসি পরিষদ কেন ডাকা হয়?</summary><p>নোটিশ পাওয়ার ৩০ দিনের মধ্যে চেয়ারম্যান দুই পক্ষের প্রতিনিধি নিয়ে সালিসি পরিষদ গঠন করেন মীমাংসা/পুনর্মিলনের চেষ্টার জন্য।</p></details>\n<details><summary>৫. তালাক সনদ কোথা থেকে তুলব?</summary><p>৯০ দিন পেরিয়ে কার্যকর হলে সংশ্লিষ্ট চেয়ারম্যানের কার্যালয় থেকে কার্যকর হওয়ার সনদ/প্রত্যয়নের খোঁজ নিন এবং নিকাহ রেজিস্ট্রারের কাছে তালাক নিবন্ধন (১৯৭৪ সালের আইনের ৬ ধারা) সম্পন্ন করুন। ছক, ফি ও কাগজপত্র কার্যালয়ভেদে ভিন্ন হতে পারে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/bibaho-nibondhon-kabinnama-copy-tolar-niyom/\">বিবাহ নিবন্ধন ও কাবিননামার কপি তোলার নিয়ম</a></li><li><a href=\"/blogs/mohorana-porishodh-masala-niyom/\">মোহরানা পরিশোধের নিয়ম</a></li><li><a href=\"/blogs/gram-adalat-obhijog-korar-niyom/\">গ্রাম আদালতে অভিযোগ করার নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: মুসলিম পারিবারিক আইন অধ্যাদেশ, ১৯৬১ (২ ও ৭ ধারা) — bdlaws.minlaw.gov.bd; মুসলিম বিবাহ ও তালাক (নিবন্ধন) আইন, ১৯৭৪ (৬ ধারা) — bdlaws.minlaw.gov.bd; ২৪ ডিসেম্বর ২০২৬ যাচাই করা। এই লেখা সাধারণ তথ্যের জন্য, আইনি পরামর্শ নয় — নিজের ঘটনায় সিদ্ধান্তের আগে আইনজীবী ও সংশ্লিষ্ট কার্যালয়ের পরামর্শ নিন। Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করা যায়; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</em></p>\n", "cover_image": "blogs/uploads/151-talak-notice-sonod-cover.webp", "cover_alt": "তালাক নোটিশ ও সনদ গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "তালাক নোটিশ ও তালাক সনদ তোলার নিয়ম | Repdoc", "meta_desc": "তালাক নোটিশ কাকে দিতে হয়, ৯০ দিনে কবে কার্যকর হয়, সালিসি পরিষদের ধাপ এবং তালাক নিবন্ধন ও সনদ তোলার নিয়ম জানুন আইনের ধারাসহ।", "official_topic": "talak", "related_tool_label": "", "related_tool_url": "", "tags": "তালাক নোটিশ, তালাক সনদ, সালিসি পরিষদ, মুসলিম পারিবারিক আইন, নিকাহ রেজিস্ট্রার", "related": ["bibaho-nibondhon-kabinnama-copy-tolar-niyom", "mohorana-porishodh-masala-niyom", "gram-adalat-obhijog-korar-niyom"]}]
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
