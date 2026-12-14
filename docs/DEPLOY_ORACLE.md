# Deploy gratuito no Oracle Cloud (Always Free)

Este guia coloca o Animedoro no ar com **custo zero** usando a camada Always
Free da Oracle Cloud: uma VM ARM com 2 OCPUs e 12 GB de RAM, Ubuntu 24.04,
Docker, MySQL local e HTTPS automático via Caddy.

> **Importante:** a Oracle pede um cartão de crédito apenas para verificar a
> identidade. O recurso Always Free não é cobrado enquanto você não fizer
> upgrade para Pay As You Go. Leia as limitações no fim deste guia.

## O que você precisa

- Conta na [Oracle Cloud](https://www.oracle.com/cloud/free/) (cartão para verificação).
- Repositório do projeto no GitHub.
- Um subdomínio gratuito no [DuckDNS](https://www.duckdns.org/) ou um domínio próprio.
- Uma conta de e-mail transacional gratuita. O guia usa
  [Brevo](https://www.brevo.com/) (300 e-mails/dia, sem cartão).

## 1. Criar a VM

1. No console da Oracle, abra **Compute → Instances → Create instance**.
2. **Image and shape**: escolha **Canonical Ubuntu 24.04** e o shape
   **VM.Standard.A1.Flex** com **2 OCPUs** e **12 GB** de memória.
   - Se aparecer `Out of host capacity`, tente outro Availability Domain,
     recrie mais tarde ou use 1 OCPU / 6 GB.
3. **Boot volume**: 50 GB (o Always Free permite até 200 GB no total).
4. **Networking**: mantenha a VNIC pública e marque **Assign a public IPv4 address**.
5. **SSH keys**: envie sua chave pública ou gere uma e baixe a privada.
6. Crie a instância e anote o **IP público**.

### Abrir as portas

Na VCN da instância, edite a **Security List** da sub-rede pública e adicione
regras de ingresso:

| Porta | Origem | Uso |
| :--- | :--- | :--- |
| 22 | Seu IP (recomendado) | SSH |
| 80 | `0.0.0.0/0` | HTTP / desafio ACME |
| 443 | `0.0.0.0/0` | HTTPS |

O script de instalação também ajusta o `iptables` da imagem Ubuntu da Oracle,
que bloqueia 80/443 mesmo com a Security List aberta.

## 2. Preparar a VM

Conecte por SSH:

```bash
ssh -i caminho/da/chave ubuntu@SEU_IP_PUBLICO
```

Instale o Git, clone o projeto e rode o script de preparação:

```bash
sudo apt update && sudo apt install -y git
git clone https://github.com/SEU_USUARIO/animedoro.git
cd animedoro
sudo bash deploy/setup-vps.sh
```

O script instala Docker + Compose, libera 22/80/443 no firewall, cria 2 GB de
swap e adiciona seu usuário ao grupo `docker`.

Saia e entre novamente no SSH (ou rode `newgrp docker`) para usar Docker sem
`sudo`.

## 3. Apontar o domínio

### Opção A — DuckDNS (grátis)

1. Crie uma conta e um subdomínio, por exemplo `animedoro-seunome`.
2. Informe o IP público da VM no site.
3. Opcional: mantenha o IP atualizado por cron na VM:

```bash
crontab -e
# adicione (tudo em uma linha):
*/5 * * * * curl -fsS "https://www.duckdns.org/update?domains=animedoro-seunome&token=SEU_TOKEN&ip=" >/dev/null
```

Seu endereço será `https://animedoro-seunome.duckdns.org`.

### Opção B — domínio próprio

Crie um registro **A** apontando para o IP público da VM e espere a propagação
(consulte com `dig +short seu-dominio.com`).

## 4. Configurar o e-mail (Brevo)

1. Crie a conta no Brevo e valide seu e-mail.
2. Em **SMTP & API → SMTP**, copie o servidor, a porta, o login e a chave SMTP.
3. Em **Senders**, cadastre e confirme o endereço que aparecerá como remetente
   (pode ser o seu e-mail; para produção com domínio próprio, valide o domínio).
4. Guarde a chave SMTP para o `.env.prod` — ela não é a senha da conta.

O Laravel usa esse SMTP para verificação de e-mail e redefinição de senha. Sem
ele, o cadastro funciona mas o usuário não recebe o link de confirmação.

## 5. Configurar o `.env.prod`

Na pasta do projeto, na VM:

```bash
cp .env.prod.example .env.prod
chmod 600 .env.prod
openssl rand -base64 32   # use a saída como APP_KEY, prefixando "base64:"
openssl rand -hex 24      # sugestão para DB_PASSWORD
openssl rand -hex 24      # sugestão para DB_ROOT_PASSWORD
nano .env.prod
```

Exemplo preenchido:

```dotenv
APP_URL=https://animedoro-seunome.duckdns.org
APP_DOMAIN=animedoro-seunome.duckdns.org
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
MAIL_SCHEME=tls
MAIL_FROM_ADDRESS=seu-email-verificado@example.com
MAIL_FROM_NAME=Animedoro

LOG_LEVEL=warning
RUN_MIGRATIONS=true
```

Notas:

- `APP_DOMAIN` é o domínio **sem** `https://`; é o endereço que o Caddy usa
  para emitir o certificado.
- `APP_URL` precisa ser exatamente a URL pública com `https://`.
- Use senhas em hexadecimal para evitar problemas de aspas/caracteres especiais.
- O arquivo `.env.prod` é ignorado pelo Git. Nunca o commite.

## 6. Subir a aplicação

```bash
docker compose -f docker-compose.vps.yml --env-file .env.prod up -d --build
docker compose -f docker-compose.vps.yml --env-file .env.prod ps
```

A primeira build leva alguns minutos (Node + Composer + PHP). O entrypoint
aguarda o MySQL, gera os caches do Laravel e roda as migrations.

Acompanhe:

```bash
docker compose -f docker-compose.vps.yml --env-file .env.prod logs -f app
docker compose -f docker-compose.vps.yml --env-file .env.prod logs -f caddy
```

Quando o Caddy terminar de emitir o certificado, acesse
`https://SEU_DOMINIO`, crie sua conta e confirme o e-mail.

## 7. Operação

### Atualizar

```bash
bash deploy/update.sh
```

O script faz `git pull`, reconstruí a imagem e roda as migrations pendentes.

### Backup do banco

```bash
bash deploy/backup.sh
```

Os dumps ficam em `backups/` (ignorado pelo Git) e backups com mais de 14 dias
são removidos. Agende no cron:

```bash
crontab -e
0 3 * * * cd /home/ubuntu/animedoro && bash deploy/backup.sh >> backups/backup.log 2>&1
```

Para restaurar:

```bash
gunzip < backups/animedoro-AAAAMMDD-HHMMSS.sql.gz \
  | docker compose -f docker-compose.vps.yml --env-file .env.prod exec -T mysql \
      env MYSQL_PWD="$DB_ROOT_PASSWORD" mysql -uroot animedoro
```

(Troque `animedoro` pelo valor de `DB_DATABASE`, se diferente.)

### Logs e diagnóstico

```bash
docker compose -f docker-compose.vps.yml --env-file .env.prod logs -f app
docker compose -f docker-compose.vps.yml --env-file .env.prod logs -f nginx
docker compose -f docker-compose.vps.yml --env-file .env.prod logs -f caddy
```

O Laravel também devolve `X-Request-Id` em cada resposta; o mesmo valor aparece
no contexto dos logs.

## 8. Problemas comuns

| Sintoma | Causa provável | Solução |
| :--- | :--- | :--- |
| `502 Bad Gateway` | App ainda subindo ou MySQL falhou | Veja `logs app` e `logs mysql`; aguarde o healthcheck |
| Caddy não emite certificado | DNS errado ou 80/443 bloqueadas | Confira o IP no DuckDNS, Security List e iptables |
| Loop de redirect / cookie não persiste | `APP_URL` ou `APP_DOMAIN` divergentes | Corrija o `.env.prod`, `docker compose ... up -d` |
| Erro 419 no login | Cookie `Secure` com HTTP ou domínio errado | Acesse sempre por `https://` e confira `APP_URL` |
| E-mail não chega | Remetente não validado ou credencial SMTP errada | Valide o sender no Brevo e confira `logs app`; verifique spam |
| MySQL unhealthy | Senha com caractere especial sem aspas | Use senhas hex e recrie o volume apenas se necessário |
| `Out of host capacity` | Falta de capacidade ARM na região | Tente outro AD/região ou 1 OCPU / 6 GB |

## 9. Limitações do Always Free

- A Oracle pode **recuperar instâncias Always Free ociosas**. A política considera
  ociosidade quando, por 7 dias, o percentil 95 de CPU e de rede fica baixo.
  Para um app pessoal de pouco tráfego, mantenha backups e esteja preparado para
  recriar a VM. Uso real frequente reduz o risco.
- A conta pode exigir verificação por cartão; não faça upgrade para Pay As You Go
  sem querer, pois aí a cobrança passa a valer.
- O Always Free não tem SLA nem suporte com compromisso de disponibilidade.
- O Brevo limita a 300 e-mails/dia no plano gratuito; suficiente para uso pessoal.
- DuckDNS é mantido por doações; para algo mais estável, use um domínio próprio.
- Se a Oracle não for uma opção (sem cartão ou sem capacidade), alternativas
  gratuitas têm limitações maiores: Fly.io dá US$ 5/mês de crédito com cartão,
  Koyeb free tem 0,1 vCPU/512 MB e PostgreSQL (não MySQL), e hospedagens PHP
  compartilhadas gratuitas não rodam Docker/MySQL com a mesma liberdade.
