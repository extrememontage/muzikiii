# Security overview and hardening checklist

## Controls built into the application
| Area | What is done |
|---|---|
| Authentication | `password_hash()` (bcrypt) with rehash on login; generic "invalid email or password"; session id regenerated at login; rate limits per IP (8/min) and per account (6 per 15 min); account status and role changes re-checked every minute |
| Password reset and email verification | Random 256-bit tokens, only their SHA-256 hash is stored, single use, expiry (1 h and 48 h), same response whether or not the email exists |
| Authorisation | Route filters for login (`auth`), roles (`role`) and permissions (`perm`) editable in Roles & Permissions; administrators cannot touch Super Admins; private and members-only documents checked on every download |
| CSRF | Global CSRF filter (token also sent by every AJAX call). The only exception is the M-Pesa callback, protected by a secret in its path |
| SQL injection | Query Builder and bound parameters everywhere; the few interpolated table names come from fixed whitelists |
| XSS | All output escaped with `esc()`; page text is escaped (no HTML allowed); JSON placed in pages uses hex-encoded flags; Content-Security-Policy limits scripts to this site and jsDelivr |
| Uploads | Allowed extensions only, real content type checked with `finfo`, 20 MB and 5 MB limits, images re-encoded with GD (strips metadata and hidden payloads), stored in the database (never in a public folder), served with `nosniff` and a content type taken from the extension, never from the client |
| Downloads | Streamed in chunks, authorisation per document, per-IP rate limits, hashed IPs in statistics |
| Payments | Donations become "paid" only from a verified server-to-server callback or status query; amount is compared; duplicates ignored; phone numbers stored masked |
| Transport and headers | HSTS over HTTPS, CSP, Permissions-Policy, X-Frame-Options, Referrer-Policy; cookies secure, HttpOnly and SameSite=Lax in production |
| Audit | Logins, uploads, reviews, admin changes and exports are written to `activity_logs` |
| Information leaks | Production hides error details and database versions; `/install` is disabled unless `INSTALL_TOKEN` is set and locks itself after use |

## Credentials from the browser
Super Admins can edit database, email and M-Pesa credentials in the admin panel (`docs/system-settings.md`). Controls: Super Admin only, current-password re-check on every save, rate limits, secrets never sent back to the browser, values with newlines or `${` rejected, key names (not values) audited, automatic `.env` backups with `php spark env:restore`. It requires `.env` to be writable by the web server; leave it read-only if you prefer SSH-only changes.

## Auto-deploy
See `docs/auto-deploy.md` (HMAC-checked webhook that is off unless a secret is set, secrets kept in GitHub, release branches without `.env`, branch protection advice).

## Tests
`overlay/tests/unit` (PHPUnit, run in CI; includes `.env` read/write/undo round trips): lyrics parsing and pagination, PDF structure, upload validation (disguised files rejected), phone number handling, safe page rendering. CI also installs the app on PostgreSQL, MySQL and MariaDB, signs in as admin, opens every admin page and simulates M-Pesa callbacks (wrong secret, wrong amount, repeated callback, cancel). `composer audit` checks dependencies for known vulnerabilities.

## Access control rules
- Super Admin passes every check. **Roles & Permissions and System Settings are Super Admin only**, so no other role can raise its own power.
- Nobody can hand out more than they hold: an Administrator can assign a role only if every permission in it is one they already have, and cannot assign Super Admin or Administrator.
- Nobody below Super Admin can edit, suspend, delete, sign out or reset anyone holding a role they could not assign.
- Only Super Admin can set a password by hand or change an email. At least one active Super Admin must always remain.
- Profile forms accept only name, phone and bio; extra fields (roles, status) are ignored.
- `scripts/ci-security-test.sh` checks all of this on every push: privilege escalation, other people's drafts, CSRF, SQL and script injection in search boxes and names, sign-in and reset answers that do not reveal which emails exist, exposed files, headers and cookie flags, and hostile image uploads.

## Known limits (read before launch)
- **CSP allows inline scripts** (`'unsafe-inline'`) because pages contain small inline snippets. Moving them to files and using nonces would tighten this further.
- **Safaricom callbacks are not signed.** Protection is the secret path, the amount check and the status query. Add `mpesa.allowedIps` once you have Safaricom's current addresses.
- **Other devices are signed out on a password change or reset** (within a minute), and a banned or deleted account is cut off the same way. Users and Super Admins can also use *Sign out everywhere*.
- **Online counts** include signed-in users only (seen in the last 5 minutes). Guests are not tracked.
- **PHP built-in server** (Docker/Codespaces) is for development only.
- Rate limits are stored in the file cache, so they are per server. Use a shared cache if you run several servers.
- Not covered: malware scanning of uploaded documents, two-factor authentication, bot protection such as CAPTCHA. Add them if your threat model needs them.
- The code has not been through an independent penetration test.

## Launch checklist
- [ ] `CI_ENVIRONMENT = production`, HTTPS enforced, `app.baseURL` correct
- [ ] Strong unique database password; database not reachable from the internet
- [ ] `.env` readable only by root and the web group; `INSTALL_TOKEN` and `ADMIN_PASSWORD` removed
- [ ] Super Admin password changed; unused demo content removed (or installed with `SEED_DEMO=0`)
- [ ] SMTP working with SPF/DKIM; verification and reset emails tested
- [ ] Backups running, copied off the server, and a restore tested
- [ ] Firewall: only ports 22, 80 and 443 open; `fail2ban` active; automatic security updates on
- [ ] `.env` writable only if you want GUI credential editing; otherwise read-only
- [ ] M-Pesa: production credentials, long callback secret, callback reachable, a real test donation made
- [ ] Terms, Privacy and About pages reviewed (Admin > Pages); a contact address set (Admin > Website Settings)
- [ ] CI green on the commit you deploy
