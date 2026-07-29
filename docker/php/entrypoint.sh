#!/bin/bash
set -e

cd /var/www/html

# 1. Se ainda não existe um projeto Laravel aqui, cria o scaffold (só acontece uma vez).
#    Feito num diretório temporário e mesclado por cima sem sobrescrever nada que já
#    exista (nossos arquivos do Animedoro sempre vencem).
if [ ! -f "artisan" ]; then
    echo ">> Nenhum projeto Laravel encontrado. Criando o scaffold..."
    composer create-project laravel/laravel:^13.0 /tmp/laravel-skeleton --prefer-dist --no-interaction --no-scripts
    composer require livewire/livewire:^3.0 --working-dir=/tmp/laravel-skeleton --no-interaction --no-scripts
    rsync -a --ignore-existing /tmp/laravel-skeleton/ /var/www/html/
    rm -rf /tmp/laravel-skeleton
fi

# 2. Garante as dependências instaladas (idempotente, rápido se nada mudou).
composer install --no-interaction --prefer-dist

# 3. .env e chave da aplicação.
if [ ! -f ".env" ]; then
    cp .env.example .env
fi
if ! grep -q "^APP_KEY=base64" .env 2>/dev/null; then
    php artisan key:generate --force
fi

# 4. Permissões. storage/ e bootstrap/cache são criados por root (composer/artisan
#    rodam como root neste container), mas o worker do php-fpm roda como www-data.
#    Sem isso o Blade não consegue escrever as views compiladas. Ambiente 100% local,
#    então 777 mesmo em vez de mexer com chown/uid mapping.
chmod -R 777 storage bootstrap/cache 2>/dev/null || true

# 5. Espera o MySQL aceitar conexões.
until php -r "new PDO('mysql:host=$DB_HOST;port=$DB_PORT', '$DB_USERNAME', '$DB_PASSWORD');" >/dev/null 2>&1; do
    echo ">> Aguardando o MySQL..."
    sleep 2
done

# 6. Migrations.
php artisan migrate --force

# 7. Sobe o processo principal (php-fpm).
exec "$@"