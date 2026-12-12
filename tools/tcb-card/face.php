<?php
/**
 * ধাপ ৪ — মুখের ছবি
 * activation-face-verification (multipart) ডাকা হয় —
 * face_image + আবার card_image।
 * সফল হলে (status == "success") success.php।
 */
declare(strict_types=1);

require_once __DIR__ . '/lib/helpers.php';

tcb_session_start();
tcb_require(['otp_code', 'beneficiary_id', 'qr_nid_number', 'card_image_path'], 'otp.php');

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uploadError = null;
    $facePath = tcb_save_upload('face_image', 'face', $uploadError);
    if ($facePath === null) {
        $error = $uploadError ?? 'মুখের ছবি আপলোড হয়নি।';
    } else {
        $cardPath = $_SESSION['card_image_path'];
        // API ছবি নেয় সর্বোচ্চ 500 KB — দুটো ছবিই ছোট করে পাঠানো হয়
        $faceSend = tcb_shrink_image($facePath);
        $cardSend = tcb_shrink_image($cardPath);
        $result = tcb_api_post('activation-face-verification', [
            'multipart' => [
                'fields' => [
                    'qr_nid_number'  => $_SESSION['qr_nid_number'],
                    'beneficiary_id' => $_SESSION['beneficiary_id'],
                    'otp_code'       => $_SESSION['otp_code'],
                ],
                'files' => [
                    'face_image' => $faceSend,
                    'card_image' => $cardSend,
                ],
            ],
        ]);
        tcb_handle_419($result);

        $status = is_array($result['data']) ? ($result['data']['status'] ?? ($result['data']['data']['status'] ?? null)) : null;
        if ($result['http'] === 200 && $status === 'success') {
            $_SESSION['activation_done'] = true;
            $_SESSION['face_image_path'] = $facePath;
            // ফ্লো শেষ — আপলোড করা ছবি মুছে ফেলা
            tcb_clear_uploads();
            header('Location: success.php');
            exit;
        }

        @unlink($facePath);
        $error = tcb_server_message($result, 'মুখ যাচাই করা যায়নি। আলোতে পরিষ্কার ছবি তুলে আবার চেষ্টা করুন।');
        if (!empty($result['error'])) {
            $error = $result['error'];
        }
    }
}

tcb_page_head('মুখের ছবি', 5);
tcb_show_flash();
if ($error !== null) {
    echo '<div class="alert" role="alert" tabindex="-1" id="tcb_alert">' . h($error) . '</div>';
}
?>
<div class="card">
  <p><strong>লক্ষ্য করুন</strong> — ছবি তোলার সময়:</p>
  <ul>
    <li>মুখ ক্যামেরার কাছে রাখুন, পুরো মুখ ফ্রেমে আসতে হবে</li>
    <li>হালকা হাসুন, চোখ খোলা রাখুন</li>
    <li>আলো মুখের ওপর পড়তে হবে, পেছনে অন্ধকার নয়</li>
  </ul>
  <form method="post" action="face.php" enctype="multipart/form-data">
    <label for="face_image">মুখের ছবি</label>
    <div class="btn-row">
      <button class="btn" type="button" data-file-target="face_image" data-file-mode="capture"><span class="material-icons" aria-hidden="true">photo_camera</span> ক্যামেরায় ছবি তোলো</button>
      <button class="btn secondary" type="button" data-file-target="face_image" data-file-mode="upload"><span class="material-icons" aria-hidden="true">upload_file</span> গ্যালারি থেকে আপলোড করো</button>
    </div>
    <input type="file" id="face_image" name="face_image" accept="image/*" class="file-hidden" required>
    <p class="hint">দুটোভাবেই দিতে পারবেন — ক্যামেরায় তুলে, বা গ্যালারি/ফাইল থেকে। JPG/PNG, সর্বোচ্চ ৫ MB।</p>
    <p class="file-name" id="face_file_name"></p>
    <img id="face_preview" class="preview" alt="মুখের ছবির প্রিভিউ">
    <button class="btn" type="submit">যাচাই করুন →</button>
  </form>
</div>

<?php
tcb_page_foot(5);
