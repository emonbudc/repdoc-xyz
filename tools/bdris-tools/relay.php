<?php
declare(strict_types=1);

/**
 * BDRIS photo relay — web endpoints (Phase 2, step 2ka).
 *
 * Deliberately does NOT load guard.php: the phone page is reached by
 * scanning a QR code on a phone that is NOT logged in. Its only
 * credential is the relay token itself (64-hex, single use, 10-minute
 * life, SHA-256 hash stored server-side — see src/photo_relay.php).
 *
 * Paths:
 *   POST ?action=create   logged-in browser session (same access rule
 *                         as the BDRIS tools) → mints a token + QR SVG.
 *   GET  ?t=<token>       the phone page: attachment name only, camera
 *                         / gallery buttons, in-browser compression.
 *   POST ?action=upload   multipart {token, file} → stores the photo
 *                         under love/relay/ and marks the token
 *                         received. The laptop form then polls
 *                         form.php?action=relay_poll, which uploads
 *                         the photo to BDRIS under the laptop's own
 *                         BDRIS session. The phone never sees BDRIS
 *                         or any applicant data.
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__, 2));
}
require_once REPDOC_ROOT . '/src/bootstrap.php';
require_once REPDOC_ROOT . '/src/bdris_tools.php';
require_once REPDOC_ROOT . '/src/photo_relay.php';

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

function relay_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function relay_h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function relay_ip(): string
{
    if (function_exists('repdoc_request_ip')) {
        return (string) repdoc_request_ip();
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

function relay_limit(string $bucket, string $subject, int $max, int $window): bool
{
    if (!function_exists('repdoc_rate_limit')) {
        return true;
    }
    try {
        $r = repdoc_rate_limit($bucket, $subject, $max, $window);
        return !empty($r['ok']);
    } catch (Throwable $e) {
        return true;
    }
}

function relay_base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'repdoc.xyz');
    $path = (string) ($_SERVER['SCRIPT_NAME'] ?? '/tools/bdris-tools/relay.php');
    return ($https ? 'https' : 'http') . '://' . $host . $path;
}

/** Generic phone-side message page — never leaks why beyond the basics. */
function relay_message_page(string $title, string $body, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    echo '<!doctype html><html lang="bn"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . relay_h($title) . '</title>'
        . '<link rel="preconnect" href="https://fonts.googleapis.com">'
        . '<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&display=swap" rel="stylesheet">'
        . '<style>body{margin:0;font-family:\'Anek Bangla\',system-ui,sans-serif;background:#f3f7f4;color:#132a20;display:grid;place-items:center;min-height:100vh;padding:20px;box-sizing:border-box}'
        . '.box{background:#fff;border:1px solid #e2eae5;border-radius:15px;box-shadow:0 18px 40px -24px rgba(16,42,34,.18);max-width:420px;width:100%;padding:28px 24px;text-align:center}'
        . 'h1{font-size:20px;margin:0 0 10px}p{margin:0;color:#344940;line-height:1.6}</style></head><body>'
        . '<div class="box"><h1>' . relay_h($title) . '</h1><p>' . relay_h($body) . '</p></div>'
        . '</body></html>';
    exit;
}

$relayAction = isset($_GET['action']) ? trim((string) $_GET['action']) : '';

/* ── Create (logged-in laptop/desktop browser) ───────────────────── */
if ($relayAction === 'create') {
    if (!is_logged_in() || !(is_admin() || has_birth_search_access())) {
        relay_json(['ok' => false, 'message' => 'অনুমতি নেই — আগে লগইন করুন'], 403);
    }
    if (!pr_enabled()) {
        relay_json(['ok' => false, 'message' => 'ফোন থেকে ছবি নেওয়ার সুবিধাটি এখন বন্ধ আছে'], 403);
    }
    $u = current_user();
    $uid = $u ? (int) ($u['id'] ?? 0) : 0;
    if (!relay_limit('relay_create', 'u' . $uid . '|' . relay_ip(), 10, 600)) {
        relay_json(['ok' => false, 'message' => 'অনেকবার চেষ্টা হয়েছে — কিছুক্ষণ পরে আবার চেষ্টা করুন'], 429);
    }
    $ct = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    $in = [];
    if (str_contains($ct, 'application/json')) {
        $j = json_decode((string) file_get_contents('php://input'), true);
        $in = is_array($j) ? $j : [];
    } else {
        $in = $_POST;
    }
    $type = (int) ($in['type'] ?? 0);
    $typeName = trim((string) ($in['typeName'] ?? ''));
    if ($type <= 0) {
        relay_json(['ok' => false, 'message' => 'আগে সংযুক্তির ধরন নির্বাচন করুন'], 422);
    }
    // The relay is bound to the birth form's BDRIS state (ff_sid),
    // which the form page stored in this very session.
    $sid = (string) ($_SESSION['ff_sid'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $sid)) {
        relay_json(['ok' => false, 'message' => 'ফর্মের পেজটি একবার রিফ্রেশ করে আবার চেষ্টা করুন'], 422);
    }
    $made = pr_create($uid, 'birth', $sid, $type, $typeName !== '' ? $typeName : ('সংযুক্তি #' . $type));
    if ($made === null) {
        relay_json(['ok' => false, 'message' => 'QR কোড তৈরি করা যায়নি — আবার চেষ্টা করুন'], 500);
    }
    $url = relay_base_url() . '?t=' . $made['raw'];
    relay_json([
        'ok' => true,
        'token' => $made['raw'],
        'url' => $url,
        'qr_svg' => pr_qr_svg($url),
        'attachment_name' => (string) ($made['row']['attachment_name'] ?? ''),
        'expires_at' => (string) ($made['row']['expires_at'] ?? ''),
        'ttl' => 600,
    ]);
}

