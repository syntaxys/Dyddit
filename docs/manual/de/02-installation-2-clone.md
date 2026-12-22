# Installation über Git & Konsole

Die App kann direkt über das Klonen von GitHub installiert werden:

1. **Repository klonen:**
   ```bash
   git clone https://github.com/syntaxys/Dyddit /PATH/TO/Dyddit
   cd /PATH/TO/Dyddit
   ```

2. **`.env.local` im Hauptverzeichnis anlegen:**
   Erstelle die Datei `.env.local` mit deinen Produktionswerten (`APP_ENV=prod`, `APP_SECRET`, `APP_URL`, `WEBAUTHN_RP_ID`, `WEBAUTHN_ALLOWED_ORIGIN` – siehe [Konfiguration über `.env.local`](02-installation.md#konfiguration-der-app-über-envlocal)).

3. **Abhängigkeiten installieren:**
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
   *(Falls Composer lokal ins Projektverzeichnis geladen wurde, verwende stattdessen `php bin/composer install --no-dev --optimize-autoloader`.)*

4. **Dateirechte für den Webserver setzen:**
   ```bash
   chown -R www-data:www-data /PATH/TO/Dyddit
   ```

5. **Cache aufwärmen:**
   ```bash
   sudo -u www-data php bin/console cache:clear
   ```

6. **Ersteinrichtung im Browser:** Rufe deine URL auf und registriere über `/setup` den ersten Super-Administrator.

