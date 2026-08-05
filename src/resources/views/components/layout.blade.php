<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Animedoro</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <style>
        [x-cloak] { display: none !important; }
        :root {
            --color-ink: 12 12 20;
            --color-focus-deep: 25 18 51;
            --color-focus-glow: 139 127 255;
            --color-reward-deep: 46 21 8;
            --color-reward-glow: 255 178 56;
            --color-paper: 242 236 227;
        }
    </style>

    <script>
        window.THEMES = {
            yugen: { name: 'Yūgen', ink: '12 12 20', 'focus-deep': '25 18 51', 'focus-glow': '139 127 255', 'reward-deep': '46 21 8', 'reward-glow': '255 178 56', paper: '242 236 227' },
            sakura: { name: 'Sakura', ink: '20 12 18', 'focus-deep': '43 17 48', 'focus-glow': '232 160 196', 'reward-deep': '51 16 24', 'reward-glow': '255 122 147', paper: '247 237 242' },
            ronin: { name: 'Ronin', ink: '10 10 12', 'focus-deep': '26 20 20', 'focus-glow': '196 83 74', 'reward-deep': '43 13 13', 'reward-glow': '255 71 87', paper: '237 234 230' },
            aurora: { name: 'Aurora', ink: '8 17 26', 'focus-deep': '13 36 56', 'focus-glow': '79 209 232', 'reward-deep': '26 13 56', 'reward-glow': '184 79 232', paper: '232 244 248' },
        };

        window.applyTheme = function (key) {
            const theme = window.THEMES[key] || window.THEMES.yugen;
            const root = document.documentElement;
            root.style.setProperty('--color-ink', theme.ink);
            root.style.setProperty('--color-focus-deep', theme['focus-deep']);
            root.style.setProperty('--color-focus-glow', theme['focus-glow']);
            root.style.setProperty('--color-reward-deep', theme['reward-deep']);
            root.style.setProperty('--color-reward-glow', theme['reward-glow']);
            root.style.setProperty('--color-paper', theme.paper);
            localStorage.setItem('animedoro-theme', key);
        };

        window.applyTheme(localStorage.getItem('animedoro-theme') || 'yugen');
    </script>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: 'rgb(var(--color-ink) / <alpha-value>)',
                        'focus-deep': 'rgb(var(--color-focus-deep) / <alpha-value>)',
                        'focus-glow': 'rgb(var(--color-focus-glow) / <alpha-value>)',
                        'reward-deep': 'rgb(var(--color-reward-deep) / <alpha-value>)',
                        'reward-glow': 'rgb(var(--color-reward-glow) / <alpha-value>)',
                        paper: 'rgb(var(--color-paper) / <alpha-value>)',
                    },
                    fontFamily: {
                        display: ['"Space Grotesk"', 'sans-serif'],
                        timer: ['"JetBrains Mono"', 'monospace'],
                    },
                },
            },
        };
    </script>

    @livewireStyles
</head>
<body x-data x-bind:class="{
        'bg-ink': $store.theme.state === 'idle',
        'bg-focus-deep': $store.theme.state === 'focus',
        'bg-reward-deep': $store.theme.state === 'reward',
      }"
      class="text-paper min-h-screen transition-colors duration-700 ease-in-out">
    <div class="max-w-2xl mx-auto px-4 py-6 sm:py-10">
        <header class="mb-8 sm:mb-10 flex flex-col items-center gap-4 sm:flex-row sm:justify-between">
            <h1 class="font-display text-xl sm:text-2xl font-bold tracking-tight flex items-center gap-2">
                <span class="text-2xl sm:text-3xl">🍥</span> Animedoro
            </h1>
            <nav class="flex gap-1 bg-white/5 border border-white/10 rounded-full p-1 text-xs sm:text-sm">
                <a href="/" class="px-3 sm:px-4 py-1.5 rounded-full transition-colors {{ request()->is('/') ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Foco</a>
                <a href="/animes" class="px-3 sm:px-4 py-1.5 rounded-full transition-colors {{ request()->is('animes') ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Meus animes</a>
                <a href="/dashboard" class="px-3 sm:px-4 py-1.5 rounded-full transition-colors {{ request()->is('dashboard') ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Dashboard</a>
            </nav>
        </header>

        <main>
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

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('theme', { state: 'idle' });
        });
    </script>

    @livewireScripts

    @if (session('notice'))
        <script>
            document.addEventListener('alpine:initialized', () => {
                window.dispatchEvent(new CustomEvent('toast', {
                    detail: { message: @js(session('notice')), type: @js(session('notice_type', 'info')) }
                }));
            });
        </script>
    @endif
</body>
</html>