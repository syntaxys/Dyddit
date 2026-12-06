# Dyddit! SE – Context: Time Tracking (`CONTEXT_TIMETRACKING`)

## Entities & Repositories
- **`Customer` (`dyddit_customer`) & `CustomerShare` (`dyddit_customer_share`):**
  - `Customer`: `owner` (`User`, `roleId = 1`), `name`, `customerNumber` (optional), `hourlyRate` (nullable), `currency` (nullable), `isArchived`.
  - `CustomerShare`: Allows the `owner` to share a Level 1 record with other content admins (`roleId = 1`) with `read` or `write` permission.
- **`Project` (`dyddit_project`):**
  - `customer` (re-assignable to another writable Level 1 record), `projectNumber` (optional), `name`, `description`, `budgetType` (`null` / `hours` / `amount`), `budgetValue` (nullable), `hourlyRate` (nullable), `currency` (nullable), `status` (`active`, `completed`, `archived`).
- **`Task` (`dyddit_task`) & `TaskAssignment` (`dyddit_task_assignment`):**
  - `Task`: `project` (re-assignable), `name`, `description`, `budgetType`, `budgetValue`, `hourlyRate` (nullable), `currency` (nullable), `status` (`open`, `completed` – completed tasks cannot receive new time entries until reopened).
  - `TaskAssignment`: Explicit assignment of individual tasks to `Member` (`roleId = 2`) users by an admin (`assignedBy`).
- **`TimeEntry` (`dyddit_time_entry`):**
  - `task` (rebookable/movable across open accessible tasks by both Member and Admin), `user`, `workDate`, `startTime` (nullable `HH:MM`), `durationMinutes`, `description`, `billable`, `appliedHourlyRate` (snapshot), `appliedCurrency` (snapshot), `memberPaidAt` (independent personal payment status for Members), `customerBilledAt` (independent client billing status for Admins).

## Routes, Controllers & UI Flows
- **Time Tracking Overview (`/time-tracking` – `TimeTrackingDashboardController`):**
  - Default post-login landing page for both `ROLE_ADMIN` (`1`) and `ROLE_USER` (`2`).
  - Displays the latest 5 time entries grouped per project with direct links to project tasks and task entry details, plus top and bottom `+ Time` buttons opening a responsive `<dialog>` quick-entry modal (with dependent *Project -> Task* filtering for Admins).
- **Basic Settings (`/time-tracking/settings` – `TimeTrackingSettingsController` & `TimeTrackingSettingsProvider`):**
  - Restricted to `ROLE_ADMIN` (`1`), stored per admin account (`tt.admin.<uuid>.*` in `SystemSetting`).
  - Fields: `hourly_rate` (optional), `currency` (default `EUR`), `date_format` (`d.m.Y`, `Y-m-d`, `m/d/Y`), `duration_format` (`decimal` vs. `hhmm`), `rounding_minutes` (`1`, `5`, `10`, `15`, `30`), `billable_default` (bool).
  - Inherited down the hierarchy (`Basic settings` -> `Level 1` -> `Level 2` -> `Level 3`) unless overridden on an entity.
- **Level 1 Customers (`/time-tracking/customers` – `CustomerController` & `CustomerReportController`):**
  - Restricted to `ROLE_ADMIN` (`1`). Manage customers, sharing (`read` / `write`), archiving, and aggregated customer-wide exports/reports (`/time-tracking/customers/{id}/report`).
- **Level 2 Projects (`/time-tracking/projects` – `ProjectController`):**
  - Restricted to `ROLE_ADMIN` (`1`). Modal-based project creation (`#modal-create-project`), visual budget `<progress>` bars (`ok` < 80%, `warn` ≥ 80%, `over` > 100%), and per-project `+ Time` modal (`#modal-add-project-entry`).
- **Level 3 Tasks (`/time-tracking/tasks` – `TaskController`):**
  - Accessible to both `ROLE_ADMIN` (`1`) and `ROLE_USER` (`2`).
  - Admins create tasks via modal (`#modal-create-task`), assign/remove Members, toggle task completion, log time via modal, and navigate to task entry details.
  - Members view only their assigned tasks (showing `assignedBy`, strictly hiding all hourly rates, currencies, and monetary budgets), log time via modal, and open task entry details.
- **Task Time Entries (`/time-tracking/tasks/{id}/entries` – `TaskEntriesController`):**
  - Dedicated detail view for a single task with customer/project/task header, top & bottom `+ Time` modals, edit/delete modal (`#modal-edit-entry`), task rebooking dropdown, independent `customerBilledAt` (Admin) / `memberPaidAt` (Member) toggles, and Export / Report modal triggers.
- **Time Entry Modal & Frontend Helpers (`_entry_modal_fields.html.twig` & `public/js/modal.js`):**
  - Supports flexible duration formats (`1,5`, `01:30`, `90m`), optional `start_time` & `end_time` with live bidirectional calculation against `duration`, and a live rounding notice (`data-rounding-hint`) whenever task rounding exceeds 1 minute.
- **Reporting & Exports (`TimeEntryReportExporter`, `TaskReportController`, `CustomerReportController`):**
  - Generates **Excel (`.xlsx`)** and **OpenDocument (`.ods`)** spreadsheets via `PhpSpreadsheet` as well as print-ready A4 **PDF timesheets** via `Dompdf` (`templates/time_tracking/report_pdf.html.twig`) at both task level (`/time-tracking/tasks/{id}/report`) and customer level (`/time-tracking/customers/{id}/report`), with optional `from`/`to` date range and unbilled/unpaid filters.
  - Strictly strips financial columns and client billing statuses when exported by a `Member` (`ROLE_USER`).
- **Right Activity Aside (`ActivityFeedProvider` & `ActivityFeedExtension`):**
  - Surfaces live budget warnings (`>= 80%`) across projects and tasks plus the 5 latest team entries for Admins, and current-week logged hours + open task count for Members.
