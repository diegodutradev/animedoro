<div>
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-focus-glow/80">Dashboard</p>
            <h2 class="font-display text-2xl font-bold mt-1">Seu progresso</h2>
            <p class="text-sm text-paper/50 mt-1">Cada bloco concluído soma pontos e te sobe no ranking.</p>
        </div>
        <a href="/"
           class="inline-flex items-center justify-center gap-2 self-start sm:self-auto shrink-0 px-5 py-2.5 rounded-full bg-reward-glow text-ink font-display font-semibold text-sm transition-all duration-200 hover:scale-105 hover:shadow-lg hover:shadow-reward-glow/30">
            Focar agora
            <span aria-hidden="true">→</span>
        </a>
    </div>

    <section aria-labelledby="ranking-heading" class="mb-10">
        <div class="flex items-center justify-between gap-3 mb-3">
            <h3 id="ranking-heading" class="text-sm font-semibold text-paper/60 uppercase tracking-wide">Sua posição no ranking</h3>
            @unless ($monthlyRanking->isOptedOut())
                <a href="/ranking" class="text-xs text-focus-glow hover:underline shrink-0">Ver ranking completo →</a>
            @endunless
        </div>

        @if ($monthlyRanking->isOptedOut())
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 rounded-2xl border border-white/10 bg-white/5 p-5">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-white/10 bg-white/5 text-2xl" aria-hidden="true">🙈</div>
                <div class="flex-1">
                    <p class="font-semibold">Ranking desativado</p>
                    <p class="text-sm text-paper/50 mt-0.5">Você optou por não aparecer nos rankings mensal e geral. Suas sessões continuam contando nas suas métricas.</p>
                </div>
                <a href="/perfil" class="shrink-0 px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 text-sm text-center transition-colors">Ativar no perfil</a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Ranking mensal --}}
                <article data-ranking-period="monthly"
                         class="rounded-2xl border border-focus-glow/30 bg-focus-deep/40 p-5 transition-all duration-200 hover:border-focus-glow/50 hover:-translate-y-0.5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-paper/60">Ranking mensal</p>
                            <p class="text-xs text-paper/40 mt-0.5">{{ $monthLabel }}</p>
                        </div>
                        <span class="text-2xl" aria-hidden="true">🏆</span>
                    </div>

                    @if ($monthlyRanking->me)
                        <div class="flex items-center gap-3 mt-4">
                            <img src="{{ $monthlyRanking->me->avatar->url() }}"
                                 alt=""
                                 width="80"
                                 height="80"
                                 class="h-16 w-16 sm:h-20 sm:w-20 shrink-0 rounded-full object-cover ring-2 ring-focus-glow/70 shadow-lg shadow-focus-glow/20">
                            <p class="font-timer text-4xl font-bold leading-none text-focus-glow">{{ $monthlyRanking->me->position }}º</p>
                            <div>
                                <p class="font-timer text-lg font-bold leading-none">{{ $monthlyRanking->me->points }} <span class="text-xs font-normal text-paper/40">pts</span></p>
                                <p class="text-xs text-paper/40 mt-1">{{ $monthlyRanking->me->focusMinutes }} min focados</p>
                            </div>
                        </div>

                        <div class="mt-4">
                            <svg viewBox="0 0 100 4" preserveAspectRatio="none" class="w-full h-1.5" role="img"
                                 aria-label="Progresso até a próxima posição: {{ $monthlyRanking->progressPercent }}%">
                                <rect width="100" height="4" rx="2" class="fill-white/10" />
                                <rect width="{{ $monthlyRanking->progressPercent }}" height="4" rx="2" class="fill-focus-glow" />
                            </svg>
                            <p class="text-xs text-paper/60 mt-2 leading-relaxed">
                                @if ($monthlyRanking->isLeader())
                                    @if ($monthlyRanking->target)
                                        @if (($monthlyRanking->pointsGap ?? 0) > 0)
                                            Você lidera! {{ $monthlyRanking->pointsGap }} {{ $monthlyRanking->pointsGap === 1 ? 'ponto' : 'pontos' }} de vantagem sobre {{ $monthlyRanking->target->name }} ({{ $monthlyRanking->target->position }}º).
                                        @elseif (($monthlyRanking->minutesGap ?? 0) > 0)
                                            Você lidera! {{ $monthlyRanking->minutesGap }} min de vantagem no desempate sobre {{ $monthlyRanking->target->name }} ({{ $monthlyRanking->target->position }}º).
                                        @else
                                            Você lidera o ranking mensal!
                                        @endif
                                    @else
                                        Você é o primeiro a pontuar neste mês.
                                    @endif
                                @elseif ($monthlyRanking->isOutsideTop())
                                    @if (($monthlyRanking->pointsGap ?? 0) > 0)
                                        A {{ $monthlyRanking->pointsGap }} {{ $monthlyRanking->pointsGap === 1 ? 'ponto' : 'pontos' }} de entrar no top 50.
                                    @else
                                        Mais {{ $monthlyRanking->minutesGap }} min focados para entrar no top 50.
                                    @endif
                                @elseif ($monthlyRanking->target)
                                    @if (($monthlyRanking->pointsGap ?? 0) > 0)
                                        A {{ $monthlyRanking->pointsGap }} {{ $monthlyRanking->pointsGap === 1 ? 'ponto' : 'pontos' }} de alcançar {{ $monthlyRanking->target->name }} ({{ $monthlyRanking->target->position }}º).
                                    @else
                                        Mais {{ $monthlyRanking->minutesGap }} min focados para ultrapassar {{ $monthlyRanking->target->name }} ({{ $monthlyRanking->target->position }}º).
                                    @endif
                                @else
                                    Continue focado para subir no ranking.
                                @endif
                            </p>
                        </div>
                    @else
                        <div class="mt-4">
                            <p class="font-display text-lg font-semibold text-paper/70">Ainda sem pontos neste mês</p>
                            <p class="text-xs text-paper/40 mt-1 leading-relaxed">Conclua um bloco de foco para entrar no ranking e começar a subir.</p>
                            <a href="/" class="inline-flex mt-3 text-xs font-semibold text-focus-glow hover:underline">Iniciar meu primeiro bloco →</a>
                        </div>
                    @endif
                </article>

                {{-- Ranking geral --}}
                <article data-ranking-period="all-time"
                         class="rounded-2xl border border-reward-glow/25 bg-white/5 p-5 transition-all duration-200 hover:border-reward-glow/50 hover:-translate-y-0.5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-paper/60">Ranking geral</p>
                            <p class="text-xs text-paper/40 mt-0.5">Todos os tempos</p>
                        </div>
                        <span class="text-2xl" aria-hidden="true">👑</span>
                    </div>

                    @if ($allTimeRanking->me)
                        <div class="flex items-center gap-3 mt-4">
                            <img src="{{ $allTimeRanking->me->avatar->url() }}"
                                 alt=""
                                 width="80"
                                 height="80"
                                 class="h-16 w-16 sm:h-20 sm:w-20 shrink-0 rounded-full object-cover ring-2 ring-reward-glow/70 shadow-lg shadow-reward-glow/20">
                            <p class="font-timer text-4xl font-bold leading-none text-reward-glow">{{ $allTimeRanking->me->position }}º</p>
                            <div>
                                <p class="font-timer text-lg font-bold leading-none">{{ $allTimeRanking->me->points }} <span class="text-xs font-normal text-paper/40">pts</span></p>
                                <p class="text-xs text-paper/40 mt-1">{{ $allTimeRanking->me->focusMinutes }} min focados</p>
                            </div>
                        </div>

                        <div class="mt-4">
                            <svg viewBox="0 0 100 4" preserveAspectRatio="none" class="w-full h-1.5" role="img"
                                 aria-label="Progresso até a próxima posição: {{ $allTimeRanking->progressPercent }}%">
                                <rect width="100" height="4" rx="2" class="fill-white/10" />
                                <rect width="{{ $allTimeRanking->progressPercent }}" height="4" rx="2" class="fill-reward-glow" />
                            </svg>
                            <p class="text-xs text-paper/60 mt-2 leading-relaxed">
                                @if ($allTimeRanking->isLeader())
                                    @if ($allTimeRanking->target)
                                        @if (($allTimeRanking->pointsGap ?? 0) > 0)
                                            Você lidera! {{ $allTimeRanking->pointsGap }} {{ $allTimeRanking->pointsGap === 1 ? 'ponto' : 'pontos' }} de vantagem sobre {{ $allTimeRanking->target->name }} ({{ $allTimeRanking->target->position }}º).
                                        @elseif (($allTimeRanking->minutesGap ?? 0) > 0)
                                            Você lidera! {{ $allTimeRanking->minutesGap }} min de vantagem no desempate sobre {{ $allTimeRanking->target->name }} ({{ $allTimeRanking->target->position }}º).
                                        @else
                                            Você lidera o ranking geral!
                                        @endif
                                    @else
                                        Você é o primeiro a pontuar no ranking geral.
                                    @endif
                                @elseif ($allTimeRanking->isOutsideTop())
                                    @if (($allTimeRanking->pointsGap ?? 0) > 0)
                                        A {{ $allTimeRanking->pointsGap }} {{ $allTimeRanking->pointsGap === 1 ? 'ponto' : 'pontos' }} de entrar no top 50.
                                    @else
                                        Mais {{ $allTimeRanking->minutesGap }} min focados para entrar no top 50.
                                    @endif
                                @elseif ($allTimeRanking->target)
                                    @if (($allTimeRanking->pointsGap ?? 0) > 0)
                                        A {{ $allTimeRanking->pointsGap }} {{ $allTimeRanking->pointsGap === 1 ? 'ponto' : 'pontos' }} de alcançar {{ $allTimeRanking->target->name }} ({{ $allTimeRanking->target->position }}º).
                                    @else
                                        Mais {{ $allTimeRanking->minutesGap }} min focados para ultrapassar {{ $allTimeRanking->target->name }} ({{ $allTimeRanking->target->position }}º).
                                    @endif
                                @else
                                    Continue focado para subir no ranking.
                                @endif
                            </p>
                        </div>
                    @else
                        <div class="mt-4">
                            <p class="font-display text-lg font-semibold text-paper/70">Ainda sem pontuação no ranking geral</p>
                            <p class="text-xs text-paper/40 mt-1 leading-relaxed">Conclua um bloco de foco para entrar na disputa histórica.</p>
                            <a href="/" class="inline-flex mt-3 text-xs font-semibold text-reward-glow hover:underline">Iniciar meu primeiro bloco →</a>
                        </div>
                    @endif
                </article>
            </div>

            @if ($monthlyRanking->podium->isNotEmpty())
                <div data-ranking-podium class="mt-4 rounded-2xl border border-white/10 bg-white/5 p-3.5 sm:p-5">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div>
                            <h4 class="text-sm font-semibold">Pódio do mês</h4>
                            <p class="text-xs text-paper/40">Quem está puxando o ritmo em {{ $monthLabel }}</p>
                        </div>
                        <span class="text-lg" aria-hidden="true">🥇</span>
                    </div>
                    <div class="grid grid-cols-3 gap-1.5 sm:gap-2">
                        @foreach ($monthlyRanking->podium as $entry)
                            @php
                                $podiumIsMe = $entry->userId === (int) auth()->id();
                                $podiumIsChampion = $entry->position === 1;
                                $podiumHover = $podiumIsMe
                                    ? 'border-focus-glow/40 bg-focus-deep/40 hover:border-focus-glow/70 hover:bg-focus-deep/55 hover:shadow-focus-glow/10'
                                    : ($podiumIsChampion
                                        ? 'border-reward-glow/30 bg-reward-glow/[0.06] hover:border-reward-glow/60 hover:bg-reward-glow/10 hover:shadow-reward-glow/15'
                                        : 'border-white/10 bg-white/5 hover:border-white/25 hover:bg-white/10 hover:shadow-black/25');
                            @endphp
                            <div data-podium-entry
                                 class="group rounded-xl border p-2 sm:p-3 text-center transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg {{ $podiumHover }}">
                                <p class="font-timer text-base sm:text-lg font-bold leading-none transition-transform duration-200 group-hover:scale-105 {{ $podiumIsChampion ? 'text-reward-glow' : 'text-paper/60' }}">
                                    {{ $entry->position }}º
                                </p>
                                <img src="{{ $entry->avatar->url() }}"
                                     alt=""
                                     loading="lazy"
                                     width="96"
                                     height="96"
                                     class="mx-auto mt-2 h-12 w-12 sm:mt-2.5 sm:h-24 sm:w-24 rounded-full object-cover ring-2 transition-transform duration-200 group-hover:scale-105 {{ $podiumIsChampion ? 'ring-reward-glow/70 shadow-lg shadow-reward-glow/25' : 'ring-white/15' }}">
                                <p class="mt-2 line-clamp-2 min-h-[2rem] break-words text-[11px] font-semibold leading-tight sm:mt-2.5 sm:min-h-0 sm:text-xs" title="{{ $entry->name }}">{{ $entry->name }}</p>
                                @if ($podiumIsMe)
                                    <p class="text-[10px] text-focus-glow">você</p>
                                @endif
                                <p class="font-timer text-xs sm:text-sm font-bold text-reward-glow mt-1">{{ $entry->points }} <span class="text-[10px] font-normal text-paper/40">pts</span></p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <p class="text-[11px] text-paper/35 mt-2 leading-relaxed">
                Pontos = blocos concluídos (Easy 1, Hard 2) + 1 por episódio registrado. Empate pelo desempate de minutos focados em sessões concluídas. Atualiza a cada 5 minutos.
            </p>
        @endif
    </section>

    <section aria-labelledby="ritmo-heading" class="mb-10">
        <h3 id="ritmo-heading" class="text-sm font-semibold text-paper/60 mb-3 uppercase tracking-wide">Seu ritmo</h3>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
            <div class="bg-focus-deep/40 border border-focus-glow/20 rounded-2xl p-6 text-center
                        transition-all duration-200 hover:border-focus-glow/40 hover:-translate-y-0.5">
                <p class="font-timer text-4xl font-bold text-focus-glow">{{ intdiv($totalFocusMinutes, 60) }}<span class="text-xl">h</span>{{ str_pad($totalFocusMinutes % 60, 2, '0', STR_PAD_LEFT) }}</p>
                <p class="text-xs text-paper/50 mt-2 uppercase tracking-wide">tempo focado</p>
                <p class="text-[11px] text-paper/30 mt-1">total acumulado</p>
            </div>
            <div class="bg-white/5 border border-white/10 rounded-2xl p-6 text-center
                        transition-all duration-200 hover:border-white/20 hover:-translate-y-0.5">
                <p class="font-timer text-3xl font-bold">{{ $totalEpisodesWatched }}</p>
                <p class="text-xs text-paper/50 mt-2 uppercase tracking-wide">episódios assistidos</p>
                <p class="text-[11px] text-paper/30 mt-1">+1 pt cada no ranking</p>
            </div>
            <div class="bg-white/5 border border-white/10 rounded-2xl p-6 text-center
                        transition-all duration-200 hover:border-white/20 hover:-translate-y-0.5">
                <p class="font-timer text-3xl font-bold">{{ $completedAnimesCount }}</p>
                <p class="text-xs text-paper/50 mt-2 uppercase tracking-wide">animes concluídos</p>
                <p class="text-[11px] text-paper/30 mt-1">na sua biblioteca</p>
            </div>
        </div>

        <div class="flex items-center gap-4 bg-white/5 border border-white/10 rounded-2xl p-5
                    transition-all duration-200 hover:border-white/20">
            <svg class="w-16 h-16 -rotate-90 shrink-0" viewBox="0 0 100 100">
                <circle cx="50" cy="50" r="42" stroke-width="8" fill="none" class="stroke-white/10" />
                <circle cx="50" cy="50" r="42" stroke-width="8" fill="none" stroke-linecap="round"
                        class="stroke-reward-glow"
                        stroke-dasharray="263.9"
                        stroke-dashoffset="{{ 263.9 * (1 - $completionRate / 100) }}" />
            </svg>
            <div>
                <p class="font-timer text-2xl font-bold">{{ $completionRate }}%</p>
                <p class="text-xs text-paper/50">taxa de conclusão — {{ $completedSessions }} {{ $completedSessions === 1 ? 'concluída' : 'concluídas' }} · {{ $cancelledSessions }} {{ $cancelledSessions === 1 ? 'cancelada' : 'canceladas' }}</p>
            </div>
        </div>
    </section>

    <h3 class="text-sm font-semibold text-paper/60 mb-3 uppercase tracking-wide">Histórico recente</h3>

    @if ($recentSessions->isEmpty())
        <p class="text-paper/40">Nenhuma sessão registrada ainda.</p>
    @else
        <div class="space-y-2">
            @foreach ($recentSessions as $session)
                <div class="flex items-center justify-between gap-3 bg-white/5 border border-white/10 rounded-xl p-4 text-sm
                            transition-all duration-200 hover:bg-white/10 hover:-translate-y-0.5">
                    <div class="flex items-center gap-3 min-w-0">
                        @if ($session->anime && $session->anime->image_url)
                            <img src="{{ $session->anime->image_url }}" alt="" class="w-8 h-11 object-cover rounded shrink-0">
                        @else
                            <div data-thumbnail-placeholder
                                 aria-hidden="true"
                                 class="flex w-8 h-11 shrink-0 items-center justify-center rounded border border-white/10 bg-white/5 text-paper/30">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <rect x="3" y="5" width="18" height="14" rx="2" />
                                    <path d="m10 9 5 3-5 3V9Z" fill="currentColor" stroke="none" />
                                </svg>
                            </div>
                        @endif
                        <div class="min-w-0">
                            <p class="font-timer font-semibold">{{ $session->durationInMinutes() }} min focados</p>
                            <p class="text-paper/50 truncate">
                                {{ $session->started_at->format('d/m') }} ·
                                @if ($session->anime)
                                    {{ $session->anime->title }} — ep. {{ $session->episode_watched }}
                                @else
                                    sem anime vinculado
                                @endif
                                · {{ $session->mode->label() }}
                                @if ($session->status === 'completed')
                                    ({{ $session->mode->sessionPoints() }} pts)
                                @endif
                            </p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs shrink-0 {{ $session->status === 'completed' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-white/10 text-paper/50' }}">
                        {{ $session->status === 'completed' ? 'concluída' : 'cancelada' }}
                    </span>
                </div>
            @endforeach
        </div>

        @if ($recentSessions->hasPages())
            <div class="flex items-center justify-between mt-6 text-sm text-paper/50">
                <button wire:click="previousPage" @disabled($recentSessions->onFirstPage())
                        class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 disabled:opacity-30 disabled:cursor-not-allowed transition-all duration-200">
                    ‹ Anterior
                </button>
                <span>Página {{ $recentSessions->currentPage() }} de {{ $recentSessions->lastPage() }}</span>
                <button wire:click="nextPage" @disabled(! $recentSessions->hasMorePages())
                        class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 disabled:opacity-30 disabled:cursor-not-allowed transition-all duration-200">
                    Próxima ›
                </button>
            </div>
        @endif
    @endif
</div>
