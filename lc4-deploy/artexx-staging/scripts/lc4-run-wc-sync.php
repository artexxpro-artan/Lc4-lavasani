<?php
/**
 * One-shot: GET https://woodmart.wordpress.artexx.ir/lc4-run-wc-sync.php?token=...
 * Delete after use on production.
 */
declare(strict_types=1);

$token = getenv('LC4_WC_SYNC_TOKEN') ?: 'lc4_staging_sync_a7f3';
if (($_GET['token'] ?? '') !== $token) {
    http_response_code(403);
    exit('forbidden');
}

ini_set('display_errors', '0');
error_reporting(E_ALL);
define('WP_USE_THEMES', false);
require __DIR__ . '/wp-load.php';
header('Content-Type: text/plain; charset=utf-8');

if (!class_exists('WooCommerce')) {
    exit("woocommerce_missing\n");
}
echo "woocommerce_ok\n";

global $wpdb;
$has = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}woocommerce_order_items'");
if (!$has) {
    require_once WC_ABSPATH . 'includes/class-wc-install.php';
    WC_Install::create_tables();
    WC_Install::create_roles();
    WC_Install::create_options();
    echo "wc_tables_ok\n";
} else {
    echo "wc_tables_exist\n";
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

echo "fetch_api\n";
$api = 'https://lc4.ir/wp-json/wc/store/v1/products?per_page=100';
$json = @file_get_contents($api, false, stream_context_create([
    'http' => ['timeout' => 120],
    'ssl' => ['verify_peer' => true],
]));
if ($json === false) {
    exit("api_fail\n");
}
$items = json_decode($json, true);
if (!is_array($items)) {
    exit("api_bad_json\n");
}

$synced = 0;
foreach ($items as $p) {
    $sku = 'lc4-' . (int) ($p['id'] ?? 0);
    if (wc_get_product_id_by_sku($sku)) {
        continue;
    }
    $product = new WC_Product_Simple();
    $product->set_name((string) ($p['name'] ?? 'محصول'));
    $product->set_status('publish');
    $product->set_catalog_visibility('visible');
    $product->set_sku($sku);
    if (!empty($p['prices']['price'])) {
        $price = (string) $p['prices']['price'];
        $product->set_regular_price($price);
        $product->set_price($price);
    }
    $pid = $product->save();
  if (!empty($p['images'][0]['src'])) {
        $img = download_url((string) $p['images'][0]['src'], 30);
        if (!is_wp_error($img)) {
            $att = media_handle_sideload([
                'name' => basename(parse_url($p['images'][0]['src'], PHP_URL_PATH) ?: 'img.jpg'),
                'tmp_name' => $img,
            ], $pid);
            if (!is_wp_error($att)) {
                set_post_thumbnail($pid, $att);
            } else {
                @unlink($img);
            }
        }
    }
    $synced++;
}

header('Content-Type: text/plain; charset=utf-8');
echo "synced={$synced} api=" . count($items) . "\n";