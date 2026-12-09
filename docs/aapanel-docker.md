# Run Mziki Library with Docker on aaPanel

Layout: Docker runs two containers (MariaDB and the app). The app listens only on `127.0.0.1:8080`. aaPanel's Nginx is the public entrance: it adds your domain, the SSL certificate and the HTTPS redirect.

## Before you start
- A server with aaPanel installed (1 GB RAM minimum, 2 GB recommended: the first build downloads PHP and Composer packages).
- A domain (or subdomain) whose A record points at the server.
- aaPanel > **App Store**: install **Docker** (the Docker Manager). Check in a terminal: `docker --version` and `docker compose version` (older setups use `docker-compose`; replace the command below if so).

## 1. Get the files onto the server
Either clone the repo (needs Git on the server) or upload the zip in aaPanel > **Files** and extract it.
```
cd /www/wwwroot
git clone https://github.com/YOUR_USER/YOUR_REPO.git mziki
cd mziki
```

## 2. Configure
```
cp .env.aapanel.example .env
nano .env
```
Set at least: `DB_PASSWORD`, `DB_ROOT_PASSWORD` (long random values), `APP_BASE_URL` (exactly `https://your-domain/` with the trailing slash), `ADMIN_EMAIL`, `ADMIN_PASSWORD`. Email and M-Pesa can be left empty and set later in **Admin > System Settings**. `SEED_DEMO=0` gives a clean site; use `1` for demo songs. Avoid a single quote `'` in `SMTP_PASS` here (enter such a password in System Settings instead).

## 3. Start
```
docker compose -f docker-compose.aapanel.yml up -d --build
docker compose -f docker-compose.aapanel.yml logs -f app
```
The first start takes a few minutes. Wait for `Mziki Library is starting`. Test on the server: `curl -I http://127.0.0.1:8080/health` should say 200.

## 4. Publish it with SSL
1. aaPanel > **Website > Add site** (or **Proxy project**), enter your domain, PHP version: *Static/Pure static*.
2. Open the site > **Reverse proxy > Add**: target URL `http://127.0.0.1:8080`, send domain `$host`. Tick "enable cache" off.
3. Open the site > **Config** and, inside the `server { }` block, add `client_max_body_size 110m;` (so uploads of PDFs work; otherwise Nginx rejects them at 1 MB with error 413). Save.
4. **SSL > Let's Encrypt**: apply for a certificate, then switch on **Force HTTPS**.
5. Open `https://your-domain/` and sign in at `/login` with `ADMIN_EMAIL` / `ADMIN_PASSWORD`.

No firewall change is needed: port 8080 is not reachable from outside. Keep 80 and 443 open.

## 5. After the first sign-in
- Change the admin password (Profile), then remove `ADMIN_PASSWORD` from `.env` (it is only used at the first start).
- **Admin > System Settings**: set email and M-Pesa, and press the Test buttons. The settings are saved in a Docker volume and survive restarts and updates. (`.env` there is writable for the app by design; see `docs/system-settings.md`.)
- M-Pesa callback address (must be public HTTPS): `https://your-domain/donations/callback/<your callback secret>`.

## Updating
```
cd /www/wwwroot/mziki
git pull
docker compose -f docker-compose.aapanel.yml up -d --build
```
Database data and System Settings changes are kept. Set `FORCE_ENV=1` in the app's environment for one start only if you want the container variables to overwrite settings saved in the GUI.

## Backups and restore
```
# database dump (put this in aaPanel > Cron)
docker compose -f docker-compose.aapanel.yml exec -T db sh -c 'mariadb-dump -u root -p"$MARIADB_ROOT_PASSWORD" mziki' | gzip > /www/backup/mziki-$(date +%F).sql.gz
# restore
gunzip -c /www/backup/mziki-DATE.sql.gz | docker compose -f docker-compose.aapanel.yml exec -T db sh -c 'mariadb -u root -p"$MARIADB_ROOT_PASSWORD" mziki'
```
All uploaded files (lyrics, PDFs, documents) are stored in the database, so this dump is the full backup. Copy it off the server too.

## Troubleshooting
| Symptom | Cause / fix |
|---|---|
| `set APP_BASE_URL ... in .env` error on start | The `.env` file is missing or not next to the compose file. |
| 502 Bad Gateway | App still starting or crashed: `docker compose -f docker-compose.aapanel.yml logs app`. |
| 413 when uploading | `client_max_body_size` missing (step 4.3). |
| Links go to `http://` or wrong domain | `APP_BASE_URL` is wrong. Fix it in `.env`, then `FORCE_ENV=1 docker compose ... up -d` once. |
| Page shows "not writable" in System Settings | Run `docker compose ... exec app chmod 640 writable/persist/.env` and check the volume exists. |
| Port 8080 already in use | Change the left side to `127.0.0.1:8081:8080` and use 8081 in the reverse proxy. |
| `docker compose` not found | Use `docker-compose -f ...` (older Docker). |

## Honest limits
The container serves PHP with CodeIgniter's built-in server (one process). That is fine for a small or medium site; for heavy traffic move to PHP-FPM behind Nginx (`docs/deploy-ubuntu-nginx.md`). The stack has not been run on a real aaPanel server by me, so report any error text from the logs.
