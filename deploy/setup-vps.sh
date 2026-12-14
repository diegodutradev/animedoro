#!/usr/bin/env bash
#
# Prepara uma VPS Ubuntu 24.04 para rodar a stack de produção do Animedoro.
# Funciona na Hostinger VPS (recomendado) e na Oracle Cloud Always Free.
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

TARGET_USER="${SUDO_USER:-root}"

echo "==> Instalando pacotes base"
apt-get update
apt-get install -y ca-certificates curl gnupg git fail2ban iptables-persistent

# Repositório oficial do Docker (funciona em amd64 e arm64).
install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg \
    | gpg --dearmor --yes -o /etc/apt/keyrings/docker.gpg
chmod a+r /etc/apt/keyrings/docker.gpg

ARCH="$(dpkg --print-architecture)"
CODENAME="$(grep '^VERSION_CODENAME=' /etc/os-release | cut -d= -f2)"

echo "deb [arch=${ARCH} signed-by=/etc/apt/keyrings/docker.gpg] https://download.docker.com/linux/ubuntu ${CODENAME} stable" \
    > /etc/apt/sources.list.d/docker.list

apt-get update
apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin

systemctl enable --now docker
usermod -aG docker "$TARGET_USER" || true

echo "==> Configurando firewall"

# Oracle Cloud: a Security List abre as portas, mas a imagem Ubuntu vem com um
# REJECT no fim da cadeia INPUT que ainda bloqueia 80/443. Inserimos as regras
# no topo para não depender da posição do REJECT.
iptables_rules="$(iptables -S INPUT 2>/dev/null || true)"

if grep -q -- '-j REJECT' <<< "$iptables_rules"; then
    echo "    iptables da Oracle detectado; liberando 22/80/443 no topo da cadeia"
    for port in 22 80 443; do
        iptables -C INPUT -p tcp --dport "$port" -j ACCEPT 2>/dev/null \
            || iptables -I INPUT 1 -p tcp --dport "$port" -j ACCEPT
    done
    netfilter-persistent save
else
    echo "    Nenhum REJECT no iptables (Hostinger/VPS genérica); nada a ajustar"
fi

# ufw é o firewall padrão de várias VPS. Só mexemos se ele já estiver instalado,
# para não trocar o modelo de firewall da Oracle por engano.
if command -v ufw >/dev/null 2>&1; then
    echo "    ufw encontrado; liberando OpenSSH/80/443"
    ufw allow OpenSSH >/dev/null
    ufw allow 80/tcp >/dev/null
    ufw allow 443/tcp >/dev/null

    ufw_status="$(ufw status || true)"

    if grep -q "Status: inactive" <<< "$ufw_status"; then
        ufw --force enable >/dev/null
    fi
fi

echo "==> Configurando fail2ban (proteção de SSH)"
systemctl enable --now fail2ban

# Swap de segurança para shapes pequenos; inofensivo em VMs maiores.
if [ -z "$(swapon --show)" ]; then
    echo "==> Criando 2 GB de swap"
    fallocate -l 2G /swapfile 2>/dev/null || dd if=/dev/zero of=/swapfile bs=1M count=2048
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

echo
echo "Docker, firewall e fail2ban prontos."
echo "1) Saia e entre de novo no SSH (ou rode: newgrp docker) para usar docker sem sudo."
echo "2) cp .env.prod.example .env.prod && preencha os segredos."
echo "3) docker compose -f docker-compose.vps.yml --env-file .env.prod up -d --build"
