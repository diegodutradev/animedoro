<div class="mb-8 rounded-2xl border border-focus-glow/20 bg-focus-deep/25 p-4 sm:p-5">
    <div class="mb-3 flex items-end justify-between gap-3">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-focus-glow/80">Adicionar à biblioteca</p>
            <label for="anime-search-query" class="mt-0.5 block font-display text-lg font-semibold">Buscar anime</label>
        </div>
        <span class="hidden shrink-0 rounded-full border border-white/10 bg-white/5 px-2.5 py-1 text-[11px] text-paper/45 sm:inline">AniList</span>
    </div>

    <div class="relative">
        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-paper/35" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7" />
            <path stroke-linecap="round" d="m20 20-3.5-3.5" />
        </svg>
        <input
            id="anime-search-query"
            type="search"
            wire:model.live.debounce.700ms="query"
            placeholder="Digite pelo menos 3 letras..."
            autocomplete="off"
            class="w-full rounded-xl border border-white/10 bg-black/25 py-2.5 pl-10 pr-4 text-paper placeholder:text-paper/30 transition-colors focus:border-focus-glow/60 focus:outline-none focus:ring-2 focus:ring-focus-glow/15 [color-scheme:dark]"
        >
    </div>

    <div wire:loading wire:target="query" class="mt-2 flex items-center gap-2 text-xs text-focus-glow/80">
        <svg class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity="0.25" />
            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
        </svg>
        Buscando...
    </div>

    @if (count($results) > 0)
        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($results as $anime)
                <div wire:key="search-result-{{ $anime['mal_id'] }}"
                     class="group flex gap-3 rounded-xl border border-white/10 bg-white/[0.04] p-3 transition-all duration-200 hover:-translate-y-0.5 hover:border-reward-glow/40 hover:bg-white/[0.07]">
                    @if ($anime['image_url'])
                        <img src="{{ $anime['image_url'] }}" alt="{{ $anime['title'] }}" class="h-24 w-16 shrink-0 rounded-lg object-cover shadow-md shadow-black/30">
                    @else
                        <div class="flex h-24 w-16 shrink-0 items-center justify-center rounded-lg border border-white/10 bg-black/20 text-paper/25" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <rect x="3" y="5" width="18" height="14" rx="2" />
                                <path d="m10 9 5 3-5 3V9Z" fill="currentColor" stroke="none" />
                            </svg>
                        </div>
                    @endif
                    <div class="flex min-w-0 flex-1 flex-col justify-between">
                        <div>
                            <p class="line-clamp-2 text-sm font-semibold leading-snug">{{ $anime['title'] }}</p>
                            <p class="mt-1 text-xs text-paper/50">{{ $anime['total_episodes'] ?? '?' }} episódios</p>
                        </div>

                        @if ($anime['already_added'])
                            <span class="mt-2 inline-flex w-fit items-center gap-1 rounded-full border border-white/10 bg-white/10 px-3 py-1.5 text-xs text-paper/50">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                                </svg>
                                Já adicionado
                            </span>
                        @else
                            <button type="button" wire:click="save({{ $anime['mal_id'] }})"
                                    class="mt-2 w-fit rounded-full bg-reward-glow px-3.5 py-1.5 font-display text-xs font-semibold text-ink transition-all duration-200 hover:scale-105 hover:shadow-lg hover:shadow-reward-glow/30">
                                Adicionar
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @elseif (mb_strlen(trim($query)) >= 3)
        <p class="mt-4 text-sm text-paper/40">Nenhum resultado encontrado.</p>
    @endif
</div>
