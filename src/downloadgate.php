<?php
declare(strict_types=1);

/**
 * Repdoc — ad gate for the free template downloads.
 *
 * Owner decisions (2026-11-24): PSD / AI / Word / Excel template files
 * download FREE for anyone — no login — after watching an ad for
 * 15 seconds; a free visitor may download at most 5 files per day.
 * Subscribers (and admins) skip the ad entirely and have no cap.
 *
 * Flow, enforced by the download endpoints (officefiles/download.php,
 * offlinefiles/download.php):
 *  1. No valid gate token → the gate page renders: an ad slot plus a
 *     countdown. A stamp is stored in the visitor's session.
 *  2. After 15 s the button unlocks and links back with the token.
 *     The endpoint re-checks the elapsed time server-side, consumes
 *     the one-time token, applies the daily cap (repdoc_rate_limit)
 *     and only then serves the bytes.
 * The countdown alone never unlocks anything — the server-side stamp
 * is what counts, so editing the page or the clock does not help.
 */

if (!defined('REPDOC_DL_GATE_SECONDS')) {
    define('REPDOC_DL_GATE_SECONDS', 15);
}
if (!defined('REPDOC_DL_DAILY_LIMIT')) {
    define('REPDOC_DL_DAILY_LIMIT', 5);
}

if (!function_exists('repdoc_download_gate_status')) {
    /**
     * Decide what the endpoint should do for this file:
     *  'serve' — hand out the bytes now;
     *  'gate'  — show the ad/countdown page;
     *  'limit' — daily free cap reached.
     * $fileKey identifies the file (e.g. "officefiles:word:pack.docx").
     */
    function repdoc_download_gate_status(string $fileKey): string
    {
        $user = current_user();
        if ($user !== null && ((int) ($user['id'] ?? 0) > 0)) {
            if (is_admin() || user_has_active_subscription((int) $user['id'])) {
                return 'serve';
            }
        }

        repdoc_session();
        $gate = $_SESSION['repdoc_dl_gate'][$fileKey] ?? null;
        $nonce = (string) ($_GET['gate'] ?? '');
        if (is_array($gate) && $nonce !== '' && hash_equals((string) ($gate['nonce'] ?? ''), $nonce)) {
            $elapsed = time() - (int) ($gate['at'] ?? 0);
            if ($elapsed >= REPDOC_DL_GATE_SECONDS) {
                // One-time token: consume before deciding, so a replay
                // starts a fresh gate instead of re-serving.
                unset($_SESSION['repdoc_dl_gate'][$fileKey]);
                $subject = $user !== null ? 'u' . (int) $user['id'] : 'ip' . repdoc_request_ip();
                $rl = repdoc_rate_limit('free_download', $subject, REPDOC_DL_DAILY_LIMIT, 86400);
                return !empty($rl['ok']) ? 'serve' : 'limit';
            }
        }
        return 'gate';
    }
}

