<?php
/**
 * Emergency restore Woodmart from lc4-backups after failed upgrade (disk quota).
 */
declare(strict_types=1);

$token_expected = 'lc4_' . substr(hash('sha256', 'lc4.ir|woodmart-restore|f34a'), 0, 32);

if (PHP_SAPI !== 'cli') {
    $token = isset($_GET['token']) ? (string) $_GET['token'] : '';
    if (!hash_equals($token_expected, $token)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Forbidden\n";
        exit;
    }
    header('Content-Type: text/plain; charset=utf-8');
}

$root = __DIR__;
$themes = $root . '/wp-content/themes';
$target = $themes . '/woodmart';
$backups = $root . '/wp-content/lc4-backups';
$stamp = isset($_GET['backup']) ? basename((string) $_GET['backup']) : 'woodmart-before-20261128-154656';
$source = $backups . '/' . $stamp;

function lc4_log(string $m): void
{
    echo $m . "\n";
}

lc4_log('LC4 Woodmart restore…');

if (is_dir($target)) {
    lc4_log('woodmart already exists at target.');
    exit(0);
}

if (!is_dir($source)) {
    lc4_log('ERROR: backup not found: ' . $stamp);
    $list = glob($backups . '/woodmart-before-*') ?: [];
    lc4_log('Available: ' . implode(', ', array_map('basename', $list)));
    exit(1);
}

if (!@rename($source, $target)) {
    lc4_log('ERROR: rename failed');
    exit(1);
}

$temp = $root . '/wp-content/temp';
foreach (['woodmart-update.zip', 'woodmart-extract'] as $name) {
    $p = $temp . '/' . $name;
    if (is_file($p)) {
        @unlink($p);
    } elseif (is_dir($p)) {
        lc4_rmdir($p);
    }
}

function lc4_rmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) ?: [] as $e) {
        if ($e === '.' || $e === '..') {
            continue;
        }
        $p = $dir . '/' . $e;
        is_dir($p) ? lc4_rmdir($p) : @unlink($p);
    }
    @rmdir($dir);
}

lc4_log('Restored woodmart from ' . $stamp);