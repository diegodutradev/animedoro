<div x-data="{ selectedAnime: null }">
    <x-confirm-modal />

    <div x-show="selectedAnime" x-cloak
        class="fixed inset-0 z-40 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4"
        x-transition.opacity>
        <div @click.outside="selectedAnime = null" x-transition
            class="bg-ink border border-white/10 rounded-2xl max-w-md w-full max-h-[85vh] overflow-y-auto">
            <template x-if="selectedAnime">
                <div class="p-6">
                    <div class="flex gap-4 mb-5">
                        <img :src="selectedAnime.image_url" x-show="selectedAnime.image_url"
                            class="w-20 sm:w-24 h-auto rounded-lg shrink-0">
                        <div class="min-w-0 flex items-center">
                            <p class="font-display text-lg font-bold leading-snug" x-text="selectedAnime.title"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 mb-5">
                        <div x-show="selectedAnime.studio" class="bg-white/5 rounded-lg px-3 py-2">
                            <p class="text-[10px] uppercase tracking-wider text-focus-glow/70 font-semibold mb-0.5">Estúdio</p>
                            <p class="text-sm font-semibold text-paper truncate" x-text="selectedAnime.studio"></p>
                        </div>
                        <div x-show="selectedAnime.release_date" class="bg-white/5 rounded-lg px-3 py-2">
                            <p class="text-[10px] uppercase tracking-wider text-focus-glow/70 font-semibold mb-0.5">Lançamento</p>
                            <p class="text-sm font-semibold text-paper" x-text="selectedAnime.release_date"></p>
                        </div>
                        <div class="bg-white/5 rounded-lg px-3 py-2">
                            <p class="text-[10px] uppercase tracking-wider text-focus-glow/70 font-semibold mb-0.5">Episódios</p>
                            <p class="text-sm font-semibold text-paper" x-text="selectedAnime.total_episodes ?? '?'"></p>
                        </div>
                        <div x-show="selectedAnime.score" class="bg-white/5 rounded-lg px-3 py-2">
                            <p class="text-[10px] uppercase tracking-wider text-focus-glow/70 font-semibold mb-0.5">Nota</p>
                            <p class="text-sm font-semibold text-paper" x-text="selectedAnime.score"></p>
                        </div>
                    </div>

                    <p class="text-sm text-paper/70 leading-relaxed" x-text="selectedAnime.synopsis || 'Sem sinopse disponível.'"></p>
                    <button @click="selectedAnime = null" class="mt-6 px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 transition-all duration-200 hover:scale-105">
                        Fechar
                    </button>
                </div>
            </template>
        </div>
    </div>

    <h2 class="font-display text-lg font-semibold mb-4">Meus animes</h2>

    <div class="flex flex-wrap gap-1 bg-white/5 border border-white/10 rounded-full p-1 text-sm mb-6 w-fit">
        <button wire:click="$set('statusFilter', '')" class="px-3 py-1.5 rounded-full transition-colors {{ $statusFilter === '' ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Todos</button>
        <button wire:click="$set('statusFilter', 'watching')" class="px-3 py-1.5 rounded-full transition-colors {{ $statusFilter === 'watching' ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Assistindo</button>
        <button wire:click="$set('statusFilter', 'completed')" class="px-3 py-1.5 rounded-full transition-colors {{ $statusFilter === 'completed' ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Concluído</button>
        <button wire:click="$set('statusFilter', 'plan_to_watch')" class="px-3 py-1.5 rounded-full transition-colors {{ $statusFilter === 'plan_to_watch' ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Pretendo assistir</button>
        <button wire:click="$set('statusFilter', 'dropped')" class="px-3 py-1.5 rounded-full transition-colors {{ $statusFilter === 'dropped' ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Abandonado</button>
    </div>

    @if ($animes->isEmpty())
        <p class="text-paper/40">Nenhum anime encontrado{{ $statusFilter ? ' com esse filtro' : ', busque um acima pra começar' }}.</p>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
            @foreach ($animes as $anime)
                <div class="bg-white/5 border border-white/10 rounded-xl overflow-hidden
                            transition-all duration-200 hover:bg-white/10 hover:border-white/20 hover:-translate-y-0.5">
                    <div class="cursor-pointer"
                         @click="selectedAnime = @js([
                            'title' => $anime->title,
                            'image_url' => $anime->image_url,
                            'total_episodes' => $anime->total_episodes,
                            'synopsis' => $anime->synopsis,
                            'studio' => $anime->studio,
                            'release_date' => $anime->release_date,
                            'score' => $anime->score,
                         ])">
                        @if ($anime->image_url)
                            <img src="{{ $anime->image_url }}" alt="{{ $anime->title }}" class="w-full h-auto block">
                        @else
                            <div class="w-full aspect-[2/3] bg-black/20 flex items-center justify-center text-paper/20 text-xs">Sem capa</div>
                        @endif
                        <p class="font-semibold text-sm truncate px-3 pt-2">{{ $anime->title }}</p>
                    </div>

                    <div class="px-3 pb-3 pt-1.5 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1 text-xs text-paper/50">
                                <span>Ep.</span>
                                <input type="number" min="0"
                                       wire:key="episode-input-{{ $anime->id }}-{{ $anime->current_episode }}"
                                       @if ($anime->total_episodes) max="{{ $anime->total_episodes }}" @endif
                                       value="{{ $anime->current_episode }}"
                                       wire:change="updateEpisode({{ $anime->id }}, $event.target.value)"
                                       class="w-10 rounded bg-black/20 border border-white/10 text-paper text-center px-1 py-0.5 focus:border-focus-glow/50 transition-colors text-xs">
                                <span>/ {{ $anime->total_episodes ?? '?' }}</span>
                            </div>

                            @if ($anime->total_episodes)
                                @php $pct = min(1, $anime->current_episode / $anime->total_episodes); @endphp
                                <svg class="w-7 h-7 -rotate-90 shrink-0" viewBox="0 0 40 40">
                                    <circle cx="20" cy="20" r="16" stroke-width="4" fill="none" class="stroke-white/10" />
                                    <circle cx="20" cy="20" r="16" stroke-width="4" fill="none" stroke-linecap="round"
                                            class="stroke-focus-glow"
                                            stroke-dasharray="100.53"
                                            stroke-dashoffset="{{ 100.53 * (1 - $pct) }}" />
                                </svg>
                            @endif
                        </div>

                        <select wire:change="updateStatus({{ $anime->id }}, $event.target.value)"
                                class="w-full text-xs rounded-lg bg-black/20 border border-white/10 text-paper px-2 py-1.5 focus:border-focus-glow/50 transition-colors [color-scheme:dark]">
                            <option value="watching" class="bg-ink text-paper" @selected($anime->status === 'watching')>Assistindo</option>
                            <option value="plan_to_watch" class="bg-ink text-paper" @selected($anime->status === 'plan_to_watch')>Pretendo assistir</option>
                            <option value="completed" class="bg-ink text-paper" @selected($anime->status === 'completed')>Concluído</option>
                            <option value="dropped" class="bg-ink text-paper" @selected($anime->status === 'dropped')>Abandonado</option>
                        </select>

                        <button
                            @click="$dispatch('confirm-action', {
                                message: @js('Remover "' . $anime->title . '" da sua lista? O histórico de foco e os episódios já assistidos continuam contabilizados no dashboard — se adicionar de novo, o progresso volta de onde parou.'),
                                action: 'remove',
                                args: [{{ $anime->id }}]
                            })"
                            class="w-full flex items-center justify-center gap-1.5 text-xs py-1.5 rounded-lg text-paper/40 hover:text-rose-300 hover:bg-white/5 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Remover
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($animes->hasPages())
            <div class="flex items-center justify-between mt-6 text-sm text-paper/50">
                <button wire:click="previousPage" @disabled($animes->onFirstPage())
                        class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 disabled:opacity-30 disabled:cursor-not-allowed transition-all duration-200">
                    ‹ Anterior
                </button>
                <span>Página {{ $animes->currentPage() }} de {{ $animes->lastPage() }}</span>
                <button wire:click="nextPage" @disabled(! $animes->hasMorePages())
                        class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 disabled:opacity-30 disabled:cursor-not-allowed transition-all duration-200">
                    Próxima ›
                </button>
            </div>
        @endif
    @endif
</div>