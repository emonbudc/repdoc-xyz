<?php
declare(strict_types=1);

/**
 * Repdoc — generator subscription: plans, manual-bKash payment, status.
 *
 * The form-based generators run on a subscription (monthly ৳300,
 * 6 months ৳700, 1 year ৳1000 by default — admin/subscriptions.php owns
 * the prices). The user sends money to the bKash number shown here,
 * submits the transaction ID, and an admin approves it; approval
 * grants the months (src/subscription.php). Template downloads stay
 * free behind the ad gate — subscribers skip the ads.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
repdoc_security_headers();

$settings = repdoc_subscription_settings();
$plans = $settings['plans'];
$bkash = $settings['bkash_number'];
$user = current_user();
$until = $user ? user_subscription_until((int) $user['id']) : null;
$active = $user ? user_has_active_subscription((int) $user['id']) : false;
$pendingReq = $user ? repdoc_subscription_user_pending_request((int) $user['id']) : null;
$tierPlan = $user ? user_current_plan((int) $user['id']) : null;

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$user) {
        $error = 'সাবস্ক্রিপশন কিনতে আগে লগইন করুন।';
    } elseif (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $res = repdoc_subscription_request_create(
            (int) $user['id'],
            (string) ($_POST['plan_key'] ?? ''),
            (string) ($_POST['trx_id'] ?? ''),
            (string) ($_POST['sender_phone'] ?? '')
        );
        if ($res['ok']) {
            $success = $res['message'];
            $pendingReq = repdoc_subscription_user_pending_request((int) $user['id']);
        } else {
            $error = $res['message'];
        }
    }
}

/* Presentation helpers (display only — pricing logic stays in the settings). */
$fmtDay = static function ($value): string {
    $ts = strtotime((string) ($value ?? ''));
    return $ts ? date('d M Y', $ts) : (string) $value;
};
/* Display-only: Bengali digits for prices/counts (values stay numeric). */
$bn = static function ($value): string {
    return strtr((string) $value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
};
$bestIdx = 0;
$bestPer = null;
$monthlyRate = null;
foreach ($plans as $i => $p) {
    $per = (int) $p['price'] / max(1, (int) $p['months']);
    if ($bestPer === null || $per < $bestPer) {
        $bestPer = $per;
        $bestIdx = $i;
    }
    if ((int) $p['months'] === 1) {
        $monthlyRate = (int) $p['price'];
    }
}
$daysLeft = $active && $until ? max(0, (int) ceil(((int) strtotime((string) $until) - time()) / 86400)) : 0;

$SEO_TITLE = 'Repdoc সাবস্ক্রিপশন — Pro, Heavy, Max প্ল্যান মাসিক ৫০০ টাকা থেকে';
$SEO_DESC  = 'Repdoc-এর সাবস্ক্রিপশন প্ল্যান: Pro মাসিক ৫০০ টাকা, Heavy ৯০০ টাকা, Max ১,৫০০ টাকা। প্রতিটি প্ল্যানে টুল, BDRIS আবেদন ও জেনারেটরের মাসিক কোটা থাকে।';
$CANON     = repdoc_url('public/subscribe/');

/* The page's visible FAQ section and its FAQPage JSON-LD share this one
 * source, so the schema can never drift from what visitors read. 'a' is
 * the plain-text answer (used verbatim in the schema); 'a_html' is set
 * only where the visible answer carries markup (the support mailto). */
$SUB_FAQS = [
    [
        'q' => 'সাবস্ক্রিপশন চালু হতে কতক্ষণ লাগে?',
        'a' => 'পেমেন্ট ম্যানুয়ালি যাচাই করা হয় — সাধারণত কয়েক ঘণ্টার মধ্যে চালু হয়ে যায়। চালু হলে আপনার প্রোফাইল পেজে মেয়াদ দেখতে পাবেন, আর সব জেনারেটর সঙ্গে সঙ্গে ব্যবহার করা যাবে।',
    ],
    [
        'q' => 'মেয়াদ থাকতেই আবার কিনলে কী হবে?',
        'a' => 'নতুন মেয়াদ বর্তমান মেয়াদের শেষে যোগ হয়ে যায় — আগেভাগে কিনলেও একদিনও নষ্ট হয় না।',
    ],
    [
        'q' => 'টেমপ্লেট ডাউনলোড কি সাবস্ক্রিপশন ছাড়া করা যায়?',
        'a' => 'হ্যাঁ — সব টেমপ্লেট ফাইল ফ্রি ডাউনলোড করা যায়, শুধু ১৫ সেকেন্ডের অ্যাড দেখতে হয় আর দিনে সর্বোচ্চ ৫টি ডাউনলোড করা যায়। সাবস্ক্রাইবারদের জন্য অ্যাডও নেই, লিমিটও নেই।',
    ],
    [
        'q' => 'ভুল ট্রান্সাকশন আইডি জমা দিলে কী হবে?',
        'a' => 'যাচাইয়ে মিল না পেলে অনুরোধটি অনুমোদন হবে না। সেক্ষেত্রে সঠিক TrxID দিয়ে আবার জমা দিন, অথবা সাপোর্টে যোগাযোগ করুন: support@repdoc.xyz',
        'a_html' => 'যাচাইয়ে মিল না পেলে অনুরোধটি অনুমোদন হবে না। সেক্ষেত্রে সঠিক TrxID দিয়ে আবার জমা দিন, অথবা সাপোর্টে যোগাযোগ করুন: <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a>',
    ],
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($SEO_TITLE) ?></title>
    <meta name="description" content="<?= e($SEO_DESC) ?>">
    <?php
    repdoc_seo_head([
        'title'       => $SEO_TITLE,
        'description' => $SEO_DESC,
        'canonical'   => $CANON,
        'type'        => 'website',
        'image'       => repdoc_canonical('src/assets/image/og-subscribe.png'),
        'imageWidth'  => 1200,
        'imageHeight' => 630,
        'locale'      => 'bn_BD',
    ]);
    repdoc_jsonld([
        '@type'       => 'WebPage',
        '@id'         => repdoc_canonical('public/subscribe/') . '#page',
        'name'        => $SEO_TITLE,
        'url'         => repdoc_canonical('public/subscribe/'),
        'description' => $SEO_DESC,
        'inLanguage'  => 'bn',
        'isPartOf'    => ['@id' => repdoc_canonical() . '#website'],
    ]);
    repdoc_jsonld([
        '@type'      => 'FAQPage',
        '@id'        => repdoc_canonical('public/subscribe/') . '#faq',
        'mainEntity' => array_map(
            static fn(array $item): array => [
                '@type'          => 'Question',
                'name'           => $item['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
            ],
            $SUB_FAQS
        ),
    ]);
    ?>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Sora:wght@600;700&display=swap">
    <link rel="stylesheet" media="print" onload="this.media='all'" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Sora:wght@600;700&display=swap">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Sora:wght@600;700&display=swap"></noscript>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/apply.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/bdris-shell.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=6')) ?>">
        <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/subscribe.css?v=2')) ?>">
    <script src="<?= e(repdoc_url('src/assets/js/subscribe.js?v=1')) ?>" defer></script>
</head>
<body class="apply-body bdris-auth sub-ant">
    <?php repdoc_render_tool_header('subscribe', 'সাবস্ক্রিপশন', $user ? user_balance((int) $user['id']) : 0, $user ? is_admin() : false); ?>
    <?php repdoc_render_bdris_hero('জেনারেটর সাবস্ক্রিপশন', 'তিনটি প্ল্যান — Pro, Heavy, Max। প্ল্যান অনুযায়ী টুল, BDRIS আবেদন ও জেনারেটরের মাসিক কোটা। টেমপ্লেট ডাউনলোড সবসময় ফ্রি — সাবস্ক্রাইবারদের অ্যাডও দেখতে হয় না।'); ?>

    <main class="sub-wrap">
        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="alert alert-success" role="status"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if ($user): ?>
            <div class="sub-status <?= $active ? 'is-active' : ($until ? 'is-expired' : '') ?>">
                <span class="ic" aria-hidden="true"><span class="material-icons"><?= $active ? 'verified' : ($until ? 'schedule' : 'person') ?></span></span>
                <div>
                    <?php if ($active): ?>
                        আপনার সাবস্ক্রিপশন <strong>সক্রিয়</strong> আছে — মেয়াদ শেষ: <strong><?= e($fmtDay($until)) ?></strong> (আরও <?= $bn($daysLeft) ?> দিন বাকি)। নতুন প্ল্যান কিনলে মেয়াদ এই তারিখের পর থেকে যোগ হবে।
                    <?php elseif ($until): ?>
                        আপনার সাবস্ক্রিপশনের মেয়াদ শেষ হয়েছে (<strong><?= e($fmtDay($until)) ?></strong>)। নবায়ন করতে নিচের যেকোনো প্ল্যান কিনুন।
                    <?php else: ?>
                        আপনার কোনো সাবস্ক্রিপশন নেই। জেনারেটর ব্যবহারে নিচের যেকোনো প্ল্যান কিনুন।
                    <?php endif; ?>
                    <?php if ($pendingReq): ?>
                        <br><span class="pend">⏳ একটি পেমেন্ট অনুরোধ যাচাইয়ের অপেক্ষায় আছে — ট্রান্সাকশন: <code><?= e((string) $pendingReq['trx_id']) ?></code></span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($tierPlan): ?>
            <?php
            $quotaCats = [
                ['tool', 'tool_quota', 'সাধারণ টুল'],
                ['bdris', 'bdris_quota', 'BDRIS আবেদন'],
                ['generator', 'generator_quota', 'জেনারেটর'],
            ];
            ?>
            <div class="sub-status is-active">
                <span class="ic" aria-hidden="true"><span class="material-icons">workspace_premium</span></span>
                <div>
                    আপনার বর্তমান প্ল্যান: <strong><?= e((string) $tierPlan['label']) ?></strong> — মেয়াদ শেষ: <strong><?= e($fmtDay($until)) ?></strong>। এই মাসের ব্যবহার:
                    <?php foreach ($quotaCats as [$catKey, $quotaField, $catLabel]): ?>
                        <?php $catQuota = (int) ($tierPlan[$quotaField] ?? 0); ?>
                        <br><?= e($catLabel) ?>: <?php if ($catQuota > 0): ?>ব্যবহার: <strong><?= $bn(repdoc_plan_usage((int) $user['id'], $catKey)) ?>/<?= $bn($catQuota) ?></strong><?php else: ?><strong>আনলিমিটেড</strong><?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="benefits">
            <div class="benefit" data-reveal="benefits">
                <span class="bic" aria-hidden="true"><span class="material-icons">all_inclusive</span></span>
                <div><strong>প্ল্যান অনুযায়ী মাসিক কোটা</strong><span>প্রতিটি প্ল্যানে টুল, BDRIS আবেদন ও জেনারেটরের নির্দিষ্ট মাসিক কোটা থাকে — নিজের ব্যবহারের হিসাব এই পেজেই দেখতে পাবেন।</span></div>
            </div>
            <div class="benefit" data-reveal="benefits">
                <span class="bic" aria-hidden="true"><span class="material-icons">download_done</span></span>
                <div><strong>অ্যাড ছাড়া ডাউনলোড</strong><span>টেমপ্লেট ডাউনলোডে ১৫ সেকেন্ডের অ্যাড-গেট অপেক্ষা করতে হবে না।</span></div>
            </div>
            <div class="benefit" data-reveal="benefits">
                <span class="bic" aria-hidden="true"><span class="material-icons">calendar_month</span></span>
                <div><strong>দৈনিক লিমিট নেই</strong><span>ফ্রি ভিজিটরদের দিনে ৫টি ডাউনলোডের সীমা সাবস্ক্রাইবারদের জন্য নয়।</span></div>
            </div>
            <div class="benefit" data-reveal="benefits">
                <span class="bic" aria-hidden="true"><span class="material-icons">event_available</span></span>
                <div><strong>মেয়াদ যোগ হয়ে যায়</strong><span>আগেভাগে কিনলেও দিন নষ্ট হয় না — নতুন মেয়াদ বর্তমান মেয়াদের শেষে যোগ হয়।</span></div>
            </div>
        </div>

        <h2 class="sub-h">প্ল্যান বেছে নিন</h2>
        <p class="sub-lede">তিনটি প্ল্যানই মাসিক — প্ল্যান অনুযায়ী প্রতি মাসে সাধারণ টুল, BDRIS আবেদন ও জেনারেটরের কোটা আলাদা।</p>

        <div class="plans" role="radiogroup" aria-label="সাবস্ক্রিপশন প্ল্যান">
            <?php foreach ($plans as $i => $p): ?>
                <?php $save = ($monthlyRate !== null && (int) $p['months'] > 1) ? $monthlyRate * (int) $p['months'] - (int) $p['price'] : 0; ?>
                <?php $perMonth = (int) round($p['price'] / max(1, (int) $p['months'])); ?>
                <div class="plan <?= $i === $bestIdx ? 'best is-selected' : '' ?>" role="radio" tabindex="0"
                     aria-checked="<?= $i === $bestIdx ? 'true' : 'false' ?>"
                     data-plan-card data-key="<?= e($p['key']) ?>" data-label="<?= e($p['label']) ?>"
                     data-price="<?= (int) $p['price'] ?>" data-per="<?= $bn((int) $p['months']) ?> মাস · মাসপ্রতি ≈ ৳<?= $bn($perMonth) ?>"
                     data-reveal="plans">
                    <span class="plan-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span>
                    <?php if ($i === $bestIdx && count($plans) > 1): ?>
                        <span class="badge">সবচেয়ে সাশ্রয়ী</span>
                    <?php endif; ?>
                    <h3><?= e($p['label']) ?></h3>
                    <div class="months">মোট <?= $bn((int) $p['months']) ?> মাসের জন্য</div>
                    <div class="price"><small>৳</small><?= $bn((int) $p['price']) ?></div>
                    <div class="per">মাসপ্রতি ≈ ৳<?= $bn($perMonth) ?></div>
                    <?php if ((int) ($p['tool_quota'] ?? 0) > 0 || (int) ($p['bdris_quota'] ?? 0) > 0 || (int) ($p['generator_quota'] ?? 0) > 0): ?>
                        <ul class="quotas" style="list-style:none;margin:10px 0 0;padding:0;display:grid;gap:4px;font-size:.92rem">
                            <?php if ((int) ($p['tool_quota'] ?? 0) > 0): ?><li>সাধারণ টুল: <?= $bn((int) $p['tool_quota']) ?> বার/মাস</li><?php endif; ?>
                            <?php if ((int) ($p['bdris_quota'] ?? 0) > 0): ?><li>BDRIS আবেদন: <?= $bn((int) $p['bdris_quota']) ?>টা/মাস</li><?php endif; ?>
                            <?php if ((int) ($p['generator_quota'] ?? 0) > 0): ?><li>জেনারেটর: <?= $bn((int) $p['generator_quota']) ?> বার/মাস</li><?php endif; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if ($save > 0): ?>
                        <div><span class="save">মাসিক প্ল্যানের তুলনায় ৳<?= $bn($save) ?> সাশ্রয়</span></div>
                    <?php else: ?>
                        <div><span class="nosave">স্বল্পমেয়াদে চেষ্টার জন্য উপযোগী</span></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php $selPlan = $plans[$bestIdx] ?? $plans[0]; ?>
        <?php $selPer = (int) round($selPlan['price'] / max(1, (int) $selPlan['months'])); ?>
        <div class="sumbar" id="sumBar">
            <div class="sum-info">
                <span class="sum-label" id="sumLabel"><?= e($selPlan['label']) ?></span>
                <span class="sum-per" id="sumPer"><?= $bn((int) $selPlan['months']) ?> মাস · মাসপ্রতি ≈ ৳<?= $bn($selPer) ?></span>
            </div>
            <span class="sum-price"><small>৳</small><span id="sumPrice" data-price="<?= (int) $selPlan['price'] ?>"><?= $bn((int) $selPlan['price']) ?></span></span>
            <?php if (!$user): ?>
                <a class="sum-cta" href="<?= e(repdoc_url('public/login/?next=/public/subscribe/')) ?>">লগইন করে কিনুন</a>
            <?php elseif ($bkash !== ''): ?>
                <a class="sum-cta" href="#payment">পেমেন্ট ফর্মে যান</a>
            <?php endif; ?>
        </div>

        <?php if (!$user): ?>
            <div class="cta-card" style="margin-top:26px">
                <p>সাবস্ক্রিপশন কিনতে আপনার Repdoc অ্যাকাউন্টে লগইন করুন। অ্যাকাউন্ট না থাকলে উদ্যোক্তা হিসেবে আবেদন করে অ্যাকাউন্ট তৈরি করুন।</p>
                <a class="cta-btn" href="<?= e(repdoc_url('public/login/?next=/public/subscribe/')) ?>">লগইন করুন</a>
            </div>
        <?php elseif ($bkash === ''): ?>
            <div class="cta-card" style="margin-top:26px">
                <p style="margin:0">অনলাইন পেমেন্টের নম্বর শীঘ্রই এখানে যোগ হচ্ছে। জরুরি প্রয়োজনে সাপোর্টে যোগাযোগ করুন: <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a></p>
            </div>
        <?php else: ?>
            <h2 class="sub-h">পেমেন্ট করুন</h2>
            <p class="sub-lede">বিকাশে টাকা পাঠিয়ে ট্রান্সাকশন আইডিটা জমা দিন — যাচাই শেষে সাবস্ক্রিপশন চালু হয়ে যাবে।</p>

            <div class="pay-grid">
                <div class="pay-card" data-reveal="pay">
                    <h3>কীভাবে পেমেন্ট করবেন</h3>
                    <ol class="steps">
                        <li>
                            <span class="n">১</span>
                            <div>
                                বিকাশ অ্যাপ বা USSD থেকে নিচের নম্বরে <strong>Send Money</strong> করুন:
                                <div class="bkash-num">
                                    <span class="brand">bKash</span>
                                    <span class="num"><?= e($bkash) ?></span>
                                    <button type="button" class="copy-btn" id="copyBkash" data-copy="<?= e($bkash) ?>">কপি করুন</button>
                                </div>
                            </div>
                        </li>
                        <li>
                            <span class="n">২</span>
                            <div>পেমেন্টের পর পাওয়া <strong>ট্রান্সাকশন আইডি (TrxID)</strong> আর যে নম্বর থেকে টাকা পাঠিয়েছেন, তা পাশের ফরমে জমা দিন।</div>
                        </li>
                        <li>
                            <span class="n">৩</span>
                            <div>আমরা যাচাই করে (সাধারণত কয়েক ঘণ্টার মধ্যে) আপনার সাবস্ক্রিপশন চালু করে দেব — প্রোফাইল পেজেই মেয়াদ দেখতে পাবেন।</div>
                        </li>
                    </ol>

                    <?php /* Device-adaptive illustration: phone mockup on narrow
                           screens, browser-window mockup on wide screens — both
                           live in the DOM and CSS picks one (see subscribe.css).
                           Content is generic (Send Money + TrxID), decorative. */ ?>
                    <div class="pay-illus" aria-hidden="true">
                        <div class="mock mock-phone">
                            <div class="mk-notch"></div>
                            <div class="mk-head">Send Money</div>
                            <div class="mk-field"><span>প্রাপক নম্বর</span><i>01•• •••• •••</i></div>
                            <div class="mk-field"><span>পরিমাণ</span><i>৳ •••</i></div>
                            <div class="mk-btn">Send Money</div>
                            <div class="mk-trx"><span class="material-icons">receipt_long</span><b>TrxID</b><i>••••••••••</i><span class="material-icons">content_copy</span></div>
                        </div>
                        <div class="mock mock-desktop">
                            <div class="mk-bar"><span class="mk-dots"><i></i><i></i><i></i></span><span class="mk-url">Send Money</span></div>
                            <div class="mk-body">
                                <div class="mk-cols">
                                    <div class="mk-field"><span>প্রাপক নম্বর</span><i>01•• •••• •••</i></div>
                                    <div class="mk-field"><span>পরিমাণ</span><i>৳ •••</i></div>
                                </div>
                                <div class="mk-btn">Send Money</div>
                                <div class="mk-trx"><span class="material-icons">receipt_long</span><b>TrxID</b><i>••••••••••</i><span class="material-icons">content_copy</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <form class="pay-card sub-form" id="payment" data-reveal="pay" method="post" action="<?= e(repdoc_url('public/subscribe/')) ?>">
                    <h3>পেমেন্টের তথ্য জমা দিন</h3>
                    <?= csrf_field() ?>
                    <div class="field">
                        <span class="flabel" id="planLabel">প্ল্যান বেছে নিন</span>
                        <div role="radiogroup" aria-labelledby="planLabel">
                            <?php foreach ($plans as $i => $p): ?>
                                <label class="planpick">
                                    <input type="radio" name="plan_key" value="<?= e($p['key']) ?>" required <?= $i === $bestIdx ? 'checked' : '' ?>>
                                    <span class="dot" aria-hidden="true"></span>
                                    <span><?= e($p['label']) ?><br><span class="pp-per"><?= $bn((int) $p['months']) ?> মাস · মাসপ্রতি ≈ ৳<?= $bn((int) round($p['price'] / max(1, $p['months']))) ?></span></span>
                                    <span class="pp-price">৳<?= $bn((int) $p['price']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="field">
                        <label class="flabel" for="trx_id">বিকাশ ট্রান্সাকশন আইডি</label>
                        <input type="text" id="trx_id" name="trx_id" required autocomplete="off" placeholder="যেমন: 9HX7ABC123" style="text-transform:uppercase">
                    </div>
                    <div class="field">
                        <label class="flabel" for="sender_phone">যে নম্বর থেকে টাকা পাঠিয়েছেন</label>
                        <input type="text" id="sender_phone" name="sender_phone" required autocomplete="tel" inputmode="tel" placeholder="01XXXXXXXXX">
                    </div>
                    <button type="submit" class="submit-btn">পেমেন্ট অনুরোধ পাঠান</button>
                    <p class="form-note">ভুল TrxID দিলে যাচাইয়ে দেরি হতে পারে — পাঠানোর আগে মিলিয়ে নিন।</p>
                </form>
            </div>
        <?php endif; ?>

        <h2 class="sub-h">সাধারণ জিজ্ঞাসা</h2>
        <div class="faq-list">
            <?php foreach ($SUB_FAQS as $faq): ?>
            <details class="faq" data-reveal="faq">
                <summary><?= e($faq['q']) ?><span class="material-icons" aria-hidden="true">expand_more</span></summary>
                <div class="faq-body"><div><p><?= isset($faq['a_html']) ? $faq['a_html'] : e($faq['a']) ?></p></div></div>
            </details>
            <?php endforeach; ?>
        </div>

        <p class="support-line">যেকোনো সাহায্যে লিখুন: <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a></p>
    </main>

    <?php repdoc_render_bdris_footer(); ?>

</body>
</html>
