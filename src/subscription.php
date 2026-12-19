<?php
declare(strict_types=1);

/**
 * Repdoc — subscriptions for the form-based document generators.
 *
 * Business model (owner decision, 2026-11-24):
 *  - Template files (PSD / AI / Word / Excel) download free behind a
 *    short ad gate — see the download endpoints.
 *  - Generators are paid: a time-based subscription (default plans:
 *    1 month ৳499, 6 months ৳899, 1 year ৳1299). Payment is manual
 *    bKash: the user sends money, submits the transaction ID on
 *    public/subscribe/, and an admin approves it in
 *    admin/subscriptions.php, which grants the months.
 *
 * Grants are append-only rows in subscription_grants; the current
 * expiry is MAX(expires_at). A new grant while one is still active
 * stacks on top of the current expiry. Plan prices, the bKash number
 * and the subscription-only switch live in
 * love/subscription_settings.json (admin/subscriptions.php edits it).
 *
 * Rollout safety: charge_tool() treats an active subscription as a
 * free pass, but the legacy per-use credit charge keeps working until
 * the admin turns "subscription_only" on (after migrating balances).
 */

if (!function_exists('repdoc_subscription_settings_file')) {
    function repdoc_subscription_settings_file(): string
    {
        return REPDOC_LOVE . DIRECTORY_SEPARATOR . 'subscription_settings.json';
    }
}

if (!function_exists('repdoc_subscription_default_plans')) {
    function repdoc_subscription_default_plans(): array
    {
        return [
            ['key' => 'monthly', 'label' => 'মাসিক',   'months' => 1,  'price' => 499],
            ['key' => 'half',    'label' => '৬ মাস',   'months' => 6,  'price' => 899],
            ['key' => 'yearly',  'label' => '১ বছর',   'months' => 12, 'price' => 1299],
        ];
    }
}

if (!function_exists('repdoc_subscription_settings')) {
    function repdoc_subscription_settings(): array
    {
        $defaults = [
            'bkash_number'      => '',
            'subscription_only' => false,
            'plans'             => repdoc_subscription_default_plans(),
        ];
        $file = repdoc_subscription_settings_file();
        if (is_file($file)) {
            $raw = json_decode((string) file_get_contents($file), true);
            if (is_array($raw)) {
                if (isset($raw['bkash_number'])) {
                    $defaults['bkash_number'] = trim((string) $raw['bkash_number']);
                }
                if (isset($raw['subscription_only'])) {
                    $defaults['subscription_only'] = (bool) $raw['subscription_only'];
                }
                if (!empty($raw['plans']) && is_array($raw['plans'])) {
                    $plans = [];
                    foreach ($raw['plans'] as $p) {
                        if (!is_array($p)) continue;
                        $key = preg_replace('/[^a-z0-9_\-]/i', '', (string) ($p['key'] ?? ''));
                        $months = (int) ($p['months'] ?? 0);
                        $price = (int) ($p['price'] ?? 0);
                        $label = trim((string) ($p['label'] ?? ''));
                        if ($key !== '' && $months > 0 && $price >= 0) {
                            $plans[] = ['key' => $key, 'label' => $label !== '' ? $label : $key, 'months' => $months, 'price' => $price];
                        }
                    }
                    if ($plans !== []) {
                        $defaults['plans'] = $plans;
                        // Reverse migration (2026-12-09, owner undo): the
                        // short-lived Pro/Heavy/Max tier release rewrote
                        // stored plans to pro/heavy/max; restore the
                        // legacy duration plans in place, keeping the
                        // bKash number and subscription-only switch.
                        $keys = array_map(static fn(array $p): string => (string) $p['key'], $plans);
                        sort($keys);
                        if ($keys === ['heavy', 'max', 'pro']) {
                            $defaults['plans'] = repdoc_subscription_default_plans();
                            repdoc_subscription_save_settings($defaults);
                        }
                        // Price changes (owner, 2026-12-12): stored legacy
                        // 300/700/1000 and short-lived 500/950/1450 sets
                        // move to 499/899/1299. Only exact known sets
                        // migrate; admin-custom prices are left untouched.
                        // Existing grants keep their expiry.
                        $byKey = [];
                        foreach ($plans as $pl) $byKey[(string) $pl['key']] = (int) $pl['price'];
                        $knownSets = [[300, 700, 1000], [500, 950, 1450]];
                        $currentSet = [$byKey['monthly'] ?? null, $byKey['half'] ?? null, $byKey['yearly'] ?? null];
                        if (count($plans) === 3 && in_array($currentSet, $knownSets, true)) {
                            $defaults['plans'] = repdoc_subscription_default_plans();
                            repdoc_subscription_save_settings($defaults);
                        }
                    }
                }
            }
        }
        return $defaults;
    }
}

