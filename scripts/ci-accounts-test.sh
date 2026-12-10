#!/usr/bin/env bash
# Integration checks for profile, user management, online tracking and the approval workflow.
# Needs a running, seeded site:   BASE=http://127.0.0.1:8080 ADMIN_EMAIL=... ADMIN_PASSWORD=... bash scripts/ci-accounts-test.sh
# The site's login limits (8 per minute per IP) must be raised for this test: set auth.loginPerMinute and auth.accountAttempts in .env.
# Set SKIP_SLOW=1 to skip the 65-second wait that proves other devices are signed out after a password change.
set -uo pipefail
B="${BASE:-http://127.0.0.1:8080}"; AE="${ADMIN_EMAIL:-admin@example.org}"; AP="${ADMIN_PASSWORD:-Ci-Admin-12345}"
W="$(mktemp -d)"; FAIL=0; RUN="$(date +%s)"; CODE=0
ok()  { echo "  ok   $1"; }
bad() { echo "  FAIL $1"; FAIL=$((FAIL + 1)); }
eq()  { [ "$2" = "$3" ] && ok "$1" || bad "$1 (got '$2', expected '$3')"; }
has() { grep -q -- "$3" "$2" && ok "$1" || bad "$1 (missing '$3')"; }
hasnt() { grep -q -- "$3" "$2" && bad "$1 (unexpected '$3')" || ok "$1"; }
tok()  { curl -s -b "$1" -c "$1" "$B${2:-/login}" | grep -o 'name="csrf-hash" content="[^"]*"' | head -1 | sed 's/.*content="//;s/"//'; }
# post JAR PATH [curl args]  -> sets CODE and writes the body to $W/body (AJAX style, like the site's JavaScript)
post() { local J="$1" U="$2"; shift 2; local T; T="$(tok "$J" "${PAGE:-/login}")"
  CODE="$(curl -s -X POST -o "$W/body" -w '%{http_code}' -b "$J" -c "$J" -H 'X-Requested-With: XMLHttpRequest' -H "X-CSRF-TOKEN: $T" "$@" "$B$U")"; }
get()  { CODE="$(curl -s -o "${3:-$W/page}" -w '%{http_code}' -b "$1" -c "$1" "$B$2")"; }
login() { rm -f "$1"; PAGE=/login post "$1" /login -d "email=$2" -d "password=$3"; }
jqb()  { jq -r "$1" "$W/body" 2>/dev/null; }
# Id of the user with this email: read it from that user's table row (the "online now" strip above the table has other links).
uid_of() { get "$A" "/admin/users?q=$(printf '%s' "$1" | sed 's/@/%40/g')"; tr '\n' ' ' < "$W/page" | sed 's/<tr>/\n<tr>/g' | sed '1d' | grep -F "$1" | grep -o 'admin/users/[0-9a-f-]\{36\}/edit' | head -1 | cut -d/ -f3; }

# Submission id of the song with this exact title (found in that song's table row; the list order is not reliable on MySQL, whose timestamps have one-second resolution).
sub_id() { get "$A" "/admin/submissions?q=$(printf '%s' "$1" | sed 's/ /+/g')"; tr '\n' ' ' < "$W/page" | sed 's/<tr>/\n<tr>/g' | sed '1d' | grep -F "<b>$1</b>" | grep -o 'admin/submissions/[0-9a-f-]\{36\}"' | head -1 | grep -o '[0-9a-f-]\{36\}'; }
A="$W/admin.jar"; T="$W/tess.jar"; T2="$W/tess2.jar"; T3="$W/tess3.jar"; C="$W/cole.jar"; D="$W/adm.jar"
TE="tess.$RUN@example.org"; TE2="tess.new.$RUN@example.org"; CE="cole.$RUN@example.org"; DE="deb.$RUN@example.org"; IE="invitee.$RUN@example.org"
TP='Tess-Pass-12345'; TP2='Tess-Newer-67890'

