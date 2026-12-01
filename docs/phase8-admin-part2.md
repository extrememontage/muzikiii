# Phase 8, part 2: remaining admin modules

Run `php spark migrate` (new migration 7: `pages`) and `php spark db:seed PagesSeeder` on an existing install. New installs get both from `setup.sh`.

## Permission-based access
Each new module is guarded by a permission (route filter `perm:...`). Super Admin always passes. Which roles hold which permission is editable at **Roles & Permissions**; the seeded defaults are:
| Permission | Administrator | Editor |
|---|---|---|
| music.edit (Lyrics list), music.feature (Featured) | yes | yes |
| documents.manage (Documents) | yes | yes |
| catalog.manage (Genres, Artists, Composers) | yes | yes |
| reports.view (Downloads, Reports), logs.view (Activity Logs) | yes | no |
| users.manage (Users), settings.manage (Pages, Website Settings) | yes | no |
| roles.manage (Roles & Permissions) | no (Super Admin only) | no |
The sidebar shows only the modules the signed-in user may open. Permissions are re-read at most once a minute (`SessionGuard`).

## Modules
| Module | Route | Notes |
|---|---|---|
| Genres / Artists / Composers | /admin/catalog/{type} | Search, add, edit, soft delete, duplicate-name check, song counts |
| Roles & Permissions | /admin/roles | Matrix of permissions by role with member counts |
| Documents | /admin/documents | Filter by type and visibility, change visibility inline, preview, download, replace, delete, duplicate-file flag, total storage used |
| Lyrics | /admin/lyrics | Every lyrics record with language and word count; opens the song editor |
| Featured | /admin/featured | Choose which published songs appear in the home page "Featured music" |
| Downloads | /admin/downloads | Date and song filters, paginated log, CSV export (formula-injection safe, up to 50,000 rows) |
| Reports | /admin/reports | Date range (max 93 days): downloads, songs downloaded, new users, submissions, songs published, donations, daily chart, top songs, by category, by document type, library by status |
| Pages | /admin/pages | Editable About, Terms, Privacy and any new page (`/page/{slug}`); plain text, blank line = paragraph, `## ` = heading, HTML is escaped |
| Website Settings | /admin/settings | Site name, tagline, contact email, footer text, suggested donation amounts, allow sign-ups; applied to the public layout and registration |
| Activity Logs | /admin/logs | Searchable audit trail of logins, uploads, admin actions |

## Not part of this release
Donations screen (Phase 9). Not yet tested: no PHP or PostgreSQL in the authoring sandbox.
