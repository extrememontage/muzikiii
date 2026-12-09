#!/usr/bin/env bash
# Installs CodeIgniter 4 + this project on PostgreSQL or MySQL/MariaDB.
#   bash setup.sh [app-dir]                       PostgreSQL (default), creates the database with sudo
#   DB_DRIVER=mysql bash setup.sh [app-dir]       MySQL / MariaDB, creates the database with "sudo mysql"
# Use an existing database (managed hosting, other servers):
#   SKIP_DB_CREATE=1 DB_DRIVER=mysql DB_HOST=... DB_NAME=... DB_USER=... DB_PASS=... bash setup.sh
# Other options: SEED_DEMO=0 (no sample songs), DB_PORT, MYSQL_CMD (default "sudo mysql").
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
APP="${1:-mziki}"
DB_DRIVER="${DB_DRIVER:-postgres}"
DB_HOST="${DB_HOST:-127.0.0.1}"; DB_NAME="${DB_NAME:-mziki}"; DB_USER="${DB_USER:-mziki}"
DB_PASS="${DB_PASS:-$(openssl rand -hex 12)}"
SKIP_DB_CREATE="${SKIP_DB_CREATE:-0}"

case "$DB_DRIVER" in
  postgres|pgsql|postgresql) DRV=Postgre; PORT="${DB_PORT:-5432}"; CHARSET=utf8;    COLLAT=utf8_general_ci;    DBEXT="pgsql pdo_pgsql" ;;
  mysql|mariadb)             DRV=MySQLi;  PORT="${DB_PORT:-3306}"; CHARSET=utf8mb4; COLLAT=utf8mb4_unicode_ci; DBEXT="mysqli pdo_mysql" ;;
  *) echo "DB_DRIVER must be postgres or mysql"; exit 1 ;;
esac

php -r 'exit(version_compare(PHP_VERSION,"8.2.0","<")?1:0);' || { echo "PHP 8.2+ required"; exit 1; }
for e in intl mbstring curl fileinfo $DBEXT; do php -m | grep -qi "^$e$" || { echo "Missing PHP extension: $e"; exit 1; }; done
php -m | grep -qi "^zip$" || echo "Note: php-zip is missing, so Download All (ZIP) will be disabled."

composer create-project codeigniter4/appstarter "$APP" --no-interaction
cp -r "$HERE"/overlay/. "$APP"/

if [ "$SKIP_DB_CREATE" != "1" ]; then
  if [ "$DRV" = "Postgre" ]; then
    sudo -u postgres psql -v ON_ERROR_STOP=1 -v dbuser="$DB_USER" -v dbpass="$DB_PASS" -v dbname="$DB_NAME" -f "$HERE"/db/01_init.sql
  else
    ${MYSQL_CMD:-sudo mysql} <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL
  fi
fi

cd "$APP"
cp "$HERE"/.env.example .env
setenv() { grep -v -E "^$(printf '%s' "$1" | sed 's/\./\\./g') *=" .env > .env.tmp || true; printf '%s = %s\n' "$1" "$2" >> .env.tmp; mv .env.tmp .env; }
setenv database.default.hostname "$DB_HOST"
setenv database.default.database "$DB_NAME"
setenv database.default.username "$DB_USER"
setenv database.default.password "'$DB_PASS'"
setenv database.default.DBDriver "$DRV"
setenv database.default.port "$PORT"
setenv database.default.charset "$CHARSET"
setenv database.default.DBCollat "$COLLAT"

php spark migrate --no-interaction
if [ "${SEED_DEMO:-1}" = "1" ]; then php spark db:seed DatabaseSeeder
else php spark db:seed RoleSeeder && php spark db:seed CatalogSeeder && php spark db:seed PagesSeeder && php spark db:seed AdminSeeder; fi
echo "Done ($DRV). Edit $APP/.env (SMTP, ADMIN_EMAIL), then: cd $APP && php spark serve  ->  http://localhost:8080"
