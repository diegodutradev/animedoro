<div>
    @if ($status === 'idle')
        <div class="text-center py-16">
            <p class="text-zinc-400 mb-6">Pronto pra um bloco de foco de {{ $plannedMinutes }} minutos?</p>
            <button wire:click="start" class="px-6 py-3 rounded-lg bg-rose-600 hover:bg-rose-500 font-semibold transition">
                Iniciar foco
            </button>
        </div>
    @elseif ($status === 'in_progress')
        <div x-data="animedoroTimer('{{ $startedAt }}', {{ $plannedMinutes }})" x-init="tick()" class="text-center py-16">
            <p class="text-6xl font-mono font-bold tabular-nums" x-text="display"></p>
            <p class="text-zinc-400 mt-2">foco em andamento</p>

            <div class="mt-8 flex justify-center gap-3">
                <button @click="paused ? resume() : pause()" class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 transition" x-text="paused ? 'Retomar' : 'Pausar'"></button>
                <button wire:click="cancel" class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 transition">Cancelar</button>
            </div>
        </div>
    @elseif ($status === 'awaiting_reward')
        <div class="text-center py-16">
            <p class="text-3xl font-bold mb-2">🎉 Hora do anime!</p>
            <p class="text-zinc-400 mb-8">Qual episódio você vai assistir?</p>

            @if ($trackedAnimes->isEmpty())
                <p class="text-zinc-500 mb-6">Você ainda não tem nenhum anime "Em Acompanhamento". Adicione um na biblioteca antes de vincular o episódio.</p>
                <button wire:click="skipReward" class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 transition">Fechar sessão sem vincular</button>
            @else
                <div class="max-w-xs mx-auto text-left space-y-4">
                    <div>
                        <label class="block text-sm text-zinc-400 mb-1">Anime</label>
                        <select wire:model="selectedAnimeId" class="w-full rounded-lg bg-zinc-900 border-zinc-700 text-zinc-100">
                            <option value="">Selecione...</option>
                            @foreach ($trackedAnimes as $anime)
                                <option value="{{ $anime->id }}">{{ $anime->title }} (ep. {{ $anime->current_episode }}/{{ $anime->total_episodes ?? '?' }})</option>
                            @endforeach
                        </select>
                        @error('selectedAnimeId') <span class="text-rose-400 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm text-zinc-400 mb-1">Episódio assistido</label>
                        <input type="number" min="1" wire:model="episodeNumber" class="w-full rounded-lg bg-zinc-900 border-zinc-700 text-zinc-100">
                        @error('episodeNumber') <span class="text-rose-400 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button wire:click="registerEpisode" class="flex-1 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-500 font-semibold transition">Registrar</button>
                        <button wire:click="skipReward" class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 transition">Pular</button>
                    </div>
                </div>
            @endif
        </div>
    @endif

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('animedoroTimer', (startedAt, plannedMinutes) => ({
                endsAt: new Date(startedAt).getTime() + plannedMinutes * 60 * 1000,
                remaining: 0,
                paused: false,
                pausedRemaining: null,
                intervalId: null,
                display: '--:--',

                tick() {
                    this.updateDisplay();
                    this.intervalId = setInterval(() => {
                        if (!this.paused) this.updateDisplay();
                    }, 1000);
                },

                updateDisplay() {
                    this.remaining = Math.max(0, Math.round((this.endsAt - Date.now()) / 1000));
                    const m = Math.floor(this.remaining / 60).toString().padStart(2, '0');
                    const s = (this.remaining % 60).toString().padStart(2, '0');
                    this.display = `${m}:${s}`;

                    if (this.remaining <= 0) {
                        clearInterval(this.intervalId);
                        this.$wire.complete();
                    }
                },

                pause() {
                    this.paused = true;
                    this.pausedRemaining = this.remaining;
                },

                resume() {
                    this.paused = false;
                    this.endsAt = Date.now() + this.pausedRemaining * 1000;
                    this.updateDisplay();
                },
            }));
        });
    </script>
</div>