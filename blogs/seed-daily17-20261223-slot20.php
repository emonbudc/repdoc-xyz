<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 20:00 gst guccho bhorti 2026-12-23. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1223-slot20') { http_response_code(404); exit('Not found'); }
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
[{"slug": "gst-guccho-bhorti-abedon-niyom-2026", "title": "GST গুচ্ছ ভর্তি আবেদন ২০২৬-২৭: নিয়ম, ফি ও শেষ তারিখ", "excerpt": "GST গুচ্ছভুক্ত ২৩ বিশ্ববিদ্যালয়ে ভর্তির আবেদন চলছে ১৫ জানুয়ারি ২০২৭ পর্যন্ত। যোগ্যতা, GPA শর্ত, ফি, ছবি-সেলফি ও পরীক্ষার তারিখ অফিসিয়াল পোর্টাল থেকে যাচাই করে দেওয়া হলো।", "content_html": "<p>সাধারণ, বিজ্ঞান ও প্রযুক্তি (GST) গুচ্ছভুক্ত ২৩টি পাবলিক বিশ্ববিদ্যালয়ে ২০২৬-২৭ শিক্ষাবর্ষে স্নাতক প্রথম বর্ষে ভর্তির অনলাইন আবেদন চলছে। একটি সমন্বিত ভর্তি পরীক্ষার মাধ্যমেই এই বিশ্ববিদ্যালয়গুলোতে ভর্তির সুযোগ পাওয়া যাবে। আবেদনের শেষ সময়, যোগ্যতা, ফি, ছবি-সেলফির শর্ত ও পরীক্ষার তারিখ — সব তথ্য অফিসিয়াল GST ভর্তি পোর্টাল থেকে যাচাই করে এই গাইডে সাজানো হয়েছে।</p>\n<h2>এক নজরে GST গুচ্ছ ভর্তি ২০২৬-২৭</h2>\n<ul>\n<li><strong>আবেদনের সময়:</strong> ১৫ ডিসেম্বর ২০২৬ দুপুর ১২টা থেকে ১৫ জানুয়ারি ২০২৭ রাত ১১টা ৫৯ মিনিট পর্যন্ত, অনলাইনে।</li>\n<li><strong>আবেদনের ওয়েবসাইট:</strong> gstadmission.ac.bd — শুধু এই অফিসিয়াল পোর্টালেই আবেদন করুন।</li>\n<li><strong>বিশ্ববিদ্যালয়:</strong> গুচ্ছভুক্ত ২৩টি পাবলিক বিশ্ববিদ্যালয়; তালিকা পোর্টালের GST Universities পেজে দেওয়া আছে।</li>\n<li><strong>আবেদন ফি:</strong> ১,৩০০ টাকা; আর্কিটেকচারের ব্যবহারিক (অঙ্কন) পরীক্ষা দিলে অতিরিক্ত ৬০০ টাকা।</li>\n<li><strong>ফি পরিশোধ:</strong> বিকাশ, নগদ, রকেট বা কার্ডে অনলাইনে।</li>\n</ul>\n<p>সতর্কতা: সামাজিক মাধ্যমে পুরোনো সূচির স্ক্রিনশট ঘুরছে — প্রথম বিজ্ঞপ্তিতে আবেদনের তারিখ ভিন্ন ছিল, পরে সংশোধিত সূচিতে ১৫ ডিসেম্বর থেকে ১৫ জানুয়ারি করা হয়েছে। ফি নিয়েও বিভিন্ন সাইটে ভিন্ন অঙ্ক দেখা যাচ্ছে; অফিসিয়াল আবেদন নির্দেশিকা অনুযায়ী ফি ১,৩০০ টাকা (আর্কিটেকচার অতিরিক্ত ৬০০ টাকা)। আবেদনের সময় নিজের পোর্টাল অ্যাকাউন্টে যে অঙ্ক দেখাবে, সেটাই পরিশোধ করুন — অন্য কোনো নম্বরে টাকা পাঠাবেন না, আর কেউ PIN/OTP চাইলে দেবেন না।</p>\n<h2>কারা আবেদন করতে পারবেন</h2>\n<ul>\n<li>২০২২, ২০২৩ বা ২০২৪ সালে এসএসসি/সমমান এবং ২০২৫ বা ২০২৬ সালে এইচএসসি/সমমান পরীক্ষায় উত্তীর্ণ শিক্ষার্থীরা আবেদন করতে পারবেন — অর্থাৎ সেকেন্ড টাইমারদেরও সুযোগ আছে।</li>\n<li><strong>‘এ’ ইউনিট (বিজ্ঞান):</strong> এসএসসি ও এইচএসসি প্রতিটিতে চতুর্থ বিষয়সহ ন্যূনতম GPA ৩.০০ এবং দুটো মিলিয়ে কমপক্ষে ৬.৫০ থাকতে হবে।</li>\n<li><strong>‘বি’ ইউনিট (মানবিক):</strong> প্রতিটিতে ন্যূনতম GPA ২.৭৫ এবং মোট কমপক্ষে ৬.০০।</li>\n<li><strong>‘সি’ ইউনিট (বাণিজ্য):</strong> প্রতিটিতে ন্যূনতম GPA ২.৭৫ এবং মোট কমপক্ষে ৬.০০।</li>\n<li>GCE শিক্ষার্থীদের জন্য পোর্টালের বিজ্ঞপ্তিতে আলাদা শর্ত দেওয়া আছে (O-level-এ কমপক্ষে ৫ বিষয়ে পাস, তার মধ্যে অন্তত ৩ বিষয়ে গ্রেড B; A-level-এ কমপক্ষে ৩ বিষয়ে পাস, অন্তত ২ বিষয়ে গ্রেড B) — নিজের ক্ষেত্রে বিজ্ঞপ্তি মিলিয়ে নিন।</li>\n</ul>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li>gstadmission.ac.bd ওয়েবসাইটে ঢুকে আবেদন শুরুর অপশনে যান; প্রথমে আবেদন নির্দেশিকা ও প্রসপেক্টাস পড়ে নিন।</li>\n<li>নিজের ইউনিট (বিজ্ঞান/মানবিক/বাণিজ্য) অনুযায়ী যোগ্যতা মিলিয়ে আবেদন ফরম পূরণ করুন — এসএসসি ও এইচএসসির রোল, রেজিস্ট্রেশন নম্বর ও বোর্ডের তথ্য হাতের কাছে রাখুন।</li>\n<li>নির্দেশিকা অনুযায়ী ছবি আপলোড করুন এবং সেলফি তুলুন (শর্ত নিচে দেওয়া হয়েছে)।</li>\n<li>আর্কিটেকচারের ব্যবহারিক পরীক্ষা দিতে চাইলে সেই অপশন নির্বাচন করুন — এতে অতিরিক্ত ৬০০ টাকা ফি লাগবে।</li>\n<li>বিকাশ, নগদ, রকেট বা কার্ডে ফি পরিশোধ করে আবেদন সম্পন্ন করুন এবং অ্যাপ্লিক্যান্ট আইডি ও পাসওয়ার্ড যত্নে সংরক্ষণ করুন — প্রবেশপত্র ডাউনলোডসহ পরবর্তী সব কাজে এগুলো লাগবে।</li>\n</ol>\n<h2>ছবি ও সেলফির শর্ত</h2>\n<p>এবার আবেদনে স্বাক্ষরের বদলে একটি ছবি আপলোড ও একটি সেলফি দিতে হচ্ছে; দুটোই পরে বায়োমেট্রিক যাচাইয়ে ব্যবহার হবে, তাই শর্ত না মানলে আবেদন বাতিল হতে পারে।</p>\n<ul>\n<li>সাদা পটভূমিতে সাম্প্রতিক, স্পষ্ট রঙিন ছবি; JPG বা PNG ফরম্যাটে যেকোনো সাইজের ছবি আপলোডের সময় ওয়েবসাইটেই ক্রপ করা যায়।</li>\n<li>স্কুল/কলেজের ইউনিফর্ম পরা ছবি গ্রহণযোগ্য নয়; দুই কান খোলা থাকতে হবে এবং মুখ ছবির উচ্চতার প্রায় দুই-তৃতীয়াংশ জুড়ে থাকতে হবে।</li>\n<li>সফটওয়্যার-এডিট করা বা ইফেক্ট দেওয়া ছবি চলবে না; বায়োমেট্রিক যাচাইয়ে অমিল হলে আবেদন বাতিল হতে পারে।</li>\n<li>সেলফি ভালো আলোতে, মুখ ও দুই কান খোলা রেখে মোবাইল বা ল্যাপটপের ক্যামেরায় তুলতে হবে।</li>\n</ul>\n<h2>পরীক্ষার তারিখ</h2>\n<ul>\n<li><strong>‘সি’ ইউনিট (বাণিজ্য):</strong> ১৯ মার্চ ২০২৭, শুক্রবার, সকাল ১১টা–দুপুর ১২টা।</li>\n<li><strong>‘বি’ ইউনিট (মানবিক):</strong> ২০ মার্চ ২০২৭, শনিবার, সকাল ১১টা–দুপুর ১২টা।</li>\n<li><strong>‘এ’ ইউনিট (বিজ্ঞান):</strong> ২৭ মার্চ ২০২৭, শনিবার, সকাল ১১টা–দুপুর ১২টা।</li>\n<li><strong>আর্কিটেকচার ব্যবহারিক (অঙ্কন) পরীক্ষা:</strong> ২৭ মার্চ ২০২৭, বিকেল ৩টা–৪টা।</li>\n</ul>\n<p>তারিখ বা কেন্দ্র কর্তৃপক্ষ বদলাতে পারে — প্রবেশপত্রে দেওয়া তারিখ ও কেন্দ্রই চূড়ান্ত; পরীক্ষার আগে পোর্টালের নোটিশ আবার দেখে নিন।</p>\n<h2>আবেদনের আগে যা মিলিয়ে নেবেন</h2>\n<ul>\n<li>নিজের ইউনিটের GPA শর্ত (চতুর্থ বিষয়সহ) পূরণ হচ্ছে কি না হিসাব করে নিন।</li>\n<li>শেষ দিনের ভিড় এড়াতে ১৫ জানুয়ারির আগেই আবেদন ও ফি পরিশোধ শেষ করুন; ফি না দিলে আবেদন সম্পূর্ণ হয় না।</li>\n<li>জাতীয় বিশ্ববিদ্যালয়ের অনার্স ভর্তির কথা ভাবলে আলাদা আবেদন লাগবে — দেখুন <a href=\"/blogs/nu-honours-bhorti-abedon-niyom/\">জাতীয় বিশ্ববিদ্যালয়ে অনার্স ভর্তি আবেদনের নিয়ম</a>।</li>\n<li>ছবির সাইজ বা KB নিয়ে সমস্যা হলে দেখুন <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. GST গুচ্ছ ভর্তির আবেদনের শেষ তারিখ কবে?</summary><p>অফিসিয়াল পোর্টাল অনুযায়ী আবেদন চলবে ১৫ ডিসেম্বর ২০২৬ দুপুর ১২টা থেকে ১৫ জানুয়ারি ২০২৭ রাত ১১টা ৫৯ মিনিট পর্যন্ত, gstadmission.ac.bd ওয়েবসাইটে অনলাইনে।</p></details>\n<details><summary>২. আবেদন ফি কত?</summary><p>অফিসিয়াল আবেদন নির্দেশিকা অনুযায়ী ফি ১,৩০০ টাকা; আর্কিটেকচারের ব্যবহারিক পরীক্ষা দিলে অতিরিক্ত ৬০০ টাকা। ফি বিকাশ, নগদ, রকেট বা কার্ডে দেওয়া যাবে। নিজের পোর্টাল অ্যাকাউন্টে দেখানো অঙ্কই পরিশোধ করুন।</p></details>\n<details><summary>৩. সেকেন্ড টাইমাররা কি আবেদন করতে পারবেন?</summary><p>হ্যাঁ। ২০২২, ২০২৩ বা ২০২৪ সালে এসএসসি এবং ২০২৫ বা ২০২৬ সালে এইচএসসি উত্তীর্ণরা আবেদন করতে পারবেন, তাই আগের বছর এইচএসসি পাস করা শিক্ষার্থীদেরও সুযোগ আছে — তবে ইউনিটভিত্তিক GPA শর্ত পূরণ করতে হবে।</p></details>\n<details><summary>৪. বিজ্ঞান ইউনিটে GPA কত লাগবে?</summary><p>‘এ’ ইউনিটে এসএসসি ও এইচএসসি প্রতিটিতে চতুর্থ বিষয়সহ ন্যূনতম GPA ৩.০০ এবং দুটো মিলিয়ে কমপক্ষে ৬.৫০ লাগবে। মানবিক ও বাণিজ্য ইউনিটে প্রতিটিতে ২.৭৫ এবং মোট ৬.০০।</p></details>\n<details><summary>৫. পরীক্ষা কবে হবে?</summary><p>‘সি’ ইউনিট ১৯ মার্চ ২০২৭, ‘বি’ ইউনিট ২০ মার্চ ২০২৭ এবং ‘এ’ ইউনিট ২৭ মার্চ ২০২৭, প্রতিদিন সকাল ১১টা–দুপুর ১২টা। আর্কিটেকচারের ব্যবহারিক পরীক্ষা ২৭ মার্চ বিকেল ৩টা–৪টা। প্রবেশপত্রের তারিখ ও কেন্দ্রই চূড়ান্ত।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/nu-honours-bhorti-abedon-niyom/\">জাতীয় বিশ্ববিদ্যালয়ে অনার্স ভর্তি আবেদনের নিয়ম</a></li><li><a href=\"/blogs/hsc-porikkha-form-fillup-niyom/\">এইচএসসি পরীক্ষার ফরম পূরণের নিয়ম</a></li><li><a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a></li><li><a href=\"/blogs/medical-bhorti-folafol-jachai-niyom/\">মেডিকেল ভর্তির ফলাফল যাচাইয়ের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: GST গুচ্ছ ভর্তি অফিসিয়াল পোর্টাল gstadmission.ac.bd — হোমপেজের বিজ্ঞপ্তি, আবেদন নির্দেশিকা, প্রসপেক্টাস ২০২৬-২৭ ও ছবি-সেলফি নির্দেশিকা; ২৩ ডিসেম্বর ২০২৬ তারিখে যাচাই করা। তারিখ, ফি বা শর্ত কর্তৃপক্ষ বদলাতে পারে — আবেদনের আগে অফিসিয়াল পোর্টালে মিলিয়ে নিন।</em></p>\n", "cover_image": "blogs/uploads/147-gst-bhorti-cover.webp", "cover_alt": "GST গুচ্ছ ভর্তি আবেদন গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "GST গুচ্ছ ভর্তি আবেদন ২০২৬-২৭: ফি, যোগ্যতা ও শেষ তারিখ | Repdoc", "meta_desc": "GST গুচ্ছ ভর্তি আবেদনের শেষ তারিখ ১৫ জানুয়ারি ২০২৭। GPA শর্ত, ১,৩০০ টাকা ফি, ছবি-সেলফির নিয়ম ও ইউনিটভিত্তিক পরীক্ষার তারিখ জানুন।", "official_topic": "gst", "related_tool_label": "", "related_tool_url": "", "tags": "GST গুচ্ছ ভর্তি, বিশ্ববিদ্যালয় ভর্তি, ভর্তি আবেদন, gstadmission", "related": ["nu-honours-bhorti-abedon-niyom", "hsc-porikkha-form-fillup-niyom", "chobir-size-komano-kb-niyom", "medical-bhorti-folafol-jachai-niyom"]}]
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
