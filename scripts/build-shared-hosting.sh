#!/usr/bin/env bash
# Builds a ready-to-upload package for shared hosting (Hostinger hPanel and similar):
#   dist/mziki/          the application (keep it OUTSIDE the web root)
#   dist/public_html/    the web root contents (index.php, .htaccess, assets)
#   dist/mziki-hosting.zip
# Needs PHP 8.2+ and Composer on the machine where you run it. Usage: bash scripts/build-shared-hosting.sh
set -euo pipefail
HERE="$(cd "$(dirname "$0")/.." && pwd)"
OUT="${1:-$HERE/dist}"
rm -rf "$OUT"; mkdir -p "$OUT"
composer create-project codeigniter4/appstarter "$OUT/mziki" --no-dev --no-interaction --prefer-dist
cp -r "$HERE"/overlay/. "$OUT/mziki"/

mkdir -p "$OUT/public_html"
cp -r "$OUT/mziki/public/." "$OUT/public_html/"
rm -rf "$OUT/mziki/public" "$OUT/mziki/tests"
sed -i "s#'../app/Config/Paths.php'#'../mziki/app/Config/Paths.php'#" "$OUT/public_html/index.php"
grep -q "../mziki/app/Config/Paths.php" "$OUT/public_html/index.php" || { echo "Could not patch public_html/index.php"; exit 1; }

ENVF="$OUT/mziki/.env"
cp "$HERE"/.env.example "$ENVF"
# The first occurrence of a key wins in CodeIgniter's .env, so existing lines are replaced, not appended to.
setenv() { grep -v -E "^$(printf '%s' "$1" | sed 's/\./\\./g') *=" "$ENVF" > "$ENVF.tmp" || true; printf '%s = %s\n' "$1" "$2" >> "$ENVF.tmp"; mv "$ENVF.tmp" "$ENVF"; }
setenv CI_ENVIRONMENT production
setenv app.baseURL "'https://YOUR-DOMAIN.com/'"
setenv app.forceGlobalSecureRequests true
setenv database.default.DBDriver MySQLi
setenv database.default.hostname localhost
setenv database.default.database u123456789_mziki
setenv database.default.username u123456789_mziki
setenv database.default.password "'CHANGE-ME'"
setenv database.default.port 3306
setenv database.default.charset utf8mb4
setenv database.default.DBCollat utf8mb4_unicode_ci
setenv INSTALL_TOKEN PUT-A-LONG-RANDOM-VALUE-OF-24-OR-MORE-CHARACTERS-HERE
mkdir -p "$OUT/mziki/writable"/{cache,logs,session,uploads,debugbar}
(cd "$OUT" && { command -v zip >/dev/null && zip -qr mziki-hosting.zip mziki public_html || python3 -c "import shutil;shutil.make_archive('mziki-hosting','zip','.')"; })
echo "Built $OUT/mziki-hosting.zip. Upload and follow docs/hostinger.md."
