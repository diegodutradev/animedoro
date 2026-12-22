<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
</head>
<body x-data class="bg-ink text-paper min-h-dvh transition-colors duration-700 ease-in-out flex items-center justify-center p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]">
    <div class="w-full max-w-sm">
        <h1 class="font-brand text-3xl sm:text-4xl font-extrabold tracking-[-0.035em] mb-8">
            <a href="{{ route('home') }}" class="flex items-center justify-center gap-2.5 sm:gap-3">
                <img src="{{ asset('images/tomate-mistico.png') }}?v=2"
                     srcset="{{ asset('images/tomate-mistico.png') }}?v=2 1x, {{ asset('images/tomate-mistico-256.png') }}?v=2 2x"
                     alt=""
                     aria-hidden="true"
                     width="112"
                     height="112"
                     class="h-20 w-20 sm:h-28 sm:w-28 object-contain drop-shadow-[0_12px_28px_rgba(86,214,134,0.22)]">
                Animedoro
            </a>
        </h1>
        {{ $slot }}
    </div>

    @livewireScripts
</body>
</html>
