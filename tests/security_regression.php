<?php
declare(strict_types=1);

/**
 * Security regression tests for the hardening pass:
 *   - database-backed rate limiting with window reset
 *   - redaction of cookies / auth headers in bad-request logging
 *   - CSRF helpers and presence across form/API endpoints
 *   - installer removal and header/CSP hardening markers
 *
 * Run: php tests/security_regression.php
 */

define('DB_DRIVER', 'sqlite');
$testDb = sys_get_temp_dir() . '/repdoc-security-' . getmypid() . '.db';
define('CENTRAL_DB_PATH', $testDb);
putenv('DB_DRIVER=sqlite');

require dirname(__DIR__) . '/src/bootstrap.php';

$root = dirname(__DIR__);
$passed = 0;
$failed = 0;

function check(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  PASS  {$label}\n";
    } else {
        $failed++;
        echo "  FAIL  {$label}\n";
    }
}

function section(string $name): void
{
    echo "\n[{$name}]\n";
}

section('rate limiter');
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
$bucket = 'test_' . bin2hex(random_bytes(4));
$r1 = repdoc_rate_limit($bucket, 'subject-a', 2, 60);
$r2 = repdoc_rate_limit($bucket, 'subject-a', 2, 60);
$r3 = repdoc_rate_limit($bucket, 'subject-a', 2, 60);
check($r1['ok'] === true && $r1['hits'] === 1, 'first hit is allowed');
check($r2['ok'] === true && $r2['hits'] === 2, 'second hit is allowed');
check($r3['ok'] === false && $r3['hits'] === 3, 'third hit is blocked');
check($r3['retry_after'] > 0 && $r3['retry_after'] <= 60, 'retry_after is within the window');

$db = repdoc_db();
$db->prepare('UPDATE rate_limits SET window_start = ? WHERE bucket = ? AND subject = ?')
   ->execute([time() - 120, $bucket, hash('sha256', 'subject-a')]);
$r4 = repdoc_rate_limit($bucket, 'subject-a', 2, 60);
check($r4['ok'] === true && $r4['hits'] === 1, 'expired window resets the counter');

$other = repdoc_rate_limit($bucket, 'subject-b', 2, 60);
check($other['hits'] === 1, 'subjects are isolated');

section('bad-request redaction');
$_SERVER['REMOTE_ADDR'] = '203.0.113.11';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_USER_AGENT'] = 'RepdocRegressionTest/1.0';
$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer SECRET-AUTH-TOKEN';
$_SERVER['HTTP_X_API_KEY'] = 'SECRET-API-KEY';
$_SERVER['HTTP_COOKIE'] = 'repdoc_sid=SECRET-SESSION-VALUE';
$_COOKIE = ['repdoc_sid' => 'SECRET-SESSION-VALUE', 'theme' => 'SECRET-THEME'];

$sig = repdoc_log_bad_request(404, '/__security-test-' . bin2hex(random_bytes(4)), true);
check(is_string($sig) && $sig !== '', 'bad request was recorded');

$st = $db->prepare('SELECT * FROM bad_requests WHERE sig = ?');
$st->execute([$sig]);
$row = $st->fetch();
check(is_array($row), 'logged row is readable');
if (is_array($row)) {
    check(!str_contains((string) $row['cookies'], 'SECRET-SESSION-VALUE'), 'cookie values are not stored');
    check(str_contains((string) $row['cookies'], 'repdoc_sid=[redacted]'), 'cookie names are kept with redacted values');
    check($row['auth_header'] === '[redacted]', 'authorization header is redacted');
    check(!str_contains((string) $row['headers'], 'SECRET-AUTH-TOKEN'), 'bearer token is not stored');
    check(!str_contains((string) $row['headers'], 'SECRET-API-KEY'), 'api key header is not stored');
    check(str_contains((string) $row['headers'], '[redacted]'), 'sensitive headers are marked redacted');
    check(!str_contains((string) $row['headers'], 'SECRET-SESSION-VALUE'), 'cookie header value is not stored');
}
check(!str_contains((string) file_get_contents($root . '/src/bootstrap.php'), 'gethostbyaddr'), 'reverse DNS lookup removed from 404 logging');

