<?php
/**
 * Template Name: LC4 فروشگاه (بدون Elementor)
 */
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>
<div class="site-content lc4-storefront-template">
<?php
if (function_exists('lc4_druco_render_storefront_html')) {
    echo lc4_druco_render_storefront_html();
} else {
    echo do_shortcode('[products limit="12" columns="4" orderby="date"]');
}
?>
</div>
<?php
get_footer();