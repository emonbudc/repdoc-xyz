<?php
/**
 * ধাপ ২ — কার্ডের ছবি + QR তথ্য
 * activation-beneficiary-search (multipart) ডাকা হয়।
 * সফল হলে: already-delivered হলে success.php, না হলে otp.php।
 */
declare(strict_types=1);

require_once __DIR__ . '/lib/helpers.php';

tcb_session_start();
tcb_require(['captcha_key', 'captcha_answer'], 'captcha.php');

$error = null;
$searchDebug = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qrNid = trim((string) ($_POST['qr_nid_number'] ?? ''));
    $benId = trim((string) ($_POST['beneficiary_id'] ?? ''));

    if ($qrNid === '' || $benId === '') {
        $error = 'NID নম্বর ও Beneficiary ID — দুটোই লিখুন।';
    } elseif (!preg_match('/^[0-9,]+$/', $qrNid)) {
        $error = 'QR-এর লেখায় শুধু সংখ্যা ও কমা লিখুন।';
    } else {
        $uploadError = null;
        $cardPath = tcb_save_upload('card_image', 'card', $uploadError);
        if ($cardPath === null) {
            $error = $uploadError ?? 'কার্ডের ছবি আপলোড হয়নি।';
        } else {
            // API ছবি নেয় সর্বোচ্চ 500 KB — বড় ছবি ছোট করে পাঠানো হয়
            $sendPath = tcb_shrink_image($cardPath);
            $result = tcb_api_post('activation-beneficiary-search', [
                'multipart' => [
                    'fields' => [
                        'beneficiary_id' => $benId,
                        'qr_nid_number'  => $qrNid,
                        'captcha'        => $_SESSION['captcha_answer'],
                        'captcha_key'    => $_SESSION['captcha_key'],
                    ],
                    'files' => ['card_image' => $sendPath],
                ],
            ]);
            tcb_handle_419($result);

            // অ্যাপ 201-কে বৈধ কার্ড ধরে (200 = ইতিমধ্যে ডেলিভারি), তাই
            // 200 ও 201 — দুটোই সাফল্য হিসেবে নেওয়া হয়।
            if (in_array($result['http'], [200, 201], true) && is_array($result['data'])) {
                $data = $result['data']['data'] ?? $result['data'];
                // ইতিমধ্যে ডেলিভারি হয়ে গেছে কি না — delivery তথ্য থাকলেই তাই ধরা হয়।
                $deliveredBy = is_array($data) ? ($data['card_delivery_by'] ?? null) : null;
                $deliveredAt = is_array($data) ? ($data['card_delivery_time'] ?? null) : null;
                if ($deliveredBy !== null || $deliveredAt !== null) {
                    $_SESSION['delivery_by'] = is_string($deliveredBy) ? $deliveredBy : '';
                    $_SESSION['delivery_time'] = is_string($deliveredAt) ? $deliveredAt : '';
                    $_SESSION['already_delivered'] = true;
                    tcb_clear_uploads();
                    header('Location: success.php?delivered=1');
                    exit;
                }
                // বৈধ কার্ড — OTP ধাপে
                $_SESSION['beneficiary_id'] = $benId;
                $_SESSION['qr_nid_number'] = $qrNid;
                $_SESSION['card_image_path'] = $sendPath;
                // অ্যাপের মতো প্রতিটি সার্চের পর ক্যাপচা রিফ্রেশ হয়
                unset($_SESSION['captcha_key'], $_SESSION['captcha_img'], $_SESSION['captcha_img_mime'], $_SESSION['captcha_answer']);
                header('Location: otp.php');
                exit;
            }

            // ব্যর্থ — ছবি মুছে ক্যাপচা আবার নিতে বলা (অ্যাপও সার্চের পর ক্যাপচা রিফ্রেশ করে)
            @unlink($cardPath);
            if ($sendPath !== $cardPath) {
                @unlink($sendPath);
            }
            unset($_SESSION['captcha_key'], $_SESSION['captcha_img'], $_SESSION['captcha_img_mime'], $_SESSION['captcha_answer']);
            $searchDebug = ['http' => (int) ($result['http'] ?? 0), 'raw' => (string) ($result['raw'] ?? '')];
            $error = tcb_server_message($result, 'কার্ড খুঁজে পাওয়া যায়নি। তথ্য মিলিয়ে আবার চেষ্টা করুন।');
            if (!empty($result['error'])) {
                $error = $result['error'];
            }
        }
    }
}

tcb_page_head('কার্ডের ছবি ও তথ্য', 3);
tcb_show_flash();
if ($error !== null) {
    echo '<div class="alert">' . h($error) . '</div>';
    echo '<p><a class="btn secondary" href="captcha.php">ক্যাপচা আবার নিন →</a></p>';
    if ($searchDebug !== null) {
        echo '<details class="card"><summary>সার্ভারের আসল উত্তর (HTTP ' . $searchDebug['http'] . ')</summary>'
            . '<pre style="white-space:pre-wrap;word-break:break-all;font-size:12px">'
            . h(substr($searchDebug['raw'], 0, 2000)) . '</pre></details>';
    }
}
?>
<div class="card">
  <form method="post" action="card.php" enctype="multipart/form-data">
    <label>কার্ডের ছবি</label>
    <div class="btn-row">
      <button class="btn" type="button" data-file-target="card_image" data-file-mode="capture">📷 ক্যামেরায় ছবি তোলো</button>
      <button class="btn secondary" type="button" data-file-target="card_image" data-file-mode="upload">📁 গ্যালারি থেকে আপলোড করো</button>
    </div>
    <input type="file" id="card_image" name="card_image" accept="image/*" class="file-hidden" required>
    <p class="hint">দুটোভাবেই দিতে পারবেন — ক্যামেরায় তুলে, বা গ্যালারি/ফাইল থেকে। কার্ডটি পরিষ্কারভাবে, আলোতে তুলুন। JPG/PNG, সর্বোচ্চ ৫ MB।</p>
    <p class="file-name" id="card_file_name"></p>
    <img id="card_preview" class="preview" alt="কার্ডের ছবির প্রিভিউ">
    <p class="hint" id="qr_note">ছবি দিলেই QR ও বারকোড পড়ে কার্ড স্বয়ংক্রিয়ভাবে খুঁজে পরের ধাপে নিয়ে যাওয়া হবে — কিছু লিখতে হবে না।</p>

    <div id="manual_fields" style="display:none">
      <label for="qr_nid_number">QR-এর লেখা (পুরো স্ট্রিং)</label>
      <input type="text" id="qr_nid_number" name="qr_nid_number"
             placeholder="QR-এর পুরো লেখা, কমাসহ">

      <label for="beneficiary_id">Beneficiary ID</label>
      <input type="text" id="beneficiary_id" name="beneficiary_id"
             placeholder="কার্ডের নিচের বারকোডের নম্বর">
      <p class="hint">কার্ডের নিচের 1D বারকোড (কালো দাগের স্ট্রিপ) থেকে আসে — ছাপা ফ্যামিলি কার্ড নম্বর নয়।</p>

      <button class="btn" type="submit">কার্ড খুঁজুন →</button>
    </div>
  </form>
</div>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js"></script>
<script src="assets/app.js?v=20261201-5"></script>
<?php
tcb_page_foot();
