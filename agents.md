# AGENTS.md — Animedoro

> Guia operacional para agentes de IA e pessoas desenvolvedoras.
> Sintetiza a auditoria técnica de 12/12/2026 e as regras que não podem ser quebradas.
> Última atualização: 29/12/2026.

---

## 1. Visão rápida

- **Produto:** timer de foco (Pomodoro) com modos **Easy** (40 min) e **Hard** (60 min); ao concluir um bloco, o usuário desbloqueia um episódio de anime e acumula pontos no ranking mensal e no ranking geral (all-time).
- **Stack:** PHP 8.3, Laravel 13, Livewire 3, MySQL 8.4, Tailwind/Vite, Docker Compose.
- **Assíncrono:** `QUEUE_CONNECTION=database` nos três composes, com containers `worker` (`queue:work --queue=emails,default`) e `scheduler` (`schedule:work`). E-mails (`VerifyEmail`/`ResetPassword`), auditoria (`RecordDomainActivity`) e a renovação da vitrine (`RefreshShowcaseCovers`, agendada) rodam fora do request.
- **Código da aplicação:** `src/`
- **Infra local:** `docker-compose.yml`, `docker/`
- **Deploy:** VPS única (Hostinger KVM 1 recomendada; Oracle Always Free como alternativa) com `docker-compose.vps.yml`; guia em `docs/DEPLOY.md`.
- **CI/CD:** `.github/workflows/ci.yml` + `deploy.yml`; guia em `docs/CI-CD.md`.
- **Autenticação:** sessão (`web`) + e-mail verificado (`MustVerifyEmail`) com e-mail transacional próprio da marca (`App\Notifications\VerifyEmail`, enfileirado) e reset próprio (`App\Notifications\ResetPassword`, enfileirado).
- **Multiusuário:** todo dado de anime/sessão pertence a um `user_id`.
- **Avatares:** todo usuário tem um dos 21 avatares do catálogo fechado (`App\Domain\Avatar`), sorteado na criação e trocável no perfil; sem upload.
- **Vitrine:** README com capturas reais em `docs/screenshots/` (landing, timer, foco, recompensa, biblioteca, dashboard, rankings mensal/geral, perfil e e-mail de verificação), todas padronizadas em 1281×1220 px; guias em `docs/DEPLOY.md` e `docs/CI-CD.md`.

**Regra de ouro:** nenhuma leitura ou escrita de dados de usuário pode ocorrer sem escopo explícito por `user_id`.

---

## 2. Comandos essenciais

```bash
# Subir o ambiente local
docker compose up --build

# Migrations
docker compose exec app php artisan migrate

# Testes
docker compose exec app php artisan test

# Formatação
docker compose exec app ./vendor/bin/pint --test

# Auditoria de dependências
docker compose exec app composer audit

# Frontend (no host, requer Node)
npm install
npm run build

# Filas e agendamentos (worker/scheduler também sobem no compose de dev)
docker compose logs -f worker
docker compose exec app php artisan queue:failed
docker compose exec app php artisan queue:retry all
docker compose exec app php artisan schedule:list

# Produção (stack separada, TLS e non-root)
docker compose -f docker-compose.prod.yml --env-file .env.prod up -d --build

# VPS única (Caddy + Nginx + app + worker + scheduler + MySQL)
docker compose -f docker-compose.vps.yml --env-file .env.prod up -d --build
```

**Atenção:**

- Os testes usam MySQL `animedoro_test` (`src/phpunit.xml`); não há suporte a SQLite.
- O `TestCase` só protege contra MySQL; não rode a suíte apontando para SQLite em arquivo ou para banco de desenvolvimento.
- Nunca execute `migrate:fresh` no banco de desenvolvimento sem confirmação explícita.
- No compose de desenvolvimento, o container `app` não inclui Node; o build de frontend deve rodar no host. As imagens de produção (`Dockerfile.prod`) já compilam os assets em estágio Node.
- O baseline do Pint está normalizado (`pint --test` passa em 158 arquivos). Rode Pint nos arquivos alterados antes de finalizar.
- A suíte atual tem 269 testes / 1684 asserções; inclui `TimerFrontendTest` (cleanup do timer no Alpine e ticker global do título), `TimerTitleTest` (título nas 5 páginas autenticadas, pausa e isolamento), `TimerTest` (modal de recompensa com capas, fallback da sugestão, troca de anime, limites de episódio e guarda de estado), `DashboardTest` (placeholder de capa e paginação do histórico em 10 itens com ordem, escopo por usuário, sessões em andamento fora, canceladas incluídas e título de anime removido preservado), `DashboardRankingTest` (ranking no dashboard, líder, fora do top 50, opt-out, cache `database`, hover do pódio e privacidade), `RankingMomentumTest` (gaps/pódio), `LayoutFrontendTest` (navbar desktop em linha única, app bar sticky e menu mobile em bottom sheet com foco preso/Escape/scroll lock, seletor de temas em popover/sheet e embutido no menu mobile com store Alpine reativo, `theme-color`, sincronização do avatar do cabeçalho/menu via `avatar-updated`, logo/favicon/fonte da marca (Lilita One 400, sem Bricolage Grotesque), paleta dos 4 temas, sombras da logo em verde e inputs de episódio para 3 dígitos), `AnimeLibraryTest` (biblioteca repaginada, card informativo com status/progresso, filtros com allowlist/query string, paginação de 6 itens com reset ao filtrar, estados vazios, refresh por evento, episódio de 3 dígitos com clamp/transições, remoção soft delete e escrita cruzada), `LoginLandingTest` (landing em `/` com cadastro em `#criar-conta`, CTAs, lazy loading sem chamar AniList, `/login` dedicado, redirect de `/register` e cadastro Livewire via endpoint como convidado), `LoginShowcaseTest` (capas, escape de títulos e fallback), `AvatarTest` (catálogo de 21 avatares e assets locais), `EmailVerificationTest` (envio da notificação com marca no cadastro, HTML/texto, logo embutida, assunto, escape do nome, link assinado e enfileiramento na fila `emails` com payload real no store `database`), `PasswordResetTest` (fila `emails`, templates próprios, escape e link cru no texto), `AuditTrailTest` (listener enfileirado na fila `default`, sem sessão autenticada), `RefreshShowcaseCoversTest` (cache forçado, fila `default`, falha com `ShowcaseRefreshFailed` mantendo fallback e agendamentos), cobertura de avatar em `RegisterTest`/`ProfileTest`/`LeaderboardTest`/`DashboardRankingTest` e regressão de cache `database` sem objetos no `LeaderboardTest`.
- A migration de sessão ativa usa coluna gerada e window function (MySQL 8.0.13+).

### Fluxo de trabalho (branches e PRs)

Mesmo trabalhando sozinho, cada mudança entra por branch + pull request:

```bash
git checkout main && git pull
git checkout -b feat/nome-curto
# ... commits pequenos ...
git push -u origin feat/nome-curto
# abra o PR no GitHub, espere o CI e use "Squash and merge"
git checkout main && git pull
```

- Prefixos: `feat/`, `fix/`, `chore/`, `docs/`.
- A `main` é protegida por **status checks** (`PHP (testes, Pint e audit)` e `Frontend (build)`), não por aprovação. O GitHub não permite aprovar o próprio PR e uma pessoa sozinha **não precisa de segunda conta** para mergear.
- Use **Squash and merge** e apague a branch depois.
- Nunca commite direto na `main` depois de ativar a proteção.

### CI/CD

- `ci.yml`: testes, Pint, `composer audit` e build do frontend em todo push/PR, com MySQL 8.4 como service container.
- `deploy.yml`: o job `preflight` valida scripts, compose e Caddyfile em todo PR; o job `deploy` só roda após CI verde na `main` e com `DEPLOY_ENABLED=true`, usando `VPS_HOST`, `VPS_USER` e `VPS_SSH_KEY`.
- `dependabot.yml`: PRs semanais de Composer, npm e GitHub Actions; grupos só com minor/patch e majors de Livewire/PHPUnit ignorados até a migração.
- Guia completo: `docs/CI-CD.md`.

---

## 3. Arquitetura

```text
Blade / Livewire
      |
      v
UseCase (regra de negócio)
      |
      v
RepositoryInterface
      |
      +--> Eloquent (MySQL)
      +--> AniList (HTTP/GraphQL)
```

| Camada | Onde | Responsabilidade |
|---|---|---|
| Entrada | `src/app/Livewire` | Estado da UI, validação de formulário, orquestração |
| Regras | `src/app/UseCases` + `src/app/Domain` | Invariantes, transições, transações, decisões de negócio |
| DTOs | `src/app/DTO` | Validação/normalização de dados externos antes da persistência |
| Contratos | `src/app/Repositories/Contracts` | Interfaces de persistência/API |
| Persistência | `src/app/Repositories/Eloquent` | Consultas escopadas por usuário |
| API externa | `src/app/Repositories/AniList` + `Services` | Busca de animes |
| Assíncrono | `src/app/Notifications`, `src/app/Events`, `src/app/Listeners`, `src/app/Jobs` + `routes/console.php` | E-mails, auditoria e vitrine fora do request, com retry/backoff e scheduler |
| Modelos | `src/app/Models` | Casts, fillable, relações |
| Views | `src/resources/views` | Apresentação; sem regra de negócio |

**Limite importante:** componentes Livewire não devem acessar Eloquent diretamente nem concentrar regras de negócio. Se a regra precisa ser testada isoladamente, ela pertence a um UseCase ou ao domínio.

---

## 4. Invariantes de negócio

Estas são as regras que o app **deve** garantir. Várias ainda não estão implementadas; trate a lista como contrato.

### 4.1 Sessão de foco