/* ── Upload (phone, token-authenticated) ─────────────────────────── */
if ($relayAction === 'upload') {
    if (!relay_limit('relay_upload', relay_ip(), 30, 600)) {
        relay_json(['ok' => false, 'message' => 'অনেকবার চেষ্টা হয়েছে — কিছুক্ষণ পরে আবার চেষ্টা করুন'], 429);
    }
    $token = trim((string) ($_POST['token'] ?? ''));
    $row = pr_find($token);
    if ($row === null) {
        relay_json(['ok' => false, 'message' => 'লিংকটি সঠিক নয়'], 404);
    }
    if ((string) $row['status'] === 'received') {
        relay_json(['ok' => false, 'message' => 'এই লিংকে ইতিমধ্যে ছবি পাঠানো হয়েছে'], 409);
    }
    if ((string) $row['status'] !== 'pending' || pr_is_expired($row)) {
        pr_mark_expired((int) $row['id']);
        relay_json(['ok' => false, 'message' => 'লিংকটির মেয়াদ শেষ হয়ে গেছে — ল্যাপটপ থেকে নতুন QR কোড নিন'], 410);
    }
    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
        relay_json(['ok' => false, 'message' => 'ছবি নির্বাচন করুন'], 422);
    }
    $f = $_FILES['file'];
    if ((int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        relay_json(['ok' => false, 'message' => 'ছবি আপলোডে সমস্যা হয়েছে'], 422);
    }
    $tmp = (string) ($f['tmp_name'] ?? '');
    $size = (int) ($f['size'] ?? 0);
    $cap = pr_upload_cap();
    if ($size <= 0 || $size > $cap) {
        relay_json(['ok' => false, 'message' => 'ছবির আকার বেশি বড় — ছোট করে আবার চেষ্টা করুন'], 422);
    }
    $mime = '';
    if (function_exists('mime_content_type')) {
        $mime = (string) @mime_content_type($tmp);
    }
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? '';
    if ($ext === '') {
        relay_json(['ok' => false, 'message' => 'শুধু JPG বা PNG ছবি দিন'], 422);
    }
    $dir = pr_dir();
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $dir . $name;
    if (!@move_uploaded_file($tmp, $dest)) {
        relay_json(['ok' => false, 'message' => 'ছবি সংরক্ষণ করা যায়নি — আবার চেষ্টা করুন'], 500);
    }
    @chmod($dest, 0600);
    if (!pr_mark_received((int) $row['id'], $dest)) {
        @unlink($dest);
        relay_json(['ok' => false, 'message' => 'এই লিংকটি আর ব্যবহার করা যাচ্ছে না'], 409);
    }
    relay_json(['ok' => true, 'message' => 'ছবি পাঠানো হয়েছে']);
}

