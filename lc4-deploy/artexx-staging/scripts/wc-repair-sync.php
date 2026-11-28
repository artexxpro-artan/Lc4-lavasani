<?php
/**
 * Run once in container: php /tmp/wc-repair-sync.php
 * Creates WC tables, fixes shop page, syncs products from lc4.ir Store API.
 */
register_shutdown_function(static function (): void {
    $e = error_get_last();
    if ($e) {
        fwrite(STDERR, "{$e['type']} {$e['message']} in {$e['file']}:{$e['line']}\n");
    }
});
fwrite(STDERR, "lc4_sync_start\n");
define('WP_USE_THEMES', false);
if (empty($_SERVER['HTTP_HOST'])) {
    $_SERVER['HTTP_HOST'] = 'woodmart.wordpress.artexx.ir';
}
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
require '/var/www/html/wp-load.php';

if (!class_exists('WooCommerce')) {
    fwrite(STDERR, "WooCommerce missing\n");
    exit(1);
}

require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once WC_ABSPATH . 'includes/class-wc-install.php';
WC_Install::create_tables();
WC_Install::create_roles();
WC_Install::create_options();
echo "wc_tables_ok\n";

$shop_id = (int) get_option('woocommerce_shop_page_id');
if ($shop_id > 0) {
    wp_update_post(['ID' => $shop_id, 'post_content' => '']);
}

flush_rewrite_rules(false);

$api = 'https://lc4.ir/wp-json/wc/store/v1/products?per_page=100';
$json = @file_get_contents($api, false, stream_context_create(['http' => ['timeout' => 120]]));
if ($json === false) {
    echo "api_fail\n";
    exit(0);
}
$items = json_decode($json, true);
if (!is_array($items)) {
    echo "api_bad_json\n";
    exit(0);
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$synced = 0;
foreach ($items as $p) {
    $sku = 'lc4-' . (int) ($p['id'] ?? 0);
    $existing = wc_get_product_id_by_sku($sku);
    if ($existing) {
        continue;
    }
    $product = new WC_Product_Simple();
    $product->set_name((string) ($p['name'] ?? 'محصول'));
    $product->set_status('publish');
    $product->set_catalog_visibility('visible');
    $product->set_sku($sku);
    if (!empty($p['prices']['price'])) {
        $price = (string) ($p['prices']['price']);
        $product->set_regular_price($price);
        $product->set_price($price);
    }
    if (!empty($p['short_description'])) {
        $product->set_short_description(wp_strip_all_tags((string) $p['short_description']));
    }
    $pid = $product->save();

    if (!empty($p['images'][0]['src'])) {
        $img = download_url((string) $p['images'][0]['src'], 30);
        if (!is_wp_error($img)) {
            $att = media_handle_sideload(['name' => basename(parse_url($p['images'][0]['src'], PHP_URL_PATH) ?: 'img.jpg'), 'tmp_name' => $img], $pid);
            if (!is_wp_error($att)) {
                set_post_thumbnail($pid, $att);
            } else {
                @unlink($img);
            }
        }
    }
    $synced++;
}

echo "synced={$synced} total_api=" . count($items) . "\n";