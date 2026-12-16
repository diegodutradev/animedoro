<div>
    <h2 class="font-display text-2xl font-bold mb-8">Minhas métricas</h2>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-focus-deep/40 border border-focus-glow/20 rounded-2xl p-6 text-center
                    transition-all duration-200 hover:border-focus-glow/40 hover:-translate-y-0.5">
            <p class="font-timer text-4xl font-bold text-focus-glow">{{ intdiv($totalFocusMinutes, 60) }}<span class="text-xl">h</span>{{ str_pad($totalFocusMinutes % 60, 2, '0', STR_PAD_LEFT) }}</p>
            <p class="text-xs text-paper/50 mt-2 uppercase tracking-wide">tempo focado</p>
        </div>
        <div class="bg-white/5 border border-white/10 rounded-2xl p-6 text-center
                    transition-all duration-200 hover:border-white/20 hover:-translate-y-0.5">
            <p class="font-timer text-3xl font-bold">{{ $totalEpisodesWatched }}</p>
            <p class="text-xs text-paper/50 mt-2 uppercase tracking-wide">episódios assistidos</p>
        </div>
        <div class="bg-white/5 border border-white/10 rounded-2xl p-6 text-center
                    transition-all duration-200 hover:border-white/20 hover:-translate-y-0.5">
            <p class="font-timer text-3xl font-bold">{{ $completedAnimesCount }}</p>
            <p class="text-xs text-paper/50 mt-2 uppercase tracking-wide">animes concluídos</p>
        </div>
    </div>

    <div class="flex items-center gap-4 mb-10 bg-white/5 border border-white/10 rounded-2xl p-5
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
            <p class="text-xs text-paper/50">taxa de conclusão — {{ $totalSessions }} {{ $totalSessions === 1 ? 'sessão' : 'sessões' }} no total</p>
        </div>
    </div>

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