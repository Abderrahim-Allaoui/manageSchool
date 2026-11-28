# manageSchool audit

Scope: repair existing CRUD flows, preserving the database and existing local checkout.
No new modules, redesign, authentication system, or deployment.

- [x] Inspect GitHub project and compare with local checkout.
- [x] Trace routes, controllers, views, models and migrations.
- [x] Reproduce CRUD failures in isolated SQLite feature tests.
- [x] Fix route binding, teacher editing, book persistence and student photo updates.
- [x] Run full PHPUnit suite, asset build and browser smoke checks.
- [x] Record remaining limitations and review the final diff.

Work branch: `fix/crud-regressions`. Original checkout: `D:\manageSchool` (untouched).

## Confirmed and corrected

- Removed duplicate resource routes, retaining the same public URLs and route names.
- Teachers: correct `nom` field on edit/detail, lowercase view path for Linux,
  optional password change without erasing the existing hash, pagination links.
- Books: persist and validate `year` and `copies` using the actual database column
  names; retain entered values after validation failure; restore timestamps.
- Students: allow edits without replacing the photo, including empty file inputs;
  validate email; use unique, content-derived image filenames under `public/image`.
  SVG uploads are no longer accepted. Existing photo filenames still work.
- Show validation errors and success messages in the shared layout; repair Home link.
- Ignore generated student photos and local SQLite databases in Git.

The first regression run reproduced 7 failures out of 12 tests. Additional
regressions covered blank photo inputs, lost book form values and missing teacher
pagination. No existing migration or user database was modified.

## Remaining findings (not a production-readiness sign-off)

- All CRUD routes are currently public. The `admins.role` column and installed
  Sanctum package do not provide login or access control. Adding an authentication
  and authorization system is a separate feature, not silently introduced here.
- `students.phone` is an integer in the original schema: leading zeros cannot be
  preserved reliably and international numbers may exceed MySQL's range. It needs
  a tested data-preserving migration to a string column; lost zeros cannot be
  reconstructed automatically. No live schema changes were made during this audit.
- Uploaded photos are public; replaced/deleted records do not clean up old photos.
  No existing files were deleted automatically.
- The shared layout still contains placeholder links, search and newsletter forms.
  The fixed-width layout also needs a separate mobile/accessibility pass.
- Dependency audits on 2026-11-28 found advisories in 16 Composer packages and
  12 npm findings (1 critical, 9 high, 2 moderate). Composer includes Laravel
  10.9.0 and Symfony 6.2; npm includes Vite 4.3.2 and old Axios dependencies.
  Do not interpret `npm audit --omit=dev` returning zero as a clean frontend:
  browser/build packages are declared as dev dependencies.
  Some findings involve unused token authentication, Markdown, mail or test paths;
  request parsing and Windows subprocess findings affect runtime/tooling boundaries.
  Dependency remediation is deferred to a separately tested upgrade, rather than
  forcing major upgrades or suppressing advisory checks in this CRUD patch.
  Review target: before any deployment, or 2026-11-29, whichever is earlier.
- MySQL and Linux execution have not been tested here. Feature tests use SQLite;
  browser checks use a separate newly created local SQLite database.

## Local verification environment

PHP 8.2.36 and Composer were downloaded to `D:\opencode-tools` because PHP was not
on PATH and drive C had less than 1 GB free. The PHP archive SHA-256 was verified
against the official Windows PHP release metadata. Dependencies were installed
from the committed lockfiles without upgrading them.

Local browser smoke checks: create a book, update its stock to zero, create a
teacher and edit that teacher with the password left blank. Test data is synthetic.

Verification:
- PHPUnit regression suite (SQLite), PHP syntax checks and `git diff --check`.
- `npm run build`, Blade view cache compilation and route cache compilation.
- Browser: all nine index/create/home pages and four local CSS/JS assets returned
  HTTP 200, book year/stock persisted, teacher name changed with password blank,
  and the teacher list had no console errors.
- Mutation check: reversing the teacher password-update condition made the
  password regression test fail; the correct condition was restored.
