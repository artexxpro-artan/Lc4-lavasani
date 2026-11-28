#!/usr/bin/env bash
set -euo pipefail
DEST="${1:-/opt/lc4-wordpress/site}"
mkdir -p "$DEST"
export LFTP_PASSWORD='Lavasani@1351'
lftp -u "lcir,${LFTP_PASSWORD}" ftp://lc4.ir <<EOF
set ssl:verify-certificate no
set ftp:passive-mode on
set net:timeout 30
set net:max-retries 5
set net:reconnect-interval-base 5
mirror --parallel=3 --verbose \
  --exclude-glob */cache/* \
  --exclude-glob */wflogs/* \
  --exclude-glob */upgrade/* \
  --exclude-glob */temp/* \
  public_html "$DEST"
quit
EOF
echo "MIRROR_DONE $DEST"