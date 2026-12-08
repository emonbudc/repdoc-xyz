<?php
declare(strict_types=1);

/**
 * Repdoc — BDRIS photo relay core (Phase 2, step 2ka).
 *
 * A phone supplies an attachment photo for a form the operator is
 * filling in on a laptop/desktop browser:
 *
 *   laptop form  ──create──▶  relay token (10 min, single use)
 *   phone        ──scan QR──▶  token-only page (no login, no applicant
 *                              data — only the attachment name)
 *   phone        ──upload──▶  photo stored under love/relay/ (0600)
 *   laptop form  ──poll────▶  the laptop's OWN BDRIS session uploads
 *                              the photo to BDRIS (ff_action_relay_poll
 *                              in form.php); the phone never talks to
 *                              BDRIS directly.
 *
 * Storage: one row per token in photo_relay_tokens on the shared
 * central DB (repdoc_db(), MySQL live / SQLite fallback — the same
 * dual-dialect approach as src/bdris_apps.php). Only the SHA-256 hash
 * of a token is stored; the raw token exists in the QR / phone URL
 * and in the laptop page's memory, nowhere else. Tests may inject a
 * PDO through $GLOBALS['PR_PDO'] and a storage dir through
 * $GLOBALS['PR_DIR'].
 *
 * Token model (column `mode`):
 *   'single'  — the original flow: one token, one attachment slot,
 *               one upload, 10-minute life (pr_create).
 *   'session' — one parent token whose QR opens a phone page listing
 *               EVERY empty attachment slot of the form session
 *               (15-minute life, pr_create_session). Each slot is its
 *               own row with mode='slot' and session_id=<parent id>;
 *               a slot row's hash is SHA-256(sessionRaw . ':' . type)
 *               — derived server-side, never exposed in a URL. Each
 *               slot still accepts exactly one upload. The parent is
 *               consumed when every slot is consumed, and expires
 *               with its slots.
 *
 * Feature flag: site_settings key `photo_relay_enabled` ('1'/'0'),
 * read through the bdris_tools settings store when available. The
 * feature is enabled when the key has never been set (the owner
 * ordered it built); setting it to '0' is the kill switch.
 *
 * QR rendering: the repo's vendored phpqrcode copy
 * (tools/bdris-tools/assets/phpqrcode, LGPL 3 — see its LICENSE).
 * Tokens are never sent to an external QR service.
 */

if (!function_exists('pr_db')) {
    function pr_db(): ?PDO
    {
        if (isset($GLOBALS['PR_PDO']) && $GLOBALS['PR_PDO'] instanceof PDO) {
            pr_db_ensure($GLOBALS['PR_PDO']);
            return $GLOBALS['PR_PDO'];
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
                    pr_db_ensure($db);
                    $pdo = $db;
                }
            }
        } catch (Throwable $e) {
            $pdo = null;
        }
        return $pdo;
    }
}

if (!function_exists('pr_db_ensure')) {
    /** Create the photo_relay_tokens table + indexes when missing (idempotent). */
    function pr_db_ensure(PDO $db): void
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
            $db->exec("CREATE TABLE IF NOT EXISTS photo_relay_tokens (
                id $id,
                token_hash VARCHAR(64) NOT NULL UNIQUE,
                user_id INT NOT NULL DEFAULT 0,
                form_kind VARCHAR(16) NOT NULL DEFAULT 'birth',
                state_ref VARCHAR(64) NOT NULL DEFAULT '',
                mode VARCHAR(16) NOT NULL DEFAULT 'single',
                session_id INT NOT NULL DEFAULT 0,
                attachment_type INT NOT NULL DEFAULT 0,
                attachment_name $text NOT NULL DEFAULT '',
                status VARCHAR(16) NOT NULL DEFAULT 'pending',
                file_path $text NOT NULL DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                expires_at DATETIME NULL,
                received_at DATETIME NULL,
                consumed_at DATETIME NULL
            )$suffix");
            // Session-model columns on tables created before they existed.
            foreach ([
                "ALTER TABLE photo_relay_tokens ADD COLUMN mode VARCHAR(16) NOT NULL DEFAULT 'single'",
                'ALTER TABLE photo_relay_tokens ADD COLUMN session_id INT NOT NULL DEFAULT 0',
            ] as $sql) {
                try {
                    $db->exec($sql);
                } catch (Throwable $e) {
                    // Column already present — fine.
                }
            }
            foreach ([
                'CREATE INDEX pr_user_status ON photo_relay_tokens (user_id, status)',
                'CREATE INDEX pr_status_exp ON photo_relay_tokens (status, expires_at)',
                'CREATE INDEX pr_session ON photo_relay_tokens (session_id)',
            ] as $sql) {
                try {
                    $db->exec($sql);
                } catch (Throwable $e) {
                    // MySQL has no CREATE INDEX IF NOT EXISTS — a duplicate is fine.
                }
            }
        } catch (Throwable $e) {
            // Relay stays unavailable; callers surface a plain error.
        }
    }
}

