<?php
declare(strict_types=1);

/**
 * Repdoc — template showcase: all public formats in one index.
 *
 * Public, indexable landing page for downloadable template packs.
 * Files are auto-listed from officefiles/{word,excel,ppt}/ and
 * offlinefiles/{psd,ai,plp}/ through src/templates.php. Each card links
 * to its own /showcase/{format}/{slug}/ landing page; the download bytes
 * stay gated behind an approved login via each hub's download.php.
 */


// Guest page-cache readiness (same pattern as subscribe/homepage):
// no session cookie = guest, rendered page has nothing per-user, so
// skip the session (no Set-Cookie / no-store limiter) and mark the
// response edge-cacheable. Requests WITH the cookie keep the exact
// previous behaviour (session, personalised header, no-store).
$__guestCache = !isset($_COOKIE['repdoc_sid']) || (string) $_COOKIE['repdoc_sid'] === '';
if ($__guestCache) {
    define('REPDOC_NO_AUTO_SESSION', true);
}

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/filemeta.php';
require_once dirname(__DIR__) . '/src/catalog.php';

repdoc_security_headers();
if ($__guestCache && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !headers_sent()) {
    header('Cache-Control: public, max-age=0, s-maxage=3600');
}

$CANON     = repdoc_canonical('showcase/');
$HOME      = repdoc_url('/');
$LOGIN_URL = repdoc_url('public/login/');
$APPLY_URL = repdoc_url('Entrepreneur/apply/');

$currentUser = current_user();
$dashUrl     = $currentUser !== null ? repdoc_panel_home() : $LOGIN_URL;
$userBalance = $currentUser !== null ? (int) user_balance((int) $currentUser['id']) : 0;

/** One entry per format folder. `hub` owns the download endpoint. */
$FORMATS = repdoc_template_formats();
$GROUPS  = repdoc_template_groups();

$files = repdoc_template_files();

$counts     = ['all' => count($files), 'office' => 0, 'psd' => 0, 'ai' => 0, 'plp' => 0];
$typeCounts = array_fill_keys(array_keys($FORMATS), 0);

foreach ($files as $i => $file) {
    $meta = $FORMATS[$file['type']];
    $files[$i]['search'] = repdoc_catalog_search_index($files[$i], $FORMATS, $GROUPS);
    $counts[$meta['group']] = ($counts[$meta['group']] ?? 0) + 1;
    $typeCounts[$file['type']] = ($typeCounts[$file['type']] ?? 0) + 1;
}

// Only formats/groups that actually have files are shown (filter cards,
// hero stats, copy) — a format returns by itself once files are added.
$presentFormats = array_filter($FORMATS, static fn (string $k): bool => ($typeCounts[$k] ?? 0) > 0, ARRAY_FILTER_USE_KEY);
$presentGroups  = array_filter($GROUPS, static fn (string $k): bool => ($counts[$k] ?? 0) > 0, ARRAY_FILTER_USE_KEY);
if ($presentFormats === []) { $presentFormats = $FORMATS; $presentGroups = $GROUPS; }
$formatList = implode(', ', array_map(static fn (array $m): string => (string) $m['label'], $presentFormats));
$totalBn = repdoc_catalog_bn_digits((string) count($files));

