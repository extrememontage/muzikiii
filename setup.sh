#!/usr/bin/env bash
# One-shot installer: CodeIgniter 4 + PostgreSQL + all delivered phases (2-5).
# Needs: PHP 8.2+, composer, PostgreSQL, sudo access to the postgres user. Usage: ./setup.sh [app-dir]  (SEED_DEMO=0 skips sample songs)
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
APP=${1:-mziki}; DB=mziki; DBUSER=mziki; DBPASS=${DBPASS:-$(openssl rand -hex 12)}
php -r 'exit(version_compare(PHP_VERSION,"8.2.0","<")?1:0);' || { echo "PHP 8.2+ required"; exit 1; }
for e in intl mbstring pgsql pdo_pgsql curl fileinfo; do php -m | grep -qi "^$e$" || { echo "Missing PHP ext: $e"; exit 1; }; done
php -m | grep -qi "^zip$" || echo "Note: php-zip missing, so Download All (ZIP) will be disabled."
composer create-project codeigniter4/appstarter "$APP"
cp -r "$HERE"/overlay/. "$APP"/
sudo -u postgres psql -v ON_ERROR_STOP=1 -v dbuser=$DBUSER -v dbpass="$DBPASS" -v dbname=$DB -f "$HERE"/db/01_init.sql
cp "$HERE"/.env.example "$APP"/.env
sed -i "s/__DBPASS__/$DBPASS/" "$APP"/.env
cd "$APP"
php spark migrate
if [ "${SEED_DEMO:-1}" = "1" ]; then php spark db:seed DatabaseSeeder
else php spark db:seed RoleSeeder && php spark db:seed CatalogSeeder && php spark db:seed PagesSeeder && php spark db:seed AdminSeeder; fi
echo "Done. Edit $APP/.env (SMTP, ADMIN_EMAIL), then: cd $APP && php spark serve  ->  http://localhost:8080"
