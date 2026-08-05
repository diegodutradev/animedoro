# 🍥 Animedoro

Um app de produtividade local que combina a técnica Pomodoro com recompensa de anime: você foca por 60 minutos e, ao concluir, ganha o direito de assistir e registrar um episódio de algum anime da sua lista.

Construído como projeto de estudo/portfólio, com foco em demonstrar arquitetura em camadas, testes automatizados e integração resiliente com API externa.

## Sumário

- [Stack](#stack)
- [Como rodar](#como-rodar)
- [Funcionalidades](#funcionalidades)
- [Arquitetura](#arquitetura)
- [Estrutura de pastas](#estrutura-de-pastas)
- [Testes](#testes)
- [Decisões técnicas](#decisões-técnicas)
- [Roadmap](#roadmap)

## Stack

- **Backend:** Laravel 13 / PHP 8.3
- **Frontend:** Livewire 3 + Alpine.js + Tailwind CSS (via CDN, sem etapa de build)
- **Banco de dados:** MySQL 8.4
- **Infraestrutura:** Docker Compose (PHP-FPM + Nginx + MySQL)
- **API externa:** [AniList GraphQL API](https://anilist.co/graphiql) — catálogo de animes
- **Testes:** PHPUnit + Mockery

Sem autenticação por enquanto — é um app de uso individual e local. O banco já foi modelado prevendo multiusuário futuro (colunas `user_id` reservadas, sem FK ainda).

## Como rodar

Pré-requisito: Docker e Docker Compose instalados.

```bash
docker-compose up --build
```

Na primeira subida, o container `app` faz sozinho: cria o projeto Laravel, instala as dependências (incluindo o Livewire), gera a `APP_KEY`, espera o MySQL responder e roda as migrations. Não precisa de nenhum passo manual.

Acesse em **http://localhost:8000**.

Nas próximas vezes, basta `docker-compose up` (sem `--build`, a menos que o `Dockerfile` tenha mudado).

## Funcionalidades

**Timer de foco**
- Bloco de 60 minutos com iniciar / pausar / retomar / cancelar
- Pausa é persistida no banco (não é só um estado do navegador) — o tempo pausado é descontado corretamente do prazo, mesmo que você dê refresh ou feche o navegador no meio de uma pausa
- Sessões canceladas contam o tempo parcial já focado nas métricas (menos o tempo em pausa)
- Som e contagem regressiva no título da aba ao concluir

**Catálogo pessoal de animes**
- Busca via AniList (estúdio, sinopse, capa, data de lançamento, episódios)
- Ao adicionar, entra como "Pretendo assistir"; vira "Assistindo" automaticamente assim que o episódio atual sai de zero (seja pelo fluxo do timer ou edição manual), e "Concluído" ao bater o total de episódios
- Remoção é reversível "por baixo dos panos" (soft delete): se você remover e adicionar de novo o mesmo anime depois, o progresso volta de onde parou
- Filtro por status, paginação, modal de detalhes por anime

**Hora do anime**
- Ao completar um bloco de foco, abre um modal sugerindo automaticamente o próximo episódio do último anime que você assistiu, com opção de trocar o anime ou o número
- Bloqueia o início de um novo foco se não houver nenhum anime "assistindo" ou "pretendo assistir" na lista, te redirecionando pra adicionar um

**Dashboard**
- Tempo total de foco, episódios assistidos, animes concluídos, taxa de conclusão de sessões
- Histórico paginado, mostrando a duração de cada sessão (não o horário)

**Visual**
- 4 temas de cores trocáveis em tempo real (Yūgen, Sakura, Ronin, Aurora), persistidos no navegador
- Totalmente responsivo (mobile e desktop têm layouts próprios onde faz sentido, ex: cards da biblioteca de animes)

## Arquitetura

O projeto segue uma arquitetura em camadas — **Controller (Livewire) → UseCase → Repository** — em vez do padrão "Eloquent direto" mais comum em apps Laravel pequenos.

Livewire Component → UseCase → Repository (interface) → Eloquent / API externa
(orquestra) (regra de negócio) (contrato) (implementação real)

- **`app/Livewire`** faz o papel de Controller: recebe a ação do usuário, chama o UseCase certo, expõe o estado pra view. Não fala com Eloquent diretamente em nenhum lugar.
- **`app/UseCases`** contém a regra de negócio, uma classe por operação (`StartFocusSessionUseCase`, `RegisterEpisodeWatchedUseCase` etc.). Cada UseCase depende só de interfaces de Repository, nunca de uma implementação concreta.
- **`app/Repositories/Contracts`** define as interfaces. **`app/Repositories/Eloquent`** e **`app/Repositories/AniList`** são as implementações reais — uma fala com o MySQL, a outra com uma API externa, mas ambas atrás do mesmo tipo de contrato.
- **`app/Providers/RepositoryServiceProvider`** liga cada interface à sua implementação no container do Laravel.

Essa separação já provou valor concreto no projeto duas vezes: (1) trocar de provedor de dados de anime (Jikan → AniList) foi só criar uma nova implementação da mesma interface e mudar um binding — nenhum UseCase ou componente mudou; (2) os testes de UseCase rodam mockando a interface do Repository, sem precisar de banco de dados.

## Estrutura de pastas

animedoro/
├── docker-compose.yml
├── docker/
│ ├── php/ # imagem PHP-FPM 8.3 + script de bootstrap
│ └── nginx/ # config do servidor web
└── src/ # projeto Laravel
├── app/
│ ├── Livewire/ # "Controllers": Timer, AnimeSearch, AnimeLibrary, Dashboard
│ ├── UseCases/ # regra de negócio, organizada por domínio
│ │ ├── FocusSession/
│ │ ├── Anime/
│ │ └── Dashboard/
│ ├── Repositories/
│ │ ├── Contracts/ # interfaces
│ │ ├── Eloquent/ # implementação MySQL
│ │ └── AniList/ # implementação da API externa
│ ├── Services/ # detalhe de implementação HTTP (AniListApiService)
│ ├── Models/ # Anime, FocusSession — hoje só dados + relações
│ └── Providers/
├── database/migrations/
├── resources/views/
│ ├── components/ # layout.blade.php, confirm-modal.blade.php
│ └── livewire/ # uma view por componente
├── routes/web.php
└── tests/Unit/
├── UseCases/
└── Services/

## Testes

```bash
docker-compose exec app php artisan test
```

A abordagem principal é testar os UseCases isolados, mockando as interfaces de Repository — nenhuma regra de negócio depende de banco de dados real pra ser testada. Exemplo notável: `JikanApiServiceTest` usa `Http::fake()` pra simular respostas de sucesso, erro 504 e falha de conexão, provando que o tratamento de erro funciona independente da API externa estar de pé ou não no momento do teste.

## Decisões técnicas

- **Tailwind via CDN, sem build:** menos peças móveis pra dar problema (sem Node, sem Vite, sem cache de build quebrando entre ambientes) — trade-off aceitável pra um app pessoal.
- **AniList em vez de Jikan:** a Jikan é um proxy não-oficial que faz scraping ao vivo do MyAnimeList — quando o MAL tem instabilidade, ela propaga o erro. A AniList mantém banco próprio, então não fica refém da disponibilidade de terceiros.
- **Soft delete em vez de hard delete pra animes:** remover um anime não pode apagar histórico de foco nem métricas já contabilizadas, e precisa ser reversível preservando o progresso — soft delete resolve isso sem duplicar lógica.
- **Timer roda no Alpine, não no Livewire:** um `wire:poll` a cada segundo geraria uma requisição ao servidor por segundo. A contagem regressiva é 100% client-side; o servidor só é consultado nas transições reais de estado (iniciar, pausar, completar).
- **Temas via variáveis CSS:** trocar cor em tempo real sem reload exige que a cor seja uma CSS custom property que o Tailwind referencia, não um valor fixo gerado uma vez no carregamento da página.

## Roadmap

- [ ] Autenticação + métricas por usuário
- [ ] Mais cobertura de testes (Livewire components via `Livewire::test()`)