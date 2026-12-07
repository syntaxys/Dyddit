# Dyddit! Standard Edition – Project Context (Overview)

**Goal:** A lightweight, self-hosted web application built on the Symfony framework for collaborative project time tracking (freelancers, agencies, and development teams).

## Environment & Architecture
- **Stack:** Symfony, PHP 8.3 or 8.4 (`php8.3`), SQLite (`var/data.db` in WAL mode with `busy_timeout = 5000` and `foreign_keys = ON`), WebAuthn (`web-auth/webauthn-symfony-bundle`), `symfony/mailer`, `league/commonmark`, `phpoffice/phpspreadsheet` (`.xlsx` / `.ods`), `dompdf/dompdf` (`.pdf`)
- **Paths & Subpath Support:** Deployable at root or under a subpath (e.g., `/dyddit/` via Nginx `SCRIPT_NAME /dyddit/index.php` and `alias .../public/`); file ownership `www-data:www-data`.
- **Namespace:** `Syntaxys\Dyddit\StandardEdition\` (`src/StandardEdition/`)
- **Core Services & Infrastructure:**
  - `DatabaseInitializer`: Creates the SQLite schema on first request, enables WAL/foreign keys, and applies incremental column updates.
  - `BackupService`, `EmailBackupService` & `AutoBackupSubscriber`: Consistent SQLite backups (`VACUUM INTO` as ZIP) for browser download, manual email delivery, and cronless scheduled email delivery (`kernel.terminate`).
  - `DydditMailer` & `SecretCipher`: Dynamic SMTP mailer with automatic text/HTML signature footer; AES-256-GCM encryption for sensitive settings using `APP_SECRET`.
  - `TimeEntryReportExporter`: Generates Excel (`.xlsx`), OpenDocument (`.ods`), and A4 PDF timesheets per task and per customer with period and settlement filters.
  - `ActivityFeedProvider` & `ActivityFeedExtension`: Populates the right activity aside (`dyddit_aside_feed`) with a self-pruning 100-row system event log (`ActivityLog` / `dyddit_activity_log`) for Super-Admins, live budget alerts + recent team entries for Admins, and weekly hours + open tasks for Members.
  - `LocaleProvider`: Supported UI and report locales (`de`, `en`).
  - `DocsController`: Public user manual rendered from Markdown files (`docs/manual/de/`) under `/docs/{slug}`.

## Module Context Files
- **`CONTEXT_AUTH.md`:** Passkey-first authentication, post-login role routing, optional password fallback, invitation onboarding, password reset, CLI recovery (`dyddit:admin:recovery`), and user security settings.
- **`CONTEXT_ROLES.md`:** Contao-inspired role model (`0`, `1`, `2`), strict separation of system vs. content administration, locale-aware centralized label management (`/admin/labels`), and user management (`/admin/users`).
- **`CONTEXT_TIMETRACKING.md`:** Core time tracking (`Basic settings`, inheritance hierarchy Levels 1–3, sharing/assignments, flexible time entries with optional start/end times and live rounding, edit/delete/rebook modals, independent payment/billing statuses, and PDF/XLSX/ODS reports).
