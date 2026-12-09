# Dyddit! Standard Edition – System Architecture

## 1. Overview & Core Principles
**Dyddit! Standard Edition** is a lightweight, self-hosted web application for collaborative project time tracking built on **Symfony 7.4** and **PHP 8.5**.

The architecture follows four core principles:
1. **Zero-Config Operation:** SQLite (`var/data.db` in WAL mode with `busy_timeout = 5000` and `foreign_keys = ON`) as an embedded database without an external database server; automatic schema initialization and incremental column updates on first request (`DatabaseInitializer`).
2. **Passkey-First Security:** Modern WebAuthn authentication (FIDO2 / Passkeys) as the primary sign-in method, complemented by an optional fallback password (minimum 10 characters), one-time recovery codes, and a CLI emergency recovery mechanism (`dyddit:admin:recovery`).
3. **Strict Separation of System and Content Administration:** Inspired by proven CMS concepts (such as Contao), Dyddit! strictly separates technical system administrators (`roleId = 0`) from business content administrators (`roleId = 1`) and team members (`roleId = 2`).
4. **Clean Layered & Trait-Based Structure:** All domain classes reside in the `Syntaxys\Dyddit\StandardEdition\` namespace.

---

## 2. Directory Structure

```text
Dyddit/
├── config/
│   ├── packages/
│   │   ├── security.yaml              # Firewall, role hierarchy, access control, UserChecker
│   │   └── webauthn.yaml              # WebAuthn RP ID, origins, creation & request profiles
│   └── routes/
│       └── webauthn_routes.yaml       # Bundle endpoints (/webauthn/register/*, /webauthn/login/*)
├── docs/
│   └── manual/
│       └── de/                        # Public user & admin manual (Markdown)
├── public/
│   ├── css/
│   │   ├── base.css                   # Design tokens, form grids & base typography
│   │   ├── layout.css                 # App shell (navigation, main area, right activity aside, footer)
│   │   ├── components.css             # Cards, badges, budget progress bars & responsive <dialog> modals
│   │   └── dyddit.css                 # Entry stylesheet importing base, layout, and components
│   └── js/
│       ├── auth.js                    # WebAuthn frontend logic (Setup, Login, Recovery, Invite)
│       └── modal.js                   # Generic <dialog> modals, project->task filter, time-range calculator & session check
├── src/
│   └── StandardEdition/
│       ├── Command/                   # CLI commands (e.g., dyddit:admin:recovery)
│       ├── Controller/
│       │   ├── Traits/                # TaskTimeEntryActionsTrait
│       │   └── *.php                  # Security, Settings, Admin, TimeTracking (Dashboard, Customers, Projects, Tasks, TaskEntries, Reports), Docs, Dashboard
│       ├── Entity/
│       │   ├── Traits/                # UserProfileTrait, UserEmailTrait, UserAuthenticationTrait
│       │   ├── User.php
│       │   ├── WebauthnCredential.php
│       │   ├── SystemSetting.php
│       │   ├── Customer.php
│       │   ├── CustomerShare.php
│       │   ├── Project.php
│       │   ├── Task.php
│       │   ├── TaskAssignment.php
│       │   ├── TimeEntry.php
│       │   └── ActivityLog.php
│       ├── EventSubscriber/           # Kernel event subscribers (e.g., AutoBackupSubscriber)
│       ├── Repository/                # Doctrine repositories incl. WebAuthn adapters & ring-buffer log
│       ├── Security/                  # LoginEntryPoint, UserChecker
│       ├── Service/                   # DatabaseInitializer, BackupService, EmailBackupService, DydditMailer, SecretCipher, RoleLabelProvider, TimeTrackingSettingsProvider, TimeTrackingHelper, TimeEntryReportExporter, ActivityFeedProvider, PasskeyMetadataResolver, LocaleProvider
│       └── Twig/                      # Twig extensions (AppLabelsExtension, ActivityFeedExtension)
├── templates/
│   ├── admin/                         # System & user admin templates (users, labels, backup, email)
│   ├── security/                      # Authentication template (auth.html.twig)
│   ├── settings/                      # Profile & security settings (general, security)
│   ├── time_tracking/                 # Dashboard, defaults, customers, projects, tasks, entry details, modal partial & PDF report template
│   └── app_layout.html.twig           # Central app shell with navigation, right activity aside & footer
├── translations/
│   ├── messages.de.yaml               # German UI, report & system translations
│   └── messages.en.yaml               # English UI, report & system translations
└── var/
    └── data.db                        # SQLite database (plus .db-wal / .db-shm in WAL mode)
