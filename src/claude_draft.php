<?php
declare(strict_types=1);

/**
 * Repdoc — "Muse থেকে খসড়ায়" (owner decision 2026-12-12).
 *
 * The owner sends Muse (WhatsApp) the NID / birth-certificate
 * photos first, then a one-draft relay link minted from the birth
 * form or the drafts page. Muse posts the extracted data and the
 * two attachment files (father + mother; the person's own photo is
 * data-only, never an attachment) through that link into a NEW
 * server draft. Nothing is submitted by Muse: the owner opens the
 * draft, checks the thumbnails, confirms the files into BDRIS
 * under their own session, does OTP and submits as before.
 *
 * Rules carried over from the approved plan:
 *   - creating the link creates the draft (drafts are unlimited);
 *     an empty draft whose link expires unused deletes itself.
 *   - link life 15 minutes, one draft only, only the SHA-256 hash
 *     of the token is stored; the link can only SEND — it can never
 *     read the draft's existing data back.
 *   - images are processed on the server with the phone relay's
 *     rule (orientation fix, resize to <=2000px, JPEG re-encode —
 *     which also strips EXIF), JPG/PNG only, existing upload cap.
 *   - pending files wait for the owner's one-tap confirm (all
 *     together, thumbnails visible, per-file reject); a failed
 *     BDRIS upload leaves them pending for retry.
 *   - draft delete / 24-hour expiry / successful submit remove the
 *     files and links with the draft (hooks in src/bdris_drafts.php).
 *   - kill switch: site_settings `claude_draft_enabled` ('0' = off),
 *     same pattern as photo_relay_enabled. Default ON.
 *
 * Tests may inject a PDO through $GLOBALS['MD_PDO'] and a storage
 * dir through $GLOBALS['MD_DIR'] (same pattern as photo_relay).
 */

/* Link life: 15 minutes (owner-approved 2026-12-12, Group B-3).
   This constant is the ONE place to change it — the create
   response carries it to the client as `ttl`, and the modal
   countdown renders from it, so nothing else hardcodes 15. */
if (!defined('MD_LINK_TTL')) {
    define('MD_LINK_TTL', 15 * 60);
}

if (!function_exists('md_db')) {
    function md_db(): ?PDO
    {
        if (isset($GLOBALS['MD_PDO']) && $GLOBALS['MD_PDO'] instanceof PDO) {
            md_db_ensure($GLOBALS['MD_PDO']);
            return $GLOBALS['MD_PDO'];
        }
        if (isset($GLOBALS['BD_PDO']) && $GLOBALS['BD_PDO'] instanceof PDO) {
            md_db_ensure($GLOBALS['BD_PDO']);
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
                    md_db_ensure($db);
                    $pdo = $db;
                }
            }
        } catch (Throwable $e) {
            $pdo = null;
        }
        return $pdo;
    }
}

if (!function_exists('md_db_ensure')) {
    /** Create the link + draft-file tables when missing (idempotent). */
    function md_db_ensure(PDO $db): void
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
            $db->exec("CREATE TABLE IF NOT EXISTS bdris_claude_links (
                id $id,
                token_hash VARCHAR(64) NOT NULL UNIQUE,
                user_id INT NOT NULL DEFAULT 0,
                draft_id INT NOT NULL DEFAULT 0,
                status VARCHAR(16) NOT NULL DEFAULT 'pending',
                supplied VARCHAR(32) NOT NULL DEFAULT '',
                data_received_at DATETIME NULL,
                audit TEXT NULL,
                created_at DATETIME NULL,
                expires_at DATETIME NULL
            )$suffix");
            $db->exec("CREATE TABLE IF NOT EXISTS bdris_draft_files (
                id $id,
                draft_id INT NOT NULL DEFAULT 0,
                user_id INT NOT NULL DEFAULT 0,
                slot VARCHAR(16) NOT NULL DEFAULT '',
                attachment_type INT NOT NULL DEFAULT 0,
                attachment_name $text NOT NULL DEFAULT '',
                file_path $text NOT NULL DEFAULT '',
                mime VARCHAR(64) NOT NULL DEFAULT '',
                size INT NOT NULL DEFAULT 0,
                status VARCHAR(16) NOT NULL DEFAULT 'pending',
                source VARCHAR(16) NOT NULL DEFAULT 'muse',
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            )$suffix");
            foreach ([
                'CREATE INDEX md_link_draft ON bdris_claude_links (draft_id)',
                'CREATE INDEX md_link_status_exp ON bdris_claude_links (status, expires_at)',
                'CREATE INDEX md_file_draft ON bdris_draft_files (draft_id, status)',
            ] as $sql) {
                try {
                    $db->exec($sql);
                } catch (Throwable $e) {
                    // Duplicate index — fine.
                }
            }
        } catch (Throwable $e) {
            // Feature stays unavailable; callers surface a plain error.
        }
    }
}

if (!function_exists('md_enabled')) {
    /** Kill switch: site_settings `claude_draft_enabled`, default ON. */
    function md_enabled(): bool
    {
        try {
            if (function_exists('bdris_tools_db_get')) {
                $v = bdris_tools_db_get('claude_draft_enabled');
                if ($v !== null) {
                    return $v === '1' || strtolower($v) === 'true';
                }
            }
        } catch (Throwable $e) {
            // Fall through to the default.
        }
        return true;
    }
}

if (!function_exists('md_dir')) {
    /** Draft-file storage — inside love/ (never web-served), 0700. */
    function md_dir(): string
    {
        if (isset($GLOBALS['MD_DIR']) && (string) $GLOBALS['MD_DIR'] !== '') {
            $dir = rtrim((string) $GLOBALS['MD_DIR'], '/') . '/';
        } else {
            $base = defined('REPDOC_LOVE') ? REPDOC_LOVE : (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'love');
            $dir = rtrim((string) $base, '/\\') . DIRECTORY_SEPARATOR . 'claude-drafts' . DIRECTORY_SEPARATOR;
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
            // Belt and braces if the dir ever lands under a web root.
            @file_put_contents($dir . '.htaccess', "Require all denied\nDeny from all\n");
            @file_put_contents($dir . 'index.html', '');
        }
        return $dir;
    }
}

if (!function_exists('md_audit')) {
    /** Append one audit event (what/when only — never content). */
    function md_audit(PDO $db, int $linkId, string $event): void
    {
        try {
            $st = $db->prepare('SELECT audit FROM bdris_claude_links WHERE id = ?');
            $st->execute([$linkId]);
            $log = json_decode((string) $st->fetchColumn(), true);
            if (!is_array($log)) {
                $log = [];
            }
            $log[] = ['at' => date('Y-m-d H:i:s'), 'event' => $event];
            if (count($log) > 30) {
                $log = array_slice($log, -30);
            }
            $up = $db->prepare('UPDATE bdris_claude_links SET audit = ? WHERE id = ?');
            $up->execute([json_encode($log, JSON_UNESCAPED_UNICODE), $linkId]);
        } catch (Throwable $e) {
            // Audit must never break the flow.
        }
    }
}

if (!function_exists('md_cleanup')) {
    /**
     * Opportunistic sweep: expire dead links; an expired link whose
     * draft is still empty (nothing received, no files) deletes the
     * draft so unused links leave no empty drafts behind.
     */
    function md_cleanup(): void
    {
        $db = md_db();
        if ($db === null) {
            return;
        }
        try {
            $now = date('Y-m-d H:i:s');
            $st = $db->prepare("SELECT * FROM bdris_claude_links WHERE status IN ('pending','received') AND expires_at IS NOT NULL AND expires_at < ?");
            $st->execute([$now]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $link) {
                $up = $db->prepare("UPDATE bdris_claude_links SET status = 'expired' WHERE id = ?");
                $up->execute([(int) $link['id']]);
                $draftId = (int) ($link['draft_id'] ?? 0);
                if ($draftId <= 0 || !empty($link['data_received_at'])) {
                    continue;
                }
                $fs = $db->prepare("SELECT COUNT(*) FROM bdris_draft_files WHERE draft_id = ? AND status IN ('pending','confirmed','attached')");
                $fs->execute([$draftId]);
                if ((int) $fs->fetchColumn() > 0) {
                    continue;
                }
                $ds = $db->prepare('SELECT title, payload, created_at FROM bdris_drafts WHERE id = ?');
                $ds->execute([$draftId]);
                $draft = $ds->fetch(PDO::FETCH_ASSOC);
                if (!is_array($draft)) {
                    continue;
                }
                $payload = json_decode((string) ($draft['payload'] ?? ''), true);
                $hasData = trim((string) ($draft['title'] ?? '')) !== ''
                    || (is_array($payload) && array_filter($payload, static fn($v) => trim((string) $v) !== '') !== []);
                /* Only a draft minted WITH this link self-deletes;
                   a pre-existing draft (drafts-page per-draft link)
                   is the owner's and stays even when still empty. */
                $mintedWithLink = strtotime((string) ($draft['created_at'] ?? '')) >= strtotime((string) ($link['created_at'] ?? '')) - 5;
                if (!$hasData && $mintedWithLink && function_exists('bd_delete')) {
                    bd_delete((int) $link['user_id'], $draftId);
                }
            }
            $dayAgo = date('Y-m-d H:i:s', time() - 86400);
            $del = $db->prepare("DELETE FROM bdris_claude_links WHERE status IN ('expired','cancelled') AND created_at < ?");
            $del->execute([$dayAgo]);
        } catch (Throwable $e) {
            // Cleanup must never break a page.
        }
    }
}

