# aaPanel + Nginx, no Docker: install straight into the site folder and auto-update from GitHub

Result: aaPanel's Nginx and PHP-FPM serve the app directly from your site folder. Every push to `main` that passes CI is pulled onto the server automatically. Read `docs/auto-deploy.md` first for the GitHub side (the `release` branch and the workflow permission).

## 0. Prerequisites in aaPanel
1. **App Store**: install **Nginx**, **PHP 8.2 or 8.3** and **MySQL/MariaDB**. (PostgreSQL works but its PHP extension is harder to add in aaPanel; MySQL is the easy path.)
2. **App Store > PHP > Settings > Install extensions**: `intl`, `fileinfo`, `gd`, `zip` (plus the defaults `mbstring`, `curl`, `mysqli`, `pdo_mysql`).
3. **PHP > Settings > Configuration file** (or *Performance/Upload limit*): `upload_max_filesize = 20M`, `post_max_size = 110M`, `max_file_uploads = 20`, `memory_limit = 256M`.
4. **PHP > Settings > Disabled functions: remove `putenv`.** CodeIgniter reads `.env` with `putenv()`; if it stays disabled, every page fails with "putenv() has been disabled". If you want the webhook (step 6A) also remove `exec`.
5. Install **Git** on the server if missing: `apt install git` (Ubuntu/Debian) or `yum install git`.

## 1. Create the site and database
1. **Website > Add site**: your domain, PHP 8.2/8.3, no database in this dialog.
2. **Database > Add database**: name, user, password (write them down).
3. Open the site > **Site directory**: **Running directory** = `/public`. Save.
4. Open the site > **Config** (Nginx) and inside `server { ... }` add:
```
client_max_body_size 110m;
```
5. Open the site > **Pseudo static** and paste, then save:
```
location / { try_files $uri $uri/ /index.php$is_args$args; }
```
6. **SSL > Let's Encrypt**, apply, then switch on **Force HTTPS**.

## 2. Put the code in the site folder (once)
In the aaPanel **Terminal** (the folder is not empty because aaPanel put a default page there, so use this form, which keeps those files):
```
cd /www/wwwroot/your-domain.com
git init -q -b release
git remote add origin https://github.com/OWNER/REPO.git
git fetch --depth 1 origin release
git checkout -f -B release FETCH_HEAD
```
(Private repo: add a read-only deploy key and use the `git@github.com:OWNER/REPO.git` address, or a fine-grained token with *Contents: read-only* in the HTTPS address.)

## 3. Configure `.env`
```
cp .env.example .env
nano .env
```
The template is already set for production and MySQL. Change:
- `app.baseURL = 'https://your-domain.com/'` (keep the trailing slash)
- `database.default.database`, `.username`, `.password` from step 1.2 (hostname stays `127.0.0.1`)
- `ADMIN_EMAIL` and `ADMIN_PASSWORD` (the first Super Admin)
- `INSTALL_TOKEN`: 24+ random characters, for example the output of `openssl rand -hex 16`
- email settings (or set them later in Admin > System Settings)

## 4. Permissions
aaPanel's PHP runs as `www`:
```
chown -R www:www /www/wwwroot/your-domain.com
chmod 640 /www/wwwroot/your-domain.com/.env
```
`.env` must stay writable by `www` if you want Admin > System Settings to save credentials (owner `www` with mode 640 is enough).

## 5. Install
Open `https://your-domain.com/install/YOUR_INSTALL_TOKEN`, choose demo songs or not, and run it. Then **delete the `INSTALL_TOKEN` and `ADMIN_PASSWORD` lines** from `.env`. Sign in at `/login`. Check `https://your-domain.com/health` shows `"status":"ok"`.

## 6. Turn on auto-update (choose one)
**A. Webhook (instant)**
1. In `.env` add `deploy.webhookSecret = <32+ random characters>`.
2. GitHub > repository **Settings > Webhooks > Add webhook**: Payload URL `https://your-domain.com/deploy-hook.php`, Content type `application/json`, the same Secret, *Just the push event*.
3. Click the webhook > **Recent deliveries**: the ping should be `200 pong`. After the next push expect `202 Deploy started` and a line in `writable/logs/deploy.log`.
Needs `exec` enabled for PHP (step 0.4), `git` on the server and the site files owned by `www`.

**B. Cron (no webhook, works with `exec` disabled)**
aaPanel **Cron > Add task**: type *Shell script*, **Execute user `www`** (or leave root; the script then hands the files back to the site's owner), every 1 minute:
```
cd /www/wwwroot/your-domain.com && bash deploy/server-pull.sh . release >> writable/logs/deploy.log 2>&1
```
It asks GitHub whether a new release exists and does nothing otherwise.

**C. aaPanel WebHook plugin** (App Store > WebHook): script `bash /www/wwwroot/your-domain.com/deploy/server-pull.sh /www/wwwroot/your-domain.com release`, and put the plugin's URL into the GitHub webhook.

## What an update does
`deploy/server-pull.sh` fetches the `release` branch, replaces the code (your `.env` and `writable/` are not in the release, so they stay), runs the database migrations, clears the cache and records the release id. You can see which version is live at `/health` (`"release"` is the commit id).

## Check it end to end
1. Make a small change (for example a page text in `overlay/`), commit and push to `main`.
2. GitHub **Actions**: CI, then "Release and deploy" turn green.
3. Within a minute: `cat writable/logs/deploy.log` on the server shows `done: <id>`, and `/health` shows the same id as the commit.

## Troubleshooting
| Symptom | Cause / fix |
|---|---|
| White page or 500 right after install | `putenv` is still disabled (step 0.4), or `.env` is not readable by `www` (step 4). Check `writable/logs/` and aaPanel's site error log. |
| 404 for every page except `/` | Pseudo-static rule missing (step 1.5) or Running directory is not `/public`. |
| 413 on upload | `client_max_body_size` missing (step 1.4). |
| "Class intl not found" or similar | Install the PHP extension (step 0.2) and restart PHP. |
| `deploy.log`: `Permission denied` / `dubious ownership` | Files are owned by root. Run `chown -R www:www` on the site folder and run git as `www`. |
| Webhook 403 | The secret differs between GitHub and `deploy.webhookSecret`. |
| Webhook 500 `exec() is disabled` | Enable `exec`, or use the cron method. |
| Webhook 404 | `deploy.webhookSecret` is missing or shorter than 24 characters. |
| `git fetch` cannot authenticate | Private repo: add a deploy key, or use a token in the URL. |
| aaPanel says `.user.ini` cannot be changed | aaPanel locks that file; use its **Site directory** page to change the running directory, do not delete the file by hand. |
| Site shows old version | `/health` shows the live id; compare with the latest commit; check `deploy.log` and that the "Release and deploy" workflow ran. |

## Security notes
- With the Running directory at `/public`, `.env`, `vendor/` and `writable/` are outside the web root and cannot be downloaded.
- If you do not use the webhook, delete `public/deploy-hook.php`.
- Auto-deploy means whoever can push to `main` changes your live site; protect the branch.
