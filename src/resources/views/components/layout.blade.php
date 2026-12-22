<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    @include('partials.head')
</head>
<body x-data x-bind:class="{
        'bg-ink': $store.theme.state === 'idle',
        'bg-focus-deep': $store.theme.state === 'focus',
        'bg-reward-deep': $store.theme.state === 'reward',
      }"
      @if (isset($activeFocusSession) && $activeFocusSession)
          data-focus-active="true"
          data-focus-started-at="{{ $activeFocusSession->started_at->toIso8601String() }}"
          data-focus-planned-minutes="{{ $activeFocusSession->planned_minutes }}"
          data-focus-total-paused-seconds="{{ $activeFocusSession->total_paused_seconds }}"
          data-focus-paused="{{ $activeFocusSession->paused_at ? 'true' : 'false' }}"
          @if ($activeFocusSession->paused_at)
              data-focus-paused-at="{{ $activeFocusSession->paused_at->toIso8601String() }}"
          @endif
      @endif
      class="text-paper min-h-dvh transition-colors duration-700 ease-in-out">
    <a href="#conteudo"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[70] focus:rounded-full focus:bg-reward-glow focus:px-4 focus:py-2 focus:font-display focus:text-sm focus:font-semibold focus:text-ink">
        Pular para o conteúdo
    </a>

    @php
        $navItems = [
            ['href' => '/', 'label' => 'Foco', 'hint' => 'Timer e recompensas', 'active' => request()->is('/'), 'icon' => 'M12 6v6l4 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
            ['href' => '/animes', 'label' => 'Meus animes', 'hint' => 'Biblioteca e episódios', 'active' => request()->is('animes'), 'icon' => 'M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18.5v-13ZM10 9l5 3-5 3V9Z'],
            ['href' => '/dashboard', 'label' => 'Dashboard', 'hint' => 'Métricas e evolução', 'active' => request()->is('dashboard'), 'icon' => 'M4 19V5m0 14h16M8 16v-5m4 5V8m4 8v-3'],
            ['href' => '/ranking', 'label' => 'Ranking', 'hint' => 'Mensal e geral', 'active' => request()->is('ranking'), 'icon' => 'M8 4h8v5a4 4 0 0 1-8 0V4ZM8 5H5v2a3 3 0 0 0 3 3M16 5h3v2a3 3 0 0 1-3 3M12 13v4m-3 3h6'],
            ['href' => '/perfil', 'label' => 'Perfil', 'hint' => 'Conta e privacidade', 'active' => request()->is('perfil'), 'icon' => 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21a8 8 0 0 1 16 0'],
        ];
    @endphp

    <div x-data="mobileNav()"
         @keydown.window="onKeydown($event)"
         @resize.window="onResize()">
        <div class="app-shell mx-auto max-w-5xl px-4 pt-[calc(1rem+env(safe-area-inset-top))] sm:pt-6 lg:pt-10">
            <header class="sticky top-0 z-30 -mx-4 mb-6 border-b border-white/10 bg-ink/95 px-4 pb-3 pt-[calc(0.75rem+env(safe-area-inset-top))] lg:static lg:mx-0 lg:mb-10 lg:border-0 lg:bg-transparent lg:p-0">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <a href="/" class="group flex min-w-0 items-center gap-2.5 sm:gap-3">
                            <img src="{{ asset('images/tomate-mistico.png') }}?v=2"
                                 srcset="{{ asset('images/tomate-mistico.png') }}?v=2 1x, {{ asset('images/tomate-mistico-256.png') }}?v=2 2x"
                                 alt=""
                                 aria-hidden="true"
                                 width="96"
                                 height="96"
                                 class="h-10 w-10 shrink-0 object-contain drop-shadow-[0_10px_24px_rgba(86,214,134,0.22)] transition-transform duration-300 group-hover:-rotate-3 group-hover:scale-105 sm:h-16 sm:w-16 lg:h-24 lg:w-24">
                            <span class="truncate font-brand text-xl font-extrabold tracking-[-0.035em] sm:text-2xl lg:text-3xl">Animedoro</span>
                        </a>
                        @auth
                            <p class="mt-1.5 hidden items-center gap-2 text-xs text-paper/50 sm:text-sm lg:flex">
                                <img src="{{ auth()->user()->avatarUrl() }}"
                                     data-user-avatar
                                     alt=""
                                     aria-hidden="true"
                                     width="32"
                                     height="32"
                                     class="h-7 w-7 rounded-full object-cover ring-2 ring-focus-glow/40 shadow-md shadow-focus-glow/20 sm:h-8 sm:w-8">
                                <span>Olá, {{ explode(' ', auth()->user()->name)[0] }}</span>
                            </p>
                        @endauth
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                        <x-theme-switcher />

                        <button type="button"
                                @click="toggle($event.currentTarget)"
                                :aria-expanded="open.toString()"
                                :aria-label="open ? 'Fechar menu de navegação' : 'Abrir menu de navegação'"
                                aria-controls="mobile-nav-sheet"
                                data-mobile-menu-trigger
                                class="flex h-11 w-11 items-center justify-center rounded-full border border-white/10 bg-white/5 text-paper/70 transition-all duration-150 hover:border-white/20 hover:bg-white/10 hover:text-paper active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-reward-glow/70 focus-visible:ring-offset-2 focus-visible:ring-offset-ink lg:hidden">
                            <svg x-show="!open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h10" />
                            </svg>
                            <svg x-show="open" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                            </svg>
                        </button>

                        <nav class="hidden items-center gap-1 rounded-full border border-white/10 bg-white/5 p-1 text-xs lg:flex"
                             aria-label="Navegação principal">
                            @foreach ($navItems as $item)
                                <a href="{{ $item['href'] }}"
                                   @if ($item['active']) aria-current="page" @endif
                                   class="shrink-0 whitespace-nowrap rounded-full px-3 py-2 transition-colors {{ $item['active'] ? 'bg-white/15 text-paper shadow-sm' : 'text-paper/55 hover:bg-white/5 hover:text-paper' }}">{{ $item['label'] }}</a>
                            @endforeach
                            <form method="POST" action="/logout" class="contents">
                                @csrf
                                <button type="submit" class="shrink-0 whitespace-nowrap rounded-full px-3 py-2 text-paper/55 transition-colors hover:bg-white/5 hover:text-paper">Sair</button>
                            </form>
                        </nav>
                    </div>
                </div>
            </header>

            <main id="conteudo" tabindex="-1" class="mx-auto w-full max-w-[40rem] focus:outline-none">
                {{ $slot }}
            </main>
        </div>

        <div x-show="open"
             x-cloak
             x-transition.opacity
             class="fixed inset-0 z-40 bg-black/65 backdrop-blur-sm lg:hidden"
             @click="close()"
             aria-hidden="true"></div>

        <div x-show="open"
             x-cloak
             x-ref="panel"
             id="mobile-nav-sheet"
             data-mobile-nav-sheet
             role="dialog"
             aria-modal="true"
             aria-labelledby="mobile-nav-title"
             x-transition:enter="transition ease-out duration-300 motion-reduce:transition-none"
             x-transition:enter-start="translate-y-8 opacity-0"
             x-transition:enter-end="translate-y-0 opacity-100"
             x-transition:leave="transition ease-in duration-200 motion-reduce:transition-none"
             x-transition:leave-start="translate-y-0 opacity-100"
             x-transition:leave-end="translate-y-8 opacity-0"
             class="safe-bottom fixed inset-x-0 bottom-0 z-50 max-h-[88dvh] overflow-y-auto overscroll-contain rounded-t-[2rem] border-t border-white/15 bg-ink/95 px-4 pt-3 shadow-2xl shadow-black/70 backdrop-blur-2xl lg:hidden">
            <div class="mx-auto h-1.5 w-12 rounded-full bg-white/20" aria-hidden="true"></div>

            <div class="mt-3 flex items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-[10px] uppercase tracking-[0.22em] text-focus-glow/80">Navegação</p>
                    <h2 id="mobile-nav-title" class="mt-1 font-display text-lg font-bold">Para onde vamos?</h2>
                </div>
                <button type="button"
                        x-ref="closeButton"
                        @click="close()"
                        aria-label="Fechar menu de navegação"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-white/10 bg-white/5 text-paper/60 transition-colors hover:bg-white/10 hover:text-paper focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-reward-glow/70">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </button>
            </div>

            @auth
                <a href="/perfil" class="mt-4 flex items-center gap-3 rounded-2xl border border-white/10 bg-white/[0.04] p-3 transition-colors hover:border-white/20 hover:bg-white/[0.06]">
                    <img src="{{ auth()->user()->avatarUrl() }}"
                         data-user-avatar
                         alt=""
                         aria-hidden="true"
                         width="48"
                         height="48"
                         class="h-11 w-11 shrink-0 rounded-full object-cover ring-2 ring-focus-glow/50 shadow-md shadow-focus-glow/20">
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-display text-sm font-semibold">Olá, {{ explode(' ', auth()->user()->name)[0] }}</span>
                        <span class="mt-0.5 block text-[11px] text-paper/45">{{ auth()->user()->hasVerifiedEmail() ? 'Conta verificada' : 'Confirme seu e-mail' }}</span>
                    </span>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-white/10 bg-white/5 text-paper/40" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                        </svg>
                    </span>
                </a>
            @endauth

            <nav class="mt-4 space-y-1" aria-label="Navegação mobile">
                @foreach ($navItems as $item)
                    <a href="{{ $item['href'] }}"
                       @if ($item['active']) aria-current="page" @endif
                       class="group flex items-center gap-3 rounded-2xl px-3 py-2.5 transition-colors {{ $item['active'] ? 'bg-white/10 ring-1 ring-white/10' : 'hover:bg-white/5' }}">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl transition-colors {{ $item['active'] ? 'bg-reward-glow text-ink shadow-lg shadow-reward-glow/20' : 'bg-white/5 text-paper/55 group-hover:bg-white/10 group-hover:text-paper' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                            </svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold {{ $item['active'] ? 'text-paper' : 'text-paper/80' }}">{{ $item['label'] }}</span>
                            <span class="mt-0.5 block text-[11px] text-paper/45">{{ $item['hint'] }}</span>
                        </span>
                        <span class="text-paper/25" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                            </svg>
                        </span>
                    </a>
                @endforeach
            </nav>

            <div class="mt-5 border-t border-white/10 pt-4">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-paper/45">Aparência</p>
                    <span class="text-[11px] text-paper/40" x-text="$store.theme.name" aria-live="polite"></span>
                </div>
                <div class="mt-2">
                    <x-theme-switcher variant="embedded" />
                </div>
            </div>

            <form method="POST" action="/logout" class="mt-3">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-2xl px-3 py-3 text-left text-sm font-medium text-rose-200/75 transition-colors hover:bg-rose-500/10 hover:text-rose-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-300/70">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-500/10" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H3" />
                        </svg>
                    </span>
                    Sair da conta
                </button>
            </form>
        </div>
    </div>

    <div x-data="{ toasts: [] }"
         x-on:toast.window="
            const id = Date.now() + Math.random();
            toasts.push({ id, message: $event.detail.message, type: $event.detail.type || 'info' });
            setTimeout(() => toasts = toasts.filter(t => t.id !== id), 3500);
         "
         class="fixed bottom-4 left-4 right-4 z-[60] flex flex-col gap-2 sm:left-auto sm:right-6 sm:bottom-6 sm:w-full sm:max-w-xs">
        <template x-for="toast in toasts" :key="toast.id">
            <div x-show="true"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 :class="toast.type === 'warning' ? 'border-reward-glow/40 bg-reward-deep/70' : 'border-white/15 bg-white/10'"
                 class="backdrop-blur-md border text-paper px-4 py-3 rounded-xl shadow-xl">
                <p x-text="toast.message" class="text-sm"></p>
            </div>
        </template>
    </div>

    @livewireScripts

    @if (session('notice'))
        <div id="animedoro-notice"
             data-message="{{ session('notice') }}"
             data-type="{{ session('notice_type', 'info') }}"
             hidden></div>
    @endif
</body>
</html>
