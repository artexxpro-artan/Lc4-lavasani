<?php
/**
 * Must-use: trust Traefik HTTPS and stop canonical redirect loop on staging.
 */
if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $_SERVER['HTTPS'] = 'on';
}
if (!defined('FORCE_SSL_ADMIN')) {
    define('FORCE_SSL_ADMIN', false);
}
add_filter('redirect_canonical', static function ($redirect) {
    if (is_string($redirect) && str_starts_with($redirect, 'https://woodmart.wordpress.artexx.ir')) {
        $req = (is_ssl() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/');
        if (untrailingslashit($redirect) === untrailingslashit($req)) {
            return false;
        }
    }
    return $redirect;
}, 1);