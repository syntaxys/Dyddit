# Dyddit! SE – Context: Roles, Labels & User Management (`CONTEXT_ROLES`)

## Role Model (Numeric IDs `0`, `1`, `2`)
- **`0` (`ROLE_SUPER_ADMIN`, default label: `Super-Admin`):**
  - Lands on `/settings/general` after login.
  - Responsible exclusively for technical system administration (`/admin/users`, `/admin/labels`, `/admin/backup`, `/admin/email`).
  - **Strict separation:** In `security.yaml`, `ROLE_SUPER_ADMIN` does **not** inherit `ROLE_ADMIN` and has no access to business content (`/time-tracking/*`).
- **`1` (`ROLE_ADMIN`, default label: `Admin`):**
  - Lands on `/time-tracking` after login.
  - Responsible for business content (`Time Tracking`), budget monitoring, reports/exports, and inviting/managing `Member` accounts (`roleId = 2`) under `/admin/users`.
- **`2` (`ROLE_USER`, default label: `Member`):**
  - Lands on `/time-tracking` after login.
  - Standard team member; works within assigned tasks (logs, edits, deletes, and rebooks own time entries, tracks personal payment status, and exports personal timesheets) without access to `/admin/*`, hourly rates, or budgets.

## Locale-Aware Label Management (`/admin/labels`)
- **`RoleLabelProvider` & `AppLabelsExtension`:**
  - Resolves and stores customizable role names (`role.0.label.{locale}`, `role.1.label.{locale}`, `role.2.label.{locale}`) and hierarchy labels (`hierarchy.level1_singular/plural.{locale}`, `hierarchy.level2_singular/plural.{locale}`, `hierarchy.level3_singular/plural.{locale}`) per language (`de` / `en`) in `SystemSetting`, falling back to `labels.role.*` and `labels.hierarchy.*` translations in `messages.{locale}.yaml`.
  - Exposes `dyddit_labels` and `dyddit_roles` globally in all Twig templates according to the active user's preferred locale.
- **`AdminLabelsController` (`/admin/labels`):** Restricted to `ROLE_SUPER_ADMIN`; saves custom overrides for the currently active profile language.

## User Management (`/admin/users` – `AdminUserController`)
- Super-Admins (`0`) can invite all roles (`0`, `1`, `2`), change roles, enable/disable accounts, and permanently delete test/unlinked users (including their passkeys).
- Admins (`1`) can invite `Member` (`2`) accounts only, enable/disable them, and renew pending invitations.
- **Activity Logging (`ActivityLog` / `dyddit_activity_log`):** User invitations and invitation renewals are recorded in a self-pruning 100-row ring buffer (`ActivityLogRepository`) and surfaced to Super-Admins in the right activity aside (`dyddit_aside_feed`).
- **Self-protection:** Users cannot disable, delete, or change the role of their own account; the last active Super-Admin (`0`) is always protected.