if (!function_exists('pr_enabled')) {
    /** Feature flag: site_settings `photo_relay_enabled`, default ON. */
    function pr_enabled(): bool
    {
        try {
            if (function_exists('bdris_tools_db_get')) {
                $v = bdris_tools_db_get('photo_relay_enabled');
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

if (!function_exists('pr_dir')) {
    /** Relay photo storage — inside love/ (never web-served), 0700. */
    function pr_dir(): string
    {
        if (isset($GLOBALS['PR_DIR']) && (string) $GLOBALS['PR_DIR'] !== '') {
            $dir = rtrim((string) $GLOBALS['PR_DIR'], '/') . '/';
        } else {
            $base = defined('REPDOC_LOVE') ? REPDOC_LOVE : (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'love');
            $dir = rtrim((string) $base, '/\\') . DIRECTORY_SEPARATOR . 'relay' . DIRECTORY_SEPARATOR;
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        return $dir;
    }
}

if (!function_exists('pr_upload_cap')) {
    /** Same cap rule as the birth form's ff_upload_cap() (5 MB, ini-aware). */
    function pr_upload_cap(): int
    {
        $ini = static function (string $v): int {
            $v = trim($v);
            if ($v === '') {
                return 0;
            }
            $unit = strtolower(substr($v, -1));
            $mult = ['k' => 1024, 'm' => 1048576, 'g' => 1073741824][$unit] ?? 1;
            return (int) round((float) $v * $mult);
        };
        $cap = 5 * 1024 * 1024;
        $up = $ini((string) ini_get('upload_max_filesize'));
        if ($up > 0) {
            $cap = min($cap, $up);
        }
        $post = $ini((string) ini_get('post_max_size'));
        if ($post > 0) {
            $cap = min($cap, max(0, $post - 262144));
        }
        return $cap;
    }
}

if (!function_exists('pr_hash')) {
    function pr_hash(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }
}

if (!function_exists('pr_is_expired')) {
    function pr_is_expired(array $row): bool
    {
        $exp = strtotime((string) ($row['expires_at'] ?? ''));
        return $exp === false || $exp < time();
    }
}

if (!function_exists('pr_cleanup')) {
    /**
     * Opportunistic cleanup (called on token create + phone page load):
     * pending/received tokens past their expiry become `expired` and
     * their stored photo is deleted; terminal rows older than a day
     * are removed. No cron needed.
     */
    function pr_cleanup(): void
    {
        $db = pr_db();
        if ($db === null) {
            return;
        }
        try {
            $now = date('Y-m-d H:i:s');
            $st = $db->prepare("SELECT id, file_path FROM photo_relay_tokens WHERE status IN ('pending','received') AND expires_at IS NOT NULL AND expires_at < ?");
            $st->execute([$now]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows ?: [] as $row) {
                $path = (string) ($row['file_path'] ?? '');
                if ($path !== '' && is_file($path)) {
                    @unlink($path);
                }
                $up = $db->prepare("UPDATE photo_relay_tokens SET status = 'expired', file_path = '' WHERE id = ?");
                $up->execute([(int) $row['id']]);
            }
            $dayAgo = date('Y-m-d H:i:s', time() - 86400);
            $del = $db->prepare("DELETE FROM photo_relay_tokens WHERE status IN ('consumed','expired') AND created_at < ?");
            $del->execute([$dayAgo]);
        } catch (Throwable $e) {
            // Cleanup must never break a page.
        }
    }
}

if (!function_exists('pr_create')) {
    /**
     * Mint a relay token for one attachment slot.
     *
     * @return array{raw:string,row:array<string,mixed>}|null
     */
    function pr_create(int $userId, string $formKind, string $stateRef, int $type, string $typeName): ?array
    {
        $db = pr_db();
        if ($db === null || $userId <= 0 || $type <= 0) {
            return null;
        }
        pr_cleanup();
        $raw = bin2hex(random_bytes(32));
        $now = time();
        try {
            $st = $db->prepare('INSERT INTO photo_relay_tokens (token_hash, user_id, form_kind, state_ref, attachment_type, attachment_name, status, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, \'pending\', ?, ?)');
            $st->execute([
                pr_hash($raw),
                $userId,
                $formKind !== '' ? $formKind : 'birth',
                $stateRef,
                $type,
                mb_substr($typeName, 0, 220),
                date('Y-m-d H:i:s', $now),
                date('Y-m-d H:i:s', $now + 600),
            ]);
            $row = pr_find($raw);
            return $row === null ? null : ['raw' => $raw, 'row' => $row];
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('pr_create_session')) {
    /**
     * Mint a session token covering several attachment slots at once.
     *
     * $slots: list of ['type' => int, 'name' => string] (deduped by
     * type here; at most 10). Creates one parent row (mode='session',
     * 15-minute life) plus one slot row per attachment type
     * (mode='slot', session_id=parent id, hash derived from the raw
     * session token — never exposed).
     *
     * @return array{raw:string,row:array<string,mixed>,slots:array<int,array<string,mixed>>}|null
     */
    function pr_create_session(int $userId, string $formKind, string $stateRef, array $slots): ?array
    {
        $db = pr_db();
        if ($db === null || $userId <= 0) {
            return null;
        }
        $clean = [];
        foreach ($slots as $s) {
            $type = (int) ($s['type'] ?? 0);
            if ($type <= 0 || isset($clean[$type])) {
                continue;
            }
            $clean[$type] = ['type' => $type, 'name' => mb_substr(trim((string) ($s['name'] ?? '')), 0, 220)];
            if (count($clean) >= 10) {
                break;
            }
        }
        if ($clean === []) {
            return null;
        }
        pr_cleanup();
        $raw = bin2hex(random_bytes(32));
        $now = time();
        $created = date('Y-m-d H:i:s', $now);
        $expires = date('Y-m-d H:i:s', $now + 900);
        $kind = $formKind !== '' ? $formKind : 'birth';
        try {
            $st = $db->prepare("INSERT INTO photo_relay_tokens (token_hash, user_id, form_kind, state_ref, mode, session_id, attachment_type, attachment_name, status, created_at, expires_at) VALUES (?, ?, ?, ?, 'session', 0, 0, '', 'pending', ?, ?)");
            $st->execute([pr_hash($raw), $userId, $kind, $stateRef, $created, $expires]);
            $parentId = (int) $db->lastInsertId();
            if ($parentId <= 0) {
                return null;
            }
            $ins = $db->prepare("INSERT INTO photo_relay_tokens (token_hash, user_id, form_kind, state_ref, mode, session_id, attachment_type, attachment_name, status, created_at, expires_at) VALUES (?, ?, ?, ?, 'slot', ?, ?, ?, 'pending', ?, ?)");
            foreach ($clean as $s) {
                $ins->execute([
                    pr_hash($raw . ':' . $s['type']),
                    $userId,
                    $kind,
                    $stateRef,
                    $parentId,
                    $s['type'],
                    $s['name'] !== '' ? $s['name'] : ('সংযুক্তি #' . $s['type']),
                    $created,
                    $expires,
                ]);
            }
            $row = pr_find($raw);
            if ($row === null) {
                return null;
            }
            return ['raw' => $raw, 'row' => $row, 'slots' => pr_session_slots($parentId)];
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('pr_session_slots')) {
    /** All slot rows of a session parent, in creation order. */
    function pr_session_slots(int $parentId): array
    {
        $db = pr_db();
        if ($db === null || $parentId <= 0) {
            return [];
        }
        try {
            $st = $db->prepare("SELECT * FROM photo_relay_tokens WHERE session_id = ? AND mode = 'slot' ORDER BY id ASC");
            $st->execute([$parentId]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('pr_slot_find')) {
    /** The slot row of a session for one attachment type, or null. */
    function pr_slot_find(int $parentId, int $type): ?array
    {
        foreach (pr_session_slots($parentId) as $slot) {
            if ((int) ($slot['attachment_type'] ?? 0) === $type) {
                return $slot;
            }
        }
        return null;
    }
}

if (!function_exists('pr_create_session_open')) {
    /**
     * Mint a session parent with NO pre-created slots (correction
     * form model): the phone picks the attachment type per photo, and
     * each slot row is created at upload time by
     * pr_session_slot_create(). 15-minute life, as with
     * pr_create_session().
     *
     * @return array{raw:string,row:array<string,mixed>}|null
     */
    function pr_create_session_open(int $userId, string $formKind, string $stateRef): ?array
    {
        $db = pr_db();
        if ($db === null || $userId <= 0) {
            return null;
        }
        pr_cleanup();
        $raw = bin2hex(random_bytes(32));
        $now = time();
        try {
            $st = $db->prepare("INSERT INTO photo_relay_tokens (token_hash, user_id, form_kind, state_ref, mode, session_id, attachment_type, attachment_name, status, created_at, expires_at) VALUES (?, ?, ?, ?, 'session', 0, 0, '', 'pending', ?, ?)");
            $st->execute([
                pr_hash($raw),
                $userId,
                $formKind !== '' ? $formKind : 'birth',
                $stateRef,
                date('Y-m-d H:i:s', $now),
                date('Y-m-d H:i:s', $now + 900),
            ]);
            $row = pr_find($raw);
            return $row === null ? null : ['raw' => $raw, 'row' => $row];
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('pr_session_slot_create')) {
    /**
     * Create (or fetch) the slot row for one attachment type inside an
     * open session — used when slots are NOT pre-created (correction):
     * the phone supplies the type at upload time. The slot hash is
     * derived exactly like pre-created slots for the FIRST photo of a
     * type (SHA-256(raw . ':' . type)); repeat photos of the same
     * type — allowed on the correction form, where uploads append —
     * derive SHA-256(raw . ':' . type . ':' . n) for n = 2, 3, …
     * Returns the slot row (status 'pending' when freshly created).
     */
    function pr_session_slot_create(array $parent, string $rawToken, int $type, string $typeName): ?array
    {
        $db = pr_db();
        $parentId = (int) ($parent['id'] ?? 0);
        if ($db === null || $parentId <= 0 || $type <= 0) {
            return null;
        }
        $existing = 0;
        foreach (pr_session_slots($parentId) as $s) {
            if ((int) ($s['attachment_type'] ?? 0) === $type) {
                $existing++;
            }
        }
        for ($n = $existing + 1; $n <= $existing + 3; $n++) {
            $derived = $n === 1 ? ($rawToken . ':' . $type) : ($rawToken . ':' . $type . ':' . $n);
            $hash = pr_hash($derived);
            try {
                $st = $db->prepare('SELECT * FROM photo_relay_tokens WHERE token_hash = ?');
                $st->execute([$hash]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if (is_array($row)) {
                    return $row;
                }
                $ins = $db->prepare("INSERT INTO photo_relay_tokens (token_hash, user_id, form_kind, state_ref, mode, session_id, attachment_type, attachment_name, status, created_at, expires_at) VALUES (?, ?, ?, ?, 'slot', ?, ?, ?, 'pending', ?, ?)");
                $ins->execute([
                    $hash,
                    (int) ($parent['user_id'] ?? 0),
                    (string) ($parent['form_kind'] ?? ''),
                    (string) ($parent['state_ref'] ?? ''),
                    $parentId,
                    $type,
                    mb_substr($typeName, 0, 220),
                    date('Y-m-d H:i:s'),
                    (string) ($parent['expires_at'] ?? date('Y-m-d H:i:s', time() + 900)),
                ]);
                $st = $db->prepare('SELECT * FROM photo_relay_tokens WHERE token_hash = ?');
                $st->execute([$hash]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                return is_array($row) ? $row : null;
            } catch (Throwable $e) {
                // Hash collision (concurrent create) — try the next suffix.
                continue;
            }
        }
        return null;
    }
}

if (!function_exists('pr_session_expire')) {
    /**
     * Expire a whole session: parent + every open slot; stored photos
     * of received-but-unconsumed slots are deleted.
     */
    function pr_session_expire(int $parentId): void
    {
        $db = pr_db();
        if ($db === null || $parentId <= 0) {
            return;
        }
        try {
            foreach (pr_session_slots($parentId) as $slot) {
                if (!in_array((string) ($slot['status'] ?? ''), ['pending', 'received'], true)) {
                    continue;
                }
                $path = (string) ($slot['file_path'] ?? '');
                if ($path !== '' && is_file($path)) {
                    @unlink($path);
                }
                $up = $db->prepare("UPDATE photo_relay_tokens SET status = 'expired', file_path = '' WHERE id = ? AND status IN ('pending','received')");
                $up->execute([(int) $slot['id']]);
            }
            $up = $db->prepare("UPDATE photo_relay_tokens SET status = 'expired' WHERE id = ? AND status IN ('pending','received')");
            $up->execute([$parentId]);
        } catch (Throwable $e) {
            // Expiry must never break a page.
        }
    }
}

if (!function_exists('pr_session_finish')) {
    /**
     * Mark the session parent consumed once EVERY slot is consumed.
     * Returns true when the session is complete.
     */
    function pr_session_finish(int $parentId): bool
    {
        $slots = pr_session_slots($parentId);
        if ($slots === []) {
            return false;
        }
        foreach ($slots as $slot) {
            if ((string) ($slot['status'] ?? '') !== 'consumed') {
                return false;
            }
        }
        $db = pr_db();
        if ($db === null) {
            return false;
        }
        try {
            $st = $db->prepare("UPDATE photo_relay_tokens SET status = 'consumed', consumed_at = ? WHERE id = ? AND status = 'pending'");
            $st->execute([date('Y-m-d H:i:s'), $parentId]);
        } catch (Throwable $e) {
            // Non-fatal.
        }
        return true;
    }
}

if (!function_exists('pr_cancel_for_state')) {
    /**
     * Cancel every open relay token (single + session parents + their
     * slots) bound to one form state — used when the form is submitted
     * successfully, i.e. the step has moved on and no more photos may
     * arrive for it. Stored photos of received rows are deleted.
     */
    function pr_cancel_for_state(int $userId, string $stateRef): void
    {
        $db = pr_db();
        if ($db === null || $userId <= 0 || $stateRef === '') {
            return;
        }
        try {
            $st = $db->prepare("SELECT id, file_path FROM photo_relay_tokens WHERE user_id = ? AND state_ref = ? AND status IN ('pending','received')");
            $st->execute([$userId, $stateRef]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows ?: [] as $row) {
                $path = (string) ($row['file_path'] ?? '');
                if ($path !== '' && is_file($path)) {
                    @unlink($path);
                }
                $up = $db->prepare("UPDATE photo_relay_tokens SET status = 'expired', file_path = '' WHERE id = ?");
                $up->execute([(int) $row['id']]);
            }
        } catch (Throwable $e) {
            // Cancellation must never break a submit.
        }
    }
}

if (!function_exists('pr_find')) {
    /** Look a token row up by its RAW token (hash compared server-side). */
    function pr_find(string $rawToken): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
            return null;
        }
        $db = pr_db();
        if ($db === null) {
            return null;
        }
        try {
            $st = $db->prepare('SELECT * FROM photo_relay_tokens WHERE token_hash = ?');
            $st->execute([pr_hash($rawToken)]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            return is_array($row) ? $row : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('pr_get')) {
    function pr_get(int $id): ?array
    {
        $db = pr_db();
        if ($db === null || $id <= 0) {
            return null;
        }
        try {
            $st = $db->prepare('SELECT * FROM photo_relay_tokens WHERE id = ?');
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            return is_array($row) ? $row : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('pr_mark_received')) {
    /** pending → received, recording where the uploaded photo lives. */
    function pr_mark_received(int $id, string $filePath): bool
    {
        $db = pr_db();
        if ($db === null) {
            return false;
        }
        try {
            $st = $db->prepare("UPDATE photo_relay_tokens SET status = 'received', file_path = ?, received_at = ? WHERE id = ? AND status = 'pending'");
            $st->execute([$filePath, date('Y-m-d H:i:s'), $id]);
            return $st->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('pr_mark_consumed')) {
    /** received → consumed, once the laptop session has taken the photo into BDRIS. */
    function pr_mark_consumed(int $id): bool
    {
        $db = pr_db();
        if ($db === null) {
            return false;
        }
        try {
            $st = $db->prepare("UPDATE photo_relay_tokens SET status = 'consumed', consumed_at = ?, file_path = '' WHERE id = ? AND status = 'received'");
            $st->execute([date('Y-m-d H:i:s'), $id]);
            return $st->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('pr_mark_expired')) {
    function pr_mark_expired(int $id): bool
    {
        $db = pr_db();
        if ($db === null) {
            return false;
        }
        try {
            $st = $db->prepare("UPDATE photo_relay_tokens SET status = 'expired', file_path = '' WHERE id = ? AND status IN ('pending','received')");
            $st->execute([$id]);
            return $st->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('pr_qr_svg')) {
    /**
     * Render a QR code for $text as an SVG string, fully locally
     * (vendored phpqrcode — the token never leaves the server).
     * Returns '' when rendering fails.
     */
    function pr_qr_svg(string $text): string
    {
        $lib = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR
            . 'bdris-tools' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR
            . 'phpqrcode' . DIRECTORY_SEPARATOR . 'qrlib.php';
        if (!is_file($lib)) {
            return '';
        }
        $old = error_reporting(0);
        try {
            require_once $lib;
            $tmp = tempnam(sys_get_temp_dir(), 'repdoc-qr-');
            if ($tmp === false) {
                return '';
            }
            QRcode::svg($text, $tmp, QR_ECLEVEL_M, 6, 2);
            $svg = is_file($tmp) ? (string) @file_get_contents($tmp) : '';
            @unlink($tmp);
            return $svg;
        } catch (Throwable $e) {
            return '';
        } finally {
            error_reporting($old);
        }
    }
}
