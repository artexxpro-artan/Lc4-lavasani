<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/lc4-host.php';

function lc4_druco_render_storefront_html(): string
{
    if (!function_exists('wc_get_page_permalink')) {
        return '<div class="lc4-wrap"><p class="lc4-notice">ووکامرس فعال نیست.</p></div>';
    }

    $shop_url = wc_get_page_permalink('shop');
    ob_start();
    ?>
    <section class="lc4-druco-home" id="lc4-druco-storefront">
        <div class="lc4-wrap">
            <div class="lc4-druco-hero">
                <h1>LC4 — لوازم جانبی و امنیتی خودرو</h1>
                <p>دزدگیر، ردیاب، لوازم جانبی</p>
                <a class="lc4-btn" href="<?php echo esc_url($shop_url); ?>">ورود به فروشگاه</a>
            </div>
            <h3 class="lc4-druco-section-title">دسته‌بندی</h3>
            <?php echo do_shortcode('[product_categories number="8" parent="0" columns="4" hide_empty="1"]'); ?>
            <h3 class="lc4-druco-section-title">محصولات</h3>
            <?php echo do_shortcode('[products limit="16" columns="4" orderby="date" paginate="0"]'); ?>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}