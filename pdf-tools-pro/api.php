<?php
declare(strict_types=1);
/** PDF Tools Pro proxy — subscriber-only, server-side to Stirling. */
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/subscription.php';

header('Content-Type: application/json; charset=utf-8');
function jerr(int $code, string $msg): void { http_response_code($code); echo json_encode(['ok'=>false,'error'=>$msg], JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jerr(405, 'শুধু POST');
$user = current_user();
if (!$user) jerr(401, 'লগইন করুন');
if (!is_admin() && !user_has_active_subscription((int)$user['id'])) jerr(403, 'এই টুল শুধু সাবস্ক্রাইবারদের জন্য');
if (!csrf_verify_request()) { csrf_fail_json(); }

$tools = [
 'merge' => ['/api/v1/general/merge-pdfs', 'merged.pdf'],
 'split' => ['/api/v1/general/split-pages', 'split.zip'],
 'compress' => ['/api/v1/misc/compress-pdf', 'compressed.pdf'],
 'pdf-img' => ['/api/v1/convert/pdf/img', 'images.zip'],
 'img-pdf' => ['/api/v1/convert/img/pdf', 'converted.pdf'],
 'pdf-word' => ['/api/v1/convert/pdf/word', 'converted.docx'],
 'password' => ['/api/v1/security/add-password', 'protected.pdf'],
 'unlock' => ['/api/v1/security/remove-password', 'unlocked.pdf'],
 'watermark' => ['/api/v1/security/add-watermark', 'watermarked.pdf'],
 'page-numbers' => ['/api/v1/misc/add-page-numbers', 'numbered.pdf'],
 'rotate' => ['/api/v1/general/rotate-pdf', 'rotated.pdf'],
 'ocr' => ['/api/v1/misc/ocr-pdf', 'ocr.pdf'],
];
$tool = (string)($_GET['tool'] ?? '');
if (!isset($tools[$tool])) jerr(400, 'অজানা টুল');
if (empty($_FILES['fileInput'])) jerr(400, 'ফাইল দিন');

$files = [];
$f = $_FILES['fileInput'];
$names = is_array($f['name']) ? $f['name'] : [$f['name']];
$total = 0;
foreach ($names as $i => $name) {
    $tmp = is_array($f['tmp_name']) ? $f['tmp_name'][$i] : $f['tmp_name'];
    $err = is_array($f['error']) ? $f['error'][$i] : $f['error'];
    $size = is_array($f['size']) ? (int)$f['size'][$i] : (int)$f['size'];
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) jerr(400, 'ফাইল আপলোড ব্যর্থ');
    $total += $size;
    if ($size > 50*1024*1024) jerr(413, 'ফাইল সর্বোচ্চ ৫০ MB');
    $files[] = [$tmp, basename((string)$name), mime_content_type($tmp) ?: 'application/octet-stream'];
}

// Rate limit 30/hr (admin unlimited) + log
$db = repdoc_db();
if ($db && !is_admin()) {
    try {
        $st = $db->prepare("SELECT COUNT(*) FROM pdf_pro_usage WHERE user_id=? AND created_at > datetime('now','-1 hour')");
        // MySQL datetime() differs; fallback below
        $st->execute([(int)$user['id']]);
        if ((int)$st->fetchColumn() >= 30) jerr(429, 'ঘণ্টায় সর্বোচ্চ ৩০টা — কিছুক্ষণ পরে চেষ্টা করুন');
    } catch (Throwable $e) {
        try {
            $st = $db->prepare("SELECT COUNT(*) FROM pdf_pro_usage WHERE user_id=? AND created_at > NOW() - INTERVAL 1 HOUR");
            $st->execute([(int)$user['id']]);
            if ((int)$st->fetchColumn() >= 30) jerr(429, 'ঘণ্টায় সর্বোচ্চ ৩০টা — কিছুক্ষণ পরে চেষ্টা করুন');
        } catch (Throwable $e2) {}
    }
}

// Config override love/pdf-pro-config.php
$cfg = ['base'=>'https://pdf-tools-9590.bdix1.flynode.io','user'=>'admin','pass'=>'stirlingnew'];
$cfgFile = REPDOC_LOVE . '/pdf-pro-config.php';
if (is_file($cfgFile)) { $c = require $cfgFile; if (is_array($c)) $cfg = array_merge($cfg, $c); }

// Login upstream (cache token in session)
$token = $_SESSION['pdf_pro_token'] ?? '';
$login = function() use ($cfg) {
    $ch = curl_init($cfg['base'] . '/api/v1/auth/login');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true, CURLOPT_TIMEOUT=>30,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json'],
        CURLOPT_POSTFIELDS=>json_encode(['username'=>$cfg['user'],'password'=>$cfg['pass']])]);
    $r = curl_exec($ch); curl_close($ch);
    $d = json_decode((string)$r, true);
    return $d['session']['access_token'] ?? '';
};
if (!$token) { $token = $login(); $_SESSION['pdf_pro_token'] = $token; }
if (!$token) jerr(502, 'সার্ভার ব্যস্ত — আবার চেষ্টা করুন');

