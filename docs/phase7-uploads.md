# Phase 7: authenticated uploads

## Routes (all require login; a verified email is also required)
| Route | Purpose |
|---|---|
| GET /upload, POST /upload | New song form and save (Save draft or Submit for approval) |
| GET /my-uploads | The user's songs with status, reviewer notes, Edit / Submit / Delete |
| GET /upload/{id}/edit, POST /upload/{id} | Edit a draft or returned (rejected) song |
| POST /upload/{id}/submit | Submit a draft from the list (asks for the authorisation confirmation) |
| POST /upload/{id}/delete | Delete a draft or returned song (soft delete) |
| POST /upload/documents/{id}/delete | Remove one document from an editable song |

## Form
Title, composer, artist, category, genre, language, description, lyrics text, cover image, lyrics document, sheet music, chord sheet, up to 5 additional documents per save (10 per song), download visibility (everyone or signed-in members) and the authorisation checkbox (required to submit, not to save a draft).

## Behaviour
- **Workflow:** Save draft keeps status `draft`. Submit sets `pending` and creates an `upload_submissions` row for reviewers (the review screen is Phase 8). Only drafts and returned songs can be edited by their owner; published songs are changed by staff.
- **Validation:** every file is checked before anything is saved (extension, size, real content type with finfo, image integrity, SHA-256 checksum). If any check fails nothing is written. Songs and files are saved in one database transaction, and files go straight into BYTEA (never to a public folder).
- **Composers and artists:** typed names are matched to existing records by slug, or created.
- **Limits:** 12 save/submit actions per user per hour; 20 MB per document, 5 MB per cover.
- **Client side:** instant file type/size warnings, a progress bar, inline field errors, confirmation dialogs (Notiflix). The server re-validates everything.
- **Audit:** create, update, submit and delete actions are written to `activity_logs`.

## Server settings needed
PHP: `upload_max_filesize = 20M`, `post_max_size = 110M`, `max_file_uploads = 20`, extension `fileinfo`.
Nginx (Phase 10 guide): `client_max_body_size 110m;`.

## Notes
- Images are validated but not re-encoded; stripping EXIF data is a candidate for Phase 10 hardening.
- Reviewer notes appear on "My Uploads" once the Phase 8 review screen sets them.
- Not yet tested: no PHP or PostgreSQL in the authoring sandbox.
