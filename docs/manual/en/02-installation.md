# System Requirements & Installation

## System Requirements
To run **Dyddit! *Standard Edition***, all you need is a lightweight web server environment:

* **Web Server:** Nginx or Apache with **HTTPS** enabled (SSL/TLS is mandatory for WebAuthn/Passkeys)
* **PHP:** Version **8.5** or newer with the extensions `curl`, `pdo_sqlite`, `sqlite3`, `intl`, `mbstring`, `zip`, `xml`, `gd`, `json`, and `openssl`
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

#### Composer auf Shared-Hosting-Systemen

Falls auf der SSH-Shell deines Webhosters kein globales `composer`-Kommando verfügbar ist (`Could not open input file: composer`), kannst du die aktuelle `composer.phar` direkt in das Projektverzeichnis herunterladen und ausführen, bitte befolge die aktuellsten Hinweise auf https://getcomposer.org/download/, z. B.: 
   ```bash
   php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
   php composer-setup.php --filename=composer --install-dir=bin
   php -r "unlink('composer-setup.php');"
   ```
> **Hinweis zur PHP-Version:** Auf vielen Hosting-Systemen unterscheidet sich die Standard-CLI-Version (`php -v`) von der im Webserver eingestellten PHP-Version. Verwende bei Bedarf den expliziten Pfad deines Hosters (z. B. `php8.4` oder `php8.5`).

### Option B: Installation via Git & Console
1. **Clone Repository:**
   ```bash
   git clone https://github.com/syntaxys/dyddit /PATH/TO/Dyddit
   cd /PATH/TO/Dyddit
   ```
2. **Install Dependencies:**
   ```bash
   bin/composer install --no-dev --optimize-autoloader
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

### Configuration via `.env.local`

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

#### Important Notes on Parameters
* **`APP_SECRET`:** Must be set to your own random 32-character hex value. Among other things, this key encrypts your stored SMTP password in the database.
* **`WEBAUTHN_RP_ID` & `WEBAUTHN_ALLOWED_ORIGIN`:** Passkeys are bound to the domain. Even if Dyddit! runs under a subpath such as `https://example.com`, these values must contain **only the bare domain** (`example.com` and `https://example.com`).
* **Email Delivery (SMTP):** Outgoing email credentials are **not** stored in `.env.local`, but configured conveniently through the web interface under **Administration → Email** (`/admin/email`) in the database.

### Web Server Configuration: Apache

If your web host uses **Apache**, two settings are required. Here is an example configuration:

   ```apache
   <VirtualHost *:80>
	   ServerName example.com
	   Redirect permanent / https://example.com
   </VirtualHost>
   
   <VirtualHost *:443>
	   ServerName example.com
	   DocumentRoot /PATH/TO/Dyddit/public
	   DirectoryIndex index.php
   
	   SSLEngine on
	   SSLCertificateFile    /etc/letsencrypt/live/example.com
	   SSLCertificateKeyFile /etc/letsencrypt/live/example.com
	   SSLProtocol           all -SSLv3 -TLSv1 -TLSv1.1
   
	   <Directory /PATH/TO/Dyddit/public>
		   AllowOverride All
		   Require all granted
		   FallbackResource /index.php
	   </Directory>
   
	   <Directory /PATH/TO/Dyddit/var>
		   Require all denied
	   </Directory>
   
	   <FilesMatch \.php\$>
		   SetHandler "proxy:unix:/run/php/php8.5-fpm.sock|fcgi://localhost"
	   </FilesMatch>
   </VirtualHost>
   ```

1. **Set DocumentRoot to `public/`:**
   In your hosting control panel, make sure to point the target directory of your domain or subdomain to the `public/` subdirectory (never to the project root, so that `.env` and `var/` are not publicly accessible).

2. **Enable URL rewriting (`public/.htaccess`):**
   For Symfony to route all requests (e.g., `/login`, `/setup`, `/admin`) through `public/index.php`, an `.htaccess` file must exist inside the `public/` folder. You can either generate it using the official Symfony recipe:
   ```bash
   php bin/composer.phar require symfony/apache-pack --no-dev
   ```
   Or create it manually as `public/.htaccess`:
   ```apache
   DirectoryIndex index.php
   
   <IfModule mod_negotiation.c>
	   Options -MultiViews
   </IfModule>
   
   <IfModule mod_rewrite.c>
	   RewriteEngine On
	   RewriteCond %{REQUEST_URI}::$0 ^(/.+)/(.*)::\2$
	   RewriteRule .* - [E=BASE:%1]
	   RewriteCond %{HTTP:Authorization} .+
	   RewriteRule ^ - [E=HTTP_AUTHORIZATION:%0]
	   RewriteCond %{ENV:REDIRECT_STATUS} =""
	   RewriteRule ^index\.php(?:/(.*)|$) %{ENV:BASE}/$1 [R=301,L]
	   RewriteCond %{REQUEST_FILENAME} !-f
	   RewriteRule ^ %{ENV:BASE}/index.php [L]
   </IfModule>
   ```

### Web Server Configuration: Nginx

If the virtual host is powered by **Nginx**, here is an example configuration:

  ```nginx
   server {
	   listen 443 ssl;
	   http2 on;
	   server_name dyddit.example.com;
   
	   root /PATH/TO/Dyddit/public;
	   index index.php;
   
	   ssl_certificate     /etc/letsencrypt/live/example.com/fullchain.pem;
	   ssl_certificate_key /etc/letsencrypt/live/example.com/privkey.pem;
	   ssl_protocols       TLSv1.2 TLSv1.3;
	   ssl_ciphers         # i. e. ECDHE-ECDSA-AES128-GCM-SHA256: and more ciphers ...
	   
	   access_log /var/log/nginx/dyddit.example.com_access.log;
	   error_log  /var/log/nginx/dyddit.example.com_error.log;
   
	   location / {
		   try_files $uri /index.php$is_args$args;
	   }
   
	   location ~ ^/index\.php(/|$) {
		   fastcgi_pass            unix:/var/run/php/php8.5-fpm.sock;
		   fastcgi_split_path_info ^(.+\.php)(/.*)$;
		   include                 fastcgi_params;
		   fastcgi_param           SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
		   fastcgi_param           DOCUMENT_ROOT   $realpath_root;
		   internal;
	   }
   
	   location ~ \.php$ {
		   return 404;
	   }
   
	   location ~ ^/(?:\.htaccess|data|config|db_structure\.xml|README) {
		   deny all;
	   }
   
	   location = /favicon.ico {
		   log_not_found off;
		   access_log off;
	   }
   
	   location = /robots.txt {
		   allow all;
		   log_not_found off;
		   access_log off;
	   }
   
	   location ~ /\. {
		   deny all;
		   access_log off;
		   log_not_found off;
	   }
   }
   ```
#### Running Under a Subpath (e.g., `/dyddit/`)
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

---

### Run it via Docker & Docker Compose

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

