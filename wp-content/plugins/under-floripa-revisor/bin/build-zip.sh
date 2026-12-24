#!/usr/bin/env bash
# Builds an installable zip of the Revisor plugin, with its Composer dependencies.
# Usage: wp-content/plugins/under-floripa-revisor/bin/build-zip.sh [output-dir]
# Needs PHP 8.1+, Composer and zip. Output: under-floripa-revisor-<version>.zip
set -euo pipefail

PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"
OUT_DIR="$(mkdir -p "${1:-$PLUGIN_DIR/dist}" && cd "${1:-$PLUGIN_DIR/dist}" && pwd)"
VERSION="$(sed -n 's/^ \* Version: *//p' "$PLUGIN_DIR/under-floripa-revisor.php" | tr -d '[:space:]')"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

DEST="$STAGE/under-floripa-revisor"
mkdir -p "$DEST"
cp -r "$PLUGIN_DIR"/{under-floripa-revisor.php,uninstall.php,readme.txt,composer.json,composer.lock,includes,assets,languages} "$DEST/"

composer install --working-dir="$DEST" --no-dev --prefer-dist --optimize-autoloader --no-interaction --quiet

# Drop files WordPress never loads, to keep the zip small (licenses stay).
find "$DEST/vendor" -name .git -type d -prune -exec rm -rf {} +
find "$DEST/vendor" -type d \( -name tests -o -name test -o -name Tests -o -name docs -o -name examples -o -name scripts -o -name .github \) -prune -exec rm -rf {} +
find "$DEST/vendor" -type f \( -name '*.md' -o -name 'phpunit*' -o -name .gitattributes -o -name .editorconfig \) ! -iname 'LICENSE*' -delete

ZIP="$OUT_DIR/under-floripa-revisor-$VERSION.zip"
rm -f "$ZIP"
(cd "$STAGE" && zip -qr -9 "$ZIP" under-floripa-revisor)
echo "$ZIP"