echo "== Super Admin"
login "$A" "$AE" "$AP"; eq "admin login" "$CODE" 200
for p in /admin /admin/users /admin/users/new /admin/users/online /admin/submissions /admin/settings /admin/system /profile; do get "$A" "$p"; eq "GET $p" "$CODE" 200; done
PAGE=/admin/users/new post "$A" /admin/users -d "name=Tess Writer" -d "email=$TE" -d "password=$TP" -d "status=active" -d "verified=1" -d "roles[]=contributor"; eq "create user with password" "$CODE" 200
PAGE=/admin/users/new post "$A" /admin/users -d "name=Tess Again" -d "email=$TE" -d "password=$TP" -d "status=active"; eq "duplicate email rejected" "$CODE" 422; eq "duplicate email message" "$(jqb '.errors.email // empty' | head -c 4)" "This"
PAGE=/admin/users/new post "$A" /admin/users -d "name=Invitee" -d "email=$IE" -d "status=active"; eq "create user without password (emails a link)" "$CODE" 200
PAGE=/admin/users/new post "$A" /admin/users -d "name=Weak" -d "email=weak.$RUN@example.org" -d "password=short" -d "status=active"; eq "weak password rejected" "$CODE" 422

echo "== Profile (as the new user)"
login "$T" "$TE" "$TP"; eq "user login" "$CODE" 200; login "$T2" "$TE" "$TP"; eq "second device login" "$CODE" 200
get "$T" /profile; eq "GET /profile" "$CODE" 200; has "profile shows email" "$W/page" "$TE"
PAGE=/profile post "$T" /profile -d "name=Tess Updated" -d "phone=+254 712 345 678" -d "bio=I write hymns."; eq "update details" "$CODE" 200
get "$T" /profile; has "name saved" "$W/page" "Tess Updated"; has "phone saved" "$W/page" "712 345 678"
PAGE=/profile post "$T" /profile -d "name=Tess Updated" -d "phone=call me maybe"; eq "bad phone rejected" "$CODE" 422; eq "bad phone error field" "$(jqb '.errors.phone // empty' | head -c 1 | wc -c | tr -d ' ')" 1
PAGE=/profile post "$T" /profile -d "name=X"; eq "short name rejected" "$CODE" 422

echo "== Profile photo"
php -r '$i=imagecreatetruecolor(640,360); imagefill($i,0,0,imagecolorallocate($i,20,120,210)); imagepng($i,$argv[1]);' "$W/p.png"
printf '<?php echo 1;' > "$W/evil.png"; printf 'plain text' > "$W/t.txt"
PAGE=/profile post "$T" /profile/avatar -F "avatar=@$W/p.png"; eq "upload photo" "$CODE" 200; URL="$(jqb '.url')"
curl -s -b "$T" -o "$W/av.bin" -D "$W/av.h" "$URL"; grep -qi "content-type: image/jpeg" "$W/av.h" && ok "photo served as JPEG" || bad "photo served as JPEG"; eq "photo is 256x256" "$(php -r '$s=getimagesize($argv[1]);echo $s[0],"x",$s[1];' "$W/av.bin")" "256x256"
PAGE=/profile post "$T" /profile/avatar -F "avatar=@$W/evil.png"; eq "PHP file named .png rejected" "$CODE" 422
PAGE=/profile post "$T" /profile/avatar -F "avatar=@$W/t.txt"; eq "text file rejected" "$CODE" 422
get "$W/none.jar" "/avatar/$(printf '%s' "$URL" | grep -o '[0-9a-f-]\{36\}')"; eq "photo needs sign-in" "$CODE" 302
PAGE=/profile post "$T" /profile/avatar/remove; eq "remove photo" "$CODE" 200; get "$T" "$(printf '%s' "$URL" | sed "s#$B##;s#?v=.*##")"; eq "photo gone" "$CODE" 404

echo "== Online users"
get "$T" /profile >/dev/null; get "$A" /admin/users/online "$W/online.json"; jq -e --arg e "$TE" '.users[] | select(.email==$e)' "$W/online.json" >/dev/null && ok "user appears as online" || bad "user appears as online"
eq "online count is a number >= 2" "$(jq '.count >= 2' "$W/online.json")" true
get "$A" "/admin/users?show=online"; has "filter 'Online now' lists the user" "$W/page" "$TE"
get "$A" /admin; has "dashboard has online card" "$W/page" "Users online now"
get "$T" /admin/users/online; eq "normal user cannot read online list" "$CODE" 403

