# Systemvoraussetzungen & Installation

## Systemvoraussetzungen
Für den Betrieb von **Dyddit! *Standard Edition*** benötigst du lediglich eine schlanke Webserver-Umgebung:

* **Webserver:** Nginx oder Apache mit aktiviertem **HTTPS** (SSL/TLS ist für WebAuthn/Passkeys zwingend erforderlich)
* **PHP:** Version **8.5** oder neuer mit den Erweiterungen `curl`, `pdo_sqlite`, `sqlite3`, `intl`, `mbstring`, `zip`, `xml`, `gd`, `json` und `openssl`
* **Datenbank:** SQLite 3 (bereits in PHP enthalten – keine separate Datenbank-Server-Installation erforderlich)
* **Browser:** Aktueller Browser mit WebAuthn-/Passkey-Unterstützung (Safari, Firefox, Chrome, Edge)

---

## Installation

Dyddit! kann wahlweise **ganz ohne Konsolen-Zugriff (per Release-ZIP)** oder **klassisch per Git & Composer** installiert werden.

### Variante A: Installation ohne Konsole (Release-ZIP & FTP/SFTP)
1. **Release herunterladen & entpacken:** Lade das fertige Release-Archiv (`dyddit-standard-edition.zip`, inklusive `vendor/`-Verzeichnis) von GitHub herunter und entpacke es auf deinen Webspace (z. B. nach `/var/www/dyddit`).
2. **Document-Root festlegen:** Richte deine Domain oder Subdomain auf das Unterverzeichnis **`public/`** aus (für Unterpfad-Installationen wie `https://example.com` siehe Abschnitt *Unterpfad-Betrieb* unten).
3. **`.env.local` anlegen:** Erstelle im Hauptverzeichnis neben der `.env` eine Datei namens `.env.local` mit deinen Umgebungsvariablen (siehe unten).
4. **Schreibrechte prüfen:** Stelle sicher, dass der Webserver-Benutzer (z. B. `www-data`) Schreibrechte auf das Verzeichnis **`var/`** besitzt.
5. **Ersteinrichtung im Browser:** Rufe die Anwendung im Browser auf. Dyddit! legt die SQLite-Datenbank (`var/data.db`) beim ersten Aufruf **vollautomatisch** an und leitet dich direkt zur Registrierung des ersten Super-Administrators (`/setup`) weiter.

#### Composer auf Shared-Hosting-Systemen

Falls auf der SSH-Shell deines Webhosters kein globales `composer`-Kommando verfügbar ist (`Could not open input file: composer`), kannst du die aktuelle `composer.phar` direkt in das Projektverzeichnis herunterladen und ausführen, bitte befolge die aktuellsten Hinweise auf https://getcomposer.org/download/, z. B.: 
   ```bash
   php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
   php composer-setup.php --filename=composer --install-dir=bin
   php -r "unlink('composer-setup.php');"
   ```
> **Hinweis zur PHP-Version:** Auf vielen Hosting-Systemen unterscheidet sich die Standard-CLI-Version (`php -v`) von der im Webserver eingestellten PHP-Version. Verwende bei Bedarf den expliziten Pfad deines Hosters (z. B. `php8.4` oder `php8.5`).

### Variante B: Installation über Git & Konsole
1. **Repository klonen:**
   ```bash
   git clone https://github.com/syntaxys/dyddit /PATH/TO/Dyddit
   cd /PATH/TO/Dyddit
   ```
2. **Abhängigkeiten installieren:**
   ```bash
   bin/composer install --no-dev --optimize-autoloader
   ```
3. **`.env.local` anlegen** (siehe unten) und den Webserver-Benutzer als Eigentümer setzen:
   ```bash
   chown -R www-data:www-data /PATH/TO/Dyddit
   ```
4. **Cache aufwärmen & optional Schema vorab prüfen:**
   ```bash
   sudo -u www-data php bin/console cache:clear
   ```
5. **Ersteinrichtung im Browser:** Rufe deine URL auf und registriere über `/setup` den ersten Super-Administrator.

### Konfiguration über `.env.local`

Kopiere keine Geheimnisse in die versionierte `.env`, sondern überschreibe deine individuellen Werte in einer eigenen Datei **`.env.local`** im Hauptverzeichnis, z. B.:

   ```dotenv
   # Produktionsmodus (deaktiviert Debug-Leiste und aktiviert Produktions-Caches)
   APP_ENV=prod
   APP_DEBUG=0
   
   # Eindeutiger geheimer Schlüssel für Sessions, CSRF-Tokens und AES-256-GCM-Verschlüsselung
   # (z. B. erzeugbar über: php -r "echo bin2hex(random_bytes(16));")
   APP_SECRET=bitte-durch-einen-32-stelligen-zufallswert-ersetzen
   
   # Pfad zur SQLite-Datenbank (Standard: var/data.db)
   DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"
   
   # Öffentliche Basis-URL der Anwendung (inkl. eventuellem Unterpfad, ohne abschließenden Slash)
   APP_URL=https://example.com
   
   # WebAuthn / Passkey-Konfiguration
   # RP_ID = reiner Domainname OHNE Protokoll und OHNE Unterpfad!
   WEBAUTHN_RP_ID=example.com
   # ALLOWED_ORIGIN = Protokoll + Domainname (ebenfalls ohne Unterpfad)
   WEBAUTHN_ALLOWED_ORIGIN=https://example.com
   ```
