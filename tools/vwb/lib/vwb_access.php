<?php
/**
 * VWB access control — Repdoc VWB rebuild, Phase 1 (plan §10).
 *
 * Access rule: an admin may always use the VWB tool; any other logged-in
 * user may use it only when an admin has granted them access
 * (`users.vwb_access = 1`). The fee for a direct application is always
 * deducted from the *acting* user's own balance (see vwb_applications.php).
 *
 * Loaded by tools/vwb/lib/guard.php. Keep this file free of output.
 */

declare(strict_types=1);

/** True when the user id has a per-user VWB grant (users.vwb_access = 1). */
function vwb_is_granted(int $userId): bool
{
    if ($userId <= 0) {
        return false;
    }
    try {
        $db = repdoc_db();
    } catch (Throwable $e) {
        return false;
    }
    try {
        $st = $db->prepare('SELECT vwb_access FROM users WHERE id = ? LIMIT 1');
        $st->execute([$userId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        // Column missing on a database whose migration has not run yet.
        return false;
    }
    return $row !== false && (int) ($row['vwb_access'] ?? 0) === 1;
}

/** True when the current user may use the VWB tool (admin OR granted). */
function vwb_user_can_access(): bool
{
    if (function_exists('is_admin') && is_admin()) {
        return true;
    }
    $user = function_exists('current_user') ? current_user() : null;
    if (!$user || empty($user['id'])) {
        return false;
    }
    return vwb_is_granted((int) $user['id']);
}
