<?php
/**
 * Druco-style homepage catalog block (uses existing WooCommerce products — no data migration).
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$lc4_druco_home_rendered = false;

$lc4_render_druco_home = static function () use (&$lc4_druco_home_rendered): void {
    if ($lc4_druco_home_rendered || !is_front_page() || is_admin()) {
        return;
    }
    $lc4_druco_home_rendered = true;

    if (!function_exists('wc_get_products')) {
        return;
    }

    $shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');

    echo '<section class="lc4-druco-home" id="lc4-druco-storefront">';
    echo '<div class="lc4-wrap">';

    echo '<div class="lc4-druco-hero">';
    echo '<h2>فروشگاه قطعات خودرو LC4</h2>';
    echo '<p>همه محصولات فعلی ووکامرس شما — با چیدمان فروشگاهی شبیه Druco</p>';
    echo '</div>';

    echo '<div class="lc4-druco-cats" style="margin-bottom:28px">';
    echo '<h3 class="lc4-druco-section-title">دسته‌بندی محصولات</h3>';
    echo do_shortcode('[product_categories number="8" parent="0" columns="4" hide_empty="1" orderby="name"]');
    echo '</div>';

    echo '<div class="lc4-druco-products">';
    echo '<h3 class="lc4-druco-section-title">محصولات پیشنهادی</h3>';
    echo do_shortcode('[products limit="12" columns="4" orderby="date" paginate="0"]');
    echo '<h3 class="lc4-druco-section-title" style="margin-top:28px">پرفروش‌ها</h3>';
    echo do_shortcode('[products limit="8" columns="4" orderby="popularity" paginate="0"]');
    echo '</div>';

    echo '<div class="lc4-druco-more"><a href="' . esc_url($shop_url) . '">مشاهده همه محصولات</a></div>';

    echo '</div></section>';
};

add_action('woodmart_after_header', $lc4_render_druco_home, 20);