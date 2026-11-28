<?php
/**
 * LC4 theme rollback helper — remembers the previous theme and allows one-click revert.
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

const LC4_ROLLBACK_OPTION = 'lc4_theme_rollback_snapshot';
const LC4_ROLLBACK_NONCE  = 'lc4_theme_rollback_action';

/**
 * @return array{template:string, stylesheet:string, switched_at:int, label:string}|null
 */
function lc4_get_rollback_snapshot(): ?array
{
    $data = get_option(LC4_ROLLBACK_OPTION);
    return is_array($data) ? $data : null;
}

function lc4_save_rollback_snapshot(string $template, string $stylesheet, string $label = ''): void
{
    update_option(
        LC4_ROLLBACK_OPTION,
        [
            'template'    => $template,
            'stylesheet'  => $stylesheet,
            'switched_at' => time(),
            'label'       => $label !== '' ? $label : "{$template} / {$stylesheet}",
        ],
        false
    );
}

add_action('switch_theme', static function (string $new_name): void {
    $current = wp_get_theme();
    if (!$current->exists()) {
        return;
    }
    $slug = $current->get_stylesheet();
    if ($slug === '') {
        return;
    }
    lc4_save_rollback_snapshot(
        $current->get_template(),
        $slug,
        'Before switch to ' . $new_name
    );
}, 5, 1);

add_action('admin_notices', static function (): void {
    if (!current_user_can('switch_themes')) {
        return;
    }
    $snap = lc4_get_rollback_snapshot();
    if ($snap === null) {
        return;
    }
    $url = wp_nonce_url(
        admin_url('themes.php?lc4_rollback=1'),
        LC4_ROLLBACK_NONCE
    );
    echo '<div class="notice notice-info"><p>';
    echo esc_html(sprintf(
        'LC4: قالب قبلی ذخیره شده (%s). ',
        $snap['label'] ?? $snap['stylesheet']
    ));
    echo '<a href="' . esc_url($url) . '">بازگشت به قالب قبلی</a>';
    echo '</p></div>';
});

add_action('admin_init', static function (): void {
    if (!is_admin() || !isset($_GET['lc4_rollback'])) {
        return;
    }
    if (!current_user_can('switch_themes')) {
        wp_die(esc_html__('Insufficient permissions.'));
    }
  check_admin_referer(LC4_ROLLBACK_NONCE);
    $snap = lc4_get_rollback_snapshot();
    if ($snap === null) {
        wp_safe_redirect(admin_url('themes.php?lc4_rollback_missing=1'));
        exit;
    }
    switch_theme($snap['stylesheet'], $snap['template']);
    delete_option(LC4_ROLLBACK_OPTION);
    wp_safe_redirect(admin_url('themes.php?lc4_rollback_done=1'));
    exit;
});