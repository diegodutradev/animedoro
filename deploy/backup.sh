#!/usr/bin/env bash
#
# Gera um dump compactado do MySQL e remove backups com mais de 14 dias.
# Agende no cron, por exemplo:
#   0 3 * * * cd /home/ubuntu/animedoro && bash deploy/backup.sh >> backups/backup.log 2>&1
#
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f .env.prod ]; then
    echo "Arquivo .env.prod não encontrado." >&2
    exit 1
fi

set -a
# shellcheck disable=SC1091
. ./.env.prod
set +a

umask 077
mkdir -p backups

FILE="backups/animedoro-$(date +%Y%m%d-%H%M%S).sql.gz"

docker compose -f docker-compose.vps.yml --env-file .env.prod exec -T mysql \
    env MYSQL_PWD="$DB_ROOT_PASSWORD" \
    mysqldump --single-transaction --quick -uroot "$DB_DATABASE" \
    | gzip > "$FILE"

find backups -type f -name '*.sql.gz' -mtime +14 -delete

echo "Backup criado: $FILE"
