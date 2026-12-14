#!/usr/bin/env bash
#
# Prepara uma VPS Ubuntu 24.04 (testado no Oracle Cloud Always Free) para
# rodar a stack de produção do Animedoro.
#
# Uso (na VM, via SSH):
#   sudo bash deploy/setup-vps.sh
#
set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
    echo "Rode com sudo: sudo bash deploy/setup-vps.sh" >&2
    exit 1
fi

export DEBIAN_FRONTEND=noninteractive

apt-get update
apt-get install -y ca-certificates curl gnupg git iptables-persistent

# Repositório oficial do Docker (funciona em amd64 e arm64).
install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg \
    | gpg --dearmor --yes -o /etc/apt/keyrings/docker.gpg
chmod a+r /etc/apt/keyrings/docker.gpg

ARCH="$(dpkg --print-architecture)"
CODENAME="$(. /etc/os-release && echo "$VERSION_CODENAME")"

echo "deb [arch=${ARCH} signed-by=/etc/apt/keyrings/docker.gpg] https://download.docker.com/linux/ubuntu ${CODENAME} stable" \
    > /etc/apt/sources.list.d/docker.list

apt-get update
apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin

systemctl enable --now docker
usermod -aG docker "${SUDO_USER:-$USER}" || true

# No Oracle Cloud, a Security List abre as portas, mas as imagens Ubuntu vêm
# com regras de iptables que ainda bloqueiam 80/443. Persistimos as regras.
for port in 22 80 443; do
    iptables -C INPUT -p tcp --dport "$port" -j ACCEPT 2>/dev/null \
        || iptables -I INPUT 6 -p tcp --dport "$port" -j ACCEPT
done
netfilter-persistent save

# Swap de segurança para shapes pequenos; inofensivo em VMs maiores.
if ! swapon --show | grep -q .; then
    fallocate -l 2G /swapfile 2>/dev/null || dd if=/dev/zero of=/swapfile bs=1M count=2048
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

echo
echo "Docker e firewall prontos."
echo "1) Saia e entre de novo no SSH (ou rode: newgrp docker) para usar docker sem sudo."
echo "2) cp .env.prod.example .env.prod && preencha os segredos."
echo "3) docker compose -f docker-compose.vps.yml --env-file .env.prod up -d --build"
