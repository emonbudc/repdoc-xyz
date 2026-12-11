<?php
declare(strict_types=1);
/** ONE-TIME seed — জয়েনিং লেটার/যোগদান পত্র গাইড (2026-12-12), sarkari-seba, official_topic chakri + backlink sweep. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-joining') { http_response_code(404); exit('Not found'); }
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
echo $catId > 0 ? "category sarkari-seba id=$catId\n" : "CATEGORY MISSING\n";
if ($catId === 0) exit;
$postJson = <<<'JOINING_JSON'
{
 "slug": "joining-letter-guide",
 "title": "জয়েনিং লেটার ও যোগদান পত্র লেখার নিয়ম — বাংলা ও ইংরেজি নমুনা",
 "excerpt": "যোগদান পত্র লেখার নিয়ম, সরকারি চাকরি ও শিক্ষক যোগদানের বাংলা-ইংরেজি নমুনা, বদলি ও ছুটি শেষে যোগদান, ইমেইলে জয়েনিং আর কাগজপত্র চেকলিস্ট একসঙ্গে।",
 "content_html": "<p><strong>জয়েনিং লেটার বা যোগদান পত্র হলো নতুন চাকরিতে কাজে যোগ দেওয়ার দিন নিয়োগকারী কর্তৃপক্ষের কাছে জমা দেওয়া আনুষ্ঠানিক পত্র</strong>, যাতে লেখা থাকে আপনি কোন নিয়োগপত্রের ভিত্তিতে, কোন পদে, কোন তারিখে পূর্বাহ্ণে বা অপরাহ্ণে যোগদান করছেন। সরকারি চাকরিতে এই পত্রটাই আপনার চাকরির শুরুর তারিখের মূল প্রমাণ — সার্ভিস বুক, বেতন ও জ্যেষ্ঠতার হিসাব সাধারণত এই তারিখ ধরেই হয়। এই গাইডে সরকারি ও বেসরকারি চাকরির যোগদান পত্র লেখার নিয়ম, বাংলা ও ইংরেজি নমুনা, শিক্ষক যোগদান, বদলি ও ছুটি শেষে যোগদান, ইমেইলে জয়েনিং আর সাধারণ ভুলগুলো একসঙ্গে পাবেন।</p>\n<div class=\"blog-atglance\"><div class=\"blog-atglance-head\"><span class=\"material-icons\">fact_check</span> এক নজরে যোগদান পত্র</div><dl><div><dt>কী</dt><dd>কাজে যোগ দেওয়ার দিন জমা দেওয়া আনুষ্ঠানিক পত্র (Joining Letter)</dd></div><div><dt>কাকে দেবেন</dt><dd>নিয়োগপত্রে উল্লেখিত কর্তৃপক্ষ বরাবর, প্রয়োজনে যথাযথ মাধ্যম হয়ে</dd></div><div><dt>অবশ্যই থাকবে</dt><dd>নিয়োগপত্রের স্মারক নম্বর ও তারিখ, পদ, যোগদানের তারিখ ও পূর্বাহ্ণ/অপরাহ্ণ</dd></div><div><dt>সঙ্গে যা লাগতে পারে</dt><dd>নিয়োগপত্রের কপি, শিক্ষাগত সনদ, NID, ছবি, স্বাস্থ্য সনদ (বিজ্ঞপ্তি অনুযায়ী)</dd></div><div><dt>জমা দিয়ে</dt><dd>গ্রহণের সিল/ডায়েরি নম্বরসহ রিসিভ কপি নিজের কাছে রাখুন</dd></div></dl></div>\n<h2>নিয়োগপত্র আর যোগদান পত্র কি একই?</h2>\n<p>না, দুটি আলাদা কাগজ। <strong>নিয়োগপত্র (Appointment Letter)</strong> দেয় প্রতিষ্ঠান — তাতে থাকে কোন পদে, কত বেতনে, কোন শর্তে ও কবে নাগাদ যোগ দিতে হবে। <strong>যোগদান পত্র (Joining Letter)</strong> দেন আপনি — নিয়োগপত্রের শর্ত মেনে নির্দিষ্ট তারিখে কাজে যোগ দিচ্ছেন, এই মর্মে। অনেকে যোগদান পত্রকে Offer Letter বলেন, সেটি ঠিক নয়; Offer Letter হলো নিয়োগের প্রস্তাব, যা সাধারণত নিয়োগপত্রের আগের ধাপ। যোগদান পত্রে নিয়োগপত্রের স্মারক নম্বর ও তারিখ উল্লেখ করাটাই দুটি কাগজের সংযোগ।</p>\n<h2>যোগদান পত্র লেখার নিয়ম — ধাপে ধাপে</h2>\n<div class=\"blog-howto\"><ol class=\"blog-steps\"><li><strong>তারিখ:</strong> যেদিন সশরীরে কর্মস্থলে উপস্থিত হয়ে যোগ দিচ্ছেন, সেই তারিখ উপরে লিখুন।</li><li><strong>বরাবর:</strong> নিয়োগপত্রে যাঁকে যোগদান করতে বলা হয়েছে, তাঁর পদবি ও দপ্তরের নাম-ঠিকানা লিখুন।</li><li><strong>মাধ্যম:</strong> প্রতিষ্ঠান প্রধানের মাধ্যমে পাঠাতে হলে \"মাধ্যম: যথাযথ কর্তৃপক্ষ\" বা নির্দিষ্ট প্রধানের পদবি লিখুন।</li><li><strong>বিষয়:</strong> এক লাইনে স্পষ্ট করে লিখুন — যেমন \"সহকারী শিক্ষক পদে যোগদান প্রসঙ্গে\"।</li><li><strong>সূত্র:</strong> নিয়োগপত্রের স্মারক নম্বর ও তারিখ হুবহু উল্লেখ করুন।</li><li><strong>মূল বক্তব্য:</strong> নিয়োগপত্রের শর্ত মেনে আজ অমুক তারিখ পূর্বাহ্ণে/অপরাহ্ণে অমুক পদে যোগদান করলেন — এই বাক্যটাই পত্রের প্রাণ।</li><li><strong>শেষে:</strong> বিনীত নিবেদক, স্বাক্ষর, নাম, পদবি, মোবাইল নম্বর; সংযুক্তি থাকলে তালিকা দিন।</li></ol></div>\n<p>দুপুর ১২টার আগে যোগ দিলে সাধারণত \"পূর্বাহ্ণে\", পরে হলে \"অপরাহ্ণে\" লেখা হয় — \"সকাল/দুপুর\" না লিখে এই দাপ্তরিক শব্দ দুটোই ব্যবহার করুন।</p>\n<h2>সরকারি চাকরির যোগদান পত্রের নমুনা (বাংলা)</h2>\n<p>তারিখ: [যোগদানের তারিখ]<br>বরাবর<br>[কর্তৃপক্ষের পদবি]<br>[দপ্তরের নাম ও ঠিকানা]<br>মাধ্যম: যথাযথ কর্তৃপক্ষ<br><strong>বিষয়: [পদের নাম] পদে যোগদান প্রসঙ্গে।</strong><br>সূত্র: স্মারক নং [নিয়োগপত্রের স্মারক নম্বর], তারিখ: [নিয়োগপত্রের তারিখ]</p>\n<p>মহোদয়,<br>যথাবিহীত সম্মানপূর্বক বিনীত নিবেদন এই যে, সূত্রোক্ত স্মারকমূলে আমাকে [দপ্তর/প্রতিষ্ঠানের নাম]-এ [পদের নাম] পদে নিয়োগ প্রদান করা হয়েছে। নিয়োগপত্রের সকল শর্ত মেনে আমি আজ [তারিখ] পূর্বাহ্ণে উক্ত পদে যোগদান করলাম।</p>\n<p>অতএব, আমার যোগদানপত্র গ্রহণ করে বাধিত করতে মহোদয়ের সদয় মর্জি হয়।</p>\n<p>বিনীত নিবেদক<br>স্বাক্ষর: ....................<br>নাম: [আপনার নাম]<br>পদবি: [পদের নাম]<br>মোবাইল: [নম্বর]</p>\n<p>সংযুক্তি: ১. নিয়োগপত্রের কপি ২. শিক্ষাগত সনদের কপি ৩. জাতীয় পরিচয়পত্রের কপি (বিজ্ঞপ্তিতে যা চাওয়া হয়েছে)</p>\n<h2>Joining Letter Format in English (নমুনা)</h2>\n<p>Date: [Joining date]<br>To<br>The [Designation of authority]<br>[Name and address of office]<br><strong>Subject: Joining letter for the post of [post name].</strong><br>Reference: Memo No. [appointment letter memo], Date: [date]</p>\n<p>Sir/Madam,<br>With due respect, I would like to state that I have been appointed to the post of [post name] at [office name] vide the memo cited above. Accepting all the terms and conditions of the appointment letter, I hereby join the said post today, [date], in the forenoon.</p>\n<p>I therefore request you to kindly accept my joining letter and oblige thereby.</p>\n<p>Yours faithfully,<br>Signature: ....................<br>Name: [Your name]<br>Designation: [Post name]<br>Mobile: [Number]</p>\n<h2>শিক্ষক যোগদান পত্র — প্রাথমিক ও মাধ্যমিক</h2>\n<p>শিক্ষকদের ক্ষেত্রে বরাবর কে হবেন, তা নিয়োগের ধরন অনুযায়ী বদলায়। সাধারণত সরকারি প্রাথমিক বিদ্যালয়ে যোগদান পত্র যায় উপজেলা শিক্ষা অফিসার বরাবর, প্রধান শিক্ষকের মাধ্যমে; এনটিআরসিএর সুপারিশে মাধ্যমিক বিদ্যালয় বা মাদ্রাসায় যোগদান পত্র সাধারণত প্রধান শিক্ষক/সুপার বরাবর দেওয়া হয়। তবে আপনার নিয়োগপত্র বা সুপারিশপত্রে যেভাবে বলা আছে, সেটাই চূড়ান্ত — বরাবর ও মাধ্যম সেই অনুযায়ী লিখুন। শিক্ষক যোগদানে সাধারণত নিয়োগপত্র/সুপারিশপত্র, শিক্ষাগত সনদ, NID, নাগরিকত্ব ও চারিত্রিক সনদ, স্বাস্থ্য ফিটনেস সনদ ও পুলিশ ভেরিফিকেশন ফরমের কপি চাওয়া হতে পারে; চারিত্রিক ও নাগরিক সনদের জন্য পড়ুন <a href=\"/blogs/prottoyonpotro-nite-ki-lage/\">প্রত্যয়নপত্র নিতে কী লাগে</a>।</p>\n<h2>বদলি-পরবর্তী যোগদান পত্র</h2>\n<p>বদলি হয়ে নতুন কর্মস্থলে যোগ দেওয়ার পত্রে সূত্র হিসেবে বদলির আদেশের স্মারক নম্বর ও তারিখ, আগের কর্মস্থল থেকে অবমুক্তির (রিলিজ) তারিখ এবং নতুন কর্মস্থলে যোগদানের তারিখ ও পূর্বাহ্ণ/অপরাহ্ণ উল্লেখ করুন। অবমুক্তিপত্রের কপি সংযুক্তি হিসেবে দিন। বদলির আদেশে যোগদানের সময়সীমা দেওয়া থাকলে সেই সীমার মধ্যেই যোগ দিন; দেরি হলে কারণসহ কর্তৃপক্ষকে আগেই জানান।</p>\n<h2>ছুটি শেষে যোগদান পত্র</h2>\n<p>অর্জিত, মাতৃত্বকালীন বা শিক্ষা ছুটি শেষে ফিরলে পত্রে ছুটি মঞ্জুরির আদেশের স্মারক নম্বর ও তারিখ, ছুটির ধরন ও সময়কাল এবং আজকের যোগদানের তারিখ লিখুন। অসুস্থতাজনিত ছুটির পর ফিরলে অনেক ক্ষেত্রে চিকিৎসকের ফিটনেস সনদ সংযুক্ত করতে হয় — আপনার ছুটির আদেশ ও দপ্তরের নিয়ম মিলিয়ে নিন। ছুটির মেয়াদ শেষের আগেই ফিরতে চাইলে ছুটি সংক্ষিপ্তকরণের অনুমতি লাগবে কি না, কর্তৃপক্ষের কাছে জেনে নিন।</p>\n<h2>ইমেইলে জয়েনিং লেটার পাঠানোর নিয়ম</h2>\n<p>বেসরকারি প্রতিষ্ঠানে অনেক সময় ইমেইলেই যোগদান নিশ্চিত করতে বলা হয়। বিষয়ে লিখুন \"Joining Letter — [আপনার নাম], [পদ]\"। মূল অংশে নিয়োগপত্রের তারিখ উল্লেখ করে যোগদানের তারিখ নিশ্চিত করুন, আর স্বাক্ষরিত পত্রের স্ক্যান PDF সংযুক্ত করুন। PDF বানানো ও সাইজ কমানোর কাজে লাগবে <a href=\"/blogs/pdf-rojer-5-kaj/\">PDF নিয়ে রোজকার ৫ কাজ</a>। পাঠানোর পর প্রাপ্তি নিশ্চিতকরণ চেয়ে নিন, আর পাঠানো মেইলটি সংরক্ষণ করুন।</p>\n<h2>যোগদানের দিন কাগজপত্র চেকলিস্ট</h2>\n<ul><li>নিয়োগপত্রের মূল কপি ও ফটোকপি</li><li>শিক্ষাগত যোগ্যতার সনদ ও নম্বরপত্রের কপি (মূল কপি দেখানোর জন্য সঙ্গে রাখুন)</li><li>জাতীয় পরিচয়পত্রের কপি</li><li>পাসপোর্ট সাইজ ছবি (বিজ্ঞপ্তিতে যত কপি চাওয়া হয়েছে)</li><li>নাগরিকত্ব ও চারিত্রিক সনদ, যেখানে প্রযোজ্য</li><li>স্বাস্থ্য ফিটনেস সনদ ও পুলিশ ভেরিফিকেশন ফরম, যেখানে প্রযোজ্য</li><li>ব্যাংক হিসাবের তথ্য, বেতনের জন্য চাওয়া হলে</li></ul>\n<p>ঠিক কোন কাগজ লাগবে তা বিজ্ঞপ্তি ও নিয়োগপত্রেই বলা থাকে — এই তালিকা সাধারণ ধারণার জন্য, চূড়ান্ত তালিকা আপনার নিয়োগপত্র অনুযায়ী মিলিয়ে নিন।</p>\n<h2>যোগদান পত্রে সাধারণ ভুল</h2>\n<ul><li>নিয়োগপত্রের স্মারক নম্বর বা তারিখ ভুল/বাদ দেওয়া</li><li>পূর্বাহ্ণ/অপরাহ্ণ না লেখা, বা ভুল লেখা</li><li>ভুল কর্তৃপক্ষ বরাবর পত্র দেওয়া, মাধ্যম বাদ দেওয়া</li><li>নাম, পদের নাম বা তারিখে নিয়োগপত্রের সঙ্গে অমিল</li><li>স্বাক্ষর আবেদন ফরমের স্বাক্ষরের সঙ্গে না মেলা</li><li>রিসিভ কপি না রাখা — পরে যোগদানের তারিখ নিয়ে প্রশ্ন উঠলে প্রমাণ থাকে না</li></ul>\n<p>যোগদানের পর সার্ভিস বুক খোলা হলে তাতে যোগদানের তারিখ, পদ ও বেতন স্কেল ঠিকমতো উঠেছে কি না দেখে নিন; ভুল থাকলে শুরুতেই সংশোধনের আবেদন করুন।</p>\n<h2>সাধারণ প্রশ্ন</h2>\n<div class=\"blog-faq\"><details open><summary>যোগদান পত্র কাকে দিতে হয়?</summary><p>নিয়োগপত্রে যাঁর কাছে যোগদান করতে বলা হয়েছে, তাঁর বরাবর। প্রতিষ্ঠান প্রধানের মাধ্যমে পাঠাতে হলে মাধ্যমে তাঁর পদবি লিখুন।</p></details><details><summary>যোগদান পত্রে পূর্বাহ্ণ/অপরাহ্ণ কেন লিখতে হয়?</summary><p>যোগদানের দিনের কোন বেলায় কাজ শুরু করেছেন তা রেকর্ডে স্পষ্ট রাখতে। দুপুর ১২টার আগে যোগ দিলে সাধারণত পূর্বাহ্ণ, পরে হলে অপরাহ্ণ লেখা হয়।</p></details><details><summary>নিয়োগপত্রের তারিখের মধ্যে যোগ দিতে না পারলে কী হবে?</summary><p>কারণ জানিয়ে আগেই কর্তৃপক্ষের কাছে সময় বাড়ানোর আবেদন করুন। অনুমতি ছাড়া দেরি করলে নিয়োগ বাতিল হতে পারে — শর্ত নিয়োগপত্রেই লেখা থাকে।</p></details><details><summary>শিক্ষক যোগদান পত্র কার বরাবর লিখব?</summary><p>সাধারণত প্রাথমিকে উপজেলা শিক্ষা অফিসার বরাবর প্রধান শিক্ষকের মাধ্যমে, আর এনটিআরসিএর সুপারিশে মাধ্যমিকে প্রধান শিক্ষক/সুপার বরাবর। চূড়ান্ত নির্দেশনা আপনার নিয়োগপত্র/সুপারিশপত্রেই থাকবে।</p></details><details><summary>ছুটি শেষে যোগদানে কী কী লাগে?</summary><p>ছুটি মঞ্জুরির আদেশের স্মারক ও সময়কাল উল্লেখ করে যোগদান পত্র; অসুস্থতাজনিত ছুটি হলে ফিটনেস সনদ লাগতে পারে। দপ্তরের নিয়ম মিলিয়ে নিন।</p></details><details><summary>ইমেইলে জয়েনিং লেটার পাঠানো যায় কি?</summary><p>প্রতিষ্ঠান চাইলে যায়। স্বাক্ষরিত পত্রের স্ক্যান PDF সংযুক্ত করে পাঠান এবং প্রাপ্তি নিশ্চিতকরণ নিন। সরকারি চাকরিতে সাধারণত সশরীরে যোগদানই নিয়ম।</p></details><details><summary>রিসিভ কপি কেন রাখব?</summary><p>গ্রহণের সিল বা ডায়েরি নম্বরসহ কপিটাই আপনার যোগদানের তারিখের প্রমাণ। বেতন, সার্ভিস বুক বা জ্যেষ্ঠতা নিয়ে পরে প্রশ্ন উঠলে এটি কাজে লাগে।</p></details></div>\n<h2>শেষ কথা</h2>\n<p>যোগদান পত্র ছোট কাগজ, কিন্তু চাকরির রেকর্ডে এর ওজন বড়। স্মারক নম্বর, তারিখ আর পূর্বাহ্ণ/অপরাহ্ণ — এই তিনটি মিলিয়ে লিখুন, কাগজপত্র গুছিয়ে নিন, আর রিসিভ কপি অবশ্যই রাখুন। চাকরির আবেদনের আগের ধাপের জন্য দেখুন <a href=\"/blogs/professional-cv-banano-guide/\">সিভি বানানোর গাইড</a>।</p>\n<h2>আরও পড়ুন</h2>\n<ul><li><a href=\"/blogs/professional-cv-banano-guide/\">প্রফেশনাল সিভি বানানোর গাইড</a> — সরকারি জীবনবৃত্তান্ত বনাম কর্পোরেট সিভি।</li><li><a href=\"/blogs/prottoyonpotro-nite-ki-lage/\">প্রত্যয়নপত্র নিতে কী লাগে</a> — নাগরিক ও চারিত্রিক সনদের নিয়ম।</li><li><a href=\"/blogs/halafnama-guide/\">হলফনামা গাইড</a> — যোগদানে হলফনামা চাইলে কীভাবে করবেন।</li><li><a href=\"/blogs/pdf-rojer-5-kaj/\">PDF নিয়ে রোজকার ৫ কাজ</a> — কাগজপত্র স্ক্যান করে PDF বানানো।</li><li><a href=\"/blogs/category/sarkari-seba/\">সরকারি সেবা ক্যাটাগরির সব গাইড</a></li></ul>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/professional-cv-banano-guide/\">সিভি বানানোর গাইড</a></li><li><a href=\"/blogs/prottoyonpotro-nite-ki-lage/\">প্রত্যয়নপত্র/নাগরিক সনদ নিতে কী লাগে</a></li><li><a href=\"/blogs/warish-sonod-guide/\">ওয়ারিশ সনদ গাইড</a></li><li><a href=\"/blogs/halafnama-guide/\">হলফনামা গাইড</a></li><li><a href=\"/blogs/pdf-rojer-5-kaj/\">PDF নিয়ে রোজকার ৫ কাজ</a></li><li><a href=\"/blogs/repdoc-blog-welcome/\">Repdoc ব্লগে স্বাগতম</a></li></ul>\n",
 "cover_image": "blogs/uploads/cover-35-joining.webp",
 "cover_alt": "অফিসে নতুন কর্মী ফোল্ডার হাতে কর্মকর্তার কাছে যোগদান পত্র জমা দিচ্ছেন, ডেস্কের পেছনে জানালা ও দেয়ালঘড়ি — নেভি-নীল ফ্ল্যাট ইলাস্ট্রেশন, ছবিতে কোনো লেখা নেই",
 "status": "published",
 "featured": 0,
 "meta_title": "জয়েনিং লেটার ও যোগদান পত্র লেখার নিয়ম — নমুনাসহ গাইড | Repdoc",
 "meta_desc": "যোগদান পত্র লেখার নিয়ম, সরকারি চাকরি ও শিক্ষক যোগদানের বাংলা-ইংরেজি নমুনা, বদলি ও ছুটি শেষে যোগদান, ইমেইলে জয়েনিং আর কাগজপত্র চেকলিস্ট।",
 "official_topic": "chakri",
 "related_tool_label": "",
 "related_tool_url": "",
 "tags": "জয়েনিং লেটার, যোগদান পত্র, যোগদান পত্র লেখার নিয়ম, joining letter format, শিক্ষক যোগদান পত্র, ছুটি শেষে যোগদান, সরকারি চাকরি"
}
JOINING_JSON;
$p = json_decode($postJson, true);
if (!is_array($p)) { echo "JSON DECODE FAILED\n"; exit; }
$p['category_id'] = $catId;
$p['published_at'] = date('Y-m-d H:i:s');
$urls = [];
$st = $db->prepare('SELECT id FROM blog_posts WHERE slug = ?');
$st->execute([$p['slug']]);
$existing = (int) ($st->fetchColumn() ?: 0);
if ($existing > 0) { echo "post exists id=$existing\n"; }
else {
    $id = blog_admin_save_post($p, 0);
    echo $id > 0 ? "post created id=$id\n" : "post FAILED\n";
    if ($id > 0) $urls[] = repdoc_canonical('blogs/' . $p['slug'] . '/');
}
// Backlink sweep (rule 7b): add link into related posts' সম্পর্কিত গাইড list.
$newLi = '<li><a href="/blogs/joining-letter-guide/">জয়েনিং লেটার ও যোগদান পত্র লেখার নিয়ম</a></li>';
foreach (['professional-cv-banano-guide','prottoyonpotro-nite-ki-lage','halafnama-guide','pdf-rojer-5-kaj','repdoc-blog-welcome'] as $slug) {
    $post = blog_post_by_slug($slug, true);
    if (!$post) { echo "NOT FOUND $slug\n"; continue; }
    $c = (string) $post['content_html'];
    if (strpos($c, 'href="/blogs/joining-letter-guide/"') !== false) { echo "SKIP linked $slug\n"; continue; }
    $pos = strpos($c, '<h2>সম্পর্কিত গাইড</h2>');
    if ($pos === false) $pos = strpos($c, '<h2>আরও পড়ুন</h2>');
    if ($pos !== false) {
        $ulEnd = strpos($c, '</ul>', $pos);
        if ($ulEnd === false) { echo "ABORT no list $slug\n"; continue; }
        $c = substr($c, 0, $ulEnd) . $newLi . substr($c, $ulEnd);
    } else {
        $c .= "\n<h2>সম্পর্কিত গাইড</h2>\n<ul>" . $newLi . '</ul>' . "\n";
    }
    $d = $post; unset($d['cat_slug'], $d['cat_name']);
    $d['content_html'] = $c;
    $d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
    $saved = blog_admin_save_post($d, (int) $post['id']);
    echo ($saved > 0 ? "BACKLINK $slug\n" : "SAVE FAILED $slug\n");
    if ($saved > 0) $urls[] = repdoc_canonical('blogs/' . $slug . '/');
}
$urls[] = repdoc_canonical('blogs/category/sarkari-seba/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit($urls);
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
echo "DONE\n";
