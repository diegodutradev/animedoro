<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Animedoro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @livewireStyles
</head>
<body class="bg-zinc-950 text-zinc-100 min-h-screen">
    <div class="max-w-2xl mx-auto px-4 py-10">
        <header class="mb-8 flex items-center justify-between">
            <h1 class="text-2xl font-bold tracking-tight">🍥 Animedoro</h1>
            <nav class="flex gap-4 text-sm text-zinc-400">
                <a href="/" class="hover:text-zinc-100">Foco</a>
                <a href="/animes" class="hover:text-zinc-100">Meus animes</a>
                <a href="/dashboard" class="hover:text-zinc-100">Dashboard</a>
            </nav>
        </header>

        <main>
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>