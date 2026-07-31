<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Animedoro</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: '#0C0C14',
                        'focus-deep': '#191233',
                        'focus-glow': '#8B7FFF',
                        'reward-deep': '#2E1508',
                        'reward-glow': '#FFB238',
                        paper: '#F2ECE3',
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
    <div class="max-w-2xl mx-auto px-4 py-10">
        <header class="mb-10 flex items-center justify-between">
            <h1 class="font-display text-2xl font-bold tracking-tight flex items-center gap-2">
                <span class="text-3xl">🍥</span> Animedoro
            </h1>
            <nav class="flex gap-1 bg-white/5 border border-white/10 rounded-full p-1 text-sm">
                <a href="/" class="px-4 py-1.5 rounded-full transition-colors {{ request()->is('/') ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Foco</a>
                <a href="/animes" class="px-4 py-1.5 rounded-full transition-colors {{ request()->is('animes') ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Meus animes</a>
                <a href="/dashboard" class="px-4 py-1.5 rounded-full transition-colors {{ request()->is('dashboard') ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">Dashboard</a>
            </nav>
        </header>

        <main>
            {{ $slot }}
        </main>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('theme', { state: 'idle' });
        });
    </script>

    @livewireScripts
</body>
</html>