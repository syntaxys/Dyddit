# Installation via Docker & Docker Compose

Dyddit! can be run in a single lightweight container powered by **FrankenPHP (PHP 8.5)** with embedded SQLite. A single setup supports hosting both on a **dedicated subdomain** and under a **subpath**—no manual editing of `docker-compose.yml` is required. Please adjust the required paths to match your system environment or Docker installation:

1. **Clone the repository and switch into the directory:**
   ```bash
   git clone https://github.com/syntaxys/Dyddit /srv/docker/Dyddit
   cd /srv/docker/Dyddit
   ```

2. **Set your public URL in a `.env.local` file:**
   Enter your public HTTPS address (either with or without a subpath, without a trailing slash). The `APP_SECRET` as well as the WebAuthn parameters (`WEBAUTHN_RP_ID` and `WEBAUTHN_ALLOWED_ORIGIN`) will be derived automatically on the first container startup:
   ```bash
   echo "APP_URL=https://example.com" > .env.local
   ```
   *(Optional: If host port `8080` is already in use, you can also append `APP_PORT=18080` to `.env.local`, e.g.:)*
   ```bash
   echo "APP_PORT=18080" >> .env.local
   ```

3. **Build and start the container:**
   ```bash
   docker compose up -d --build
   ```

4. **Set up the Super-Admin:**
   Open your configured HTTPS address in a browser—Dyddit! automatically initializes the SQLite database and guides you through registering the initial admin passkey at `/setup`. All persistent data (SQLite database, secret, logs, and backups) are stored directly in the project folder under `./var`.

## Important Note on HTTPS / SSL (Mandatory for Passkeys)
Because Dyddit! relies on **WebAuthn / Passkeys**, modern browsers strictly require a valid **HTTPS connection** (except on `localhost`). By default, the container exposes plain HTTP on port `8080` and should be placed behind an SSL-terminating reverse proxy such as **Nginx**, **Caddy**, **Traefik**, or **Nginx Proxy Manager**.

### Reverse Proxy Examples for Docker with Nginx

* **Option 1: Hosting on a dedicated subdomain (e.g., `https://example.com`)**
  ```nginx
  location / {
      proxy_pass http://127.0.0.1:8080;
      proxy_set_header Host \$host;
      proxy_set_header X-Real-IP \$remote_addr;
      proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
      proxy_set_header X-Forwarded-Proto \$scheme;
  }
  ```

* **Option 2: Hosting under a subpath (e.g., `https://example.com/dyddit`)**
  ```nginx
  location = /dyddit {
      return 301 /dyddit/;
  }

  location /dyddit/ {
      proxy_pass http://127.0.0.1:8080;
      proxy_set_header Host \$host;
      proxy_set_header X-Real-IP \$remote_addr;
      proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
      proxy_set_header X-Forwarded-Proto \$scheme;
      proxy_set_header X-Forwarded-Prefix /dyddit;
  }
  ```

### Reverse Proxy Examples for Docker (Apache 2)

Apache requires the `proxy`, `proxy_http`, and `headers` modules to be enabled (`a2enmod proxy proxy_http headers`). Add the following directives to your existing HTTPS `VirtualHost` (`*:443`):

* **Option 1: Hosting on a dedicated subdomain (e.g., `https://example.com`)**
  ```apache
  ProxyPreserveHost On
  RequestHeader set X-Forwarded-Proto "https"

  ProxyPass / http://127.0.0.1:8080/
  ProxyPassReverse / http://127.0.0.1:8080/
  ```

* **Option 2: Hosting under a subpath (e.g., `https://example.com/dyddit`)**
  ```apache
  RedirectMatch 301 ^/dyddit\$ /dyddit/

  <Location /dyddit/>
      ProxyPreserveHost On
      RequestHeader set X-Forwarded-Proto "https"
      RequestHeader set X-Forwarded-Prefix "/dyddit"

      ProxyPass http://127.0.0.1:8080/
      ProxyPassReverse http://127.0.0.1:8080/
  </Location>
  ```
## Updating the Container

Because your SQLite database and configuration files are persisted outside the container in `./var` and `.env.local`, all your data remains intact during updates:

1. **Switch into the installation directory and pull the latest changes:**
   ```bash
   cd /srv/docker/Dyddit
   git pull
   ```

2. **Rebuild and restart the container:**
   ```bash
   docker compose up -d --build
   ```

3. **Optional: Clean up old, unused Docker images:**
   ```bash
   docker image prune -f
   ```
