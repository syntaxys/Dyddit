# Zeiterfassung, Budgets & Reports

Die Zeiterfassung in **Dyddit!** ist klar in drei frei benennbare Hierarchie-Ebenen gegliedert (Standardbezeichnungen: **Kunde → Projekt → Aufgabe**) und trennt strikt zwischen der Sicht für **Inhalts-Administratoren (Admin)** und **Mitarbeitende (Member)**.

---

## 1. Zeiterfassungs-Übersicht (`/time-tracking`)
Nach der Anmeldung landen sowohl *Admins* als auch *Member* direkt in der **Zeiterfassungs-Übersicht**:
* **Schnellbuchung (`+ Zeit`):** Über den Button oben und unten öffnet sich das responsive Erfassungsfenster (auf großen Bildschirmen als zentriertes Modal, auf Smartphones als bequem erreichbares Bottom-Sheet).
* **Letzte Buchungen je Projekt:** Zeigt die jeweils 5 aktuellsten Zeiteinträge pro Projekt mit direktem Sprung zur vollständigen Aufgabenliste des Projekts oder zu den Details einer einzelnen Aufgabe.
* **Rechte Info-Spalte:**
  * *Admins* sehen hier automatische **Budget-Warnungen** (sobald ein Projekt oder eine Aufgabe ≥ 80 % bzw. > 100 % Auslastung erreicht) sowie die 5 letzten Buchungen ihres Teams.
  * *Member* sehen auf einen Blick ihre in der laufenden Woche erfassten Stunden und die Anzahl ihrer offenen Aufgaben.

---

## 2. Basiswerte & Vererbung (nur für Admins)
Unter **Zeiterfassung → Basiswerte** (`/time-tracking/settings`) legt jeder Inhalts-Administrator seine persönlichen Standardvorgaben fest:
* **Standard-Stundensatz & Währung** (z. B. `85,00 EUR`)
* **Datumsformat** (`31.12.2026`, `2026-12-31` oder `12/31/2026`)
* **Dauer-Anzeige** (`Dezimalstunden`, z. B. `1,50 h`, oder `Stunden:Minuten`, z. B. `01:30`)
* **Rundungstaktung** (`Minutengenau` oder automatisches Aufrunden auf volle `5`, `10`, `15` oder `30` Minuten)
* **Standard-Abrechnungsstatus** (*Standardmäßig abrechenbar*)

### Vererbungskette
Stundensatz und Währung werden automatisch von oben nach unten vererbt:
`Basiswerte` → `Ebene 1 (Kunde)` → `Ebene 2 (Projekt)` → `Ebene 3 (Aufgabe)`

Sobald auf einer Ebene ein eigener Stundensatz oder eine eigene Währung hinterlegt wird, überschreibt dieser Wert die übergeordnete Vorgabe für alle darunterliegenden Elemente. Beim Speichern eines Zeiteintrags werden der zu diesem Zeitpunkt gültige Stundensatz und die Währung fest im Eintrag gesichert, sodass spätere Preisänderungen bestehende Abrechnungen nicht verfälschen.

---

## 3. Kunden, Projekte & Aufgaben verwalten (Admins)
* **Kunden (`/time-tracking/customers`):**
  * Kunden anlegen, bearbeiten und archivieren.
  * **Teamarbeit unter Admins:** Der Eigentümer eines Kunden kann andere Inhalts-Administratoren mit **Leserecht** oder **Schreibrecht** freigeben.
  * **Gesamtauswertung:** Über **Export** und **Report** direkt am Kunden lassen sich sämtliche Zeiten über alle Projekte und Aufgaben dieses Kunden hinweg auswerten.
* **Projekte (`/time-tracking/projects`):**
  * Neue Projekte über `+ Projekt anlegen` erfassen und optional mit einem **Stunden- oder Betragsbudget** versehen.
  * Ein farbiger Fortschrittsbalken zeigt die Auslastung live an (Grün < 80 %, Gelb ≥ 80 %, Rot > 100 %).
  * Über `+ Zeit` direkt am Projekt lassen sich Zeiten auf offene Aufgaben dieses Projekts buchen.
* **Aufgaben (`/time-tracking/tasks`):**
  * Aufgaben anlegen, optional mit eigenem Budget oder Stundensatz ausstatten und über **Mitglied zuweisen** gezielt einzelnen *Membern* freigeben.
  * Abgeschlossene Aufgaben können über **Abschließen** gesperrt werden, sodass keine versehentlichen Nachbuchungen mehr möglich sind (und bei Bedarf jederzeit wieder geöffnet werden).

---

## 4. Zeiten erfassen, korrigieren & abrechnen

### Flexible Zeiteingabe im Modal
Beim Erfassen oder Bearbeiten eines Zeiteintrags stehen folgende Möglichkeiten zur Verfügung:
* **Dauer in drei Schreibweisen:** Dezimal (`1,5` oder `1.5`), Uhrzeitformat (`01:30`) oder Minuten (`90m`).
* **Optionale Start- und Endzeit:** Werden *Startzeit* und *Endzeit* eingetragen, berechnet Dyddit! die Dauer automatisch. Umgekehrt wird bei eingetragener Startzeit und Dauer die Endzeit automatisch ergänzt.
* **Live-Rundungshinweis:** Ist für die gewählte Aufgabe eine Rundungstaktung (z. B. 15 Minuten) aktiv, erscheint direkt unter dem Dauer-Feld ein entsprechender Hinweis.

### Aufgaben-Details (`/time-tracking/tasks/{id}/entries`)
Über den Button **Zeiteinträge (Anzahl)** gelangst du zur vollständigen Einzelaufstellung einer Aufgabe:
* **Korrigieren & Löschen:** Bestehende Einträge lassen sich über **Bearbeiten** korrigieren (Datum, Uhrzeit, Dauer, Beschreibung und Abrechenbarkeit) oder bei Bedarf löschen.
* **Umbuchen:** Versehentlich auf die falsche Aufgabe gebuchte Einträge können über das Ziel-Auswahlfeld direkt auf eine andere offene Aufgabe umgebucht werden.
* **Getrennter Abrechnungsstatus:**
  * *Admins* haken Einträge gegenüber dem Endkunden als **Abgerechnet** ab.
  * *Member* haken ihre eigenen Einträge unabhängig davon für sich als **Bezahlt** ab.

---

## 5. PDF-Stundenzettel & Tabellen-Export (`.xlsx` / `.ods`)
Sowohl auf Ebene einer **einzelnen Aufgabe** als auch gesammelt für einen **ganzen Kunden** stehen zwei Ausgabewege bereit:
* **Export (`.xlsx` & `.ods`):** Erzeugt eine formatierte Tabellenkalkulationsdatei für Microsoft Excel oder LibreOffice Calc inklusive Einzelposten und Gesamtsumme.
* **Report (`.pdf`):** Erstellt einen druckfertigen A4-Stundenzettel mit Kopfbereich, Zeitraum, Einzelauflistung, Gesamtsumme sowie Unterschriftenfeldern für Auftragnehmer und Auftraggeber.

Vor dem Herunterladen lassen sich im Filterfenster optional ein **Zeitraum (Von – Bis)** sowie die Einschränkung auf **noch nicht abgerechnete** (Admins) bzw. **noch nicht bezahlte** (Member) Einträge auswählen. *Member* erhalten in ihren Exporten und Reports ausschließlich ihre eigenen Zeiten ohne Stundensätze oder Beträge.
