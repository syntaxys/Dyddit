# Dyddit! *Standard Edition*

![Dyddit! SE Banner](public/images/Dyddit_Banner.jpg)

**Lightweight, self-hosted time tracking and project management built on Symfony 7.4 LTS, PHP 8.5, SQLite, and Passkeys (WebAuthn).**

Dyddit! (*"Did it!"* / *"Geschafft!"*) is designed for freelancers, agencies, and small to medium-sized teams who want full control over their time logs, budgets, and backups—without external database servers, mandatory cloud services, or recurring SaaS subscriptions.

### Background
* [I developed](https://github.com/syntaxys) this Symfony app for my own use. It is both an exploration of ‘vibe coding’ and, above all, a project driven by my personal enjoyment of programming since more than 30 years.
* I published it at some point to share it with anyone who might be interested. I’d be very grateful for any constructive feedback, and I hope you find this app useful too.
* The source code is by no means in perfect condition, but I take great care to keep the design separate from the functionality. The source code is largely undocumented in order to keep it lean. However, the development process is documented as precisely as possible in the CONTEXT_*.md files.

---

## Key Features

* **Passkey-First Authentication (WebAuthn / FIDO2):** Passwordless sign-in via Touch ID, Face ID, Windows Hello, 1Password, Bitwarden, or hardware security keys—with multi-passkey management, provider detection (`AAGUID`), optional fallback password, and a CLI emergency recovery command.
* **Strict Role Separation (Contao-Inspired):**
  * **Super-Admin (`0`):** Technical system & user administration, SMTP configuration, backups, and customizable role/hierarchy labels (no access to business data).
  * **Admin (`1`):** Manages customers, projects, tasks, budgets, hourly rates, team assignments, billing status, and reports.
  * **Member (`2`):** Logs, edits, and rebooks time entries within assigned tasks, tracks personal payment status, and exports personal timesheets—without seeing hourly rates or monetary budgets.
* **Customizable 3-Level Hierarchy & Inheritance:** Freely rename *Level 1 (Customer) → Level 2 (Project) → Level 3 (Task)* per language (`DE` / `EN`). Hourly rates and currencies inherit down the chain and are snapshotted onto each time entry.
* **Flexible Time Logging & Live Budgets:** Supports decimal (`1.5`), clock (`01:30`), and minute (`90m`) inputs, optional start/end times with automatic duration calculation, configurable rounding increments, and visual `<progress>` budget bars.
* **Print-Ready PDF Timesheets & Spreadsheet Exports:** Export itemized or aggregated customer/task reports as **PDF** (`Dompdf`), **Excel (`.xlsx`)**, or **OpenDocument (`.ods`)** (`PhpSpreadsheet`) with date range and settlement filters.
* **Zero-Config SQLite & Cronless Backups:** Runs on embedded SQLite (`WAL` mode) with automatic schema initialization on first request, instant ZIP downloads (`VACUUM INTO`), and automated scheduled email backups without server cronjobs.
* **Built-in Bilingual Manual (`DE` / `EN`):** Integrated Markdown documentation available directly inside the application under `/docs`.

### Screenshots

![Dyddit Frontend Overview](docs/images/Dyddit.png)

[More Screenshots (Budgets, Passkeys, Reports & Settings)](docs/images/)

---

## Technical Stack & Requirements

* **Framework & Runtime:** Symfony 7.4 LTS on **PHP 8.5+** (`pdo_sqlite`, `sqlite3`, `intl`, `mbstring`, `zip`, `xml`, `gd`, `json`, `openssl`)
* **Database:** Embedded **SQLite 3** (`WAL` mode—no external database server required)
* **Web Server & HTTPS:** Nginx, Apache, or FrankenPHP/Caddy with **HTTPS enabled** (SSL/TLS is mandatory for WebAuthn/Passkeys)
* **Client:** Any modern browser with WebAuthn / Passkey support (Safari, Firefox, Chrome, Edge)

---

## Deployment Options & Installation

Dyddit! supports both **dedicated subdomains** and **subpath hosting** (e.g., `/dyddit`) across four flexible deployment methods. Full step-by-step guides are available in the bilingual manual:

* **Option A — Pre-Packaged Release ZIP (No Console Required):**  
  Extract the release archive including `vendor/`, point your web root to `public/`, and configure `.env.local`.  
  → [English Guide](docs/manual/en/02-installation-1-zip.md) · [Deutsche Anleitung](docs/manual/de/02-installation-1-zip.md)
* **Option B — Traditional Setup via Git & Composer:**  
  Clone the repository, install dependencies via Composer, and configure Nginx or Apache.  
  → [English Guide](docs/manual/en/02-installation-2-clone.md) · [Deutsche Anleitung](docs/manual/de/02-installation-2-clone.md)
* **Option C — Containerized via Docker & Docker Compose (FrankenPHP):**  
  Single-container setup with automatic `APP_SECRET` and WebAuthn origin derivation—works out of the box for both subdomains and subpaths.  
  → [English Guide](docs/manual/en/02-installation-3-docker.md) · [Deutsche Anleitung](docs/manual/de/02-installation-3-docker.md)
* **Option D — Standalone Linux Systemd Service (FrankenPHP):**  
  Run directly as a native `systemd` service without Docker or PHP-FPM.  
  → [English Guide](docs/manual/en/02-installation-4-systemd.md) · [Deutsche Anleitung](docs/manual/de/02-installation-4-systemd.md)

*(See [System Requirements & Configuration Overview](docs/manual/en/02-installation.md) for `.env.local` details and web server templates.)*

---

## CLI Commands

* **Emergency Admin Recovery:** Generates a 15-minute one-time link to register a new passkey if an administrator loses access to their device:
  ```bash
  sudo -u www-data php bin/console dyddit:admin:recovery
  ```

---

## Documentation & Architecture

* **User & Admin Manual:** Available in [English (`docs/manual/en/`)](docs/manual/en/) and [German (`docs/manual/de/`)](docs/manual/de/), as well as in-app under `/docs`.
* **Architecture & Module Context:** See [`ARCHITECTURE.md`](docs/ARCHITECTURE.md), [`CONTEXT.md`](docs/AssistedDevelopment/CONTEXT.md), [`CONTEXT_AUTH.md`](docs/AssistedDevelopment/CONTEXT_AUTH.md), [`CONTEXT_ROLES.md`](docs/AssistedDevelopment/CONTEXT_ROLES.md), and [`CONTEXT_TIMETRACKING.md`](docs/AssistedDevelopment/CONTEXT_TIMETRACKING.md).

---

## License

Released under the **MIT License**. See [`LICENSE`](LICENSE) for details.
