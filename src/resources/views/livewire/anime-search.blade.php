<div class="mb-10">
    <label class="block text-sm text-paper/60 mb-1.5">Buscar anime</label>
    <input
        type="text"
        wire:model.live.debounce.700ms="query"
        placeholder="Digite pelo menos 3 letras..."
        class="w-full rounded-xl bg-white/5 border border-white/10 text-paper placeholder:text-paper/30 px-4 py-2.5
               focus:border-focus-glow/50 focus:ring-focus-glow/20 transition-colors"
    >

    <div wire:loading wire:target="query" class="text-sm text-paper/40 mt-2">Buscando...</div>

    @if (count($results) > 0)
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach ($results as $anime)
                <div class="flex gap-3 bg-white/5 border border-white/10 rounded-xl p-3
                            transition-all duration-200 hover:bg-white/10 hover:border-white/20 hover:-translate-y-0.5">
                    @if ($anime['image_url'])
                        <img src="{{ $anime['image_url'] }}" alt="{{ $anime['title'] }}" class="w-16 h-24 object-cover rounded-lg shrink-0">
                    @endif
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold truncate">{{ $anime['title'] }}</p>
                        <p class="text-sm text-paper/50">{{ $anime['total_episodes'] ?? '?' }} episódios</p>

                        @if ($anime['already_added'])
                            <span class="mt-2 inline-block text-sm px-3 py-1.5 rounded-full bg-white/10 text-paper/40">
                                Já adicionado
                            </span>
                        @else
                            <button wire:click="save({{ $anime['mal_id'] }})"
                                    class="mt-2 text-sm px-3 py-1.5 rounded-full bg-reward-glow text-ink font-semibold
                                           transition-all duration-200 hover:scale-105 hover:shadow-lg hover:shadow-reward-glow/30">
                                Adicionar
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @elseif (mb_strlen(trim($query)) >= 3)
        <p class="text-paper/40 mt-4">Nenhum resultado encontrado.</p>
    @endif
</div>