- Um usuário pode ter **no máximo uma** sessão `in_progress` por vez.
- Toda sessão tem um `mode` (`easy` ou `hard`), escolhido no início e imutável durante o foco.
- A duração e a pontuação vêm do `FocusMode`: Easy = 40 min/1 ponto; Hard = 60 min/2 pontos. O cliente envia só o modo; `planned_minutes` é derivado no servidor.
- `start` não pode criar sessão se já existir uma ativa (incluindo pausada).
- `pause` e `resume` só valem para sessão `in_progress` do próprio usuário.
- `pause` não pode sobrescrever uma pausa já aberta.
- `complete` só pode ocorrer após `started_at + planned_minutes + total_paused_seconds`.
- `complete` não pode ocorrer com pausa aberta.
- `cancel` só vale para sessão `in_progress`; não pode reverter uma sessão `completed`/`cancelled`.
- `ended_at` é imutável depois de definido.
- Replays de snapshots Livewire antigos não podem alterar o estado.
- Toda transição deve ser idempotente e verificar linhas afetadas.
- Enquanto há sessão `in_progress`, a contagem regressiva aparece no título da aba em todas as páginas autenticadas; pausada exibe `⏸ mm:ss` congelado. O layout compartilha a sessão ativa via `data-focus-*` e o `app.js` mantém um único ticker global.

### 4.2 Recompensa (episódio)

Uma sessão só pode ser reivindicada se:

- `status === completed`
- `ended_at !== null`
- `anime_id === null` (ainda não reivindicada)
- `episode_watched === null`
- pertencer ao usuário autenticado
- o anime pertencer ao mesmo usuário
- o episódio estiver entre `1` e `total_episodes` (quando total existir)

A reivindicação deve ocorrer em **transação**: atualizar a sessão de forma condicional e só então avançar o anime. Se o update da sessão não afetar linha, o anime não pode ser alterado.

### 4.3 Anime

- `plan_to_watch` só faz sentido com `current_episode = 0`.
- `completed` manual deve preservar `previous_episode` para permitir desfazer.
- Conclusão automática por episódio e conclusão manual devem usar a mesma regra.
- Episódio nunca pode ultrapassar `total_episodes`.
- Status só pode ser um dos valores: `watching`, `completed`, `dropped`, `plan_to_watch`.

### 4.4 Métricas

- Tempo focado = tempo real de foco, descontando pausas.
- Sessão concluída horas depois do deadline não pode contar o tempo ocioso.
- Sessões canceladas contam apenas o tempo efetivamente decorrido, conforme decisão de produto.
- Episódios assistidos contam apenas recompensas realmente reivindicadas; se o anime for removido depois, o episódio permanece no histórico (a recompensa aconteceu).
- Animes removidos (soft delete) não aparecem na biblioteca nem nas sugestões de recompensa e não contam em `completedCount()`. O histórico de sessões usa `withTrashed()` para preservar o título e o contexto; a remoção não apaga sessões nem episódios já reivindicados.
- Pontos dos rankings (mensal e geral): sessão `completed` em Easy = 1, em Hard = 2; cada episódio reivindicado soma +1. Sessão cancelada não pontua; recompensa pulada mantém só os pontos do bloco.

### 4.5 Rankings (mensal e geral)

- São a única consulta cross-user do app e vivem em `LeaderboardRepository`, nunca no repositório escopado por usuário. A mesma query parametrizada atende os dois períodos.
- Participam apenas usuários verificados (`email_verified_at`) e com `show_in_ranking = true`.
- **Mensal:** só entra quem pontuou no mês corrente; o mês é o de `America/Sao_Paulo`, com limites convertidos para UTC na consulta porque `ended_at` é gravado em UTC.
- **Geral (all-time):** soma todas as sessões concluídas e episódios reivindicados do histórico; usuários sem pontos no mês atual continuam aparecendo se já pontuaram algum dia.
- Pontos = sessões `completed` (Easy 1, Hard 2) + episódios reivindicados (`episode_watched`). Canceladas não pontuam em nenhum período.
- Desempate: minutos focados **somente de sessões concluídas** (no mês ou no histórico, conforme o período); nome e id garantem ordem determinística.
- Saída: top 50 + posição do usuário; nome completo e avatar (chave do catálogo fechado) são os únicos dados pessoais expostos. Nunca exponha e-mail nem id interno na view.
- Cache de 5 minutos para lista e posição individual em cada período (`LeaderboardCache`), sempre com arrays escalares hidratados em `LeaderboardEntry` (incluindo a chave do avatar); o Laravel 13 usa `cache.serializable_classes = false`. O opt-out, a troca de avatar e a troca de nome devem invalidar os dois na hora (`LeaderboardCache::forgetForUser`).
- **Dashboard:** o resumo de ranking (`GetDashboardRankingUseCase` + `RankingMomentum`) reutiliza os dois UseCases de ranking com o mesmo cache/privacidade e só lê os `LeaderboardEntry` (lista já ordenada por posição). Exibe posição, avatar, pontos, minutos e progresso até o próximo alvo: para o líder, o vice (vantagem em pontos ou minutos); para quem está ranqueado, o imediatamente acima; para fora do top 50, o 50º colocado. Gap de pontos = diferença de pontos; empatado em pontos, faltam `focusMinutes do alvo - minhas + 1` minutos focados. Opt-out mascara posição/alvo com aviso e link para `/perfil`; sem pontos mostra estado vazio com CTA. Pódio = top 3 do mês; só nome, avatar, posição, pontos e minutos são exibidos (nunca e-mail/id).

### 4.6 Isolamento entre usuários

- Toda consulta de anime/sessão deve filtrar por `user_id`.
- Nunca confie em IDs vindos do cliente.
- Não use `find($id)` global em modelos que pertencem a usuário.
- `exists:animes,id` deve ser escopado com `where('user_id', Auth::id())`.
- Testes de escrita cruzada são obrigatórios para qualquer novo fluxo.

### 4.7 Avatares

- Todo usuário tem exatamente um avatar do catálogo fechado `App\Domain\Avatar` (`'1'` a `'21'`); não existe upload nem URL externa.
- `users.avatar` é `NOT NULL`; a migration faz backfill aleatório e o hook `creating` do modelo `User` sorteia um avatar válido quando nenhum é informado (inclusive no cadastro). Um avatar explícito e válido é preservado.
- A troca no perfil passa por `UpdateAvatarUseCase`, valida contra a allowlist (`Rule::enum` no Livewire + `Avatar::tryFrom` no domínio), persiste, audita `profile.avatar_updated` sem dados sensíveis e invalida o cache dos rankings (`LeaderboardCache::forgetForUser`). A troca de nome também invalida o cache.
- Header, dashboard (resumo mensal/geral e pódio) e ranking (top 50 e posição individual) exibem o avatar do usuário; a chave/URL local é dado público permitido, mas e-mail e id interno continuam proibidos em views e respostas.
- Os assets ficam em `src/public/avatares/{1..21}.jpg` (JPEG 256×256 otimizados, versionados). Os originais 1080px ficam em `src/avatares-originais/`, ignorados no Git.

### 4.8 E-mail de verificação

- Cadastro, reenvio e troca de e-mail usam `App\Notifications\VerifyEmail`, que estende `Illuminate\Auth\Notifications\VerifyEmail` para manter o link assinado (validade de 60 min via `auth.verification.expire`) e os callbacks estáticos (`VerifyEmail::toMailUsing`).
- `User::sendEmailVerificationNotification()` envia a notificação própria; não chame `parent::sendEmailVerificationNotification()` (o envio padrão usaria a notificação sem marca).
- O HTML (`resources/views/emails/verify-email.blade.php`) e o texto puro (`resources/views/emails/verify-email-text.blade.php`) refletem a identidade visual: logo Tomate Místico embutida por CID via `$message->embed(public_path('images/tomate-mistico.png'))`, paleta navy/creme/verde-folha/dourado, CTA dourado, benefícios da conta, link alternativo e aviso de segurança.
- Views de e-mail podem usar CSS inline e tabelas por compatibilidade com clientes de e-mail. Nome e URL nunca saem com `{!! !!}`: o HTML usa `{{ }}` (escapa o nome e codifica `&` no `href`); o texto puro recebe `nameText`/`verificationUrlText` como `HtmlString` para que o link assinado mantenha `&` cru e não vire `&amp;` (o que quebraria a assinatura ao copiar/colar).

### 4.9 Processamento assíncrono

- A fila usa `QUEUE_CONNECTION=database` (MySQL) nos composes de dev, prod e VPS. O container `worker` consome `--queue=emails,default --sleep=3 --tries=3 --max-time=3600` e o `scheduler` roda `schedule:work`; ambos têm `restart: unless-stopped` e usam `docker/php/entrypoint.worker.sh`, que em dev aguarda `vendor/autoload.php`, `.env` com `APP_KEY=base64`, MySQL e a tabela `jobs`; em prod valida `APP_KEY`, roda `config:cache`, ajusta diretórios e aguarda MySQL/`jobs` antes do `exec "$@"`.
- **E-mails:** `App\Notifications\VerifyEmail` e `App\Notifications\ResetPassword` implementam `ShouldQueue` com `#[Queue('emails')]`, `#[Tries(3)]` e `#[Backoff(10, 30)]`. Preservam os callbacks estáticos (`toMailUsing`) e o link assinado/token das classes base; o reset sobrescreve `User::sendPasswordResetNotification(#[SensitiveParameter] $token)` e usa `emails.reset-password` (HTML) e `emails.reset-password-text` (texto puro, `HtmlString` no nome/URL crus).
- **Auditoria:** `DomainActivity` carrega apenas escalares (`name`, `subjectType`, `subjectId`, `properties`, `userId`); `DispatchesDomainActivity::recordActivity` preenche o `userId` do request (e ignora quando nulo, como em comandos/testes unitários). `RecordDomainActivity` implementa `ShouldQueue` na fila `default` com `#[Tries(3)]`/`#[Backoff(10, 30)]`, não depende de `Auth::check()` no worker, loga e **relança** falhas para retry/`failed_jobs` sem desfazer a transição já persistida. Não usa `afterCommit`: a fila `database` insere o job na mesma transação e o `RefreshDatabase` mantém a transação aberta nos testes.
- **Vitrine:** `RefreshShowcaseCovers` (fila `default`, `#[Tries(3)]`, `#[Backoff(60, 300)]`) chama `AniListApiService::refreshShowcaseCovers()`, que reaproveita `fetchShowcaseCovers()` e regrava o cache (12h sucesso/5 min falha). Quando o resultado é vazio, lança `App\Exceptions\ShowcaseRefreshFailed` para acionar retry.
- **Agendamentos (`routes/console.php`):** `RefreshShowcaseCovers` a cada 6h com `withoutOverlapping()`, `auth:clear-resets` a cada 15 min e `queue:prune-failed --hours=168` diário.
- **O que continua síncrono:** transições do timer, cálculo de rankings, créditos de sessão/recompensa e buscas da AniList precisam de resposta imediata/consistente e permanecem no request. O `.github/workflows/deploy.yml` roda `shellcheck deploy/*.sh docker/php/entrypoint.worker.sh` no preflight e valida também o `docker-compose.prod.yml`.

