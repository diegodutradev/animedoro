<x-guest-layout>
    <div class="mb-6 text-center">
        <p class="font-mono text-[11px] uppercase tracking-[0.24em] text-reward-glow">Acesso</p>
        <h1 class="mt-2 font-display text-2xl font-bold tracking-tight">Entrar na sua conta</h1>
        <p class="mt-2 text-sm text-paper/50">Retome seus blocos, episódios e pontos.</p>
    </div>

    <div id="entrar">
        <livewire:login />
    </div>

    <p class="mt-6 text-center text-xs text-paper/40">
        <a href="{{ route('home') }}" class="text-focus-glow hover:underline">Voltar para a página inicial</a>
    </p>
</x-guest-layout>
