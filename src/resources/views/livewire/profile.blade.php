<div class="space-y-6">
    <div>
        <h2 class="font-display text-2xl font-bold">Perfil</h2>
        <p class="text-sm text-paper/50 mt-1">Gerencie seus dados de conta, segurança e privacidade.</p>
    </div>

    @unless ($emailVerified)
        <div class="bg-reward-deep/40 border border-reward-glow/30 rounded-2xl p-4 sm:p-5 space-y-3">
            <p class="text-sm text-paper/80">
                Seu e-mail <span class="font-semibold text-paper">{{ auth()->user()->email }}</span> ainda não foi confirmado.
                Enquanto isso, as outras áreas do app ficam bloqueadas.
            </p>
            <form method="POST" action="/email/verification-notification">
                @csrf
                <button type="submit" class="text-sm font-semibold text-reward-glow hover:underline">
                    Reenviar link de confirmação
                </button>
            </form>
        </div>
    @endunless

    <section class="bg-white/5 border border-white/10 rounded-2xl p-5 sm:p-6 space-y-4">
        <div>
            <h3 class="font-display text-lg font-semibold">Dados básicos</h3>
            <p class="text-xs text-paper/40 mt-0.5">O nome aparece nos rankings mensal e geral quando você participa.</p>
        </div>

        <form wire:submit="updateName" class="space-y-3">
            <div>
                <label for="profile-name" class="block text-sm text-paper/60 mb-1.5">Nome completo</label>
                <input id="profile-name" type="text" wire:model="name" autocomplete="name"
                       class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
                @error('name') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
            </div>
            <button type="submit"
                    class="px-4 py-2 rounded-full bg-focus-glow text-ink text-sm font-display font-semibold transition-all duration-200 hover:scale-105">
                Salvar nome
            </button>
        </form>
    </section>

    <section class="bg-white/5 border border-white/10 rounded-2xl p-5 sm:p-6 space-y-4">
        <div>
            <h3 class="font-display text-lg font-semibold">E-mail</h3>
            <p class="text-xs text-paper/40 mt-0.5">
                Trocar o e-mail exige a senha atual. O novo endereço precisa ser confirmado antes de liberar o app.
            </p>
        </div>

        <form wire:submit="updateEmail" class="space-y-3">
            <div>
                <label for="profile-email" class="block text-sm text-paper/60 mb-1.5">Novo e-mail</label>
                <input id="profile-email" type="email" wire:model="email" autocomplete="email"
                       class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
                @error('email') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="profile-email-password" class="block text-sm text-paper/60 mb-1.5">Senha atual</label>
                <input id="profile-email-password" type="password" wire:model="email_current_password" autocomplete="current-password"
                       class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
                @error('email_current_password') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
            </div>
            <button type="submit"
                    class="px-4 py-2 rounded-full bg-focus-glow text-ink text-sm font-display font-semibold transition-all duration-200 hover:scale-105">
                Atualizar e-mail
            </button>
        </form>
    </section>

    <section class="bg-white/5 border border-white/10 rounded-2xl p-5 sm:p-6 space-y-4">
        <div>
            <h3 class="font-display text-lg font-semibold">Senha</h3>
            <p class="text-xs text-paper/40 mt-0.5">Ao trocar a senha, as outras sessões são encerradas.</p>
        </div>

        <form wire:submit="updatePassword" class="space-y-3">
            <div>
                <label for="profile-current-password" class="block text-sm text-paper/60 mb-1.5">Senha atual</label>
                <input id="profile-current-password" type="password" wire:model="current_password" autocomplete="current-password"
                       class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
                @error('current_password') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="profile-new-password" class="block text-sm text-paper/60 mb-1.5">Nova senha</label>
                <input id="profile-new-password" type="password" wire:model="password" autocomplete="new-password"
                       class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
                @error('password') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="profile-password-confirmation" class="block text-sm text-paper/60 mb-1.5">Confirme a nova senha</label>
                <input id="profile-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password"
                       class="w-full rounded-lg bg-black/20 border border-white/10 text-paper px-4 py-2.5 focus:border-focus-glow/50 transition-colors">
            </div>
            <button type="submit"
                    class="px-4 py-2 rounded-full bg-focus-glow text-ink text-sm font-display font-semibold transition-all duration-200 hover:scale-105">
                Alterar senha
            </button>
        </form>
    </section>

    <section class="bg-white/5 border border-white/10 rounded-2xl p-5 sm:p-6 space-y-4">
        <div>
            <h3 class="font-display text-lg font-semibold">Rankings</h3>
            <p class="text-xs text-paper/40 mt-0.5">Privacidade da sua participação nos rankings mensal e geral.</p>
        </div>

        <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" id="profile-show-in-ranking" wire:model="show_in_ranking"
                   wire:change="updateRankingPreference"
                   class="mt-1 rounded bg-black/20 border-white/10">
            <span class="text-sm text-paper/80">
                Quero aparecer nos rankings mensal e geral
                <span class="block text-xs text-paper/40 mt-1">
                    Seu nome completo e seus pontos (sessões concluídas + episódios reivindicados) ficam visíveis para todos.
                </span>
            </span>
        </label>
        @error('show_in_ranking') <span class="text-rose-300 text-sm">{{ $message }}</span> @enderror
    </section>
</div>
