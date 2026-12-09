#!/usr/bin/env bash
# One-line installer for a server or laptop that has PHP 8.2+, Composer, git and a database server:
#   bash <(curl -fsSL https://raw.githubusercontent.com/GH_OWNER/GH_REPO/main/install.sh) mziki                  # PostgreSQL
#   DB_DRIVER=mysql bash <(curl -fsSL https://raw.githubusercontent.com/GH_OWNER/GH_REPO/main/install.sh) mziki   # MySQL / MariaDB
# Creating the database needs sudo access (or set SKIP_DB_CREATE=1 with DB_HOST, DB_NAME, DB_USER, DB_PASS for an existing one).
set -euo pipefail
REPO_URL="${MZIKI_REPO:-https://github.com/GH_OWNER/GH_REPO.git}"
DIR="${1:-mziki}"
for c in git php composer; do command -v "$c" >/dev/null || { echo "Missing required tool: $c"; exit 1; }; done
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
git clone --depth 1 "$REPO_URL" "$TMP/src"
TARGET="$(pwd)/$DIR"
( cd "$TMP/src" && bash setup.sh "$TARGET" )
