# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

"Transilvania Nuts" (repo: sales_nuts) is a small single-admin PHP app for uploading PDF documents and sharing them with clients via unguessable public links, either individually or bundled into named packages. It is plain PHP with no framework, no build step, and no dependency manager (no composer.json/package.json).

## Running locally

There is no build/lint/test tooling in this repo. To run it, serve the directory with PHP's built-in server:

```
php -S localhost:8000
```

Then visit `http://localhost:8000/`. On first run it redirects to `setup.php` to create the single admin account (stored in `data/auth.json`), since no auth file exists yet.

## Architecture

**Storage**: No database — everything is flat JSON files in `data/` (`auth.json`, `links.json`, `bundles.json`), read/written via `includes/storage.php`. `write_json_file()` uses `flock()` for exclusive-lock writes. `DATA_DIR` and `UPLOADS_DIR` constants are defined there and used everywhere else. Uploaded PDFs live in `uploads/`, renamed to a random 32-hex-char name (`bin2hex(random_bytes(16)) . '.pdf'`) — the original filename is preserved only in `links.json`.

**Auth**: Single hardcoded admin account (not multi-user), set up once via `setup.php`. `includes/auth.php` wraps `includes/storage.php`, starts the PHP session, and provides `is_logged_in()`, `require_login()`, and CSRF helpers (`csrf_token()` / `csrf_check()`). Every state-changing page calls `require_login()` at the top and every POST form includes a hidden `csrf` field checked with `csrf_check()`.

**Public sharing model**: Each uploaded file and each bundle gets its own random 32-hex-char token (`bin2hex(random_bytes(16))`), used in public URLs instead of DB IDs — anyone with the link can view the document, no login required:
- `view.php?t=<token>` — viewer page for a single document (embeds `pdf.php` in an iframe).
- `package.php?t=<token>` — viewer page for a bundle (tabs to switch between the bundle's documents, embeds `pdf.php` in an iframe).
- `pdf.php?t=<token>` — actually streams the PDF bytes (`Content-Type: application/pdf`, `Content-Disposition: inline`) via `readfile()`.

Tokens are validated everywhere with `preg_match('/^[a-f0-9]{32}$/', $token)` before being used to look up records or files — keep this pattern when adding new token-based lookups.

**Admin flow** (all require login):
- `dashboard.php` — lists uploaded documents and bundles, generates their public links, handles delete (`?delete=<token>` / `?delete_bundle=<token>`, GET requests gated by a `csrf` query param compared with `hash_equals`).
- `upload.php` — handles the multipart upload POST from the dashboard. Validates: extension is `.pdf`, MIME type via `finfo` is `application/pdf`, and the first 5 bytes of the file are literally `%PDF-`, before moving it into `uploads/`.
- `create_bundle.php` — POST handler that takes a list of selected file tokens + a bundle name and writes a new bundle to `bundles.json`.
- `change_password.php` — re-verifies the current password before allowing a change.

**Bundles** are just a name + an ordered array of file tokens (`file_tokens`) referencing entries in `links.json` — deleting a bundle does not delete its underlying files, but deleting a file leaves it referenced by name lookup failing silently (`find_link_by_token` returns null and it's filtered out in the bundle's file list).

## Conventions

- User-facing text (page titles, labels, buttons, error/flash messages) is in Romanian. Keep new user-facing strings in Romanian for consistency.
- All output to HTML is escaped with `htmlspecialchars()`; there is no templating engine — PHP is mixed directly with HTML in each page.
- Flash messages go through `$_SESSION['flash_success']` / `$_SESSION['flash_error']`, read and unset at the top of `dashboard.php`.
- Sensitive directories (`data/`, `uploads/`) each have an `.htaccess` with `Require all denied` / `Deny from all` so their contents can never be served directly by Apache — always go through `pdf.php` to serve a file. Preserve this when adding new server-side-only directories.
- `data/` and `uploads/*.pdf` are gitignored (see `.gitignore`); only `.htaccess` placeholders are committed for those directories.
