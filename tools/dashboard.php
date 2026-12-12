<?php
declare(strict_types=1);

/**
 * Repdoc — tools subdomain home: the operator tools dashboard.
 *
 * Served at https://tools.repdoc.xyz/ through the host branch in the
 * root index.php (logged-in operators only); also reachable directly
 * at /tools/dashboard.php. Login required — guests bounce to login,
 * matching the tools subdomain's behaviour.
 *
 * The tool list mirrors udc_tools() (Entrepreneur panel registry);
 * entries whose target file is missing are hidden, and admin-only
 * tools are shown to admins only.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/subscription.php';
require_login();

$user      = current_user();
$uid       = (int) $user['id'];
$admin     = is_admin();
$balance   = user_balance($uid);
$subActive = !$admin && user_has_active_subscription($uid);
$subUntil  = $subActive ? user_subscription_until($uid) : null;
$siteRoot  = dirname(__DIR__);

$tools = [
    ['nav' => 'জন্ম নিবন্ধন',            'name' => 'Birth Certificate Generator',    'cat' => 'Birth',     'url' => 'genaretor/birth/',          'check' => 'genaretor/birth/index.php'],
    ['nav' => 'জন্ম নিবন্ধন V2',         'name' => 'Birth Certificate Generator V2', 'cat' => 'Birth',     'url' => 'genaretor/birth-v2/',       'check' => 'genaretor/birth-v2/index.php'],
    ['nav' => 'মৃত্যু নিবন্ধন',           'name' => 'Death Certificate Generator',    'cat' => 'Birth',     'url' => 'genaretor/death/',          'check' => 'genaretor/death/index.php'],
    ['nav' => 'বিডিআরআইএস টুলস',         'name' => 'BDRIS Tools',                    'cat' => 'Birth',     'url' => 'tools/bdris-tools/',        'check' => 'tools/bdris-tools/index.php', 'admin_only' => true],
    ['nav' => 'ভোটার সার্চ',             'name' => 'Voter List Search',              'cat' => 'Voter',     'url' => 'tools/votersearch/',        'check' => 'tools/votersearch/index.php'],
    ['nav' => 'ভোটার সার্চ V2',          'name' => 'Voter Search V2',                'cat' => 'Voter',     'url' => 'tools/votersearch-V2/find/', 'check' => 'tools/votersearch-V2/find/index.php', 'admin_only' => true],
    ['nav' => 'Pdf Tools হাব',           'name' => 'Pdf Tools (Converters)',         'cat' => 'PDF',       'url' => 'tools/pdf-tools/',          'check' => 'tools/pdf-tools/index.php'],
    ['nav' => 'PDF Tools Pro',           'name' => 'PDF Tools Pro (Subscriber)',     'cat' => 'PDF',       'url' => 'https://repdoc.xyz/pdf-tools-pro/', 'check' => 'pdf-tools-pro/index.php', 'hot' => true],
    ['nav' => 'ভোটার লিস্ট কনভার্টার',    'name' => 'Voter List Converter (PDF)',     'cat' => 'PDF',       'url' => 'tools/pdf-tools/voter-list/', 'check' => 'tools/pdf-tools/voter-list/index.php'],
    ['nav' => 'জন্ম বই কনভার্টার',       'name' => 'Birth Book Converter (PDF)',     'cat' => 'PDF',       'url' => 'tools/pdf-tools/birth-book/', 'check' => 'tools/pdf-tools/birth-book/index.php'],
    ['nav' => 'ফ্রি Pdf Tools',          'name' => 'Free Public Pdf Tools',          'cat' => 'PDF',       'url' => 'https://repdoc.xyz/pdf-tools/', 'check' => 'pdf-tools/index.php'],
    ['nav' => 'জাতীয় পরিচয়পত্র (NID)',  'name' => 'National ID Card (NID)',         'cat' => 'Identity',  'url' => 'genaretor/nid/',            'check' => 'genaretor/nid/index.php'],
    ['nav' => 'স্মার্ট NID',             'name' => 'Smart NID',                      'cat' => 'Identity',  'url' => 'genaretor/smartnid/',       'check' => 'genaretor/smartnid/index.php'],
    ['nav' => 'পাসপোর্ট সাইজ ছবি',        'name' => 'Passport Photo',                 'cat' => 'Identity',  'url' => 'tools/passport/',           'check' => 'tools/passport/index.php'],
    ['nav' => 'NID ফেস ভেরিফিকেশন',      'name' => 'NID Face Verification',          'cat' => 'Identity',  'url' => 'tools/nid/',                'check' => 'tools/nid/index.php'],
    ['nav' => 'শিক্ষা সনদ',              'name' => 'Education Certificates',         'cat' => 'Education', 'url' => 'genaretor/certificate/',    'check' => 'genaretor/certificate/index.php'],
    ['nav' => 'প্রত্যয়ন তৈরি',          'name' => 'Prottoyon (Attestation)',        'cat' => 'Education', 'url' => 'genaretor/prottoyon/',        'check' => 'genaretor/prottoyon/index.php'],
    ['nav' => 'সিভি মেকার',              'name' => 'CV Maker',                       'cat' => 'Documents', 'url' => 'genaretor/cvmaker/',        'check' => 'genaretor/cvmaker/index.php'],
    ['nav' => 'ভূমি খতিয়ান',            'name' => 'Land Records',                   'cat' => 'Documents', 'url' => 'tools/land/',               'check' => 'tools/land/index.php'],
    ['nav' => 'টেমপ্লেট শোকেস',          'name' => 'Template Showcase',              'cat' => 'Templates', 'url' => 'showcase/',                  'check' => 'showcase/index.php'],
    ['nav' => 'Word / Excel ফাইল',       'name' => 'Word / Excel Files',             'cat' => 'Templates', 'url' => 'officefiles/',              'check' => 'officefiles/index.php'],
    ['nav' => 'PSD / AI / PLP ফাইল',     'name' => 'PSD / AI / PLP Files',           'cat' => 'Templates', 'url' => 'offlinefiles/',             'check' => 'offlinefiles/index.php'],
    ['nav' => 'TCB কার্ড অ্যাক্টিভেশন',   'name' => 'TCB Card Activation',            'cat' => 'TCB',       'url' => 'tools/tcb-card/',           'check' => 'tools/tcb-card/index.php', 'admin_only' => true],
];
$cats = [
    'Birth'     => 'জন্ম ও মৃত্যু নিবন্ধন',
    'Voter'     => 'ভোটার সেবা',
    'PDF'       => 'PDF টুলস',
    'Identity'  => 'পরিচয় ও ছবি',
    'Education' => 'সনদ ও প্রত্যয়ন',
    'Documents' => 'ডকুমেন্ট',
    'Templates' => 'টেমপ্লেট ও ফাইল',
    'TCB'       => 'TCB কার্ড',
];
$visible = [];
foreach ($tools as $t) {
    if (!is_file($siteRoot . '/' . $t['check'])) continue;
    if (!empty($t['admin_only']) && !$admin) continue;
    $visible[$t['cat']][] = $t;
}

$hour = (int) (new DateTime('now', new DateTimeZone('Asia/Dhaka')))->format('H');
$greet = $hour < 12 ? 'শুভ সকাল' : ($hour < 16 ? 'শুভ দুপুর' : ($hour < 19 ? 'শুভ বিকেল' : 'শুভ সন্ধ্যা'));
$displayName = trim((string) ($user['fullname'] ?? '')) !== '' ? (string) $user['fullname']
    : (trim((string) ($user['name'] ?? '')) !== '' ? (string) $user['name'] : (string) ($user['email'] ?? 'অপারেটর'));
$profileUrl = $admin ? repdoc_url('admin/profile.php') : repdoc_url('Entrepreneur/panel/profile.php');
$untilBn = $subUntil ? repdoc_bn_digits(date('d M Y', (int) strtotime($subUntil))) : '';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>টুলস ড্যাশবোর্ড — Repdoc</title>
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0B1424">
<link rel="icon" type="image/png" href="/public/icon-512.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(repdoc_url('tools/assets/dashboard.css?v=2')) ?>">
</head>
<body class="td-body">
<header class="td-top">
    <a class="td-brand" href="<?= e(repdoc_url('/')) ?>">
        <img src="/public/icon-512.png" alt="" width="36" height="36">
        <span>Repdoc <em>টুলস</em></span>
    </a>
    <nav class="td-actions">
        <a href="<?= e(repdoc_panel_home()) ?>">প্যানেল</a>
        <a href="<?= e($profileUrl) ?>">প্রোফাইল</a>
        <a class="td-logout" href="<?= e(repdoc_url('public/logout.php')) ?>">লগআউট</a>
    </nav>
</header>

<main class="td-wrap">
    <section class="td-hello">
        <div class="td-hello-main">
            <p class="td-greet"><?= e($greet) ?>,</p>
            <h1><?= e($displayName) ?></h1>
            <div class="td-pills">
                <?php if ($admin): ?>
                    <span class="td-pill td-pill-admin">অ্যাডমিন — সব টুল ফ্রি</span>
                <?php elseif ($subActive): ?>
                    <span class="td-pill td-pill-ok">সাবস্ক্রিপশন সক্রিয়<?= $untilBn !== '' ? ' — মেয়াদ ' . e($untilBn) : '' ?></span>
                <?php else: ?>
                    <span class="td-pill td-pill-off">সাবস্ক্রিপশন সক্রিয় নেই</span>
                <?php endif; ?>
                <span class="td-pill td-pill-bal">ক্রেডিট ব্যালেন্স: ৳<?= e(repdoc_bn_digits(number_format($balance))) ?></span>
            </div>
        </div>
        <?php if (!$admin && !$subActive): ?>
            <a class="td-cta" href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন নিন →</a>
        <?php endif; ?>
    </section>

    <label class="td-search">
        <span class="td-search-label">টুল খুঁজুন</span>
        <input type="search" id="tdSearch" placeholder="যেমন: জন্ম, ভোটার, pdf, সিভি…" autocomplete="off">
    </label>
    <p class="td-empty" id="tdEmpty" hidden>এই নামে কোনো টুল পাওয়া যায়নি।</p>

    <?php foreach ($cats as $catKey => $catLabel): if (empty($visible[$catKey])) continue; ?>
        <section class="td-cat" data-cat>
            <h2><?= e($catLabel) ?></h2>
            <div class="td-grid">
                <?php foreach ($visible[$catKey] as $t): ?>
                    <?php $href = str_starts_with($t['url'], 'http') ? $t['url'] : repdoc_url($t['url']); ?>
                    <a class="td-card" href="<?= e($href) ?>" data-search="<?= e(mb_strtolower($t['nav'] . ' ' . $t['name'] . ' ' . $catLabel)) ?>">
                        <span class="td-card-body">
                            <strong><?= e($t['nav']) ?><?php if (!empty($t['hot'])): ?> <span style="background:linear-gradient(120deg,#C21807,#C2410C);color:#fff;font-size:10.5px;font-weight:800;letter-spacing:.6px;padding:2px 8px;border-radius:999px">HOT</span><?php endif; ?></strong>
                            <span><?= e($t['name']) ?></span>
                        </span>
                        <span class="td-card-arrow" aria-hidden="true">→</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <section class="td-links">
        <a href="<?= e(repdoc_url('/')) ?>">মূল সাইট</a>
        <a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন</a>
        <a href="<?= e($profileUrl) ?>">আমার প্রোফাইল</a>
        <a href="<?= e(repdoc_panel_home()) ?>">প্যানেল ড্যাশবোর্ড</a>
    </section>
</main>

<footer class="td-foot">Repdoc টুলস — কম্পিউটার দোকান ও ইউনিয়ন পরিষদ অপারেটরদের জন্য</footer>

<script>
(function () {
    var input = document.getElementById('tdSearch');
    var empty = document.getElementById('tdEmpty');
    if (!input) return;
    input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase();
        var anyVisible = false;
        document.querySelectorAll('[data-cat]').forEach(function (sec) {
            var secVisible = false;
            sec.querySelectorAll('.td-card').forEach(function (card) {
                var hit = q === '' || card.getAttribute('data-search').indexOf(q) !== -1;
                card.style.display = hit ? '' : 'none';
                if (hit) secVisible = true;
            });
            sec.style.display = secVisible ? '' : 'none';
            if (secVisible) anyVisible = true;
        });
        empty.hidden = anyVisible;
    });
})();
</script>
<?php if (function_exists('repdoc_device_popup_html')) echo repdoc_device_popup_html(); ?>
</body>
</html>
