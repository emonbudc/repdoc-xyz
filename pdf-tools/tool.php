<?php
declare(strict_types=1);

/**
 * Repdoc — PUBLIC Pdf Tool page (one per tool).
 * Route: /pdf-tools/<slug>/ → pdf-tools/tool.php?tool=<slug> (.htaccess).
 * Upload form posts via AJAX to process.php; the result downloads from
 * download.php with the job token.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/pdf_tools.php';
require_once dirname(__DIR__) . '/src/pdf_tools_public.php';
require_once __DIR__ . '/_chrome.php';

$slug = strtolower(trim((string) ($_GET['tool'] ?? '')));
$defs = pdf_pub_defs();
if (!isset($defs[$slug])) {
    http_response_code(404);
    ?>
    <!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"><title>পাওয়া যায়নি | Repdoc</title></head>
    <body><main style="max-width:640px;margin:60px auto;font-family:sans-serif;padding:0 16px">
    <h1>টুলটি পাওয়া যায়নি</h1><p><a href="<?= e(repdoc_url('pdf-tools/')) ?>">সব Pdf Tools দেখুন</a></p>
    </main></body></html>
    <?php
    exit;
}
$def = $defs[$slug];
$cats = pdf_pub_categories();

/* V2 presentation: category colour class + thumbnail alt text (same as hub). */
$catCls = [
    'organize' => 'c-red',
    'optimize' => 'c-teal',
    'convert'  => 'c-blue',
    'edit'     => 'c-amber',
    'security' => 'c-violet',
];
$thumbAlt = [
    'merge'         => 'একাধিক PDF একত্র করে মার্জ করার ছবি',
    'split'         => 'PDF ফাইল ভাগ করে স্প্লিট করার ছবি',
    'extract-pages' => 'PDF থেকে পৃষ্ঠা বের করার ছবি',
    'remove-pages'  => 'PDF থেকে পৃষ্ঠা মোছার ছবি',
    'organize'      => 'PDF পৃষ্ঠা সাজানোর ছবি',
    'compress'      => 'PDF কমপ্রেস করে সাইজ ছোট করার ছবি',
    'repair'        => 'নষ্ট PDF রিপেয়ার করার ছবি',
    'pdf-to-jpg'    => 'PDF থেকে JPG ছবিতে কনভার্ট করার ছবি',
    'jpg-to-pdf'    => 'JPG ছবি থেকে PDF বানানোর ছবি',
    'rotate'        => 'PDF পৃষ্ঠা রোটেট করার ছবি',
    'watermark'     => 'PDF-তে ওয়াটারমার্ক বসানোর ছবি',
    'page-numbers'  => 'PDF-তে পৃষ্ঠা নম্বর বসানোর ছবি',
    'crop'          => 'PDF ক্রপ করার ছবি',
    'unlock'        => 'PDF আনলক করার ছবি',
    'protect'       => 'পাসওয়ার্ড দিয়ে PDF প্রোটেক্ট করার ছবি',
];

