#!/bin/sh
set -eu

cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
    echo ">> APP_KEY não definida. Gere uma chave e exporte no .env.prod." >&2
    exit 1
fi

# Garante subdiretórios caso storage/bootstrap sejam volumes persistentes.
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

if [ "${DB_CONNECTION:-mysql}" = "mysql" ]; then
    until php -r "new PDO('mysql:host='.getenv('DB_HOST').';port='.getenv('DB_PORT'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" >/dev/null 2>&1; do
        echo ">> Aguardando o MySQL..."
        sleep 2
    done
fi

# Config e views são imutáveis na imagem; o cache evita recompilar a cada request.
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Em múltiplas réplicas, defina RUN_MIGRATIONS=false e rode as migrations à parte.
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi

exec "$@"
