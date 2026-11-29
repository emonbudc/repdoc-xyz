<?php
declare(strict_types=1);

/**
 * Repdoc — PUBLIC Pdf Tools hub (free, no login).
 * Route: /pdf-tools/ — tools grouped by category; each card opens its
 * own tool page at /pdf-tools/<slug>/.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/pdf_tools.php';
require_once dirname(__DIR__) . '/src/pdf_tools_public.php';
require_once __DIR__ . '/_chrome.php';

$SEO_TITLE = 'Pdf Tools — ফ্রি অনলাইন PDF টুলস | Repdoc';
$SEO_DESC  = 'PDF মার্জ, স্প্লিট, কমপ্রেস, রোটেট, ওয়াটারমার্ক, PDF থেকে JPG ও JPG থেকে PDFসহ ১৫টি ফ্রি অনলাইন PDF টুল — লগইন ছাড়াই, ফাইল সংরক্ষণ হয় না।';
$CANON     = repdoc_canonical('pdf-tools/');
$defs      = pdf_pub_defs();
$cats      = pdf_pub_categories();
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
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Pdf Tools', 'item' => $CANON],
    ],
]);
$items = [];
$i = 0;
foreach ($defs as $slug => $def) {
    $items[] = ['@type' => 'ListItem', 'position' => ++$i, 'name' => $def['title'], 'url' => repdoc_canonical('pdf-tools/' . $slug . '/')];
}
repdoc_jsonld([
    '@type'           => 'ItemList',
    '@id'             => $CANON . '#tools',
    'name'            => 'Repdoc Pdf Tools',
    'numberOfItems'   => count($items),
    'itemListElement' => $items,
]);
?>
<link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('pdf-tools/assets/app.css?v=1')) ?>">
</head>
<body class="pub-body">
<?= pdf_pub_topbar() ?>
<main class="pub-wrap">
  <section class="pub-hero">
    <p class="pub-kicker">সম্পূর্ণ ফ্রি · লগইন লাগবে না</p>
    <h1>Pdf Tools</h1>
    <p class="pub-lead">PDF নিয়ে প্রতিদিনের সব কাজ — মার্জ, স্প্লিট, কমপ্রেস, কনভার্ট, ওয়াটারমার্ক, পাসওয়ার্ড। ফাইল আপলোড করুন, কাজ শেষে ডাউনলোড করুন। আপনার ফাইল সার্ভারে জমা থাকে না।</p>
  </section>

  <?php foreach ($cats as $catKey => $catLabel): ?>
    <section class="pub-cat" aria-label="<?= e($catLabel) ?>">
      <h2><?= e($catLabel) ?></h2>
      <div class="pub-grid">
        <?php foreach ($defs as $slug => $def): if ($def['cat'] !== $catKey) continue; ?>
          <a class="pub-card" href="<?= e(repdoc_url('pdf-tools/' . $slug . '/')) ?>">
            <span class="pub-card-en"><?= e($def['en']) ?></span>
            <strong><?= e($def['title']) ?></strong>
            <span class="pub-card-desc"><?= e($def['desc']) ?></span>
            <span class="pub-card-go">টুলটি খুলুন →</span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>

  <section class="pub-steps">
    <h2>কীভাবে কাজ করে</h2>
    <ol>
      <li><strong>ফাইল আপলোড করুন</strong> — সর্বোচ্চ ২৫ MB, PDF বা ছবি।</li>
      <li><strong>অপশন বেছে প্রসেস করুন</strong> — কয়েক সেকেন্ডেই তৈরি।</li>
      <li><strong>ডাউনলোড করুন</strong> — ফলাফল ১০ মিনিট পর্যন্ত ডাউনলোড করা যাবে, তারপর সব মুছে যায়।</li>
    </ol>
  </section>

  <section class="pub-pro">
    <div>
      <h2>অপারেটরদের জন্য আরও Pdf Tools</h2>
      <p>জন্ম নিবন্ধন বইয়ের PDF থেকে JSON ও ভোটার লিস্ট PDF কনভার্টার — সাবস্ক্রিপশনসহ অপারেটর প্যানেলে।</p>
    </div>
    <a class="pub-btn" href="https://tools.repdoc.xyz/tools/pdf-tools/">কনভার্টার হাব →</a>
  </section>
</main>
<?= pdf_pub_footer() ?>
</body>
</html>