if (!function_exists('md_create_link')) {
    /**
     * Mint a link + its NEW empty draft (birth or correction).
     * With $existingDraftId (drafts page per-draft button, approved
     * correction preview) the link feeds that own draft instead —
     * no new draft is created.
     *
     * @return array{ok:bool,code:string,raw:string,draft_id:int,expires_at:string,count:int,limit:int,kind:string}
     */
    function md_create_link(int $userId, string $kind = 'birth', int $existingDraftId = 0): array
    {
        $kind = $kind === 'correction' ? 'correction' : 'birth';
        $fail = static fn(string $code): array => [
            'ok' => false, 'code' => $code, 'raw' => '', 'draft_id' => 0,
            'expires_at' => '', 'count' => function_exists('bd_count') ? bd_count($userId) : 0,
            'limit' => defined('BD_DRAFT_LIMIT') ? BD_DRAFT_LIMIT : 0,
            'kind' => $kind,
        ];
        if ($userId <= 0 || !function_exists('bd_save')) {
            return $fail('invalid');
        }
        if (!md_enabled()) {
            return $fail('disabled');
        }
        $db = md_db();
        if ($db === null) {
            return $fail('unavailable');
        }
        md_cleanup();
        $createdDraft = false;
        if ($existingDraftId > 0) {
            $own = function_exists('bd_get') ? bd_get($userId, $existingDraftId) : null;
            if (!is_array($own) || (string) ($own['kind'] ?? '') !== $kind) {
                return $fail('not_found');
            }
            $draftId = $existingDraftId;
        } else {
            $saved = bd_save($userId, $kind, 0, [], '');
            if (empty($saved['ok']) || empty($saved['draft']['id'])) {
                return $fail((string) ($saved['code'] ?? 'unavailable'));
            }
            $draftId = (int) $saved['draft']['id'];
            $createdDraft = true;
        }
        $raw = bin2hex(random_bytes(32));
        $now = time();
        try {
            $st = $db->prepare("INSERT INTO bdris_claude_links (token_hash, user_id, draft_id, status, created_at, expires_at) VALUES (?, ?, ?, 'pending', ?, ?)");
            $st->execute([
                hash('sha256', $raw), $userId, $draftId,
                date('Y-m-d H:i:s', $now), date('Y-m-d H:i:s', $now + MD_LINK_TTL),
            ]);
            md_audit($db, (int) $db->lastInsertId(), 'link_created');
        } catch (Throwable $e) {
            if ($createdDraft && function_exists('bd_delete')) {
                bd_delete($userId, $draftId);
            }
            return $fail('unavailable');
        }
        return [
            'ok' => true, 'code' => 'created', 'raw' => $raw, 'draft_id' => $draftId,
            'expires_at' => date('Y-m-d H:i:s', $now + MD_LINK_TTL),
            'count' => bd_count($userId), 'limit' => BD_DRAFT_LIMIT, 'kind' => $kind,
        ];
    }
}

if (!function_exists('md_find_link')) {
    function md_find_link(string $rawToken): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
            return null;
        }
        $db = md_db();
        if ($db === null) {
            return null;
        }
        try {
            $st = $db->prepare('SELECT * FROM bdris_claude_links WHERE token_hash = ?');
            $st->execute([hash('sha256', $rawToken)]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            return is_array($row) ? $row : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('md_link_live')) {
    /**
     * Resolve a raw token to a usable link row.
     * Returns ['link'=>row|null,'code'=>'ok|not_found|expired|cancelled|disabled']
     */
    function md_link_live(string $rawToken): array
    {
        if (!md_enabled()) {
            return ['link' => null, 'code' => 'disabled'];
        }
        $link = md_find_link($rawToken);
        if ($link === null) {
            return ['link' => null, 'code' => 'not_found'];
        }
        $status = (string) ($link['status'] ?? '');
        if ($status === 'cancelled') {
            return ['link' => null, 'code' => 'cancelled'];
        }
        $exp = strtotime((string) ($link['expires_at'] ?? ''));
        if ($status === 'expired' || $exp === false || $exp < time()) {
            md_cleanup();
            return ['link' => null, 'code' => 'expired'];
        }
        return ['link' => $link, 'code' => 'ok'];
    }
}

if (!function_exists('md_sanitize_name')) {
    /**
     * Owner name rule (2026-12-13), birth + correction alike:
     * person/father/mother names never carry punctuation
     * (. , : - etc.) in Bangla or English — Md. → Md, Mst. → Mst,
     * hyphens/commas dropped, extra spaces normalized. One
     * exception (owner correction same day): in a BANGLA name an
     * English colon becomes the Bangla bisarga — মো: → মোঃ,
     * মোছা: → মোছাঃ — never dropped.
     */
    function md_sanitize_name(string $v, bool $bangla): string
    {
        $v = trim($v);
        if ($bangla) {
            $v = str_replace([':', '：'], 'ঃ', $v);
            // Drop punctuation but keep ঃ (U+0983) and letters/marks.
            $v = preg_replace('/[.,;\/\\\\|()\[\]{}<>"\'`~!@#$%^&*+=_?\x{2010}-\x{2015}\x{0964}\x{0965}-]+/u', ' ', $v) ?? $v;
            $v = preg_replace('/\s+ঃ/u', 'ঃ', $v) ?? $v;
            $v = preg_replace('/ঃ{2,}/u', 'ঃ', $v) ?? $v;
        } else {
            $v = preg_replace('/[.,:;\/\\\\|()\[\]{}<>"\'`~!@#$%^&*+=_?\x{2010}-\x{2015}-]+/u', ' ', $v) ?? $v;
        }
        return trim(preg_replace('/\s+/u', ' ', $v) ?? $v);
    }
}

if (!function_exists('md_sanitize_person')) {
    /** One extracted person (autofill box shape), whitelisted + capped. */
    function md_sanitize_person($in): ?array
    {
        if (!is_array($in)) {
            return null;
        }
        $out = [];
        foreach (['nameBn', 'nameEn', 'fatherBn', 'fatherEn', 'motherBn', 'motherEn', 'villageBn', 'villageEn'] as $k) {
            $v = $in[$k] ?? '';
            $out[$k] = is_scalar($v) ? mb_substr(trim((string) $v), 0, 200) : '';
        }
        foreach (['nameBn', 'fatherBn', 'motherBn'] as $k) {
            $out[$k] = md_sanitize_name($out[$k], true);
        }
        foreach (['nameEn', 'fatherEn', 'motherEn'] as $k) {
            $out[$k] = md_sanitize_name($out[$k], false);
        }
        $number = preg_replace('/\D+/', '', (string) ($in['number'] ?? '')) ?? '';
        if ($number !== '' && !in_array(strlen($number), [10, 13, 17], true)) {
            return null;
        }
        $out['number'] = $number;
        $dob = trim((string) ($in['dob'] ?? ''));
        if ($dob !== '') {
            if (!preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $dob, $m)
                || !checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return null;
            }
        }
        $out['dob'] = $dob;
        /* Owner village rule (2026-12-12): village comes from the
           father's NID/birth record first, then the mother's; when
           neither matches the Balua list Muse asks on WhatsApp and
           re-sends the chosen village as person.villageBn/En with
           villageForce — that second post may carry ONLY the
           village, so it must count as supplied data. */
        $out['villageForce'] = !empty($in['villageForce']);
        /* Owner /birth flow (2026-12-12): after the applicant photo
           Muse asks which-number child, and the mobile number
           before asking for the link — both land in the draft via
           person.thChild / person.phone. An invalid value drops
           only that field (note), never the whole payload. */
        $bnDigits = ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9'];
        $out['thChild'] = '';
        $out['thChildInvalid'] = false;
        if (isset($in['thChild']) && $in['thChild'] !== '' && $in['thChild'] !== null) {
            $tc = strtr(trim((string) $in['thChild']), $bnDigits);
            if (preg_match('/^\d{1,2}$/', $tc) && (int) $tc >= 1 && (int) $tc <= 11) {
                $out['thChild'] = (string) (int) $tc;
            } else {
                $out['thChildInvalid'] = true;
            }
        }
        $out['phone'] = '';
        $out['phoneInvalid'] = false;
        if (isset($in['phone']) && trim((string) $in['phone']) !== '') {
            $ph = preg_replace('/\D+/', '', strtr((string) $in['phone'], $bnDigits)) ?? '';
            if (str_starts_with($ph, '880') && strlen($ph) === 13) {
                $ph = substr($ph, 2);
            }
            if (preg_match('/^01\d{9}$/', $ph)) {
                $out['phone'] = $ph;
            } else {
                $out['phoneInvalid'] = true;
            }
        }
        $has = $out['nameBn'] !== '' || $out['nameEn'] !== '' || $number !== '' || $dob !== ''
            || $out['villageBn'] !== '' || $out['villageEn'] !== ''
            || $out['thChild'] !== '' || $out['phone'] !== ''
            || $out['thChildInvalid'] || $out['phoneInvalid'];
        return $has ? $out : null;
    }
}

