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
<main class="site-content lc4-storefront-template" role="main">
<?php
if (function_exists('lc4_druco_render_storefront_html')) {
    echo lc4_druco_render_storefront_html();
} else {
    echo do_shortcode('[products limit="12" columns="4" orderby="date"]');
}
?>
</main>
<?php
get_footer();