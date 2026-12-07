# Systemvoraussetzungen & Installation

## Systemvoraussetzungen
Für den Betrieb von **Dyddit! *Standard Edition*** benötigst du lediglich eine schlanke Webserver-Umgebung:

* **Webserver:** Nginx oder Apache mit aktiviertem **HTTPS** (SSL/TLS ist für WebAuthn/Passkeys zwingend erforderlich)
* **PHP:** Version **8.3 oder 8.4** oder neuer mit den Erweiterungen `curl`, `pdo_sqlite`, `sqlite3`, `intl`, `mbstring`, `zip`, `xml`, `gd`, `json` und `openssl`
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

### Variante B: Installation über Git & Konsole
1. **Repository klonen:**
   ```bash
   git clone https://github.com/syntaxys/dyddit /PATH/TO/Dyddit
   cd /PATH/TO/Dyddit
   ```
2. **Abhängigkeiten installieren:**
   ```bash
   composer install --no-dev --optimize-autoloader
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

---

## Konfiguration über `.env.local`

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

### Wichtige Hinweise zu den Parametern
* **`APP_SECRET`:** Muss zwingend auf einen eigenen, zufälligen 32-Zeichen-Hex-Wert gesetzt werden. Dieser Schlüssel schützt unter anderem dein gespeichertes SMTP-Passwort in der Datenbank.
* **`WEBAUTHN_RP_ID` & `WEBAUTHN_ALLOWED_ORIGIN`:** Passkeys sind an die Domain gebunden. Auch wenn Dyddit! unter einem Unterpfad wie `https://example.com` läuft, darf hier **nur die reine Domain** (`example.com` bzw. `https://example.com`) stehen.
* **E-Mail-Versand (SMTP):** Die Zugangsdaten für den E-Mail-Versand werden **nicht** in der `.env.local` gepflegt, sondern bequem nach der Einrichtung über die Weboberfläche unter **Administration → E-Mail** (`/admin/email`) in der Datenbank hinterlegt.

---

## Betrieb unter einem Unterpfad (z. B. `/dyddit/`)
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
