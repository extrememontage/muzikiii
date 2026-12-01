# Phase 6: booklet reader, document storage and downloads

## New routes
| Route | Purpose |
|---|---|
| GET /lyrics/{slug} | Booklet-style reader (ruled ivory paper, serif type, page turning, A−/A+, print, share, donate) |
| GET /lyrics/{slug}/pdf | Lyrics PDF generated on the fly (A4, Times, page numbers) |
| GET /documents/{id}/download | Attachment download streamed from PostgreSQL BYTEA |
| GET /documents/{id}/preview | Inline preview for PDF, JPG, PNG, TXT (ETag cached) |
| GET /music/{id or slug}/download-all | ZIP with the lyrics PDF and every document the visitor may access |

## How it works
- **Streaming:** files are read from BYTEA 256 KB at a time (`substring(file_data FROM n FOR size)`), so a 20 MB file never sits fully in memory.
- **Authorization:** `public` documents need a published song. `members` need login (guests are sent to login and returned afterwards). `private` documents are limited to the uploader, the song owner and staff (super admin, administrator, editor). Anything else returns 404 so private files are not revealed.
- **Headers:** content type comes from the file extension, never the client; `nosniff`, `Content-Disposition` with UTF-8 filename, exact `Content-Length`.
- **Statistics:** each download inserts a row in `downloads` (hashed IP) and bumps the song and document counters in one transaction. Previews do not count.
- **Limits:** per-IP throttling (60 file downloads, 20 PDFs, 10 ZIPs per minute).
- **Reader:** stanzas are detected from blank lines and labels such as Verse, Chorus, Bridge; they are split into booklet pages. Annotations in `lyrics.annotations` (`[{"stanza":1,"text":"..."}]`) show as margin notes. Keyboard arrows and swipe turn pages; font size is remembered; printing outputs every page.
- **`DocumentStorage::saveDocument()` and `inspect()`** validate extension, size (max 20 MB), real MIME type (finfo) and image integrity, compute the SHA-256 checksum, and write BYTEA in 1 MB pieces. Phase 7 uploads use them.

## Requirements
`php-zip` for "download all" (`sudo apt install php8.2-zip`); without it that route returns a clear 501 message. The `fileinfo` extension is needed for uploads.

## Not yet tested
No PHP or PostgreSQL in the authoring sandbox. To try downloads before Phase 7 exists, insert a test document by hand or wait for the upload portal; the lyrics reader and PDF work with the seeded songs.
