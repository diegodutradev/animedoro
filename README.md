<div align="center">

<img src="src/public/images/tomate-mistico-256.png" alt="Tomate Místico, mascote do Animedoro" width="112">

# Animedoro

**Produtividade gamificada com arquitetura em camadas: foque por 40 ou 60 minutos e desbloqueie o próximo episódio do seu anime.**

[![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com/)
[![Livewire](https://img.shields.io/badge/Livewire-3-FB70A9?style=for-the-badge&logo=livewire&logoColor=white)](https://livewire.laravel.com/)
[![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=for-the-badge&logo=docker&logoColor=white)](https://www.docker.com/)
[![Tests](https://img.shields.io/badge/Tests-Unit_%26_Feature-2EA44F?style=for-the-badge&logo=checkmarx&logoColor=white)](#testes)
[![CI](https://github.com/diegodutradev/animedoro/actions/workflows/ci.yml/badge.svg)](https://github.com/diegodutradev/animedoro/actions/workflows/ci.yml)

[Sobre](#-sobre-o-projeto) • [Preview](#-preview) • [Assíncrono](#-processamento-assíncrono) • [Arquitetura](#-arquitetura) • [Decisões Técnicas](#-decisões-técnicas) • [Como Rodar](#-como-rodar) • [Deploy](#-deploy-de-produção) • [Testes](#-testes)

</div>

---

## 🎯 Sobre o Projeto

O **Animedoro** une a técnica Pomodoro a um sistema de recompensa real: cada bloco concluído — 40 minutos no **Easy** ou 60 minutos no **Hard** — libera o registro do próximo episódio da sua lista pessoal de animes.

Mais do que um app funcional, este projeto foi construído como **vitrine de engenharia de software**, aplicando:
- **Separação estrita de responsabilidades** (`Livewire Controller → UseCase → Repository`).
- **Inversão de dependência** que permitiu trocar o provedor de API externa (Jikan → AniList GraphQL) alterando apenas um binding no container.
- **Consistência de estado no servidor**, impedindo manipulação de tempo no client-side.
- **Processamento assíncrono com filas, jobs, eventos e scheduler:** e-mails transacionais, auditoria de domínio e renovação da vitrine rodam fora do request em containers `worker`/`scheduler`, com retries, backoff e `failed_jobs` — detalhes em [Processamento Assíncrono](#-processamento-assíncrono).
- **Suíte de testes automatizados** cobrindo regras de negócio isoladas, mocks de HTTP e fluxos Livewire ponta a ponta.

---

## 📸 Preview

<p align="center">
  <img src="docs/screenshots/landing.png" alt="Landing pública do Animedoro com proposta, prévia do timer, galeria de capas e chamada para criar conta" width="96%">
</p>
<p align="center">
  <img src="docs/screenshots/timer.png" alt="Timer de foco com seletor de modo Easy e Hard" width="48%">
  <img src="docs/screenshots/timer-focus.png" alt="Sessão de foco em andamento com anel de progresso" width="48%">
</p>
<p align="center">
  <img src="docs/screenshots/reward.png" alt="Modal de recompensa sugerindo o próximo episódio do anime" width="48%">
  <img src="docs/screenshots/biblioteca.png" alt="Biblioteca de animes com capas, progresso e status" width="48%">
</p>
<p align="center">
  <img src="docs/screenshots/dashboard.png" alt="Dashboard com posição nos rankings mensal e geral, progresso até a próxima posição, pódio do mês, métricas pessoais e histórico de sessões" width="48%">
  <img src="docs/screenshots/ranking.png" alt="Ranking mensal com abas Mensal e Geral, top 7 e destaque para o usuário" width="48%">
</p>
<p align="center">
  <img src="docs/screenshots/ranking-geral.png" alt="Ranking geral de todos os tempos com pontuação acumulada e destaque para o usuário" width="48%">
  <img src="docs/screenshots/perfil.png" alt="Perfil com avatar, dados básicos, troca de e-mail, senha e privacidade dos rankings" width="48%">
</p>
<p align="center">
  <img src="docs/screenshots/email-verificacao.png" alt="E-mail de verificação do Animedoro com logo Tomate Místico, botão dourado e link assinado" width="96%">
</p>

> Capturas reais do app local com dados de demonstração (capas via AniList), todas padronizadas em **1281 × 1220 px**. As telas do app foram recapturadas em 22/12/2026 com o wordmark em Lilita One; o e-mail de verificação foi capturado no Mailpit local com a logo embutida e o link assinado. As imagens ficam em `docs/screenshots/` e são versionadas junto do README.

---

## ⚡ Processamento Assíncrono

Os fluxos que não precisam bloquear a resposta ao usuário rodam em **filas no MySQL** (`QUEUE_CONNECTION=database`), consumidas por containers dedicados (`worker` e `scheduler`) nos composes de desenvolvimento, produção e VPS:

```text
Requisição (Livewire / UseCase)
  ├─ event(DomainActivity) ───────────────▶ jobs [default] ──▶ worker ──▶ audit_logs
  └─ notify(VerifyEmail / ResetPassword) ─▶ jobs [emails]  ──▶ worker ──▶ SMTP

scheduler (schedule:work)
  ├─ a cada 6h ────▶ RefreshShowcaseCovers ──▶ jobs [default] ──▶ worker ──▶ cache AniList (12h)
  ├─ a cada 15 min ─▶ auth:clear-resets
  └─ diário ───────▶ queue:prune-failed --hours=168
```

| Fluxo | Onde vive | Como funciona |
| :--- | :--- | :--- |
| **E-mails de conta** | `App\Notifications\VerifyEmail` e `App\Notifications\ResetPassword` | Implementam `ShouldQueue` na fila `emails` com `#[Tries(3)]` e `#[Backoff(10, 30)]`. Cadastro e "esqueci a senha" respondem na hora; o worker envia via SMTP e, em falha, reexecuta com backoff. |
| **Auditoria de domínio** | `App\Events\DomainActivity` + `App\Listeners\RecordDomainActivity` | O evento carrega apenas escalares (`subjectType`, `subjectId`, `userId`) e o listener `ShouldQueue` grava `audit_logs` na fila `default`. O ator é capturado no request; o worker não depende de sessão autenticada. |
| **Vitrine sempre aquecida** | `App\Jobs\RefreshShowcaseCovers` + `AniListApiService::refreshShowcaseCovers()` | Job agendado a cada 6h (`withoutOverlapping`) renova o cache de capas da AniList antes das 12h de validade. Em falha lança `ShowcaseRefreshFailed` para retry/backoff, enquanto o cache de falha de 5 min mantém a landing no ar. |
| **Manutenção agendada** | `src/routes/console.php` | `auth:clear-resets` a cada 15 min e `queue:prune-failed --hours=168` diariamente impedem o acúmulo de tokens expirados e de jobs falhos. |

- **Containers dedicados:** o `worker` executa `php artisan queue:work --queue=emails,default --sleep=3 --tries=3 --max-time=3600` (recicla o processo de hora em hora via `restart: unless-stopped`); o `scheduler` executa `php artisan schedule:work`. Em produção rodam non-root e com `cap_drop: ALL`; o `docker/php/entrypoint.worker.sh` valida `APP_KEY`, roda `config:cache`, aguarda o MySQL e a tabela `jobs` (criada pelas migrations do container `app`) antes de iniciar.
- **E-mails com identidade visual:** verificação e redefinição usam templates Blade em HTML e texto puro com a logo Tomate Místico embutida por CID, preservando o link assinado de 60 minutos e o token de uso único do reset. A redefinição sobrescreve `User::sendPasswordResetNotification()` e estende a notificação do Laravel para manter os callbacks e a URL assinada.
- **Observabilidade e falhas:** jobs esgotados ficam em `failed_jobs` (`queue:failed` / `queue:retry all`); falhas de auditoria são logadas e relançadas para retry sem desfazer a transição já persistida. Cada notificação/evento carrega apenas dados escalares, compatível com `serializable_classes = false` no Laravel 13.
- **Escolha consciente:** transições do timer, cálculo de rankings e buscas de anime continuam síncronos por precisarem de resposta imediata e consistente. O assincronismo foi aplicado onde gera ganho real de latência, desacoplamento e resiliência.
- **Cobertura de testes:** `Queue::fake()` + `assertPushedOn('emails'|'default')`, payload real no store `database`, templates HTML/texto com escape, listener rodando sem sessão, job de vitrine com `Http::fake()` e verificação da lista de agendamentos — veja [Testes](#-testes).

---

## 🛠 Stack Tecnológica

| Camada | Tecnologias |
| :--- | :--- |
| **Backend** | PHP 8.3, Laravel 13 |
| **Frontend** | Livewire 3, Alpine.js, Tailwind CSS 4 (Vite), fontes self-hosted (Lilita One no wordmark) |
| **Banco de Dados** | MySQL 8.4 (dados, sessões, cache e fila `database`) |
| **Assíncrono** | Laravel Queue/Jobs/Events (`ShouldQueue`), `SendQueuedNotifications`, retries/backoff, `failed_jobs` e Scheduler |
| **API Externa** | [AniList GraphQL API](https://docs.anilist.co) |
| **Infraestrutura** | Docker Compose (PHP-FPM, Nginx, MySQL, Mailpit, `worker`, `scheduler`) e VPS única com Caddy/TLS em produção |
| **CI/CD** | GitHub Actions (testes, Pint, `composer audit`, build do frontend e deploy com gate) |
| **Qualidade & Testes** | PHPUnit, Mockery, `Http::fake()`, `Livewire::test()`, MySQL `animedoro_test` |

---

## ✨ Principais Funcionalidades

### ⏱ Timer de Foco Resiliente
- **Modos Easy e Hard por sessão:** o usuário escolhe antes de iniciar. **Easy** dura 40 minutos e vale 1 ponto por bloco; **Hard** dura 60 minutos e vale 2 pontos. O modo fica gravado na sessão (`focus_sessions.mode`), é imutável durante o foco e o servidor deriva a duração — o cliente nunca envia `planned_minutes`.
- **Pausa persistida no banco:** Armazena `paused_at` e `total_paused_seconds`. O prazo real é calculado no servidor (`started_at + planned_minutes + total_paused_seconds`), garantindo precisão mesmo após refresh ou fechamento do navegador.
- **Contabilização parcial:** Cancelar uma sessão registra o tempo efetivamente focado (descontando pausas). Cancelar com o timer pausado fecha a pausa em aberto antes de contabilizar.
- **Feedback nativo:** Contagem regressiva no título da aba em **todas as páginas autenticadas** (Foco, Meus animes, Dashboard, Ranking e Perfil), com prefixo `⏸` quando o bloco está pausado; anel de progresso SVG e alerta sonoro via **Web Audio API** (sem dependência de arquivos `.mp3`).
- **Trava de elegibilidade:** Bloqueia o início do foco caso o usuário não tenha animes na fila (`Pretendo assistir` ou `Assistindo`), exibindo aviso e direcionando para `/animes`.

### 🎬 Ciclo de Recompensa & Catálogo Inteligente
- **Sugestão automática e modal visual:** Ao concluir o timer, um modal exibe os animes disponíveis (`Assistindo` e `Pretendo assistir`) em uma grade de pôsteres com capa, status, progresso e próximo episódio, sugerindo o último anime assistido (`episódio atual + 1`) com fallback para o primeiro disponível quando o último não pode mais ser assistido. O usuário troca o anime com um clique, ajusta o episódio pelo stepper ou campo numérico (limitado ao total quando conhecido), volta à sugestão com um botão quando quiser e pode pular a recompensa com confirmação.
- **Pendência persistente:** Caso o usuário saia antes de vincular a recompensa, ela reaparece ao retornar ao app dentro de uma janela de 6 horas.
- **Busca otimizada na AniList:** Mínimo de 3 caracteres, debounce de `700ms`, cache de resultados bem-sucedidos e metadados (sinopse, estúdio, data de lançamento, nota, capa) persistidos localmente para abertura instantânea do modal de detalhes.
- **Máquina de estados de progresso:** O status do anime (`Pretendo assistir` → `Assistindo` → `Concluído`) transita automaticamente conforme os episódios avançam ou regridem, com suporte a *undo* em conclusões manuais e retorno para `Assistindo` ao reduzir um episódio abaixo do total.
- **Soft Delete inteligente:** Remover um anime preserva o histórico e as métricas no Dashboard e restaura o progresso exato caso seja readicionado.

### 🎨 Experiência Visual, Dashboard & Segurança
- **Identidade visual:** logo **Tomate Místico** em PNG (128, 256, 32 e Apple Touch 180) no cabeçalho autenticado, nas telas de convidados e na landing, wordmark em **Lilita One** (peso 400, sem negrito sintético) baixada no build via Bunny e servida localmente (`font-brand`) e favicon multi-resolução (ICO 16/32/48/64). Todos os assets são versionados em `src/public/` e não há CDN em runtime.
- **Landing pública em `/` e login dedicado:** a raiz mostra uma página editorial com proposta do produto, prévia visual do timer, galeria de capas populares da AniList carregada de forma lazy (`LoginShowcase`), seção "Como funciona" e o formulário de **cadastro** ancorado em `#criar-conta`; o hero e o cabeçalho deixam o caminho para **entrar** visível (`Entrar` / `Entrar na minha conta`), levando à página dedicada `/login`. O antigo `/register` redireciona para `/#criar-conta`. As capas ficam em cache (12h para sucesso e 5 min para falha), são renovadas proativamente a cada 6h pelo job agendado `RefreshShowcaseCovers`, não bloqueiam o primeiro render e a página não chama a API externa no acesso inicial. Também inclui `prefers-reduced-motion` para pausar as animações.
- **Avatares:** todo usuário recebe um dos **21 avatares** do catálogo fechado (`App\Domain\Avatar`) por sorteio no cadastro e pode trocar no perfil por uma grade visual. O avatar acompanha o cumprimento no cabeçalho, o resumo mensal/geral e o pódio do dashboard e as listas de `/ranking` (top 50 e "sua posição"). Ao salvar a troca no perfil, o avatar do cabeçalho e do menu mobile atualiza na hora via evento `avatar-updated` (sem reload). Não há upload: o servidor valida a chave contra a allowlist e os JPEGs otimizados (256×256) ficam versionados em `src/public/avatares/`; originais em alta resolução ficam fora do Git.
- **Navegação mobile e seletor de temas:** no mobile e em tablets o app usa uma **app bar sticky** com logo compacta, botão de tema e gatilho de menu; o menu abre em **bottom sheet** com avatar e nome do usuário, links com ícone/descrição, destaque da página atual (`aria-current`), seletor de temas integrado e sair. O sheet prende o foco, fecha por Escape, backdrop ou botão, bloqueia o scroll do fundo e devolve o foco ao gatilho; respeita `safe-area-inset` (`viewport-fit=cover`). O seletor de temas aparece no cabeçalho (popover no desktop, bottom sheet no mobile) e no menu mobile, com 4 cartões de prévia (cores, nome, descrição e check do selecionado), `aria-pressed`, `aria-live`, persistência em `localStorage`, sincronização entre abas, `theme-color` e atualização reativa do Alpine. No desktop, a navegação fica em linha única em um cabeçalho mais largo (`max-w-5xl`) sem truncar a marca.
- **4 Temas dinâmicos sem reload:** **Yūgen** (padrão), **Sakura**, **Ronin** e **Aurora** aplicados em tempo real via CSS Custom Properties e persistidos em `localStorage`. As paletas foram alinhadas à logo Tomate Místico — azul-marinho do contorno, verde das folhas, vermelho do tomate, dourado e creme — com contraste ≥ 6:1 nos pares principais; o tema Yūgen usa foco verde-folha sobre azul-marinho, recompensa dourada sobre tomate escuro e papel creme. O seletor compartilhado (`components/theme-switcher` + `components/theme-options`) é usado no cabeçalho e no menu mobile (o timer não repete o seletor).
- **Biblioteca de animes repaginada:** `/animes` ganhou cabeçalho editorial, busca em painel destacado, filtros em pills com `aria-pressed`, cards com pôster, overlay de status, progresso e estado vazio com CTA. O card informativo aberto ao clicar em um anime foi repaginado com capa desfocada ao fundo, pôster, selo de status, anel de progresso com episódio atual/total, ficha técnica, sinopse em destaque e rodapé fixo com botão Fechar (fecha com Escape). Os campos de episódio da biblioteca e do modal de recompensa comportam 3 dígitos (animes com 100+ episódios) sem cortar o número, inclusive no seletor mobile.
- **Ambientes contextuais:** A paleta de fundo reage ao estado atual (Repouso, Foco ou Recompensa), com toasts, modais de confirmação e layouts responsivos (cards horizontais no mobile e verticais no desktop).
- **Dashboard:** transforma o progresso em gamificação: mostra a **posição do usuário nos rankings mensal e geral** com avatar, pontos e minutos focados, barra de progresso e frase motivacional (quanto falta em pontos/minutos para alcançar a posição acima, para entrar no top 50 ou a vantagem de quem lidera), pódio das três primeiras colocações do mês com avatar, hover com elevação/destaque por contexto e CTAs de foco/ranking. Também exibe tempo total de foco, episódios assistidos, animes concluídos (removidos não contam), taxa de conclusão (concluídas × canceladas) e histórico paginado com duração, data e anime vinculado (o título de um anime removido é preservado no histórico). Quem desativou os rankings vê o aviso de opt-out sem posição nem pódio, e contas novas veem estados vazios com convite para iniciar o primeiro bloco.
- **Rankings mensal e geral:** a página `/ranking` tem abas **Mensal** e **Geral** (todos os tempos), com top 50 + posição do usuário em cada período, exibindo avatar, nome, pontos e minutos focados. Pontos = sessão concluída (Easy 1, Hard 2) + 1 por episódio reivindicado; canceladas não pontuam. O mensal usa o mês de São Paulo e o desempate usa minutos focados em sessões concluídas; o geral soma todo o histórico e mantém quem não pontuou no mês atual. Participam apenas contas verificadas que não desativaram a privacidade dos rankings; cada período tem cache de 5 minutos e o opt-out, a troca de avatar ou de nome invalidam os dois na hora.
- **Multi-tenancy & Verificação:** Isolamento total de dados por usuário e acesso protegido por verificação de e-mail obrigatória (testável localmente via Mailpit).
- **E-mail de verificação com a identidade visual:** o link de confirmação (cadastro, reenvio e troca de e-mail) chega em um e-mail transacional próprio com a logo **Tomate Místico** embutida via CID, paleta navy/creme/verde-folha/dourado, CTA dourado, resumo do que a conta desbloqueia, link alternativo e versão em texto puro. A notificação (`App\Notifications\VerifyEmail`) estende a do Laravel para preservar o link assinado com validade de 60 minutos e os callbacks de verificação, e é **enfileirada na fila `emails`** (3 tentativas com backoff) para não bloquear o cadastro.
- **Conta & recuperação:** Login com "Esqueceu a senha?", envio de link por e-mail e redefinição com token de uso único, throttle e resposta genérica que não revela se o e-mail existe. O e-mail de redefinição (`App\Notifications\ResetPassword`) usa a mesma identidade visual em HTML/texto puro e também é processado de forma assíncrona pelo worker.
- **Auditoria & observabilidade:** Transições de domínio (foco, recompensa e animes) disparam `DomainActivity` com payload escalar; o listener `RecordDomainActivity` grava `audit_logs` em background (fila `default`, com retry/backoff) de forma best-effort, sem desfazer a regra de negócio. Cada requisição recebe um `X-Request-Id` também injetado no contexto dos logs.
- **Perfil & privacidade:** edição de nome, escolha de avatar entre 21 opções sem upload, troca de e-mail com senha atual e nova verificação, troca de senha com revogação das outras sessões (`AuthenticateSession` + `logoutOtherDevices`) e opt-out dos rankings. A troca de avatar invalida o cache dos rankings na hora e é auditada sem gravar e-mail, senha ou hash.

---

## 🏛 Arquitetura

O sistema segue uma arquitetura em camadas inspirada em **Clean Architecture**, mantendo o domínio desacoplado do framework e de serviços externos:

```text
┌─────────────────────┐     ┌─────────────────────┐     ┌───────────────────────────┐
│ Componente Livewire │ ──▶ │       UseCase       │ ──▶ │   Repository (Contract)   │
│    (Orquestração)   │     │ (Regra de Negócio)  │     │        (Interface)        │
└─────────────────────┘     └─────────────────────┘     └─────────────┬─────────────┘
                                                                      │
                                                        ┌─────────────┴─────────────┐
                                                        ▼                           ▼
                                            ┌───────────────────────┐   ┌───────────────────────┐
                                            │  Eloquent Repository  │   │  AniList API Service  │
                                            │       (MySQL)         │   │       (GraphQL)       │
                                            └───────────────────────┘   └───────────────────────┘
```

- **Livewire como Controller/ViewModel:** Recebe ações da UI (`wire:click="pause"`), injeta o `UseCase` correspondente no método, delega a execução e gerencia o estado reativo da view em `render()` — sem acessar Eloquent diretamente. O roteamento permanece em `routes/web.php` (com closures para ações pontuais de auth/verificação/logout).
- **Segregação Leitura/Escrita:** Leituras simples vão direto ao `Repository`; qualquer mutação ou regra de negócio passa obrigatoriamente por um `UseCase` dedicado.
- **Isolamento na camada de dados:** Os repositórios Eloquent aplicam o escopo de `Auth::id()` internamente. Quando o suporte multi-usuário foi introduzido, nenhuma assinatura de interface ou `UseCase` precisou ser alterada.

<details>
<summary><strong>📂 Ver estrutura completa de pastas</strong></summary>

```text
animedoro/
├── docker-compose.yml
├── README.md
├── docker/
│   ├── php/                    # Dockerfile (PHP-FPM 8.3), entrypoint.sh (bootstrap do app) e entrypoint.worker.sh (worker/scheduler)
│   └── nginx/default.conf
└── src/
    ├── app/
    │   ├── Livewire/           # Timer, AnimeSearch, AnimeLibrary, Dashboard, Leaderboard, Profile, Login, LoginShowcase, Register, ForgotPassword, ResetPassword
    │   ├── Jobs/               # RefreshShowcaseCovers (fila default, agendado a cada 6h)
    │   ├── Notifications/      # VerifyEmail e ResetPassword (ShouldQueue na fila emails)
    │   ├── Exceptions/         # Exceções de domínio e ShowcaseRefreshFailed
    │   ├── UseCases/
    │   │   ├── Concerns/       # DispatchesDomainActivity (auditoria), ResolvesAuthenticatedUser
    │   │   ├── FocusSession/   # Start, Pause, Resume, Cancel, Complete, RegisterEpisodeWatched, SkipReward, CheckFocusEligibility
    │   │   ├── Anime/          # Search, SaveAnimeFromSearch, UpdateAnimeStatus, UpdateAnimeEpisode, Remove
    │   │   ├── Profile/        # UpdateProfileName, UpdateProfileEmail, UpdateProfilePassword, UpdateAvatar, UpdateRankingPreference
    │   │   ├── Leaderboard/    # GetMonthlyLeaderboard (mês de São Paulo) e GetAllTimeLeaderboard (geral), ambos com cache de 5 min
    │   │   └── Dashboard/      # GetDashboardMetrics e GetDashboardRanking (posição mensal/geral, alvo e progresso)
    │   ├── Domain/             # FocusMode (duração/pontos), AnimeStatusTransitions, RankingMomentum (gap/pódio), Avatar (catálogo de 21)
    │   ├── Events/             # DomainActivity
    │   ├── Listeners/          # RecordDomainActivity (descoberto automaticamente)
    │   ├── Repositories/
    │   │   ├── Contracts/      # AnimeRepositoryInterface, FocusSessionRepositoryInterface, AnimeApiRepositoryInterface, UserRepositoryInterface, LeaderboardRepositoryInterface
    │   │   ├── Eloquent/       # EloquentAnimeRepository, EloquentFocusSessionRepository, EloquentUserRepository, EloquentLeaderboardRepository
    │   │   └── AniList/        # AniListAnimeApiRepository (provedor ativo)
    │   ├── Services/           # AniListApiService (HTTP/GraphQL, cache, timeout/retry, erro e capas da vitrine)
    │   ├── Support/            # LeaderboardCache (chaves e TTL do ranking)
    │   ├── Models/             # Anime, FocusSession, User, AuditLog
    │   └── Providers/          # AppServiceProvider, RepositoryServiceProvider
    ├── database/
    │   ├── migrations/
    │   └── factories/          # AnimeFactory, UserFactory
    ├── resources/views/
    │   ├── components/         # layout, guest-layout, confirm-modal
    │   ├── partials/head.blade.php
    │   └── livewire/
    ├── routes/
    │   ├── web.php
    │   └── console.php          # Schedules: RefreshShowcaseCovers (6h), auth:clear-resets (15min) e prune de failed_jobs (diário)
    └── tests/
        ├── Unit/{UseCases,Services}/
        └── Feature/{Livewire}/  # Inclui RefreshShowcaseCoversTest, EmailVerificationTest, PasswordResetTest e AuditTrailTest
```
</details>

<details>
<summary><strong>🗄️ Ver modelo de dados e rotas principais</strong></summary>

### Tabelas Principais

- **`users`**: `name`, `email` (único), `email_verified_at`, `password`, `show_in_ranking` (opt-out dos rankings mensal e geral, padrão `true`), `avatar` (chave `'1'`..`'21'` do catálogo fechado `App\Domain\Avatar`, `NOT NULL`, sorteada no cadastro e trocável no perfil).
- **`animes`**: `user_id` (FK `users`, cascade), `mal_id` (`unique(user_id, mal_id)`), metadados locais (`title`, `title_english`, `image_url`, `synopsis`, `studio`, `release_date`, `score`), `total_episodes` (`null` quando desconhecido), `current_episode`, `previous_episode`, `status` (`plan_to_watch`, `watching`, `completed`, `dropped`), `deleted_at` (soft delete).
- **`focus_sessions`**: `user_id` (FK `users`, cascade), `started_at`, `ended_at`, `planned_minutes`, `mode` (`easy`, `hard`), `status` (`in_progress`, `completed`, `cancelled`), `paused_at`, `total_paused_seconds`, `anime_id` (`nullOnDelete`), `episode_watched`, `reward_claimed_at`, `reward_skipped_at`.
- **`audit_logs`**: `user_id` (FK `users`, `nullOnDelete`), `event`, `subject_type`/`subject_id` (morph), `properties` (JSON), `created_at`; índices por usuário/data e por sujeito.

> **Fórmula de Tempo Focado:** $\sum \max(0, (\text{ended\_at} - \text{started\_at}) - \text{total\_paused\_seconds})$ sobre sessões concluídas e canceladas.
>
> **Pontuação dos rankings (mensal e geral, por sessão concluída):** `easy = 1`, `hard = 2`; cada episódio reivindicado soma `+1`. Canceladas não pontuam; sessão concluída com recompensa pulada mantém apenas os pontos do bloco.

### Rotas

| Rota | Acesso / Middleware | Descrição |
| :--- | :--- | :--- |
| `GET /` | Visitante (landing) ou autenticado verificado (timer) | Landing pública com cadastro em `#criar-conta`; usuários verificados veem o timer e não verificados vão para `/email/verify` |
| `GET /login` | Visitante (`guest`) | Página dedicada de login com link para `/#criar-conta` |
| `GET /register` | Visitante (`guest`) | Redireciona para `/#criar-conta` (compatibilidade) |
| `GET /forgot-password` | Visitante (`guest`) | Solicitação de link de redefinição |
| `GET /reset-password/{token}` | Visitante (`guest`) | Formulário de nova senha (token de uso único) |
| `POST /logout` | Autenticado | Encerra a sessão |
| `GET /email/verify` | Autenticado | Aviso e reenvio de confirmação de e-mail |
| `GET /email/verify/{id}/{hash}` | Autenticado + link assinado | Confirma o e-mail |
| `POST /email/verification-notification` | Autenticado (limite 6/min) | Reenvia o link de verificação |
| `GET /perfil` | `auth` | Edição de nome, avatar, e-mail, senha e privacidade do ranking |
| `GET /animes` | `auth` + `verified` | Busca na AniList e biblioteca pessoal |
| `GET /dashboard` | `auth` + `verified` | Métricas, posição nos rankings (mensal/geral) e histórico de sessões |
| `GET /ranking` | `auth` + `verified` | Rankings mensal e geral (abas, top 50 + posição do usuário) |

*(O Livewire registra internamente a rota que recebe as ações dos componentes.)*

</details>

---

## 🧠 Decisões Técnicas (Engineering Trade-offs)

- **Migração de API sem impacto no domínio:** O projeto iniciou usando a API REST da Jikan, que sofria com instabilidades (`504 Gateway Timeout` intermitentes). A migração para **AniList GraphQL** exigiu apenas criar `AniListAnimeApiRepository` e alterar um binding no `RepositoryServiceProvider`.
- **Alpine.js para o tick do relógio:** Evitado `wire:poll` a cada segundo para não gerar uma requisição por segundo; o servidor é acionado apenas nas transições reais (`start`, `pause`, `resume`, `complete`, `cancel`).
- **Sincronização de estado reativo no Livewire:** Uso de `wire:key` dinâmico e `$wire.$watch` para evitar que o morph do DOM deixe componentes Alpine desatualizados ou sobrescreva valores de inputs vindos do servidor.
- **Prevenção de memory leaks no frontend:** o intervalo de 1s do timer é limpo no hook `destroy()` do objeto Alpine; o script global do título (`animedoroTitle`) centraliza o ticker fora do componente e o timer apenas sincroniza o estado via `window.animedoroTitle.sync(...)`. Isso evita "timers zumbis" escrevendo no título após trocas de estado e o `TypeError` do antigo `$cleanup` inexistente.
- **Resiliência de rede:** falhas na busca nunca são cacheadas e nunca estouram exceções para o usuário; o serviço registra log e retorna resultado vazio. Na vitrine da landing, falhas são cacheadas por 5 minutos para evitar chamadas lentas a cada visita, enquanto o sucesso fica em cache por 12 horas.
- **Landing pública desacoplada:** `/` renderiza a landing em Blade para visitantes e o timer (`home`) para usuários verificados; a galeria de capas usa `<livewire:login-showcase lazy />` e o cadastro usa `<livewire:register />` em `#criar-conta`. O componente `LoginShowcase` recebe `$covers` com `#[Locked]`, consulta `AniListApiService::showcaseCovers()` (pool de 30 capas, corte para 14 e shuffle) e escapa títulos no Blade. O primeiro GET não chama a AniList e a página continua funcional se a API falhar. `/login` é a página dedicada de login (`guest-layout` + `<livewire:login />`) e `/register` redireciona para `/#criar-conta`. O middleware `ServeLandingToGuests` decide entre landing, timer e verificação na raiz; `EnsureVerifiedForHomeActions` fica na lista persistente do Livewire (`AppServiceProvider`) para barrar snapshots antigos de usuários não verificados sem bloquear o cadastro/vitrine de convidados. O visual usa `landing-backdrop`, marquee e skeleton definidos em `resources/css/app.css`, com animações desligadas em `prefers-reduced-motion` e sem estilos inline fora do nonce da CSP.
- **Proteção da API externa:** A busca é limitada a 20 requisições por minuto por usuário/IP (`RateLimiter`) e o acesso à AniList usa timeout de 10s, retry com backoff e cache de 10 minutos.
- **Isolamento e soft delete:** `mal_id` é único por usuário (`unique(user_id, mal_id)`) e animes usam soft delete para não apagar histórico nem métricas, restaurando o progresso ao readicionar.
- **Semântica de métricas e soft delete:** tempo focado usa o intervalo real menos pausas (sessões canceladas contam o tempo decorrido); episódios assistidos contam recompensas reivindicadas mesmo que o anime seja removido depois; animes removidos não contam como concluídos nem aparecem em sugestões, mas o histórico usa `withTrashed()` para preservar o título.
- **Sessões após troca de senha:** o perfil usa `logoutOtherDevices` e o middleware `AuthenticateSession` no grupo `web`. O dispositivo atual continua autenticado porque o middleware regrava o hash no fim da requisição; os demais são desconectados no próximo request. Testes que trocam de usuário no mesmo teste precisam limpar a sessão para não colidir com o hash anterior.
- **Auditoria assíncrona best-effort:** transições de domínio disparam `DomainActivity` com apenas escalares (incluindo o `userId` capturado no request), e o listener `RecordDomainActivity` (`ShouldQueue`, fila `default`) grava `audit_logs` em background. O worker não depende de sessão autenticada; falhas são logadas e relançadas para retry/backoff, mas não desfazem a transição já persistida. Sem usuário autenticado (comandos/testes unitários) nada é gravado.
- **Filas de verdade, sem bloquear o usuário:** e-mails de verificação e redefinição de senha (`VerifyEmail` e `ResetPassword`) e a auditoria rodam em `ShouldQueue` sobre a fila `database` (MySQL), com filas nomeadas (`emails` e `default`), `Tries`/`Backoff` e `failed_jobs`; a vitrine da landing ganhou um job agendado (`RefreshShowcaseCovers`, a cada 6h, `withoutOverlapping`) para renovar o cache da AniList antes das 12h. Containers `worker` e `scheduler` dedicados sobem em dev, prod e VPS; o entrypoint do worker aguarda o MySQL e a tabela `jobs` antes de consumir. O que precisa de resposta imediata (transições do timer, rankings e busca de animes) permanece síncrono de propósito.
- **Correlação de logs:** `AssignRequestId` aceita um `X-Request-Id` válido do proxy ou gera um UUID, injeta o valor no contexto de log e devolve o header na resposta; IDs recebidos são limitados a 64 caracteres.
- **Reset de senha seguro:** pedidos e tentativas têm `RateLimiter`, a resposta é sempre genérica e o token é `#[Locked]` no componente Livewire, impedindo troca pelo cliente.
- **Rankings cross-user isolados:** os rankings são a única consulta global do app e vivem em `LeaderboardRepository`, separados dos repositórios escopados por usuário. A mesma query parametrizada atende o mensal (filtro `ended_at` no fuso de São Paulo) e o geral (sem filtro de período); os pontos vêm de `CASE mode` (nunca de `planned_minutes`) e `ROW_NUMBER()` devolve top 50 + posição. Só nome, avatar (chave do catálogo fechado), pontos, posição e minutos de desempate são expostos; e-mail e ID interno nunca vão para a view. Cada período tem cache próprio de 5 minutos e o opt-out, a troca de avatar ou de nome invalidam os dois na hora.
- **Dashboard gamificado sem query extra:** o resumo de ranking do dashboard reutiliza `GetMonthlyLeaderboardUseCase` e `GetAllTimeLeaderboardUseCase` (mesmo cache de 5 min e mesmas regras de privacidade do `/ranking`); `RankingMomentum` calcula posição, alvo, diferença de pontos/minutos, percentual de progresso e pódio a partir dos `LeaderboardEntry` já ordenados, sem consultar o banco de novo. Para quem está fora do top 50, o alvo é o 50º colocado; para o líder, a referência é o vice; opt-out mascara posição/alvo e só nome, avatar, posição, pontos e minutos chegam à view.
- **Cache de rankings sem objetos:** o Laravel 13 bloqueia desserialização de classes no cache (`cache.serializable_classes = false`). Os rankings guardam apenas arrays escalares (`LeaderboardEntry::toCacheArray`/`fromCacheArray`, incluindo a chave do avatar) e reidratam o DTO na leitura, com chaves versionadas (`leaderboard:v3:`), evitando o erro 500 em cache hit.
- **Avatares sem upload:** o catálogo é um enum fechado (`App\Domain\Avatar`, 21 chaves) que aponta para arquivos locais em `src/public/avatares/{1..21}.jpg` (256×256 otimizados). O cadastro sorteia um avatar válido no hook `creating` do `User`, a migration `users.avatar` é NOT NULL com backfill aleatório e o perfil troca via `UpdateAvatarUseCase`, que valida a allowlist, audita e invalida o cache dos rankings. Os originais 1080px ficam em `src/avatares-originais/` (ignorado no Git) para não inflar o repositório nem o deploy.
- **Variáveis CSS e flash messages:** Cores usam `rgb(var(--animedoro-x))` alteradas via Alpine sem reload, com o tema definido no `@theme inline` do Tailwind 4. Mensagens flash entre redirects são lidas de um elemento `data-*` e disparam o toast em `alpine:initialized`.

---

## 🚀 Como Rodar Localmente

**Pré-requisitos:** Docker, Docker Compose e Node.js 22+ (para o build do frontend).

```bash
# 1. Clone o repositório
git clone https://github.com/diegodutradev/animedoro.git
cd animedoro

# 2. Instale as dependências e gere os assets (Tailwind + fontes self-hosted)
cd src
npm ci
npm run build
cd ..

# 3. Suba os containers (o entrypoint configura Laravel, .env, chave e migrations automaticamente)
docker compose up --build
```

Na primeira subida, o container `app` executa o `entrypoint.sh` automaticamente: cria o projeto Laravel e instala o Livewire em diretório temporário sem sobrescrever arquivos do projeto, roda `composer install`, gera `.env` e `APP_KEY`, aguarda o MySQL e executa as migrations. Nas execuções seguintes, basta `docker compose up` (use `--build` apenas se o `Dockerfile` mudar).

| Serviço | Endereço | Credenciais / Detalhes |
| :--- | :--- | :--- |
| **Aplicação Web** | http://localhost:8000 | Landing pública em `/` com cadastro em `#criar-conta`; usuários existentes entram em `/login` |
| **Mailpit (E-mails)** | http://localhost:8025 | Acesse para clicar no link de verificação de conta |
| **Worker / Scheduler** | — | Containers `worker` (consome filas `emails,default`) e `scheduler` (`schedule:work`); logs com `docker compose logs -f worker` |
| **MySQL** | `localhost:3306` | Usuário/senha: `animedoro`; guarda também sessões, cache e a fila (`jobs`/`failed_jobs`) |

> No primeiro acesso, preencha o cadastro na landing (`/#criar-conta`) ou role até
> o formulário e confirme o e-mail pelo link que chega no Mailpit. O app só libera
> timer, biblioteca, dashboard e ranking para contas verificadas.

### Comandos Úteis

```bash
docker compose exec app php artisan test            # Executa toda a suíte de testes
docker compose exec app php artisan migrate:fresh   # Recria o banco do zero (apaga dados)
docker compose exec app php artisan tinker          # Abre o console interativo
docker compose logs -f app                          # Acompanha os logs do Laravel
docker compose logs -f worker                       # Acompanha o processamento das filas
docker compose exec app php artisan queue:failed    # Lista jobs que esgotaram as tentativas
docker compose exec app php artisan queue:retry all # Reenfileira os jobs falhos
docker compose exec app php artisan schedule:list   # Mostra as tarefas agendadas
```

---

## 🐳 Deploy de Produção

O alvo de publicação é uma **VPS única** (Hostinger **KVM 1**, Ubuntu 24.04, na
região Brasil; **Oracle Cloud Always Free** como alternativa) com domínio
próprio e custo dentro da meta de **até R$50/mês**. A stack está pronta em
`docker-compose.vps.yml` e é separada do compose de desenvolvimento:

```text
Internet ──HTTPS 443──▶ Caddy (TLS automático + HSTS)
                           │ HTTP interno
                           ▼
                        Nginx (assets + PHP-FPM)
                           │
                           ▼
                        Laravel (non-root, uid 10001) ──▶ MySQL 8.4
```

- Caddy emite e renova o certificado TLS automaticamente; só 80/443 são publicados;
- Nginx fica interno e serve os assets compilados no estágio Node da imagem;
- PHP-FPM, `worker` e `scheduler` rodam como usuário sem privilégios (uid 10001) e com `cap_drop: ALL`;
- MySQL, aplicação, `worker` e `scheduler` ficam apenas na rede interna, com volume persistente;
- `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, cookies `Secure`, sessão/cache no banco e fila `database` consumida pelo container `worker`.

Também existe a variante `docker-compose.prod.yml` para quando o TLS é
terminado por um proxy externo (com certificados montados em `docker/nginx/certs`).

```bash
cp .env.prod.example .env.prod
# Preencha APP_URL, APP_DOMAIN, APP_KEY, DB_* e MAIL_* no .env.prod.

# Gere a APP_KEY, se necessário:
php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"

# Variante com TLS no próprio Nginx (proxy externo):
# coloque fullchain.pem e privkey.pem em docker/nginx/certs (veja o README da pasta).
docker compose -f docker-compose.prod.yml --env-file .env.prod up -d --build
docker compose -f docker-compose.prod.yml --env-file .env.prod logs -f app
```

As migrations rodam no entrypoint quando `RUN_MIGRATIONS=true`. Em múltiplas réplicas, defina `RUN_MIGRATIONS=false` e execute `php artisan migrate --force` em um passo separado do deploy.

### Deploy em VPS única (Hostinger ou Oracle)

Para uso pessoal com custo baixo (ou zero, na Oracle Always Free), a stack
`docker-compose.vps.yml` sobe Caddy + Nginx + app + MySQL sem publicar portas do
banco nem do PHP. O passo a passo completo (criação da VM, firewall, domínio,
Brevo/SMTP, `.env.prod`, deploy automático via GitHub Actions, backup e
restauração) está em **[docs/DEPLOY.md](docs/DEPLOY.md)**; o pipeline de CI/CD
está em **[docs/CI-CD.md](docs/CI-CD.md)**. Resumo:

```bash
cp .env.prod.example .env.prod   # preencha domínio, chave, banco e SMTP
docker compose -f docker-compose.vps.yml --env-file .env.prod up -d --build
bash deploy/backup.sh            # dump do MySQL em backups/
bash deploy/update.sh            # atualiza código e reconstrói a stack
```

O deploy automático no workflow `deploy.yml` só roda com `DEPLOY_ENABLED=true`
e após o CI verde na `main` (detalhes em `docs/CI-CD.md`).

---

## 🧪 Testes

A suíte roda isoladamente no banco MySQL **`animedoro_test`** (configurado em `src/phpunit.xml`), sem afetar o banco de desenvolvimento — estado atual: **269 testes / 1684 asserções**:

```bash
docker compose exec app php artisan test
```

| Camada | Ferramentas | Escopo Coberto |
| :--- | :--- | :--- |
| **Unit / UseCases** | PHPUnit + Mockery | Regra de negócio isolada sem banco: timer (iniciar, pausar, retomar, cancelar, concluir, vincular episódio, pular recompensa), modos Easy/Hard (duração e pontos), transições de status e episódio, busca, elegibilidade, dashboard e resumo de ranking (`RankingMomentum`: posição, alvo, gaps de pontos/minutos, líder, fora do top 50, opt-out e pódio). |
| **Unit / Services** | `Http::fake()` | `AniListApiService`: sucesso, erro HTTP e falha de conexão sem acessar a internet, além de cache de sucesso (12h) e de falha (5 min) das capas da vitrine e renovação forçada (`refreshShowcaseCovers`). |
| **Feature / DB** | `RefreshDatabase` | Soma real de tempo focado em SQL, métricas com soft delete, restauração de anime removido, isolamento entre usuários, auditoria, request ID, acesso à home, verificação de e-mail com link assinado e notificação própria em HTML/texto (cadastro, logo embutida, assunto, escape de nome e URL assinada), reset de senha com templates próprios e link cru no texto, perfil (avatar/e-mail/senha/ranking), catálogo de 21 avatares com assets locais (`AvatarTest`), sorteio no cadastro e allowlist invalidando cache, e rankings mensal e geral (pontos, bordas do mês de São Paulo, acumulação histórica, opt-out, desempate, top 50, avatares e cache em store `database` sem objetos). Cobre ainda o processamento assíncrono: notificações `ShouldQueue` nas filas `emails`, payload real no store `database` (`displayName`/`maxTries`), listener de auditoria enfileirado na fila `default` rodando sem sessão autenticada, job `RefreshShowcaseCovers` com `Http::fake()`, falha `ShowcaseRefreshFailed` mantendo o fallback de 5 min e tarefas registradas em `schedule:list`. |
| **Feature / UI & guardas** | `Livewire::test()` + inspeção de assets | Fluxos completos nos componentes `Timer`, `Leaderboard`, `Profile`, `Dashboard`, `Register`, `Login`, `ForgotPassword` e `ResetPassword`; landing pública em `/` com cadastro em `#criar-conta`, CTAs de cadastro/login, lazy loading sem chamar AniList no primeiro GET, `/login` dedicado, redirect de `/register` e cadastro Livewire via endpoint como convidado (`LoginLandingTest`, `LoginShowcaseTest`), galeria de capas com escape de títulos, dashboard com rankings mensal/geral, líder, fora do top 50, opt-out, estados vazios, cache `database`, avatares no pódio/resumo e privacidade (`DashboardRankingTest`), placeholder de capa e paginação do histórico em 10 itens com ordem/escopo (`DashboardTest`), hover do pódio sem vazar dados privados (`DashboardRankingTest`), navbar desktop em linha única, app bar sticky e menu mobile em bottom sheet (foco preso, Escape, scroll lock e restauração de foco), logo/favicon/fonte da marca, seletor de temas acessível e reativo (4 cartões de prévia, `aria-pressed`, `aria-live`, store Alpine e persistência), paleta dos 4 temas, sombras da logo em verde e inputs de episódio para 3 dígitos (`LayoutFrontendTest`), biblioteca repaginada com card informativo (capa, status, progresso, sinopse e bindings do modal), filtros validados por allowlist/query string, paginação de 6 itens com reset ao filtrar, estados vazios, refresh por evento, atualização de episódio com clamp, remoção com soft delete e escrita cruzada (`AnimeLibraryTest`), título global do timer nas 5 páginas autenticadas com estado pausado/isolamento (`TimerTitleTest`), modal de recompensa com capas, fallback da sugestão, troca de anime, limites de episódio e guarda fora de `awaiting_reward` (`TimerTest`), headers/CSP, índices, isolamento e regressão do cleanup do timer no Alpine (`destroy()`). |

Técnicas aplicadas: `Carbon::setTestNow()` para congelar o tempo e testar matemática de pausas de forma determinística, `Event::fake()` para validar disparo de eventos de verificação (e isolar testes unitários da auditoria), `Notification::fake()` para a notificação de verificação no cadastro e o reset de senha, `Queue::fake()` + payload real no store `database` para provar que e-mails/auditoria entram nas filas certas, e asserções estritas com `Mockery::on()`.

> **Destaque:** A comparação estrita em `Mockery::on()` durante os testes revelou na prática um bug sutil em que `diffInSeconds()` retornava `float` em vez de `int`.

---

## ⚠️ Limitações Conhecidas

O ambiente de desenvolvimento é **local-only**; a stack de produção/VPS está pronta, mas o deploy público ainda depende de contratar a VPS/domínio e configurar `.env.prod`:

- O `docker-compose.yml` é **local-only** (`APP_DEBUG=true`, credenciais fracas e MySQL exposto); produção usa `docker-compose.prod.yml` ou `docker-compose.vps.yml` com segredos via `.env.prod`.
- No ambiente local, `storage/` e `bootstrap/cache` recebem `chmod 777` no `entrypoint.sh`; a imagem de produção roda como uid 10001 com permissões restritas.
- O envio de e-mails usa Mailpit no ambiente local; em produção a stack lê as credenciais SMTP de `.env.prod`.
- Tailwind, fontes e scripts são compilados/servidos localmente via Vite; não há CDN em runtime.
- No ambiente local e em produção, sessão, cache e fila usam o MySQL (`SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`); em produção há ainda `SESSION_ENCRYPT=true`. A fila depende dos containers `worker`/`scheduler` ativos — se pararem, os jobs ficam acumulados em `jobs` até o próximo boot.
- As durações são fixas por modo (40 min no Easy e 60 min no Hard) por decisão de produto; não há duração livre configurável.
- Banco **MySQL-only**: `FIELD()`, `TIMESTAMPDIFF()`, CTE/`ROW_NUMBER()` e a coluna gerada `active_slot` exigem MySQL 8.0.13+; a suíte de testes também usa MySQL (`animedoro_test`), não SQLite.

---

## 🗺 Roadmap & Próximos Passos

- [x] **CI/CD:** CI com testes, Pint, `composer audit` e build do frontend em todo push/PR; deploy automático com gate após o CI verde.
- [x] **Deploy de Produção:** Compose separado, PHP-FPM non-root, TLS/HSTS, assets no build e SMTP configurável.
- [x] **Deploy em VPS única:** Caddy com TLS automático, Nginx interno, scripts de setup/backup/update e guia em `docs/DEPLOY.md`.
- [x] **Perfil:** edição de nome/e-mail com reverificação, troca de senha com revogação das outras sessões e preferência de privacidade dos rankings.
- [x] **Modos de foco:** Easy (40 min/1 ponto) e Hard (60 min/2 pontos), escolhidos por sessão e persistidos em `focus_sessions.mode`.
- [x] **Ranking mensal:** top 50 + posição do usuário, pontos por modo da sessão concluída + episódios reivindicados, bordas do mês em São Paulo, desempate por minutos focados, opt-out e cache de 5 min.
- [x] **Ranking geral:** aba Geral em `/ranking` somando sessões concluídas e episódios de todo o histórico, inclusive usuários sem pontos no mês atual, com desempate por minutos totais, cache próprio de 5 min e invalidação conjunta no opt-out.
- [x] **Ajustes de UI:** navbar em linha única no desktop (itens `shrink-0 whitespace-nowrap`), placeholder de capa no histórico do dashboard para sessões sem anime e textos de privacidade atualizados para os rankings mensal e geral.
- [x] **Conta & segurança:** Recuperação de senha com token de uso único, throttle, resposta genérica e testes de regressão.
- [x] **Auditoria & observabilidade:** `audit_logs` para transições de domínio e `X-Request-Id` no contexto de logs.
- [x] **Timer resiliente (frontend):** cleanup do intervalo no hook `destroy()` do Alpine, com teste de regressão e sem o magic inexistente `$cleanup`.
- [x] **Título global do timer:** contagem regressiva na aba em todas as páginas autenticadas (Foco, Meus animes, Dashboard, Ranking e Perfil), inclusive no estado pausado (`⏸`), via `data-focus-*` no layout e ticker global em `app.js` (sem scripts inline/CSP).
- [x] **Cache dos rankings:** corrigido o erro 500 em cache hit causado pelo hardening `serializable_classes=false` do Laravel 13; o cache guarda apenas arrays escalares, reidrata `LeaderboardEntry` na leitura e usa chaves versionadas (atualmente `leaderboard:v3:`, com o avatar incluído).
- [x] **Dependências:** componentes Symfony atualizados de 7.4.26 para 7.4.27 em 16/12/2026 e `guzzlehttp/guzzle` de 8.7.0 para 8.8.1 em 17/12/2026 (advisory `GHSA-jxpx-53gf-mvvw`), mantendo `composer audit` limpo.
- [x] **Dashboard gamificado:** posição e progresso nos rankings mensal e geral, pódio do mês, estados vazios/opt-out/fora do top 50 e CTA de foco, com `GetDashboardRankingUseCase` + `RankingMomentum` reutilizando o cache dos rankings e métricas de conclusão/canceladas no ritmo.
- [x] **Identidade visual e landing:** logo Tomate Místico em PNG (128/256/32/180) no cabeçalho, nas telas de convidados e na landing, favicon ICO multi-resolução, wordmark em Lilita One (peso 400) servida localmente (`font-brand`) e landing pública editorial em `/` com prévia do timer, galeria lazy de capas da AniList (`LoginShowcase`), seção "Como funciona" e cadastro em `#criar-conta`; `/login` é a página dedicada de login. Testes: `LayoutFrontendTest`, `LoginLandingTest`, `LoginShowcaseTest` e `AniListApiServiceTest`.
- [x] **Avatares:** catálogo fechado de 21 avatares (`App\Domain\Avatar`), sorteio na criação, troca no perfil em grade visual sem upload, exibição no cabeçalho, dashboard (resumo e pódio) e ranking, validação de allowlist no servidor, auditoria e invalidação imediata do cache (`leaderboard:v3:`). Testes: `AvatarTest`, `RegisterTest`, `ProfileTest`, `LeaderboardTest` e `DashboardRankingTest`.
- [x] **Polimento visual:** pódio do mês com hover, repaginação de "Meus animes" (busca, filtros em pills, cards com progresso, card informativo com capa/status/progresso/sinopse e estado vazio), campos de episódio com espaço para 3 dígitos (desktop e mobile) e paleta dos 4 temas alinhada à logo Tomate Místico, com testes de regressão. Capturas em `docs/screenshots/` recapturadas em 18/12/2026.
- [x] **Vitrine:** capturas reais em `docs/screenshots/` (landing, timer, foco, recompensa, biblioteca, dashboard, ranking mensal, ranking geral e perfil), recapturadas em 18/12/2026 com a nova identidade visual, a paleta alinhada à logo e os avatares nas telas autenticadas (logo maior, wordmark da marca, landing editorial, navbar em linha única e avatares no header/dashboard/ranking/perfil), além do preview no README e do guia de deploy consolidado.
- [x] **E-mail de verificação visual:** notificação própria (`App\Notifications\VerifyEmail`) em HTML e texto puro com logo Tomate Místico embutida via CID, paleta e wordmark do app, CTA dourado, resumo de recursos, link alternativo e aviso de segurança; `User::sendEmailVerificationNotification()` passa a usá-la, preservando o link assinado de 60 minutos e os callbacks do Laravel. Testes em `EmailVerificationTest`: envio no cadastro, assunto, view HTML/texto, logo embutida, escape do nome e verificação pelo link renderizado.
- [x] **Vitrine padronizada:** todos os prints de `docs/screenshots/` (incluindo `landing.png` e `email-verificacao.png`) recapturados em 19/12/2026 no mesmo viewport **1281 × 1220 px**, com landing e ranking completos, tema Yūgen e sessão temporária de foco/recompensa removida do banco ao final; preview do README reorganizado com landing e e-mail em destaque e as demais telas em pares.
- [x] **Processamento assíncrono:** concluído em 29/12/2026. E-mails de verificação e redefinição de senha viraram notificações `ShouldQueue` na fila `emails` (com templates próprios da marca para o reset), a auditoria de domínio virou listener enfileirado na fila `default` com payload escalar e ator capturado no request, e a vitrine ganhou o job agendado `RefreshShowcaseCovers` (a cada 6h, `withoutOverlapping`, retry com `ShowcaseRefreshFailed`) para renovar o cache da AniList antes das 12h. A fila `database` é consumida por containers `worker` e `scheduler` dedicados em dev, prod e VPS, com entrypoint próprio que aguarda migrations; `routes/console.php` também agenda `auth:clear-resets` e poda diária de `failed_jobs`. Testes: `EmailVerificationTest`, `PasswordResetTest`, `AuditTrailTest`, `RefreshShowcaseCoversTest` e suíte completa com 269 testes / 1684 asserções.
- [ ] **Publicação em produção:** Contratar Hostinger KVM 1 + domínio, preencher `.env.prod`, ativar `DEPLOY_ENABLED=true` e validar o deploy automático na VPS.
- [x] **Customização & Conta:** Tela de conta completa em `/perfil` (avatar, nome, e-mail com reverificação, senha e privacidade dos rankings) e modos Easy/Hard escolhidos por sessão; as durações são fixas por modo (40 min/1 ponto e 60 min/2 pontos), sem duração livre.
- [x] **Cobertura Frontend:** Testes Livewire ampliados em `AnimeLibraryTest` (ordenação por prioridade de status, isolamento por usuário, filtros com allowlist/query string, estados vazios, reset de página ao filtrar, paginação de 6 itens, refresh por `anime-saved`, clamp/transições de episódio, remoção soft delete e escrita cruzada) e `DashboardTest` (histórico paginado de 10 em 10, ordem decrescente por `started_at`, escopo por usuário, sessões em andamento fora, canceladas incluídas, controles só após 10 e título de anime removido preservado).
- [x] **Landing com cadastro em destaque:** a landing pública passou para `/` com o formulário de cadastro na seção `#criar-conta` (rolagem pelo CTA "Criar minha conta") e caminho claro para usuários existentes no cabeçalho (`Entrar`) e no hero (`Entrar na minha conta`); `/login` ganhou página dedicada e `/register` redireciona para `/#criar-conta`. A raiz atende visitante (landing), usuário verificado (timer) e não verificado (redirect `/email/verify`), com `ServeLandingToGuests` + `EnsureVerifiedForHomeActions` persistente no Livewire para não bloquear o cadastro/vitrine guest. Testes: `LoginLandingTest` (conteúdo, CTAs, lazy loading, `/login`, redirect de `/register` e cadastro via `/livewire/update` como convidado), `HomeAccessTest`, `EmailVerificationTest`, `LayoutFrontendTest` e `TimerTitleTest`; `docs/screenshots/landing.png` recapturada em 1281 × 1220 px.
- [x] **Responsividade, menu mobile e seletor de temas:** concluído em 21/12/2026. Cabeçalho autenticado com app bar sticky e `safe-area` no mobile, menu em bottom sheet (avatar, links com ícone/descrição, `aria-current`, foco preso, Escape/backdrop, scroll lock e foco restaurado ao gatilho) e navegação desktop em linha única em container `max-w-5xl` sem truncar o wordmark. Seletor de temas compartilhado (`theme-switcher` + `theme-options`) no cabeçalho e no menu mobile: cartões com prévia de cores/nome/descrição, check do selecionado, `aria-pressed`, `aria-live`, persistência em `localStorage`, sincronização entre abas, `theme-color` e store Alpine reativo (corrigido o bypass do proxy que deixava check/rótulo desatualizados). O cartão "Tema do seu foco" foi removido do timer para manter o seletor somente na navbar/menu. Linhas do ranking e pódio do dashboard reposicionadas para 320 px (nomes completos), landing/login com logo e `padding` ajustados para 320 px e `padding` de safe area. Testes de regressão em `LayoutFrontendTest`; validado em 320/360/390/768/1281 px sem overflow horizontal; capturas de `docs/screenshots/` recapturadas em 1281 × 1220 px.
- [x] **Wordmark em Lilita One:** concluído em 22/12/2026. O nome "Animedoro" ao lado da logomarca no cabeçalho autenticado, nas telas de convidados e na landing passou a usar **Lilita One** (peso 400, baixada no build via Bunny e declarada em `--font-brand`), com `font-extrabold` removido para evitar negrito sintético e tracking ajustado para `[-0.02em]`. Testes em `LayoutFrontendTest` cobrem a fonte, o peso único e a ausência de Bricolage Grotesque; as capturas de `docs/screenshots/` (exceto o e-mail) foram recapturadas em 1281 × 1220 px.
- [x] **Limpeza:** Código legado da Jikan removido; a busca usa apenas AniList.