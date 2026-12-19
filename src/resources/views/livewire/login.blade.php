<div>
    <form wire:submit="authenticate" class="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-4">
        <div>
            <label for="login-email" class="block text-sm text-paper/60 mb-1.5">E-mail</label>
            <input id="login-email" type="email" autocomplete="email" wire:model="email" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
            @error('email') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
        </div>
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="login-password" class="block text-sm text-paper/60">Senha</label>
                <a href="{{ route('password.request') }}" class="text-xs text-focus-glow hover:underline">Esqueceu a senha?</a>
            </div>
            <input id="login-password" type="password" autocomplete="current-password" wire:model="password" class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
            @error('password') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
        </div>
        <label class="flex items-center gap-2 text-sm text-paper/60">
            <input type="checkbox" wire:model="remember" class="rounded bg-black/20 border-white/10">
            Lembrar de mim
        </label>
        <button type="submit" class="w-full px-4 py-2.5 rounded-full bg-reward-glow text-ink font-display font-semibold transition-all duration-200 hover:scale-105">
            Entrar
        </button>
        <p class="text-sm text-paper/50 text-center">
            Não tem conta? <a href="{{ route('home') }}#criar-conta" class="text-focus-glow hover:underline">Cadastre-se</a>
        </p>
    </form>
</div>
