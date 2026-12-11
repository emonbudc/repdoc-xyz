<?php
declare(strict_types=1);

/**
 * Repdoc — admin: unauthorized / bad request tracker.
 *
 * Rows are written by 404.php (wired as ErrorDocument 403 and 404), so every
 * missing or blocked URL is recorded with every available detail: path, query,
 * IP (and forwarded IPs), remote user / auth header, protocol, user agent,
 * platform, referer, cookies, all request headers, hostname, resolved user
 * profile (name + email when the probe came from a logged-in session) and
 * client-side details collected by the beacon. Paths that look like automated
 * probing (wp-login, .env, phpmyadmin, /admin/login, …) are tagged `probe`.
 *
 * Group 6 admin-theme conversion, 2026-12-11: shared .admin-table +
 * card-rows / .admin-chip-status / .admin-empty / .adm-info-rows /
 * summary.adm-details-btn; the Clear-log form submits via data-live with
 * the repdoc:live-applied reload listener; no inline styles, no own
 * style block. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';

$db = repdoc_db();


/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/seo.php precedent ('refresh' => true, 'url' => ...). The
 * no-JS path keeps the existing flash + redirect. flash_get() consumes
 * the flash, so it is read only on the live path.
 */
$brFinish = static function (string $url, array|string|null $field = null): void {
    if (admin_live_request()) {
        $flash = flash_get();
        $type = (string) ($flash['type'] ?? '');
        $payload = [
            'ok'      => $flash !== null && $type !== 'error' && $field === null,
            'type'       => $type,
            'message' => (string) ($flash['message'] ?? 'কিছুই হয়নি — আবার চেষ্টা করুন।'),
            'refresh' => true,
            'url'     => $url,
        ];
        if (is_array($field) && $field !== []) $payload['fields'] = $field;
        elseif (is_string($field) && $field !== '') $payload['field'] = $field;
        admin_live_json($payload);
    }
    redirect($url);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — পেজ রিফ্রেশ করে আবার চেষ্টা করুন।');
        $brFinish('bad-requests.php');
    }

    if ((string) ($_POST['action'] ?? '') === 'clear') {
        try {
            $db->exec('DELETE FROM bad_requests');
            flash_set('ok', 'ব্যাড-রিকোয়েস্ট লগ মোছা হয়েছে।');
        } catch (Throwable $e) {
            flash_set('error', 'লগ মোছা যায়নি।');
        }
        $brFinish('bad-requests.php');
    }
}

$filterStatus = (string) ($_GET['status'] ?? 'all');
if (!in_array($filterStatus, ['all', '403', '404'], true)) $filterStatus = 'all';

$filterDays = (string) ($_GET['days'] ?? '7');
if (!in_array($filterDays, ['1', '7', '30', 'all'], true)) $filterDays = '7';

$probeOnly = (string) ($_GET['probe'] ?? '') === '1';
$search    = trim((string) ($_GET['q'] ?? ''));

$rows  = [];
$stats = ['hits' => 0, 'unique' => 0, 'today' => 0, 'probes' => 0];

if ($db) {
    try {
        $stats['hits']   = (int) $db->query('SELECT COALESCE(SUM(hits), 0) FROM bad_requests')->fetchColumn();
        $stats['unique'] = (int) $db->query('SELECT COUNT(*) FROM bad_requests')->fetchColumn();
        $stats['probes'] = (int) $db->query('SELECT COUNT(*) FROM bad_requests WHERE probe = 1')->fetchColumn();

        $st = $db->prepare('SELECT COALESCE(SUM(hits), 0) FROM bad_requests WHERE last_seen >= ?');
        $st->execute([date('Y-m-d 00:00:00')]);
        $stats['today'] = (int) $st->fetchColumn();

        $where  = [];
        $params = [];

        if ($filterStatus !== 'all') {
            $where[]  = 'status = ?';
            $params[] = (int) $filterStatus;
        }
        if ($probeOnly) {
            $where[] = 'probe = 1';
        }
        if ($filterDays !== 'all') {
            $where[]  = 'last_seen >= ?';
            $params[] = date('Y-m-d 00:00:00', strtotime('-' . ((int) $filterDays - 1) . ' days'));
        }
        if ($search !== '') {
            $where[] = '(path LIKE ? OR query LIKE ? OR ip LIKE ? OR user_agent LIKE ? OR user_fullname LIKE ? OR user_email LIKE ? OR platform LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like, $like, $like, $like);
        }

        $sql = 'SELECT * FROM bad_requests'
             . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY last_seen DESC, hits DESC LIMIT 300';
        $st = $db->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();
    } catch (Throwable $e) {
        $db = null;
    }
}

