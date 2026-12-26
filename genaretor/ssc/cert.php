<?php
declare(strict_types=1);

/**
 * SSC certificate renderer (Rajshahi board layout from the owner's script).
 * GD renders the certificate over the background image at 3398px wide
 * (~325dpi at print size), then a minimal one-page PDF (A4 landscape,
 * certificate 266.56 x 200mm centred, 5mm safety margin) wraps the JPEG.
 * Coordinates mirror output.php of the original script: design width
 * 1700 units, every value below is in those units.
 */

function ssc_num_words(int $number): string
{
    $units = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    if ($number < 20) {
        return $units[$number];
    }
    if ($number < 100) {
        return $tens[intdiv($number, 10)] . ($number % 10 ? ' ' . $units[$number % 10] : '');
    }
    if ($number < 1000) {
        return $units[intdiv($number, 100)] . ' Hundred' . ($number % 100 ? ' and ' . ssc_num_words($number % 100) : '');
    }
    return ssc_num_words(intdiv($number, 1000)) . ' Thousand' . ($number % 1000 ? ' ' . ssc_num_words($number % 1000) : '');
}

function ssc_dob_words(string $dobRaw): string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dobRaw, $m)) {
        return '';
    }
    $ordinals = [1 => 'First', 2 => 'Second', 3 => 'Third', 4 => 'Fourth', 5 => 'Fifth', 6 => 'Sixth', 7 => 'Seventh', 8 => 'Eighth', 9 => 'Ninth', 10 => 'Tenth', 11 => 'Eleventh', 12 => 'Twelfth', 13 => 'Thirteenth', 14 => 'Fourteenth', 15 => 'Fifteenth', 16 => 'Sixteenth', 17 => 'Seventeenth', 18 => 'Eighteenth', 19 => 'Nineteenth', 20 => 'Twentieth', 21 => 'Twenty First', 22 => 'Twenty Second', 23 => 'Twenty Third', 24 => 'Twenty Fourth', 25 => 'Twenty Fifth', 26 => 'Twenty Sixth', 27 => 'Twenty Seventh', 28 => 'Twenty Eighth', 29 => 'Twenty Ninth', 30 => 'Thirtieth', 31 => 'Thirty First'];
    $months = [1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'];
    $day = (int) $m[3];
    $month = (int) $m[2];
    if (!isset($ordinals[$day], $months[$month])) {
        return '';
    }
    return $ordinals[$day] . ' ' . $months[$month] . ' ' . ssc_num_words((int) $m[1]);
}

