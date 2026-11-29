<?php
declare(strict_types=1);

/**
 * মাতৃত্বকালীন (Lactating) ভাতা প্যাকেজ — engine.
 *
 * One saved package (one month's beneficiary list) renders three
 * documents: the meeting resolution (রেজোলিউশন), the forwarding letter
 * (ফরওয়ার্ডিং) and the attestation (প্রত্যয়নপত্র). Admin-only tool —
 * no charge. Document wording follows the office's own samples,
 * rewritten in Unicode Bangla (the samples were partly Bijoy/ANSI).
 *
 * Storage: one row per package in lactating_packages; the whole form
 * payload lives in data_json so the three documents always agree.
 */

if (!function_exists('lactating_ensure_table')) {
    function lactating_ensure_table(): void
    {
        $db = repdoc_db();
        if (!$db) return;
        try {
            $mysql = ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
            $idCol = $mysql
                ? 'INT AUTO_INCREMENT PRIMARY KEY'
                : 'INTEGER PRIMARY KEY AUTOINCREMENT';
            // The utf8mb4 suffix matters: without it the table inherits the
            // database default charset (latin1 on this host), and every
            // insert holding Bangla text fails with SQLSTATE 22007/1366.
            $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
            $db->exec(
                'CREATE TABLE IF NOT EXISTS lactating_packages (
                    id ' . $idCol . ',
                    user_id INTEGER NOT NULL,
                    month_label TEXT NOT NULL DEFAULT \'\',
                    fiscal_year TEXT NOT NULL DEFAULT \'\',
                    data_json TEXT NOT NULL,
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL
                )' . $suffix
            );
            if ($mysql) {
                // Repair a table created before the charset fix.
                $coll = $db->query("SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lactating_packages'")->fetchColumn();
                if ($coll !== false && stripos((string) $coll, 'utf8mb4') !== 0) {
                    $db->exec('ALTER TABLE lactating_packages CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                }
            }
        } catch (Throwable $e) {}
    }
}

if (!function_exists('lactating_bn_words')) {
    /** Bangla words for 0–100 (for "১০ (দশ) জন" style counts). */
    function lactating_bn_words(int $n): string
    {
        static $words = [
            0 => 'শূন্য', 1 => 'এক', 2 => 'দুই', 3 => 'তিন', 4 => 'চার', 5 => 'পাঁচ',
            6 => 'ছয়', 7 => 'সাত', 8 => 'আট', 9 => 'নয়', 10 => 'দশ',
            11 => 'এগারো', 12 => 'বারো', 13 => 'তেরো', 14 => 'চৌদ্দ', 15 => 'পনেরো',
            16 => 'ষোলো', 17 => 'সতেরো', 18 => 'আঠারো', 19 => 'উনিশ', 20 => 'বিশ',
            21 => 'একুশ', 22 => 'বাইশ', 23 => 'তেইশ', 24 => 'চব্বিশ', 25 => 'পঁচিশ',
            26 => 'ছাব্বিশ', 27 => 'সাতাশ', 28 => 'আঠাশ', 29 => 'ঊনত্রিশ', 30 => 'ত্রিশ',
            31 => 'একত্রিশ', 32 => 'বত্রিশ', 33 => 'তেত্রিশ', 34 => 'চৌত্রিশ', 35 => 'পঁয়ত্রিশ',
            36 => 'ছত্রিশ', 37 => 'সাঁইত্রিশ', 38 => 'আটত্রিশ', 39 => 'ঊনচল্লিশ', 40 => 'চল্লিশ',
            41 => 'একচল্লিশ', 42 => 'বিয়াল্লিশ', 43 => 'তেতাল্লিশ', 44 => 'চুয়াল্লিশ', 45 => 'পঁয়তাল্লিশ',
            46 => 'ছেচল্লিশ', 47 => 'সাতচল্লিশ', 48 => 'আটচল্লিশ', 49 => 'ঊনপঞ্চাশ', 50 => 'পঞ্চাশ',
            51 => 'একান্ন', 52 => 'বাহান্ন', 53 => 'তিপ্পান্ন', 54 => 'চুয়ান্ন', 55 => 'পঞ্চান্ন',
            56 => 'ছাপ্পান্ন', 57 => 'সাতান্ন', 58 => 'আটান্ন', 59 => 'ঊনষাট', 60 => 'ষাট',
            61 => 'একষট্টি', 62 => 'বাষট্টি', 63 => 'তেষট্টি', 64 => 'চৌষট্টি', 65 => 'পঁয়ষট্টি',
            66 => 'ছেষট্টি', 67 => 'সাতষট্টি', 68 => 'আটষট্টি', 69 => 'ঊনসত্তর', 70 => 'সত্তর',
            71 => 'একাত্তর', 72 => 'বাহাত্তর', 73 => 'তিয়াত্তর', 74 => 'চুয়াত্তর', 75 => 'পঁচাত্তর',
            76 => 'ছিয়াত্তর', 77 => 'সাতাত্তর', 78 => 'আটাত্তর', 79 => 'ঊনআশি', 80 => 'আশি',
            81 => 'একাশি', 82 => 'বিরাশি', 83 => 'তিরাশি', 84 => 'চুরাশি', 85 => 'পঁচাশি',
            86 => 'ছিয়াশি', 87 => 'সাতাশি', 88 => 'আটাশি', 89 => 'ঊননব্বই', 90 => 'নব্বই',
            91 => 'একানব্বই', 92 => 'বিরানব্বই', 93 => 'তিরানব্বই', 94 => 'চুরানব্বই', 95 => 'পঁচানব্বই',
            96 => 'ছিয়ানব্বই', 97 => 'সাতানব্বই', 98 => 'আটানব্বই', 99 => 'নিরানব্বই', 100 => 'একশত',
        ];
        return $words[$n] ?? (string) $n;
    }
}

if (!function_exists('lactating_bn_month_name')) {
    function lactating_bn_month_name(int $m): string
    {
        $names = [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন',
                  'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
        return $names[$m] ?? '';
    }
}

if (!function_exists('lactating_month_label')) {
    /** '2025-12' → 'ডিসেম্বর/২০২৫' (the label printed in the documents). */
    function lactating_month_label(string $ym): string
    {
        if (!preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) return '';
        return lactating_bn_month_name((int) $m[2]) . '/' . repdoc_bn_digits($m[1]);
    }
}

if (!function_exists('lactating_fy_for_ym')) {
    /** Bangladesh FY runs Jul–Jun: '2026-11' → '২০২৬-২৭'. */
    function lactating_fy_for_ym(string $ym): string
    {
        if (!preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) return '';
        $start = ((int) $m[2] >= 7) ? (int) $m[1] : (int) $m[1] - 1;
        return repdoc_bn_digits((string) $start) . '-' . repdoc_bn_digits(substr((string) ($start + 1), -2));
    }
}

if (!function_exists('lactating_fiscal_years')) {
    /** The 10 fiscal-year options for the form's dropdown. */
    function lactating_fiscal_years(): array
    {
        $out = [];
        for ($y = 2026; $y <= 2035; $y++) {
            $out[] = repdoc_bn_digits((string) $y) . '-' . repdoc_bn_digits(substr((string) ($y + 1), -2));
        }
        return $out;
    }
}

if (!function_exists('lactating_fmt_date')) {
    /** ISO '2026-01-08' → '০৮/০১/২০২৬'; free text passes through with Bangla digits. */
    function lactating_fmt_date(string $v): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) {
            return repdoc_bn_digits($m[3] . '/' . $m[2] . '/' . $m[1]);
        }
        return repdoc_bn_digits($v);
    }
}

