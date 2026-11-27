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

$SEO_TITLE = 'Repdoc সাবস্ক্রিপশন — সব জেনারেটর মাসিক ৩০০ টাকা থেকে';
$SEO_DESC  = 'Repdoc-এর ফরম-ভিত্তিক ডকুমেন্ট জেনারেটরের সাবস্ক্রিপশন প্ল্যান: মাসিক ৩০০ টাকা, ৬ মাস ৭০০ টাকা, ১ বছর ১০০০ টাকা। মেয়াদে সব জেনারেটর আনলিমিটেড।';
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/apply.css?v=2')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/bdris-shell.css?v=5')) ?>">
    <style>
        .sub-wrap{max-width:1060px;margin:0 auto;padding:30px 16px 64px}
        .sub-h{font-size:22px;font-weight:800;color:#142747;margin:34px 0 6px;text-align:center}
        .sub-lede{color:#5d6470;font-size:15.5px;line-height:1.7;text-align:center;margin:0 auto 20px;max-width:640px}
        /* status card */
        .sub-status{display:flex;gap:14px;align-items:flex-start;border:1px solid #d8dee7;border-left:5px solid #94a3b8;border-radius:16px;padding:18px 20px;margin-bottom:8px;background:#fff;font-size:15.5px;line-height:1.75;box-shadow:0 2px 10px rgba(20,39,71,.05)}
        .sub-status.is-active{border-left-color:#047857;background:#f7fdf9}
        .sub-status.is-expired{border-left-color:#d97706;background:#fffdf5}
        .sub-status .ic{flex:none;width:40px;height:40px;border-radius:12px;background:#eef3fa;display:flex;align-items:center;justify-content:center}
        .sub-status.is-active .ic{background:#dcf2e7}
        .sub-status.is-expired .ic{background:#fdeecb}
        .sub-status .ic svg{width:22px;height:22px;stroke:#33506e;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .sub-status.is-active .ic svg{stroke:#047857}
        .sub-status.is-expired .ic svg{stroke:#b45309}
        .sub-status strong{color:#142747}
        .sub-status .pend{display:inline-block;margin-top:6px;background:#fff7e6;border:1px solid #f0dfae;color:#7a5b12;border-radius:999px;padding:3px 12px;font-size:13.5px}
        /* benefits */
        .benefits{display:grid;grid-template-columns:repeat(auto-fit,minmax(215px,1fr));gap:12px;margin:22px 0 4px}
        .benefit{display:flex;gap:11px;align-items:flex-start;background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:14px 16px}
        .benefit .ck{flex:none;width:24px;height:24px;border-radius:50%;background:#047857;color:#fff;display:flex;align-items:center;justify-content:center;margin-top:2px}
        .benefit .ck svg{width:14px;height:14px;stroke:#fff;fill:none;stroke-width:3;stroke-linecap:round;stroke-linejoin:round}
        .benefit strong{display:block;font-size:15px;color:#142747}
        .benefit span{font-size:13.5px;color:#5d6470;line-height:1.55}
        /* plans */
        .plans{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px;margin:20px 0 8px;align-items:stretch}
        .plan{position:relative;border:1.5px solid #d8dee7;border-radius:20px;padding:26px 20px 22px;background:#fff;text-align:center;display:flex;flex-direction:column;box-shadow:0 2px 10px rgba(20,39,71,.04)}
        .plan.best{border-color:#047857;box-shadow:0 14px 34px rgba(4,120,87,.16)}
        .plan .badge{position:absolute;top:-13px;left:50%;transform:translateX(-50%);background:#047857;color:#fff;font-size:12.5px;font-weight:700;border-radius:999px;padding:4px 14px;white-space:nowrap}
        .plan h3{margin:0 0 4px;font-size:18px;color:#142747}
        .plan .months{color:#5d6470;font-size:13.5px}
        .plan .price{font-size:40px;font-weight:800;color:#142747;margin:12px 0 2px;line-height:1.1}
        .plan .price small{font-size:19px;font-weight:700}
        .plan .per{color:#5d6470;font-size:14px}
        .plan .save{margin-top:12px;background:#ecfdf5;color:#047857;font-weight:700;font-size:13.5px;border-radius:999px;padding:5px 12px;display:inline-block}
        .plan .nosave{margin-top:12px;font-size:13.5px;color:#94a3b8}
        /* payment */
        .pay-grid{display:grid;grid-template-columns:1fr 1.15fr;gap:16px;margin-top:20px;align-items:start}
        @media (max-width:820px){.pay-grid{grid-template-columns:1fr}}
        .pay-card{border:1px solid #d8dee7;border-radius:20px;padding:24px;background:#fff;box-shadow:0 2px 10px rgba(20,39,71,.04)}
        .pay-card h3{margin:0 0 16px;font-size:18px;color:#142747}
        .steps{list-style:none;margin:0;padding:0;counter-reset:step}
        .steps li{display:flex;gap:13px;margin-bottom:18px;line-height:1.65;font-size:15px;color:#33415c}
        .steps li:last-child{margin-bottom:0}
        .steps .n{flex:none;width:28px;height:28px;border-radius:50%;background:#142747;color:#fff;font-weight:700;font-size:14px;display:flex;align-items:center;justify-content:center;margin-top:2px}
        .bkash-num{display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:#fdf2f8;border:1.5px dashed #e0218a;border-radius:14px;padding:12px 16px;margin-top:6px}
        .bkash-num .brand{font-weight:800;color:#e0218a;font-size:14px;letter-spacing:.3px}
        .bkash-num .num{font-size:23px;font-weight:800;letter-spacing:.6px;color:#142747}
        .copy-btn{margin-left:auto;background:#e0218a;color:#fff;border:0;border-radius:9px;padding:8px 16px;font-size:14px;font-weight:700;cursor:pointer}
        .copy-btn:hover{background:#b91c6e}
        /* form */
        .sub-form .field{margin-bottom:16px}
        .sub-form label.flabel{display:block;font-weight:700;margin-bottom:8px;color:#142747;font-size:15px}
        .sub-form input[type=text]{width:100%;padding:12px 14px;border:1.5px solid #c6cdd8;border-radius:12px;font-size:16px;box-sizing:border-box;background:#fff}
        .sub-form input[type=text]:focus{outline:none;border-color:#047857;box-shadow:0 0 0 3px rgba(4,120,87,.15)}
        .planpick{position:relative;display:flex;align-items:center;gap:10px;border:1.5px solid #d8dee7;border-radius:13px;padding:12px 14px;margin-bottom:9px;cursor:pointer;font-size:15px;background:#fff;transition:border-color .15s,background .15s}
        .planpick input{position:absolute;opacity:0;pointer-events:none}
        .planpick .dot{flex:none;width:19px;height:19px;border-radius:50%;border:2px solid #b6c2d2;box-sizing:border-box}
        .planpick .pp-price{margin-left:auto;font-weight:800;color:#142747}
        .planpick .pp-per{color:#5d6470;font-size:13px}
        .planpick:has(input:checked){border-color:#047857;background:#f0fdf7}
        .planpick:has(input:checked) .dot{border-color:#047857;background:#047857;box-shadow:inset 0 0 0 3.5px #f0fdf7}
        .planpick:has(input:focus-visible){box-shadow:0 0 0 3px rgba(4,120,87,.2)}
        .submit-btn{width:100%;background:#047857;color:#fff;border:0;border-radius:12px;padding:14px 22px;font-size:16.5px;font-weight:800;cursor:pointer}
        .submit-btn:hover{background:#065f46}
        .form-note{font-size:13.5px;color:#5d6470;line-height:1.65;margin:12px 0 0;text-align:center}
        .cta-card{border:1px solid #d8dee7;border-radius:20px;padding:30px 24px;background:#fff;text-align:center;box-shadow:0 2px 10px rgba(20,39,71,.04)}
        .cta-card p{margin:0 0 16px;font-size:16px;line-height:1.7;color:#33415c}
        .cta-btn{background:#047857;color:#fff;border-radius:12px;padding:13px 30px;font-size:16px;font-weight:800;text-decoration:none;display:inline-block}
        .cta-btn:hover{background:#065f46}
        /* faq */
        .faq{max-width:760px;margin:0 auto}
        .faq details{border:1px solid #e2e8f0;border-radius:14px;background:#fff;margin-bottom:10px;padding:0 18px}
        .faq summary{cursor:pointer;font-weight:700;color:#142747;font-size:15.5px;padding:15px 0;list-style:none}
        .faq summary::-webkit-details-marker{display:none}
        .faq details p{margin:0 0 16px;color:#5d6470;font-size:14.5px;line-height:1.75}
        .support-line{text-align:center;color:#5d6470;font-size:14.5px;margin-top:30px}
        .support-line a{color:#047857;font-weight:700}
    </style>
</head>
<body class="apply-body bdris-auth">
    <?php repdoc_render_tool_header('subscribe', 'সাবস্ক্রিপশন', $user ? user_balance((int) $user['id']) : 0, $user ? is_admin() : false); ?>
    <?php repdoc_render_bdris_hero('জেনারেটর সাবস্ক্রিপশন', 'একবার কিনলেই মেয়াদজুড়ে সব ফরম-ভিত্তিক জেনারেটর আনলিমিটেড। টেমপ্লেট ডাউনলোড সবসময় ফ্রি — সাবস্ক্রাইবারদের অ্যাডও দেখতে হয় না।'); ?>

    <main class="sub-wrap">
        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="alert alert-success" role="status"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if ($user): ?>
            <div class="sub-status <?= $active ? 'is-active' : ($until ? 'is-expired' : '') ?>">
                <span class="ic" aria-hidden="true">
                    <?php if ($active): ?>
                        <svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>
                    <?php elseif ($until): ?>
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/></svg>
                    <?php else: ?>
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a7 7 0 0 1 14 0v1"/></svg>
                    <?php endif; ?>
                </span>
                <div>
                    <?php if ($active): ?>
                        আপনার সাবস্ক্রিপশন <strong>সক্রিয়</strong> আছে — মেয়াদ শেষ: <strong><?= e($fmtDay($until)) ?></strong> (আরও <?= $daysLeft ?> দিন বাকি)। নতুন প্ল্যান কিনলে মেয়াদ এই তারিখের পর থেকে যোগ হবে।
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

        <div class="benefits">
            <div class="benefit">
                <span class="ck" aria-hidden="true"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></span>
                <div><strong>সব জেনারেটর আনলিমিটেড</strong><span>মেয়াদজুড়ে প্রতিটি ফরম-ভিত্তিক জেনারেটর যতবার খুশি ব্যবহার করুন।</span></div>
            </div>
            <div class="benefit">
                <span class="ck" aria-hidden="true"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></span>
                <div><strong>অ্যাড ছাড়া ডাউনলোড</strong><span>টেমপ্লেট ডাউনলোডে ১৫ সেকেন্ডের অ্যাড-গেট অপেক্ষা করতে হবে না।</span></div>
            </div>
            <div class="benefit">
                <span class="ck" aria-hidden="true"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></span>
                <div><strong>দৈনিক লিমিট নেই</strong><span>ফ্রি ভিজিটরদের দিনে ৫টি ডাউনলোডের সীমা সাবস্ক্রাইবারদের জন্য নয়।</span></div>
            </div>
            <div class="benefit">
                <span class="ck" aria-hidden="true"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></span>
                <div><strong>মেয়াদ যোগ হয়ে যায়</strong><span>আগেভাগে কিনলেও দিন নষ্ট হয় না — নতুন মেয়াদ বর্তমান মেয়াদের শেষে যোগ হয়।</span></div>
            </div>
        </div>

        <h2 class="sub-h">প্ল্যান বেছে নিন</h2>
        <p class="sub-lede">সব প্ল্যানেই একই সুবিধা — শুধু মেয়াদে পার্থক্য। মেয়াদ যত লম্বা, মাসপ্রতি খরচ তত কম।</p>

        <div class="plans">
            <?php foreach ($plans as $i => $p): ?>
                <?php $save = ($monthlyRate !== null && (int) $p['months'] > 1) ? $monthlyRate * (int) $p['months'] - (int) $p['price'] : 0; ?>
                <div class="plan <?= $i === $bestIdx ? 'best' : '' ?>">
                    <?php if ($i === $bestIdx && count($plans) > 1): ?>
                        <span class="badge">সবচেয়ে সাশ্রয়ী</span>
                    <?php endif; ?>
                    <h3><?= e($p['label']) ?></h3>
                    <div class="months">মোট <?= (int) $p['months'] ?> মাসের জন্য</div>
                    <div class="price"><small>৳</small><?= (int) $p['price'] ?></div>
                    <div class="per">মাসপ্রতি ≈ ৳<?= (int) round($p['price'] / max(1, $p['months'])) ?></div>
                    <?php if ($save > 0): ?>
                        <div><span class="save">মাসিক প্ল্যানের তুলনায় ৳<?= $save ?> সাশ্রয়</span></div>
                    <?php else: ?>
                        <div><span class="nosave">স্বল্পমেয়াদে চেষ্টার জন্য উপযোগী</span></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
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
                <div class="pay-card">
                    <h3>কীভাবে পেমেন্ট করবেন</h3>
                    <ol class="steps">
                        <li>
                            <span class="n">১</span>
                            <div>
                                বিকাশ অ্যাপ বা USSD থেকে নিচের নম্বরে <strong>Send Money</strong> করুন:
                                <div class="bkash-num">
                                    <span class="brand">bKash</span>
                                    <span class="num"><?= e($bkash) ?></span>
                                    <button type="button" class="copy-btn" id="copyBkash">কপি করুন</button>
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
                </div>

                <form class="pay-card sub-form" method="post" action="<?= e(repdoc_url('public/subscribe/')) ?>">
                    <h3>পেমেন্টের তথ্য জমা দিন</h3>
                    <?= csrf_field() ?>
                    <div class="field">
                        <span class="flabel" id="planLabel">প্ল্যান বেছে নিন</span>
                        <div role="radiogroup" aria-labelledby="planLabel">
                            <?php foreach ($plans as $i => $p): ?>
                                <label class="planpick">
                                    <input type="radio" name="plan_key" value="<?= e($p['key']) ?>" required <?= $i === $bestIdx ? 'checked' : '' ?>>
                                    <span class="dot" aria-hidden="true"></span>
                                    <span><?= e($p['label']) ?><br><span class="pp-per"><?= (int) $p['months'] ?> মাস · মাসপ্রতি ≈ ৳<?= (int) round($p['price'] / max(1, $p['months'])) ?></span></span>
                                    <span class="pp-price">৳<?= (int) $p['price'] ?></span>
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
        <div class="faq">
            <?php foreach ($SUB_FAQS as $faq): ?>
            <details>
                <summary><?= e($faq['q']) ?></summary>
                <p><?= isset($faq['a_html']) ? $faq['a_html'] : e($faq['a']) ?></p>
            </details>
            <?php endforeach; ?>
        </div>

        <p class="support-line">যেকোনো সাহায্যে লিখুন: <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a></p>
    </main>

    <?php repdoc_render_bdris_footer(); ?>

    <?php if ($user && $bkash !== ''): ?>
    <script>
    (function () {
        var btn = document.getElementById('copyBkash');
        if (!btn) return;
        btn.addEventListener('click', function () {
            var num = <?= json_encode($bkash) ?>;
            function done() {
                btn.textContent = 'কপি হয়েছে ✓';
                setTimeout(function () { btn.textContent = 'কপি করুন'; }, 2000);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(num).then(done, done);
            } else {
                var ta = document.createElement('textarea');
                ta.value = num;
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(ta);
                done();
            }
        });
    })();
    </script>
    <?php endif; ?>
</body>
</html>
