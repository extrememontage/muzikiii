# Phases 3 and 4: database layer and authentication

## Apply (on top of the Phase 2 project)
    cp -r overlay/. /path/to/mziki/
    cat env.additions >> /path/to/mziki/.env      # then edit values
    cd /path/to/mziki
    php spark migrate
    php spark db:seed DatabaseSeeder              # prints the Super Admin password if ADMIN_PASSWORD is empty

Overlay replaces app/Config/Routes.php and app/Config/Filters.php (it keeps csrf global and registers auth, guest and role filters).
For production seed only the essentials: `php spark db:seed RoleSeeder && php spark db:seed CatalogSeeder && php spark db:seed AdminSeeder`.

## Database
Six migrations create all 23 required tables, plus `ci_sessions`: UUID keys, foreign keys, CHECK constraints, JSONB metadata, BYTEA file columns with checksum/MIME/size/extension, soft deletes, full-text (tsvector + GIN) and trigram indexes, and an `updated_at` trigger.

## Pages and routes
| Route | Purpose |
|---|---|
| GET /login, /register | One responsive page with an animated Login / Sign Up switch |
| GET/POST /forgot-password | Request a reset link (same response whether or not the email exists) |
| GET /reset-password/{token}, POST /reset-password | Choose a new password (single-use, 1 hour) |
| GET /verify-email/{token} | Email verification (48 hours) |
| POST /logout, /resend-verification | Authenticated actions |

## Security notes
- Reset and verification tokens are random 256-bit values; only their SHA-256 hash is stored.
- Throttling on login, registration, reset requests and resend; generic login error; timing guard for unknown emails.
- Session ID is regenerated on login; redirect targets are limited to local paths; passwords are hashed with `password_hash()`.
- A new password invalidates all outstanding reset tokens. Existing sessions on other devices stay valid until expiry (revoking them is planned with the admin Users module).
- Roles: super_admin, administrator, editor, contributor, user. Protect routes with `['filter' => 'auth']` or `['filter' => 'role:administrator,editor']`.

## Not yet tested
This sandbox has no PHP, Composer or PostgreSQL, so the code was written but not executed. Run migrations and the seeders first and send me any error output.
