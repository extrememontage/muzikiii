# Auto-deploy from GitHub (Apache, Nginx, aaPanel, Hostinger hPanel)

Push to `main`, and your site updates itself. No Composer or build tools are needed on the server.

## How it works
```
git push main ──► CI passes ──► "Release and deploy" workflow
                                  │  builds a ready-to-run copy (libraries included)
                                  ├─► branch  release         (normal layout, for Apache/Nginx/aaPanel)
                                  ├─► branch  release-shared  (hPanel layout: mziki/ + public_html/)
                                  └─► optional: uploads straight to your server by SSH or FTP
your server  ◄── pulls the branch (webhook, cron, hPanel Git)  or  receives the upload
first request after an update ──► the app brings the database up to date by itself
```
Your `.env` and the `writable/` folder (sessions, logs, backups) are **never** in the release and never overwritten.

## One-time GitHub setup
1. Push this repository to GitHub (see the README). The workflows use the branch **`main`**; if yours is `master`, change `branches: [main]` in `.github/workflows/deploy.yml`.
2. Repository **Settings > Actions > General > Workflow permissions**: choose **Read and write permissions** (the workflow publishes the `release` branches).
3. Push something to `main`. In the **Actions** tab, "CI" runs, then "Release and deploy". When it is green the branches `release` and `release-shared` exist.
4. Private repository? Your server needs read access to it: create a **deploy key** (Settings > Deploy keys, read-only) and use the SSH clone URL, or a fine-grained token with *Contents: read-only* in the HTTPS URL.

Pick **one** method per site (do not mix a git clone with SSH/FTP uploads).

---
## A. aaPanel site (Apache or Nginx) and plain Apache/Nginx servers
**aaPanel with Nginx, step by step: `docs/aapanel-nginx.md`** (includes the aaPanel-specific traps such as the disabled `putenv` function). The summary:

Needs PHP 8.2+ with `intl`, `mbstring`, `mysqli` or `pgsql`, `zip`, `fileinfo`, `gd`, `curl`, and `git` on the server.

**First install (once)**
1. aaPanel: **Website > Add site** (PHP site) and **Database > Add** (or any MySQL/PostgreSQL you have). In the site settings set **Running directory** to `/public`. Add this to *Pseudo-static* (Nginx): `location / { try_files $uri $uri/ /index.php?$args; }` (Apache sites already get it from `public/.htaccess`).
2. In the site folder (this form works even though aaPanel left a default page there), then `chown -R www:www .`:
```
cd /www/wwwroot/your-site
git init -q -b release && git remote add origin https://github.com/OWNER/REPO.git
git fetch --depth 1 origin release && git checkout -f -B release FETCH_HEAD
cp .env.example .env
```
3. Edit `.env`: `CI_ENVIRONMENT = production`, `app.baseURL = 'https://your-domain/'`, the `database.default.*` lines, `ADMIN_EMAIL`, `ADMIN_PASSWORD`, and `INSTALL_TOKEN` (24+ random characters).
4. Make the app writable: `chown -R www:www .` (Ubuntu/Apache/Nginx: `www-data`).
5. Open `https://your-domain/install/YOUR_INSTALL_TOKEN`, run the installer, then delete the `INSTALL_TOKEN` line from `.env`.

**Automatic updates: choose one**
- **Webhook (instant).** Add to `.env`: `deploy.webhookSecret = <32+ random characters>`. In GitHub: **Settings > Webhooks > Add webhook**: Payload URL `https://your-domain/deploy-hook.php`, Content type `application/json`, Secret = the same value, event *Just the push event*. GitHub's "Recent deliveries" should show `202 Deploy started`. Needs PHP `exec()` enabled (aaPanel: *PHP settings > Disabled functions*, remove `exec`) and the site files owned by the PHP user. Progress is logged in `writable/logs/deploy.log`.
- **Cron (no webhook, no exec).** aaPanel **Cron** (Shell script, every minute) or `crontab -e`:
  `* * * * * cd /www/wwwroot/your-site && bash deploy/server-pull.sh . release >> writable/logs/deploy.log 2>&1`
  It checks GitHub and does nothing unless a new release exists. Run it as the site's user.
- **GitHub pushes by SSH** instead of the server pulling: see section D (use an *empty* folder, not a git clone).

Updates run `deploy/server-pull.sh`: fetch the branch, replace the code, `php spark deploy:post` (database migrations, cache clear). aaPanel's own **WebHook** plugin can run the same command: `bash /www/wwwroot/your-site/deploy/server-pull.sh /www/wwwroot/your-site release` (point GitHub's webhook at the plugin's URL).

**Plain Apache:** `DocumentRoot /var/www/mziki/public` with `AllowOverride All` and `mod_rewrite`. **Plain Nginx:** `deploy/nginx/mziki.conf` (document root `.../public`). Both are covered in `docs/deploy-ubuntu-nginx.md`.

---
## B. Docker on aaPanel
The container build already runs migrations at start. To redeploy on every push, run on the server (cron every minute, or the aaPanel WebHook plugin):
```
cd /www/wwwroot/mziki && git fetch -q origin main && [ "$(git rev-parse HEAD)" != "$(git rev-parse origin/main)" ] \
  && git reset --hard origin/main && docker compose -f docker-compose.aapanel.yml up -d --build
```
(`.env`, which holds your passwords, is ignored by git, so it stays.) See `docs/aapanel-docker.md`.