if (!function_exists('md_balua_villages')) {
    /**
     * Balua voter-area villages (id/bn/en/ward) — the ONE list.
     * The birth form renders its voterAreas JS array from this,
     * and the village matcher below checks against it, so the
     * form options and the Muse village rule can never drift.
     */
    function md_balua_villages(): array
    {
        return [
            ['id' => '101866', 'bn' => 'বাগবাড়ী', 'en' => 'Bagbari', 'ward' => 1],
            ['id' => '101867', 'bn' => 'কুশারঘোপ', 'en' => 'Kusharghop', 'ward' => 1],
            ['id' => '101868', 'bn' => 'চক সৈয়দপুর', 'en' => 'Chak Sayedpur', 'ward' => 1],
            ['id' => '101869', 'bn' => 'জনার্দনপুর', 'en' => 'Jonardanpur', 'ward' => 1],
            ['id' => '101871', 'bn' => 'মোকন্দপুর', 'en' => 'Mokondopur', 'ward' => 1],
            ['id' => '101872', 'bn' => 'রাখালগাছী', 'en' => 'Rakhalgachi', 'ward' => 1],
            ['id' => '101873', 'bn' => 'গবারপাড়া', 'en' => 'Gobarpara', 'ward' => 3],
            ['id' => '101874', 'bn' => 'ছোট বালুয়া', 'en' => 'Choto Balua', 'ward' => 3],
            ['id' => '101875', 'bn' => 'দীঘিরপাড়া', 'en' => 'Dighirpara', 'ward' => 2],
            ['id' => '101893', 'bn' => 'দাউদপুর', 'en' => 'Daudpur', 'ward' => 2],
            ['id' => '101894', 'bn' => 'আগাবরগাছা', 'en' => 'Agaborgacha', 'ward' => 2],
            ['id' => '101895', 'bn' => 'কর্ণীপাড়া', 'en' => 'Kornipara', 'ward' => 2],
            ['id' => '101870', 'bn' => 'পুরকায়েত', 'en' => 'Purkayet', 'ward' => 2],
            ['id' => '101877', 'bn' => 'উত্তর আটকরিয়া', 'en' => 'Uttor Atkoria', 'ward' => 4],
            ['id' => '101878', 'bn' => 'ঝিনারপাড়া', 'en' => 'Jhinarpara', 'ward' => 4],
            ['id' => '101879', 'bn' => 'দক্ষিণ আটকরিয়া', 'en' => 'Dokkhin Atkoria', 'ward' => 5],
            ['id' => '101880', 'bn' => 'বামুনিয়া', 'en' => 'Bamunia', 'ward' => 5],
            ['id' => '101881', 'bn' => 'উত্তর দিঘলকান্দি', 'en' => 'Uttor Digholkandi', 'ward' => 6],
            ['id' => '101882', 'bn' => 'বালুয়াপাড়া', 'en' => 'Baluapara', 'ward' => 6],
            ['id' => '101883', 'bn' => 'হাড়িয়াকান্দি', 'en' => 'Hariakandi', 'ward' => 6],
            ['id' => '101884', 'bn' => 'পাতিলাকুড়া', 'en' => 'Patilakura', 'ward' => 7],
            ['id' => '101885', 'bn' => 'রশিদপুর', 'en' => 'Roshidpur', 'ward' => 7],
            ['id' => '101886', 'bn' => 'রশিনাবাড়ী', 'en' => 'Roshinabari', 'ward' => 7],
            ['id' => '101887', 'bn' => 'ধর্মকুল', 'en' => 'Dhormokul', 'ward' => 8],
            ['id' => '101888', 'bn' => 'পুগলিয়া', 'en' => 'Puglia', 'ward' => 8],
            ['id' => '101889', 'bn' => 'মহিষাবাড়ী', 'en' => 'Mohishabari', 'ward' => 8],
            ['id' => '101890', 'bn' => 'নগরপাড়া', 'en' => 'Nogorpara', 'ward' => 9],
            ['id' => '101891', 'bn' => 'বড় বালুয়া', 'en' => 'Boro Balua', 'ward' => 9],
            ['id' => '101892', 'bn' => 'সমজাতাইড়', 'en' => 'Somjatair', 'ward' => 9],
        ];
    }
}

if (!function_exists('md_norm_village')) {
    /** Village compare key: prefix, spaces and punctuation ignored. */
    function md_norm_village(string $v): string
    {
        $v = trim($v);
        $v = preg_replace('/^(গ্রাম|village)\s*[:ঃ\-]\s*/iu', '', $v) ?? $v;
        $v = preg_replace('/[\s\-_,.।:ঃ\/()\[\]]+/u', '', $v) ?? $v;
        /* Fold decomposed য়/ড়/ঢ় (য+় etc., as typed/OCR'd in relay
           text) to the precomposed forms in the village lists, and
           drop ZWJ/ZWNJ — exact-match failed on e.g. উত্তর বয়ড়া
           relayed with decomposed য়/ড় (owner bug 2026-12-22). */
        $v = str_replace(
            ["\u{09AF}\u{09BC}", "\u{09A1}\u{09BC}", "\u{09A2}\u{09BC}", "\u{200C}", "\u{200D}"],
            ["\u{09DF}", "\u{09DC}", "\u{09DD}", '', ''],
            $v
        );
        return mb_strtolower($v);
    }
}

if (!function_exists('md_match_village')) {
    /** Match a village name against every Balua ward's options. */
    function md_match_village(string $bn, string $en): ?array
    {
        $nBn = md_norm_village($bn);
        $nEn = md_norm_village($en);
        if ($nBn === '' && $nEn === '') {
            return null;
        }
        foreach (md_balua_villages() as $a) {
            if (($nBn !== '' && $nBn === md_norm_village((string) $a['bn']))
                || ($nEn !== '' && $nEn === md_norm_village((string) $a['en']))) {
                return $a;
            }
        }
        return null;
    }
}

if (!function_exists('md_match_office_village')) {
    /**
     * Match a relay village against one non-Balua office's village
     * list (built-in permanent list, e.g. Jorgacha 1358, plus the
     * draft owner's own saved villages). Returns the uv_list() row
     * (ward_no/village_bn/village_en/post_bn/post_en/post_code) or
     * null. Before 2026-12-22 the relay only filled the manual
     * village text for non-Balua offices and never set the ward or
     * post office, so ward-then-village never completed there.
     */
    function md_match_office_village(int $uid, int $officeId, string $bn, string $en): ?array
    {
        if (!function_exists('uv_list')) {
            $root = defined('REPDOC_ROOT') ? REPDOC_ROOT : dirname(__DIR__);
            $f = $root . '/src/user_villages.php';
            if (is_file($f)) {
                require_once $f;
            }
        }
        if (!function_exists('uv_list')) {
            return null;
        }
        $nBn = md_norm_village($bn);
        $nEn = md_norm_village($en);
        if ($nBn === '' && $nEn === '') {
            return null;
        }
        foreach (uv_list($uid, $officeId) as $v) {
            if (($nBn !== '' && $nBn === md_norm_village((string) $v['village_bn']))
                || ($nEn !== '' && $nEn === md_norm_village((string) $v['village_en']))) {
                return $v;
            }
        }
        return null;
    }
}

if (!function_exists('md_sonatola_offices')) {
    /** Sonatola offices + ward geo ids (same file the form reads). */
    function md_sonatola_offices(): array
    {
        static $offices = null;
        if (is_array($offices)) {
            return $offices;
        }
        $offices = [];
        $root = defined('REPDOC_ROOT') ? REPDOC_ROOT : dirname(__DIR__);
        $raw = @file_get_contents($root . '/tools/bdris-tools/sonatola-offices.json');
        $j = $raw !== false ? json_decode((string) $raw, true) : null;
        if (is_array($j) && !empty($j['offices']) && is_array($j['offices'])) {
            foreach ($j['offices'] as $o) {
                if (!is_array($o) || empty($o['id'])) {
                    continue;
                }
                $wards = [];
                foreach ((array) ($o['wards'] ?? []) as $w) {
                    if (is_array($w) && !empty($w['id'])) {
                        $wards[(int) ($w['no'] ?? 0)] = (int) $w['id'];
                    }
                }
                if ($wards !== []) {
                    $offices[(int) $o['id']] = $wards;
                }
            }
        }
        if ($offices === []) {
            $wards = [];
            for ($i = 1; $i <= 9; $i++) {
                $wards[$i] = 30470 + $i;
            }
            $offices = [1356 => $wards];
        }
        return $offices;
    }
}