/* ── Phone page (token in the query string) ──────────────────────── */
if (isset($_GET['t'])) {
    pr_cleanup();
    $token = trim((string) $_GET['t']);
    $row = pr_find($token);
    if ($row === null) {
        relay_message_page('লিংকটি ব্যবহার করা যাচ্ছে না', 'লিংকটি সঠিক নয় অথবা এর মেয়াদ শেষ হয়ে গেছে। ল্যাপটপ থেকে নতুন QR কোড স্ক্যান করুন।', 404);
    }
    $status = (string) $row['status'];
    if ($status === 'received') {
        relay_message_page('ছবি পাঠানো হয়েছে', 'আপনার ছবিটি পাঠানো হয়েছে। এই পেজটি বন্ধ করতে পারেন।');
    }
    if ($status === 'consumed') {
        relay_message_page('ছবি গৃহীত হয়েছে', 'আপনার ছবিটি আবেদনে যুক্ত হয়েছে। এই পেজটি বন্ধ করতে পারেন।');
    }
    if ($status !== 'pending' || pr_is_expired($row)) {
        pr_mark_expired((int) $row['id']);
        relay_message_page('লিংকটির মেয়াদ শেষ', 'এই QR কোডটির মেয়াদ শেষ হয়ে গেছে। ল্যাপটপ থেকে নতুন QR কোড স্ক্যান করুন।', 410);
    }
    $attachName = (string) ($row['attachment_name'] ?? '');
    $capMb = rtrim(rtrim(number_format(pr_upload_cap() / 1048576, 1, '.', ''), '0'), '.');
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    ?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0c4a35">
<title>ছবি পাঠান — Repdoc</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--ink:#132a20;--muted:#63766c;--line:#e2eae5;--paper:#f3f7f4;--card:#fff;--brand:#0f5e43;--brand-deep:#0a4230;--danger:#b42318;--ok:#0d7a4c}
*{box-sizing:border-box}
body{margin:0;font-family:'Anek Bangla',system-ui,sans-serif;background:var(--paper);color:var(--ink);line-height:1.55}
.wrap{width:min(480px,calc(100% - 32px));margin:0 auto;padding:26px 0 44px}
.top{background:linear-gradient(115deg,#082d21,#0c4a35 45%,#116b4c);color:#fff;border-radius:15px;padding:18px 20px;margin-bottom:16px}
.top strong{display:block;font-size:19px;line-height:1.3}
.top small{display:block;margin-top:3px;color:rgba(255,255,255,.7);font-size:13px}
.card{background:var(--card);border:1px solid var(--line);border-radius:15px;padding:20px;box-shadow:0 2px 8px -2px rgba(16,42,34,.06)}
.attach{font-size:17px;font-weight:700;margin:0 0 4px}
.hint{color:var(--muted);font-size:13.5px;margin:0 0 16px}
.btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;border:0;border-radius:10px;padding:14px 16px;font:inherit;font-weight:600;font-size:16px;cursor:pointer;margin-top:10px}
.btn-main{background:var(--brand);color:#fff}
.btn-main:active{background:var(--brand-deep)}
.btn-ghost{background:#fff;color:var(--brand);border:1px solid var(--brand)}
.btn[disabled]{opacity:.55;cursor:wait}
.preview{display:none;margin-top:16px;text-align:center}
.preview img{max-width:100%;max-height:300px;border-radius:10px;border:1px solid var(--line)}
.preview .meta{color:var(--muted);font-size:13px;margin-top:6px}
.status{display:none;margin-top:16px;border-radius:10px;padding:12px 14px;font-size:15px}
.status.ok{display:block;background:#edf9f2;color:var(--ok)}
.status.bad{display:block;background:#fdf0ef;color:var(--danger)}
.bar{display:none;height:8px;background:var(--line);border-radius:99px;overflow:hidden;margin-top:14px}
.bar i{display:block;height:100%;width:0;background:var(--brand);transition:width .15s}
</style>
</head>
<body>
<div class="wrap">
  <div class="top"><strong>ছবি পাঠান</strong><small>Repdoc BDRIS Tools — ফোন থেকে সংযুক্তি</small></div>
  <div class="card">
    <p class="attach"><?php echo relay_h($attachName); ?></p>
    <p class="hint">এই সংযুক্তির জন্য একটি ছবি তুলুন বা গ্যালারি থেকে বেছে নিন। JPG বা PNG, সর্বোচ্চ <?php echo relay_h($capMb); ?> মেগাবাইট। ছবি পাঠালেই এই লিংকটি শেষ হয়ে যাবে।</p>
    <label class="btn btn-main" for="camInput">📷 ক্যামেরা দিয়ে ছবি তুলুন</label>
    <label class="btn btn-ghost" for="galInput">🖼️ গ্যালারি থেকে বেছে নিন</label>
    <input type="file" id="camInput" accept="image/*" capture="environment" hidden>
    <input type="file" id="galInput" accept="image/*" hidden>
    <div class="preview" id="preview"><img id="previewImg" alt="নির্বাচিত ছবি"><div class="meta" id="previewMeta"></div></div>
    <div class="bar" id="bar"><i id="barFill"></i></div>
    <button type="button" class="btn btn-main" id="sendBtn" disabled>ছবি পাঠান</button>
    <div class="status" id="status" role="status" aria-live="polite"></div>
  </div>
</div>
<script>
(function(){
var TOKEN=<?php echo json_encode($token, JSON_UNESCAPED_SLASHES); ?>;
var picked=null;
var cam=document.getElementById('camInput'),gal=document.getElementById('galInput');
var sendBtn=document.getElementById('sendBtn'),statusEl=document.getElementById('status');
var preview=document.getElementById('preview'),previewImg=document.getElementById('previewImg'),previewMeta=document.getElementById('previewMeta');
var bar=document.getElementById('bar'),barFill=document.getElementById('barFill');
function showStatus(msg,ok){statusEl.textContent=msg;statusEl.className='status '+(ok?'ok':'bad')}
function onPick(input){
  var f=input.files&&input.files[0];
  input.value='';
  if(!f)return;
  picked=f;
  previewImg.src=URL.createObjectURL(f);
  previewMeta.textContent=f.name+' · '+Math.max(1,Math.round(f.size/1024))+' KB';
  preview.style.display='block';
  sendBtn.disabled=false;
  statusEl.className='status';statusEl.textContent='';
}
cam.addEventListener('change',function(){onPick(cam)});
gal.addEventListener('change',function(){onPick(gal)});
function compress(file){
  // Shrink to ~2000px JPEG in the browser, honouring EXIF orientation
  // where the platform supports it; fall back to the original file.
  return new Promise(function(resolve){
    if(!('createImageBitmap' in window)){resolve(file);return}
    var opts={};
    try{opts={imageOrientation:'from-image'}}catch(e){}
    createImageBitmap(file,opts).then(function(bmp){
      var scale=Math.min(1,2000/Math.max(bmp.width,bmp.height));
      if(scale>=1&&(file.type==='image/jpeg'||file.type==='image/png')&&file.size<=2*1024*1024){resolve(file);return}
      var w=Math.max(1,Math.round(bmp.width*scale)),h=Math.max(1,Math.round(bmp.height*scale));
      var c=document.createElement('canvas');c.width=w;c.height=h;
      var ctx=c.getContext('2d');ctx.drawImage(bmp,0,0,w,h);
      if(bmp.close)bmp.close();
      c.toBlob(function(b){resolve(b||file)},'image/jpeg',0.85);
    }).catch(function(){
      // Older browsers: <img> honours EXIF orientation when drawing.
      var url=URL.createObjectURL(file);
      var img=new Image();
      img.onload=function(){
        try{
          var scale=Math.min(1,2000/Math.max(img.naturalWidth,img.naturalHeight));
          var w=Math.max(1,Math.round(img.naturalWidth*scale)),h=Math.max(1,Math.round(img.naturalHeight*scale));
          var c=document.createElement('canvas');c.width=w;c.height=h;
          c.getContext('2d').drawImage(img,0,0,w,h);
          URL.revokeObjectURL(url);
          c.toBlob(function(b){resolve(b||file)},'image/jpeg',0.85);
        }catch(e){URL.revokeObjectURL(url);resolve(file)}
      };
      img.onerror=function(){URL.revokeObjectURL(url);resolve(file)};
      img.src=url;
    });
  });
}
sendBtn.addEventListener('click',function(){
  if(!picked)return;
  sendBtn.disabled=true;sendBtn.textContent='পাঠানো হচ্ছে…';
  bar.style.display='block';
  compress(picked).then(function(blob){
    var fd=new FormData();
    fd.append('token',TOKEN);
    var name=(blob&&blob.type==='image/png')?'photo.png':'photo.jpg';
    fd.append('file',blob,name);
    var xhr=new XMLHttpRequest();
    xhr.open('POST','relay.php?action=upload');
    xhr.setRequestHeader('Accept','application/json');
    xhr.upload.onprogress=function(e){if(e.lengthComputable)barFill.style.width=Math.round(e.loaded/e.total*100)+'%'};
    xhr.onload=function(){
      var j=null;try{j=JSON.parse(xhr.responseText)}catch(e){}
      if(xhr.status>=200&&xhr.status<300&&j&&j.ok){
        barFill.style.width='100%';
        showStatus('ছবি পাঠানো হয়েছে — এই পেজটি বন্ধ করতে পারেন।',true);
        sendBtn.textContent='পাঠানো হয়েছে ✓';
      }else{
        showStatus((j&&j.message)||'ছবি পাঠানো যায়নি — আবার চেষ্টা করুন',false);
        sendBtn.disabled=false;sendBtn.textContent='আবার চেষ্টা করুন';
      }
    };
    xhr.onerror=function(){showStatus('নেটওয়ার্ক সমস্যা হয়েছে — আবার চেষ্টা করুন',false);sendBtn.disabled=false;sendBtn.textContent='আবার চেষ্টা করুন'};
    xhr.send(fd);
  });
});
})();
</script>
</body>
</html>
    <?php
    exit;
}

relay_message_page('লিংকটি ব্যবহার করা যাচ্ছে না', 'লিংকটি সঠিক নয় অথবা এর মেয়াদ শেষ হয়ে গেছে। ল্যাপটপ থেকে নতুন QR কোড স্ক্যান করুন।', 404);