---

## 5. Regras de segurança

### 5.1 Livewire

- Propriedades controladas pelo servidor devem usar `#[Locked]` (ex.: `sessionId`, status do timer).
- **Nunca** use um array público como fonte de verdade para persistência. `AnimeSearch::$results` é `#[Locked]` e `save()` envia só o `mal_id`, reconsultado na API. `LoginShowcase::$covers` também é `#[Locked]` e só recebe dados normalizados do serviço.
- Ações públicas do Livewire podem ser chamadas fora do fluxo visual; valide estado no servidor, não apenas no Blade.
- `verified` é reaplicado nas requisições de update do Livewire via `EnsureEmailIsVerified`, registrado como persistent middleware em `AppServiceProvider::boot()`. Não remova esse registro. Na raiz `/`, `EnsureVerifiedForHomeActions` também é persistente: barra usuário autenticado não verificado sem bloquear o cadastro/vitrine de convidados.
- Toda ação que altera dados deve validar entrada e autoria. No perfil, o avatar é validado contra `App\Domain\Avatar` (`Rule::enum` + `UpdateAvatarUseCase`); nunca persista URL, caminho ou chave fora da allowlist vinda do cliente.

### 5.2 Autenticação e abuso

- Login e registro usam `RateLimiter` (5 tentativas por minuto; login por e-mail+IP, registro por IP). Mantenha o lockout e as mensagens genéricas.
- Redefinição de senha responde sempre de forma genérica, limita pedidos (5/min por e-mail+IP) e tentativas de reset (10/min por IP); o token é `#[Locked]` e nunca pode ser trocado pelo cliente.
- Perfil: troca de e-mail exige senha atual, zera `email_verified_at` e reenvia o link; troca de senha exige senha atual, usa `logoutOtherDevices` e depende de `AuthenticateSession` no grupo `web` para derrubar as outras sessões. A trilha de auditoria grava eventos de perfil sem e-mail, senha ou hash.
- Evite revelar se um e-mail existe.
- `Auth::login`/`Auth::attempt` já regeneram a sessão internamente; não reporte session fixation sem evidência.
- Reenvio de verificação já tem throttle; mantenha.
- Não adicione rotas de API sem revisar guarda, tokens e CSRF.

### 5.3 Saída e frontend

- Use `{{ }}`, `x-text` e `@js`. **Nunca** use `{!! !!}` ou `x-html` com dados de usuário/API.
- Views de e-mail em `resources/views/emails/` podem usar CSS inline e tabelas (clientes de e-mail ignoram a CSP da app), mas seguem sem `{!! !!}` e sem interpolar dados externos sem escape; `$message->embed(...)` usa apenas assets locais versionados.
- Não interpole dados externos em HTML, atributos de evento ou JavaScript sem escape.
- Assets são compilados pelo Vite e servidos localmente; não reintroduza CDNs de Tailwind/fontes.
- `SecurityHeaders` aplica CSP com nonce em toda resposta `web`. Alpine exige `'unsafe-eval'`; scripts inline novos precisam de `nonce="{{ Vite::cspNonce() }}"` ou devem ir para `resources/js/app.js`.
- A CSP permite imagens `https:` (capas da AniList, inclusive na galeria da landing), mas `connect-src` fica restrito à própria origem. A landing em `/` não usa `style=` inline; animações, backdrop, marquee e skeleton ficam em `resources/css/app.css`.
- A galeria da landing carrega via `<livewire:login-showcase lazy />` e o cadastro via `<livewire:register />` em `#criar-conta`; títulos de capas vêm da AniList e são sempre escapados com `{{ }}`. O primeiro GET de `/` não pode chamar a AniList (garantido por `LoginLandingTest`). Usuários existentes entram pela página dedicada `/login`; `/register` redireciona para `/#criar-conta`.
- Mantenha `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` e `Permissions-Policy` no middleware.

### 5.4 Banco e SQL

- Use Eloquent/Query Builder com bindings.
- Expressões raw existentes (`FIELD`, `TIMESTAMPDIFF`, `CASE`, CTE e `ROW_NUMBER`) são strings estáticas e não recebem entrada do usuário; não introduza raw com input.
- `TIMESTAMPDIFF`, `FIELD`, CTE e `ROW_NUMBER` são específicos de MySQL 8+; não prometa suporte SQLite sem tornar as queries portáveis.
- Adicione constraints/índices em migrations novas; não edite migrations já aplicadas em produção sem plano.

### 5.5 Dependências e infra

- Laravel/Livewire/Pint foram atualizados em 13/12/2026; em 16/12/2026 os componentes Symfony do lockfile foram atualizados de 7.4.26 para 7.4.27 e, em 17/12/2026, `guzzlehttp/guzzle` subiu de 8.7.0 para 8.8.1 (com `guzzlehttp/psr7` 3.7.0) para corrigir o advisory `GHSA-jxpx-53gf-mvvw`. `composer audit` está limpo; rode-o no CI para manter isso.
- `docker-compose.yml` é **local only**: `APP_DEBUG=true`, credenciais fracas e portas expostas. Produção usa `docker-compose.prod.yml` com `.env.prod`, non-root e TLS; não reutilize o compose de dev.
- Para uma VPS única (Hostinger ou Oracle), use `docker-compose.vps.yml`: Caddy faz TLS automático, o Nginx fica interno e app/MySQL não publicam portas. O guia está em `docs/DEPLOY.md`.
- CI roda em `.github/workflows/ci.yml`; o deploy em `deploy.yml` só executa após CI verde na `main` e com `DEPLOY_ENABLED=true`. Detalhes em `docs/CI-CD.md`.
- Dependabot: grupos só com `minor`/`patch`; majors de `livewire/livewire` e `phpunit/phpunit` são ignorados até a migração (Livewire 4 tem breaking changes; PHPUnit 13 exige PHP ≥ 8.4.1). Não agrupe majors: um major quebrado bloqueia os patches do mesmo PR.
- **Nunca defina `MAIL_SCHEME`**: o Symfony Mailer aceita `smtp`/`smtps` e escolhe pelo porto (587/465). O valor `tls` quebra o envio com `UnsupportedSchemeException`.
- `TrustProxies` confia apenas nas faixas privadas do Docker; não troque por `*` sem garantir que o PHP-FPM nunca seja exposto diretamente.
- Nunca commite `.env`, chaves ou credenciais.
- Em produção: `APP_DEBUG=false`, HTTPS, cookies `Secure`, secrets e usuário não-root.

---

## 6. Backlog priorizado da auditoria

Atualize os checkboxes conforme corrigir. Cada item deve vir acompanhado de teste de regressão.

### P0 — Bloqueadores (fazer primeiro)

- [x] **H1 — Bypass da recompensa.** Corrigido em 13/12/2026: `RegisterEpisodeWatchedUseCase` valida estado/claim/ownership, roda em transação, usa `findForUpdate` no anime e `claimReward` com update condicional; `Timer::registerEpisode` exige `awaiting_reward` e escopa o anime ao usuário. Testes: in_progress, cancelled, já reivindicada, outro usuário, episódio > total, anime completed e corrida perdida.
- [x] **H2 — Ciclo de vida sem guardas.** Corrigido em 13/12/2026: transições intencionais no repositório (`markPaused`/`markResumed`/`markCancelled`/`markCompleted`) com update condicional e checagem de linhas afetadas; `ended_at` imutável e completo grava o deadline. Testes: cancelar completed, pause duplo, resume cancelled, segundo cancel e sessão inexistente.
- [x] **H3 — Sem rate limiting no login/registro.** Corrigido em 13/12/2026: `RateLimiter` com 5 tentativas/minuto (login por e-mail+IP, registro por IP), lockout e mensagens genéricas. Testes de bloqueio em ambos os fluxos.
- [x] **H4 — Dependências vulneráveis.** Corrigido em 13/12/2026: `laravel/framework` v13.46.0, `livewire/livewire` v3.8.14 e `laravel/pint` v1.32.3; `composer audit` sem advisories e suíte verde. Em 16/12/2026, novos advisories em componentes Symfony 7.4.26 exigiram atualização para 7.4.27 no lockfile, mantendo o audit limpo. Em 17/12/2026, o advisory `PKSA-m2sm-vwsc-j9wy` (`GHSA-jxpx-53gf-mvvw`) em `guzzlehttp/guzzle` 8.7.0 exigiu upgrade para 8.8.1 (e `guzzlehttp/psr7` 3.7.0), novamente com audit limpo e suíte verde.
- [x] **H5 — `verified` não persiste no Livewire.** Corrigido em 13/12/2026: `EnsureEmailIsVerified` registrado em `AppServiceProvider::boot()` via `Livewire::addPersistentMiddleware(...)`. Teste `POST /livewire/update` com snapshot válido e usuário não verificado retorna 403 sem criar sessão.

### P1 — Curto prazo

