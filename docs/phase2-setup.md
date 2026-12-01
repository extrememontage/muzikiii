# Phase 2: CodeIgniter 4 + PostgreSQL setup

## Requirements (Ubuntu 22.04/24.04)
    sudo apt install -y php8.2-cli php8.2-intl php8.2-mbstring php8.2-pgsql php8.2-curl php8.2-xml composer postgresql
setup.sh checks PHP 8.2+ and the pgsql, intl, mbstring, curl and fileinfo extensions.

## Install
    cd mziki-phase2 && ./setup.sh mziki
    cd mziki && php spark serve

Open http://localhost:8080 and press "Test notification", then http://localhost:8080/health, which should return {"status":"ok",...}.

## What this phase sets up
- CI4 appstarter via Composer with this overlay applied.
- Database `mziki` and role `mziki`, with extensions pgcrypto (UUIDs), pg_trgm and unaccent (search). PostgreSQL only.
- `.env` with a generated DB password, DB-backed sessions, CSRF protection (setup.sh uncomments the global 'csrf' filter; confirm in app/Config/Filters.php).
- Auto-routing disabled; explicit route map in app/Config/Routes.php.
- Base layout with Bootstrap 5.3, Bootstrap Icons and Notiflix 3.2.7.
  - PHP: `helper('notify'); notify_success('Saved');`
  - JS: `notify('success','...')`, `confirmAction(title,text,cb)`, and `api(url,{method:'POST',body})`, which sends the CSRF token and reports errors through Notiflix.

## Notes
- The ci_sessions table is created by the first Phase 3 migration; until then set session.driver to the file handler if you need sessions.
- Never commit .env. Phase 10 covers production Nginx deployment.
