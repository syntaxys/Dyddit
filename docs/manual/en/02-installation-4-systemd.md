# Installation as a Systemd Service (systemd & FrankenPHP)

With **FrankenPHP**, Dyddit! can be run directly as a standalone Linux system service (`systemd`) without Docker and without a separate PHP-FPM process. FrankenPHP includes the Caddy web server along with automatic Let's Encrypt SSL certificates out of the box.

---

## 1. Install FrankenPHP and PHP Extensions

In most cases, FrankenPHP is installed automatically via the official installation script. The script detects your distribution's package manager (`apt` on Debian/Ubuntu/Linux Mint, `dnf` on RHEL/Rocky/AlmaLinux/Fedora, `apk` on Alpine) and installs `/usr/bin/frankenphp` along with a pre-configured `frankenphp.service` and the `frankenphp` system user:

```bash
curl -fsSL https://frankenphp.dev/install.sh | sh
```

Because the package uses its own Thread-Safe PHP runtime (`php-zts`), install the required PHP extensions afterward:
* **Debian / Ubuntu / Linux Mint:**
  ```bash
  apt-get update
  apt-get install -y php-zts-pdo-sqlite php-zts-sqlite3 php-zts-intl php-zts-mbstring php-zts-zip php-zts-xml php-zts-gd php-zts-curl
  ```
* **RHEL / Rocky / AlmaLinux / Fedora:**
  ```bash
  dnf install -y php-zts-pdo-sqlite php-zts-sqlite3 php-zts-intl php-zts-mbstring php-zts-zip php-zts-xml php-zts-gd php-zts-curl
  ```

> **Note on Manual Installation (Without Package Manager):** If the script falls back to downloading the static binary, move it to `/usr/local/bin/frankenphp` (`chmod +x /usr/local/bin/frankenphp`). On RHEL/Fedora/Rocky, also set the SELinux context: `restorecon -v /usr/local/bin/frankenphp`.

---

## 2. Deploy the Application & Set Up User Permissions

1. **Check system user** (the automatic package installation already creates the `frankenphp` user; only run this for manual binary installations):
   ```bash
   id -u frankenphp >/dev/null 2>&1 || useradd --system --no-create-home --shell /usr/sbin/nologin frankenphp
   ```

2. **Clone Dyddit!, install dependencies, and create `.env.local`:**
   ```bash
   git clone https://github.com/syntaxys/Dyddit /opt/dyddit
   cd /opt/dyddit
   composer install --no-dev --optimize-autoloader
   ```
   Next, create `.env.local` with `APP_ENV=prod`, `APP_DEBUG=0`, `APP_SECRET`, `APP_URL`, `WEBAUTHN_RP_ID`, and `WEBAUTHN_ALLOWED_ORIGIN` (see [Configuring the App via `.env.local`](02-installation.md#configuring-the-app-via-envlocal)).

3. **Prepare ownership and directories for Caddy/FrankenPHP:**
   ```bash
   mkdir -p /opt/dyddit/var /var/lib/frankenphp
   chown -R frankenphp:frankenphp /opt/dyddit /var/lib/frankenphp
   ```

---

## 3. Create `Caddyfile` (`/etc/frankenphp/Caddyfile.d`)

The installation script automatically creates `/etc/frankenphp` containing a default configuration (`/etc/frankenphp/Caddyfile`) that starts an unconfigured server on port 80. **If another web server (Nginx/Apache) is already running on the host, this will cause a port 80 conflict.** In that case, comment out the default server block (`:80 { ... }`) in `/etc/frankenphp/Caddyfile` and ensure `import Caddyfile.d/*.caddyfile` is enabled at the bottom of the file.

Create a dedicated configuration file for Dyddit! inside `/etc/frankenphp/Caddyfile.d` and choose one of the two options *(omit the global `{ frankenphp }` block here, as it is already defined in the main `Caddyfile`)*:

```bash
mkdir -p /etc/frankenphp/Caddyfile.d
touch /etc/frankenphp/Caddyfile.d/dyddit.caddyfile
```

### Option A: Direct Hosting with Automatic HTTPS (Recommended for Dedicated Servers)
FrankenPHP handles ports 80/443 directly and automatically provisions a Let's Encrypt certificate:

```caddyfile
https://example.com {
	root * /opt/dyddit/public
	encode zstd br gzip
	php_server
}
```

### Option B: Hosting Behind an Existing Reverse Proxy (e.g., Port 8080)
If Nginx or Apache is already listening on ports 80/443 and forwarding traffic to `127.0.0.1:8080` (in this case, also add `servers { trusted_proxies static private_ranges }` to the global block in `/etc/frankenphp/Caddyfile` so subpath headers like `X-Forwarded-Prefix` are honored):

```caddyfile
:8080 {
	root * /opt/dyddit/public
	encode zstd br gzip
	php_server
}
```

---

## 4. Set Up Systemd Unit (Only Needed for Manual Installation)

When using the automatic package installation, skip this step—the service is managed directly via `systemctl start/stop/status frankenphp`.

For manual binary installations only, create `/etc/systemd/system/dyddit.service`:

```ini
[Unit]
Description=Dyddit! Time Tracking (FrankenPHP)
After=network.target network-online.target
Wants=network-online.target

[Service]
Type=notify
User=frankenphp
Group=frankenphp
WorkingDirectory=/opt/dyddit

Environment=XDG_DATA_HOME=/var/lib/frankenphp
Environment=XDG_CONFIG_HOME=/var/lib/frankenphp

ExecStart=/usr/local/bin/frankenphp run --config /etc/frankenphp/Caddyfile
ExecReload=/usr/local/bin/frankenphp reload --config /etc/frankenphp/Caddyfile --force

Restart=on-failure
RestartSec=5s

AmbientCapabilities=CAP_NET_BIND_SERVICE
CapabilityBoundingSet=CAP_NET_BIND_SERVICE
NoNewPrivileges=true

[Install]
WantedBy=multi-user.target
```

---

## 5. Enable Service, Start & Check Firewall

1. **Enable and restart the systemd service** *(use `dyddit` instead of `frankenphp` if using a manual unit)*:
   ```bash
   systemctl daemon-reload
   systemctl enable --now frankenphp
   systemctl restart frankenphp
   systemctl status frankenphp
   ```

2. **Open firewall ports (only required for Option A):**
   * **Ubuntu / Debian / Linux Mint (`ufw`):** `ufw allow 80/tcp && ufw allow 443/tcp`
   * **RHEL / Rocky / AlmaLinux / Fedora / openSUSE (`firewalld`):** `firewall-cmd --permanent --add-service=http --add-service=https && firewall-cmd --reload`

3. **Initial setup in the browser:** Open your HTTPS address—Dyddit! automatically initializes `var/data.db` and guides you through registering the initial admin passkey at `/setup`.

---

## 6. Updating the Application

Because `.env.local` as well as the SQLite database and backups in `var/` are not tracked by Git, all data remains intact during updates:

```bash
cd /opt/dyddit

# 1. Pull the latest changes from GitHub
sudo -u frankenphp git pull

# 2. Update dependencies and rebuild the cache
sudo -u frankenphp composer install --no-dev --optimize-autoloader
sudo -u frankenphp php bin/console cache:clear

# 3. Reload the FrankenPHP service
systemctl reload frankenphp
```

