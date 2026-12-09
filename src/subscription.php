<?php
declare(strict_types=1);

/**
 * Repdoc — subscriptions for the form-based document generators.
 *
 * Business model (owner decision, 2026-11-24; tiers revised 2026-12-09):
 *  - Template files (PSD / AI / Word / Excel) download free behind a
 *    short ad gate — see the download endpoints.
 *  - Generators are paid: a time-based subscription with three monthly
 *    tier plans (Pro ৳500, Heavy ৳900, Max ৳1500), each carrying a
 *    per-calendar-month quota for priced tools, BDRIS submissions and
 *    generators (quota 0 = unlimited). Payment is manual bKash: the
 *    user sends money, submits the transaction ID on
 *    public/subscribe/, and an admin approves it in
 *    admin/subscriptions.php, which grants the months. Quotas bind only
 *    holders of these tier plans; legacy grants (no plan_key) keep the
 *    old unlimited behaviour.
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
            ['key' => 'pro',   'label' => 'Pro',   'months' => 1, 'price' => 500,  'tool_quota' => 30,  'bdris_quota' => 50,  'generator_quota' => 50],
            ['key' => 'heavy', 'label' => 'Heavy', 'months' => 1, 'price' => 900,  'tool_quota' => 70,  'bdris_quota' => 120, 'generator_quota' => 120],
            ['key' => 'max',   'label' => 'Max',   'months' => 1, 'price' => 1500, 'tool_quota' => 150, 'bdris_quota' => 300, 'generator_quota' => 300],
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
                            $plans[] = [
                                'key' => $key, 'label' => $label !== '' ? $label : $key, 'months' => $months, 'price' => $price,
                                'tool_quota' => max(0, (int) ($p['tool_quota'] ?? 0)),
                                'bdris_quota' => max(0, (int) ($p['bdris_quota'] ?? 0)),
                                'generator_quota' => max(0, (int) ($p['generator_quota'] ?? 0)),
                            ];
                        }
                    }
                    if ($plans !== []) {
                        $defaults['plans'] = $plans;
                        // One-time migration (2026-12-09): a settings file
                        // still holding exactly the legacy duration plans
                        // (monthly/half/yearly) is upgraded in place to
                        // the Pro/Heavy/Max tiers, keeping the bKash
                        // number and the subscription-only switch.
                        $keys = array_map(static fn(array $p): string => (string) $p['key'], $plans);
                        sort($keys);
                        if ($keys === ['half', 'monthly', 'yearly']) {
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

if (!function_exists('repdoc_subscription_grant')) {
    /**
     * Grant months to a user, stacking on the current expiry when one
     * is still active. Returns the new expiry, or null on failure.
     */
    function repdoc_subscription_grant(int $userId, int $months, int $price, string $source, string $ref = '', int $actorId = 0, string $planKey = ''): ?string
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
            $st = $db->prepare('INSERT INTO subscription_grants (user_id, months, price, source, ref, starts_at, expires_at, created_by, plan_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([
                $userId, $months, $price,
                substr($source, 0, 32), substr($ref, 0, 64),
                $base->format('Y-m-d H:i:s'), $expires->format('Y-m-d H:i:s'),
                $actorId, substr($planKey, 0, 32),
            ]);
            return $expires->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('repdoc_subscription_request_create')) {
    function repdoc_subscription_request_create(int $userId, string $planKey, string $trxId, string $senderPhone): array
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
                return ['ok' => false, 'message' => 'আপনার একটি অনুরোধ ইতিমধ্যে যাচাইয়ের অপেক্ষায় আছে।'];
            }
            $st = $db->prepare('INSERT INTO subscription_requests (user_id, plan_key, months, price, trx_id, sender_phone) VALUES (?, ?, ?, ?, ?, ?)');
            $st->execute([$userId, $plan['key'], (int) $plan['months'], (int) $plan['price'], $trxId, substr(trim($senderPhone), 0, 32)]);
            return ['ok' => true, 'message' => 'অনুরোধ পাঠানো হয়েছে। যাচাই শেষে সাবস্ক্রিপশন চালু হলে এখানেই দেখতে পাবেন।'];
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
            $db->prepare('UPDATE subscription_requests SET status = ?, decided_at = ?, decided_by = ? WHERE id = ?')
               ->execute([$newStatus, date('Y-m-d H:i:s'), $adminId, $requestId]);
            if ($approve) {
                $expires = repdoc_subscription_grant((int) $req['user_id'], (int) $req['months'], (int) $req['price'], 'purchase', (string) $req['trx_id'], $adminId, (string) ($req['plan_key'] ?? ''));
                if ($expires === null) return ['ok' => false, 'message' => 'অনুমোদন হয়েছে কিন্তু মেয়াদ যোগ করা যায়নি — ম্যানুয়ালি গ্রান্ট করুন।'];
                return ['ok' => true, 'message' => 'অনুমোদিত। নতুন মেয়াদ শেষ: ' . $expires];
            }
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

