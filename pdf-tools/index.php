<?php
declare(strict_types=1);

/**
 * Repdoc — PUBLIC PDF Tools hub (free, no login). V2 redesign.
 * Route: /pdf-tools/ — premium converter blocks first, then the free
 * tools grouped by category; each free card opens its own tool page at
 * /pdf-tools/<slug>/. Hub chrome (top bar + footer) is local to this
 * page; individual tool pages keep _chrome.php + app.css unchanged.
 */

// Guest page-cache readiness (same pattern as the homepage): when the
// request carries no session cookie, the visitor is a guest and the
// rendered page contains nothing per-user — so skip the session
// entirely (no Set-Cookie, no no-store limiter) and mark the response
// edge-cacheable for the Cloudflare guest cache rule. Requests WITH
// the cookie keep the exact previous behaviour (session, no-store).
$__pdfGuestCache = !isset($_COOKIE['repdoc_sid']) || (string) $_COOKIE['repdoc_sid'] === '';
if ($__pdfGuestCache) {
    define('REPDOC_NO_AUTO_SESSION', true);
}

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/pdf_tools.php';
require_once dirname(__DIR__) . '/src/pdf_tools_public.php';

$SEO_TITLE = 'PDF Tools — ফ্রি অনলাইন PDF টুলস | Repdoc';
$SEO_DESC  = 'PDF মার্জ, স্প্লিট, কমপ্রেস, রোটেট, ওয়াটারমার্ক, PDF থেকে JPG ও JPG থেকে PDFসহ ১৫টি ফ্রি অনলাইন PDF টুল — লগইন ছাড়াই, ফাইল সংরক্ষণ হয় না।';
$CANON     = repdoc_canonical('pdf-tools/');
if ($__pdfGuestCache && !headers_sent()) {
    header('Cache-Control: public, max-age=0, s-maxage=3600');
}
$defs      = pdf_pub_defs();
$cats      = pdf_pub_categories();

/* Per-category presentation (demo V2): colour class + category icon. */
$catStyle = [
    'organize' => ['cls' => 'c-red',    'icon' => 'reorder'],
    'optimize' => ['cls' => 'c-teal',   'icon' => 'speed'],
    'convert'  => ['cls' => 'c-blue',   'icon' => 'swap_horiz'],
    'edit'     => ['cls' => 'c-amber',  'icon' => 'edit_document'],
    'security' => ['cls' => 'c-violet', 'icon' => 'lock'],
];

/* Search terms + thumbnail alt text per free tool (from the V2 demo cards). */
$toolSearch = [
    'merge'        => ['merge pdf মার্জ merge একত্র জোড়া', 'একাধিক PDF একত্র করে মার্জ করার ছবি'],
    'split'        => ['split pdf স্প্লিট split ভাগ আলাদা', 'PDF ফাইল ভাগ করে স্প্লিট করার ছবি'],
    'extract-pages' => ['extract pages পৃষ্ঠা বের করুন extract', 'PDF থেকে পৃষ্ঠা বের করার ছবি'],
    'remove-pages' => ['remove pages পৃষ্ঠা মুছুন remove delete বাদ', 'PDF থেকে পৃষ্ঠা মোছার ছবি'],
    'organize'     => ['organize pdf পৃষ্ঠা সাজান organize reorder ক্রম', 'PDF পৃষ্ঠা সাজানোর ছবি'],
    'compress'     => ['compress pdf কমপ্রেস compress সাইজ ছোট', 'PDF কমপ্রেস করে সাইজ ছোট করার ছবি'],
    'repair'       => ['repair pdf রিপেয়ার repair নষ্ট ঠিক সারান', 'নষ্ট PDF রিপেয়ার করার ছবি'],
    'pdf-to-jpg'   => ['pdf to jpg পিডিএফ থেকে jpg ছবি image convert', 'PDF থেকে JPG ছবিতে কনভার্ট করার ছবি'],
    'jpg-to-pdf'   => ['jpg to pdf jpg থেকে pdf ছবি থেকে পিডিএফ convert png', 'JPG ছবি থেকে PDF বানানোর ছবি'],
    'rotate'       => ['rotate pdf রোটেট rotate ঘোরান সোজা', 'PDF পৃষ্ঠা রোটেট করার ছবি'],
    'watermark'    => ['watermark ওয়াটারমার্ক watermark স্ট্যাম্প লেখা', 'PDF-তে ওয়াটারমার্ক বসানোর ছবি'],
    'page-numbers' => ['page numbers পৃষ্ঠা নম্বর number ক্রমিক', 'PDF-তে পৃষ্ঠা নম্বর বসানোর ছবি'],
    'crop'         => ['crop pdf ক্রপ crop মার্জিন কাটা', 'PDF ক্রপ করার ছবি'],
    'unlock'       => ['unlock pdf আনলক unlock পাসওয়ার্ড খুলুন', 'PDF আনলক করার ছবি'],
    'protect'      => ['protect pdf প্রোটেক্ট protect পাসওয়ার্ড বসান lock', 'পাসওয়ার্ড দিয়ে PDF প্রোটেক্ট করার ছবি'],
];

