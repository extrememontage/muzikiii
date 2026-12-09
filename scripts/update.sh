#!/usr/bin/env bash
# Deploys a newer version of this repository to an installed server.
#   git pull && sudo bash scripts/update.sh /var/www/mziki
# Backs up the database first, copies the new code, runs migrations and reloads PHP-FPM.
set -euo pipefail
HERE="$(cd "$(dirname "$0")/.." && pwd)"; APP="${1:-/var/www/mziki}"
[ -f "$APP/.env" ] || { echo "$APP does not look like an installed app"; exit 1; }
bash "$HERE/scripts/backup.sh" "$APP" /var/backups/mziki 14
cp -r "$HERE"/overlay/. "$APP"/
cd "$APP"
composer install --no-dev --no-interaction --optimize-autoloader
php spark migrate --no-interaction
php spark cache:clear || true
chown -R www-data:www-data writable
for svc in php8.3-fpm php8.2-fpm; do systemctl reload "$svc" 2>/dev/null && break || true; done
echo "Updated. Check https://your-domain/health"
