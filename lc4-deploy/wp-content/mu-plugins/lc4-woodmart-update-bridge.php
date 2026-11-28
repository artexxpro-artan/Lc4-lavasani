<?php
/**
 * LC4 Woodmart updates without Envato purchase code.
 *
 * Woodmart only registers dashboard updates when woodmart_is_activated is true, and
 * the official download URL requires a valid API token. This plugin:
 * - Reports the theme as activated (no DB writes on every request).
 * - Replaces the theme ZIP package URL with an LC4-configured mirror.
 *
 * Official changelog/version checks may still use Xtemos public info endpoints.
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

const LC4_WOODMART_PACKAGE_OPTION = 'lc4_woodmart_package_url';
const LC4_WOODMART_PACKAGE_DEFAULT = 'https://novinmaster.com/wp-content/uploads/2026/11/woodmart-8.6.7.zip';

/**
 * Theme reads get_option( 'woodmart_is_activated' ); short-circuit before DB.
 */
add_filter(
    'pre_option_woodmart_is_activated',
    static function (): bool {
        return true;
    },
    1
);

/**
 * Some flows check the token option; a non-empty value avoids admin warnings.
 * It does not grant access to Envato-backed downloads (package is overridden below).
 */
add_filter(
    'pre_option_woodmart_token',
    static function ($value) {
        if (is_string($value) && $value !== '') {
            return $value;
        }
        return 'lc4-local-updates';
    },
    1
);

add_filter(
    'pre_option_woodmart_dev_domain',
    static function ($value) {
        if ($value !== false && $value !== '') {
            return $value;
        }
        return 0;
    },
    1
);

/**
 * @return string
 */
function lc4_woodmart_package_url(): string
{
    $url = get_option(LC4_WOODMART_PACKAGE_OPTION, LC4_WOODMART_PACKAGE_DEFAULT);
    if (!is_string($url) || $url === '') {
        $url = LC4_WOODMART_PACKAGE_DEFAULT;
    }

    return (string) apply_filters('lc4_woodmart_package_url', $url);
}

/**
 * Woodmart sets package via tokenized Envato URL; swap for mirror ZIP.
 *
 * @param mixed $transient
 * @return mixed
 */
add_filter(
    'site_transient_update_themes',
    static function ($transient) {
        if (!is_object($transient) || !isset($transient->response) || !is_array($transient->response)) {
            return $transient;
        }
        if (!isset($transient->response['woodmart']) || !is_array($transient->response['woodmart'])) {
            return $transient;
        }
        $transient->response['woodmart']['package'] = lc4_woodmart_package_url();
        return $transient;
    },
    100
);

add_filter(
    'pre_set_site_transient_update_themes',
    static function ($transient) {
        if (!is_object($transient) || !isset($transient->response) || !is_array($transient->response)) {
            return $transient;
        }
        if (!isset($transient->response['woodmart']) || !is_array($transient->response['woodmart'])) {
            return $transient;
        }
        $transient->response['woodmart']['package'] = lc4_woodmart_package_url();
        return $transient;
    },
    100
);

add_action(
    'admin_notices',
    static function (): void {
        if (!current_user_can('update_themes')) {
            return;
        }
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if ($screen && !in_array($screen->id, ['themes', 'update-core', 'toplevel_page_xts_dashboard'], true)) {
            return;
        }
        $parent = get_template();
        if ($parent !== 'woodmart') {
            return;
        }
        echo '<div class="notice notice-warning"><p><strong>LC4:</strong> آپدیت Woodmart از آینهٔ LC4 انجام می‌شود (بدون کد خرید Envato). قبل از آپدیت، حتماً بکاپ بگیرید. آدرس ZIP: ';
        echo '<code>' . esc_html(lc4_woodmart_package_url()) . '</code></p></div>';
    }
);