echo "== Email and password (own account)"
PAGE=/profile post "$T" /profile/email -d "email=$TE2" -d "current_password=wrong"; eq "email change needs the right password" "$CODE" 422
PAGE=/profile post "$T" /profile/email -d "email=$AE" -d "current_password=$TP"; eq "email already used rejected" "$CODE" 422
PAGE=/profile post "$T" /profile/password -d "current_password=wrong" -d "password=$TP2" -d "password_confirm=$TP2"; eq "password change needs current password" "$CODE" 422
PAGE=/profile post "$T" /profile/password -d "current_password=$TP" -d "password=weakpass" -d "password_confirm=weakpass"; eq "weak new password rejected" "$CODE" 422
PAGE=/profile post "$T" /profile/password -d "current_password=$TP" -d "password=$TP" -d "password_confirm=$TP"; eq "same password rejected" "$CODE" 422
PAGE=/profile post "$T" /profile/password -d "current_password=$TP" -d "password=$TP2" -d "password_confirm=$TP2"; eq "password changed" "$CODE" 200; PWAT="$(date +%s)"
login "$T3" "$TE" "$TP"; eq "old password no longer works" "$CODE" 401; login "$T3" "$TE" "$TP2"; eq "new password works" "$CODE" 200
get "$T" /profile; eq "this device stays signed in" "$CODE" 200
get "$T3" /profile >/dev/null; PAGE=/profile post "$T3" /logout; get "$A" /admin/users/online "$W/online.json"
jq -e --arg e "$TE" '.users[] | select(.email==$e)' "$W/online.json" >/dev/null && bad "logout removes user from online list" || ok "logout removes user from online list"

echo "== Super Admin manages the user"
TID="$(uid_of "$TE")"; [ -n "$TID" ] && ok "found user id" || bad "found user id"
get "$A" "/admin/users/$TID/edit"; eq "edit page" "$CODE" 200; has "edit page shows reset action" "$W/page" "Send password reset link"
PAGE="/admin/users/$TID/edit" post "$A" "/admin/users/$TID" -d "name=Tess Writer" -d "email=$TE2" -d "phone=+254 700 000 001" -d "status=suspended" -d "roles[]=contributor"; eq "suspend + change email" "$CODE" 200
login "$W/s.jar" "$TE2" "$TP2"; eq "suspended user cannot sign in" "$CODE" 403
PAGE="/admin/users/$TID/edit" post "$A" "/admin/users/$TID" -d "name=Tess Writer" -d "email=$TE2" -d "phone=+254 700 000 001" -d "status=active" -d "roles[]=contributor"; eq "reactivate" "$CODE" 200
login "$W/s.jar" "$TE2" "$TP2"; eq "can sign in with the new email" "$CODE" 200
PAGE="/admin/users/$TID/edit" post "$A" "/admin/users/$TID/reset-link"; eq "send reset link" "$CODE" 200
PAGE="/admin/users/$TID/edit" post "$A" "/admin/users/$TID/resend-verification"; eq "resend verification (email was changed, so unverified)" "$CODE" 200
PAGE="/admin/users/$TID/edit" post "$A" "/admin/users/$TID/password" -d "password=short"; eq "set password: weak rejected" "$CODE" 422
PAGE="/admin/users/$TID/edit" post "$A" "/admin/users/$TID/password" -d "password=Admin-Set-24680"; eq "set password" "$CODE" 200
login "$W/s.jar" "$TE2" "Admin-Set-24680"; eq "sign in with admin-set password" "$CODE" 200
PAGE="/admin/users/$TID/edit" post "$A" "/admin/users/$TID/force-logout"; eq "force logout" "$CODE" 200
AID="$(uid_of "$AE")"
PAGE="/admin/users/$AID/edit" post "$A" "/admin/users/$AID/force-logout"; eq "cannot force-logout yourself here" "$CODE" 422
PAGE="/admin/users/$AID/edit" post "$A" "/admin/users/$AID/delete"; eq "cannot delete yourself" "$CODE" 422
PAGE="/admin/users/$AID/edit" post "$A" "/admin/users/$AID" -d "name=Super Admin" -d "status=suspended"; eq "cannot suspend yourself" "$CODE" 422
get "$A" "/admin/users?status=suspended"; eq "status filter" "$CODE" 200; get "$A" "/admin/users?show=unverified&q=nobody-here"; has "empty result message" "$W/page" "No users match"