/* Premium blocks (static — these converters live on the operator panel). */
$premiumBlocks = [
    [
        'key' => 'premium-voter', 'icon' => 'how_to_vote', 'title' => 'ভোটার তালিকা কনভার্টার',
        'cards' => [
            ['thumb' => 'voter-json',  'title' => 'তালিকা থেকে JSON',  'search' => 'voter list json ভোটার তালিকা জেসন ডেটা কনভার্ট',       'alt' => 'ভোটার তালিকা PDF থেকে JSON ডেটায় কনভার্ট করার ছবি'],
            ['thumb' => 'voter-excel', 'title' => 'তালিকা থেকে Excel', 'search' => 'voter list excel xlsx ভোটার তালিকা এক্সেল স্প্রেডশিট কনভার্ট', 'alt' => 'ভোটার তালিকা PDF থেকে Excel ফাইলে কনভার্ট করার ছবি'],
            ['thumb' => 'voter-csv',   'title' => 'তালিকা থেকে CSV',   'search' => 'voter list csv ভোটার তালিকা সিএসভি ডেটা কনভার্ট',      'alt' => 'ভোটার তালিকা PDF থেকে CSV ফাইলে কনভার্ট করার ছবি'],
        ],
    ],
    [
        'key' => 'premium-birth', 'icon' => 'menu_book', 'title' => 'জন্ম নিবন্ধন বই কনভার্টার',
        'cards' => [
            ['thumb' => 'birth-json',  'title' => 'বই থেকে JSON',  'search' => 'birth registration book json জন্ম নিবন্ধন বই জেসন ডেটা কনভার্ট',       'alt' => 'জন্ম নিবন্ধন বই থেকে JSON ডেটায় কনভার্ট করার ছবি'],
            ['thumb' => 'birth-excel', 'title' => 'বই থেকে Excel', 'search' => 'birth registration book excel xlsx জন্ম নিবন্ধন বই এক্সেল স্প্রেডশিট কনভার্ট', 'alt' => 'জন্ম নিবন্ধন বই থেকে Excel ফাইলে কনভার্ট করার ছবি'],
            ['thumb' => 'birth-csv',   'title' => 'বই থেকে CSV',   'search' => 'birth registration book csv জন্ম নিবন্ধন বই সিএসভি ডেটা কনভার্ট',      'alt' => 'জন্ম নিবন্ধন বই থেকে CSV ফাইলে কনভার্ট করার ছবি'],
        ],
    ],
    [
        'key' => 'premium-ocr', 'icon' => 'document_scanner', 'title' => 'PDF OCR Tools',
        'cards' => [
            ['thumb' => 'ocr-word',  'title' => 'PDF থেকে Word',  'search' => 'pdf ocr word docx পিডিএফ ওসিআর ওয়ার্ড কনভার্ট',       'alt' => 'PDF OCR করে Word ফাইলে কনভার্ট করার ছবি'],
            ['thumb' => 'ocr-excel', 'title' => 'PDF থেকে Excel', 'search' => 'pdf ocr excel xlsx পিডিএফ ওসিআর এক্সেল স্প্রেডশিট কনভার্ট', 'alt' => 'PDF OCR করে Excel ফাইলে কনভার্ট করার ছবি'],
            ['thumb' => 'ocr-csv',   'title' => 'PDF থেকে CSV',   'search' => 'pdf ocr csv পিডিএফ ওসিআর সিএসভি ডেটা কনভার্ট',      'alt' => 'PDF OCR করে CSV ফাইলে কনভার্ট করার ছবি'],
        ],
    ],
];

