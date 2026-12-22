<?php
declare(strict_types=1);

/**
 * Per-user saved villages for BDRIS Tools (owner order 2026-12-12).
 *
 * Balua keeps its hardcoded ward -> village list exactly as before;
 * users of other offices previously typed village + post office by
 * hand on every application. They can now save their own villages
 * per office and pick from a dropdown — selecting one only fills the
 * existing manual fields, so the submitted address format is
 * byte-identical to the hand-typed path.
 */

const UV_LIMIT_PER_OFFICE = 200;

/**
 * Built-in villages for offices that have a permanent list like
 * Balua's (owner order 2026-12-22: Jorgacha, office 1358, the 26
 * villages Jahid had saved, now for every user). Merged into
 * uv_list() so birth + correction dropdowns and village settings
 * all show them; ids are negative and 'builtin' is true, so the UI
 * offers no edit/delete for them. A user's own saved copy of the
 * same ward+village wins and the built-in twin is hidden.
 */
function uv_builtin_villages(int $officeId): array
{
    if ($officeId !== 1358) {
        return [];
    }
    // [ward, village_bn, village_en, post_bn, post_en, post_code]
    $rows = [
        [1, 'শিচারপাড়া', 'SHICHARPARA', 'ভেলুরপাড়া', 'VELURPARA', ''],
        [2, 'খোদাদিলেরপাড়া', 'KHODADILERPARA', 'ভেলুরপাড়া', 'VELURPARA', ''],
        [2, 'বাওইটোনা', 'BAOITONA', 'ভেলুরপাড়া', 'VELURPARA', ''],
        [2, 'মোনারপটল', 'MONARPOTOL', 'হরিখালী', 'HORIKHALI', ''],
        [2, 'হলিদাবগা', 'HOLIDABOGA', 'ভেলুরপাড়া', 'VELURPARA', ''],
        [3, 'জোড়গাছা', 'JORGACHHA', 'ভেলুরপাড়া', 'VELURPARA', ''],
        [3, 'নিমেরপাড়া', 'NIMERPARA', 'ভেলুরপাড়া', 'VELURPARA', ''],
        [3, 'ভেলুরপাড়া', 'VELURPARA', 'ভেলুরপাড়া', 'VELURPARA', ''],
        [4, 'গোসাইবাড়ী', 'GOSAIBARI', 'চরপাড়া হাট', 'CHARPARA HAT', ''],
        [4, 'চরপাড়া', 'CHARPARA', 'চরপাড়া হাট', 'CHARPARA HAT', ''],
        [4, 'সর্জনপাড়া', 'SORJONPARA', 'চরপাড়া হাট', 'CHARPARA HAT', ''],
        [5, 'সোনাকানিয়া', 'SONAKANIA', 'ভেলুরপাড়া', 'VELURPARA', ''],
        [6, 'মধ্য দিঘলকান্দী', 'MODHYO DIGHOLKANDI', 'ভেলুরপাড়া', 'VELURPARA', ''],
        [7, 'করমজা', 'KARAMJA', 'হাট করমজা', 'HAT KARAMJA', ''],
        [7, 'গনসারপাড়া', 'GONSARPARA', 'হাট করমজা', 'HAT KARAMJA', ''],
        [7, 'গ্রাম করমজা', 'GRAM KARAMJA', 'হাট করমজা', 'HAT KARAMJA', ''],
        [7, 'ঠাকুরপাড়া', 'THAKURPARA', 'হাট করমজা', 'HAT KARAMJA', ''],
        [7, 'পশ্চিম করমজা', 'WEST KARAMJA', 'হাট করমজা', 'HAT KARAMJA', ''],
        [7, 'পূর্ব করমজা', 'EAST KARAMJA', 'হাট করমজা', 'HAT KARAMJA', ''],
        [7, 'হাট করমজা', 'HAT KARAMJA', 'হাট করমজা', 'HAT KARAMJA', ''],
        [8, 'উত্তর বয়ড়া', 'NORTH BOYRA', 'চরপাড়া হাট', 'CHARPARA HAT', '5821'],
        [8, 'কুশাহাটা', 'KUSHAHATA', 'চরপাড়া হাট', 'CHARPARA HAT', ''],
        [8, 'কোড়াডাঙ্গা', 'KORADANGA', 'হাট করমজা', 'HAT KARAMJA', ''],
        [8, 'দক্ষিন বয়ড়া', 'SOUTH BOYRA', 'চরপাড়া হাট', 'CHARPARA HAT', ''],
        [8, 'পোড়াপাইকর', 'PORAPAIKOR', 'হাট করমজা', 'HAT KARAMJA', ''],
        [9, 'নওদাবগা', 'NOWDABOGA', 'এস এ কলেজ', 'S A COLLEGE', '5821'],
    ];
    $out = [];
    foreach ($rows as $i => $r) {
        $out[] = [
            'id' => -135800 - $i,
            'office_id' => 1358,
            'ward_no' => $r[0],
            'village_bn' => $r[1],
            'village_en' => $r[2],
            'post_bn' => $r[3],
            'post_en' => $r[4],
            'post_code' => $r[5],
            'builtin' => true,
        ];
    }
    return $out;
}