- [x] **M1 — `AnimeSearch::$results` adulterável.** Corrigido em 13/12/2026: `$results` recebeu `#[Locked]`; `save()` envia apenas o `mal_id` e `SaveAnimeFromSearchUseCase` reconsulta a API via `findByMalId()`. O DTO `App\DTO\AnimeSearchResult` valida/normaliza `mal_id`, título, total de episódios, nota, capa e tamanhos de coluna antes de persistir. Testes: `$wire.set('results')` bloqueado, array vazio/adulterado, API sem confirmação e campos inválidos.
- [x] **M2 — Corridas.** Corrigido em 13/12/2026: `createIfNoActive()` roda em transação com `SELECT ... FOR UPDATE` na linha do usuário; migration adiciona coluna gerada `active_slot` e índice único `(user_id, active_slot)`, com limpeza prévia de sessões duplicadas. `firstOrCreateByMalId()` usa `createOrFirst()` e restaura soft deleted. Testes: segundo start, sessão pausada, constraint no banco, sessões encerradas e corrida simulada com `DB::listen`.
- [x] **M3 — Status de anime arbitrário.** Corrigido em 13/12/2026: `Anime::STATUSES`, validação `Rule::in` no Livewire e domínio `App\Domain\AnimeStatusTransitions` centralizando invariantes de status/progresso. Conclusão manual, edição de episódio e recompensa usam as mesmas regras. Testes: status inválido, ownership, `plan_to_watch` zerando progresso, limite de episódios e conclusão automática.
- [x] **M4 — `Resume` com sessão nula e exceções 500.** Corrigido em 13/12/2026: `ResumeFocusSessionUseCase::execute()` retorna `?int`, e o `Timer` trata sessão inexistente resetando o estado e emitindo aviso. Testes: sessão deletada, retorno nulo e sessão não pausada.
- [x] **M5 — `user_id` nullable sem backfill.** Corrigido em 13/12/2026: migration adota órfãos em um usuário técnico oculto (senha aleatória, e-mail `.invalid`, sem login), torna `user_id NOT NULL` em `animes`/`focus_sessions` e os repositórios lançam `DomainRuleViolation` sem autenticação. `save()` também valida a posse do anime. Testes: guarda sem usuário, escrita cruzada e constraint `NOT NULL`; migration validada em banco temporário (up/down/up).
- [x] **M8 — Métricas superestimadas.** Corrigido em 13/12/2026: `CompleteFocusSessionUseCase` grava `ended_at` no deadline e `totalFocusMinutes()` usa o intervalo real, ignorando o tempo ocioso. Teste de sessão concluída horas depois confirma 60 minutos.
- [x] **M10 — Soft delete no reward.** Corrigido em 13/12/2026: colunas `reward_claimed_at`/`reward_skipped_at`, `SkipRewardUseCase`, sugestões ignoram animes removidos e `completedCount()` não conta animes soft-deleted. Testes de skip persistido, anime removido e dashboard.

### P2 — Médio prazo

- [x] **M6 — Testes e CI.** Corrigido em 13/12/2026: workflow `.github/workflows/ci.yml` com MySQL 8.4, PHP 8.3, `composer install`, `pint --test`, `composer audit`, `php artisan test` e job de frontend com Node 22 + `npm ci`/`npm run build`. Baseline do Pint normalizado (`112 arquivos`) e `src/package-lock.json` adicionado.
- [x] **M7 — Assets/CSP.** Corrigido em 13/12/2026: Tailwind 4 e tema movidos para `resources/css/app.css` (`@theme inline`), scripts/Alpine no bundle Vite, fontes (Instrument Sans, Space Grotesk, JetBrains Mono) baixadas no build via Bunny e servidas localmente, sem CDN em runtime. `SecurityHeaders` adiciona CSP com nonce + `unsafe-eval` (exigido pelo Alpine), `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` e `Permissions-Policy`. Testes de headers, nonce e ausência de CDNs; validado no navegador com Livewire.
- [x] **M9 — Busca externa.** Corrigido em 13/12/2026: `AnimeSearch` aplica `RateLimiter` de 20 buscas/minuto por usuário/IP (toast de aviso ao exceder); `AniListApiService` mantém timeout de 10s, retry com backoff e cache de 10/30 minutos; `JikanApiService`, `JikanAnimeApiRepository` e o teste legado foram removidos. Testes: busca dentro do limite, bloqueio após 20 tentativas e isolamento do limite por usuário.
- [x] **M11 — Portabilidade/índices.** Corrigido em 13/12/2026: decisão de manter MySQL 8.4 documentada (README/AGENTS); `FIELD()`, `TIMESTAMPDIFF()` e a coluna gerada `active_slot` são explicitamente MySQL-only. Migration adiciona índices compostos `animes(user_id, status)`, `focus_sessions(user_id, status, started_at)` e `focus_sessions(user_id, status, ended_at)`, com rollback e teste de existência.
- [x] **M12 — Docker de produção.** Corrigido em 13/12/2026: `docker-compose.prod.yml` separado, `Dockerfile.prod` multistage com PHP-FPM non-root (uid 10001) e `cap_drop: ALL`, assets compilados na imagem, Nginx com TLS 1.2/1.3 + HSTS e redirect HTTP→HTTPS, MySQL/app sem portas publicadas, segredos via `.env.prod` (template `.env.prod.example`) e `RUN_MIGRATIONS` configurável. A stack de desenvolvimento permanece inalterada.

### P3 — Backlog

- [x] **Reset de senha.** Corrigido em 14/12/2026: `ForgotPassword`/`ResetPassword` (Livewire) com `CanResetPassword`, rotas `password.request`/`password.reset`, throttle de pedidos (5/min por e-mail+IP) e de reset (10/min por IP), resposta genérica para e-mail desconhecido, token `#[Locked]` e invalidação de uso único. Testes: envio, e-mail inexistente, limite, token válido/inválido/forjado/reutilizado.
- [x] **Audit trail/eventos de domínio.** Corrigido em 14/12/2026: tabela `audit_logs`, evento `DomainActivity`, listener descoberto automaticamente `RecordDomainActivity` (best-effort, sem desfazer a transação) e instrumentação dos UseCases de foco, recompensa e animes. Sem ator autenticado nada é gravado. Testes: start, claim, status, transição rejeitada e isolamento por usuário.
- [x] **Observabilidade e logs estruturados.** Corrigido em 14/12/2026: middleware `AssignRequestId` gera ou propaga `X-Request-Id`, injeta `request_id` no contexto de log e devolve o header; IDs recebidos são validados e limitados a 64 caracteres. Testes de geração, propagação, rejeição e contexto.
- [x] **Revisão de semântica de métricas e soft delete.** Corrigido em 14/12/2026: semântica documentada em AGENTS/README; testes confirmam que episódios reivindicados permanecem contados após remover o anime, que animes removidos não contam como concluídos e que o histórico preserva o título via `withTrashed()`.
- [x] **Wordmark em Lilita One.** Concluído em 22/12/2026: o nome "Animedoro" ao lado da logomarca (cabeçalho autenticado, telas de convidados e landing) passou a usar a fonte Lilita One (peso 400, baixada no build via Bunny e declarada em `--font-brand`); `font-extrabold` foi removido para evitar negrito sintético e o tracking ajustado para `[-0.02em]`. `LayoutFrontendTest` guarda a fonte, o peso único e a ausência de Bricolage Grotesque; capturas de `docs/screenshots/` (exceto o e-mail) recapturadas em 1281 × 1220 px. Suíte: 259 testes / 1637 asserções.
- [x] **Limpeza de código morto e documentação.** Corrigido em 14/12/2026: removidos `src/README.md` (duplicata desatualizada) e `welcome.blade.php` (view padrão sem rota); README/AGENTS atualizados com M12, P3, semântica de métricas e armadilhas vigentes.

### P4 — Produto (em andamento)

