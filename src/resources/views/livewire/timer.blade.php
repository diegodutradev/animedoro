<div x-data="animedoroTimer()" x-init="init()" class="flex flex-col items-center justify-center min-h-[70vh] sm:block sm:min-h-0">
    <x-confirm-modal />

    @if ($status === 'idle')
        <div wire:key="timer-idle" class="text-center py-10 sm:py-16">
            <div class="relative w-56 h-56 sm:w-72 sm:h-72 mx-auto">
                <svg class="w-56 h-56 sm:w-72 sm:h-72 -rotate-90" viewBox="0 0 200 200">
                    <circle cx="100" cy="100" r="90" stroke-width="6" fill="none" class="stroke-white/10" />
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <p class="font-timer text-4xl sm:text-5xl font-bold tabular-nums text-paper/30">{{ sprintf('%02d:00', $plannedMinutes) }}</p>
                    <p class="text-paper/40 text-sm mt-2">pronto pra focar</p>
                </div>
            </div>

            <div class="mt-8 max-w-sm mx-auto px-4">
                <div class="grid grid-cols-2 gap-1.5 rounded-2xl bg-white/5 border border-white/10 p-1.5">
                    @foreach ($modes as $mode)
                        <button type="button"
                                wire:click="$set('selectedMode', '{{ $mode->value }}')"
                                class="rounded-xl px-3 py-2.5 text-left transition-all duration-200
                                       {{ $selectedMode === $mode->value
                                           ? 'bg-reward-glow text-ink shadow-lg shadow-reward-glow/20'
                                           : 'text-paper/60 hover:bg-white/5 hover:text-paper/80' }}">
                            <span class="block text-sm font-display font-semibold">{{ $mode->label() }}</span>
                            <span class="block text-[11px] mt-0.5 {{ $selectedMode === $mode->value ? 'text-ink/70' : 'text-paper/40' }}">
                                {{ $mode->description() }}
                            </span>
                        </button>
                    @endforeach
                </div>
                @error('selectedMode') <p class="text-rose-300 text-xs mt-2">{{ $message }}</p> @enderror
                <p class="text-[11px] text-paper/40 mt-2">
                    Cada bloco concluído libera 1 episódio. O episódio registrado vale +1 ponto no ranking.
                </p>
            </div>

            <p class="text-paper/50 mt-6 mb-6 max-w-xs mx-auto px-4">
                {{ $plannedMinutes }} minutos de foco no modo {{ ucfirst($selectedMode) }} — no final, um episódio de anime te espera.
            </p>

            <button wire:click="start"
                    class="px-8 py-3.5 rounded-full bg-reward-glow text-ink font-display font-semibold
                           transition-all duration-200 hover:scale-105 hover:shadow-lg hover:shadow-reward-glow/30">
                Iniciar foco
            </button>

            <div class="mt-8" x-data="{ themeOpen: false }">
                <button @click="themeOpen = !themeOpen" class="text-sm text-paper/40 hover:text-paper/70 transition-colors inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h10a2 2 0 002-2v-4a2 2 0 00-2-2h-2.5" />
                    </svg>
                    Mudar tema
                </button>
                <div x-show="themeOpen" x-cloak @click.outside="themeOpen = false" x-transition
                     class="mt-2 inline-flex flex-wrap justify-center gap-2 bg-white/5 border border-white/10 rounded-xl p-2">
                    <button @click="applyTheme('yugen'); themeOpen = false" class="px-3 py-1.5 rounded-lg text-xs bg-white/5 hover:bg-white/10 transition-colors flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-br from-[#56D686] to-[#FFC43D]"></span> Yūgen
                    </button>
                    <button @click="applyTheme('sakura'); themeOpen = false" class="px-3 py-1.5 rounded-lg text-xs bg-white/5 hover:bg-white/10 transition-colors flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-br from-[#F492B8] to-[#FFC47A]"></span> Sakura
                    </button>
                    <button @click="applyTheme('ronin'); themeOpen = false" class="px-3 py-1.5 rounded-lg text-xs bg-white/5 hover:bg-white/10 transition-colors flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-br from-[#FF604F] to-[#FFCE54]"></span> Ronin
                    </button>
                    <button @click="applyTheme('aurora'); themeOpen = false" class="px-3 py-1.5 rounded-lg text-xs bg-white/5 hover:bg-white/10 transition-colors flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-br from-[#56D6BE] to-[#FFAA78]"></span> Aurora
                    </button>
                </div>
            </div>

        </div>
    @elseif ($status === 'in_progress')
        <div wire:key="timer-in-progress" class="text-center py-10 sm:py-16">
            <div class="relative w-56 h-56 sm:w-72 sm:h-72 mx-auto">
                <svg class="w-56 h-56 sm:w-72 sm:h-72 -rotate-90" viewBox="0 0 200 200">
                    <circle cx="100" cy="100" r="90" stroke-width="6" fill="none" class="stroke-white/10" />
                    <circle cx="100" cy="100" r="90" stroke-width="6" fill="none" stroke-linecap="round"
                            class="{{ $isPaused ? 'stroke-white/30' : 'stroke-focus-glow' }} timer-ring"
                            stroke-dasharray="565.48"
                            x-bind:stroke-dashoffset="565.48 * (1 - progress)" />
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <p class="font-timer text-4xl sm:text-5xl font-bold tabular-nums" x-text="display"></p>
                    <p class="text-paper/50 text-sm mt-2">{{ $isPaused ? 'foco pausado' : 'foco em andamento' }}</p>
                    @if ($activeMode)
                        <p class="text-[11px] uppercase tracking-wide text-focus-glow/80 mt-1">
                            {{ ucfirst($activeMode) }} · {{ $plannedMinutes }} min
                        </p>
                    @endif
                </div>
            </div>

            <div class="mt-10 flex justify-center gap-3">
                @if ($isPaused)
                    <button wire:click="resume"
                            class="px-5 py-2.5 rounded-full bg-white/10 hover:bg-white/20 transition-all duration-200 hover:scale-105">
                        Retomar
                    </button>
                @else
                    <button wire:click="pause"
                            class="px-5 py-2.5 rounded-full bg-white/10 hover:bg-white/20 transition-all duration-200 hover:scale-105">
                        Pausar
                    </button>
                @endif
                <button @click="$dispatch('confirm-action', { message: 'Cancelar esse bloco de foco? O tempo já focado até agora ainda será contabilizado no dashboard.', action: 'cancel' })"
                        class="px-5 py-2.5 rounded-full bg-white/10 hover:bg-white/20 transition-all duration-200 hover:scale-105">
                    Cancelar
                </button>
            </div>
        </div>
    @elseif ($status === 'awaiting_reward')
        @php
            $selectedAnimeDetails = $trackedAnimes->firstWhere('id', $selectedAnimeId);
            $suggestedEpisode = $selectedAnimeDetails
                ? max(1, min(
                    (int) $selectedAnimeDetails->current_episode + 1,
                    $selectedAnimeDetails->total_episodes ?: PHP_INT_MAX
                ))
                : null;
            $currentEpisodeValue = (int) ($episodeNumber ?? $suggestedEpisode ?? 1);
            $maxEpisode = $selectedAnimeDetails?->total_episodes ?: null;
        @endphp
        <div wire:key="timer-awaiting-reward"
             class="fixed inset-0 z-40 flex items-center justify-center bg-black/70 backdrop-blur-md p-3 sm:p-6"
             x-transition.opacity>
            <div role="dialog"
                 aria-modal="true"
                 aria-labelledby="reward-title"
                 class="reward-modal-panel reward-modal-enter flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-3xl border border-reward-glow/30 shadow-2xl shadow-black/60">
                <div class="shrink-0 border-b border-white/10 px-5 pb-4 pt-4 sm:px-7 sm:pb-5 sm:pt-5">
                    <div class="flex items-start gap-4">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-reward-glow text-ink shadow-lg shadow-reward-glow/30 sm:h-14 sm:w-14" aria-hidden="true">
                            <svg class="h-6 w-6 sm:h-7 sm:w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.6L18.5 9.5l-4.7 1.9L12 16l-1.8-4.6L5.5 9.5l4.7-1.9L12 3Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18.5 15.5l.9 2.1 2.1.9-2.1.9-.9 2.1-.9-2.1-2.1-.9 2.1-.9.9-2.1Z" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-reward-glow/80">Recompensa desbloqueada</p>
                            <h2 id="reward-title" class="mt-0.5 font-display text-2xl font-bold leading-tight sm:text-3xl">Hora do anime!</h2>
                            <p class="mt-1 text-sm text-paper/60">Bloco concluído. Escolha o anime e confirme o episódio que vai assistir.</p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] font-medium sm:text-xs">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-reward-glow/25 bg-reward-glow/10 px-3 py-1 text-reward-glow">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" d="M12 7v5l3 2" />
                            </svg>
                            {{ $completedMode->label() }} · {{ $plannedMinutes }} min
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-paper/70">
                            +{{ $completedMode->sessionPoints() }} {{ $completedMode->sessionPoints() === 1 ? 'ponto' : 'pontos' }} pelo bloco
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-paper/70">
                            +1 ponto pelo episódio
                        </span>
                    </div>
                </div>

                @if ($trackedAnimes->isEmpty())
                    <div class="min-h-0 flex-1 overflow-y-auto px-5 py-8 text-center sm:px-7 sm:py-10">
                        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl border border-reward-glow/25 bg-reward-glow/10 text-reward-glow" aria-hidden="true">
                            <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                <rect x="3" y="5" width="18" height="14" rx="2.5" />
                                <path stroke-linecap="round" d="M7 5v14M17 5v14M3 9h4M3 15h4M17 9h4M17 15h4" />
                                <path d="m10.5 9.5 4 2.5-4 2.5v-5Z" fill="currentColor" stroke="none" />
                            </svg>
                        </span>
                        <h3 class="mt-4 font-display text-xl font-semibold">Nenhum anime disponível para recompensa</h3>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-paper/55">
                            Adicione um anime com status <span class="font-medium text-paper/80">Assistindo</span> ou
                            <span class="font-medium text-paper/80">Pretendo assistir</span> para vincular seu episódio.
                            Os pontos do bloco já estão garantidos.
                        </p>
                        <div class="mt-6 flex flex-col items-center justify-center gap-2.5 sm:flex-row">
                            <a href="/animes"
                               class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-reward-glow px-5 py-2.5 font-display text-sm font-semibold text-ink transition-all duration-200 hover:scale-105 hover:shadow-lg hover:shadow-reward-glow/30 sm:w-auto">
                                Adicionar anime
                                <span aria-hidden="true">→</span>
                            </a>
                            <button type="button" wire:click="skipReward"
                                    class="w-full rounded-full bg-white/10 px-5 py-2.5 text-sm transition-all duration-200 hover:bg-white/20 sm:w-auto">
                                Fechar sem vincular
                            </button>
                        </div>
                    </div>
                @else
                    <div class="reward-scroll min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-7 sm:py-5">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h3 class="text-xs font-semibold uppercase tracking-[0.18em] text-paper/50">Escolha o anime</h3>
                            <span class="rounded-full border border-white/10 bg-white/5 px-2.5 py-0.5 text-[11px] text-paper/50">
                                {{ $trackedAnimes->count() }} {{ $trackedAnimes->count() === 1 ? 'disponível' : 'disponíveis' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                            @foreach ($trackedAnimes as $anime)
                                @php
                                    $isSelected = (int) $selectedAnimeId === $anime->id;
                                    $current = (int) $anime->current_episode;
                                    $total = $anime->total_episodes;
                                    $nextEpisode = max(1, min($current + 1, $total ?: PHP_INT_MAX));
                                    $progress = $total && $total > 0 ? min(100, (int) round($current / $total * 100)) : 0;
                                @endphp
                                <button type="button"
                                        wire:key="reward-anime-{{ $anime->id }}"
                                        wire:click="selectAnime({{ $anime->id }})"
                                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                        class="group relative overflow-hidden rounded-2xl border-2 text-left transition-all duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-reward-glow focus-visible:ring-offset-2 focus-visible:ring-offset-reward-deep {{ $isSelected
                                            ? '-translate-y-0.5 border-reward-glow shadow-lg shadow-reward-glow/25'
                                            : 'border-white/10 hover:-translate-y-0.5 hover:border-reward-glow/50 hover:shadow-lg hover:shadow-black/40' }}">
                                    <div class="relative aspect-[2/3] w-full overflow-hidden bg-black/30">
                                        @if ($anime->image_url)
                                            <img src="{{ $anime->image_url }}"
                                                 alt="{{ $anime->title }}"
                                                 loading="lazy"
                                                 class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.04]">
                                        @else
                                            <div class="flex h-full w-full flex-col items-center justify-center gap-2 text-paper/25">
                                                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                                    <rect x="3" y="5" width="18" height="14" rx="2" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m10 9 5 3-5 3V9Z" fill="currentColor" stroke="none" />
                                                </svg>
                                                <span class="text-[10px]">Sem capa</span>
                                            </div>
                                        @endif
                                        <div class="reward-poster-overlay pointer-events-none absolute inset-0" aria-hidden="true"></div>

                                        <span class="absolute left-2 top-2 rounded-full px-2 py-0.5 text-[10px] font-semibold backdrop-blur-sm {{ $anime->status === 'watching' ? 'bg-reward-glow/90 text-ink' : 'bg-black/55 text-paper/80' }}">
                                            {{ $anime->status === 'watching' ? 'Assistindo' : 'Na fila' }}
                                        </span>
                                        <span aria-hidden="true"
                                              class="absolute right-2 top-2 flex h-6 w-6 items-center justify-center rounded-full bg-reward-glow text-xs font-bold text-ink shadow-lg transition-all duration-200 {{ $isSelected ? 'scale-100 opacity-100' : 'scale-50 opacity-0' }}">
                                            ✓
                                        </span>

                                        <div class="absolute inset-x-0 bottom-0 p-2.5 sm:p-3">
                                            <p class="line-clamp-2 font-display text-xs font-semibold leading-snug text-paper sm:text-sm">{{ $anime->title }}</p>
                                            <div class="mt-1.5 flex items-center justify-between gap-2 text-[10px] text-paper/70 sm:text-[11px]">
                                                <span class="truncate">Ep. {{ $current }}/{{ $total ?? '?' }}</span>
                                                <span class="shrink-0 font-semibold text-reward-glow">próximo: {{ $nextEpisode }}</span>
                                            </div>
                                            <svg class="mt-1.5 h-1 w-full" viewBox="0 0 100 4" preserveAspectRatio="none" aria-hidden="true">
                                                <rect width="100" height="4" rx="2" class="fill-white/20" />
                                                <rect width="{{ $progress }}" height="4" rx="2" class="fill-reward-glow" />
                                            </svg>
                                        </div>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="shrink-0 border-t border-white/10 bg-black/30 px-4 py-4 sm:px-7 sm:py-4">
                        @if ($selectedAnimeDetails)
                            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                                <div class="flex min-w-0 items-center gap-3.5">
                                    @if ($selectedAnimeDetails->image_url)
                                        <img src="{{ $selectedAnimeDetails->image_url }}"
                                             alt=""
                                             class="h-16 w-12 shrink-0 rounded-lg object-cover ring-1 ring-reward-glow/40 sm:h-20 sm:w-14">
                                    @else
                                        <div class="flex h-16 w-12 shrink-0 items-center justify-center rounded-lg border border-white/10 bg-white/5 text-paper/30 sm:h-20 sm:w-14" aria-hidden="true">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <rect x="3" y="5" width="18" height="14" rx="2" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m10 9 5 3-5 3V9Z" fill="currentColor" stroke="none" />
                                            </svg>
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-reward-glow/80">Episódio assistido</p>
                                        <p class="mt-0.5 truncate font-display text-base font-semibold sm:text-lg">{{ $selectedAnimeDetails->title }}</p>
                                        <p class="mt-0.5 text-xs text-paper/50">
                                            @if ($maxEpisode)
                                                Ep. {{ $currentEpisodeValue }} de {{ $maxEpisode }}
                                            @else
                                                Ep. {{ $currentEpisodeValue }}
                                            @endif
                                            @if ($suggestedEpisode)
                                                · sugerido: ep. {{ $suggestedEpisode }}
                                            @endif
                                        </p>
                                        @if ($currentEpisodeValue !== $suggestedEpisode)
                                            <button type="button" wire:click="useSuggestedEpisode"
                                                    class="mt-1 text-[11px] font-semibold text-reward-glow hover:underline">
                                                Usar episódio sugerido ({{ $suggestedEpisode }})
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap">
                                    <div class="flex items-center gap-0.5 rounded-full border border-white/10 bg-white/5 p-1" role="group" aria-label="Ajustar episódio">
                                        <button type="button" wire:click="adjustEpisode(-1)" aria-label="Diminuir episódio"
                                                @disabled($currentEpisodeValue <= 1)
                                                class="flex h-9 w-9 items-center justify-center rounded-full text-lg leading-none transition-colors hover:bg-white/10 disabled:cursor-not-allowed disabled:opacity-30">−</button>
                                        <input type="number"
                                               inputmode="numeric"
                                               wire:model="episodeNumber"
                                               min="1"
                                               @if ($maxEpisode) max="{{ $maxEpisode }}" @endif
                                               aria-label="Número do episódio assistido"
                                               class="reward-episode-input w-14 border-0 bg-transparent p-0 text-center font-timer text-lg font-bold text-paper focus:outline-none focus:ring-0">
                                        <button type="button" wire:click="adjustEpisode(1)" aria-label="Aumentar episódio"
                                                @disabled($maxEpisode && $currentEpisodeValue >= $maxEpisode)
                                                class="flex h-9 w-9 items-center justify-center rounded-full text-lg leading-none transition-colors hover:bg-white/10 disabled:cursor-not-allowed disabled:opacity-30">+</button>
                                    </div>
                                    <button type="button"
                                            wire:click="registerEpisode"
                                            wire:loading.attr="disabled"
                                            wire:target="registerEpisode"
                                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-reward-glow px-5 py-3 font-display text-sm font-semibold text-ink transition-all duration-200 hover:scale-[1.02] hover:shadow-lg hover:shadow-reward-glow/30 disabled:cursor-wait disabled:opacity-60 sm:flex-none">
                                        <svg wire:loading wire:target="registerEpisode" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity="0.25" />
                                            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                        </svg>
                                        Registrar episódio {{ $currentEpisodeValue }}
                                    </button>
                                </div>
                            </div>
                        @else
                            <p class="py-2 text-center text-sm text-paper/60">Selecione um anime acima para registrar o episódio.</p>
                        @endif

                        @if ($errors->has('selectedAnimeId') || $errors->has('episodeNumber'))
                            <div class="mt-3 flex items-start gap-2 rounded-xl border border-rose-400/30 bg-rose-500/10 px-3 py-2 text-xs text-rose-200" role="alert">
                                <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" />
                                    <path stroke-linecap="round" d="M12 8v5M12 16h.01" />
                                </svg>
                                <span>{{ $errors->first('selectedAnimeId') ?: $errors->first('episodeNumber') }}</span>
                            </div>
                        @endif

                        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <button type="button"
                                    @click="$dispatch('confirm-action', { message: 'Pular a recompensa? Os pontos do bloco continuam contando, mas esta sessão não poderá ser vinculada a um episódio depois.', action: 'skipReward' })"
                                    class="text-paper/50 underline-offset-2 transition-colors hover:text-paper hover:underline">
                                Pular recompensa
                            </button>
                            <p class="text-paper/40">O episódio registrado soma +1 ponto no ranking.</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

</div>