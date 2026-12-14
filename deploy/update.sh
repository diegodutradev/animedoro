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

git pull --ff-only

docker compose -f docker-compose.vps.yml --env-file .env.prod up -d --build
docker image prune -f
docker compose -f docker-compose.vps.yml --env-file .env.prod ps
