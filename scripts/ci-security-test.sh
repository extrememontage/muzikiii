#!/usr/bin/env bash
# Security probes against a running, seeded site (privilege escalation, CSRF, injection, XSS, exposure, enumeration).
#   BASE=http://127.0.0.1:8080 ADMIN_EMAIL=... ADMIN_PASSWORD=... bash scripts/ci-security-test.sh
# Raise auth.loginPerMinute and auth.accountAttempts in .env for the run (many sign-ins from one address).
set -uo pipefail
B="${BASE:-http://127.0.0.1:8080}"; AE="${ADMIN_EMAIL:-admin@example.org}"; AP="${ADMIN_PASSWORD:-Ci-Admin-12345}"
W="$(mktemp -d)"; FAIL=0; RUN="$(date +%s)"; CODE=0
ok()  { echo "  ok   $1"; }
bad() { echo "  FAIL $1"; FAIL=$((FAIL + 1)); }
eq()  { [ "$2" = "$3" ] && ok "$1" || bad "$1 (got '$2', expected '$3')"; }
ne()  { [ "$2" != "$3" ] && ok "$1" || bad "$1 (got '$2')"; }
has() { grep -q -- "$3" "$2" && ok "$1" || bad "$1 (missing '$3')"; }
hasnt() { grep -q -- "$3" "$2" && bad "$1 (unexpected '$3')" || ok "$1"; }
tok()  { curl -s -b "$1" -c "$1" "$B${2:-/login}" | grep -o 'name="csrf-hash" content="[^"]*"' | head -1 | sed 's/.*content="//;s/"//'; }
post() { local J="$1" U="$2"; shift 2; local T; T="$(tok "$J" "${PAGE:-/login}")"
  CODE="$(curl -s -X POST -o "$W/body" -w '%{http_code}' -b "$J" -c "$J" -H 'X-Requested-With: XMLHttpRequest' -H "X-CSRF-TOKEN: $T" "$@" "$B$U")"; }
get()  { CODE="$(curl -s -o "${3:-$W/page}" -w '%{http_code}' -b "$1" -c "$1" "$B$2")"; }
login() { rm -f "$1"; PAGE=/login post "$1" /login -d "email=$2" -d "password=$3"; }
jqb()  { jq -r "$1" "$W/body" 2>/dev/null; }
uid_of() { get "$A" "/admin/users?q=$(printf '%s' "$1" | sed 's/@/%40/g')"; tr '\n' ' ' < "$W/page" | sed 's/<tr>/\n<tr>/g' | sed '1d' | grep -F "$1" | grep -o 'admin/users/[0-9a-f-]\{36\}/edit' | head -1 | cut -d/ -f3; }
A="$W/a.jar"; D="$W/d.jar"; C="$W/c.jar"; C2="$W/c2.jar"; X="$W/x.jar"; V="$W/v.jar"
DE="adm.$RUN@example.org"; CE="con.$RUN@example.org"; C2E="con2.$RUN@example.org"; XE="xss.$RUN@example.org"; VE="vip.$RUN@example.org"; PW='Sec-Pass-12345'

echo "== Setup"
login "$A" "$AE" "$AP"; eq "admin login" "$CODE" 200
mk() { PAGE=/admin/users/new post "$A" /admin/users -d "name=$1" -d "email=$2" -d "password=$PW" -d "status=active" -d "verified=1" "${@:3}"; eq "create $2" "$CODE" 200; }
mk "Dee Admin" "$DE" -d "roles[]=administrator"; mk "Con One" "$CE" -d "roles[]=contributor"; mk "Con Two" "$C2E" -d "roles[]=contributor"
mk '"><img src=x onerror=alert(1)>' "$XE" -d "roles[]=contributor"
login "$D" "$DE" "$PW"; login "$C" "$CE" "$PW"; login "$C2" "$C2E" "$PW"

