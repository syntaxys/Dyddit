# Changelog

## 2026.12-7.5 – (2026-12-31)
This minor version has not been published as a release file; please download the ZIP file directly from the `main` branch if required. In a running installation, using `composer update --with-all-dependencies` is sufficient to update the dependencies.

### Security / Bug fixes
* Symfony framework and dependencies updated.

## 2026.12-7.4 – (2026-12-30)
This minor version has not been published as a release file; please download the ZIP file directly from the `main` branch if required. In a running installation, using `composer update --with-all-dependencies` is sufficient to update the dependencies.

### Security / Bug fixes
Dependencies and Symfony framework updated:
* `league/commonmark` to `2.12.2`
* `egulias/email-validator` to `4.0.7`
* `masterminds/html5` to `2.15.1`
* `phpoffice/phpspreadsheet` to `5.14.0`
* `phpunit/php-code-coverage` to `12.5.12`
* `phpunit/phpunit` to `12.5.52`
* `web-auth/webauthn-lib` to `5.4.4`
* `web-auth/webauthn-symfony-bundle` to `5.4.4`

## 2026.12-7.3 – (2026-12-27)
This minor version has not been published as a release file; please download the ZIP file directly from the `main` branch if required. In a running installation, using `composer update --with-all-dependencies` is sufficient to update the dependencies.

### Security / Bug fixes
Dependencies and Symfony framework updated:
* `league/commonmark` to `2.11.5`
* `nette/utils` to `4.1.7`
* `phpdocumentor/type-resolver` to `2.1.1`
* `phpunit/php-code-coverage` to `12.5.11`
* `phpunit/phpunit` to `12.5.51`
* `sebastian/global-state` to `8.0.5`
* `web-auth/webauthn-lib` to `5.4.1`
* `web-auth/webauthn-symfony-bundle` to `5.4.1`

## 2026.12-7.2 – (2026-12-25)
This minor version has not been published as a release file; please download the ZIP file directly from the `main` branch if required. In a running installation, using `composer update --with-all-dependencies` is sufficient to update the dependencies.

### Security / Bug fixes
Dependencies and Symfony framework updated:
* `league/commonmark` to `2.11.4`
* `spomky-labs/aes-key-wrap` to `7.0.2`
* `spomky-labs/cbor-php` to `3.5.1`
* `spomky-labs/pki-framework` to `1.7.0`
* `web-auth/cose-lib` to `4.9.1`
* `web-auth/webauthn-lib` to `5.4.0`
* `web-auth/webauthn-symfony-bundle` to `5.4.0`

## 2026.12-7.1 – (2026-12-24)
This minor version has not been published as a release file; please download the ZIP file directly from the `main` branch if required. In a running installation, using `composer update --with-all-dependencies` is sufficient to update the dependencies.

### Security / Bug fixes
Dependencies and Symfony framework: Updated `league/commonmark` to `2.11.2` and `spomky-labs/pki-framework` to `1.6.5`.

## 2026.12-7 – (2026-12-23)

### Changed
Form and navigation in `docs` fixed, added FavIcons.

### Security / Bug fixes
Dependencies and Symfony framework: Updated `sebastian/diff` to `7.0.2`, `staabm/side-effects-detector` to `1.0.6` and `twig/extra-bundle` to `3.32.0`.

---

## 2026.12-6 – (2026-12-22)

### Added
* **Universal Docker Setup (Subdomain & Subpath):** Added `Caddyfile` with trusted proxy forwarding and `docker-entrypoint.sh` for automatic generation of `APP_SECRET` as well as automatic derivation of `WEBAUTHN_RP_ID` and `WEBAUTHN_ALLOWED_ORIGIN` from `APP_URL`.
* **Native Subpath Prefix Support:** Added automatic proxy header trust in `public/index.php` when `X-Forwarded-Prefix` is present, allowing seamless operation behind reverse proxies under subpaths (e.g., `/dyddit`) without custom rewrite rules.
* **Expanded Bilingual Installation Guides (`DE` / `EN`):** Split installation documentation into dedicated guides for Release ZIP, Git/Composer, Docker Compose, and standalone `systemd` (FrankenPHP) setups, including Nginx and Apache 2 reverse proxy examples as well as update instructions.

### Changed
* **Consolidated Frontend JavaScript:** Merged `auth.js`, `assets.js`, `entity-list-filter.js`, and `modal.js` into a single, redundancy-free `public/js/dyddit.js` with `BASE_PATH` URL resolution (`<meta name="app-base">`).
* **Streamlined `Dockerfile` & `docker-compose.yml`:** Renamed `Dockerfile.txt` to `Dockerfile`, configured persistent bind-mounting (`./var:/Dyddit/var`), and enabled `.env.local` support for zero-edit container deployments.
* **Concise `README.md`:** Focused the main repository README on core features, technical requirements, and deployment options, linking directly to the detailed bilingual manual.

### Security
Dependencies and Symfony framework: Updated `twig/twig` to `3.32.1` (CVE-2026-156285, CVE-2026-156286, CVE-2026-156287, CVE-2026-156288) and `league/commonmark` to `2.11.1` (GHSA-3jp3-hwvj-8g9p).

---

## 2026.12-5 – (2026-12-11)
* Added: pre-configured **.htaccess** and **docker-compose.yml**, a [SECURITY.md](SECURITY.md) and a language switch to the login mask. Configuration recommendations have been added to the documentation.
* Screenshots providing a preview of the application without the need for installation.

---

## 2026.12-4 – (2026-12-09)

### Dependencies & System Requirements
**Upgraded DoctrineBundle to 3.4 & modernized configuration:** Updated `doctrine/doctrine-bundle` to `3.4.2`, cleaned up deprecated proxy/mapping options in `config/packages/doctrine.yaml` and `config/packages/webauthn.yaml`, and migrated XML route imports (`framework.yaml`, `web_profiler.yaml`) to PHP format.

### Code Quality & Deprecations
**Migrated query sorting to `SortDirection` enum:** Replaced deprecated `'ASC'`/`'DESC'` string arguments in `QueryBuilder::orderBy()` and `addOrderBy()` across all repositories, report controllers, and `ActivityFeedProvider` with the native `SortDirection` enum.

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
* Archiving entries in customers, projects and tasks section, search and sort function.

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