---
## C. Hostinger hPanel (shared hosting)
The hPanel layout is `mziki/` (outside the web root) and `public_html/`. Always use the branch **`release-shared`** or the FTP/SSH methods below. First-time setup (database, `.env`, installer) is the same as in `docs/hostinger.md`, but you do not need to build or upload a zip: the files come from GitHub.

**C1. hPanel Git (auto-deploy on push)**
1. hPanel > **Advanced > Git**: repository `https://github.com/OWNER/REPO.git`, branch `release-shared`, install path = the domain folder that holds `public_html`.
2. After the first deployment create `mziki/.env` in File Manager (copy `mziki/.env.example`), set the values as in `docs/hostinger.md`, and run the installer.
3. Turn on **Auto deployment** in the same hPanel Git screen and add the webhook URL shown there under GitHub **Settings > Webhooks**. Every push (including the workflow's release push) then pulls the branch.
*Not tested by me:* hPanel may refuse an install path that is not empty. If so, use C2 or C3.

**C2. FTP from GitHub Actions (any plan)**
Add repository **Secrets**: `FTP_HOST`, `FTP_USER`, `FTP_PASSWORD`. Variables: `FTP_DIR` = the remote folder that holds (or will hold) `public_html` and `mziki` (create an FTP account whose home is the domain folder), `FTP_PROTOCOL` (`ftps` default, or `sftp`), `FTP_PORT`, `DEPLOY_URL` = `https://your-domain.com`. If the log shows a certificate-name error, set `FTP_VERIFY_CERT` = `false`. The first run uploads everything (a few minutes); later runs skip the libraries unless they changed. Create `mziki/.env` and run the installer once, as above.

**C3. SSH from GitHub Actions (Premium/Business plans with SSH)**
Same as section D with `DEPLOY_LAYOUT` = `shared`, `DEPLOY_PATH` = `/home/u123456789/domains/your-domain.com`, `DEPLOY_PORT` = `65002`. Needs `rsync` on the host and PHP 8.2+ as the command-line `php` (otherwise set `DEPLOY_PHP` to the full path).

---
## D. GitHub pushes to your server over SSH (VPS, aaPanel, Hostinger SSH)
1. On your computer: `ssh-keygen -t ed25519 -f deploy_key -N ""`. Add `deploy_key.pub` to the server user's `~/.ssh/authorized_keys`. Use a user that owns the site folder (not root).
2. Repository **Secrets**: `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY` (the whole private key), `DEPLOY_KNOWN_HOSTS` (output of `ssh-keyscan -p PORT your-server`; without it the first seen key is trusted).
3. Repository **Variables**: `DEPLOY_PATH` (for the standard layout the app folder, whose `public/` is the document root; it must be empty or already a Mziki install), `DEPLOY_PORT`, `DEPLOY_LAYOUT` (`standard` or `shared`), `DEPLOY_URL`, and optionally `DEPLOY_PHP`, `DEPLOY_RELOAD` (for example `sudo -n systemctl reload php8.3-fpm`).
4. Do the first-time `.env` and installer steps from section A once (without `git clone`).
The job copies the release with rsync, runs `php spark deploy:post`, and then checks `DEPLOY_URL/health` until it reports the new release.

---
## What happens to the database
After new code arrives, the first request (or `deploy:post`) runs the migrations once, under a lock. Migrations in this project only add or alter tables. **Take a backup before big updates** (`scripts/backup.sh`, or your host's backup). If a migration fails, it is logged in `writable/logs/` and retried at most every 5 minutes; the site keeps serving. To turn the automatic step off, add `deploy.autoMigrate = false` to `.env` and run `php spark deploy:post` yourself.

Rolling back code: revert the commit on `main` and push; the release is rebuilt and deployed. Database changes are not undone.

## Secrets and security
- Secrets live only in GitHub (Settings > Secrets). Release branches contain code, never `.env`.
- The webhook checks GitHub's HMAC signature and answers 404 unless `deploy.webhookSecret` is set. If you do not use it, delete `public/deploy-hook.php`.
- Use a deploy key or SSH user with access to this site only, never root.
- Auto-deploy means anyone who can push to `main` can change your live site. Protect the branch (Settings > Branches) and require reviews if several people have access.

## Troubleshooting
| Symptom | Fix |
|---|---|
| "Release and deploy" never starts | The "CI" workflow must pass on `main`; or run it by hand (Actions > Run workflow). |
| `refusing to push` / 403 on publishing branches | Settings > Actions > General > Workflow permissions: Read and write. |
| Webhook shows 403 | Secret in GitHub differs from `deploy.webhookSecret`. |
| Webhook shows 500 `exec() is disabled` | Enable `exec` in PHP, or use the cron method. |
| `deploy.log` says `Permission denied` or `dubious ownership` | Run git as the user that owns the files (`chown -R www:www .`). |
| SSH job: `Refusing: ... does not look like a Mziki install` | `DEPLOY_PATH` holds other files. Use an empty folder. |
| Site shows the old version | `curl https://your-domain/health` shows the live release id; compare it with the commit on `main`. Check `deploy.log`. |
| Tables missing after an update | Look in `writable/logs/` for "Automatic migration ... failed"; run `php spark deploy:post`. |

## Limits of what I could test
Built and checked: the release layouts, the git ignore rules, the server pull script, the webhook receiver, and the release check. Not testable here, so verify on first use: Composer's install in your workflow run, `rsync`/`lftp` uploads, hPanel Git, the aaPanel plugins, and the migrations on your own database.