if (!function_exists('repdoc_download_gate_render')) {
    /** Render the ad + countdown page and (re)stamp the session. */
    function repdoc_download_gate_render(string $fileKey, string $fileName, string $selfUrl, string $backUrl): void
    {
        repdoc_session();
        $now = time();
        $gate = $_SESSION['repdoc_dl_gate'][$fileKey] ?? null;
        if (!is_array($gate) || !isset($gate['at'], $gate['nonce']) || ($now - (int) $gate['at']) > 600) {
            $gate = ['at' => $now, 'nonce' => bin2hex(random_bytes(12))];
            $_SESSION['repdoc_dl_gate'][$fileKey] = $gate;
        }
        $remaining = max(1, REPDOC_DL_GATE_SECONDS - ($now - (int) $gate['at']));
        $sep = str_contains($selfUrl, '?') ? '&' : '?';
        $downloadUrl = $selfUrl . $sep . 'gate=' . urlencode((string) $gate['nonce']);
        $adHtml = repdoc_render_ad_slot('download-gate', 'download');

        http_response_code(200);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        ?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ফ্রি ডাউনলোড — Repdoc</title>
<style>
    body{font:16px/1.7 "Hind Siliguri","Noto Sans Bengali",system-ui,sans-serif;background:#f4f6f9;color:#16233a;margin:0}
    .wrap{max-width:560px;margin:40px auto;padding:0 16px}
    .card{background:#fff;border:1px solid #dde3ec;border-radius:16px;padding:26px 22px;text-align:center;box-shadow:0 10px 30px rgba(12,26,43,.07)}
    h1{font-size:22px;margin:0 0 6px}
    .file{color:#475569;word-break:break-all}
    .adbox{margin:18px 0;min-height:120px;border:1.5px dashed #cbd5e1;border-radius:12px;display:flex;align-items:center;justify-content:center;padding:10px;overflow:hidden}
    .adbox:empty::after{content:"বিজ্ঞাপন";color:#94a3b8;font-size:14px}
    .timer{font-size:15px;color:#334155;margin:8px 0 16px}
    .timer b{font-size:20px;color:#047857}
    .btn{display:inline-block;background:#047857;color:#fff;text-decoration:none;font-weight:700;padding:13px 28px;border-radius:11px;font-size:17px}
    .btn.disabled{background:#94a3b8;pointer-events:none}
    .note{font-size:13.5px;color:#64748b;margin-top:16px;line-height:1.7}
    .note a{color:#047857}
</style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>ফ্রি ডাউনলোড</h1>
        <p class="file"><?= e($fileName) ?></p>
        <div class="adbox"><?= $adHtml ?></div>
        <p class="timer" id="timerText">ডাউনলোড বাটন সক্রিয় হতে বাকি <b id="count"><?= $remaining ?></b> সেকেন্ড</p>
        <a class="btn disabled" id="dlBtn" href="<?= e($downloadUrl) ?>" aria-disabled="true">অপেক্ষা করুন…</a>
        <p class="note">ফ্রি হিসেবে দৈনিক সর্বোচ্চ <?= REPDOC_DL_DAILY_LIMIT ?>টি ফাইল ডাউনলোড করা যায়।<br>
        <a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন</a> থাকলে অ্যাড দেখতে হয় না, সীমাও থাকে না। · <a href="<?= e($backUrl) ?>">← ফিরে যান</a></p>
    </div>
</div>
<script>
(function () {
    var left = <?= $remaining ?>;
    var count = document.getElementById('count');
    var btn = document.getElementById('dlBtn');
    var text = document.getElementById('timerText');
    var iv = setInterval(function () {
        left--;
        if (left <= 0) {
            clearInterval(iv);
            text.innerHTML = 'ডাউনলোড প্রস্তুত!';
            btn.classList.remove('disabled');
            btn.removeAttribute('aria-disabled');
            btn.textContent = 'ডাউনলোড করুন';
        } else {
            count.textContent = left;
        }
    }, 1000);
})();
</script>
</body>
</html>
        <?php
        exit;
    }
}

if (!function_exists('repdoc_download_limit_render')) {
    /** Daily free cap reached page. */
    function repdoc_download_limit_render(string $backUrl): void
    {
        http_response_code(429);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        ?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>দৈনিক সীমা শেষ — Repdoc</title>
<style>
    body{font:16px/1.8 "Hind Siliguri","Noto Sans Bengali",system-ui,sans-serif;background:#f4f6f9;color:#16233a;margin:0}
    .wrap{max-width:560px;margin:60px auto;padding:0 16px}
    .card{background:#fff;border:1px solid #dde3ec;border-radius:16px;padding:30px 24px;text-align:center}
    h1{font-size:21px;margin:0 0 10px}
    a{color:#047857;font-weight:600}
</style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>আজকের ফ্রি ডাউনলোডের সীমা শেষ</h1>
        <p>ফ্রি হিসেবে দৈনিক সর্বোচ্চ <?= REPDOC_DL_DAILY_LIMIT ?>টি ফাইল ডাউনলোড করা যায়। আগামীকাল আবার চেষ্টা করুন — অথবা <a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন</a> নিলে কোনো সীমা থাকবে না, অ্যাডও দেখতে হবে না।</p>
        <p><a href="<?= e($backUrl) ?>">← ফিরে যান</a></p>
    </div>
</div>
</body>
</html>
        <?php
        exit;
    }
}
