<?php
/**
 * One-shot Woodmart parent theme install/upgrade from a ZIP URL (no Envato token).
 *
 * Usage:
 *   GET https://lc4.ir/lc4-woodmart-update.php?token=TOKEN
 *   GET ...&package=https://example.com/woodmart-x.y.z.zip  (optional)
 *
 * Delete this file from public_html after success.
 */

declare(strict_types=1);

$token_expected = 'lc4_' . substr(hash('sha256', 'lc4.ir|woodmart-update|f34a'), 0, 32);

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
$default_package = 'https://novinmaster.com/wp-content/uploads/2026/11/woodmart-8.6.7.zip';
$package = isset($_GET['package']) ? (string) $_GET['package'] : $default_package;

if (!preg_match('#^https?://#i', $package)) {
    echo "ERROR: invalid package URL\n";
    exit(1);
}

$themes_dir = $root . '/wp-content/themes';
$target     = $themes_dir . '/woodmart';
$backup_dir = $root . '/wp-content/lc4-backups';
$tmp_zip    = $root . '/wp-content/temp/woodmart-update.zip';
$tmp_extract = $root . '/wp-content/temp/woodmart-extract';

function lc4_wm_log(string $msg): void
{
    echo $msg . "\n";
    if (function_exists('flush')) {
        @flush();
    }
}

function lc4_wm_rmdir_recursive(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $path = $item->getPathname();
        if ($item->isDir()) {
            @rmdir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

function lc4_wm_copy_tree(string $src, string $dst): void
{
    @mkdir($dst, 0755, true);
    foreach (scandir($src) ?: [] as $name) {
        if ($name === '.' || $name === '..') {
            continue;
        }
        $from = $src . '/' . $name;
        $to   = $dst . '/' . $name;
        if (is_dir($from)) {
            lc4_wm_copy_tree($from, $to);
        } else {
            @copy($from, $to);
        }
    }
}

@mkdir(dirname($tmp_zip), 0755, true);
@mkdir($backup_dir, 0755, true);

$maintenance = $root . '/.maintenance';
file_put_contents($maintenance, '<?php $upgrading = ' . time() . "; ?>\n");

lc4_wm_log('LC4 Woodmart update starting…');
lc4_wm_log('Package: ' . $package);

$ctx = stream_context_create([
    'http' => ['timeout' => 600, 'follow_location' => 1],
    'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
]);

$free = @disk_free_space($root);
if ($free !== false && $free < 450_000_000) {
    @unlink($maintenance);
    lc4_wm_log('ERROR: disk free space too low (~' . number_format((int) $free) . ' bytes). Need ~450MB. Clear backups/temp in cPanel, then retry.');
    exit(1);
}

lc4_wm_log('Downloading theme ZIP…');
$bytes = @file_get_contents($package, false, $ctx);
if ($bytes === false) {
    @unlink($maintenance);
    lc4_wm_log('ERROR: download failed');
    exit(1);
}
file_put_contents($tmp_zip, $bytes);
lc4_wm_log('Downloaded ' . number_format(strlen($bytes)) . ' bytes');

if (!class_exists('ZipArchive')) {
    @unlink($maintenance);
    @unlink($tmp_zip);
    lc4_wm_log('ERROR: ZipArchive not available');
    exit(1);
}

if (is_dir($target)) {
    $stamp = gmdate('Ymd-His');
    $backup = $backup_dir . '/woodmart-before-' . $stamp;
    $free_after_zip = @disk_free_space($root);
    if ($free_after_zip !== false && $free_after_zip < 320_000_000) {
        lc4_wm_log('WARN: low disk — skipping full backup; will replace woodmart in place.');
        lc4_wm_rmdir_recursive($target);
    } else {
        lc4_wm_log('Backing up current woodmart to ' . basename($backup));
        if (!@rename($target, $backup)) {
            lc4_wm_log('WARN: could not move backup; replacing in place.');
            lc4_wm_rmdir_recursive($target);
        }
    }
}

if (is_dir($tmp_extract)) {
    lc4_wm_rmdir_recursive($tmp_extract);
}
@mkdir($tmp_extract, 0755, true);

$zip = new ZipArchive();
if ($zip->open($tmp_zip) !== true) {
    @unlink($maintenance);
    @unlink($tmp_zip);
    lc4_wm_log('ERROR: cannot open zip');
    exit(1);
}

if (!$zip->extractTo($tmp_extract)) {
    $zip->close();
    @unlink($maintenance);
    lc4_wm_log('ERROR: extract failed');
    exit(1);
}
$zip->close();

$source = $tmp_extract . '/woodmart';
if (!is_dir($source)) {
    $found = null;
    foreach (scandir($tmp_extract) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $path = $tmp_extract . '/' . $entry;
        if (is_dir($path) && is_file($path . '/style.css')) {
            $found = $path;
            break;
        }
    }
    $source = $found ?? $source;
}

if (!is_dir($source) || !is_file($source . '/style.css')) {
    @unlink($maintenance);
    lc4_wm_log('ERROR: woodmart folder not found in ZIP');
    exit(1);
}

if (!@rename($source, $target)) {
    lc4_wm_log('Copying tree (rename failed)…');
    lc4_wm_copy_tree($source, $target);
}

@unlink($tmp_zip);
lc4_wm_rmdir_recursive($tmp_extract);

$wp_config = $root . '/wp-config.php';
if (is_file($wp_config)) {
    require_once $wp_config;
    if (defined('ABSPATH')) {
        require_once ABSPATH . 'wp-load.php';
        update_option('lc4_woodmart_package_url', $package, false);
        lc4_wm_log('Saved lc4_woodmart_package_url in database.');
    }
}

@unlink($maintenance);
lc4_wm_log('Done. Verify Appearance → Themes and install/activate woodmart-core from theme if prompted.');
lc4_wm_log('Remove lc4-woodmart-update.php from the server.');