/* FAQ — the same Q&A is shown on the page and emitted as FAQPage JSON-LD. */
$faqs = [
    ['টুলগুলো ব্যবহার করতে কি টাকা লাগবে?', 'না। এই পেজের ফ্রি টুলগুলো লগইন ছাড়াই ব্যবহার করা যায়। প্রিমিয়াম কনভার্টারগুলোর জন্য অপারেটর সাবস্ক্রিপশন লাগে।'],
    ['আমার ফাইল কি সার্ভারে জমা থাকে?', 'না। কাজ শেষে তৈরি ফাইলটি ১০ মিনিট পর্যন্ত ডাউনলোড করা যায়, এরপর আপলোড করা ও তৈরি — দুটো ফাইলই মুছে যায়।'],
    ['সর্বোচ্চ কত বড় ফাইল আপলোড করা যায়?', 'সর্বোচ্চ ২৫ MB পর্যন্ত PDF বা ছবি ফাইল আপলোড করা যায়। বড় ফাইল হলে আগে PDF কমপ্রেস টুল দিয়ে সাইজ কমিয়ে নিন।'],
    ['মোবাইল থেকে কি ব্যবহার করা যাবে?', 'হ্যাঁ। সব টুল মোবাইল ব্রাউজারেই চলে — আলাদা অ্যাপ ইনস্টল করার দরকার নেই।'],
];

$thumbUrl = static fn(string $key): string => repdoc_url('pdf-tools/assets/thumbs/' . $key . '.webp');
$logoUrl  = repdoc_url('tools/bdris-tools/assets/repdoc/logo.webp');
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
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'PDF Tools', 'item' => $CANON],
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
    'name'            => 'Repdoc PDF Tools',
    'numberOfItems'   => count($items),
    'itemListElement' => $items,
]);
$faqEntities = [];
foreach ($faqs as [$q, $a]) {
    $faqEntities[] = [
        '@type'          => 'Question',
        'name'           => $q,
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
    ];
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
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('pdf-tools/assets/hub.css?v=3')) ?>">
</head>
<body class="hub-body">

<header class="topbar">
  <div class="wrap topbar-in">
    <a class="brand" href="<?= e(repdoc_url()) ?>" aria-label="Repdoc হোম">
      <img src="<?= e($logoUrl) ?>" alt="Repdoc" width="120" height="40">
    </a>
    <nav class="topnav" aria-label="প্রধান">
      <a href="<?= e(repdoc_url()) ?>" class="hide-sm">হোম</a>
      <a href="<?= e(repdoc_url('showcase/')) ?>" class="hide-sm">টেমপ্লেট</a>
      <a href="<?= e(repdoc_url('blogs/')) ?>" class="hide-xs">ব্লগ</a>
      <a href="<?= e(repdoc_url('public/subscribe/')) ?>" class="hide-xs">সাবস্ক্রিপশন</a>
      <a href="#tools" aria-current="page">PDF Tools</a>
      <a href="<?= e(repdoc_url('public/login/')) ?>" class="cta">লগইন</a>
    </nav>
  </div>
</header>

