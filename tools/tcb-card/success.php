<?php
/**
 * ধাপ ৫ — সফলতা / ইতিমধ্যে ডেলিভারি
 * দুই রকম ফলাফল: অ্যাক্টিভেশন সম্পন্ন, অথবা কার্ড আগেই ডেলিভারি হয়েছে।
 */
declare(strict_types=1);

require_once __DIR__ . '/lib/helpers.php';

tcb_session_start();

$delivered = isset($_GET['delivered']) && !empty($_SESSION['already_delivered']);
$done = !empty($_SESSION['activation_done']);

if (!$delivered && !$done) {
    header('Location: index.php');
    exit;
}

// দেখানোর মানগুলো স্থানীয় ভেরিয়েবলে নিয়ে সেশন রিসেট (হেডারের আগেই,
// কারণ reset কুকি পাঠায়)।
$deliveryBy = (string) ($_SESSION['delivery_by'] ?? '');
$deliveryTime = (string) ($_SESSION['delivery_time'] ?? '');
tcb_reset_flow();

tcb_page_head($delivered ? 'কার্ড ইতিমধ্যে ডেলিভারি হয়েছে' : 'কার্ড অ্যাক্টিভেশন সম্পন্ন', 6);
?>
<div class="card">
  <div class="success-icon"><span class="material-icons" aria-hidden="true">check_circle</span></div>
  <?php if ($delivered): ?>
    <p>এই কার্ডটি <strong>ইতিমধ্যে ডেলিভারি হয়ে গেছে</strong>, তাই নতুন করে
       অ্যাক্টিভ করার দরকার নেই।</p>
    <?php if ($deliveryBy !== '' || $deliveryTime !== ''): ?>
      <?php if ($deliveryBy !== ''): ?>
        <p class="kv"><b>ডেলিভারি দিয়েছেন:</b> <?= h($deliveryBy) ?></p>
      <?php endif; ?>
      <?php if ($deliveryTime !== ''): ?>
        <p class="kv"><b>ডেলিভারির সময়:</b> <?= h($deliveryTime) ?></p>
      <?php endif; ?>
    <?php else: ?>
      <p class="hint">ডেলিভারির বিস্তারিত পাওয়া যায়নি।</p>
    <?php endif; ?>
  <?php else: ?>
    <p><strong>অভিনন্দন!</strong> আপনার TCB কার্ডের অ্যাক্টিভেশন সম্পন্ন হয়েছে।</p>
    <p>কার্ডটি এখন ব্যবহারের জন্য প্রস্তুত। কোনো সমস্যা হলে TCB হেল্পলাইনে যোগাযোগ করুন।</p>
  <?php endif; ?>
  <a class="btn" href="index.php?reset=1">আরেকটি কার্ড অ্যাক্টিভ করুন</a>
</div>
<?php
tcb_page_foot(6);
