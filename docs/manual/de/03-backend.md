# Backend & Verwaltung

## Anmeldung
Dyddit! nutzt **Passkeys (WebAuthn)** für eine sichere Anmeldung ohne klassische Passwörter:

* **Login:** Klicke auf der Startseite auf *„Mit Passkey anmelden“* und bestätige die Anfrage per Fingerabdruck, Gesichtserkennung, Geräte-PIN oder Sicherheitsschlüssel.
* **Sicherheit:** Dein privater Schlüssel verlässt niemals dein Endgerät. Dadurch ist dein Zugang zuverlässig vor Phishing und Passwort-Leaks geschützt.

### Eigene Passkeys & Passwort verwalten

Unter **Sicherheit & Passkeys** (`/settings/security`) verwaltest du alle Anmeldemethoden für dein eigenes Konto:

### Passkeys verwalten
* **Übersicht & Geräte-Erkennung:** Alle hinterlegten Passkeys werden mit Erstellungsdatum, letzter Verwendung, erkanntem Anbieter (z. B. *Apple Passkeys*, *Google Passwortmanager*, *1Password*, *Windows Hello*, *YubiKey*) und Transportart angezeigt. Der Passkey deiner aktuellen Sitzung ist mit **„Aktuell verwendet“** markiert.
* **Benennen:** Vergib jedem Passkey einen eindeutigen Gerätenamen (z. B. *„MacBook Büro“* oder *„iPhone Privat“*), damit du deine Schlüssel jederzeit zuordnen kannst.
* **Weiteren Passkey hinzufügen:** Über **„Neuen Passkey hinzufügen“** kannst du weitere Geräte oder Sicherheitsschlüssel hinterlegen. *Empfehlung: Hinterlege mindestens zwei Passkeys (z. B. Laptop und Smartphone), damit du bei Geräteverlust ausgesperrt bleibst.*
* **Passkey entfernen:** Nicht mehr benötigte Passkeys lassen sich einzeln entfernen. Zum Schutz vor versehentlichem Aussperren ist das Löschen des letzten Passkeys nur möglich, wenn ein Passwort hinterlegt ist.

### Optionales Passwort
* Du kannst zusätzlich zu deinen Passkeys ein Passwort (mindestens 10 Zeichen) hinterlegen, um dich auf Geräten ohne Passkey-Unterstützung mit deiner primären E-Mail-Adresse anzumelden.
* Sobald mindestens ein Passkey hinterlegt ist, lässt sich das Passwort jederzeit wieder entfernen.

---

## Datensicherung & E-Mail-Backup
Administratoren können unter **Einstellungen → Allgemein / Datensicherung** (`/admin/backup`) jederzeit eine vollständige Sicherung der Datenbank erstellen:

* **Konsistenter Snapshot:** Über SQLite `VACUUM INTO` wird im laufenden Betrieb eine saubere, konsistente Kopie der Datenbank erzeugt, ohne laufende Schreibvorgänge zu blockieren.
* **Sofort-Download (ZIP):** Erstellt einen konsistenten Schnappschuss der SQLite-Datenbank und lädt ihn direkt als ZIP-Archiv im Browser herunter.
* **Manuelles E-Mail-Backup:** Sendet das aktuelle Datenbank-Backup auf Knopfdruck als ZIP-Anhang an die hinterlegte Empfängeradresse.
* **Automatische E-Mail-Sicherung (ohne Cronjob):** Aktiviere den automatischen Intervall-Versand (täglich, wöchentlich oder monatlich). Dyddit! versendet das Backup automatisch im Hintergrund nach Auslieferung eines Seitenaufrufs, sobald das gewählte Intervall erreicht ist – ein externer Server-Cronjob ist nicht erforderlich.

## E-Mail-Konfiguration
Über das Menü **Administration** stehen dem Super-Admin (`/admin/email`) drei zentrale Systemfunktionen zur Verfügung:

### E-Mail-Einstellungen
* **SMTP-Relay-Konto:** Hinterlege Host, Port, Verschlüsselung (`TLS` / `SSL` / unverschlüsselt), Benutzername, Passwort sowie Absendername und Absenderadresse. Das SMTP-Passwort wird in der Datenbank verschlüsselt (`AES-256-GCM`) gespeichert.
* **E-Mail-Abbinder (Signatur):** Optional kannst du einen allgemeinen Text- und HTML-Abbinder pflegen (z. B. mit Firmenanschrift oder rechtlichen Pflichtangaben), der automatisch an alle ausgehenden System-E-Mails (Einladungen, Passwort-Resets, E-Mail-Verifizierungen und E-Mail-Backups) angehängt wird.
* **Testversand:** Über den Button **Test-E-Mail senden** lässt sich die Verbindung sofort an deine hinterlegte Profiladresse prüfen.

