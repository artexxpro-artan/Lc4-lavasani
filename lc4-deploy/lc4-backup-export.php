<?php
/**
 * LC4 full backup: MySQL dump + manifest (run from artexx wget or browser with token).
 * DELETE after use.
 */
declare(strict_types=1);

$token = 'lc4_' . substr(hash('sha256', 'lc4.ir|backup-export|f34a'), 0, 32);
if (PHP_SAPI !== 'cli') {
    $got = isset($_GET['token']) ? (string) $_GET['token'] : '';
    if (!hash_equals($token, $got)) {
        http_response_code(403);
        exit('Forbidden');
    }
    header('Content-Type: text/plain; charset=utf-8');
}

$root = __DIR__;
$outDir = $root . '/wp-content/lc4-backups';
@mkdir($outDir, 0755, true);
$stamp = gmdate('Ymd-His');
$sqlPath = $outDir . '/lc4-db-' . $stamp . '.sql';

require $root . '/wp-config.php';

$pref = $table_prefix ?? 'wp_';
$tables = [];
$mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
if ($mysqli->connect_errno) {
    exit('DB connect failed: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');
$res = $mysqli->query('SHOW TABLES');
while ($row = $res->fetch_array()) {
    $tables[] = $row[0];
}

$fp = fopen($sqlPath, 'wb');
if (!$fp) {
    exit('Cannot write sql file');
}
fwrite($fp, "-- LC4 backup {$stamp}\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");

foreach ($tables as $table) {
    $cre = $mysqli->query('SHOW CREATE TABLE `' . $mysqli->real_escape_string($table) . '`');
    $creRow = $cre->fetch_assoc();
    fwrite($fp, "\nDROP TABLE IF EXISTS `{$table}`;\n");
    fwrite($fp, $creRow['Create Table'] . ";\n\n");
    $data = $mysqli->query("SELECT * FROM `{$table}`");
    if ($data && $data->num_rows > 0) {
        while ($r = $data->fetch_assoc()) {
            $vals = [];
            foreach ($r as $v) {
                $vals[] = $v === null ? 'NULL' : "'" . $mysqli->real_escape_string((string) $v) . "'";
            }
            fwrite($fp, "INSERT INTO `{$table}` VALUES (" . implode(',', $vals) . ");\n");
        }
    }
}
fwrite($fp, "\nSET FOREIGN_KEY_CHECKS=1;\n");
fclose($fp);
$mysqli->close();

$manifest = [
    'created_at' => $stamp,
    'sql'        => basename($sqlPath),
    'sql_bytes'  => filesize($sqlPath),
    'db_name'    => DB_NAME,
    'prefix'     => $pref,
];
file_put_contents($outDir . '/lc4-backup-' . $stamp . '.json', json_encode($manifest, JSON_PRETTY_PRINT));

echo "OK\n";
echo "sql=/wp-content/lc4-backups/" . basename($sqlPath) . "\n";
echo "bytes=" . filesize($sqlPath) . "\n";