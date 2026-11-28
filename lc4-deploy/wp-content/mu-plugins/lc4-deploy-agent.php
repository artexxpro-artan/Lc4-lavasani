<?php
/**
 * LC4 deploy helper — rollback UI only (does not overwrite theme on each request).
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

const LC4_ROLLBACK_OPTION = 'lc4_theme_rollback_snapshot';
const LC4_ROLLBACK_NONCE  = 'lc4_theme_rollback_action';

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