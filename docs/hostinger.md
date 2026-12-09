# Deploying on Hostinger (hPanel)

Works on **Shared / Business / Cloud** hosting with the included **MySQL (MariaDB)** database, and on a **VPS** with either database. A 403 error after upload almost always means the web root points at the wrong folder: follow step 3 exactly.

## 1. Create the database
hPanel > **Databases > Management**: create a MySQL database, user and password. Note the three names (they look like `u123456789_mziki`). The host is `localhost`.

## 2. Build the upload package (on your computer)
Needs PHP 8.2+ and Composer. In this repository:
```
bash scripts/build-shared-hosting.sh
```
This produces `dist/mziki-hosting.zip` containing:
- `mziki/`: the application, with the vendor libraries. It must live **outside** the web root.
- `public_html/`: `index.php`, `.htaccess` and assets, already patched to find `../mziki`.

## 3. Upload to the right places
hPanel > **Files > File Manager**, open the folder that contains `public_html` (for example `/home/u123456789/domains/yourdomain.com/`).
1. Upload `mziki-hosting.zip` there and **Extract**. You should now see `mziki/` **next to** `public_html/`.
2. Check that `public_html/index.php` and `public_html/.htaccess` exist (turn on *Show hidden files* in File Manager settings).
3. Set permissions: folders `755`, files `644`, and `mziki/writable` with its sub-folders `775`.

## 4. Choose PHP and extensions
hPanel > **Advanced > PHP Configuration**: PHP **8.2 or 8.3**; make sure `intl`, `mbstring`, `mysqli`, `pdo_mysql`, `zip`, `fileinfo`, `curl` are ticked. Under *PHP Options* set `upload_max_filesize` to `20M`, `post_max_size` to `110M`, `max_file_uploads` to `20`.

## 5. Edit `mziki/.env`
In File Manager, edit `mziki/.env` and set:
- `app.baseURL = 'https://yourdomain.com/'` (with the trailing slash)
- `database.default.database`, `.username`, `.password` from step 1
- `INSTALL_TOKEN` to a long random value (24+ characters)
- `ADMIN_EMAIL` and an `ADMIN_PASSWORD` you choose
- SMTP settings (`email.SMTPHost`, `email.SMTPUser`, `email.SMTPPass`, port 465 with `email.SMTPCrypto = ssl`, or 587 with `tls`) using a Hostinger mailbox, so verification and reset emails are delivered.

Quote values that contain `#` or spaces, for example `'my pass#word'`.

## 6. Run the installer in your browser
Open `https://yourdomain.com/install/YOUR_INSTALL_TOKEN`, choose whether to include sample songs, and press **Run installation**. It creates the tables and the first Super Admin, then locks itself. **Afterwards delete the `INSTALL_TOKEN` line from `.env`.**
(With SSH you can instead run `php spark migrate` and `php spark db:seed DatabaseSeeder` inside `mziki/`.)

## 7. Turn on HTTPS
hPanel > **Security > SSL**: install the free certificate, enable *Force HTTPS*.

## Troubleshooting
| Symptom | Likely cause and fix |
|---|---|
| **403 Forbidden** on the home page | The domain's document root is not the folder holding `index.php`. In hPanel > *Domains* check the root is `public_html`, and that `public_html/index.php` exists. Do not upload the whole project into `public_html`. |
| 403 on every URL except `/` | `.htaccess` is missing (hidden file not uploaded). Re-extract the zip or copy it from `dist/public_html/.htaccess`. |
| 403 with a ModSecurity message | Hostinger's firewall blocked a request. Contact support with the time of the request and ask them to whitelist the rule. |
| **500 Internal Server Error** | Check `mziki/writable/logs/`. Common causes: PHP below 8.2, missing extension, wrong `.env` quoting, `writable` not writable. |
| "Unable to connect to the database" | Wrong name, user or password, or host not `localhost`. Names include the `u123456789_` prefix. |
| Blank page or CSS missing | `app.baseURL` is wrong or missing the trailing slash. |
| Uploads fail | Raise `upload_max_filesize` and `post_max_size` (step 4). |
| Installer returns 404 | `INSTALL_TOKEN` is missing, shorter than 24 characters, or the app is already installed. |