echo "== Anonymous visitors"
for p in /admin /admin/users /admin/roles /admin/system /admin/uploads /profile /my-uploads /upload /admin/users/online; do
  CODE="$(curl -s -o /dev/null -w '%{http_code}' "$B$p")"; case "$CODE" in 302|401|403) ok "anonymous blocked from $p ($CODE)";; *) bad "anonymous blocked from $p (got $CODE)";; esac; done
CODE="$(curl -s -o /dev/null -w '%{http_code}' "$B/avatar/00000000-0000-4000-8000-000000000000")"; case "$CODE" in 302|401|403) ok "avatars need sign-in ($CODE)";; *) bad "avatars need sign-in (got $CODE)";; esac

echo "== CSRF"
CODE="$(curl -s -o /dev/null -w '%{http_code}' -X POST -b "$A" -d "name=x&email=csrf@example.org&password=Aaaaaaaaaa1&status=active" "$B/admin/users")"; ne "POST without a token is not accepted" "$CODE" 200
CODE="$(curl -s -o /dev/null -w '%{http_code}' -X POST -b "$A" -H 'X-CSRF-TOKEN: forged' -d "name=x" "$B/profile")"; ne "POST with a forged token is not accepted" "$CODE" 200
CODE="$(curl -s -o /dev/null -w '%{http_code}' "$B/admin/users/00000000-0000-4000-8000-000000000000/delete" -b "$A")"; ne "state-changing route does not answer GET with success" "$CODE" 200

echo "== Privilege escalation"
for p in /admin/users /admin/uploads /admin/submissions /admin/system /admin/roles /admin/settings; do get "$C" "$p"; eq "contributor blocked from $p" "$CODE" 403; done
get "$D" /admin/roles; eq "administrator cannot open Roles & Permissions" "$CODE" 403
PAGE=/admin/roles post "$D" /admin/roles -d "shown[]=administrator" -d "perms[administrator][]=roles.manage"; eq "administrator cannot change permissions" "$CODE" 403
get "$D" /admin/system; eq "administrator cannot open System Settings" "$CODE" 403
CID="$(PAGE=/profile; get "$A" /admin/users >/dev/null; true)"
# a contributor trying to promote themselves through their own profile form
PAGE=/profile post "$C" /profile -d "name=Con One" -d "roles[]=super_admin" -d "status=active" -d "email_verified_at=2020-01-01" -d "permissions[]=roles.manage"
get "$C" /admin; eq "profile form ignores extra role fields" "$CODE" 403
# a role holding a permission the administrator lacks (roles.manage) is out of the administrator's reach
PAGE=/admin/roles post "$A" /admin/roles/new -d "name=Powerful $RUN"; eq "super admin creates a powerful role" "$CODE" 200
PS="powerful_$RUN"; PAGE=/admin/roles post "$A" /admin/roles -d "shown[]=$PS" -d "perms[$PS][]=roles.manage" -d "perms[$PS][]=settings.manage" -d "perms[$PS][]=logs.view"
PAGE=/admin/roles post "$A" /admin/roles/new -d "name=Weak $RUN"; WS="weak_$RUN"; PAGE=/admin/roles post "$A" /admin/roles -d "shown[]=$WS" -d "perms[$WS][]=reports.view"
sleep 1
login "$D" "$DE" "$PW"
get "$D" /admin/users/new; has "administrator may assign a weaker custom role" "$W/page" "value=\"$WS\""; has "powerful role is shown but locked" "$W/page" "value=\"$PS\" id=\"r$PS\"[^>]*disabled"
PAGE=/admin/users/new post "$D" /admin/users -d "name=Vip User" -d "email=$VE" -d "password=$PW" -d "status=active" -d "verified=1" -d "roles[]=administrator" -d "roles[]=super_admin"; eq "create user (admin tries to add admin + super_admin)" "$CODE" 200
VID="$(uid_of "$VE")"; get "$A" "/admin/users/$VID/edit"; hasnt "super_admin not granted by an administrator" "$W/page" 'id="rsuper_admin" checked'; hasnt "administrator role not granted by an administrator" "$W/page" 'id="radministrator" checked'
PAGE=/admin/users/new post "$A" /admin/users -d "name=Pow Er" -d "email=pow.$RUN@example.org" -d "password=$PW" -d "status=active" -d "verified=1" -d "roles[]=$PS"; eq "super admin creates a user with the powerful role" "$CODE" 200
POWID="$(uid_of "pow.$RUN@example.org")"
get "$D" "/admin/users/$POWID/edit"; ne "administrator cannot open a user with a stronger role" "$CODE" 200
PAGE=/admin/users post "$D" "/admin/users/$POWID" -d "name=Hacked" -d "status=suspended"; ne "administrator cannot change a user with a stronger role" "$CODE" 200
PAGE=/admin/users post "$D" "/admin/users/$POWID/delete"; ne "administrator cannot delete a user with a stronger role" "$CODE" 200
PAGE=/admin/users post "$D" "/admin/users/$POWID/force-logout"; ne "administrator cannot sign out a stronger user" "$CODE" 200
PAGE=/admin/users post "$D" "/admin/users/$POWID/password" -d "password=Hacked-12345"; ne "administrator cannot set anyone's password" "$CODE" 200

