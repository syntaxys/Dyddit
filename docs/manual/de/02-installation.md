# Systemvoraussetzungen & Installation

Für den Betrieb von **Dyddit! *Standard Edition*** benötigst du lediglich eine schlanke Webserver-Umgebung:

* **Webserver**, z. B. Nginx oder Apache mit aktiviertem **HTTPS** (SSL/TLS ist für WebAuthn/Passkeys zwingend erforderlich)
* **PHP:** Version **8.5** oder neuer mit den Erweiterungen `curl`, `pdo_sqlite`, `sqlite3`, `intl`, `mbstring`, `zip`, `xml`, `gd`, `json` und `openssl`
* **Datenbank:** SQLite 3 (bereits in PHP enthalten – keine separate Datenbank-Server-Installation erforderlich)
* **Browser:** Aktueller Browser mit WebAuthn-/Passkey-Unterstützung (Safari, Firefox, Chrome, Edge)

Dyddit! kann wahlweise **ganz ohne Konsolen-Zugriff (per Release-ZIP)** oder **klassisch per Git & Composer** installiert werden. Ebenso ist eine Installation als **Docker-Container** möglich, so wie als **Systemdienst mit FrankenPHP-Caddy**.

Zu den einzelnen Installationsmethoden:
* [Installation per Release-ZIP](02-installation-1-zip.md)
* [Installation per Git clone](02-installation-2-clone.md)
* [Installation per Docker](02-installation-3-docker.md)
* [Installation per Systemdienst](02-installation-4-systemd.md)

---

## Document-Root festlegen

Richte deine Domain oder Subdomain auf das Unterverzeichnis **`public/`** aus, sie Beispiele für siehe [Webserver-Konfiguration mit Apache](02-installation-apache.md) und siehe [Webserver-Konfiguration mit Nginx](02-installation-nginx.md).

## Composer auf Shared-Hosting-Systemen

Für die Verwaltung und Administration der App wird `composer` benötigt. Falls auf der SSH-Shell deines Webhosters kein globales `composer`-Kommando verfügbar ist (`Could not open input file: composer`), kannst du die aktuelle `composer.phar` direkt in das Projektverzeichnis herunterladen und ausführen, bitte befolge die aktuellsten Hinweise auf https://getcomposer.org/download/, z. B.: 
   ```bash
   php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
   php composer-setup.php --filename=composer --install-dir=bin
   php -r "unlink('composer-setup.php');"
   ```
> **Hinweis zur PHP-Version:** Auf vielen Hosting-Systemen unterscheidet sich die Standard-CLI-Version (`php -v`) von der im Webserver eingestellten PHP-Version. Verwende bei Bedarf den expliziten Pfad deines Hosters (z. B. `php8.4` oder `php8.5`).

---

## Konfiguration der App über `.env.local`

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
