<?php
declare(strict_types=1);

/**
 * Repdoc — subscriber reviews (real reviews only).
 *
 * One review per user (reviews.user_id UNIQUE). Only users with an
 * active subscription may submit; every submission/edit lands as
 * 'pending' and is published only after admin approval
 * (admin/reviews.php). Public surfaces (subscribe page section +
 * Product aggregateRating/review JSON-LD in src/seo.php) read
 * APPROVED reviews only, and emit nothing rating-shaped while the
 * approved count is zero — ratings are never invented.
 *
 * All readers fail soft (empty result) when the DB/table is missing,
 * so public pages never 500 over reviews.
 */

if (!function_exists('repdoc_reviews_summary')) {
    /**
     * Approved-review summary: ['count'=>int,'average'=>float,
     * 'distribution'=>[5=>n,4=>n,3=>n,2=>n,1=>n]].
     */
    function repdoc_reviews_summary(): array
    {
        $out = ['count' => 0, 'average' => 0.0, 'distribution' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]];
        if (!function_exists('repdoc_db')) return $out;
        $db = repdoc_db();
        if (!$db) return $out;
        try {
            $rows = $db->query("SELECT stars, COUNT(*) AS n FROM reviews WHERE status = 'approved' GROUP BY stars")
                ->fetchAll();
            $sum = 0;
            foreach ((array) $rows as $r) {
                $stars = max(1, min(5, (int) ($r['stars'] ?? 0)));
                $n = (int) ($r['n'] ?? 0);
                $out['distribution'][$stars] += $n;
                $out['count'] += $n;
                $sum += $stars * $n;
            }
            if ($out['count'] > 0) {
                $out['average'] = round($sum / $out['count'], 1);
            }
        } catch (Throwable $e) {
            return ['count' => 0, 'average' => 0.0, 'distribution' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]];
        }
        return $out;
    }
}