echo "== Other people's data (IDOR)"
get "$C" /upload; CAT="$(grep -o '<option value="[0-9a-f-]\{36\}"' "$W/page" | head -1 | grep -o '[0-9a-f-]\{36\}')"
PAGE=/upload post "$C" /upload -d "action=draft" -d "title=Private Draft $RUN" -d "composer=Test" -d "language=English" -d "category_id=$CAT" --data-urlencode "lyrics=This draft belongs to contributor one only."; ne "contributor one saves a draft (needs 200 or 302)" "$CODE" 500
get "$C" /my-uploads; MID="$(tr '\n' ' ' < "$W/page" | grep -o 'upload/[0-9a-f-]\{36\}/edit' | head -1 | cut -d/ -f2)"
if [ -n "$MID" ]; then
  get "$C" "/upload/$MID/edit"; eq "owner opens own draft" "$CODE" 200
  get "$C2" "/upload/$MID/edit"; eq "another contributor cannot open it" "$CODE" 404
  PAGE=/my-uploads post "$C2" "/upload/$MID/delete"; eq "another contributor cannot delete it" "$CODE" 404
  PAGE=/my-uploads post "$C2" "/upload/$MID/submit" -d "authorized=1"; eq "another contributor cannot submit it" "$CODE" 404
else bad "could not find the draft to test ownership"; fi

echo "== Injection and script"
for q in "' OR 1=1 --" "\" OR \"1\"=\"1" "%'; DROP TABLE users; --" "\\\\" "%00"; do
  for p in "/admin/users?q=" "/admin/uploads?q=" "/admin/submissions?q=" "/music?q="; do CODE="$(curl -s -o /dev/null -w '%{http_code}' -b "$A" -G --data-urlencode "q=$q" "$B$p")"; [ "$CODE" = "200" ] || [ "$CODE" = "404" ] || bad "search $p with [$q] gave $CODE"; done; done; ok "search boxes survive SQL metacharacters"
get "$A" "/admin/users?role=%27%20OR%201=1--"; eq "role filter with SQL text is safe" "$CODE" 200
get "$A" "/admin/users?q=$XE"; hasnt "script in a user's name is escaped on the Users page" "$W/page" '<img src=x onerror'
has "…and shown as text" "$W/page" 'onerror=alert(1)'
get "$A" /admin; hasnt "script in a name is escaped on the dashboard" "$W/page" '<img src=x onerror'
get "$A" /admin/users; get "$A" "/admin/users?show=online"; hasnt "script in a name is escaped in the online strip" "$W/page" '<img src=x onerror'

