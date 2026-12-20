<?php
declare(strict_types=1);

/**
 * Repdoc — PUBLIC Temp Mail (free, no login).
 * Route: /temp-mail/ — disposable inbox powered by the mail.tm API.
 * The tool itself runs through temp-mail/api.php + assets/app.js; the
 * mailbox lives in the visitor's session only (src/temp_mail.php).
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/temp_mail.php';
require_once __DIR__ . '/_chrome.php';

$SEO_TITLE = 'Temp Mail — ফ্রি টেম্পরারি ইমেইল | Repdoc';
$SEO_DESC  = 'লগইন ছাড়াই ফ্রি টেম্পরারি ইমেইল — নিজের পছন্দের নামে ডিসপোজেবল অ্যাড্রেস বানান, OTP ও ভেরিফিকেশন মেইল সঙ্গে সঙ্গে পড়ুন। আপনার আসল ইমেইল ঠিকানা গোপন থাকুক।';
$CANON     = repdoc_canonical('temp-mail/');
$DOMAIN    = tm_preferred_domain();

$FAQS = [
    ['টেম্প মেইল কী?', 'টেম্প মেইল বা ডিসপোজেবল ইমেইল হলো একবার/স্বল্পমেয়াদে ব্যবহারের ইমেইল অ্যাড্রেস। সাইনআপ, OTP বা ভেরিফিকেশন মেইল পেতে আসল ইমেইল ঠিকানা না দিয়ে এই অ্যাড্রেস ব্যবহার করা যায় — ফলে আপনার আসল ইনবক্স স্প্যামমুক্ত থাকে।'],
    ['নিজের পছন্দের নামে অ্যাড্রেস বানানো যাবে?', 'যাবে। নামের ঘরে ইংরেজি অক্ষর ও সংখ্যা দিয়ে নিজের পছন্দের নাম লিখুন — নামটি খালি থাকলেই অ্যাড্রেস তৈরি হয়ে যাবে। না চাইলে এক ক্লিকে র‍্যান্ডম অ্যাড্রেসও নেওয়া যায়।'],
    ['মেইল কতক্ষণ থাকে?', 'অ্যাড্রেস ও মেইল আপনার এই ব্রাউজার সেশনেই বেঁধে থাকে। তবে দীর্ঘদিন অব্যবহৃত অ্যাকাউন্ট প্রোভাইডার মুছে দিতে পারে — তাই গুরুত্বপূর্ণ কিছু এই ইনবক্সে রাখবেন না।'],
    ['এই অ্যাড্রেস দিয়ে মেইল পাঠানো যাবে?', 'না। এই সেবা শুধু মেইল গ্রহণের জন্য — পাঠানোর সুবিধা নেই।'],
    ['ব্যাংক বা আর্থিক সেবায় ব্যবহার করা যাবে?', 'করা উচিত নয়। ব্যাংক, মোবাইল ব্যাংকিং, প্রধান সামাজিক অ্যাকাউন্ট বা যেকোনো গুরুত্বপূর্ণ সেবায় আপনার স্থায়ী আসল ইমেইলই ব্যবহার করুন। টেম্প মেইল শুধু হালকা সাইনআপ ও যাচাইয়ের কাজের জন্য।'],
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($SEO_TITLE) ?></title>
<meta name="description" content="<?= e($SEO_DESC) ?>">
<meta name="theme-color" content="#0B1424">
<?php
repdoc_seo_head([
    'title'       => $SEO_TITLE,
    'description' => $SEO_DESC,
    'canonical'   => $CANON,
    'type'        => 'website',
    'locale'      => 'bn_BD',
]);
repdoc_jsonld([
    '@type'       => 'WebPage',
    '@id'         => $CANON . '#page',
    'name'        => $SEO_TITLE,
    'url'         => $CANON,
    'description' => $SEO_DESC,
    'inLanguage'  => 'bn',
    'isPartOf'    => ['@id' => repdoc_canonical() . '#website'],
    'breadcrumb'  => ['@id' => $CANON . '#breadcrumb'],
]);
repdoc_jsonld([
    '@type'           => 'BreadcrumbList',
    '@id'             => $CANON . '#breadcrumb',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => repdoc_canonical()],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Temp Mail', 'item' => $CANON],
    ],
]);
$faqEntities = [];
foreach ($FAQS as [$q, $a]) {
    $faqEntities[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]];
}
repdoc_jsonld([
    '@type'      => 'FAQPage',
    '@id'        => $CANON . '#faq',
    'mainEntity' => $faqEntities,
]);
?>
<link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('temp-mail/assets/app.css?v=2')) ?>">
</head>
<body class="pub-body">
<?= tm_topbar() ?>
<main class="pub-wrap">
  <section class="pub-hero">
    <p class="pub-kicker">সম্পূর্ণ ফ্রি · লগইন লাগবে না</p>
    <h1>Temp Mail — টেম্পরারি ইমেইল</h1>
    <p class="pub-lead">সাইনআপ বা OTP-র জন্য আসল ইমেইল ঠিকানা দিতে না চাইলে এখান থেকে একটা ডিসপোজেবল অ্যাড্রেস নিন। নিজের পছন্দের নামেও বানানো যায় — মেইল এলে ইনবক্সে সঙ্গে সঙ্গে দেখা যাবে।</p>
  </section>

  <section class="pub-panel tm-panel" aria-label="টেম্প মেইল টুল">
    <div id="tmCreate">
      <form id="tmCreateForm" autocomplete="off">
        <label class="tm-label" for="tmName">নিজের পছন্দের নামে বানান</label>
        <div class="tm-name-row">
          <input id="tmName" type="text" inputmode="text" autocapitalize="none" spellcheck="false" placeholder="যেমন: rahim.shop" maxlength="30">
          <span class="tm-suffix" id="tmSuffix">@<?= e($DOMAIN ?? 'euploading.com') ?></span>
        </div>
        <p class="tm-hint">শুধু ইংরেজি ছোট হাতের অক্ষর, সংখ্যা, ডট, ড্যাশ ও আন্ডারস্কোর — ৩ থেকে ৩০ অক্ষর। নাম খালি থাকলেই তৈরি হবে।</p>
        <button class="pub-btn pub-btn-big" id="tmCreateBtn" type="submit"><span class="material-icons" aria-hidden="true">mark_email_read</span> অ্যাড্রেস তৈরি করুন</button>
      </form>
      <div class="tm-or"><span>অথবা</span></div>
      <button class="tm-ghost-btn" id="tmRandomBtn" type="button"><span class="material-icons" aria-hidden="true">shuffle</span> র‍্যান্ডম অ্যাড্রেস নিন</button>
    </div>

    <div id="tmInbox" hidden>
      <label class="tm-label">আপনার টেম্পরারি অ্যাড্রেস</label>
      <div class="tm-addr-row">
        <span class="tm-addr" id="tmAddrText"></span>
        <button class="tm-icon-btn" id="tmCopyBtn" type="button" title="ঠিকানা কপি করুন"><span class="material-icons" aria-hidden="true">content_copy</span></button>
      </div>
      <div class="tm-addr-actions">
        <button class="tm-ghost-btn" id="tmNewBtn" type="button"><span class="material-icons" aria-hidden="true">add_circle</span> নতুন অ্যাড্রেস</button>
        <button class="tm-ghost-btn tm-danger" id="tmDeleteBtn" type="button"><span class="material-icons" aria-hidden="true">delete</span> অ্যাড্রেস মুছুন</button>
      </div>

      <div class="tm-inbox-head">
        <h2>ইনবক্স</h2>
        <span class="tm-inbox-status" id="tmInboxStatus">অটো-রিফ্রেশ চালু আছে</span>
        <button class="tm-icon-btn" id="tmRefreshBtn" type="button" title="এখনই রিফ্রেশ"><span class="material-icons" aria-hidden="true">refresh</span></button>
      </div>
      <div id="tmListWrap">
        <p class="tm-empty" id="tmEmpty"><span class="material-icons" aria-hidden="true">inbox</span><br>ইনবক্স খালি — মেইল এলে এখানে দেখা যাবে।<br>অ্যাড্রেসটা কপি করে যেখানে দরকার সেখানে ব্যবহার করুন।</p>
        <ul class="tm-list" id="tmList"></ul>
      </div>

      <article id="tmMsgView" hidden>
        <button class="tm-ghost-btn" id="tmBackBtn" type="button"><span class="material-icons" aria-hidden="true">arrow_back</span> ইনবক্সে ফিরুন</button>
        <h3 id="tmMsgSubject"></h3>
        <p class="tm-msg-meta" id="tmMsgMeta"></p>
        <div class="tm-codes" id="tmCodes" hidden>
          <span class="tm-codes-label"><span class="material-icons" aria-hidden="true">pin</span> সম্ভাব্য কোড:</span>
          <span id="tmCodeChips"></span>
        </div>
        <div class="tm-msg-body" id="tmMsgBody"></div>
      </article>
    </div>
  </section>

  <section class="pub-steps">
    <h2>কীভাবে ব্যবহার করবেন</h2>
    <ol>
      <li>পছন্দের নাম লিখে (বা র‍্যান্ডম বোতামে) একটা অ্যাড্রেস তৈরি করুন।</li>
      <li>কপি বোতামে ঠিকানাটা কপি করে সাইনআপ/যাচাইয়ের ফর্মে বসান।</li>
      <li>মেইল এলেই এই পেজের ইনবক্সে দেখা যাবে — কোড থাকলে আলাদা করে বড় করে দেখানো হবে, এক ক্লিকে কপি করা যাবে।</li>
    </ol>
  </section>

  <section class="tm-caution">
    <h2><span class="material-icons" aria-hidden="true">warning</span> সতর্কতা</h2>
    <p>ব্যাংক, মোবাইল ব্যাংকিং (বিকাশ/নগদ), প্রধান ফেসবুক/গুগল অ্যাকাউন্ট বা যেকোনো গুরুত্বপূর্ণ সেবায় টেম্প মেইল ব্যবহার করবেন না — পরে ওই অ্যাকাউন্টে ঢোকার দরকার হলে এই ইনবক্স আর নাও পেতে পারেন। এটি শুধু হালকা সাইনআপ, OTP ও নিউজলেটার-জাতীয় কাজের জন্য।</p>
  </section>

  <section class="pub-steps">
    <h2>সাধারণ প্রশ্ন</h2>
    <?php foreach ($FAQS as [$q, $a]): ?>
      <h3 class="tm-faq-q"><?= e($q) ?></h3>
      <p class="tm-faq-a"><?= e($a) ?></p>
    <?php endforeach; ?>
  </section>
</main>
<?= tm_footer() ?>

<div class="pub-pop" id="tmPop" hidden>
  <div class="pub-pop-card">
    <p id="tmPopText"></p>
    <button class="pub-btn" id="tmPopClose" type="button">ঠিক আছে</button>
  </div>
</div>

<script>
window.TM_API = <?= json_encode(repdoc_url('temp-mail/api.php')) ?>;
window.TM_CSRF = <?= json_encode(csrf_token()) ?>;
</script>
<script src="<?= e(repdoc_url('temp-mail/assets/app.js?v=1')) ?>"></script>
</body>
</html>
