# System Requirements & Installation

To run **Dyddit! *Standard Edition***, you only need a lightweight web server environment:

* **Web Server:** e.g., Nginx or Apache with **HTTPS** enabled (SSL/TLS is mandatory for WebAuthn/Passkeys)
* **PHP:** Version **8.5** or newer with the extensions `curl`, `pdo_sqlite`, `sqlite3`, `intl`, `mbstring`, `zip`, `xml`, `gd`, `json`, and `openssl`
* **Database:** SQLite 3 (already bundled with PHP—no separate database server installation required)
* **Browser:** Modern browser with WebAuthn/Passkey support (Safari, Firefox, Chrome, Edge)

Dyddit! can be installed either **completely without console access (via Release ZIP)** or **the traditional way via Git & Composer**. Installation as a **Docker container** or as a **systemd service with FrankenPHP-Caddy** is also supported.

Available installation methods:
* [Installation via Release ZIP](02-installation-1-zip.md)
* [Installation via Git Clone](02-installation-2-clone.md)
* [Installation via Docker](02-installation-3-docker.md)
* [Installation as a Systemd Service](02-installation-4-systemd.md)

---

## Setting the Document Root

Point your domain or subdomain to the **`public/`** subdirectory—see examples in [Web Server Configuration with Apache](02-installation-apache.md) and [Web Server Configuration with Nginx](02-installation-nginx.md).

## Composer on Shared Hosting Environments

`composer` is required for managing and administering the application. If no global `composer` command is available in your web host's SSH shell (`Could not open input file: composer`), you can download the current `composer.phar` directly into the project directory and run it. Please follow the latest instructions on [getcomposer.org/download](https://getcomposer.org/download/), for example:
   ```bash
   php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
   php composer-setup.php --filename=composer --install-dir=bin
   php -r "unlink('composer-setup.php');"
   ```
> **Note on PHP Version:** On many hosting environments, the default CLI version (`php -v`) differs from the PHP version configured for the web server. If needed, use the explicit binary path provided by your host (e.g., `php8.4` or `php8.5`).

---

## Configuring the App via `.env.local`

Do not put secrets into the version-controlled `.env` file; instead, override your custom settings in a dedicated **`.env.local`** file in the project root, for example:

   ```dotenv
   # Production mode (disables debug toolbar and enables production caches)
   APP_ENV=prod
   APP_DEBUG=0
   
   # Unique secret key for sessions, CSRF tokens, and AES-256-GCM encryption
   # (e.g., generated via: php -r "echo bin2hex(random_bytes(16));")
   APP_SECRET=replace-with-a-32-character-random-value
   
   # Path to the SQLite database (default: var/data.db)
   DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"
   
   # Public base URL of the application (including any subpath, without a trailing slash)
   APP_URL=https://example.com
   
   # WebAuthn / Passkey configuration
   # RP_ID = bare domain name WITHOUT protocol and WITHOUT subpath!
   WEBAUTHN_RP_ID=example.com
   # ALLOWED_ORIGIN = protocol + domain name (also without subpath)
   WEBAUTHN_ALLOWED_ORIGIN=https://example.com
   ```
### Important Notes on the Parameters
* **`APP_SECRET`:** Must be set to your own random 32-character hex value. Among other things, this key protects your stored SMTP password in the database.
* **`WEBAUTHN_RP_ID` & `WEBAUTHN_ALLOWED_ORIGIN`:** Passkeys are bound to the domain. Even if Dyddit! runs under a subpath such as `https://example.com`, only the **bare domain** (`example.com` and `https://example.com`) may be entered here.
* **Email Delivery (SMTP):** Credentials for sending emails are **not** stored in `.env.local`, but are configured conveniently in the database via the web UI under **Administration → Email** (`/admin/email`) after setup.
