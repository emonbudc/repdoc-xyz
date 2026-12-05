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
 *  1. No valid gate token → the gate page renders with the ad slot and
 *     a "click the ad" prompt. The session stamp starts UNBEGUN.
 *  2. Clicking the ad fires gate_begin, which stamps the start time
 *     server-side; the ad then loads inside the page and the 15-second
 *     countdown runs. After 15 s the button unlocks and links back
 *     with the token.
 *  3. The endpoint re-checks the begun stamp and the elapsed time
 *     server-side, consumes the one-time token, applies the daily cap
 *     (repdoc_rate_limit) and only then serves the bytes.
 * The countdown alone never unlocks anything — the server-side stamp
 * is what counts, so editing the page or the clock does not help.
 * (Click-to-begin flow: owner redesign, 2026-12-06.)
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
            // The wait counts only from the visitor's click on the ad
            // (gate_begin), never from the page render alone.
            $elapsed = !empty($gate['begun']) ? time() - (int) ($gate['at'] ?? 0) : -1;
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

if (!function_exists('repdoc_download_gate_remaining_free')) {
    /** Read-only peek at today's free-download usage (never increments). */
    function repdoc_download_gate_remaining_free(): int
    {
        try {
            $user = current_user();
            $subject = ($user !== null && (int) ($user['id'] ?? 0) > 0)
                ? 'u' . (int) $user['id']
                : 'ip' . repdoc_request_ip();
            $db = repdoc_db();
            if ($db) {
                $st = $db->prepare('SELECT hits, window_start FROM rate_limits WHERE bucket = ? AND subject = ?');
                $st->execute(['free_download', hash('sha256', $subject)]);
                $row = $st->fetch();
                if ($row && (int) $row['window_start'] > time() - 86400) {
                    return max(0, REPDOC_DL_DAILY_LIMIT - (int) $row['hits']);
                }
            }
        } catch (Throwable $ignored) {
        }
        return REPDOC_DL_DAILY_LIMIT;
    }
}

