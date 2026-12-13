# Revisão — Hardening M1, M2, M3 e M6

**Data:** 13/12/2026
**Escopo:** fechar os itens P1/P2 da auditoria referentes a resultados de busca forjados (M1), corridas de criação (M2), status arbitrário de anime (M3) e pipeline de CI (M6).
**Fora do escopo:** M5 (backfill de `user_id`), M8 (métricas de sessão concluída com atraso), M10 (soft delete na recompensa) e M4 (revisão formal; o comportamento já foi corrigido no bloco H2).

## Resultado geral

- `php artisan test`: **106 testes / 352 asserções** passando.
- `./vendor/bin/pint --test`: **95 arquivos** no padrão.
- `composer audit`: **nenhum advisory**.
- `npm ci && npm run build`: build Vite concluído.
- Migration nova validada em banco temporário: `up`, limpeza de duplicatas e `down`.

---

## 1. M1 — Resultados de busca não podem mais ser forjados

### Problema

`AnimeSearch::$results` era um array público usado como fonte de verdade no `save()`.
Um cliente conseguia enviar um snapshot adulterado (`$wire.set('results', ...)`) e gravar
título, capa, total de episódios etc. forjados, desde que o `mal_id` existisse no array.

### Solução

1. `AnimeSearch::$results` recebeu `#[Locked]`. O cliente não consegue mais alterar o array
   via `$wire.set`; apenas o servidor o atualiza em `updatedQuery()`.
2. `AnimeSearch::save(int $malId)` não procura mais os dados no array. Ele envia somente o
   `mal_id` ao caso de uso.
3. `SaveAnimeFromSearchUseCase::execute(int $malId)` reconsulta a API no servidor via
   `AnimeApiRepositoryInterface::findByMalId()` e falha com `DomainRuleViolation` quando o
   anime não é confirmado.
4. O novo DTO `App\DTO\AnimeSearchResult` valida/normaliza os dados antes da persistência:
   - `mal_id` precisa ser inteiro positivo e igual ao solicitado;
   - título obrigatório, com limite de coluna;
   - `total_episodes` só aceita inteiro positivo (ou nulo);
   - nota limitada a `0..9.99` (coluna `decimal(3,2)`);
   - capa só aceita URL `http`/`https` válida;
   - textos longos são limitados ao tamanho das colunas.
5. O fluxo de exibição continua usando arrays (somente leitura/escape na view), mas a
   persistência nunca depende deles.

### Arquivos

- `src/app/Livewire/AnimeSearch.php`
- `src/app/UseCases/Anime/SaveAnimeFromSearchUseCase.php`
- `src/app/DTO/AnimeSearchResult.php` (novo)
- `src/tests/Unit/UseCases/SaveAnimeFromSearchUseCaseTest.php`
- `src/tests/Feature/Livewire/AnimeSearchTest.php` (novo)

### Testes de regressão

- `results` não pode ser alterado pelo cliente (`CannotUpdateLockedPropertyException`).
- `save()` reconsulta a API mesmo com `$results` vazio/adulterado e grava os dados da API.
- Anime não confirmado pela API gera toast de aviso e **nada** é gravado.
- `mal_id` divergente, título ausente e campos fora do formato são rejeitados/normalizados.

### Pontos de revisão

- A tentativa de alterar `$results` via cliente lança exceção do Livewire (HTTP 500), mas
  **não há escrita**. Se o produto preferir 4xx, será necessário um handler específico.
- O cache de 30 minutos do AniList continua; os dados ainda vêm do servidor, não do cliente.

---

## 2. M2 — Corridas de criação

### 2.1 Início de sessão de foco

**Problema:** `StartFocusSessionUseCase` fazia `findActive()` e depois `create()`. Duas
requisições concorrentes podiam passar pela checagem e criar duas sessões `in_progress`.

**Solução em duas camadas:**

1. **Transação + lock:** o novo método
   `FocusSessionRepositoryInterface::createIfNoActive()` roda em transação, executa
   `SELECT ... FOR UPDATE` na linha do usuário e só então verifica/cria a sessão.
2. **Constraint no banco:** a migration
   `2026_12_13_000001_add_active_session_guard_to_focus_sessions_table.php` adiciona a
   coluna gerada `active_slot`
   (`case when status = 'in_progress' then 1 else null end`) e o índice único
   `(user_id, active_slot)`. Várias linhas encerradas podem ter `NULL`; apenas uma
   `in_progress` por usuário é aceita. O repositório também captura
   `UniqueConstraintViolationException` como última barreira.
3. O caso de uso agora chama `createIfNoActive()` e converte `null` na mensagem de domínio
   já existente ("Você já possui uma sessão de foco ativa.").

