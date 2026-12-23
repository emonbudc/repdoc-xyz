<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 21:00 youtube bangla subtitle 2026-12-23. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1223-slot21') { http_response_code(404); exit('Not found'); }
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
[{"slug": "youtube-bangla-subtitle-jog-korar-niyom", "title": "YouTube ভিডিওতে বাংলা সাবটাইটেল যোগ করার নিয়ম", "excerpt": "YouTube Studio থেকে নিজের ভিডিওতে বাংলা সাবটাইটেল যোগের ধাপ: নিজে টাইপ, .srt ফাইল আপলোড, Auto-sync ও অটো-ক্যাপশন সম্পাদনা — অফিসিয়াল YouTube Help অনুযায়ী।", "content_html": "<p>নিজের YouTube ভিডিওতে <strong>বাংলা সাবটাইটেল</strong> যোগ করলে শব্দ বন্ধ করে দেখা দর্শক, শ্রবণপ্রতিবন্ধী দর্শক এবং বাংলা বুঝতে চাওয়া অন্য ভাষার দর্শক — সবার জন্যই ভিডিওটি সহজ হয়। YouTube Studio থেকে তিনভাবে সাবটাইটেল দেওয়া যায়: নিজে টাইপ করে, সাবটাইটেল ফাইল আপলোড করে, অথবা অটো-ক্যাপশন সম্পাদনা করে। এই গাইডে অফিসিয়াল YouTube Help অনুযায়ী প্রতিটি পদ্ধতির ধাপ সাজানো হয়েছে।</p>\n<h2>এক নজরে</h2>\n<ul>\n<li><strong>কোথা থেকে:</strong> YouTube Studio-র বাম মেনুর <strong>Subtitles</strong> অংশ থেকে; আপলোডের সময়ও সাবটাইটেল যোগ করা যায়।</li>\n<li><strong>পদ্ধতি:</strong> Type manually (নিজে টাইপ), Upload file (.srt ইত্যাদি ফাইল), Auto-sync (ট্রান্সক্রিপ্ট থেকে সময় মেলানো)।</li>\n<li><strong>অটো-ক্যাপশন:</strong> YouTube-এর স্বয়ংক্রিয় ক্যাপশন শুধু ভিডিওর ডিফল্ট ভাষায় হয়; বাংলা স্বয়ংক্রিয় বক্তৃতা-শনাক্তকরণের (ASR) সমর্থিত ভাষার তালিকায় আছে, তবে সব ভিডিওতে অটো-ক্যাপশন তৈরি নাও হতে পারে।</li>\n<li><strong>কার ভিডিওতে:</strong> শুধু নিজের চ্যানেলের ভিডিওতে; অন্যের ভিডিওতে আপনি সাবটাইটেল যোগ করতে পারবেন না।</li>\n</ul>\n<h2>YouTube Studio-তে বাংলা সাবটাইটেল যোগের ধাপ</h2>\n<ol>\n<li>কম্পিউটারে <strong>YouTube Studio</strong>-তে সাইন ইন করুন।</li>\n<li>বাম পাশের মেনু থেকে <strong>Subtitles</strong> নির্বাচন করুন।</li>\n<li>যে ভিডিওতে সাবটাইটেল দিতে চান, সেটি বেছে নিন।</li>\n<li><strong>ADD LANGUAGE</strong> চেপে ভাষা হিসেবে <strong>Bengali (বাংলা)</strong> নির্বাচন করুন।</li>\n<li>“Subtitles” কলামের নিচে <strong>ADD</strong> চাপুন।</li>\n<li>এরপর পছন্দের পদ্ধতি বেছে নিন — ফাইল আপলোড, Auto-sync বা নিজে টাইপ।</li>\n</ol>\n<p>নতুন ভিডিও আপলোডের সময়ও এই কাজ করা যায় — আপলোড প্রক্রিয়ার ধাপে সাবটাইটেল যোগের অপশন থাকে।</p>\n<h2>পদ্ধতি ১: নিজে টাইপ করে (Type manually)</h2>\n<ol>\n<li><strong>Type manually</strong> নির্বাচন করুন।</li>\n<li>ভিডিও চালিয়ে কথা শুনে শুনে লাইন টাইপ বা পেস্ট করুন; টাইপের সময় ভিডিও থামানোও যায়। সময় (timing) স্বয়ংক্রিয়ভাবে বসে।</li>\n<li>প্রয়োজনে <code>[হাততালি]</code> বা <code>[গান]</code>-এর মতো শব্দের বর্ণনাও লিখুন, যাতে দর্শক বুঝতে পারেন পর্দার বাইরে কী হচ্ছে।</li>\n<li>শেষ হলে <strong>PUBLISH</strong> চাপুন।</li>\n</ol>\n<h2>পদ্ধতি ২: সাবটাইটেল ফাইল আপলোড</h2>\n<ol>\n<li><strong>Upload file</strong> নির্বাচন করুন।</li>\n<li>ফাইলে সময় দেওয়া আছে কি না অনুযায়ী <strong>With timing</strong> বা <strong>Without timing</strong> বেছে <strong>Continue</strong> চাপুন।</li>\n<li>ফাইলটি বেছে আপলোড করে <strong>Save</strong> করুন।</li>\n</ol>\n<p>নতুনদের জন্য YouTube <strong>SubRip (.srt)</strong> বা <strong>SubViewer (.sbv)</strong> ফরম্যাট সুপারিশ করে — দুটোতেই শুধু মৌলিক সময়ের তথ্য লাগে এবং সাধারণ টেক্সট এডিটরেই সম্পাদনা করা যায়। মনে রাখুন: .srt/.sbv ফাইল হতে হবে <strong>plain UTF-8</strong> এনকোডিংয়ে এবং এতে স্টাইল/মার্কআপ কাজ করে না — বাংলা লেখা ঠিকমতো দেখাতে ফাইল সেভের সময় UTF-8 বেছে নিন।</p>\n<h2>পদ্ধতি ৩: Auto-sync ও অটো-ক্যাপশন সম্পাদনা</h2>\n<p><strong>Auto-sync:</strong> ভিডিওর পুরো লেখা (ট্রান্সক্রিপ্ট) লিখে বা ফাইল আপলোড করে দিলে YouTube নিজে সময় মিলিয়ে দেয়। শর্ত হলো — ট্রান্সক্রিপ্টের ভাষা হতে হবে ভিডিওতে বলা ভাষার সঙ্গে একই এবং বক্তৃতা-শনাক্তকরণে সমর্থিত। এক ঘণ্টার বেশি লম্বা ভিডিও বা খারাপ শব্দের ভিডিওর জন্য এই পদ্ধতি সুপারিশ করা হয় না। সময় মেলাতে কয়েক মিনিট লাগতে পারে; তৈরি হলে সাবটাইটেল নিজে থেকেই প্রকাশিত হয়।</p>\n<p><strong>অটো-ক্যাপশন সম্পাদনা:</strong> ভিডিওতে স্বয়ংক্রিয় ক্যাপশন তৈরি হয়ে থাকলে ভুল শব্দ ঠিক করা যায় — Studio-র Subtitles অংশে ভিডিও বেছে ভাষার পাশে <strong>Edit</strong> চাপুন, অটো-ক্যাপশনের ক্ষেত্রে <strong>Duplicate and edit</strong> বেছে <strong>Continue</strong> করুন, লাইন ধরে লেখা ঠিক করে <strong>Publish</strong> করুন। এতে সংশোধিত লেখাসহ নতুন ক্যাপশন ট্র্যাক তৈরি হয়। সময় বদলাতে চাইলে ক্যাপশন এডিটরে টাইমস্ট্যাম্প বাক্স সম্পাদনা করা যায়, অথবা সাবটাইটেল ফাইল ডাউনলোড করে ঠিক করে আবার আপলোড করা যায়।</p>\n<h2>মোবাইল থেকে করা যাবে কি</h2>\n<p>সাবটাইটেলের পূর্ণ এডিটর মূলত কম্পিউটারের YouTube Studio-তে পাওয়া যায়। মোবাইলের YouTube Studio অ্যাপে সব সাবটাইটেল অপশন নাও থাকতে পারে — তাই নির্ভরযোগ্যভাবে কাজটি করতে কম্পিউটার ব্যবহার করুন, অথবা মোবাইল ব্রাউজারে Studio খুলে ডেস্কটপ মোড চেষ্টা করে দেখুন (ছোট পর্দায় লাইন ধরে সম্পাদনা কষ্টকর হতে পারে)। অ্যাপ ও ইন্টারফেস সময়ে সময়ে বদলায়, তাই নিজের ডিভাইসে অপশন মিলিয়ে নিন।</p>\n<h2>কপিরাইট ও সতর্কতা</h2>\n<ul>\n<li>অন্যের ভিডিওর স্ক্রিপ্ট/অনুবাদ অনুমতি ছাড়া নিজের ভিডিওতে ব্যবহার করবেন না; নিজের তৈরি বা অনুমতি পাওয়া লেখাই সাবটাইটেলে দিন।</li>\n<li>অটো-ক্যাপশনে নাম, সংখ্যা ও প্রযুক্তিগত শব্দে ভুল থাকতে পারে — প্রকাশের আগে পুরোটা পড়ে ঠিক করুন, বিশেষ করে টাকা, তারিখ বা নির্দেশনার লাইনে।</li>\n<li>ভিডিওর ডিফল্ট ভাষা ঠিকমতো সেট করা না থাকলে অটো-ক্যাপশন ভুল ভাষায় তৈরি হতে পারে বা নাও হতে পারে।</li>\n<li>সাবটাইটেল প্রকাশের পর নিজের ভিডিও চালিয়ে CC বাটন চেপে বাংলা ট্র্যাকটি দেখা যাচ্ছে কি না যাচাই করুন।</li>\n</ul>\n<p>চ্যানেল খোলা ও ভিডিও আপলোডের পুরো নিয়ম দেখুন <a href=\"/blogs/youtube-channel-khola-video-upload-niyom/\">YouTube চ্যানেল খোলা ও ভিডিও আপলোডের নিয়ম</a> গাইডে; মোবাইলে ভিডিও এডিটের জন্য দেখুন <a href=\"/blogs/capcut-mobile-video-edit-tutorial/\">CapCut মোবাইল ভিডিও এডিট টিউটোরিয়াল</a>।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. YouTube ভিডিওতে বাংলা সাবটাইটেল কীভাবে যোগ করব?</summary><p>YouTube Studio-তে সাইন ইন করে বাম মেনুর Subtitles অংশে যান, ভিডিও বেছে ADD LANGUAGE থেকে Bengali নির্বাচন করুন, তারপর Subtitles-এর নিচে ADD চেপে টাইপ, ফাইল আপলোড বা Auto-sync — যেকোনো পদ্ধতিতে সাবটাইটেল দিন। আপলোডের সময়ও যোগ করা যায়।</p></details>\n<details><summary>২. বাংলা অটো-ক্যাপশন কি নিজে থেকেই তৈরি হয়?</summary><p>বাংলা YouTube-এর স্বয়ংক্রিয় বক্তৃতা-শনাক্তকরণের সমর্থিত ভাষার তালিকায় আছে, তবে অটো-ক্যাপশন সব ভিডিওতে তৈরি হয় না এবং তা শুধু ভিডিওর ডিফল্ট ভাষায় হয়। তৈরি হলে ভুল ঠিক করে Publish করা যায়; না হলে নিজে টাইপ বা ফাইল আপলোড করতে হবে।</p></details>\n<details><summary>৩. কোন ফরম্যাটের সাবটাইটেল ফাইল আপলোড করা যায়?</summary><p>নতুনদের জন্য SubRip (.srt) বা SubViewer (.sbv) সুপারিশ করা হয়। ফাইল plain UTF-8 এনকোডিংয়ে হতে হবে এবং এতে স্টাইল মার্কআপ কাজ করে না। এছাড়া .vtt, .ttml-সহ আরও ফরম্যাট সমর্থিত।</p></details>\n<details><summary>৪. মোবাইল থেকে সাবটাইটেল যোগ করা যায় কি?</summary><p>পূর্ণ সাবটাইটেল এডিটর মূলত কম্পিউটারের YouTube Studio-তে থাকে; মোবাইল অ্যাপে সব অপশন নাও থাকতে পারে। কম্পিউটার ব্যবহার করাই নির্ভরযোগ্য, অথবা মোবাইল ব্রাউজারে ডেস্কটপ মোড চেষ্টা করে দেখতে পারেন।</p></details>\n<details><summary>৫. অটো-ক্যাপশনের ভুল শব্দ কীভাবে ঠিক করব?</summary><p>Studio-র Subtitles অংশে ভিডিও বেছে ভাষার পাশে Edit চাপুন, অটো-ক্যাপশনে Duplicate and edit বেছে Continue করুন, লাইন ধরে লেখা ও প্রয়োজনে টাইমস্ট্যাম্প ঠিক করে Publish করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/youtube-channel-khola-video-upload-niyom/\">YouTube চ্যানেল খোলা ও ভিডিও আপলোডের নিয়ম</a></li><li><a href=\"/blogs/capcut-mobile-video-edit-tutorial/\">CapCut মোবাইল ভিডিও এডিট টিউটোরিয়াল</a></li><li><a href=\"/blogs/facebook-reel-copyright-claim-somadhan/\">Facebook রিলে কপিরাইট ক্লেইম এলে সমাধান</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: YouTube Help — <a href=\"https://support.google.com/youtube/answer/2734796\">Add subtitles &amp; captions</a>, <a href=\"https://support.google.com/youtube/answer/2734705\">Edit or remove captions</a>, <a href=\"https://support.google.com/youtube/answer/2734698\">Supported subtitle and closed caption files</a> ও <a href=\"https://support.google.com/youtube/answer/7296221\">Translation &amp; transcription glossary</a> (ASR সমর্থিত ভাষা); ২৩ ডিসেম্বর ২০২৬ তারিখে যাচাই করা। ইন্টারফেস ও অপশন সময়ে সময়ে বদলাতে পারে — নিজের Studio-তে মিলিয়ে নিন।</em></p>\n", "cover_image": "blogs/uploads/148-youtube-bangla-subtitle-cover.webp", "cover_alt": "YouTube বাংলা সাবটাইটেল গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "YouTube ভিডিওতে বাংলা সাবটাইটেল যোগ করার নিয়ম | Repdoc", "meta_desc": "YouTube Studio-তে বাংলা সাবটাইটেল যোগের ধাপ জানুন: Type manually, .srt ফাইল আপলোড, Auto-sync, অটো-ক্যাপশন সম্পাদনা ও মোবাইলের সীমাবদ্ধতা।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "YouTube সাবটাইটেল, বাংলা সাবটাইটেল, YouTube Studio, অটো ক্যাপশন, SRT", "related": ["youtube-channel-khola-video-upload-niyom", "capcut-mobile-video-edit-tutorial", "facebook-reel-copyright-claim-somadhan"]}]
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
