<div>
    <form wire:submit="register" class="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-4">
        <div>
            <label for="register-name" class="block text-sm text-paper/60 mb-1.5">Nome</label>
            <input id="register-name" type="text" autocomplete="name" wire:model="name" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
            @error('name') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
        </div>
        <div>
            <label for="register-email" class="block text-sm text-paper/60 mb-1.5">E-mail</label>
            <input id="register-email" type="email" autocomplete="email" wire:model="email" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
            @error('email') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
        </div>
        <div>
            <label for="register-password" class="block text-sm text-paper/60 mb-1.5">Senha</label>
            <input id="register-password" type="password" autocomplete="new-password" wire:model="password" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
            @error('password') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
        </div>
        <div>
            <label for="register-password-confirmation" class="block text-sm text-paper/60 mb-1.5">Confirme a senha</label>
            <input id="register-password-confirmation" type="password" autocomplete="new-password" wire:model="password_confirmation" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
        </div>
        <button type="submit" class="w-full px-4 py-2.5 rounded-full bg-reward-glow text-ink font-display font-semibold transition-all duration-200 hover:scale-105">
            Criar conta
        </button>
        <p class="text-sm text-paper/50 text-center">
            Já tem conta? <a href="{{ route('login') }}" class="text-focus-glow hover:underline">Entrar</a>
        </p>
    </form>
</div>
