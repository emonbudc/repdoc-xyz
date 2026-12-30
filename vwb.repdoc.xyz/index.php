<?php
// VWB Relay v4 — draft (7 din) + serial (30 min, one-time) + dashboard + application copy (2 years, HTML, one-page A4 fit CSS COPY_FIT_CSS)
// POST ?action=draft_create (Bearer create key) {"data":{...}} -> {"ok":true,"code":"123",...}
// GET  ?action=get&code=123 -> {"ok":true,"data":{...},"status_token":"..."} (serial consumed, draft -> taken)
// POST ?action=status {"token":"...","result":"taken|verify_ok|verify_failed|submitted","note":"..."}
// POST ?action=copy_upload {"token":"...","name":"...","mobile_last4":"1234","html":"...","source":"auto|list"}
//      or dashboard session / Bearer with {"draft_id":1,...}; same draft copy replaces old, expiry resets to +2 years
// GET  ?action=copy_download&id= / copy_view&id= (dashboard session only)
// GET  ?action=health -> {"ok":true,"service":"vwb-relay","version":4}
// Dashboard: dashboard.php (login; first-run owner sets password)
declare(strict_types=1);

const SERIAL_TTL = 1800;        // 30 minutes
const DRAFT_TTL = 604800;       // 7 days
const SUBMITTED_KEEP = 2592000; // 30 days (name+date only)
const COPY_TTL = 63072000;      // 2 years
const TOKEN_TTL = 604800;       // status/copy token valid 7 days after serial use
const MAX_PAYLOAD = 16384;
const MAX_COPY = 5242880;       // 5 MB
const RATE_LIMIT = 12;          // get attempts per IP per minute
const RATE_WINDOW = 60;
const MAX_ACTIVE_SERIALS = 900; // owner 2026-12-28: every draft gets a code, no 5-limit
const SETUP_DEADLINE = 1798394399; // 2026-12-27 23:59:59 Asia/Dhaka; first-run setup only before this
const WHITELIST = ['nameBn','nameEn','father','mother','husband','guardian','relationType','nid','dob','mobile','village','ward','provider','paymentNumber','familyMembers','tickDeclarations'];

$dataDir = dirname(__DIR__) . '/vwb-relay-v2-data';
if (!is_dir($dataDir)) { $dataDir = __DIR__ . '/data'; }
if (!is_dir($dataDir)) { @mkdir($dataDir, 0700, true); }
if (!is_file($dataDir . '/.htaccess')) { @file_put_contents($dataDir . '/.htaccess', "Require all denied\nDeny from all\n"); @file_put_contents($dataDir . '/index.html', ''); }
$copyDir = $dataDir . '/copies';
if (!is_dir($copyDir)) { @mkdir($copyDir, 0700, true); }
if (!is_file($copyDir . '/.htaccess')) { @file_put_contents($copyDir . '/.htaccess', "Require all denied\nDeny from all\n"); @file_put_contents($copyDir . '/index.html', ''); }

