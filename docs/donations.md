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