section('csrf helpers');
$_SESSION['repdoc_csrf'] = 'test-token-123';
unset($_SERVER['HTTP_X_CSRF_TOKEN']);
check(csrf_verify('test-token-123') === true, 'matching token passes');
check(csrf_verify('wrong-token') === false, 'mismatched token fails');
check(csrf_verify(null) === false, 'missing token fails');
$_SERVER['HTTP_X_CSRF_TOKEN'] = 'test-token-123';
check(csrf_verify_request() === true, 'header token passes');
unset($_SERVER['HTTP_X_CSRF_TOKEN']);
check(csrf_verify_request() === false, 'missing header token fails');
$_POST['csrf_token'] = 'test-token-123';
check(csrf_verify_request() === true, 'form token passes');
unset($_POST['csrf_token']);

section('csrf coverage');
$formFiles = [
    'genaretor/birth/index.php',
    'genaretor/death/index.php',
    'genaretor/smartnid/index.php',
    'genaretor/cvmaker/index.php',
    'genaretor/nid/index.php',
];
foreach ($formFiles as $file) {
    check(str_contains((string) file_get_contents($root . '/' . $file), 'csrf_field()'), "form has a CSRF field: {$file}");
}

$endpointFiles = [
    'genaretor/birth/output.php',
    'genaretor/death/output.php',
    'genaretor/smartnid/output.php',
    'genaretor/cvmaker/output.php',
    'genaretor/nid/index.php',
    'genaretor/birth/api/fetch-birth.php',
    'genaretor/death/api/fetch-death.php',
];
foreach ($endpointFiles as $file) {
    $src = (string) file_get_contents($root . '/' . $file);
    check((bool) preg_match('/csrf_verify(_request)?\s*\(/', $src), "state-changing endpoint verifies CSRF: {$file}");
}

$jsTokenFiles = [
    'genaretor/birth/index.php',
    'genaretor/death/index.php',
];
foreach ($jsTokenFiles as $file) {
    check(str_contains((string) file_get_contents($root . '/' . $file), 'name="csrf-token"'), "page exposes a CSRF meta token: {$file}");
}

section('bdris tools');
$bdrisEntries = [
    'tools/bdris-tools/index.php' => '/guard.php',
    'tools/bdris-tools/form.php' => '/guard.php',
    'tools/bdris-tools/death.php' => '/guard.php',
    'tools/bdris-tools/correction.php' => '/guard.php',
    'tools/bdris-tools/saved.php' => '/guard.php',
    'tools/bdris-tools/find/index.php' => '/../guard.php',
    'tools/bdris-tools/find/birth-search.php' => '/../guard.php',
];
foreach ($bdrisEntries as $file => $guard) {
    check(is_file($root . '/' . $file), "BDRIS entry exists: {$file}");
    $src = (string) file_get_contents($root . '/' . $file);
    check(str_contains($src, "require __DIR__ . '{$guard}'"), "BDRIS entry is access guarded: {$file}");
}
check(str_contains((string) file_get_contents($root . '/admin/includes/layout.php'), "'slug' => 'bdris-tools'"), 'admin registry uses the bdris-tools slug');
$bdrisRules = (string) file_get_contents($root . '/tools/bdris-tools/.htaccess');
check(str_contains($bdrisRules, 'RewriteRule ^cache'), 'BDRIS tool rules deny the cache directory');
check(str_contains($bdrisRules, 'RewriteRule ^find/data'), 'BDRIS tool rules deny the record data directory');
check(str_contains((string) file_get_contents($root . '/tools/bdris-tools/find/data/.htaccess'), 'Require all denied'), 'BDRIS record data has a deny rule');
check(str_contains((string) file_get_contents($root . '/tools/bdris-tools/cache/.htaccess'), 'Require all denied'), 'BDRIS cache has a deny rule');
check(str_contains((string) file_get_contents($root . '/tools/bdris-tools/find/data/parts/.htaccess'), 'Require all denied'), 'BDRIS record parts have a deny rule');
check(!str_contains((string) file_get_contents($root . '/tools/bdris-tools/form.php'), 'birthsearch/index.php'), 'BDRIS form has no stale search link');
check(str_contains((string) file_get_contents($root . '/tools/bdris-tools/form.php'), 'href="find/index.php"'), 'BDRIS form links to the find search');
check(str_contains((string) file_get_contents($root . '/.gitignore'), 'tools/bdris-tools/find/data/all_records.json'), 'the merged record file is ignored by Git');
check(is_file($root . '/tools/bdris-tools/merge.php'), 'BDRIS merge page exists');
$mergeSrc = (string) file_get_contents($root . '/tools/bdris-tools/merge.php');
check(str_contains($mergeSrc, 'require_admin()'), 'BDRIS merge page is admin only');
check(str_contains($mergeSrc, 'csrf_verify_request()'), 'BDRIS merge page verifies CSRF');
check(str_contains($mergeSrc, 'all_records_part_'), 'BDRIS merge page reads the split parts');
$bdrisParts = glob($root . '/tools/bdris-tools/find/data/parts/all_records_part_*.json') ?: [];
check(count($bdrisParts) >= 2, 'BDRIS record data is split into parts');
$oversize = 0;
foreach ($bdrisParts as $part) {
    if ((int) filesize($part) >= 10 * 1024 * 1024) {
        $oversize++;
    }
}
check($oversize === 0, 'every BDRIS record part is under 10 MiB');