if (!function_exists('user_current_plan')) {
    /**
     * The tier plan governing a user right now, or null. The governing
     * grant is the one with the latest expiry (MAX(expires_at), the
     * same grant user_subscription_until() reports); only when that
     * expiry is still in the future AND its plan_key resolves to a
     * configured plan do the plan's monthly quotas bind the user.
     * Legacy grants (empty plan_key) and expired users return null —
     * quotas never apply to them.
     */
    function user_current_plan(int $userId): ?array
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0) return null;
        try {
            $st = $db->prepare('SELECT plan_key, expires_at FROM subscription_grants WHERE user_id = ? ORDER BY expires_at DESC, id DESC LIMIT 1');
            $st->execute([$userId]);
            $row = $st->fetch();
            if (!$row) return null;
            if ((string) ($row['expires_at'] ?? '') <= date('Y-m-d H:i:s')) return null;
            $key = trim((string) ($row['plan_key'] ?? ''));
            if ($key === '') return null;
            return repdoc_subscription_plan($key);
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('repdoc_plan_usage')) {
    /**
     * This calendar month's subscription-covered usage in one quota
     * category, counted from usage_log rows written with
     * status='ok' AND detail='subscription' (charge_tool's subscription
     * branch and the BDRIS Tools submit hooks):
     *  - 'generator': the generator tool keys (incl. every prottoyon_*)
     *  - 'bdris':     the synthetic 'bdris_submit' key
     *  - 'tool':      every other tool key
     */
    function repdoc_plan_usage(int $userId, string $category): int
    {
        $db = repdoc_db();
        if (!$db || $userId <= 0) return 0;
        try {
            $from = date('Y-m-01 00:00:00');
            $to = date('Y-m-01 00:00:00', strtotime('first day of next month'));
            $gen = "tool_key IN ('birth_generator', 'death_generator', 'smartnid', 'cvmaker', 'nid') OR tool_key LIKE 'prottoyon%'";
            if ($category === 'bdris') {
                $cond = "tool_key = 'bdris_submit'";
            } elseif ($category === 'generator') {
                $cond = '(' . $gen . ')';
            } else {
                $cond = "NOT (" . $gen . ") AND tool_key <> 'bdris_submit'";
            }
            $st = $db->prepare("SELECT COUNT(*) FROM usage_log WHERE user_id = ? AND status = 'ok' AND detail = 'subscription' AND created_at >= ? AND created_at < ? AND " . $cond);
            $st->execute([$userId, $from, $to]);
            return (int) $st->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('repdoc_plan_quota_gate')) {
    /**
     * Monthly-quota check for one category ('tool' | 'bdris' |
     * 'generator'). Fail-open by design: no tier plan, a quota of 0
     * (unlimited) or any storage error all allow the action — quotas
     * only ever bind an active Pro/Heavy/Max holder who has used up
     * that category's monthly quota.
     *
     * @return array{allowed:bool, used:int, quota:int, plan:?array}
     */
    function repdoc_plan_quota_gate(int $userId, string $category): array
    {
        try {
            $plan = user_current_plan($userId);
            if ($plan === null) {
                return ['allowed' => true, 'used' => 0, 'quota' => 0, 'plan' => null];
            }
            $field = $category === 'generator' ? 'generator_quota' : ($category === 'bdris' ? 'bdris_quota' : 'tool_quota');
            $quota = (int) ($plan[$field] ?? 0);
            if ($quota <= 0) {
                return ['allowed' => true, 'used' => 0, 'quota' => 0, 'plan' => $plan];
            }
            $used = repdoc_plan_usage($userId, $category);
            return ['allowed' => $used < $quota, 'used' => $used, 'quota' => $quota, 'plan' => $plan];
        } catch (Throwable $e) {
            return ['allowed' => true, 'used' => 0, 'quota' => 0, 'plan' => null];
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