/** Render certificate JPEG bytes from locked result fields + manual fields. */
function ssc_render_jpeg(array $f): string
{
    if (!function_exists('imagecreatefromjpeg') || !function_exists('imagettftext')) {
        throw new RuntimeException('সার্ভারে ছবি তৈরির সুবিধা (GD) পাওয়া যাচ্ছে না।');
    }
    $dir = __DIR__ . '/assets';
    $im = imagecreatefromjpeg($dir . '/bg.jpg');
    if ($im === false) {
        throw new RuntimeException('সার্টিফিকেটের ব্যাকগ্রাউন্ড ছবি লোড করা যায়নি।');
    }
    $W = imagesx($im);
    $u = $W / 1700.0;
    $ink = imagecolorallocate($im, 0x1a, 0x12, 0x08);
    $fonts = [
        'cloister' => $dir . '/fonts/CloisterBlack.ttf',
        'vivace'   => $dir . '/fonts/vivace.otf',
        'lino'     => $dir . '/fonts/LinoScript.ttf',
        'serif'    => $dir . '/fonts/NotoSerif-Regular.ttf',
        'serifb'   => $dir . '/fonts/NotoSerif-Bold.ttf',
    ];

    // Draw text: $x/$top/$size in design units; $align left|center.
    $draw = function (string $text, string $font, float $size, float $x, float $top, string $align = 'left', float $tracking = 0) use ($im, $ink, $fonts, $u, $W): float {
        if ($text === '') {
            return 0.0;
        }
        $px = $size * $u * 0.75; // GD points vs CSS px in the original layout
        $baseline = ($top + $size * 0.82) * $u;
        $bbox = imagettfbbox($px, 0, $fonts[$font], $text);
        $width = ($bbox[2] - $bbox[0]) + $tracking * $u * max(0, mb_strlen($text) - 1);
        $startX = $align === 'center' ? ($W - $width) / 2 - $bbox[0] : $x * $u - $bbox[0];
        if ($tracking > 0) {
            $cx = $startX;
            foreach (mb_str_split($text) as $ch) {
                imagettftext($im, $px, 0, (int) round($cx), (int) round($baseline), $ink, $fonts[$font], $ch);
                $cb = imagettfbbox($px, 0, $fonts[$font], $ch);
                $cx += ($cb[2] - $cb[0]) + $tracking * $u;
            }
        } else {
            // Slight double-strike mimics the original text-stroke weight.
            imagettftext($im, $px, 0, (int) round($startX), (int) round($baseline), $ink, $fonts[$font], $text);
            imagettftext($im, $px, 0, (int) round($startX) + 1, (int) round($baseline), $ink, $fonts[$font], $text);
        }
        return $width / $u;
    };
    $dots = function (float $x1, float $x2, float $top) use ($im, $ink, $u): void {
        $y = (int) round($top * $u);
        $r = max(2, (int) round(1.35 * $u));
        for ($x = $x1; $x <= $x2; $x += 6.75) {
            imagefilledellipse($im, (int) round($x * $u), $y, $r * 2, $r * 2, $ink);
        }
    };

    $year = (string) ($f['exam_year'] ?? '');
    $parents = trim((string) ($f['fathers_name'] ?? ''));
    $mother = trim((string) ($f['mothers_name'] ?? ''));
    if ($parents !== '' && $mother !== '') {
        $parents .= ' and ' . $mother;
    } elseif ($parents === '') {
        $parents = $mother;
    }
    $dob = ssc_dob_words((string) ($f['dob'] ?? ''));

    // Header
    $draw('Board of Intermediate and Secondary Education Rajshahi', 'cloister', 60, 0, 100, 'center');
    $draw('Bangladesh', 'cloister', 60, 0, 154, 'center');

    // Left meta (origin x=148)
    $dots(148 + 171, 148 + 343, 225);
    $draw('RBCC Serial No.', 'serif', 25, 148, 208.4);
    $draw((string) ($f['rbcc'] ?? ''), 'vivace', 37.8, 148 + 183, 191.6);
    $draw('Serial No. RB19-', 'serifb', 26, 148 + 9.1, 248.6);
    $draw((string) ($f['serial'] ?? ''), 'serifb', 25.7, 148 + 241, 249.6, 'left', 5.65);

    // Right meta (origin x=1047, width 506)
    $dots(1047 + 92, 1047 + 506, 238);
    $dots(1047 + 174, 1047 + 506, 277);
    $dots(1047 + 73, 1047 + 506, 316);
    $draw('Roll No.', 'serif', 27.2, 1047, 220.2);
    $draw((string) ($f['roll'] ?? ''), 'vivace', 39.1, 1047 + 189, 204.2);
    $draw('Registration No.', 'serif', 27.2, 1047, 259.2);
    $draw((string) ($f['registration'] ?? ''), 'vivace', 37.2, 1047 + 191.9, 243);
    $draw('Centre', 'serif', 27.2, 1047, 298.4);
    $draw((string) ($f['center'] ?? ''), 'vivace', 41, 1047 + 189, 277);

    // Title + body
    $draw('Secondary School Certificate Examination - ' . $year, 'cloister', 44.4, 0, 405, 'center');
    $draw('This is to certify that', 'cloister', 35.3, 0, 491, 'center');
    $draw((string) ($f['name'] ?? ''), 'vivace', 46.1, 0, 539, 'center');
    $draw('son/daughter of', 'cloister', 35.7, 0, 592, 'center');
    $draw($parents, 'vivace', 45.7, 0, 636, 'center');
    $draw('of', 'cloister', 36, 0, 682, 'center');
    $draw((string) ($f['school'] ?? ''), 'vivace', 45.4, 0, 724, 'center');
    $draw('duly passed the Secondary School Certificate Examination in', 'cloister', 36.5, 0, 774, 'center');
    $draw((string) ($f['group'] ?? ''), 'vivace', 45, 0, 819, 'center');

    // Held line with GPA inline: measure parts, centre the whole line.
    $heldA = 'held in the month of February-March, ' . $year . ' securing GPA ';
    $gpa = (string) ($f['gpa'] ?? '');
    $heldB = ' in the scale of 5.00 .';
    $measure = function (string $text, string $font, float $size) use ($fonts, $u): float {
        $b = imagettfbbox($size * $u * 0.75, 0, $fonts[$font], $text);
        return ($b[2] - $b[0]) / $u;
    };
    $wA = $measure($heldA, 'cloister', 36);
    $wG = $measure($gpa, 'vivace', 52) + 47; // padding 33 + 14 from original
    $wB = $measure($heldB, 'cloister', 36);
    $startX = (1700 - ($wA + $wG + $wB)) / 2 + 27;
    $draw($heldA, 'cloister', 36, $startX, 859);
    $draw($gpa, 'vivace', 52, $startX + $wA + 33, 859 - 13);
    $dots($startX + $wA + 2, $startX + $wA + $wG - 2, 859 + 40);
    $draw($heldB, 'cloister', 36, $startX + $wA + $wG, 859);

    $draw('The date of his/her birth is', 'cloister', 34.8, 0, 925, 'center');
    $draw($dob !== '' ? $dob . '.' : '', 'vivace', 46, 0, 963, 'center');
    $draw('Date of passing: Rajshahi, May 31, ' . $year . '.', 'lino', 46.7, 217, 1099);

    ob_start();
    imagejpeg($im, null, 86);
    $jpeg = (string) ob_get_clean();
    imagedestroy($im);
    if ($jpeg === '') {
        throw new RuntimeException('সার্টিফিকেটের ছবি তৈরি করা যায়নি।');
    }
    return $jpeg;
}

