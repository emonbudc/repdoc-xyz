<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_login();
if (!is_admin() && !is_udc()) {
    redirect(repdoc_url('Entrepreneur/apply/'));
}
repdoc_security_headers();
require __DIR__ . '/afrs.php';

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$panelUrl = repdoc_panel_home();
$me = current_user();
$userId = (int) ($me['id'] ?? 0);
$isAdmin = is_admin();
$toolKey = 'nid_face';
$toolPrices = tool_prices();
$toolRow = $toolPrices[$toolKey] ?? ['price' => 0, 'active' => 1];
$price = (int) ($toolRow['price'] ?? 0);
$toolActive = (int) ($toolRow['active'] ?? 1) === 1;
$balance = user_balance($userId);
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$csrfOk = !$isPost || csrf_verify((string)($_POST['csrf_token'] ?? ''));
$urlValue = $isPost ? trim((string)($_POST['url'] ?? '')) : '';
$formUrl = $urlValue;
if (!$toolActive) {
    $error = 'This tool is currently off. An admin can enable it from the admin panel.';
} elseif ($isPost && !$csrfOk) {
    $error = 'নিরাপত্তা টোকেন মেলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
} else {
    $error = null;
}
$result = null;
$canRun = $toolActive && ($isAdmin || $price <= 0 || $balance >= $price);

if ($isPost && $csrfOk && $toolActive) {
    set_time_limit(180);
    $started = microtime(true);
    $steps = [];
    $mqttLog = [];
    $job = '';
    $fp = null;
    $buf = '';
    $photoLabel = 'Default photo';
    $charged = 0;
    $chargeError = false;

    try {
        if ($urlValue === '') {
            throw new RuntimeException('Paste a wallet link or upload the QR first.');
        }

        $t = microtime(true);
        $info = afrs_decrypt($urlValue);
        $job = $info['jobId'];
        $steps[] = ['Decrypt link', 'ok', 'Job ' . afrs_mask($job), (int)round((microtime(true) - $t) * 1000)];

        $photoPath = REPDOC_LOVE . '/nid/face.jpg';
        if (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('The photo upload did not complete.');
            }
            if ((int)$_FILES['photo']['size'] > 8 * 1024 * 1024) {
                throw new RuntimeException('Keep the face photo under 8 MB.');
            }
            $tmp = (string)$_FILES['photo']['tmp_name'];
            $infoImg = @getimagesize($tmp);
            if (!$infoImg || ($infoImg['mime'] ?? '') !== 'image/jpeg') {
                throw new RuntimeException('Use a JPEG face photo.');
            }
            $photoPath = $tmp;
            $photoLabel = (string)$_FILES['photo']['name'];
        }

        $bytes = file_get_contents($photoPath);
        if ($bytes === false || strlen($bytes) < 1000) {
            throw new RuntimeException('The face photo could not be read.');
        }

        $charge = charge_tool($toolKey, 'nidface_' . bin2hex(random_bytes(8)));
        if (!$charge['ok']) {
            $chargeError = true;
            throw new RuntimeException((string) $charge['message']);
        }
        $charged = (int) ($charge['charged'] ?? 0);

        $t = microtime(true);
        [$fp, $buf, $mqttError] = afrs_mqtt_connect($job);
        if ($fp) {
            $steps[] = ['Open live status', 'ok', 'Subscribed on MQTT', (int)round((microtime(true) - $t) * 1000)];
        } else {
            $steps[] = ['Open live status', 'warn', (string)$mqttError, (int)round((microtime(true) - $t) * 1000)];
        }

        $t = microtime(true);
        [$code, $body, $curlError] = afrs_put($info['upload'], $bytes);
        if ($code !== 200) {
            throw new RuntimeException('Photo upload failed with HTTP ' . $code . ($curlError !== '' ? ' — ' . $curlError : ''));
        }
        $steps[] = ['Upload face', 'ok', 'HTTP 200 · ' . number_format(strlen($bytes)) . ' bytes', (int)round((microtime(true) - $t) * 1000)];

        $t = microtime(true);
        [$code, $body, $curlError] = afrs_commence($job);
        if ($code !== 202 && $code !== 200) {
            throw new RuntimeException('Commence failed with HTTP ' . $code . ($curlError !== '' ? ' — ' . $curlError : ''));
        }
        $steps[] = ['Commence job', 'ok', 'HTTP ' . $code, (int)round((microtime(true) - $t) * 1000)];

        $final = null;
        if ($fp) {
            $t = microtime(true);
            $final = afrs_mqtt_wait($fp, $buf, 75, $mqttLog);
            afrs_mqtt_close($fp);
            $fp = null;
            $finalState = $final === null ? 'warn' : (strtoupper($final) === 'MATCH' ? 'ok' : 'warn');
            $steps[] = [
                'Face match',
                $finalState,
                $final ?? 'No final status within 75s',
                (int)round((microtime(true) - $t) * 1000),
            ];
        } else {
            $steps[] = ['Face match', 'warn', 'MQTT unavailable — watch the claim tab', 0];
        }

        $result = [
            'job' => $job,
            'final' => $final,
            'steps' => $steps,
            'mqtt' => $mqttLog,
            'elapsed' => microtime(true) - $started,
            'photo' => $photoLabel,
            'charged' => $charged,
            'failed' => false,
        ];
        log_usage($userId, $toolKey, 'ok', 'job:' . afrs_mask($job) . ' final:' . ($final ?? 'none') . ' charged:' . $charged);
        $formUrl = '';
    } catch (Throwable $e) {
        if ($fp) {
            afrs_mqtt_close($fp);
        }
        $error = $e->getMessage();
        $result = [
            'job' => $job,
            'final' => null,
            'steps' => $steps,
            'mqtt' => $mqttLog,
            'elapsed' => microtime(true) - $started,
            'photo' => $photoLabel,
            'charged' => $charged,
            'failed' => true,
        ];
        if (!$chargeError) {
            log_usage($userId, $toolKey, 'error', 'run-failed:' . mb_substr((string) $e->getMessage(), 0, 180));
        }
    }
}

