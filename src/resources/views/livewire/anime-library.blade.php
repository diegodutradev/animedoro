<div x-data="{ selectedAnime: null }">
    <x-confirm-modal />

    @php
        $filters = [
            '' => 'Todos',
            'watching' => 'Assistindo',
            'completed' => 'Concluído',
            'plan_to_watch' => 'Pretendo assistir',
            'dropped' => 'Abandonado',
        ];
        $currentFilterLabel = $filters[$statusFilter] ?? 'Todos';
    @endphp

    <div x-show="selectedAnime" x-cloak
         @keydown.escape.window="selectedAnime = null"
         class="fixed inset-0 z-40 flex items-center justify-center bg-black/70 p-4 backdrop-blur-md"
         x-transition.opacity>
        <div @click.outside="selectedAnime = null" x-transition
             role="dialog" aria-modal="true" aria-label="Detalhes do anime"
             data-anime-details
             class="relative max-h-[88vh] w-full max-w-xl overflow-y-auto overflow-x-hidden rounded-3xl border border-focus-glow/25 bg-ink shadow-2xl shadow-black/60">
            <template x-if="selectedAnime">
                <div>
                    {{-- Hero: capa desfocada ao fundo, pôster, status e progresso --}}
                    <div class="relative overflow-hidden">
                        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                            <img :src="selectedAnime.image_url" x-show="selectedAnime.image_url" alt=""
                                 class="h-full w-full scale-110 object-cover opacity-30 blur-2xl">
                            <div class="absolute inset-0 bg-gradient-to-b from-ink/20 via-ink/75 to-ink"></div>
                        </div>

                        <div class="relative p-5 sm:p-6">
                            <div class="flex items-start gap-4">
                                <img :src="selectedAnime.image_url" x-show="selectedAnime.image_url" alt=""
                                     class="aspect-[2/3] w-24 shrink-0 rounded-xl object-cover shadow-xl shadow-black/50 ring-1 ring-white/15 sm:w-28">
                                <div x-show="!selectedAnime.image_url"
                                     class="flex aspect-[2/3] w-24 shrink-0 items-center justify-center rounded-xl border border-white/10 bg-black/25 text-[10px] text-paper/30 sm:w-28">
                                    Sem capa
                                </div>

                                <div class="flex min-w-0 flex-1 flex-col gap-2">
                                    <span class="inline-flex w-fit rounded-full px-2.5 py-0.5 text-[10px] font-semibold"
                                          :class="selectedAnime.status_pill"
                                          x-text="selectedAnime.status_label"></span>
                                    <h3 class="font-display text-xl font-bold leading-snug sm:text-2xl" x-text="selectedAnime.title"></h3>
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-focus-glow/80">Detalhes do anime</p>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center gap-3 rounded-2xl border border-white/10 bg-black/25 px-4 py-3 backdrop-blur-sm">
                                <svg class="h-10 w-10 shrink-0 -rotate-90" viewBox="0 0 40 40" aria-hidden="true">
                                    <circle cx="20" cy="20" r="16" stroke-width="4" fill="none" class="stroke-white/10" />
                                    <circle cx="20" cy="20" r="16" stroke-width="4" fill="none" stroke-linecap="round"
                                            class="stroke-focus-glow transition-all duration-500"
                                            stroke-dasharray="100.53"
                                            :stroke-dashoffset="100.53 * (1 - (selectedAnime.progress ?? 0))" />
                                </svg>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-paper/40">Progresso</p>
                                    <p class="mt-0.5 text-sm font-semibold">
                                        <span x-text="selectedAnime.current_episode"></span>
                                        <span class="text-paper/35">/</span>
                                        <span x-text="selectedAnime.total_episodes ?? '?'"></span>
                                        <span class="ml-1 text-xs font-normal text-paper/45">episódios</span>
                                    </p>
                                </div>
                                <span class="font-timer text-sm font-bold text-focus-glow"
                                      x-text="selectedAnime.progress !== null ? Math.round(selectedAnime.progress * 100) + '%' : '—'"></span>
                            </div>
                        </div>
                    </div>

                    {{-- Ficha técnica e sinopse --}}
                    <div class="px-5 pb-5 sm:px-6 sm:pb-6">
                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                            <div x-show="selectedAnime.studio" class="rounded-xl border border-white/10 bg-white/5 px-3 py-2">
                                <p class="mb-0.5 text-[10px] font-semibold uppercase tracking-wider text-focus-glow/75">Estúdio</p>
                                <p class="truncate text-sm font-semibold text-paper" x-text="selectedAnime.studio"></p>
                            </div>
                            <div x-show="selectedAnime.release_date" class="rounded-xl border border-white/10 bg-white/5 px-3 py-2">
                                <p class="mb-0.5 text-[10px] font-semibold uppercase tracking-wider text-focus-glow/75">Lançamento</p>
                                <p class="text-sm font-semibold text-paper" x-text="selectedAnime.release_date"></p>
                            </div>
                            <div class="rounded-xl border border-white/10 bg-white/5 px-3 py-2">
                                <p class="mb-0.5 text-[10px] font-semibold uppercase tracking-wider text-focus-glow/75">Episódios</p>
                                <p class="text-sm font-semibold text-paper" x-text="selectedAnime.total_episodes ?? '?'"></p>
                            </div>
                            <div x-show="selectedAnime.score" class="rounded-xl border border-white/10 bg-white/5 px-3 py-2">
                                <p class="mb-0.5 text-[10px] font-semibold uppercase tracking-wider text-focus-glow/75">Nota</p>
                                <p class="text-sm font-semibold text-paper" x-text="selectedAnime.score"></p>
                            </div>
                        </div>

                        <div class="mt-4 rounded-2xl border border-white/10 bg-white/[0.03] p-4">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-focus-glow/75">Sinopse</p>
                            <p class="mt-1.5 text-sm leading-relaxed text-paper/70" x-text="selectedAnime.synopsis || 'Sem sinopse disponível.'"></p>
                        </div>
                    </div>

                    <div class="sticky bottom-0 flex items-center justify-between gap-3 border-t border-white/10 bg-ink/90 px-5 py-3 backdrop-blur sm:px-6">
                        <p class="hidden text-[11px] text-paper/35 sm:block">Pressione Esc para fechar</p>
                        <button type="button" @click="selectedAnime = null"
                                class="ml-auto w-full rounded-full bg-reward-glow px-5 py-2.5 font-display text-sm font-semibold text-ink transition-all duration-200 hover:scale-[1.02] hover:shadow-lg hover:shadow-reward-glow/25 sm:w-auto">
                            Fechar
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-focus-glow/80">Sua biblioteca</p>
            <h2 class="mt-0.5 font-display text-2xl font-bold">Meus animes</h2>
            <p class="mt-1 text-sm text-paper/50">Acompanhe episódios, mude o status e escolha a próxima recompensa.</p>
        </div>
        <span class="shrink-0 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs text-paper/60">
            @if ($statusFilter)
                {{ $currentFilterLabel }} ·
            @endif
            {{ $animes->total() }} {{ $animes->total() === 1 ? 'anime' : 'animes' }}
        </span>
    </div>

    <div class="mb-5 sm:hidden" x-data="{ filterOpen: false }">
        <button type="button" @click="filterOpen = !filterOpen"
                class="flex w-full items-center justify-between gap-2 rounded-xl border border-white/10 bg-white/5 px-4 py-2.5 text-sm">
            <span class="flex items-center gap-2">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                Filtro: {{ $currentFilterLabel }}
            </span>
            <svg class="h-4 w-4 transition-transform" :class="filterOpen && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>
        <div x-show="filterOpen" x-cloak @click.outside="filterOpen = false" x-transition
             class="mt-2 divide-y divide-white/5 overflow-hidden rounded-xl border border-white/10 bg-ink/95 shadow-xl shadow-black/30">
            @foreach ($filters as $value => $label)
                <button type="button" wire:click="$set('statusFilter', '{{ $value }}')" @click="filterOpen = false"
                        class="w-full px-4 py-2.5 text-left text-sm transition-colors {{ $statusFilter === $value ? 'bg-reward-glow font-semibold text-ink' : 'text-paper/60 hover:bg-white/5 hover:text-paper' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="mb-5 hidden w-fit flex-wrap gap-1 rounded-full border border-white/10 bg-white/5 p-1 text-sm shadow-inner shadow-black/20 sm:flex">
        @foreach ($filters as $value => $label)
            <button type="button" wire:click="$set('statusFilter', '{{ $value }}')"
                    aria-pressed="{{ $statusFilter === $value ? 'true' : 'false' }}"
                    class="rounded-full px-3 py-1.5 transition-all duration-200 {{ $statusFilter === $value ? 'bg-reward-glow font-semibold text-ink shadow-md shadow-reward-glow/20' : 'text-paper/55 hover:bg-white/5 hover:text-paper' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($animes->isEmpty())
        <div class="rounded-2xl border border-dashed border-white/15 bg-white/[0.03] px-6 py-10 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-focus-glow/25 bg-focus-glow/10 text-focus-glow" aria-hidden="true">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                    <rect x="3" y="5" width="18" height="14" rx="2.5" />
                    <path stroke-linecap="round" d="M7 5v14M17 5v14M3 9h4M3 15h4M17 9h4M17 15h4" />
                    <path d="m10.5 9.5 4 2.5-4 2.5v-5Z" fill="currentColor" stroke="none" />
                </svg>
            </span>
            <p class="mt-4 font-display text-lg font-semibold">
                {{ $statusFilter ? 'Nenhum anime neste filtro' : 'Sua biblioteca está vazia' }}
            </p>
            <p class="mx-auto mt-1 max-w-sm text-sm text-paper/50">
                {{ $statusFilter ? 'Ajuste o filtro acima ou busque um novo título para adicionar.' : 'Busque um anime acima para adicionar e começar a acompanhar seus episódios.' }}
            </p>
            @if ($statusFilter)
                <button type="button" wire:click="$set('statusFilter', '')"
                        class="mt-4 rounded-full bg-white/10 px-4 py-2 text-sm transition-colors hover:bg-white/15">
                    Ver todos os animes
                </button>
            @endif
        </div>
    @else
        <div class="space-y-3 sm:grid sm:grid-cols-2 sm:gap-4 sm:space-y-0 lg:grid-cols-3">
            @foreach ($animes as $anime)
                @php
                    $current = (int) $anime->current_episode;
                    $totalEpisodes = $anime->total_episodes;
                    $progress = $totalEpisodes ? min(1, $current / $totalEpisodes) : null;
                    $statusLabel = match ($anime->status) {
                        'watching' => 'Assistindo',
                        'completed' => 'Concluído',
                        'plan_to_watch' => 'Na fila',
                        default => 'Abandonado',
                    };
                    $statusPill = match ($anime->status) {
                        'watching' => 'bg-reward-glow/90 text-ink',
                        'completed' => 'bg-focus-glow/90 text-ink',
                        'plan_to_watch' => 'bg-black/60 text-paper/85 backdrop-blur-sm',
                        default => 'bg-black/60 text-paper/55 backdrop-blur-sm',
                    };
                    $animeDetails = [
                        'title' => $anime->title,
                        'image_url' => $anime->image_url,
                        'current_episode' => $current,
                        'total_episodes' => $totalEpisodes,
                        'progress' => $progress,
                        'status' => $anime->status,
                        'status_label' => $statusLabel,
                        'status_pill' => $statusPill,
                        'synopsis' => $anime->synopsis,
                        'studio' => $anime->studio,
                        'release_date' => $anime->release_date,
                        'score' => $anime->score,
                    ];
                @endphp
                <article wire:key="anime-card-{{ $anime->id }}"
                         class="group relative overflow-hidden rounded-2xl border border-white/10 bg-gradient-to-b from-white/[0.07] to-white/[0.02] shadow-lg shadow-black/20 transition-all duration-300 hover:-translate-y-1 hover:border-focus-glow/40 hover:shadow-xl hover:shadow-focus-glow/10">

                    {{-- MOBILE: card horizontal, tudo compacto ao lado da miniatura --}}
                    <div class="flex cursor-pointer gap-3 p-3 sm:hidden"
                         @click="selectedAnime = @js($animeDetails)">
                        <div class="relative shrink-0 overflow-hidden rounded-xl">
                            @if ($anime->image_url)
                                <img src="{{ $anime->image_url }}" alt="{{ $anime->title }}" class="h-[7.5rem] w-20 object-cover">
                            @else
                                <div class="flex h-[7.5rem] w-20 items-center justify-center rounded-xl bg-black/25 text-[10px] text-paper/25">Sem capa</div>
                            @endif
                        </div>

                        <div class="flex min-w-0 flex-1 flex-col justify-between gap-2">
                            <div>
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $statusPill }}">{{ $statusLabel }}</span>
                                <p class="mt-1 line-clamp-2 font-display text-sm font-semibold leading-snug">{{ $anime->title }}</p>
                                <div class="mt-1.5 flex items-center gap-1.5 text-xs text-paper/55" @click.stop>
                                    <span class="text-[10px] font-semibold uppercase tracking-wide text-paper/40">Ep.</span>
                                    @if ($totalEpisodes)
                                        <select wire:key="episode-select-mobile-{{ $anime->id }}-{{ $anime->current_episode }}"
                                                wire:change="updateEpisode({{ $anime->id }}, $event.target.value)"
                                                aria-label="Episódio de {{ $anime->title }}"
                                                class="w-20 rounded-lg border border-white/10 bg-black/25 px-1.5 py-1 text-center font-timer text-sm font-semibold tabular-nums text-paper transition-colors focus:border-focus-glow/60 focus:outline-none focus:ring-2 focus:ring-focus-glow/15 [color-scheme:dark]">
                                            @for ($i = 0; $i <= $totalEpisodes; $i++)
                                                <option value="{{ $i }}" class="bg-ink text-paper" @selected($current === $i)>{{ $i }}</option>
                                            @endfor
                                        </select>
                                    @else
                                        <input type="number" min="0" inputmode="numeric"
                                               wire:key="episode-input-mobile-{{ $anime->id }}-{{ $anime->current_episode }}"
                                               value="{{ $current }}"
                                               wire:change="updateEpisode({{ $anime->id }}, $event.target.value)"
                                               aria-label="Episódio de {{ $anime->title }}"
                                               class="episode-input w-16 rounded-lg border border-white/10 bg-black/25 px-2 py-1 text-center font-timer text-sm font-semibold tabular-nums text-paper transition-colors focus:border-focus-glow/60 focus:outline-none focus:ring-2 focus:ring-focus-glow/15">
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2" @click.stop>
                                @if ($progress !== null)
                                    <svg class="h-7 w-7 -rotate-90 shrink-0" viewBox="0 0 40 40" role="img" aria-label="Progresso: {{ (int) round($progress * 100) }}%">
                                        <circle cx="20" cy="20" r="16" stroke-width="4" fill="none" class="stroke-white/10" />
                                        <circle cx="20" cy="20" r="16" stroke-width="4" fill="none" stroke-linecap="round"
                                                class="stroke-focus-glow transition-all duration-500"
                                                stroke-dasharray="100.53"
                                                stroke-dashoffset="{{ 100.53 * (1 - $progress) }}" />
                                    </svg>
                                @endif
                                <select wire:change="updateStatus({{ $anime->id }}, $event.target.value)"
                                        aria-label="Status de {{ $anime->title }}"
                                        class="min-w-0 flex-1 rounded-lg border border-white/10 bg-black/25 px-2 py-1.5 text-xs text-paper transition-colors focus:border-focus-glow/60 focus:outline-none focus:ring-2 focus:ring-focus-glow/15 [color-scheme:dark]">
                                    <option value="watching" class="bg-ink text-paper" @selected($anime->status === 'watching')>Assistindo</option>
                                    <option value="plan_to_watch" class="bg-ink text-paper" @selected($anime->status === 'plan_to_watch')>Pretendo assistir</option>
                                    <option value="completed" class="bg-ink text-paper" @selected($anime->status === 'completed')>Concluído</option>
                                    <option value="dropped" class="bg-ink text-paper" @selected($anime->status === 'dropped')>Abandonado</option>
                                </select>
                                <button type="button"
                                        aria-label="Remover {{ $anime->title }}"
                                        @click="$dispatch('confirm-action', {
                                            message: @js('Remover "' . $anime->title . '" da sua lista? O histórico de foco e os episódios já assistidos continuam contabilizados no dashboard — se adicionar de novo, o progresso volta de onde parou.'),
                                            action: 'remove',
                                            args: [{{ $anime->id }}]
                                        })"
                                        class="shrink-0 rounded-lg p-2 text-paper/40 transition-colors hover:bg-rose-500/10 hover:text-rose-300">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- DESKTOP: card vertical, pôster em cima --}}
                    <div class="hidden sm:flex sm:flex-col">
                        <div class="cursor-pointer" @click="selectedAnime = @js($animeDetails)">
                            <div class="relative overflow-hidden bg-black/25">
                                @if ($anime->image_url)
                                    <img src="{{ $anime->image_url }}" alt="{{ $anime->title }}" class="block aspect-[2/3] w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]">
                                @else
                                    <div class="flex aspect-[2/3] w-full items-center justify-center text-xs text-paper/25">Sem capa</div>
                                @endif
                                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent opacity-70 transition-opacity duration-300 group-hover:opacity-100" aria-hidden="true"></div>
                                <span class="absolute left-2.5 top-2.5 rounded-full px-2.5 py-0.5 text-[10px] font-semibold shadow-md shadow-black/30 {{ $statusPill }}">
                                    {{ $statusLabel }}
                                </span>
                            </div>
                            <div class="px-3.5 pt-3">
                                <p class="line-clamp-2 min-h-[2.5rem] font-display text-sm font-semibold leading-snug" title="{{ $anime->title }}">{{ $anime->title }}</p>
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col gap-2.5 px-3.5 pb-3.5 pt-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 text-xs text-paper/55">
                                    <span class="text-[10px] font-semibold uppercase tracking-wide text-paper/40">Ep.</span>
                                    <input type="number" min="0" inputmode="numeric"
                                           @if ($totalEpisodes) max="{{ $totalEpisodes }}" @endif
                                           wire:key="episode-input-desktop-{{ $anime->id }}-{{ $anime->current_episode }}"
                                           value="{{ $current }}"
                                           wire:change="updateEpisode({{ $anime->id }}, $event.target.value)"
                                           aria-label="Episódio de {{ $anime->title }}"
                                           class="episode-input w-16 rounded-lg border border-white/10 bg-black/25 px-2 py-1 text-center font-timer text-sm font-semibold tabular-nums text-paper transition-colors focus:border-focus-glow/60 focus:outline-none focus:ring-2 focus:ring-focus-glow/15">
                                    <span class="font-timer text-[11px] text-paper/40">/ {{ $totalEpisodes ?? '?' }}</span>
                                </div>

                                @if ($progress !== null)
                                    <svg class="h-8 w-8 -rotate-90 shrink-0 transition-transform duration-300 group-hover:scale-105" viewBox="0 0 40 40" role="img" aria-label="Progresso: {{ (int) round($progress * 100) }}%">
                                        <circle cx="20" cy="20" r="16" stroke-width="4" fill="none" class="stroke-white/10" />
                                        <circle cx="20" cy="20" r="16" stroke-width="4" fill="none" stroke-linecap="round"
                                                class="stroke-focus-glow transition-all duration-500"
                                                stroke-dasharray="100.53"
                                                stroke-dashoffset="{{ 100.53 * (1 - $progress) }}" />
                                    </svg>
                                @endif
                            </div>

                            <div class="relative">
                                <select wire:change="updateStatus({{ $anime->id }}, $event.target.value)"
                                        aria-label="Status de {{ $anime->title }}"
                                        class="w-full appearance-none rounded-lg border border-white/10 bg-black/25 px-2.5 py-2 pr-7 text-xs text-paper transition-colors focus:border-focus-glow/60 focus:outline-none focus:ring-2 focus:ring-focus-glow/15 [color-scheme:dark]">
                                    <option value="watching" class="bg-ink text-paper" @selected($anime->status === 'watching')>Assistindo</option>
                                    <option value="plan_to_watch" class="bg-ink text-paper" @selected($anime->status === 'plan_to_watch')>Pretendo assistir</option>
                                    <option value="completed" class="bg-ink text-paper" @selected($anime->status === 'completed')>Concluído</option>
                                    <option value="dropped" class="bg-ink text-paper" @selected($anime->status === 'dropped')>Abandonado</option>
                                </select>
                                <svg class="pointer-events-none absolute right-2 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-paper/35" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m7 10 5 5 5-5" />
                                </svg>
                            </div>

                            <button type="button"
                                    @click="$dispatch('confirm-action', {
                                        message: @js('Remover "' . $anime->title . '" da sua lista? O histórico de foco e os episódios já assistidos continuam contabilizados no dashboard — se adicionar de novo, o progresso volta de onde parou.'),
                                        action: 'remove',
                                        args: [{{ $anime->id }}]
                                    })"
                                    class="flex w-full items-center justify-center gap-1.5 rounded-lg py-1.5 text-xs text-paper/40 transition-colors hover:bg-rose-500/10 hover:text-rose-300">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                Remover
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($animes->hasPages())
            <div class="mt-6 flex items-center justify-between text-sm text-paper/50">
                <button wire:click="previousPage" @disabled($animes->onFirstPage())
                        class="rounded-full border border-white/10 bg-white/5 px-4 py-2 transition-all duration-200 hover:bg-white/10 disabled:cursor-not-allowed disabled:opacity-30">
                    ‹ Anterior
                </button>
                <span>Página {{ $animes->currentPage() }} de {{ $animes->lastPage() }}</span>
                <button wire:click="nextPage" @disabled(! $animes->hasMorePages())
                        class="rounded-full border border-white/10 bg-white/5 px-4 py-2 transition-all duration-200 hover:bg-white/10 disabled:cursor-not-allowed disabled:opacity-30">
                    Próxima ›
                </button>
            </div>
        @endif
    @endif
</div>
