# Production deployment: Ubuntu VPS + Nginx + PHP-FPM

Tested target: **Ubuntu 24.04 LTS** (ships PHP 8.3). A VPS with 2 GB RAM is comfortable. Replace `example.com` everywhere. Run commands as a sudo user. Points to the config files in `deploy/`.

## 1. Server basics
```bash
sudo apt update && sudo apt -y upgrade
sudo apt -y install ufw fail2ban unattended-upgrades git unzip curl
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw --force enable
sudo dpkg-reconfigure -plow unattended-upgrades        # automatic security updates
```
Use SSH keys and disable password login (`PasswordAuthentication no` in `/etc/ssh/sshd_config`). `fail2ban` protects SSH out of the box.

## 2. Install the stack
```bash
sudo apt -y install nginx php8.3-fpm php8.3-cli php8.3-intl php8.3-mbstring php8.3-curl php8.3-xml php8.3-zip php8.3-gd composer
# choose ONE database:
sudo apt -y install postgresql php8.3-pgsql          # PostgreSQL
sudo apt -y install mariadb-server php8.3-mysql     # or MariaDB / MySQL
```

## 3. Create the database and a least-privilege user
**PostgreSQL**
```bash
sudo -u postgres psql -c "CREATE ROLE mziki LOGIN PASSWORD 'CHANGE-ME-long-random';"
sudo -u postgres psql -c "CREATE DATABASE mziki OWNER mziki ENCODING 'UTF8';"
sudo -u postgres psql -d mziki -c "CREATE EXTENSION IF NOT EXISTS pgcrypto; CREATE EXTENSION IF NOT EXISTS pg_trgm; CREATE EXTENSION IF NOT EXISTS unaccent;"
```
**MariaDB / MySQL**
```bash
sudo mysql <<'SQL'
CREATE DATABASE mziki CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'mziki'@'localhost' IDENTIFIED BY 'CHANGE-ME-long-random';
GRANT ALL PRIVILEGES ON mziki.* TO 'mziki'@'localhost';
SQL
```
Keep the database listening on localhost only (the default).

## 4. Install the application
```bash
sudo git clone https://github.com/YOUR_USER/YOUR_REPO.git /opt/mziki-library
cd /opt/mziki-library
# PostgreSQL:
sudo SKIP_DB_CREATE=1 DB_HOST=127.0.0.1 DB_NAME=mziki DB_USER=mziki DB_PASS='CHANGE-ME-long-random' bash setup.sh /var/www/mziki
# MariaDB/MySQL: add DB_DRIVER=mysql to the line above
```
`setup.sh` creates the CodeIgniter project, applies the overlay, migrates and seeds. Use `SEED_DEMO=0` for a clean library. The seeder prints the Super Admin password once (or set `ADMIN_PASSWORD` first).
Then merge the production settings into `/var/www/mziki/.env` (see `deploy/env.production.example`): `CI_ENVIRONMENT = production`, `app.baseURL`, `app.forceGlobalSecureRequests`, cookie flags, SMTP, and the `mpesa.*` values if you accept donations. Remove `INSTALL_TOKEN` and `ADMIN_PASSWORD`.
```bash
sudo chown -R www-data:www-data /var/www/mziki/writable
sudo chmod -R u+rwX,g+rwX /var/www/mziki/writable
sudo chmod 640 /var/www/mziki/.env && sudo chown root:www-data /var/www/mziki/.env
```

## 5. PHP-FPM and Nginx
```bash
sudo cp deploy/php/mziki.ini /etc/php/8.3/fpm/conf.d/90-mziki.ini && sudo systemctl restart php8.3-fpm
sudo cp deploy/nginx/mziki.conf /etc/nginx/sites-available/mziki     # edit the domain first
sudo ln -s /etc/nginx/sites-available/mziki /etc/nginx/sites-enabled/mziki && sudo rm -f /etc/nginx/sites-enabled/default
```

## 6. HTTPS with Let's Encrypt
```bash
sudo apt -y install certbot python3-certbot-nginx
sudo mkdir -p /var/www/certbot
sudo certbot certonly --webroot -w /var/www/certbot -d example.com -d www.example.com
sudo nginx -t && sudo systemctl reload nginx
```
(If Nginx refuses to start because the certificate does not exist yet, comment out the `443` server block, run certbot, then restore it.) Certificates renew automatically through the `certbot.timer` unit.

## 7. Cron: cleanup and backups
```bash
sudo cp deploy/cron/mziki /etc/cron.d/mziki          # adjust paths if needed
sudo mkdir -p /var/backups/mziki && sudo chmod 700 /var/backups/mziki
sudo bash scripts/backup.sh /var/www/mziki /var/backups/mziki 14      # run one by hand to test
```
Documents are stored in the database, so one database backup covers everything. **Copy backups off the server** (another VPS, object storage) and test a restore with `scripts/restore.sh` on a spare machine.

## 8. First checks
- `https://example.com/health` returns `{"status":"ok"}` (details are hidden in production).
- Sign in at `/login` as the Super Admin and change the password. Open **Admin > Website Settings**.
- Register a test user: confirm the verification email arrives (SMTP works).
- Upload a test song, approve it in **Admin > Submissions**, download its documents.
- Check headers: `curl -sI https://example.com | grep -i -E "strict-transport|content-security|x-frame"`.

## Updating
```bash
cd /opt/mziki-library && sudo git pull && sudo bash scripts/update.sh /var/www/mziki
```
It takes a backup first, copies the new code, runs migrations and reloads PHP-FPM.

## Behind Cloudflare or another proxy
Rate limits and logs use the client IP. With Cloudflare install Nginx's `real_ip` settings (`set_real_ip_from` for Cloudflare ranges and `real_ip_header CF-Connecting-IP`) so PHP sees visitors, not the proxy.

## Troubleshooting
| Symptom | Check |
|---|---|
| 502 Bad Gateway | `systemctl status php8.3-fpm`; the socket path in `mziki.conf` must match |
| 413 on upload | `client_max_body_size` in Nginx and `post_max_size` in PHP |
| 500 error | `/var/www/mziki/writable/logs/` and `/var/log/nginx/error.log` |
| Assets or links use `http://` | `app.baseURL` must be the https address with a trailing slash |
| Emails not arriving | SMTP settings in `.env`; check spam; use a provider with SPF/DKIM for your domain |
