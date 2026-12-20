<?php
declare(strict_types=1);

/**
 * Repdoc — generator subscription: plans, manual-bKash payment, status.
 *
 * The form-based generators run on a subscription (monthly ৳499,
 * 6 months ৳899, 1 year ৳1299 by default — admin/subscriptions.php owns
 * the prices). The user sends money to the bKash number shown here,
 * submits the transaction ID, and an admin approves it; approval
 * grants the months (src/subscription.php). Template downloads stay
 * free behind the ad gate — subscribers skip the ads.
 */

// Guest page-cache readiness (same pattern as the homepage): when the
// request carries no session cookie, the visitor is a guest and the
// rendered page contains nothing per-user — so skip the session
// entirely (no Set-Cookie, no no-store limiter) and mark the response
// edge-cacheable for the Cloudflare guest cache rule. Requests WITH
// the cookie keep the exact previous behaviour (session, no-store).
$__subGuestCache = !isset($_COOKIE['repdoc_sid']) || (string) $_COOKIE['repdoc_sid'] === '';
if ($__subGuestCache) {
    define('REPDOC_NO_AUTO_SESSION', true);
}

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
require_once dirname(__DIR__, 2) . '/src/smpg.php';
require_once dirname(__DIR__, 2) . '/src/reviews.php';
repdoc_security_headers();
if ($__subGuestCache && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !headers_sent()) {
    header('Cache-Control: public, max-age=0, s-maxage=3600');
}

$settings = repdoc_subscription_settings();
$plans = $settings['plans'];
$bkash = $settings['bkash_number'];
$user = current_user();
$until = $user ? user_subscription_until((int) $user['id']) : null;
$active = $user ? user_has_active_subscription((int) $user['id']) : false;
$pendingReq = $user ? repdoc_subscription_user_pending_request((int) $user['id']) : null;

$error = '';
$success = '';

