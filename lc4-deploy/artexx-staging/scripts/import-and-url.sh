#!/usr/bin/env bash
set -euo pipefail
ROOT="/opt/lc4-wordpress"
SITE="${ROOT}/site"
SQL="${1:-}"
NEW_URL="${2:-https://lc4.wordpress.artexx.ir}"
OLD_URL="${3:-https://lc4.ir}"

if [[ -z "$SQL" || ! -f "$SQL" ]]; then
  echo "Usage: $0 /path/to/dump.sql [new_url] [old_url]"
  exit 1
fi

source "${ROOT}/.env"
sed -i "s/define( 'DB_NAME'.*/define( 'DB_NAME', 'lc4_wp' );/" "$SITE/wp-config.php"
sed -i "s/define( 'DB_USER'.*/define( 'DB_USER', 'lc4_wp' );/" "$SITE/wp-config.php"
sed -i "s/define( 'DB_PASSWORD'.*/define( 'DB_PASSWORD', '${LC4_DB_PASS}' );/" "$SITE/wp-config.php"
sed -i "s/define( 'DB_HOST'.*/define( 'DB_HOST', 'db' );/" "$SITE/wp-config.php"

TMP_SQL="$(mktemp)"
sed "s|${OLD_URL}|${NEW_URL}|g;s|http://lc4.ir|${NEW_URL}|g" "$SQL" > "$TMP_SQL"

docker exec -i lc4-wordpress-db mysql -ulc4_wp -p"${LC4_DB_PASS}" lc4_wp < "$TMP_SQL"
rm -f "$TMP_SQL"

docker compose -f "${ROOT}/docker-compose.yml" restart php nginx
echo "IMPORT_OK ${NEW_URL}"