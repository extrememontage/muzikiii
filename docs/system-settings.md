# System Settings: database, email and M-Pesa from the browser

Super Admins can change the database, email and M-Pesa credentials at **Admin > System Settings** without editing files on the server. Only the `super_admin` role sees this page; other admins get "not allowed" even if given every permission.

## How it works
- Each tab (Database, Email, M-Pesa) has **Test** and **Save** buttons. Test first; it does not change anything.
- Saving writes the matching keys to the application's `.env` file. Comments and other lines are kept.
- Every save needs the **current password** of the Super Admin signed in. A stolen session alone cannot change credentials.
- Secrets are never sent back to the browser. A blank secret field means "keep the stored value".
- The audit log records **which keys** changed and by whom, never the values.
- Changes are rate limited.

## One requirement: `.env` must be writable by the web server
If it is not, the page shows a warning and Save is disabled.

| Where you run | Fix |
|---|---|
| Ubuntu + Nginx | `sudo chown www-data:www-data /var/www/mziki/.env && sudo chmod 640 /var/www/mziki/.env` |
| Hostinger | File Manager > `.env` > Permissions > `640` (or `644` if saving still fails). The app folder must be outside `public_html`. |
| Docker | `.env` is created on first start inside the container. It survives restarts only if `/var/www/html/.env` is on a volume. Set `FORCE_ENV=1` to regenerate it from the environment variables (this overwrites GUI changes). |

## Undo
Before every save the previous `.env` is copied to `writable/backups/env-YYYYMMDD-HHMMSS.bak` (the last 5 are kept, permissions `600`). Use **Restore previous** on the page, or on the server:
```
php spark env:restore            # newest backup
php spark env:restore env-20261209-101500.bak
```
Restoring also takes a backup first, so you can undo the undo.

## Database tab: read this before saving
Changing the database points the app at a **different, already installed** database; it does not copy your data. The test connects with the new details and checks that the app's tables exist, and Save is refused otherwise. To move to a new database: create it, load the schema (`php spark migrate` or run the installer against it), copy your data across, then switch here. If you save wrong details the site goes down; use `php spark env:restore` to recover.

## Email tab
SMTP host, port, encryption, user, password, From address and name. **Send test email** sends a message to your own address and shows the server's reply if it fails.

## M-Pesa tab
Environment (sandbox/production), consumer key and secret, shortcode, passkey, callback secret and callback URL. **Generate** makes a random callback secret. In production the key, secret, passkey and a callback secret of at least 24 characters are required. **Test connection** requests an access token from Safaricom without charging anyone. See `docs/donations.md`.

## Security trade-off
Letting the web application write its own `.env` means a flaw in the app could be used to change credentials, which is why the page demands re-entering your password, is limited to Super Admins, rejects values with newlines or `${`, and logs every change. If your risk profile does not allow it, leave `.env` read-only (the page then becomes view-only) and edit credentials over SSH. Serve the site over HTTPS; the page warns if you do not.
