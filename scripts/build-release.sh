#!/usr/bin/env bash
# Builds ready-to-run releases (no Composer needed on the server) in two layouts:
#   <out>/standard/  CodeIgniter's normal layout; the web server's document root is its public/ folder
#   <out>/shared/    mziki/ (outside the web root) + public_html/   (Hostinger hPanel and similar shared hosting)
# Each contains RELEASE (build id), .env.example and a .gitignore that keeps .env and runtime files out of git,
# so a "git pull" on the server never overwrites your settings.
#   RELEASE_ID=$(git rev-parse HEAD) bash scripts/build-release.sh dist/release
set -euo pipefail
HERE="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$(mkdir -p "${1:-$HERE/dist/release}" && cd "${1:-$HERE/dist/release}" && pwd)"
ID="${RELEASE_ID:-$(git -C "$HERE" rev-parse HEAD 2>/dev/null || echo local)}"; ID="${ID:0:40}"
rm -rf "$OUT/standard" "$OUT/shared" "$OUT/_work"; mkdir -p "$OUT"

composer create-project codeigniter4/appstarter "$OUT/_work" --no-dev --no-interaction --prefer-dist --remove-vcs
cp -r "$HERE"/overlay/. "$OUT/_work"/
cd "$OUT/_work"
composer dump-autoload --optimize --no-dev --no-interaction
rm -rf tests phpunit.xml.dist .github .git
rm -f .gitignore
mkdir -p writable/{cache,logs,session,uploads,debugbar,backups}
for d in writable/*/; do : > "$d/index.html"; done
printf '%s\n%s\n' "$ID" "$(date -u +%FT%TZ)" > RELEASE
# .env.example inside the release is a production template (MySQL/MariaDB; for PostgreSQL change the database lines)
cp "$HERE/.env.example" .env.example
setenv() { grep -v -E "^$(printf '%s' "$1" | sed 's/\./\\./g') *=" .env.example > .env.example.tmp || true; printf '%s = %s\n' "$1" "$2" >> .env.example.tmp; mv .env.example.tmp .env.example; }
setenv CI_ENVIRONMENT production
setenv app.baseURL "'https://YOUR-DOMAIN.com/'"
setenv app.forceGlobalSecureRequests true
setenv database.default.DBDriver MySQLi
setenv database.default.hostname 127.0.0.1
setenv database.default.port 3306
setenv database.default.charset utf8mb4
setenv database.default.DBCollat utf8mb4_unicode_ci
setenv database.default.password "'CHANGE-ME'"
setenv cookie.secure true
setenv cookie.httponly true
setenv cookie.samesite Lax
setenv logger.threshold 4
setenv ADMIN_PASSWORD "'CHANGE-ME-then-remove-after-install'"
setenv INSTALL_TOKEN PUT-A-LONG-RANDOM-VALUE-OF-24-OR-MORE-CHARACTERS-HERE
printf '%s\n' "# Automatic updates by webhook (docs/auto-deploy.md): uncomment and use 32+ random characters" "# deploy.webhookSecret = " >> .env.example
mkdir -p deploy && cp "$HERE/deploy/server-pull.sh" deploy/ && cp "$HERE/deploy/webhook/hook.php" deploy/hook.php
sha256sum vendor/composer/installed.json | cut -d' ' -f1 > vendor/.lockhash

ignore() { # $1 = path prefix inside the repository ('' or 'mziki/')
  cat <<EOT
/${1}.env
/${1}writable/*
!/${1}writable/*/
/${1}writable/*/*
!/${1}writable/*/index.html
!/${1}writable/.htaccess
!/${1}writable/index.html
EOT
}

# --- standard layout --------------------------------------------------------------------------
cp -r "$OUT/_work" "$OUT/standard"
cp "$OUT/standard/deploy/hook.php" "$OUT/standard/public/deploy-hook.php"
ignore '' > "$OUT/standard/.gitignore"

# --- shared-hosting layout --------------------------------------------------------------------
mkdir -p "$OUT/shared"
mv "$OUT/_work" "$OUT/shared/mziki"
mkdir -p "$OUT/shared/public_html"
cp -r "$OUT/shared/mziki/public/." "$OUT/shared/public_html/"
rm -rf "$OUT/shared/mziki/public"
sed -i "s#'../app/Config/Paths.php'#'../mziki/app/Config/Paths.php'#" "$OUT/shared/public_html/index.php"
grep -q "../mziki/app/Config/Paths.php" "$OUT/shared/public_html/index.php" || { echo "Could not patch public_html/index.php"; exit 1; }
ignore 'mziki/' > "$OUT/shared/.gitignore"

# sanity checks on the standard build
grep -q "../app/Config/Paths.php" "$OUT/standard/public/index.php" || { echo "unexpected public/index.php"; exit 1; }
test -f "$OUT/standard/vendor/autoload.php" && test -f "$OUT/standard/RELEASE" && test -f "$OUT/standard/app/Filters/AutoMigrate.php"
echo "Built release $ID in $OUT/standard and $OUT/shared"
