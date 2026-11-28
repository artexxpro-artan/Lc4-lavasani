#!/usr/bin/env bash
set -euo pipefail
ROOT="/opt/lc4-wordpress"
SITE="${ROOT}/site"
SQL="${ROOT}/backups/lc4-db-20261128-162801.sql"
NEW_URL="https://woodmart.wordpress.artexx.ir"
source "${ROOT}/.env"

# AbzarWP / SG-encoded plugins break Docker PHP — disable at filesystem + DB
for p in abzarwp-theme-woodmart jet-plugin-pro elementor-pro; do
  if [[ -d "${SITE}/wp-content/plugins/${p}" ]]; then
    mv "${SITE}/wp-content/plugins/${p}" "${SITE}/wp-content/plugins/${p}.disabled" 2>/dev/null || true
  fi
done

# Ensure woodmart-core from theme bundle is installed
CORE_ZIP="${SITE}/wp-content/themes/woodmart/inc/plugins/woodmart-core.zip"
if [[ -f "$CORE_ZIP" ]] && [[ ! -d "${SITE}/wp-content/plugins/woodmart-core" ]]; then
  unzip -q -o "$CORE_ZIP" -d "${SITE}/wp-content/plugins/"
fi

PLUGINS_SERIAL='a:6:{i:0;s:27:"woocommerce/woocommerce.php";i:1;s:31:"woodmart-core/woodmart-core.php";i:2;s:23:"elementor/elementor.php";i:3;s:30:"seo-by-rank-math/rank-math.php";i:4;s:25:"jet-engine/jet-engine.php";i:5;s:47:"disable-gutenberg/disable-gutenberg.php";}'

TMP_SQL="$(mktemp)"
sed "s|https://lc4.ir|${NEW_URL}|g;s|http://lc4.ir|${NEW_URL}|g;s|https://lc4.wordpress.artexx.ir|${NEW_URL}|g" "$SQL" > "$TMP_SQL"

docker exec lc4-wordpress-db mysql -uroot -p"${LC4_DB_ROOT}" -e "SET GLOBAL sql_mode='NO_ENGINE_SUBSTITUTION';" 2>/dev/null || true
docker exec lc4-wordpress-db mysql -uroot -p"${LC4_DB_ROOT}" -e "DROP DATABASE IF EXISTS lc4_wp; CREATE DATABASE lc4_wp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; FLUSH PRIVILEGES;" 2>/dev/null

docker exec -i lc4-wordpress-db mysql -ulc4_wp -p"${LC4_DB_PASS}" \
  --init-command="SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';" \
  -f lc4_wp < "$TMP_SQL" 2>"${ROOT}/backups/import-errors.log" || true
rm -f "$TMP_SQL"

docker exec lc4-wordpress-db mysql -ulc4_wp -p"${LC4_DB_PASS}" lc4_wp -e "
UPDATE won_options SET option_value='${NEW_URL}' WHERE option_name IN ('home','siteurl');
UPDATE won_options SET option_value='woodmart' WHERE option_name='template';
UPDATE won_options SET option_value='lc4-druco' WHERE option_name='stylesheet';
UPDATE won_options SET option_value='${PLUGINS_SERIAL}' WHERE option_name='active_plugins';
UPDATE won_options SET option_value='a:0:{}' WHERE option_name='rewrite_rules';
DELETE FROM won_options WHERE option_name='elementor_pro_license_key';
"

sed -i "s/define( 'DB_NAME'.*/define( 'DB_NAME', 'lc4_wp' );/" "$SITE/wp-config.php"
sed -i "s/define( 'DB_USER'.*/define( 'DB_USER', 'lc4_wp' );/" "$SITE/wp-config.php"
sed -i "s/define( 'DB_PASSWORD'.*/define( 'DB_PASSWORD', '${LC4_DB_PASS}' );/" "$SITE/wp-config.php"
sed -i "s/define( 'DB_HOST'.*/define( 'DB_HOST', 'db' );/" "$SITE/wp-config.php"

cd "$ROOT" && docker compose restart php nginx
TABLES=$(docker exec lc4-wordpress-db mysql -ulc4_wp -p"${LC4_DB_PASS}" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='lc4_wp';" 2>/dev/null)
PRODUCTS=$(docker exec lc4-wordpress-db mysql -ulc4_wp -p"${LC4_DB_PASS}" -N -e "SELECT COUNT(*) FROM won_posts WHERE post_type='product' AND post_status='publish';" lc4_wp 2>/dev/null)
echo "REPAIR_OK tables=${TABLES} products=${PRODUCTS}"