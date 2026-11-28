<?php
$mysqli = new mysqli(getenv('DB_HOST') ?: 'db', getenv('DB_USER') ?: 'lc4_wp', getenv('DB_PASSWORD') ?: '', getenv('DB_NAME') ?: 'lc4_wp');
if ($mysqli->connect_error) {
    fwrite(STDERR, $mysqli->connect_error . "\n");
    exit(1);
}

$plugins = [
    'woocommerce/woocommerce.php',
    'woodmart-core/woodmart-core.php',
    'seo-by-rank-math/rank-math.php',
    'disable-gutenberg/disable-gutenberg.php',
];

$serialized = serialize($plugins);
$stmt = $mysqli->prepare('UPDATE won_options SET option_value = ? WHERE option_name = ?');
$name = 'active_plugins';
$stmt->bind_param('ss', $serialized, $name);
$stmt->execute();
echo "updated={$stmt->affected_rows} len=" . strlen($serialized) . "\n";