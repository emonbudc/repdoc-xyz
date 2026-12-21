<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 14:00 passport reissue 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot14') { http_response_code(404); exit('Not found'); }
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
[{"slug": "passport-reissue-nobayon-niyom", "title": "পাসপোর্ট রি-ইস্যু (নবায়ন) করার নিয়ম, ফি ও কাগজপত্র", "excerpt": "মেয়াদ শেষ, হারানো বা তথ্য বদলে পাসপোর্ট রি-ইস্যুর অনলাইন আবেদনের ধাপ, পুরনো পাসপোর্টসহ কাগজপত্র, ফি ও ডেলিভারির সময় জানুন।", "content_html": "<p>পাসপোর্টের মেয়াদ শেষ হয়ে গেলে, মেয়াদ এক বছরের কম থাকলে, পাসপোর্ট হারিয়ে গেলে কিংবা নাম-জন্মতারিখসহ তথ্য বদলাতে হলে নতুন করে <strong>রি-ইস্যু (Re-Issue)</strong> আবেদন করতে হয়। আলাদা কোনো \"নবায়ন ফরম\" নেই — নতুন ই-পাসপোর্টের মতোই <strong>epassport.gov.bd</strong> পোর্টালে অনলাইন আবেদন, ফি পরিশোধ ও পাসপোর্ট অফিসে বায়োমেট্রিক এনরোলমেন্ট করতে হয়, শুধু আগের পাসপোর্টের তথ্য ঘোষণা করতে হয়। নতুন আবেদনের পুরো ধাপ দেখুন: <a href=\"/blogs/e-passport-online-abedon-guide/\">ই-পাসপোর্ট অনলাইন আবেদনের নিয়ম</a>।</p>\n<h2>কখন রি-ইস্যু লাগে</h2>\n<ul>\n<li><strong>মেয়াদ শেষ বা এক বছরের কম:</strong> মেয়াদ শেষ হয়ে গেলে বা এক বছরের কম বাকি থাকলে রি-ইস্যুর আবেদন করা যায়।</li>\n<li><strong>হারিয়ে/চুরি গেলে:</strong> পাসপোর্ট হারালে বা চুরি হলে রি-ইস্যু লাগে; সঙ্গে থানায় করা জিডি/পুলিশ রিপোর্টের কপি (হারানো পাসপোর্টের নম্বরসহ) রাখতে হয়। অনলাইনে জিডির নিয়ম: <a href=\"/blogs/online-gd-korar-niyom-thana/\">অনলাইনে জিডি করার নিয়ম</a>।</li>\n<li><strong>তথ্য বদল/সংশোধন:</strong> নাম, জন্মতারিখ, ঠিকানা বা অন্য তথ্য বদলাতে হলেও রি-ইস্যু আবেদন করতে হয় এবং বদলের পক্ষে সহায়ক কাগজ দিতে হয়।</li>\n<li>মেয়াদ এক বছরের বেশি বাকি থাকলে সাধারণত রি-ইস্যু করা যায় না, যদি না যৌক্তিক প্রয়োজনের পক্ষে সহায়ক কাগজ দেখানো যায়।</li>\n</ul>\n<h2>অনলাইন আবেদনের ধাপ</h2>\n<ol>\n<li><strong>epassport.gov.bd</strong>-তে গিয়ে \"Apply Online for e-Passport / Re-Issue\" থেকে আবেদন শুরু করুন; বর্তমান ঠিকানার জেলা ও থানা বেছে নিলে আপনার আঞ্চলিক পাসপোর্ট অফিস নির্ধারিত হবে।</li>\n<li>আগে পাসপোর্ট আছে কি না জানতে চাইলে <strong>হ্যাঁ</strong> বেছে পুরনো পাসপোর্টের নম্বর, ইস্যু ও মেয়াদ শেষের তারিখ সঠিকভাবে দিন এবং রি-ইস্যুর কারণ নির্বাচন করুন।</li>\n<li>ব্যক্তিগত তথ্য <strong>জাতীয় পরিচয়পত্র (NID) অনুযায়ী হুবহু</strong> লিখুন — নামের বানান, জন্মতারিখ, বাবা-মায়ের নামে অমিল থাকলে আবেদন আটকে যেতে পারে।</li>\n<li>পাতা ও মেয়াদ বেছে <strong>ফি পরিশোধ</strong> করুন (নিচে ফি দেখুন) এবং বায়োমেট্রিক এনরোলমেন্টের <strong>অ্যাপয়েন্টমেন্ট</strong> নিয়ে আবেদনের সামারি প্রিন্ট করুন।</li>\n<li>নির্ধারিত দিনে পাসপোর্ট অফিসে সশরীরে গিয়ে ছবি, আঙুলের ছাপ ও আইরিসসহ <strong>বায়োমেট্রিক এনরোলমেন্ট</strong> সম্পন্ন করুন — রি-ইস্যুতেও প্রতিবার বায়োমেট্রিক বাধ্যতামূলক।</li>\n<li>ডেলিভারি স্লিপ যত্নে রাখুন এবং আবেদনের অবস্থা অনলাইনে যাচাই করুন: <a href=\"/blogs/e-passport-status-check-niyom/\">ই-পাসপোর্ট স্ট্যাটাস যাচাইয়ের নিয়ম</a>। পাসপোর্ট তৈরি হলে পুরনো পাসপোর্ট ও ডেলিভারি স্লিপ নিয়ে সংগ্রহ করুন।</li>\n</ol>\n<h2>প্রয়োজনীয় কাগজপত্র</h2>\n<ul>\n<li><strong>আগের পাসপোর্টের মূল কপি ও ফটোকপি</strong> (হারালে জিডি/পুলিশ রিপোর্টের কপি, হারানো নম্বরসহ)।</li>\n<li><strong>জাতীয় পরিচয়পত্র (NID)</strong> মূল ও ফটোকপি; প্রাপ্তবয়স্কদের তথ্য NID দিয়েই যাচাই হয়। অপ্রাপ্তবয়স্কদের ক্ষেত্রে অনলাইন যাচাইযোগ্য <strong>জন্ম নিবন্ধন সনদ</strong> লাগে।</li>\n<li>অনলাইন আবেদনের <strong>সামারি/প্রিন্ট কপি</strong> এবং <strong>ফি পরিশোধের রসিদ</strong>।</li>\n<li>তথ্য বদল থাকলে <strong>সহায়ক কাগজ</strong> — যেমন স্বামী/স্ত্রীর নাম যোগ-বিয়োগে বিবাহ/তালাক নিবন্ধন সনদ; সরকারি চাকরিজীবীদের ক্ষেত্রে প্রযোজ্য হলে NOC/GO বা অবসরের কাগজ।</li>\n<li>পোর্টালের \"Documents Checklist for e-Passport Enrollment\" নোটিশ দেখে যাওয়ার আগে তালিকা মিলিয়ে নিন; অফিসভেদে বাড়তি কাগজ চাওয়া হতে পারে।</li>\n</ul>\n<h2>ফি ও ডেলিভারির সময় (দেশের ভেতরে)</h2>\n<p>রি-ইস্যুর ফি নতুন ই-পাসপোর্টের ফির মতোই; নিচের অঙ্কে <strong>১৫% ভ্যাট অন্তর্ভুক্ত</strong> (epassport.gov.bd ফি পেজ, যাচাই ২১ ডিসেম্বর ২০২৬):</p>\n<ul>\n<li><strong>৪৮ পাতা, ৫ বছর মেয়াদ:</strong> রেগুলার ৪,০২৫ টাকা, এক্সপ্রেস ৬,৩২৫ টাকা, সুপার এক্সপ্রেস ৮,৬২৫ টাকা।</li>\n<li><strong>৪৮ পাতা, ১০ বছর মেয়াদ:</strong> রেগুলার ৫,৭৫০ টাকা, এক্সপ্রেস ৮,০৫০ টাকা, সুপার এক্সপ্রেস ১০,৩৫০ টাকা।</li>\n<li><strong>ডেলিভারি:</strong> রেগুলার বায়োমেট্রিকের পর ১৫ কর্মদিবস/২১ দিনের মধ্যে, এক্সপ্রেস ৭ কর্মদিবস/১০ দিনের মধ্যে, সুপার এক্সপ্রেস ২ কর্মদিবসের মধ্যে — পোর্টালের ঘোষণা অনুযায়ী। যাচাইয়ের কারণে সময় বাড়তে পারে।</li>\n<li><strong>ফি দেওয়ার উপায়:</strong> অনলাইনে A-Challan, DGePay বা ShurjoPay-এর মাধ্যমে, অথবা সরকারি/বেসরকারি ব্যাংকে A-Challan-এ অফলাইনে। রসিদ সংগ্রহ পর্যন্ত সংরক্ষণ করুন।</li>\n<li>বিদেশে বাংলাদেশ মিশন থেকে আবেদন করলে ফি ও সময় আলাদা; সংশ্লিষ্ট মিশনের ওয়েবসাইট দেখুন। কেউ পাসপোর্টের জন্য PIN/OTP চাইলে দেবেন না — সরকারি পোর্টাল ছাড়া অন্য সাইটে আবেদন/পেমেন্ট করবেন না।</li>\n</ul>\n<h2>তথ্য সংশোধনের ক্ষেত্রে খেয়াল রাখুন</h2>\n<ul>\n<li>পুরনো পাসপোর্ট আর NID-র তথ্যে অমিল থাকলে নতুন পাসপোর্টে সাধারণত <strong>NID-র তথ্যই</strong> আসবে; তাই আগে NID-র তথ্য ঠিক আছে কি না দেখে নিন।</li>\n<li>নাম/জন্মতারিখ বদলের মতো বড় সংশোধনে বাড়তি সহায়ক কাগজ ও সময় লাগতে পারে — আবেদনের আগে পাসপোর্ট অফিস বা পোর্টালের নির্দেশনা দেখে নিন, অনুমান করে তথ্য দেবেন না।</li>\n<li>বিদেশ যাওয়ার কাজে পুলিশ ক্লিয়ারেন্স লাগলে দেখুন: <a href=\"/blogs/police-clearance-certificate-online-abedon/\">পুলিশ ক্লিয়ারেন্স সার্টিফিকেট অনলাইন আবেদন</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. পাসপোর্ট নবায়ন আর রি-ইস্যু কি একই?</summary><p>হ্যাঁ। বাংলাদেশে আলাদা নবায়ন ফরম নেই; মেয়াদ শেষ, হারানো বা তথ্য বদলের ক্ষেত্রে epassport.gov.bd-তে রি-ইস্যু আবেদন করলেই নতুন ই-পাসপোর্ট দেওয়া হয়।</p></details>\n<details><summary>২. মেয়াদ কতদিন বাকি থাকলে রি-ইস্যু করা যায়?</summary><p>মেয়াদ শেষ হলে বা এক বছরের কম বাকি থাকলে রি-ইস্যু করা যায়। এক বছরের বেশি বাকি থাকলে যৌক্তিক প্রয়োজনের সহায়ক কাগজ লাগতে পারে।</p></details>\n<details><summary>৩. রি-ইস্যুতে কি আবার বায়োমেট্রিক দিতে হয়?</summary><p>হ্যাঁ। রি-ইস্যুতেও প্রতিবার পাসপোর্ট অফিসে সশরীরে গিয়ে ছবি, আঙুলের ছাপ ও আইরিসসহ বায়োমেট্রিক এনরোলমেন্ট বাধ্যতামূলক।</p></details>\n<details><summary>৪. রি-ইস্যুর ফি কত?</summary><p>নতুন ই-পাসপোর্টের ফির মতোই। দেশের ভেতরে ৪৮ পাতা ৫ বছর রেগুলার ৪,০২৫ টাকা এবং ১০ বছর রেগুলার ৫,৭৫০ টাকা (১৫% ভ্যাটসহ); এক্সপ্রেস/সুপার এক্সপ্রেসে বেশি। পেমেন্টের আগে epassport.gov.bd-তে হালনাগাদ ফি দেখে নিন।</p></details>\n<details><summary>৫. পাসপোর্ট হারিয়ে গেলে রি-ইস্যুতে কী লাগবে?</summary><p>থানায় জিডি/পুলিশ রিপোর্টের কপি (হারানো পাসপোর্টের নম্বরসহ), NID, অনলাইন আবেদনের সামারি ও ফির রসিদ নিয়ে বায়োমেট্রিকের দিন পাসপোর্ট অফিসে যেতে হয়।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/e-passport-online-abedon-guide/\">ই-পাসপোর্ট অনলাইন আবেদনের নিয়ম</a></li><li><a href=\"/blogs/e-passport-status-check-niyom/\">ই-পাসপোর্ট স্ট্যাটাস যাচাইয়ের নিয়ম</a></li><li><a href=\"/blogs/police-clearance-certificate-online-abedon/\">পুলিশ ক্লিয়ারেন্স সার্টিফিকেট অনলাইন আবেদন</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: epassport.gov.bd (ফি, পেমেন্ট ও ডেলিভারির সময়; যাচাই করা হয়েছে ২১ ডিসেম্বর ২০২৬) এবং পররাষ্ট্র মন্ত্রণালয়ের মিশন ওয়েবসাইটে প্রকাশিত রি-ইস্যু নির্দেশনা (mofa.gov.bd)। ফি, সময় ও কাগজপত্রের তালিকা বদলাতে পারে; আবেদনের আগে অফিসিয়াল পোর্টালে হালনাগাদ তথ্য দেখে নিন।</em></p>", "cover_image": "blogs/uploads/107-passport-reissue-cover.webp", "cover_alt": "পাসপোর্ট রি-ইস্যু নিয়ম গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "পাসপোর্ট রি-ইস্যু (নবায়ন) নিয়ম ও ফি | Repdoc", "meta_desc": "পাসপোর্ট রি-ইস্যু/নবায়ন: কখন লাগে, epassport.gov.bd-তে অনলাইন আবেদনের ধাপ, কাগজপত্র, ৪৮ পাতার ফি ও ডেলিভারির সময় জানুন।", "official_topic": "passport", "related_tool_label": "", "related_tool_url": "", "tags": "পাসপোর্ট রি-ইস্যু, পাসপোর্ট নবায়ন, ই-পাসপোর্ট, epassport, পাসপোর্ট ফি", "related": ["e-passport-online-abedon-guide", "e-passport-status-check-niyom", "police-clearance-certificate-online-abedon"]}]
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
