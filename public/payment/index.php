<?php
declare(strict_types=1);

/**
 * Repdoc — dedicated subscription payment page.
 *
 * Subscribe (public/subscribe/) is the plan/benefits/FAQ landing;
 * this page is checkout only: method (bKash/Nagad) → Send Money →
 * TrxID, with the order summary always visible. Payment is personal
 * Send Money + TrxID + owner approval via SMPG — never a PIN/OTP
 * entry screen. Login is mandatory; guests return here after login
 * with the chosen plan intact.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
require_once dirname(__DIR__, 2) . '/src/smpg.php';
repdoc_security_headers();
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$plans = repdoc_subscription_plans();
$planKey = (string) ($_GET['plan'] ?? $_GET['plan_key'] ?? 'yearly');
$plan = repdoc_subscription_plan($planKey) ?? repdoc_subscription_plan('yearly') ?? $plans[0];
$planKey = (string) $plan['key'];

$user = current_user();
if (!$user) {
    header('Location: ' . repdoc_url('public/login/?next=' . rawurlencode('/public/payment/?plan=' . $planKey)));
    exit;
}

$until = user_subscription_until((int) $user['id']);
$active = user_has_active_subscription((int) $user['id']);
$pendingReq = repdoc_subscription_user_pending_request((int) $user['id']);
$monthlyPrice = 499;
foreach ($plans as $p) if ((int) $p['months'] === 1) $monthlyPrice = (int) $p['price'];
$planDays = repdoc_subscription_plan_days((int) $plan['months']);
$baseTs = ($active && $until) ? (int) strtotime($until) : time();
$newUntil = date('d M Y', (int) strtotime('+' . (int) $plan['months'] . ' months', $baseTs));
$cliffDays = repdoc_subscription_days_for_amount($plan, (int) $plan['price'] - 1)['days'];

$bn = static function ($value): string {
    return strtr((string) $value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
};

$config = [
    'planKey' => $planKey,
    'planLabel' => (string) $plan['label'],
    'months' => (int) $plan['months'],
    'price' => (int) $plan['price'],
    'planDays' => $planDays,
    'monthlyPrice' => $monthlyPrice,
    'checkoutUrl' => repdoc_url('public/subscribe/checkout.php'),
    'pendingRequestId' => $pendingReq ? (int) $pendingReq['id'] : 0,
    'whatsapp' => '01336710020',
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>পেমেন্ট — Repdoc সাবস্ক্রিপশন</title>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/apply.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/bdris-shell.css?v=10')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=10')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/payment.css?v=1')) ?>">
    <script src="<?= e(repdoc_url('src/assets/js/payment.js?v=1')) ?>" defer></script>
    <!-- GA4 (DEC-017): plan/value only, never name/mobile/TrxID. -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-JB176LK4NM"></script>
    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','G-JB176LK4NM');gtag('event','begin_checkout',{currency:'BDT',value:<?= (int) $plan['price'] ?>,items:[{item_id:'<?= e($planKey) ?>',item_name:'Repdoc subscription'}]});document.addEventListener('click',function(ev){if(ev.target&&ev.target.id==='submitBtn'){gtag('event','payment_submit',{currency:'BDT',value:<?= (int) $plan['price'] ?>,plan:'<?= e($planKey) ?>'});}});</script>
</head>
<body class="apply-body bdris-auth pay-page">
    <?php repdoc_render_tool_header('subscribe', 'পেমেন্ট', user_balance((int) $user['id']), is_admin()); ?>

    <main class="pay-wrap">
        <div class="pay-head">
            <h1>পেমেন্ট করুন</h1>
            <p><?= e($plan['label']) ?> প্ল্যান · ৳<?= $bn((int) $plan['price']) ?> — বিকাশ বা নগদে Send Money করে TrxID জমা দিন। যাচাই সর্বোচ্চ ৫ মিনিট।</p>
        </div>

        <div class="pay-resume" id="resumeBanner" hidden role="status">
            <span class="material-icons" aria-hidden="true">history</span>
            <span id="resumeText">আপনার আগের অর্ডার ফিরিয়ে আনা হয়েছে। টাকা ইতিমধ্যে পাঠিয়ে থাকলে আবার পাঠাবেন না।</span>
            <button type="button" class="pay-resume-x" id="resumeClose" aria-label="বন্ধ করুন"><span class="material-icons" aria-hidden="true">close</span></button>
        </div>

        <ol class="pay-steps" id="paySteps" aria-label="পেমেন্টের ধাপ">
            <li data-step-dot="1" class="is-current"><span class="dot">১</span>মাধ্যম</li>
            <li data-step-dot="2"><span class="dot">২</span>Send Money</li>
            <li data-step-dot="3"><span class="dot">৩</span>TrxID যাচাই</li>
        </ol>

        <div class="pay-grid">
            <section class="pay-main" aria-live="off">

                <!-- Step 1: method -->
                <div class="pay-panel" data-panel="1">
                    <h2 tabindex="-1">পেমেন্ট মাধ্যম বেছে নিন</h2>
                    <div class="method-list" role="radiogroup" aria-label="পেমেন্ট মাধ্যম">
                        <button type="button" class="method-card method-bkash" role="radio" aria-checked="false" data-method="bkash">
                            <img src="<?= e(repdoc_url('src/assets/image/payment/bkash-logo.png')) ?>" alt="বিকাশ" height="44">
                            <span class="method-name">বিকাশ (bKash)</span>
                            <span class="method-sub">নিজের বিকাশ অ্যাপ থেকে Send Money করুন</span>
                            <span class="method-radio" aria-hidden="true"></span>
                        </button>
                        <button type="button" class="method-card method-nagad" role="radio" aria-checked="false" data-method="nagad">
                            <img src="<?= e(repdoc_url('src/assets/image/payment/nagad-logo.png')) ?>" alt="নগদ" height="44">
                            <span class="method-name">নগদ (Nagad)</span>
                            <span class="method-sub">নিজের নগদ অ্যাপ থেকে Send Money করুন</span>
                            <span class="method-radio" aria-hidden="true"></span>
                        </button>
                    </div>
                    <div class="pay-safety">
                        <span class="material-icons" aria-hidden="true">shield</span>
                        <p><strong>নিরাপত্তা:</strong> Repdoc কখনো আপনার বিকাশ/নগদ PIN বা OTP চাইবে না। পেমেন্ট আপনার নিজের অ্যাপ থেকে Send Money করুন — এই পেজে শুধু TrxID জমা দিতে হবে। এটি মার্চেন্ট পেমেন্ট নয়, ব্যক্তিগত Send Money।</p>
                    </div>
                    <div class="pay-actions">
                        <a class="pay-btn pay-btn-ghost" href="<?= e(repdoc_url('public/subscribe/')) ?>"><span class="material-icons" aria-hidden="true">arrow_back</span>প্ল্যান বদলান</a>
                        <button type="button" class="pay-btn pay-btn-primary" id="toStep2" disabled>মাধ্যম বাছুন</button>
                    </div>
                </div>

                <!-- Step 2: send money -->
                <div class="pay-panel" data-panel="2" hidden>
                    <div class="send-head" id="sendHead">
                        <img id="sendLogo" src="" alt="" height="40">
                        <div>
                            <h2 tabindex="-1" id="sendTitle">Send Money করুন</h2>
                            <p>সময়সীমা নেই — নিজের অ্যাপ থেকে পাঠিয়ে ফিরে আসুন।</p>
                        </div>
                    </div>
                    <div class="send-box">
                        <div class="send-row">
                            <span class="send-label">প্রাপকের নাম</span>
                            <strong>Repdoc</strong>
                        </div>
                        <div class="send-row">
                            <span class="send-label">প্রাপক নম্বর (<span id="sendMethodName">বিকাশ</span> Personal)</span>
                            <span class="send-value"><strong id="walletNumber">লোড হচ্ছে…</strong>
                            <button type="button" class="copy-btn" id="copyNumber" disabled><span class="material-icons" aria-hidden="true">content_copy</span><span>কপি</span></button></span>
                        </div>
                        <div class="send-row">
                            <span class="send-label">পাঠানোর পরিমাণ (ঠিক এই পরিমাণটাই)</span>
                            <span class="send-value"><strong id="sendAmount"><?= (int) $plan['price'] ?> টাকা</strong>
                            <button type="button" class="copy-btn" id="copyAmount"><span class="material-icons" aria-hidden="true">content_copy</span><span>কপি</span></button></span>
                        </div>
                    </div>
                    <ul class="send-notes">
                        <li>অ্যাপে প্রাপকের নাম হিসেবে <strong>Repdoc</strong> দেখাবে — নাম মিললেই পাঠান।</li>
                        <li>Send Money চার্জ আপনার; ব্যালেন্সে পরিমাণের ওপর চার্জের টাকাও রাখুন, নইলে পাঠানো ব্যর্থ হবে।</li>
                        <li>Reference ঘরে আপনার Repdoc অ্যাকাউন্টের ইমেইল বা মোবাইল নম্বর লিখুন (না লিখলেও সমস্যা নেই)।</li>
                        <li class="cliff">ঠিক <strong><?= (int) $plan['price'] ?> টাকা</strong> পাঠালেই পূর্ণ <?= $bn($planDays) ?> দিন পাবেন। মাত্র ১ টাকা কম (<?= (int) $plan['price'] - 1 ?> টাকা) পাঠালে মেয়াদ হবে মাত্র <?= $bn($cliffDays) ?> দিন — কম পাঠালে মাসিক প্ল্যানের হিসাবে দিন যোগ হয়, বেশি পাঠালে বাছা প্ল্যানের হিসাবে। ভুল পরিমাণের অর্ডার বাতিলও হতে পারে; এ বিষয়ে Repdoc-এর সিদ্ধান্তই চূড়ান্ত।</li>
                    </ul>
                    <p class="pay-error" id="walletError" role="alert" hidden></p>
                    <div class="pay-actions">
                        <button type="button" class="pay-btn pay-btn-ghost" id="backTo1"><span class="material-icons" aria-hidden="true">arrow_back</span>মাধ্যম বদলান</button>
                        <button type="button" class="pay-btn pay-btn-primary" id="toStep3">Send Money সম্পন্ন করেছি</button>
                    </div>
                </div>

                <!-- Step 3: TrxID -->
                <div class="pay-panel" data-panel="3" hidden>
                    <h2 tabindex="-1">TrxID জমা দিন</h2>
                    <div class="pay-lock" id="lockBanner">
                        <span class="material-icons" aria-hidden="true">lock</span>
                        <span>প্ল্যান ও মাধ্যম লক করা হয়েছে, যাতে পাঠানো টাকার সঙ্গে অর্ডার মেলে।</span>
                        <button type="button" class="pay-link" id="unlockBtn">আমি এখনো পাঠাইনি</button>
                    </div>
                    <form id="trxForm" novalidate>
                        <?= csrf_field() ?>
                        <div class="field">
                            <label for="trxId">ট্রান্সাকশন আইডি (TrxID)</label>
                            <div class="input-row">
                                <input type="text" id="trxId" name="trx_id" autocomplete="off" autocapitalize="characters" placeholder="যেমন: 9HX7ABC123" aria-describedby="trxErr">
                                <button type="button" class="copy-btn" id="pasteTrx"><span class="material-icons" aria-hidden="true">content_paste</span><span>পেস্ট</span></button>
                            </div>
                            <p class="field-err" id="trxErr" role="alert" hidden></p>
                        </div>
                        <div class="field">
                            <label for="senderPhone">যে নম্বর থেকে টাকা পাঠিয়েছেন</label>
                            <input type="tel" id="senderPhone" name="sender_phone" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" aria-describedby="senderErr senderHint">
                            <p class="field-hint" id="senderHint">অন্যের নম্বর থেকে পাঠালে সেই নম্বরটাই লিখুন — যাচাইয়ে সেটাই মেলানো হবে।</p>
                            <p class="field-err" id="senderErr" role="alert" hidden></p>
                        </div>
                        <div class="field">
                            <label for="sentAmount">কত টাকা পাঠিয়েছেন? <span class="opt">(ঐচ্ছিক)</span></label>
                            <input type="number" id="sentAmount" name="sent_amount" inputmode="numeric" min="1" placeholder="<?= (int) $plan['price'] ?>" aria-describedby="sentHint">
                            <p class="field-hint" id="sentHint">ঠিক পরিমাণ পাঠালে খালি রাখলেও চলবে।</p>
                        </div>
                        <p class="pay-error" id="submitError" role="alert" hidden></p>
                        <div class="pay-actions">
                            <button type="button" class="pay-btn pay-btn-ghost" id="backTo2"><span class="material-icons" aria-hidden="true">arrow_back</span>ফিরে যান</button>
                            <button type="submit" class="pay-btn pay-btn-primary" id="submitBtn">যাচাইয়ের জন্য জমা দিন</button>
                        </div>
                    </form>
                </div>

                <!-- Pending -->
                <div class="pay-panel pay-state" data-panel="pending" hidden>
                    <span class="state-ic is-pending"><span class="material-icons" aria-hidden="true">hourglass_top</span></span>
                    <h2 tabindex="-1">যাচাই হচ্ছে</h2>
                    <p id="pendingText">আপনার পেমেন্ট যাচাই হচ্ছে — সর্বোচ্চ ৫ মিনিটের মধ্যে। অনুমোদন হলে খবর ইমেইলেও পাবেন, পেজ বন্ধ করলেও সমস্যা নেই।</p>
                    <dl class="receipt" id="pendingReceipt"></dl>
                    <p class="pay-error" id="pendingEscalation" role="alert" hidden>৫ মিনিটের বেশি হয়ে গেছে — দুঃখিত। অর্ডার আইডি ও TrxIDসহ WhatsApp-এ জানান, আমরা দেখছি।</p>
                    <div class="pay-actions pay-actions-center">
                        <a class="pay-btn pay-btn-wa" id="pendingWa" href="https://wa.me/8801336710020" target="_blank" rel="noopener">WhatsApp-এ জানান</a>
                        <a class="pay-btn pay-btn-ghost" href="mailto:support@repdoc.xyz">ইমেইল করুন</a>
                    </div>
                </div>

                <!-- Success -->
                <div class="pay-panel pay-state" data-panel="success" hidden>
                    <span class="state-ic is-success"><span class="material-icons" aria-hidden="true">check_circle</span></span>
                    <h2 tabindex="-1" id="successTitle">সাবস্ক্রিপশন সক্রিয় হয়েছে</h2>
                    <p id="successText">খবর আপনার ইমেইলেও পাঠানো হয়েছে। এখন সাবস্ক্রিপশনের মেয়াদজুড়ে BDRIS Tools ও সব জেনারেটর ব্যবহার করতে পারবেন।</p>
                    <dl class="receipt" id="successReceipt"></dl>
                    <div class="pay-actions pay-actions-center">
                        <a class="pay-btn pay-btn-primary" href="https://tools.repdoc.xyz/tools/bdris-tools/">BDRIS Tools-এ যান</a>
                        <a class="pay-btn pay-btn-ghost" href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন পেজ</a>
                    </div>
                </div>

                <!-- Failed -->
                <div class="pay-panel pay-state" data-panel="failed" hidden>
                    <span class="state-ic is-failed"><span class="material-icons" aria-hidden="true">error</span></span>
                    <h2 tabindex="-1" id="failTitle">যাচাইয়ে মিল পাওয়া যায়নি</h2>
                    <p id="failText">জমা দেওয়া তথ্য যাচাইয়ে মেলেনি। টাকা সত্যিই কেটে থাকলে একই TrxID আবার জমা দেবেন না — অর্ডার আইডিসহ WhatsApp-এ জানান।</p>
                    <dl class="receipt" id="failReceipt"></dl>
                    <div class="pay-actions pay-actions-center">
                        <a class="pay-btn pay-btn-wa" id="failWa" href="https://wa.me/8801336710020" target="_blank" rel="noopener">WhatsApp-এ জানান</a>
                        <button type="button" class="pay-btn pay-btn-ghost" id="retryBtn">নতুন করে শুরু করুন</button>
                    </div>
                </div>
            </section>

            <aside class="pay-summary" aria-label="অর্ডার সামারি">
                <h2><span class="material-icons" aria-hidden="true">shopping_bag</span>অর্ডার সামারি</h2>
                <dl>
                    <div><dt>প্ল্যান</dt><dd><?= e($plan['label']) ?> · <?= $bn((int) $plan['months']) ?> মাস</dd></div>
                    <div><dt>মাসপ্রতি খরচ</dt><dd>≈ ৳<?= $bn((int) round($plan['price'] / max(1, (int) $plan['months']))) ?></dd></div>
                    <div><dt>অর্ডার আইডি</dt><dd id="sumOrder"><?= $pendingReq ? 'RD-' . (int) $pendingReq['id'] : 'জমার পর পাবেন' ?></dd></div>
                    <div><dt>অ্যাকাউন্ট</dt><dd><?= e((string) ($user['fullname'] ?? '')) ?><br><span class="sum-sub"><?= e((string) ($user['email'] ?? '')) ?></span></dd></div>
                    <div><dt>বর্তমান মেয়াদ</dt><dd><?= $active && $until ? e(date('d M Y', (int) strtotime($until))) . ' পর্যন্ত' : 'সক্রিয় সাবস্ক্রিপশন নেই' ?></dd></div>
                    <div><dt>কিনলে নতুন মেয়াদ</dt><dd><?= e($newUntil) ?> পর্যন্ত</dd></div>
                    <div class="sum-total"><dt>পাঠানোর পরিমাণ</dt><dd>৳<?= $bn((int) $plan['price']) ?></dd></div>
                    <div><dt>Send Money চার্জ</dt><dd>আপনার (আলাদা যোগ হবে)</dd></div>
                </dl>
                <p class="sum-note">কম পাঠালে মাসিক প্ল্যানের হিসাবে, বেশি পাঠালে বাছা প্ল্যানের হিসাবে দিন যোগ হবে (ভগ্নাংশ বাদ)। ভুল পরিমাণের অর্ডার বাতিলও হতে পারে — Repdoc-এর সিদ্ধান্তই চূড়ান্ত।</p>
                <p class="sum-support">সাহায্য: <a href="https://wa.me/8801336710020" target="_blank" rel="noopener">WhatsApp 01336710020</a> · <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a></p>
                <p class="sum-support"><a href="<?= e(repdoc_url('public/subscribe/')) ?>">প্ল্যান ও নীতি দেখুন</a></p>
            </aside>
        </div>
    </main>

    <div class="pay-sticky" id="paySticky">
        <div class="pay-sticky-info">
            <strong><?= e($plan['label']) ?> প্ল্যান</strong>
            <span id="stickyStep">ধাপ ১/৩ · পেমেন্ট মাধ্যম</span>
        </div>
        <span class="pay-sticky-price">৳<?= $bn((int) $plan['price']) ?></span>
        <button type="button" class="pay-btn pay-btn-primary" id="stickyCta" disabled>মাধ্যম বাছুন</button>
    </div>

    <?php repdoc_render_bdris_footer(); ?>
    <script type="application/json" id="payConfig"><?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
</body>
</html>
