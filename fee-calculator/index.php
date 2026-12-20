<?php
declare(strict_types=1);

/**
 * Repdoc — দলিল রেজিস্ট্রি খরচ ক্যালকুলেটর (PUBLIC, no login).
 * Route: /fee-calculator/
 *
 * সাফ কবলা, হেবা ও বণ্টননামা দলিলের সরকারি ফি ও করের আনুমানিক
 * হিসাব — সম্পূর্ণ ব্রাউজারেই হয় (assets/feecalc.js); সব হার
 * একটিমাত্র ডেটা-ফাইলে: assets/rates.js (নিবন্ধন অধিদপ্তরের
 * হার তালিকা, সর্বশেষ যাচাই ৬ ডিসেম্বর ২০২৬)।
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/catalog.php';

$SEO_TITLE = 'দলিল রেজিস্ট্রি খরচ ক্যালকুলেটর — সাফ কবলা, হেবা, বণ্টননামার ফি হিসাব | Repdoc';
$SEO_DESC  = 'দলিল রেজিস্ট্রি করতে কত খরচ হবে? দলিলের ধরন, মূল্য আর এলাকা দিলেই সাফ কবলা, হেবা ও বণ্টননামার স্ট্যাম্প শুল্ক, রেজিস্ট্রেশন ফি, স্থানীয় সরকার করসহ খাত অনুযায়ী আনুমানিক হিসাব — নিবন্ধন অধিদপ্তরের হার তালিকা অনুযায়ী, সম্পূর্ণ ফ্রি।';
$CANON     = repdoc_canonical('fee-calculator/');
$HOME      = repdoc_url('/');
$LOGIN_URL = repdoc_url('public/login/');
$APPLY_URL = repdoc_url('Entrepreneur/apply/');
$currentUser = current_user();
$dashUrl     = $currentUser !== null ? repdoc_panel_home() : $LOGIN_URL;
$userBalance = $currentUser !== null ? (int) user_balance((int) $currentUser['id']) : 0;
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
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'দলিল রেজিস্ট্রি খরচ ক্যালকুলেটর', 'item' => $CANON],
    ],
]);
repdoc_jsonld([
    '@type'             => 'WebApplication',
    '@id'               => $CANON . '#app',
    'name'              => 'দলিল রেজিস্ট্রি খরচ ক্যালকুলেটর',
    'url'               => $CANON,
    'applicationCategory' => 'FinanceApplication',
    'operatingSystem'   => 'Any',
    'inLanguage'        => 'bn',
    'isPartOf'          => ['@id' => repdoc_canonical() . '#website'],
    'offers'            => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'BDT'],
]);
?>
<link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/shell.css?v=10')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/home.css?v=6')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/catalog.css?v=5')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=10')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=3')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('fee-calculator/assets/feecalc.css?v=1')) ?>">
</head>
<body class="catalog-page feecalc-page">
<?php
repdoc_catalog_sprite();
repdoc_catalog_header([
    'home'      => $HOME,
    'login'     => $LOGIN_URL,
    'apply'     => $APPLY_URL,
    'dashboard' => $dashUrl,
    'user'      => $currentUser,
    'balance'   => $userBalance,
    'active'    => '',
]);
?>

<main class="feecalc-main">
  <section class="fc-hero">
    <div class="fc-wrap">
      <h1><span class="material-icons" aria-hidden="true">calculate</span>দলিল রেজিস্ট্রি খরচ ক্যালকুলেটর</h1>
      <p>দলিলের ধরন, মূল্য আর এলাকা দিলেই সরকারি ফি ও করের আনুমানিক হিসাব — খাত অনুযায়ী আলাদা করে।</p>
    </div>
  </section>

  <section class="fc-calc-section">
    <div class="fc-wrap">
      <div class="fc-calc-card">
        <div class="fc-calc-grid">
          <!-- ================= INPUTS ================= -->
          <form class="fc-calc-inputs" id="calcForm" autocomplete="off">
            <div class="fc-field">
              <span class="fc-field-label" id="deedTypeLabel">দলিলের ধরন</span>
              <div class="fc-deed-options" role="radiogroup" aria-labelledby="deedTypeLabel">
                <button type="button" class="fc-deed-opt is-active" data-deed="safKabala" role="radio" aria-checked="true">সাফ কবলা<span class="fc-sub">বিক্রয় দলিল</span></button>
                <button type="button" class="fc-deed-opt" data-deed="heba" role="radio" aria-checked="false">হেবা<span class="fc-sub">দানের ঘোষণা</span></button>
                <button type="button" class="fc-deed-opt" data-deed="bonton" role="radio" aria-checked="false">বণ্টননামা<span class="fc-sub">অংশ বণ্টন</span></button>
              </div>
            </div>

            <div class="fc-field" id="valueField">
              <label class="fc-field-label" for="valueInput" id="valueLabel">দলিল মূল্য (টাকা)</label>
              <input class="fc-money-input" id="valueInput" type="text" inputmode="numeric"
                     value="১০,০০,০০০" aria-describedby="valueHelper">
              <p class="fc-helper" id="valueHelper" hidden>আইন অনুযায়ী হিসাবের ভিত্তি হলো বণ্টনকৃত সম্পত্তির মোট মূল্য থেকে বৃহত্তম এক পক্ষের অংশের মূল্য বাদ দেওয়া অঙ্ক।</p>
            </div>

            <div class="fc-field" id="areaField">
              <span class="fc-field-label" id="areaLabel">এলাকার ধরন</span>
              <div class="fc-area-options" role="radiogroup" aria-labelledby="areaLabel">
                <label>
                  <input type="radio" name="area" value="city">
                  <span>সিটি কর্পোরেশন / ক্যান্টনমেন্ট</span>
                  <span class="fc-rate">২%</span>
                </label>
                <label>
                  <input type="radio" name="area" value="pourashava">
                  <span>পৌরসভা</span>
                  <span class="fc-rate">৩%</span>
                </label>
                <label>
                  <input type="radio" name="area" value="union" checked>
                  <span>ইউনিয়ন / অন্যান্য</span>
                  <span class="fc-rate">৩%</span>
                </label>
              </div>
              <p class="fc-helper">পৌরসভার স্থানীয় সরকার করের হার এলাকাভেদে বদলাতে পারে — সাব-রেজিস্ট্রি অফিসে যাচাই করে নিন।</p>
            </div>

            <div class="fc-field" id="sourceField">
              <label class="fc-field-label" for="sourceInput">উৎস করের হার (%) — ঐচ্ছিক</label>
              <div class="fc-input-row">
                <input class="fc-plain-input" id="sourceInput" type="text" inputmode="decimal"
                       placeholder="যেমন: ৪" aria-describedby="sourceHelper">
                <span class="fc-input-suffix">%</span>
              </div>
              <p class="fc-helper" id="sourceHelper">উৎস কর মৌজা অনুযায়ী বদলায়। আপনার মৌজার হার নিবন্ধন অধিদপ্তরের সাইট (dolil.gov.bd / rd.gov.bd) থেকে জেনে বসান। ফাঁকা রাখলে উৎস কর হিসাবে ধরা হবে না।</p>
            </div>

            <div class="fc-field">
              <label class="fc-field-label" for="pagesInput">দলিলের পৃষ্ঠা সংখ্যা</label>
              <input class="fc-plain-input" id="pagesInput" type="text" inputmode="numeric"
                     value="১০" aria-describedby="pagesHelper">
              <p class="fc-helper" id="pagesHelper">এন-ফি ও এনএন-ফি প্রতি ৩০০ শব্দের পৃষ্ঠা বা তার অংশের হিসাবে ধরা হয়।</p>
            </div>
          </form>

          <!-- ================= RESULTS ================= -->
          <div class="fc-calc-results" aria-live="polite">
            <h2 class="fc-results-head"><span class="material-icons" aria-hidden="true">receipt_long</span>খরচের হিসাব</h2>
            <p class="fc-results-sub" id="resultsSub"></p>
            <ul class="fc-lines" id="lines"></ul>
            <div class="fc-total-row">
              <span class="fc-t-label">মোট আনুমানিক খরচ</span>
              <span class="fc-t-amt" id="totalAmt">—</span>
            </div>
            <p class="fc-deed-note" id="deedNote" hidden></p>
            <p class="fc-disclaimer">এটি আনুমানিক হিসাব। চূড়ান্ত খরচ সাব-রেজিস্ট্রি অফিস নির্ধারণ করে — দলিল মূল্য সরকারি মৌজা-মূল্যের চেয়ে কম হলে হিসাব বদলাতে পারে। দলিল লেখকের ফি এই হিসাবে নেই।</p>
            <p class="fc-source-line" id="sourceLine"></p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="fc-how">
    <div class="fc-wrap">
      <h2>কীভাবে হিসাব হয়</h2>
      <div class="fc-how-grid">
        <article class="fc-how-card">
          <h3><span class="material-icons" aria-hidden="true">sell</span>সাফ কবলা</h3>
          <p>স্ট্যাম্প শুল্ক মূল্যের ১.৫%, রেজিস্ট্রেশন ফি ১% (সর্বনিম্ন ১০০ টাকা) আর এলাকাভেদে স্থানীয় সরকার কর ২% বা ৩%। এর সঙ্গে হলফনামা, ই-ফি, পৃষ্ঠা অনুযায়ী এন-ফি ও এনএন-ফি এবং কোর্ট ফি যোগ হয়; উৎস কর মৌজার হার অনুযায়ী আলাদা।</p>
        </article>
        <article class="fc-how-card">
          <h3><span class="material-icons" aria-hidden="true">volunteer_activism</span>হেবা</h3>
          <p>তালিকাভুক্ত নিকটাত্মীয়দের মধ্যে হেবায় স্ট্যাম্প শুল্ক ১,০০০ টাকা ও রেজিস্ট্রেশন ফি মাত্র ১০০ টাকা — দলিল মূল্যের ওপর কোনো শতকরা ফি নেই। স্থানীয় সরকার কর ও উৎস কর প্রযোজ্য নয়; হলফনামা, ই-ফি, এন-ফি, এনএন-ফি ও কোর্ট ফি যোগ হয়।</p>
        </article>
        <article class="fc-how-card">
          <h3><span class="material-icons" aria-hidden="true">call_split</span>বণ্টননামা</h3>
          <p>স্ট্যাম্প শুল্ক ১০০ টাকা; রেজিস্ট্রেশন ফি বণ্টনযোগ্য মূল্যের ধাপ অনুযায়ী ৫০০ থেকে ২,০০০ টাকা পর্যন্ত। স্থানীয় সরকার কর প্রযোজ্য নয়। সঙ্গে হলফনামা, ই-ফি, পৃষ্ঠা অনুযায়ী এন-ফি ও এনএন-ফি এবং কোর্ট ফি যোগ হয়।</p>
        </article>
      </div>
    </div>
  </section>
</main>

<?php repdoc_catalog_footer(['home' => $HOME, 'login' => $LOGIN_URL, 'apply' => $APPLY_URL, 'guide_href' => repdoc_url('/') . '#guide']); ?>

<script src="<?= e(repdoc_url('src/assets/js/catalog.js?v=1')) ?>" defer></script>
<script src="<?= e(repdoc_url('fee-calculator/assets/rates.js?v=1')) ?>"></script>
<script src="<?= e(repdoc_url('fee-calculator/assets/feecalc.js?v=1')) ?>"></script>
</body>
</html>
