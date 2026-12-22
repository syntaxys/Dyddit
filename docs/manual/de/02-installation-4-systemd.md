# Installation als Systemdienst (systemd & FrankenPHP)

Mit **FrankenPHP** lässt sich Dyddit! ohne Docker und ohne separaten PHP-FPM-Prozess direkt als eigenständiger Linux-Systemdienst (`systemd`) betreiben. FrankenPHP bringt den Caddy-Webserver samt automatischer Let's-Encrypt-SSL-Zertifikate direkt mit.

---

## 1. FrankenPHP und PHP-Erweiterungen installieren

In der Regel wird FrankenPHP über das offizielle Installationsskript vollautomatisch eingerichtet. Das Skript erkennt den Paketmanager deiner Distribution (`apt` unter Debian/Ubuntu/Linux Mint, `dnf` unter RHEL/Rocky/AlmaLinux/Fedora, `apk` unter Alpine) und installiert `/usr/bin/frankenphp` samt fertig konfiguriertem `frankenphp.service` und Systembenutzer `frankenphp`:

```bash
curl -fsSL https://frankenphp.dev/install.sh | sh
```

Da das Paket eine eigene Thread-Safe-PHP-Laufzeit (`php-zts`) nutzt, müssen anschließend noch die benötigten PHP-Erweiterungen nachinstalliert werden:
* **Debian / Ubuntu / Linux Mint:**
  ```bash
  apt-get update
  apt-get install -y php-zts-pdo-sqlite php-zts-sqlite3 php-zts-intl php-zts-mbstring php-zts-zip php-zts-xml php-zts-gd php-zts-curl
  ```
* **RHEL / Rocky / AlmaLinux / Fedora:**
  ```bash
  dnf install -y php-zts-pdo-sqlite php-zts-sqlite3 php-zts-intl php-zts-mbstring php-zts-zip php-zts-xml php-zts-gd php-zts-curl
  ```

> **Hinweis zur manuellen Installation (ohne Paketmanager):** Falls das Skript mangels Paketmanager lediglich die statische Binary herunterlädt, verschiebe sie nach `/usr/local/bin/frankenphp` (`chmod +x /usr/local/bin/frankenphp`). Unter RHEL/Fedora/Rocky muss zusätzlich der SELinux-Kontext gesetzt werden: `restorecon -v /usr/local/bin/frankenphp`.

---

## 2. Anwendung bereitstellen & Benutzer einrichten

1. **Systembenutzer prüfen** (bei der automatischen Paket-Installation existiert bereits der Benutzer `frankenphp`; nur bei manueller Binary-Installation auf Systemen ohne `www-data` anlegen):
   ```bash
   id -u frankenphp >/dev/null 2>&1 || useradd --system --no-create-home --shell /usr/sbin/nologin frankenphp
   ```

