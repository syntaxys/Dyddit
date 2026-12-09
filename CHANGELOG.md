# Changelog

## 2026.12-4 – (2026-12-09)

### Dependencies & System Requirements
* **Upgraded DoctrineBundle to 3.4 & modernized configuration:** Updated `doctrine/doctrine-bundle` to `3.4.2`, cleaned up deprecated proxy/mapping options in `config/packages/doctrine.yaml` and `config/packages/webauthn.yaml`, and migrated XML route imports (`framework.yaml`, `web_profiler.yaml`) to PHP format.

### Code Quality & Deprecations
* **Migrated query sorting to `SortDirection` enum:** Replaced deprecated `'ASC'`/`'DESC'` string arguments in `QueryBuilder::orderBy()` and `addOrderBy()` across all repositories, report controllers, and `ActivityFeedProvider` with the native `SortDirection` enum.

### Bug Fixes & Improvements
* **Extracted dedicated `backup` translation domain:** Moved database backup UI and email strings into `translations/backup.de.yaml` and `translations/backup.en.yaml` and updated `BackupController`, `EmailBackupService`, and `templates/admin/backup.html.twig` so page titles and email subjects resolve reliably in production.
* **Improved CLI admin recovery UX:** Simplified `dyddit:admin:recovery` to accept numeric administrator IDs directly from the overview table with an explicit confirmation prompt instead of requiring manual UUID copying.

---

## 2026.12-3 – (2026-12-08)

### Security
* **Fixed DOM-based XSS vulnerability in modals (`js/xss-through-dom`):** Validated form target URLs read from `data-form-action` in `public/js/modal.js` using the `URL` API (enforcing `http:`/`https:` protocols and matching `window.location.origin`) before assigning the `action` attribute to prevent XSS and open redirects.
* **Resolved 70 dependency security advisories:** Addressed all open Dependabot and `composer audit` alerts, including high-severity memory exhaustion (DoS) and certificate validation vulnerabilities in `spomky-labs/cbor-php` and `spomky-labs/pki-framework`.

### Dependencies & System Requirements
* **Upgraded framework to Symfony 7.4 (LTS):** Updated all `symfony/*` components and Symfony Flex recipes (`config/packages/property_info.yaml`) from `7.2.*` to `7.4.*`.
* **Updated WebAuthn and third-party packages:** Upgraded `web-auth/webauthn-lib` and `web-auth/webauthn-symfony-bundle` to `5.3.18`, `spomky-labs/cbor-php` to `3.5.0`, `spomky-labs/pki-framework` to `1.6.4`, `web-auth/cose-lib` to `4.9.0`, `doctrine/migrations` to `3.10.0`, and `phpstan/phpdoc-parser` to `2.6.1`.
* **Raised PHP platform target to 8.4:** Updated `config.platform.php` in `composer.json` from `8.3.99` to `8.4.99`.

### Bug Fixes
* **Fixed passkey registration for invited, existing, and recovery users:** Adapted to the stricter `isKnownToUserProvider()` validation introduced in `web-auth/webauthn-symfony-bundle` `5.3.18` by implementing `UserLoaderInterface` in `UserRepository`, linking it to the `User` entity, and updating `config/packages/security.yaml`. Added a single-pass check bypass during `POST /webauthn/register` so user invitation onboarding, admin recovery, and adding additional passkeys to existing accounts work seamlessly.

### Functionality
Archiving entries in customers, projects and tasks section, search and sort function.

---

## 2026.12-2 – (2026-12-07)
Multi-passkey registration for logged-in users, doctrine.yaml and webauthn.yaml cleanup, required php-curl extension in the installation documentation, and modular language files

---

## 2026.12-1 – *Scatterbrained Santa* (2026-12-06)
Initial stable release of **Dyddit! Standard Edition** for production use.

### Highlights
* **Passkey-First Authentication (WebAuthn / FIDO2):** Passwordless sign-in including multi-passkey management, provider detection (`AAGUID`), optional fallback password, and CLI emergency admin recovery (`dyddit:admin:recovery`).
* **Strict Role Separation:** Clean separation between technical system administration (`Super-Admin`), business administration (`Admin`), and team members (`Member`), with customizable role and hierarchy labels (`DE` / `EN`).
* **3-Level Time Tracking & Inheritance:** Freely customizable hierarchy levels (*Customer → Project → Task*), downward inheritance and snapshotting of hourly rates and currencies, hours/monetary budgets with visual progress bars, and independent client billing vs. member payment statuses.
* **Flexible Time Entry & Editing:** Supports decimal hours, clock format, and minutes, optional start/end times with live bidirectional calculation, configurable rounding increments, and full editing, deletion, and rebooking across tasks.
* **PDF Timesheets & Spreadsheet Exports:** Print-ready A4 PDF reports (`.pdf`) as well as Excel (`.xlsx`) and OpenDocument (`.ods`) exports at both task and customer levels with date range and settlement filters.
* **Zero-Config SQLite & Cronless Backups:** Automatic schema initialization (`WAL` mode), instant ZIP downloads, manual email backups, and automated scheduled email delivery without external server cronjobs.
