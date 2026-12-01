#!/usr/bin/env bash
# One-line installer for a server or laptop that has PHP 8.2+, Composer, PostgreSQL and git:
#   bash <(curl -fsSL https://raw.githubusercontent.com/extrememontage/muziki/main/install.sh) mziki
# Needs sudo access to the local "postgres" user to create the database.
set -euo pipefail
REPO_URL="${MZIKI_REPO:-https://github.com/extrememontage/muziki.git}"
DIR="${1:-mziki}"
for c in git php composer psql; do command -v "$c" >/dev/null || { echo "Missing required tool: $c"; exit 1; }; done
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
git clone --depth 1 "$REPO_URL" "$TMP/src"
TARGET="$(pwd)/$DIR"
( cd "$TMP/src" && bash setup.sh "$TARGET" )
