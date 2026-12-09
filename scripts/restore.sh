#!/usr/bin/env bash
# Restores a backup made by backup.sh into the database named in the app's .env. This REPLACES existing data.
# Usage: scripts/restore.sh <backup-file> [app-dir=/var/www/mziki]
set -euo pipefail
FILE="${1:?Usage: restore.sh <backup-file> [app-dir]}"; APP="${2:-/var/www/mziki}"; ENVF="$APP/.env"
envget() { grep -E "^$(printf '%s' "$1" | sed 's/\./\\./g') *=" "$ENVF" | head -1 | sed -E 's/^[^=]*= *//; s/^["'\'']//; s/["'\'']$//'; }
DRV="$(envget database.default.DBDriver)"; HOST="$(envget database.default.hostname)"; NAME="$(envget database.default.database)"
USER="$(envget database.default.username)"; PASS="$(envget database.default.password)"; PORT="$(envget database.default.port)"
read -r -p "This will overwrite database '$NAME' on $HOST with $FILE. Type YES to continue: " ok
[ "$ok" = "YES" ] || { echo "Cancelled."; exit 1; }
if [ "$DRV" = "Postgre" ]; then
  PGPASSWORD="$PASS" pg_restore -h "$HOST" -p "${PORT:-5432}" -U "$USER" -d "$NAME" --clean --if-exists --no-owner "$FILE"
else
  zcat "$FILE" | MYSQL_PWD="$PASS" mysql -h "$HOST" -P "${PORT:-3306}" -u "$USER" "$NAME"
fi
echo "Restore finished. Reload PHP-FPM and check /health."
