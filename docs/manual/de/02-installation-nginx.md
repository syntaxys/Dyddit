# Webserver-Konfiguration für Nginx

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
## Betrieb unter einem Unterpfad (z. B. `/dyddit/`)
Soll Dyddit! nicht direkt unter einer eigenen Subdomain, sondern unter einem Unterpfad wie `https://example.com` betrieben werden, benötigt der Webserver lediglich den `SCRIPT_NAME`-Hinweis für Symfony:

```nginx
location = /dyddit {
   return 301 /dyddit/;
}

location ^~ /dyddit/ {
   alias /PATH/TO/Dyddit/public/;
   try_files $uri @dyddit_symfony;
}

location @dyddit_symfony {
   fastcgi_pass unix:/run/php/php8.5-fpm.sock;
   include fastcgi_params;
   fastcgi_param SCRIPT_FILENAME /PATH/TO/Dyddit/public/index.php;
   fastcgi_param SCRIPT_NAME /dyddit/index.php;
   fastcgi_param REQUEST_URI $request_uri;
}
```
