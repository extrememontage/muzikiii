# Approvals, profiles, users and online presence

## Pages and who can open them
| Page | URL | Who |
|---|---|---|
| Approvals queue | `/admin/submissions` | Super Admin, Administrator, Editor |
| Website settings | `/admin/settings` | Admin roles with settings permission |
| System settings (database, email, M-Pesa) | `/admin/system` | Super Admin only |
| Users | `/admin/users` | Roles with `users.manage` |
| My profile | `/profile` | Any signed-in user |

## Approvals
Tabs show counts for pending, approved and rejected. Search by title or composer. Tick several rows to **approve** them together, or **Send back** with a note (at least 5 characters). Up to 50 per action. Something already reviewed is never decided twice. The contributor sees the note on their uploads page.

## Profile
Details (name, phone, bio), photo, email, password and devices.
- Changing email or password asks for the current password. A new email is marked unverified and a verification mail is sent.
- A password change signs out every other device and sends a notice. *Sign out other devices* does the same without a password change.
- Photos: JPG, PNG or WebP up to 2 MB. They are cropped to 256x256 and re-encoded as JPEG, which removes metadata and hidden content. Viewing needs sign-in.
- Throttles: 30 edits and 10 password-checked actions per 15 minutes per user.

## Users (Super Admin and Administrator)
Stats, search (name, email, phone), filters (status, online, unverified, role). Create a user directly or by invite (empty password sends a set-password link). Actions: edit, suspend, send reset link, resend verification, force sign-out. Only Super Admins can edit Super Admins, change emails, or set a password by hand. At least one active Super Admin must remain, and nobody can suspend or delete themselves.

## Online users
A user counts as online if they used the site in the last 5 minutes. Activity is written at most once a minute per session. Logout removes the entry. Shown on the dashboard, the Users page and `/admin/users/online` (JSON). Guests are not counted.

## Notes
- Migration `...000008_AddProfileAndPresence` runs automatically after a deploy.
- Keep the PHP and database time zones the same (UTC recommended).
- Test script: `scripts/ci-accounts-test.sh` (about 100 checks, run in CI on PostgreSQL, MySQL and MariaDB). For local runs raise `auth.loginPerMinute` and `auth.accountAttempts`.
