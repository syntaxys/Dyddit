# Dyddit! *Standard Edition*

**Lightweight, self-hosted time tracking and project management built on Symfony 7.4 LTS, PHP 8.5, SQLite, and Passkeys (WebAuthn).**

Dyddit! (*"Did it!"* / *"Geschafft!"*) is designed for freelancers, agencies, and small to medium-sized teams who want full control over their time logs, budgets, and backups—without external database servers, mandatory cloud services, or recurring SaaS subscriptions.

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

## Requirements

* **Web Server:** Nginx or Apache with **HTTPS** enabled (SSL/TLS is mandatory for WebAuthn/Passkeys)
* **PHP:** **8.5** or newer with `pdo_sqlite`, `sqlite3`, `intl`, `mbstring`, `zip`, `xml`, `gd`, `json`, and `openssl`
* **Database:** SQLite 3 (bundled with PHP—no separate database server required)

---

## Quickstart Installation

### Option A: Pre-Packaged Release ZIP (No Console Required)
1. Download `dyddit-standard-edition.zip` (including `vendor/`) from the [Releases](https://github.com/syntaxys/Dyddit) page and extract it on your server.
2. Point your domain or subdomain's document root to the `public/` directory (or see *Subpath Hosting* below).
3. Create a `.env.local` file in the project root (see *Configuration* below) and ensure the web server user (`www-data`) can write to `var/`.
4. Open your URL in a browser—Dyddit! automatically initializes `var/data.db` and guides you through registering the initial Super-Admin at `/setup`.

### Option B: Via Git & Composer
```bash
git clone https://github.com/syntaxys/Dyddit /PATH/TO/Dyddit
cd /PATH/TO/Dyddit
composer install --no-dev --optimize-autoloader
```
Create your `.env.local`, set ownership (`chown -R www-data:www-data .`), clear the cache (`sudo -u www-data php bin/console cache:clear`), and open `/setup` in your browser.

---

## Configuration (`.env.local`)

Create a `.env.local` file next to `.env` to configure your production environment:

```dotenv
APP_ENV=prod
APP_DEBUG=0
APP_SECRET=replace-with-a-32-character-random-hex-string
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"

# Public base URL (including subpath if applicable, without trailing slash)
APP_URL=https://example.com

# WebAuthn / Passkey settings (always use the bare domain without protocol or subpath)
WEBAUTHN_RP_ID=example.com
WEBAUTHN_ALLOWED_ORIGIN=https://example.com
```

> Outgoing SMTP relay settings and email signature footers are configured securely via the web UI under **Administration → Email** (`/admin/email`) and encrypted in SQLite using `AES-256-GCM`.

---

## Subpath Hosting Example (Nginx)

To host Dyddit! under a subpath such as `https://example.com`:

```nginx
location = /dyddit {
    return 301 /dyddit/;
}

location ^~ /dyddit/ {
    alias /PATH/TO/Dyddit/public/;
    try_files \$uri @dyddit_symfony;
}

location @dyddit_symfony {
    fastcgi_pass unix:/run/php/php8.5-fpm.sock;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME /PATH/TO/Dyddit/public/index.php;
    fastcgi_param SCRIPT_NAME /dyddit/index.php;
    fastcgi_param REQUEST_URI \$request_uri;
}
```

---

### Option C: Via Docker & Docker Compose

Dyddit! can be run in a single lightweight container powered by **FrankenPHP (PHP 8.5)** with embedded SQLite.

1. Download `Dockerfile` and `docker-compose.yml` (or clone the repository) into a dedicated directory on your server.
2. Adjust the environment variables in `docker-compose.yml`—especially `APP_SECRET`, `APP_URL`, `WEBAUTHN_RP_ID`, and `WEBAUTHN_ALLOWED_ORIGIN`.
3. Start the container:

```bash
docker compose up -d
```

4. Open your configured HTTPS domain in a browser to complete the initial Super-Admin registration at `/setup`. All SQLite data, logs, and backups are persisted inside the `dyddit_data` Docker volume (`/app/var`).

> **Important Note on HTTPS / SSL (Mandatory for Passkeys):**  
> Because Dyddit! relies on **WebAuthn / Passkeys**, browsers strictly require a valid **HTTPS connection** (except on `localhost`). The default Docker setup exposes plain HTTP on port `8080` and is intended to be placed behind an SSL-terminating reverse proxy such as **Caddy**, **Traefik**, **Nginx**, or **Nginx Proxy Manager** that forwards traffic to `http://localhost:8080`.

---

## CLI Commands

* **Emergency Admin Recovery:** Generates a 15-minute one-time link to register a new passkey if an administrator loses access to their device:
  ```bash
  sudo -u www-data php bin/console dyddit:admin:recovery
  ```

---

## Documentation & Architecture

* **User & Admin Manual:** Available in German (`docs/manual/de/`) and English (`docs/manual/en/`) as well as in-app under `/docs`.
* **Architecture & Module Context:** See [`ARCHITECTURE.md`](docs/ARCHITECTURE.md), [`CONTEXT.md`](docs/AssistedDevelopment/CONTEXT.md), [`CONTEXT_AUTH.md`](docs/AssistedDevelopment/CONTEXT_AUTH.md), [`CONTEXT_ROLES.md`](docs/AssistedDevelopment/CONTEXT_ROLES.md), and [`CONTEXT_TIMETRACKING.md`](docs/AssistedDevelopment/CONTEXT_TIMETRACKING.md).

---

## License

Released under the **MIT License**. See [`LICENSE`](LICENSE) for details.
