# Changelog

## 2026.12-2 – (2026-12-07)
Multi-passkey registration for logged-in users, doctrine.yaml and webauthn.yaml cleanup, required php-curl extension in the installation documentation, and modular language files

## 2026.12-1 – *Scatterbrained Santa* (2026-12-06)
Initial stable release of **Dyddit! Standard Edition** for production use.

### Highlights
* **Passkey-First Authentication (WebAuthn / FIDO2):** Passwordless sign-in including multi-passkey management, provider detection (`AAGUID`), optional fallback password, and CLI emergency admin recovery (`dyddit:admin:recovery`).
* **Strict Role Separation:** Clean separation between technical system administration (`Super-Admin`), business administration (`Admin`), and team members (`Member`), with customizable role and hierarchy labels (`DE` / `EN`).
* **3-Level Time Tracking & Inheritance:** Freely customizable hierarchy levels (*Customer → Project → Task*), downward inheritance and snapshotting of hourly rates and currencies, hours/monetary budgets with visual progress bars, and independent client billing vs. member payment statuses.
* **Flexible Time Entry & Editing:** Supports decimal hours, clock format, and minutes, optional start/end times with live bidirectional calculation, configurable rounding increments, and full editing, deletion, and rebooking across tasks.
* **PDF Timesheets & Spreadsheet Exports:** Print-ready A4 PDF reports (`.pdf`) as well as Excel (`.xlsx`) and OpenDocument (`.ods`) exports at both task and customer levels with date range and settlement filters.
* **Zero-Config SQLite & Cronless Backups:** Automatic schema initialization (`WAL` mode), instant ZIP downloads, manual email backups, and automated scheduled email delivery without external server cronjobs.
