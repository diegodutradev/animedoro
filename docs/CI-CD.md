# CI/CD do Animedoro

Documento de estudo e de operação. Explica o que roda no GitHub Actions, por
que cada peça existe e como agir quando algo falha.

---

## 1. CI e CD em uma frase

| Sigla | Nome | O que significa aqui |
| :--- | :--- | :--- |
| **CI** | Continuous Integration | Todo push/PR roda testes, Pint, `composer audit` e build do frontend em uma máquina limpa. Se falhar, o merge é bloqueado. |
| **CD** | Continuous Delivery | O código aprovado fica pronto para ir ao ar com um deploy automático (ou manual, via `workflow_dispatch`). |

O CI responde **"este código é confiável?"**. O CD responde **"como ele chega
ao servidor?"**.

---

## 2. Pipeline de CI (`.github/workflows/ci.yml`)

Dois jobs independentes, executados em paralelo:

```text
push / pull_request / manual
        │
        ├── PHP (testes, Pint e audit) ── MySQL 8.4 descartável
        └── Frontend (build) ──────────── Node 22 + Vite
```

### Job `php`

| Step | O que faz |
| :--- | :--- |
| `actions/checkout` | Baixa o repositório no runner |
| `shivammathur/setup-php` | Instala PHP 8.3 e as extensões necessárias |
| `composer install` | Instala exatamente o que está no `composer.lock` |
| `cp .env.example .env` + `key:generate` | Cria o mínimo para o Laravel subir |
| `pint --test` | Falha se a formatação divergir |
| `composer audit` | Falha se houver dependência com CVE conhecida |
| `php artisan test` | Roda a suíte no MySQL `animedoro_test` |

O MySQL vem do bloco `services`, com healthcheck. Ele é **efêmero**: nasce e
morre com o job. A suíte exige MySQL 8.4; não há suporte a SQLite.

### Job `frontend`

Roda `npm ci` (determinístico, respeita o `package-lock.json`) e
`npm run build`. Pega erros que o PHP não vê: import quebrado, classe Tailwind
inválida, build que funciona no Windows e falha no Linux.

### Decisões que valem entender

- **`concurrency` + `cancel-in-progress`**: dois pushes seguidos cancelam o run
  antigo. Economiza tempo e evita resultado obsoleto.
- **`permissions: contents: read`**: o token do workflow só lê o repositório.
- **`timeout-minutes`**: build travado morre em 15 minutos em vez de consumir
  horas de runner.
- **`workflow_dispatch`**: permite rodar manualmente pela aba Actions.

---

## 3. Pipeline de deploy (`.github/workflows/deploy.yml`)

```text
PR ──────────────▶ preflight (sem servidor)
CI na main ──────▶ preflight ──▶ deploy (se DEPLOY_ENABLED=true)
manual ──────────▶ preflight ──▶ deploy (se DEPLOY_ENABLED=true)
```

### Job `preflight`

Roda **sem VPS** e valida o que costuma quebrar só na hora do deploy:

- `shellcheck deploy/*.sh docker/php/entrypoint.worker.sh` — erros de shell (inclui o entrypoint dos serviços `worker`/`scheduler`);
- `docker compose config` com `.env.prod.example` para `docker-compose.prod.yml` e `docker-compose.vps.yml` — variáveis, serviços (`worker`/`scheduler`, incluindo o `QUEUE_CONNECTION`) e sintaxe;
- `caddy validate` — Caddyfile.

Ele roda em todo PR. Se você quebrar a stack de produção, o PR fica vermelho
antes do merge.

### Job `deploy`

Só executa quando **todas** as condições são verdadeiras:

1. não é um PR;
2. `DEPLOY_ENABLED == 'true'` (variável do repositório);
3. o CI anterior concluiu com sucesso (ou é execução manual).

O script remoto:

```bash
cd "$HOME/animedoro"
bash deploy/update.sh        # backup + git pull + rebuild + up -d
curl -fsS "https://$APP_DOMAIN/"   # healthcheck real
```

