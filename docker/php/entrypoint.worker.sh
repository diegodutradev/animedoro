#!/bin/sh
set -eu

cd /var/www/html

# Em desenvolvimento o código vem montado do host e o container `app` faz o
# bootstrap (vendor, .env, APP_KEY e migrations). O worker/scheduler só espera.
if [ "${APP_ENV:-production}" != "production" ]; then
    until [ -f vendor/autoload.php ] && [ -f .env ] && grep -q "^APP_KEY=base64" .env 2>/dev/null; do
        echo ">> Aguardando bootstrap do container app..." >&2
        sleep 2
    done
else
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

    # O worker/scheduler precisa da configuração em cache, mas migrations e
    # route/view cache ficam a cargo do container `app` para evitar corrida.
    php artisan config:cache
fi

if [ "${DB_CONNECTION:-mysql}" = "mysql" ]; then
    until php -r "new PDO('mysql:host='.getenv('DB_HOST').';port='.getenv('DB_PORT'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" >/dev/null 2>&1; do
        echo ">> Aguardando o MySQL..." >&2
        sleep 2
    done

    # Em um banco novo as migrations rodam no container `app`; o worker espera
    # a tabela `jobs` existir para não falhar no primeiro boot.
    until php -r "(new PDO('mysql:host='.getenv('DB_HOST').';port='.getenv('DB_PORT').';dbname='.getenv('DB_DATABASE'), getenv('DB_USERNAME'), getenv('DB_PASSWORD')))->query('SELECT 1 FROM jobs LIMIT 1');" >/dev/null 2>&1; do
        echo ">> Aguardando as migrations (tabela jobs)..." >&2
        sleep 2
    done
fi

exec "$@"