if (!function_exists('repdoc_subscription_save_settings')) {
    function repdoc_subscription_save_settings(array $settings): bool
    {
        $file = repdoc_subscription_settings_file();
        $dir = dirname($file);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $json !== false && @file_put_contents($file, $json . "\n", LOCK_EX) !== false;
    }
}

if (!function_exists('repdoc_subscription_plans')) {
    function repdoc_subscription_plans(): array
    {
        return repdoc_subscription_settings()['plans'];
    }
}

if (!function_exists('repdoc_subscription_plan')) {
    function repdoc_subscription_plan(string $key): ?array
    {
        foreach (repdoc_subscription_plans() as $p) {
            if ($p['key'] === $key) return $p;
        }
        return null;
    }
}

if (!function_exists('repdoc_subscription_only')) {
    function repdoc_subscription_only(): bool
    {
        return (bool) repdoc_subscription_settings()['subscription_only'];
    }
}

if (!function_exists('user_subscription_until')) {
    /** Current expiry ('Y-m-d H:i:s') or null when never subscribed. */
    function user_subscription_until(int $userId): ?string
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0) return null;
        try {
            $st = $db->prepare('SELECT MAX(expires_at) FROM subscription_grants WHERE user_id = ?');
            $st->execute([$userId]);
            $v = $st->fetchColumn();
            return ($v === false || $v === null || $v === '') ? null : (string) $v;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('user_has_active_subscription')) {
    function user_has_active_subscription(int $userId): bool
    {
        $until = user_subscription_until($userId);
        return $until !== null && $until > date('Y-m-d H:i:s');
    }
}

if (!function_exists('repdoc_bdris_grace_until')) {
    /**
     * Grace (owner, 2026-12-12; shortened same day): accounts created before the
     * subscription model launched keep BDRIS Tools access until
     * 2026-12-13 23:59:59 Asia/Dhaka. Accounts created on/after
     * 2026-12-12 need a subscription immediately. Returns the grace
     * expiry for an eligible user, or null.
     */
    function repdoc_bdris_grace_until(int $userId): ?string
    {
        $graceEnd = '2026-12-13 23:59:59';
        if ($userId <= 0 || date('Y-m-d H:i:s') > $graceEnd) return null;
        $db = repdoc_db();
        if (!$db) return null;
        try {
            $st = $db->prepare('SELECT created_at FROM users WHERE id = ?');
            $st->execute([$userId]);
            $created = $st->fetchColumn();
            if ($created === false || $created === null || $created === '') return null;
            return ((string) $created < '2026-12-12 00:00:00') ? $graceEnd : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /** BDRIS access: active subscription OR inside the grace window. */
    function repdoc_bdris_access(int $userId): bool
    {
        return user_has_active_subscription($userId)
            || repdoc_bdris_grace_until($userId) !== null;
    }
}

if (!function_exists('repdoc_subscription_grant')) {
    /**
     * Grant months to a user, stacking on the current expiry when one
     * is still active. Returns the new expiry, or null on failure.
     */
    function repdoc_subscription_grant(int $userId, int $months, int $price, string $source, string $ref = '', int $actorId = 0): ?string
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0 || $months <= 0) return null;
        try {
            $now = new DateTimeImmutable('now');
            $until = user_subscription_until($userId);
            $base = ($until !== null && $until > $now->format('Y-m-d H:i:s'))
                ? new DateTimeImmutable($until)
                : $now;
            $expires = $base->modify('+' . $months . ' months');
            $days = repdoc_subscription_plan_days($months);
            try {
                $st = $db->prepare('INSERT INTO subscription_grants (user_id, months, days, price, source, ref, starts_at, expires_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $st->execute([
                    $userId, $months, $days, $price,
                    substr($source, 0, 32), substr($ref, 0, 64),
                    $base->format('Y-m-d H:i:s'), $expires->format('Y-m-d H:i:s'),
                    $actorId,
                ]);
            } catch (Throwable $e2) {
                $st = $db->prepare('INSERT INTO subscription_grants (user_id, months, price, source, ref, starts_at, expires_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $st->execute([
                    $userId, $months, $price,
                    substr($source, 0, 32), substr($ref, 0, 64),
                    $base->format('Y-m-d H:i:s'), $expires->format('Y-m-d H:i:s'),
                    $actorId,
                ]);
            }
            return $expires->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            return null;
        }
    }
}


