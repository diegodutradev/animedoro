# Deploy em VPS única

Este guia coloca o Animedoro no ar em uma **VPS Ubuntu 24.04** com Docker,
Caddy (TLS automático) e MySQL local. A mesma stack funciona na
**Hostinger VPS** (recomendada para começar) e na **Oracle Cloud Always Free**
(alternativa gratuita).

```text
Internet
   │  HTTPS 443
   ▼
Caddy (TLS + HSTS)
   │  HTTP interno
   ▼
Nginx (assets + PHP-FPM)
   │
   ▼
Laravel (non-root) ──▶ MySQL (volume persistente) ◀── worker + scheduler
```

Só o Caddy publica portas (80/443). App, banco, `worker` e `scheduler` ficam
na rede interna do Compose. A stack está em `docker-compose.vps.yml`.

---

## 1. Escolha do provedor

| Provedor | Custo aproximado | Prós | Contras |
| :--- | :--- | :--- | :--- |
| **Hostinger VPS KVM 1** | ~R$30–45/mês no plano anual (renovação sobe) | Painel, terminal no navegador, servidor no Brasil, backup semanal | Self-managed: você cuida de updates, Docker e backups do banco |
| **Oracle Cloud Always Free** | R$0 | 2 OCPU ARM / 12 GB, tráfego generoso | Console complexo, capacidade ARM instável, instância ociosa pode ser recuperada |
| Outra VPS (Hetzner, Contabo, etc.) | varia | Mesma stack Docker | Confirme a região e o IPv4 dedicado |

> O domínio é independente da hospedagem. Você pode comprar
> `animedoro.com.br`, usar um TLD grátis da Hostinger ou um subdomínio DuckDNS
> e apontar para qualquer um dos provedores acima.

---

## 2. Pré-requisitos