echo "== An Administrator is limited"
PAGE=/admin/users/new post "$A" /admin/users -d "name=Deb Admin" -d "email=$DE" -d "password=Deb-Pass-12345" -d "status=active" -d "verified=1" -d "roles[]=administrator"; eq "create administrator" "$CODE" 200
login "$D" "$DE" "Deb-Pass-12345"; eq "administrator login" "$CODE" 200
PAGE=/admin/users/new post "$D" /admin/users -d "name=Sneaky" -d "email=sneaky.$RUN@example.org" -d "password=Sneaky-12345" -d "status=active" -d "roles[]=super_admin"; eq "administrator creates a user" "$CODE" 200
SID="$(uid_of "sneaky.$RUN@example.org")"; get "$A" "/admin/users?role=super_admin&q=sneaky.$RUN"; has "cannot grant Super Admin (no such Super Admin exists)" "$W/page" "No users match"
get "$A" "/admin/users?q=sneaky.$RUN"; has "the user was created with a lower role" "$W/page" "<b>Sneaky</b>"
get "$D" "/admin/users/$AID/edit"; eq "cannot open a Super Admin" "$CODE" 404
PAGE=/admin/users post "$D" "/admin/users/$AID" -d "name=Hacked" -d "status=active"; eq "cannot change a Super Admin" "$CODE" 403
PAGE=/admin/users post "$D" "/admin/users/$SID/password" -d "password=Another-12345"; eq "cannot set passwords (Super Admin only)" "$CODE" 403
get "$D" /admin/system; eq "administrator cannot open System Settings" "$CODE" 403
get "$D" /admin/submissions; eq "administrator can open approvals" "$CODE" 200

echo "== Upload and approval workflow"
PAGE=/admin/users/new post "$A" /admin/users -d "name=Cole Writer" -d "email=$CE" -d "password=Cole-Pass-12345" -d "status=active" -d "verified=1" -d "roles[]=contributor"; eq "create contributor" "$CODE" 200
login "$C" "$CE" "Cole-Pass-12345"; get "$C" /upload; eq "upload page" "$CODE" 200
CAT="$(grep -o '<option value="[0-9a-f-]\{36\}"' "$W/page" | head -1 | grep -o '[0-9a-f-]\{36\}')"; [ -n "$CAT" ] && ok "found a category" || bad "found a category"
for n in 1 2 3; do PAGE=/upload post "$C" /upload -d "action=submit" -d "title=Approval Song $RUN-$n" -d "composer=Test Composer" -d "language=English" -d "category_id=$CAT" -d "authorized=1" --data-urlencode "lyrics=Verse one: we sing together
Chorus: la la la, la la la"; eq "contributor submits song $n" "$CODE" 200; done
get "$A" "/admin/submissions?q=Approval+Song+$RUN"; has "pending list shows the songs" "$W/page" "Approval Song $RUN-1"; has "bulk bar is shown" "$W/page" "Approve selected"
IDS=("$(sub_id "Approval Song $RUN-1")" "$(sub_id "Approval Song $RUN-2")" "$(sub_id "Approval Song $RUN-3")"); N=0; for i in 0 1 2; do [ -n "${IDS[$i]}" ] && N=$((N + 1)); done; eq "found 3 pending submissions" "$N" 3
[ "$N" = 3 ] || { echo "cannot continue without three pending submissions"; echo "$((FAIL)) CHECK(S) FAILED"; exit 1; }
get "$A" "/admin/uploads?q=Approval+Song+$RUN"; eq "uploads page" "$CODE" 200; has "uploads lists the contributor's song" "$W/page" "Approval Song $RUN-1"; has "uploads shows the uploader" "$W/page" "$CE"; has "pending upload has a Review button" "$W/page" "Review</a>"
get "$A" "/admin/uploads?by=contributors&status=pending&q=Approval+Song+$RUN"; has "filter: contributors + pending" "$W/page" "Approval Song $RUN-2"
get "$A" "/admin/uploads?by=staff&q=Approval+Song+$RUN"; hasnt "filter: staff-added hides contributor songs" "$W/page" "Approval Song $RUN-2"
get "$C" /admin/uploads; eq "contributor cannot open uploads" "$CODE" 403
PAGE=/admin/submissions post "$A" /admin/submissions/bulk -d "decision=approve"; eq "bulk with nothing selected is rejected" "$CODE" 422
PAGE=/admin/submissions post "$A" /admin/submissions/bulk -d "decision=reject" -d "ids[]=${IDS[0]}" -d "notes=no"; eq "bulk reject needs a real note" "$CODE" 422
PAGE=/admin/submissions post "$A" /admin/submissions/bulk -d "decision=approve" -d "ids[]=${IDS[0]}" -d "ids[]=${IDS[1]}"; eq "bulk approve two" "$CODE" 200; has "bulk approve message" "$W/body" "2 submissions approved"
PAGE=/admin/submissions post "$A" /admin/submissions/bulk -d "decision=reject" -d "ids[]=${IDS[2]}" -d "notes=Please add the chords and fix the title."; eq "bulk send back" "$CODE" 200
PAGE=/admin/submissions post "$A" /admin/submissions/bulk -d "decision=approve" -d "ids[]=${IDS[0]}"; eq "already-reviewed is not approved twice" "$CODE" 400
PAGE=/admin/submissions post "$D" /admin/submissions/bulk -d "decision=approve" -d "ids[]=bogus"; eq "invalid ids rejected" "$CODE" 422
PAGE=/admin/submissions post "$C" /admin/submissions/bulk -d "decision=approve" -d "ids[]=${IDS[2]}"; eq "contributor cannot approve" "$CODE" 403
get "$A" "/admin/submissions?status=approved&q=Approval+Song+$RUN"; has "approved tab lists them" "$W/page" "Approval Song $RUN-2"
get "$A" "/admin/submissions?status=rejected&q=Approval+Song+$RUN"; has "rejected tab lists the third" "$W/page" "Approval Song $RUN-3"
get "$W/anon.jar" "/music?q=Approval+Song+$RUN-1"; has "approved song is public" "$W/page" "Approval Song $RUN-1"; hasnt "rejected song is not public" "$W/page" "Approval Song $RUN-3"
get "$C" /my-uploads; has "contributor sees the reviewer note" "$W/page" "add the chords"

