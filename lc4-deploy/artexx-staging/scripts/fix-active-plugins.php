<?php
/**
 * Repair corrupted active_plugins serialization on staging.
 */
define('WP_USE_THEMES', false);
require '/var/www/html/wp-load.php';

$plugins = [
    'woocommerce/woocommerce.php',
    'woodmart-core/woodmart-core.php',
    'seo-by-rank-math/rank-math.php',
    'disable-gutenberg/disable-gutenberg.php',
];

foreach ($plugins as $p) {
    $path = WP_PLUGIN_DIR . '/' . $p;
    if (!is_file($path)) {
        fwrite(STDERR, "missing: {$p}\n");
    }
}

$plugins = array_values(array_filter($plugins, static function ($p) {
    return is_file(WP_PLUGIN_DIR . '/' . $p);
}));

update_option('active_plugins', $plugins);
echo 'fixed=' . count($plugins) . "\n";
echo class_exists('WooCommerce') ? "woocommerce_ok\n" : "woocommerce_load_fail\n";