- [x] **Perfil.** Concluído em 14/12/2026: rota `/perfil` com `auth` (não `verified`, para permitir corrigir e-mail digitado errado). Editar nome; trocar e-mail exige senha atual, zera `email_verified_at` e reenvia o link; trocar senha exige senha atual e derruba as outras sessões (`AuthenticateSession` + `logoutOtherDevices`); toggle `users.show_in_ranking`; tudo auditado sem gravar e-mail/hash. Componente `Profile`, UseCases `UpdateProfileName/Email/Password` e `UpdateRankingPreference`, `UserRepositoryInterface` e migration `show_in_ranking`. Testes: acesso guest/não verificado, nome, e-mail (senha, duplicado, mesmo endereço, reverificação e reenvio), senha (senha atual, regras, revogação de sessão antiga) e opt-out do ranking.
- [x] **Modos de foco.** Concluído em 15/12/2026: enum `FocusMode` (duração/pontos), coluna `focus_sessions.mode` (`easy`/`hard`, default `hard` para backfill), `planned_minutes` derivado no servidor, seletor por sessão no timer e selo no histórico. Testes: duração/pontos, start easy/hard, modo inválido, restauração de sessão ativa e conclusão em 40 min.
- [x] **Ranking mensal.** Concluído em 15/12/2026: `LeaderboardRepository` cross-user com CTE + `ROW_NUMBER()`, pontos por modo da sessão `completed` + episódios reivindicados, mês de São Paulo, desempate por minutos de sessões concluídas, top 50 + posição do usuário, apenas verificados e com `show_in_ranking`, cache de 5 min e invalidação no opt-out. Migration adiciona índice global `focus_sessions(status, ended_at)`. Testes: acesso guest/não verificado, pontos por modo, canceladas, episódio +1, bordas do mês, opt-out, desempate, top 50, cache e não exposição de e-mail.
- [x] **Vitrine e cleanup do timer.** Concluído em 15/12/2026: capturas reais em `docs/screenshots/` (timer, foco, recompensa, biblioteca, dashboard, ranking e perfil), README com preview e seção de deploy em VPS única (Hostinger KVM 1 + Caddy), roadmap de publicação e `TimerFrontendTest`. O timer passou a limpar o intervalo no hook `destroy()` do Alpine (`fix/timer-cleanup`), eliminando o `TypeError` de `$cleanup`.
- [x] **Ranking geral.** Concluído em 16/12/2026: aba Geral em `/ranking` ao lado do Mensal, `GetAllTimeLeaderboardUseCase`, métodos `topAllTime`/`forUserAllTime` no repositório com a mesma query parametrizada, chaves de cache próprias de 5 min e invalidação conjunta no opt-out. Textos do perfil passaram a falar em rankings mensal e geral. Testes: acumulação histórica + desempate, privacidade/canceladas, cache de 5 min, alternância de abas/período inválido, top 50 e opt-out nos dois períodos.
- [x] **Navbar e placeholder do dashboard.** Concluído em 16/12/2026: header em linha no desktop (`md:flex-row`), nav com `sm:flex-nowrap` e itens `shrink-0 whitespace-nowrap`; histórico do dashboard ganhou placeholder `data-thumbnail-placeholder` do mesmo tamanho da capa para sessões sem anime/capa. Testes: `LayoutFrontendTest` e `DashboardTest`. Capturas em `docs/screenshots/` recapturadas em 16/12/2026, incluindo `ranking-geral.png`.
- [x] **Título global do timer e cache dos rankings.** Concluído em 16/12/2026: view composer de `components.layout` compartilha a sessão ativa via `data-focus-*` (inclusive `paused_at`) e o `app.js` mantém o ticker global do título em todas as páginas autenticadas; `Timer` sincroniza o estado via `animedoroTitle.sync`. O cache dos rankings passou a guardar apenas arrays escalares (`LeaderboardEntry::toCacheArray/fromCacheArray`) com chaves `leaderboard:v2:`, corrigindo o 500 em cache hit no store `database` causado por `serializable_classes=false`. Testes: `TimerTitleTest` (5 páginas, pausa, sessões encerradas, isolamento e guest), `TimerFrontendTest` e `LeaderboardTest` com store `database` para top e posição individual.
- [x] **Dashboard gamificado.** Concluído em 16/12/2026: `GetDashboardRankingUseCase` + `RankingMomentum`/`RankingProgress` derivam posição, alvo, gaps de pontos/minutos, percentual e pódio do mês a partir dos rankings em cache; `GetDashboardMetricsUseCase` também devolve `completedSessions`/`cancelledSessions`; view reformulada com cards mensal/geral, pódio, aviso de opt-out, estados vazios, CTA "Focar agora" e histórico preservado (placeholder `w-8 h-11`). Testes: `RankingMomentumTest` (9 cenários), `DashboardRankingTest` (mensal+geral, líder, novo usuário, opt-out, fora do top 50, cache `database` sem objetos e privacidade) e métricas atualizadas; captura `docs/screenshots/dashboard.png` recapturada.
- [x] **Identidade visual e landing.** Concluído em 18/12/2026: logo Tomate Místico (PNG 128/256/32 e Apple Touch 180) no cabeçalho autenticado, telas de convidados e landing, favicon ICO multi-resolução em `public/favicon.ico`, wordmark em Lilita One (peso 400) baixada no build via Bunny (`font-brand` em `app.css`/`vite.config.js`) e landing pública editorial em `/` com hero, prévia do timer, galeria lazy de capas da AniList (`LoginShowcase` + `AniListApiService::showcaseCovers()` com cache de 12h/5min), seção "Como funciona" e cadastro em `#criar-conta`; `/login` é a página dedicada de login. Assets em `src/public/`, sem CDN; fontes em alta resolução continuam ignoradas. Testes: `LayoutFrontendTest`, `LoginLandingTest`, `LoginShowcaseTest` e `AniListApiServiceTest`; capturas de `docs/screenshots/` recapturadas em 18/12/2026 incluindo `landing.png`.
- [x] **Avatares.** Concluído em 18/12/2026: catálogo fechado de 21 avatares em `App\Domain\Avatar` com JPEGs 256×256 em `src/public/avatares/`; coluna `users.avatar` NOT NULL com default e backfill aleatório; `User::creating` sorteia avatar válido e `avatarUrl()` monta a URL local. Perfil ganhou grade visual (21 opções, atual em destaque, check dourado, 3×7 no mobile e 7×3 no desktop sem buracos), `UpdateAvatarUseCase` valida allowlist, persiste, audita `profile.avatar_updated` e invalida `LeaderboardCache::forgetForUser`. Avatar exibido no cabeçalho, no dashboard (resumo mensal/geral e pódio) e no ranking (top 50 e "sua posição"), sem upload e sem expor e-mail/id. Cache dos rankings subiu para `leaderboard:v3:` com o avatar em array escalar; troca de avatar e de nome invalidam na hora. Originais 1080px ficam em `src/avatares-originais/` (ignorado). Testes: `AvatarTest`, criação/backfill/sorteio e allowlist (`RegisterTest`, `ProfileTest`), atualização imediata do ranking (`LeaderboardTest`) e dashboard/pódio (`DashboardRankingTest`); capturas de `docs/screenshots/` recapturadas em 18/12/2026 com avatares visíveis.
- [x] **Polimento visual do front.** Concluído em 18/12/2026: pódio do mês no dashboard com hover (`data-podium-entry`, `hover:-translate-y-0.5`, `hover:shadow-lg`, tint por contexto — foco para "você", dourado para o 1º, neutro para os demais — e avatar/número com `group-hover:scale-105`); `/animes` repaginada mantendo o comportamento (header editorial, busca em painel destacado, filtros em pills com `aria-pressed`, cards com pôster `aspect-[2/3]`, overlay de status, barra/anel de progresso, estado vazio com CTA e fallback de capa na busca); campos de episódio alargados para 3 dígitos (`episode-input w-16` na biblioteca, `w-20` no select mobile, `reward-episode-input w-14` no modal de recompensa, `font-timer`/`tabular-nums`, spinners nativos escondidos em `app.css`); paleta dos 4 temas (Yūgen, Sakura, Ronin, Aurora) reancorada nas cores do Tomate Místico (azul-marinho, verde-folha, vermelho-tomate, dourado e creme) em `app.js`/`:root` de `app.css`, dots do switcher em gradiente e drop-shadows da logo em verde. Testes: `LayoutFrontendTest` (paleta/temas/dots/ausência do roxo antigo, sombras da logo, inputs de 3 dígitos), `DashboardRankingTest` (hover do pódio sem vazar dados privados) e `AnimeLibraryTest` (modal, filtros, select mobile e gravação de episódio 105). Capturas de `docs/screenshots/` recapturadas em 18/12/2026.
- [x] **Card informativo da biblioteca.** Concluído em 19/12/2026: o modal aberto ao clicar em um anime em `/animes` ganhou hero com capa desfocada ao fundo, pôster, selo de status, anel de progresso SVG com episódio atual/total e percentual, ficha técnica em 4 colunas no desktop (2 no mobile), sinopse em painel destacado e rodapé fixo (`sticky bottom-0`) com botão Fechar e dica de Esc; fecha por Esc, botão ou clique fora, mantendo acessibilidade (`role=dialog`, `aria-modal`, `aria-label="Detalhes do anime"` e `data-anime-details`). O payload `$animeDetails` passou a incluir `current_episode`, `progress`, `status`, `status_label` e `status_pill`; nada de `style` inline (anel via `:stroke-dashoffset`). `AnimeLibraryTest` cobre as novas bindings e a gravação de episódio 105; validado em desktop (576px) e mobile (358px).
- [x] **Modal de recompensa visual.** Concluído em 18/12/2026: modal `awaiting_reward` reformulado com selo dourado, chips da sessão (modo, pontos do bloco e +1 pelo episódio), grade responsiva de pôsteres com capa/placeholder, status, progresso e próximo episódio, barra inferior fixa com thumbnail do anime selecionado, stepper + campo de episódio, botão "Usar episódio sugerido" quando diferente, validação inline, spinner no registro e confirmação ao pular. Sugestão automática valida disponibilidade via novo `AnimeRepositoryInterface::findAvailableToWatch()` (escopado por `user_id` e status) com fallback para o primeiro anime disponível; `selectAnime`/`adjustEpisode`/`useSuggestedEpisode` só agem em `awaiting_reward`. Estados vazios levam a `/animes` ou pulam a recompensa. Testes: sugestão/fallback/capas, troca de anime, rejeição de concluído/dropped/outro usuário/inexistente, limites do episódio, restaurar sugestão e guarda fora do passo de recompensa; `docs/screenshots/reward.png` recapturada em 18/12/2026.
- [x] **E-mail de verificação visual.** Concluído em 19/12/2026: `App\Notifications\VerifyEmail` estende a notificação do Laravel (link assinado de 60 min e callbacks preservados), `User::sendEmailVerificationNotification()` passa a enviar a versão própria e o HTML/texto puro (`emails.verify-email*`) usam logo Tomate Místico via CID, paleta navy/creme/verde-folha/dourado, CTA dourado, resumo de benefícios, link alternativo e aviso de segurança. Nome escapado no HTML e URL assinada crua no texto puro via `HtmlString`, sem `{!! !!}`. Testes em `EmailVerificationTest`: notificação no cadastro, assunto, views, logo embutida, escape do nome e verificação pelo link extraído do e-mail; `ProfileTest` atualizado para a nova classe. Em 29/12/2026 a notificação passou a implementar `ShouldQueue` na fila `emails`.
- [x] **Processamento assíncrono.** Concluído em 29/12/2026: `QUEUE_CONNECTION=database` nos composes de dev/prod/VPS; `VerifyEmail` e `ResetPassword` (novo, com templates `emails.reset-password*`) são `ShouldQueue` na fila `emails` (`Tries(3)`, `Backoff(10, 30)`); `DomainActivity` passou a carregar escalares e `RecordDomainActivity` virou listener `ShouldQueue` na fila `default` (relança falha para retry, sem `Auth::check()`); novo job agendado `RefreshShowcaseCovers` renova o cache da vitrine a cada 6h com `ShowcaseRefreshFailed`; `routes/console.php` agenda ainda `auth:clear-resets` e `queue:prune-failed --hours=168`; containers `worker`/`scheduler` com `docker/php/entrypoint.worker.sh`; preflight do `deploy.yml` roda shellcheck nos scripts e valida prod/VPS. Testes: `EmailVerificationTest`, `PasswordResetTest`, `AuditTrailTest`, `RefreshShowcaseCoversTest` e `Event::fake()` no `RegisterEpisodeWatchedUseCaseTest`. Suíte: 269 testes / 1684 asserções, Pint em 158 arquivos. Documentação: README (seção Processamento Assíncrono), `docs/DEPLOY.md` e este arquivo.
- [x] **Vitrine padronizada.** Concluído em 19/12/2026: todos os prints de `docs/screenshots/` (landing, timer, foco, recompensa, biblioteca, dashboard, ranking mensal, ranking geral, perfil e `email-verificacao.png` capturado no Mailpit) recapturados no mesmo viewport **1281 × 1220 px**, em tema Yūgen; `docs/screenshots/timer-focus.png` e `reward.png` usaram sessão temporária removida do banco de desenvolvimento ao final. README reorganizado com landing e e-mail em destaque (96%) e as demais telas em pares (48%), com nota sobre a padronização.
- [x] **Cobertura Frontend ampliada.** Concluído em 19/12/2026: `AnimeLibraryTest` ganhou testes de listagem/ordenação por prioridade de status, isolamento por usuário e soft delete, contador/estado vazio, filtros em pills com `aria-pressed`, allowlist do `statusFilter` (query string e `set` adulterado caem para todos), filtro vazio com CTA de limpar, reset de página ao filtrar, paginação de 6 itens (navegação e escopo), refresh por `anime-saved`, clamp de episódio (acima do total, negativo e abaixo do total) com transições automáticas de status, remoção com soft delete/toast e bloqueio de escrita cruzada (`updateEpisode`/`remove`). `DashboardTest` cobre paginação do histórico em 10 itens por página (ordem decrescente por `started_at`, `nextPage`/`previousPage`, escopo por usuário, sessões `in_progress` fora, `cancelled` incluídas no total/página e `withTrashed` no título do anime removido) e ausência de controles com até 10 sessões finalizadas. `AnimeLibrary` agora sanitiza `statusFilter` em `mount()`/`updatedStatusFilter()` contra `Anime::STATUSES`. Suíte: 252 testes / 1539 asserções.
- [x] **Landing com cadastro em destaque.** Concluído em 19/12/2026: a landing pública passou para `/` com o formulário de cadastro na seção `#criar-conta` (CTA "Criar minha conta" rola até o formulário) e caminho claro para usuários existentes no cabeçalho (`Entrar`) e no hero (`Entrar na minha conta`); `/login` virou página dedicada (`guest-layout` + `<livewire:login />`, âncora `#entrar`) e `/register` redireciona para `/#criar-conta`. A raiz atende visitante (landing), usuário verificado (timer) e não verificado (redirect `/email/verify`) via `ServeLandingToGuests`; `EnsureVerifiedForHomeActions` foi adicionado à lista persistente do Livewire em `AppServiceProvider` para barrar snapshots antigos de não verificados sem bloquear o cadastro/vitrine de convidados. `guest-layout` linka a logo para `/`, o formulário de login aponta para `/#criar-conta` e o de cadastro para `/login`. Testes: `LoginLandingTest` (conteúdo/CTAs, lazy loading sem AniList, `/login` dedicado, redirect de `/register`, cadastro Livewire via endpoint como convidado e redirect de autenticados), `HomeAccessTest`, `SecurityHeadersTest`, `TimerTitleTest`, `LayoutFrontendTest`, `LoginTest` e `RegisterTest`; `docs/screenshots/landing.png` recapturada em 1281 × 1220 px. Suíte: 257 testes / 1568 asserções.
- [x] **Responsividade, menu mobile e seletor de temas.** Concluído em 21/12/2026: cabeçalho autenticado com app bar sticky no mobile/tablet (logo compacta, botão de tema e hamburger com alvos de 44px) e menu em bottom sheet com avatar/nome, links com ícone/descrição, `aria-current`, seletor de temas integrado e sair; o sheet prende o foco (`trapTab`), fecha por Escape/backdrop/botão, bloqueia o scroll do fundo (`app-scroll-lock`), respeita `safe-area-inset` (`viewport-fit=cover`) e devolve o foco ao gatilho via `toggle($event.currentTarget)`. No desktop (`lg:`) a navegação fica em linha única em container `max-w-5xl` (mantendo `main` em `max-w-[40rem]`) sem truncar o wordmark. Seletor de temas compartilhado (`theme-switcher` + `theme-options`) no cabeçalho (popover no desktop / bottom sheet no mobile) e no menu mobile (o cartão "Tema do seu foco" foi removido do timer): 4 cartões com prévia em gradiente, dots ink/paper, nome, descrição, check animado, `aria-pressed`, `role="group"`, `aria-label` dinâmico no gatilho e `aria-live`; store Alpine reativo (`state`/`key`/`name`), persistência em `localStorage`, sincronização entre abas via `storage`, `theme-color` e `color-scheme`. Ranking (`h-12`/`w-6` no mobile, nome com quebra) e pódio do dashboard (`h-12`/`p-2` no mobile) ajustados para 320 px; landing/login com logo e padding responsivos (`h-14 w-14`/`h-20 w-20`) e safe-area inferior. A grade de avatares do perfil passou a fechar linhas completas com o catálogo de 21: 3 colunas no mobile (7 linhas) e 7 no desktop (3 linhas), sem o `col-start` forçado que criava uma linha extra com um único avatar. Testes de regressão em `LayoutFrontendTest`, `LoginLandingTest` e `ProfileTest`; validado em 320/360/390/768/1281 px sem overflow horizontal; capturas de `docs/screenshots/` recapturadas em 1281 × 1220 px. Suíte: 259 testes / 1631 asserções.

