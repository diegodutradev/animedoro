<div>
    <h2 class="text-lg font-semibold mb-4">Meus animes</h2>

    @if ($animes->isEmpty())
        <p class="text-zinc-500">Nenhum anime salvo ainda. Busque um acima pra começar.</p>
    @else
        <div class="space-y-3">
            @foreach ($animes as $anime)
                <div class="flex gap-3 bg-zinc-900 rounded-lg p-3 items-center">
                    @if ($anime->image_url)
                        <img src="{{ $anime->image_url }}" alt="{{ $anime->title }}" class="w-12 h-16 object-cover rounded">
                    @endif
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold truncate">{{ $anime->title }}</p>
                        <p class="text-sm text-zinc-500">Ep. {{ $anime->current_episode }} / {{ $anime->total_episodes ?? '?' }}</p>
                    </div>
                    <select wire:change="updateStatus({{ $anime->id }}, $event.target.value)" class="text-sm rounded-lg bg-black/20 border border-white/10 text-paper shrink-0 px-3 py-2 focus:border-focus-glow/50 transition-colors">
                        <option value="watching" @selected($anime->status === 'watching')>Assistindo</option>
                        <option value="plan_to_watch" @selected($anime->status === 'plan_to_watch')>Pretendo assistir</option>
                        <option value="completed" @selected($anime->status === 'completed')>Concluído</option>
                        <option value="dropped" @selected($anime->status === 'dropped')>Abandonado</option>
                    </select>
                </div>
            @endforeach
        </div>
    @endif
</div>