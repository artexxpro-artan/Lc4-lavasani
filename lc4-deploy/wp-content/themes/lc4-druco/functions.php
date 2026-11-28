<?php
/**
 * LC4 Druco child theme — Woodmart parent, Druco storefront layer.
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

require_once get_stylesheet_directory() . '/inc/druco-home.php';

add_action('after_setup_theme', static function (): void {
    load_child_theme_textdomain('lc4-druco', get_stylesheet_directory() . '/languages');
});

add_action('wp_enqueue_scripts', static function (): void {
    $parent = wp_get_theme(get_template());
    $parent_ver = $parent->get('Version') ?: '1.0.0';

    wp_enqueue_style(
        'woodmart-parent-style',
        get_template_directory_uri() . '/style.css',
        [],
        $parent_ver
    );

    wp_enqueue_style(
        'lc4-druco-style',
        get_stylesheet_uri(),
        ['woodmart-parent-style'],
        wp_get_theme()->get('Version') ?: '1.0.1'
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
    return $classes;
});

/** Ensure WooCommerce product loops render on shop when ajax is flaky */
add_filter('woodmart_ajax_shop', static function ($enabled) {
    if (is_shop() || is_product_taxonomy()) {
        return false;
    }
    return $enabled;
}, 20);