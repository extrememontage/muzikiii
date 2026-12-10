# Mziki Library

[![CI](https://github.com/GH_OWNER/GH_REPO/actions/workflows/ci.yml/badge.svg)](https://github.com/GH_OWNER/GH_REPO/actions/workflows/ci.yml)
[![Live demo](https://img.shields.io/badge/live%20demo-GitHub%20Pages-1677D2)](https://GH_OWNER.github.io/GH_REPO/)
[![Open in GitHub Codespaces](https://github.com/codespaces/badge.svg)](https://codespaces.new/GH_OWNER/GH_REPO)

A digital library for music lyrics and sheet music: read lyrics in a printed-booklet style, download lyrics PDFs and documents, browse by category, upload songs for review, and accept donations.
**Stack:** PHP 8.2+, CodeIgniter 4, **PostgreSQL or MySQL/MariaDB** (your choice; documents are stored in the database), Bootstrap 5.3, Notiflix.

## Run it from this repository

| Option | What you do | Result |
|---|---|---|
| **Live demo** (no backend) | Open `https://GH_OWNER.github.io/GH_REPO/` after the *Deploy demo* workflow has run | The Phase 1 single-file demo, with glass and clean designs |
| **GitHub Codespaces** | Click the *Open in GitHub Codespaces* badge, wait for the build, open port **8080** in the *Ports* tab | The full app with PostgreSQL and a test mail inbox (port 8025) |
| **Docker** | `git clone https://github.com/GH_OWNER/GH_REPO.git && cd GH_REPO && docker compose up --build` (PostgreSQL) or `docker compose -f docker-compose.mysql.yml up --build` (MariaDB) | App at http://localhost:8080, test emails at http://localhost:8025 |
| **Server or laptop** | `bash <(curl -fsSL https://raw.githubusercontent.com/GH_OWNER/GH_REPO/main/install.sh) mziki` for PostgreSQL, or prefix with `DB_DRIVER=mysql` for MySQL/MariaDB | Installs into `./mziki` (needs PHP 8.2+, Composer, git, and the database server) |
| **Production VPS (Nginx + PHP-FPM)** | Follow `docs/deploy-ubuntu-nginx.md` (configs in `deploy/`) | HTTPS, rate limits, cron cleanup, daily backups |
| **Shared hosting (Hostinger hPanel)** | `bash scripts/build-shared-hosting.sh`, upload the zip, open `/install/<your token>` | Full guide: [`docs/hostinger.md`](docs/hostinger.md) |

After the Docker or Codespaces stack starts, sign in at `/login` as **admin@example.org** with password **Admin-12345-dev** (development only; change `ADMIN_EMAIL` and `ADMIN_PASSWORD` in your environment, and never use these defaults on a public server). Sample songs are seeded; set `SEED_DEMO=0` to skip them. Verification and password-reset emails land in Mailpit (port 8025).

The Docker stack uses PHP's built-in server and is for development and demos. For production use shared hosting (see above) or the [Ubuntu + Nginx + PHP-FPM guide](docs/deploy-ubuntu-nginx.md). Security notes and the launch checklist are in [`docs/security.md`](docs/security.md).

## Choosing the database
The code runs unchanged on PostgreSQL 13+, MySQL 8.0.16+ or MariaDB 10.4+. Details and differences: [`docs/database.md`](docs/database.md). Shared hosts such as Hostinger offer MySQL only, so use the MySQL path there.

## Auto-deploy from GitHub
Every push to `main` that passes CI builds ready-to-run releases (branches `release` and `release-shared`) and can upload them by SSH or FTP. Servers (aaPanel, Hostinger hPanel, Apache, Nginx) pick them up by webhook, cron or hPanel Git. See `docs/auto-deploy.md`.

## aaPanel + Nginx without Docker
`docs/aapanel-nginx.md`: install straight into the site folder and auto-update from GitHub.

## Docker on aaPanel (production)
`docker-compose.aapanel.yml` + `docs/aapanel-docker.md`: MariaDB and the app in Docker behind aaPanel's Nginx with SSL.

## Publishing this repository
1. Create an **empty** repository on GitHub (no README or licence).
2. From this folder run `bash scripts/publish.sh https://github.com/YOUR_USER/YOUR_REPO.git`. It fills in the links above, commits and pushes.
3. In **Settings > Pages**, set *Source* to **GitHub Actions**, then run the *Deploy demo* workflow.
4. Open the **Actions** tab: the *CI* workflow installs the project on a clean machine for each database (PostgreSQL, MySQL and MariaDB), migrates and seeds it, signs in as the admin and smoke-tests the public and admin pages. If it fails, the log shows what to fix.

## What is built
| Phase | Scope | State |
|---|---|---|
| 1 | Standalone HTML demo (`demo/`) | Done |
| 2 | CodeIgniter 4 + PostgreSQL setup, Notiflix helpers | Done |
| 3 | 25 tables (23 required plus sessions and pages) via 7 migrations for PostgreSQL and MySQL/MariaDB, models, seeders | Done |
| 4 | Login, sign up, password reset, email verification, roles, filters | Done |
| 5 | Public site, library, full-text search, favourites, covers, sitemap | Done |
| 6 | Booklet reader, streaming downloads from BYTEA, lyrics PDF, ZIP download | Done |
| 7 | Upload portal: drafts, submit for approval, my uploads | Done |
| 8 | Admin: dashboard, music, lyrics, documents, submissions, featured, categories, genres, artists, composers, users, roles and permissions, downloads, reports, pages, settings, logs | Done |
| 9 | Donations: M-Pesa STK Push (with an admin test prompt that shows Safaricom's real answer), callback and status checks, a Paybill / Till pay-direct guide, admin donations screen and manual records | Done (see `docs/donations.md`) |
| 10+ | Super Admin **System Settings**: database, email and M-Pesa credentials editable in the browser, with tests, password re-check and undo (`docs/system-settings.md`) | Done |
| 11 | Approvals queue (search, bulk approve / send back), profile page with photo, Users module (invite, suspend, reset, force sign-out), online users | Done (see `docs/users-profile-presence.md`) |
| 10 | Security hardening (CSP, HSTS, account throttling, image sanitising), PHPUnit tests, Ubuntu + Nginx guide, backups, update script | Done (see `docs/deploy-ubuntu-nginx.md`, `docs/security.md`) |

## Repository layout
```
overlay/            Project code, copied over a fresh CodeIgniter 4 appstarter (schemas in app/Database/sql/{postgres,mysql})
db/                 PostgreSQL database and extension bootstrap SQL
demo/               Phase 1 standalone demo (deployed to GitHub Pages)
docker/, Dockerfile, docker-compose.yml   Container stack (app, PostgreSQL, Mailpit)
.devcontainer/      GitHub Codespaces configuration
.github/workflows/  CI (lint, install + smoke test, Docker) and Pages deploy
setup.sh, install.sh, scripts/   Installers, shared-hosting builder, backup/restore/update, publishing helpers
deploy/             Nginx site, PHP settings, cron file and production .env example
docs/               Per-phase notes
```
Because `overlay/` is applied on top of the official appstarter at install time, framework files are not duplicated here. Edit files in `overlay/` and restart the container (or re-run `setup.sh`) to see changes.

## Status and honesty note
The PHP in this repository was written without being executed in its authoring environment. The CI workflow is the first real test; expect to fix small issues the first time it runs.

## Licence
MIT, see `LICENSE`.
