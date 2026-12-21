<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 23:00 ssc form fillup 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot23') { http_response_code(404); exit('Not found'); }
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
[{"slug": "ssc-porikkha-form-fillup-niyom", "title": "এসএসসি পরীক্ষার ফরম পূরণের নিয়ম, ফি ও তথ্য যাচাই", "excerpt": "এসএসসি ফরম পূরণ প্রতিষ্ঠানের মাধ্যমে কীভাবে হয়, ২০২৭-এর বর্ধিত সময়সূচি ও বিভাগভিত্তিক ফি, তথ্য যাচাই, ভুল সংশোধন এবং সময়সীমা মিস হলে করণীয়।", "content_html": "<p>এসএসসি পরীক্ষায় বসার আগে সবচেয়ে জরুরি ধাপ হলো <strong>ফরম পূরণ</strong> — আর এটি শিক্ষার্থী নিজে অনলাইনে করেন না, <strong>নিজের শিক্ষাপ্রতিষ্ঠানের মাধ্যমে</strong> বোর্ডের অনলাইন সিস্টেমে সম্পন্ন হয়। <strong>এসএসসি ২০২৭-এর ক্ষেত্রে বর্ধিত সময়সীমাও ইতিমধ্যে শেষ</strong>: ঢাকা শিক্ষা বোর্ডের ২৩ নভেম্বর ২০২৬-এর বিজ্ঞপ্তি অনুযায়ী বিলম্ব ফি ছাড়া ফরম পূরণের শেষ তারিখ ছিল ২৮ নভেম্বর, আর পরীক্ষার্থীপ্রতি ১০০ টাকা বিলম্ব ফিসহ শেষ তারিখ ছিল <strong>৫ ডিসেম্বর ২০২৬</strong> (ফি জমার শেষ দিন ৬ ডিসেম্বর)। তাই এখন করণীয় দুটি — ফরম পূরণ সম্পন্ন হয়েছে কি না ও তথ্য ঠিক আছে কি না <strong>স্কুল থেকে নিশ্চিত হওয়া</strong>, আর পরের ধাপের (প্রবেশপত্র) প্রস্তুতি। এই গাইডে <strong>ফরম পূরণের পুরো নিয়ম, ফি, তথ্য যাচাই, ভুল হলে করণীয় এবং সময়সীমা মিস হলে কী হবে</strong> সাজানো হয়েছে। ছবির সাইজ ঠিক করতে কাজে লাগবে: <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a>।</p>\n<h2>ফরম পূরণ কখন ও কীভাবে হয়</h2>\n<ul>\n<li><strong>নির্বাচনি (টেস্ট) পরীক্ষার পর:</strong> স্কুলের টেস্ট পরীক্ষায় উত্তীর্ণ শিক্ষার্থীদের <strong>সম্ভাব্য তালিকা</strong> বোর্ডের ওয়েবসাইটে প্রকাশিত হয়; সেই তালিকা অনুযায়ীই ফরম পূরণ শুরু হয়। এসএসসি ২০২৭-এ সম্ভাব্য তালিকা প্রকাশের তারিখ ছিল ১৫ নভেম্বর ২০২৬।</li>\n<li><strong>প্রতিষ্ঠানের মাধ্যমে অনলাইনে:</strong> স্কুল কর্তৃপক্ষ বোর্ডের সিস্টেমে শিক্ষার্থীর তথ্য (নাম, জন্মতারিখ, বিভাগ, বিষয়, ছবি) যাচাই করে ফরম পূরণ সম্পন্ন করে। শিক্ষার্থী/অভিভাবকের কাজ হলো স্কুলের নির্দেশনা অনুযায়ী ফি জমা দেওয়া ও তথ্য মিলিয়ে দেখা।</li>\n<li><strong>বোর্ডভেদে আলাদা বিজ্ঞপ্তি:</strong> প্রতিটি শিক্ষা বোর্ড নিজ নিজ বিজ্ঞপ্তিতে তারিখ ও ফি ঘোষণা করে; সময়সূচি সাধারণত কাছাকাছি হলেও চূড়ান্ত তারিখ নিজের বোর্ডের ওয়েবসাইট/স্কুল থেকে মিলিয়ে নেওয়াই নিরাপদ।</li>\n</ul>\n<h2>এসএসসি ২০২৭-এর সময়সূচি (ঢাকা বোর্ড, বর্ধিত)</h2>\n<ul>\n<li>বিলম্ব ফি ছাড়া অনলাইনে ফরম পূরণ: <strong>১৬–২৮ নভেম্বর ২০২৬</strong> (প্রথমে শেষ তারিখ ছিল ২৩ নভেম্বর, পরে বাড়ানো হয়); ফি জমার শেষ দিন ২৯ নভেম্বর।</li>\n<li>পরীক্ষার্থীপ্রতি <strong>১০০ টাকা বিলম্ব ফিসহ</strong> ফরম পূরণ: <strong>৩০ নভেম্বর–৫ ডিসেম্বর ২০২৬</strong>; ফি জমার শেষ দিন ৬ ডিসেম্বর।</li>\n<li>অর্থাৎ এই লেখা প্রকাশের সময় (ডিসেম্বর ২০২৬) এসএসসি ২০২৭-এর ফরম পূরণের নির্ধারিত সময় শেষ। বোর্ড নতুন করে সময় বাড়ালে তা বোর্ডের ওয়েবসাইট ও স্কুলের মাধ্যমে জানানো হবে — গুজব বা অজানা পেজের তথ্যে ভরসা করবেন না।</li>\n</ul>\n<h2>ফি কত (এসএসসি ২০২৭-এর বিজ্ঞপ্তি অনুযায়ী)</h2>\n<ul>\n<li><strong>বিজ্ঞান বিভাগ:</strong> মোট প্রায় <strong>২,৪৩৫ টাকা</strong> (বোর্ড ফি ও ব্যবহারিকসহ কেন্দ্র ফি মিলিয়ে)।</li>\n<li><strong>মানবিক ও ব্যবসায় শিক্ষা বিভাগ:</strong> মোট প্রায় <strong>২,৩১৫ টাকা</strong>।</li>\n<li>পরীক্ষার ফি ছাড়াও বেতন ও সেশন চার্জ পরিশোধের নির্দেশনা ছিল; বিজ্ঞপ্তিতে বলা হয়েছিল বেতন/সেশন চার্জ <strong>২৪ মাসের বেশি নেওয়া যাবে না</strong>। স্কুল এর বেশি দাবি করলে রসিদসহ বোর্ড/শিক্ষা অফিসে অভিযোগ করা যায়।</li>\n<li>ফি ও তারিখ প্রতি বছর বিজ্ঞপ্তি অনুযায়ী বদলায় — পরের বছরের পরীক্ষার্থীদের জন্য এই সংখ্যাগুলো হুবহু প্রযোজ্য নাও হতে পারে; নিজের বছরের বিজ্ঞপ্তিই চূড়ান্ত।</li>\n</ul>\n<h2>তথ্য যাচাই — এখনই যা মিলিয়ে দেখবেন</h2>\n<ol>\n<li><strong>নামের বানান:</strong> বাংলা ও ইংরেজি বানান জন্মনিবন্ধন/রেজিস্ট্রেশন কার্ডের সঙ্গে হুবহু মিলছে কি না। সনদে এই বানানই ছাপা হবে।</li>\n<li><strong>জন্মতারিখ ও পিতা-মাতার নাম:</strong> রেজিস্ট্রেশন কার্ডের তথ্যের সঙ্গে মিলিয়ে দেখুন।</li>\n<li><strong>বিভাগ ও বিষয়:</strong> চতুর্থ বিষয়সহ সব বিষয় ঠিকঠাক বসেছে কি না — ভুল বিষয় বসলে পরীক্ষার হলে বড় সমস্যা হয়।</li>\n<li><strong>ছবি:</strong> নিজের সাম্প্রতিক ছবি বসেছে কি না; অন্যের ছবি বা অস্পষ্ট ছবি হলে স্কুলকে এখনই জানান।</li>\n<li><strong>ফি জমার রসিদ:</strong> ফি জমা দেওয়ার রসিদ/প্রমাণ সংরক্ষণ করুন — ফরম পূরণ সম্পন্ন হওয়ার প্রমাণ হিসেবে স্কুল থেকে নিশ্চিতকরণ নিন।</li>\n</ol>\n<h2>তথ্যে ভুল থাকলে করণীয়</h2>\n<ul>\n<li>ভুল ধরা পড়লে <strong>প্রথমে স্কুল কর্তৃপক্ষকে</strong> লিখিতভাবে জানান; সংশোধনের আবেদন সাধারণত প্রতিষ্ঠানের মাধ্যমেই বোর্ডে যায়।</li>\n<li>নাম/জন্মতারিখের মতো মৌলিক তথ্য সংশোধনে বোর্ডের নির্ধারিত প্রক্রিয়া ও প্রমাণক (জন্মনিবন্ধন ইত্যাদি) লাগতে পারে এবং সময় লাগতে পারে — তাই প্রবেশপত্র আসার আগেই জানানো জরুরি।</li>\n<li>প্রবেশপত্র হাতে পেলে আবার সব তথ্য মিলিয়ে দেখুন; ভুল থাকলে পরীক্ষা শুরুর আগেই স্কুল/বোর্ডে যোগাযোগ করুন, পরীক্ষার হলে গিয়ে সংশোধন হয় না।</li>\n</ul>\n<h2>সময়সীমা মিস হয়ে গেলে</h2>\n<ul>\n<li>নির্ধারিত (বর্ধিত) সময়ের মধ্যে ফরম পূরণ না হলে সাধারণ নিয়মে ওই বছরের পরীক্ষায় অংশ নেওয়া যায় না।</li>\n<li>তবু <strong>স্কুলের প্রধান শিক্ষক ও বোর্ডের পরীক্ষা নিয়ন্ত্রকের দপ্তরে</strong> সরাসরি যোগাযোগ করে দেখুন কোনো বিশেষ সুযোগ/নির্দেশনা আছে কি না — তবে সুযোগ মিলবেই এমন নিশ্চয়তা নেই, আর কেউ টাকার বিনিময়ে ফরম পূরণ করে দেওয়ার প্রতিশ্রুতি দিলে তা প্রতারণা ধরে নিন।</li>\n<li>সুযোগ না মিললে পরের বছরের পরীক্ষার জন্য রেজিস্ট্রেশন/তথ্য ঠিক রেখে প্রস্তুতি চালিয়ে যান; স্কুল থেকে লিখিতভাবে জেনে নিন কী কী করতে হবে।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. এসএসসি ২০২৭-এর ফরম পূরণের শেষ তারিখ কবে ছিল?</summary><p>ঢাকা বোর্ডের বর্ধিত বিজ্ঞপ্তি অনুযায়ী বিলম্ব ফি ছাড়া ২৮ নভেম্বর ২০২৬ এবং পরীক্ষার্থীপ্রতি ১০০ টাকা বিলম্ব ফিসহ ৫ ডিসেম্বর ২০২৬ পর্যন্ত ফরম পূরণ করা গেছে; ফি জমার শেষ দিন ছিল ৬ ডিসেম্বর। অন্য বোর্ডের তারিখ তাদের নিজ নিজ বিজ্ঞপ্তি অনুযায়ী।</p></details>\n<details><summary>২. ফরম পূরণ কি শিক্ষার্থী নিজে অনলাইনে করতে পারে?</summary><p>না। ফরম পূরণ শিক্ষাপ্রতিষ্ঠানের মাধ্যমে বোর্ডের অনলাইন সিস্টেমে সম্পন্ন হয়। শিক্ষার্থী/অভিভাবক স্কুলের নির্দেশনা অনুযায়ী ফি জমা দেন ও তথ্য যাচাই করেন।</p></details>\n<details><summary>৩. এসএসসি ফরম পূরণের ফি কত?</summary><p>এসএসসি ২০২৭-এর বিজ্ঞপ্তি অনুযায়ী বিজ্ঞান বিভাগে মোট প্রায় ২,৪৩৫ টাকা এবং মানবিক/ব্যবসায় শিক্ষা বিভাগে প্রায় ২,৩১৫ টাকা। ফি প্রতি বছর বিজ্ঞপ্তি অনুযায়ী বদলাতে পারে।</p></details>\n<details><summary>৪. ফরমে নামের বানান ভুল হলে কী করব?</summary><p>সঙ্গে সঙ্গে স্কুল কর্তৃপক্ষকে লিখিতভাবে জানান; সংশোধনের আবেদন প্রতিষ্ঠানের মাধ্যমে বোর্ডে যায়। প্রবেশপত্র আসার আগেই জানালে সংশোধন সহজ হয়।</p></details>\n<details><summary>৫. ফরম পূরণ মিস হয়ে গেলে কি পরীক্ষা দেওয়া যাবে?</summary><p>সাধারণ নিয়মে না। তবু স্কুল ও বোর্ডের পরীক্ষা নিয়ন্ত্রকের দপ্তরে সরাসরি যোগাযোগ করে বিশেষ কোনো নির্দেশনা আছে কি না জেনে নিন; টাকার বিনিময়ে ফরম পূরণের প্রতিশ্রুতি দিলে তা প্রতারণা।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/school-bhorti-lottery-folafol-jachai-niyom/\">স্কুল ভর্তি লটারির ফলাফল যাচাইয়ের নিয়ম</a></li><li><a href=\"/blogs/shostho-dadosh-upobritti-abedon-niyom/\">ষষ্ঠ–দ্বাদশ উপবৃত্তির আবেদনের নিয়ম</a></li><li><a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: ঢাকা মাধ্যমিক ও উচ্চমাধ্যমিক শিক্ষা বোর্ডের এসএসসি ২০২৭ ফরম পূরণের বিজ্ঞপ্তি (১৭ অক্টোবর ২০২৬) ও সময় বর্ধিতকরণের বিজ্ঞপ্তি (২৩ নভেম্বর ২০২৬, পরীক্ষা নিয়ন্ত্রক স্বাক্ষরিত) — <a href=\"https://dhakaeducationboard.gov.bd/\">ঢাকা শিক্ষা বোর্ডের অফিসিয়াল ওয়েবসাইট</a>; যাচাই করা হয়েছে ২১ ডিসেম্বর ২০২৬। অন্য বোর্ডের তারিখ/ফি তাদের নিজ নিজ বিজ্ঞপ্তি অনুযায়ী ভিন্ন হতে পারে — নিজের বোর্ড ও স্কুলের নির্দেশনাই চূড়ান্ত।</em></p>", "cover_image": "blogs/uploads/116-ssc-form-cover.webp", "cover_alt": "এসএসসি পরীক্ষার ফরম পূরণের নিয়ম গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "এসএসসি ফরম পূরণের নিয়ম ও ফি | Repdoc", "meta_desc": "এসএসসি পরীক্ষার ফরম পূরণের নিয়ম: প্রতিষ্ঠানের মাধ্যমে অনলাইন প্রক্রিয়া, ২০২৭-এর সময়সূচি ও ফি, তথ্য যাচাই, ভুল সংশোধন ও সময়সীমা মিস হলে করণীয়।", "official_topic": "shikkha", "related_tool_label": "", "related_tool_url": "", "tags": "এসএসসি, ফরম পূরণ, শিক্ষা বোর্ড, প্রবেশপত্র, পরীক্ষা", "related": ["school-bhorti-lottery-folafol-jachai-niyom", "shostho-dadosh-upobritti-abedon-niyom", "chobir-size-komano-kb-niyom"]}]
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