- VPS com **Ubuntu 24.04**, no mínimo 1 vCPU / 4 GB de RAM / 50 GB de disco.
- Acesso SSH (chave, de preferência).
- Domínio ou subdomínio apontando para o IP da VPS.
- Conta de e-mail transacional. O guia usa o [Brevo](https://www.brevo.com/)
  (300 e-mails/dia grátis).
- Repositório clonável (público, ou com deploy key se for privado).

---

## 3. Criar a VM

### Hostinger VPS

1. Contrate o **KVM 1** e escolha a localização **Brasil (São Paulo)**.
2. Sistema operacional: **Ubuntu 24.04** limpo (sem template de Docker; o
   script instala a versão oficial).
3. Cadastre sua **chave SSH pública** (ou guarde a senha de root para o
   primeiro acesso e troque para chave depois).
4. Anote o **IPv4 dedicado** no painel.
5. Em **VPS → Firewall**, libere TCP **22, 80 e 443**.

### Oracle Cloud Always Free

1. **Compute → Instances → Create instance**.
2. Imagem **Canonical Ubuntu 24.04**; shape **VM.Standard.A1.Flex** com
   **2 OCPUs / 12 GB** (se der `Out of host capacity`, tente 1 OCPU / 6 GB,
   outro Availability Domain ou mais tarde).
3. Boot volume de 50 GB, VNIC pública e **Assign a public IPv4 address**.
4. Envie sua chave SSH pública (a Oracle não permite baixar a privada depois).
5. Na **Security List** da sub-rede pública, adicione ingresso TCP:

| Porta | Origem | Uso |
| :--- | :--- | :--- |
| 22 | Seu IP/32 (recomendado) | SSH |
| 80 | `0.0.0.0/0` | HTTP e desafio ACME |
| 443 | `0.0.0.0/0` | HTTPS |

A imagem Ubuntu da Oracle também tem um `REJECT` no `iptables` que bloqueia
80/443 mesmo com a Security List aberta. O `setup-vps.sh` detecta e corrige.

---

## 4. Preparar a VM

Conecte por SSH:

```bash
ssh -i ~/.ssh/animedoro.key ubuntu@SEU_IP
# Na Hostinger o usuário pode ser root ou o que você criou.
```

Instale o Git, clone o projeto e rode o script:

```bash
sudo apt update && sudo apt install -y git
git clone https://github.com/diegodutradev/animedoro.git
cd animedoro
sudo bash deploy/setup-vps.sh
```

O script:

1. instala Docker + Compose pelo repositório oficial (amd64 e arm64);
2. libera 22/80/443 no `iptables` **apenas** se detectar a regra `REJECT` da
   Oracle;
3. configura o `ufw` se ele já existir (caso da Hostinger);
4. instala e habilita o `fail2ban` para proteger o SSH;
5. cria 2 GB de swap (ajuda no build em VMs de 1 vCPU);
6. adiciona seu usuário ao grupo `docker`.

Saia e entre novamente no SSH (ou rode `newgrp docker`) e confirme:

```bash
docker --version
docker compose version
sudo ufw status          # se ufw existir
sudo fail2ban-client status sshd
```

---

## 5. Apontar o domínio

### Hostinger (domínio grátis ou próprio)

No **hPanel → Domínios → Zona DNS**, crie:

| Tipo | Nome | Valor | TTL |
| :--- | :--- | :--- | :--- |
| A | `@` | IP da VPS | 300 |
| A | `www` | IP da VPS | 300 |

### DuckDNS (grátis)

1. Crie o subdomínio e informe o IP da VPS.
2. Opcional: mantenha atualizado por cron na VM:

```bash
crontab -e
*/5 * * * * curl -fsS "https://www.duckdns.org/update?domains=SEU_SUBDOMINIO&token=SEU_TOKEN&ip=" >/dev/null
```

### Domínio próprio em outro registrador

Crie um registro **A** para o IP da VPS. Se usar Cloudflare, deixe o proxy
**desligado (DNS only)** durante a emissão do certificado.

Confirme antes de subir o Caddy:

```bash
nslookup seu-dominio.com
```

O Caddy precisa que o domínio já resolva para a VPS para pedir o certificado.

---

## 6. Configurar o e-mail (Brevo)

1. Crie a conta e valide seu e-mail.
2. Em **SMTP & API → SMTP**, copie host, porta, login e a **chave SMTP**
   (não é a senha da conta).
3. Em **Senders**, cadastre e confirme o endereço remetente.

Use **porta 587** (STARTTLS) ou **465** (TLS direto). O Laravel escolhe o
scheme pelo porto — **não defina `MAIL_SCHEME`**. O valor `tls` não existe no
Symfony Mailer e quebra o envio com `UnsupportedSchemeException`.

Sem SMTP válido o cadastro até funciona, mas o usuário não recebe o link de
verificação e não conclui o fluxo.

---

## 7. Configurar o `.env.prod`

Na pasta do projeto, na VM:

```bash
cp .env.prod.example .env.prod
chmod 600 .env.prod
openssl rand -base64 32   # APP_KEY (prefixe com "base64:")
openssl rand -hex 24      # DB_PASSWORD
openssl rand -hex 24      # DB_ROOT_PASSWORD
nano .env.prod
```

Exemplo preenchido:

```dotenv
APP_URL=https://animedoro.tech
APP_DOMAIN=animedoro.tech
APP_KEY=base64:COLE_A_CHAVE_GERADA
HTTP_PORT=80
HTTPS_PORT=443
SESSION_SECURE_COOKIE=true

DB_DATABASE=animedoro
DB_USERNAME=animedoro
DB_PASSWORD=COLE_A_SENHA_HEX
DB_ROOT_PASSWORD=COLE_A_OUTRA_SENHA_HEX

MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=SEU_LOGIN_SMTP
MAIL_PASSWORD=SUA_CHAVE_SMTP
MAIL_FROM_ADDRESS=seu-email-verificado@example.com
MAIL_FROM_NAME=Animedoro

LOG_LEVEL=warning
RUN_MIGRATIONS=true
QUEUE_CONNECTION=database
```

Notas:

- `APP_DOMAIN` é o domínio **sem** `https://`; é o que o Caddy usa no
  certificado.
- `APP_URL` precisa ser exatamente a URL pública com `https://`.
- Use senhas em hexadecimal para evitar problemas de aspas e caracteres
  especiais.
- `.env.prod` é ignorado pelo Git. Nunca o commite.
- O container **não lê** o `.env.prod`: quem lê é o Docker Compose, que injeta
  as variáveis em `environment`. Depois de alterar o arquivo, rode `up -d`
  (não basta `restart`).
- `QUEUE_CONNECTION=database` (padrão do compose) exige os serviços `worker` e
  `scheduler` ativos; eles sobem no mesmo `up -d --build` e usam
  `/usr/local/bin/entrypoint.worker.sh`.
- O MySQL só aplica `DB_PASSWORD` na **primeira** inicialização do volume. Se
  trocar a senha depois, o banco continua com a antiga (`Access denied`).

Valide a configuração sem subir nada:

```bash
docker compose -f docker-compose.vps.yml --env-file .env.prod config > /dev/null
```

---

## 8. Subir a aplicação

```bash
docker compose -f docker-compose.vps.yml --env-file .env.prod up -d --build
docker compose -f docker-compose.vps.yml --env-file .env.prod ps
docker compose -f docker-compose.vps.yml --env-file .env.prod logs -f caddy
```

A primeira build leva de 5 a 20 minutos (Node + Composer + PHP), dependendo da
CPU. O entrypoint espera o MySQL, roda `config:cache`, `route:cache`,
`view:cache` e `migrate --force`, e então inicia o PHP-FPM. Os serviços
`worker` (fila `emails,default`) e `scheduler` (`schedule:work`) sobem junto com
a stack, aguardam o MySQL e a tabela `jobs` criada pelas migrations e sobem
non-root com `cap_drop: ALL`. A fila usa o próprio MySQL
(`QUEUE_CONNECTION=database`).

Nos logs do Caddy, procure `certificate obtained successfully`. Depois:

```bash
curl -I https://seu-dominio.com
```

Espere `200` ou `302` e os headers `Strict-Transport-Security`,
`X-Content-Type-Options`, `X-Frame-Options` e `X-Request-Id`.

---

## 9. Deploy automático (GitHub Actions)

O workflow `.github/workflows/deploy.yml` já existe, mas fica **desligado** até
você configurar os segredos. Ele só executa depois que o CI passa.

No GitHub, em **Settings**:

1. **Secrets and variables → Actions → New repository secret**:
   - `VPS_HOST` — IP ou domínio da VPS
   - `VPS_USER` — usuário do SSH (ex.: `ubuntu` ou `root`)
   - `VPS_SSH_KEY` — chave privada dedicada ao deploy (sem passphrase)
2. **Variables**: `DEPLOY_ENABLED=true` e `APP_DOMAIN=seu-dominio.com`
3. **Environments → production** (opcional): exigir aprovação manual.

Na VM, autorize a chave pública do deploy em `~/.ssh/authorized_keys`.

Depois, todo push na `main` que passar no CI dispara: backup → `git pull` →
rebuild → healthcheck. Se o site não responder, o job falha.

Detalhes do pipeline, leitura de logs e troubleshooting: **[docs/CI-CD.md](CI-CD.md)**.

---

## 10. Operação

### Backup do banco

```bash
bash deploy/backup.sh
ls -lh backups/
```

Os dumps ficam em `backups/` (ignorado pelo Git) e backups com mais de 14 dias
são removidos. Agende no cron:

```bash
crontab -e
0 3 * * * cd /home/ubuntu/animedoro && bash deploy/backup.sh >> backups/backup.log 2>&1
```

Backup no mesmo disco **não é disaster recovery**. Copie para fora da VM:

```bash
scp -i ~/.ssh/animedoro.key ubuntu@SEU_IP:~/animedoro/backups/*.sql.gz .
```

### Restaurar um backup

O restore **sobrescreve** o banco. Carregue o `.env.prod` antes para ter
`DB_ROOT_PASSWORD` e `DB_DATABASE` no ambiente:

```bash
cd ~/animedoro
set -a; . ./.env.prod; set +a
gunzip < backups/animedoro-AAAAMMDD-HHMMSS.sql.gz \
  | docker compose -f docker-compose.vps.yml --env-file .env.prod exec -T mysql \
      env MYSQL_PWD="$DB_ROOT_PASSWORD" mysql -uroot "$DB_DATABASE"
```

### Atualizar

```bash
bash deploy/update.sh
```

O script faz backup, `git pull --ff-only`, rebuild e `up -d`. Use
`SKIP_BACKUP=1 bash deploy/update.sh` só quando o update não tocar no banco.

### Fila, e-mails e agendamentos

Os e-mails de verificação/redefinição, a auditoria e o job da vitrine rodam em
background nos serviços `worker` e `scheduler`. Acompanhe e opere assim:

```bash
# logs dos consumidores e do agendador
docker compose -f docker-compose.vps.yml --env-file .env.prod logs --tail=100 worker
docker compose -f docker-compose.vps.yml --env-file .env.prod logs --tail=100 scheduler

# jobs pendentes/falhos e retry manual
docker compose -f docker-compose.vps.yml --env-file .env.prod exec app php artisan queue:failed
docker compose -f docker-compose.vps.yml --env-file .env.prod exec app php artisan queue:retry all

# tarefas agendadas registradas
docker compose -f docker-compose.vps.yml --env-file .env.prod exec app php artisan schedule:list
```

- E-mails e auditoria usam `Tries(3)` com backoff; a vitrine retenta com
  backoff maior e mantém o cache de falha de 5 min da landing.
- `failed_jobs` é podado diariamente (7 dias) e `auth:clear-resets` roda a cada
  15 min pelo `scheduler`.
- O `worker` recicla o processo a cada hora (`--max-time=3600`) e reinicia
  sozinho via `restart: unless-stopped`.

### Logs e diagnóstico

```bash
docker compose -f docker-compose.vps.yml --env-file .env.prod ps
docker compose -f docker-compose.vps.yml --env-file .env.prod logs --tail=100 app
docker compose -f docker-compose.vps.yml --env-file .env.prod logs -f caddy
```

Cada resposta tem `X-Request-Id`; o mesmo valor aparece no contexto dos logs.

### Reiniciar e parar

```bash
# reinicia sem mudar configuração
docker compose -f docker-compose.vps.yml --env-file .env.prod restart app

# recria com as variáveis atuais do .env.prod
docker compose -f docker-compose.vps.yml --env-file .env.prod up -d

# para tudo, mantendo volumes (banco e certificados)
docker compose -f docker-compose.vps.yml --env-file .env.prod down
```

> **Nunca rode `down -v` em produção.** O `-v` apaga o banco e os certificados.

### Disco e sistema

```bash
df -h
docker system df
docker image prune -f
sudo apt update && sudo apt upgrade -y
```

Se o kernel for atualizado, `sudo reboot`. Os containers voltam sozinhos por
causa do `restart: unless-stopped`.

---

## 11. Problemas comuns

| Sintoma | Causa provável | Solução |
| :--- | :--- | :--- |
| `Permission denied (publickey)` | Chave/usuário errado ou ACL do Windows | Use o usuário correto, confira o caminho e ajuste com `icacls` |
| `Out of host capacity` (Oracle) | Falta de ARM na região | 1 OCPU / 6 GB, outro AD ou tentar depois |
| Caddy reiniciando | Caddyfile inválido ou DNS ainda não propagou | `logs caddy`; confira `nslookup` |
| Certificado não emitido | 80/443 bloqueadas ou DNS errado | Security List/hPanel, `iptables`/`ufw`, DNS |
| `502 Bad Gateway` | App subindo ou MySQL falhou | `logs app`, `logs mysql`, `ps` |
| `419 Page Expired` | Cookie `Secure` com HTTP ou `APP_URL` errado | Acesse por `https://` e alinhe `APP_URL` |
| Loop de redirect | `APP_URL` e `APP_DOMAIN` divergentes | Alinhe os dois e rode `up -d` |
| E-mail não chega | Remetente não validado, SMTP errado, spam ou worker parado | Valide o sender, confira `logs app` e `logs worker`, veja `queue:failed` |
| Fila acumulando em `jobs` | Worker parado ou sem conexão com o MySQL | `ps`, `logs worker` e `queue:failed`; os containers reiniciam via `unless-stopped` |
| Vitrine sem atualizar após 12h | Scheduler parado ou falha na AniList | `logs scheduler`, `queue:failed` e `schedule:list` |
| `UnsupportedSchemeException` | `MAIL_SCHEME=tls` | Remova a variável; o porto define o scheme |
| `Access denied` no MySQL | Senha mudou depois do volume criado | Volte a senha antiga ou `ALTER USER` |
| `git pull` com conflito | Arquivo editado na VM | Não edite produção; `git status` e desfaça |

---

## 12. Custos e limites

| Item | Custo |
| :--- | :--- |
| Hostinger VPS KVM 1 (12 meses) | ~R$30–45/mês equivalente, pago no ato |
| Oracle Always Free | R$ 0 dentro dos limites |
| Domínio grátis (1º ano, Hostinger) | R$ 0 (renovação paga) |
| Domínio próprio | ~R$40/ano (`.com.br`) |
| Brevo | R$ 0 (300 e-mails/dia) |

Riscos: a renovação da VPS sobe; TLD grátis passa a ser cobrado; a Oracle pode
recuperar instâncias ociosas; nenhum free tier tem SLA.

---

## Apêndice A — Especificidades da Oracle Always Free

- Shape ARM `VM.Standard.A1.Flex`; o free tier cobre até 2 OCPUs / 12 GB e
  200 GB de block storage no total.
- A conta exige cartão só para verificação. **Não faça upgrade** para Pay As
  You Go sem querer.
- A Oracle pode recuperar instâncias consideradas ociosas (CPU e rede baixas
  por vários dias). Mantenha backups fora da VM.
- A imagem Ubuntu bloqueia 80/443 no `iptables`; o `setup-vps.sh` corrige.

## Apêndice B — Migrar de provedor

A stack é portátil entre VPS:

1. Na VM nova: `git clone`, `setup-vps.sh`, `.env.prod` e `up -d --build`.
2. Restaure o último dump do banco.
3. Troque o registro A para o novo IP (TTL baixo acelera).
4. Espere o Caddy emitir o certificado e valide o login.

O volume do MySQL **não** deve ser copiado entre versões diferentes; use
`mysqldump`/restore.