/* Subscriber review submit/edit (Ajax from the review form below).
 * Logged-in ACTIVE subscribers only; CSRF-verified; the review always
 * (re)enters pending for admin approval. Guests never reach here with
 * a session, so nothing per-user can enter the guest page cache. */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && (string) ($_POST['action'] ?? '') === 'submit_review') {
    $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
        || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    $respond = static function (bool $ok, string $message) use ($isAjax): void {
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode([
                'ok' => $ok,
                'message' => $message,
                'csrf_token' => csrf_token(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        // No-JS fallback: fall through to the page with a flash-style note.
        $GLOBALS['__reviewFlash'] = [$ok, $message];
    };
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $respond(false, 'নিরাপত্তা টোকেন মেলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।');
    } elseif (!$user) {
        $respond(false, 'রিভিউ দিতে আগে লগইন করুন।');
    } elseif (!$active) {
        $respond(false, 'শুধু সক্রিয় সাবস্ক্রাইবাররাই রিভিউ দিতে পারেন।');
    } else {
        $result = repdoc_review_submit(
            (int) $user['id'],
            (int) ($_POST['stars'] ?? 0),
            (string) ($_POST['body'] ?? '')
        );
        $respond($result['ok'], $result['ok']
            ? 'ধন্যবাদ! আপনার রিভিউ জমা হয়েছে — অ্যাডমিন অনুমোদনের পর এখানে প্রকাশিত হবে।'
            : $result['error']);
    }
    if (isset($GLOBALS['__reviewFlash'])) {
        [$__ok, $__msg] = $GLOBALS['__reviewFlash'];
        if ($__ok) { $success = $__msg; } else { $error = $__msg; }
    }
}

/* Public review data (approved only — safe in the guest cache) and,
 * for a logged-in subscriber, their own review for the form. */
$reviewSummary = repdoc_reviews_summary();
$approvedReviews = $reviewSummary['count'] > 0 ? repdoc_reviews_approved(24) : [];
$myReview = ($user && $active) ? repdoc_review_for_user((int) $user['id']) : null;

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
/* Homepage plan cards link here with ?plan_key=monthly|half|yearly
   (the checkout endpoint's param name) — preselect that plan. The
   'best value' badge stays on $bestIdx; only selection moves. */
$selIdx = $bestIdx;
$__reqPlan = (string) ($_GET['plan_key'] ?? '');
foreach ($plans as $i => $p) {
    if ($__reqPlan !== '' && (string) $p['key'] === $__reqPlan) { $selIdx = $i; break; }
}
$daysLeft = $active && $until ? max(0, (int) ceil(((int) strtotime((string) $until) - time()) / 86400)) : 0;

$priceOf = static function (int $months) use ($plans): int {
    foreach ($plans as $pl) if ((int) $pl['months'] === $months) return (int) $pl['price'];
    return 0;
};
$SEO_TITLE = 'Repdoc সাবস্ক্রিপশন — BDRIS Tools ও সব জেনারেটর মাসিক ' . $bn($priceOf(1)) . ' টাকা থেকে';
$SEO_DESC  = 'Repdoc সাবস্ক্রিপশন প্ল্যান: মাসিক ' . $bn($priceOf(1)) . ' টাকা, ৬ মাস ' . $bn($priceOf(6)) . ' টাকা, ১ বছর ' . $bn($priceOf(12)) . ' টাকা। মেয়াদজুড়ে BDRIS Tools, সব জেনারেটর ও টুলস ব্যবহারের সুবিধা।';
$CANON     = repdoc_canonical('public/subscribe/');

/* The page's visible FAQ section and its FAQPage JSON-LD share this one
 * source, so the schema can never drift from what visitors read. 'a' is
 * the plain-text answer (used verbatim in the schema); 'a_html' is set
 * only where the visible answer carries markup (the support mailto). */
$SUB_FAQS = [
    [
        'q' => 'সাবস্ক্রিপশন চালু হতে কতক্ষণ লাগে?',
        'a' => 'পেমেন্ট যাচাই সর্বোচ্চ ৫ মিনিটের মধ্যে করা হয়। অনুমোদন হলে খবর ইমেইলে পাবেন, প্রোফাইল পেজে মেয়াদ দেখতে পাবেন, আর সব জেনারেটর সঙ্গে সঙ্গে ব্যবহার করা যাবে।',
    ],
    [
        'q' => 'মেয়াদ থাকতেই আবার কিনলে কী হবে?',
        'a' => 'নতুন মেয়াদ বর্তমান মেয়াদের শেষে যোগ হয়ে যায় — আগেভাগে কিনলেও একদিনও নষ্ট হয় না।',
    ],
    [
        'q' => 'টেমপ্লেট ডাউনলোড কি সাবস্ক্রিপশন ছাড়া করা যায়?',
        'a' => 'হ্যাঁ — সব টেমপ্লেট ফাইল শর্তসহ ফ্রি ডাউনলোড করা যায়: ১৫ সেকেন্ডের বিজ্ঞাপনের পর, দিনে সর্বোচ্চ ৫টি। সাবস্ক্রাইবারদের জন্য বিজ্ঞাপনও নেই, দৈনিক ৫টির সীমাও নেই।',
    ],
    [
        'q' => 'পেমেন্ট কীভাবে করব, চার্জ কার?',
        'a' => 'প্ল্যান বেছে পেমেন্ট পেজে যান, বিকাশ বা নগদে Send Money করে TrxID জমা দিন। Send Money চার্জ আপনার — ঠিক প্ল্যানের পরিমাণটাই পাঠান, চার্জ আলাদা যোগ হবে। Repdoc কখনো আপনার PIN বা OTP চাইবে না।',
    ],
    [
        'q' => 'ভুল পরিমাণ পাঠালে কী হবে?',
        'a' => 'কম পাঠালে মাসিক প্ল্যানের হিসাবে, বেশি পাঠালে বাছা প্ল্যানের হিসাবে দিন যোগ হবে (ভগ্নাংশ বাদ; যেমন ৩০০ টাকা = ১৮ দিন)। তবে ভুল পরিমাণের অর্ডার বাতিলও হতে পারে — এ বিষয়ে Repdoc-এর সিদ্ধান্তই চূড়ান্ত। তাই ঠিক পরিমাণটাই পাঠান।',
    ],
    [
        'q' => 'ভুল ট্রান্সাকশন আইডি জমা দিলে কী হবে?',
        'a' => 'যাচাইয়ে মিল না পেলে অনুরোধটি অনুমোদন হবে না। সেক্ষেত্রে সঠিক TrxID দিয়ে আবার জমা দিন, অথবা WhatsApp-এ যোগাযোগ করুন: 01336710020, ইমেইল: support@repdoc.xyz',
        'a_html' => 'যাচাইয়ে মিল না পেলে অনুরোধটি অনুমোদন হবে না। সেক্ষেত্রে সঠিক TrxID দিয়ে আবার জমা দিন, অথবা <a href="https://wa.me/8801336710020" target="_blank" rel="noopener">WhatsApp 01336710020</a> / <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a>-এ যোগাযোগ করুন।',
    ],
    [
        'q' => 'সাবস্ক্রিপশন ফি ফেরত পাওয়া যাবে কি?',
        'a' => 'সাবস্ক্রিপশন ফি ফেরত দেওয়া হয় না — বিস্তারিত Refund Policy-তে। একমাত্র ব্যতিক্রম: টাকা যাচাই হয়েছে কিন্তু Repdoc-এর ত্রুটিতে সেবা একেবারেই চালু করা যায়নি হলে প্রথমে সেবা চালু করে দেওয়া হবে, সম্ভব না হলে পরিশোধিত অর্থ ফেরত দেওয়া হবে।',
        'a_html' => 'সাবস্ক্রিপশন ফি ফেরত দেওয়া হয় না — বিস্তারিত <a href="' . repdoc_url('refund/') . '">Refund Policy</a>-তে। একমাত্র ব্যতিক্রম: টাকা যাচাই হয়েছে কিন্তু Repdoc-এর ত্রুটিতে সেবা একেবারেই চালু করা যায়নি হলে প্রথমে সেবা চালু করে দেওয়া হবে, সম্ভব না হলে পরিশোধিত অর্থ ফেরত দেওয়া হবে।',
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
    // Product/Offer schema from the same live plan settings as the cards.
    repdoc_jsonld_subscription_product();
    ?>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap">
    <style>
    /* Even feature/proof rows (no 3+1 orphan), >=44px tap targets. */
    body.sub-ant .benefits{grid-template-columns:repeat(4,minmax(0,1fr))}
    body.sub-ant .proof-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
    @media (max-width:900px){body.sub-ant .benefits{grid-template-columns:repeat(2,minmax(0,1fr))}body.sub-ant .proof-grid{grid-template-columns:1fr}}
    @media (max-width:520px){body.sub-ant .benefits{grid-template-columns:1fr}}
    body.sub-ant .rv-pick{min-height:44px}
    body.sub-ant .sub-steps{text-align:left;max-width:640px;margin:0 auto 14px;padding-left:22px;line-height:1.75;font-size:15.5px;color:#33415C}
    body.sub-ant .sub-pin-note{font-weight:700;color:#0b2a5b}
    </style>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/apply.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/bdris-shell.css?v=10')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=10')) ?>">
        <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/subscribe.css?v=6')) ?>">
    <script src="<?= e(repdoc_url('src/assets/js/subscribe.js?v=4')) ?>" defer></script>
</head>
<body class="apply-body bdris-auth sub-ant">
    <?php repdoc_render_tool_header('subscribe', 'সাবস্ক্রিপশন', $user ? user_balance((int) $user['id']) : 0, $user ? is_admin() : false); ?>
    <?php repdoc_render_bdris_hero('সাবস্ক্রিপশন', 'একবার কিনলেই মেয়াদজুড়ে BDRIS Tools, সব জেনারেটর ও টুলস ব্যবহারের সুবিধা। টেমপ্লেট ডাউনলোড শর্তসহ ফ্রি — সাবস্ক্রাইবারদের অ্যাডও দেখতে হয় না।'); ?>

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
                        আপনার কোনো সাবস্ক্রিপশন নেই। BDRIS Tools ও জেনারেটর ব্যবহারে নিচের যেকোনো প্ল্যান কিনুন।
                    <?php endif; ?>
                    <?php if ($pendingReq): ?>
                        <br><span class="pend"><span class="material-icons" aria-hidden="true">schedule</span> একটি পেমেন্ট অনুরোধ যাচাইয়ের অপেক্ষায় আছে — ট্রান্সাকশন: <code><?= e((string) $pendingReq['trx_id']) ?></code> · <a href="<?= e(repdoc_url('public/payment/?plan=' . e((string) $pendingReq['plan_key']))) ?>">অবস্থা দেখুন</a></span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="benefits">
            <div class="benefit" data-reveal="benefits">
                <span class="bic" aria-hidden="true"><span class="material-icons">all_inclusive</span></span>
                <div><strong>BDRIS Tools + সব জেনারেটর</strong><span>সাবস্ক্রিপশনের মেয়াদজুড়ে জন্ম/মৃত্যু আবেদন, সংশোধন, সার্চসহ অন্তর্ভুক্ত টুল ও জেনারেটর ব্যবহার করুন; প্রতি-ব্যবহারে আলাদা চার্জ নেই।</span></div>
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

        <h2 class="sub-h">কাজের প্রমাণ — BDRIS Tools-এ যা পাবেন</h2>
        <p class="sub-bdris-highlight"><span class="material-icons" aria-hidden="true">bolt</span> Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করুন; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</p>
        <p class="sub-lede">সাবস্ক্রিপশনের মূল কাজ BDRIS Tools: জন্ম ও মৃত্যু নিবন্ধনের আবেদন, সংশোধন, সার্চ আর সংরক্ষিত আবেদন — সব এক ড্যাশবোর্ডে।</p>
        <div class="proof-grid">
            <div class="proof" data-reveal="proof">
                <span class="bic" aria-hidden="true"><span class="material-icons">edit_note</span></span>
                <strong>সংশোধনে পুরাতন ও নতুন তথ্য পাশাপাশি</strong>
                <span>রেকর্ড লোড হলেই বর্তমান তথ্য ফর্মের পাশাপাশি থাকে — মিলিয়ে দেখে শুধু ভুলটুকু বদলান।</span>
                <span class="proof-compare" aria-hidden="true">
                    <span class="pc-old">রহিম উদ্দিন</span>
                    <span class="material-icons">arrow_forward</span>
                    <span class="pc-new">মোঃ রহিম উদ্দিন</span>
                </span>
                <span class="proof-note">নমুনা তথ্য দিয়ে দেখানো হয়েছে।</span>
            </div>
            <div class="proof" data-reveal="proof">
                <span class="bic" aria-hidden="true"><span class="material-icons">smartphone</span></span>
                <strong>মোবাইলেই পুরো কাজ, QR দিয়ে ছবি আপলোড</strong>
                <span>মোবাইলের জন্য সাজানো ফর্মে আবেদন সরাসরি ফোন থেকে; কম্পিউটারে বসলে QR স্ক্যান করে ফোনের ছবি সরাসরি ফর্মে পাঠান — কেবল লাগে না।</span>
            </div>
            <div class="proof" data-reveal="proof">
                <span class="bic" aria-hidden="true"><span class="material-icons">checklist</span></span>
                <strong>ধাপে ধাপে কাজ, আবেদন সংরক্ষিত</strong>
                <span>লগইন, ফর্মে তথ্য, OTP যাচাই, জমা — প্রতিটি আবেদন আপনার অ্যাকাউন্টে সংরক্ষিত থাকে, কপি প্রিন্ট করা যায় যেকোনো সময়।</span>
            </div>
        </div>
        <p class="proof-link"><a href="<?= e(repdoc_url('blogs/bdris-tools-ki/')) ?>">BDRIS Tools কী ও কীভাবে কাজ করে — সম্পূর্ণ গাইড পড়ুন</a></p>

        <h2 class="sub-h">প্ল্যান বেছে নিন</h2>
        <p class="sub-lede">সব প্ল্যানেই একই সুবিধা — শুধু মেয়াদে পার্থক্য। মেয়াদ যত লম্বা, মাসপ্রতি খরচ তত কম।</p>

        <div class="plans" role="radiogroup" aria-label="সাবস্ক্রিপশন প্ল্যান">
            <?php foreach ($plans as $i => $p): ?>
                <?php $save = ($monthlyRate !== null && (int) $p['months'] > 1) ? $monthlyRate * (int) $p['months'] - (int) $p['price'] : 0; ?>
                <?php $perMonth = (int) round($p['price'] / max(1, (int) $p['months'])); ?>
                <div class="plan <?= ($i === $bestIdx ? 'best ' : '') . ($i === $selIdx ? 'is-selected' : '') ?>" role="radio" tabindex="0"
                     aria-checked="<?= $i === $selIdx ? 'true' : 'false' ?>"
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
                    <?php if ($save > 0): ?>
                        <div><span class="save">মাসিক প্ল্যানের তুলনায় ৳<?= $bn($save) ?> সাশ্রয়</span></div>
                    <?php else: ?>
                        <div><span class="nosave">স্বল্পমেয়াদে চেষ্টার জন্য উপযোগী</span></div>
                    <?php endif; ?>
                    <a class="plan-cta" href="<?= e(repdoc_url('public/payment/?plan=' . $p['key'])) ?>" aria-label="<?= e($p['label']) ?> প্ল্যানে পেমেন্ট করুন">এই প্ল্যানে পেমেন্ট করুন</a>
                </div>
            <?php endforeach; ?>
        </div>

        <?php $selPlan = $plans[$selIdx] ?? $plans[0]; ?>
        <?php $selPer = (int) round($selPlan['price'] / max(1, (int) $selPlan['months'])); ?>
        <div class="sumbar" id="sumBar">
            <div class="sum-info">
                <span class="sum-label" id="sumLabel"><?= e($selPlan['label']) ?></span>
                <span class="sum-per" id="sumPer"><?= $bn((int) $selPlan['months']) ?> মাস · মাসপ্রতি ≈ ৳<?= $bn($selPer) ?></span>
            </div>
            <span class="sum-price"><small>৳</small><span id="sumPrice" data-price="<?= (int) $selPlan['price'] ?>"><?= $bn((int) $selPlan['price']) ?></span></span>
            <a class="sum-cta" id="sumCta" href="<?= e(repdoc_url('public/payment/?plan=' . $selPlan['key'])) ?>">পেমেন্ট পেজে যান</a>
        </div>

        <div class="cta-card" style="margin-top:26px">
            <ol class="sub-steps">
                <?php if (!$user): ?>
                <li><a href="<?= e(repdoc_url('public/login/')) ?>">লগইন করুন</a> — অ্যাকাউন্ট না থাকলে <a href="<?= e(repdoc_url('Entrepreneur/apply/')) ?>">উদ্যোক্তা হিসেবে আবেদন করুন</a>; আবেদন অনুমোদন হলে লগইন করে পেমেন্ট করা যাবে। লগইনের পর বাছা প্ল্যানসহ পেমেন্ট পেজেই ফিরবেন।</li>
                <?php endif; ?>
                <li>উপরে প্ল্যান বেছে পেমেন্ট পেজে যান, বিকাশ বা নগদে Send Money করে TrxID জমা দিন। Send Money চার্জ আপনার — ঠিক প্ল্যানের পরিমাণটাই পাঠান।</li>
                <li>পেমেন্ট যাচাই সর্বোচ্চ ৫ মিনিটের মধ্যে করা হয়। অনুমোদন হলে খবর ইমেইলে পাবেন, প্রোফাইল পেজে মেয়াদ দেখতে পাবেন, আর সব জেনারেটর সঙ্গে সঙ্গে ব্যবহার করা যাবে।</li>
            </ol>
            <p class="sub-pin-note">সতর্কতা: Repdoc কখনো আপনার PIN বা OTP চাইবে না — কেউ চাইলে দেবেন না।</p>
        </div>

        <?php
        /* ---- Subscriber reviews (approved only; real data or empty state) ---- */
        $starRow = static function (float $value, string $label): string {
            $html = '<span class="rv-stars" role="img" aria-label="' . e($label) . '">';
            for ($i = 1; $i <= 5; $i++) {
                if ($value >= $i - 0.25) {
                    $html .= '<span class="material-icons rv-on" aria-hidden="true">star</span>';
                } elseif ($value >= $i - 0.75) {
                    $html .= '<span class="material-icons rv-on" aria-hidden="true">star_half</span>';
                } else {
                    $html .= '<span class="material-icons rv-off" aria-hidden="true">star_border</span>';
                }
            }
            return $html . '</span>';
        };
        $bnDate = static function ($value) use ($bn): string {
            $ts = strtotime((string) ($value ?? ''));
            if (!$ts) return '';
            $months = [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
            return $bn((int) date('j', $ts)) . ' ' . $months[(int) date('n', $ts)] . ' ' . $bn((int) date('Y', $ts));
        };
        $initialOf = static function (string $name): string {
            $name = trim($name);
            if ($name === '') return '?';
            return function_exists('mb_substr') ? mb_substr($name, 0, 1, 'UTF-8') : substr($name, 0, 1);
        };
        ?>
        <section class="rv-section" aria-labelledby="rvTitle">
            <h2 class="sub-h" id="rvTitle">সাবস্ক্রাইবারদের মতামত</h2>
            <p class="sub-lede">BDRIS Tools ব্যবহারকারীদের আসল অভিজ্ঞতা</p>

            <?php if ($reviewSummary['count'] > 0): ?>
                <div class="rv-summary">
                    <div class="rv-avg">
                        <span class="rv-avg-num"><?= $bn(number_format((float) $reviewSummary['average'], 1, '.', '')) ?></span>
                        <?= $starRow((float) $reviewSummary['average'], 'গড় রেটিং ' . $bn(number_format((float) $reviewSummary['average'], 1, '.', '')) . ' / ৫') ?>
                        <span class="rv-avg-count">মোট <?= $bn($reviewSummary['count']) ?>টি রিভিউ</span>
                    </div>
                    <div class="rv-dist" aria-label="রেটিং বণ্টন">
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                            <?php $n = (int) $reviewSummary['distribution'][$s]; $pct = $reviewSummary['count'] > 0 ? (int) round($n * 100 / $reviewSummary['count']) : 0; ?>
                            <div class="rv-dist-row">
                                <span class="rv-dist-label"><?= $bn($s) ?> <span class="material-icons rv-on" aria-hidden="true">star</span></span>
                                <span class="rv-bar"><span class="rv-bar-fill" style="width:<?= $pct ?>%"></span></span>
                                <span class="rv-dist-n"><?= $bn($n) ?></span>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
                <p class="rv-verified-line"><span class="material-icons" aria-hidden="true">verified</span> প্রতিটি রিভিউ যাচাইকৃত সাবস্ক্রাইবারের, অ্যাডমিন অনুমোদনের পর প্রকাশিত</p>

                <div class="rv-grid">
                    <?php foreach ($approvedReviews as $rv): ?>
                        <article class="rv-card">
                            <div class="rv-card-head">
                                <span class="rv-avatar" aria-hidden="true"><?= e($initialOf((string) ($rv['fullname'] ?? ''))) ?></span>
                                <div class="rv-who">
                                    <span class="rv-name"><?= e((string) ($rv['fullname'] ?? '')) ?> <span class="material-icons rv-verified" title="যাচাইকৃত সাবস্ক্রাইবার" aria-label="যাচাইকৃত সাবস্ক্রাইবার">verified</span></span>
                                    <span class="rv-meta">যাচাইকৃত সাবস্ক্রাইবার<?php $d = $bnDate($rv['updated_at'] ?? $rv['created_at'] ?? ''); if ($d !== ''): ?> · <?= e($d) ?><?php endif; ?></span>
                                </div>
                            </div>
                            <?= $starRow((float) (int) $rv['stars'], $bn((int) $rv['stars']) . ' / ৫ স্টার') ?>
                            <p class="rv-text"><?= e((string) $rv['body']) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="rv-empty">
                    <span class="material-icons" aria-hidden="true">rate_review</span>
                    <strong>এখনো কোনো রিভিউ নেই</strong>
                    <p>প্রথম রিভিউটি আসলেই এখানে গড় রেটিংসহ দেখাবে। ততদিন সার্চ স্কিমায় কোনো রেটিং যাবে না।</p>
                </div>
                <p class="rv-verified-line"><span class="material-icons" aria-hidden="true">verified</span> প্রতিটি রিভিউ যাচাইকৃত সাবস্ক্রাইবারের, অ্যাডমিন অনুমোদনের পর প্রকাশিত</p>
            <?php endif; ?>

            <?php if ($user && $active): ?>
                <?php
                $myStars = $myReview ? (int) $myReview['stars'] : 0;
                $myBody = $myReview ? (string) $myReview['body'] : '';
                $myStatus = $myReview ? (string) $myReview['status'] : '';
                $starLabels = [1 => 'খারাপ', 2 => 'মোটামুটি', 3 => 'ভালো', 4 => 'খুব ভালো', 5 => 'চমৎকার'];
                ?>
                <form class="rv-form" id="reviewForm" method="post" action="<?= e(repdoc_url('public/subscribe/')) ?>" novalidate>
                    <h3><?= $myReview ? 'আপনার রিভিউ' : 'আপনার অভিজ্ঞতা লিখুন' ?></h3>
                    <div class="rv-who-strip">
                        <span class="rv-avatar" aria-hidden="true"><?= e($initialOf((string) ($user['fullname'] ?? ''))) ?></span>
                        <div class="rv-who">
                            <span class="rv-name"><?= e((string) ($user['fullname'] ?? '')) ?> <span class="material-icons rv-verified" aria-hidden="true">verified</span></span>
                            <span class="rv-meta">সক্রিয় সাবস্ক্রাইবার<?php if ($until): ?> · মেয়াদ <?= e($bnDate($until)) ?> পর্যন্ত<?php endif; ?></span>
                        </div>
                        <?php if ($myStatus === 'pending'): ?>
                            <span class="rv-status is-pending">অনুমোদনের অপেক্ষায়</span>
                        <?php elseif ($myStatus === 'approved'): ?>
                            <span class="rv-status is-approved">প্রকাশিত</span>
                        <?php elseif ($myStatus === 'rejected'): ?>
                            <span class="rv-status is-rejected">প্রকাশিত হয়নি — সংশোধন করে আবার পাঠান</span>
                        <?php endif; ?>
                    </div>

                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="submit_review">

                    <fieldset class="rv-picker">
                        <legend>আপনার রেটিং</legend>
                        <div class="rv-picker-stars" role="radiogroup" aria-label="স্টার রেটিং">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <label class="rv-pick" data-star="<?= $s ?>">
                                    <input type="radio" name="stars" value="<?= $s ?>" <?= $myStars === $s ? 'checked' : '' ?>>
                                    <span class="material-icons" aria-hidden="true"><?= $myStars >= $s ? 'star' : 'star_border' ?></span>
                                    <span class="rv-pick-label"><?= e($starLabels[$s]) ?></span>
                                </label>
                            <?php endfor; ?>
                        </div>
                        <p class="rv-picker-current" id="rvPickerLabel" aria-live="polite"><?= $myStars > 0 ? e($starLabels[$myStars]) : 'স্টার বেছে নিন' ?></p>
                    </fieldset>

                    <label class="rv-body-label" for="rvBody">আপনার অভিজ্ঞতা</label>
                    <textarea class="rv-body" id="rvBody" name="body" rows="4" maxlength="500" placeholder="BDRIS Tools ব্যবহার করে কেমন লাগল, কোন কাজে সবচেয়ে উপকার পেলেন — সংক্ষেপে লিখুন।"><?= e($myBody) ?></textarea>
                    <div class="rv-counter"><span id="rvCount"><?= $bn(function_exists('mb_strlen') ? mb_strlen($myBody, 'UTF-8') : strlen($myBody)) ?></span> / <?= $bn(500) ?> অক্ষর (কমপক্ষে <?= $bn(10) ?>)</div>

                    <div class="rv-rules">
                        <strong>রিভিউর নিয়ম</strong>
                        <ul>
                            <li>শুধু সক্রিয় সাবস্ক্রাইবাররাই রিভিউ দিতে পারেন; একজন একটি রিভিউ।</li>
                            <li>জমা দেওয়ার পর রিভিউ অ্যাডমিন অনুমোদনের অপেক্ষায় থাকে — অনুমোদনের পরই প্রকাশিত হয়।</li>
                            <li>রিভিউ সম্পাদনা করলে আবার অনুমোদন লাগবে; ততদিন আগেরটি প্রকাশিত থাকবে না।</li>
                        </ul>
                    </div>

                    <div class="rv-feedback" id="rvFeedback" role="status" aria-live="polite" hidden></div>
                    <button type="submit" class="rv-submit" id="rvSubmit">
                        <span class="rv-submit-text"><?= $myReview ? 'সংশোধন করে আবার পাঠান' : 'রিভিউ জমা দিন' ?></span>
                        <span class="rv-spinner" aria-hidden="true" hidden></span>
                    </button>
                </form>
            <?php elseif (!$user): ?>
                <p class="rv-login-cta">সাবস্ক্রাইবার হলে লগইন করে আপনার অভিজ্ঞতা লিখতে পারবেন। <a href="<?= e(repdoc_url('public/login/') . '?next=' . rawurlencode('/public/subscribe/')) ?>">লগইন করুন</a></p>
            <?php endif; ?>
        </section>

        <h2 class="sub-h">সাধারণ জিজ্ঞাসা</h2>
        <div class="faq-list">
            <?php foreach ($SUB_FAQS as $faq): ?>
            <details class="faq" data-reveal="faq">
                <summary><?= e($faq['q']) ?><span class="material-icons" aria-hidden="true">expand_more</span></summary>
                <div class="faq-body"><div><p><?= isset($faq['a_html']) ? $faq['a_html'] : e($faq['a']) ?></p></div></div>
            </details>
            <?php endforeach; ?>
        </div>

        <p class="support-line">যেকোনো সাহায্যে: <a href="https://wa.me/8801336710020" target="_blank" rel="noopener">WhatsApp 01336710020</a> · <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a></p>
        <p class="support-line"><a href="<?= e(repdoc_url('terms/')) ?>">সেবার শর্তাবলি</a> · <a href="<?= e(repdoc_url('refund/')) ?>">ফেরত নীতি</a> · <a href="<?= e(repdoc_url('privacy/')) ?>">গোপনীয়তা নীতি</a></p>
    </main>

    <?php repdoc_render_bdris_footer(); ?>
    <script>if(window.gtag){gtag('event','view_item_list',{item_list_name:'subscription_plans'});document.querySelectorAll('.plan-cta,.sum-cta,.cta-btn').forEach(function(a){a.addEventListener('click',function(){gtag('event','select_item',{item_list_name:'subscription_plans'});});});}</script>

</body>
</html>
