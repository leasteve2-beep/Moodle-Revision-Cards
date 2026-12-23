#!/bin/sh
# Builds the Moodle-installable zip. Moodle needs version.php directly inside
# the single top-level folder, named after the plugin (revisioncards), so the
# zip must be made from the revisioncards folder, not from the whole repo.
set -e
cd "$(dirname "$0")"
VERSION=$(grep -o "release *= *'[^']*'" revisioncards/version.php | cut -d"'" -f2)
mkdir -p releases
OUT="releases/local_revisioncards_${VERSION}.zip"
rm -f "$OUT"
zip -qr "$OUT" revisioncards -x '*.DS_Store'
echo "Built $OUT"