function uv_db(): ?PDO
{
    $db = function_exists('repdoc_db') ? repdoc_db() : null;
    if (!$db instanceof PDO) {
        return null;
    }
    static $ensured = false;
    if (!$ensured) {
        $ensured = true;
        try {
            $mysql = ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
            $id = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
            $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
            $db->exec("CREATE TABLE IF NOT EXISTS user_villages (
                id $id,
                user_id INT NOT NULL DEFAULT 0,
                office_id INT NOT NULL DEFAULT 0,
                ward_no INT NOT NULL DEFAULT 0,
                village_bn VARCHAR(120) NOT NULL DEFAULT '',
                village_en VARCHAR(120) NOT NULL DEFAULT '',
                post_bn VARCHAR(120) NOT NULL DEFAULT '',
                post_en VARCHAR(120) NOT NULL DEFAULT '',
                post_code VARCHAR(8) NOT NULL DEFAULT '',
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            )$suffix");
            try { $db->exec('CREATE INDEX uv_user_office ON user_villages (user_id, office_id)'); } catch (Throwable $e) {}
        } catch (Throwable $e) {
            // Schema ensure in bootstrap also creates it; callers fail soft.
        }
    }
    return $db;
}

function uv_row(array $r): array
{
    return [
        'id' => (int) $r['id'],
        'office_id' => (int) $r['office_id'],
        'ward_no' => (int) $r['ward_no'],
        'village_bn' => (string) $r['village_bn'],
        'village_en' => (string) $r['village_en'],
        'post_bn' => (string) $r['post_bn'],
        'post_en' => (string) $r['post_en'],
        'post_code' => (string) ($r['post_code'] ?? ''),
    ];
}

