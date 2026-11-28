#!/usr/bin/env bash
set -euo pipefail
SRC="/workspace/lc4-deploy"
BASE="ftp://lc4.ir"
AUTH="lcir:Lavasani@1351"

upload() {
  local local_path="$1"
  local remote_path="$2"
  curl --ftp-pasv --ftp-create-dirs -sf -u "$AUTH" -T "$local_path" "${BASE}/${remote_path}"
  echo "UP $remote_path"
}

upload "$SRC/wp-content/mu-plugins/index.php" "public_html/wp-content/mu-plugins/index.php"
upload "$SRC/wp-content/mu-plugins/lc4-theme-rollback.php" "public_html/wp-content/mu-plugins/lc4-theme-rollback.php"
upload "$SRC/wp-content/mu-plugins/lc4-deploy-agent.php" "public_html/wp-content/mu-plugins/lc4-deploy-agent.php"
upload "$SRC/wp-content/mu-plugins/lc4-woodmart-update-bridge.php" "public_html/wp-content/mu-plugins/lc4-woodmart-update-bridge.php"
upload "$SRC/lc4-woodmart-update.php" "public_html/lc4-woodmart-update.php"
upload "$SRC/wp-content/lc4-backups/ROLLBACK.txt" "public_html/wp-content/lc4-backups/ROLLBACK.txt"
upload "$SRC/wp-content/lc4-backups/DO_CORE_UPDATE.flag" "public_html/wp-content/lc4-backups/DO_CORE_UPDATE.flag"
upload "$SRC/wp-content/lc4-backups/ACTIVATE_CHILD.flag" "public_html/wp-content/lc4-backups/ACTIVATE_CHILD.flag"
upload "$SRC/wp-content/themes/lc4-druco/style.css" "public_html/wp-content/themes/lc4-druco/style.css"
upload "$SRC/wp-content/themes/lc4-druco/functions.php" "public_html/wp-content/themes/lc4-druco/functions.php"
upload "$SRC/wp-content/themes/lc4-druco/index.php" "public_html/wp-content/themes/lc4-druco/index.php"
upload "$SRC/wp-content/themes/lc4-druco/README.md" "public_html/wp-content/themes/lc4-druco/README.md"
upload "$SRC/wp-content/themes/lc4-druco/assets/druco-skin.css" "public_html/wp-content/themes/lc4-druco/assets/druco-skin.css"
upload "$SRC/wp-content/themes/lc4-druco/inc/druco-home.php" "public_html/wp-content/themes/lc4-druco/inc/druco-home.php"

echo "FTP upload complete"