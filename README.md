# Mziki Library

[![CI](https://github.com/extrememontage/muziki/actions/workflows/ci.yml/badge.svg)](https://github.com/extrememontage/muziki/actions/workflows/ci.yml)
[![Live demo](https://img.shields.io/badge/live%20demo-GitHub%20Pages-1677D2)](https://extrememontage.github.io/muziki/)
[![Open in GitHub Codespaces](https://github.com/codespaces/badge.svg)](https://codespaces.new/extrememontage/muziki)

A digital library for music lyrics and sheet music: read lyrics in a printed-booklet style, download lyrics PDFs and documents, browse by category, upload songs for review, and accept donations.
**Stack:** PHP 8.2+, CodeIgniter 4, PostgreSQL (documents stored in `BYTEA`), Bootstrap 5.3, Notiflix.

## Run it from this repository

| Option | What you do | Result |
|---|---|---|
| **Live demo** (no backend) | Open `https://extrememontage.github.io/muziki/` after the *Deploy demo* workflow has run | The Phase 1 single-file demo, with glass and clean designs |
| **GitHub Codespaces** | Click the *Open in GitHub Codespaces* badge, wait for the build, open port **8080** in the *Ports* tab | The full app with PostgreSQL and a test mail inbox (port 8025) |
| **Docker** | `git clone https://github.com/extrememontage/muziki.git && cd muziki && docker compose up --build` | App at http://localhost:8080, test emails at http://localhost:8025 |
| **Server or laptop** | `bash <(curl -fsSL https://raw.githubusercontent.com/extrememontage/muziki/main/install.sh) mziki` | Installs into `./mziki` (needs PHP 8.2+, Composer, PostgreSQL, git, sudo for the `postgres` user) |

After the Docker or Codespaces stack starts, sign in at `/login` as **admin@example.org** with password **Admin-12345-dev** (development only; change `ADMIN_EMAIL` and `ADMIN_PASSWORD` in your environment, and never use these defaults on a public server). Sample songs are seeded; set `SEED_DEMO=0` to skip them. Verification and password-reset emails land in Mailpit (port 8025).

The Docker stack uses PHP's built-in server and is for development and demos. For production use the Nginx + PHP-FPM guide (planned for Phase 10).

## Publishing this repository
1. Create an **empty** repository on GitHub (no README or licence).
2. From this folder run `bash scripts/publish.sh https://github.com/YOUR_USER/YOUR_REPO.git`. It fills in the links above, commits and pushes.
3. In **Settings > Pages**, set *Source* to **GitHub Actions**, then run the *Deploy demo* workflow.
4. Open the **Actions** tab: the *CI* workflow installs the project on a clean machine, migrates and seeds PostgreSQL, and smoke-tests the main pages. If it fails, the log shows what to fix.

## What is built
| Phase | Scope | State |
|---|---|---|
| 1 | Standalone HTML demo (`demo/`) | Done |
| 2 | CodeIgniter 4 + PostgreSQL setup, Notiflix helpers | Done |
| 3 | 25 tables (23 required plus sessions and pages) via 7 migrations, models, seeders | Done |
| 4 | Login, sign up, password reset, email verification, roles, filters | Done |
| 5 | Public site, library, full-text search, favourites, covers, sitemap | Done |
| 6 | Booklet reader, streaming downloads from BYTEA, lyrics PDF, ZIP download | Done |
| 7 | Upload portal: drafts, submit for approval, my uploads | Done |
| 8 | Admin: dashboard, music, lyrics, documents, submissions, featured, categories, genres, artists, composers, users, roles and permissions, downloads, reports, pages, settings, logs | Done |
| 9 | Donations and M-Pesa Daraja | Not started |
| 10 | Security hardening, tests, Ubuntu/Nginx deployment guide | Not started |

## Repository layout
```
overlay/            Project code, copied over a fresh CodeIgniter 4 appstarter
db/                 Database and extension bootstrap SQL
demo/               Phase 1 standalone demo (deployed to GitHub Pages)
docker/, Dockerfile, docker-compose.yml   Container stack (app, PostgreSQL, Mailpit)
.devcontainer/      GitHub Codespaces configuration
.github/workflows/  CI (lint, install + smoke test, Docker) and Pages deploy
setup.sh, install.sh, scripts/   Installers and publishing helpers
docs/               Per-phase notes
```
Because `overlay/` is applied on top of the official appstarter at install time, framework files are not duplicated here. Edit files in `overlay/` and restart the container (or re-run `setup.sh`) to see changes.

## Status and honesty note
The PHP in this repository was written without being executed in its authoring environment. The CI workflow is the first real test; expect to fix small issues the first time it runs.

## Licence
MIT, see `LICENSE`.
