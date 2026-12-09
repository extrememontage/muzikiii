#!/usr/bin/env bash
# Applies the project overlay, writes .env, migrates, seeds once, and serves on :8080.
set -euo pipefail
APP=/var/www/app
cp -r /overlay/. "$APP"/
cd "$APP"

export MPESA_ENV="${MPESA_ENV:-sandbox}" MPESA_SHORTCODE="${MPESA_SHORTCODE:-174379}"
export DB_DRIVER="${DB_DRIVER:-Postgre}" DB_PORT="${DB_PORT:-5432}"
if [ "$DB_DRIVER" = "MySQLi" ]; then export DB_CHARSET=utf8mb4 DB_COLLAT=utf8mb4_unicode_ci; else export DB_CHARSET=utf8 DB_COLLAT=utf8_general_ci; fi
export BASE_URL="${APP_BASE_URL:-http://localhost:8080/}"
if [ -n "${CODESPACE_NAME:-}" ]; then
  BASE_URL="https://${CODESPACE_NAME}-8080.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}/"
fi
if [ ! -f .env ] || [ "${FORCE_ENV:-0}" = "1" ]; then
  envsubst '${BASE_URL} ${DB_HOST} ${DB_NAME} ${DB_USER} ${DB_PASSWORD} ${DB_DRIVER} ${DB_PORT} ${DB_CHARSET} ${DB_COLLAT} ${ADMIN_EMAIL} ${ADMIN_PASSWORD} ${MPESA_ENV} ${MPESA_CONSUMER_KEY} ${MPESA_CONSUMER_SECRET} ${MPESA_SHORTCODE} ${MPESA_PASSKEY} ${MPESA_CALLBACK_SECRET} ${MPESA_CALLBACK_URL}' < /opt/env.template > .env
else
  echo "Keeping the existing .env (set FORCE_ENV=1 to rebuild it from the container settings)."
fi
echo "Base URL: $BASE_URL | Database: $DB_DRIVER"

php /opt/dbtool.php wait
php /opt/dbtool.php ext
php spark migrate --no-interaction
if [ "$(php /opt/dbtool.php installed)" = "0" ]; then
  if [ "${SEED_DEMO:-1}" = "1" ]; then php spark db:seed DatabaseSeeder
  else php spark db:seed RoleSeeder && php spark db:seed CatalogSeeder && php spark db:seed PagesSeeder && php spark db:seed AdminSeeder; fi
fi

echo "Mziki Library is starting. Admin: $ADMIN_EMAIL (password from ADMIN_PASSWORD)."
exec php spark serve --host 0.0.0.0 --port 8080
