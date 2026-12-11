<?php
declare(strict_types=1);

if (!function_exists('admin_totp_map')) {
    /** user_id ⇒ TOTP enrolled_at ('' when the row has no timestamp). */
    function admin_totp_map(): array
    {
        static $map = null;
        if ($map !== null) return $map;
        $map = [];
        $db = $GLOBALS['db'] ?? null;
        if ($db) {
            try {
                foreach ($db->query('SELECT user_id, enrolled_at FROM user_totp')->fetchAll() as $r) {
                    $map[(int) $r['user_id']] = (string) ($r['enrolled_at'] ?? '');
                }
            } catch (Throwable $e) { $map = []; }
        }
        return $map;
    }
}

if (!function_exists('admin_user_find')) {
    /** Fetch one user row by id (shared by users.php and user-edit.php). */
    function admin_user_find(PDO $db, int $id): ?array
    {
        $st = $db->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}

/**
 * Repdoc — shared helpers for the unified Users & Balance pages
 * (admin/users.php list + admin/user-edit.php). Display formatting
 * (Bengali digits/dates), per-user device / subscription lookups,
 * the three-way role change and user_settings access. Backend logic
 * itself stays in src/ (subscription, device_auth, totp, bootstrap).
 */

if (!function_exists('ua_bn_num')) {
    /** Latin digits → Bengali digits, for display only. */
    function ua_bn_num($value): string
    {
        return strtr((string) $value, [
            '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
            '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯',
        ]);
    }
}

if (!function_exists('ua_bn_money')) {
    function ua_bn_money(int $amount): string
    {
        // Negative prints as −৳১০০, never ৳-১০০ (G2-26).
        return ($amount < 0 ? '−' : '') . '৳' . ua_bn_num(number_format(abs($amount)));
    }
}

if (!function_exists('ua_bn_date')) {
    /** 'Y-m-d H:i:s' → '১২ মার্চ ২০২৬' (date only, Bengali). */
    function ua_bn_date(?string $dt, bool $withTime = false): string
    {
        if ($dt === null || $dt === '' || $dt === '0000-00-00 00:00:00') return '—';
        $ts = strtotime($dt);
        if ($ts === false) return '—';
        $months = [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন',
                   'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
        $out = ua_bn_num(date('j', $ts)) . ' ' . $months[(int) date('n', $ts)] . ' ' . ua_bn_num(date('Y', $ts));
        if ($withTime) {
            $out .= ', ' . ua_bn_num(date('g:i A', $ts));
        }
        return $out;
    }
}

if (!function_exists('ua_initials')) {
    /** One/two-letter avatar initials from a name (or email fallback). */
    function ua_initials(string $name, string $email = ''): string
    {
        $name = trim($name);
        if ($name === '') $name = trim(explode('@', $email)[0] ?? '');
        if ($name === '') return 'U';
        $words = preg_split('/\s+/u', $name) ?: [];
        $first = mb_substr($words[0] ?? '', 0, 1, 'UTF-8');
        $second = '';
        if (count($words) > 1) {
            $second = mb_substr($words[count($words) - 1], 0, 1, 'UTF-8');
        }
        $ini = strtoupper($first . $second);
        return $ini !== '' ? $ini : 'U';
    }
}

if (!function_exists('ua_device_map')) {
    /** user_id => user_devices row (label, bound_at, last_seen). */
    function ua_device_map(?PDO $db): array
    {
        static $map = null;
        if ($map !== null) return $map;
        $map = [];
        if ($db) {
            try {
                foreach ($db->query('SELECT user_id, label, bound_at, last_seen FROM user_devices')->fetchAll() as $r) {
                    $map[(int) $r['user_id']] = $r;
                }
            } catch (Throwable $e) {
                $map = [];
            }
        }
        return $map;
    }
}

if (!function_exists('ua_sub_info')) {
    /**
     * Subscription snapshot for one user:
     * until (max expiry), active bool, latest grant row, plan label.
     */
    function ua_sub_info(?PDO $db, int $userId): array
    {
        $info = ['until' => '', 'active' => false, 'grant' => null, 'plan_label' => '', 'days_left' => null];
        if (!$db || $userId <= 0) return $info;
        $until = user_subscription_until($userId);
        if ($until !== null && $until !== '') {
            $info['until'] = $until;
            $info['active'] = $until > date('Y-m-d H:i:s');
            $info['days_left'] = (int) floor((strtotime($until) - time()) / 86400);
        }
        try {
            $st = $db->prepare('SELECT * FROM subscription_grants WHERE user_id = ? ORDER BY expires_at DESC, id DESC LIMIT 1');
            $st->execute([$userId]);
            $g = $st->fetch() ?: null;
            if ($g) {
                $info['grant'] = $g;
                $months = (int) ($g['months'] ?? 0);
                foreach (repdoc_subscription_plans() as $p) {
                    if ((int) ($p['months'] ?? 0) === $months) {
                        $info['plan_label'] = (string) ($p['label'] ?? '');
                        break;
                    }
                }
                if ($info['plan_label'] === '' && $months > 0) {
                    $info['plan_label'] = ua_bn_num($months) . ' মাস';
                }
            }
        } catch (Throwable $e) {
        }
        return $info;
    }
}

if (!function_exists('ua_is_entrepreneur')) {
    /** Entrepreneur = an approved entrepreneur_apps row for the email. */
    function ua_is_entrepreneur(?PDO $db, string $email): bool
    {
        $email = strtolower(trim($email));
        if (!$db || $email === '') return false;
        try {
            $st = $db->prepare("SELECT COUNT(*) FROM entrepreneur_apps WHERE LOWER(email) = ? AND status = 'approved'");
            $st->execute([$email]);
            return (int) $st->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('ua_apply_role')) {
    /**
     * Three-way role change (preview semantics):
     *  - admin       → users.role = 'admin'
     *  - user        → users.role = 'user' and any approved entrepreneur
     *                  application is revoked (status → 'rejected')
     *  - entrepreneur→ users.role = 'user' and an approved
     *                  entrepreneur_apps row is ensured for the email
     * Returns ['ok' => bool, 'message' => string].
     */
    function ua_apply_role(PDO $db, int $userId, string $target, int $selfId): array
    {
        if ($userId === $selfId) {
            return ['ok' => false, 'message' => 'নিজের রোল বদলানো যাবে না।'];
        }
        if (!in_array($target, ['user', 'entrepreneur', 'admin'], true)) {
            return ['ok' => false, 'message' => 'অজানা রোল।'];
        }
        try {
            $st = $db->prepare('SELECT * FROM users WHERE id = ?');
            $st->execute([$userId]);
            $u = $st->fetch() ?: null;
            if (!$u) return ['ok' => false, 'message' => 'ইউজার পাওয়া যায়নি।'];
            $email = strtolower(trim((string) ($u['email'] ?? '')));

            if ($target === 'admin') {
                $db->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$userId]);
                return ['ok' => true, 'message' => 'রোল বদলে অ্যাডমিন করা হয়েছে।'];
            }

            $db->prepare("UPDATE users SET role = 'user' WHERE id = ?")->execute([$userId]);

            if ($target === 'entrepreneur') {
                $st = $db->prepare('SELECT id FROM entrepreneur_apps WHERE LOWER(email) = ? ORDER BY id DESC LIMIT 1');
                $st->execute([$email]);
                $appId = (int) ($st->fetchColumn() ?: 0);
                if ($appId > 0) {
                    $db->prepare("UPDATE entrepreneur_apps SET status = 'approved' WHERE id = ?")->execute([$appId]);
                } else {
                    $prof = office_profile($userId);
                    $db->prepare("INSERT INTO entrepreneur_apps (fullname, mobile, email, union_parishad, upazila, district, status, email_verified_at, created_at)
                                  VALUES (?, ?, ?, ?, ?, ?, 'approved', ?, ?)")
                       ->execute([
                           (string) ($u['fullname'] ?? ''), (string) ($u['phone'] ?? ''), (string) ($u['email'] ?? ''),
                           (string) ($prof['office_name'] ?? ''), (string) ($prof['upazila'] ?? ''), (string) ($prof['district'] ?? ''),
                           date('Y-m-d H:i:s'), date('Y-m-d H:i:s'),
                       ]);
                }
                return ['ok' => true, 'message' => 'রোল বদলে উদ্যোক্তা করা হয়েছে।'];
            }

            // সাধারণ ইউজার: revoke an approved entrepreneur application.
            if ($email !== '') {
                $db->prepare("UPDATE entrepreneur_apps SET status = 'rejected' WHERE LOWER(email) = ? AND status = 'approved'")
                   ->execute([$email]);
            }
            return ['ok' => true, 'message' => 'রোল বদলে সাধারণ ইউজার করা হয়েছে।'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'রোল বদলানো যায়নি — আবার চেষ্টা করুন।'];
        }
    }
}

if (!function_exists('ua_user_setting')) {
    function ua_user_setting(?PDO $db, int $userId, string $key, string $default = ''): string
    {
        if (!$db || $userId <= 0) return $default;
        try {
            $st = $db->prepare('SELECT setting_value FROM user_settings WHERE user_id = ? AND setting_key = ?');
            $st->execute([$userId, $key]);
            $v = $st->fetchColumn();
            return $v === false || $v === null ? $default : (string) $v;
        } catch (Throwable $e) {
            return $default;
        }
    }
}

if (!function_exists('ua_set_user_setting')) {
    function ua_set_user_setting(?PDO $db, int $userId, string $key, string $value): bool
    {
        if (!$db || $userId <= 0) return false;
        try {
            $mysql = ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
            if ($mysql) {
                $db->prepare('INSERT INTO user_settings (user_id, setting_key, setting_value, updated_at) VALUES (?, ?, ?, ?)
                              ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)')
                   ->execute([$userId, $key, $value, date('Y-m-d H:i:s')]);
            } else {
                $db->prepare('INSERT INTO user_settings (user_id, setting_key, setting_value, updated_at) VALUES (?, ?, ?, ?)
                              ON CONFLICT(user_id, setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = excluded.updated_at')
                   ->execute([$userId, $key, $value, date('Y-m-d H:i:s')]);
            }
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('ua_role_key')) {
    /** Display role for a user row: 'admin' | 'entrepreneur' | 'user'. */
    function ua_role_key(?PDO $db, array $u): string
    {
        if ((string) ($u['role'] ?? '') === 'admin') return 'admin';
        return ua_is_entrepreneur($db, (string) ($u['email'] ?? '')) ? 'entrepreneur' : 'user';
    }
}

if (!function_exists('ua_validate_plan_settings')) {
    /**
     * Validate the subscription plan-settings POST (G2-03): price and
     * months are required — an empty field is an error, never silently
     * 0/free — and a non-empty bKash number must look like a BD mobile
     * (01 + 9 digits; spaces/dashes/+88 tolerated, stored normalized).
     * Returns ['plans' => [...], 'bkash' => string,
     *          'errors' => [field => message], 'old' => [field => raw]].
     * Pricing policy itself is unchanged (Group B).
     */
    function ua_validate_plan_settings(array $post): array
    {
        $errors = [];
        $old = [];
        $plans = [];
        foreach (repdoc_subscription_default_plans() as $def) {
            $key = $def['key'];
            $label = trim((string) ($post['label_' . $key] ?? ''));
            $monthsRaw = trim((string) ($post['months_' . $key] ?? ''));
            $priceRaw = trim((string) ($post['price_' . $key] ?? ''));
            $old['label_' . $key] = $label;
            $old['months_' . $key] = $monthsRaw;
            $old['price_' . $key] = $priceRaw;
            $planName = $label !== '' ? $label : $def['label'];
            if ($label === '') {
                $errors['label_' . $key] = 'প্ল্যানের নাম লিখুন।';
            }
            if ($monthsRaw === '' || !ctype_digit(ltrim($monthsRaw, '+')) || (int) $monthsRaw < 1 || (int) $monthsRaw > 120) {
                $errors['months_' . $key] = '“' . $planName . '” প্ল্যানের মেয়াদ লিখুন (১–১২০ মাস) — খালি রাখা যাবে না।';
            }
            if ($priceRaw === '' || !is_numeric($priceRaw) || (int) $priceRaw < 0 || (int) $priceRaw > 100000) {
                $errors['price_' . $key] = '“' . $planName . '” প্ল্যানের দাম লিখুন — খালি রাখলে ফ্রি হয়ে যাবে না, সেভই হবে না।';
            }
            $plans[] = [
                'key'    => $key,
                'label'  => $planName,
                'months' => max(1, min(120, (int) $monthsRaw)),
                'price'  => max(0, min(100000, (int) $priceRaw)),
            ];
        }
        $bkashRaw = trim((string) ($post['bkash_number'] ?? ''));
        $old['bkash_number'] = $bkashRaw;
        $bkash = $bkashRaw;
        if ($bkashRaw !== '') {
            $digits = preg_replace('/[\s\-()]/', '', $bkashRaw);
            $digits = strtr((string) $digits, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']);
            if (str_starts_with($digits, '+88')) $digits = substr($digits, 3);
            if (str_starts_with($digits, '88') && strlen($digits) === 13) $digits = substr($digits, 2);
            if (!preg_match('/^01[3-9]\d{8}$/', $digits)) {
                $errors['bkash_number'] = 'বিকাশ নম্বরটি সঠিক নয় — 01 দিয়ে শুরু ১১ সংখ্যার মোবাইল নম্বর দিন (যেমন 017XXXXXXXX), অথবা খালি রাখুন।';
            } else {
                $bkash = $digits;
            }
        }
        return ['plans' => $plans, 'bkash' => $bkash, 'errors' => $errors, 'old' => $old];
    }
}

if (!function_exists('ua_old_store')) {
    /** Stash submitted values + field errors across the redirect (G2-10). */
    function ua_old_store(string $formKey, array $values, array $errors = []): void
    {
        $_SESSION['repdoc_old_input'][$formKey] = ['values' => $values, 'errors' => $errors];
    }
}

if (!function_exists('ua_old_take')) {
    /** Read-and-clear stashed old input: ['values'=>[], 'errors'=>[]]. */
    function ua_old_take(string $formKey): array
    {
        $data = $_SESSION['repdoc_old_input'][$formKey] ?? null;
        unset($_SESSION['repdoc_old_input'][$formKey]);
        if (!is_array($data)) return ['values' => [], 'errors' => []];
        return [
            'values' => is_array($data['values'] ?? null) ? $data['values'] : [],
            'errors' => is_array($data['errors'] ?? null) ? $data['errors'] : [],
        ];
    }
}

if (!function_exists('ua_field_attrs')) {
    /** aria-invalid + describedby attributes when a field has an error. */
    function ua_field_attrs(array $errors, string $field, string $errorId): string
    {
        return isset($errors[$field])
            ? ' aria-invalid="true" aria-describedby="' . e($errorId) . '"'
            : '';
    }
}

if (!function_exists('ua_field_error_html')) {
    function ua_field_error_html(array $errors, string $field, string $errorId): string
    {
        return isset($errors[$field])
            ? '<span class="adm-field-error" id="' . e($errorId) . '" role="alert">' . e($errors[$field]) . '</span>'
            : '';
    }
}
