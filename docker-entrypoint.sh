#!/bin/sh
set -e

mkdir -p /Dyddit/var/cache /Dyddit/var/log

# 1. APP_SECRET automatisch erzeugen & dauerhaft in /Dyddit/var/.secret speichern
if [ -z "$APP_SECRET" ]; then
    if [ ! -f /Dyddit/var/.secret ]; then
        php -r 'echo bin2hex(random_bytes(16));' > /Dyddit/var/.secret
    fi
    export APP_SECRET=$(cat /Dyddit/var/.secret)
fi

# 2. WEBAUTHN_RP_ID (Domain) & WEBAUTHN_ALLOWED_ORIGIN (Schema + Domain) aus APP_URL ableiten
if [ -z "$WEBAUTHN_RP_ID" ] && [ -n "$APP_URL" ]; then
    export WEBAUTHN_RP_ID=$(php -r 'echo parse_url(getenv("APP_URL"), PHP_URL_HOST) ?: "localhost";')
fi

if [ -z "$WEBAUTHN_ALLOWED_ORIGIN" ] && [ -n "$APP_URL" ]; then
    export WEBAUTHN_ALLOWED_ORIGIN=$(php -r '$u = parse_url(getenv("APP_URL")); echo ($u["scheme"] ?? "http") . "://" . ($u["host"] ?? "localhost") . (isset($u["port"]) ? ":" . $u["port"] : "");')
fi

# 3. Berechtigungen für den Bind-Mount ./var sicherstellen
chown -R www-data:www-data /Dyddit/var

exec docker-php-entrypoint "$@"