if (!function_exists('lactating_count_phrase')) {
    /** "১০ (দশ)" — Bangla digits + words, as used in the sample documents. */
    function lactating_count_phrase(int $n): string
    {
        return repdoc_bn_digits((string) $n) . ' (' . lactating_bn_words($n) . ')';
    }
}

if (!function_exists('lactating_clean')) {
    function lactating_clean(string $value, int $max = 200): string
    {
        $value = str_replace(["\r\n", "\r", "\n", "\t"], ' ', trim($value));
        $value = strip_tags($value);
        $value = (string) preg_replace('/\s+/u', ' ', $value);
        return trim(mb_substr($value, 0, $max, 'UTF-8'));
    }
}

if (!function_exists('lactating_defaults')) {
    /**
     * Fresh package skeleton, prefilled from the My Union profile
     * (chairman + members). Every value stays editable in the form —
     * nothing about a specific union is baked into the templates.
     */
    function lactating_defaults(): array
    {
        // Chairman + members come straight from the My Union Chairman /
        // Members fields (owner's instruction, 2026-11-29) — the values
        // are used exactly as stored there.
        $chairman = function_exists('repdoc_union_profile') ? repdoc_union_profile() : [];
        $chairmanName = (string) ($chairman['name'] ?? '');
        $chairmanTitle = (string) ($chairman['title'] ?? '');
        // The Chairman field stores his name in English; the printed
        // documents need it in Bangla (owner, 2026-11-29).
        if (in_array(strtolower(trim($chairmanName)), ['md abdur razzak', 'md. abdur razzak'], true)) {
            $chairmanName = 'মোঃ আব্দুর রাজ্জাক';
        }

        $attendees = [];
        if ($chairmanName !== '') {
            $desig = stripos($chairmanTitle, 'panel') !== false ? 'প্যানেল চেয়ারম্যান' : 'চেয়ারম্যান';
            $attendees[] = ['name' => $chairmanName, 'designation' => $desig, 'present' => 1];
        }
        if (function_exists('repdoc_union_members_all')) {
            $reserved = 0;
            foreach (repdoc_union_members_all() as $m) {
                $ward = (string) ($m['ward'] ?? '');
                if (str_contains($ward, ',')) {
                    $reserved++;
                    $desig = 'সংরক্ষিত আসনের সদস্য ' . repdoc_bn_digits((string) $reserved);
                } else {
                    $desig = 'সাধারণ সদস্য';
                }
                $attendees[] = ['name' => (string) ($m['name'] ?? ''), 'designation' => $desig, 'present' => 1];
            }
        }
        $attendees[] = ['name' => '', 'designation' => 'ইউপি প্রশাসনিক কর্মকর্তা', 'present' => 1];

        $beneficiaries = [];
        for ($i = 0; $i < 6; $i++) { // monthly allocation is 6 (owner, 2026-11-29)
            $beneficiaries[] = ['name' => '', 'nid' => '', 'mobile' => '', 'pregnancy' => '', 'remark' => ''];
        }

        $ymNow = date('Y-m');
        return [
            'fiscal_year'    => lactating_fy_for_ym($ymNow),
            'month_ym'       => $ymNow,
            'month_label'    => lactating_month_label($ymNow),
            'union_no'       => '০২নং',
            'union_name'     => 'বালুয়া',
            'upazila'        => 'সোনাতলা',
            'district'       => 'বগুড়া',
            'chairman_name'  => $chairmanName,
            'meeting_date'   => date('Y-m-d'),
            'meeting_time'   => 'সকাল ১০:০০',
            'meeting_place'  => '',
            'agenda'         => [
                'বিগত সভার কার্যবিবরণী অনুমোদন প্রসঙ্গে।',
                '', // composed from month_label when empty
                'বিবিধ।',
            ],
            'beneficiaries'  => $beneficiaries,
            'attendees'      => $attendees,
            'memo_no'        => '',
            'memo_date'      => date('Y-m-d'),
            'recipient'      => 'উপজেলা মহিলা বিষয়ক কর্মকর্তা',
            'certifier_name'   => '',
            'certifier_title'  => 'পরিবার কল্যাণ পরিদর্শিকা',
            'certifier_mobile' => '',
        ];
    }
}