#### Wichtige Hinweise zu den Parametern
* **`APP_SECRET`:** Muss zwingend auf einen eigenen, zufälligen 32-Zeichen-Hex-Wert gesetzt werden. Dieser Schlüssel schützt unter anderem dein gespeichertes SMTP-Passwort in der Datenbank.
* **`WEBAUTHN_RP_ID` & `WEBAUTHN_ALLOWED_ORIGIN`:** Passkeys sind an die Domain gebunden. Auch wenn Dyddit! unter einem Unterpfad wie `https://example.com` läuft, darf hier **nur die reine Domain** (`example.com` bzw. `https://example.com`) stehen.
* **E-Mail-Versand (SMTP):** Die Zugangsdaten für den E-Mail-Versand werden **nicht** in der `.env.local` gepflegt, sondern bequem nach der Einrichtung über die Weboberfläche unter **Administration → E-Mail** (`/admin/email`) in der Datenbank hinterlegt.

### Webserver-Konfiguration: Apache

Wenn dein Webhoster **Apache** einsetzt, sind zwei Einstellungen erforderlich, hier eine Beispielkonfiguration:
   ```bash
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
   
	   <FilesMatch \.php$>
		   SetHandler "proxy:unix:/run/php/php8.5-fpm.sock|fcgi://localhost"
	   </FilesMatch>
   </VirtualHost>
   ```

1. **DocumentRoot auf `public/` setzen:**
   Lege das Zielverzeichnis deiner Domain bzw. Subdomain im Hosting-Panel zwingend auf den Unterordner `public/` fest (niemals auf das Hauptverzeichnis des Projekts, damit `.env` und `var/` nicht öffentlich erreichbar sind).

2. **URL-Rewriting (`public/.htaccess`) aktivieren:**
   Damit Symfony alle Routen (z. B. `/login`, `/setup`, `/admin`) über `public/index.php` verarbeitet, muss im Ordner `public/` eine `.htaccess`-Datei liegen. Du kannst sie entweder über das offizielle Symfony-Recipe erzeugen:
   ```bash
   php bin/composer.phar require symfony/apache-pack --no-dev
   ```
   Oder manuell als `public/.htaccess` anlegen:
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
### Webserver-Konfiguration: Nginx

Falls der vhost von **Nginx** betrieben wird, ist das eine Beispielkonfiguration:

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
#### Betrieb unter einem Unterpfad (z. B. `/dyddit/`)
Soll Dyddit! nicht direkt unter einer eigenen Subdomain, sondern unter einem Unterpfad wie `https://example.com` betrieben werden, benötigt der Webserver lediglich den `SCRIPT_NAME`-Hinweis für Symfony (Beispiel für **Nginx**):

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
### Ausführen über Docker & Docker Compose

Dyddit! lässt sich in einem einzigen, schlanken Container auf Basis von **FrankenPHP (PHP 8.5)** und integriertem SQLite betreiben.

1. Lade die Dateien `Dockerfile` und `docker-compose.yml` herunter (oder klone das Repository) in ein eigenes Verzeichnis auf deinem Server.
2. Passe die Umgebungsvariablen in der `docker-compose.yml` an – insbesondere `APP_SECRET`, `APP_URL`, `WEBAUTHN_RP_ID` (reine Domain ohne Protokoll) und `WEBAUTHN_ALLOWED_ORIGIN`.
3. Starte den Container:

```bash
docker compose up -d
```

4. Öffne deine konfigurierte HTTPS-Domain im Browser, um die Ersteinrichtung des Super-Admins unter `/setup` abzuschließen. Alle SQLite-Daten, Logs und Backups werden dauerhaft im Docker-Volume `dyddit_data` (`/app/var`) gespeichert.

> **Wichtiger Hinweis zu HTTPS / SSL (Zwingend für Passkeys):**  
> Da Dyddit! auf **WebAuthn / Passkeys** setzt, verlangen Browser zwingend eine gültige **HTTPS-Verbindung** (ausgenommen `localhost`). Das Standard-Docker-Setup stellt unverschlüsseltes HTTP auf Port `8080` bereit und ist dafür ausgelegt, hinter einem Reverse Proxy mit SSL-Terminierung (z. B. **Caddy**, **Traefik**, **Nginx** oder **Nginx Proxy Manager**) betrieben zu werden, der den Datenverkehr an `http://localhost:8080` weiterleitet.
