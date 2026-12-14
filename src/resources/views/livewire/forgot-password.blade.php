<div>
    <form wire:submit="sendResetLink" class="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-4">
        <p class="text-sm text-paper/60">
            Informe o e-mail da sua conta. Enviaremos um link para você criar uma nova senha.
        </p>

        <div>
            <label class="block text-sm text-paper/60 mb-1.5">E-mail</label>
            <input type="email" wire:model="email" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
            @error('email') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
        </div>

        @if ($status)
            <p class="text-sm text-emerald-300">{{ $status }}</p>
        @endif

        <button type="submit" class="w-full px-4 py-2.5 rounded-full bg-reward-glow text-ink font-display font-semibold transition-all duration-200 hover:scale-105">
            Enviar link
        </button>

        <p class="text-sm text-paper/50 text-center">
            <a href="/login" class="text-focus-glow hover:underline">Voltar para o login</a>
        </p>
    </form>
</div>
