#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PLUGIN_DIR="$ROOT_DIR/selos-pmbb-2025"
DIST_DIR="$ROOT_DIR/dist"
ZIP_NAME="selos-pmbb-2025.zip"
ZIP_PATH="$DIST_DIR/$ZIP_NAME"

if [ ! -d "$PLUGIN_DIR" ]; then
    echo "Plugin directory '$PLUGIN_DIR' not found" >&2
    exit 1
fi

mkdir -p "$DIST_DIR"
TMP_DIR="$(mktemp -d)"
cleanup() {
    rm -rf "$TMP_DIR"
}
trap cleanup EXIT

WORK_DIR="$TMP_DIR/selos-pmbb-2025"
mkdir -p "$WORK_DIR"

rsync -a --exclude '.git/' --exclude 'dist/' --exclude '.DS_Store' --exclude 'node_modules/' \
    "$PLUGIN_DIR/" "$WORK_DIR/"

(
    cd "$TMP_DIR"
    zip -rq "$ZIP_PATH" "selos-pmbb-2025"
)

echo "Build completed: $ZIP_PATH"
