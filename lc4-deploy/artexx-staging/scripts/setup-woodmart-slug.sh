#!/usr/bin/env bash
# Import DB, set woodmart.wordpress.artexx.ir, activate LC4 custom child, optional Woodmart 8.6.7.
set -euo pipefail
ROOT="/opt/lc4-wordpress"
SITE="${ROOT}/site"
SQL="${ROOT}/backups/lc4-db-20261128-162801.sql"
NEW_URL="https://woodmart.wordpress.artexx.ir"
OLD_URLS=("https://lc4.ir" "http://lc4.ir" "https://lc4.wordpress.artexx.ir")

source "${ROOT}/.env"

install -d "${SITE}/wp-content/mu-plugins"

# Woodmart 8.6.7 (mirror ZIP) when disk allows
WM_ZIP="${ROOT}/backups/woodmart-8.6.7.zip"
if [[ ! -f "$WM_ZIP" ]]; then
  curl -fsSL -o "$WM_ZIP" "https://novinmaster.com/wp-content/uploads/2026/11/woodmart-8.6.7.zip" || true
fi
if [[ -f "$WM_ZIP" ]]; then
  rm -rf "${ROOT}/backups/woodmart-extract"
  unzip -q -o "$WM_ZIP" -d "${ROOT}/backups/woodmart-extract"
  SRC="${ROOT}/backups/woodmart-extract/woodmart"
  if [[ -d "$SRC" ]]; then
    rm -rf "${SITE}/wp-content/themes/woodmart"
    cp -a "$SRC" "${SITE}/wp-content/themes/woodmart"
  fi
fi

# wp-config for Docker DB
sed -i "s/define( 'DB_NAME'.*/define( 'DB_NAME', 'lc4_wp' );/" "$SITE/wp-config.php"
sed -i "s/define( 'DB_USER'.*/define( 'DB_USER', 'lc4_wp' );/" "$SITE/wp-config.php"
sed -i "s/define( 'DB_PASSWORD'.*/define( 'DB_PASSWORD', '${LC4_DB_PASS}' );/" "$SITE/wp-config.php"
sed -i "s/define( 'DB_HOST'.*/define( 'DB_HOST', 'db' );/" "$SITE/wp-config.php"

TMP_SQL="$(mktemp)"
cp "$SQL" "$TMP_SQL"
for u in "${OLD_URLS[@]}"; do
  sed -i "s|${u}|${NEW_URL}|g" "$TMP_SQL"
done

docker exec lc4-wordpress-db mysql -uroot -p"${LC4_DB_ROOT}" -e "SET GLOBAL sql_mode='NO_ENGINE_SUBSTITUTION';" 2>/dev/null || true
docker exec lc4-wordpress-db mysql -uroot -p"${LC4_DB_ROOT}" -e "DROP DATABASE IF EXISTS lc4_wp; CREATE DATABASE lc4_wp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON lc4_wp.* TO 'lc4_wp'@'%';" 2>/dev/null

docker exec -i lc4-wordpress-db mysql -ulc4_wp -p"${LC4_DB_PASS}" --init-command="SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';" lc4_wp < "$TMP_SQL" || \
  docker exec -i lc4-wordpress-db mysql -ulc4_wp -p"${LC4_DB_PASS}" -f --init-command="SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';" lc4_wp < "$TMP_SQL"

rm -f "$TMP_SQL"

docker exec lc4-wordpress-db mysql -ulc4_wp -p"${LC4_DB_PASS}" lc4_wp -e "
UPDATE won_options SET option_value='${NEW_URL}' WHERE option_name IN ('home','siteurl');
UPDATE won_options SET option_value='woodmart' WHERE option_name='template';
UPDATE won_options SET option_value='lc4-druco' WHERE option_name='stylesheet';
UPDATE won_options SET option_value='a:0:{}' WHERE option_name='rewrite_rules';
"

cd "$ROOT" && docker compose restart php nginx
echo "WOODMART_SLUG_OK ${NEW_URL}"