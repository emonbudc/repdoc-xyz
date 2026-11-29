<?php
declare(strict_types=1);
// TEMPORARY diagnostic probe (key-gated). Remove after use.
if (($_GET['k'] ?? '') !== '9d41f7c2') { http_response_code(404); exit; }
header('Content-Type: text/plain; charset=utf-8');
define('REPDOC_ROOT', __DIR__);
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/lactating.php';

$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
echo 'driver: ' . $db->getAttribute(PDO::ATTR_DRIVER_NAME) . "\n";
try { echo 'version: ' . $db->query('SELECT VERSION()')->fetchColumn() . "\n"; } catch (Throwable $e) { echo 'version err: ' . $e->getMessage() . "\n"; }

// 1) Does the table exist?
try {
    $t = $db->query("SHOW TABLES LIKE 'lactating_packages'")->fetchColumn();
    echo 'table exists: ' . ($t ? 'yes' : 'no') . "\n";
    if ($t) {
        foreach ($db->query('SHOW CREATE TABLE lactating_packages') as $r) {
            echo "--- create sql ---\n" . $r[1] . "\n---\n";
        }
    }
} catch (Throwable $e) { echo 'show err: ' . $e->getMessage() . "\n"; }

// 2) Raw DDL attempt (same SQL as lactating_ensure_table) with the error visible.
try {
    $idCol = ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $db->exec("CREATE TABLE IF NOT EXISTS lactating_packages (id $idCol, user_id INTEGER NOT NULL, month_label TEXT NOT NULL DEFAULT '', fiscal_year TEXT NOT NULL DEFAULT '', data_json TEXT NOT NULL, created_at TEXT NOT NULL, updated_at TEXT NOT NULL)");
    echo "ddl: ok\n";
} catch (Throwable $e) { echo 'ddl err: ' . $e->getMessage() . "\n"; }

// 3) The real save path with a throwaway user id.
try {
    $newId = lactating_save(999999, lactating_defaults());
    echo 'lactating_save => ' . var_export($newId, true) . "\n";
    if ($newId > 0) {
        $db->exec('DELETE FROM lactating_packages WHERE user_id = 999999');
        echo "cleanup: done\n";
    }
} catch (Throwable $e) { echo 'save threw: ' . $e->getMessage() . "\n"; }

// 4) Manual insert mirroring lactating_save's SQL, error visible.
try {
    $json = json_encode(lactating_defaults(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo 'json len: ' . ($json === false ? 'FALSE' : strlen($json)) . "\n";
    $now = date('Y-m-d H:i:s');
    $st = $db->prepare('INSERT INTO lactating_packages (user_id, month_label, fiscal_year, data_json, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
    $st->execute([999999, 'x', 'y', $json, $now, $now]);
    echo 'manual insert id: ' . $db->lastInsertId() . "\n";
    $db->exec('DELETE FROM lactating_packages WHERE user_id = 999999');
} catch (Throwable $e) { echo 'manual insert err: ' . $e->getMessage() . "\n"; }
echo "PROBE END\n";
