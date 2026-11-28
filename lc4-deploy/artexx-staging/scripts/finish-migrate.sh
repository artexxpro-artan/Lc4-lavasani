#!/usr/bin/env bash
set -euo pipefail
ROOT="/opt/lc4-wordpress"
LOG="${ROOT}/backups/mirror.log"
SQL="${ROOT}/backups/lc4-db-20261128-162801.sql"

while pgrep -f 'mirror-lc4.sh' >/dev/null 2>&1; do
  sleep 60
  du -sh "${ROOT}/site" 2>/dev/null | tee -a "${LOG}.progress"
done

if ! grep -q MIRROR_DONE "$LOG" 2>/dev/null; then
  echo "MIRROR_DONE $(date -u +%Y-%m-%dT%H:%M:%SZ)" >> "$LOG"
fi

"${ROOT}/scripts/import-and-url.sh" "$SQL"
echo "STAGING_READY https://lc4.wordpress.artexx.ir"