if (!function_exists('md_default_office_id')) {
    /** Owner's saved default office (user_settings), else Balua. */
    function md_default_office_id(int $uid): int
    {
        $offices = md_sonatola_offices();
        if ($uid > 0) {
            $db = md_db();
            if ($db !== null) {
                try {
                    $st = $db->prepare('SELECT setting_value FROM user_settings WHERE user_id = ? AND setting_key = ?');
                    $st->execute([$uid, 'bdris_default_office']);
                    $v = (int) ($st->fetchColumn() ?: 0);
                    if ($v > 0 && isset($offices[$v])) {
                        return $v;
                    }
                } catch (Throwable $e) {
                    // Table may not exist (tests) — Balua default.
                }
            }
        }
        return 1356;
    }
}

if (!function_exists('md_resolve_village')) {
    /**
     * Owner village rule (2026-12-12): father's village first,
     * then mother's; Balua matches set ward + voterArea, a
     * non-Balua office takes the manual village fields, and when
     * neither matches the village stays blank with a
     * village_unmatched signal so Muse can offer WhatsApp
     * options. A forced village (the owner's WhatsApp choice)
     * matches the list when it can, else lands as the __other
     * custom village. Mutates $fields/$notes by reference.
     *
     * @return array{status:string,source:string,villageBn:string,villageEn:string,ward:int,fatherVillageBn:string,motherVillageBn:string}
     */
    function md_resolve_village(?array $person, ?array $father, ?array $mother, int $officeId, array $existing, array &$fields, array &$notes, int $uid = 0): array
    {
        $info = [
            'status' => 'none', 'source' => '', 'villageBn' => '', 'villageEn' => '',
            'ward' => 0,
            'fatherVillageBn' => trim((string) ($father['villageBn'] ?? '')),
            'motherVillageBn' => trim((string) ($mother['villageBn'] ?? '')),
        ];
        $forced = $person !== null && !empty($person['villageForce'])
            && (trim((string) $person['villageBn']) !== '' || trim((string) $person['villageEn']) !== '');
        $candidates = [];
        if ($forced) {
            $candidates[] = ['person', trim((string) $person['villageBn']), trim((string) $person['villageEn'])];
        } else {
            foreach ([['father', $father], ['mother', $mother]] as [$src, $p]) {
                if ($p !== null && (trim((string) $p['villageBn']) !== '' || trim((string) $p['villageEn']) !== '')) {
                    $candidates[] = [$src, trim((string) $p['villageBn']), trim((string) $p['villageEn'])];
                }
            }
        }
        if ($candidates === []) {
            return $info;
        }
        $balua = $officeId === 1356;
        $fields['officeSelect'] = (string) $officeId;
        if (!$balua) {
            /* Ward first, then village (owner bug 2026-12-22):
               match the village in this office's built-in/saved
               list so the ward select and post office fill too,
               exactly like picking ward -> village by hand. */
            foreach ($candidates as [$src, $bn, $en]) {
                $v = md_match_office_village($uid, $officeId, $bn, $en);
                if ($v === null) {
                    continue;
                }
                $wardId = md_sonatola_offices()[$officeId][(int) $v['ward_no']] ?? 0;
                if ($wardId > 0) {
                    $fields['birthPlaceWardInPaurasavaOrUnion'] = (string) $wardId;
                }
                $fields['manualVillageBn'] = (string) $v['village_bn'];
                $fields['manualVillageEn'] = (string) $v['village_en'];
                $code = preg_replace('/\D+/', '', (string) ($v['post_code'] ?? '')) ?? '';
                $bnDigits = ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯'];
                $fields['manualPostBn'] = (string) $v['post_bn'] . ($code !== '' ? ' ' . strtr($code, $bnDigits) : '');
                $fields['manualPostEn'] = (string) $v['post_en'] . ($code !== '' ? ' -' . $code : '');
                $fields['claudeVillageUnmatched'] = '';
                $info['status'] = $forced ? 'forced_matched' : 'matched';
                $info['source'] = $src;
                $info['villageBn'] = (string) $v['village_bn'];
                $info['villageEn'] = (string) $v['village_en'];
                $info['ward'] = (int) $v['ward_no'];
                $notes[] = 'গ্রাম বসেছে: ' . $v['village_bn'] . ' (ওয়ার্ড ' . (int) $v['ward_no'] . ')';
                return $info;
            }
            [$src, $bn, $en] = $candidates[0];
            $fields['manualVillageBn'] = $bn !== '' ? $bn : $en;
            $fields['manualVillageEn'] = $en !== '' ? $en : $bn;
            $fields['claudeVillageUnmatched'] = '';
            $info['status'] = $forced ? 'forced_manual' : 'manual';
            $info['source'] = $src;
            $info['villageBn'] = $fields['manualVillageBn'];
            $info['villageEn'] = $fields['manualVillageEn'];
            return $info;
        }
        foreach ($candidates as [$src, $bn, $en]) {
            $area = md_match_village($bn, $en);
            if ($area === null) {
                continue;
            }
            $wardId = md_sonatola_offices()[1356][(int) $area['ward']] ?? (30470 + (int) $area['ward']);
            $fields['birthPlaceWardInPaurasavaOrUnion'] = (string) $wardId;
            $fields['voterArea'] = (string) $area['id'];
            $fields['birthPlaceVilAreaTownBn'] = '';
            $fields['birthPlaceVilAreaTownEn'] = '';
            $fields['claudeVillageUnmatched'] = '';
            $info['status'] = $forced ? 'forced_matched' : 'matched';
            $info['source'] = $src;
            $info['villageBn'] = (string) $area['bn'];
            $info['villageEn'] = (string) $area['en'];
            $info['ward'] = (int) $area['ward'];
            $notes[] = 'গ্রাম বসেছে: ' . $area['bn'] . ' ('
                . ($src === 'father' ? 'পিতার তথ্য থেকে' : ($src === 'mother' ? 'মাতার তথ্য থেকে' : 'বেছে নেওয়া')) . ')';
            return $info;
        }
        if ($forced) {
            [, $bn, $en] = $candidates[0];
            $fields['voterArea'] = '__other';
            $fields['birthPlaceVilAreaTownBn'] = $bn !== '' ? $bn : $en;
            $fields['birthPlaceVilAreaTownEn'] = $en !== '' ? $en : $bn;
            $fields['claudeVillageUnmatched'] = '';
            $info['status'] = 'forced_custom';
            $info['source'] = 'person';
            $info['villageBn'] = $fields['birthPlaceVilAreaTownBn'];
            $info['villageEn'] = $fields['birthPlaceVilAreaTownEn'];
            $notes[] = 'গ্রাম বসেছে (নিজে লেখা): ' . $info['villageBn'];
            return $info;
        }
        /* Neither parent's village is on the Balua list. Keep any
           village the draft already holds; otherwise leave blank
           and signal Muse to offer options on WhatsApp. */
        $hasVillage = trim((string) ($existing['voterArea'] ?? '')) !== ''
            || trim((string) ($existing['manualVillageBn'] ?? '')) !== '';
        if ($hasVillage) {
            $info['status'] = 'kept_existing';
            return $info;
        }
        $parts = [];
        if ($info['fatherVillageBn'] !== '') {
            $parts[] = 'পিতার গ্রাম "' . $info['fatherVillageBn'] . '"';
        }
        if ($info['motherVillageBn'] !== '') {
            $parts[] = 'মাতার গ্রাম "' . $info['motherVillageBn'] . '"';
        }
        $fields['claudeVillageUnmatched'] = implode(', ', $parts);
        $info['status'] = 'unmatched';
        $notes[] = 'village_unmatched: ' . implode(', ', $parts)
            . ' — বালুয়ার গ্রামের তালিকায় মেলেনি, গ্রাম ফাঁকা রাখা হয়েছে। WhatsApp-এ অপশন দিয়ে বেছে নেওয়া গ্রাম person.villageBn/villageEn + villageForce:true পাঠান';
        return $info;
    }
}

