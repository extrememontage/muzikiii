#!/usr/bin/env bash
# Applies the project overlay, writes .env, migrates, seeds once, and serves on :8080.
set -euo pipefail
APP=/var/www/app
cp -r /overlay/. "$APP"/
cd "$APP"

export BASE_URL="${APP_BASE_URL:-http://localhost:8080/}"
if [ -n "${CODESPACE_NAME:-}" ]; then
  BASE_URL="https://${CODESPACE_NAME}-8080.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}/"
fi
envsubst '${BASE_URL} ${DB_HOST} ${DB_NAME} ${DB_USER} ${DB_PASSWORD} ${ADMIN_EMAIL} ${ADMIN_PASSWORD}' < /opt/env.template > .env
echo "Base URL: $BASE_URL"

for i in $(seq 1 30); do
  pg_isready -h "$DB_HOST" -U "$DB_USER" -d "$DB_NAME" >/dev/null 2>&1 && break
  echo "Waiting for PostgreSQL ($i)..."; sleep 2
done

php spark migrate --no-interaction
ROLES=$(PGPASSWORD="$DB_PASSWORD" psql -h "$DB_HOST" -U "$DB_USER" -d "$DB_NAME" -tAc "SELECT count(*) FROM roles" | tr -d '[:space:]')
if [ "${ROLES:-0}" = "0" ]; then
  if [ "${SEED_DEMO:-1}" = "1" ]; then php spark db:seed DatabaseSeeder
  else php spark db:seed RoleSeeder && php spark db:seed CatalogSeeder && php spark db:seed PagesSeeder && php spark db:seed AdminSeeder; fi
fi

echo "Mziki Library is starting. Admin: $ADMIN_EMAIL (password from ADMIN_PASSWORD)."
exec php spark serve --host 0.0.0.0 --port 8080