/** Wrap JPEG bytes in a one-page A4-landscape PDF. */
function ssc_pdf_wrap(string $jpeg, int $imgW, int $imgH): string
{
    // A4 landscape in points; certificate 266.56 x 200mm centred.
    $pageW = 841.89;
    $pageH = 595.28;
    $certW = 266.56 / 25.4 * 72;
    $certH = 200 / 25.4 * 72;
    $x = ($pageW - $certW) / 2;
    $y = ($pageH - $certH) / 2;
    $content = sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Im0 Do Q\n", $certW, $certH, $x, $y);

    $objects = [];
    $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
    $objects[] = sprintf(
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /XObject << /Im0 4 0 R >> >> /Contents 5 0 R >>',
        $pageW,
        $pageH
    );
    $objects[] = sprintf(
        "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
        $imgW,
        $imgH,
        strlen($jpeg),
        $jpeg
    );
    $objects[] = sprintf("<< /Length %d >>\nstream\n%sendstream", strlen($content), $content);

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [];
    foreach ($objects as $i => $body) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n" . $body . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= 'xref' . "\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $off) {
        $pdf .= sprintf("%010d 00000 n \n", $off);
    }
    $pdf .= 'trailer' . "\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
    return $pdf;
}

/** Full pipeline: fields -> PDF bytes. */
function ssc_certificate_pdf(array $fields): string
{
    $jpeg = ssc_render_jpeg($fields);
    $size = getimagesizefromstring($jpeg);
    if ($size === false) {
        throw new RuntimeException('সার্টিফিকেটের ছবি যাচাই করা যায়নি।');
    }
    return ssc_pdf_wrap($jpeg, (int) $size[0], (int) $size[1]);
}
