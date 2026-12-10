#!/usr/bin/env bash
# Donation checks against a stand-in for Safaricom (scripts/mock-daraja.py): STK push request, callback, status, admin test push, Paybill/Till guide.
# The site's .env needs: mpesa.baseUrl=http://127.0.0.1:9099  mpesa.consumerKey=ci_key  mpesa.consumerSecret=ci_secret  mpesa.shortcode=174379
#   mpesa.passkey=ci_passkey  mpesa.callbackSecret=ci_callback_secret_1234567890  (and the mock running: python3 scripts/mock-daraja.py 9099 $MOCK_LOG)
#   BASE=http://127.0.0.1:8080 MOCK_LOG=/tmp/daraja.log ADMIN_EMAIL=... ADMIN_PASSWORD=... bash scripts/ci-donate-test.sh
set -uo pipefail
B="${BASE:-http://127.0.0.1:8080}"; AE="${ADMIN_EMAIL:-admin@example.org}"; AP="${ADMIN_PASSWORD:-Ci-Admin-12345}"; LOG="${MOCK_LOG:-/tmp/daraja.log}"; SECRET="${CALLBACK_SECRET:-ci_callback_secret_1234567890}"
W="$(mktemp -d)"; FAIL=0; RUN="$(date +%s)"; CODE=0
ok()  { echo "  ok   $1"; }
bad() { echo "  FAIL $1"; FAIL=$((FAIL + 1)); }
eq()  { [ "$2" = "$3" ] && ok "$1" || bad "$1 (got '$2', expected '$3')"; }
has() { grep -q -- "$3" "$2" && ok "$1" || bad "$1 (missing '$3')"; }
hasnt() { grep -q -- "$3" "$2" && bad "$1 (unexpected '$3')" || ok "$1"; }
tok()  { curl -s -b "$1" -c "$1" "$B${2:-/login}" | grep -o 'name="csrf-hash" content="[^"]*"' | head -1 | sed 's/.*content="//;s/"//'; }
post() { local J="$1" U="$2"; shift 2; local T; T="$(tok "$J" "${PAGE:-/login}")"
  CODE="$(curl -s -X POST -o "$W/body" -w '%{http_code}' -b "$J" -c "$J" -H 'X-Requested-With: XMLHttpRequest' -H "X-CSRF-TOKEN: $T" "$@" "$B$U")"; }
get()  { CODE="$(curl -s -o "${3:-$W/page}" -w '%{http_code}' -b "$1" -c "$1" "$B$2")"; }
jqb()  { jq -r "$1" "$W/body" 2>/dev/null; }
A="$W/a.jar"; G="$W/g.jar"; D="$W/d.jar"; : > "$LOG"
rm -f "$A"; PAGE=/login post "$A" /login -d "email=$AE" -d "password=$AP"; eq "admin login" "$CODE" 200

settings() { # paybill account till name
  PAGE=/admin/settings post "$A" /admin/settings -d "site_name=Mziki Library" -d "tagline=Hymns" -d "donation_amounts=200, 500, 1000" -d "allow_registration=1" -d "donations_enabled=1" \
    -d "donate_mpesa_enabled=1" -d "donate_manual_enabled=1" -d "donate_paybill=$1" -d "donate_paybill_account=$2" -d "donate_till=$3" -d "donate_business_name=$4"; }