$post = [];
foreach ($files as $i => [$tmp,$name,$mime]) {
    $key = count($files) > 1 ? "fileInput[$i]" : 'fileInput';
    $post[$key] = new CURLFile($tmp, $mime, $name);
}
// Tool params (whitelist)
$params = [
 'split' => ['pageNumbers' => preg_match('/^[0-9,\- ]+$/',(string)($_POST['pageNumbers']??''))?trim($_POST['pageNumbers']):'all'],
 'compress' => ['optimizeLevel' => in_array($_POST['optimizeLevel']??'',['1','3','5'],true)?$_POST['optimizeLevel']:'3'],
 'pdf-img' => ['imageFormat' => in_array($_POST['imageFormat']??'',['png','jpg'],true)?$_POST['imageFormat']:'png', 'singleOrMultiple' => 'multiple', 'pageNumbers' => 'all', 'colorType' => 'color', 'dpi' => in_array($_POST['dpi']??'',['72','150','300'],true)?$_POST['dpi']:'150'],
 'img-pdf' => ['fitOption' => 'fitPageToImage', 'colorType' => 'color', 'autoRotate' => 'true'],
 'pdf-word' => ['outputFormat' => 'docx'],
 'password' => ['password' => $_POST['password'] ?? '', 'ownerPassword' => $_POST['password'] ?? '', 'keyLength' => '256', 'canPrint' => 'true'],
 'unlock' => ['password' => $_POST['password'] ?? ''],
 'watermark' => ['watermarkType' => 'text', 'watermarkText' => trim((string)($_POST['watermarkText'] ?? '')), 'fontSize' => '30', 'rotation' => '0', 'opacity' => '0.5', 'widthSpacer' => '50', 'heightSpacer' => '50', 'alphabet' => 'roman'],
 'page-numbers' => ['pageNumbers' => 'all', 'pagesToNumber' => 'all', 'startingNumber' => '1', 'position' => in_array($_POST['position']??'',['1','2','3','4','5','6'],true)?$_POST['position']:'6', 'fontSize' => '12', 'fontType' => 'Times', 'fontColor' => '#000000', 'customText' => '{n}'],
 'rotate' => ['angle' => $_POST['angle'] ?? '90'],
 'ocr' => ['languages' => in_array($_POST['languages']??'',['ben','eng','ben+eng'],true)?$_POST['languages']:'ben+eng', 'ocrType' => 'force-ocr', 'ocrRenderType' => 'sandwich'],
 'merge' => ['sortType' => 'orderProvided', 'removeCertSign' => 'false'],
];
foreach (($params[$tool] ?? []) as $k=>$v) $post[$k] = (string)$v;

$call = function($token) use ($cfg,$tools,$tool,$post) {
    $ch = curl_init($cfg['base'] . $tools[$tool][0]);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true, CURLOPT_TIMEOUT=>120,
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token], CURLOPT_POSTFIELDS=>$post]);
    $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); $ct = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    return [$code,$ct,$r];
};
[$code,$ct,$body] = $call($token);
if ($code === 401) { $token = $login(); $_SESSION['pdf_pro_token']=$token; [$code,$ct,$body] = $call($token); }
if ($code < 200 || $code >= 300 || $body === false || $body === '') jerr(502, 'প্রসেস করা যায়নি — ফাইল ঠিক আছে কিনা দেখুন');

if ($db) { try { $db->prepare("INSERT INTO pdf_pro_usage (user_id,tool,file_size,created_at) VALUES (?,?,?,?)")
    ->execute([(int)$user['id'],$tool,$total,date('Y-m-d H:i:s')]); } catch (Throwable $e) {} }

header_remove('Content-Type');
header('Content-Type: ' . ($ct ?: 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . $tools[$tool][1] . '"');
header('Content-Length: ' . strlen($body));
echo $body;
