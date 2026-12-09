#!/usr/bin/env bash
# Dumps the application database (which also holds every uploaded document) to a compressed file.
# Usage: scripts/backup.sh [app-dir=/var/www/mziki] [backup-dir=/var/backups/mziki] [keep-days=14]
set -euo pipefail
APP="${1:-/var/www/mziki}"; OUT="${2:-/var/backups/mziki}"; KEEP="${3:-14}"
ENVF="$APP/.env"
[ -f "$ENVF" ] || { echo "No .env at $ENVF"; exit 1; }
envget() { grep -E "^$(printf '%s' "$1" | sed 's/\./\\./g') *=" "$ENVF" | head -1 | sed -E 's/^[^=]*= *//; s/^["'\'']//; s/["'\'']$//'; }
DRV="$(envget database.default.DBDriver)"; HOST="$(envget database.default.hostname)"; NAME="$(envget database.default.database)"
USER="$(envget database.default.username)"; PASS="$(envget database.default.password)"; PORT="$(envget database.default.port)"
umask 077; mkdir -p "$OUT"
STAMP="$(date +%Y%m%d-%H%M%S)"
if [ "$DRV" = "Postgre" ]; then
  FILE="$OUT/mziki-$STAMP.dump"
  PGPASSWORD="$PASS" pg_dump -h "$HOST" -p "${PORT:-5432}" -U "$USER" -Fc -f "$FILE" "$NAME"
else
  FILE="$OUT/mziki-$STAMP.sql.gz"
  MYSQL_PWD="$PASS" mysqldump -h "$HOST" -P "${PORT:-3306}" -u "$USER" --single-transaction --quick --routines --default-character-set=utf8mb4 "$NAME" | gzip > "$FILE"
fi
find "$OUT" -type f -name 'mziki-*' -mtime +"$KEEP" -delete
echo "Backup written: $FILE ($(du -h "$FILE" | cut -f1))"