if (!function_exists('repdoc_reviews_approved')) {
    /**
     * Latest approved reviews with reviewer name, newest first.
     * Each row: id, user_id, stars, body, created_at, updated_at, fullname.
     */
    function repdoc_reviews_approved(int $limit = 24): array
    {
        if (!function_exists('repdoc_db')) return [];
        $db = repdoc_db();
        if (!$db) return [];
        $limit = max(1, min(100, $limit));
        try {
            $st = $db->prepare(
                "SELECT r.id, r.user_id, r.stars, r.body, r.created_at, r.updated_at, u.fullname
                 FROM reviews r JOIN users u ON u.id = r.user_id
                 WHERE r.status = 'approved'
                 ORDER BY COALESCE(r.reviewed_at, r.updated_at, r.created_at) DESC, r.id DESC
                 LIMIT $limit"
            );
            $st->execute();
            return array_values((array) $st->fetchAll());
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('repdoc_review_for_user')) {
    /** The user's own review row (any status), or null. */
    function repdoc_review_for_user(int $userId): ?array
    {
        if ($userId <= 0 || !function_exists('repdoc_db')) return null;
        $db = repdoc_db();
        if (!$db) return null;
        try {
            $st = $db->prepare('SELECT * FROM reviews WHERE user_id = ? LIMIT 1');
            $st->execute([$userId]);
            $row = $st->fetch();
            return is_array($row) ? $row : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('repdoc_review_submit')) {
    /**
     * Create or edit the user's single review. Always (re)enters
     * 'pending' — an edited approved review disappears from public
     * surfaces until re-approved. Caller must have verified the user
     * is logged in with an active subscription and CSRF.
     * Returns ['ok'=>bool,'error'=>string].
     */
    function repdoc_review_submit(int $userId, int $stars, string $body): array
    {
        $body = trim($body);
        if ($userId <= 0) return ['ok' => false, 'error' => 'লগইন করে আবার চেষ্টা করুন।'];
        if ($stars < 1 || $stars > 5) return ['ok' => false, 'error' => 'স্টার রেটিং বেছে নিন।'];
        $len = function_exists('mb_strlen') ? mb_strlen($body, 'UTF-8') : strlen($body);
        if ($len < 10) return ['ok' => false, 'error' => 'রিভিউ কমপক্ষে ১০ অক্ষরের হতে হবে।'];
        if ($len > 500) return ['ok' => false, 'error' => 'রিভিউ সর্বোচ্চ ৫০০ অক্ষরের হতে হবে।'];
        if (!function_exists('repdoc_db')) return ['ok' => false, 'error' => 'এখন রিভিউ জমা দেওয়া যাচ্ছে না — পরে আবার চেষ্টা করুন।'];
        $db = repdoc_db();
        if (!$db) return ['ok' => false, 'error' => 'এখন রিভিউ জমা দেওয়া যাচ্ছে না — পরে আবার চেষ্টা করুন।'];
        $now = date('Y-m-d H:i:s');
        try {
            $existing = repdoc_review_for_user($userId);
            if ($existing) {
                $st = $db->prepare(
                    "UPDATE reviews SET stars = ?, body = ?, status = 'pending',
                     reviewed_by = 0, reviewed_at = NULL, updated_at = ? WHERE user_id = ?"
                );
                $st->execute([$stars, $body, $now, $userId]);
            } else {
                $st = $db->prepare(
                    "INSERT INTO reviews (user_id, stars, body, status, reviewed_by, created_at, updated_at)
                     VALUES (?, ?, ?, 'pending', 0, ?, ?)"
                );
                $st->execute([$userId, $stars, $body, $now, $now]);
            }
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => 'রিভিউ সংরক্ষণ হয়নি — আবার চেষ্টা করুন।'];
        }
        return ['ok' => true, 'error' => ''];
    }
}

if (!function_exists('repdoc_reviews_admin_counts')) {
    /** ['pending'=>n,'approved'=>n,'rejected'=>n] for the admin page. */
    function repdoc_reviews_admin_counts(): array
    {
        $out = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
        if (!function_exists('repdoc_db')) return $out;
        $db = repdoc_db();
        if (!$db) return $out;
        try {
            $rows = $db->query('SELECT status, COUNT(*) AS n FROM reviews GROUP BY status')->fetchAll();
            foreach ((array) $rows as $r) {
                $s = (string) ($r['status'] ?? '');
                if (isset($out[$s])) $out[$s] = (int) ($r['n'] ?? 0);
            }
        } catch (Throwable $e) {}
        return $out;
    }
}

if (!function_exists('repdoc_reviews_admin_list')) {
    /** Reviews of one status (or all when $status='') with reviewer identity, newest first. */
    function repdoc_reviews_admin_list(string $status = 'pending', int $limit = 100): array
    {
        if (!function_exists('repdoc_db')) return [];
        $db = repdoc_db();
        if (!$db) return [];
        $limit = max(1, min(200, $limit));
        try {
            $sql = 'SELECT r.*, u.fullname, u.email, u.phone
                    FROM reviews r JOIN users u ON u.id = r.user_id';
            $params = [];
            if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
                $sql .= ' WHERE r.status = ?';
                $params[] = $status;
            }
            $sql .= " ORDER BY COALESCE(r.updated_at, r.created_at) DESC, r.id DESC LIMIT $limit";
            $st = $db->prepare($sql);
            $st->execute($params);
            return array_values((array) $st->fetchAll());
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('repdoc_review_set_status')) {
    /** Approve/reject one review. Returns true when a row changed. */
    function repdoc_review_set_status(int $reviewId, string $status, int $adminId): bool
    {
        if ($reviewId <= 0 || !in_array($status, ['approved', 'rejected', 'pending'], true)) return false;
        if (!function_exists('repdoc_db')) return false;
        $db = repdoc_db();
        if (!$db) return false;
        try {
            $st = $db->prepare('UPDATE reviews SET status = ?, reviewed_by = ?, reviewed_at = ? WHERE id = ?');
            $st->execute([$status, $adminId, date('Y-m-d H:i:s'), $reviewId]);
            return $st->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}