if (!function_exists('md_build_fields')) {
    /**
     * Server twin of the autofill popup's afBuildFields(): same
     * mapping, same 2013+ rule (parent names never come from the
     * person box when the child was born in 2013 or later; the
     * parents' own data still fills BRN + DOB + name for যাচাই).
     *
     * @return array{fields:array<string,string>,notes:array<int,string>,village:array}
     */
    function md_build_fields(?array $person, ?array $father, ?array $mother, string $formDob = '', int $officeId = 1356, array $existing = [], int $uid = 0): array
    {
        $fields = [];
        $notes = [];
        $put = static function (string $id, string $v) use (&$fields): void {
            if ($v !== '') {
                $fields[$id] = $v;
            }
        };
        if ($person !== null) {
            $put('personLastBn', (string) $person['nameBn']);
            $put('personLastEn', (string) $person['nameEn']);
            $put('nid', (string) $person['number']);
            $put('dob', (string) $person['dob']);
            $put('thChild', (string) ($person['thChild'] ?? ''));
            if (!empty($person['thChildInvalid'])) {
                $notes[] = 'সন্তান সংখ্যা সঠিক নয় (১–১১) — বসানো হয়নি';
            }
            $put('phone', (string) ($person['phone'] ?? ''));
            if (!empty($person['phoneInvalid'])) {
                $notes[] = 'মোবাইল নম্বর সঠিক নয় — বসানো হয়নি';
            }
            $childDob = (string) ($person['dob'] !== '' ? $person['dob'] : $formDob);
            $childYear = preg_match('/\/(\d{4})$/', $childDob, $m) ? (int) $m[1] : 0;
            if ($childYear >= 2013) {
                $skipped = [];
                if (($person['fatherBn'] !== '' || $person['fatherEn'] !== '')
                    && !($father !== null && ($father['nameBn'] !== '' || $father['nameEn'] !== ''))) {
                    $skipped[] = 'পিতার';
                }
                if (($person['motherBn'] !== '' || $person['motherEn'] !== '')
                    && !($mother !== null && ($mother['nameBn'] !== '' || $mother['nameEn'] !== ''))) {
                    $skipped[] = 'মাতার';
                }
                if ($skipped !== []) {
                    $notes[] = 'জন্ম ২০১৩ বা পরে হওয়ায় ব্যক্তির তথ্য থেকে ' . implode(' ও ', $skipped)
                        . ' নাম বসানো হয়নি — ওই তথ্য দিয়ে যাচাই করুন';
                }
            } else {
                $put('fatherNameBn', (string) $person['fatherBn']);
                $put('fatherNameEn', (string) $person['fatherEn']);
                $put('motherNameBn', (string) $person['motherBn']);
                $put('motherNameEn', (string) $person['motherEn']);
            }
        }
        foreach ([['father', $father, 'পিতার'], ['mother', $mother, 'মাতার']] as [$type, $p, $label]) {
            if ($p === null) {
                continue;
            }
            $put($type . 'NameBn', (string) $p['nameBn']);
            $put($type . 'NameEn', (string) $p['nameEn']);
            if ((string) $p['number'] !== '' && strlen((string) $p['number']) === 17) {
                $put($type . 'Ubrn', (string) $p['number']);
            } elseif ((string) $p['number'] !== '') {
                $notes[] = $label . ' NID নম্বর বসানো হয়নি';
            }
            $put($type . 'Dob', (string) $p['dob']);
        }
        $village = md_resolve_village($person, $father, $mother, $officeId, $existing, $fields, $notes, $uid);
        return ['fields' => $fields, 'notes' => $notes, 'village' => $village];
    }
}

if (!function_exists('md_resolve_village_correction')) {
    /**
     * Same village rule as birth (father first, mother fallback,
     * unmatched signal, force re-post) mapped onto the correction
     * form's address fields: Balua match → office + ward + village
     * select ids; non-Balua / forced custom → manual addrVillage.
     */
    function md_resolve_village_correction(?array $person, ?array $father, ?array $mother, int $officeId, array $existing, array &$fields, array &$notes, int $uid = 0): array
    {
        $info = [
            'status' => 'none', 'source' => '', 'villageBn' => '', 'villageEn' => '',
            'ward' => 0,
            'fatherVillageBn' => trim((string) ($father['villageBn'] ?? '')),
            'motherVillageBn' => trim((string) ($mother['villageBn'] ?? '')),
        ];
        $forced = $person !== null && !empty($person['villageForce'])
            && (trim((string) $person['villageBn']) !== '' || trim((string) $person['villageEn']) !== '');
        $candidates = [];
        if ($forced) {
            $candidates[] = ['person', trim((string) $person['villageBn']), trim((string) $person['villageEn'])];
        } else {
            foreach ([['father', $father], ['mother', $mother]] as [$src, $p]) {
                if ($p !== null && (trim((string) $p['villageBn']) !== '' || trim((string) $p['villageEn']) !== '')) {
                    $candidates[] = [$src, trim((string) $p['villageBn']), trim((string) $p['villageEn'])];
                }
            }
        }
        if ($candidates === []) {
            return $info;
        }
        $fields['office'] = (string) $officeId;
        if ($officeId !== 1356) {
            /* Same ward-then-village match as birth (2026-12-22). */
            foreach ($candidates as [$src, $bn, $en]) {
                $v = md_match_office_village($uid, $officeId, $bn, $en);
                if ($v === null) {
                    continue;
                }
                $wardId = md_sonatola_offices()[$officeId][(int) $v['ward_no']] ?? 0;
                if ($wardId > 0) {
                    $fields['birthPlaceWard'] = (string) $wardId;
                }
                $fields['addrVillageBn'] = (string) $v['village_bn'];
                $fields['addrVillageEn'] = (string) $v['village_en'];
                $fields['birthPlaceVillageBn'] = (string) $v['village_bn'];
                $fields['birthPlaceVillageEn'] = (string) $v['village_en'];
                $fields['addrPostBn'] = (string) $v['post_bn'];
                $fields['addrPostEn'] = (string) $v['post_en'];
                $fields['addrPostCode'] = preg_replace('/\D+/', '', (string) ($v['post_code'] ?? '')) ?? '';
                $fields['claudeVillageUnmatched'] = '';
                $info['status'] = $forced ? 'forced_matched' : 'matched';
                $info['source'] = $src;
                $info['villageBn'] = (string) $v['village_bn'];
                $info['villageEn'] = (string) $v['village_en'];
                $info['ward'] = (int) $v['ward_no'];
                $notes[] = 'গ্রাম বসেছে: ' . $v['village_bn'] . ' (ওয়ার্ড ' . (int) $v['ward_no'] . ')';
                return $info;
            }
            [$src, $bn, $en] = $candidates[0];
            $fields['addrVillageBn'] = $bn !== '' ? $bn : $en;
            $fields['addrVillageEn'] = $en !== '' ? $en : $bn;
            $fields['claudeVillageUnmatched'] = '';
            $info['status'] = $forced ? 'forced_manual' : 'manual';
            $info['source'] = $src;
            $info['villageBn'] = $fields['addrVillageBn'];
            $info['villageEn'] = $fields['addrVillageEn'];
            return $info;
        }
        foreach ($candidates as [$src, $bn, $en]) {
            $area = md_match_village($bn, $en);
            if ($area === null) {
                continue;
            }
            $wardId = md_sonatola_offices()[1356][(int) $area['ward']] ?? (30470 + (int) $area['ward']);
            $fields['birthPlaceWard'] = (string) $wardId;
            $fields['birthPlaceVillage'] = (string) $area['id'];
            $fields['birthPlaceVillageBn'] = (string) $area['bn'];
            $fields['birthPlaceVillageEn'] = (string) $area['en'];
            $fields['addrVillageBn'] = '';
            $fields['addrVillageEn'] = '';
            $fields['claudeVillageUnmatched'] = '';
            $info['status'] = $forced ? 'forced_matched' : 'matched';
            $info['source'] = $src;
            $info['villageBn'] = (string) $area['bn'];
            $info['villageEn'] = (string) $area['en'];
            $info['ward'] = (int) $area['ward'];
            $notes[] = 'গ্রাম বসেছে: ' . $area['bn'] . ' ('
                . ($src === 'father' ? 'পিতার তথ্য থেকে' : ($src === 'mother' ? 'মাতার তথ্য থেকে' : 'বেছে নেওয়া')) . ')';
            return $info;
        }
        if ($forced) {
            [, $bn, $en] = $candidates[0];
            $fields['addrVillageBn'] = $bn !== '' ? $bn : $en;
            $fields['addrVillageEn'] = $en !== '' ? $en : $bn;
            $fields['birthPlaceVillageBn'] = $fields['addrVillageBn'];
            $fields['birthPlaceVillageEn'] = $fields['addrVillageEn'];
            $fields['claudeVillageUnmatched'] = '';
            $info['status'] = 'forced_custom';
            $info['source'] = 'person';
            $info['villageBn'] = $fields['addrVillageBn'];
            $info['villageEn'] = $fields['addrVillageEn'];
            $notes[] = 'গ্রাম বসেছে (নিজে লেখা): ' . $info['villageBn'];
            return $info;
        }
        $hasVillage = trim((string) ($existing['birthPlaceVillage'] ?? '')) !== ''
            || trim((string) ($existing['addrVillageBn'] ?? '')) !== '';
        if ($hasVillage) {
            $info['status'] = 'kept_existing';
            return $info;
        }
        $parts = [];
        if ($info['fatherVillageBn'] !== '') {
            $parts[] = 'পিতার গ্রাম "' . $info['fatherVillageBn'] . '"';
        }
        if ($info['motherVillageBn'] !== '') {
            $parts[] = 'মাতার গ্রাম "' . $info['motherVillageBn'] . '"';
        }
        $fields['claudeVillageUnmatched'] = implode(', ', $parts);
        $info['status'] = 'unmatched';
        $notes[] = 'village_unmatched: ' . implode(', ', $parts)
            . ' — বালুয়ার গ্রামের তালিকায় মেলেনি, গ্রাম ফাঁকা রাখা হয়েছে। WhatsApp-এ অপশন দিয়ে বেছে নেওয়া গ্রাম person.villageBn/villageEn + villageForce:true পাঠান';
        return $info;
    }
}