<main>
  <section class="hub-hero">
    <div class="wrap">
      <h1>PDF Tools — ফ্রি অনলাইন PDF টুলস</h1>
      <p>মার্জ, স্প্লিট, কমপ্রেসসহ ফ্রি টুলগুলো আগে — লগইন ছাড়াই। প্রিমিয়াম কনভার্টার নিচে।</p>
    </div>
  </section>

  <!-- TOOLS -->
  <section class="tools" id="tools">
    <div class="wrap">
      <div class="toolbar">
        <label class="searchbox">
          <span class="material-symbols-rounded">search</span>
          <input id="search" type="search" placeholder="টুল খুঁজুন — যেমন: মার্জ, কমপ্রেস, JPG…" autocomplete="off" aria-label="টুল খুঁজুন">
        </label>
      </div>

      <div id="toolSections">
        <!-- ফ্রি টুলস -->
        <div class="free-intro" id="freeIntro">
          <span class="f-ic"><span class="material-symbols-rounded">verified</span></span>
          <div>
            <h2>ফ্রি টুলস · লগইন লাগবে না</h2>
          </div>
        </div>

        <?php foreach ($cats as $catKey => $catLabel):
            $style = $catStyle[$catKey] ?? ['cls' => 'c-red', 'icon' => 'reorder'];
            $catDefs = array_filter($defs, static fn($d) => $d['cat'] === $catKey);
        ?>
        <div class="cat-block" data-cat="<?= e($catKey) ?>">
          <div class="cat-title <?= e($style['cls']) ?>"><span class="ic cat-ic"><span class="material-symbols-rounded"><?= e($style['icon']) ?></span></span><h3><?= e($catLabel) ?></h3><span class="n"><?= e(repdoc_bn_digits((string) count($catDefs))) ?>টি টুল</span></div>
          <div class="grid">
            <?php foreach ($catDefs as $slug => $def):
                [$search, $alt] = $toolSearch[$slug] ?? [$def['en'], $def['title']];
            ?>
            <a class="card <?= e($style['cls']) ?>" href="<?= e(repdoc_url('pdf-tools/' . $slug . '/')) ?>" data-cat="<?= e($catKey) ?>" data-search="<?= e($search) ?>">
              <span class="thumb"><img src="<?= e($thumbUrl($slug)) ?>" alt="<?= e($alt) ?>" loading="lazy"></span><h4><?= e($def['title']) ?></h4>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>
        <!-- প্রিমিয়াম -->
        <div class="premium-intro" id="premiumIntro">
          <span class="p-ic"><span class="material-symbols-rounded">workspace_premium</span></span>
          <div>
            <h2>প্রিমিয়াম PDF Tools</h2>
          </div>
        </div>

        <?php foreach ($premiumBlocks as $block): ?>
        <div class="cat-block premium-block" data-cat="<?= e($block['key']) ?>">
          <div class="cat-title c-amber"><span class="ic cat-ic"><span class="material-symbols-rounded"><?= e($block['icon']) ?></span></span><h3><?= e($block['title']) ?></h3><span class="n"><?= e(repdoc_bn_digits((string) count($block['cards']))) ?>টি টুল</span></div>
          <div class="grid">
            <?php foreach ($block['cards'] as $card): ?>
            <a class="card c-amber" href="https://tools.repdoc.xyz" target="_blank" rel="noopener" data-cat="premium" data-search="<?= e($card['search']) ?>">
              <span class="pro-badge">প্রিমিয়াম</span>
              <span class="thumb"><img src="<?= e($thumbUrl($card['thumb'])) ?>" alt="<?= e($card['alt']) ?>" loading="lazy"></span><h4><?= e($card['title']) ?></h4>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>

      </div>

      <div class="empty" id="emptyState">
        <span class="material-symbols-rounded">search_off</span>
        <b>কোনো টুল মিলল না</b>
        <p>অন্য নামে খুঁজে দেখুন।</p>
      </div>
    </div>
  </section>

  <!-- TRUST -->
  <section class="trust">
    <div class="wrap trust-in">
      <div class="trust-item ti-1"><span class="ic"><span class="material-symbols-rounded">payments</span></span><div><b>ফ্রি টুলস</b><p>এই পেজের ফ্রি টুলগুলোতে টাকা লাগে না, লুকানো চার্জও নেই।</p></div></div>
      <div class="trust-item ti-2"><span class="ic"><span class="material-symbols-rounded">shield_lock</span></span><div><b>ফাইল সার্ভারে থাকে না</b><p>কাজ শেষে ফলাফল ১০ মিনিট রাখা হয়, তারপর সব মুছে যায়।</p></div></div>
      <div class="trust-item ti-3"><span class="ic"><span class="material-symbols-rounded">bolt</span></span><div><b>লগইন ছাড়াই, কয়েক সেকেন্ডে</b><p>অ্যাকাউন্ট খোলার ঝামেলা নেই — আপলোড করুন, প্রসেস করুন, ডাউনলোড করুন।</p></div></div>
    </div>
  </section>

  <!-- HOW -->
  <section class="how" id="how">
    <div class="wrap">
      <h2>কীভাবে কাজ করে</h2>
      <p class="lead">তিনটি সহজ ধাপ — কোনো সফটওয়্যার ইনস্টল করা লাগবে না, মোবাইল থেকেও চলবে।</p>
      <div class="steps">
        <article class="step">
          <div class="top"><span class="ic"><span class="material-symbols-rounded">upload_file</span></span><span class="num">০১</span></div>
          <h3>ফাইল আপলোড করুন</h3>
          <p>সর্বোচ্চ ২৫ MB, PDF বা ছবি। টুলটি খুলে ফাইলটি বেছে নিন বা টেনে এনে ছেড়ে দিন।</p>
        </article>
        <article class="step">
          <div class="top"><span class="ic"><span class="material-symbols-rounded">tune</span></span><span class="num">০২</span></div>
          <h3>অপশন বেছে প্রসেস করুন</h3>
          <p>পৃষ্ঠার রেঞ্জ, ক্রম বা পাসওয়ার্ডের মতো দরকারি অপশন ঠিক করুন — কয়েক সেকেন্ডেই তৈরি।</p>
        </article>
        <article class="step">
          <div class="top"><span class="ic"><span class="material-symbols-rounded">download</span></span><span class="num">০৩</span></div>
          <h3>ডাউনলোড করুন</h3>
          <p>ফলাফল ১০ মিনিট পর্যন্ত ডাউনলোড করা যাবে, তারপর সব মুছে যায় — সার্ভারে কিছুই জমা থাকে না।</p>
        </article>
      </div>
    </div>
  </section>

  <!-- FAQ -->
  <section class="faq" id="faq">
    <div class="wrap">
      <h2>সাধারণ জিজ্ঞাসা</h2>
      <?php foreach ($faqs as [$q, $a]): ?>
      <details class="qa">
        <summary><?= e($q) ?><span class="material-symbols-rounded">expand_more</span></summary>
        <div class="ans"><p><?= e($a) ?></p></div>
      </details>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- OPERATOR -->
  <div class="wrap operator-wrap">
    <section class="operator">
      <span class="ic-big"><span class="material-symbols-rounded">workspace_premium</span></span>
      <div class="txt">
        <h2>অপারেটরদের জন্য আরও PDF Tools</h2>
        <p>জন্ম নিবন্ধন বইয়ের PDF থেকে JSON ও ভোটার লিস্ট PDF কনভার্টারসহ সব প্রিমিয়াম টুলস ব্যবহার করতে চাইলে সাবস্ক্রিপশন কিনুন — অপারেটর প্যানেল থেকে।</p>
      </div>
      <a class="btn" href="https://tools.repdoc.xyz" target="_blank" rel="noopener">সাবস্ক্রিপশন কিনুন <span class="material-symbols-rounded">arrow_forward</span></a>
    </section>
  </div>