section('rate-limit coverage');
check(str_contains((string) file_get_contents($root . '/public/login/index.php'), "repdoc_rate_limit('login_ip'"), 'login is IP rate limited');
check(str_contains((string) file_get_contents($root . '/verify/index.php'), "repdoc_rate_limit('verify_ip'"), 'certificate verify is IP rate limited');
check(str_contains((string) file_get_contents($root . '/Entrepreneur/apply/index.php'), "repdoc_rate_limit('apply_hour'"), 'public application is rate limited');

section('headers and installers');
$bootstrap = (string) file_get_contents($root . '/src/bootstrap.php');
check(str_contains($bootstrap, 'Permissions-Policy: camera=()'), 'permissions policy header is present');
check(str_contains($bootstrap, 'static $sent = false;'), 'security headers are emitted once');
check(!is_file($root . '/genaretor/birth/install.php'), 'stale birth installer was removed');
$htaccess = (string) file_get_contents($root . '/.htaccess');
check(str_contains($htaccess, 'genaretor/birth/install\\.php'), 'root rules block the stale installer path');

section('open redirect');
$home = repdoc_url('/');
foreach (['//evil.example/x', 'https://evil.example/x', '/\\evil.example', "/\r\nSet-Cookie: x=1"] as $bad) {
    check(repdoc_safe_next($bad) === $home, 'rejects unsafe next: ' . addcslashes($bad, "\r\n"));
}
check(repdoc_safe_next(urldecode('/%0d%0aSet-Cookie:%20x=1')) === $home, 'rejects percent-encoded CRLF next');
check(str_contains(repdoc_safe_next('/admin/users.php?x=1'), '/admin/users.php?x=1'), 'allows project-relative next');
check(str_contains(repdoc_safe_next('/genaretor/birth/'), '/genaretor/birth/'), 'allows nested next');

section('csp nonce');
$nonce = repdoc_csp_nonce();
check((bool) preg_match('/^[a-f0-9]{32}$/', $nonce), 'nonce is 32 hex chars');
$stamped = repdoc_nonce_buffer('<script>var a=1</script><script src="/x.js"></script>');
check(substr_count($stamped, 'nonce="' . $nonce . '"') === 2, 'both inline and external scripts get the nonce');
check(!str_contains(repdoc_nonce_buffer('<script nonce="' . $nonce . '">x</script>'), 'nonce="' . $nonce . '" nonce="'), 'existing nonce is not duplicated');

section('transport + disclosure');
$htaccess = (string) file_get_contents($root . '/.htaccess');
check(str_contains($htaccess, 'includeSubDomains'), 'HSTS covers subdomains');
check(str_contains($htaccess, 'TraceEnable off'), 'TRACE is disabled');
check(str_contains($htaccess, '!^(GET|POST|HEAD|OPTIONS)$'), 'unsafe HTTP methods are rejected');
check(str_contains($htaccess, 'Cross-Origin-Opener-Policy'), 'COOP header is set');
$robots = (string) file_get_contents($root . '/robots.txt');
check(!str_contains(strtolower($robots), 'love'), 'robots.txt does not disclose internal paths');
check(!str_contains(strtolower($robots), 'database'), 'robots.txt does not describe protections');
check(is_file($root . '/.well-known/security.txt'), 'security.txt exists');

section('schema');
$tables = $db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'rate_limits'")->fetchAll(PDO::FETCH_COLUMN);
check(in_array('rate_limits', $tables, true), 'rate_limits table exists');

echo "\n{$passed} passed, {$failed} failed\n";
@unlink($testDb);
@unlink($testDb . '-wal');
@unlink($testDb . '-shm');
if ($failed > 0) exit(1);
