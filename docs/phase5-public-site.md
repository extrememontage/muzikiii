# Phase 5: public website and music library

## Apply
    cp -r overlay/. /path/to/mziki/
    cd /path/to/mziki && php spark serve

No new migrations. Overlay replaces app/Config/Routes.php (keeps Phase 4 auth routes), app/Models/MusicModel.php and CategoryModel.php, and app/Controllers/Home.php.
Run the Phase 3 seeders first so the pages have data. Optional `.env` value: `CONTACT_EMAIL = you@example.org` (footer Contact link).

## What is included
- **Layout** (`layouts/public.php`): responsive navbar (Upload Music and Logout for signed-in users, Login/Sign Up otherwise), email-verification banner, footer, SEO meta and canonical URL, glass/clean design switch remembered in the browser, Notiflix messages.
- **Home**: hero with search, featured, popular downloads, recently viewed (per session), categories with live counts, recently added, donation call-to-action.
- **Library** `/music` and `/categories/{slug}`: PostgreSQL full-text + trigram search over title, lyrics, composer, artist, category and genre; category, language and sort filters; Bootstrap pagination; live search without page reload.
- **Song page** `/music/{slug}`: details, categories, view counter (once per session), lyrics text, related songs, favourite toggle, share.
- **Favourites** `/favorites` (login required) and AJAX toggle.
- **Covers** `/music/{slug}/cover`: streamed from BYTEA with ETag caching; songs without a cover get a category gradient.
- `/sitemap.xml`, `/robots.txt`, About, Terms and Privacy pages.

## Placeholders until later phases
`/donate` (Phase 9) and `/upload` (Phase 7) show a "coming soon" page. The booklet reader, document list with download buttons, and PDF downloads arrive in Phase 6; the song page currently shows the document count and plain lyrics.

## Not yet tested
No PHP or PostgreSQL in the authoring sandbox. Run it and send me any errors.
