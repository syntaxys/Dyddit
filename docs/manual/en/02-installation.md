# System Requirements & Installation

## System Requirements
To run **Dyddit! *Standard Edition***, all you need is a lightweight web server environment:

* **Web Server:** Nginx or Apache with **HTTPS** enabled (SSL/TLS is mandatory for WebAuthn/Passkeys)
* **PHP:** Version **8.3 oder 8.4** or newer with the extensions `curl`, `pdo_sqlite`, `sqlite3`, `intl`, `mbstring`, `zip`, `xml`, `gd`, `json`, and `openssl`
* **Database:** SQLite 3 (already bundled with PHP—no separate database server installation required)
* **Browser:** Modern browser with WebAuthn/Passkey support (Safari, Firefox, Chrome, Edge)

---

## Installation

Dyddit! can be installed either **without any console access (via Release ZIP)** or **the classic way via Git & Composer**.

### Option A: Installation Without Console Access (Release ZIP & FTP/SFTP)
1. **Download & Extract Release:** Download the pre-packaged release archive (`dyddit-standard-edition.zip`, including the `vendor/` directory) from GitHub and extract it onto your webspace (e.g., `/var/www/dyddit`).
2. **Set Document Root:** Point your domain or subdomain to the **`public/`** subdirectory (for subpath installations like `https://example.com`, see *Running Under a Subpath* below).
3. **Create `.env.local`:** Create a file named `.env.local` next to `.env` in the project root containing your environment variables (see below).
4. **Verify Permissions:** Ensure that the web server user (e.g., `www-data`) has write permissions for the **`var/`** directory.
5. **Initial Setup in Browser:** Open the application in your browser. On the first request, Dyddit! **automatically** creates the SQLite database (`var/data.db`) and redirects you straight to the initial Super-Administrator registration (`/setup`).

### Option B: Installation via Git & Console
1. **Clone Repository:**
   ```bash
   git clone https://github.com/syntaxys/dyddit /PATH/TO/Dyddit
   cd /PATH/TO/Dyddit
   ```
2. **Install Dependencies:**
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
3. **Create `.env.local`** (see below) and set the web server user as owner:
   ```bash
   chown -R www-data:www-data /PATH/TO/Dyddit
   ```
4. **Warm Up Cache:**
   ```bash
   sudo -u www-data php bin/console cache:clear
   ```
5. **Initial Setup in Browser:** Open your URL and register the initial Super-Administrator via `/setup`.

---

## Configuration via `.env.local`

Never place secrets into the version-controlled `.env` file. Instead, override your environment-specific settings in a dedicated **`.env.local`** file in the project root, for example:

```dotenv
# Production mode (disables debug toolbar and enables production caches)
APP_ENV=prod
APP_DEBUG=0

# Unique secret key for sessions, CSRF tokens, and AES-256-GCM encryption
# (can be generated via: php -r "echo bin2hex(random_bytes(16));")
APP_SECRET=replace-with-a-32-character-random-hex-string

# Path to the SQLite database (default: var/data.db)
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"

# Public base URL of the application (including any subpath, without trailing slash)
APP_URL=https://example.com

# WebAuthn / Passkey configuration
# RP_ID = bare domain name WITHOUT protocol and WITHOUT subpath!
WEBAUTHN_RP_ID=example.com
# ALLOWED_ORIGIN = protocol + domain name (also without subpath)
WEBAUTHN_ALLOWED_ORIGIN=https://example.com
```

### Important Notes on Parameters
* **`APP_SECRET`:** Must be set to your own random 32-character hex value. Among other things, this key encrypts your stored SMTP password in the database.
* **`WEBAUTHN_RP_ID` & `WEBAUTHN_ALLOWED_ORIGIN`:** Passkeys are bound to the domain. Even if Dyddit! runs under a subpath such as `https://example.com`, these values must contain **only the bare domain** (`example.com` and `https://example.com`).
* **Email Delivery (SMTP):** Outgoing email credentials are **not** stored in `.env.local`, but configured conveniently through the web interface under **Administration → Email** (`/admin/email`) in the database.

---

## Running Under a Subpath (e.g., `/dyddit/`)
If you want to host Dyddit! under a subpath like `https://example.com` rather than a dedicated subdomain, the web server simply needs to pass `SCRIPT_NAME` to Symfony (example for **Nginx**):

```nginx
location = /dyddit {
    return 301 /dyddit/;
}

location ^~ /dyddit/ {
    alias /PATH/TO/Dyddit/public/;
    try_files \$uri @dyddit_symfony;
}

location @dyddit_symfony {
    fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME /PATH/TO/Dyddit/public/index.php;
    fastcgi_param SCRIPT_NAME /dyddit/index.php;
    fastcgi_param REQUEST_URI \$request_uri;
}
```
