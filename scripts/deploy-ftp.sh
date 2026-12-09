#!/usr/bin/env bash
# Uploads the SHARED-layout release by FTP, FTPS or SFTP (for hosting without SSH). Needs lftp.
#   FTP_HOST=... FTP_USER=... FTP_PASSWORD=... bash scripts/deploy-ftp.sh dist/release
# FTP_DIR       remote folder that contains (or will contain) public_html and mziki   (default /)
# FTP_PROTOCOL  ftps (default, explicit TLS) | sftp | ftp (plain, not recommended)
# FTP_PORT      21 for ftp/ftps, 22 for sftp
# FTP_VERIFY_CERT  true (default) | false  (set false only if the host's certificate name does not match)
# Uploads vendor/ only when composer's installed.json changed, and RELEASE last. Nothing is deleted on the server.
set -euo pipefail
SRC="${1:?path to the built release folder}/shared"
: "${FTP_HOST:?}" "${FTP_USER:?}" "${FTP_PASSWORD:?}"
P="${FTP_PROTOCOL:-ftps}"; DIR="${FTP_DIR:-/}"; DIR="${DIR%/}"; VERIFY="${FTP_VERIFY_CERT:-true}"
case "$P" in sftp) URL="sftp://$FTP_HOST:${FTP_PORT:-22}"; TLS="";; ftps) URL="ftp://$FTP_HOST:${FTP_PORT:-21}"; TLS="set ftp:ssl-force true; set ftp:ssl-protect-data true;";; ftp) URL="ftp://$FTP_HOST:${FTP_PORT:-21}"; TLS="set ftp:ssl-allow no;";; *) echo "FTP_PROTOCOL must be ftps, sftp or ftp"; exit 1;; esac
[ "$VERIFY" = "false" ] && VFY=no || VFY=yes
[[ "$DIR" =~ ^[A-Za-z0-9._/~-]*$ ]] || { echo "FTP_DIR has unsupported characters"; exit 1; }
BASE="set cmd:fail-exit true; set net:max-retries 3; set net:timeout 30; set net:reconnect-interval-base 3; set ssl:verify-certificate $VFY; $TLS"
lf() { lftp -u "$FTP_USER,$FTP_PASSWORD" -e "$BASE $1; bye" "$URL"; }

NEW_HASH="$(cat "$SRC/mziki/vendor/.lockhash")"
OLD_HASH="$(lftp -u "$FTP_USER,$FTP_PASSWORD" -e "$BASE cat $DIR/mziki/vendor/.lockhash; bye" "$URL" 2>/dev/null | tr -d '[:space:]' || true)"

lf "mkdir -p $DIR/mziki; mkdir -p $DIR/public_html"
if [ "$NEW_HASH" != "$OLD_HASH" ]; then
  echo "Uploading vendor/ (libraries changed)"
  lf "mirror -R --parallel=6 --verbose=0 $SRC/mziki/vendor $DIR/mziki/vendor"
else
  echo "vendor/ unchanged, skipped"
fi
echo "Uploading application code"
lf "mirror -R --parallel=4 --verbose=0 --exclude-glob vendor/ --exclude-glob RELEASE $SRC/mziki $DIR/mziki"
echo "Uploading public files"
lf "mirror -R --parallel=4 --verbose=0 $SRC/public_html $DIR/public_html"
lf "put -O $DIR/mziki $SRC/mziki/RELEASE"
echo "Uploaded release $(head -1 "$SRC/mziki/RELEASE"). The first web request now updates the database."
