<?php
declare(strict_types=1);

/**
 * Repdoc — self-hosted math captcha image.
 *
 * Renders a one-digit +/- one-digit question as a dot-matrix PNG in the
 * style of the BDRIS e-verify captcha (blue dotted digits, noisy speckled
 * background). The answer is stored in the shared repdoc session
 * (repdoc_sid) and checked by repdoc_math_captcha_verify() in
 * src/bootstrap.php. Standalone on purpose: it mirrors repdoc_session()'s
 * cookie setup instead of loading the full bootstrap for an image. It
 * MUST also pin the shared session store (src/session_store.php) —
 * without that, this script starts a rival session in the vhost's
 * default save path and its Set-Cookie overwrites the login session,
 * breaking CSRF/captcha checks on the login form (2026-12-06 bug).
 */

$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$host = (string) preg_replace('/:\d+$/', '', $host);
$domain = ($host === 'repdoc.xyz' || str_ends_with($host, '.repdoc.xyz')) ? '.repdoc.xyz' : '';
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');
@ini_set('session.cookie_httponly', '1');
@ini_set('session.cookie_samesite', 'Lax');
@ini_set('session.cookie_secure', $https ? '1' : '0');
@ini_set('session.use_strict_mode', '1');
@ini_set('session.use_only_cookies', '1');
@ini_set('session.sid_length', '48');
@ini_set('session.sid_bits_per_character', '6');
require_once dirname(__DIR__) . '/src/session_store.php';
repdoc_session_store_init();
if (!headers_sent()) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => $domain,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $https,
    ]);
    session_name('repdoc_sid');
}
@session_start();

$a = random_int(1, 9);
$b = random_int(1, 9);
$plus = random_int(0, 1) === 1;
if (!$plus && $b > $a) {
    $t = $a; $a = $b; $b = $t;
}
$_SESSION['repdoc_math_captcha'] = [
    'ans' => $plus ? $a + $b : $a - $b,
    'exp' => time() + 1800,
];
$text = $a . ($plus ? '+' : '-') . $b . '=?';

// Draw the text small with GD's built-in bitmap font, tilt it a touch,
// then re-draw it as a grid of blue dots (dot-matrix look).
$font = 5;
$tw = imagefontwidth($font) * strlen($text);
$th = imagefontheight($font);
$small = imagecreatetruecolor($tw + 8, $th + 8);
$sw0 = imagecolorallocate($small, 255, 255, 255);
imagefill($small, 0, 0, $sw0);
$ink = imagecolorallocate($small, 0, 0, 0);
imagestring($small, $font, 4, 4, $text, $ink);
$small = imagerotate($small, random_int(-3, 3), $sw0);
$sw = imagesx($small);
$sh = imagesy($small);

$step = 5;
$pad = 14;
$ow = $sw * $step + $pad * 2;
$oh = $sh * $step + $pad * 2;
$img = imagecreatetruecolor($ow, $oh);
$white = imagecolorallocate($img, 255, 255, 255);
imagefill($img, 0, 0, $white);

// Faint dotted background grid, like the reference image.
$grid = imagecolorallocate($img, 205, 205, 215);
for ($gx = 3; $gx < $ow; $gx += 7) {
    for ($gy = 3; $gy < $oh; $gy += 7) {
        if (random_int(0, 3) === 0) {
            imagefilledellipse($img, $gx, $gy, 2, 2, $grid);
        }
    }
}

// Dot-matrix digits in blue.
$blue = imagecolorallocate($img, 25, 25, 205);
for ($x = 0; $x < $sw; $x++) {
    for ($y = 0; $y < $sh; $y++) {
        $px = imagecolorat($small, $x, $y);
        if ((($px >> 16) & 0xFF) + (($px >> 8) & 0xFF) + ($px & 0xFF) < 380) {
            imagefilledellipse(
                $img,
                $pad + $x * $step + random_int(0, 1),
                $pad + $y * $step + random_int(0, 1),
                4,
                4,
                $blue
            );
        }
    }
}

// Random noise speckles over everything.
$noiseCols = [
    imagecolorallocate($img, 90, 90, 220),
    imagecolorallocate($img, 150, 150, 230),
    imagecolorallocate($img, 180, 180, 190),
];
for ($i = 0; $i < 260; $i++) {
    $c = $noiseCols[random_int(0, 2)];
    imagefilledellipse($img, random_int(0, $ow - 1), random_int(0, $oh - 1), random_int(1, 3), random_int(1, 3), $c);
}

header('Content-Type: image/png');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
imagepng($img);
imagedestroy($img);
imagedestroy($small);