---

## 7. Convenções de código

- **PHP 8.3 / Laravel 13 / Livewire 3.** Siga o estilo existente; rode Pint antes de finalizar.
- **UseCases:** uma responsabilidade, `execute()` claro, dependências por construtor, transações para múltiplas escritas.
- **Repositórios:** sempre escopados por usuário; prefira métodos intencionais (`markCompleted`, `claimReward`) a `update($id, array $data)` em código novo. A única exceção é `LeaderboardRepository`, que agrega usuários e fica separado.
- **DTOs:** substitua arrays de chave string por objetos validados quando o fluxo crescer.
- **Exceções:** não use `RuntimeException` genérica para erros de negócio; crie exceções de domínio e trate no Livewire como validação/toast.
- **Livewire:** `#[Locked]` para estado do servidor; valide tudo; não coloque regra de negócio no componente.
- **Eventos/auditoria:** transições de domínio disparam `DomainActivity`; o listener `RecordDomainActivity` (`ShouldQueue`, fila `default`) grava em `audit_logs` de forma best-effort (falha de auditoria é logada/relançada para retry e não desfaz a transição). O Laravel descobre listeners em `app/Listeners` automaticamente — não registre o mesmo listener à mão. Eventos de domínio carregam apenas escalares e o `userId` capturado no request; não dependa de `Auth::check()` no worker.
- **E-mails:** notificações transacionais usam `ShouldQueue` com fila nomeada (`emails`) e `#[Tries]`/`#[Backoff]`; ao adicionar uma notificação, mantenha o payload serializável (escalares) e os callbacks estáticos preservados (`toMailUsing`).
- **Observabilidade:** `AssignRequestId` propaga/gera `X-Request-Id`, adiciona o ID ao contexto de log e devolve o header na resposta.
- **Models:** casts/fillable/relações; sem queries em views.
- **Migrations:** sempre novas para mudanças; inclua backfill, `NOT NULL` e índices; teste o `down()` quando possível.
- **Views:** escape sempre; `x-text`/`@js`; sem `{!! !!}`.
- **Testes:** todo bug corrigido ganha teste de regressão. Use `RefreshDatabase`, factories, `Http::fake()` e `Carbon::setTestNow()`.

---

## 8. Definition of Done

Antes de considerar uma tarefa concluída:

- [ ] A regra de negócio está no UseCase/domínio, não só no Blade/Livewire.
- [ ] Há validação server-side de todos os inputs.
- [ ] Operações com múltiplas escritas usam transação.
- [ ] O fluxo foi testado para o usuário dono e para outro usuário.
- [ ] Testes de regressão foram adicionados/atualizados.
- [ ] `php artisan test` passa.
- [ ] Pint passa (`pint --test`).
- [ ] Nenhuma credencial/segredo foi commitado.
- [ ] Migrations novas têm rollback e, se necessário, backfill.
- [ ] Documentação/README/AGENTS.md foram atualizados quando a decisão mudou.

---

## 9. Armadilhas conhecidas