if (!function_exists('repdoc_subscription_plan_days')) {
    /** Nominal day count of a plan length (owner policy 2026-12-12). */
    function repdoc_subscription_plan_days(int $months): int
    {
        return [1 => 30, 6 => 180, 12 => 365][$months] ?? max(1, $months) * 30;
    }
}

if (!function_exists('repdoc_subscription_days_for_amount')) {
    /**
     * Days granted for a received amount (owner policy 2026-12-12):
     * exact plan price = full plan duration; less = monthly-plan rate
     * floor(amount / (monthlyPrice/30)); more = selected-plan rate
     * floor(amount / (planPrice/planDays)). Fraction dropped.
     * Returns ['days'=>int,'exact'=>bool].
     */
    function repdoc_subscription_days_for_amount(array $plan, int $amount): array
    {
        $price = (int) ($plan['price'] ?? 0);
        $months = (int) ($plan['months'] ?? 0);
        $planDays = repdoc_subscription_plan_days($months);
        if ($amount <= 0 || $price <= 0) return ['days' => 0, 'exact' => false];
        if ($amount === $price) return ['days' => $planDays, 'exact' => true];
        if ($amount < $price) {
            $monthly = 0;
            foreach (repdoc_subscription_plans() as $pl) {
                if ((int) $pl['months'] === 1) { $monthly = (int) $pl['price']; break; }
            }
            if ($monthly <= 0) $monthly = $price;
            return ['days' => (int) floor($amount / ($monthly / 30)), 'exact' => false];
        }
        return ['days' => (int) floor($amount / ($price / $planDays)), 'exact' => false];
    }
}

if (!function_exists('repdoc_subscription_grant_days')) {
    /** Grant an exact day count, stacking like repdoc_subscription_grant. */
    function repdoc_subscription_grant_days(int $userId, int $days, int $price, string $source, string $ref = '', int $actorId = 0): ?string
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0 || $days <= 0) return null;
        try {
            $now = new DateTimeImmutable('now');
            $until = user_subscription_until($userId);
            $base = ($until !== null && $until > $now->format('Y-m-d H:i:s'))
                ? new DateTimeImmutable($until)
                : $now;
            $expires = $base->modify('+' . $days . ' days');
            try {
                $st = $db->prepare('INSERT INTO subscription_grants (user_id, months, days, price, source, ref, starts_at, expires_at, created_by) VALUES (?, 0, ?, ?, ?, ?, ?, ?, ?)');
                $st->execute([$userId, $days, $price, substr($source, 0, 32), substr($ref, 0, 64),
                    $base->format('Y-m-d H:i:s'), $expires->format('Y-m-d H:i:s'), $actorId]);
            } catch (Throwable $e2) {
                $st = $db->prepare('INSERT INTO subscription_grants (user_id, months, price, source, ref, starts_at, expires_at, created_by) VALUES (?, 0, ?, ?, ?, ?, ?, ?)');
                $st->execute([$userId, $price, substr($source, 0, 32), substr($ref, 0, 64),
                    $base->format('Y-m-d H:i:s'), $expires->format('Y-m-d H:i:s'), $actorId]);
            }
            return $expires->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('repdoc_subscription_apply_payment')) {
    /**
     * Grant for an approved payment request at the received amount.
     * Exact amount keeps the calendar-months grant; wrong amounts
     * grant floor days. Stamps received_amount/granted_days on the
     * request row when those columns exist.
     * Returns ['expires'=>?string,'days'=>int,'exact'=>bool].
     */
    function repdoc_subscription_apply_payment(array $req, int $amount, string $source, int $actorId = 0): array
    {
        $plan = repdoc_subscription_plan((string) ($req['plan_key'] ?? ''))
            ?? ['key' => (string) ($req['plan_key'] ?? ''), 'label' => '', 'months' => (int) ($req['months'] ?? 0), 'price' => (int) ($req['price'] ?? 0)];
        if ($amount <= 0) $amount = (int) ($req['price'] ?? 0);
        $calc = repdoc_subscription_days_for_amount($plan, $amount);
        $expires = $calc['exact']
            ? repdoc_subscription_grant((int) $req['user_id'], (int) $plan['months'], $amount, $source, (string) ($req['trx_id'] ?? ''), $actorId)
            : repdoc_subscription_grant_days((int) $req['user_id'], (int) $calc['days'], $amount, $source, (string) ($req['trx_id'] ?? ''), $actorId);
        if ($expires !== null && ($db = repdoc_db())) {
            try {
                $db->prepare('UPDATE subscription_requests SET received_amount = ?, granted_days = ? WHERE id = ?')
                   ->execute([$amount, (int) $calc['days'], (int) $req['id']]);
            } catch (Throwable $e) {}
        }
        return ['expires' => $expires, 'days' => (int) $calc['days'], 'exact' => (bool) $calc['exact']];
    }
}

