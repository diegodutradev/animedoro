<!DOCTYPE html>
<html lang="pt-BR">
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
      class="text-paper min-h-screen transition-colors duration-700 ease-in-out">
    <div class="max-w-3xl mx-auto px-4 py-6 sm:py-10">
        <header class="mb-8 sm:mb-10 flex flex-col items-center gap-4 md:flex-row md:justify-between">
            <div class="text-center md:text-left">
                <h1 class="font-brand text-2xl sm:text-3xl font-extrabold tracking-[-0.035em] flex items-center justify-center md:justify-start gap-2 sm:gap-3">
                    <img src="{{ asset('images/tomate-mistico.png') }}?v=2"
                         srcset="{{ asset('images/tomate-mistico.png') }}?v=2 1x, {{ asset('images/tomate-mistico-256.png') }}?v=2 2x"
                         alt=""
                         aria-hidden="true"
                         width="96"
                         height="96"
                         class="h-16 w-16 sm:h-24 sm:w-24 object-contain drop-shadow-[0_10px_24px_rgba(139,127,255,0.22)]">
                    Animedoro
                </h1>
                @auth
                    <p class="text-xs sm:text-sm text-paper/50 mt-1.5 flex items-center justify-center md:justify-start gap-2">
                        <img src="{{ auth()->user()->avatarUrl() }}"
                             alt=""
                             aria-hidden="true"
                             width="32"
                             height="32"
                             class="h-7 w-7 sm:h-8 sm:w-8 rounded-full object-cover ring-2 ring-focus-glow/40 shadow-md shadow-focus-glow/20">
                        <span>Olá, {{ explode(' ', auth()->user()->name)[0] }}</span>
                    </p>
                @endauth
            </div>
            <nav class="flex max-w-full flex-wrap justify-center gap-1 bg-white/5 border border-white/10 rounded-full p-1 text-xs sm:flex-nowrap"
                 aria-label="Navegação principal">
                <a href="/" class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full transition-colors {{ request()->is('/') ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Foco</a>
                <a href="/animes" class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full transition-colors {{ request()->is('animes') ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Meus animes</a>
                <a href="/dashboard" class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full transition-colors {{ request()->is('dashboard') ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Dashboard</a>
                <a href="/ranking" class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full transition-colors {{ request()->is('ranking') ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Ranking</a>
                <a href="/perfil" class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full transition-colors {{ request()->is('perfil') ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Perfil</a>
                <form method="POST" action="/logout" class="contents">
                    @csrf
                    <button type="submit" class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-paper/50 hover:text-paper/80 transition-colors">Sair</button>
                </form>
            </nav>
        </header>

        <main class="mx-auto w-full max-w-[40rem]">
            {{ $slot }}
        </main>
    </div>

    <div x-data="{ toasts: [] }"
         x-on:toast.window="
            const id = Date.now() + Math.random();
            toasts.push({ id, message: $event.detail.message, type: $event.detail.type || 'info' });
            setTimeout(() => toasts = toasts.filter(t => t.id !== id), 3500);
         "
         class="fixed bottom-4 left-4 right-4 sm:left-auto sm:right-6 sm:bottom-6 z-50 flex flex-col gap-2 sm:w-full sm:max-w-xs">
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