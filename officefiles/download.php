<?php
declare(strict_types=1);

/**
 * Repdoc — officefiles download endpoint.
 *
 * Free ad-gated file serve for Word / Excel / PowerPoint packs
 * (owner decision, 2026-11-24): anyone may download after a 15-second
 * ad gate, at most 5 files a day; subscribers and admins skip the gate.
 * See src/downloadgate.php. Direct folder URLs still work on hosts
 * without .htaccess protection, so this proxy is the enforced path
 * linked from the UI.
 *
 * Usage: download.php?type=word&file=example.docx
 */

require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/downloadgate.php';

// This endpoint serves files, not a page: keep it — and the ad-gate
// token variants of its URL — out of search indexes.
header('X-Robots-Tag: noindex, nofollow');

$ALLOWED = [
    'word'  => ['doc', 'docx', 'rtf', 'odt', 'zip'],
    'excel' => ['xls', 'xlsx', 'csv', 'zip'],
    'ppt'   => ['ppt', 'pptx', 'zip'],
];

$type = strtolower((string) ($_GET['type'] ?? ''));
$file = (string) ($_GET['file'] ?? '');

if (!isset($ALLOWED[$type])) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>ফাইল পাওয়া যায়নি</title>'
        . '<p style="font:16px/1.7 system-ui,sans-serif;max-width:520px;margin:80px auto;text-align:center">'
        . 'ভুল ফরম্যাট। <a href="' . e(repdoc_url('officefiles/')) . '">ফিরে যান</a></p>';
    exit;
}

// Block traversal: only a plain basename is accepted.
$base = basename($file);
if ($base === '' || $base !== $file || str_contains($base, "\0")) {
    http_response_code(400);
    exit;
}

$ext = strtolower((string) pathinfo($base, PATHINFO_EXTENSION));
if (!in_array($ext, $ALLOWED[$type], true)) {
    http_response_code(404);
    exit;
}

$path = __DIR__ . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR . $base;
$real = realpath($path);
$root = realpath(__DIR__ . DIRECTORY_SEPARATOR . $type);
if ($real === false || $root === false || !str_starts_with($real, $root) || !is_file($real)) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>ফাইল পাওয়া যায়নি</title>'
        . '<p style="font:16px/1.7 system-ui,sans-serif;max-width:520px;margin:80px auto;text-align:center">'
        . 'ফাইল পাওয়া যায়নি। <a href="' . e(repdoc_url('officefiles/')) . '">ফিরে যান</a></p>';
    exit;
}

// Ad gate: subscribers/admins serve instantly; everyone else passes
// the 15-second gate and the daily free cap (src/downloadgate.php).
$gateStatus = repdoc_download_gate_status('officefiles:' . $type . ':' . $base);
if ($gateStatus === 'gate') {
    $self = repdoc_url('officefiles/download.php') . '?' . http_build_query(['type' => $type, 'file' => $base]);
    // Rich gate page (2026-12-06 redesign): Bengali title, topic art,
    // size and same-topic files for the ready state.
    $gateOpts = ['size' => (int) filesize($real)];
    require_once __DIR__ . '/../src/templates.php';
    require_once __DIR__ . '/../src/officefiles_topics.php';
    $allFiles = repdoc_template_files(['word', 'excel', 'ppt']);
    $curFile = null;
    foreach ($allFiles as $f) {
        if ((string) ($f['type'] ?? '') === $type && (string) ($f['name'] ?? '') === $base) {
            $curFile = $f;
            break;
        }
    }
    if ($curFile !== null) {
        $bnSize = static function (int $b): string {
            $s = $b >= 1048576
                ? number_format($b / 1048576, 1) . ' MB'
                : number_format($b / 1024, 1) . ' KB';
            return strtr($s, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
        };
        $curText = (string) ($curFile['title'] ?? '') . ' ' . (string) ($curFile['description'] ?? '');
        $topic = repdoc_office_topic($base, $curText);
        $gateOpts['title'] = (string) ($curFile['title'] ?? '');
        // Same display rule as the library cards: no Bengali title →
        // the Bengali description becomes the heading.
        if (!preg_match('/[\x{0980}-\x{09FF}]/u', $gateOpts['title']) && trim((string) ($curFile['description'] ?? '')) !== '') {
            $gateOpts['title'] = (string) $curFile['description'];
        }
        $gateOpts['img'] = repdoc_office_topic_img($topic);
        $rel = [];
        foreach ($allFiles as $f) {
            if ((string) ($f['name'] ?? '') === $base) continue;
            $fText = (string) ($f['title'] ?? '') . ' ' . (string) ($f['description'] ?? '');
            if (repdoc_office_topic((string) $f['name'], $fText) !== $topic) continue;
            $relTitle = (string) (($f['title'] ?? '') !== '' ? $f['title'] : $f['name']);
            if (!preg_match('/[\x{0980}-\x{09FF}]/u', $relTitle) && trim((string) ($f['description'] ?? '')) !== '') {
                $relTitle = (string) $f['description'];
            }
            $rel[] = [
                'title'      => $relTitle,
                'size_label' => $bnSize((int) ($f['size'] ?? 0)),
                'img'        => repdoc_office_topic_img($topic),
                'url'        => repdoc_url('officefiles/download.php') . '?type=' . rawurlencode((string) $f['type']) . '&file=' . rawurlencode((string) $f['name']),
            ];
            if (count($rel) >= 4) break;
        }
        $gateOpts['related'] = $rel;
    }
    repdoc_download_gate_render('officefiles:' . $type . ':' . $base, $base, $self, repdoc_url('officefiles/'), $gateOpts);
} elseif ($gateStatus === 'limit') {
    repdoc_download_limit_render(repdoc_url('officefiles/'));
}

$user = current_user();
if ($user !== null) {
    log_usage((int) $user['id'], 'officefiles', 'ok', $type . ':' . $base);
}

$mime = [
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'rtf'  => 'application/rtf',
    'odt'  => 'application/vnd.oasis.opendocument.text',
    'xls'  => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'csv'  => 'text/csv',
    'ppt'  => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'zip'  => 'application/zip',
][$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($real));
header('Content-Disposition: attachment; filename="' . addcslashes($base, '"\\') . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, must-revalidate');

readfile($real);
exit;