</main>

<footer id="contact">
  <div class="ha-wrap">
    <div class="foot-in">
      <div>
        <a class="logo-txt" href="https://repdoc.xyz/" aria-label="Repdoc হোম"><img src="<?= e($logoUrl) ?>" alt="Repdoc" width="120" height="40"></a>
        <p class="brand-p">ডকুমেন্ট টেমপ্লেট ও ফরম — Word, Excel, PDF, PSD, Adobe Illustrator (AI), PLP আকারে। এক অনুমোদিত অ্যাকাউন্টেই সব টুল।</p>
        <p class="brand-addr">বগুড়া, বাংলাদেশ</p>
      </div>
      <div><p class="ftr-h">সেবাসমূহ</p><ul><li><a href="https://repdoc.xyz/showcase/">টেমপ্লেট শোকেস</a></li><li><a href="https://repdoc.xyz/blogs/">ব্লগ — গাইড ও টিপস</a></li><li><a href="https://repdoc.xyz/genaretor/cvmaker/">সিভি মেকার</a></li><li><a href="https://repdoc.xyz/software/">সফটওয়্যার ডাউনলোড</a></li><li><a href="https://repdoc.xyz/verify/">সনদ যাচাই</a></li></ul></div>
      <div><p class="ftr-h">সনদ গাইড</p><ul><li><a href="https://repdoc.xyz/sonod/">সব সনদের গাইড</a></li><li><a href="https://repdoc.xyz/sonod/nagorik-sonod/">নাগরিক সনদ</a></li><li><a href="https://repdoc.xyz/sonod/warish-sonod/">ওয়ারিশ সনদ</a></li><li><a href="https://repdoc.xyz/sonod/charitrik-sonod/">চারিত্রিক সনদ</a></li><li><a href="https://repdoc.xyz/sonod/jatiyota-sonod/">জাতীয়তা সনদ</a></li><li><a href="https://repdoc.xyz/sonod/income-sonod/">আয় সনদ</a></li><li><a href="https://repdoc.xyz/sonod/paribarik-sonod/">পারিবারিক সনদ</a></li><li><a href="https://repdoc.xyz/sonod/sthayi-basinda-sonod/">স্থায়ী বাসিন্দা সনদ</a></li><li><a href="https://repdoc.xyz/sonod/bhumihin-sonod/">ভূমিহীন সনদ</a></li><li><a href="https://repdoc.xyz/sonod/protibondhi-sonod/">প্রতিবন্ধী সনদ</a></li><li><a href="https://repdoc.xyz/sonod/mrityu-pratyayon/">মৃত্যু প্রত্যয়ন</a></li><li><a href="https://repdoc.xyz/sonod/trade-license/">ট্রেড লাইসেন্স</a></li><li><a href="https://repdoc.xyz/sonod/sonod-verification/">সনদ যাচাই গাইড</a></li></ul></div>
      <div><p class="ftr-h">সহায়তা</p><ul><li><a href="#how">কীভাবে কাজ করে</a></li><li><a href="https://repdoc.xyz/privacy/">গোপনীয়তা নীতি</a></li><li><a href="https://repdoc.xyz/terms/">শর্তাবলি</a></li><li><a href="https://repdoc.xyz/refund/">রিফান্ড নীতি</a></li><li><a href="https://repdoc.xyz/about/">আমাদের সম্পর্কে</a></li></ul></div>
      <div><p class="ftr-h">যোগাযোগ</p><ul class="contact-list"><li><a class="js-mail" href="#" data-u="support" data-d="repdoc.xyz">support [at] repdoc.xyz</a></li><li><a href="https://wa.me/8801336710020">WhatsApp: 01336710020</a></li><li class="addr">বগুড়া, বাংলাদেশ</li></ul><div class="socials" aria-label="সোশ্যাল মিডিয়া"><a class="soc" href="https://t.me/Repdocbdofficial" rel="noopener" aria-label="Telegram — Repdocbdofficial" title="Telegram"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21.88 4.02l-2.82 13.3c-.21.93-.77 1.16-1.56.72l-4.32-3.18-2.08 2c-.23.23-.42.42-.87.42l.31-4.44 8.08-7.3c.35-.31-.08-.49-.55-.17L6.7 13.36 2.4 12.02c-.94-.29-.96-.94.2-1.39l16.83-6.49c.78-.29 1.46.18 1.45 1.88z"/></svg></a><a class="soc" href="https://www.facebook.com/Repdocbdofficial" rel="noopener" aria-label="Facebook — Repdocbdofficial" title="Facebook"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.6 21.9v-7.2h2.42l.36-2.8H13.6V10.1c0-.81.23-1.36 1.39-1.36h1.49V6.23c-.26-.03-1.14-.11-2.17-.11-2.15 0-3.62 1.31-3.62 3.72v2.06H8.27v2.8h2.42v7.2a12 12 0 0 0 2.91 0z"/></svg></a><a class="soc" href="https://github.com/Repdoc-BD" rel="noopener" aria-label="GitHub — Repdoc-BD" title="GitHub"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 1.695.57.42 1.605.42 1.305 0 1.605-.015 2.895-.015.58 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg></a></div></div>
    </div>
    <div class="foot-note">
      <span>© ২০২৬ Repdoc।</span>
      <span>বগুড়া, বাংলাদেশ</span>
    </div>
  </div>
</footer>

<script src="<?= e(repdoc_url('pdf-tools/assets/hub.js?v=1')) ?>" defer></script>
</body>
</html>
