# Webserver-Konfiguration für Apache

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
   SSLCertificateFile    /etc/letsencrypt/live/example.com/fullchain.pem
   SSLCertificateKeyFile /etc/letsencrypt/live/example.com/privkey.pem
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
