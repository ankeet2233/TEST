# KSL Library Portal

Newspaper-cutting archive and digital library for the Kathmandu School of Law.
Visitors browse, search, view, cite and download cuttings; library staff manage
them from the admin panel (`/admin`).

Plain PHP 8.1+ and MySQL/MariaDB — no build step, no Composer packages.
Optional server programs: **Tesseract** (OCR) and **poppler-utils** (PDF text and PDF thumbnails).

## Setup

### Quick install on an Ubuntu/Debian server
From the project folder run:

```
sudo bash scripts/setup-ubuntu.sh
```

It installs Apache, PHP (with the needed extensions), MariaDB, Tesseract OCR
(English + Nepali) and poppler-utils, and raises PHP's upload limits to 25 MB.
It then creates the database, or backs up and upgrades an existing one, and
creates a dedicated MySQL user plus `includes/config.local.php`. It sets up the
Apache site, asks for the first administrator if there is none, builds
thumbnails, reads the text of existing scans, and schedules the OCR worker
every 10 minutes. It is safe to run again. Options are listed at the top of the
script (e.g. `SITE_PORT=8080`, `DB_NAME=…`, `SERVER_NAME=library.ksl.edu.np`).

For HTTPS afterwards: `sudo apt install certbot python3-certbot-apache && sudo certbot --apache`.

### Manual install (Windows/XAMPP or other servers)

1. **Database**
   - New install: `mysql -u root -p < database/schema.sql`
   - Existing install: back up first, then run the upgrades you haven't run yet, in order:
     `mysql -u root -p library < database/migrate_existing.sql` (first update) and
     `mysql -u root -p library < database/migrate_002_roles_ocr_thumbs.sql` (roles, activity log, OCR).
     Existing staff accounts become Administrators.
     (adds `description`, `views`, `created_at`, indexes, the `login_attempts`
     table, and renames "Himalayan Times" to "The Himalayan Times" so the
     public filter matches).
2. **Credentials** – copy `includes/config.local.example.php` to
   `includes/config.local.php` and set your DB user/password (or set the
   `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` environment variables).
   This file is git-ignored. Use a dedicated MySQL user, not `root`.
3. **Admin account** – `php admin/create_admin.php <username>` (prompts for the
   password; re-run it to reset a password). Other staff accounts are created
   in the admin panel under **Staff Accounts**.
4. **OCR and thumbnails** (optional but recommended):
   - Linux: `sudo apt install tesseract-ocr tesseract-ocr-nep poppler-utils`
   - Windows: install Tesseract from https://github.com/UB-Mannheim/tesseract/wiki
     (tick the Nepali language) and poppler for Windows, then put the full paths
     in `includes/config.local.php` as `tesseract_bin`, `pdftotext_bin`, `pdftoppm_bin`.
   - Then, once: `php admin/tools/regenerate_thumbnails.php` and
     `php admin/tools/ocr_worker.php` (reads the text of all existing documents).
   - New uploads are read automatically right after uploading. Anything left
     waiting can be processed from the dashboard button, or by a scheduled task
     running `php admin/tools/ocr_worker.php` every few minutes.
   - Without Tesseract everything else still works; documents simply stay
     "Waiting" for OCR. Without poppler, PDF cards show an icon instead of a preview.
5. **PHP extensions**: `mysqli`, `fileinfo`, `zip`, `gd` (thumbnails), `exif` (photo rotation). For large scans raise
   `upload_max_filesize` / `post_max_size` in `php.ini` (default limit in the
   app is 20 MB per file, see `includes/config.php`).
6. **Apache**: the bundled `.htaccess` files block `includes/`, `database/`,
   `admin/partials/`, `admin/tools/` and stop scripts from running in `admin/uploads/`.
   On Nginx add equivalent `deny` rules.
7. Enable the git pre-commit hook once per clone: `git config core.hooksPath .githooks`

Local test server: `php -S localhost:8080` from the project root.

## Project layout

```
index.php            public catalogue (search, filters, pagination)
view.php             document viewer, citation, related cuttings
download.php         public download (single file or ZIP)
includes/            config, DB helpers, auth/CSRF, shared layout
assets/              public CSS / JS / icons
admin/               login, dashboard, upload, edit, documents, view, download,
                     users (staff accounts), log (activity), account, ocr (JSON)
admin/tools/         command-line scripts: OCR worker, thumbnail rebuild
admin/partials/      shared upload/edit form
admin/uploads/       stored files (thumbs/ holds generated previews, not in git)
database/            schema.sql + migrate_existing.sql
.github/workflows/   CI: php -l on PHP 8.1 and 8.3
.githooks/           pre-commit: php -l on staged files, blocks secrets/debug
scripts/             setup-ubuntu.sh – one-step server install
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

## Update 2: thumbnails, OCR, PDF.js, roles and activity log

### Staff roles
| Role | Can |
|---|---|
| Viewer | Sign in, browse, view, download and export documents |
| Editor | Everything a viewer can, plus upload, edit and delete documents and run OCR |
| Administrator | Everything, plus manage staff accounts and read the activity log |

Pages and actions are checked on the server, not only hidden in the menu. The
last administrator can't be demoted or deleted, and nobody can delete their own
account. Roles are re-read on every request, so a change takes effect at once.
Passwords need 10+ characters with letters and numbers and must not contain the username.

### Activity log
Records sign-ins (including failed ones), sign-outs, uploads, edits (which fields
changed, files added/removed), deletions (with the deleted document's details),
OCR runs and corrections, CSV exports, and account changes, with time and IP.
Administrators can filter by person, action, date or document and export it as CSV.
Each document has a "history" link.

### Text search inside scans (OCR)
Tesseract reads English and Nepali text from images; PDFs use their text layer, or
are rendered and read page by page if they are scans. Visitors' searches match this
text, the catalogue shows where the word was found, and the cutting page shows the
full text with the word highlighted. Staff can correct the text on the Edit page;
corrected text is never overwritten automatically.

### Thumbnails
Each upload gets a small WebP preview (480 px wide, ~30 KB instead of 3–4 MB),
rotated correctly for phone photos; PDFs get a preview of their first page.
Missing thumbnails are made on the fly. On the sample data the catalogue's images
went from 7.4 MB to 157 KB.

### PDF viewer
PDFs are shown with Mozilla PDF.js (pinned version, loaded from jsDelivr), so they
look the same in every browser including phones: page navigation, zoom, fit to
width, full screen. If PDF.js can't load, the browser's own PDF display is used.

## Ideas for later (researched, not implemented)
- **FilePond** or **Uppy** for resumable/chunked uploads of very large scans
- MySQL `FULLTEXT` relevance ranking once the archive grows to many thousands of documents
- Two-factor sign-in for administrators