if (!function_exists('lactating_normalize')) {
    /** Merge stored/submitted data over the defaults, sanitising as we go. */
    function lactating_normalize(array $in): array
    {
        $d = lactating_defaults();
        foreach (['fiscal_year', 'month_ym', 'month_label', 'union_no', 'union_name', 'upazila', 'district',
                  'chairman_name', 'meeting_date', 'meeting_time', 'meeting_place',
                  'memo_no', 'memo_date', 'recipient',
                  'certifier_name', 'certifier_title', 'certifier_mobile'] as $k) {
            if (isset($in[$k])) $d[$k] = lactating_clean((string) $in[$k], 200);
        }
        // The month picker is the single source: wherever it is set,
        // the printed Bangla label is derived from it.
        $label = lactating_month_label((string) $d['month_ym']);
        if ($label !== '') $d['month_label'] = $label;
        if (isset($in['agenda']) && is_array($in['agenda'])) {
            foreach ([0, 1, 2] as $i) {
                if (isset($in['agenda'][$i])) $d['agenda'][$i] = lactating_clean((string) $in['agenda'][$i], 300);
            }
        }
        $rows = [];
        if (isset($in['beneficiaries']) && is_array($in['beneficiaries'])) {
            foreach ($in['beneficiaries'] as $r) {
                if (!is_array($r)) continue;
                $row = [
                    'name'      => lactating_clean((string) ($r['name'] ?? ''), 120),
                    'nid'       => lactating_clean((string) ($r['nid'] ?? ''), 30),
                    'mobile'    => lactating_clean((string) ($r['mobile'] ?? ''), 30),
                    'pregnancy' => lactating_clean((string) ($r['pregnancy'] ?? ''), 60),
                    'remark'    => lactating_clean((string) ($r['remark'] ?? ''), 120),
                ];
                if (implode('', $row) === '') continue;
                $rows[] = $row;
            }
        }
        $d['beneficiaries'] = $rows;
        $att = [];
        if (isset($in['attendees']) && is_array($in['attendees'])) {
            foreach ($in['attendees'] as $r) {
                if (!is_array($r)) continue;
                $name = lactating_clean((string) ($r['name'] ?? ''), 120);
                $desig = lactating_clean((string) ($r['designation'] ?? ''), 120);
                if ($name === '' && $desig === '') continue;
                $att[] = ['name' => $name, 'designation' => $desig, 'present' => !empty($r['present']) ? 1 : 0];
            }
        }
        $d['attendees'] = $att;
        return $d;
    }
}

