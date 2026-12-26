<?php
declare(strict_types=1);

/**
 * Repdoc — BDRIS Tools server drafts (owner decision 2026-12-12).
 *
 * The browser (localStorage) draft on the birth form stays as it is;
 * this adds a server-side copy so work survives reloads/devices and
 * several applications can be kept side by side:
 *
 *   - birth + correction combined: UNLIMITED drafts per user
 *     (owner order 2026-12-14, was max 50).
 *   - a draft expires 3 days (72 hours) after its creation
 *     (created_at) (owner order 2026-12-25, was 24 hours);
 *     expired rows are removed opportunistically on list/save.
 *   - the form's "ব্রাউজার খসড়া মুছুন" only clears the local copy;
 *     server drafts are deleted ONLY from drafts.php — the single
 *     exception is a successful submit, which removes its own draft.
 *   - a draft belongs to its user only; admins see nobody else's.
 *
 * Storage: bdris_drafts on the central DB (repdoc_db(), MySQL live /
 * SQLite fallback, dual-dialect like src/photo_relay.php). Tests may
 * inject a PDO through $GLOBALS['BD_PDO'].
 */

if (!defined('BD_DRAFT_LIMIT')) {
    define('BD_DRAFT_LIMIT', 0); // 0 = unlimited
}
if (!defined('BD_DRAFT_MAX_PAYLOAD')) {
    define('BD_DRAFT_MAX_PAYLOAD', 16384);
}
if (!defined('BD_DRAFT_TTL_HOURS')) {
    define('BD_DRAFT_TTL_HOURS', 72); // 3 days from creation
}

if (!function_exists('bd_db')) {
    function bd_db(): ?PDO
    {
        if (isset($GLOBALS['BD_PDO']) && $GLOBALS['BD_PDO'] instanceof PDO) {
            bd_db_ensure($GLOBALS['BD_PDO']);
            return $GLOBALS['BD_PDO'];
        }
        static $pdo = null;
        static $resolved = false;
        if ($resolved) {
            return $pdo;
        }
        $resolved = true;
        try {
            if (function_exists('repdoc_db')) {
                $db = repdoc_db();
                if ($db instanceof PDO) {
                    bd_db_ensure($db);
                    $pdo = $db;
                }
            }
        } catch (Throwable $e) {
            $pdo = null;
        }
        return $pdo;
    }
}

if (!function_exists('bd_db_ensure')) {
    /** Create the bdris_drafts table + indexes when missing (idempotent). */
    function bd_db_ensure(PDO $db): void
    {
        static $done = [];
        $oid = spl_object_id($db);
        if (!empty($done[$oid])) {
            return;
        }
        $done[$oid] = true;
        try {
            $mysql = ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
            $id = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
            $text = $mysql ? 'VARCHAR(255)' : 'TEXT';
            $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
            $db->exec("CREATE TABLE IF NOT EXISTS bdris_drafts (
                id $id,
                user_id INT NOT NULL DEFAULT 0,
                form_kind VARCHAR(16) NOT NULL DEFAULT 'birth',
                title $text NOT NULL DEFAULT '',
                dob VARCHAR(16) NOT NULL DEFAULT '',
                office $text NOT NULL DEFAULT '',
                payload TEXT NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            )$suffix");
            foreach ([
                'CREATE INDEX bd_user_updated ON bdris_drafts (user_id, updated_at)',
            ] as $sql) {
                try {
                    $db->exec($sql);
                } catch (Throwable $e) {
                    // Duplicate index — fine.
                }
            }
        } catch (Throwable $e) {
            // Drafts stay unavailable; callers surface a plain error.
        }
    }
}

