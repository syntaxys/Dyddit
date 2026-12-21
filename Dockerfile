FROM dunglas/frankenphp:1-php8.5-alpine

# Erforderliche PHP-Extensions für Dyddit installieren (opcache ist in PHP 8.5 fest integriert)
RUN install-php-extensions \
    pdo_sqlite \
    sqlite3 \
    curl \
    intl \
    mbstring \
    zip \
    xml \
    gd

# Composer aus dem offiziellen Image kopieren
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /Dyddit

# Composer-Dateien zuerst kopieren (für optimales Docker Layer-Caching)
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Gesamten Anwendungscode kopieren
COPY . .
COPY Caddyfile /etc/caddy/Caddyfile

# Autoloader optimieren und Symfony-Verzeichnisse vorbereiten
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p var/cache var/log \
    && chown -R www-data:www-data var

# Umgebungsvariablen für den Produktionsbetrieb
ENV APP_ENV=prod
ENV APP_DEBUG=0
ENV SERVER_NAME=:80

# Das var/-Verzeichnis als Volume definieren, damit SQLite-Daten erhalten bleiben
VOLUME ["/Dyddit/var"]

EXPOSE 80
