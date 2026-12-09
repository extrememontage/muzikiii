#!/usr/bin/env bash
# Runs ON THE SERVER inside a clone of the "release" branch. Brings the site to the newest release:
#   bash deploy/server-pull.sh [app-dir] [branch]
# .env and writable/ are not tracked by the release branch, so they are never touched.
set -euo pipefail
DIR="$(cd "${1:-$(dirname "$0")/..}" && pwd)"; BRANCH="${2:-release}"
cd "$DIR"
mkdir -p writable/logs
exec 9>writable/deploy.lock
flock -n 9 || { echo "$(date -u +%FT%TZ) another deploy is running, skipping"; exit 0; }
echo "$(date -u +%FT%TZ) deploying $BRANCH in $DIR"
GIT="git -c safe.directory=$DIR"
$GIT fetch --depth 1 origin "$BRANCH"
if [ "$($GIT rev-parse HEAD 2>/dev/null || true)" = "$($GIT rev-parse FETCH_HEAD)" ]; then echo "already up to date"; exit 0; fi
$GIT reset --hard FETCH_HEAD
# Run as root (aaPanel cron does by default)? Give the files back to the site's user so PHP can write logs and cache.
[ "$(id -u)" = "0" ] && chown -R --reference="$DIR" "$DIR" 2>/dev/null || true
php spark deploy:post
[ "$(id -u)" = "0" ] && chown -R --reference="$DIR" "$DIR" 2>/dev/null || true
# Optional: DEPLOY_RELOAD="sudo -n systemctl reload php8.3-fpm" (set in the environment or cron line)
[ -n "${DEPLOY_RELOAD:-}" ] && { bash -c "$DEPLOY_RELOAD" || echo "reload command failed (ignored)"; }
echo "$(date -u +%FT%TZ) done: $(cat RELEASE | head -1)"
