<div>
    <div class="flex items-start justify-between gap-4 mb-2">
        <div>
            <h2 class="font-display text-2xl font-bold">{{ $isAllTime ? 'Ranking geral' : 'Ranking mensal' }}</h2>
            <p class="text-sm text-paper/50 mt-1">
                {{ $isAllTime ? 'Todos os tempos' : $monthLabel }} · atualiza a cada 5 minutos
            </p>
        </div>
        <span class="text-3xl" aria-hidden="true">🏆</span>
    </div>

    <div class="inline-flex items-center gap-1 rounded-full border border-white/10 bg-white/5 p-1 mt-4 text-xs sm:text-sm"
         role="tablist"
         aria-label="Período do ranking">
        <button type="button"
                wire:click="setPeriod('{{ \App\Livewire\Leaderboard::PERIOD_MONTHLY }}')"
                role="tab"
                aria-selected="{{ $isAllTime ? 'false' : 'true' }}"
                class="px-3 sm:px-4 py-1.5 rounded-full transition-colors {{ $isAllTime ? 'text-paper/50 hover:text-paper/80' : 'bg-white/15 text-paper' }}">
            Mensal
        </button>
        <button type="button"
                wire:click="setPeriod('{{ \App\Livewire\Leaderboard::PERIOD_ALL_TIME }}')"
                role="tab"
                aria-selected="{{ $isAllTime ? 'true' : 'false' }}"
                class="px-3 sm:px-4 py-1.5 rounded-full transition-colors {{ $isAllTime ? 'bg-white/15 text-paper' : 'text-paper/50 hover:text-paper/80' }}">
            Geral
        </button>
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
        @if ($isAllTime)
            Soma de todas as sessões concluídas e episódios reivindicados desde o início.
            Canceladas ficam de fora. Empate é desempatado pelos minutos focados em sessões
            concluídas. Apenas contas verificadas participam.
        @else
            Só sessões concluídas pontuam; canceladas ficam de fora. Empate é desempatado pelos
            minutos focados em sessões concluídas. Apenas contas verificadas participam.
        @endif
    </p>

    <div class="space-y-2">
        @forelse ($top as $entry)
            <div wire:key="leaderboard-{{ $period }}-{{ $entry->userId }}"
                 class="flex items-center gap-2.5 sm:gap-4 rounded-xl border p-3 sm:p-4 transition-all duration-200
                        {{ $entry->userId === (int) auth()->id()
                            ? 'border-focus-glow/40 bg-focus-deep/30'
                            : 'border-white/10 bg-white/5 hover:bg-white/10' }}">
                <span class="font-timer text-base sm:text-lg font-bold w-6 sm:w-9 text-center shrink-0 {{ $entry->position <= 3 ? 'text-reward-glow' : 'text-paper/40' }}">
                    {{ $entry->position }}º
                </span>
                <img src="{{ $entry->avatar->url() }}"
                     alt=""
                     loading="lazy"
                     width="64"
                     height="64"
                     class="h-12 w-12 sm:h-16 sm:w-16 shrink-0 rounded-full object-cover ring-2 {{ $entry->position <= 3 ? 'ring-reward-glow/70 shadow-lg shadow-reward-glow/20' : 'ring-white/15' }}">
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-sm leading-tight break-words sm:text-lg sm:truncate">
                        {{ $entry->name }}
                        @if ($entry->userId === (int) auth()->id())
                            <span class="text-xs font-normal text-focus-glow">(você)</span>
                        @endif
                    </p>
                    <p class="text-[11px] sm:text-xs text-paper/40 mt-0.5">
                        {{ $entry->focusMinutes }} {{ $entry->focusMinutes === 1 ? 'minuto focado' : 'minutos focados' }}
                    </p>
                </div>
                <span class="font-timer text-lg sm:text-2xl font-bold text-reward-glow shrink-0">
                    {{ $entry->points }}<span class="text-[10px] sm:text-xs font-normal text-paper/40"> pts</span>
                </span>
            </div>
        @empty
            <p class="text-paper/40 bg-white/5 border border-white/10 rounded-2xl p-6 text-center">
                @if ($isAllTime)
                    Ainda não há pontuação no ranking geral.<br>
                    <span class="text-sm text-paper/30">Conclua uma sessão de foco para abrir o ranking.</span>
                @else
                    Ainda não há pontuação neste mês.<br>
                    <span class="text-sm text-paper/30">Conclua uma sessão de foco para abrir o ranking.</span>
                @endif
            </p>
        @endforelse
    </div>

    @if ($me && ! $top->contains('userId', $me->userId))
        <div class="mt-6">
            <h3 class="text-sm font-semibold text-paper/60 mb-3 uppercase tracking-wide">Sua posição</h3>
            <div class="flex items-center gap-2.5 sm:gap-4 rounded-xl border border-focus-glow/40 bg-focus-deep/30 p-3 sm:p-4">
                <span class="font-timer text-base sm:text-lg font-bold w-6 sm:w-9 text-center shrink-0 text-paper/60">{{ $me->position }}º</span>
                <img src="{{ $me->avatar->url() }}"
                     alt=""
                     width="64"
                     height="64"
                     class="h-12 w-12 sm:h-16 sm:w-16 shrink-0 rounded-full object-cover ring-2 ring-focus-glow/70 shadow-lg shadow-focus-glow/20">
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-sm sm:text-lg leading-tight break-words sm:truncate">{{ $me->name }} <span class="text-xs font-normal text-focus-glow">(você)</span></p>
                    <p class="text-[11px] sm:text-xs text-paper/40 mt-0.5">{{ $me->focusMinutes }} {{ $me->focusMinutes === 1 ? 'minuto focado' : 'minutos focados' }}</p>
                </div>
                <span class="font-timer text-lg sm:text-2xl font-bold text-reward-glow shrink-0">{{ $me->points }}<span class="text-[10px] sm:text-xs font-normal text-paper/40"> pts</span></span>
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
            @if ($isAllTime)
                Você ainda não pontuou no ranking geral. Conclua uma sessão para entrar na disputa.
            @else
                Você ainda não pontuou neste mês. Conclua uma sessão para entrar na disputa.
            @endif
        </p>
    @endif
</div>