echo "== Custom roles and menu access"
RN="Moderator $RUN"; RS="moderator_$RUN"
PAGE=/admin/roles post "$A" /admin/roles/new -d "name=$RN"; eq "create custom role" "$CODE" 200
PAGE=/admin/roles post "$A" /admin/roles/new -d "name=$RN"; eq "duplicate role name rejected" "$CODE" 422
PAGE=/admin/roles post "$A" /admin/roles/new -d "name=Super Admin"; eq "built-in role name rejected" "$CODE" 422
PAGE=/admin/roles post "$D" /admin/roles/new -d "name=Sneaky Role"; eq "administrator cannot manage roles" "$CODE" 403
get "$A" /admin/roles; has "roles page lists the new role" "$W/page" "$RN"; has "permissions show the menu they open" "$W/page" "Menu: Manage Music, Lyrics"
RID="$(tr '\n' ' ' < "$W/page" | grep -o "admin/roles/[0-9a-f-]\{36\}/delete\"[^>]*data-confirm=\"Delete the role Moderator&#x20;$RUN" | head -1 | grep -o '[0-9a-f-]\{36\}')"; [ -n "$RID" ] && ok "custom role has a delete button" || bad "custom role has a delete button"
# a user with the custom role sees only the menu items the role unlocks
ME="mod.$RUN@example.org"
PAGE=/admin/users/new post "$A" /admin/users -d "name=Mo Derator" -d "email=$ME" -d "password=Mod-Pass-12345" -d "status=active" -d "verified=1" -d "roles[]=$RS"; eq "assign custom role to a new user" "$CODE" 200
MOD="$W/mod.jar"; login "$MOD" "$ME" "Mod-Pass-12345"; get "$MOD" /admin/reports; eq "no access before the permission is granted" "$CODE" 403
PAGE=/admin/roles post "$A" /admin/roles -d "shown[]=$RS" -d "perms[$RS][]=reports.view"; eq "grant reports.view" "$CODE" 200
echo "== Built-in Editor keeps its access"
EE="editor.$RUN@example.org"; ED="$W/editor.jar"
PAGE=/admin/users/new post "$A" /admin/users -d "name=Ed Itor" -d "email=$EE" -d "password=Edit-Pass-12345" -d "status=active" -d "verified=1" -d "roles[]=editor"; eq "create editor" "$CODE" 200
login "$ED" "$EE" "Edit-Pass-12345"
for p in /admin /admin/music /admin/uploads /admin/submissions /admin/categories /admin/documents; do get "$ED" "$p"; eq "editor opens $p" "$CODE" 200; done
for p in /admin/users /admin/roles /admin/system /admin/settings; do get "$ED" "$p"; eq "editor blocked from $p" "$CODE" 403; done

