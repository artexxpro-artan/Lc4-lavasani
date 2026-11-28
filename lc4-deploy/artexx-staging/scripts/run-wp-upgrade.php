<?php
/**
 * One-shot: create missing DB tables (wp-admin/upgrade). Delete after.
 */
define('WP_USE_THEMES', false);
require dirname(__DIR__) . '/site/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
wp_upgrade();
global $wp_db_version;
echo "db_version={$wp_db_version}\n";
$tables = $GLOBALS['wpdb']->get_col('SHOW TABLES');
echo 'tables=' . count($tables) . "\n";