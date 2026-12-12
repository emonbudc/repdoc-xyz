<?php
/**
 * ধাপ ০ — স্বাগতম
 * TCB Card Sheba অ্যাপের public card activation ফ্লো-র ওয়েব সংস্করণ।
 */
declare(strict_types=1);

require_once __DIR__ . '/lib/helpers.php';

tcb_session_start();

// আবার শুরু (সব মুছে নতুন সেশন)
if (isset($_GET['reset'])) {
    tcb_reset_flow();
    header('Location: index.php');
    exit;
}

tcb_page_head('TCB কার্ড অ্যাক্টিভেশন', 1);

if (isset($_GET['err']) && $_GET['err'] === 'session_expired') {
    echo '<div class="alert" role="alert" tabindex="-1" id="tcb_alert">সার্ভার সেশন শেষ করেছে (419)। আবার শুরু করুন।</div>';
}
tcb_show_flash();
?>
<div class="card">
  <p><strong>গুরুত্বপূর্ণ তথ্য</strong> — এই পাতা দিয়ে আপনার TCB কার্ডটি নিজে নিজে
     অ্যাক্টিভ করতে পারবেন। অ্যাপের মতোই ৬টি ধাপ: স্বাগতম → ক্যাপচা → কার্ডের ছবি →
     OTP → মুখের ছবি → সম্পন্ন।</p>
  <p>যা যা লাগবে:</p>
  <ul class="need-list">
    <li><span class="material-icons" aria-hidden="true">credit_card</span><div><strong>আপনার TCB কার্ডটি</strong><span>ছবি তুলতে হবে</span></div></li>
    <li><span class="material-icons" aria-hidden="true">qr_code_2</span><div><strong>কার্ডের QR-এ থাকা NID নম্বর</strong><span>QR না পড়লে হাতে লিখতে পারবেন</span></div></li>
    <li><span class="material-icons" aria-hidden="true">sms</span><div><strong>উপকারভোগীর মোবাইলে আসা OTP</strong><span>সার্ভার SMS পাঠায়</span></div></li>
    <li><span class="material-icons" aria-hidden="true">face</span><div><strong>মুখের একটি পরিষ্কার ছবি</strong><span>হাসিমুখ, চোখ খোলা, মুখ কাছে রেখে</span></div></li>
  </ul>
  <div class="note">লক্ষ্য করুন: কার্ড ও মুখের ছবি শুধু যাচাইয়ের জন্য সার্ভারে
    পাঠানো হয়; এই সাইটে সেগুলো স্থায়ীভাবে রাখা হয় না — ফ্লো শেষে মুছে ফেলা হয়।</div>
  <a class="btn" href="captcha.php">শুরু করুন →</a>
</div>
<?php
tcb_page_foot(1);
