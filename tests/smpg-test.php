<?php
declare(strict_types=1);
// Local tests for src/smpg.php pure functions (no network, no secrets).
define('REPDOC_LOVE', sys_get_temp_dir() . '/smpg-test-love');
@mkdir(REPDOC_LOVE, 0700, true);
file_put_contents(REPDOC_LOVE . '/smpg-config.php', "<?php return ['smpg_url' => 'smpg://smpg_testsecret@smpg-core.example.workers.dev'];");
require dirname(__DIR__) . '/src/smpg.php';

$fail = 0;
function check(string $name, bool $ok): void { global $fail; echo ($ok ? "PASS" : "FAIL") . " $name\n"; if (!$ok) $fail++; }

$cfg = repdoc_smpg_config();
check('config base', $cfg !== null && $cfg['base'] === 'https://smpg-core.example.workers.dev');
check('config secret', $cfg !== null && $cfg['secret'] === 'smpg_testsecret');
check('localhost http', (repdoc_smpg_parse_url('smpg://smpg_x@localhost:8787')['base'] ?? '') === 'http://localhost:8787');
check('bad url null', repdoc_smpg_parse_url('https://example.com') === null);

$body = '{"type":"payment.paid","data":{"external_order_id":"42","amount":600}}';
$t = time();
$sig = 't=' . $t . ',v1=' . hash_hmac('sha256', $t . '.' . $body, 'smpg_testsecret');
check('valid signature', repdoc_smpg_verify_signature($body, $sig));
check('tampered body rejected', !repdoc_smpg_verify_signature($body . ' ', $sig));
check('missing header rejected', !repdoc_smpg_verify_signature($body, null));
$old = $t - 3600;
$sigOld = 't=' . $old . ',v1=' . hash_hmac('sha256', $old . '.' . $body, 'smpg_testsecret');
check('stale timestamp rejected', !repdoc_smpg_verify_signature($body, $sigOld));

@unlink(REPDOC_LOVE . '/smpg-config.php');
exit($fail === 0 ? 0 : 1);