Se o site não responder, o job falha. O `update.sh` já faz backup antes de
puxar código novo, porque migrations podem alterar o schema.

O `concurrency` fica **no job `deploy`**, não no workflow. Se estivesse no
topo, os preflights de vários PRs abertos ao mesmo tempo entrariam na mesma
fila e seriam cancelados entre si — foi o que aconteceu quando o Dependabot
abriu várias PRs de uma vez. Preflight é validação de PR e deve rodar sempre;
só o deploy real precisa de fila exclusiva.

### Por que o deploy espera o CI

Deployar código vermelho é a forma mais rápida de derrubar produção. O
`workflow_run` garante a ordem: **CI verde → deploy**. Isso é Continuous
Delivery de verdade, não "push e reza".

---

## 4. Como ativar o deploy

Enquanto você não configurar nada, o job `deploy` aparece como **skipped**.

No GitHub, em **Settings → Secrets and variables → Actions**:

| Tipo | Nome | Valor |
| :--- | :--- | :--- |
| Secret | `VPS_HOST` | IP ou domínio da VPS |
| Secret | `VPS_USER` | usuário do SSH (`ubuntu`, `root`, ...) |
| Secret | `VPS_SSH_KEY` | chave privada dedicada ao deploy |
| Variable | `DEPLOY_ENABLED` | `true` |
| Variable | `APP_DOMAIN` | `seu-dominio.com` (sem `https://`) |

Opcional: crie o environment **production** em **Settings → Environments** para
exigir aprovação manual antes do deploy.

Na VM, a chave pública correspondente precisa estar em
`~/.ssh/authorized_keys` do usuário configurado.

### Segredo x variável x environment

- **Secret**: valor sensível, mascarado no log, não pode ser lido depois.
- **Variable**: valor não sensível, visível e editável.
- **Environment**: agrupa secrets/variables e regras de proteção (aprovação,
  branches permitidas) para um destino específico, como `production`.

---

## 5. Proteção da branch `main`

Em **Settings → Branches → Add branch protection rule**:

- ✅ Require a pull request before merging;
- ✅ Require status checks to pass: `PHP (testes, Pint e audit)` e
  `Frontend (build)`;
- ✅ Require branches to be up to date before merging.

**Não** marque "Require approvals" se você trabalha sozinho: o GitHub não
permite aprovar o próprio PR e você ficaria travado. A proteção útil é exigir
**checks verdes**. Você mergeia o próprio PR normalmente.

---

## 6. Fluxo de trabalho com branches

Mesmo sozinho, o fluxo com PR vale porque o CI roda antes do merge e o
histórico fica legível.

```bash
# 1. atualize a main
git checkout main
git pull

# 2. crie a branch da tarefa
git checkout -b feat/perfil

# 3. trabalhe, commite em passos pequenos
git add .
git commit -m "adiciona pagina de perfil"

# 4. publique e abra o PR
git push -u origin feat/perfil
```

No GitHub, abra o Pull Request para `main`. O CI roda. Com os checks verdes,
use **Squash and merge** e apague a branch.

```bash
# 5. volte para a main atualizada
git checkout main
git pull
```

Boas práticas:

- **uma branch por assunto** (`feat/`, `fix/`, `chore/`, `docs/`);
- commits pequenos e com mensagem no imperativo;
- nunca commitar direto na `main` depois de ativar a proteção;
- `git pull --rebase` na branch antes de mergear se a `main` andou.

---

## 7. Como ler um run vermelho

1. Aba **Actions** → run vermelho.
2. Veja o grafo: `php` e `frontend` em paralelo.
3. Clique no job vermelho → steps com ✅/❌.
4. Clique no step ❌ → log completo.
5. **Annotations** no topo indicam arquivo e linha quando a ferramenta suporta.
6. **Re-run failed jobs** refaz só o que falhou.

Diferenças:

