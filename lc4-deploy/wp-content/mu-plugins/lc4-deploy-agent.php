<?php
/**
 * LC4 deployment agent (mu-plugin): materialize child theme, safe core update, rollback UI.
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

const LC4_BACKUP_DIR = WP_CONTENT_DIR . '/lc4-backups';
const LC4_CHILD_SLUG = 'lc4-druco';
const LC4_ROLLBACK_OPTION = 'lc4_theme_rollback_snapshot';
const LC4_ROLLBACK_NONCE  = 'lc4_theme_rollback_action';

add_action('init', static function (): void {
    lc4_materialize_child_theme();
    lc4_materialize_rollback_helper();

    if (!is_dir(LC4_BACKUP_DIR)) {
        @mkdir(LC4_BACKUP_DIR, 0755, true);
    }

    $core_flag = LC4_BACKUP_DIR . '/DO_CORE_UPDATE.flag';
    if (is_readable($core_flag)) {
        lc4_run_core_update();
        @unlink($core_flag);
        update_option('lc4_last_core_update', gmdate('c') . ' -> 7.1.5', false);
    }

    $theme_flag = LC4_BACKUP_DIR . '/ACTIVATE_CHILD.flag';
    if (is_readable($theme_flag)) {
        lc4_activate_child_theme();
        @unlink($theme_flag);
    }
}, 0);

function lc4_materialize_child_theme(): void
{
    $base = WP_CONTENT_DIR . '/themes/' . LC4_CHILD_SLUG;
    @mkdir($base . '/assets', 0755, true);

    $style = <<<'CSS'
/*
Theme Name: LC4 Druco
Theme URI: https://rtlr.ir/230875
Author: LC4
Description: Child of Woodmart — Druco-inspired UI layer. Roll back via Appearance or LC4 admin notice.
Template: woodmart
Version: 1.0.0
Text Domain: lc4-druco
*/
CSS;

    $functions = <<<'PHP'
<?php
if (!defined('ABSPATH')) {
    exit;
}
add_action('wp_enqueue_scripts', static function (): void {
    $parent = wp_get_theme(get_template());
    wp_enqueue_style('woodmart-parent-style', get_template_directory_uri() . '/style.css', [], $parent->get('Version') ?: '1.0.0');
    wp_enqueue_style('lc4-druco-style', get_stylesheet_uri(), ['woodmart-parent-style'], wp_get_theme()->get('Version') ?: '1.0.0');
    $skin = get_stylesheet_directory() . '/assets/druco-skin.css';
    if (is_readable($skin)) {
        wp_enqueue_style('lc4-druco-skin', get_stylesheet_directory_uri() . '/assets/druco-skin.css', ['lc4-druco-style'], (string) filemtime($skin));
    }
}, 20);
add_filter('body_class', static function (array $classes): array {
    $classes[] = 'lc4-druco-skin';
    return $classes;
});
PHP;

    $skin = lc4_druco_skin_css();

    lc4_write_if_changed($base . '/style.css', $style);
    lc4_write_if_changed($base . '/functions.php', $functions);
    lc4_write_if_changed($base . '/index.php', "<?php\n// Silence is golden.\n");
    lc4_write_if_changed($base . '/assets/druco-skin.css', $skin);
}

function lc4_druco_skin_css(): string
{
    return <<<'CSS'
:root {
  --lc4-primary: #e1251b;
  --lc4-primary-dark: #b81d15;
  --lc4-dark: #12151c;
  --lc4-dark-2: #1e232d;
  --lc4-accent: #ffb400;
  --lc4-radius: 4px;
}
body.lc4-druco-skin {
  --wd-primary-color: var(--lc4-primary);
  --wd-alternative-color: var(--lc4-accent);
  --btn-accented-bgcolor: var(--lc4-primary);
  --btn-accented-bgcolor-hover: var(--lc4-primary-dark);
}
body.lc4-druco-skin .whb-header,
body.lc4-druco-skin .whb-sticky-shadow { background-color: var(--lc4-dark); }
body.lc4-druco-skin .amount,
body.lc4-druco-skin .price { color: var(--lc4-primary); font-weight: 600; }
body.lc4-druco-skin .single_add_to_cart_button,
body.lc4-druco-skin .checkout-button {
  background-color: var(--lc4-primary);
  border-radius: var(--lc4-radius);
}
body.lc4-druco-skin .wd-footer,
body.lc4-druco-skin footer.footer-container { background-color: var(--lc4-dark-2); }
CSS;
}

