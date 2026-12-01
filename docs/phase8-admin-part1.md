# Phase 8, part 1: admin panel (dashboard, music, submissions, categories, users)

Open `/admin` after signing in as the Super Admin created by the seeder. Editors and administrators can use the panel; the Users module is for administrators and super admins only.

## Modules
| Module | Route | What it does |
|---|---|---|
| Dashboard | /admin | 8 statistics (music, lyrics, documents, downloads, users, pending, approved, donations), 14-day download chart, top downloads, review queue, recent activity |
| Manage Music | /admin/music | Search and filter; add, edit, delete (soft), publish, unpublish, feature; assign categories; lyrics text; cover; multiple documents; preview, download, replace and delete documents |
| Submissions | /admin/submissions | Queue by status; review page with lyrics, documents and submitter; Approve and publish, Request changes, Reject (notes required). The contributor is emailed and sees notes on My Uploads. A badge in the sidebar shows pending count |
| Categories | /admin/categories | Add, edit, delete (soft), enable or disable, slug, description, sort order, image (stored in BYTEA, shown on the home page) |
| Users | /admin/users | Search and role filter; edit name, status, roles, manual email verification; delete (soft) |

## Rules enforced
- **Role filter:** `role:administrator,editor` on the whole panel; Users routes require `administrator`. Super admin always passes.
- **Privilege limits:** administrators cannot edit or grant the Super Admin and Administrator roles, nobody can suspend themselves or remove their own roles, and the last active Super Admin cannot lose that role.
- **Quick session check (`SessionGuard`):** suspension, deletion and role changes take effect within a minute for signed-in users.
- Every admin action is written to `activity_logs`. All forms and quick actions use AJAX with CSRF protection, inline errors and Notiflix confirmations.

## Still to come in Phase 8 part 2
Genres, Artists, Composers, Roles and Permissions editor, a standalone Documents module, Downloads report, Donations (needs Phase 9), Website Settings, Pages, Reports and the Activity Logs viewer.

## Not yet tested
No PHP or PostgreSQL in the authoring sandbox. Run the app, sign in as the seeded Super Admin and exercise each screen; send any errors.