if (!function_exists('repdoc_subscription_notify')) {
    /** Email the payer on approval/rejection (owner decision 2026-12-12). */
    function repdoc_subscription_notify(array $req, bool $approved, array $grant = []): void
    {
        try {
            $db = repdoc_db();
            if (!$db) return;
            $st = $db->prepare('SELECT fullname, email FROM users WHERE id = ?');
            $st->execute([(int) ($req['user_id'] ?? 0)]);
            $u = $st->fetch();
            if (!$u || trim((string) ($u['email'] ?? '')) === '') return;
            if (!function_exists('repdoc_send_logged_mail')) {
                $mailFile = __DIR__ . '/mail.php';
                if (is_file($mailFile)) require_once $mailFile;
            }
            if (!function_exists('repdoc_send_logged_mail')) return;
            $name = trim((string) ($u['fullname'] ?? ''));
            $trx = (string) ($req['trx_id'] ?? '');
            if ($approved) {
                $days = (int) ($grant['days'] ?? 0);
                $until = (string) ($grant['expires'] ?? '');
                $subject = 'Repdoc সাবস্ক্রিপশন সক্রিয় হয়েছে';
                $lines = ['আসসালামু আলাইকুম' . ($name !== '' ? ' ' . $name : '') . ',',
                    'আপনার Repdoc সাবস্ক্রিপশন পেমেন্ট অনুমোদিত হয়েছে।',
                    'TrxID: ' . $trx];
                if ($days > 0) $lines[] = 'যোগ হওয়া মেয়াদ: ' . $days . ' দিন';
                if ($until !== '') $lines[] = 'মেয়াদ শেষ: ' . date('d M Y', (int) strtotime($until));
                $lines[] = 'এখন সাবস্ক্রিপশনের মেয়াদজুড়ে BDRIS Tools ও সব জেনারেটর ব্যবহার করতে পারবেন।';
            } else {
                $subject = 'Repdoc পেমেন্ট যাচাইয়ে মিল পাওয়া যায়নি';
                $lines = ['আসসালামু আলাইকুম' . ($name !== '' ? ' ' . $name : '') . ',',
                    'আপনার জমা দেওয়া পেমেন্টটি (TrxID: ' . $trx . ') যাচাইয়ে মিল পাওয়া যায়নি, তাই অনুমোদন করা যায়নি।',
                    'সঠিক TrxID দিয়ে আবার জমা দিন, অথবা WhatsApp-এ যোগাযোগ করুন: 01336710020'];
            }
            $text = implode("\n", $lines) . "\n\nRepdoc\nsupport@repdoc.xyz\n";
            $html = '<div style="font-family:sans-serif;line-height:1.8">' . implode('', array_map(
                static fn(string $l): string => '<p>' . htmlspecialchars($l, ENT_QUOTES, 'UTF-8') . '</p>', $lines)) . '</div>';
            repdoc_send_logged_mail((string) $u['email'], $subject, $html, $text, (int) $req['user_id']);
        } catch (Throwable $e) {}
    }
}

