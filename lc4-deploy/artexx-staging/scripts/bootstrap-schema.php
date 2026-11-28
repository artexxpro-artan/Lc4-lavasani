<?php
define('WP_INSTALLING', true);
define('ABSPATH', '/var/www/html/');
define('DB_NAME', getenv('WORDPRESS_DB_NAME') ?: 'lc4_wp');
define('DB_USER', getenv('WORDPRESS_DB_USER') ?: 'lc4_wp');
define('DB_PASSWORD', getenv('WORDPRESS_DB_PASSWORD') ?: '');
define('DB_HOST', getenv('WORDPRESS_DB_HOST') ?: 'db');
$table_prefix = 'won_';

require ABSPATH . 'wp-includes/class-wpdb.php';
require ABSPATH . 'wp-includes/wp-db.php';
$wpdb = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
$wpdb->set_prefix($table_prefix);
require ABSPATH . 'wp-admin/includes/schema.php';
require ABSPATH . 'wp-includes/upgrade.php';
$wpdb->hide_errors();
dbDelta(wp_get_db_schema('all'));
echo 'tables=' . count($wpdb->get_col('SHOW TABLES')) . PHP_EOL;