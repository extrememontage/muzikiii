# Donations and M-Pesa STK Push

## What donors see
`/donate` shows only the methods an admin has switched on **and** that are usable:
- **M-Pesa STK Push**: pick or type an amount (KES 10 to 150,000), enter a Safaricom number, optional name and email, optional "anonymous". The donor gets an M-Pesa prompt, enters their PIN, and the page shows the result.
- **Other ways to give**: free text you write (Paybill, Till, bank details, cash instructions).
If donations are switched off, or no method is available, the Donate menu item, home-page banner and Donate buttons disappear and `/donate` shows a polite message.

## Switches (Admin > Website Settings > Donations)
| Switch | Effect |
|---|---|
| Show donations on the site | Master switch for the menu, buttons and page |
| Offer M-Pesa STK Push | Shown only when the `.env` credentials below are complete |
| Show "Other ways to give" | Shows the text you enter; needs some text |
Suggested amounts are set in the same screen.

## Set up M-Pesa (Safaricom Daraja)
1. Create an account at https://developer.safaricom.co.ke and an app with **Lipa Na M-Pesa Sandbox** enabled. Copy the **Consumer Key** and **Consumer Secret**.
2. In the portal's *APIs > M-Pesa Express > Simulate* page copy the sandbox **Passkey**. The sandbox shortcode is `174379`.
3. Generate a callback secret: `openssl rand -hex 16` (32 characters).
4. Enter these in **Admin > System Settings > M-Pesa** (Super Admin; use *Test connection* first), or put them in `.env` (or the `MPESA_*` variables for Docker):
```
mpesa.env = sandbox
mpesa.consumerKey = ...
mpesa.consumerSecret = ...
mpesa.shortcode = 174379
mpesa.passkey = ...
mpesa.callbackSecret = <your 32 characters>
```
5. Safaricom must be able to reach your callback: `https://your-domain/donations/callback/<secret>`. For local testing use a tunnel (ngrok, Cloudflare Tunnel) or a public Codespaces port, and set `mpesa.callbackUrl` to that public address.
6. In the sandbox, pay with the test number from the Daraja simulator (for example `254708374149`). Real phones only work in production.

### Going live
Apply for **Go Live** in the Daraja portal with your Paybill or Till. Then set `mpesa.env = production`, your real shortcode, passkey and keys. For a Till number use `mpesa.transactionType = CustomerBuyGoodsOnline` and set `mpesa.partyB` to the Till number. Use HTTPS only.

## How payments are confirmed (never by the browser)
1. `POST /donate` creates a `pending` donation, sends the STK push and stores the request ids.
2. The donate page polls `/donate/status/{reference}`. It only **displays** the database status.
3. The status changes in exactly two server-side ways:
   - Safaricom's **callback** to `/donations/callback/<secret>`. The secret path must match, the `CheckoutRequestID` must belong to a pending donation, and for a success the paid amount must equal the donation amount. Repeated callbacks are ignored.
   - A server-to-server **STK Query** to Safaricom, used automatically when the callback is late (after 15 seconds, at most every 8 seconds) and by the admin **Verify** button.
4. A paid donation sends an email receipt when the donor gave an email.
Optional extra protection: set `mpesa.allowedIps` to Safaricom's callback IP addresses (get the current list from Safaricom).

## Admin > Donations
Totals (paid, pending, failed), paid amount by method, filters (dates, status, search), **Record donation** for cash, bank or direct Paybill gifts (saved as paid and included in reports), **Verify** and **Cancel** for pending items, a detail page with each payment attempt and the raw provider response, and **CSV export**. Permission: `donations.manage` (Administrator by default).

## Data
`donations` (amount, status, donor, anonymous flag) and `donation_transactions` (provider ids, masked phone, result code, receipt number, raw payload). Phone numbers are stored masked (`25471****678`). Anonymous donors' names are not stored.

## Troubleshooting
| Symptom | Check |
|---|---|
| M-Pesa tab missing | Credentials incomplete in `.env`, or the switch is off |
| "We could not start the M-Pesa payment" | Wrong shortcode or passkey, a number that is not a sandbox test number, or the Daraja app lacks M-Pesa Express. See `writable/logs` |
| Prompt appears but the page never turns green | Callback URL not reachable. The page falls back to STK Query after about 15 seconds; the admin **Verify** button does the same |
| Status stays pending after the donor cancelled | Query returns cancelled shortly after; otherwise press **Cancel** in admin |

Not yet tested against Safaricom (no credentials available when this was written). The CI workflow tests the callback, idempotency, wrong-secret and wrong-amount handling with simulated payloads.

## The M-Pesa prompt is not arriving
Open **Admin > System Settings > M-Pesa**, type your own Safaricom number in the box "Prompt not arriving? Send a test" and press **Send test prompt**. It sends a real KES 1 request using the values on the form (nothing is saved) and shows exactly what Safaricom answered, with a plain explanation. Common causes:

| Symptom | Cause and fix |
|---|---|
| No prompt, no error, "Sandbox" selected | Sandbox never reaches real phones. Choose **Production** and use the keys of your live Daraja app. |
| "Invalid Access Token" / key rejected | Consumer key or secret wrong, or from the other environment (sandbox keys fail on production). |
| "Invalid CallBackURL" | The callback address must be public https, not `localhost`, and must not contain words such as mpesa or safaricom. Set **Public callback base address** (a tunnel such as ngrok works while testing). |
| Till number | Type **Till (Buy Goods)**, put the Head Office number in *Shortcode* and the Till in *Till number (PartyB)*. For a Paybill leave PartyB empty. |
| "Invalid PhoneNumber" | Use a Safaricom number: 07XXXXXXXX, 01XXXXXXXX or 2547XXXXXXXX. |
| Could not reach Safaricom | The server cannot make outbound HTTPS calls to `api.safaricom.co.ke`. Ask the host to allow it. |
| Prompt arrives but the page never says "paid" | The callback is not reaching the site (see Invalid CallBackURL). The page then asks Safaricom for the result every few seconds, so it usually still completes. |

Production STK Push also needs your shortcode to be enabled for Lipa na M-Pesa Online (Safaricom emails the passkey when it is).

## Paybill / Till guide on the donate page
In **Website Settings > Donations** enter a Paybill number (and its account number or name), a Till number, or both, then switch on "Show Pay by Paybill / Till". The donate page shows numbered steps for the M-Pesa menu (Lipa na M-Pesa > Pay Bill, or Buy Goods and Services) with copy buttons. This works without any Daraja credentials, so it keeps working if STK Push is switched off. Payments made this way do not appear in Donations automatically; record them with *Donations > New* when the SMS or statement arrives.

## Tests
`scripts/mock-daraja.py` imitates Safaricom for tests, and `scripts/ci-donate-test.sh` checks the push request fields, the callback, the status page, the admin test push and the Paybill/Till guide. It needs `mpesa.baseUrl = http://127.0.0.1:9099` in `.env`, which is honoured for localhost only.

