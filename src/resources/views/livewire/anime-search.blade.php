<div class="mb-10">
    <label class="block text-sm text-zinc-400 mb-1">Buscar anime</label>
    <input
        type="text"
        wire:model.live.debounce.500ms="query"
        placeholder="Digite pelo menos 3 letras..."
        class="w-full rounded-lg bg-zinc-900 border-zinc-700 text-zinc-100"
    >

    <div wire:loading wire:target="query" class="text-sm text-zinc-500 mt-2">Buscando...</div>

    @if (count($results) > 0)
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach ($results as $anime)
                <div class="flex gap-3 bg-zinc-900 rounded-lg p-3">
                    @if ($anime['image_url'])
                        <img src="{{ $anime['image_url'] }}" alt="{{ $anime['title'] }}" class="w-16 h-24 object-cover rounded">
                    @endif
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold truncate">{{ $anime['title'] }}</p>
                        <p class="text-sm text-zinc-500">{{ $anime['total_episodes'] ?? '?' }} episódios</p>
                        <button wire:click="save({{ $anime['mal_id'] }})" class="mt-2 text-sm px-3 py-1 rounded bg-rose-600 hover:bg-rose-500 transition">
                            Adicionar
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @elseif (mb_strlen(trim($query)) >= 3)
        <p class="text-zinc-500 mt-4">Nenhum resultado encontrado.</p>
    @endif
</div>