## Recovery-Funktion
Sollte ein Administrator seinen Passkey verloren oder sein Gerät gewechselt haben, lässt sich der Zugang über die Server-Konsole (SSH) wiederherstellen:

1. Verbinde dich per SSH mit dem Server und wechsle in das Dyddit!-Verzeichnis.
2. Führe folgenden Befehl aus:
   ```bash
   sudo -u www-data php8.3 bin/console dyddit:admin:recovery
   ```
3. Das Skript erzeugt einen **15 Minuten gültigen Einmal-Link**.
4. Öffne diesen Link im Browser, passe bei Bedarf deine E-Mail-Adresse an und registriere einen neuen Passkey. Der vorherige Passkey wird dabei automatisch ungültig.

# Benutzerverwaltung, Rollen & Sicherheit

Dyddit! setzt auf moderne **Passkeys** für eine schnelle und phishingsichere Anmeldung, unterstützt bei Bedarf aber auch ein klassisches **Passwort** als Ergänzung.

---

## Rollenmodell & freie Bezeichnungen in Dyddit!

Dyddit! unterscheidet drei klar getrennte Berechtigungsstufen. Alle angezeigten Rollennamen sowie die drei fachlichen Hierarchie-Ebenen (Standard: *Kunde → Projekt → Aufgabe*) sind unter **Administration → Labels & Bezeichnungen** (`/admin/labels`) frei wählbar und lassen sich getrennt z. B. für **Deutsch** und **Englisch** anpassen:

1. **System-Administrator (Rolle ID 0 – Standard: *Super-Admin*):**
   * Landet nach der Anmeldung direkt in den eigenen Grundeinstellungen (`/settings/general`).
   * Zuständig für die technische Systemverwaltung (Benutzerkonten, Rollen- & Hierarchie-Bezeichnungen, E-Mail-/SMTP-Konfiguration, Datenbank-Backups) sowie die Übersicht über System- und Einladungsereignisse in der rechten Info-Spalte.
   * Pflegt bewusst **keine** fachlichen Inhalte (Kunden, Projekte, Aufgaben, Zeiten).
2. **Inhalts-Administrator (Rolle ID 1 – Standard: *Admin*):**
   * Landet nach der Anmeldung direkt in der **Zeiterfassungs-Übersicht** (`/time-tracking`).
   * Zuständig für die fachliche Organisation (Kunden, Projekte, Aufgaben, Budgets, Stundensätze, Abrechnungsstatus sowie PDF-Reports und Tabellen-Exporte).
   * Kann neue Mitarbeitende (Rolle ID 2) einladen und deren Konten aktivieren oder deaktivieren.
   * *Hinweis:* Damit fachliche Inhalte verwaltet werden können, muss mindestens ein aktiver Benutzer mit der Rolle ID 1 existieren.
3. **Mitarbeitende (Rolle ID 2 – Standard: *Member*):**
   * Landet nach der Anmeldung ebenfalls direkt in der **Zeiterfassungs-Übersicht** (`/time-tracking`).
   * Erfasst, korrigiert und verschiebt eigene Zeiteinträge in zugewiesenen Aufgaben, markiert eigene Einträge als *bezahlt* und exportiert persönliche Tätigkeitsnachweise – ohne Einsicht in Stundensätze oder Budgets.

---

## Benutzer einladen & verwalten

Unter **Benutzerverwaltung** (`/admin/users`) stehen je nach Rolle folgende Funktionen bereit:

### Neue Benutzer einladen
1. Gib den **Anzeigenamen**, die **E-Mail-Adresse** und die gewünschte **Rolle** an.
2. Klicke auf **„Benutzer einladen“**.
   * Ist der E-Mail-Versand (SMTP) eingerichtet, erhält die eingeladene Person automatisch eine E-Mail mit einem **7 Tage gültigen Aktivierungslink**.
   * Zusätzlich (oder falls SMTP noch nicht eingerichtet ist) kannst du den Einladungslink über **„Einladungslink kopieren“** direkt in die Zwischenablage kopieren und weitergeben.
3. Über den Einladungslink richtet die eingeladene Person wahlweise direkt einen **Passkey** oder ein **Passwort** ein – damit wird das Konto aktiviert und die E-Mail-Adresse automatisch bestätigt.

### Konten pflegen
* **Aktivieren / Deaktivieren:** Deaktivierte Konten können sich nicht mehr anmelden; bestehende Sitzungen werden sofort beendet. Alle historischen Daten bleiben erhalten.
* **Rolle ändern & Löschen (nur System-Administrator, ID 0):** System-Administratoren können Rollen anpassen, die globalen Bezeichnungen der Rollen (IDs 0, 1, 2) festlegen und Test- bzw. ungenutzte Konten inklusive ihrer Passkeys endgültig löschen.