function lc4_write_if_changed(string $path, string $content): void
{
    if (is_readable($path) && hash('sha256', (string) file_get_contents($path)) === hash('sha256', $content)) {
        return;
    }
    file_put_contents($path, $content);
}

function lc4_materialize_rollback_helper(): void
{
    add_action('admin_notices', static function (): void {
        if (!current_user_can('switch_themes')) {
            return;
        }
        $snap = get_option(LC4_ROLLBACK_OPTION);
        if (!is_array($snap)) {
            return;
        }
        $url = wp_nonce_url(admin_url('themes.php?lc4_rollback=1'), LC4_ROLLBACK_NONCE);
        echo '<div class="notice notice-info"><p>LC4: بازگشت به قالب قبلی (' . esc_html((string) ($snap['label'] ?? $snap['stylesheet'])) . ') — ';
        echo '<a href="' . esc_url($url) . '">فعال‌سازی Woodmart</a></p></div>';
    });

    add_action('admin_init', static function (): void {
        if (!isset($_GET['lc4_rollback'])) {
            return;
        }
        if (!current_user_can('switch_themes')) {
            wp_die('Insufficient permissions.');
        }
        check_admin_referer(LC4_ROLLBACK_NONCE);
        $snap = get_option(LC4_ROLLBACK_OPTION);
        if (!is_array($snap)) {
            wp_safe_redirect(admin_url('themes.php'));
            exit;
        }
        switch_theme((string) $snap['stylesheet'], (string) $snap['template']);
        delete_option(LC4_ROLLBACK_OPTION);
        wp_safe_redirect(admin_url('themes.php?lc4_rollback_done=1'));
        exit;
    });
}

function lc4_run_core_update(): void
{
    if (!class_exists('ZipArchive')) {
        error_log('LC4: ZipArchive missing; core update skipped.');
        return;
    }

    $root = ABSPATH;
    $zip_url = 'https://downloads.wordpress.org/release/wordpress-7.1.5-no-content.zip';
    $tmp_zip = WP_CONTENT_DIR . '/temp/wordpress-7.1.5-no-content.zip';
    @mkdir(dirname($tmp_zip), 0755, true);

    $maintenance = $root . '.maintenance';
    file_put_contents($maintenance, '<?php $upgrading = ' . time() . "; ?>\n");

    $ctx = stream_context_create(['http' => ['timeout' => 300]]);
    $bytes = @file_get_contents($zip_url, false, $ctx);
    if ($bytes === false) {
        @unlink($maintenance);
        error_log('LC4: core zip download failed.');
        return;
    }
    file_put_contents($tmp_zip, $bytes);

    $zip = new ZipArchive();
    if ($zip->open($tmp_zip) !== true) {
        @unlink($maintenance);
        @unlink($tmp_zip);
        return;
    }

    $protected = ['wp-config.php', 'wp-config-sample.php', '.htaccess', 'php.ini', 'error_log'];

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if ($name === false || !str_starts_with($name, 'wordpress/')) {
            continue;
        }
        $relative = substr($name, strlen('wordpress/'));
        if ($relative === '' || str_starts_with($relative, 'wp-content/')) {
            continue;
        }
        if (in_array(basename($relative), $protected, true)) {
            continue;
        }
        if (str_ends_with($name, '/')) {
            @mkdir($root . $relative, 0755, true);
            continue;
        }
        $contents = $zip->getFromIndex($i);
        if ($contents === false) {
            continue;
        }
        $target = $root . $relative;
        @mkdir(dirname($target), 0755, true);
        file_put_contents($target, $contents);
    }

    $zip->close();
    @unlink($tmp_zip);
    @unlink($maintenance);
}

function lc4_activate_child_theme(): void
{
    if (!function_exists('switch_theme')) {
        require_once ABSPATH . 'wp-includes/theme.php';
    }

    $current = wp_get_theme();
    if ($current->exists() && $current->get_stylesheet() !== LC4_CHILD_SLUG) {
        update_option(
            LC4_ROLLBACK_OPTION,
            [
                'template'    => $current->get_template(),
                'stylesheet'  => $current->get_stylesheet(),
                'switched_at' => time(),
                'label'       => 'Woodmart قبل از LC4 Druco',
            ],
            false
        );
    }

    $child = wp_get_theme(LC4_CHILD_SLUG);
    if (!$child->exists()) {
        error_log('LC4: lc4-druco still missing after materialize.');
        return;
    }

    switch_theme(LC4_CHILD_SLUG);
}