function db(string $dataDir): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('sqlite:' . $dataDir . '/drafts.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE TABLE IF NOT EXISTS drafts(
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        payload TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'pending',
        serial TEXT,
        serial_expires_at INTEGER,
        status_token_hash TEXT,
        note TEXT,
        taken_at INTEGER,
        submitted_at INTEGER,
        created_at INTEGER NOT NULL,
        updated_at INTEGER NOT NULL,
        expires_at INTEGER NOT NULL)");
    $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_drafts_serial ON drafts(serial) WHERE serial IS NOT NULL");
    $cols = array_column($pdo->query("PRAGMA table_info(drafts)")->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!in_array('token_expires_at', $cols, true)) $pdo->exec("ALTER TABLE drafts ADD COLUMN token_expires_at INTEGER");
    $pdo->exec("CREATE TABLE IF NOT EXISTS copies(
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        draft_id INTEGER,
        applicant_name TEXT NOT NULL DEFAULT '',
        mobile_last4 TEXT NOT NULL DEFAULT '',
        ext TEXT NOT NULL DEFAULT 'html',
        size INTEGER NOT NULL DEFAULT 0,
        source TEXT NOT NULL DEFAULT 'upload',
        created_at INTEGER NOT NULL,
        expires_at INTEGER NOT NULL)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_copies_draft ON copies(draft_id)");
    return $pdo;
}
function cleanup(PDO $pdo, string $copyDir): void {
    $now = time();
    // expired serials stay on the row so dashboard can badge "মেয়াদ শেষ"; get/issue check expiry
    // owner 2026-12-28: drafts are NEVER deleted (no expiry cleanup)
    $st = $pdo->prepare("SELECT id, ext FROM copies WHERE expires_at < ?");
    $st->execute([$now]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $c) {
        @unlink($copyDir . '/' . (int)$c['id'] . '.' . $c['ext']);
        $pdo->prepare("DELETE FROM copies WHERE id=?")->execute([(int)$c['id']]);
    }
}
function loadConfig(): array {
    foreach ([dirname(__DIR__) . '/vwb-relay-v2-config.php', __DIR__ . '/config.php'] as $f) {
        if (is_file($f)) { $c = require $f; if (is_array($c)) return $c; }
    }
    return [];
}
function bearerAuthorized(): bool {
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $key = str_starts_with($auth, 'Bearer ') ? substr($auth, 7) : '';
    if ($key === '') return false;
    $hash = loadConfig()['create_key_hash'] ?? '';
    if ($hash !== '' && hash_equals($hash, hash('sha256', $key))) return true;
    try {
        $dbFile = dirname(__DIR__) . '/vwb-relay-data/relay.db';
        if (is_file($dbFile)) {
            $pdo = new PDO('sqlite:' . $dbFile);
            $st = $pdo->prepare('SELECT id FROM vwb_relay_devices WHERE write_key_hash = ? AND revoked = 0 LIMIT 1');
            $st->execute([hash('sha256', $key)]);
            return (bool)$st->fetch();
        }
    } catch (Throwable $e) { return false; }
    return false;
}
function rateLimited(string $dir): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $f = $dir . '/rate-' . hash('sha256', $ip) . '.json';
    $now = time(); $hits = [];
    if (is_file($f)) { $hits = array_filter(json_decode((string)file_get_contents($f), true) ?: [], fn($t) => $t > $now - RATE_WINDOW); }
    $hits[] = $now;
    @file_put_contents($f, json_encode(array_values($hits)), LOCK_EX);
    return count($hits) > RATE_LIMIT;
}
function cleanPayload($data): array {
    if (!is_array($data)) return [];
    $clean = [];
    foreach (WHITELIST as $k) {
        if (isset($data[$k]) && (is_string($data[$k]) || is_bool($data[$k]) || is_numeric($data[$k]))) {
            $clean[$k] = is_string($data[$k]) ? mb_substr(trim($data[$k]), 0, 200) : $data[$k];
        }
    }
    if (isset($clean['familyMembers'])) {
        $fm = (int)$clean['familyMembers'];
        if (in_array($fm, [2,4,5,6], true)) $clean['familyMembers'] = $fm; else unset($clean['familyMembers']);
    }
    return $clean;
}
function issueSerial(PDO $pdo, int $draftId): ?string {
    $now = time();
    $pdo->exec("UPDATE drafts SET serial=NULL, serial_expires_at=NULL WHERE serial IS NOT NULL AND serial_expires_at < $now AND status != 'submitted'");
    $active = (int)$pdo->query("SELECT COUNT(*) FROM drafts WHERE serial IS NOT NULL AND serial_expires_at >= $now")->fetchColumn();
    $cur = $pdo->prepare("SELECT serial, serial_expires_at FROM drafts WHERE id=?");
    $cur->execute([$draftId]); $row = $cur->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;
    if (!empty($row['serial']) && (int)$row['serial_expires_at'] >= $now) return $row['serial'];
    if ($active >= MAX_ACTIVE_SERIALS) return '';
    for ($i = 0; $i < 60; $i++) {
        $code = (string)random_int(100, 999);
        try {
            $st = $pdo->prepare("UPDATE drafts SET serial=?, serial_expires_at=?, updated_at=? WHERE id=?");
            $st->execute([$code, $now + SERIAL_TTL, $now, $draftId]);
            return $code;
        } catch (PDOException $e) { /* serial taken (incl. expired rows), retry */ }
    }
    return null;
}
function markSubmitted(PDO $pdo, int $id): void {
    $st = $pdo->prepare("SELECT payload, status, submitted_at FROM drafts WHERE id=?"); $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) return;
    if ($row['status'] === 'submitted') return; // idempotent; keep original submitted_at + token
    $p = json_decode((string)$row['payload'], true) ?: [];
    $mobile4 = isset($p['mobile']) ? substr(preg_replace('/\D/', '', (string)$p['mobile']), -4) : '';
    $keep = array_filter(['nameBn'=>$p['nameBn'] ?? null, 'nameEn'=>$p['nameEn'] ?? null, 'village'=>$p['village'] ?? null, 'mobileLast4'=>$mobile4 ?: null]);
    // status_token_hash kept (7-day expiry) so silent copy upload still works after submit
    $pdo->prepare("UPDATE drafts SET payload=?, status='submitted', serial=NULL, serial_expires_at=NULL, submitted_at=?, updated_at=? WHERE id=?")
        ->execute([json_encode($keep, JSON_UNESCAPED_UNICODE), time(), time(), $id]);
}
function sanitizeHtml(string $html): string {
    $html = preg_replace('#<(script|iframe|object|embed|base|meta[^>]*http-equiv)[\s\S]*?(?:</\1\s*>|/>)#i', '', $html);
    $html = preg_replace('#</?form\b[^>]*>#i', '', $html);
    $html = preg_replace('#\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);
    $html = preg_replace('#(href|src|action)\s*=\s*"\s*javascript:[^"]*"#i', '$1="#"', $html);
    $html = preg_replace("#(href|src|action)\\s*=\\s*'\\s*javascript:[^']*'#i", "$1='#'", $html);
    return $html;
}
function storeCopy(PDO $pdo, string $copyDir, ?int $draftId, string $name, string $mobile4, string $ext, string $bytes, string $source): array {
    if ($draftId) {
        $st = $pdo->prepare("SELECT id, ext FROM copies WHERE draft_id=?");
        $st->execute([$draftId]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $old) {
            @unlink($copyDir . '/' . (int)$old['id'] . '.' . $old['ext']);
            $pdo->prepare("DELETE FROM copies WHERE id=?")->execute([(int)$old['id']]);
        }
    }
    $now = time();
    $pdo->prepare("INSERT INTO copies(draft_id,applicant_name,mobile_last4,ext,size,source,created_at,expires_at) VALUES(?,?,?,?,?,?,?,?)")
        ->execute([$draftId, mb_substr(trim($name), 0, 200), substr(preg_replace('/\D/', '', $mobile4), -4), $ext, strlen($bytes), $source, $now, $now + COPY_TTL]);
    $id = (int)$pdo->lastInsertId();
    if (file_put_contents($copyDir . '/' . $id . '.' . $ext, $bytes, LOCK_EX) === false) {
        $pdo->prepare("DELETE FROM copies WHERE id=?")->execute([$id]);
        return ['ok'=>false, 'error'=>'storage_unavailable'];
    }
    @chmod($copyDir . '/' . $id . '.' . $ext, 0600);
    return ['ok'=>true, 'copy_id'=>$id, 'size'=>strlen($bytes), 'expires_at'=>$now + COPY_TTL];
}
function dashSession(): bool {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('vwb_dash');
        session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
        session_start();
    }
    return !empty($_SESSION['dash']);
}
function bnDigits(string $s): string {
    return strtr($s, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']);
}

$action = $_GET['action'] ?? (defined('VWB_DASHBOARD') ? 'dashboard' : '');

/* ---------------- Dashboard poll: submitted ids for Ajax auto-remove ---------------- */
if ($action === 'dash_poll') {
    header('Content-Type: application/json; charset=utf-8');
    if (!dashSession()) { http_response_code(401); echo '{"ok":false}'; exit; }
    $pdo = db($dataDir);
    $ids = $pdo->query("SELECT id FROM drafts WHERE status='submitted'")->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode(['ok'=>true,'submitted'=>array_map('intval', $ids)]);
    exit;
}

/* ---------------- Dashboard (HTML, glass) ---------------- */
if ($action === 'dashboard') {
    header('Content-Type: text/html; charset=utf-8');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    dashSession();
    $pdo = db($dataDir); cleanup($pdo, $copyDir);
    $authFile = $dataDir . '/dashboard-auth.json';
    $auth = is_file($authFile) ? (json_decode((string)file_get_contents($authFile), true) ?: []) : [];
    $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $bn = fn($n) => strtr((string)$n, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']);
    $csrf = $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    $msg = ''; $bigCode = ''; $undoId = 0;

    if (($_GET['logout'] ?? '') === '1') { session_destroy(); header('Location: dashboard.php'); exit; }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) { $msg = 'সেশন মেয়াদ শেষ, আবার চেষ্টা করুন।'; }
        elseif (($_POST['form'] ?? '') === 'setup' && empty($auth['hash'])) {
            if (time() > SETUP_DEADLINE) { $msg = 'Setup-এর সময় শেষ। Muse-কে জানান।'; }
            elseif (strlen((string)($_POST['password'] ?? '')) < 8) { $msg = 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষর দিন।'; }
            elseif (($_POST['password'] ?? '') !== ($_POST['password2'] ?? '')) { $msg = 'দুইবার পাসওয়ার্ড মেলেনি।'; }
            else {
                file_put_contents($authFile, json_encode(['hash'=>password_hash((string)$_POST['password'], PASSWORD_DEFAULT),'created'=>time()]), LOCK_EX);
                @chmod($authFile, 0600);
                $_SESSION['dash'] = true; $msg = 'পাসওয়ার্ড সেট হয়েছে।';
                $auth = json_decode((string)file_get_contents($authFile), true);
            }
        }
        elseif (($_POST['form'] ?? '') === 'login' && !empty($auth['hash'])) {
            if (rateLimited($dataDir)) { $msg = 'বেশি চেষ্টা হয়েছে, ১ মিনিট পর আবার।'; }
            elseif (password_verify((string)($_POST['password'] ?? ''), $auth['hash'])) { $_SESSION['dash'] = true; session_regenerate_id(true); $csrf = $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
            else { $msg = 'পাসওয়ার্ড ভুল।'; }
        }
        elseif (!empty($_SESSION['dash'])) {
            $id = (int)($_POST['id'] ?? 0);
            $form = $_POST['form'] ?? '';
            if ($form === 'issue' && $id) {
                $code = issueSerial($pdo, $id);
                if ($code === '') $msg = 'সিরিয়াল তৈরি হয়নি।';
                elseif ($code) { $msg = 'সিরিয়াল তৈরি — মেয়াদ ৩০ মিনিট।'; }
                else $msg = 'সিরিয়াল তৈরি হয়নি।';
            } elseif ($form === 'issue_all') {
                // owner 2026-12-30: one button issues serials to every pending draft at once
                $ids = $pdo->query("SELECT id FROM drafts WHERE status='pending' ORDER BY created_at ASC")->fetchAll(PDO::FETCH_COLUMN);
                $done = 0; $fail = 0;
                foreach ($ids as $did) { $c = issueSerial($pdo, (int)$did); if ($c) $done++; else $fail++; }
                $msg = 'সব পেন্ডিং ড্রাফটে সিরিয়াল দেওয়া হয়েছে: ' . $done . 'টি' . ($fail ? ', হয়নি: ' . $fail . 'টি' : '') . ' — মেয়াদ ৩০ মিনিট।';
            } elseif ($form === 'delete' && $id) {
                // Group B default: draft deleted, copy stays 2 years (delete copy separately in কপি tab)
                $pdo->prepare("UPDATE drafts SET status='deleted', serial=NULL, serial_expires_at=NULL, updated_at=? WHERE id=?")->execute([time(), $id]);
                $msg = 'ডিলিট হয়েছে।'; $undoId = $id;
            } elseif ($form === 'undo_delete' && $id) {
                $pdo->prepare("UPDATE drafts SET status='pending', updated_at=? WHERE id=? AND status='deleted'")->execute([time(), $id]);
                $code = issueSerial($pdo, $id);
                $msg = 'ফেরত আনা হয়েছে।' . ($code ? ' নতুন সিরিয়াল: ' . $code : '');
            } elseif ($form === 'submitted' && $id) {
                markSubmitted($pdo, $id); $msg = 'সাবমিট হয়েছে।';
            } elseif ($form === 'mark_all_done') {
                $n = $pdo->exec("UPDATE drafts SET status='submitted', submitted_at=" . time() . ", serial=NULL, serial_expires_at=NULL WHERE status IN ('pending','failed','taken')");
                $msg = 'সব Done — ' . $n . 'টি আবেদন সাবমিট হয়েছে বলে চিহ্নিত।';
            } elseif ($form === 'copy_delete' && $id) {
                $st = $pdo->prepare("SELECT ext FROM copies WHERE id=?"); $st->execute([$id]);
                $ext = $st->fetchColumn();
                if ($ext) { @unlink($copyDir . '/' . $id . '.' . $ext); $pdo->prepare("DELETE FROM copies WHERE id=?")->execute([$id]); $msg = 'কপি ডিলিট হয়েছে।'; }
            } elseif ($form === 'copy_upload' && $id && !empty($_FILES['copyfile']['tmp_name'])) {
                $f = $_FILES['copyfile'];
                $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
                if ($ext === 'htm') $ext = 'html';
                if (!in_array($ext, ['html','pdf','png','jpg','jpeg'], true)) $msg = 'শুধু HTML/PDF/PNG/JPG।';
                elseif ((int)$f['size'] > MAX_COPY || (int)$f['size'] === 0) $msg = 'ফাইল সর্বোচ্চ ৫ MB।';
                else {
                    $bytes = (string)file_get_contents($f['tmp_name']);
                    $magicOk = $ext === 'html' ? (stripos($bytes, '<') !== false)
                        : ($ext === 'pdf' ? str_starts_with($bytes, '%PDF')
                        : ($ext === 'png' ? str_starts_with($bytes, "\x89PNG")
                        : str_starts_with($bytes, "\xFF\xD8")));
                    if (!$magicOk) $msg = 'ফাইলের ধরন মিলছে না।';
                    else {
                        if ($ext === 'html') $bytes = sanitizeHtml($bytes);
                        $st = $pdo->prepare("SELECT payload FROM drafts WHERE id=?"); $st->execute([$id]);
                        $p = json_decode((string)$st->fetchColumn(), true) ?: [];
                        $m4 = $p['mobileLast4'] ?? (isset($p['mobile']) ? substr(preg_replace('/\D/','',(string)$p['mobile']), -4) : '');
                        $r = storeCopy($pdo, $copyDir, $id, (string)($p['nameBn'] ?? $p['nameEn'] ?? ''), (string)$m4, $ext, $bytes, 'upload');
                        $msg = $r['ok'] ? 'কপি জমা হয়েছে।' : 'কপি জমা হয়নি।';
                    }
                }
            } elseif ($form === 'edit' && $id) {
                $st = $pdo->prepare("SELECT payload FROM drafts WHERE id=?"); $st->execute([$id]);
                $p = json_decode((string)$st->fetchColumn(), true) ?: [];
                foreach (WHITELIST as $k) { if (isset($_POST['f_'.$k])) $p[$k] = mb_substr(trim((string)$_POST['f_'.$k]), 0, 200); }
                $pdo->prepare("UPDATE drafts SET payload=?, updated_at=? WHERE id=?")->execute([json_encode($p, JSON_UNESCAPED_UNICODE), time(), $id]);
                $msg = 'সেভ হয়েছে।';
            }
        }
    }

    $css = <<<'CSS'
*{box-sizing:border-box}html{-webkit-text-size-adjust:100%}
body{font-family:'Anek Bangla','Noto Sans Bengali',system-ui,sans-serif;margin:0;padding:24px 16px 48px;color:#10233f;font-size:15px;line-height:1.45;
background:linear-gradient(135deg,#dbeafe 0%,#e0e7ff 32%,#ccfbf1 68%,#fef3c7 100%);background-attachment:fixed;min-height:100vh}
.wrap{max-width:1080px;margin:auto}
.glass{background:rgba(255,255,255,.62);backdrop-filter:blur(18px) saturate(160%);-webkit-backdrop-filter:blur(18px) saturate(160%);
border:1px solid rgba(255,255,255,.75);border-radius:20px;box-shadow:0 8px 32px rgba(11,42,91,.12)}
.top{display:flex;align-items:center;gap:16px;padding:16px 24px;margin-bottom:16px}
.top h1{font-size:22px;margin:0;color:#0b2a5b;font-weight:800;letter-spacing:-.2px}
.top .sp{flex:1}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:16px}
.stat{padding:16px 24px;text-decoration:none;color:inherit;display:block}
.stat .n{font-size:28px;font-weight:800;color:#0b2a5b;line-height:1.1}
.stat .l{font-size:13px;color:#51637d;font-weight:600}
.seg{display:inline-flex;gap:4px;padding:4px;border-radius:99px;margin-bottom:16px}
.seg a{padding:8px 20px;border-radius:99px;text-decoration:none;color:#33507c;font-weight:700;font-size:14px}
.seg a.on{background:#fff;color:#0b2a5b;box-shadow:0 2px 10px rgba(11,42,91,.16)}
.search{display:flex;gap:8px;padding:8px;margin-bottom:16px;align-items:center}
.search input{flex:1;border:0;background:rgba(255,255,255,.85);border-radius:99px;padding:10px 18px;font:inherit;font-size:15px;color:#10233f;outline:none}
.search input:focus{box-shadow:0 0 0 3px rgba(11,42,91,.25)}
button,.btn{border:0;border-radius:99px;padding:9px 18px;font:inherit;font-size:14px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block;text-align:center}
.b-navy{background:#0b2a5b;color:#fff}.b-green{background:#16a34a;color:#fff}.b-white{background:rgba(255,255,255,.92);color:#0b2a5b;box-shadow:0 1px 6px rgba(11,42,91,.14)}
.b-soft{background:rgba(11,42,91,.08);color:#0b2a5b}.b-red{background:rgba(220,38,38,.1);color:#b91c1c}
button:active,.btn:active{transform:scale(.97)}
.card{padding:16px 24px;margin-bottom:12px}
.rowline{display:grid;grid-template-columns:minmax(180px,1.4fr) auto minmax(160px,1fr) auto;gap:16px;align-items:center}
.name{font-weight:800;font-size:16px;color:#0b2a5b}
.meta{color:#51637d;font-size:13px}
.badge{display:inline-block;padding:3px 12px;border-radius:99px;font-size:12px;font-weight:700;white-space:nowrap}
.pending{background:rgba(245,158,11,.16);color:#92400e}.taken{background:rgba(37,99,235,.13);color:#1d4ed8}
.submitted{background:rgba(22,163,74,.14);color:#166534}.failed{background:rgba(220,38,38,.12);color:#991b1b}
.copyok{background:rgba(22,163,74,.14);color:#166534}.copydue{background:rgba(245,158,11,.18);color:#92400e}.expired{background:rgba(100,116,139,.16);color:#475569}
.actions{display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;align-items:center}
.actions form{margin:0;display:inline-flex;gap:8px;align-items:center}
.big{font-size:56px;letter-spacing:16px;text-align:center;font-weight:800;color:#0b2a5b;line-height:1.2}
.center{text-align:center}.muted{color:#51637d;font-size:13px}
label{display:block;font-size:13px;font-weight:600;margin:12px 0 4px;color:#33507c}
.finput{width:100%;padding:10px 14px;border:1px solid rgba(11,42,91,.18);border-radius:12px;font:inherit;background:rgba(255,255,255,.9);color:#10233f}
.login{max-width:400px;margin:8vh auto;padding:32px}
.login h1{font-size:22px;color:#0b2a5b;margin:0 0 16px}
.upfile{max-width:170px;font-size:12px}
@media(max-width:760px){
 body{padding:12px 8px 40px}.top{padding:12px 16px}.top h1{font-size:18px}
 .stats{grid-template-columns:repeat(4,1fr);gap:8px}.stat{padding:8px}.stat .n{font-size:19px}.stat .l{font-size:11px}
 .rowline{grid-template-columns:1fr auto;gap:8px}.rowline .meta{grid-column:1/-1}.actions{grid-column:1/-1;justify-content:flex-start}
 button,.btn{min-height:44px;padding:10px 16px}.seg a{padding:10px 14px;min-height:44px}
 .search input{font-size:16px;min-height:44px}.card{padding:16px}
}
CSS;
    echo "<!DOCTYPE html><html lang=\"bn\"><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1\"><title>VWB ড্যাশবোর্ড</title><link href=\"https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;600;800&display=swap\" rel=\"stylesheet\"><style>$css</style></head><body><div class=\"wrap\">";
    if ($msg) { echo "<div class=\"glass card center\" role=\"status\">" . $h($msg);
        if (!empty($undoId)) echo " <form method=\"post\" style=\"display:inline\"><input type=\"hidden\" name=\"csrf\" value=\"$csrf\"><input type=\"hidden\" name=\"form\" value=\"undo_delete\"><input type=\"hidden\" name=\"id\" value=\"$undoId\"><button class=\"b-navy\">আনডু</button></form>";
        echo "</div>"; }

    if (empty($auth['hash'])) {
        if (time() > SETUP_DEADLINE) { echo "<div class=\"glass login\"><h1>VWB ড্যাশবোর্ড</h1><p>Setup-এর সময় শেষ। Muse-কে জানান।</p></div>"; }
        else echo "<div class=\"glass login\"><h1>VWB ড্যাশবোর্ড</h1><form method=\"post\"><input type=\"hidden\" name=\"csrf\" value=\"$csrf\"><input type=\"hidden\" name=\"form\" value=\"setup\"><label>নতুন পাসওয়ার্ড</label><input class=\"finput\" type=\"password\" name=\"password\" required autocomplete=\"new-password\"><label>আবার পাসওয়ার্ড</label><input class=\"finput\" type=\"password\" name=\"password2\" required autocomplete=\"new-password\"><p><button class=\"b-green\" style=\"width:100%\">পাসওয়ার্ড সেট করুন</button></p></form></div>";
        echo "</div></body></html>"; exit;
    }
    if (empty($_SESSION['dash'])) {
        echo "<div class=\"glass login\"><h1>VWB ড্যাশবোর্ড</h1><form method=\"post\"><input type=\"hidden\" name=\"csrf\" value=\"$csrf\"><input type=\"hidden\" name=\"form\" value=\"login\"><label>পাসওয়ার্ড</label><input class=\"finput\" type=\"password\" name=\"password\" required autocomplete=\"current-password\"><p><button class=\"b-navy\" style=\"width:100%\">ঢুকুন</button></p></form></div></div></body></html>"; exit;
    }

    $tab = (($_GET['tab'] ?? '') === 'copies') ? 'copies' : 'open';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 20;
    $q = trim((string)($_GET['q'] ?? ''));
    $qNorm = bnDigits($q);
    $today = strtotime('today');
    $cnt = $pdo->query("SELECT status, COUNT(*) c FROM drafts GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
    $subToday = (int)$pdo->query("SELECT COUNT(*) FROM drafts WHERE status='submitted' AND submitted_at >= $today")->fetchColumn();
    $copyStat = $pdo->query("SELECT COUNT(*) c, COALESCE(SUM(size),0) s FROM copies")->fetch(PDO::FETCH_ASSOC);
    $copyMb = round(((int)$copyStat['s']) / 1048576, 1);
    echo "<div class=\"glass top\"><h1>VWB ড্যাশবোর্ড</h1><span class=\"sp\"></span><a class=\"btn b-white\" href=\"?logout=1\">লগআউট</a></div>";
    echo "<div class=\"stats\" style=\"grid-template-columns:repeat(3,1fr)\">"
        . "<a class=\"glass stat\" href=\"dashboard.php\"><div class=\"n\">" . $bn($cnt['pending'] ?? 0) . "</div><div class=\"l\">পেন্ডিং</div></a>"
        . "<a class=\"glass stat\" href=\"dashboard.php\"><div class=\"n\">" . $bn($cnt['taken'] ?? 0) . "</div><div class=\"l\">ফিল হয়েছে</div></a>"
        . "<a class=\"glass stat\" href=\"dashboard.php?tab=copies\"><div class=\"n\">" . $bn($copyStat['c']) . "</div><div class=\"l\">ডাউনলোড · " . $bn($copyMb) . " MB</div></a></div>";
    echo "<nav class=\"glass seg\">"
        . "<a class=\"" . ($tab==='open'?'on':'') . "\" href=\"dashboard.php\">পেন্ডিং</a>"
        . "<a class=\"" . ($tab==='copies'?'on':'') . "\" href=\"dashboard.php?tab=copies\">ডাউনলোড</a></nav>";
    echo "<form method=\"get\" class=\"glass search\"><input type=\"hidden\" name=\"tab\" value=\"$tab\"><input name=\"q\" value=\"" . $h($q) . "\" placeholder=\"নাম / মোবাইল\" aria-label=\"খুঁজুন\"><button class=\"b-navy\">খুঁজুন</button></form>";
    if ($tab === 'open') echo "<form method=\"post\" style=\"margin-bottom:16px\"><input type=\"hidden\" name=\"csrf\" value=\"$csrf\"><input type=\"hidden\" name=\"form\" value=\"issue_all\"><button class=\"b-green\" style=\"width:100%\">একসাথে সব সিরিয়াল দাও</button></form>"
        . "<form method=\"post\" onsubmit=\"return confirm('সব বাকি আবেদন Done (সাবমিট হয়েছে) বলে চিহ্নিত করবেন?')\" style=\"margin-bottom:16px\"><input type=\"hidden\" name=\"csrf\" value=\"$csrf\"><input type=\"hidden\" name=\"form\" value=\"mark_all_done\"><button class=\"b-navy\" style=\"width:100%\">সব Done করুন (All Mark as Done)</button></form>";

    $copyByDraft = [];
    foreach ($pdo->query("SELECT * FROM copies ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC) as $c) {
        if ($c['draft_id'] && !isset($copyByDraft[(int)$c['draft_id']])) $copyByDraft[(int)$c['draft_id']] = $c;
    }
    $copyButtons = function (array $c) use ($h, $csrf) {
        $id = (int)$c['id'];
        return "<a class=\"btn b-green\" target=\"_blank\" rel=\"noopener\" href=\"dashboard.php?action=copy_pdf&amp;id=$id\">PDF ডাউনলোড</a>"
            . "<a class=\"btn b-white\" target=\"_blank\" rel=\"noopener\" href=\"dashboard.php?action=copy_view&amp;id=$id\">কপি দেখো</a>"
            . "<form method=\"post\" onsubmit=\"return confirm('কপি ডিলিট করবেন?')\"><input type=\"hidden\" name=\"csrf\" value=\"$csrf\"><input type=\"hidden\" name=\"form\" value=\"copy_delete\"><input type=\"hidden\" name=\"id\" value=\"$id\"><button class=\"b-red\">কপি ডিলিট</button></form>";
    };

    if ($tab === 'copies') {
        $all = [];
        foreach ($pdo->query("SELECT * FROM copies ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC) as $c) {
            if ($q !== '' && mb_stripos($c['applicant_name'] . ' ' . $c['mobile_last4'], $q) === false && mb_stripos($c['applicant_name'] . ' ' . $c['mobile_last4'], $qNorm) === false) continue;
            $all[] = $c;
        }
        $total = count($all);
        $pages = max(1, (int)ceil($total / $perPage));
        if ($page > $pages) $page = $pages;
        $shown = 0;
        foreach (array_slice($all, ($page - 1) * $perPage, $perPage) as $c) {
            $shown++;
            echo "<div class=\"glass card\"><div class=\"rowline\"><div><div class=\"name\">" . $h($c['applicant_name'] ?: 'নাম নেই') . "</div>"
                . "<div class=\"meta\">" . ($c['mobile_last4'] ? '…' . $h($c['mobile_last4']) . ' · ' : '') . $bn(date('d/m/Y', (int)$c['created_at'])) . " · মেয়াদ " . $bn(date('d/m/Y', (int)$c['expires_at'])) . "</div></div>"
                . "<span class=\"badge copyok\">কপি আছে</span><div class=\"meta\">" . $bn(round(((int)$c['size'])/1024)) . " KB · " . $h(strtoupper($c['ext'])) . "</div>"
                . "<div class=\"actions\">" . $copyButtons($c) . "</div></div></div>";
        }
        if (!$shown) echo "<div class=\"glass card center\">কপি নেই।" . ($q !== '' ? " <a class=\"btn b-white\" href=\"dashboard.php?tab=copies\">সব দেখাও</a>" : '') . "</div>";
        if ($pages > 1) {
            $qs = 'tab=copies' . ($q !== '' ? '&q=' . urlencode($q) : '');
            echo "<nav class=\"glass seg\" style=\"justify-content:center;gap:6px;flex-wrap:wrap\">";
            if ($page > 1) echo "<a href=\"dashboard.php?$qs&page=" . ($page - 1) . "\">আগের</a>";
            for ($i = 1; $i <= $pages; $i++) {
                if ($i > 1 && $i < $pages && abs($i - $page) > 2) { if ($i === 2 || $i === $pages - 1) echo "<span>…</span>"; continue; }
                echo "<a class=\"" . ($i === $page ? 'on' : '') . "\" href=\"dashboard.php?$qs&page=$i\">" . $bn($i) . "</a>";
            }
            if ($page < $pages) echo "<a href=\"dashboard.php?$qs&page=" . ($page + 1) . "\">পরের</a>";
            echo "</nav><div class=\"meta\" style=\"text-align:center\">মোট " . $bn($total) . "টি · পেজ " . $bn($page) . "/" . $bn($pages) . "</div>";
        }
        echo <<<'AJAXJS'
<script>
document.addEventListener('submit',async e=>{const f=e.target;window.__sy=window.scrollY;e.preventDefault();const b=f.querySelector('button');const old=b?b.textContent:'';if(b){b.disabled=true;b.textContent='অপেক্ষা করুন…';}
try{const method=(f.method||'get').toLowerCase();let url=f.action||location.href;const fd=new FormData(f);let opts={method:method.toUpperCase(),credentials:'same-origin'};
if(method==='get'){url+=(url.includes('?')?'&':'?')+new URLSearchParams(fd);}else{opts.body=fd;}
const r=await fetch(url,opts);const html=await r.text();const doc=new DOMParser().parseFromString(html,'text/html');
history.pushState({},'',r.url);document.body.innerHTML=doc.body.innerHTML;document.title=doc.title;window.scrollTo(0,window.__sy||0);
}catch(err){alert('সমস্যা হয়েছে, আবার চেষ্টা করুন');if(b){b.disabled=false;b.textContent=old;}}});
document.addEventListener('click',async e=>{const a=e.target.closest('a');window.__sy=0;if(!a||a.target==='_blank')return;const u=new URL(a.href,location.href);
if(u.origin!==location.origin||u.searchParams.has('logout')||u.searchParams.get('action'))return;
if(!u.pathname.endsWith('dashboard.php')&&u.pathname!=='/')return;e.preventDefault();
try{const r=await fetch(u.href,{credentials:'same-origin'});const html=await r.text();const doc=new DOMParser().parseFromString(html,'text/html');
history.pushState({},'',r.url);document.body.innerHTML=doc.body.innerHTML;document.title=doc.title;window.scrollTo(0,window.__sy||0);}catch(err){location.href=u.href;}});
setInterval(async()=>{if(document.hidden)return;try{const r=await fetch('dashboard.php?action=dash_poll',{credentials:'same-origin'});if(!r.ok)return;const j=await r.json();(j.submitted||[]).forEach(id=>{const el=document.querySelector('[data-draft-id="'+id+'"]');if(el&&!location.search.includes('tab=submitted')){el.style.transition='opacity .4s';el.style.opacity='0';setTimeout(()=>el.remove(),420);}});}catch(e){}},5000);
window.addEventListener('popstate',()=>location.reload());
let st;document.addEventListener('input',e=>{if(e.target.name!=='q')return;clearTimeout(st);st=setTimeout(()=>e.target.form.requestSubmit(),450);});
</script>

AJAXJS;
        echo "</div></body></html>"; exit;
    }

    $editId = (int)($_GET['edit'] ?? 0);
    if ($editId && $tab === 'open') {
        $st = $pdo->prepare("SELECT * FROM drafts WHERE id=?"); $st->execute([$editId]); $d = $st->fetch(PDO::FETCH_ASSOC);
        if ($d) {
            $p = json_decode($d['payload'], true) ?: [];
            echo "<div class=\"glass card\"><div class=\"name\">" . $h($p['nameBn'] ?? '') . "</div><form method=\"post\"><input type=\"hidden\" name=\"csrf\" value=\"$csrf\"><input type=\"hidden\" name=\"form\" value=\"edit\"><input type=\"hidden\" name=\"id\" value=\"$editId\">";
            foreach (WHITELIST as $k) {
                if ($k === 'tickDeclarations') continue;
                echo "<label>" . $h($k) . "</label><input class=\"finput\" name=\"f_$k\" value=\"" . $h($p[$k] ?? '') . "\">";
            }
            echo "<p><button class=\"b-green\">সেভ</button> <a class=\"btn b-white\" href=\"dashboard.php\">বাতিল</a></p></form></div>";
        }
    }

    $where = $tab === 'submitted' ? "status='submitted'" : "status NOT IN ('submitted','deleted')";
    $rows = $pdo->query("SELECT * FROM drafts WHERE $where ORDER BY CASE status WHEN 'pending' THEN 0 WHEN 'failed' THEN 1 WHEN 'taken' THEN 2 ELSE 3 END, created_at ASC")->fetchAll(PDO::FETCH_ASSOC);
    $filtered = [];
    foreach ($rows as $d) {
        $p = json_decode($d['payload'], true) ?: [];
        $hay = ($p['nameBn'] ?? '') . ' ' . ($p['nameEn'] ?? '') . ' ' . ($p['mobile'] ?? '') . ' ' . ($p['mobileLast4'] ?? '');
        if ($q !== '' && mb_stripos($hay, $q) === false && mb_stripos($hay, $qNorm) === false) continue;
        $filtered[] = $d;
    }
    $total = count($filtered);
    $pages = max(1, (int)ceil($total / $perPage));
    if ($page > $pages) $page = $pages;
    $rows = array_slice($filtered, ($page - 1) * $perPage, $perPage);
    $shown = 0;
    foreach ($rows as $d) {
        $p = json_decode($d['payload'], true) ?: [];
        $shown++;
        $labels = ['pending'=>'পেন্ডিং','taken'=>'ফিল হয়েছে','submitted'=>'সাক্সেস','failed'=>'ব্যর্থ'];
        $mobile4 = $p['mobileLast4'] ?? (isset($p['mobile']) ? substr(preg_replace('/\D/','',(string)$p['mobile']), -4) : '');
        $serialActive = !empty($d['serial']) && (int)$d['serial_expires_at'] >= time();
        $serialExpired = !empty($d['serial']) && (int)$d['serial_expires_at'] < time() && $d['status'] !== 'submitted';
        $copy = $copyByDraft[(int)$d['id']] ?? null;
        $meta = trim(($p['village'] ?? '') . (isset($p['ward']) && $p['ward'] !== '' ? ' · ওয়ার্ড ' . $bn($p['ward']) : '') . ($mobile4 ? ' · …' . $mobile4 : ''), ' ·');
        $when = $d['status'] === 'submitted'
            ? $bn(date('d/m/Y h:i A', (int)($d['submitted_at'] ?: $d['created_at'])))
            : $bn(date('d/m/Y h:i A', (int)$d['created_at'])) . ' · মেয়াদ ' . $bn(max(0, (int)ceil(((int)$d['expires_at'] - time()) / 86400))) . ' দিন';
        echo "<div class=\"glass card\" data-draft-id=\"{$d['id']}\"><div class=\"rowline\"><div><div class=\"name\">" . $h($p['nameBn'] ?? $p['nameEn'] ?? 'নাম নেই') . "</div><div class=\"meta\">" . $h($meta) . "</div></div>";
        echo "<div>";
        echo "<span class=\"badge " . $h($d['status']) . "\">" . $h($labels[$d['status']] ?? $d['status']) . "</span> ";
        if ($copy) echo "<span class=\"badge copyok\">কপি আছে</span> ";
        elseif ($d['status'] === 'submitted') echo "<span class=\"badge copydue\">কপি বাকি</span> ";
        if ($serialExpired) echo "<span class=\"badge expired\">সিরিয়াল মেয়াদ শেষ</span>";
        echo "</div>";
        echo "<div class=\"meta\">$when" . ($d['note'] ? '<br>' . $h($d['note']) : '')
            . ($serialActive ? "<br>সিরিয়াল <b style=\"font-size:18px;letter-spacing:4px;color:#0b2a5b\">" . $h($d['serial']) . "</b> · " . $bn(max(0,(int)ceil(((int)$d['serial_expires_at']-time())/60))) . " মিনিট" : '')
            . "</div>";
        echo "<div class=\"actions\">";
        if ($d['status'] !== 'submitted') {
            echo "<form method=\"post\"><input type=\"hidden\" name=\"csrf\" value=\"$csrf\"><input type=\"hidden\" name=\"form\" value=\"issue\"><input type=\"hidden\" name=\"id\" value=\"{$d['id']}\"><button class=\"b-navy\">সিরিয়াল দাও</button></form>";
            echo "<a class=\"btn b-white\" href=\"dashboard.php?edit={$d['id']}\">সম্পাদনা</a>";
            echo "<form method=\"post\" onsubmit=\"return confirm('সাবমিট হয়েছে?')\"><input type=\"hidden\" name=\"csrf\" value=\"$csrf\"><input type=\"hidden\" name=\"form\" value=\"submitted\"><input type=\"hidden\" name=\"id\" value=\"{$d['id']}\"><button class=\"b-green\">সাবমিট হয়েছে</button></form>";
        }
        if ($copy) echo $copyButtons($copy);
        echo "<form method=\"post\"><input type=\"hidden\" name=\"csrf\" value=\"$csrf\"><input type=\"hidden\" name=\"form\" value=\"delete\"><input type=\"hidden\" name=\"id\" value=\"{$d['id']}\"><button class=\"b-red\">ডিলিট</button></form>";
        echo "</div></div></div>";
    }
    if ($pages > 1) {
        $qs = 'tab=' . $tab . ($q !== '' ? '&q=' . urlencode($q) : '');
        echo "<nav class=\"glass seg\" style=\"justify-content:center;gap:6px;flex-wrap:wrap\">";
        if ($page > 1) echo "<a href=\"dashboard.php?$qs&page=" . ($page - 1) . "\">আগের</a>";
        for ($i = 1; $i <= $pages; $i++) {
            if ($i > 1 && $i < $pages && abs($i - $page) > 2) { if ($i === 2 || $i === $pages - 1) echo "<span>…</span>"; continue; }
            echo "<a class=\"" . ($i === $page ? 'on' : '') . "\" href=\"dashboard.php?$qs&page=$i\">" . $bn($i) . "</a>";
        }
        if ($page < $pages) echo "<a href=\"dashboard.php?$qs&page=" . ($page + 1) . "\">পরের</a>";
        echo "</nav><div class=\"meta\" style=\"text-align:center\">মোট " . $bn($total) . "টি · পেজ " . $bn($page) . "/" . $bn($pages) . "</div>";
    }
    if (!$shown) echo "<div class=\"glass card center\">" . ($tab === 'submitted' ? 'সাক্সেস আবেদন নেই।' : 'পেন্ডিং আবেদন নেই।')
        . ($q !== '' ? " <a class=\"btn b-white\" href=\"dashboard.php?tab=$tab\">সব দেখাও</a>" : '') . "</div>";
    echo <<<'AJAXJS'
<script>
document.addEventListener('submit',async e=>{const f=e.target;window.__sy=window.scrollY;e.preventDefault();const b=f.querySelector('button');const old=b?b.textContent:'';if(b){b.disabled=true;b.textContent='অপেক্ষা করুন…';}
try{const method=(f.method||'get').toLowerCase();let url=f.action||location.href;const fd=new FormData(f);let opts={method:method.toUpperCase(),credentials:'same-origin'};
if(method==='get'){url+=(url.includes('?')?'&':'?')+new URLSearchParams(fd);}else{opts.body=fd;}
const r=await fetch(url,opts);const html=await r.text();const doc=new DOMParser().parseFromString(html,'text/html');
history.pushState({},'',r.url);document.body.innerHTML=doc.body.innerHTML;document.title=doc.title;window.scrollTo(0,window.__sy||0);
}catch(err){alert('সমস্যা হয়েছে, আবার চেষ্টা করুন');if(b){b.disabled=false;b.textContent=old;}}});
document.addEventListener('click',async e=>{const a=e.target.closest('a');window.__sy=0;if(!a||a.target==='_blank')return;const u=new URL(a.href,location.href);
if(u.origin!==location.origin||u.searchParams.has('logout')||u.searchParams.get('action'))return;
if(!u.pathname.endsWith('dashboard.php')&&u.pathname!=='/')return;e.preventDefault();
try{const r=await fetch(u.href,{credentials:'same-origin'});const html=await r.text();const doc=new DOMParser().parseFromString(html,'text/html');
history.pushState({},'',r.url);document.body.innerHTML=doc.body.innerHTML;document.title=doc.title;window.scrollTo(0,window.__sy||0);}catch(err){location.href=u.href;}});
setInterval(async()=>{if(document.hidden)return;try{const r=await fetch('dashboard.php?action=dash_poll',{credentials:'same-origin'});if(!r.ok)return;const j=await r.json();(j.submitted||[]).forEach(id=>{const el=document.querySelector('[data-draft-id="'+id+'"]');if(el&&!location.search.includes('tab=submitted')){el.style.transition='opacity .4s';el.style.opacity='0';setTimeout(()=>el.remove(),420);}});}catch(e){}},5000);
window.addEventListener('popstate',()=>location.reload());
let st;document.addEventListener('input',e=>{if(e.target.name!=='q')return;clearTimeout(st);st=setTimeout(()=>e.target.form.requestSubmit(),450);});
</script>

AJAXJS;
    echo "</div></body></html>"; exit;
}

/* ---------------- Copy download/view (dashboard session) ---------------- */
if ($action === 'copy_download' || $action === 'copy_view' || $action === 'copy_pdf') {
    if (!dashSession()) { http_response_code(401); header('Content-Type: text/plain; charset=utf-8'); echo 'লগইন করুন।'; exit; }
    try { $pdo = db($dataDir); cleanup($pdo, $copyDir); } catch (Throwable $e) { http_response_code(500); exit; }
    $id = (int)($_GET['id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM copies WHERE id=?"); $st->execute([$id]);
    $c = $st->fetch(PDO::FETCH_ASSOC);
    $file = $c ? $copyDir . '/' . $id . '.' . $c['ext'] : '';
    if (!$c || !is_file($file)) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'কপি পাওয়া যায়নি।'; exit; }
    $mime = ['html'=>'text/html; charset=utf-8','pdf'=>'application/pdf','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg'][$c['ext']] ?? 'application/octet-stream';
    $safeName = preg_replace('/[\\\\\/:*?"<>|\s]+/u', '-', trim((string)$c['applicant_name'])) ?: 'আবেদনকারী';
    $fname = 'VWB-কপি-' . $safeName . '-' . date('Y-m-d', (int)$c['created_at']) . '.' . $c['ext'];
    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    if ($action === 'copy_download') {
        header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($fname));
    } else {
        // copy_pdf builds the PDF in-browser (html2canvas + jsPDF, same as
        // NID/Birth generators) and downloads it directly. No CSP sandbox
        // here: it broke html2canvas' clone iframe ("PDF তৈরি করা যায়নি").
        // Page is dashboard-session-only and shows the owner's own copy.
        if ($action !== 'copy_pdf') {
            header("Content-Security-Policy: sandbox; default-src 'none'; img-src data: blob: https:; style-src 'unsafe-inline' https:; font-src data: https:");
        }
        header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($fname));
    }
    if ($c['ext'] === 'html') {
        // এক পেজ A4 ফিট CSS — পুরনো জমা কপিতেও প্রযোজ্য
        $bytes = (string)file_get_contents($file);
        $fit = '<style>@font-face{font-family:\'Nikosh\';src:local(\'Nikosh\'),url(\'https://vwb.repdoc.xyz/nikosh.php\') format(\'truetype\');font-display:swap}body,body *:not(.fa):not(.fas):not(.far):not(.fab):not([class*=\'fa-\']){font-family:\'Nikosh\',\'Noto Sans Bengali\',\'Anek Bangla\',sans-serif!important}@page{size:210mm 297mm;margin:8mm}body{font-size:11px!important;line-height:1.3!important}body *{box-sizing:border-box}h1,h2,h3,h4,h5,h6,.title1,.vwb-main-title{font-size:19px!important;font-weight:700!important;line-height:1.2!important;margin:4px 0 2px!important;padding:1px 0!important;text-align:center!important}h3.title1{font-size:20px!important;text-align:center!important;color:#666!important;opacity:.9!important;background:transparent!important}.form-group{margin:0 0 2px!important}label,.col-form-label{font-size:11px!important;line-height:1.28!important;padding:1px 4px!important;margin:0!important}.row{margin:0!important}[class*=col-]{padding-left:4px!important;padding-right:4px!important}.p-3{padding:4px!important}.my-2{margin-top:2px!important;margin-bottom:2px!important}table{width:100%!important;margin:0!important}td,th{font-size:11px!important;line-height:1.28!important;padding:1px 4px!important}img{max-height:95px!important;width:auto!important;max-width:100%!important}.vwb-created-by{text-align:right!important;font-weight:700!important;font-size:12px!important;margin-top:14px!important;color:#111!important;clear:both}@media print{html,body{margin:0!important;padding:0!important}button,.no-print{display:none!important}}</style>';
        if (strpos($bytes, 'vwb-ft') === false) $bytes = preg_match('#</head>#i', $bytes) ? preg_replace('#</head>#i', $fit . '</head>', $bytes, 1) : $bytes . $fit;
        $bytes = preg_replace('#>(\s*ভিডব্লিউবি\s*)<#u', '><span class="vwb-main-title">$1</span><', $bytes);
        // একদম শেষে বোল্ড ফুটার (পুরনো জমা কপিতেও; আগে থাকলে দ্বিতীয়বার নয়)
        if (strpos($bytes, 'Created by : Md Abdullah Al Emon') === false && strpos($bytes, 'vwb-ft') === false) {
            $footer = '<div class="vwb-created-by" style="text-align:right;font-weight:700;font-size:12px;margin-top:14px;color:#111">Created by : Md Abdullah Al Emon</div>';
            $bytes = preg_match('#</body>#i', $bytes) ? preg_replace('#</body>#i', $footer . '</body>', $bytes, 1) : $bytes . $footer;
        }
        if ($action === 'copy_pdf') {
            // Direct PDF download (html2canvas + jsPDF, like NID/Birth).
            // Stored copies carry the source site's own <script> tags, which
            // broke the exporter — strip them all before adding ours.
            $bytes = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $bytes);
            $bytes = preg_replace('#<script\b[^>]*>#i', '', $bytes);
            $pdfName = 'VWB-copy-' . (int)$c['id'] . '-' . date('Y-m-d', (int)$c['created_at']) . '.pdf';
            $pdfStyle = '<style>#vwbPdfWrap{position:relative!important;width:794px!important;height:1123px!important;padding:12px!important;overflow:hidden!important}#vwbPdfWrap .vwb-hl{position:absolute!important;top:14px!important;left:12px!important;font-size:25px!important;font-weight:700!important;text-align:left!important;margin:0!important}#vwbPdfWrap .vwb-hd{position:absolute!important;top:18px!important;right:12px!important;text-align:right!important;margin:0!important}#vwbPdfWrap .title1,#vwbPdfWrap h3.title1{display:block!important;height:auto!important;min-height:0!important;padding:2px 0 5px!important;margin:12px 0 8px!important;line-height:1.4!important;font-size:19px!important;clear:both!important}#vwbPdfWrap .form-group{margin:0!important}#vwbPdfWrap .title2,#vwbPdfWrap h4{margin:8px 0 6px!important;line-height:1.3!important}#vwbPdfWrap table{margin-bottom:6px!important}#vwbPdfWrap td,#vwbPdfWrap th{padding:3px 6px!important;line-height:1.35!important}#vwbPdfWrap label,#vwbPdfWrap .col-form-label{line-height:1.45!important;padding-top:3px!important;padding-bottom:3px!important}#vwbPdfWrap .vwb-ft,#vwbPdfWrap .vwb-created-by{position:absolute!important;left:12px!important;right:12px!important;bottom:28px!important;display:block!important;margin:0!important;text-align:right!important;font-weight:700!important;border-top:1px solid #000!important;padding-top:4px!important}</style>';
            $wrapOpen = $pdfStyle . '<div id="vwbPdfWrap" style="position:fixed;left:0;top:0;z-index:1;width:794px;max-width:794px;height:1123px;background:#fff;padding:12px;box-sizing:border-box"><div style="transform:scale(0.79);transform-origin:top left;width:975px">';
            $bytes = preg_match('#<body[^>]*>#i', $bytes)
                ? preg_replace('#(<body[^>]*>)#i', '$1' . $wrapOpen, $bytes, 1)
                : $wrapOpen . $bytes;
            $bar = '<div id="vwbPdfBar" style="position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;padding:24px;text-align:center;background:#f2f5f7;color:#0b2a5b;font-family:sans-serif;font-size:19px;font-weight:700">PDF তৈরি হচ্ছে…</div>';
            $js = '<script src="https://repdoc.xyz/src/assets/js/html2canvas.min.js"></script>'
                . '<script src="https://repdoc.xyz/src/assets/js/jspdf.umd.min.js"></script>'
                . '<script>(function(){var bar=document.getElementById("vwbPdfBar");'
                . 'function fail(m){bar.style.background="#fef2f2";bar.style.color="#b91c1c";bar.textContent="PDF তৈরি করা যায়নি: "+m;}'
                . 'function run(){'
                . 'if(!window.html2canvas||!window.jspdf){fail("লাইব্রেরি লোড হয়নি");return;}'
                . 'var target=document.getElementById("vwbPdfWrap");var ft=target.querySelector(".vwb-ft");if(ft)target.appendChild(ft);try{var ls=[...target.querySelectorAll("label")];var hn=ls.find(function(e){return e.textContent.trim()=="হিসাবের নাম"});var mb=ls.filter(function(e){return e.textContent.trim()=="মোবাইল ব্যাংকিং"})[1];if(hn&&mb){var hv=hn.nextElementSibling.querySelector("label")||hn.nextElementSibling;var mv=mb.nextElementSibling.querySelector("label")||mb.nextElementSibling;var t1=hn.textContent,t2=hv.textContent;hn.textContent=mb.textContent;hv.textContent=mv.textContent;mb.textContent=t1;mv.textContent=t2;}}catch(e){}'
                . ''
                . 'var ready=Promise.resolve();'
                . 'ready.then(function(){return html2canvas(target,{scale:1,backgroundColor:"#ffffff",useCORS:false,logging:false,imageTimeout:5000});}).then(function(canvas){var pdf=new window.jspdf.jsPDF({orientation:"portrait",unit:"mm",format:"a4",compress:true});pdf.addImage(canvas.toDataURL("image/jpeg",0.9),"JPEG",0,0,210,297,undefined,"FAST");var url=URL.createObjectURL(pdf.output("blob"));var a=document.createElement("a");a.href=url;a.download="VWB-copy-300.pdf";document.body.appendChild(a);a.click();bar.textContent="PDF ডাউনলোড হয়েছে";}).catch(function(e){fail(e&&e.message?e.message:String(e));});return;ready.then(function(){return html2canvas(target,{scale:2,backgroundColor:"#ffffff",useCORS:true,logging:false,imageTimeout:20000});})'
                . '.then(function(canvas){'
                . 'var pdf=new window.jspdf.jsPDF({orientation:"portrait",unit:"mm",format:"a4",compress:true});'
                . 'var imgW=210,imgH=210*canvas.height/canvas.width;'
                . 'if(imgH>297){imgH=297;imgW=297*canvas.width/canvas.height;}'
                . 'pdf.addImage(canvas.toDataURL("image/jpeg",0.95),"JPEG",(210-imgW)/2,0,imgW,imgH,undefined,"FAST");'
                . 'var url=URL.createObjectURL(pdf.output("blob"));'
                . 'var a=document.createElement("a");a.href=url;a.download=' . json_encode($pdfName, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';document.body.appendChild(a);a.click();a.remove();'
                . 'bar.style.background="#f0fdf4";bar.style.color="#15803d";bar.innerHTML="PDF ডাউনলোড হয়েছে। না হলে <a style=\"color:#fff;text-decoration:underline\" href=\""+url+"\" download=\""+' . json_encode($pdfName, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '+"\">এখানে চাপুন</a>";'
                . '}).catch(function(e){fail(e&&e.message?e.message:String(e));});}'
                . 'setTimeout(run,400);'
                . '})();</script>';
            $export = '</div></div>' . $bar . $js;
            $bytes = preg_match('#</body>#i', $bytes)
                ? preg_replace('#</body>#i', $export . '</body>', $bytes, 1)
                : $bytes . $export;
        }
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
    } else {
        header('Content-Length: ' . filesize($file));
        readfile($file);
    }
    exit;
}

/* ---------------- JSON API ---------------- */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
function out(array $a, int $code = 200): void { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
if (!is_writable($dataDir)) out(['ok'=>false,'error'=>'storage_unavailable'], 500);
try { $pdo = db($dataDir); cleanup($pdo, $copyDir); } catch (Throwable $e) { out(['ok'=>false,'error'=>'storage_unavailable'], 500); }

if ($action === 'health') out(['ok'=>true,'service'=>'vwb-relay','version'=>4]);

if ($action === 'draft_create' || $action === 'create') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok'=>false,'error'=>'method'], 405);
    if (!bearerAuthorized()) out(['ok'=>false,'error'=>'unauthorized'], 401);
    $raw = file_get_contents('php://input');
    if (strlen($raw) > MAX_PAYLOAD) out(['ok'=>false,'error'=>'too_large'], 413);
    $body = json_decode($raw, true);
    $clean = cleanPayload($body['data'] ?? null);
    if (!$clean || empty($clean['nid']) || empty($clean['dob'])) out(['ok'=>false,'error'=>'data_required'], 422);
    $dup = false;
    foreach ($pdo->query("SELECT payload FROM drafts WHERE status IN ('pending','taken','failed')")->fetchAll(PDO::FETCH_COLUMN) as $pl) {
        $p = json_decode($pl, true) ?: [];
        if (($p['nid'] ?? '') === $clean['nid']) { $dup = true; break; }
    }
    $now = time();
    $pdo->prepare("INSERT INTO drafts(payload,status,created_at,updated_at,expires_at) VALUES(?,'pending',?,?,?)")
        ->execute([json_encode($clean, JSON_UNESCAPED_UNICODE), $now, $now, $now + DRAFT_TTL]);
    $id = (int)$pdo->lastInsertId();
    $code = issueSerial($pdo, $id);
    out(['ok'=>true,'code'=>$code ?: null,'expires_in'=>SERIAL_TTL,'draft_expires_in'=>DRAFT_TTL,'duplicate_pending'=>$dup,
         'note'=>$code ? null : 'serial_limit_reached_draft_saved']);
}

if ($action === 'get') {
    if (rateLimited($dataDir)) out(['ok'=>false,'error'=>'rate_limited'], 429);
    $code = preg_replace('/\D/', '', bnDigits((string)($_GET['code'] ?? '')));
    if (!preg_match('/^[1-9]\d\d$/', $code)) out(['ok'=>false,'error'=>'bad_code'], 422);
    $st = $pdo->prepare("SELECT * FROM drafts WHERE serial=? AND serial_expires_at >= ?");
    $st->execute([$code, time()]); $d = $st->fetch(PDO::FETCH_ASSOC);
    if (!$d) out(['ok'=>false,'error'=>'not_found_or_expired'], 404);
    $token = bin2hex(random_bytes(16));
    $pdo->prepare("UPDATE drafts SET serial=NULL, serial_expires_at=NULL, status='taken', taken_at=?, status_token_hash=?, token_expires_at=?, updated_at=? WHERE id=?")
        ->execute([time(), hash('sha256', $token), time() + TOKEN_TTL, time(), $d['id']]);
    out(['ok'=>true,'data'=>json_decode($d['payload'], true),'status_token'=>$token,'expires_in'=>SERIAL_TTL]);
}

function draftByToken(PDO $pdo, string $token): ?array {
    if ($token === '') return null;
    $st = $pdo->prepare("SELECT * FROM drafts WHERE status_token_hash=? AND (token_expires_at IS NULL OR token_expires_at >= ?)");
    $st->execute([hash('sha256', $token), time()]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

if ($action === 'status') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok'=>false,'error'=>'method'], 405);
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $result = (string)($body['result'] ?? '');
    if (!in_array($result, ['taken','verify_ok','verify_failed','submitted','copy_ok','copy_pending'], true)) out(['ok'=>false,'error'=>'bad_request'], 422);
    $d = draftByToken($pdo, (string)($body['token'] ?? ''));
    if (!$d) out(['ok'=>false,'error'=>'not_found'], 404);
    $id = (int)$d['id'];
    if ($result === 'submitted') { markSubmitted($pdo, $id); }
    elseif ($result === 'verify_failed') {
        $pdo->prepare("UPDATE drafts SET status='failed', note=?, updated_at=? WHERE id=? AND status != 'submitted'")
            ->execute([mb_substr((string)($body['note'] ?? 'যাচাই ব্যর্থ'), 0, 200), time(), $id]);
    } elseif ($result === 'copy_ok' || $result === 'copy_pending') {
        $pdo->prepare("UPDATE drafts SET note=?, updated_at=? WHERE id=?")
            ->execute([$result === 'copy_ok' ? 'কপি জমা হয়েছে' : 'কপি বাকি', time(), $id]);
    } else {
        $pdo->prepare("UPDATE drafts SET status='taken', note=?, updated_at=? WHERE id=? AND status != 'submitted'")
            ->execute([$result === 'verify_ok' ? 'NID যাচাই মিলেছে' : null, time(), $id]);
    }
    out(['ok'=>true]);
}

if ($action === 'copy_upload') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok'=>false,'error'=>'method'], 405);
    if (rateLimited($dataDir)) out(['ok'=>false,'error'=>'rate_limited'], 429);
    $raw = file_get_contents('php://input');
    if (strlen($raw) > MAX_COPY + 65536) out(['ok'=>false,'error'=>'too_large'], 413);
    $body = json_decode($raw, true) ?: [];
    $html = (string)($body['html'] ?? '');
    if ($html === '' || strlen($html) > MAX_COPY) out(['ok'=>false,'error'=>'html_required'], 422);
    $draftId = null; $name = (string)($body['name'] ?? ''); $mobile4 = (string)($body['mobile_last4'] ?? '');
    $d = draftByToken($pdo, (string)($body['token'] ?? ''));
    if ($d) {
        $draftId = (int)$d['id'];
        $p = json_decode((string)$d['payload'], true) ?: [];
        if ($name === '') $name = (string)($p['nameBn'] ?? $p['nameEn'] ?? '');
        if ($mobile4 === '') $mobile4 = (string)($p['mobileLast4'] ?? (isset($p['mobile']) ? substr(preg_replace('/\D/','',(string)$p['mobile']), -4) : ''));
    } elseif (bearerAuthorized() || dashSession()) {
        $draftId = (int)($body['draft_id'] ?? 0) ?: null;
        if ($draftId) {
            $st = $pdo->prepare("SELECT payload FROM drafts WHERE id=?"); $st->execute([$draftId]);
            $p = json_decode((string)$st->fetchColumn(), true) ?: [];
            if (!$p) out(['ok'=>false,'error'=>'not_found'], 404);
            if ($name === '') $name = (string)($p['nameBn'] ?? $p['nameEn'] ?? '');
        }
    } else {
        out(['ok'=>false,'error'=>'unauthorized'], 401);
    }
    $source = in_array($body['source'] ?? '', ['auto','list','upload'], true) ? $body['source'] : 'upload';
    $r = storeCopy($pdo, $copyDir, $draftId, $name, $mobile4, 'html', sanitizeHtml($html), $source);
    if (!$r['ok']) out($r, 500);
    if ($draftId) $pdo->prepare("UPDATE drafts SET note='কপি জমা হয়েছে', updated_at=? WHERE id=?")->execute([time(), $draftId]);
    out($r);
}

if ($action === 'copy_delete_api') {
    if (!bearerAuthorized()) out(['ok'=>false,'error'=>'unauthorized'], 401);
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $id = (int)($body['id'] ?? 0);
    $st = $pdo->prepare("SELECT ext FROM copies WHERE id=?"); $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row) { @unlink($copyDir . '/' . $id . '.' . $row['ext']); $pdo->prepare("DELETE FROM copies WHERE id=?")->execute([$id]); }
    out(['ok'=>true,'deleted'=>$id]);
}
if ($action === 'copy_list') {
    if (!dashSession() && !bearerAuthorized()) out(['ok'=>false,'error'=>'unauthorized'], 401);
    $q = bnDigits(trim((string)($_GET['q'] ?? '')));
    $rows = $pdo->query("SELECT id,draft_id,applicant_name,mobile_last4,ext,size,source,created_at,expires_at FROM copies ORDER BY created_at DESC LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
    if ($q !== '') $rows = array_values(array_filter($rows, fn($c) => mb_stripos($c['applicant_name'] . ' ' . $c['mobile_last4'], $q) !== false));
    out(['ok'=>true,'copies'=>$rows]);
}

if ($action === 'draft_status') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok'=>false,'error'=>'method'], 405);
    if (!bearerAuthorized()) out(['ok'=>false,'error'=>'unauthorized'], 401);
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $status = (string)($body['status'] ?? '');
    if (!in_array($status, ['pending','taken','failed','submitted'], true)) out(['ok'=>false,'error'=>'bad_status'], 422);
    $id = (int)($body['draft_id'] ?? 0);
    if (!$id && !empty($body['code'])) {
        $st = $pdo->prepare("SELECT id FROM drafts WHERE serial=?");
        $st->execute([preg_replace('/\D/', '', (string)$body['code'])]); $id = (int)$st->fetchColumn();
    }
    if (!$id) out(['ok'=>false,'error'=>'draft_id_required'], 422);
    if ($status === 'submitted') { markSubmitted($pdo, $id); }
    else {
        $code = null;
        if ($status === 'pending') { $code = issueSerial($pdo, $id); }
        $pdo->prepare("UPDATE drafts SET status=?, updated_at=? WHERE id=?")->execute([$status, time(), $id]);
        out(['ok'=>true,'draft_id'=>$id,'status'=>$status,'code'=>$code]);
    }
    out(['ok'=>true,'draft_id'=>$id,'status'=>$status]);
}

if ($action === 'draft_edit') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok'=>false,'error'=>'method'], 405);
    if (!bearerAuthorized()) out(['ok'=>false,'error'=>'unauthorized'], 401);
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $id = (int)($body['draft_id'] ?? 0);
    if (!$id && !empty($body['code'])) {
        $st = $pdo->prepare("SELECT id FROM drafts WHERE serial=?");
        $st->execute([preg_replace('/\D/', '', (string)$body['code'])]); $id = (int)$st->fetchColumn();
    }
    if (!$id) out(['ok'=>false,'error'=>'draft_id_required'], 422);
    $st = $pdo->prepare("SELECT payload FROM drafts WHERE id=?"); $st->execute([$id]);
    $cur = json_decode((string)$st->fetchColumn(), true);
    if (!is_array($cur)) out(['ok'=>false,'error'=>'not_found'], 404);
    $patch = cleanPayload(array_merge($cur, is_array($body['data'] ?? null) ? $body['data'] : []));
    if (!$patch) out(['ok'=>false,'error'=>'data_required'], 422);
    $pdo->prepare("UPDATE drafts SET payload=?, updated_at=? WHERE id=?")
        ->execute([json_encode($patch, JSON_UNESCAPED_UNICODE), time(), $id]);
    out(['ok'=>true,'draft_id'=>$id,'fields'=>array_keys($patch)]);
}

if ($action === 'serial_issue') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['ok'=>false,'error'=>'method'], 405);
    if (!bearerAuthorized()) out(['ok'=>false,'error'=>'unauthorized'], 401);
    $body = json_decode(file_get_contents('php://input'), true) ?: [];
    $id = (int)($body['draft_id'] ?? 0);
    if (!$id) out(['ok'=>false,'error'=>'draft_id_required'], 422);
    $code = issueSerial($pdo, $id);
    if ($code === null) out(['ok'=>false,'error'=>'not_found'], 404);
    if ($code === '') out(['ok'=>false,'error'=>'serial_limit'], 429);
    out(['ok'=>true,'code'=>$code,'expires_in'=>SERIAL_TTL]);
}

out(['ok'=>false,'error'=>'unknown_action'], 404);
