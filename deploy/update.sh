#!/usr/bin/env bash
#
# Atualiza o código e reconstrói a stack de produção na VPS.
#
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f .env.prod ]; then
    echo "Arquivo .env.prod não encontrado." >&2
    exit 1
fi

# Backup antes de puxar código novo: migrations podem alterar o schema.
# Use SKIP_BACKUP=1 para pular em um update que não toca no banco.
if [ "${SKIP_BACKUP:-0}" != "1" ]; then
    echo "==> Backup do banco antes do update"
    bash deploy/backup.sh
fi

git pull --ff-only

docker compose -f docker-compose.vps.yml --env-file .env.prod up -d --build
docker image prune -f
docker compose -f docker-compose.vps.yml --env-file .env.prod ps
