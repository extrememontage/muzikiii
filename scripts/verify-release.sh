#!/usr/bin/env bash
# Waits until https://your-site/health reports the expected release id (this request also triggers the automatic migration).
#   bash scripts/verify-release.sh https://your-domain.com <release-id>
set -uo pipefail
URL="${1:?site url}"; ID="${2:?release id}"; URL="${URL%/}"
for i in $(seq 1 12); do
  out="$(curl -s -m 25 -w '\n%{http_code}' "$URL/health" || true)"; code="${out##*$'\n'}"; body="${out%$'\n'*}"
  echo "try $i: HTTP $code $body"
  if [ "$code" = "200" ] && grep -q "\"release\":\"$ID\"" <<<"$body"; then echo "Live: release $ID"; exit 0; fi
  sleep 8
done
echo "The site did not report release $ID. Check the host's error log and writable/logs/."; exit 1