echo "== Sign-in behaviour"
rm -f "$X"; PAGE=/login post "$X" /login -d "email=nobody.$RUN@example.org" -d "password=whatever-123"; M1="$(jqb .message)"; C1="$CODE"
rm -f "$X"; PAGE=/login post "$X" /login -d "email=$CE" -d "password=wrong-password-1"; M2="$(jqb .message)"; C2c="$CODE"
eq "unknown email and wrong password look the same (status)" "$C1" "$C2c"; eq "…and (message)" "$M1" "$M2"
PAGE=/forgot-password post "$X" /forgot-password -d "email=nobody.$RUN@example.org"; M3="$(jqb .message)"; K3="$CODE"
PAGE=/forgot-password post "$X" /forgot-password -d "email=$CE"; M4="$(jqb .message)"; K4="$CODE"
if [ "$K3" = 429 ] || [ "$K4" = 429 ]; then ok "password reset is rate limited (429), so the two answers cannot be compared on this run"; else eq "password reset does not reveal which emails exist (status)" "$K3" "$K4"; eq "…and (message)" "$M3" "$M4"; fi
get "$X" "/login?redirect=//evil.example"; eq "login page ignores redirect parameters" "$CODE" 200
rm -f "$X"; PAGE=/login post "$X" /login -d "email=$CE" -d "password=$PW" -d "redirect=//evil.example" -d "redirect_url=//evil.example"; case "$(jqb .redirect)" in *evil*) bad "login redirect follows user input";; *) ok "login redirect cannot be steered";; esac

echo "== Secrets and exposure"
PAGE=/admin/users post "$A" "/admin/users/$VID/reset-link"; hasnt "reset-link response contains no token" "$W/body" 'token='
for f in /.env /env /.git/config /composer.json /writable/logs /app/Config/Database.php /index.php/../.env /database.sqlite /phpinfo.php /spark; do CODE="$(curl -s -o "$W/o" -w '%{http_code}' --path-as-is "$B$f")"; if [ "$CODE" = "200" ] && ! grep -q "<title>.*Mziki\|<html" "$W/o"; then bad "exposed: $f ($CODE)"; else ok "not exposed: $f ($CODE)"; fi; done
get "$A" /admin/system; hasnt "System Settings never prints the database password" "$W/page" "$(grep -m1 '^database.default.password' ../../.env 2>/dev/null | sed 's/.*= *//' | grep -v '^$' || echo __none__)"
curl -s -D "$W/h" -o /dev/null "$B/login"
for h in "x-frame-options" "x-content-type-options" "content-security-policy" "referrer-policy"; do grep -qi "^$h:" "$W/h" && ok "header $h present" || bad "header $h missing"; done
SC="$(curl -s -D - -o /dev/null -c "$W/cj" "$B/login" | grep -i '^set-cookie' | tr '[:upper:]' '[:lower:]')"; echo "$SC" | grep -q httponly && ok "session cookie is HttpOnly" || bad "session cookie is not HttpOnly"
echo "$SC" | grep -q samesite && ok "session cookie has SameSite" || bad "session cookie has no SameSite"
curl -s -D - -o /dev/null "$B/login" | grep -qi '^x-powered-by' && bad "X-Powered-By leaks the PHP version" || ok "no X-Powered-By header"

echo "== Uploads"
printf '<?php system($_GET["c"]); ?>' > "$W/shell.php"; printf 'GIF89a<?php echo 1; ?>' > "$W/fake.png"
CODE="$(curl -s -o "$W/body" -w '%{http_code}' -X POST -b "$C" -c "$C" -H 'X-Requested-With: XMLHttpRequest' -H "X-CSRF-TOKEN: $(tok "$C" /profile)" -F "avatar=@$W/shell.php;type=image/png" "$B/profile/avatar")"; ne "PHP file as avatar rejected" "$CODE" 200
CODE="$(curl -s -o "$W/body" -w '%{http_code}' -X POST -b "$C" -c "$C" -H 'X-Requested-With: XMLHttpRequest' -H "X-CSRF-TOKEN: $(tok "$C" /profile)" -F "avatar=@$W/fake.png;type=image/png" "$B/profile/avatar")"; ne "fake PNG as avatar rejected" "$CODE" 200

echo
if [ "$FAIL" -eq 0 ]; then echo "ALL SECURITY CHECKS PASSED"; else echo "$FAIL SECURITY CHECK(S) FAILED"; fi
rm -rf "$W"; exit "$FAIL"