if (!function_exists('md_build_fields_correction')) {
    /**
     * Correction twin of md_build_fields(): search identity
     * (brn + dob the owner searches with after the captcha) plus
     * the CORRECT values. Gender / nationality / thChild are
     * never taken from Muse (owner decisions 2026-12-13) — the
     * form's own guard stays. Diff-vs-current-record filtering
     * happens when the record is loaded (form side), so the
     * draft simply carries the correct values.
     *
     * @return array{fields:array<string,string>,notes:array<int,string>,village:array}
     */
    function md_build_fields_correction(?array $person, ?array $father, ?array $mother, array $search, int $officeId = 1356, array $existing = [], int $uid = 0): array
    {
        $fields = ['claudeCorrection' => '1'];
        $notes = [];
        $put = static function (string $id, string $v) use (&$fields): void {
            if ($v !== '') {
                $fields[$id] = $v;
            }
        };
        $put('brn', (string) ($search['brn'] ?? ''));
        $put('dob', (string) ($search['dob'] ?? ''));
        if (!empty($search['invalid'])) {
            $notes[] = 'সার্চের নিবন্ধন নম্বর/জন্ম তারিখ সঠিক নয় — বসানো হয়নি';
        }
        if ($person !== null) {
            $put('correctedNameBn', (string) $person['nameBn']);
            $put('correctedNameEn', (string) $person['nameEn']);
            $put('correctedDob', (string) $person['dob']);
            $num = (string) $person['number'];
            if ($num !== '' && strlen($num) !== 17) {
                $put('correctedNid', $num);
            } elseif ($num !== '' && (string) ($search['brn'] ?? '') === '') {
                // A 17-digit person number IS the registration
                // number — it doubles as the search identity.
                $put('brn', $num);
            }
            $put('phone', (string) ($person['phone'] ?? ''));
            if (!empty($person['phoneInvalid'])) {
                $notes[] = 'মোবাইল নম্বর সঠিক নয় — বসানো হয়নি';
            }
            /* Parents skipped ("নেই") or person-only document: the
               corrected parent names come from the person box
               (Muse writes the English spelling itself). */
            if ($father === null || ($father['nameBn'] === '' && $father['nameEn'] === '')) {
                $put('correctedFatherBn', (string) $person['fatherBn']);
                $put('correctedFatherEn', (string) $person['fatherEn']);
            }
            if ($mother === null || ($mother['nameBn'] === '' && $mother['nameEn'] === '')) {
                $put('correctedMotherBn', (string) $person['motherBn']);
                $put('correctedMotherEn', (string) $person['motherEn']);
            }
        }
        if ($father !== null) {
            $put('correctedFatherBn', (string) $father['nameBn']);
            $put('correctedFatherEn', (string) $father['nameEn']);
        }
        if ($mother !== null) {
            $put('correctedMotherBn', (string) $mother['nameBn']);
            $put('correctedMotherEn', (string) $mother['nameEn']);
        }
        $village = md_resolve_village_correction($person, $father, $mother, $officeId, $existing, $fields, $notes, $uid);
        return ['fields' => $fields, 'notes' => $notes, 'village' => $village];
    }
}

if (!function_exists('md_receive_data')) {
    /**
     * Token-authenticated data intake. Merges the extracted fields
     * into the link's draft (existing draft fields not covered by
     * the payload are kept). Never returns existing draft content.
     */
    function md_receive_data(string $rawToken, $payload): array
    {
        $live = md_link_live($rawToken);
        if ($live['link'] === null) {
            return ['ok' => false, 'code' => $live['code']];
        }
        if (!is_array($payload)) {
            return ['ok' => false, 'code' => 'invalid'];
        }
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($json === false || strlen($json) > 16384) {
            return ['ok' => false, 'code' => 'invalid'];
        }
        $person = array_key_exists('person', $payload) ? md_sanitize_person($payload['person']) : null;
        if ($person !== null && !empty($payload['villageForce'])) {
            $person['villageForce'] = true;
        }
        $father = array_key_exists('father', $payload) ? md_sanitize_person($payload['father']) : null;
        $mother = array_key_exists('mother', $payload) ? md_sanitize_person($payload['mother']) : null;
        if (($payload['person'] ?? null) !== null && $person === null && !empty($payload['person'])) {
            return ['ok' => false, 'code' => 'invalid_person'];
        }
        /* Correction search identity: top-level search{brn,dob}
           (or person.searchBrn/searchDob). An invalid value drops
           only the search fields with a note, never the payload. */
        $search = ['brn' => '', 'dob' => '', 'invalid' => false];
        $searchIn = is_array($payload['search'] ?? null) ? $payload['search'] : [];
        $rawBrn = (string) ($searchIn['brn'] ?? ($payload['person']['searchBrn'] ?? ''));
        $rawDob = trim((string) ($searchIn['dob'] ?? ($payload['person']['searchDob'] ?? '')));
        if ($rawBrn !== '' || $rawDob !== '') {
            $bnDigits = ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9'];
            $brn = preg_replace('/\D+/', '', strtr($rawBrn, $bnDigits)) ?? '';
            $dobOk = $rawDob === '' || (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $rawDob, $dm)
                && checkdate((int) $dm[2], (int) $dm[1], (int) $dm[3]));
            if (($rawBrn !== '' && strlen($brn) !== 17) || !$dobOk) {
                $search['invalid'] = true;
            } else {
                $search['brn'] = $brn;
                $search['dob'] = $rawDob;
            }
        }
        if ($person === null && $father === null && $mother === null
            && $search['brn'] === '' && $search['dob'] === '' && !$search['invalid']) {
            return ['ok' => false, 'code' => 'invalid'];
        }
        $link = $live['link'];
        $uid = (int) $link['user_id'];
        $draftId = (int) $link['draft_id'];
        $draft = function_exists('bd_get') ? bd_get($uid, $draftId) : null;
        if ($draft === null) {
            return ['ok' => false, 'code' => 'not_found'];
        }
        $existing = is_array($draft['fields'] ?? null) ? $draft['fields'] : [];
        /* Kind comes from the DRAFT row, never the payload — a
           birth link cannot write correction fields or vice versa. */
        $kind = (string) ($draft['kind'] ?? 'birth') === 'correction' ? 'correction' : 'birth';
        /* Village matching needs the office: the draft's own
           selection first, then the owner's saved default. */
        $officeId = (int) ($existing[$kind === 'correction' ? 'office' : 'officeSelect'] ?? 0);
        if ($officeId <= 0 || !isset(md_sonatola_offices()[$officeId])) {
            $officeId = md_default_office_id($uid);
        }
        $built = $kind === 'correction'
            ? md_build_fields_correction($person, $father, $mother, $search, $officeId, $existing, $uid)
            : md_build_fields($person, $father, $mother, (string) ($existing['dob'] ?? ''), $officeId, $existing, $uid);
        $merged = array_merge($existing, $built['fields']);
        $saved = bd_save($uid, $kind, $draftId, $merged, (string) ($draft['office'] ?? ''), (int) ($draft['updated_ts'] ?? 0));
        if (empty($saved['ok'])) {
            return ['ok' => false, 'code' => (string) ($saved['code'] ?? 'unavailable')];
        }
        /* Merge with what earlier posts on this link supplied —
           a village-only second post must not erase the father/
           mother auto-verify candidates from the first. */
        $supplied = array_values(array_filter(explode(',', (string) ($link['supplied'] ?? ''))));
        foreach (['person' => $person, 'father' => $father, 'mother' => $mother] as $k => $v) {
            if ($v !== null && !in_array($k, $supplied, true)) {
                $supplied[] = $k;
            }
        }
        $db = md_db();
        if ($db !== null) {
            try {
                $st = $db->prepare("UPDATE bdris_claude_links SET status = 'received', supplied = ?, data_received_at = ? WHERE id = ?");
                $st->execute([implode(',', $supplied), date('Y-m-d H:i:s'), (int) $link['id']]);
                md_audit($db, (int) $link['id'], 'data_received:' . implode(',', $supplied));
            } catch (Throwable $e) {
            }
        }
        return [
            'ok' => true, 'code' => 'received', 'draft_id' => $draftId, 'kind' => $kind,
            'fields_filled' => count($built['fields']), 'notes' => $built['notes'],
            'supplied' => $supplied, 'village' => $built['village'],
        ];
    }
}

