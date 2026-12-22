<?php
declare(strict_types=1);

/**
 * TEMPORARY admin-only read endpoint (owner approved 2026-12-22).
 * Returns Jahid's (user_id 8) server drafts — only draft id, form
 * kind, title/name, office, ward, village, post office, postcode
 * and timestamps, so the মোস্তাকিম হোসেন application's ward/village
 * fill can be checked. NO NID, mobile, DOB, parent details,
 * attachments or tokens. Read-only. REMOVE after the check.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_admin();
require_once dirname(__DIR__) . '/src/claude_draft.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$db = repdoc_db();
if (!$db instanceof PDO) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'db unavailable'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $st = $db->prepare(
        'SELECT id, form_kind, title, office, payload, created_at, updated_at
           FROM bdris_drafts
          WHERE user_id = 8
          ORDER BY updated_at DESC, id DESC
          LIMIT 50'
    );
    $st->execute();
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Reverse map: ward select id -> ward number, per office.
    $wardNoById = [];
    if (function_exists('md_sonatola_offices')) {
        foreach (md_sonatola_offices() as $officeId => $wards) {
            foreach ((array) $wards as $no => $wid) {
                $wardNoById[(int) $officeId][(int) $wid] = (int) $no;
            }
        }
    }

    $pick = static function (array $f, array $keys): string {
        foreach ($keys as $k) {
            $v = trim((string) ($f[$k] ?? ''));
            if ($v !== '') {
                return $v;
            }
        }
        return '';
    };

    $drafts = [];
    foreach ($rows as $r) {
        $f = json_decode((string) ($r['payload'] ?? ''), true);
        $f = is_array($f) ? $f : [];
        $officeId = (int) $pick($f, ['officeSelect', 'office']);
        $wardId = (int) $pick($f, ['birthPlaceWardInPaurasavaOrUnion', 'birthPlaceWard', 'permAddrWardInPaurasavaOrUnion', 'prsntAddrWardInPaurasavaOrUnion']);
        $drafts[] = [
            'draft_id' => (int) $r['id'],
            'form_kind' => (string) $r['form_kind'],
            'title' => (string) $r['title'],
            'name_bn' => $pick($f, ['nameBn', 'personNameBn', 'applicantNameBn']),
            'office' => (string) $r['office'],
            'office_id' => $officeId,
            'ward_id' => $wardId,
            'ward_no' => $wardNoById[$officeId][$wardId] ?? null,
            'village_bn' => $pick($f, ['manualVillageBn', 'addrVillageBn', 'birthPlaceVillageBn', 'birthPlaceVilAreaTownBn']),
            'village_en' => $pick($f, ['manualVillageEn', 'addrVillageEn', 'birthPlaceVillageEn', 'birthPlaceVilAreaTownEn']),
            'voter_area_id' => $pick($f, ['voterArea', 'birthPlaceVillage']),
            'post_bn' => $pick($f, ['manualPostBn', 'addrPostBn']),
            'post_en' => $pick($f, ['manualPostEn', 'addrPostEn']),
            'post_code' => $pick($f, ['addrPostCode']),
            'village_unmatched' => $pick($f, ['claudeVillageUnmatched']),
            'created_at' => (string) ($r['created_at'] ?? ''),
            'updated_at' => (string) ($r['updated_at'] ?? ''),
        ];
    }

    echo json_encode([
        'ok' => true,
        'user_id' => 8,
        'total_drafts' => count($drafts),
        'drafts' => $drafts,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'query failed'], JSON_UNESCAPED_UNICODE);
}
