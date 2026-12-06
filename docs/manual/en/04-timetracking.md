# Time Tracking, Budgets & Reports

Time tracking in **Dyddit!** is clearly structured into three customizable hierarchy levels (default names: **Customer → Project → Task**) and strictly separates the view for **Content Administrators (Admin)** and **Team Members (Member)**.

---

## 1. Time Tracking Overview (`/time-tracking`)
After signing in, both *Admins* and *Members* land directly on the **Time Tracking Overview**:
* **Quick Entry (`+ Time`):** The top and bottom action buttons open the responsive time-entry dialog (rendered as a centered modal on desktop screens and a thumb-friendly bottom sheet on smartphones).
* **Recent Entries per Project:** Displays the 5 most recent time entries per project with direct links to the project's full task list or to an individual task's details.
* **Right Activity Aside:**
  * *Admins* see automatic **budget warnings** here (as soon as a project or task reaches ≥ 80% or > 100% utilization) as well as the 5 latest entries logged by their team.
  * *Members* see an at-a-glance summary of their hours logged during the current week and the count of their open assigned tasks.

---

## 2. Basic Defaults & Inheritance (Admins Only)
Under **Time Tracking → Basic Defaults** (`/time-tracking/settings`), each Content Administrator configures their personal default preferences:
* **Default Hourly Rate & Currency** (e.g., `85.00 EUR`)
* **Date Format** (`31.12.2026`, `2026-12-31`, or `12/31/2026`)
* **Duration Display** (`Decimal hours`, e.g., `1.50 h`, or `Hours:Minutes`, e.g., `01:30`)
* **Rounding Increment** (`Exact to the minute` or automatic rounding up to full `5`, `10`, `15`, or `30` minutes)
* **Default Billable Status** (*Billable by default*)

### Inheritance Chain
Hourly rate and currency are automatically inherited from top to bottom:
`Basic Defaults` → `Level 1 (Customer)` → `Level 2 (Project)` → `Level 3 (Task)`

As soon as a custom hourly rate or currency is configured on any level, that value overrides the parent setting for all items below it. When saving a time entry, the currently effective hourly rate and currency are permanently captured on the record so that future rate changes never distort historical billing.

---

## 3. Managing Customers, Projects & Tasks (Admins)
* **Customers (`/time-tracking/customers`):**
  * Create, edit, and archive customers.
  * **Multi-Admin Collaboration:** The owner of a customer can share it with other Content Administrators with **Read** or **Write** access.
  * **Aggregated Reporting:** Using **Export** and **Report** directly on a customer generates consolidated outputs across all projects and tasks belonging to that customer.
* **Projects (`/time-tracking/projects`):**
  * Create new projects via `+ Create Project` and optionally assign an **hours or monetary budget**.
  * A color-coded progress bar displays utilization live (Green < 80%, Yellow ≥ 80%, Red > 100%).
  * Click `+ Time` directly on a project to log time against any open task in that project.
* **Tasks (`/time-tracking/tasks`):**
  * Create tasks, optionally configure a task-specific budget or hourly rate, and grant access to individual *Members* via **Assign Member**.
  * Completed tasks can be locked via **Complete** so no accidental entries can be logged (and reopened at any time if needed).

---

## 4. Logging, Editing & Settling Time Entries

### Flexible Time Input in the Modal
When logging or editing a time entry, the following input options are available:
* **Duration in Three Formats:** Decimal (`1.5` or `1,5`), clock format (`01:30`), or minutes (`90m`).
* **Optional Start and End Times:** Entering both *Start time* and *End time* automatically calculates the duration. Conversely, entering a *Start time* and *Duration* automatically fills in the end time.
* **Live Rounding Notice:** If a rounding increment (e.g., 15 minutes) is active for the selected task, an informational hint appears right below the duration input.

### Task Entry Details (`/time-tracking/tasks/{id}/entries`)
Clicking **Time Entries (Count)** opens the full itemized list for a task:
* **Edit & Delete:** Existing entries can be updated via **Edit** (date, start/end time, duration, description, and billable flag) or deleted if needed.
* **Rebook / Move:** Entries logged to the wrong task can be moved directly to another open task using the target task selector.
* **Independent Settlement Statuses:**
  * *Admins* mark entries as **Billed** toward the end client.
  * *Members* independently mark their own entries as **Paid** for their personal tracking.

---

## 5. PDF Timesheets & Spreadsheet Exports (`.xlsx` / `.ods`)
Both at the **individual task** level and aggregated for an **entire customer**, two output formats are available:
* **Export (`.xlsx` & `.ods`):** Generates a formatted spreadsheet for Microsoft Excel or LibreOffice Calc containing itemized entries and a total row.
* **Report (`.pdf`):** Creates a print-ready A4 timesheet with header metadata, period, itemized table, total summary, and signature blocks for both provider and client.

Before downloading, the filter modal lets you optionally narrow down the **Date Range (From – To)** and restrict the output to **unbilled** (Admins) or **unpaid** (Members) entries. *Members* only ever see and export their own time entries without hourly rates or monetary amounts.
