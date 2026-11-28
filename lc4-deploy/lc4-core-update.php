<?php
/**
 * One-shot WordPress core updater (no-content package). Delete this file after success.
 *
 * Usage: GET https://yoursite.tld/lc4-core-update.php?token=YOUR_TOKEN
 */

declare(strict_types=1);

$token_expected = 'lc4_' . substr(hash('sha256', 'lc4.ir|core-update|f34a'), 0, 32);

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
$zip_url = 'https://downloads.wordpress.org/release/wordpress-7.1.5-no-content.zip';
$tmp_zip = $root . '/wp-content/temp/wordpress-7.1.5-no-content.zip';

@mkdir(dirname($tmp_zip), 0755, true);

function lc4_log(string $msg): void
{
    echo $msg . "\n";
    if (function_exists('flush')) {
        @flush();
    }
}

lc4_log('LC4 core update starting…');

$maintenance = $root . '/.maintenance';
file_put_contents(
    $maintenance,
    '<?php $upgrading = ' . time() . "; ?>\n"
);

$ctx = stream_context_create([
    'http' => ['timeout' => 300],
    'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
]);

lc4_log('Downloading WordPress 7.1.5 (no-content)…');
$bytes = @file_get_contents($zip_url, false, $ctx);
if ($bytes === false) {
    @unlink($maintenance);
    lc4_log('ERROR: download failed');
    exit(1);
}
file_put_contents($tmp_zip, $bytes);

if (!class_exists('ZipArchive')) {
    @unlink($maintenance);
    @unlink($tmp_zip);
    lc4_log('ERROR: ZipArchive not available');
    exit(1);
}

$zip = new ZipArchive();
if ($zip->open($tmp_zip) !== true) {
    @unlink($maintenance);
    @unlink($tmp_zip);
    lc4_log('ERROR: cannot open zip');
    exit(1);
}

$updated = 0;
$skipped = 0;

for ($i = 0; $i < $zip->numFiles; $i++) {
    $name = $zip->getNameIndex($i);
    if ($name === false || !str_starts_with($name, 'wordpress/')) {
        continue;
    }
    $relative = substr($name, strlen('wordpress/'));
    if ($relative === '' || $relative === 'wp-content/' || str_starts_with($relative, 'wp-content/')) {
        $skipped++;
        continue;
    }

  @mkdir(dirname($root . '/' . $relative), 0755, true);

    if (str_ends_with($name, '/')) {
        @mkdir($root . '/' . rtrim($relative, '/'), 0755, true);
        continue;
    }

    $contents = $zip->getFromIndex($i);
    if ($contents === false) {
        continue;
    }

    if (!in_array(basename($relative), ['wp-config.php', 'wp-config-sample.php', '.htaccess', 'php.ini', 'error_log'], true)) {
        file_put_contents($root . '/' . $relative, $contents);
        $updated++;
    } else {
        $skipped++;
    }
}

$zip->close();
@unlink($tmp_zip);
@unlink($maintenance);

lc4_log("Done. Files updated: {$updated}, skipped: {$skipped}");
lc4_log('Please verify site + delete lc4-core-update.php');