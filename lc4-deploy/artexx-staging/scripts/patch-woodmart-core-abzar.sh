#!/bin/sh
# Run on artexx slug host only — disables SourceGuardian AbzarWP hook in Woodmart Core.
CORE="${1:-/opt/lc4-wordpress/site/wp-content/plugins/woodmart-core/woodmart-core.php}"
if [ ! -f "$CORE" ]; then
  echo "missing $CORE" >&2
  exit 1
fi
sed -i 's|^require_once plugin_dir_path.*abzarwp.php.*|// LC4 slug: AbzarWP core disabled|' "$CORE"
echo "patched $CORE"