echo "== Super Admin sees and opens everything"
get "$A" /admin; MENU="$W/menu"; cp "$W/page" "$MENU"
for p in admin/uploads admin/music admin/lyrics admin/documents admin/submissions admin/featured admin/categories admin/catalog/genres admin/catalog/artists admin/catalog/composers admin/downloads admin/reports admin/donations admin/logs admin/users admin/roles admin/pages admin/settings admin/system upload my-uploads profile; do
  has "menu links to $p" "$MENU" "/$p\""; get "$A" "/$p"; eq "super admin opens /$p" "$CODE" 200
done
get "$ED" /admin; has "editor menu has My account" "$W/page" "/my-uploads"; hasnt "editor menu hides System Settings" "$W/page" "/admin/system\""

echo "== Reaching the admin panel"
AJ="$W/adm2.jar"; login "$AJ" "$ADMIN_EMAIL" "$ADMIN_PASSWORD"; eq "super admin login" "$CODE" 200; eq "login sends Super Admin to /admin" "$(jqb .redirect)" "/admin"
get "$AJ" /; has "public menu has an Admin button for Super Admin" "$W/page" "/admin\""
login "$W/ed2.jar" "$EE" "Edit-Pass-12345"; eq "login sends Editor to /admin" "$(jqb .redirect)" "/admin"
login "$W/co2.jar" "$CE" "Cole-Pass-12345"; eq "login keeps a contributor on the site" "$(jqb .redirect)" "/"
get "$W/co2.jar" /; hasnt "public menu hides Admin from a contributor" "$W/page" "bi-speedometer2"

if [ "${SKIP_SLOW:-0}" != "1" ]; then sleep 61; else echo "  (SKIP_SLOW set: permission changes are re-read once a minute, so the checks below may lag)"; fi
get "$MOD" /admin; eq "custom role can open the dashboard" "$CODE" 200
get "$MOD" /admin/uploads; eq "custom role without music.edit cannot open uploads" "$CODE" 403
get "$MOD" /admin/reports; eq "reports open after the grant" "$CODE" 200; has "menu shows Reports" "$W/page" "Reports"
get "$MOD" /admin/users; eq "other menus stay closed" "$CODE" 403
get "$A" /admin/users; has "role filter includes the custom role" "$W/page" "$RS"
[ -n "$RID" ] && { PAGE=/admin/roles post "$A" "/admin/roles/$RID/delete"; eq "role with members cannot be deleted" "$CODE" 409; }
BID="$(uid_of "$ME")"; PAGE=/admin/users post "$A" "/admin/users/$BID/delete"; eq "remove the user" "$CODE" 200
[ -n "$RID" ] && { PAGE=/admin/roles post "$A" "/admin/roles/$RID/delete"; eq "empty custom role can be deleted" "$CODE" 200; }

if [ "${SKIP_SLOW:-0}" != "1" ]; then
  echo "== Other devices are signed out after a password change"
  WAIT=$((PWAT + 65 - $(date +%s))); [ "$WAIT" -gt 0 ] && { echo "  (waiting ${WAIT}s: sessions are re-checked once a minute)"; sleep "$WAIT"; }
  get "$T2" /profile; eq "the old device is sent to the login page" "$CODE" 302
fi

echo
if [ "$FAIL" -eq 0 ]; then echo "ALL CHECKS PASSED"; else echo "$FAIL CHECK(S) FAILED"; fi
rm -rf "$W"; exit "$FAIL"
