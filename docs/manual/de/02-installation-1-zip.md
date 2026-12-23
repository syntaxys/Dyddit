# Installation ohne Konsole (Release-ZIP & FTP/SFTP)

Dies ist die empfohlene Methode für den Betrieb von **Dyddit!** *SE* bei einem Webhosting-Provider mit einem Tarif ohne SSH-Zugang.

1. **Release herunterladen & entpacken:** Lade das fertige Release-Archiv (`dyddit-standard-edition.zip`, inklusive `vendor/`-Verzeichnis) von GitHub herunter und entpacke es auf deinen Webspace (z. B. nach `/var/www/dyddit`).
2. **Document-Root festlegen:** Richte deine Domain oder Subdomain auf das Unterverzeichnis **`public/`** aus, siehe Beispiele für [Webserver-Konfiguration mit Apache](02-installation-apache.md)) oder [Webserver-Konfiguration mit Nginx](02-installation-nginx.md)).
3. **Wichtig, `.env.local` anlegen!** Erstelle im Hauptverzeichnis neben der `.env` eine Datei namens `.env.local` mit deinen Umgebungsvariablen, siehe [Konfiguration über `.env.local`](02-installation.md#konfiguration-der-app-über-envlocal)).
4. **Schreibrechte prüfen:** Stelle sicher, dass der Webserver-Benutzer (z. B. `www-data`) Schreibrechte auf das Verzeichnis **`var/`** besitzt.
5. **Ersteinrichtung im Browser:** Rufe die Anwendung im Browser auf. Dyddit! legt die SQLite-Datenbank (`var/data.db`) beim ersten Aufruf **vollautomatisch** an und leitet dich direkt zur Registrierung des ersten Super-Administrators (`/setup`) weiter.
