<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
</head>
<body x-data class="bg-ink text-paper min-h-screen transition-colors duration-700 ease-in-out flex items-center justify-center p-4">
    <div class="w-full max-w-sm">
        <h1 class="font-display text-2xl font-bold tracking-tight flex items-center justify-center gap-2 mb-8">
            <span class="text-3xl">🍥</span> Animedoro
        </h1>
        {{ $slot }}
    </div>

    @livewireScripts
</body>
</html>