- **step falhou** = comando retornou código diferente de zero;
- **job falhou** = algum step falhou, foi cancelado ou estourou o timeout;
- **workflow falhou** = algum job falhou.

Sempre leia o log **antes** de mexer no código. A causa está lá em quase todos
os casos.

---

## 8. Exercícios para aprender na prática

| # | Exercício | Conceito |
| :--- | :--- | :--- |
| 1 | Abra um PR mudando só o README | Pull request, checks, merge |
| 2 | Na branch, troque um `assertTrue(true)` por `assertTrue(false)` | Leitura de log, falha de step |
| 3 | Deixe um espaço a mais em um arquivo PHP | Pint falhando antes dos testes |
| 4 | Rode o workflow manualmente em Actions → CI → Run workflow | `workflow_dispatch` |
| 5 | Crie uma variável `DEPLOY_ENABLED=false` e observe o job `deploy` | `if`, variáveis, jobs skipped |

---

## 9. Dependabot e atualizações de dependências

`.github/dependabot.yml` abre PRs semanais para Composer, npm e GitHub Actions.
Cada PR roda o CI. Revise, veja o verde e mergeie.

### Grupos só com minor/patch

Os grupos (`laravel`, `livewire`, `frontend`, `actions`) usam
`update-types: [minor, patch]`. Atualizações **major** abrem PRs separadas.
Isso evita o problema clássico: um major quebrado bloqueia um grupo inteiro
que também trazia patches seguros.

### Majors ignorados de propósito

| Dependência | Motivo | Quando revisar |
| :--- | :--- | :--- |
| `livewire/livewire` 4.x | Migração com breaking changes; o teste do middleware `verified` no update falha | Em uma branch dedicada, depois das features atuais |
| `phpunit/phpunit` 13.x | Exige PHP >= 8.4.1; o projeto e o CI usam PHP 8.3 | Depois de subir a imagem e o CI para PHP 8.4 |

O Dependabot continua atualizando essas dependências dentro do major atual
(3.x do Livewire, 12.x do PHPUnit). Para liberar um major no futuro, remova a
regra `ignore` correspondente e faça a migração em uma PR própria.

### O que fazer com um PR vermelho

1. Leia o step que falhou.
2. Se for um major incompatível, **feche o PR** (botão "Close pull request" ou
   comentário `@dependabot close`). Não mergeie "só para ver".
3. Se for um patch que quebrou, investigue: o CI achou uma regressão real.
4. Nunca desative o CI para fazer um PR passar.

Isso mantém `composer audit` limpo e evita acumular dívida de dependência sem
transformar atualização automática em aposta.

---

## 10. Troubleshooting

| Sintoma | Causa provável | Solução |
| :--- | :--- | :--- |
| `php` falha no MySQL | Serviço não ficou healthy | Veja o step e o healthcheck; re-run |
| `pint --test` falha | Formatação divergente | `docker compose exec app ./vendor/bin/pint` e commite |
| `composer audit` falha | CVE em dependência | Atualize o pacote e rode a suíte |
| `npm ci` falha | `package-lock.json` fora de sincronia | `npm install` local e commite o lock |
| Deploy skipped | `DEPLOY_ENABLED` ausente/falsa | Crie a variável com `true` |
| Deploy falha no SSH | Chave/usuário/host errados | Confira secrets e `authorized_keys` |
| Deploy falha no healthcheck | App não subiu ou domínio errado | `logs app`, `logs caddy`, `ps` na VM |
| Preflight falha no compose | Variável nova sem default | Atualize `.env.prod.example` |

---

## 11. Próximos passos (não implementados ainda)

- **Larastan** (PHPStan para Laravel) no nível 5, subindo gradualmente.
- **Cobertura mínima** com `php artisan test --coverage --min=70`.
- **Dependabot auto-merge** para patches com CI verde.
- **Build da imagem no CI + GHCR**, deixando a VPS apenas fazer `pull`.
- **Rollback automático** no deploy quando o healthcheck falhar.
- **Sentry** para erros em produção.
