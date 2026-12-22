@props(['variant' => 'trigger'])

@if ($variant === 'embedded')
    <div x-data data-theme-embedded>
        <x-theme-options />
    </div>
@else
    <div x-data="themeSwitcher()"
         @keydown.window="onKeydown($event)"
         @click.outside="close()"
         @theme-selected.window="close()"
         class="relative">
        <button type="button"
                @click="toggle($event.currentTarget)"
                :aria-expanded="open.toString()"
                :aria-label="'Mudar tema (atual: ' + $store.theme.name + ')'"
                aria-haspopup="dialog"
                aria-controls="theme-panel"
                data-theme-trigger
                class="inline-flex h-11 items-center gap-2 rounded-full border border-white/10 bg-white/5 px-2.5 text-xs font-medium text-paper/70 transition-all duration-150 hover:border-white/20 hover:bg-white/10 hover:text-paper active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-reward-glow/70 focus-visible:ring-offset-2 focus-visible:ring-offset-ink sm:px-3 lg:h-9">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 1 0 0 18h1.2a2.3 2.3 0 0 0 0-4.6H12a2 2 0 0 1 0-4h4.2A4.8 4.8 0 0 0 21 7.6 4.6 4.6 0 0 0 16.4 3H12Z" />
                <circle cx="7.5" cy="9" r="1" fill="currentColor" stroke="none" />
                <circle cx="10.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
                <circle cx="14.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
            </svg>
            <span class="hidden sm:inline">Tema</span>
            <span class="h-2 w-2 rounded-full ring-1 ring-white/25"
                  :class="{
                      'bg-gradient-to-br from-[#56D686] to-[#FFC43D]': $store.theme.key === 'yugen',
                      'bg-gradient-to-br from-[#F492B8] to-[#FFC47A]': $store.theme.key === 'sakura',
                      'bg-gradient-to-br from-[#FF604F] to-[#FFCE54]': $store.theme.key === 'ronin',
                      'bg-gradient-to-br from-[#56D6BE] to-[#FFAA78]': $store.theme.key === 'aurora',
                  }"
                  aria-hidden="true"></span>
        </button>

        <div x-show="open"
             x-cloak
             x-transition.opacity
             class="fixed inset-0 z-40 bg-black/60 backdrop-blur-sm lg:hidden"
             @click="close()"
             aria-hidden="true"></div>

        <div x-show="open"
             x-cloak
             x-ref="panel"
             id="theme-panel"
             data-theme-panel
             role="dialog"
             aria-modal="true"
             aria-labelledby="theme-panel-title"
             x-transition:enter="transition ease-out duration-300 motion-reduce:transition-none"
             x-transition:enter-start="translate-y-6 opacity-0 lg:translate-y-1"
             x-transition:enter-end="translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-200 motion-reduce:transition-none"
             x-transition:leave-start="translate-y-0 opacity-100"
             x-transition:leave-end="translate-y-6 opacity-0 lg:translate-y-1"
             class="safe-bottom fixed inset-x-0 bottom-0 z-50 max-h-[86dvh] overflow-y-auto overscroll-contain rounded-t-[2rem] border-t border-white/15 bg-ink/95 px-5 pt-3 shadow-2xl shadow-black/60 backdrop-blur-2xl lg:absolute lg:inset-auto lg:right-0 lg:top-full lg:mt-2 lg:max-h-none lg:w-[22rem] lg:rounded-2xl lg:border lg:border-white/15 lg:p-4">
            <div class="mx-auto h-1.5 w-12 rounded-full bg-white/20 lg:hidden" aria-hidden="true"></div>

            <div class="mt-3 flex items-start justify-between gap-3 lg:mt-0">
                <div>
                    <p class="font-mono text-[10px] uppercase tracking-[0.22em] text-reward-glow/80">Aparência</p>
                    <h2 id="theme-panel-title" class="mt-1 font-display text-lg font-bold">Escolha seu tema</h2>
                </div>
                <button type="button"
                        x-ref="closeButton"
                        @click="close()"
                        aria-label="Fechar seletor de tema"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-white/10 bg-white/5 text-paper/60 transition-colors hover:bg-white/10 hover:text-paper focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-reward-glow/70">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </button>
            </div>

            <p class="mt-1 text-xs leading-relaxed text-paper/45">
                As cores mudam o clima do foco e da recompensa. A escolha fica salva neste navegador.
            </p>

            <div class="mt-4">
                <x-theme-options />
            </div>

            <p class="mt-3 flex items-center justify-between gap-2 border-t border-white/10 pt-3 text-[11px] text-paper/40">
                <span>Tema atual</span>
                <span class="font-semibold text-paper/70" x-text="$store.theme.name" aria-live="polite"></span>
            </p>
        </div>
    </div>
@endif