// ── Server pagination ─────────────────────────────────────────────
// The page HTML carries only the first 48 cards (SEO + fast first
// paint); search/filter/sort/"আরও দেখুন" fetch the next slice here.
// Matching mirrors the old client filter: substring over the same
// search index, group/type filter, same four sort orders.
const SC_PAGE_SIZE = 48;
if (isset($_GET['ajax'])) {
    $q      = mb_strtolower(trim((string) ($_GET['q'] ?? '')), 'UTF-8');
    $filter = (string) ($_GET['filter'] ?? 'all');
    $sort   = (string) ($_GET['sort'] ?? 'new');
    $offset = max(0, (int) ($_GET['offset'] ?? 0));

    $matched = [];
    foreach ($files as $file) {
        $meta = $FORMATS[$file['type']];
        if ($filter !== 'all' && $file['type'] !== $filter && $meta['group'] !== $filter) continue;
        if ($q !== '' && !str_contains(mb_strtolower((string) $file['search'], 'UTF-8'), $q)) continue;
        $matched[] = $file;
    }
    if ($sort === 'old') {
        usort($matched, static fn (array $a, array $b): int => $a['mtime'] <=> $b['mtime']);
    } elseif ($sort === 'name') {
        usort($matched, static fn (array $a, array $b): int => strcmp(
            mb_strtolower((string) ($a['title'] ?? $a['name']), 'UTF-8'),
            mb_strtolower((string) ($b['title'] ?? $b['name']), 'UTF-8')
        ));
    } elseif ($sort === 'size') {
        usort($matched, static fn (array $a, array $b): int => $a['size'] <=> $b['size']);
    }
    // 'new' is the index order already (mtime desc).

    $slice = array_slice($matched, $offset, SC_PAGE_SIZE);
    ob_start();
    foreach ($slice as $i => $file) {
        repdoc_catalog_card($file, [
            'formats' => $presentFormats, 'downloads' => false,
            'user' => $currentUser, 'login' => $LOGIN_URL, 'next' => '/showcase/',
            'v2' => false, 'i' => $offset + $i, 'lean' => true,
        ]);
    }
    $html = (string) ob_get_clean();

    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: public, max-age=0, s-maxage=3600');
    }
    echo json_encode([
        'ok'     => true,
        'html'   => $html,
        'total'  => count($matched),
        'offset' => $offset,
        'shown'  => $offset + count($slice),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$SEO_TITLE = 'টেমপ্লেট ডাউনলোড (শর্তসহ ফ্রি) — ' . $formatList . ' ফরম ও টেমপ্লেট | Repdoc';
$SEO_DESC  = 'Repdoc টেমপ্লেট শোকেস: ' . $totalBn . 'টি ' . $formatList . ' টেমপ্লেট ও ফরমের প্রিভিউ ও বিবরণ। ডাউনলোড শর্তসহ ফ্রি — দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর, লগ ইন ছাড়াই। সাবস্ক্রাইবারদের বিজ্ঞাপন ও দৈনিক সীমা নেই।';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($SEO_TITLE) ?></title>
    <meta name="description" content="<?= e($SEO_DESC) ?>">
    <meta name="theme-color" content="#F4F7FC">
    <?php
    repdoc_seo_head([
        'title'       => $SEO_TITLE,
        'description' => $SEO_DESC,
        'canonical'   => $CANON,
        'type'        => 'website',
        'image'       => repdoc_canonical('src/assets/image/og-templates.png'),
        'imageWidth'  => 1200,
        'imageHeight' => 630,
        'imageAlt'    => 'Repdoc template showcase',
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
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'টেমপ্লেট শোকেস', 'item' => $CANON],
        ],
    ]);
    if ($files !== []) {
        $items = [];
        foreach (array_slice($files, 0, 24) as $i => $file) {
            $items[] = [
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'name'     => $FORMATS[$file['type']]['full'] . ' — ' . ($file['title'] ?? $file['name']),
                'url'      => $file['canonical'] ?? repdoc_template_canonical($file['type'], $file['name']),
            ];
        }
        repdoc_jsonld([
            '@type'           => 'ItemList',
            '@id'             => $CANON . '#files',
            'name'            => 'Repdoc template showcase',
            'numberOfItems'   => count($files),
            'itemListElement' => $items,
        ]);
    }
    ?>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(repdoc_url('public/icon-192.png')) ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= e(repdoc_url('public/icon-512.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="image" href="<?= e(repdoc_url('src/assets/image/officefiles-hero.png')) ?>" fetchpriority="high">
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/shell.css?v=10')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/home.css?v=6')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/catalog.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/public-theme.css?v=4')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=10')) ?>">
        <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=3')) ?>">
    <style>
    /* Anek Bangla everywhere on this page (design rule); tap targets >=44px. */
    :root{--pub-font:'Anek Bangla',system-ui,sans-serif;--pub-heading:'Anek Bangla',system-ui,sans-serif;--pub-mono:'Anek Bangla',ui-monospace,monospace;--font-sans:var(--pub-font);--font-heading:var(--pub-heading);--font-mono:var(--pub-mono)}
    .cat-format,.cat-side-format,.cat-download,.cat-reset,.cat-search-btn,.of-more-btn,.of-vt-btn{min-height:44px}
    .cat-search-clear{min-width:44px;min-height:44px}
    .cat-title{font-size:clamp(1.55rem,3vw,1.9rem)}
    .cat-hero-art{justify-self:end;width:100%}
    .sc-more-wrap{text-align:center;margin:22px 0 6px}
    .sc-more-btn{background:#fff;border:1.5px solid #0b2a5b;color:#0b2a5b;font:700 .95rem 'Anek Bangla',sans-serif;min-height:44px;padding:11px 30px;border-radius:999px;cursor:pointer}
    .sc-more-btn:hover{background:#eef3fe}
    .sc-more-btn[disabled]{opacity:.65;cursor:wait}
    .sc-more-left{font-weight:600;color:#5b6f96;font-size:.85rem}
    .sc-spin{display:inline-block;width:15px;height:15px;margin-right:8px;vertical-align:-2px;border:2.5px solid #c7d6f2;border-top-color:#0b2a5b;border-radius:50%;animation:sc-rot .7s linear infinite}
    @keyframes sc-rot{to{transform:rotate(360deg)}}
    #catFileGrid[aria-busy="true"]{opacity:.55;pointer-events:none}
    .sc-error{margin:14px 0;padding:12px 16px;border:1.5px solid #f0b4b4;background:#fdf1f1;color:#8a1f1f;border-radius:12px;font-weight:600}
    .sc-error button{margin-left:10px;min-height:44px;padding:6px 18px;border-radius:999px;border:1.5px solid #8a1f1f;background:#fff;color:#8a1f1f;font:700 .9rem 'Anek Bangla',sans-serif;cursor:pointer}
    </style>
</head>
<body class="catalog-page cat-showcase">
    <a class="skip-link" href="#library">ফাইল লাইব্রেরিতে যান</a>
    <?php
    repdoc_catalog_render([
        'active'      => 'showcase',
        'home'        => $HOME,
        'login'       => $LOGIN_URL,
        'apply'       => $APPLY_URL,
        'dashboard'   => $dashUrl,
        'user'        => $currentUser,
        'balance'     => $userBalance,
        'formats'     => $presentFormats,
        'groups'      => $presentGroups,
        'files'       => $files,
        'counts'      => $counts,
        'type_counts' => $typeCounts,
        'downloads'   => false,
        'render_limit' => SC_PAGE_SIZE,
        'server_paged' => true,
        'filter_mode' => 'group',
        'heading'     => 'সব টেমপ্লেট ফাইল',
        'hero'        => [
            'kicker'             => 'টেমপ্লেট ও ফরম কালেকশন',
            'kicker_no'          => 'Showcase',
            'title'              => count($presentFormats) > 1 ? 'সব ফরম্যাট, এক শোকেসে' : 'রেডি-টু-ইউজ টেমপ্লেট ফাইল',
            'accent'             => $totalBn . 'টি ফাইল, শর্তসহ ফ্রি',
            'lead'               => $formatList . ' টেমপ্লেটের প্রিভিউ ও বিবরণ দেখুন, পছন্দের ফাইলটি বেছে নিন। ডাউনলোড শর্তসহ ফ্রি — দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর; সাবস্ক্রাইবারদের বিজ্ঞাপনও নয়, দৈনিক সীমাও নয়।',
            'image_caption'      => $totalBn . 'টি ফাইল · শর্তসহ ফ্রি ডাউনলোড',
            'search_placeholder' => 'ফাইলের নাম, ফরম্যাট বা কীওয়ার্ড লিখুন…',
        ],
        'empty_title' => 'ফাইল কালেকশন প্রস্তুত হচ্ছে',
        'empty_text'  => 'খুব শীঘ্রই নতুন টেমপ্লেট ফাইল এখানে যুক্ত হবে। নতুন ফাইল প্রকাশ হলেই শর্তসহ ফ্রিতে ডাউনলোড করতে পারবেন।',
        'guide'       => [
            ['icon' => 'cat-i-search',   'title' => 'ফাইল খুঁজুন',       'text' => 'নাম, ফরম্যাট বা কীওয়ার্ড লিখে লাইভ ফিল্টার করুন — প্রিভিউসহ পছন্দের টেমপ্লেট বেছে নিন।'],
            ['icon' => 'cat-i-file',     'title' => 'বিবরণ দেখুন',     'text' => 'কার্ডে ক্লিক করে ফাইলের প্রিভিউ, সাইজ ও বিবরণ দেখে নিন।'],
            ['icon' => 'cat-i-download', 'title' => 'ডাউনলোড করুন',    'text' => 'শর্তসহ ফ্রি ডাউনলোড — দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর, লগ ইন লাগবে না। সাবস্ক্রাইবারদের বিজ্ঞাপনও নয়, দৈনিক সীমাও নয়।'],
        ],
        'closing_title' => 'টেমপ্লেট ডাউনলোড শর্তসহ ফ্রি',
        'closing_text'  => 'টেমপ্লেট দেখতে অ্যাকাউন্ট লাগে না। ডাউনলোড শর্তসহ ফ্রি — দিনে সর্বোচ্চ ৫টি, ১৫ সেকেন্ডের বিজ্ঞাপনের পর। সাবস্ক্রাইবারদের বিজ্ঞাপনও নয়, দৈনিক সীমাও নয়।',
    ]);
    ?>
    <script src="<?= e(repdoc_url('src/assets/js/catalog.js?v=2')) ?>" defer></script>
    <script>
    /* Server pagination: HTML carries the first 48 cards; search,
       filter, sort and "আরও দেখুন" fetch slices via ?ajax=1 (no reload). */
    (function(){'use strict';
    var grid=document.getElementById('catFileGrid');if(!grid)return;
    var BN=['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
    function bn(v){return String(v).replace(/[0-9]/g,function(d){return BN[+d];});}
    var search=document.getElementById('catFileSearch');
    var searchForm=document.getElementById('catSearchForm');
    var searchClear=document.getElementById('catSearchClear');
    var sortSel=document.getElementById('catSort');
    var resultCount=document.getElementById('catResultCount');
    var shownCount=document.getElementById('ofShownCount');
    var noResult=document.getElementById('catNoResult');
    var resetBtn=document.getElementById('catReset');
    var library=document.getElementById('library');
    var filterBtns=Array.prototype.slice.call(document.querySelectorAll('[data-filter]'));
    var wrap=document.createElement('div');wrap.className='sc-more-wrap';
    var btn=document.createElement('button');btn.type='button';btn.className='sc-more-btn';
    wrap.appendChild(btn);grid.parentNode.insertBefore(wrap,grid.nextSibling);
    var errBox=document.createElement('div');errBox.className='sc-error';errBox.hidden=true;
    errBox.setAttribute('role','alert');
    grid.parentNode.insertBefore(errBox,wrap);
    var state={q:'',filter:'all',sort:'new',offset:grid.querySelectorAll('.cat-file-card').length,total:0};
    if(resultCount)state.total=parseInt(resultCount.textContent.replace(/[০-৯]/g,function(d){return BN.indexOf(d);}),10)||state.offset;
    var busy=false,seq=0,lastAction=null;
    function syncUI(){
      var left=state.total-state.offset;
      wrap.hidden=left<=0;
      btn.disabled=busy;
      btn.innerHTML=busy?'<span class="sc-spin"></span>লোড হচ্ছে…'
        :'আরও দেখুন <span class="sc-more-left">(আরো '+bn(left)+'টি বাকি)</span>';
      if(resultCount)resultCount.textContent=bn(state.total);
      if(shownCount)shownCount.textContent=bn(state.offset);
      if(noResult)noResult.hidden=state.total!==0;
      if(searchClear)searchClear.hidden=state.q==='';
      if(resetBtn)resetBtn.hidden=!(state.filter!=='all'||state.q!==''||state.sort!=='new');
      filterBtns.forEach(function(b){
        var active=(b.getAttribute('data-filter')||'all')===state.filter;
        b.classList.toggle('is-active',active);
        b.setAttribute('aria-pressed',active?'true':'false');
      });
    }
    function load(append){
      if(busy)return;
      busy=true;errBox.hidden=true;grid.setAttribute('aria-busy','true');syncUI();
      var my=++seq;
      var url='?ajax=1&q='+encodeURIComponent(state.q)
        +'&filter='+encodeURIComponent(state.filter)
        +'&sort='+encodeURIComponent(state.sort)
        +'&offset='+(append?state.offset:0);
      fetch(url,{headers:{'X-Requested-With':'fetch'}})
        .then(function(r){if(!r.ok)throw new Error(r.status);return r.json();})
        .then(function(d){
          if(my!==seq)return;
          if(append){grid.insertAdjacentHTML('beforeend',d.html);}
          else{grid.innerHTML=d.html;}
          state.total=d.total;state.offset=d.shown;
        })
        .catch(function(){
          if(my!==seq)return;
          errBox.innerHTML='ফাইল লোড করা যায়নি। ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।';
          var retry=document.createElement('button');retry.type='button';retry.textContent='আবার চেষ্টা করুন';
          retry.addEventListener('click',function(){if(lastAction)lastAction();});
          errBox.appendChild(retry);errBox.hidden=false;
        })
        .finally(function(){
          if(my!==seq)return;
          busy=false;grid.removeAttribute('aria-busy');syncUI();
        });
    }
    function reload(scroll){
      lastAction=function(){reload(false);};
      load(false);
      if(scroll&&library)library.scrollIntoView({behavior:'smooth',block:'start'});
    }
    btn.addEventListener('click',function(){
      lastAction=function(){load(true);};
      load(true);
    });
    filterBtns.forEach(function(b){
      b.addEventListener('click',function(e){
        e.preventDefault();
        state.filter=b.getAttribute('data-filter')||'all';
        reload(true);
      });
    });
    var timer=null;
    if(search){
      search.addEventListener('input',function(){
        window.clearTimeout(timer);
        timer=window.setTimeout(function(){state.q=search.value.trim();reload(false);},300);
      });
      search.addEventListener('keydown',function(e){
        if(e.key==='Escape'){search.value='';state.q='';reload(false);}
      });
    }
    if(searchForm)searchForm.addEventListener('submit',function(e){
      e.preventDefault();state.q=search?search.value.trim():'';reload(true);
    });
    if(searchClear)searchClear.addEventListener('click',function(){
      if(search){search.value='';search.focus();}
      state.q='';reload(false);
    });
    if(sortSel)sortSel.addEventListener('change',function(){
      state.sort=sortSel.value;reload(false);
    });
    function resetAll(){
      state.q='';state.filter='all';state.sort='new';
      if(search)search.value='';
      if(sortSel)sortSel.value='new';
      reload(true);
    }
    if(resetBtn)resetBtn.addEventListener('click',resetAll);
    var noReset=document.getElementById('catNoReset');
    if(noReset)noReset.addEventListener('click',resetAll);
    syncUI();})();
    </script>
</body>
</html>