$SEO_TITLE = $def['title'] . ' — ফ্রি অনলাইন টুল | Repdoc Pdf Tools';
$SEO_DESC  = $def['desc'] . ' সম্পূর্ণ ফ্রি, লগইন ছাড়াই — ফাইল সার্ভারে সংরক্ষণ হয় না।';
$CANON     = repdoc_canonical('pdf-tools/' . $slug . '/');
$multi     = $def['input'] !== 'pdf';
$accept    = $def['input'] === 'images' ? '.jpg,.jpeg,.png' : '.pdf';
$fileLabel = $def['input'] === 'images' ? 'ছবি বেছে নিন (JPG/PNG)' : ($def['input'] === 'pdfs' ? 'PDF ফাইলগুলো বেছে নিন (২–১০টি)' : 'PDF ফাইল বেছে নিন');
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
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Pdf Tools', 'item' => repdoc_canonical('pdf-tools/')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $def['title'], 'item' => $CANON],
    ],
]);
$faqStep = match ($def['input']) {
    'pdfs'   => 'আপলোড বাক্সে ২–১০টি PDF বেছে নিন বা টেনে ছাড়ুন, দরকার হলে তালিকায় ক্রম বদলে নিন, তারপর “প্রসেস করুন” চাপুন — তৈরি ফাইলটি সঙ্গে সঙ্গে ডাউনলোড হয়ে যাবে।',
    'images' => 'আপলোড বাক্সে JPG/PNG ছবি বেছে নিন বা টেনে ছাড়ুন (একসঙ্গে একাধিক ছবিও চলে), তারপর “প্রসেস করুন” চাপুন — তৈরি ফাইলটি সঙ্গে সঙ্গে ডাউনলোড হয়ে যাবে।',
    default  => 'আপলোড বাক্সে PDF ফাইলটি বেছে নিন বা টেনে ছাড়ুন, দরকারি অপশন ঠিক করুন, তারপর “প্রসেস করুন” চাপুন — তৈরি ফাইলটি সঙ্গে সঙ্গে ডাউনলোড হয়ে যাবে।',
};
repdoc_jsonld([
    '@type'      => 'FAQPage',
    '@id'        => $CANON . '#faq',
    'mainEntity' => [
        ['@type' => 'Question', 'name' => $def['title'] . ' কীভাবে ব্যবহার করব?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $def['desc'] . ' ' . $faqStep]],
        ['@type' => 'Question', 'name' => 'এই টুল ব্যবহারে কি লগইন বা টাকা লাগে?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'না — সম্পূর্ণ ফ্রি, লগইন ছাড়াই ব্যবহার করা যায়। প্রতি ফাইল সর্বোচ্চ ২৫ MB।']],
        ['@type' => 'Question', 'name' => 'আমার ফাইল কি সার্ভারে জমা থাকে?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'না। ফাইল শুধু প্রসেসের জন্য সাময়িকভাবে থাকে; ফলাফল ডাউনলোডের ১০ মিনিট পর ও সর্বোচ্চ এক ঘণ্টার মধ্যে সব স্বয়ংক্রিয়ভাবে মুছে যায়।']],
    ],
]);
?>
<link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('pdf-tools/assets/app.css?v=2')) ?>">
</head>
<body class="pub-body">
<?= pdf_pub_topbar() ?>
<main class="pub-wrap">
  <nav class="pub-crumbs"><a href="<?= e(repdoc_url('/')) ?>">হোম</a> › <a href="<?= e(repdoc_url('pdf-tools/')) ?>">Pdf Tools</a> › <span><?= e($cats[$def['cat']] ?? '') ?></span> › <span aria-current="page"><?= e($def['title']) ?></span></nav>
  <section class="pub-tool-head">
    <span class="pub-tool-tile <?= e($catCls[$def['cat']] ?? 'c-red') ?>"><img src="<?= e(repdoc_url('pdf-tools/assets/thumbs/' . $slug . '.webp')) ?>" alt="<?= e($thumbAlt[$slug] ?? '') ?>" width="160" height="160"></span>
    <div class="pub-tool-txt">
      <p class="pub-kicker"><?= e($def['en']) ?></p>
      <h1><?= e($def['title']) ?></h1>
      <p class="pub-lead"><?= e($def['desc']) ?></p>
    </div>
  </section>

  <form class="pub-panel" id="pubForm" method="post" enctype="multipart/form-data" action="<?= e(repdoc_url('pdf-tools/process.php')) ?>" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="tool" value="<?= e($slug) ?>">
    <label class="pub-drop" id="pubDrop">
      <input type="file" id="pubFile" name="files[]" accept="<?= e($accept) ?>" <?= $multi ? 'multiple' : '' ?> hidden>
      <span class="pub-drop-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V6.5M12 6.5L8.2 10.3M12 6.5l3.8 3.8"/><path d="M4 16.5V19a1.5 1.5 0 0 0 1.5 1.5h13A1.5 1.5 0 0 0 20 19v-2.5"/></svg></span>
      <span class="pub-drop-title"><?= e($fileLabel) ?></span>
      <span class="pub-drop-sub">সর্বোচ্চ ২৫ MB প্রতি ফাইল · ফাইল সার্ভারে জমা থাকে না</span>
    </label>
    <div class="pub-chips" id="pubChips" hidden></div>

    <?php if ($def['fields'] !== []): ?>
      <div class="pub-fields">
        <?php foreach ($def['fields'] as $field): ?>
          <label class="pub-field">
            <span><?= e($field['label']) ?><?= !empty($field['required']) ? ' *' : '' ?></span>
            <?php if ($field['type'] === 'select'): ?>
              <select name="<?= e($field['name']) ?>">
                <?php foreach (($field['choices'] ?? []) as $val => $label): ?>
                  <option value="<?= e((string) $val) ?>" <?= (string) ($field['def'] ?? '') === (string) $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            <?php elseif ($field['type'] === 'number'): ?>
              <input type="number" name="<?= e($field['name']) ?>" value="<?= e((string) ($field['def'] ?? '')) ?>" min="<?= e((string) ($field['min'] ?? 0)) ?>" max="<?= e((string) ($field['max'] ?? '')) ?>">
            <?php else: ?>
              <input type="text" name="<?= e($field['name']) ?>" value="<?= e((string) ($field['def'] ?? '')) ?>" <?= !empty($field['required']) ? 'required' : '' ?>>
            <?php endif; ?>
            <?php if (!empty($field['hint'])): ?><small><?= e($field['hint']) ?></small><?php endif; ?>
          </label>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <button class="pub-btn pub-btn-big" id="pubSubmit" type="submit" disabled>প্রসেস করুন</button>
    <p class="pub-note" id="pubNote" hidden>প্রসেস হচ্ছে — বড় ফাইলে কিছুটা সময় লাগতে পারে…</p>
  </form>

  <section class="pub-panel pub-result" id="pubResult" hidden>
    <div class="pub-result-head">
      <span class="pub-result-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
      <h2>তৈরি হয়ে গেছে</h2>
    </div>
    <div class="pub-stats" id="pubStats"></div>
    <a class="pub-btn pub-btn-big" id="pubDownload" href="#" download>ডাউনলোড করুন</a>
    <p class="pub-note">ডাউনলোড লিংকটি ১০ মিনিট কাজ করবে — এরপর ফাইল মুছে যাবে।</p>
  </section>

  <section class="pub-more">
    <h2>আরও Pdf Tools</h2>
    <div class="pub-grid">
      <?php $shown = 0; foreach ($defs as $s2 => $d2): if ($s2 === $slug || $shown >= 4) continue; $shown++; ?>
        <a class="pub-card" href="<?= e(repdoc_url('pdf-tools/' . $s2 . '/')) ?>">
          <span class="thumb"><img src="<?= e(repdoc_url('pdf-tools/assets/thumbs/' . $s2 . '.webp')) ?>" alt="<?= e($thumbAlt[$s2] ?? '') ?>" loading="lazy"></span>
          <strong><?= e($d2['title']) ?></strong>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<?= pdf_pub_footer() ?>

<div class="pub-pop" id="pubPop" hidden>
  <div class="pub-pop-card" role="alertdialog" aria-modal="true">
    <span class="pub-pop-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 7.5V13"/><circle cx="12" cy="16.8" r=".4" fill="currentColor"/><path d="M10.3 4.1L3.6 16a2 2 0 0 0 1.7 3h13.4a2 2 0 0 0 1.7-3L13.7 4.1a2 2 0 0 0-3.4 0z"/></svg></span>
    <p id="pubPopMsg"></p>
    <button class="pub-btn" id="pubPopBtn" type="button">ঠিক আছে</button>
  </div>
</div>
<script src="<?= e(repdoc_url('pdf-tools/assets/app.js?v=1')) ?>" defer></script>
</body>
</html>
