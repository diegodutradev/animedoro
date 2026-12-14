<div>
    <form wire:submit="resetPassword" class="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-4">
        <p class="text-sm text-paper/60">
            Escolha uma nova senha para a sua conta.
        </p>

        <div>
            <label class="block text-sm text-paper/60 mb-1.5">E-mail</label>
            <input type="email" wire:model="email" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
            @error('email') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-sm text-paper/60 mb-1.5">Nova senha</label>
            <input type="password" wire:model="password" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
            @error('password') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-sm text-paper/60 mb-1.5">Confirme a nova senha</label>
            <input type="password" wire:model="password_confirmation" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
        </div>

        <button type="submit" class="w-full px-4 py-2.5 rounded-full bg-reward-glow text-ink font-display font-semibold transition-all duration-200 hover:scale-105">
            Redefinir senha
        </button>

        <p class="text-sm text-paper/50 text-center">
            <a href="/login" class="text-focus-glow hover:underline">Voltar para o login</a>
        </p>
    </form>
</div>
