<?php
/**
 * LC4 Woodmart Custom — فروشگاه لوازم خودرو (child of Woodmart)
 */
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

require_once get_stylesheet_directory() . '/inc/lc4-host.php';
require_once get_stylesheet_directory() . '/inc/druco-home.php';

add_action('after_setup_theme', static function (): void {
    load_child_theme_textdomain('lc4-druco', get_stylesheet_directory() . '/languages');
});

add_action('wp_enqueue_scripts', static function (): void {
    wp_enqueue_style(
        'woodmart-parent-style',
        get_template_directory_uri() . '/style.css',
        [],
        wp_get_theme(get_template())->get('Version') ?: '8.6.7'
    );
    wp_enqueue_style(
        'lc4-druco-style',
        get_stylesheet_uri(),
        ['woodmart-parent-style'],
        '1.3.0'
    );
    $skin = get_stylesheet_directory() . '/assets/druco-skin.css';
    if (is_readable($skin)) {
        wp_enqueue_style(
            'lc4-druco-skin',
            get_stylesheet_directory_uri() . '/assets/druco-skin.css',
            ['lc4-druco-style'],
            (string) filemtime($skin)
        );
    }
}, 20);

add_filter('body_class', static function (array $classes): array {
    $classes[] = 'lc4-druco-skin';
    if (function_exists('lc4_is_slug_host') && lc4_is_slug_host()) {
        $classes[] = 'lc4-slug-host';
    }
    return $classes;
});

add_filter('woodmart_ajax_shop', static function ($enabled) {
    if (is_shop() || is_product_taxonomy()) {
        return false;
    }
    return $enabled;
}, 20);

add_filter('template_include', static function (string $template): string {
    if (!function_exists('lc4_is_slug_host') || !lc4_is_slug_host() || !is_front_page()) {
        return $template;
    }
    $custom = get_stylesheet_directory() . '/template-lc4-storefront.php';
    return is_readable($custom) ? $custom : $template;
}, 99);

add_filter('woocommerce_demo_store', static function (string $notice): string {
    if (function_exists('lc4_is_slug_host') && lc4_is_slug_host()) {
        return '';
    }
    return $notice;
}, 99);

add_filter('woocommerce_enqueue_styles', static function ($styles) {
    if (is_front_page() && function_exists('lc4_is_slug_host') && lc4_is_slug_host()) {
        unset($styles['woocommerce-general'], $styles['woocommerce-layout']);
    }
    return $styles;
});