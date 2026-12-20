#!/usr/bin/env bash
#
# Standard release packaging script for DressPress plugins.
# Builds a clean WordPress-ready zip into dist/{plugin-slug}.zip
#
set -euo pipefail
unset CDPATH

SCRIPT_DIR="$(cd "$(dirname "$0")" >/dev/null 2>&1 && pwd)"
PROJECT_DIR="$(cd "$SCRIPT_DIR/.." >/dev/null 2>&1 && pwd)"
DISTIGNORE="$PROJECT_DIR/.distignore"
DIST_DIR="$PROJECT_DIR/dist"

# Derive plugin slug from main PHP file or folder name
PLUGIN_SLUG="$(basename "$PROJECT_DIR")"

if [[ ! -f "$DISTIGNORE" ]]; then
  echo "❌ .distignore not found at $DISTIGNORE" >&2
  exit 1
fi

if [[ ! -d "$PROJECT_DIR/build" ]]; then
  echo "⚠️ Warning: 'build' directory not found. Please run 'pnpm run build' first." >&2
fi

# Temp staging area to avoid polluting workspace or nested zip issues
TMPDIR_BASE="${TMPDIR:-/tmp}"
STAGING="$(mktemp -d "$TMPDIR_BASE/${PLUGIN_SLUG}-zip.XXXXXX")"
trap 'rm -rf "$STAGING"' EXIT

mkdir -p "$DIST_DIR"

# Rsync project tree into staging/$PLUGIN_SLUG, excluding entries in .distignore
rsync -a \
  --exclude-from="$DISTIGNORE" \
  "$PROJECT_DIR/" "$STAGING/$PLUGIN_SLUG/"

# Produce the zip inside dist/
ZIP_FILE="$DIST_DIR/$PLUGIN_SLUG.zip"
rm -f "$ZIP_FILE"
(cd "$STAGING" && zip -rq "$ZIP_FILE" "$PLUGIN_SLUG")

ZIP_SIZE="$(du -h "$ZIP_FILE" | cut -f1 | tr -d ' ')"
echo "✅ Release package created: dist/$PLUGIN_SLUG.zip ($ZIP_SIZE)"