echo "== Paybill and Till guide on the donate page"
settings "12" "" "" ""; eq "bad paybill number rejected" "$CODE" 422
settings "400200" "MZIKI" "" "Mziki Library"; eq "save a Paybill only" "$CODE" 200
get "$G" /donate; eq "donate page" "$CODE" 200; has "shows Business no." "$W/page" "Business no."; has "shows the Paybill" "$W/page" "400200"; has "shows the account" "$W/page" "MZIKI"
has "has the Pay Bill steps" "$W/page" "Lipa na M-Pesa</b>, then <b>Pay Bill"; hasnt "no Till block when none is set" "$W/page" "Buy Goods and Services"; has "has copy buttons" "$W/page" 'data-copy="400200"'
has "tells donors which name to expect" "$W/page" "Mziki Library</b>"
settings "" "" "5123456" ""; eq "save a Till only" "$CODE" 200
get "$G" /donate; has "shows Till no." "$W/page" "Till no."; has "shows the Till" "$W/page" "5123456"; has "has the Buy Goods steps" "$W/page" "Buy Goods and Services"; hasnt "no Paybill block when none is set" "$W/page" "Business no."
settings "400200" "MZIKI" "5123456" "Mziki Library"; eq "save both" "$CODE" 200
get "$G" /donate; has "both Paybill and Till shown" "$W/page" "Business no."; has "…and Till" "$W/page" "Till no."
has "STK card remains" "$W/page" "Donate Now"; has "page knows where to poll for status" "$W/page" 'data-status-url="[^"]*/donate/status"'
settings "400200" "MZIKI" "" "<script>x</script>"; eq "business name saved" "$CODE" 200; get "$G" /donate; hasnt "business name is escaped" "$W/page" "<script>x</script>"
settings "400200" "MZIKI" "5123456" "Mziki Library"

echo "== STK Push to the (mock) Safaricom"
get "$G" /donate; PAGE=/donate post "$G" /donate -d "amount=100" -d "phone=0712 345 678" -d "donor_name=Test Donor"
if [ "$CODE" = "429" ]; then ok "donation endpoint is rate limited on repeat runs (skipping the push checks)"; else
  eq "donation accepted" "$CODE" 200; REF="$(jqb .reference)"; case "$REF" in DON*) ok "got a reference ($REF)";; *) bad "got a reference ($REF)";; esac
  REQ="$(grep stkpush "$LOG" | tail -1)"
  [ -n "$REQ" ] && ok "Safaricom (mock) received an STK push" || bad "Safaricom (mock) received an STK push"
  f() { printf '%s' "$REQ" | jq -r ".body.$1"; }
  eq "amount sent" "$(f Amount)" 100; eq "phone formatted for Daraja" "$(f PartyA)" 254712345678; eq "PhoneNumber matches PartyA" "$(f PhoneNumber)" 254712345678
  eq "shortcode sent" "$(f BusinessShortCode)" 174379; eq "PartyB defaults to the shortcode" "$(f PartyB)" 174379; eq "transaction type" "$(f TransactionType)" CustomerPayBillOnline
  TS="$(f Timestamp)"; [[ "$TS" =~ ^[0-9]{14}$ ]] && ok "timestamp is YYYYMMDDHHMMSS" || bad "timestamp format ($TS)"
  eq "password = base64(shortcode+passkey+timestamp)" "$(f Password)" "$(printf '%s' "174379ci_passkey$TS" | base64 -w0)"
  case "$(f CallBackURL)" in *"/donations/callback/$SECRET") ok "callback address ends with the secret path";; *) bad "callback address ($(f CallBackURL))";; esac
  eq "bearer token used" "$(printf '%s' "$REQ" | jq -r .auth)" "Bearer mock-token"
  get "$G" "/donate/status/$REF" "$W/body"; eq "status is pending" "$(jqb .status)" pending
  CB="{\"Body\":{\"stkCallback\":{\"MerchantRequestID\":\"mock-merchant-1\",\"CheckoutRequestID\":\"ws_CO_MOCK_$REF\",\"ResultCode\":0,\"ResultDesc\":\"ok\",\"CallbackMetadata\":{\"Item\":[{\"Name\":\"Amount\",\"Value\":100},{\"Name\":\"MpesaReceiptNumber\",\"Value\":\"MOCK$RUN\"},{\"Name\":\"PhoneNumber\",\"Value\":254712345678}]}}}}"
  CODE="$(curl -s -o /dev/null -w '%{http_code}' -X POST -H 'Content-Type: application/json' -d "$CB" "$B/donations/callback/$SECRET")"; eq "callback accepted" "$CODE" 200
  get "$G" "/donate/status/$REF" "$W/body"; eq "status is paid after the callback" "$(jqb .status)" paid; eq "receipt shown" "$(jqb .receipt)" "MOCK$RUN"
