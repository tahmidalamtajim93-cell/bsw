<?php
// Restore a backup into an EMPTY database (schema.sql already applied).
// Usage: DATABASE_URL=... php bin/restore.php bsw-backup-....json.gz
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../src/core.php';
require __DIR__ . '/../src/admin.php';

$file = $argv[1] ?? exit("Give the backup file path.\n");
$b = json_decode((string)gzdecode((string)file_get_contents($file)), true);
if (($b['app'] ?? '') !== 'bsw') exit("Not a BSW backup.\n");
if ((int)val('SELECT count(*) FROM administrators') > 0 || (int)val('SELECT count(*) FROM members') > 0) exit("Refusing: database is not empty.\n");

db()->beginTransaction();
run('DELETE FROM website_settings');
foreach (BACKUP_TABLES as $t) {
    $columns = array_column(rows("SELECT column_name FROM information_schema.columns WHERE table_schema='bsw' AND table_name=?", [$t]), 'column_name');
    foreach ($b['tables'][$t] ?? [] as $r) {
        $cols = array_values(array_intersect(array_keys($r), $columns));
        $st = db()->prepare("INSERT INTO $t (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')');
        foreach ($cols as $i => $c) {
            $v = $r[$c];
            if ($t === 'files' && $c === 'data') $st->bindValue($i + 1, base64_decode($v), PDO::PARAM_LOB);
            else $st->bindValue($i + 1, $v, is_bool($v) ? PDO::PARAM_BOOL : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
        }
        $st->execute();
    }
    if ($t !== 'website_settings') run("SELECT setval(pg_get_serial_sequence('bsw.$t','id'), COALESCE((SELECT max(id) FROM $t),0)+1, false)");
    echo $t . ': ' . count($b['tables'][$t] ?? []) . "\n";
}
db()->commit();
echo "Restore complete.\n";
