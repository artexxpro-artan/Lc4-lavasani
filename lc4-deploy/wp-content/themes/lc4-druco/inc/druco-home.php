<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/lc4-host.php';

function lc4_druco_shop_url(): string
{
    return function_exists('wc_get_page_permalink') ? (string) wc_get_page_permalink('shop') : home_url('/shop/');
}

function lc4_druco_render_storefront_html(): string
{
    if (!function_exists('wc_get_products')) {
        return '<div class="lc4-wrap"><p class="lc4-notice">ووکامرس فعال نیست.</p></div>';
    }

    $shop = lc4_druco_shop_url();

    ob_start();
    ?>
    <section class="lc4-druco-home" id="lc4-druco-storefront">
        <div class="lc4-wrap">
            <header class="lc4-druco-hero">
                <div class="lc4-druco-hero__content">
                    <span class="lc4-druco-badge">فروشگاه تخصصی خودرو</span>
                    <h1>LC4 — امنیت و لوازم جانبی خودرو</h1>
                    <p class="lc4-druco-hero__lead">دزدگیر، ردیاب، دوربین و تجهیزات نصب با مشاوره و ارسال سراسری.</p>
                    <div class="lc4-druco-hero__actions">
                        <a class="lc4-btn lc4-btn--primary" href="<?php echo esc_url($shop); ?>">مشاهده محصولات</a>
                        <a class="lc4-btn lc4-btn--ghost" href="<?php echo esc_url(home_url('/contact-us/')); ?>">تماس با ما</a>
                    </div>
                </div>
                <div class="lc4-druco-hero__visual" aria-hidden="true">
                    <div class="lc4-druco-hero__card">
                        <strong>۶۷+</strong>
                        <span>محصول فعال</span>
                    </div>
                    <div class="lc4-druco-hero__glow"></div>
                </div>
            </header>

            <ul class="lc4-trust">
                <li><span class="lc4-trust__icon" aria-hidden="true">✓</span> ضمانت اصالت کالا</li>
                <li><span class="lc4-trust__icon" aria-hidden="true">↺</span> امکان بازگشت طبق قوانین</li>
                <li><span class="lc4-trust__icon" aria-hidden="true">⚡</span> ارسال به سراسر کشور</li>
                <li><span class="lc4-trust__icon" aria-hidden="true">☎</span> پشتیبانی فروش</li>
            </ul>

            <div class="lc4-section lc4-druco-cats">
                <div class="lc4-section__head">
                    <h2 class="lc4-section__title">دسته‌بندی‌ها</h2>
                    <a class="lc4-section__link" href="<?php echo esc_url($shop); ?>">همه</a>
                </div>
                <?php echo lc4_druco_render_category_grid(); ?>
            </div>

            <div class="lc4-section lc4-druco-products">
                <div class="lc4-section__head">
                    <h2 class="lc4-section__title">جدیدترین محصولات</h2>
                    <a class="lc4-section__link" href="<?php echo esc_url($shop); ?>">فروشگاه</a>
                </div>
                <?php echo lc4_druco_render_product_grid(8); ?>
                <p class="lc4-druco-more">
                    <a href="<?php echo esc_url($shop); ?>">مشاهده همه محصولات</a>
                </p>
            </div>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}

function lc4_druco_render_category_grid(): string
{
    $terms = get_terms([
        'taxonomy' => 'product_cat',
        'hide_empty' => true,
        'parent' => 0,
        'number' => 8,
        'orderby' => 'count',
        'order' => 'DESC',
    ]);

    $fallback = [
        ['name' => 'دزدگیر خودرو', 'slug' => ''],
        ['name' => 'ردیاب', 'slug' => ''],
        ['name' => 'دوربین خودرو', 'slug' => ''],
        ['name' => 'لوازم جانبی', 'slug' => ''],
    ];

    ob_start();
    echo '<ul class="lc4-cat-grid">';
    $shop = lc4_druco_shop_url();

    if (!is_wp_error($terms) && $terms !== []) {
        foreach ($terms as $term) {
            $link = get_term_link($term);
            if (is_wp_error($link)) {
                continue;
            }
            $thumb_id = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
            $img = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'medium') : '';
            ?>
            <li class="lc4-cat-card">
                <a href="<?php echo esc_url($link); ?>">
                    <span class="lc4-cat-card__media"<?php echo $img ? ' style="background-image:url(' . esc_url($img) . ')"' : ''; ?>></span>
                    <span class="lc4-cat-card__name"><?php echo esc_html($term->name); ?></span>
                    <span class="lc4-cat-card__count"><?php echo esc_html((string) $term->count); ?> محصول</span>
                </a>
            </li>
            <?php
        }
    } else {
        foreach ($fallback as $item) {
            ?>
            <li class="lc4-cat-card">
                <a href="<?php echo esc_url($shop); ?>">
                    <span class="lc4-cat-card__media lc4-cat-card__media--placeholder"></span>
                    <span class="lc4-cat-card__name"><?php echo esc_html($item['name']); ?></span>
                    <span class="lc4-cat-card__count">مشاهده فروشگاه</span>
                </a>
            </li>
            <?php
        }
    }

    echo '</ul>';
    return (string) ob_get_clean();
}

function lc4_druco_render_product_grid(int $limit = 8): string
{
    $products = wc_get_products([
        'limit' => $limit,
        'status' => 'publish',
        'orderby' => 'date',
        'order' => 'DESC',
    ]);

    if ($products === []) {
        return '<p class="lc4-notice">هنوز محصولی ثبت نشده است.</p>';
    }

    ob_start();
    echo '<ul class="lc4-product-grid">';
    foreach ($products as $product) {
        if (!$product instanceof WC_Product) {
            continue;
        }
        $id = $product->get_id();
        $link = get_permalink($id);
        $img = $product->get_image('woocommerce_thumbnail', ['class' => 'lc4-product-card__img', 'loading' => 'lazy']);
        ?>
        <li class="lc4-product-card">
            <a class="lc4-product-card__thumb" href="<?php echo esc_url($link); ?>"><?php echo $img; ?></a>
            <div class="lc4-product-card__body">
                <h3 class="lc4-product-card__title">
                    <a href="<?php echo esc_url($link); ?>"><?php echo esc_html($product->get_name()); ?></a>
                </h3>
                <div class="lc4-product-card__price"><?php echo wp_kses_post($product->get_price_html()); ?></div>
                <a class="lc4-product-card__cta" href="<?php echo esc_url($link); ?>">مشاهده و خرید</a>
            </div>
        </li>
        <?php
    }
    echo '</ul>';

    return (string) ob_get_clean();
}