if (!function_exists('md_process_image')) {
    /**
     * Server-side image rule, mirroring the phone relay pipeline:
     * orientation fix, resize to <=2000px on the long side, JPEG
     * re-encode (strips EXIF). Returns [path, mime, size] or null.
     * Falls back to storing the original when GD is unavailable.
     */
    function md_process_image(string $tmp, string $mime): ?array
    {
        $dir = md_dir();
        $name = bin2hex(random_bytes(16)) . '.jpg';
        $dest = $dir . $name;
        $canGd = function_exists('imagecreatefromjpeg') && function_exists('imagejpeg');
        if (!$canGd) {
            $ext = $mime === 'image/png' ? 'png' : 'jpg';
            $dest = $dir . bin2hex(random_bytes(16)) . '.' . $ext;
            if (!@copy($tmp, $dest)) {
                return null;
            }
            @chmod($dest, 0600);
            return [$dest, $mime, (int) @filesize($dest)];
        }
        $img = $mime === 'image/png' ? @imagecreatefrompng($tmp) : @imagecreatefromjpeg($tmp);
        if ($img === false) {
            return null;
        }
        // Orientation from EXIF (JPEG only), same cases the phone
        // page handles through createImageBitmap.
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($tmp);
            $o = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
            if ($o === 3) {
                $img = imagerotate($img, 180, 0) ?: $img;
            } elseif ($o === 6) {
                $img = imagerotate($img, -90, 0) ?: $img;
            } elseif ($o === 8) {
                $img = imagerotate($img, 90, 0) ?: $img;
            } elseif ($o === 2) {
                imageflip($img, IMG_FLIP_HORIZONTAL);
            } elseif ($o === 4) {
                imageflip($img, IMG_FLIP_VERTICAL);
            }
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $max = 2000;
        if ($w > $max || $h > $max) {
            $scale = $max / max($w, $h);
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $resized = imagecreatetruecolor($nw, $nh);
            $white = imagecolorallocate($resized, 255, 255, 255);
            imagefill($resized, 0, 0, $white);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $resized;
        } elseif ($mime === 'image/png') {
            // Flatten transparency onto white for the JPEG re-encode.
            $flat = imagecreatetruecolor($w, $h);
            $white = imagecolorallocate($flat, 255, 255, 255);
            imagefill($flat, 0, 0, $white);
            imagecopy($flat, $img, 0, 0, 0, 0, $w, $h);
            imagedestroy($img);
            $img = $flat;
        }
        $ok = @imagejpeg($img, $dest, 85);
        imagedestroy($img);
        if (!$ok || !is_file($dest)) {
            @unlink($dest);
            return null;
        }
        @chmod($dest, 0600);
        return [$dest, 'image/jpeg', (int) @filesize($dest)];
    }
}

if (!function_exists('md_receive_file')) {
    /**
     * Token-authenticated attachment intake for one slot
     * ('person' | 'father' | 'mother' — birth has these three;
     * the applicant's paper, e.g. vaccine card, goes to the
     * doctor-certificate attachment type, owner order
     * 2026-12-12). Correction (owner 2026-12-13) takes ALL
     * issue-related files: the same three plus extra1..extra6.
     * A repeat upload for the same slot replaces the pending
     * file; the same image may sit in several slots (person-only
     * document rule).
     */
    function md_receive_file(string $rawToken, string $slot, string $tmp, int $size): array
    {
        $live = md_link_live($rawToken);
        if ($live['link'] === null) {
            return ['ok' => false, 'code' => $live['code']];
        }
        if (!in_array($slot, ['person', 'father', 'mother', 'extra1', 'extra2', 'extra3', 'extra4', 'extra5', 'extra6'], true)) {
            return ['ok' => false, 'code' => 'invalid_slot'];
        }
        $linkDraft = function_exists('bd_get')
            ? bd_get((int) $live['link']['user_id'], (int) $live['link']['draft_id']) : null;
        $draftKind = is_array($linkDraft) && (string) ($linkDraft['kind'] ?? '') === 'correction'
            ? 'correction' : 'birth';
        if ($draftKind !== 'correction' && str_starts_with($slot, 'extra')) {
            return ['ok' => false, 'code' => 'invalid_slot'];
        }
        $cap = function_exists('pr_upload_cap') ? pr_upload_cap() : 5 * 1024 * 1024;
        if ($size <= 0 || $size > $cap || !is_file($tmp)) {
            return ['ok' => false, 'code' => 'too_large'];
        }
        $mime = function_exists('mime_content_type') ? (string) @mime_content_type($tmp) : '';
        if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
            return ['ok' => false, 'code' => 'invalid_type'];
        }
        $processed = md_process_image($tmp, $mime);
        if ($processed === null) {
            return ['ok' => false, 'code' => 'unavailable'];
        }
        [$path, $outMime, $outSize] = $processed;
        $link = $live['link'];
        $db = md_db();
        if ($db === null) {
            @unlink($path);
            return ['ok' => false, 'code' => 'unavailable'];
        }
        $now = date('Y-m-d H:i:s');
        try {
            // Replace any still-pending file for this slot.
            $st = $db->prepare("SELECT id, file_path FROM bdris_draft_files WHERE draft_id = ? AND slot = ? AND status = 'pending'");
            $st->execute([(int) $link['draft_id'], $slot]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $old) {
                if ((string) $old['file_path'] !== '' && is_file((string) $old['file_path'])) {
                    @unlink((string) $old['file_path']);
                }
                $del = $db->prepare('DELETE FROM bdris_draft_files WHERE id = ?');
                $del->execute([(int) $old['id']]);
            }
            if (str_starts_with($slot, 'extra')) {
                $bnDigits = ['১', '২', '৩', '৪', '৫', '৬'];
                $label = 'ইস্যু সম্পর্কিত ফাইল ' . ($bnDigits[(int) substr($slot, 5) - 1] ?? '');
            } elseif ($draftKind === 'correction') {
                $label = $slot === 'person' ? 'ব্যক্তির কাগজ' : ($slot === 'father' ? 'পিতার কাগজ' : 'মাতার কাগজ');
            } else {
                $label = $slot === 'person' ? 'আবেদনকারীর কাগজ' : ($slot === 'father' ? 'পিতার জন্ম সনদ / NID' : 'মাতার জন্ম সনদ / NID');
            }
            $ins = $db->prepare("INSERT INTO bdris_draft_files (draft_id, user_id, slot, attachment_name, file_path, mime, size, status, source, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'muse', ?, ?)");
            $ins->execute([
                (int) $link['draft_id'], (int) $link['user_id'], $slot, $label,
                $path, $outMime, $outSize, $now, $now,
            ]);
            $fileId = (int) $db->lastInsertId();
            $up = $db->prepare("UPDATE bdris_claude_links SET status = 'received' WHERE id = ? AND status = 'pending'");
            $up->execute([(int) $link['id']]);
            md_audit($db, (int) $link['id'], 'file_received:' . $slot);
        } catch (Throwable $e) {
            @unlink($path);
            return ['ok' => false, 'code' => 'unavailable'];
        }
        return ['ok' => true, 'code' => 'received', 'draft_id' => (int) $link['draft_id'], 'file_id' => $fileId, 'slot' => $slot];
    }
}

