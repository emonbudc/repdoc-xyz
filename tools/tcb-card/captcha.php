<?php
/**
 * ধাপ ১ — ক্যাপচা
 * captcha-get ডেকে ছবি + key নেওয়া হয়; key সেশনে রাখা হয়।
 * ব্যবহারকারী ছবির গণিতের যোগফল লিখে পরের ধাপে যায়।
 */
declare(strict_types=1);

require_once __DIR__ . '/lib/helpers.php';

tcb_session_start();

$error = null;

// নতুন ক্যাপচা চাইলে পুরোনো key মুছে ফেলা
if (isset($_GET['refresh'])) {
    unset($_SESSION['captcha_key'], $_SESSION['captcha_img'], $_SESSION['captcha_img_mime'], $_SESSION['captcha_answer']);
    header('Location: captcha.php');
    exit;
}

// উত্তর জমা
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $answer = trim((string) ($_POST['captcha'] ?? ''));
    if ($answer === '') {
        $error = 'যোগফলটি লিখুন।';
    } elseif (empty($_SESSION['captcha_key'])) {
        $error = 'ক্যাপচার মেয়াদ শেষ হয়েছে — নতুন ক্যাপচা নিন।';
    } else {
        $_SESSION['captcha_answer'] = $answer;
        header('Location: card.php');
        exit;
    }
}

// ক্যাপচা না থাকলে সার্ভার থেকে নেওয়া
if (empty($_SESSION['captcha_key']) || empty($_SESSION['captcha_img'])) {
    $result = tcb_api_post('captcha-get', ['json' => (object) []]);
    tcb_handle_419($result);
    if ($result['http'] === 200 && is_array($result['data'])) {
        $cap = $result['data']['captcha'] ?? $result['data'];
        if (is_array($cap) && !empty($cap['img']) && !empty($cap['key'])) {
            $imgRaw = (string) $cap['img'];
            // সার্ভার কখনো data URI দেয় (data:image/png;base64,...) — তখন শুধু base64 অংশ রাখা হয়,
            // নাহলে পাতায় দুইবার prefix বসে ছবি দেখায় না।
            if (str_starts_with($imgRaw, 'data:')) {
                $comma = strpos($imgRaw, ',');
                if ($comma !== false) {
                    $imgRaw = substr($imgRaw, $comma + 1);
                }
            }
            $bin = base64_decode($imgRaw, true);
            $mime = 'image/png';
            if ($bin !== false && strlen($bin) > 2) {
                if ($bin[0] === "\xFF" && $bin[1] === "\xD8") {
                    $mime = 'image/jpeg';
                } elseif (substr($bin, 0, 8) === "\x89PNG\r\n\x1A\n") {
                    $mime = 'image/png';
                }
            }
            $_SESSION['captcha_key'] = (string) $cap['key'];
            $_SESSION['captcha_img'] = $imgRaw;
            $_SESSION['captcha_img_mime'] = $mime;
        } else {
            $error = 'ক্যাপচা পাওয়া যায়নি — সার্ভারের উত্তর অপ্রত্যাশিত। আবার চেষ্টা করুন।';
        }
    } else {
        $msg = tcb_server_message($result, 'ক্যাপচা আনতে সমস্যা হয়েছে।');
        $error = $msg . ' (HTTP ' . (int) $result['http'] . ')';
        if (!empty($result['error'])) {
            $error = $result['error'];
        }
    }
}

tcb_page_head('ক্যাপচা যাচাই', 2);
tcb_show_flash();
if ($error !== null) {
    echo '<div class="alert" role="alert" tabindex="-1" id="tcb_alert">' . h($error) . '</div>';
}
?>
<div class="card">
  <p>নিচের ছবিতে গণিতের প্রশ্নটি দেখে <strong>যোগফল লিখুন</strong>।</p>
  <?php if (!empty($_SESSION['captcha_img'])): ?>
    <img class="captcha-img" alt="ক্যাপচা ছবি"
         src="data:<?= h($_SESSION['captcha_img_mime'] ?? 'image/png') ?>;base64,<?= h($_SESSION['captcha_img']) ?>">
  <?php endif; ?>
  <?php if (!empty($_SESSION['captcha_img'])): ?>
  <form method="post" action="captcha.php" autocomplete="off">
    <label for="captcha">যোগফল</label>
    <input type="text" id="captcha" name="captcha" inputmode="numeric"
           placeholder="যেমন: ১২" required autofocus<?= $error !== null ? ' aria-invalid="true" aria-describedby="tcb_alert"' : '' ?>>
    <p class="hint">ছবিটি পরিষ্কার না হলে নতুন ক্যাপচা নিন।</p>
    <button class="btn" type="submit">পরের ধাপ →</button>
    <a class="btn secondary" href="captcha.php?refresh=1">নতুন ক্যাপচা</a>
  </form>
  <?php else: ?>
  <p><a class="btn" href="captcha.php?refresh=1">নতুন ক্যাপচা নিন</a></p>
  <?php endif; ?>
</div>
<?php
tcb_page_foot(2);