fi

echo "== Admin test push"
tp() { PAGE=/admin/system post "$A" /admin/system/test-stk -d "mpesa_env=production" -d "shortcode=${SC:-174379}" -d "transaction_type=CustomerPayBillOnline" -d "consumer_key=${CK:-ci_key}" -d "consumer_secret=ci_secret" -d "passkey=ci_passkey" -d "test_phone=${PH-0712345678}" -d "callback_url=${CBU:-https://example.org}" "$@"; }
N0="$(grep -c stkpush "$LOG")"; tp -d "x=1"; if [ "$CODE" = "429" ]; then ok "test push is rate limited on repeat runs (skipping)"; else
  eq "test push answers" "$CODE" 200; eq "test push succeeds" "$(jqb .ok)" true; case "$(jqb .message)" in *"KES 1"*"2547"*"****"*) ok "message names the masked phone and amount";; *) bad "message ($(jqb .message))";; esac
  eq "the test push reached the mock exactly once" "$(( $(grep -c stkpush "$LOG") - N0 ))" 1
  # each probe is skipped (not failed) if the 6-per-10-minutes limit on test pushes has been reached by earlier runs
  SC=999999 tp; if [ "$CODE" = 429 ]; then ok "limit reached (skipping the rest)"; else
  eq "Safaricom error is reported, not hidden" "$(jqb .ok)" false; has "shows Safaricom's own words" "$W/body" "Invalid CallBackURL"; has "explains it" "$W/body" "callback address"
  CK=badkey tp; if [ "$CODE" != 429 ]; then eq "bad consumer key reported" "$(jqb .ok)" false; has "explains the key problem" "$W/body" "consumer key and secret"; fi
  PH="" tp; if [ "$CODE" != 429 ]; then eq "missing phone reported" "$(jqb .ok)" false; has "asks for the phone" "$W/body" "number in the test box"; fi
  CBU=http://localhost:8080 tp; if [ "$CODE" != 429 ]; then has "warns about a non-public callback" "$W/body" "not a public https"; fi
  fi
  mp="$(curl -s -o /dev/null -w '%{http_code}' -b "$G" -X POST "$B/admin/system/test-stk")"; case "$mp" in 302|401|403|419) ok "visitors cannot use the test push ($mp)";; *) bad "visitors cannot use the test push ($mp)";; esac
fi

echo "== A donation whose callback never arrives"
if [ "${SKIP_SLOW:-0}" = "1" ]; then echo "  (SKIP_SLOW set)"; else
  rm -f "$W/g2.jar"; get "$W/g2.jar" /donate; PAGE=/donate post "$W/g2.jar" /donate -d "amount=50" -d "phone=0722000000"
  if [ "$CODE" = "429" ]; then ok "rate limited on repeat runs (skipping)"; else
    R2="$(jqb .reference)"; sleep 17; get "$W/g2.jar" "/donate/status/$R2" "$W/body"; case "$(jqb .status)" in failed|cancelled|pending) ok "site asks Safaricom for the result when no callback arrives (status $(jqb .status))";; *) bad "status after the wait ($(jqb .status))";; esac
    grep -q stkpushquery "$LOG" && ok "an STK query was sent to Safaricom" || bad "an STK query was sent to Safaricom"; fi
fi

echo
if [ "$FAIL" -eq 0 ]; then echo "ALL DONATION CHECKS PASSED"; else echo "$FAIL DONATION CHECK(S) FAILED"; fi
rm -rf "$W"; exit "$FAIL"