if (!function_exists('md_file_meta')) {
    function md_file_meta(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'draft_id' => (int) ($row['draft_id'] ?? 0),
            'slot' => (string) ($row['slot'] ?? ''),
            'label' => (string) ($row['attachment_name'] ?? ''),
            'attachment_type' => (int) ($row['attachment_type'] ?? 0),
            'mime' => (string) ($row['mime'] ?? ''),
            'size' => (int) ($row['size'] ?? 0),
            'status' => (string) ($row['status'] ?? ''),
            'source' => (string) ($row['source'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
        ];
    }
}

if (!function_exists('md_files_for_draft')) {
    /** Own draft's files (pending/confirmed/attached), person first. */
    function md_files_for_draft(int $userId, int $draftId): array
    {
        $db = md_db();
        if ($db === null || $userId <= 0 || $draftId <= 0) {
            return [];
        }
        try {
            $st = $db->prepare("SELECT * FROM bdris_draft_files WHERE draft_id = ? AND user_id = ? AND status IN ('pending','confirmed','attached') ORDER BY CASE slot WHEN 'person' THEN 0 WHEN 'father' THEN 1 WHEN 'mother' THEN 2 ELSE 3 END, slot ASC, id ASC");
            $st->execute([$draftId, $userId]);
            return array_map('md_file_meta', $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('md_file_row')) {
    function md_file_row(int $userId, int $fileId): ?array
    {
        $db = md_db();
        if ($db === null || $userId <= 0 || $fileId <= 0) {
            return null;
        }
        try {
            $st = $db->prepare('SELECT * FROM bdris_draft_files WHERE id = ? AND user_id = ? LIMIT 1');
            $st->execute([$fileId, $userId]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            return is_array($row) ? $row : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('md_reject_file')) {
    /** Owner rejects a pending file from the form (thumbnail card). */
    function md_reject_file(int $userId, int $fileId): bool
    {
        $row = md_file_row($userId, $fileId);
        if ($row === null || (string) ($row['status'] ?? '') !== 'pending') {
            return false;
        }
        $db = md_db();
        if ($db === null) {
            return false;
        }
        try {
            $st = $db->prepare("UPDATE bdris_draft_files SET status = 'rejected', file_path = '', updated_at = ? WHERE id = ? AND user_id = ? AND status = 'pending'");
            $st->execute([date('Y-m-d H:i:s'), $fileId, $userId]);
            if ($st->rowCount() > 0) {
                if ((string) $row['file_path'] !== '' && is_file((string) $row['file_path'])) {
                    @unlink((string) $row['file_path']);
                }
                return true;
            }
        } catch (Throwable $e) {
        }
        return false;
    }
}

if (!function_exists('md_mark_attached')) {
    function md_mark_attached(int $userId, int $fileId, int $type, string $typeName): bool
    {
        $db = md_db();
        if ($db === null) {
            return false;
        }
        try {
            $st = $db->prepare("UPDATE bdris_draft_files SET status = 'attached', attachment_type = ?, attachment_name = ?, updated_at = ? WHERE id = ? AND user_id = ? AND status = 'pending'");
            $st->execute([$type, mb_substr($typeName, 0, 220), date('Y-m-d H:i:s'), $fileId, $userId]);
            return $st->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('md_status_for_draft')) {
    /**
     * Owner-side status for the form poll: latest link state, what
     * Muse supplied, which parents are auto-verify candidates, and
     * the draft's files. Own draft only.
     */
    function md_status_for_draft(int $userId, int $draftId): array
    {
        $out = [
            'ok' => true, 'draft_id' => $draftId, 'link_status' => 'none',
            'data_received_at' => '', 'supplied' => [], 'verify' => [],
            'files' => md_files_for_draft($userId, $draftId),
            'pending_files' => 0,
            // Drafts-page received banner names the draft (Group B-1).
            'draft_title' => '', 'draft_kind' => 'birth',
        ];
        if (function_exists('bd_get') && $userId > 0 && $draftId > 0) {
            $meta = bd_get($userId, $draftId);
            if (is_array($meta)) {
                $out['draft_title'] = (string) ($meta['title'] ?? '');
                $out['draft_kind'] = (string) ($meta['kind'] ?? 'birth');
            }
        }
        foreach ($out['files'] as $f) {
            if ($f['status'] === 'pending') {
                $out['pending_files']++;
            }
        }
        $db = md_db();
        if ($db === null || $userId <= 0 || $draftId <= 0) {
            return $out;
        }
        try {
            $st = $db->prepare('SELECT * FROM bdris_claude_links WHERE draft_id = ? AND user_id = ? ORDER BY id DESC LIMIT 1');
            $st->execute([$draftId, $userId]);
            $link = $st->fetch(PDO::FETCH_ASSOC);
            if (is_array($link)) {
                $status = (string) ($link['status'] ?? '');
                $exp = strtotime((string) ($link['expires_at'] ?? ''));
                if (($status === 'pending' || $status === 'received') && $exp !== false && $exp < time()) {
                    $status = 'expired';
                }
                $out['link_status'] = $status;
                $out['link_id'] = (int) $link['id'];
                $out['data_received_at'] = (string) ($link['data_received_at'] ?? '');
                $out['expires_at'] = (string) ($link['expires_at'] ?? '');
                $supplied = array_filter(explode(',', (string) ($link['supplied'] ?? '')));
                $out['supplied'] = array_values($supplied);
                // Auto-verify candidates: parent supplied by Muse,
                // child 2013+, draft holds BRN + DOB + English name.
                if ($out['draft_kind'] === 'birth' && $out['data_received_at'] !== '' && function_exists('bd_get')) {
                    $draft = bd_get($userId, $draftId);
                    $f = is_array($draft['fields'] ?? null) ? $draft['fields'] : [];
                    $year = preg_match('/\/(\d{4})$/', (string) ($f['dob'] ?? ''), $m) ? (int) $m[1] : 0;
                    if ($year >= 2013) {
                        foreach (['father', 'mother'] as $type) {
                            if (!in_array($type, $supplied, true)) {
                                continue;
                            }
                            $ubrn = preg_replace('/\D+/', '', (string) ($f[$type . 'Ubrn'] ?? '')) ?? '';
                            if (strlen($ubrn) === 17
                                && preg_match('/^\d{2}\/\d{2}\/\d{4}$/', (string) ($f[$type . 'Dob'] ?? ''))
                                && trim((string) ($f[$type . 'NameEn'] ?? '')) !== '') {
                                $out['verify'][] = $type;
                            }
                        }
                    }
                }
            }
        } catch (Throwable $e) {
        }
        return $out;
    }
}

if (!function_exists('md_cancel_link')) {
    /** Owner cancels the open link for a draft (form modal button). */
    function md_cancel_link(int $userId, int $draftId): bool
    {
        $db = md_db();
        if ($db === null || $userId <= 0 || $draftId <= 0) {
            return false;
        }
        try {
            $st = $db->prepare("UPDATE bdris_claude_links SET status = 'cancelled' WHERE draft_id = ? AND user_id = ? AND status IN ('pending','received')");
            $st->execute([$draftId, $userId]);
            if ($st->rowCount() > 0) {
                $q = $db->prepare('SELECT id FROM bdris_claude_links WHERE draft_id = ? AND user_id = ? ORDER BY id DESC LIMIT 1');
                $q->execute([$draftId, $userId]);
                md_audit($db, (int) $q->fetchColumn(), 'link_cancelled');
                return true;
            }
        } catch (Throwable $e) {
        }
        return false;
    }
}

if (!function_exists('md_delete_draft_assets')) {
    /**
     * Remove a draft's files + links. Called from bd_delete() and
     * the draft expiry sweep — draft gone means assets gone.
     */
    function md_delete_draft_assets(int $draftId): void
    {
        $db = md_db();
        if ($db === null || $draftId <= 0) {
            return;
        }
        try {
            $st = $db->prepare('SELECT file_path FROM bdris_draft_files WHERE draft_id = ?');
            $st->execute([$draftId]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) ?: [] as $path) {
                if ((string) $path !== '' && is_file((string) $path)) {
                    @unlink((string) $path);
                }
            }
            $del = $db->prepare('DELETE FROM bdris_draft_files WHERE draft_id = ?');
            $del->execute([$draftId]);
            $del = $db->prepare('DELETE FROM bdris_claude_links WHERE draft_id = ?');
            $del->execute([$draftId]);
        } catch (Throwable $e) {
            // Asset cleanup must never break draft deletion.
        }
    }
}

if (!function_exists('md_modal_html')) {
    /**
     * "Muse-কে পাঠান" modal — same relay-modal language as the
     * phone-photo modal on the birth form. Shared by form.php and
     * drafts.php; driven by assets/claude-draft.js.
     */
    function md_modal_html(string $kind = 'birth'): string
    {
        $bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $mins = strtr((string) intdiv(MD_LINK_TTL, 60), array_combine(range(0, 9), $bn));
        $note = $kind === 'correction'
            ? 'নতুন সংশোধন খসড়া তৈরি হয়েছে। এই লিংকটি WhatsApp-এ Muse-কে পাঠান — /update দিয়ে বর্তমান নিবন্ধনসহ ইস্যু সম্পর্কিত সব কাগজ পাঠালে Muse সার্চের নম্বর-তারিখ, সঠিক তথ্য ও ফাইল এই খসড়াতেই পাঠাবে। লিংক দিয়ে পুরনো তথ্য পড়া যাবে না।'
            : 'নতুন খসড়া তৈরি হয়েছে। এই লিংকটি Muse-কে WhatsApp-এ পাঠান — ছবি আগে পাঠানো থাকলে Muse তথ্য ও তিনটি ছবি এই খসড়ায় পাঠিয়ে দেবে। সংযুক্তি হবে আবেদনকারীর কাগজ (চিকিৎসক কর্তৃক ধরনে), পিতা ও মাতার ছবি।';
        return str_replace(['__MD_MINS__', '__MD_NOTE__'], [$mins, $note], <<<'HTML'
<div class="relay-modal hidden" id="claudeModal" role="dialog" aria-modal="true" aria-labelledby="claudeModalTitle">
<div class="relay-box wide">
<div class="relay-head"><span class="relay-hicon" aria-hidden="true"><span class="mi">auto_awesome</span></span><h3 id="claudeModalTitle">Muse-কে পাঠান</h3><button type="button" class="relay-x" id="claudeModalX" aria-label="বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button></div>
<div class="relay-body">
<p class="claude-note" id="claudeNote">__MD_NOTE__</p>
<div class="relay-qrcard">
<div class="relay-qr" id="claudeQr"></div>
<div class="relay-count"><span class="mi" aria-hidden="true">timer</span><b id="claudeCount">__MD_MINS__:০০</b></div>
</div>
<div class="relay-linkrow hidden" id="claudeLinkRow">
<span class="relay-linktext" id="claudeLinkText"></span>
<button type="button" class="relay-copybtn" id="claudeCopyBtn"><span class="mi" aria-hidden="true">content_copy</span><span>কপি</span></button>
</div>
<p class="relay-status" id="claudeStatus" role="status" aria-live="polite">তৈরি হচ্ছে…</p>
</div>
<div class="relay-foot">
<button type="button" class="btn btn-ghost" id="claudeCancelBtn">লিংক বাতিল করুন</button>
<button type="button" class="btn btn-main" id="claudeCloseBtn">বন্ধ করুন</button>
</div>
</div>
</div>
HTML);
    }
}