**Dados legados:** antes de criar o índice, a migration fecha sessões `in_progress`
duplicadas do mesmo usuário, mantendo a mais recente (`started_at`, depois `id`). As demais
são marcadas como `cancelled` com `ended_at = started_at` e `paused_at = null`, para não
inflar o tempo focado nas métricas.

**Rollback:** o `down()` cria um índice simples em `user_id` antes de remover o índice
único, porque a FK de `user_id` pode estar apoiada nele. O ciclo `up → down → up` foi
validado em banco temporário.

### 2.2 Criação de anime por `mal_id`

**Problema:** `firstOrCreateByMalId()` fazia `SELECT` e depois `create()`. Duas requisições
simultâneas podiam estourar o índice único `(user_id, mal_id)`.

**Solução:** o caminho de criação passou a usar `createOrFirst()`. Se o `INSERT` perder a
corrida, o Eloquent busca a linha vencedora (inclusive soft deleted) e o repositório a
restaura, preservando o progresso anterior.

### Arquivos

- `src/app/Repositories/Contracts/FocusSessionRepositoryInterface.php`
- `src/app/Repositories/Eloquent/EloquentFocusSessionRepository.php`
- `src/app/Repositories/Eloquent/EloquentAnimeRepository.php`
- `src/app/UseCases/FocusSession/StartFocusSessionUseCase.php`
- `src/database/migrations/2026_12_13_000001_add_active_session_guard_to_focus_sessions_table.php` (nova)
- `src/tests/Unit/UseCases/StartFocusSessionUseCaseTest.php`
- `src/tests/Feature/FocusSessionGuardTest.php` (novo)
- `src/tests/Feature/AnimeRestoreTest.php`

### Testes de regressão

- Segundo `start` do mesmo usuário é rejeitado e resta apenas uma sessão.
- Sessão pausada continua bloqueando novo `start`.
- O banco rejeita duas sessões `in_progress` do mesmo usuário.
- Sessões `completed`/`cancelled` não bloqueiam; outro usuário pode ter a própria sessão.
- Corrida simulada de criação de anime devolve a linha vencedora sem duplicar.
- Migration testada com três sessões ativas duplicadas: restou uma ativa e duas canceladas
  com `ended_at = started_at`.

### Pontos de revisão

- A coluna gerada exige MySQL 8.0.13+. O projeto já usa `FIELD()`/`TIMESTAMPDIFF`, então
  continua MySQL-only (M11 no backlog).
- A migration **altera dados legados** ao cancelar sessões ativas duplicadas. Revisar se
  existe base de produção com esse cenário e se a regra de `ended_at = started_at` é
  aceitável (tempo focado zero para as duplicatas descartadas).

---

## 3. M3 — Status de anime arbitrário

### Problema

`AnimeLibrary::updateStatus()` repassava qualquer string ao caso de uso, que a atribuía ao
modelo. O banco só rejeitava valores fora do `enum`, mas a regra não era validada na
aplicação. Além disso, `plan_to_watch` podia ficar com episódios assistidos e a edição de
episódio não concluía automaticamente o anime ao atingir o total.

### Solução

1. `Anime::STATUSES` centraliza os quatro valores permitidos.
2. Novo domínio `App\Domain\AnimeStatusTransitions`:
   - `assertValidStatus()` rejeita qualquer valor fora de `Anime::STATUSES`;
   - `applyManualStatus()` mantém `plan_to_watch` com episódio `0`, preserva
     `previous_episode` na conclusão manual, restaura ao sair de `completed` e limita o
     episódio ao total;
   - `applyEpisodeProgress()` clampa o episódio, conclui ao atingir o total e sincroniza
     `watching`/`plan_to_watch` conforme o progresso.
3. `UpdateAnimeStatusUseCase` valida o status **antes** de consultar o banco.
4. `AnimeLibrary::updateStatus()` valida com `Rule::in(Anime::STATUSES)` e converte
   `DomainRuleViolation` em erro de formulário.
5. `UpdateAnimeEpisodeUseCase` e `RegisterEpisodeWatchedUseCase` passaram a usar o mesmo
   domínio, eliminando a divergência entre conclusão manual e automática.

### Arquivos

- `src/app/Models/Anime.php`
- `src/app/Domain/AnimeStatusTransitions.php` (novo)
- `src/app/UseCases/Anime/UpdateAnimeStatusUseCase.php`
- `src/app/UseCases/Anime/UpdateAnimeEpisodeUseCase.php`
- `src/app/UseCases/FocusSession/RegisterEpisodeWatchedUseCase.php`
- `src/app/Livewire/AnimeLibrary.php`
- `src/tests/Unit/UseCases/UpdateAnimeStatusUseCaseTest.php`
- `src/tests/Unit/UseCases/UpdateAnimeEpisodeUseCaseTest.php`
- `src/tests/Feature/Livewire/AnimeLibraryTest.php` (novo)