if (!function_exists('repdoc_download_gate_render')) {
    /**
     * Render the click-to-begin ad gate page and (re)stamp the session.
     * $opts (optional): title, size (bytes), img (thumbnail URL),
     * related: list of ['title','size','url','img'] for the ready state.
     */
    function repdoc_download_gate_render(string $fileKey, string $fileName, string $selfUrl, string $backUrl, array $opts = []): void
    {
        repdoc_session();
        $now = time();
        $gate = $_SESSION['repdoc_dl_gate'][$fileKey] ?? null;
        if (!is_array($gate) || !isset($gate['nonce']) || empty($gate['nonce'])) {
            $gate = ['at' => 0, 'nonce' => bin2hex(random_bytes(12)), 'begun' => false];
            $_SESSION['repdoc_dl_gate'][$fileKey] = $gate;
        }

        // Click-to-begin: the 15-second wait starts at the ad click,
        // enforced server-side via this stamp (see gate_status()).
        if (isset($_GET['gate_begin'])) {
            if (empty($gate['begun'])) {
                $gate['at'] = $now;
                $gate['begun'] = true;
                $_SESSION['repdoc_dl_gate'][$fileKey] = $gate;
            }
            header('Content-Type: application/json');
            header('Cache-Control: no-store');
            echo json_encode(['ok' => true]);
            exit;
        }

        $begun = !empty($gate['begun']);
        if ($begun && ($now - (int) $gate['at']) > 600) {
            // Stale begun stamp: restart the flow with a fresh token.
            $gate = ['at' => 0, 'nonce' => bin2hex(random_bytes(12)), 'begun' => false];
            $_SESSION['repdoc_dl_gate'][$fileKey] = $gate;
            $begun = false;
        }
        $remaining = $begun
            ? max(0, REPDOC_DL_GATE_SECONDS - ($now - (int) $gate['at']))
            : REPDOC_DL_GATE_SECONDS;
        $sep = str_contains($selfUrl, '?') ? '&' : '?';
        $downloadUrl = $selfUrl . $sep . 'gate=' . urlencode((string) $gate['nonce']);
        $beginUrl = $selfUrl . $sep . 'gate_begin=1';
        $adHtml = repdoc_render_ad_slot('download-gate', 'download');
        $freeLeft = repdoc_download_gate_remaining_free();

        $bnGate = static function (int $n): string {
            return strtr((string) $n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
        };
        $sizeText = '';
        if (!empty($opts['size'])) {
            // Same format as the library cards (repdoc_catalog_human_size).
            $b = (int) $opts['size'];
            $raw = $b >= 1048576
                ? number_format($b / 1048576, 1) . ' MB'
                : number_format($b / 1024, 1) . ' KB';
            $sizeText = strtr($raw, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯', '.' => '.']);
        }
        $dispTitle = (string) ($opts['title'] ?? '') !== '' ? (string) $opts['title'] : $fileName;
        $dispImg = (string) ($opts['img'] ?? '');
        $related = is_array($opts['related'] ?? null) ? $opts['related'] : [];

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
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    *{box-sizing:border-box}
    body{font:16px/1.65 "Anek Bangla",system-ui,sans-serif;background:#f4f7fc;color:#0b1b33;margin:0}
    .wrap{max-width:560px;margin:34px auto 46px;padding:0 16px}
    .card{background:#fff;border:1px solid #dde5f2;border-radius:18px;padding:24px 22px;box-shadow:0 12px 32px rgba(11,27,51,.08)}
    .fhead{display:flex;gap:14px;align-items:center;text-align:left}
    .fhead img{width:64px;height:64px;object-fit:cover;border-radius:12px;flex:none;background:#e8eefb}
    .fhead .ficon{width:64px;height:64px;border-radius:12px;flex:none;background:#e8eefb;display:flex;align-items:center;justify-content:center}
    .fhead h1{font-size:1.06rem;line-height:1.45;margin:0;font-weight:700}
    .fhead .fname{color:#7c8db0;font-size:.78rem;word-break:break-all;margin:2px 0 0}
    .fhead .fsize{display:inline-block;margin-top:5px;background:#eef3fe;color:#1e4fe0;font-size:.72rem;font-weight:700;border-radius:999px;padding:1px 9px}
    .freeleft{margin:14px 0 0;font-size:.85rem;color:#3c4c68;background:#f4f7fc;border:1px solid #e2eaf6;border-radius:10px;padding:7px 12px;text-align:left}
    .freeleft b{color:#1e4fe0}
    .adframe{margin:16px 0 6px;border:1.5px solid #d3ddf2;border-radius:14px;overflow:hidden;text-align:left}
    .adchrome{display:none;align-items:center;gap:8px;background:#0b1b33;color:#cfe0ff;font-size:.72rem;padding:6px 12px}
    .adchrome .adtag{margin-left:auto;background:#f5b301;color:#0b1b33;font-weight:800;border-radius:5px;padding:0 7px;font-size:.66rem}
    .adframe.on .adchrome{display:flex}
    .adbody{position:relative;min-height:150px;background:#f8fafd}
    .adslot{padding:10px;min-height:150px}
    .adslot:empty::after{content:"বিজ্ঞাপন";color:#94a3b8;font-size:.85rem;display:flex;align-items:center;justify-content:center;min-height:130px}
    .adprompt{position:absolute;inset:0;background:rgba(11,27,51,.55);display:flex;flex-direction:column;gap:8px;align-items:center;justify-content:center;cursor:pointer;color:#fff;text-align:center;padding:14px}
    .adprompt .big{font-size:1.12rem;font-weight:800}
    .adprompt .small{font-size:.8rem;color:#cfe0ff}
    .adprompt .cursor{width:46px;height:46px;border-radius:50%;background:linear-gradient(135deg,#2f7cf6,#1e4fe0);display:flex;align-items:center;justify-content:center;box-shadow:0 6px 16px rgba(30,79,224,.45)}
    .adload{display:none;position:absolute;inset:0;background:#f8fafd;flex-direction:column;gap:10px;align-items:center;justify-content:center;color:#5b6f96;font-size:.88rem}
    .adload .spin{width:30px;height:30px;border-radius:50%;border:3.5px solid #d3ddf2;border-top-color:#1e4fe0;animation:adspin .8s linear infinite}
    @keyframes adspin{to{transform:rotate(360deg)}}
    .ringwrap{position:relative;width:104px;height:104px;margin:16px auto 4px}
    .ringwrap .num{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:1.7rem;font-weight:800;color:#1e4fe0}
    .status{font-size:.95rem;color:#33455f;margin:8px 0 14px;min-height:1.6em;text-align:center}
    .btn{display:flex;justify-content:center;align-items:center;gap:8px;background:linear-gradient(135deg,#2f7cf6,#1e4fe0);color:#fff;text-decoration:none;font-weight:700;padding:13px 28px;border-radius:12px;font-size:1.02rem}
    .btn.disabled{background:#aebdd6;pointer-events:none}
    .substrip{margin-top:16px;background:#eef3fe;border:1px solid #d3ddf2;border-radius:12px;padding:10px 14px;font-size:.87rem;color:#274268;display:flex;gap:8px;align-items:center;justify-content:space-between;flex-wrap:wrap}
    .substrip a{color:#1e4fe0;font-weight:800;text-decoration:none;white-space:nowrap}
    .backlink{display:inline-block;margin-top:14px;color:#5b6f96;font-size:.87rem;text-decoration:none}
    .blocked{display:none;text-align:center;padding:8px 2px 2px}
    .blocked .bic{width:56px;height:56px;margin:0 auto 10px;border-radius:50%;background:#fdf1ec;display:flex;align-items:center;justify-content:center}
    .blocked h2{font-size:1.1rem;margin:0 0 6px}
    .blocked p{color:#5b6f96;font-size:.9rem;margin:0 0 14px}
    .blocked button{background:linear-gradient(135deg,#2f7cf6,#1e4fe0);color:#fff;border:0;font:700 .95rem "Anek Bangla",sans-serif;padding:11px 26px;border-radius:11px;cursor:pointer}
    .related{display:none;margin-top:18px;text-align:left}
    .related h2{font-size:.98rem;margin:0 0 10px}
    .relrow{display:flex;align-items:center;gap:11px;background:#fff;border:1px solid #e2eaf6;border-radius:12px;padding:8px 10px;margin-bottom:8px}
    .relrow img{width:46px;height:46px;object-fit:cover;border-radius:8px;flex:none;background:#e8eefb}
    .relrow .rt{flex:1;min-width:0}
    .relrow .rt b{display:block;font-size:.86rem;line-height:1.4;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .relrow .rt span{font-size:.72rem;color:#7c8db0}
    .relrow a{flex:none;background:linear-gradient(135deg,#2f7cf6,#1e4fe0);color:#fff;text-decoration:none;font-weight:700;font-size:.8rem;border-radius:9px;padding:8px 14px}
</style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <div class="fhead">
            <?php if ($dispImg !== ''): ?>
                <img src="<?= e($dispImg) ?>" alt="" width="64" height="64">
            <?php else: ?>
                <span class="ficon" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 24 24" fill="none"><path d="M6 2h8l4 4v16H6z" fill="#2f7cf6"/><path d="M14 2v4h4" fill="#1e4fe0"/></svg></span>
            <?php endif; ?>
            <div>
                <h1><?= e($dispTitle) ?></h1>
                <p class="fname"><?= e($fileName) ?></p>
                <?php if ($sizeText !== ''): ?><span class="fsize"><?= e($sizeText) ?></span><?php endif; ?>
            </div>
        </div>

        <div id="gateFlow">
            <p class="freeleft">আজ আর <b><?= e($bnGate($freeLeft)) ?>টি</b> ফ্রি ডাউনলোড বাকি</p>

            <div class="adframe" id="adFrame">
                <div class="adchrome"><span>বিজ্ঞাপনের পেজ — এই পেজের ভেতরে লোড হয়েছে</span><span class="adtag">বিজ্ঞাপন</span></div>
                <div class="adbody">
                    <div class="adslot" id="adSlot"><?= $adHtml ?></div>
                    <div class="adload" id="adLoad"><span class="spin" aria-hidden="true"></span>বিজ্ঞাপন লোড হচ্ছে…</div>
                    <div class="adprompt" id="adPrompt" role="button" tabindex="0" aria-label="বিজ্ঞাপনে ক্লিক করুন">
                        <span class="cursor" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="#fff"><path d="M9 11.2V5.5a1.6 1.6 0 0 1 3.2 0v4.7l.7.1V4a1.5 1.5 0 0 1 3 0v6.2l.6.1V5a1.5 1.5 0 0 1 3 0v7.4c0 4.3-3 7.6-7.3 7.6-3.4 0-5.4-1.4-7.1-4.4L3.6 12c-.4-.8-.1-1.7.6-2.1.7-.4 1.6-.2 2 .5l1 1.7V11.2z" transform="scale(.92) translate(1 1)"/></svg></span>
                        <span class="big">বিজ্ঞাপনে ক্লিক করুন</span>
                        <span class="small">ক্লিক করলেই বিজ্ঞাপন এই পেজের ভেতরেই লোড হবে — নতুন ট্যাব খুলবে না। সেখানে ১৫ সেকেন্ড থাকলেই ডাউনলোড চালু হবে।</span>
                    </div>
                </div>
            </div>

            <div class="ringwrap" aria-hidden="true">
                <svg width="104" height="104" viewBox="0 0 104 104">
                    <circle cx="52" cy="52" r="44" fill="none" stroke="#e2eaf6" stroke-width="8"/>
                    <circle id="ringProg" cx="52" cy="52" r="44" fill="none" stroke="#1e4fe0" stroke-width="8" stroke-linecap="round" stroke-dasharray="276.5" stroke-dashoffset="276.5" transform="rotate(-90 52 52)"/>
                </svg>
                <span class="num" id="ringNum"><?= e($bnGate(REPDOC_DL_GATE_SECONDS)) ?></span>
                <span class="num" id="ringCheck" style="display:none">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 12.5l5 5L19.5 7" stroke="#1e9e62" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </div>
            <p class="status" id="gateStatus">ডাউনলোড আনলক করতে বিজ্ঞাপনে ক্লিক করুন</p>
            <a class="btn disabled" id="dlBtn" href="<?= e($downloadUrl) ?>" aria-disabled="true">আগে বিজ্ঞাপনে ক্লিক করুন</a>

            <div class="substrip">
                <span>সাবস্ক্রাইবার হলে অপেক্ষা ছাড়াই সরাসরি ডাউনলোড</span>
                <a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রাইব করুন</a>
            </div>
        </div>

        <div class="blocked" id="blockedPanel">
            <span class="bic" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="#d9531e" stroke-width="2"/><path d="M6 6l12 12" stroke="#d9531e" stroke-width="2" stroke-linecap="round"/></svg></span>
            <h2>অ্যাড ব্লকার চালু আছে</h2>
            <p>Repdoc-এর ফ্রি ডাউনলোড বিজ্ঞাপনের আয় দিয়েই চলে। ডাউনলোড করতে আপনার ব্রাউজারের অ্যাড ব্লকারে repdoc.xyz-কে অনুমতি দিন (Allowlist/Whitelist), তারপর আবার চেষ্টা করুন।</p>
            <button type="button" onclick="window.location.reload()">আবার চেষ্টা করুন</button>
        </div>

        <?php if ($related !== []): ?>
        <div class="related" id="relatedWrap">
            <h2>একই বিষয়ের আরো ফাইল</h2>
            <?php foreach ($related as $rel): ?>
                <?php if (!is_array($rel)) continue; ?>
                <div class="relrow">
                    <?php if (!empty($rel['img'])): ?><img src="<?= e((string) $rel['img']) ?>" alt="" width="46" height="46" loading="lazy"><?php endif; ?>
                    <div class="rt"><b><?= e((string) ($rel['title'] ?? '')) ?></b><?php if (!empty($rel['size_label'])): ?><span><?= e((string) $rel['size_label']) ?></span><?php endif; ?></div>
                    <a href="<?= e((string) ($rel['url'] ?? '#')) ?>">ডাউনলোড</a>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <a class="backlink" href="<?= e($backUrl) ?>">← ফাইল লাইব্রেরিতে ফিরে যান</a>
    </div>
</div>
<div class="adsbox ad-banner ad-placement" id="adBait" style="position:absolute;left:-9999px;top:-9999px;width:10px;height:10px" aria-hidden="true">&nbsp;</div>
<script nonce="<?= e(repdoc_csp_nonce()) ?>">
(function () {
    var BN = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
    function bn(n) { return String(n).replace(/[0-9]/g, function (d) { return BN[+d]; }); }
    var TOTAL = <?= REPDOC_DL_GATE_SECONDS ?>;
    var CIRC = 276.5;
    var begun = <?= $begun ? 'true' : 'false' ?>;
    var left = <?= (int) $remaining ?>;
    var blocked = false;
    var frame = document.getElementById('adFrame');
    var prompt = document.getElementById('adPrompt');
    var load = document.getElementById('adLoad');
    var slot = document.getElementById('adSlot');
    var prog = document.getElementById('ringProg');
    var num = document.getElementById('ringNum');
    var check = document.getElementById('ringCheck');
    var status = document.getElementById('gateStatus');
    var btn = document.getElementById('dlBtn');
    var flow = document.getElementById('gateFlow');
    var blockedPanel = document.getElementById('blockedPanel');
    var related = document.getElementById('relatedWrap');
    var iv = null;

    function setRing() {
        var done = TOTAL - left;
        prog.style.strokeDashoffset = String(CIRC * (1 - done / TOTAL));
        num.textContent = bn(Math.max(0, left));
    }
    function ready() {
        if (iv) clearInterval(iv);
        num.style.display = 'none';
        check.style.display = 'flex';
        prog.style.strokeDashoffset = '0';
        status.textContent = 'আপনার ফাইল প্রস্তুত!';
        btn.classList.remove('disabled');
        btn.removeAttribute('aria-disabled');
        btn.textContent = 'এখনই ডাউনলোড করুন';
        if (related) related.style.display = 'block';
    }
    function startCountdown() {
        setRing();
        status.textContent = 'বিজ্ঞাপন চলছে — ' + bn(left) + ' সেকেন্ড অপেক্ষা করুন';
        btn.textContent = 'অপেক্ষা করুন…';
        iv = setInterval(function () {
            left--;
            if (left <= 0) { ready(); return; }
            setRing();
            status.textContent = 'বিজ্ঞাপন চলছে — ' + bn(left) + ' সেকেন্ড অপেক্ষা করুন';
        }, 1000);
    }
    function begin() {
        if (blocked || begun) return;
        begun = true;
        try { fetch(<?= json_encode($beginUrl) ?>, { credentials: 'same-origin' }); } catch (err) {}
        prompt.style.display = 'none';
        load.style.display = 'flex';
        window.setTimeout(function () {
            load.style.display = 'none';
            frame.classList.add('on');
            left = TOTAL;
            startCountdown();
        }, 900);
    }
    if (prompt) {
        prompt.addEventListener('click', begin);
        prompt.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); begin(); } });
    }
    window.setTimeout(function () {
        var bait = document.getElementById('adBait');
        var baitBlocked = !bait || bait.offsetHeight === 0 || bait.clientHeight === 0 ||
            (window.getComputedStyle && window.getComputedStyle(bait).display === 'none');
        var slotBlocked = slot && slot.children.length > 0 && slot.offsetHeight === 0;
        if ((baitBlocked || slotBlocked) && !begun) {
            blocked = true;
            flow.style.display = 'none';
            blockedPanel.style.display = 'block';
        }
    }, 1000);
    if (begun) {
        prompt.style.display = 'none';
        frame.classList.add('on');
        if (left <= 0) { ready(); } else { startCountdown(); }
    } else {
        setRing();
    }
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
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    body{font:16px/1.8 "Anek Bangla",system-ui,sans-serif;background:#f4f7fc;color:#0b1b33;margin:0}
    .wrap{max-width:560px;margin:60px auto;padding:0 16px}
    .card{background:#fff;border:1px solid #dde5f2;border-radius:18px;padding:30px 24px;text-align:center;box-shadow:0 12px 32px rgba(11,27,51,.08)}
    h1{font-size:21px;margin:0 0 10px}
    a{color:#1e4fe0;font-weight:700}
    .subbtn{display:inline-block;margin-top:8px;background:linear-gradient(135deg,#2f7cf6,#1e4fe0);color:#fff;text-decoration:none;padding:11px 26px;border-radius:11px}
</style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>আজকের ফ্রি ডাউনলোডের সীমা শেষ</h1>
        <p>ফ্রি হিসেবে দৈনিক সর্বোচ্চ <?= REPDOC_DL_DAILY_LIMIT ?>টি ফাইল ডাউনলোড করা যায়। আগামীকাল আবার চেষ্টা করুন — অথবা সাবস্ক্রিপশন নিলে কোনো সীমা থাকবে না, অ্যাডও দেখতে হবে না।</p>
        <p><a class="subbtn" href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রাইব করুন</a></p>
        <p><a href="<?= e($backUrl) ?>">← ফিরে যান</a></p>
    </div>
</div>
</body>
</html>
        <?php
        exit;
    }
}
