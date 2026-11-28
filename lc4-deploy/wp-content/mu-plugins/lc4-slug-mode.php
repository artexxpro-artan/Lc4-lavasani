<?php
/**
 * LC4 slug host: بدون Abzar/Elementor Pro؛ آمادهٔ انتقال بعدی به cPanel.
 */
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
if (!str_contains($host, 'wordpress.artexx.ir')) {
    return;
}

add_filter('option_active_plugins', static function ($plugins) {
    if (!is_array($plugins)) {
        return $plugins;
    }
    $block = [
        'abzarwp-theme-woodmart/index.php',
        'jet-plugin-pro/index.php',
        'jet-engine/jet-engine.php',
        'elementor-pro/elementor-pro.php',
        'elementor/elementor.php',
    ];
    return array_values(array_diff($plugins, $block));
}, 1);

add_action('plugins_loaded', static function (): void {
    $bad = dirname(__DIR__) . '/plugins/elementor-pro';
    if (is_dir($bad) && !is_dir($bad . '.disabled')) {
        @rename($bad, $bad . '.disabled');
    }
}, 1);