### Testes de regressão

- Status inválido é rejeitado antes de qualquer leitura/escrita (unitário e Livewire).
- Usuário não altera status de anime de outro usuário.
- `plan_to_watch` zera o progresso.
- Conclusão nunca ultrapassa o total.
- Atingir o total pela edição de episódio conclui automaticamente o anime.
- Episódio negativo é clampado para `0`; acima do total é clampado para o total.

### Pontos de revisão

- Mudar manualmente para `plan_to_watch` **descarta** o `current_episode` anterior (regra
  explícita da invariante). Não há confirmação extra na UI; avaliar se o produto quer
  manter assim.
- `previous_episode` continua sendo usado apenas para desfazer conclusão manual, como antes.

---

## 4. M6 — CI e baseline de estilo

### Pipeline

Novo workflow `.github/workflows/ci.yml` com dois jobs:

- **PHP:** MySQL 8.4 como service, PHP 8.3, `composer install`, `pint --test`,
  `composer audit` e `php artisan test` (PHPUnit usa `animedoro_test`).
- **Frontend:** Node 22, `npm ci` e `npm run build`.

Dispara em `push` para `main`/`master` e em `pull_request`, com cancelamento de execuções
antigas do mesmo ref.

### Baseline do Pint

O repositório tinha arquivos fora do padrão (majoritariamente CRLF e EOF). O baseline foi
normalizado com `./vendor/bin/pint` em um commit separado, e agora `pint --test` passa nos
95 arquivos. Também foi adicionado `src/package-lock.json` para permitir `npm ci`
reprodutível.

### Arquivos

- `.github/workflows/ci.yml` (novo)
- `src/package-lock.json` (novo)
- 30 arquivos legados normalizados pelo Pint (somente estilo/line endings)

### Pontos de revisão

- Ajustar as branches do gatilho se o repositório usar outro nome.
- O job frontend usa Node 22; o build local também foi validado com Node 26.
- O workflow não faz deploy; apenas valida.

---

## 5. Validação executada (13/12/2026)

```bash
docker compose exec -T app php artisan test
# 106 passed (352 assertions)

docker compose exec -T app ./vendor/bin/pint --test
# PASS — 95 files

docker compose exec -T app composer audit
# No security vulnerability advisories found.

npm ci && npm run build
# build Vite concluído
```

Validação extra da migration em banco temporário:

- `up` aplicado em base com três sessões ativas duplicadas;
- resultado: uma `in_progress`, duas `cancelled` com `ended_at = started_at`;
- tentativa de inserir outra `in_progress` rejeitada com `Duplicate entry` (1062);
- `down` removeu `active_slot` e o índice único;
- `up` novamente após o `down` concluiu com sucesso.

---

## 6. Checklist de revisão

- [ ] `AnimeSearch::save()` não lê mais `$results` em nenhum ponto.
- [ ] `#[Locked]` em `$results` não quebrou o fluxo normal de busca/exibição.
- [ ] `SaveAnimeFromSearchUseCase` só persiste dados retornados por `findByMalId()`.
- [ ] Migração de sessão ativa foi revisada para o cenário de dados legados.
- [ ] `createIfNoActive()` e o índice único cobrem o mesmo invariante.
- [ ] `createOrFirst()` preserva restauração de anime soft deleted.
- [ ] Todos os caminhos que alteram status/episódio usam `AnimeStatusTransitions`.
- [ ] `plan_to_watch` zerando progresso é o comportamento desejado.
- [ ] Workflow de CI usa as branches e versões corretas.
- [ ] `package-lock.json` foi commitado e `npm ci` funciona no CI.

## 7. Backlog após este bloco

- **M5:** backfill de `user_id` e `NOT NULL` (decisão pendente sobre dados órfãos).
- **M8:** métricas de sessões concluídas com atraso (parte já coberta por `ended_at` no
  deadline; revisar semântica).
- **M10:** soft delete na recompensa e semântica de `completedCount`.
- **M4:** revisão formal do tratamento de sessão nula/exceções de domínio.
- **M7:** CSP, remoção de CDN e headers de segurança.
- **M9:** throttle/timeout da busca externa e remoção do Jikan legado.
- **M11:** portabilidade SQL (substituir `FIELD`/`TIMESTAMPDIFF` e documentar MySQL).
- **M12:** compose de produção.
