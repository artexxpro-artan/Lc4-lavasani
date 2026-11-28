<?php
/**
 * One-shot: register rollback snapshot + activate lc4-druco child. Delete after use.
 */

declare(strict_types=1);

$token_expected = 'lc4_' . substr(hash('sha256', 'lc4.ir|theme-activate|f34a'), 0, 32);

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

require_once __DIR__ . '/wp-load.php';

if (!function_exists('switch_theme')) {
    require_once ABSPATH . 'wp-includes/theme.php';
}

$current = wp_get_theme();
$template = $current->get_template();
$stylesheet = $current->get_stylesheet();

update_option(
    'lc4_theme_rollback_snapshot',
    [
        'template'    => $template,
        'stylesheet'  => $stylesheet,
        'switched_at' => time(),
        'label'       => "Woodmart snapshot before lc4-druco (was {$stylesheet})",
    ],
    false
);

$child = 'lc4-druco';
$theme = wp_get_theme($child);
if (!$theme->exists()) {
    echo "ERROR: theme {$child} not found\n";
    exit(1);
}

switch_theme($child);
echo "OK: activated {$child}. Rollback snapshot: {$stylesheet}\n";
echo "Delete lc4-activate-theme.php\n";