/** @return array<int, array> own + built-in villages for one office, ward then name order */
function uv_list(int $uid, int $officeId): array
{
    if ($officeId <= 0) {
        return [];
    }
    $own = [];
    $db = uv_db();
    if ($db && $uid > 0) {
        try {
            $st = $db->prepare('SELECT * FROM user_villages WHERE user_id = ? AND office_id = ? ORDER BY ward_no ASC, village_bn ASC');
            $st->execute([$uid, $officeId]);
            $own = array_map('uv_row', $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
        } catch (Throwable $e) {
            $own = [];
        }
    }
    $seen = [];
    foreach ($own as $v) {
        $seen[$v['ward_no'] . '|' . $v['village_bn']] = true;
    }
    $merged = $own;
    foreach (uv_builtin_villages($officeId) as $v) {
        if (!isset($seen[$v['ward_no'] . '|' . $v['village_bn']])) {
            $merged[] = $v;
        }
    }
    usort($merged, static function (array $a, array $b): int {
        return ($a['ward_no'] <=> $b['ward_no']) ?: strcmp($a['village_bn'], $b['village_bn']);
    });
    return $merged;
}

/**
 * Validate + normalize one village payload.
 * @return array{ok:bool,message?:string,data?:array}
 */
function uv_validate(array $in): array
{
    $bn = trim((string) ($in['village_bn'] ?? ''));
    $en = trim((string) ($in['village_en'] ?? ''));
    $postBn = trim((string) ($in['post_bn'] ?? ''));
    $postEn = trim((string) ($in['post_en'] ?? ''));
    $code = preg_replace('/\D/', '', strtr((string) ($in['post_code'] ?? ''), ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']));
    $ward = (int) ($in['ward_no'] ?? 0);
    $office = (int) ($in['office_id'] ?? 0);
    if ($office <= 0) {
        return ['ok' => false, 'message' => 'কার্যালয় নির্বাচন করুন'];
    }
    if ($ward < 1 || $ward > 99) {
        return ['ok' => false, 'message' => 'ওয়ার্ড নম্বর দিন'];
    }
    if ($bn === '' || $en === '' || $postBn === '' || $postEn === '') {
        return ['ok' => false, 'message' => 'গ্রাম ও ডাকঘরের নাম বাংলায় ও ইংরেজিতে দিন'];
    }
    foreach ([$bn, $en, $postBn, $postEn] as $v) {
        if (mb_strlen($v) > 120) {
            return ['ok' => false, 'message' => 'নাম অনেক লম্বা হয়ে গেছে'];
        }
    }
    if ($code !== '' && strlen($code) !== 4) {
        return ['ok' => false, 'message' => 'পোস্ট কোড ৪ ডিজিটের হতে হবে'];
    }
    return ['ok' => true, 'data' => [
        'office_id' => $office, 'ward_no' => $ward,
        'village_bn' => $bn, 'village_en' => $en,
        'post_bn' => $postBn, 'post_en' => $postEn, 'post_code' => $code,
    ]];
}

/** @return array{ok:bool,message:string,village?:array} */
function uv_save(int $uid, int $id, array $in): array
{
    $v = uv_validate($in);
    if (!$v['ok']) {
        return ['ok' => false, 'message' => $v['message']];
    }
    $d = $v['data'];
    if ($id <= 0) {
        foreach (uv_builtin_villages($d['office_id']) as $b) {
            if ($b['ward_no'] === $d['ward_no'] && $b['village_bn'] === $d['village_bn']) {
                return ['ok' => false, 'message' => 'এই গ্রামটি স্থায়ী তালিকায় আগেই আছে — ড্রপডাউন থেকেই বাছুন'];
            }
        }
    }
    $db = uv_db();
    if (!$db || $uid <= 0) {
        return ['ok' => false, 'message' => 'লগইন প্রয়োজন'];
    }
    $now = date('Y-m-d H:i:s');
    try {
        // Duplicate guard: same office + ward + Bangla name (other row).
        $st = $db->prepare('SELECT id FROM user_villages WHERE user_id = ? AND office_id = ? AND ward_no = ? AND village_bn = ? AND id <> ?');
        $st->execute([$uid, $d['office_id'], $d['ward_no'], $d['village_bn'], $id]);
        if ($st->fetchColumn()) {
            return ['ok' => false, 'message' => 'এই গ্রামটি আগেই সংরক্ষিত আছে'];
        }
        if ($id > 0) {
            $st = $db->prepare('UPDATE user_villages SET office_id = ?, ward_no = ?, village_bn = ?, village_en = ?, post_bn = ?, post_en = ?, post_code = ?, updated_at = ? WHERE id = ? AND user_id = ?');
            $st->execute([$d['office_id'], $d['ward_no'], $d['village_bn'], $d['village_en'], $d['post_bn'], $d['post_en'], $d['post_code'], $now, $id, $uid]);
            if ($st->rowCount() === 0) {
                // No change counts as success only if the row is really ours.
                $chk = $db->prepare('SELECT id FROM user_villages WHERE id = ? AND user_id = ?');
                $chk->execute([$id, $uid]);
                if (!$chk->fetchColumn()) {
                    return ['ok' => false, 'message' => 'গ্রামটি পাওয়া যায়নি'];
                }
            }
        } else {
            $st = $db->prepare('SELECT COUNT(*) FROM user_villages WHERE user_id = ? AND office_id = ?');
            $st->execute([$uid, $d['office_id']]);
            if ((int) $st->fetchColumn() >= UV_LIMIT_PER_OFFICE) {
                return ['ok' => false, 'message' => 'সর্বোচ্চ ' . UV_LIMIT_PER_OFFICE . 'টি গ্রাম সংরক্ষণ করা যায়'];
            }
            $db->prepare('INSERT INTO user_villages (user_id, office_id, ward_no, village_bn, village_en, post_bn, post_en, post_code, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$uid, $d['office_id'], $d['ward_no'], $d['village_bn'], $d['village_en'], $d['post_bn'], $d['post_en'], $d['post_code'], $now, $now]);
            $id = (int) $db->lastInsertId();
        }
        $st = $db->prepare('SELECT * FROM user_villages WHERE id = ? AND user_id = ?');
        $st->execute([$id, $uid]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return ['ok' => true, 'message' => 'গ্রাম সংরক্ষিত হয়েছে', 'village' => $row ? uv_row($row) : null];
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => 'সংরক্ষণ হয়নি, আবার চেষ্টা করুন'];
    }
}

function uv_delete(int $uid, int $id): array
{
    $db = uv_db();
    if (!$db || $uid <= 0 || $id <= 0) {
        return ['ok' => false, 'message' => 'গ্রামটি পাওয়া যায়নি'];
    }
    try {
        $st = $db->prepare('DELETE FROM user_villages WHERE id = ? AND user_id = ?');
        $st->execute([$id, $uid]);
        return $st->rowCount() > 0
            ? ['ok' => true, 'message' => 'গ্রাম মুছে ফেলা হয়েছে']
            : ['ok' => false, 'message' => 'গ্রামটি পাওয়া যায়নি'];
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => 'মোছা হয়নি, আবার চেষ্টা করুন'];
    }
}

/**
 * Autosave a hand-typed village from a birth/correction submit
 * (owner order 2026-12-15): village + ward + post office persist
 * server-side per user+office, so the next application (birth or
 * correction) offers it in the ward-filtered dropdown with the post
 * office auto-filled. Post code may ride inside the post text
 * ("সোনাতলা ৫৮২০" / "Sonatala -5820"); it is split out here.
 * Existing row (same office+ward+village_bn) is refreshed, never
 * duplicated. Fails soft — never blocks the application.
 */
function uv_autosave(int $uid, int $officeId, int $wardNo, string $villageBn, string $villageEn, string $postBn, string $postEn, string $postCode = ''): void
{
    try {
        if ($uid <= 0 || $officeId <= 0 || $officeId === 1356 || $wardNo < 1) {
            return;
        }
        // Built-in village (e.g. Jorgacha): already permanent for
        // everyone, never copy it into the user's own list.
        foreach (uv_builtin_villages($officeId) as $b) {
            if ($b['ward_no'] === $wardNo && $b['village_bn'] === trim($villageBn)) {
                return;
            }
        }
        $bnDigits = ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9'];
        $split = static function (string $post) use ($bnDigits): array {
            $ascii = strtr($post, $bnDigits);
            if (preg_match('/^(.*?)[\s\-]*(\d{4})\s*$/u', trim($ascii), $m) && trim($m[1]) !== '') {
                // Keep original-script name, drop the trailing code.
                $name = preg_replace('/[\s\-]*[0-9০-৯]{4}\s*$/u', '', trim($post));
                return [trim((string) $name), $m[2]];
            }
            return [trim($post), ''];
        };
        [$postBnName, $codeBn] = $split($postBn);
        [$postEnName, $codeEn] = $split($postEn);
        $code = preg_replace('/\D/', '', strtr($postCode, $bnDigits));
        if ($code === '') {
            $code = $codeBn !== '' ? $codeBn : $codeEn;
        }
        $in = [
            'office_id' => $officeId, 'ward_no' => $wardNo,
            'village_bn' => trim($villageBn), 'village_en' => trim($villageEn),
            'post_bn' => $postBnName, 'post_en' => $postEnName, 'post_code' => $code,
        ];
        $db = uv_db();
        if (!$db) {
            return;
        }
        $st = $db->prepare('SELECT id FROM user_villages WHERE user_id = ? AND office_id = ? AND ward_no = ? AND village_bn = ?');
        $st->execute([$uid, $officeId, $wardNo, $in['village_bn']]);
        $existing = (int) ($st->fetchColumn() ?: 0);
        uv_save($uid, $existing, $in);
    } catch (Throwable $e) {
        // Autosave must never break a submit.
    }
}
