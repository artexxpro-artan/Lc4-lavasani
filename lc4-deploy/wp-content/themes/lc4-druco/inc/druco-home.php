<?php
/**
 * Druco-style homepage catalog block (uses existing WooCommerce products).
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$lc4_druco_home_rendered = false;

function lc4_druco_render_storefront_html(): string
{
    if (!function_exists('wc_get_page_permalink')) {
        return '';
    }

    $shop_url = wc_get_page_permalink('shop');

    ob_start();

    echo '<section class="lc4-druco-home" id="lc4-druco-storefront">';
    echo '<div class="lc4-wrap">';

    echo '<div class="lc4-druco-hero">';
    echo '<h2>فروشگاه قطعات خودرو LC4</h2>';
    echo '<p>محصولات ووکامرس شما با چیدمان فروشگاهی شبیه Druco</p>';
    echo '</div>';

    echo '<div class="lc4-druco-cats" style="margin-bottom:28px">';
    echo '<h3 class="lc4-druco-section-title">دسته‌بندی محصولات</h3>';
    echo do_shortcode('[product_categories number="8" parent="0" columns="4" hide_empty="1" orderby="name"]');
    echo '</div>';

    echo '<div class="lc4-druco-products">';
    echo '<h3 class="lc4-druco-section-title">جدیدترین محصولات</h3>';
    echo do_shortcode('[products limit="12" columns="4" orderby="date" paginate="0"]');
    echo '<h3 class="lc4-druco-section-title" style="margin-top:28px">پرفروش‌ها</h3>';
    echo do_shortcode('[products limit="8" columns="4" orderby="popularity" paginate="0"]');
    echo '</div>';

    echo '<div class="lc4-druco-more"><a href="' . esc_url($shop_url) . '">مشاهده همه محصولات</a></div>';

    echo '</div></section>';

    return (string) ob_get_clean();
}

$lc4_prepend_storefront = static function (string $content): string {
    global $lc4_druco_home_rendered;

    if ($lc4_druco_home_rendered || !is_front_page()) {
        return $content;
    }

    $lc4_druco_home_rendered = true;

    return lc4_druco_render_storefront_html() . $content;
};

add_filter('the_content', static function (string $content) use ($lc4_prepend_storefront): string {
    if (!in_the_loop() || !is_main_query() || !is_singular('page')) {
        return $content;
    }
    return $lc4_prepend_storefront($content);
}, 9999);

add_filter('elementor/frontend/the_content', static function (string $content) use ($lc4_prepend_storefront): string {
    return $lc4_prepend_storefront($content);
}, 9999);

add_action('elementor/page_templates/header-footer/before_content', static function (): void {
    global $lc4_druco_home_rendered;
    if ($lc4_druco_home_rendered || !is_front_page()) {
        return;
    }
    $lc4_druco_home_rendered = true;
    echo lc4_druco_render_storefront_html();
}, 5);