```
## 3. Role & Permission Model

Permission levels are permanently anchored via numeric IDs (`User::$roleId`), while their displayed names are freely configurable per language via `SystemSetting` (`role.0.label.{locale}`, `role.1.label.{locale}`, `role.2.label.{locale}`, managed under `/admin/labels` and resolved through `RoleLabelProvider`):

| Role ID | Symfony Role | Default Label | Post-Login Landing & Responsibilities |
| :--- | :--- | :--- | :--- |
| **`0`** | `ROLE_SUPER_ADMIN` | *Super-Admin* | Lands on `/settings/general`. Exclusively technical system & user administration (`/admin/users`, `/admin/labels`, `/admin/backup`, `/admin/email`). **No** access to business content (`/time-tracking/*`). |
| **`1`** | `ROLE_ADMIN` | *Admin* | Lands on `/time-tracking` (Time Tracking Overview). Full access to business content (`Customer`, `Project`, `Task`, `TimeEntry`), reports/exports, and inviting/managing `Member` accounts (`roleId = 2`). |
| **`2`** | `ROLE_USER` | *Member* | Lands on `/time-tracking` (Time Tracking Overview). Works within assigned tasks, logs/edits own time entries, tracks personal payment status, and exports personal timesheets. No access to `/admin/*`, hourly rates, or budgets. |

### Security & Self-Protection Rules
* **No Downward Role Inheritance:** In `security.yaml`, `ROLE_SUPER_ADMIN` does **not** inherit `ROLE_ADMIN`. This keeps business content management strictly separated from system administration.
* **Account Lockout (`UserChecker`):** Disabled users (`isActive = false`) are immediately rejected during passkey login, password login, and on active sessions.
* **Admin Self-Protection:** No user can disable, delete, or change the role of their own account. The last active Super-Admin (`roleId = 0`) is protected against downgrading, deactivation, and deletion.
* **Profile Lockout Protection:** A passkey can only be deleted if at least one other passkey or a configured password remains (and vice versa).

---

## 4. Authentication & Invitation Flows

### 4.1 Initial Setup (`/setup`)
* As long as no user exists (`UserRepository::hasAnyUser() === false`), `/login` automatically redirects to `/setup`.
* The first user registers their passkey and is automatically assigned `roleId = 0` (`ROLE_SUPER_ADMIN`).

### 4.2 Invitation Workflow (`/admin/users` → `/invite/{token}`)
1. A Super-Admin (`0`) can invite users of levels `0`, `1`, or `2`; an Admin (`1`) can invite `Member` (`2`) accounts only.
2. The system generates a one-time token (`invitationToken`) valid for 7 days, logs the invitation in `ActivityLog` (visible to Super-Admins in the right activity aside), and sends an invitation email if SMTP is configured (alternatively, the invitation link can be copied directly from the UI).
3. Upon opening `/invite/{token}`, the invited user activates their account either via:
   * **Passkey Registration** (`WebauthnUserRepository::saveUserEntity()` links the credential's `userHandle` to the invited `User`), or
   * **Password Setup** (minimum 10 characters).
4. Activation sets `emailVerifiedAt` and clears `invitationToken`. If another user is already signed in within the same browser, the UI offers a dedicated account-switch option (`/invite/{token}/switch-account`). Invalid or expired links redirect cleanly to `/login` with a flash message.

### 4.3 Emergency Recovery
* **Password Reset (`/reset-password`):** Sends a 1-hour reset link to the primary or verified backup email address.
* **CLI Admin Recovery:** `php8.3 bin/console dyddit:admin:recovery` generates a 15-minute one-time recovery link (`/recovery/{token}`), allowing a Super-Admin to update their email address (if needed) and register a new passkey without losing existing passkeys.

---

## 5. Cryptography, Email Delivery & Backups
* **SecretCipher:** Sensitive configuration values (such as `smtp.password` in `dyddit_system_setting`) are symmetrically encrypted with **AES-256-GCM** using `APP_SECRET`.
* **DydditMailer:** Dynamically builds the SMTP transport at runtime from stored `SystemSetting` values and automatically appends the configured plain-text and HTML signature footer to outgoing emails.
* **BackupService & EmailBackupService (`AutoBackupSubscriber`):** Creates consistent SQLite snapshots via `VACUUM INTO` packaged as ZIP archives for browser download, manual email delivery, and cronless scheduled email delivery triggered on `KernelEvents::TERMINATE` (after the HTTP response has been sent).

---

## 6. Domain Model & Time Tracking Hierarchy
Locale-aware configurable 3-level hierarchy (`dyddit_labels`, managed under `/admin/labels`) plus time entries:
`Level 1 (Customer)` -> `Level 2 (Project)` -> `Level 3 (Task)` -> `TimeEntry`
* **Inheritance & Rate Snapshots:** Hourly rates and currencies inherit down the chain (`Basic settings` -> `Level 1` -> `Level 2` -> `Level 3`) unless overridden on a specific entity, and are captured as immutable snapshots (`appliedHourlyRate`, `appliedCurrency`) on `TimeEntry` records.
* **Budgets & Visual Progress:** `Project` and `Task` entities support optional `hours` or `amount` budgets rendered via native `<progress>` bars (`ok` < 80%, `warn` ≥ 80%, `over` > 100%).
* **Multi-Admin Sharing (`CustomerShare`):** Content admins (`roleId = 1`) own their Level 1 records and can grant other content admins `read` or `write` access.
* **Member Assignments (`TaskAssignment`):** Content admins explicitly assign individual tasks to `Member` (`roleId = 2`) users (`assignedBy`). Members never see hourly rates, currencies, or monetary budgets.
* **Flexible Time Entry & Editing:** `TimeEntry` records support date, optional `startTime` (with live start/end time ↔ duration calculation in `modal.js`), automatic rounding (`TimeTrackingHelper::resolveEntryMinutes`), editing/deletion, rebooking across tasks, and independent settlement statuses (`memberPaidAt` vs. `customerBilledAt`).
* **Responsive `<dialog>` Modals:** Creation, quick time logging, editing, and export/report filter dialogs use native HTML `<dialog>` elements styled as centered modals on desktop and thumb-friendly bottom sheets on mobile (`<= 600px`), including background session-expiry checks.
* **Reporting & Exports (`TimeEntryReportExporter`):** Generates downloadable **Excel (`.xlsx`)**, **OpenDocument (`.ods`)**, and **A4 PDF timesheets (`Dompdf`)** per task (`TaskReportController`) and aggregated across all projects/tasks per customer (`CustomerReportController`), with optional date range and unbilled/unpaid filters.
* **Role-Based Right Activity Aside (`ActivityFeedProvider` & `ActivityFeedExtension`):**
  * **Super-Admin (`0`):** Self-pruning 100-row ring buffer (`ActivityLog` / `dyddit_activity_log`) displaying recent system and user invitation events.
  * **Admin (`1`):** Live budget warnings (`>= 80%`) across projects and tasks plus the 5 most recent team time entries.
  * **Member (`2`):** Live summary of hours logged in the current week and open assigned tasks.

---

## 7. Implementation Roadmap & Status
- [x] Symfony skeleton & Nginx subdirectory/vHost-ready setup (`/dyddit/`)
- [x] `StandardEdition` namespace (`Syntaxys\Dyddit\StandardEdition\`) & directory structure
- [x] SQLite database in WAL mode with automatic schema initialization & incremental column updates (`DatabaseInitializer`)
- [x] Passwordless Passkey registration/login & User 0 (`ROLE_SUPER_ADMIN`) setup
- [x] Classic email/password login, password reset & CLI admin recovery (`dyddit:admin:recovery`)
- [x] 3-column application shell (Header, Left Navigation, Main Content, Right Activity Aside, Footer)
- [x] User general settings (personal details, dynamic contact channels, primary & backup email verification, automatic `LocaleProvider` language switching)
- [x] Multi-passkey management (device/provider detection via `AAGUID`, current-session badge, rename, add, delete with lockout protection)
- [x] Contao-inspired role model (`0` Super-Admin, `1` Admin, `2` Member), locale-aware label management (`/admin/labels`), and user invitation/management (`/admin/users`)
- [x] Local ZIP database backup (`VACUUM INTO`), manual email backup & cronless scheduled email backup (`AutoBackupSubscriber`)
- [x] Time tracking basic settings (`/time-tracking/settings` per content admin: default rate, currency, date/duration format, rounding, billable default)
- [x] **Time-Tracking Hierarchy (Levels 1 & 2)**: `Customer` (+ `CustomerShare`) and `Project` entities, repositories, budget tracking, and modal-driven admin views
- [x] **Tasks, Assignments & Time Entries (Level 3)**: `Task`, `TaskAssignment`, `TimeEntry` (incl. optional start/end times, edit/delete modal, rebooking across tasks, and independent paid/billed statuses)
- [x] **Time Tracking Overview & Responsive Modals**: Role-specific `/time-tracking` dashboard (last 5 entries per project + quick-entry modal) for Admins and Members without exposing financial data to Members
- [x] **Reporting & Exports**: Print-ready PDF timesheets (`Dompdf`) and spreadsheet exports (`XLSX`, `ODS` via `PhpSpreadsheet`) per task and per customer with period and settlement filters
- [ ] **Optional Future Enhancement**: CLI importer for migrating legacy Nextcloud TimeManager datasets