$final = $result['final'] ?? null;
$isMatch = $final !== null && strtoupper((string)$final) === 'MATCH';
$claimUrl = $final !== null
    ? 'https://services.nidw.gov.bd/nid-pub/claim-account/v2-afrs-check/' . rawurlencode((string)$final)
    : '';

$broker = [];
foreach (($result['mqtt'] ?? []) as $entry) {
    $value = trim((string)($entry[1] ?? ''));
    if ($value === '' || stripos($value, 'Subscribed') !== false) {
        continue;
    }
    if (!in_array($value, $broker, true)) {
        $broker[] = $value;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#F4F7FB">
<title>NID Face — Repdoc</title>
<link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
<script src="assets/jsQR.js" defer></script>
<script src="assets/app.js" defer></script>
</head>
<body data-has-result="<?= $result ? '1' : '0' ?>">
<div class="bg-orbs" aria-hidden="true"></div>

<header class="site-header">
    <a class="brand" href="<?= e($panelUrl) ?>" aria-label="Repdoc dashboard">
        <span class="brand-mark">R</span>
        <span class="brand-text">Repdoc</span>
    </a>
    <div class="header-meta">
        <a class="pill pill-back" href="<?= e($panelUrl) ?>">← Dashboard</a>
        <?php if ($isAdmin): ?>
            <a class="pill pill-back" href="<?= e(repdoc_url('admin/tool-nid-face.php')) ?>">Settings</a>
        <?php endif; ?>
        <span class="pill pill-quiet">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.8"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            Light
        </span>
    </div>
</header>

<main class="shell">
    <section class="workspace<?= $result ? ' with-result' : '' ?>">
        <div class="card form-card">
            <?php if ($error && !$result): ?>
                <div class="form-error" role="alert"><?= h($error) ?></div>
            <?php elseif ($price > 0 && !$isAdmin && $balance < $price): ?>
                <div class="form-error" role="alert">Insufficient balance — this run needs <?= number_format($price) ?> credits; your balance is <?= number_format($balance) ?>.</div>
            <?php endif; ?>
            <form method="post" action="index.php" enctype="multipart/form-data" id="runForm" novalidate autocomplete="off">
                <?= csrf_field() ?>
                <div class="tabs" role="tablist" aria-label="Input method">
                    <button type="button" class="tab active" data-tab="url" role="tab" aria-selected="true">Paste URL</button>
                    <button type="button" class="tab" data-tab="qr" role="tab" aria-selected="false">Upload QR</button>
                </div>

                <div class="tab-panel" data-panel="url">
                    <div class="input-wrap">
                        <textarea id="urlInput" name="url" rows="3" spellcheck="false" aria-label="Wallet link" placeholder="https://services.nidw.gov.bd/...frs_token=..."><?= h($formUrl) ?></textarea>
                        <button type="button" class="ghost-btn paste-btn" id="pasteBtn">Paste</button>
                    </div>
                </div>

                <div class="tab-panel hidden" data-panel="qr">
                    <div class="dropzone" id="dropzone" role="button" tabindex="0" aria-label="Upload a QR screenshot">
                        <input type="file" id="qrFile" accept="image/*" hidden>
                        <img class="qr-preview" id="qrPreview" alt="" hidden>
                        <div class="drop-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8V6a2 2 0 012-2h2M16 4h2a2 2 0 012 2v2M20 16v2a2 2 0 01-2 2h-2M8 20H6a2 2 0 01-2-2v-2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><rect x="8" y="8" width="3" height="3" rx=".6" stroke="currentColor" stroke-width="1.6"/><rect x="13" y="8" width="3" height="3" rx=".6" stroke="currentColor" stroke-width="1.6"/><rect x="8" y="13" width="3" height="3" rx=".6" stroke="currentColor" stroke-width="1.6"/><path d="M13 13h1.5v1.5H13zM16.5 13H16v1.5h.5zM13 16.5h1.5V16H13zM15.5 15.5H16V16h-.5z" fill="currentColor"/></svg>
                        </div>
                        <strong>Drop the QR screenshot</strong>
                        <span>or click to choose an image</span>
                        <small>Decoded in your browser · fires automatically</small>
                    </div>
                    <div class="decode-status" id="decodeStatus" aria-live="polite"></div>
                </div>

                <div class="photo-row">
                    <div class="photo-thumb" id="photoThumb">
                        <img src="photo.php?thumb=1" alt="Default face photo" width="46" height="46">
                    </div>
                    <div class="photo-copy">
                        <strong>Face photo</strong>
                        <span id="photoName">Default face photo</span>
                    </div>
                    <label class="ghost-btn" for="photoInput">Change</label>
                    <input type="file" id="photoInput" name="photo" accept="image/jpeg" hidden>
                </div>

                <div class="cost-line<?= ($price > 0 && !$isAdmin && $balance < $price) ? ' warn' : '' ?>">
                    <?php if ($isAdmin): ?>
                        Admin — no charge
                    <?php elseif ($price > 0): ?>
                        Cost per submit <strong><?= number_format($price) ?></strong> credits · Balance <strong><?= number_format($balance) ?></strong>
                    <?php else: ?>
                        Free tool — no charge
                    <?php endif; ?>
                </div>

                <button type="submit" class="run-btn" id="runBtn"<?= $canRun ? '' : ' disabled' ?>>
                    <span>Run face step</span>
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
                <div class="form-foot"><span class="live-dot"></span> Encrypted token · signed upload · live status</div>
            </form>
        </div>

        <?php if ($result): ?>
        <aside class="card result-card" id="resultCard">
                <div class="result-top">
                    <?php if ($error): ?>
                        <span class="status-badge bad">Stopped</span>
                    <?php elseif ($isMatch): ?>
                        <span class="status-badge ok">Match</span>
                    <?php elseif ($final !== null): ?>
                        <span class="status-badge warn"><?= h($final) ?></span>
                    <?php else: ?>
                        <span class="status-badge neutral">No final</span>
                    <?php endif; ?>
                    <span class="result-time"><?= h(number_format((float)$result['elapsed'], 1)) ?>s</span>
                </div>
                <div class="result-charge">
                    <?php if ((int)($result['charged'] ?? 0) > 0): ?>
                        Charged <?= number_format((int)$result['charged']) ?> credits
                    <?php elseif ($isAdmin): ?>
                        Admin — no charge
                    <?php else: ?>
                        No charge
                    <?php endif; ?>
                </div>

                <?php if ($error): ?>
                    <h3 class="result-title">Run stopped.</h3>
                    <p class="muted"><?= h($error) ?></p>
                <?php elseif ($isMatch): ?>
                    <h3 class="result-title">Face step complete.</h3>
                    <p class="muted">AFRS returned <strong>MATCH</strong>. The claim tab should advance now — keep it in the foreground.</p>
                <?php elseif ($final !== null): ?>
                    <h3 class="result-title">AFRS answered.</h3>
                    <p class="muted">The broker returned <strong><?= h($final) ?></strong>. The claim tab will show the same status.</p>
                <?php else: ?>
                    <h3 class="result-title">Job sent.</h3>
                    <p class="muted">No final MQTT status arrived in time. The claim tab may still advance — watch it for a moment.</p>
                <?php endif; ?>

                <?php if (!empty($result['job'])): ?>
                    <div class="job-line">Job <span><?= h($result['job']) ?></span></div>
                <?php endif; ?>

                <?php if (!empty($result['steps'])): ?>
                    <ol class="run-steps">
                        <?php foreach ($result['steps'] as $step): ?>
                            <li class="step <?= h($step[1]) ?>">
                                <span class="step-dot"></span>
                                <div>
                                    <strong><?= h($step[0]) ?></strong>
                                    <span><?= h($step[2]) ?></span>
                                </div>
                                <span class="step-time"><?= (int)$step[3] ?>ms</span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>

                <?php if (!empty($broker)): ?>
                    <div class="broker-log">
                        <span class="broker-label">Broker</span>
                        <?= h(implode(' → ', $broker)) ?>
                    </div>
                <?php endif; ?>

                <?php if ($claimUrl !== ''): ?>
                    <div class="claim-box">
                        <strong>Claim status</strong>
                        <p>The claim tab polls this URL. Keep that tab open and foreground.</p>
                        <div class="claim-url"><?= h($claimUrl) ?></div>
                        <div class="claim-actions">
                            <button type="button" class="copy-btn" data-copy="<?= h($claimUrl) ?>">Copy URL</button>
                            <button type="button" class="copy-btn" data-copy="<?= h((string)$result['job']) ?>">Copy job ID</button>
                        </div>
                    </div>
                <?php endif; ?>

                <a class="again-link" href="index.php">Run another link</a>
        </aside>
        <?php endif; ?>
    </section>
</main>

<div class="overlay" id="runOverlay" hidden>
    <div class="overlay-card">
        <div class="spinner" aria-hidden="true"></div>
        <h3>Running the face step</h3>
        <p>Decrypt → upload → commence → listen.</p>
        <span class="overlay-note">Keep this tab open</span>
    </div>
</div>
</body>
</html>
