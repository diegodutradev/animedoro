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

            <p class="text-paper/50 mt-8 mb-6 max-w-xs mx-auto px-4">
                {{ $plannedMinutes }} minutos de foco — no final, um episódio de anime te espera.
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
                        <span class="w-2.5 h-2.5 rounded-full" style="background:#8B7FFF"></span> Yūgen
                    </button>
                    <button @click="applyTheme('sakura'); themeOpen = false" class="px-3 py-1.5 rounded-lg text-xs bg-white/5 hover:bg-white/10 transition-colors flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full" style="background:#E8A0C4"></span> Sakura
                    </button>
                    <button @click="applyTheme('ronin'); themeOpen = false" class="px-3 py-1.5 rounded-lg text-xs bg-white/5 hover:bg-white/10 transition-colors flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full" style="background:#FF4757"></span> Ronin
                    </button>
                    <button @click="applyTheme('aurora'); themeOpen = false" class="px-3 py-1.5 rounded-lg text-xs bg-white/5 hover:bg-white/10 transition-colors flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full" style="background:#4FD1E8"></span> Aurora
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
                            class="{{ $isPaused ? 'stroke-white/30' : 'stroke-focus-glow' }}"
                            stroke-dasharray="565.48"
                            x-bind:stroke-dashoffset="565.48 * (1 - progress)"
                            style="transition: stroke-dashoffset 1s linear, stroke 500ms ease;" />
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <p class="font-timer text-4xl sm:text-5xl font-bold tabular-nums" x-text="display"></p>
                    <p class="text-paper/50 text-sm mt-2">{{ $isPaused ? 'foco pausado' : 'foco em andamento' }}</p>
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
        <div wire:key="timer-awaiting-reward"
             class="fixed inset-0 z-40 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
             x-transition.opacity>
            <div x-transition class="bg-reward-deep border border-reward-glow/30 rounded-2xl p-6 sm:p-8 max-w-sm w-full text-center shadow-2xl max-h-[85vh] overflow-y-auto">
                <p class="font-display text-2xl sm:text-3xl font-bold mb-2">🎉 Hora do anime!</p>
                <p class="text-paper/60 mb-8">Qual episódio você vai assistir?</p>

                @if ($trackedAnimes->isEmpty())
                    <p class="text-paper/50 mb-6">Você ainda não tem nenhum anime "Em Acompanhamento". Adicione um na biblioteca antes de vincular o episódio.</p>
                    <button wire:click="skipReward" class="px-5 py-2.5 rounded-full bg-white/10 hover:bg-white/20 transition-all duration-200 hover:scale-105">Fechar sessão sem vincular</button>
                @else
                    <div class="text-left space-y-4">
                        <div>
                            <label class="block text-sm text-paper/60 mb-1.5">Anime</label>
                            <select wire:model.live="selectedAnimeId" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5
                                           focus:border-reward-glow/50 transition-colors [color-scheme:dark]">
                                <option value="" class="bg-ink text-paper">Selecione...</option>
                                @foreach ($trackedAnimes as $anime)
                                    <option value="{{ $anime->id }}" class="bg-ink text-paper">{{ $anime->title }} (ep. {{ $anime->current_episode }}/{{ $anime->total_episodes ?? '?' }})</option>
                                @endforeach
                            </select>
                            @error('selectedAnimeId') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
                        </div>

                        @php $selectedAnimeDetails = $trackedAnimes->firstWhere('id', $selectedAnimeId); @endphp
                        <div>
                            <label class="block text-sm text-paper/60 mb-1.5">Episódio assistido</label>
                            @if ($selectedAnimeDetails && $selectedAnimeDetails->total_episodes)
                                <select wire:model="episodeNumber" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5
                                            focus:border-reward-glow/50 transition-colors [color-scheme:dark]">
                                    @for ($i = 1; $i <= $selectedAnimeDetails->total_episodes; $i++)
                                        <option value="{{ $i }}" class="bg-ink text-paper">{{ $i }}</option>
                                    @endfor
                                </select>
                            @else
                                <input type="number" min="1" wire:model="episodeNumber" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5
                                            focus:border-reward-glow/50 transition-colors">
                            @endif
                            <p class="text-xs text-paper/40 mt-1">Sugerido com base no seu progresso — ajuste se precisar.</p>
                            @error('episodeNumber') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex gap-3 pt-2">
                            <button wire:click="registerEpisode"
                                    class="flex-1 px-4 py-2.5 rounded-full bg-reward-glow text-ink font-display font-semibold transition-all duration-200 hover:scale-105 hover:shadow-lg hover:shadow-reward-glow/30">
                                Registrar
                            </button>
                            <button wire:click="skipReward" class="px-4 py-2.5 rounded-full bg-white/10 hover:bg-white/20 transition-all duration-200 hover:scale-105">Pular</button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('animedoroTimer', () => ({
                isPaused: false,
                remaining: 0,
                totalDuration: 0,
                endsAt: null,
                intervalId: null,
                display: '--:--',

                get progress() {
                    if (!this.totalDuration) return 0;
                    return Math.min(1, Math.max(0, 1 - (this.remaining / this.totalDuration)));
                },

                init() {
                    this.recalculate();
                    this.$wire.$watch('status', () => this.recalculate());
                    this.$wire.$watch('isPaused', () => this.recalculate());

                    this.intervalId = setInterval(() => this.tick(), 1000);
                    this.$cleanup(() => clearInterval(this.intervalId));
                },

                recalculate() {
                    const status = this.$wire.status;
                    Alpine.store('theme').state = status === 'in_progress' ? 'focus'
                        : status === 'awaiting_reward' ? 'reward'
                        : 'idle';

                    if (status !== 'in_progress' || !this.$wire.startedAt) {
                        document.title = 'Animedoro';
                        this.display = '--:--';
                        return;
                    }

                    this.isPaused = this.$wire.isPaused;
                    this.totalDuration = this.$wire.plannedMinutes * 60;
                    this.endsAt = new Date(this.$wire.startedAt).getTime()
                        + (this.$wire.plannedMinutes * 60 + this.$wire.totalPausedSeconds) * 1000;

                    const anchor = (this.isPaused && this.$wire.pausedAt)
                        ? new Date(this.$wire.pausedAt).getTime()
                        : Date.now();

                    this.remaining = Math.max(0, Math.round((this.endsAt - anchor) / 1000));
                    this.render();
                },

                tick() {
                    if (this.$wire.status !== 'in_progress' || this.isPaused) {
                        return;
                    }

                    this.remaining = Math.max(0, Math.round((this.endsAt - Date.now()) / 1000));
                    this.render();

                    if (this.remaining <= 0) {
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