if (!function_exists('bd_bn')) {
    /** English digits → Bangla digits. */
    function bd_bn($v): string
    {
        return strtr((string) $v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (!function_exists('bd_cutoff')) {
    /** Drafts created before this moment are expired (3 days). */
    function bd_cutoff(?int $now = null): string
    {
        return date('Y-m-d H:i:s', strtotime('-' . BD_DRAFT_TTL_HOURS . ' hours', $now ?? time()));
    }
}

if (!function_exists('bd_cleanup')) {
    /** Opportunistic expiry sweep; never throws. */
    function bd_cleanup(?PDO $db = null): void
    {
        try {
            $db = $db ?? bd_db();
            if (!$db instanceof PDO) {
                return;
            }
            // Expired drafts take their Muse files/links with them.
            if (function_exists('md_delete_draft_assets')) {
                $q = $db->prepare('SELECT id FROM bdris_drafts WHERE COALESCE(created_at, updated_at) IS NOT NULL AND COALESCE(created_at, updated_at) < ?');
                $q->execute([bd_cutoff()]);
                foreach ($q->fetchAll(PDO::FETCH_COLUMN) ?: [] as $expiredId) {
                    md_delete_draft_assets((int) $expiredId);
                }
            }
            $st = $db->prepare('DELETE FROM bdris_drafts WHERE COALESCE(created_at, updated_at) IS NOT NULL AND COALESCE(created_at, updated_at) < ?');
            $st->execute([bd_cutoff()]);
        } catch (Throwable $e) {
        }
    }
}

if (!function_exists('bd_field_whitelist')) {
    /** Fields a draft of each kind may carry (everything else is dropped). */
    function bd_field_whitelist(string $kind): array
    {
        if ($kind === 'nid') {
            return [
                'name_bn', 'name_en', 'nid', 'pin', 'dob', 'blood',
                'relation', 'relation_name', 'mother',
                'birth', 'card_date', 'address',
            ];
        }
        if ($kind === 'correction') {
            return [
                'brn', 'dob', 'recordNameBn',
                'correctedNameBn', 'correctedNameEn', 'correctedDob', 'correctedGender',
                'correctedFatherBn', 'correctedFatherEn', 'correctedMotherBn', 'correctedMotherEn',
                'correctedThChild', 'correctedNationality', 'correctedNid', 'correctedPassport',
                'correctedFatherNationality', 'correctedMotherNationality', 'correctionDetails',
                'relation', 'office', 'phone', 'email', 'applicantNid', 'attachmentType',
                'addrVillageBn', 'addrVillageEn', 'addrPostBn', 'addrPostEn', 'addrPostCode',
                'birthPlaceCorrection', 'birthPlaceWard', 'birthPlaceVillage',
                'birthPlaceVillageBn', 'birthPlaceVillageEn',
                'permPresentCorrection', 'permWard', 'permVillage', 'permVillageBn', 'permVillageEn',
                // Muse correction marker + village note (form
                // diff-filters corrected fields, then autosave
                // drops these — not form fields).
                'claudeCorrection', 'claudeVillageUnmatched',
            ];
        }
        return [
            'personFirstBn', 'personLastBn', 'personFirstEn', 'personLastEn', 'dob', 'gender',
            'thChild', 'nid', 'fatherUbrn', 'fatherDob', 'fatherNameBn', 'fatherNameEn',
            'motherUbrn', 'motherDob', 'motherNameBn', 'motherNameEn', 'officeSelect',
            'birthPlaceWardInPaurasavaOrUnion', 'voterArea',
            'birthPlaceVilAreaTownBn', 'birthPlaceVilAreaTownEn',
            'manualVillageBn', 'manualVillageEn', 'manualPostBn', 'manualPostEn', 'phone',
            // One-shot Muse village note (form toasts it, then its
            // own autosave drops it — not a form field).
            'claudeVillageUnmatched',
        ];
    }
}

if (!function_exists('bd_sanitize_fields')) {
    /**
     * Whitelist + size-cap a posted field map. Returns null when the
     * encoded payload exceeds the cap.
     */
    function bd_sanitize_fields(string $kind, $fields): ?array
    {
        if (!is_array($fields)) {
            return null;
        }
        $allow = array_flip(bd_field_whitelist($kind));
        $out = [];
        foreach ($fields as $k => $v) {
            $k = (string) $k;
            $ok = isset($allow[$k])
                || ($kind === 'correction' && str_starts_with($k, 'reason_') && strlen($k) <= 64);
            if (!$ok || is_array($v) || is_object($v)) {
                continue;
            }
            $out[$k] = mb_substr(trim((string) $v), 0, 500);
        }
        $json = json_encode($out, JSON_UNESCAPED_UNICODE);
        if ($json === false || strlen($json) > BD_DRAFT_MAX_PAYLOAD) {
            return null;
        }
        return $out;
    }
}

if (!function_exists('bd_meta')) {
    /** Public shape of one draft row (no payload unless asked). */
    function bd_meta(array $row, bool $withPayload = false): array
    {
        $updated = strtotime((string) ($row['updated_at'] ?? '')) ?: 0;
        $created = strtotime((string) ($row['created_at'] ?? '')) ?: $updated;
        $expires = $created > 0 ? strtotime('+' . BD_DRAFT_TTL_HOURS . ' hours', $created) : 0;
        $daysLeft = $expires > 0 ? (int) ceil(($expires - time()) / 86400) : 0;
        $hoursLeft = $expires > 0 ? (int) ceil(($expires - time()) / 3600) : 0;
        $m = [
            'id' => (int) ($row['id'] ?? 0),
            'kind' => (string) ($row['form_kind'] ?? 'birth'),
            'title' => (string) ($row['title'] ?? ''),
            'dob' => (string) ($row['dob'] ?? ''),
            'office' => (string) ($row['office'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
            'updated_ts' => $updated,
            'days_left' => max(0, $daysLeft),
            'hours_left' => max(0, $hoursLeft),
            'warn' => $hoursLeft <= 6,
        ];
        if ($withPayload) {
            $p = json_decode((string) ($row['payload'] ?? ''), true);
            $m['fields'] = is_array($p) ? $p : [];
        }
        return $m;
    }
}

if (!function_exists('bd_count')) {
    function bd_count(int $userId): int
    {
        try {
            $db = bd_db();
            if (!$db instanceof PDO || $userId <= 0) {
                return 0;
            }
            bd_cleanup($db);
            $st = $db->prepare('SELECT COUNT(*) FROM bdris_drafts WHERE user_id = ?');
            $st->execute([$userId]);
            return (int) $st->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('bd_list')) {
    /** Own drafts, newest first. $kind '' = both kinds. */
    function bd_list(int $userId, string $kind = ''): array
    {
        try {
            $db = bd_db();
            if (!$db instanceof PDO || $userId <= 0) {
                return [];
            }
            bd_cleanup($db);
            $sql = 'SELECT * FROM bdris_drafts WHERE user_id = ?';
            $args = [$userId];
            if ($kind === 'birth' || $kind === 'correction' || $kind === 'nid') {
                $sql .= ' AND form_kind = ?';
                $args[] = $kind;
            }
            $sql .= ' ORDER BY updated_at DESC, id DESC';
            $st = $db->prepare($sql);
            $st->execute($args);
            $out = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $out[] = bd_meta($row);
            }
            return $out;
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('bd_get')) {
    /** One own draft with payload, or null (also for other users' ids). */
    function bd_get(int $userId, int $id): ?array
    {
        try {
            $db = bd_db();
            if (!$db instanceof PDO || $userId <= 0 || $id <= 0) {
                return null;
            }
            bd_cleanup($db);
            $st = $db->prepare('SELECT * FROM bdris_drafts WHERE id = ? AND user_id = ? LIMIT 1');
            $st->execute([$id, $userId]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            return is_array($row) ? bd_meta($row, true) : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('bd_save')) {
    /**
     * Create (id 0) or update an own draft.
     *
     * $baseUpdatedTs is the server updated_at the client last saw for
     * this draft; when the stored row is newer, the save is refused as
     * a conflict so an older copy never overwrites a newer one.
     *
     * Returns ['ok'=>bool, 'code'=>'saved|conflict|not_found|invalid|unavailable',
     *          'draft'=>meta|null, 'count'=>int]
     */
    function bd_save(int $userId, string $kind, int $id, $fields, string $officeLabel = '', int $baseUpdatedTs = 0): array
    {
        $fail = static fn(string $code): array => ['ok' => false, 'code' => $code, 'draft' => null, 'count' => bd_count($userId)];
        if ($userId <= 0 || !in_array($kind, ['birth', 'correction', 'nid'], true)) {
            return $fail('invalid');
        }
        $clean = bd_sanitize_fields($kind, $fields);
        if ($clean === null) {
            return $fail('invalid');
        }
        try {
            $db = bd_db();
            if (!$db instanceof PDO) {
                return $fail('unavailable');
            }
            bd_cleanup($db);
            $title = trim((string) ($kind === 'nid'
                ? (($clean['name_bn'] ?? '') !== '' ? $clean['name_bn'] : ($clean['name_en'] ?? ''))
                : ($kind === 'correction'
                ? (($clean['correctedNameBn'] ?? '') !== '' ? $clean['correctedNameBn'] : ($clean['recordNameBn'] ?? ''))
                : ($clean['personLastBn'] ?? ''))));
            $dob = trim((string) ($kind === 'correction'
                ? (($clean['correctedDob'] ?? '') !== '' ? $clean['correctedDob'] : ($clean['dob'] ?? ''))
                : ($clean['dob'] ?? '')));
            $office = mb_substr(trim($officeLabel), 0, 255);
            $now = date('Y-m-d H:i:s');
            $payload = json_encode($clean, JSON_UNESCAPED_UNICODE);

            if ($id > 0) {
                $st = $db->prepare('SELECT * FROM bdris_drafts WHERE id = ? AND user_id = ? LIMIT 1');
                $st->execute([$id, $userId]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if (!is_array($row) || (string) ($row['form_kind'] ?? '') !== $kind) {
                    return $fail('not_found');
                }
                $rowTs = strtotime((string) ($row['updated_at'] ?? '')) ?: 0;
                if ($baseUpdatedTs > 0 && $rowTs > $baseUpdatedTs) {
                    return ['ok' => false, 'code' => 'conflict', 'draft' => bd_meta($row), 'count' => bd_count($userId)];
                }
                $up = $db->prepare('UPDATE bdris_drafts SET title = ?, dob = ?, office = ?, payload = ?, updated_at = ? WHERE id = ? AND user_id = ?');
                $up->execute([$title, mb_substr($dob, 0, 16), $office, $payload, $now, $id, $userId]);
                $saved = bd_get($userId, $id);
                return ['ok' => $saved !== null, 'code' => 'saved', 'draft' => $saved, 'count' => bd_count($userId)];
            }

            $ins = $db->prepare('INSERT INTO bdris_drafts (user_id, form_kind, title, dob, office, payload, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $ins->execute([$userId, $kind, $title, mb_substr($dob, 0, 16), $office, $payload, $now, $now]);
            $saved = bd_get($userId, (int) $db->lastInsertId());
            return ['ok' => $saved !== null, 'code' => 'saved', 'draft' => $saved, 'count' => bd_count($userId)];
        } catch (Throwable $e) {
            return $fail('unavailable');
        }
    }
}

if (!function_exists('bd_delete')) {
    /**
     * Delete an own draft. Callers: drafts.php (the dedicated page)
     * and the successful-submit path of each form — nowhere else.
     */
    function bd_delete(int $userId, int $id): bool
    {
        try {
            $db = bd_db();
            if (!$db instanceof PDO || $userId <= 0 || $id <= 0) {
                return false;
            }
            $st = $db->prepare('DELETE FROM bdris_drafts WHERE id = ? AND user_id = ?');
            $st->execute([$id, $userId]);
            $gone = $st->rowCount() > 0;
            if ($gone && function_exists('md_delete_draft_assets')) {
                md_delete_draft_assets($id);
            }
            return $gone;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('bd_sidebar_link')) {
    /**
     * Sidebar entry for the dedicated drafts page, with the live
     * count. $prefix is '' inside tools/bdris-tools/, '../' from
     * find/ and find-v2/. Rendered next to "সংরক্ষিত আবেদন" on every
     * BDRIS Tools page.
     */
    function bd_sidebar_link(string $prefix = '', bool $active = false, bool $villageActive = false): string
    {
        $uid = function_exists('bt_my_user_id') ? bt_my_user_id() : 0;
        if ($uid <= 0 && function_exists('current_user')) {
            $me = current_user();
            $uid = $me ? (int) ($me['id'] ?? 0) : 0;
        }
        $count = $uid > 0 ? bd_count($uid) : 0;
        $badge = '<span class="bt-draft-badge" data-bd-count>' . bd_bn($count) . '</span>';
        return '<a class="bt-link' . ($active ? ' is-active' : '') . '" href="' . $prefix . 'drafts.php"'
            . ($active ? ' aria-current="page"' : '')
            . '><span class="mi" aria-hidden="true">drafts</span><span class="bt-link-label">খসড়া</span>' . $badge . '</a>'
            . '<a class="bt-link' . ($villageActive ? ' is-active' : '') . '" href="' . $prefix . 'village-settings.php"'
            . ($villageActive ? ' aria-current="page"' : '')
            . '><span class="mi" aria-hidden="true">settings</span><span class="bt-link-label">গ্রাম সেটিংস</span></a>';
    }
}

if (!function_exists('bd_popup_html')) {
    /**
     * Draft list popup shared by the birth and correction forms.
     * Open/switch + new + search only — NO delete here (owner rule:
     * server drafts are deleted only from the dedicated page).
     */
    function bd_popup_html(): string
    {
        return <<<'HTML'
<div class="bd-modal-overlay" id="bdDraftModal" hidden>
  <div class="bd-modal bd-draft-modal" role="dialog" aria-modal="true" aria-labelledby="bdDraftTitle">
    <div class="bd-modal-head">
      <h3 class="bd-modal-title" id="bdDraftTitle">খসড়া <span class="bd-draft-count" data-bd-count-label></span></h3>
      <button type="button" class="bd-modal-x" id="bdDraftClose" aria-label="বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button>
    </div>
    <div class="bd-draft-tools">
      <label class="bd-draft-search"><span class="mi" aria-hidden="true">search</span><input type="search" id="bdDraftSearch" placeholder="নাম দিয়ে খুঁজুন" autocomplete="off" aria-label="খসড়া খুঁজুন"></label>
      <button type="button" class="btn btn-main btn-sm" id="bdDraftNew"><span class="mi" aria-hidden="true">add</span>নতুন খসড়া</button>
    </div>
    <div class="bd-draft-limit-note" id="bdDraftLimitNote" hidden></div>
    <div class="bd-draft-list" id="bdDraftList" aria-live="polite"></div>
    <div class="bd-draft-foot">
      <span class="bd-draft-foot-note">সার্ভারের খসড়া মুছতে খসড়া পেজে যান</span>
      <a class="btn btn-ghost btn-sm" href="drafts.php"><span class="mi" aria-hidden="true">drafts</span>সব খসড়া পরিচালনা করুন</a>
    </div>
  </div>
</div>
HTML;
    }
}

/* ── NID generator draft files (owner order 2026-12-26) ──────────
 * Photo + signature ride the existing draft-file mechanism
 * (bdris_draft_files + md_dir()/md_process_image() from
 * src/claude_draft.php, slots 'nid_photo' / 'nid_signature',
 * status 'confirmed', source 'nid'). Expiry sweep and bd_delete()
 * already remove draft assets via md_delete_draft_assets(), so
 * these files die with their draft. Callers must require
 * src/claude_draft.php for storage; without it these return
 * empty/false and the text draft still works. */

if (!function_exists('bd_nid_files')) {
    /** Own NID draft files keyed by slot: ['photo'=>row,'signature'=>row]. */
    function bd_nid_files(int $userId, int $draftId): array
    {
        $out = [];
        if ($userId <= 0 || $draftId <= 0 || !function_exists('md_db')) {
            return $out;
        }
        try {
            $db = md_db();
            if (!$db instanceof PDO) {
                return $out;
            }
            $st = $db->prepare("SELECT * FROM bdris_draft_files WHERE draft_id = ? AND user_id = ? AND slot IN ('nid_photo','nid_signature') ORDER BY id ASC");
            $st->execute([$draftId, $userId]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $key = (string) ($row['slot'] ?? '') === 'nid_photo' ? 'photo' : 'signature';
                if (is_file((string) ($row['file_path'] ?? ''))) {
                    $out[$key] = $row;
                }
            }
        } catch (Throwable $e) {
        }
        return $out;
    }
}

if (!function_exists('bd_nid_store_file')) {
    /**
     * Store/replace one validated upload ('photo'|'signature') on an
     * own NID draft. $tmp/$mime come from the caller's upload
     * validation (repdoc_validate_image_upload + getimagesize).
     */
    function bd_nid_store_file(int $userId, int $draftId, string $slot, string $tmp, string $mime): bool
    {
        if ($userId <= 0 || $draftId <= 0 || !in_array($slot, ['photo', 'signature'], true)
            || !function_exists('md_db') || !function_exists('md_process_image')) {
            return false;
        }
        $draft = bd_get($userId, $draftId);
        if ($draft === null || (string) ($draft['kind'] ?? '') !== 'nid') {
            return false;
        }
        try {
            $db = md_db();
            if (!$db instanceof PDO) {
                return false;
            }
            $stored = md_process_image($tmp, $mime);
            if (!is_array($stored)) {
                return false;
            }
            [$path, $outMime, $size] = $stored;
            $dbSlot = $slot === 'photo' ? 'nid_photo' : 'nid_signature';
            $old = $db->prepare('SELECT file_path FROM bdris_draft_files WHERE draft_id = ? AND user_id = ? AND slot = ?');
            $old->execute([$draftId, $userId, $dbSlot]);
            foreach ($old->fetchAll(PDO::FETCH_COLUMN) ?: [] as $oldPath) {
                if ((string) $oldPath !== '' && (string) $oldPath !== $path && is_file((string) $oldPath)) {
                    @unlink((string) $oldPath);
                }
            }
            $del = $db->prepare('DELETE FROM bdris_draft_files WHERE draft_id = ? AND user_id = ? AND slot = ?');
            $del->execute([$draftId, $userId, $dbSlot]);
            $now = date('Y-m-d H:i:s');
            $ins = $db->prepare("INSERT INTO bdris_draft_files (draft_id, user_id, slot, attachment_name, file_path, mime, size, status, source, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'confirmed', 'nid', ?, ?)");
            $ins->execute([$draftId, $userId, $dbSlot, $slot === 'photo' ? 'ছবি' : 'স্বাক্ষর', $path, $outMime, (int) $size, $now, $now]);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('bd_nid_delete_file')) {
    /** Remove one slot's file from an own NID draft. */
    function bd_nid_delete_file(int $userId, int $draftId, string $slot): bool
    {
        if ($userId <= 0 || $draftId <= 0 || !in_array($slot, ['photo', 'signature'], true)
            || !function_exists('md_db')) {
            return false;
        }
        try {
            $db = md_db();
            if (!$db instanceof PDO) {
                return false;
            }
            $dbSlot = $slot === 'photo' ? 'nid_photo' : 'nid_signature';
            $st = $db->prepare('SELECT file_path FROM bdris_draft_files WHERE draft_id = ? AND user_id = ? AND slot = ?');
            $st->execute([$draftId, $userId, $dbSlot]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) ?: [] as $path) {
                if ((string) $path !== '' && is_file((string) $path)) {
                    @unlink((string) $path);
                }
            }
            $del = $db->prepare('DELETE FROM bdris_draft_files WHERE draft_id = ? AND user_id = ? AND slot = ?');
            $del->execute([$draftId, $userId, $dbSlot]);
            return $del->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}