2. **Dyddit! klonen, Abhängigkeiten installieren und `.env.local` anlegen, z. B.:**
   ```bash
   git clone https://github.com/syntaxys/Dyddit /opt/dyddit
   cd /opt/dyddit
   composer install --no-dev --optimize-autoloader
   ```
   Lege anschließend deine `.env.local` mit `APP_ENV=prod`, `APP_DEBUG=0`, `APP_SECRET`, `APP_URL`, `WEBAUTHN_RP_ID` und `WEBAUTHN_ALLOWED_ORIGIN` an (siehe [Konfiguration über `.env.local`](02-installation.md#konfiguration-der-app-über-envlocal)).

3. **Eigentümer und Verzeichnisse für Caddy/FrankenPHP vorbereiten:**
   *(Bei manueller Installation mit eigenem Service ggf. `www-data:www-data` verwenden.)*
   ```bash
   mkdir -p /opt/dyddit/var /var/lib/frankenphp
   chown -R frankenphp:frankenphp /opt/dyddit /var/lib/frankenphp
   ```

---

## 3. `Caddyfile` erstellen (`/etc/frankenphp/Caddyfile.d`)

Das Installationsskript legt das Verzeichnis `/etc/frankenphp` automatisch an. Darin befindet sich eine Standardkonfiguration (`/etc/frankenphp/Caddyfile`), die einen unkonfigurierten Server auf Port 80 startet. **Falls auf dem Server bereits ein Webserver (Nginx/Apache) läuft, führt dies zu einem Port-80-Konflikt.** Kommentiere in diesem Fall den Standard-Serverblock (`:80 { ... }`) in `/etc/frankenphp/Caddyfile` aus und stelle sicher, dass am Ende der Datei `import Caddyfile.d/*.caddyfile` aktiv ist.

Lege für Dyddit! eine eigene Konfigurationsdatei im Verzeichnis `/etc/frankenphp/Caddyfile.d` an und wähle eine der beiden Varianten *(ohne eigenen `{ frankenphp }`-Block, da dieser bereits in der Hauptdatei steht)*:

```bash
mkdir -p /etc/frankenphp/Caddyfile.d
touch /etc/frankenphp/Caddyfile.d/dyddit.caddyfile
```

### Variante A: Direktbetrieb mit automatischem HTTPS (empfohlen für eigene Server)
FrankenPHP kümmert sich selbst um Port 80/443 und holt automatisch ein Let's-Encrypt-Zertifikat:

```caddyfile
https://example.com {
	root * /opt/dyddit/public
	encode zstd br gzip
	php_server
}
```

### Variante B: Betrieb hinter einem bestehenden Reverse Proxy (z. B. Port 8080)
Falls bereits Nginx oder Apache auf Port 80/443 läuft und an `127.0.0.1:8080` weiterleitet (ergänze in diesem Fall in der Hauptdatei `/etc/frankenphp/Caddyfile` im globalen Block `servers { trusted_proxies static private_ranges }`, damit Subpath-Header wie `X-Forwarded-Prefix` akzeptiert werden):

```caddyfile
:8080 {
	root * /opt/dyddit/public
	encode zstd br gzip
	php_server
}
```

---

## 4. Systemd-Unit einrichten (nur bei manueller Installation nötig)

Bei der automatischen Installation kann dieser Schritt übersprungen werden – der Dienst wird direkt über `systemctl start/stop/status frankenphp` gesteuert.

Nur bei manueller Binary-Installation erstellst du die Datei `/etc/systemd/system/dyddit.service`:

```ini
[Unit]
Description=Dyddit! Time Tracking (FrankenPHP)
After=network.target network-online.target
Wants=network-online.target

[Service]
Type=notify
User=frankenphp
Group=frankenphp
WorkingDirectory=/opt/dyddit

Environment=XDG_DATA_HOME=/var/lib/frankenphp
Environment=XDG_CONFIG_HOME=/var/lib/frankenphp

ExecStart=/usr/local/bin/frankenphp run --config /etc/frankenphp/Caddyfile
ExecReload=/usr/local/bin/frankenphp reload --config /etc/frankenphp/Caddyfile --force

Restart=on-failure
RestartSec=5s

AmbientCapabilities=CAP_NET_BIND_SERVICE
CapabilityBoundingSet=CAP_NET_BIND_SERVICE
NoNewPrivileges=true

[Install]
WantedBy=multi-user.target
```

---

## 5. Dienst aktivieren, starten & Firewall prüfen

1. **Systemdienst aktivieren und neu starten** *(bei manueller Unit `dyddit` statt `frankenphp` verwenden)*:
   ```bash
   systemctl daemon-reload
   systemctl enable --now frankenphp
   systemctl restart frankenphp
   systemctl status frankenphp
   ```

2. **Firewall-Ports freigeben (nur bei Variante A nötig):**
   * **Ubuntu / Debian / Linux Mint (`ufw`):** `ufw allow 80/tcp && ufw allow 443/tcp`
   * **RHEL / Rocky / AlmaLinux / Fedora / openSUSE (`firewalld`):** `firewall-cmd --permanent --add-service=http --add-service=https && firewall-cmd --reload`

3. **Ersteinrichtung im Browser:** Öffne deine HTTPS-Adresse – Dyddit! legt `var/data.db` automatisch an und führt dich zur Einrichtung des ersten Admin-Passkeys unter `/setup`.

---

## 6. Updates einspielen

Da `.env.local` sowie die SQLite-Datenbank und Backups in `var/` nicht von Git verwaltet werden, bleiben alle Daten bei einem Update erhalten:

```bash
cd /opt/dyddit

# 1. Aktuellen Stand von GitHub laden
sudo -u frankenphp git pull

# 2. Abhängigkeiten aktualisieren und Cache neu aufbauen
sudo -u frankenphp composer install --no-dev --optimize-autoloader
sudo -u frankenphp php bin/console cache:clear

# 3. FrankenPHP-Dienst neu laden
systemctl reload frankenphp
```


















# Installation als Systemdienst (systemd & FrankenPHP)

Mit **FrankenPHP** lässt sich Dyddit! ohne Docker und ohne separaten PHP-FPM-Prozess direkt als eigenständiger Linux-Systemdienst (`systemd`) betreiben. FrankenPHP bringt den Caddy-Webserver samt automatischer Let's-Encrypt-SSL-Zertifikate direkt mit.

---

## 1. FrankenPHP-Binary installieren

In der Regel wird FrankenPHP vollautomatisch installiert, das Installations-Script erkennt die Systemumgebung und bereitet die notwendigen Schritte für einen Betrieb ohne weitere Interaktion vor:

```bash
curl -fsSL https://frankenphp.dev/install.sh | sh
```

Für eine manuelle Installation lade die statische Binary für deine CPU-Architektur (x86_64 oder ARM64) herunter und mache sie ausführbar:

```bash
curl -fsSL https://frankenphp.dev/install.sh | sh
mv frankenphp /usr/local/bin/frankenphp
chmod +x /usr/local/bin/frankenphp
```

> **Hinweis zu SELinux (RHEL / Rocky / AlmaLinux / Fedora):** Damit systemd die Datei in `/usr/local/bin/` ausführen darf, muss der SELinux-Kontext einmalig gesetzt werden:
> ```bash
> restorecon -v /usr/local/bin/frankenphp
> ```

---

## 2. Anwendung bereitstellen & Benutzer einrichten

1. **Systembenutzer und Verzeichnisse anlegen** (falls kein `www-data` existiert, z. B. unter RHEL/Fedora oder Arch Linux):
   ```bash
   # Debian / Ubuntu / Linux Mint: www-data ist bereits vorhanden
   # RHEL / Rocky / Fedora / Arch: Systembenutzer anlegen (falls nicht vorhanden)
   id -u dyddit >/dev/null 2>&1 || useradd --system --no-create-home --shell /usr/sbin/nologin dyddit
   ```

2. **Dyddit! klonen, Abhängigkeiten installieren und `.env.local` anlegen, z. B.:**
   ```bash
   git clone https://github.com/syntaxys/Dyddit /opt/dyddit
   cd /opt/dyddit
   composer install --no-dev --optimize-autoloader
   ```
   Lege anschließend deine `.env.local` mit `APP_ENV=prod`, `APP_DEBUG=0`, `APP_SECRET`, `APP_URL`, `WEBAUTHN_RP_ID` und `WEBAUTHN_ALLOWED_ORIGIN` an (siehe [Konfiguration über `.env.local`](02-installation.md#konfiguration-der-app-über-envlocal)).

3. **Eigentümer und Verzeichnisse für Caddy/FrankenPHP vorbereiten:**
   *(Ersetze `www-data:www-data` bei RHEL/Fedora/Arch durch `dyddit:dyddit`.)*
   ```bash
   mkdir -p /opt/dyddit/var /var/lib/frankenphp
   chown -R www-data:www-data /opt/dyddit /var/lib/frankenphp
   ```

---

## 3. `Caddyfile` erstellen (`/etc/frankenphp/Caddyfile.d`)

Das Installations-Script legt das Verzeichnis `/etc/frankenphp` automatisch an, ebenso befindet sich darin eine Standardkonfiguration, die einen unkonfigurierten Server startet. Falls auf dem Server schon ein httpd läuft, führt dies zum Konflikt auf Port 80. In diesem Fall die Konfiguration für den Standardserver einfach auskommentieren und damit deaktivieren.

Für den Betrieb der Dyddid-Instanz lege die Konfiguration im Verzeichnis `/etc/frankenphp/Caddyfile.d` an und wähle eine der beiden Varianten:

```bash
mkdir -p /etc/frankenphp/Caddyfile.d
touch /etc/frankenphp/Dyddit.caddyfile
```

### Variante A: Direktbetrieb mit automatischem HTTPS (empfohlen für eigene Server)
FrankenPHP kümmert sich selbst um Port 80/443 und holt automatisch ein Let's-Encrypt-Zertifikat:

```caddyfile
{
	frankenphp
	order php_server before file_server
}

https://example.com {
	root * /opt/dyddit/public
	encode zstd br gzip
	php_server
}
```

### Variante B: Betrieb hinter einem bestehenden Reverse Proxy (Port 8080)
Falls bereits Nginx oder Apache auf Port 80/443 läuft und an `127.0.0.1:8080` weiterleitet (funktioniert sowohl für Subdomains als auch für Unterpfade wie `/dyddit`):

```caddyfile
{
	frankenphp
	order php_server before file_server
	servers {
		trusted_proxies static private_ranges
	}
}

:8080 {
	root * /opt/dyddit/public
	encode zstd br gzip
	php_server
}
```

---

## 4. Systemd-Unit einrichten (`/etc/systemd/system/dyddit.service`)

Bei der automatischen Installation kann dieser Schritt übersprungen werden. Der Dienst wird dann über `service frankenphp start/stop/status` gesteuert.

Erstelle die Service-Datei `/etc/systemd/system/dyddit.service`. Passe `User=` und `Group=` an deine Distribution an (`www-data` unter Debian/Ubuntu, `dyddit` oder `nginx`/`apache` unter RHEL/Fedora/Arch):

```ini
[Unit]
Description=Dyddit! Time Tracking (FrankenPHP)
After=network.target network-online.target
Wants=network-online.target

[Service]
Type=notify
User=www-data
Group=www-data
WorkingDirectory=/opt/dyddit

# Speicherorte für Caddy-Zertifikate & Konfiguration festlegen
Environment=XDG_DATA_HOME=/var/lib/frankenphp
Environment=XDG_CONFIG_HOME=/var/lib/frankenphp

ExecStart=/usr/local/bin/frankenphp run --config /etc/frankenphp/Caddyfile
ExecReload=/usr/local/bin/frankenphp reload --config /etc/frankenphp/Caddyfile --force

Restart=on-failure
RestartSec=5s

# Erlaubt das Binden der Ports 80 und 443 ohne Root-Rechte
AmbientCapabilities=CAP_NET_BIND_SERVICE
CapabilityBoundingSet=CAP_NET_BIND_SERVICE
NoNewPrivileges=true

[Install]
WantedBy=multi-user.target
```

---

## 5. Dienst aktivieren, starten & Firewall prüfen

1. **Systemd neu laden und Dyddit! starten:**
   ```bash
   systemctl daemon-reload
   systemctl enable --now dyddit
   systemctl status dyddit
   ```

2. **Firewall-Ports freigeben (je nach Distribution):**
   * **Ubuntu / Debian / Linux Mint (`ufw`):**
     ```bash
     ufw allow 80/tcp
     ufw allow 443/tcp
     ```
   * **RHEL / Rocky / AlmaLinux / Fedora / openSUSE (`firewalld`):**
     ```bash
     firewall-cmd --permanent --add-service=http
     firewall-cmd --permanent --add-service=https
     firewall-cmd --reload
     ```

3. **Ersteinrichtung im Browser:** Öffne deine HTTPS-Adresse – Dyddit! legt `var/data.db` automatisch an und führt dich zur Einrichtung des ersten Admin-Passkeys unter `/setup`.
