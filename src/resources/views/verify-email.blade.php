<x-guest-layout>
    <div class="bg-white/5 border border-white/10 rounded-2xl p-6 text-center space-y-4">
        <p class="text-paper/80">Enviamos um link de confirmação pro seu e-mail. Clica nele pra ativar sua conta.</p>

        @if (session('notice'))
            <p class="text-emerald-300 text-sm">{{ session('notice') }}</p>
        @endif

        <form method="POST" action="/email/verification-notification">
            @csrf
            <button type="submit" class="text-sm text-focus-glow hover:underline">Reenviar e-mail de confirmação</button>
        </form>

        <form method="POST" action="/logout">
            @csrf
            <button type="submit" class="text-sm text-paper/40 hover:text-paper/70">Sair</button>
        </form>
    </div>
</x-guest-layout>