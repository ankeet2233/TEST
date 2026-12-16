# KSL Library Portal

Newspaper-cutting archive and digital library for the Kathmandu School of Law.
Visitors browse, search, view, cite and download cuttings; library staff manage
them from the admin panel (`/admin`).

Plain PHP 8.1+ and MySQL/MariaDB — no build step, no Composer packages.

## Setup

1. **Database**
   - New install: `mysql -u root -p < database/schema.sql`
   - Existing install (created before this update): back up first, then
     `mysql -u root -p library < database/migrate_existing.sql`
     (adds `description`, `views`, `created_at`, indexes, the `login_attempts`
     table, and renames "Himalayan Times" to "The Himalayan Times" so the
     public filter matches).
2. **Credentials** – copy `includes/config.local.example.php` to
   `includes/config.local.php` and set your DB user/password (or set the
   `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` environment variables).
   This file is git-ignored. Use a dedicated MySQL user, not `root`.
3. **Admin account** – `php admin/create_admin.php <username>` (prompts for the
   password; re-run it to reset a password).
4. **PHP extensions**: `mysqli`, `fileinfo`, `zip`. For large scans raise
   `upload_max_filesize` / `post_max_size` in `php.ini` (default limit in the
   app is 20 MB per file, see `includes/config.php`).
5. **Apache**: the bundled `.htaccess` files block `includes/`, `database/`,
   `admin/partials/` and stop scripts from running in `admin/uploads/`.
   On Nginx add equivalent `deny` rules.
6. Enable the git pre-commit hook once per clone: `git config core.hooksPath .githooks`

Local test server: `php -S localhost:8080` from the project root.

## Project layout

```
index.php            public catalogue (search, filters, pagination)
view.php             document viewer, citation, related cuttings
download.php         public download (single file or ZIP)
includes/            config, DB helpers, auth/CSRF, shared layout
assets/              public CSS / JS / icons
admin/               login, dashboard, upload, edit, documents, view, download
admin/partials/      shared upload/edit form
admin/uploads/       stored files
database/            schema.sql + migrate_existing.sql
.github/workflows/   CI: php -l on PHP 8.1 and 8.3
.githooks/           pre-commit: php -l on staged files, blocks secrets/debug
```

## What changed in this update

### Bugs and security fixes
| Problem | Fix |
|---|---|
| SQL injection in `view.php` and `admin/admin_view.php` (`WHERE id = $id`) and string-built filters everywhere | All queries use prepared statements (`db_query()` helpers) |
| `admin/upload.php` had **no login check** – anyone could upload files | Every admin page calls `require_admin()` |
| `admin/admin_view.php` was also public | Login required |
| XSS: dashboard `?content=` injected into an `<iframe>`; unescaped search terms in pagination links; unescaped theme/newspaper/date | `content` restricted to a whitelist; all output goes through `e()` |
| Delete via a GET link (CSRF, link prefetchers could delete) | Delete is POST + CSRF token; bulk delete added |
| No CSRF protection on login/upload/delete | CSRF tokens on every form |
| Session fixation, no logout cookie clean-up, no idle timeout | `session_regenerate_id()` on login, secure cookie flags, 60-min idle timeout |
| Unlimited password guessing; messages revealed whether a username exists | 5 failures → 15-minute lock (per IP / username); generic error message |
| `display_errors` on in the login page | Errors are logged; shown only with `APP_DEBUG=1` |
| Upload checked the extension only | MIME type is verified with `finfo`; size limit; random file names; skipped files are listed |
| Two `conn.php` files with **different passwords** (`admin` vs empty) | One config (`includes/config.php` + local override/env vars) |
| `admin_dashboard.php` redirected to non-existent `admin.php`; `documents.php` to non-existent `../login.php` | Both go to the login page |
| `documents.php` delete and `download.php` looked in `../uploads/` – files were never deleted and ZIPs were empty | Paths fixed (`admin/uploads/`) |
| ZIP was written into the web folder | Written to the system temp folder; a single file downloads directly |
| Public filters (Law, Crime, …, "The Himalayan Times") did not match the values admins could pick ("Himalayan Times", Aged People, …) – filtering returned nothing | One shared list in `config.php`, plus any values already in the database |
| Pagination dropped the search/filters; `?page=0` or a negative page caused an SQL error | Pagination keeps filters and clamps the page; compact page window |
| PDF icon hot-linked from flaticon.com; xzoom loaded from unpkg | Local SVG icon; xzoom replaced by Viewer.js (jsDelivr, pinned version) |
| No database schema in the repo | `database/schema.sql` + migration + `create_admin.php` |

### New features
**Public site**
- Search across title, summary, author, theme and newspaper, with highlighted matches
- Date-range filter, "Most viewed" sort, auto-submitting filters, "Browse by theme" chips with counts, result count, empty state, clear-filters button
- Viewer.js image viewer (zoom, pan, rotate, full screen, multi-page thumbnails); inline PDF with fallback link
- Download button (single file or ZIP), Share (Web Share API / copy link), Print-friendly layout
- "Cite this cutting" box with one-click copy — useful for students' assignments
- Related cuttings (same theme/newspaper) and Older/Newer navigation
- View counter, Open Graph tags for link previews, 404 page
- Dark mode (remembers choice, follows OS), lazy-loaded images, `/` shortcut to search, back-to-top button, skip link and labelled form fields for accessibility

**Admin panel**
- Edit documents (metadata, add files, remove individual files)
- Summary/notes field (searchable)
- Nepali (BS) date picker — the bundled `nepali.datepicker v5.0.6` is now wired in and converts to the AD date automatically
- Theme/newspaper pickers accept new values (Select2 `tags`)
- Drag-and-drop with thumbnails, per-file remove, client-side type/size checks, double-submit protection
- Dashboard: total views, "added this month", Chart.js chart of documents per month, recently uploaded, most viewed; active menu highlighting; mobile menu
- Documents list: bulk delete, CSV export of the current filter (Excel-friendly UTF-8), views and file counts, edit button

## Ideas for later (researched, not implemented)
- **FilePond** or **Uppy** for resumable/chunked uploads of very large scans
- **PDF.js** to render PDFs identically on every browser and generate PDF thumbnails
- OCR (e.g. Tesseract) to make the text of scanned cuttings searchable, plus a MySQL `FULLTEXT` search on it (`ft_search` index already created)
- Server-side thumbnails (GD/Imagick) so the catalogue doesn't load full 4 MB photos
- Several admin roles (editor / viewer) and an audit log of uploads and deletions
