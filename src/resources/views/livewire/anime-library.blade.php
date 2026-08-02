<div>
    <x-confirm-modal />

    <h2 class="font-display text-lg font-semibold mb-4">Meus animes</h2>

    @if ($animes->isEmpty())
        <p class="text-paper/40">Nenhum anime salvo ainda. Busque um acima pra começar.</p>
    @else
        <div class="space-y-3">
            @foreach ($animes as $anime)
                <div class="flex gap-3 bg-white/5 border border-white/10 rounded-xl p-3 items-center
                            transition-all duration-200 hover:bg-white/10 hover:border-white/20 hover:-translate-y-0.5">
                    @if ($anime->image_url)
                        <img src="{{ $anime->image_url }}" alt="{{ $anime->title }}" class="w-12 h-16 object-cover rounded-lg shrink-0">
                    @endif
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold truncate">{{ $anime->title }}</p>
                        <div class="flex items-center gap-1 text-sm text-paper/50">
                            <span>Ep.</span>
                            <input type="number" min="0"
                                   wire:key="episode-input-{{ $anime->id }}-{{ $anime->current_episode }}"
                                   @if ($anime->total_episodes) max="{{ $anime->total_episodes }}" @endif
                                   value="{{ $anime->current_episode }}"
                                   wire:change="updateEpisode({{ $anime->id }}, $event.target.value)"
                                   class="w-14 rounded bg-black/20 border border-white/10 text-paper text-center px-1 py-0.5 focus:border-focus-glow/50 transition-colors">
                            <span>/ {{ $anime->total_episodes ?? '?' }}</span>
                        </div>
                    </div>

                    @if ($anime->total_episodes)
                        @php $pct = min(1, $anime->current_episode / $anime->total_episodes); @endphp
                        <svg class="w-10 h-10 -rotate-90 shrink-0" viewBox="0 0 40 40">
                            <circle cx="20" cy="20" r="16" stroke-width="4" fill="none" class="stroke-white/10" />
                            <circle cx="20" cy="20" r="16" stroke-width="4" fill="none" stroke-linecap="round"
                                    class="stroke-focus-glow"
                                    stroke-dasharray="100.53"
                                    stroke-dashoffset="{{ 100.53 * (1 - $pct) }}" />
                        </svg>
                    @endif

                    <select wire:change="updateStatus({{ $anime->id }}, $event.target.value)"
                            class="text-sm rounded-lg bg-black/20 border border-white/10 text-paper shrink-0 px-3 py-2 focus:border-focus-glow/50 transition-colors">
                        <option value="watching" @selected($anime->status === 'watching')>Assistindo</option>
                        <option value="plan_to_watch" @selected($anime->status === 'plan_to_watch')>Pretendo assistir</option>
                        <option value="completed" @selected($anime->status === 'completed')>Concluído</option>
                        <option value="dropped" @selected($anime->status === 'dropped')>Abandonado</option>
                    </select>

                    <button
                        @click="$dispatch('confirm-action', {
                            message: @js('Remover "' . $anime->title . '" da sua lista? O histórico de foco e os episódios já assistidos continuam contabilizados no dashboard — se adicionar de novo, o progresso volta de onde parou.'),
                            action: 'remove',
                            args: [{{ $anime->id }}]
                        })"
                        class="shrink-0 p-2 rounded-full text-paper/30 hover:text-rose-300 hover:bg-white/5 transition-colors"
                        title="Remover">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            @endforeach
        </div>
    @endif
</div>