- **Guard de testes:** `tests/TestCase.php` só bloqueia MySQL; nunca aponte a suíte para SQLite em arquivo ou para o banco de desenvolvimento.
- **SQL MySQL-only:** `FIELD()`, `TIMESTAMPDIFF()`, CTE (`WITH`) e `ROW_NUMBER()` exigem MySQL 8.0.13+; não há suporte a SQLite/PostgreSQL. Índices compostos em `animes`/`focus_sessions` são intencionais para consultas por `user_id`, e `focus_sessions(status, ended_at)` cobre o ranking.
- **Livewire `verified`:** corrigido com persistent middleware; se o registro em `AppServiceProvider` for removido, o update volta a ignorar a verificação.
- **Raiz híbrida (landing/timer):** `/` não usa `auth`/`verified` direto na rota, porque isso bloquearia o cadastro/vitrine de convidados no `/livewire/update` (o Livewire reaplica os middlewares da rota original). `ServeLandingToGuests` renderiza a landing para visitante, o timer para verificado e redireciona o não verificado para `/email/verify`; `EnsureVerifiedForHomeActions` está na lista persistente do Livewire e só barra usuário autenticado não verificado nas ações da raiz. Não troque a raiz para `middleware(['auth','verified'])` nem remova esse registro persistente; `LoginLandingTest` e `EmailVerificationTest` cobrem os dois lados (cadastro guest via endpoint e snapshot antigo de não verificado retornando 403).
- **`AnimeSearch`:** corrigido em 13/12/2026 com `#[Locked]` + reconsulta da API; não volte a persistir a partir do array público.
- **Sessão ativa:** o invariante é garantido por transação/lock e pelo índice único `(user_id, active_slot)`; não remova a constraint ao alterar o fluxo de start.
- **Modo de foco:** a duração e os pontos vivem em `App\Domain\FocusMode`; não aceite `planned_minutes` do cliente nem deixe o modo ser trocado no meio da sessão. O backfill de sessões antigas é `hard`.
- **Docker:** `docker-compose.yml` é local-only (`APP_DEBUG=true`, credenciais fracas, MySQL exposto). Produção usa `docker-compose.prod.yml` (non-root, TLS, sem portas de banco); não misture os dois.
- **Busca externa:** `AnimeSearch` limita a 20 buscas/minuto por usuário/IP e `AniListApiService` usa timeout de 10s, retry com backoff e cache. Não reintroduza a Jikan nem remova o throttle. As capas da vitrine usam uma query separada (`showcaseCovers`) com cache de 12h para sucesso e 5 min para falha; a falha cacheada é intencional para a landing não repetir chamada lenta a cada visita.
- **Auditoria duplicada:** o Laravel 13 descobre listeners em `app/Listeners` automaticamente; registrar `DomainActivity` de novo em `AppServiceProvider` cria duas linhas por transição.
- **CSP com nonce:** scripts inline novos precisam do `nonce` do `SecurityHeaders`/`Vite::cspNonce()`; prefira adicionar comportamento em `resources/js/app.js`.
- **Reset de senha:** mantenha respostas genéricas e o throttle; não revele se o e-mail existe nem permita alterar o token pelo cliente.
- **`Auth::login`:** regenera a sessão internamente; não trate como session fixation sem evidência.
- **`MAIL_SCHEME`:** nunca defina `tls`; o Symfony Mailer aceita `smtp` (587) e `smtps` (465) e escolhe pelo porto. Com `tls`, o cadastro falha em `UnsupportedSchemeException`.
- **Deploy automático:** o job `deploy` do `deploy.yml` é gated por `DEPLOY_ENABLED=true` e só roda após CI verde na `main`; sem a variável ele fica `skipped`. Não remova o gate para "testar" em produção.
- **Dependabot major:** não misture major com minor/patch no mesmo grupo. O PR do grupo Laravel tentou subir o Livewire 3→4 e falhou em `EmailVerificationTest` (o middleware `verified` deixou de ser reaplicado no update). Os majors de Livewire/PHPUnit estão ignorados no `dependabot.yml`; remova o ignore só numa migração dedicada.
- **Preflight cancelado:** `concurrency` do `deploy.yml` fica no job `deploy`, não no workflow; se voltar para o topo, PRs simultâneos cancelam o preflight uns dos outros.
- **Perfil/e-mail:** trocar e-mail exige senha atual e zera `email_verified_at`; a notificação é enviada depois do save, sem transação em volta. `/perfil` usa só `auth` de propósito — `verified` impediria corrigir um e-mail digitado errado.
- **E-mail de verificação:** `App\Notifications\VerifyEmail` estende a notificação do Laravel para preservar `verificationUrl()` assinado (60 min) e os callbacks; `User::sendEmailVerificationNotification()` sobrescreve o envio. O HTML usa view Blade com tabelas/CSS inline e `$message->embed(public_path('images/tomate-mistico.png'))` (CID); o texto puro usa `HtmlString` para nome/URL não escaparem `&` como `&amp;` (senão o link assinado quebra). Sem `{!! !!}`; `EmailVerificationTest` cobre assunto, views, logo embutida, escape do nome no HTML, link cru no texto e `Notification::assertSentTo` (o `ProfileTest` importa `App\Notifications\VerifyEmail`). Desde 29/12/2026 a notificação implementa `ShouldQueue` na fila `emails` (`#[Queue('emails')]`, `#[Tries(3)]`, `#[Backoff(10, 30)]`); `ResetPassword` segue o mesmo padrão e sobrescreve `User::sendPasswordResetNotification(#[SensitiveParameter] $token)`, com templates `emails.reset-password`/`emails.reset-password-text` (nome/URL como `HtmlString` no texto puro). Se mudar o template ou o payload, rode `EmailVerificationTest` e `PasswordResetTest`.
- **Filas e containers:** a fila é `database` (`QUEUE_CONNECTION=database` em dev/prod/VPS; prod/VPS aceitam override via `${QUEUE_CONNECTION:-database}`); o `worker` consome `--queue=emails,default --sleep=3 --tries=3 --max-time=3600` e o `scheduler` roda `schedule:work`, ambos com `restart: unless-stopped` e `entrypoint.worker.sh` (POSIX sh, LF). Em dev o entrypoint aguarda `vendor/autoload.php`, `.env` com `APP_KEY=base64`, MySQL e a tabela `jobs` (migrations rodam no container `app`); em prod valida `APP_KEY`, cria diretórios, roda `config:cache` e aguarda MySQL/`jobs`. Se alterar o script, rode `shellcheck` (o preflight do `deploy.yml` valida `deploy/*.sh docker/php/entrypoint.worker.sh`) e teste `docker compose up -d --build worker scheduler`. Nunca use `php -r "new PDO(...)->query(...)"` sem parênteses externos: o parser do PHP rejeita `new X()->...`.
- **Testes e assincronismo:** `src/phpunit.xml` força `QUEUE_CONNECTION=sync`; por isso listeners `ShouldQueue` rodam na hora nos testes. Testes unitários mockados que disparam `DomainActivity` sem banco precisam de `Event::fake()` no `setUp()` (ver `RegisterEpisodeWatchedUseCaseTest`), senão o `RecordDomainActivity` síncrono tenta gravar `audit_logs` com FK inexistente. Para provar enfileiramento use `Queue::fake()` + `assertPushedOn('emails'|'default')` ou `Queue::fake()`/payload real no store `database`, conforme `EmailVerificationTest`/`AuditTrailTest`.
- **Auditoria no worker:** `DomainActivity` carrega somente escalares (`name`, `subjectType`, `subjectId`, `properties`, `userId`) e o `userId` é preenchido no request por `DispatchesDomainActivity::recordActivity`; `RecordDomainActivity` não chama `Auth::check()` (o worker não tem sessão), loga e relança exceções para retry/`failed_jobs`. Não use `afterCommit` nesse listener: a fila `database` insere o job na mesma transação e o `RefreshDatabase` mantém a transação aberta nos testes. `RefreshShowcaseCovers` (fila `default`, `Tries(3)`, `Backoff(60, 300)`) lança `App\Exceptions\ShowcaseRefreshFailed` quando `AniListApiService::refreshShowcaseCovers()` retorna vazio; o cache de falha de 5 min da landing continua valendo. Agendamentos em `src/routes/console.php`: `RefreshShowcaseCovers` a cada 6h com `withoutOverlapping()`, `auth:clear-resets` a cada 15 min e `queue:prune-failed --hours=168` diário.
- **Troca de senha/sessões:** `AuthenticateSession` fica no grupo `web`; `logoutOtherDevices` só invalida as outras sessões porque o middleware regrava o hash no fim do request. Testes que trocam de usuário no meio do teste precisam de `flushSession()`, senão o hash antigo derruba a requisição.
- **Rankings cross-user:** são a única consulta global do app. Mantenha no `LeaderboardRepository`, nunca no repositório escopado por usuário, e filtre por `email_verified_at` + `show_in_ranking`. Não exponha e-mail nem ID interno na view; nome e avatar (chave do catálogo fechado) são os únicos dados públicos permitidos. A mesma query parametrizada atende mensal (mês de `America/Sao_Paulo` convertido para UTC) e geral (sem filtro de período); o desempate usa minutos de sessões concluídas e o opt-out, a troca de avatar e a troca de nome precisam invalidar os dois caches (`LeaderboardCache::forgetForUser`). Nunca derive pontos de `planned_minutes`: use o `mode`. O período do componente `Leaderboard` é `#[Locked]` e só muda por `setPeriod()` com validação.
- **Cleanup do timer no Alpine:** o Alpine não possui o magic `$cleanup`; o intervalo de 1s é limpo no método `destroy()` do objeto `Alpine.data('animedoroTimer', ...)`. Não troque por `$cleanup` nem remova o `destroy()`, senão o console recebe `TypeError` e intervals ficam vivos após o morph do Livewire. `TimerFrontendTest` guarda essa regressão.
- **Título global do timer:** o layout autenticado recebe `$activeFocusSession` pelo view composer de `components.layout` em `AppServiceProvider` e renderiza `data-focus-*` no `<body>`; `resources/js/app.js` lê esses dados em `titleTicker.initFromLayout()` e o componente `Timer` sincroniza mudanças com `window.animedoroTitle.sync(...)`. Não volte a escrever `document.title` direto no componente, não consulte Eloquent na view e não duplique intervalos: `TimerTitleTest` cobre as 5 páginas autenticadas e o isolamento entre usuários.
- **Cache com objetos (Laravel 13):** `config/cache.php` usa `serializable_classes = false`, então `Cache::remember` com `Collection`/DTO devolve `__PHP_Incomplete_Class` no cache hit e derruba `/ranking` com 500. Cacheie apenas arrays escalares e reidrate os DTOs (`LeaderboardEntry::toCacheArray/fromCacheArray`); ao mudar o formato, versione a chave (`LeaderboardCache::KEY_PREFIX`, atualmente `leaderboard:v3:` com o avatar serializado como string). A suíte padrão usa `CACHE_STORE=array`, que não pega esse erro; o teste de regressão troca para o store `database`.
- **Avatares:** o catálogo é fechado (`App\Domain\Avatar`, chaves `'1'`..`'21'`); nunca aceite upload, URL ou chave fora da allowlist. `UpdateAvatarUseCase` valida com `Avatar::tryFrom`, persiste, audita e chama `LeaderboardCache::forgetForUser`; a troca de nome também precisa invalidar o cache. O layout fica fora do componente Livewire `Profile`, então `Profile::updateAvatar()` dispara `avatar-updated` com `Auth::user()->avatarUrl()` e o `app.js` escuta o evento atualizando todos os `img[data-user-avatar]` (cabeçalho desktop e card do usuário no menu mobile) na hora, sem reload; mantenha o atributo nas duas imagens e o listener em `app.js` (`LayoutFrontendTest` cobre). Os JPEGs 256×256 versionados ficam em `src/public/avatares/`; nunca commite `src/avatares-originais/` (1080px, 18,8 MB, ignorado no Git). O header usa avatar de 32px ao lado de "Olá, {nome}", o resumo mensal usa 80px, o pódio 96px e o ranking 64px; a grade do perfil tem 21 células, marca a atual com check dourado e fecha linhas completas em 3 colunas no mobile (`grid-cols-3`) e 7 no desktop (`sm:grid-cols-7`) — nunca use `col-start-*` no último item, senão no mobile ele pula para uma linha extra e deixa um buraco na penúltima; `ProfileTest` guarda isso.
- **Resumo de ranking do dashboard:** posição/alvo/progresso vêm de `RankingMomentum` sobre os `LeaderboardEntry` já ordenados (1º ao 50º) devolvidos por `GetMonthlyLeaderboardUseCase`/`GetAllTimeLeaderboardUseCase`; não faça nova query cross-user no Livewire nem ordene a lista na view. Fora do top 50 o alvo é o último colocado do top 50; o líder compara com o vice; gap de pontos e gap de minutos têm significados diferentes (quanto falta para alcançar vs. vantagem sobre o perseguidor). Opt-out (`show_in_ranking = false`) precisa mascarar `me`/alvo mesmo se vier posição, e a view nunca deve renderizar `userId`/e-mail. `DashboardRankingTest` cobre.
- **Capturas da vitrine:** as imagens em `docs/screenshots/` são reais do app local (dados de demonstração) e todas padronizadas em **1281 × 1220 px** (viewport fixo, não full-page; recapturadas em 21/12/2026). Incluem `landing.png` (landing completa com marquee), `email-verificacao.png` (e-mail no Mailpit local) e as telas autenticadas; `ranking.png`/`ranking-geral.png` cabem inteiras em 1220 px, enquanto `timer.png`, `biblioteca.png`, `dashboard.png` e `perfil.png` mostram o recorte above-the-fold. `timer-focus.png` e `reward.png` usam uma sessão temporária (`in_progress`/`completed` pendente) removida do banco de desenvolvimento ao final. Ao mudar a UI, recapture todas no mesmo viewport para manter a grade do README (2 colunas de 48% + landing/e-mail em destaque 96%).
- **Identidade visual, logo e landing:** os assets públicos ficam em `src/public/images/` (`tomate-mistico.png` 128px para 1x, `tomate-mistico-256.png` para 2x, `tomate-mistico-32.png`, `tomate-mistico-180.png`) e o favicon multi-resolução em `src/public/favicon.ico`; `partials/head.blade.php` referencia os três com `?v=2` para invalidar cache. O layout autenticado usa logo `h-10 w-10 sm:h-16 sm:w-16 lg:h-24 lg:w-24`, convidados `h-20 w-20 sm:h-28 sm:w-28` e a landing `h-14 w-14 sm:h-24 sm:w-24 lg:h-32 lg:w-32`; `LayoutFrontendTest` e `LoginLandingTest` guardam isso. O wordmark usa `font-brand` (Lilita One 400 carregada via Bunny no `vite.config.js` e definida em `@theme inline` no `app.css`), sem `font-extrabold` — a família só tem o peso 400 e o navegador sintetizaria negrito — e com tracking `[-0.02em]`; não reintroduza o emoji 🍥 no cabeçalho. Os arquivos fonte em alta resolução (`Tomate Místico sem fundo.png`, `logo animedoro.png`) não são versionados; mantenha-os fora de `public/` para não servir arquivos pesados. A landing em `/` (`views/landing.blade.php`, não mais `login.blade.php`) depende de `LoginShowcase` lazy e das classes `landing-backdrop`/`marquee`/`showcase-skeleton` no CSS; `/login` é a página dedicada de login em `views/login.blade.php` (`guest-layout` + `<livewire:login />`), `/register` redireciona para `/#criar-conta` e não há mais `views/register.blade.php`. Não adicione estilos inline sem o nonce da CSP.
- **Navbar, menu mobile e histórico do dashboard:** no mobile/tablet o layout autenticado (`components/layout.blade.php`) mostra app bar sticky (`data-mobile-menu-trigger`, `aria-controls="mobile-nav-sheet"`) e esconde o header desktop com `hidden lg:flex`; no desktop a nav fica em linha única (`lg:flex-row`, `shrink-0 whitespace-nowrap`, container `max-w-5xl`) e `LayoutFrontendTest` exige exatamente 2 ocorrências de `whitespace-nowrap`. O sheet (`id="mobile-nav-sheet"`, `data-mobile-nav-sheet`, `aria-modal="true"`) usa `x-data="mobileNav"`, `Alpine.data('mobileNav')` em `app.js`, `trapTab`, Escape/backdrop, scroll lock `.app-scroll-lock`, `safe-bottom` e restauração de foco com `toggle($event.currentTarget)` (não dependa de `document.activeElement`, que no iOS não recebe foco em botões). Sessões sem anime/capa no histórico usam o placeholder `data-thumbnail-placeholder` com `w-8 h-11` (mesmo tamanho da capa) e `aria-hidden="true"`; `DashboardTest` cobre.
- **Temas e paleta da logo:** os 4 temas vivem em `themes` de `src/resources/js/app.js` (6 tokens: `ink`, `focusDeep`, `focusGlow`, `rewardDeep`, `rewardGlow`, `paper`) e são aplicados como CSS vars em `document.documentElement`, com fallback Yūgen em `:root` no `app.css`. A paleta é ancorada no Tomate Místico (azul-marinho, verde-folha, vermelho-tomate, dourado e creme; pares principais com contraste ≥ 6:1). O seletor compartilhado é `components/theme-switcher.blade.php` (gatilho `data-theme-trigger`, popover no desktop e bottom sheet no mobile; `variant="embedded"` no menu mobile) + `components/theme-options.blade.php` (grade `data-theme-grid`, `role="group"`, cartões `data-theme-option`, gradientes `from-[#56D686] to-[#FFC43D]`, `from-[#F492B8] to-[#FFC47A]`, `from-[#FF604F] to-[#FFCE54]` e `from-[#56D6BE] to-[#FFAA78]`). O store Alpine `theme` expõe `state`/`key`/`name`; `applyTheme` deve atualizar **apenas o proxy reativo** (`window.Alpine?.store?.('theme')`) quando o Alpine já inicializou e só mutar o objeto bruto antes disso — mutar o objeto bruto com Alpine ativo faz o `hasChanged` do Vue comparar valores iguais e deixar `aria-pressed`/check/rótulo desatualizados. O `theme-color` acompanha o `ink` do tema e o `storage` listener sincroniza abas. O toast de troca de tema foi removido de propósito (o check + `aria-live` já dão feedback e o toast cobria o sheet). As sombras da logo em `layout`/`guest-layout`/`landing` usam `rgba(86,214,134,...)`; `LayoutFrontendTest` guarda paleta, gradientes, store reativo, ausência do roxo antigo (`#8B7FFF` / `139 127 255`) e `LoginLandingTest`/`LayoutFrontendTest` guardam os tamanhos de logo responsivos da landing. Ao mudar um tema, atualize `app.js`, `:root` de `app.css`, `theme-options.blade.php` e o teste juntos; não use `style` inline por causa da CSP.
- **Inputs de episódio (3 dígitos):** animes com 100+ episódios exigem campo largo o bastante no desktop e no mobile. A biblioteca usa `episode-input w-16` (desktop/fallback) e select mobile `w-20 rounded-lg` com `inputmode="numeric"`; o modal de recompensa usa `reward-episode-input w-14`. Os spinners nativos são escondidos via `.episode-input`/`.reward-episode-input` em `app.css`. `LayoutFrontendTest` e `AnimeLibraryTest` cobrem a regressão (incluindo salvar episódio 105); não volte para `w-10`/`w-[4.5rem]`.
- **Hover do pódio:** os cards do pódio do dashboard têm `data-podium-entry`, `group`, `transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg`, tint de hover por contexto (`$podiumIsMe` em foco, `$podiumIsChampion` em dourado, demais neutro) e número/avatar com `group-hover:scale-105`; a privacidade continua garantida (só nome, avatar, posição, pontos e minutos; nunca e-mail/id). `DashboardRankingTest` cobre.
- **Card informativo da biblioteca:** o modal de `/animes` usa `data-anime-details`, hero com a capa desfocada ao fundo (segunda `<img>` decorativa com `alt=""`), pôster, selo de status, anel SVG ligado por `:stroke-dashoffset` (CSP proíbe `style` inline), ficha em `sm:grid-cols-4` e rodapé `sticky bottom-0`. O `$animeDetails` inclui `current_episode`, `progress`, `status`, `status_label`, `status_pill`, `synopsis`, `studio`, `release_date` e `score`; ao adicionar um campo, inclua no array para o Alpine renderizar dentro do `template x-if`. `AnimeLibraryTest` cobre `data-anime-details` e as bindings; valide desktop (576px) e mobile (358px) e feche por Esc/botão sem reabrir com estado preso.
- **Modal de recompensa:** a sugestão vem de `mostRecentWithAnime()` filtrado por `findAvailableToWatch()` e cai para `availableToWatch()->first()` quando o último anime foi concluído, abandonado ou removido; jamais use `find()` global para o anime selecionado. `selectAnime`, `adjustEpisode` e `useSuggestedEpisode` só atuam em `awaiting_reward`; a validação final continua no `RegisterEpisodeWatchedUseCase` (posse, status, episódio ≤ total e claim atômico). A view usa pôsteres `aspect-[2/3]`, `aria-pressed` no card e barras/números sem `style` inline (CSP); classes do modal (`.reward-modal-panel`, `.reward-poster-overlay`, `.reward-modal-enter`, `.reward-scroll`, `.reward-episode-input`) vivem em `app.css` com `prefers-reduced-motion`. `TimerTest` cobre o fluxo; recapture `reward.png` ao alterar a UI.

