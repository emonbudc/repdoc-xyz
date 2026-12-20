<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 07:00 nid hariye gele koroniyo 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot07') { http_response_code(404); exit('Not found'); }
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
[{"slug": "nid-hariye-gele-koroniyo-guide", "title": "জাতীয় পরিচয়পত্র (NID) হারিয়ে গেলে করণীয় ও পুনরায় পাওয়ার আবেদন", "excerpt": "NID কার্ড হারিয়ে গেলে অনলাইনে পুনর্মুদ্রণ (রিইস্যু) আবেদনের ধাপ, জিডি লাগবে কি না, সাধারণ ও জরুরি ফি এবং অনুমোদনের পর কপি ডাউনলোডের নিয়ম — ধাপে ধাপে গাইড।", "content_html": "<p>জাতীয় পরিচয়পত্র (NID কার্ড) হারিয়ে গেলে বা নষ্ট হয়ে গেলে নতুন করে ভোটার হওয়ার দরকার নেই — নির্বাচন কমিশনের অনলাইন সেবা পোর্টাল <strong>services.nidw.gov.bd</strong> থেকে ঘরে বসেই <strong>পুনর্মুদ্রণ (রিইস্যু)</strong> আবেদন করা যায়। আবেদন অনুমোদিত হলে মোবাইল বা ইমেইলে বার্তা আসবে, তারপর অনলাইন থেকেই কার্ডের কপি ডাউনলোড করা যাবে — এটি নির্বাচন কমিশনের অফিসিয়াল FAQ-তে বলা আছে। এই গাইডে হারালে প্রথম করণীয়, অনলাইন আবেদনের ধাপ, ফি ও সাধারণ ভুলগুলো সাজানো হয়েছে।</p>\n<h2>হারালে প্রথম করণীয়</h2>\n<ul>\n<li><strong>নম্বরটি সংগ্রহ করুন:</strong> আবেদনে জাতীয় পরিচয়পত্র নম্বর ও জন্মতারিখ লাগবে। পুরনো ফটোকপি, ব্যাংক/সিম নিবন্ধনের কাগজ বা পরিবারের কারো কাছে থাকা কপি থেকে নম্বরটি জোগাড় করুন।</li>\n<li><strong>জিডি বাধ্যতামূলক নয়:</strong> হারানো কার্ড পুনর্মুদ্রণের আবেদনে এখন থানায় সাধারণ ডায়েরি (জিডি) করা বাধ্যতামূলক নয় বলে জানানো হয়েছে। তবে কার্ডটি অপব্যবহারের আশঙ্কা থাকলে নিজের সুরক্ষার জন্য জিডি করে কপি সংরক্ষণ করা ভালো।</li>\n<li><strong>সিম যাচাই করুন:</strong> হারানো কার্ড দিয়ে অন্য কেউ সিম তুলেছে কি না সন্দেহ হলে নিজের এনআইডিতে নিবন্ধিত সিমের তালিকা যাচাই করে নিন।</li>\n</ul>\n<h2>অনলাইনে রিইস্যু আবেদনের ধাপ</h2>\n<ol>\n<li><a href=\"https://services.nidw.gov.bd/nid-pub/\">services.nidw.gov.bd</a> পোর্টালে যান। অ্যাকাউন্ট না থাকলে <strong>রেজিস্টার</strong> করুন — কার্ডের নম্বর, জন্মতারিখ, সচল মোবাইল নম্বর বা ইমেইল লাগবে; মোবাইল/ইমেইলে পাঠানো অ্যাক্টিভেশন কোড দিয়ে যাচাই করতে হবে।</li>\n<li>নিবন্ধনের শেষ ধাপে মোবাইলে <strong>NID Wallet</strong> অ্যাপ ডাউনলোড করে মুখমণ্ডল যাচাই (Face Verification) সম্পন্ন করে প্রোফাইলে লগইন করুন — অফিসিয়াল নির্দেশনায় এভাবেই বলা আছে।</li>\n<li>প্রোফাইল থেকে <strong>হারানো/নষ্ট কার্ড পুনর্মুদ্রণ (রিইস্যু)</strong> অপশন বেছে কারণ উল্লেখ করুন (হারিয়ে গেছে / নষ্ট হয়েছে) এবং সাধারণ বা জরুরি — কোন ধরনের আবেদন করবেন তা নির্বাচন করুন।</li>\n<li>নির্ধারিত ফি পরিশোধ করুন (নিচের ফি অংশ দেখুন)। ফি পরিশোধের আগে কমিশনের ফি হিসাব পেজে নিজের নম্বর দিয়ে সঠিক অঙ্ক যাচাই করে নিন।</li>\n<li>আবেদন জমা দিন এবং আবেদনের অবস্থা প্রোফাইল থেকেই দেখতে পারবেন। অনুমোদিত হলে মোবাইল/ইমেইলে বার্তা আসবে; এরপর অনলাইন থেকে কার্ডের কপি ডাউনলোড করে নিন। স্মার্ট কার্ড সংগ্রহের বিষয়ে বার্তা বা সংশ্লিষ্ট উপজেলা/থানা নির্বাচন অফিসের নির্দেশনা অনুসরণ করুন।</li>\n</ol>\n<h2>ফি কত</h2>\n<p>হারানো কার্ড পুনর্মুদ্রণে ফি দিতে হয় — কতবার কার্ড হারিয়েছেন এবং সাধারণ না জরুরি আবেদন, তার ওপর অঙ্ক নির্ভর করে। নির্বাচন কমিশনের পুনর্নির্ধারিত হার অনুযায়ী (১৫% ভ্যাটসহ) সাধারণ আবেদনে প্রথমবার ১১৫ টাকা, দ্বিতীয়বার ৩৪৫ টাকা, পরবর্তী প্রতিবার ৫৭৫ টাকা; জরুরি আবেদনে যথাক্রমে ৩৪৫, ৫৭৫ ও ১,১৫০ টাকা। ফি-র হার সময়ে সময়ে বদলাতে পারে, তাই পরিশোধের আগে অবশ্যই <a href=\"https://services.nidw.gov.bd/nid-pub/fees\">কমিশনের ফি হিসাব পেজে</a> নিজের জাতীয় পরিচয়পত্র নম্বর দিয়ে হালনাগাদ অঙ্ক যাচাই করুন।</p>\n<h2>যা একসঙ্গে করা যায় না</h2>\n<p>অফিসিয়াল FAQ অনুযায়ী <strong>হারানো কার্ড তোলা ও তথ্য সংশোধনের আবেদন একই সঙ্গে করা যায় না</strong>। কার্ড হারানোর পাশাপাশি নাম/বয়সে ভুল থাকলে আগে হারানো কার্ড পুনর্মুদ্রণের আবেদন সম্পন্ন করুন, তারপর আলাদাভাবে সংশোধনের আবেদন করুন। বয়স সংশোধনের কাগজপত্রের জন্য দেখুন <a href=\"/blogs/nid-boyosh-songshodhon-kagojpotro-guide/\">জাতীয় পরিচয়পত্রে বয়স সংশোধনের প্রয়োজনীয় কাগজপত্র</a>।</p>\n<h2>অনলাইনে না পারলে</h2>\n<p>নিজে অনলাইনে আবেদন করতে অসুবিধা হলে সংশ্লিষ্ট উপজেলা/থানা নির্বাচন অফিসে যোগাযোগ করুন। কার্ড সংগ্রহের ক্ষেত্রেও অফিসিয়াল নির্দেশনা হলো — অনলাইন থেকে ডাউনলোড, অথবা যে এলাকায় ভোটার নিবন্ধন করেছেন সেই এলাকার উপজেলা/থানা নির্বাচন অফিস থেকে সংগ্রহ। এনআইডি সংক্রান্ত সহায়তার জন্য নির্বাচন কমিশনের হেল্পলাইন <strong>১০৫</strong> নম্বরে যোগাযোগ করা যায় (রবিবার–বৃহস্পতিবার, সকাল ৯টা–বিকেল ৫টা)।</p>\n<h2>প্রতারণা থেকে সতর্ক থাকুন</h2>\n<ul>\n<li>নির্বাচন কমিশন বা Repdoc-এর কেউ আপনার মোবাইল ব্যাংকিংয়ের PIN বা OTP চাইবে না — কেউ চাইলে দেবেন না।</li>\n<li>আবেদন শুধু অফিসিয়াল পোর্টাল services.nidw.gov.bd-তেই করুন; একই রকম দেখতে ভুয়া ওয়েবসাইটে নম্বর ও জন্মতারিখ দেবেন না।</li>\n<li>দোকান থেকে আবেদন করালে ফি-র রসিদ/স্ক্রিনশট বুঝে নিন এবং নিজের মোবাইল নম্বরই আবেদনে ব্যবহার করুন, যাতে অনুমোদনের বার্তা আপনার কাছেই আসে।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. NID কার্ড হারিয়ে গেলে কি থানায় জিডি করতেই হবে?</summary><p>পুনর্মুদ্রণ আবেদনের জন্য জিডি এখন বাধ্যতামূলক নয় বলে জানানো হয়েছে। তবে অপব্যবহারের আশঙ্কা থাকলে নিজের সুরক্ষায় জিডি করে কপি রাখা ভালো।</p></details>\n<details><summary>২. হারানো কার্ডের জন্য কোথায় আবেদন করব?</summary><p>নির্বাচন কমিশনের অনলাইন পোর্টাল services.nidw.gov.bd-তে রেজিস্টার করে প্রোফাইল থেকে হারানো/নষ্ট কার্ড পুনর্মুদ্রণের আবেদন করুন। অনুমোদিত হলে মোবাইল/ইমেইলে বার্তা আসবে এবং অনলাইন থেকে কপি ডাউনলোড করা যাবে।</p></details>\n<details><summary>৩. ফি কত লাগবে?</summary><p>সাধারণ আবেদনে ভ্যাটসহ প্রথমবার ১১৫, দ্বিতীয়বার ৩৪৫, পরবর্তী প্রতিবার ৫৭৫ টাকা; জরুরিতে ৩৪৫, ৫৭৫ ও ১,১৫০ টাকা। পরিশোধের আগে কমিশনের ফি হিসাব পেজে নিজের নম্বর দিয়ে যাচাই করুন, হার বদলাতে পারে।</p></details>\n<details><summary>৪. কার্ড হারানোর সঙ্গে তথ্য সংশোধনও করা যাবে কি?</summary><p>না, দুটি একসঙ্গে করা যায় না। আগে হারানো কার্ড পুনর্মুদ্রণ সম্পন্ন করুন, তারপর সংশোধনের আবেদন করুন — অফিসিয়াল FAQ-তে এভাবেই বলা আছে।</p></details>\n<details><summary>৫. অ্যাকাউন্ট খুলতে কী কী লাগবে?</summary><p>কার্ডের নম্বর, জন্মতারিখ, সচল মোবাইল নম্বর বা ইমেইল লাগবে; অ্যাক্টিভেশন কোড যাচাই ও NID Wallet অ্যাপে মুখমণ্ডল যাচাই করে প্রোফাইলে ঢুকতে হবে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/nid-boyosh-songshodhon-kagojpotro-guide/\">জাতীয় পরিচয়পত্রে বয়স সংশোধনের প্রয়োজনীয় কাগজপত্র</a></li><li><a href=\"/blogs/notun-voter-talika-halnagad-smart-card-koroniyo/\">নতুন ভোটার তালিকা হালনাগাদ ও স্মার্ট কার্ড করণীয়</a></li><li><a href=\"/blogs/jonmo-nibondhon-jachai-guide/\">জন্ম নিবন্ধন যাচাই গাইড</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্য যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬ (services.nidw.gov.bd অফিসিয়াল FAQ)। এই লেখা সাধারণ ধারণার জন্য; সর্বশেষ সরকারি নির্দেশনা প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/83-nid-hariye-gele-cover.webp", "cover_alt": "NID হারিয়ে গেলে করণীয় গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "NID হারিয়ে গেলে করণীয়: অনলাইনে পুনর্মুদ্রণ আবেদন ও ফি | Repdoc", "meta_desc": "জাতীয় পরিচয়পত্র হারিয়ে গেলে services.nidw.gov.bd থেকে পুনর্মুদ্রণ আবেদনের ধাপ, জিডি লাগবে কি না, সাধারণ/জরুরি ফি ও কপি ডাউনলোডের নিয়ম জানুন।", "official_topic": "nid", "related_tool_label": "", "related_tool_url": "", "tags": "NID হারিয়ে গেলে, জাতীয় পরিচয়পত্র, রিইস্যু, পুনর্মুদ্রণ, স্মার্ট কার্ড", "related": ["nid-boyosh-songshodhon-kagojpotro-guide", "notun-voter-talika-halnagad-smart-card-koroniyo", "jonmo-nibondhon-jachai-guide"]}]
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
