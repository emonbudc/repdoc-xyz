<?php
/**
 * ধাপ ৩ — OTP
 * activation-otp-verification (JSON) ডাকা হয়।
 * 404 হলে সার্ভারের message দেখানো হয় (অ্যাপের মতো)।
 */
declare(strict_types=1);

require_once __DIR__ . '/lib/helpers.php';

tcb_session_start();
tcb_require(['beneficiary_id', 'qr_nid_number'], 'card.php');

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim((string) ($_POST['otp_code'] ?? ''));
    if ($otp === '') {
        $error = 'OTP লিখুন।';
    } else {
        $result = tcb_api_post('activation-otp-verification', [
            'json' => [
                'otp_code'       => $otp,
                'qr_nid_number'  => $_SESSION['qr_nid_number'],
                'beneficiary_id' => $_SESSION['beneficiary_id'],
                'is_own'         => '1',
            ],
        ]);
        tcb_handle_419($result);

        if ($result['http'] === 200) {
            $_SESSION['otp_code'] = $otp;
            header('Location: face.php');
            exit;
        }
        if ($result['http'] === 404) {
            $error = tcb_server_message($result, 'OTP মেলেনি। আবার চেষ্টা করুন।');
        } else {
            $error = tcb_server_message($result, 'OTP যাচাই করা যায়নি। আবার চেষ্টা করুন।');
            if (!empty($result['error'])) {
                $error = $result['error'];
            }
        }
    }
}

tcb_page_head('OTP যাচাই', 4);
tcb_show_flash();
if ($error !== null) {
    echo '<div class="alert" role="alert" tabindex="-1" id="tcb_alert">' . h($error) . '</div>';
}
?>
<div class="card">
  <p>উপকারভোগীর মোবাইল নম্বরে পাঠানো OTP-টি লিখুন।</p>
  <p class="kv"><b>NID নম্বর:</b> <?= h($_SESSION['qr_nid_number']) ?></p>
  <p class="kv"><b>Beneficiary ID:</b> <?= h($_SESSION['beneficiary_id']) ?></p>
  <form method="post" action="otp.php">
    <label for="otp_code">OTP</label>
    <input type="text" id="otp_code" name="otp_code" inputmode="numeric" autocomplete="one-time-code"
           placeholder="OTP লিখুন" required autofocus<?= $error !== null ? ' aria-invalid="true" aria-describedby="tcb_alert"' : '' ?>>
    <p class="hint">OTP-টি সার্ভার SMS-এ পাঠায় — ফোনে এলে এখানে নিজে থেকেই বসে যাবে। না এলে কিছুক্ষণ অপেক্ষা করুন; তবুও না এলে <a href="captcha.php">ক্যাপচা থেকে আবার শুরু করতে হবে</a> (TCB সার্ভারে OTP আবার পাঠানোর আলাদা বোতাম নেই)।</p>
    <button class="btn" type="submit">যাচাই করুন →</button>
  </form>
</div>
<?php
tcb_page_foot(4);