if (!function_exists('repdoc_subscription_request_create')) {
    function repdoc_subscription_request_create(int $userId, string $planKey, string $trxId, string $senderPhone, string $method = 'bkash', string $smpgPaymentId = '', int $sentAmount = 0): array
    {
        $plan = repdoc_subscription_plan($planKey);
        if ($plan === null) return ['ok' => false, 'message' => 'প্ল্যানটি পাওয়া যায়নি।'];
        $trxId = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $trxId) ?? '');
        if (strlen($trxId) < 6 || strlen($trxId) > 32) {
            return ['ok' => false, 'message' => 'সঠিক ট্রান্সাকশন আইডি দিন।'];
        }
        $db = repdoc_db();
        if (!$db) return ['ok' => false, 'message' => 'ডেটাবেস unavailable।'];
        try {
            $st = $db->prepare("SELECT COUNT(*) FROM subscription_requests WHERE user_id = ? AND status = 'pending'");
            $st->execute([$userId]);
            if ((int) $st->fetchColumn() > 0) {
                return ['ok' => false, 'code' => 'pending_exists', 'message' => 'আপনার একটি অনুরোধ ইতিমধ্যে যাচাইয়ের অপেক্ষায় আছে।'];
            }
            $st = $db->prepare("SELECT COUNT(*) FROM subscription_requests WHERE trx_id = ? AND status IN ('pending','approved')");
            $st->execute([$trxId]);
            if ((int) $st->fetchColumn() > 0) {
                return ['ok' => false, 'code' => 'duplicate_trx', 'message' => 'এই TrxID আগেই জমা হয়েছে — একই TrxID দুইবার ব্যবহার করা যাবে না।'];
            }
            $method = $method === 'nagad' ? 'nagad' : 'bkash';
            try {
                // trx_active_key carries the unique index (DEC-011): a
                // racing duplicate fails here even if both requests
                // passed the COUNT check above.
                $st = $db->prepare('INSERT INTO subscription_requests (user_id, plan_key, months, price, trx_id, sender_phone, payment_method, smpg_payment_id, received_amount, trx_active_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $st->execute([$userId, $plan['key'], (int) $plan['months'], (int) $plan['price'], $trxId, substr(trim($senderPhone), 0, 32), $method, substr($smpgPaymentId, 0, 64), max(0, $sentAmount), $trxId]);
            } catch (Throwable $e) {
              if ((string) $e->getCode() === '23000') {
                return ['ok' => false, 'code' => 'duplicate_trx', 'message' => 'এই TrxID আগেই জমা হয়েছে — একই TrxID দুইবার ব্যবহার করা যাবে না।'];
              }
              try {
                $st = $db->prepare('INSERT INTO subscription_requests (user_id, plan_key, months, price, trx_id, sender_phone, payment_method, smpg_payment_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $st->execute([$userId, $plan['key'], (int) $plan['months'], (int) $plan['price'], $trxId, substr(trim($senderPhone), 0, 32), $method, substr($smpgPaymentId, 0, 64)]);
              } catch (Throwable $e) {
                // Pre-migration DB without the SMPG columns.
                $st = $db->prepare('INSERT INTO subscription_requests (user_id, plan_key, months, price, trx_id, sender_phone) VALUES (?, ?, ?, ?, ?, ?)');
                $st->execute([$userId, $plan['key'], (int) $plan['months'], (int) $plan['price'], $trxId, substr(trim($senderPhone), 0, 32)]);
              }
            }
            return ['ok' => true, 'id' => (int) $db->lastInsertId(), 'price' => (int) $plan['price'], 'message' => 'অনুরোধ পাঠানো হয়েছে। যাচাই শেষে সাবস্ক্রিপশন চালু হলে এখানেই দেখতে পাবেন।'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'অনুরোধ সংরক্ষণ করা যায়নি। আবার চেষ্টা করুন।'];
        }
    }
}

