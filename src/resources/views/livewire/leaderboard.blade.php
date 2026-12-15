<div>
    <div class="flex items-start justify-between gap-4 mb-2">
        <div>
            <h2 class="font-display text-2xl font-bold">Ranking mensal</h2>
            <p class="text-sm text-paper/50 mt-1">{{ $monthLabel }} · atualiza a cada 5 minutos</p>
        </div>
        <span class="text-3xl" aria-hidden="true">🏆</span>
    </div>

    <div class="flex flex-wrap gap-2 mb-3 mt-4">
        @foreach ($modes as $mode)
            <span class="px-3 py-1 rounded-full text-xs bg-white/5 border border-white/10 text-paper/60">
                {{ $mode->description() }}
            </span>
        @endforeach
        <span class="px-3 py-1 rounded-full text-xs bg-reward-glow/10 border border-reward-glow/20 text-reward-glow">
            episódio reivindicado +1
        </span>
    </div>

    <p class="text-xs text-paper/40 mb-6">
        Só sessões concluídas pontuam; canceladas ficam de fora. Empate é desempatado pelos
        minutos focados em sessões concluídas. Apenas contas verificadas participam.
    </p>

    <div class="space-y-2">
        @forelse ($top as $entry)
            <div wire:key="leaderboard-{{ $entry->userId }}"
                 class="flex items-center gap-3 rounded-xl border p-4 transition-all duration-200
                        {{ $entry->userId === (int) auth()->id()
                            ? 'border-focus-glow/40 bg-focus-deep/30'
                            : 'border-white/10 bg-white/5 hover:bg-white/10' }}">
                <span class="font-timer text-lg font-bold w-9 text-center shrink-0 {{ $entry->position <= 3 ? 'text-reward-glow' : 'text-paper/40' }}">
                    {{ $entry->position }}º
                </span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold truncate">
                        {{ $entry->name }}
                        @if ($entry->userId === (int) auth()->id())
                            <span class="text-xs font-normal text-focus-glow">(você)</span>
                        @endif
                    </p>
                    <p class="text-xs text-paper/40">
                        {{ $entry->focusMinutes }} {{ $entry->focusMinutes === 1 ? 'minuto focado' : 'minutos focados' }}
                    </p>
                </div>
                <span class="font-timer text-xl font-bold text-reward-glow shrink-0">
                    {{ $entry->points }}<span class="text-xs font-normal text-paper/40"> pts</span>
                </span>
            </div>
        @empty
            <p class="text-paper/40 bg-white/5 border border-white/10 rounded-2xl p-6 text-center">
                Ainda não há pontuação neste mês.<br>
                <span class="text-sm text-paper/30">Conclua uma sessão de foco para abrir o ranking.</span>
            </p>
        @endforelse
    </div>

    @if ($me && $me->position > \App\UseCases\Leaderboard\GetMonthlyLeaderboardUseCase::TOP_LIMIT)
        <div class="mt-6">
            <h3 class="text-sm font-semibold text-paper/60 mb-3 uppercase tracking-wide">Sua posição</h3>
            <div class="flex items-center gap-3 rounded-xl border border-focus-glow/40 bg-focus-deep/30 p-4">
                <span class="font-timer text-lg font-bold w-9 text-center shrink-0 text-paper/60">{{ $me->position }}º</span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold truncate">{{ $me->name }} <span class="text-xs font-normal text-focus-glow">(você)</span></p>
                    <p class="text-xs text-paper/40">{{ $me->focusMinutes }} {{ $me->focusMinutes === 1 ? 'minuto focado' : 'minutos focados' }}</p>
                </div>
                <span class="font-timer text-xl font-bold text-reward-glow shrink-0">{{ $me->points }}<span class="text-xs font-normal text-paper/40"> pts</span></span>
            </div>
        </div>
    @endif

    @if ($isOptedOut)
        <div class="mt-6 bg-white/5 border border-white/10 rounded-2xl p-4 text-sm text-paper/60">
            Você escolheu não aparecer no ranking.
            <a href="/perfil" class="text-focus-glow hover:underline">Ativar no perfil</a>
        </div>
    @elseif (! $me && $top->isNotEmpty())
        <p class="mt-6 text-sm text-paper/50">
            Você ainda não pontuou neste mês. Conclua uma sessão para entrar na disputa.
        </p>
    @endif
</div>
