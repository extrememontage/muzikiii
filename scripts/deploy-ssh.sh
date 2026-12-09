#!/usr/bin/env bash
# Pushes a built release to a server over SSH (rsync), then runs "php spark deploy:post" there.
# Used by .github/workflows/deploy.yml; also works from your own computer:
#   DEPLOY_HOST=... DEPLOY_USER=... DEPLOY_PATH=/var/www/mziki SSH_KEY_FILE=~/.ssh/id_ed25519 bash scripts/deploy-ssh.sh dist/release
# DEPLOY_LAYOUT: standard (default; DEPLOY_PATH is the app folder, document root = DEPLOY_PATH/public)
#                shared   (DEPLOY_PATH is the domain folder holding public_html; the app goes to DEPLOY_PATH/mziki)
# .env and writable/ on the server are never changed or deleted.
set -euo pipefail
SRC="${1:?path to the built release folder (contains standard/ and shared/)}"
: "${DEPLOY_HOST:?}" "${DEPLOY_USER:?}" "${DEPLOY_PATH:?}"
PORT="${DEPLOY_PORT:-22}"; LAYOUT="${DEPLOY_LAYOUT:-standard}"; PHP="${DEPLOY_PHP:-php}"
KEY="${SSH_KEY_FILE:-$HOME/.ssh/deploy_key}"; KNOWN="${SSH_KNOWN_HOSTS_FILE:-$HOME/.ssh/known_hosts}"

[[ "$DEPLOY_PATH" =~ ^/[A-Za-z0-9._/~-]{3,}$ ]] || { echo "DEPLOY_PATH must be an absolute path without spaces"; exit 1; }
case "${DEPLOY_PATH%/}" in /home|/var|/var/www|/www|/www/wwwroot|/srv|/opt|/usr|/etc|/root) echo "Refusing to deploy into $DEPLOY_PATH itself; use a folder for this site"; exit 1;; esac
[[ "$DEPLOY_HOST$DEPLOY_USER" =~ ^[A-Za-z0-9._@:-]+$ ]] || { echo "Bad host or user"; exit 1; }

SSH="ssh -i $KEY -p $PORT -o IdentitiesOnly=yes -o UserKnownHostsFile=$KNOWN -o StrictHostKeyChecking=yes -o BatchMode=yes"
REMOTE="$DEPLOY_USER@$DEPLOY_HOST"
case "$LAYOUT" in
  standard) APP="${DEPLOY_PATH%/}"; FROM="$SRC/standard"; WEB="";;
  shared)   APP="${DEPLOY_PATH%/}/mziki"; FROM="$SRC/shared/mziki"; WEB="${DEPLOY_PATH%/}/public_html";;
  *) echo "DEPLOY_LAYOUT must be standard or shared"; exit 1;;
esac
[ -d "$FROM" ] || { echo "$FROM not found"; exit 1; }

# Refuse to sync (with --delete) into a folder that is not empty and not already a Mziki install.
$SSH "$REMOTE" "mkdir -p '$APP' && if [ -n \"\$(ls -A '$APP')\" ] && [ ! -f '$APP/RELEASE' ] && [ ! -f '$APP/.env' ]; then echo 'Refusing: $APP is not empty and does not look like a Mziki install'; exit 3; fi"

RS=(rsync -rlz --checksum --partial -e "$SSH")
"${RS[@]}" --delete --exclude=/RELEASE --filter='protect /.env' --filter='protect /writable/' --filter='protect /.git/' "$FROM/" "$REMOTE:$APP/"
if [ -n "$WEB" ]; then
  $SSH "$REMOTE" "mkdir -p '$WEB'"
  "${RS[@]}" "$SRC/shared/public_html/" "$REMOTE:$WEB/"   # no --delete: the web root may hold other files
fi
"${RS[@]}" "$FROM/RELEASE" "$REMOTE:$APP/RELEASE"          # last, so a half-finished upload never looks current

$SSH "$REMOTE" "cd '$APP' && $PHP spark deploy:post"
[ -n "${DEPLOY_RELOAD:-}" ] && { $SSH "$REMOTE" "$DEPLOY_RELOAD" || echo "reload command failed (ignored)"; }
echo "Deployed $(head -1 "$FROM/RELEASE") to $REMOTE:$APP"