/** Short human label for a user agent. */
if (!function_exists('badreq_device')) {
    function badreq_device(string $ua): string
    {
        if ($ua === '') return '—';
        $map = [
            'bot|crawl|spider|slurp|curl|wget|python|go-http|java' => 'Bot',
            'android'            => 'Android',
            'iphone|ipad|ipod'   => 'iOS',
            'windows'            => 'Windows',
            'mac os x|macintosh' => 'macOS',
            'linux'              => 'Linux',
        ];
        $low = strtolower($ua);
        foreach ($map as $needle => $label) {
            if (preg_match('~' . $needle . '~', $low)) return $label;
        }
        return 'Other';
    }
}

/** Pretty-print a JSON blob for the detail view. */
function badreq_pretty(?string $json): string
{
    if ($json === null || $json === '') return '';
    $d = json_decode($json, true);
    if (!is_array($d)) return (string) $json;
    $out = json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return $out === false ? (string) $json : $out;
}

admin_page_start('ব্যাড রিকোয়েস্ট', 'bad-requests.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">নিরাপত্তা</p>
        <h1 class="admin-title">ব্যাড রিকোয়েস্ট ট্র্যাকার</h1>
        <p class="admin-sub">ব্লক করা বা না-পাওয়া প্রতিটি URL পূর্ণ রিকোয়েস্ট বিবরণসহ — <code>/admin/login</code>, <code>/wp-login.php</code> ও <code>/.env</code>-এর মতো ডিবাগ প্রোবসহ। সারির <strong>বিবরণ</strong> চাপলে বিস্তারিত খুলবে।</p>
    </div>
    <?php if ($db && $stats['unique'] > 0): ?>
        <form method="post" action="bad-requests.php" data-live data-confirm="পুরো ব্যাড-রিকোয়েস্ট লগ মুছে ফেলবেন?" data-confirm-danger>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="clear">
            <button type="submit" class="btn btn-danger btn-sm">লগ মুছুন</button>
        </form>
    <?php endif; ?>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডাটাবেস সংযোগ পাওয়া যাচ্ছে না।</div>
<?php else: ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-shield"/></svg></span>
        <span class="stat-text"><span class="k">মোট হিট</span><span class="v"><?= number_format($stats['hits']) ?></span><span class="s">403 + 404</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-link"/></svg></span>
        <span class="stat-text"><span class="k">আলাদা টার্গেট</span><span class="v"><?= number_format($stats['unique']) ?></span><span class="s">পাথ + IP</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-log"/></svg></span>
        <span class="stat-text"><span class="k">আজ</span><span class="v"><?= number_format($stats['today']) ?></span><span class="s">হিট</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-search"/></svg></span>
        <span class="stat-text"><span class="k">প্রোব</span><span class="v"><?= number_format($stats['probes']) ?></span><span class="s">স্ক্যান প্যাটার্ন</span></span>
    </div>
</div>

<form class="filter-bar" method="get" action="bad-requests.php">
    <div class="field">
        <label for="q">খুঁজুন</label>
        <input type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="পাথ, কোয়েরি, IP, UA, নাম বা ইমেইল">
    </div>
    <div class="field">
        <label for="status">স্ট্যাটাস</label>
        <select id="status" name="status">
            <option value="all"<?= $filterStatus === 'all' ? ' selected' : '' ?>>সব</option>
            <option value="403"<?= $filterStatus === '403' ? ' selected' : '' ?>>403</option>
            <option value="404"<?= $filterStatus === '404' ? ' selected' : '' ?>>404</option>
        </select>
    </div>
    <div class="field">
        <label for="days">সময়কাল</label>
        <select id="days" name="days">
            <option value="1"<?= $filterDays === '1' ? ' selected' : '' ?>>আজ</option>
            <option value="7"<?= $filterDays === '7' ? ' selected' : '' ?>>৭ দিন</option>
            <option value="30"<?= $filterDays === '30' ? ' selected' : '' ?>>৩০ দিন</option>
            <option value="all"<?= $filterDays === 'all' ? ' selected' : '' ?>>সব সময়</option>
        </select>
    </div>
    <div class="field">
        <label for="probe">ফিল্টার</label>
        <label class="adm-switch-row" for="probe">
            <span class="adm-switch"><input type="checkbox" id="probe" name="probe" value="1"<?= $probeOnly ? ' checked' : '' ?>><span class="track"></span></span>
            <span class="adm-switch-text">শুধু প্রোব</span>
        </label>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">প্রয়োগ করুন</button>
    <a class="btn btn-secondary btn-sm" href="bad-requests.php">রিসেট</a>
</form>

<div class="panel">
    <div class="panel-head">
        লগ
        <span class="count"><?= number_format(count($rows)) ?>টি সারি</span>
    </div>
    <div class="panel-body">
        <?php if ($rows === []): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">search_off</span></div>
                <div class="ae-title">এই ফিল্টারে কোনো রেকর্ড নেই</div>
                <div class="ae-text">এখনো না-পাওয়া বা ব্লক করা কিছু ট্র্যাক হয়নি — বড় সময়কাল দিয়ে দেখুন।</div>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <thead>
                        <tr>
                            <th>স্ট্যাটাস</th>
                            <th>পাথ</th>
                            <th>হিট</th>
                            <th>IP</th>
                            <th>প্ল্যাটফর্ম</th>
                            <th>ইউজার</th>
                            <th>ডিভাইস</th>
                            <th>শেষ দেখা</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $status = (int) $row['status'];
                            $statusClass = $status === 403 ? 'is-revoked' : 'is-pending';
                            $path = (string) $row['path'];
                            $query = (string) ($row['query'] ?? '');
                            $ua = (string) ($row['user_agent'] ?? '');
                            $platform = (string) ($row['platform'] ?? '');
                            if ($platform === '') $platform = badreq_device($ua);
                            $fullname = (string) ($row['user_fullname'] ?? '');
                            $email    = (string) ($row['user_email'] ?? '');
                            $userId   = (int) ($row['user_id'] ?? 0);
                            $ipFwd    = (string) ($row['ip_forwarded'] ?? '');
                            $remoteU   = (string) ($row['remote_user'] ?? '');
                            $authH     = (string) ($row['auth_header'] ?? '');
                            $proto     = (string) ($row['protocol'] ?? '');
                            $hostname  = (string) ($row['hostname'] ?? '');
                            $cookies   = (string) ($row['cookies'] ?? '');
                            $headers   = (string) ($row['headers'] ?? '');
                            $client    = (string) ($row['client_info'] ?? '');
                            ?>
                            <tr>
                                <td class="adm-inline-cell">
                                    <span class="admin-chip-status <?= $statusClass ?>"><?= $status ?></span>
                                    <?php if ((int) $row['probe'] === 1): ?>
                                        <span class="admin-chip-status is-pending" title="প্রোব / ডিবাগ প্যাটার্ন">প্রোব</span>
                                    <?php endif; ?>
                                </td>
                                <td class="wrap" data-label="পাথ">
                                    <span class="cell-name adm-ellipsis admin-mono" title="<?= e($path . ($query !== '' ? '?' . $query : '')) ?>"><?= e($path) ?><?php if ($query !== ''): ?><span class="cell-sub">?<?= e($query) ?></span><?php endif; ?></span>
                                    <details class="br-details">
                                        <summary class="adm-details-btn">বিবরণ</summary>
                                        <div>
                                            <div class="adm-info-rows">
                                                <div class="adm-info-row"><span class="k">মেথড</span><span class="v admin-mono"><?= e((string) $row['method']) ?></span></div>
                                                <div class="adm-info-row"><span class="k">প্রোটোকল</span><span class="v admin-mono"><?= e($proto !== '' ? $proto : '—') ?></span></div>
                                                <div class="adm-info-row"><span class="k">IP</span><span class="v admin-mono"><?= e((string) $row['ip']) ?></span></div>
                                                <div class="adm-info-row"><span class="k">ফরওয়ার্ড করা IP</span><span class="v admin-mono"><?= e($ipFwd !== '' ? $ipFwd : '—') ?></span></div>
                                                <div class="adm-info-row"><span class="k">হোস্টনেম (rDNS)</span><span class="v admin-mono"><?= e($hostname !== '' ? $hostname : '—') ?></span></div>
                                                <div class="adm-info-row"><span class="k">রিমোট ইউজার</span><span class="v admin-mono"><?= e($remoteU !== '' ? $remoteU : '—') ?></span></div>
                                                <div class="adm-info-row"><span class="k">অথ হেডার</span><span class="v admin-mono"><?= e($authH !== '' ? $authH : '—') ?></span></div>
                                                <div class="adm-info-row"><span class="k">ইউজার এজেন্ট</span><span class="v admin-mono"><?= e($ua) ?></span></div>
                                                <?php if ((string) ($row['referer'] ?? '') !== ''): ?>
                                                    <div class="adm-info-row"><span class="k">Referer</span><span class="v admin-mono"><?= e((string) $row['referer']) ?></span></div>
                                                <?php endif; ?>
                                                <div class="adm-info-row"><span class="k">প্রথম দেখা</span><span class="v admin-mono"><?= e((string) $row['first_seen']) ?></span></div>
                                                <div class="adm-info-row"><span class="k">শেষ দেখা</span><span class="v admin-mono"><?= e((string) $row['last_seen']) ?></span></div>
                                                <div class="adm-info-row"><span class="k">হিট</span><span class="v admin-mono"><?= (int) $row['hits'] ?></span></div>
                                            </div>
                                            <?php if ($cookies !== ''): ?>
                                                <p class="cell-sub">কুকি</p>
                                                <pre class="admin-mono"><?= e(badreq_pretty($cookies)) ?></pre>
                                            <?php endif; ?>
                                            <?php if ($headers !== ''): ?>
                                                <p class="cell-sub">রিকোয়েস্ট হেডার</p>
                                                <pre class="admin-mono"><?= e(badreq_pretty($headers)) ?></pre>
                                            <?php endif; ?>
                                            <?php if ($client !== ''): ?>
                                                <p class="cell-sub">ক্লায়েন্ট বিবরণ (বিকন)</p>
                                                <pre class="admin-mono"><?= e(badreq_pretty($client)) ?></pre>
                                            <?php endif; ?>
                                        </div>
                                    </details>
                                </td>
                                <td class="num" data-label="হিট"><?= (int) $row['hits'] ?></td>
                                <td data-label="IP"><span class="cell-sub admin-mono"><?= e((string) $row['ip']) ?></span></td>
                                <td data-label="প্ল্যাটফর্ম"><span class="cell-sub"><?= e($platform) ?></span></td>
                                <td data-label="ইউজার">
                                    <?php if ($fullname !== '' || $email !== ''): ?>
                                        <span class="cell-name"><?= e($fullname !== '' ? $fullname : '—') ?></span><?php if ($email !== ''): ?><span class="cell-sub admin-mono"><?= e($email) ?></span><?php endif; ?><?php if ($userId > 0): ?><span class="cell-sub">id <?= $userId ?></span><?php endif; ?>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td data-label="ডিভাইস" title="<?= e($ua) ?>">
                                    <span class="cell-sub"><?= e(badreq_device($ua)) ?><?php if ((string) $row['method'] !== 'GET'): ?> · <?= e((string) $row['method']) ?><?php endif; ?></span>
                                </td>
                                <td data-label="শেষ দেখা" title="প্রথম দেখা <?= e((string) $row['first_seen']) ?>"><span class="cell-sub"><?= e((string) $row['last_seen']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php endif; ?>

<script>
(function () {
    /* Live submits refresh the page: the toast shows first, then the
       reload (same 1200ms timing as the shell's non-JSON fallback).
       Same pattern as admin/seo.php — the shell handler itself does not
       act on res.refresh, so the page listens for repdoc:live-applied. */
    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh) {
            setTimeout(function () { location.reload(); }, 1200);
        }
    });
})();
</script>

<?php admin_page_end(); ?>
