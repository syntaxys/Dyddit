# Installation via Docker & Docker Compose

Dyddit! lässt sich in einem einzelnen, schlanken Container auf Basis von **FrankenPHP (PHP 8.5)** und eingebettetem SQLite betreiben. Ein einziges Setup unterstützt dabei sowohl den Betrieb unter einer **eigenen Subdomain** als auch in einem **Unterverzeichnis (Subpath)** – ein manuelles Bearbeiten der `docker-compose.yml` ist nicht erforderlich. Bitte passe die nötigen Pfade an Deine Systemumgebung, bzw. Docker-Installation an:

1. **Repository klonen und in das Verzeichnis wechseln:**
   ```bash
   git clone https://github.com/syntaxys/Dyddit /srv/docker/Dyddit
   cd /srv/docker/Dyddit
   ```

2. **Öffentliche URL in einer `.env.local` festlegen:**
   Trage deine öffentliche HTTPS-Adresse ein (wahlweise mit oder ohne Unterverzeichnis, ohne abschließenden Schrägstrich). Das `APP_SECRET` sowie die WebAuthn-Parameter (`WEBAUTHN_RP_ID` und `WEBAUTHN_ALLOWED_ORIGIN`) werden beim ersten Container-Start vollautomatisch daraus abgeleitet:
   ```bash
   echo "APP_URL=https://example.com" > .env.local
   ```
   *(Optional: Falls der Host-Port `8080` bereits belegt ist, kannst du zusätzlich `APP_PORT=18080` in die `.env.local` schreiben.), z. B.:*
   ```bash
   echo "APP_PORT=18080" >> .env.local
   ```

3. **Container bauen und starten:**
   ```bash
   docker compose up -d --build
   ```

4. **Super-Admin einrichten:**
   Öffne deine konfigurierte HTTPS-Adresse im Browser – Dyddit! initialisiert die SQLite-Datenbank automatisch und führt dich zur Einrichtung des ersten Admin-Passkeys unter `/setup`. Alle persistenten Daten (SQLite-Datenbank, Secret, Logs und Backups) liegen direkt im Projektordner unter `./var`.

## Wichtiger Hinweis zu HTTPS / SSL (Pflicht für Passkeys)
Da Dyddit! auf **WebAuthn / Passkeys** setzt, verlangen moderne Browser zwingend eine gültige **HTTPS-Verbindung** (ausgenommen `localhost`). Der Container stellt standardmäßig HTTP auf z. B. Port `8080` bereit und sollte hinter einem SSL-terminierenden Reverse Proxy wie **Nginx**, **Caddy**, **Traefik** oder **Nginx Proxy Manager** betrieben werden.

### Reverse-Proxy-Beispiele für Docker mit Nginx

* **Variante 1: Betrieb auf einer eigenen Subdomain (z. B. `https://example.com`)**
  ```nginx
  location / {
      proxy_pass http://127.0.0.1:8080;
      proxy_set_header Host \$host;
      proxy_set_header X-Real-IP \$remote_addr;
      proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
      proxy_set_header X-Forwarded-Proto \$scheme;
  }
  ```

* **Variante 2: Betrieb in einem Unterverzeichnis (z. B. `https://example.com/dyddit`)**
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
  
### Reverse-Proxy-Beispiele für Docker (Apache 2)

Voraussetzung für Apache sind die Module `proxy`, `proxy_http` und `headers` (`a2enmod proxy proxy_http headers`). Füge die folgenden Zeilen in deinen bestehenden HTTPS-`VirtualHost` (`*:443`) ein:

* **Variante 1: Betrieb auf einer eigenen Subdomain (z. B. `https://example.com`)**
  ```apache
  ProxyPreserveHost On
  RequestHeader set X-Forwarded-Proto "https"

  ProxyPass / http://127.0.0.1:8080/
  ProxyPassReverse / http://127.0.0.1:8080/
  ```

* **Variante 2: Betrieb in einem Unterverzeichnis (z. B. `https://example.com/dyddit`)**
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

## Container aktualisieren (Updates einspielen)

Da deine SQLite-Datenbank und alle Konfigurationsdateien dauerhaft außerhalb des Containers im Ordner `./var` sowie in `.env.local` gespeichert sind, bleiben deine Daten bei einem Update vollständig erhalten:

1. **In das Installationsverzeichnis wechseln und den aktuellen Stand laden:**
   ```bash
   cd /srv/docker/Dyddit
   git pull
   ```

2. **Container-Image neu bauen und aktualisiert starten:**
   ```bash
   docker compose up -d --build
   ```

3. **Optional: Alte, ungenutzte Docker-Images aufräumen:**
   ```bash
   docker image prune -f
   ```
