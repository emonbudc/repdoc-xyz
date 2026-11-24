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

$SEO_TITLE = 'সাবস্ক্রিপশন — Repdoc জেনারেটর প্ল্যান';
$SEO_DESC  = 'Repdoc-এর ফরম-ভিত্তিক ডকুমেন্ট জেনারেটরের সাবস্ক্রিপশন প্ল্যান: মাসিক ৩০০ টাকা, ৬ মাস ৭০০ টাকা, ১ বছর ১০০০ টাকা। মেয়াদে সব জেনারেটর আনলিমিটেড।';
$CANON     = repdoc_url('public/subscribe/');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
    repdoc_seo_head([
        'title'       => $SEO_TITLE,
        'description' => $SEO_DESC,
        'canonical'   => $CANON,
        'type'        => 'website',
        'locale'      => 'bn_BD',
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
        .sub-wrap{max-width:880px;margin:0 auto;padding:28px 16px 56px}
        .sub-status{border:1px solid #d8dee7;border-radius:14px;padding:16px 18px;margin-bottom:20px;background:#f8fafc;font-size:16px;line-height:1.7}
        .sub-status strong{color:#047857}
        .plans{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px;margin:18px 0 26px}
        .plan{border:1.5px solid #d8dee7;border-radius:16px;padding:20px 18px;background:#fff;text-align:center}
        .plan.best{border-color:#047857;box-shadow:0 8px 24px rgba(4,120,87,.12)}
        .plan h3{margin:0 0 6px;font-size:19px}
        .plan .price{font-size:32px;font-weight:800;margin:4px 0}
        .plan .per{color:#5d6470;font-size:14px}
        .plan label{display:block;margin-top:12px;font-size:15px}
        .sub-form{border:1px solid #d8dee7;border-radius:14px;padding:20px;background:#fff}
        .sub-form .field{margin-bottom:14px}
        .sub-form label{display:block;font-weight:600;margin-bottom:6px}
        .sub-form input{width:100%;padding:11px 12px;border:1px solid #c6cdd8;border-radius:10px;font-size:16px;box-sizing:border-box}
        .sub-form button{background:#047857;color:#fff;border:0;border-radius:10px;padding:12px 22px;font-size:16px;font-weight:700;cursor:pointer}
        .bkash-box{background:#fdf2f8;border:1px solid #f9a8d4;border-radius:12px;padding:14px 16px;margin-bottom:18px;line-height:1.8}
        .bkash-box .num{font-size:22px;font-weight:800;letter-spacing:.5px}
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
            <div class="sub-status">
                <?php if ($active): ?>
                    আপনার সাবস্ক্রিপশন <strong>সক্রিয়</strong> — মেয়াদ শেষ: <strong><?= e((string) $until) ?></strong>। নতুন প্ল্যান কিনলে মেয়াদ এই তারিখের পর থেকে যোগ হবে।
                <?php elseif ($until): ?>
                    আপনার সাবস্ক্রিপশনের মেয়াদ শেষ হয়েছে (<?= e((string) $until) ?>)। নবায়ন করতে নিচের যেকোনো প্ল্যান কিনুন।
                <?php else: ?>
                    আপনার কোনো সাবস্ক্রিপশন নেই। জেনারেটর ব্যবহারে নিচের যেকোনো প্ল্যান কিনুন।
                <?php endif; ?>
                <?php if ($pendingReq): ?>
                    <br>⏳ আপনার একটি পেমেন্ট অনুরোধ যাচাইয়ের অপেক্ষায় আছে (ট্রান্সাকশন: <code><?= e((string) $pendingReq['trx_id']) ?></code>)।
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="plans">
            <?php foreach ($plans as $i => $p): ?>
                <div class="plan <?= $i === count($plans) - 1 ? 'best' : '' ?>">
                    <h3><?= e($p['label']) ?></h3>
                    <div class="price">৳<?= (int) $p['price'] ?></div>
                    <div class="per"><?= (int) $p['months'] ?> মাস · মাসপ্রতি ≈ ৳<?= (int) round($p['price'] / max(1, $p['months'])) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!$user): ?>
            <div class="sub-form" style="text-align:center">
                <p style="margin:0 0 14px">সাবস্ক্রিপশন কিনতে আপনার Repdoc অ্যাকাউন্টে লগইন করুন।</p>
                <a href="<?= e(repdoc_url('public/login/?next=/public/subscribe/')) ?>" style="background:#047857;color:#fff;border-radius:10px;padding:12px 22px;font-size:16px;font-weight:700;text-decoration:none;display:inline-block">লগইন করুন</a>
            </div>
        <?php elseif ($bkash === ''): ?>
            <div class="sub-form">
                <p style="margin:0">অনলাইন পেমেন্টের নম্বর শীঘ্রই এখানে যোগ হচ্ছে। জরুরি প্রয়োজনে সাপোর্টে যোগাযোগ করুন: <a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a></p>
            </div>
        <?php else: ?>
            <div class="bkash-box">
                <strong>পেমেন্টের ধাপ:</strong><br>
                ১) বিকাশ থেকে এই নম্বরে টাকা পাঠান (Send Money): <span class="num"><?= e($bkash) ?></span><br>
                ২) ট্রান্সাকশন আইডিটা নিচের ফরমে জমা দিন।<br>
                ৩) যাচাই শেষে (সাধারণত কয়েক ঘণ্টার মধ্যে) আপনার সাবস্ক্রিপশন চালু হয়ে যাবে।
            </div>
            <form class="sub-form" method="post" action="<?= e(repdoc_url('public/subscribe/')) ?>">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="plan_key">প্ল্যান বেছে নিন</label>
                    <?php foreach ($plans as $p): ?>
                        <label style="font-weight:400"><input type="radio" name="plan_key" value="<?= e($p['key']) ?>" required style="width:auto"> <?= e($p['label']) ?> — ৳<?= (int) $p['price'] ?> (<?= (int) $p['months'] ?> মাস)</label>
                    <?php endforeach; ?>
                </div>
                <div class="field">
                    <label for="trx_id">বিকাশ ট্রান্সাকশন আইডি</label>
                    <input type="text" id="trx_id" name="trx_id" required autocomplete="off" placeholder="যেমন: 9HX7ABC123">
                </div>
                <div class="field">
                    <label for="sender_phone">যে নম্বর থেকে টাকা পাঠিয়েছেন</label>
                    <input type="text" id="sender_phone" name="sender_phone" required autocomplete="tel" placeholder="01XXXXXXXXX">
                </div>
                <button type="submit">পেমেন্ট অনুরোধ পাঠান</button>
            </form>
        <?php endif; ?>
    </main>

    <?php repdoc_render_bdris_footer(); ?>
</body>
</html>
