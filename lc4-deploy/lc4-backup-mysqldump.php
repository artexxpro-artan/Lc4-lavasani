<?php
/**
 * LC4 DB backup via mysqldump (cleaner than PHP row export). DELETE after use.
 */
declare(strict_types=1);

$token = 'lc4_' . substr(hash('sha256', 'lc4.ir|mysqldump|f34a'), 0, 32);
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
$file = $outDir . '/lc4-mysqldump-' . $stamp . '.sql.gz';

require $root . '/wp-config.php';

$cmd = sprintf(
    'mysqldump --single-transaction --quick --default-character-set=utf8mb4 -h %s -u %s %s %s 2>/dev/null | gzip -c > %s',
    escapeshellarg(DB_HOST),
    escapeshellarg(DB_USER),
    escapeshellarg(DB_NAME),
    '', // password via defaults file below
    escapeshellarg($file)
);

$cnf = tempnam(sys_get_temp_dir(), 'lc4cnf');
file_put_contents($cnf, "[client]\npassword=" . DB_PASSWORD . "\n");
$cmd = sprintf(
    'mysqldump --defaults-extra-file=%s --single-transaction --quick --default-character-set=utf8mb4 -h %s -u %s %s 2>/dev/null | gzip -c > %s',
    escapeshellarg($cnf),
    escapeshellarg(DB_HOST),
    escapeshellarg(DB_USER),
    escapeshellarg(DB_NAME),
    escapeshellarg($file)
);
exec($cmd, $out, $code);
@unlink($cnf);

if ($code !== 0 || !is_file($file) || filesize($file) < 1000) {
    exit('DUMP_FAILED code=' . $code);
}

echo "OK\n";
echo "file=/wp-content/lc4-backups/" . basename($file) . "\n";
echo "bytes=" . filesize($file) . "\n";