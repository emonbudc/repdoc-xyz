<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 09:00 sim nibondhon jachai 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot09') { http_response_code(404); exit('Not found'); }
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
[{"slug": "nijer-name-koyti-sim-nibondhito-jachai", "title": "নিজের নামে কয়টি সিম নিবন্ধিত আছে যাচাই করার নিয়ম (*16001#)", "excerpt": "*16001# ডায়াল করে NID-র শেষ ৪ সংখ্যা দিলেই জানা যায় আপনার নামে কয়টি সিম নিবন্ধিত। অজানা সিম পেলে বাতিলের নিয়ম ও বায়োমেট্রিক সতর্কতাসহ পূর্ণ গাইড।", "content_html": "<p>আপনার জাতীয় পরিচয়পত্র (NID) দিয়ে কয়টি সিম নিবন্ধিত আছে, তা নিজেই যাচাই করা যায় — কাস্টমার কেয়ারে যাওয়া বা ইন্টারনেট ছাড়াই। অজানা সিম আপনার নামে থাকলে সেটি দিয়ে প্রতারণা বা অপরাধ হলে প্রথম প্রশ্ন আসবে আপনার দিকেই, তাই মাঝে মাঝে যাচাই করে নেওয়া জরুরি। এই গাইডে অফিসিয়াল USSD কোডে যাচাইয়ের ধাপ, অজানা সিম পেলে করণীয় এবং বায়োমেট্রিক নিরাপত্তার সতর্কতা সাজানো হয়েছে।</p>\n<h2>USSD কোডে যাচাইয়ের ধাপ</h2>\n<p>বাংলাদেশ টেলিযোগাযোগ নিয়ন্ত্রণ কমিশন (BTRC)-এর অফিসিয়াল NEIR পোর্টালে এই পদ্ধতির নির্দেশনা দেওয়া আছে। সব অপারেটরের জন্য একই কোড:</p>\n<ol>\n<li>আপনার NID দিয়ে নিবন্ধিত যেকোনো একটি সিম থেকে ডায়াল করুন <strong>*16001#</strong>।</li>\n<li>স্ক্রিনে চাইলে আপনার NID নম্বরের <strong>শেষ ৪টি সংখ্যা</strong> লিখে পাঠান (পুরো NID নম্বর নয়)।</li>\n<li>ফিরতি SMS-এ আপনার NID-র বিপরীতে সব অপারেটরে নিবন্ধিত মোবাইল নম্বরগুলোর তথ্য পাবেন।</li>\n</ol>\n<p>খেয়াল রাখুন: ডায়ালটি করতে হবে নিজের নামে নিবন্ধিত সিম থেকেই, কারণ সিস্টেম সিমের মালিকের NID-র সঙ্গে আপনার দেওয়া শেষ ৪ সংখ্যা মিলিয়ে দেখে। পরিবারের অন্য কারও তথ্য জানতে হলে তাঁর নামে নিবন্ধিত সিম থেকে তাঁর NID-র শেষ ৪ সংখ্যা দিতে হবে।</p>\n<h2>অজানা সিম দেখলে কী করবেন</h2>\n<ul>\n<li>প্রথমে নম্বরগুলো মিলিয়ে দেখুন — পুরনো, হারানো বা পরিবারের কাউকে দেওয়া সিমও তালিকায় থাকতে পারে।</li>\n<li>সত্যিই অচেনা নম্বর থাকলে সংশ্লিষ্ট অপারেটরের কাস্টমার কেয়ার/সার্ভিস সেন্টারে NID নিয়ে গিয়ে সিমটি আপনার নাম থেকে <strong>বাতিল (ডি-রেজিস্টার)</strong> করতে বলুন।</li>\n<li>বাতিলের প্রমাণ বা রেফারেন্স নম্বর সংরক্ষণ করুন এবং কিছুদিন পর আবার *16001# ডায়াল করে নিশ্চিত হোন নম্বরটি আর তালিকায় নেই।</li>\n<li>অজানা সিম দিয়ে প্রতারণার অভিযোগ এলে অপারেটরের বাতিলের প্রমাণসহ নিকটস্থ থানায় সাধারণ ডায়েরি (জিডি) করে রাখা বুদ্ধিমানের কাজ।</li>\n</ul>\n<h2>এক NID-তে কয়টি সিম রাখা যায়</h2>\n<p>একটি NID-র বিপরীতে সর্বোচ্চ কয়টি সিম রাখা যাবে, সেই সীমা BTRC নির্ধারণ করে এবং সময়ে সময়ে তা বদলাতে পারে। সীমার বেশি সিম থাকলে অতিরিক্ত সিম বাতিল বা অন্যের নামে হস্তান্তরের নির্দেশনা BTRC ও অপারেটররা বিজ্ঞপ্তি দিয়ে জানায়। হালনাগাদ সীমা জানতে BTRC-এর অফিসিয়াল ওয়েবসাইট বা অপারেটরের কাস্টমার কেয়ারে যাচাই করুন — সামাজিক মাধ্যমে ছড়ানো পুরনো খবরের ওপর ভরসা করবেন না।</p>\n<h2>বায়োমেট্রিক ও NID নিরাপত্তা</h2>\n<ul>\n<li>সিম কেনার সময় নিজের আঙুলের ছাপ নিজে দিন; দোকানদারকে NID-র ফটোকপি দিয়ে চলে আসবেন না।</li>\n<li>অন্যের জন্য সিম তুলতে নিজের NID ও আঙুলের ছাপ দেবেন না — সেই সিমের দায় আপনারই থাকবে।</li>\n<li>NID নম্বর, জন্মতারিখ বা OTP কোনো ওয়েবসাইট, অ্যাপ বা ফোনকলে অপরিচিত কাউকে দেবেন না। সিম যাচাইয়ের নামে ভুয়া সাইটে NID চাওয়া প্রতারণার ফাঁদ হতে পারে — অফিসিয়াল পদ্ধতি শুধু *16001# কোড।</li>\n<li>সিম হারালে বা চুরি হলে দ্রুত অপারেটরকে জানিয়ে সিম বন্ধ ও পুনরায় উত্তোলনের ব্যবস্থা করুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. *16001# ডায়াল করতে কি টাকা লাগে?</summary><p>এটি BTRC-র অফিসিয়াল যাচাই সেবা; সাধারণত এর জন্য আলাদা চার্জ কাটা হয় না। তবু অপারেটরভেদে শর্ত বদলালে তা অপারেটরই জানাবে।</p></details>\n<details><summary>২. অন্যের সিম থেকে ডায়াল করলে কি তথ্য পাওয়া যাবে?</summary><p>না — নিজের NID দিয়ে নিবন্ধিত সিম থেকে ডায়াল করে সেই NID-র শেষ ৪ সংখ্যা দিলেই তথ্য মিলবে। অন্যের সিম থেকে নিজের সংখ্যা দিলে যাচাই মিলবে না।</p></details>\n<details><summary>৩. ওয়েবসাইটে কি সিমের তালিকা দেখা যায়?</summary><p>BTRC-র NEIR পোর্টালে (neir.btrc.gov.bd) মোবাইল ফোনের IMEI যাচাই ও এই USSD পদ্ধতির নির্দেশনা আছে; NID দিয়ে সিমের তালিকা দেখার অফিসিয়াল উপায় *16001# কোডই। ভুয়া সাইটে NID দেবেন না।</p></details>\n<details><summary>৪. অজানা সিম বাতিল করতে কী লাগবে?</summary><p>সাধারণত NID নিয়ে সংশ্লিষ্ট অপারেটরের কাস্টমার কেয়ার/সার্ভিস সেন্টারে যেতে হয়। বাতিলের পর রেফারেন্স সংরক্ষণ করে আবার *16001# দিয়ে যাচাই করুন।</p></details>\n<details><summary>৫. কত দিন পরপর যাচাই করা উচিত?</summary><p>নির্দিষ্ট বাধ্যবাধকতা নেই, তবে কয়েক মাস পরপর বা NID-র কপি কোথাও জমা দেওয়ার পর একবার যাচাই করে নেওয়া নিরাপদ অভ্যাস।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ-নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a></li><li><a href=\"/blogs/facebook-account-hack-uddhar-niyom/\">ফেসবুক অ্যাকাউন্ট হ্যাক হলে উদ্ধারের নিয়ম</a></li><li><a href=\"/blogs/gmail-account-uddhar-password-reset-niyom/\">জিমেইল অ্যাকাউন্ট উদ্ধার ও পাসওয়ার্ড রিসেট</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্য যাচাই করা হয়েছে ১৯ ডিসেম্বর ২০২৬ (BTRC NEIR পোর্টাল)। এই লেখা সাধারণ ধারণার জন্য; সর্বশেষ সরকারি নির্দেশনা প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/68-sim-nibondhon-jachai-cover.webp", "cover_alt": "নিজের নামে কয়টি সিম নিবন্ধিত যাচাই গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "নিজের নামে কয়টি সিম নিবন্ধিত যাচাই: *16001# কোডের নিয়ম | Repdoc", "meta_desc": "*16001# ডায়াল করে NID-র শেষ ৪ সংখ্যা দিয়ে নিজের নামে নিবন্ধিত সব সিম যাচাই করুন। অজানা সিম বাতিলের নিয়ম ও সতর্কতা জানুন।", "official_topic": "btrc", "related_tool_label": "", "related_tool_url": "", "tags": "সিম যাচাই, NID, BTRC, 16001, বায়োমেট্রিক সিম", "related": ["bkash-nagad-account-nirapod-rakhar-niyom", "facebook-account-hack-uddhar-niyom", "gmail-account-uddhar-password-reset-niyom"]}]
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
