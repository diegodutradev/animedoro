<div>
    @if ($status === 'idle')
        <div wire:key="timer-idle" class="text-center py-16">
            <p class="text-zinc-400 mb-6">Pronto pra um bloco de foco de {{ $plannedMinutes }} minutos?</p>
            <button wire:click="start" class="px-6 py-3 rounded-lg bg-rose-600 hover:bg-rose-500 font-semibold transition">
                Iniciar foco
            </button>
        </div>
        <script>document.title = 'Animedoro';</script>
    @elseif ($status === 'in_progress')
        <div wire:key="timer-in-progress-{{ $isPaused ? 'paused' : 'running' }}"
             x-data="animedoroTimer('{{ $startedAt }}', {{ $plannedMinutes }}, {{ $totalPausedSeconds }}, {{ $isPaused ? 'true' : 'false' }}, {{ $pausedAt ? "'{$pausedAt}'" : 'null' }})"
             class="text-center py-16">
            <p class="text-6xl font-mono font-bold tabular-nums" x-text="display"></p>
            <p class="text-zinc-400 mt-2">{{ $isPaused ? 'foco pausado' : 'foco em andamento' }}</p>

            <div class="mt-8 flex justify-center gap-3">
                @if ($isPaused)
                    <button wire:click="resume" class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 transition">Retomar</button>
                @else
                    <button wire:click="pause" class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 transition">Pausar</button>
                @endif
                <button wire:click="cancel" class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 transition">Cancelar</button>
            </div>
        </div>
    @elseif ($status === 'awaiting_reward')
        <div wire:key="timer-awaiting-reward" class="text-center py-16">
            <p class="text-3xl font-bold mb-2">🎉 Hora do anime!</p>
            <p class="text-zinc-400 mb-8">Qual episódio você vai assistir?</p>

            @if ($trackedAnimes->isEmpty())
                <p class="text-zinc-500 mb-6">Você ainda não tem nenhum anime "Em Acompanhamento". Adicione um na biblioteca antes de vincular o episódio.</p>
                <button wire:click="skipReward" class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 transition">Fechar sessão sem vincular</button>
            @else
                <div class="max-w-xs mx-auto text-left space-y-4">
                    <div>
                        <label class="block text-sm text-zinc-400 mb-1">Anime</label>
                        <select wire:model.live="selectedAnimeId" class="w-full rounded-lg bg-zinc-900 border-zinc-700 text-zinc-100">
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
                        <p class="text-xs text-zinc-500 mt-1">Sugerido com base no seu progresso — ajuste se precisar.</p>
                        @error('episodeNumber') <span class="text-rose-400 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button wire:click="registerEpisode" class="flex-1 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-500 font-semibold transition">Registrar</button>
                        <button wire:click="skipReward" class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 transition">Pular</button>
                    </div>
                </div>
            @endif
        </div>
        <script>document.title = 'Animedoro';</script>
    @endif

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('animedoroTimer', (startedAt, plannedMinutes, totalPausedSeconds, isPaused, pausedAt) => ({
                endsAt: new Date(startedAt).getTime() + (plannedMinutes * 60 + totalPausedSeconds) * 1000,
                isPaused: isPaused,
                remaining: 0,
                intervalId: null,
                display: '--:--',

                init() {
                    if (this.isPaused && pausedAt) {
                        // Congela o cálculo no instante em que a pausa começou — não em "agora",
                        // pra não "perder tempo" a cada refresh enquanto está pausado.
                        this.remaining = Math.max(0, Math.round((this.endsAt - new Date(pausedAt).getTime()) / 1000));
                        this.render();
                        return;
                    }

                    this.updateDisplay();
                    this.intervalId = setInterval(() => this.updateDisplay(), 1000);

                    // Sem isso, trocar de estado (pausar/retomar/cancelar) deixa esse
                    // interval "zumbi" rodando pra sempre em segundo plano.
                    this.$cleanup(() => clearInterval(this.intervalId));
                },

                updateDisplay() {
                    this.remaining = Math.max(0, Math.round((this.endsAt - Date.now()) / 1000));
                    this.render();

                    if (this.remaining <= 0) {
                        clearInterval(this.intervalId);
                        this.playCompletionSound();
                        this.$wire.complete();
                    }
                },

                render() {
                    const m = Math.floor(this.remaining / 60).toString().padStart(2, '0');
                    const s = (this.remaining % 60).toString().padStart(2, '0');
                    this.display = `${m}:${s}`;
                    document.title = this.isPaused ? `⏸ ${this.display} · Animedoro` : `${this.display} · Animedoro`;
                },

                playCompletionSound() {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    [0, 0.3].forEach((delay) => {
                        const oscillator = ctx.createOscillator();
                        const gain = ctx.createGain();
                        oscillator.connect(gain);
                        gain.connect(ctx.destination);
                        oscillator.frequency.value = 880;
                        gain.gain.setValueAtTime(0.2, ctx.currentTime + delay);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + delay + 0.4);
                        oscillator.start(ctx.currentTime + delay);
                        oscillator.stop(ctx.currentTime + delay + 0.4);
                    });
                },
            }));
        });
    </script>
</div>