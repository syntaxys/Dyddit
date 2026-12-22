# Web Server Configuration for Nginx

If the virtual host is served by **Nginx**, here is an example configuration:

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
    ssl_ciphers         ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384;

    access_log /var/log/nginx/dyddit.example.com_access.log;
    error_log  /var/log/nginx/dyddit.example.com_error.log;

    location / {
        try_files \$uri /index.php\(is_args\)args;
    }

    location ~ ^/index\.php(/|\$) {
        fastcgi_pass            unix:/var/run/php/php8.5-fpm.sock;
        fastcgi_split_path_info ^(.+\.php)(/.*)\$;
        include                 fastcgi_params;
        fastcgi_param           SCRIPT_FILENAME \(realpath_root\)fastcgi_script_name;
        fastcgi_param           DOCUMENT_ROOT   \$realpath_root;
        internal;
    }

    location ~ \.php\$ {
        return 404;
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

## Hosting Under a Subpath (e.g., `/dyddit/`)
If Dyddit! is not hosted directly on a dedicated subdomain, but under a subpath such as `https://example.com`, the web server simply needs the `SCRIPT_NAME` parameter for Symfony:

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