if (!function_exists('repdoc_subscription_requests')) {
    function repdoc_subscription_requests(string $status = 'pending', int $limit = 100): array
    {
        $db = repdoc_db();
        if (!$db) return [];
        try {
            $st = $db->prepare('SELECT r.*, u.fullname, u.email FROM subscription_requests r LEFT JOIN users u ON u.id = r.user_id WHERE r.status = ? ORDER BY r.id DESC LIMIT ' . max(1, min(500, $limit)));
            $st->execute([$status]);
            return $st->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('repdoc_subscription_request_decide')) {
    function repdoc_subscription_request_decide(int $requestId, bool $approve, int $adminId): array
    {
        $db = repdoc_db();
        if (!$db) return ['ok' => false, 'message' => 'ডেটাবেস unavailable।'];
        try {
            $st = $db->prepare("SELECT * FROM subscription_requests WHERE id = ? AND status = 'pending'");
            $st->execute([$requestId]);
            $req = $st->fetch();
            if (!$req) return ['ok' => false, 'message' => 'অনুরোধটি পাওয়া যায়নি অথবা আগেই সিদ্ধান্ত হয়েছে।'];
            $newStatus = $approve ? 'approved' : 'rejected';
            try {
                // Rejection frees the TrxID for resubmission (DEC-011).
                $db->prepare('UPDATE subscription_requests SET status = ?, decided_at = ?, decided_by = ?, trx_active_key = ? WHERE id = ?')
                   ->execute([$newStatus, date('Y-m-d H:i:s'), $adminId, $approve ? (string) $req['trx_id'] : null, $requestId]);
            } catch (Throwable $e) {
                $db->prepare('UPDATE subscription_requests SET status = ?, decided_at = ?, decided_by = ? WHERE id = ?')
                   ->execute([$newStatus, date('Y-m-d H:i:s'), $adminId, $requestId]);
            }
            if ($approve) {
                $amount = (int) ($req['received_amount'] ?? 0);
                $grant = repdoc_subscription_apply_payment($req, $amount > 0 ? $amount : (int) $req['price'], 'purchase', $adminId);
                if ($grant['expires'] === null) return ['ok' => false, 'message' => 'অনুমোদন হয়েছে কিন্তু মেয়াদ যোগ করা যায়নি — ম্যানুয়ালি গ্রান্ট করুন।'];
                repdoc_subscription_notify($req, true, $grant);
                return ['ok' => true, 'message' => 'অনুমোদিত (' . $grant['days'] . ' দিন)। নতুন মেয়াদ শেষ: ' . $grant['expires']];
            }
            repdoc_subscription_notify($req, false);
            return ['ok' => true, 'message' => 'অনুরোধ বাতিল করা হয়েছে।'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'সিদ্ধান্ত সংরক্ষণ করা যায়নি।'];
        }
    }
}

if (!function_exists('repdoc_active_subscribers')) {
    function repdoc_active_subscribers(int $limit = 200): array
    {
        $db = repdoc_db();
        if (!$db) return [];
        try {
            $st = $db->prepare('SELECT u.id, u.fullname, u.email, MAX(g.expires_at) AS until FROM subscription_grants g JOIN users u ON u.id = g.user_id GROUP BY u.id, u.fullname, u.email HAVING MAX(g.expires_at) > ? ORDER BY until ASC LIMIT ' . max(1, min(1000, $limit)));
            $st->execute([date('Y-m-d H:i:s')]);
            return $st->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('repdoc_subscription_user_pending_request')) {
    function repdoc_subscription_user_pending_request(int $userId): ?array
    {
        $db = repdoc_db();
        if (!$db) return null;
        try {
            $st = $db->prepare("SELECT * FROM subscription_requests WHERE user_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1");
            $st->execute([$userId]);
            $row = $st->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('repdoc_subscription_user_latest_request')) {
    function repdoc_subscription_user_latest_request(int $userId): ?array
    {
        $db = repdoc_db();
        if (!$db) return null;
        try {
            $st = $db->prepare("SELECT * FROM subscription_requests WHERE user_id = ? ORDER BY id DESC LIMIT 1");
            $st->execute([$userId]);
            $row = $st->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }
}