- **Paginação e filtros (biblioteca e dashboard):** `AnimeLibrary` pagina 6 animes por página (`EloquentAnimeRepository::paginate`) e o histórico do `Dashboard` pagina 10 sessões finalizadas (`EloquentFocusSessionRepository::paginate`, apenas `completed`/`cancelled`, mais recentes por `started_at`, com `anime` via `withTrashed`). O `statusFilter` vem de `#[Url(as: 'status')]` e do cliente, então `AnimeLibrary::mount()`/`updatedStatusFilter()` o sanitizam contra `Anime::STATUSES` (valor desconhecido cai para `''`) e trocar o filtro chama `resetPage()`; mantenha esse reset ao mexer no filtro. `AnimeLibraryTest` cobre 6 por página, prioridade `watching > plan_to_watch > completed > dropped` + título, reset de página, filtros/query string/estado vazio, remoção/escrita cruzada e clamp de episódio; `DashboardTest` cobre 10 por página, ordem, isolamento, `in_progress` fora, `cancelled` dentro, paginação só após 10 e título de anime soft-deleted preservado.

---

## 10. Como manter este documento

1. Ao corrigir um item do backlog, marque o checkbox e registre a data/PR.
2. Se uma decisão de produto mudar (ex.: tempo parcial de sessão cancelada), atualize as invariantes.
3. Não copie a auditoria inteira para cá; mantenha o documento curto e acionável.
4. Adicione novas armadilhas e comandos conforme o projeto evoluir.
5. Mudanças entram por branch + PR; ao mergear, atualize este documento e o README na mesma PR quando a decisão mudar.
6. Capturas em `docs/screenshots/` são versionadas e referenciadas pelo README; mantenha-as atualizadas quando a interface mudar.
