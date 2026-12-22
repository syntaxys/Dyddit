### Web Server Configuration: Apache

If your web host uses **Apache**, two settings are required—here is an example configuration:

```apache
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

    <FilesMatch \.php\$>
        SetHandler "proxy:unix:/run/php/php8.5-fpm.sock|fcgi://localhost"
    </FilesMatch>
</VirtualHost>
```

1. **Set `DocumentRoot` to `public/`:**
   Be sure to point your domain or subdomain's target directory in your hosting control panel to the `public/` subdirectory (never to the project root, so that `.env` and `var/` are not publicly accessible).

2. **Enable URL Rewriting (`public/.htaccess`):**
   For Symfony to route all requests (such as `/login`, `/setup`, `/admin`) through `public/index.php` on shared hosting environments without `VirtualHost` access, a `.htaccess` file must exist inside `public/`. You can either generate it via the official Symfony recipe:
   ```bash
   composer require symfony/apache-pack
   ```
   Or create it manually as `public/.htaccess`:
   ```apache
   DirectoryIndex index.php

   <IfModule mod_negotiation.c>
       Options -MultiViews
   </IfModule>

   <IfModule mod_rewrite.c>
       RewriteEngine On
       RewriteCond %{REQUEST_URI}::\(0 ^(/.+)/(.*)::\2\)
       RewriteRule .* - [E=BASE:%1]
       RewriteCond %{HTTP:Authorization} .+
       RewriteRule ^ - [E=HTTP_AUTHORIZATION:%0]
       RewriteCond %{ENV:REDIRECT_STATUS} =""
       RewriteRule ^index\.php(?:/(.*)|\$) %{ENV:BASE}/\$1 [R=301,L]
       RewriteCond %{REQUEST_FILENAME} !-f
       RewriteRule ^ %{ENV:BASE}/index.php [L]
   </IfModule>
   ```