if (!function_exists('lactating_list')) {
    function lactating_list(int $userId): array
    {
        lactating_ensure_table();
        $db = repdoc_db();
        if (!$db) return [];
        try {
            $st = $db->prepare('SELECT id, month_label, fiscal_year, data_json, created_at, updated_at FROM lactating_packages WHERE user_id = ? ORDER BY updated_at DESC, id DESC');
            $st->execute([$userId]);
            $out = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $data = json_decode((string) $row['data_json'], true);
                $count = is_array($data) ? count((array) ($data['beneficiaries'] ?? [])) : 0;
                $out[] = [
                    'id' => (int) $row['id'],
                    'month_label' => (string) $row['month_label'],
                    'fiscal_year' => (string) $row['fiscal_year'],
                    'beneficiaries' => $count,
                    'created_at' => (string) $row['created_at'],
                    'updated_at' => (string) $row['updated_at'],
                ];
            }
            return $out;
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('lactating_get')) {
    function lactating_get(int $id, int $userId): ?array
    {
        lactating_ensure_table();
        $db = repdoc_db();
        if (!$db) return null;
        try {
            $st = $db->prepare('SELECT id, data_json FROM lactating_packages WHERE id = ? AND user_id = ?');
            $st->execute([$id, $userId]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) return null;
            $data = json_decode((string) $row['data_json'], true);
            if (!is_array($data)) return null;
            return ['id' => (int) $row['id'], 'data' => lactating_normalize($data)];
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('lactating_save')) {
    /** Returns the package id (new or existing). */
    function lactating_save(int $userId, array $data, int $id = 0): int
    {
        lactating_ensure_table();
        $db = repdoc_db();
        if (!$db) return 0;
        $data = lactating_normalize($data);
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) return 0;
        $now = date('Y-m-d H:i:s');
        try {
            if ($id > 0) {
                $st = $db->prepare('UPDATE lactating_packages SET month_label = ?, fiscal_year = ?, data_json = ?, updated_at = ? WHERE id = ? AND user_id = ?');
                $st->execute([$data['month_label'], $data['fiscal_year'], $json, $now, $id, $userId]);
                return $st->rowCount() >= 0 ? $id : 0;
            }
            $st = $db->prepare('INSERT INTO lactating_packages (user_id, month_label, fiscal_year, data_json, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
            $st->execute([$userId, $data['month_label'], $data['fiscal_year'], $json, $now, $now]);
            return (int) $db->lastInsertId();
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('lactating_delete')) {
    function lactating_delete(int $id, int $userId): bool
    {
        lactating_ensure_table();
        $db = repdoc_db();
        if (!$db) return false;
        try {
            $st = $db->prepare('DELETE FROM lactating_packages WHERE id = ? AND user_id = ?');
            $st->execute([$id, $userId]);
            return $st->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}

/* ---------------------------------------------------------------------
 * Document rendering. Each renderer returns the inner HTML of one A4
 * page (.lac-page) — print.php adds the shared print stylesheet.
 * ------------------------------------------------------------------- */

if (!function_exists('lactating_beneficiary_table')) {
    function lactating_beneficiary_table(array $d, bool $withPregnancy): string
    {
        $h = '<table class="lac-table"><thead><tr>';
        $h .= '<th style="width:8%">ক্র: নং</th><th>ভাতাভোগীর নাম</th>';
        $h .= '<th style="width:24%">জাতীয় পরিচয়পত্র নং</th><th style="width:18%">মোবাইল নং</th>';
        if ($withPregnancy) $h .= '<th style="width:16%">গর্ভাবস্থায় সময়কাল</th><th style="width:14%">মন্তব্য</th>';
        $h .= '</tr></thead><tbody>';
        $i = 0;
        foreach ($d['beneficiaries'] as $b) {
            $i++;
            $h .= '<tr><td class="c">' . e(repdoc_bn_digits((string) $i)) . '</td>';
            $h .= '<td>' . e($b['name']) . '</td>';
            $h .= '<td class="c">' . e(repdoc_bn_digits($b['nid'])) . '</td>';
            $h .= '<td class="c">' . e(repdoc_bn_digits($b['mobile'])) . '</td>';
            if ($withPregnancy) {
                $h .= '<td class="c">' . e($b['pregnancy']) . '</td>';
                $h .= '<td>' . e($b['remark']) . '</td>';
            }
            $h .= '</tr>';
        }
        if ($i === 0) $h .= '<tr><td colspan="' . ($withPregnancy ? 6 : 4) . '" class="c">—</td></tr>';
        $h .= '</tbody></table>';
        return $h;
    }
}

if (!function_exists('lactating_render_resolution')) {
    function lactating_render_resolution(array $d): string
    {
        $count = count($d['beneficiaries']);
        $place = $d['meeting_place'] !== '' ? $d['meeting_place']
            : $d['union_name'] . ' ইউপি কার্যালয়, ' . $d['upazila'] . ', ' . $d['district'];
        $agenda2 = $d['agenda'][1] !== '' ? $d['agenda'][1]
            : 'মাতৃত্বকালীন ভাতার আওতায় ' . $d['month_label'] . ' মাসের বরাদ্দকৃত উপকারভোগীদের নাম তালিকা প্রেরণ প্রসঙ্গে।';
        $year = '';
        $enDate = strtr($d['meeting_date'], ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
        if (preg_match('/(\d{4})/', $enDate, $m)) $year = repdoc_bn_digits($m[1]);

        $h = '<div class="lac-page">';
        $h .= '<div class="lac-title">সভার কার্যবিবরণীর অনুলিপি</div>';
        $h .= '<div class="lac-subtitle">সাধারণ/বিশেষ অধিবেশন</div>';
        $h .= '<div class="lac-meta"><span>স্থান: ' . e($place) . '</span><span>সময়: ' . e($d['meeting_time']) . '</span></div>';
        $h .= '<div class="lac-meta"><span>তারিখ: ' . e(lactating_fmt_date($d['meeting_date'])) . '</span>'
            . ($year !== '' ? '<span>সন: ' . e($year) . ' ইং</span>' : '') . '</div>';

        $h .= '<div class="lac-h">উপস্থিত সভ্যগণের নাম:</div>';
        $h .= '<table class="lac-table"><thead><tr><th style="width:10%">ক্রমিক নং</th><th>উপস্থিত সদস্যগণের নাম</th><th style="width:26%">পদবী</th><th style="width:20%">স্বাক্ষর</th></tr></thead><tbody>';
        $i = 0;
        foreach ($d['attendees'] as $a) {
            if (empty($a['present']) || trim((string) $a['name']) === '') continue;
            $i++;
            $h .= '<tr><td class="c">' . e(repdoc_bn_digits((string) $i)) . '</td><td>' . e($a['name']) . '</td><td>' . e($a['designation']) . '</td><td></td></tr>';
        }
        if ($i === 0) $h .= '<tr><td colspan="4" class="c">—</td></tr>';
        $h .= '</tbody></table>';

        $h .= '<div class="lac-h">আলোচ্য বিষয়:</div><ol class="lac-agenda">';
        $h .= '<li>' . e($d['agenda'][0]) . '</li>';
        $h .= '<li>' . e($agenda2) . '</li>';
        $h .= '<li>' . e($d['agenda'][2]) . '</li>';
        $h .= '</ol>';

        $body = 'অদ্য জনাব ' . $d['chairman_name'] . ', চেয়ারম্যান সাহেবের সভাপতিত্বে সভার কার্য আরম্ভ করা হইল। '
            . 'সভার শুরুতেই পূর্ববর্তী সভার কার্যবিবরণী পাঠ অন্তে উপস্থিত সকলের সম্মতিক্রমে তাহা অনুমোদন করা হয়। '
            . 'সভায় ইউপি চেয়ারম্যান উপস্থিত সকলকে জানান যে, ' . $d['fiscal_year'] . ' অর্থবছরের মাতৃত্বকালীন ভাতাভোগী প্রকল্পের আওতায় '
            . $d['month_label'] . ' মাসের বরাদ্দকৃত ' . lactating_count_phrase($count) . ' জন চূড়ান্ত উপকারভোগী নির্বাচনের বরাদ্দ পাওয়া গিয়াছে। '
            . 'উক্ত বরাদ্দকৃত সুবিধাভোগীর নামের তালিকা মহিলা বিষয়ক অফিসার, ' . $d['upazila'] . ', ' . $d['district'] . ' বরাবর প্রেরণ করা বিশেষ প্রয়োজন। '
            . 'উক্ত প্রস্তাবটির উপর আলোচনা করিয়া নিম্নে উল্লিখিত ' . lactating_count_phrase($count) . ' জন চূড়ান্ত উপকারভোগীর নাম তালিকা সর্বসম্মতিক্রমে গৃহীত হইল।';
        $h .= '<p class="lac-p">' . e($body) . '</p>';
        $h .= lactating_beneficiary_table($d, false);

        $h .= '<p class="lac-p" style="margin-top:14px"><strong>সভাপতি-</strong> অতঃপর আর কোন আলোচনা না থাকায় সভাপতি সাহেব সকল সদস্য/সদস্যাগণকে ধন্যবাদ জানিয়ে সভার কাজ সমাপ্ত ঘোষণা করেন।</p>';
        $h .= '<div class="lac-sign-row"><div class="lac-sign"><div class="lac-sign-name">' . e($d['chairman_name']) . '</div>'
            . '<div>চেয়ারম্যান ও সভাপতি</div><div>' . e(trim($d['union_no'] . ' ' . $d['union_name']) . ' ইউনিয়ন পরিষদ') . '</div>'
            . '<div>' . e($d['upazila']) . ', ' . e($d['district']) . '</div></div></div>';
        $h .= '</div>';
        return $h;
    }
}

if (!function_exists('lactating_render_forwarding')) {
    function lactating_render_forwarding(array $d): string
    {
        $count = count($d['beneficiaries']);
        $h = '<div class="lac-page">';
        // Printed on the union's letterhead pad — no printed header of
        // our own, just blank space where the pad's header sits.
        $h .= '<div class="lac-pad-space"></div>';
        if ($d['memo_no'] !== '' || $d['memo_date'] !== '') {
            $h .= '<div class="lac-meta"><span>স্মারক নং: ' . e($d['memo_no']) . '</span><span>তারিখ: ' . e(lactating_fmt_date($d['memo_date'])) . '</span></div>';
        }
        $h .= '<div class="lac-block"><div class="lac-h">প্রাপক,</div>'
            . '<p class="lac-p">' . e($d['recipient']) . ',<br>' . e($d['upazila']) . ', ' . e($d['district']) . '</p></div>';
        $h .= '<div class="lac-block"><div class="lac-h">প্রেরক,</div>'
            . '<p class="lac-p">চেয়ারম্যান,<br>' . e(trim($d['union_no'] . ' ' . $d['union_name']) . ' ইউনিয়ন পরিষদ') . ',<br>' . e($d['upazila']) . ', ' . e($d['district']) . '</p></div>';
        $h .= '<p class="lac-p"><strong>বিষয়: মাতৃত্বকালীন ভাতার আওতায় ' . e($d['month_label']) . '-এর চূড়ান্ত নামের তালিকা প্রেরণ প্রসঙ্গে।</strong></p>';
        $body = 'উপর্যুক্ত বিষয়ের আলোকে জানানো যাইতেছে যে, ' . $d['district'] . ' জেলার ' . $d['upazila'] . ' উপজেলাধীন '
            . trim($d['union_no'] . ' ' . $d['union_name']) . ' ইউনিয়ন পরিষদের ' . $d['fiscal_year'] . ' অর্থবছরের মাতৃত্বকালীন ভাতার আওতায় '
            . $d['month_label'] . ' মাসের ' . lactating_count_phrase($count) . ' জন চূড়ান্ত নির্বাচিত উপকারভোগীর নাম তালিকা প্রস্তুতপূর্বক আপনার সদয় অবগতির জন্য প্রেরণ করা হইল।';
        $h .= '<p class="lac-p">' . e($body) . '</p>';
        $h .= lactating_beneficiary_table($d, false);
        $h .= '<div class="lac-sign-row"><div class="lac-sign"><div class="lac-sign-name">' . e($d['chairman_name']) . '</div>'
            . '<div>চেয়ারম্যান</div><div>' . e(trim($d['union_no'] . ' ' . $d['union_name']) . ' ইউনিয়ন পরিষদ') . '</div>'
            . '<div>' . e($d['upazila']) . ', ' . e($d['district']) . '</div></div></div>';
        $h .= '</div>';
        return $h;
    }
}

if (!function_exists('lactating_render_prottoyon')) {
    function lactating_render_prottoyon(array $d): string
    {
        $count = count($d['beneficiaries']);
        $h = '<div class="lac-page">';
        $h .= '<div class="lac-pad-space"></div>';
        $h .= '<div class="lac-title">প্রত্যয়নপত্র</div>';
        $body = 'আমি ' . ($d['certifier_name'] !== '' ? $d['certifier_name'] : '…………………………')
            . ' পদবী: ' . ($d['certifier_title'] !== '' ? $d['certifier_title'] : '…………')
            . ' মোবাইল নম্বর: ' . ($d['certifier_mobile'] !== '' ? repdoc_bn_digits($d['certifier_mobile']) : '………………')
            . ' এই মর্মে প্রত্যয়ন পত্র প্রদান করা যাইতেছে যে, ' . $d['union_name'] . ' ইউনিয়নের বিভিন্ন মৌজার তালিকাভূক্ত মা ও শিশু সহায়তা কর্মসূচী অগ্রাধিকার তালিকা হতে '
            . 'নিম্নে উল্লেখিত সুপারিশকৃত মোট ' . lactating_count_phrase($count) . ' জন মাতৃত্ব/সন্তানের সেবা গ্রহণ করিয়াছেন এবং তাদের নাম সঠিক আছে। '
            . 'নিম্নে উল্লেখিত সেবা গ্রহণকারী মহিলারা গর্ভাবস্থার সময়কাল উল্লেখপূর্বক ও গর্ভাবস্থায় সঠিকতা যাচাইপূর্বক প্রত্যয়নপত্র প্রদান করা হলো।';
        $h .= '<p class="lac-p">' . e($body) . '</p>';
        $h .= '<p class="lac-p"><strong>মাসের নাম:</strong> ' . e($d['month_label']) . '</p>';
        $h .= lactating_beneficiary_table($d, true);
        $h .= '<div class="lac-signs3">'
            . '<div class="lac-sign3"><div class="lac-sign-line"></div><div>উপজেলা পরিবার পরিকল্পনা কর্মকর্তা,</div><div>' . e($d['upazila']) . ', ' . e($d['district']) . '।</div></div>'
            . '<div class="lac-sign3"><div class="lac-sign-line"></div><div>পরিবার কল্যাণ পরিদর্শিকা</div><div>' . e($d['upazila']) . ' স্বাস্থ্য ও পরিবার কল্যাণ কেন্দ্র,</div><div>' . e($d['upazila']) . ', ' . e($d['district']) . '।</div></div>'
            . '<div class="lac-sign3"><div class="lac-sign-line"></div><div>চেয়ারম্যান,</div><div>' . e($d['union_name']) . ' ইউনিয়ন,</div><div>' . e($d['upazila']) . ', ' . e($d['district']) . '।</div></div>'
            . '</div>';
        $h .= '</div>';
        return $h;
    }
}

if (!function_exists('lactating_print_css')) {
    /** Shared A4 print stylesheet for the three documents. */
    function lactating_print_css(): string
    {
        return <<<'CSS'
.lac-page{font-family:'Hind Siliguri','Noto Sans Bengali',sans-serif;color:#111;background:#fff;
  width:210mm;min-height:296mm;margin:0 auto;padding:16mm 14mm;box-sizing:border-box;font-size:14.5px;line-height:1.75}
.lac-pad-space{height:30mm}
.lac-title{text-align:center;font-size:19px;font-weight:700;text-decoration:underline;margin:6px 0 2px}
.lac-subtitle{text-align:center;font-size:14px;margin-bottom:8px}
.lac-meta{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}
.lac-h{font-weight:700;margin:12px 0 4px}
.lac-block{margin-top:10px}
.lac-p{text-align:justify;margin:6px 0}
.lac-agenda{margin:2px 0 8px;padding-left:22px}
.lac-table{width:100%;border-collapse:collapse;margin:8px 0}
.lac-table th,.lac-table td{border:1px solid #333;padding:4px 7px;vertical-align:top}
.lac-table th{background:#f0f0f0;text-align:center;font-weight:700}
.lac-table td.c{text-align:center}
.lac-sign-row{display:flex;justify-content:flex-end;margin-top:44px}
.lac-sign{text-align:center;min-width:220px}
.lac-sign-name{margin-bottom:2px}
.lac-signs3{display:flex;justify-content:space-between;gap:16px;margin-top:64px}
.lac-sign3{text-align:center;flex:1}
.lac-sign-line{border-top:1px solid #111;width:80%;margin:0 auto 6px}
@page{size:A4;margin:0}
@media print{
  body{margin:0;background:#fff}
  .lac-page{margin:0;box-shadow:none;page-break-after:always}
  .lac-page:last-child{page-break-after:auto}
}
CSS;
    }
}
