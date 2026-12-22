<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    @include('partials.head')
</head>
<body class="bg-ink text-paper relative min-h-screen overflow-x-hidden">
    <div class="landing-backdrop" aria-hidden="true"></div>

    <header class="relative z-10 mx-auto flex max-w-6xl items-center justify-between gap-3 px-5 py-4 sm:gap-4 sm:px-8 sm:py-6">
        <a href="{{ route('home') }}" class="group inline-flex min-w-0 items-center gap-2 font-brand text-2xl font-extrabold leading-none tracking-[-0.035em] sm:gap-3 sm:text-4xl lg:text-5xl">
            <img src="{{ asset('images/tomate-mistico.png') }}?v=2"
                 srcset="{{ asset('images/tomate-mistico.png') }}?v=2 1x, {{ asset('images/tomate-mistico-256.png') }}?v=2 2x"
                 alt=""
                 aria-hidden="true"
                 width="128"
                 height="128"
                 class="h-14 w-14 shrink-0 object-contain drop-shadow-[0_12px_28px_rgba(86,214,134,0.28)] transition-transform duration-300 group-hover:-rotate-6 group-hover:scale-105 sm:h-24 sm:w-24 lg:h-32 lg:w-32">
            <span class="truncate">Animedoro</span>
        </a>
        <nav class="flex shrink-0 items-center gap-1 text-sm sm:gap-2" aria-label="Acesso">
            <a href="#como-funciona" class="hidden px-3 py-2 text-paper/60 transition-colors hover:text-paper sm:inline-flex">Como funciona</a>
            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-3.5 py-2 text-xs font-medium text-paper transition-colors hover:border-reward-glow/50 hover:bg-white/10 sm:px-4 sm:text-sm">
                Entrar
            </a>
        </nav>
    </header>

    <main class="relative z-10">
        <section class="mx-auto grid max-w-6xl items-center gap-14 px-5 pb-16 pt-6 sm:px-8 sm:pb-20 sm:pt-10 lg:grid-cols-[1.08fr_0.92fr] lg:gap-10 lg:pb-24">
            <div>
                <p class="inline-flex items-center gap-2 font-mono text-[11px] uppercase tracking-[0.24em] text-reward-glow">
                    <span class="h-1.5 w-1.5 rounded-full bg-reward-glow" aria-hidden="true"></span>
                    Timer de foco com recompensa
                </p>
                <h1 class="mt-5 font-display text-4xl font-bold leading-[1.04] tracking-tight sm:text-5xl lg:text-6xl">
                    Foco em blocos.<br>
                    <span class="text-reward-glow">Anime</span> como recompensa.
                </h1>
                <p class="mt-6 max-w-xl text-base leading-relaxed text-paper/65 sm:text-lg">
                    O Animedoro transforma suas sessões de estudo ou trabalho em episódios.
                    Escolha <strong class="font-semibold text-paper">Easy (40 min)</strong> ou
                    <strong class="font-semibold text-paper">Hard (60 min)</strong>, conclua o bloco e
                    desbloqueie o próximo episódio do seu anime. Cada bloco também vale pontos
                    nos rankings mensal e geral.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="#criar-conta"
                       class="group inline-flex items-center justify-center gap-2 rounded-full bg-reward-glow px-7 py-3.5 font-display text-base font-semibold text-ink shadow-lg shadow-reward-glow/20 transition-all duration-200 hover:-translate-y-0.5 hover:scale-[1.02] hover:shadow-xl hover:shadow-reward-glow/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-reward-glow focus-visible:ring-offset-2 focus-visible:ring-offset-ink">
                        Criar minha conta
                        <span aria-hidden="true" class="transition-transform duration-200 group-hover:translate-y-0.5">↓</span>
                    </a>
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center justify-center rounded-full border border-white/15 px-6 py-3.5 font-display text-base font-semibold text-paper/85 transition-colors hover:border-white/30 hover:bg-white/5 hover:text-paper">
                        Entrar na minha conta
                    </a>
                </div>

                <dl class="mt-9 grid max-w-lg grid-cols-3 gap-3">
                    <div class="border-t border-white/10 pt-3">
                        <dt class="font-mono text-[10px] uppercase tracking-[0.16em] text-paper/40">Easy</dt>
                        <dd class="mt-1 font-display text-xs font-semibold sm:text-sm">40 min · +1 pt</dd>
                    </div>
                    <div class="border-t border-white/10 pt-3">
                        <dt class="font-mono text-[10px] uppercase tracking-[0.16em] text-paper/40">Hard</dt>
                        <dd class="mt-1 font-display text-xs font-semibold sm:text-sm">60 min · +2 pts</dd>
                    </div>
                    <div class="border-t border-white/10 pt-3">
                        <dt class="font-mono text-[10px] uppercase tracking-[0.16em] text-paper/40">Episódio</dt>
                        <dd class="mt-1 font-display text-xs font-semibold sm:text-sm">+1 pt no ranking</dd>
                    </div>
                </dl>
            </div>

            <div class="group/visual relative mx-auto w-full max-w-md lg:max-w-none" x-data="{ mode: 'hard' }">
                <div class="pointer-events-none absolute -inset-4 -z-10 rounded-[3rem] bg-focus-deep/70 blur-3xl sm:-inset-8" aria-hidden="true"></div>

                <div class="relative rounded-[1.75rem] border border-white/10 bg-gradient-to-b from-white/[0.07] to-white/[0.02] p-5 shadow-2xl shadow-black/50 transition-all duration-300 group-hover/visual:-rotate-1 group-hover/visual:border-focus-glow/30 sm:p-7">
                    <div class="flex items-center justify-between gap-3">
                        <p class="font-mono text-[10px] uppercase tracking-[0.22em] text-paper/45">Sessão de foco</p>
                        <span class="rounded-full border border-white/10 bg-black/20 px-2.5 py-1 font-mono text-[10px] uppercase tracking-wider text-paper/40">prévia</span>
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-1.5 rounded-2xl border border-white/10 bg-black/20 p-1.5" role="group" aria-label="Simular modo de foco">
                        <button type="button"
                                @click="mode = 'easy'"
                                :aria-pressed="mode === 'easy'"
                                :class="mode === 'easy' ? 'bg-reward-glow text-ink shadow-lg shadow-reward-glow/20' : 'text-paper/55 hover:bg-white/5 hover:text-paper/85'"
                                class="rounded-xl px-3 py-2.5 text-left transition-colors duration-200">
                            <span class="block font-display text-sm font-semibold">Easy</span>
                            <span class="block text-[11px]" :class="mode === 'easy' ? 'text-ink/70' : 'text-paper/40'">40 min · 1 ponto</span>
                        </button>
                        <button type="button"
                                @click="mode = 'hard'"
                                :aria-pressed="mode === 'hard'"
                                :class="mode === 'hard' ? 'bg-reward-glow text-ink shadow-lg shadow-reward-glow/20' : 'text-paper/55 hover:bg-white/5 hover:text-paper/85'"
                                class="rounded-xl px-3 py-2.5 text-left transition-colors duration-200">
                            <span class="block font-display text-sm font-semibold">Hard</span>
                            <span class="block text-[11px]" :class="mode === 'hard' ? 'text-ink/70' : 'text-paper/40'">60 min · 2 pontos</span>
                        </button>
                    </div>

                    <div class="relative mx-auto mt-7 flex h-48 w-48 items-center justify-center sm:h-56 sm:w-56">
                        <svg class="absolute inset-0 h-full w-full -rotate-90" viewBox="0 0 200 200" aria-hidden="true">
                            <circle cx="100" cy="100" r="90" stroke-width="6" fill="none" class="stroke-white/10" />
                            <circle cx="100" cy="100" r="90" stroke-width="6" fill="none" stroke-linecap="round"
                                    stroke-dashoffset="145"
                                    class="stroke-focus-glow timer-ring"
                                    stroke-dasharray="565.48"
                                    x-bind:stroke-dashoffset="mode === 'easy' ? 210 : 145" />
                        </svg>
                        <div class="text-center">
                            <p class="font-timer text-4xl font-bold tabular-nums tracking-tight sm:text-5xl" x-text="mode === 'easy' ? '40:00' : '60:00'">60:00</p>
                            <p class="mt-1.5 text-xs text-paper/45" x-text="mode === 'easy' ? 'Easy · 40 min · +1 pt' : 'Hard · 60 min · +2 pts'">Hard · 60 min · +2 pts</p>
                        </div>
                    </div>

                    <div class="mt-7 flex items-center gap-3 rounded-2xl border border-white/10 bg-black/20 p-3.5 transition-colors duration-300 group-hover/visual:border-reward-glow/25">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-reward-glow/15 font-mono text-[11px] font-bold tracking-wide text-reward-glow">EP</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium">Recompensa ao concluir</p>
                            <p class="text-xs text-paper/45">Próximo episódio desbloqueado</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-reward-glow/15 px-2.5 py-1 font-mono text-xs font-semibold text-reward-glow">+1 pt</span>
                    </div>
                </div>

                <div class="pointer-events-none absolute -bottom-5 -left-2 rotate-[-4deg] rounded-2xl border border-reward-glow/30 bg-reward-deep/95 px-4 py-3 shadow-xl shadow-black/40 ring-1 ring-black/30 transition-transform duration-300 group-hover/visual:-translate-y-1 group-hover/visual:rotate-0 sm:-left-6">
                    <p class="font-mono text-[9px] uppercase tracking-[0.18em] text-reward-glow/80">Recompensa desbloqueada</p>
                    <p class="mt-0.5 font-display text-sm font-semibold">Episódio 08 registrado</p>
                </div>

                <div class="pointer-events-none absolute -right-1 -top-4 rotate-[3deg] rounded-full border border-focus-glow/30 bg-focus-deep/95 px-4 py-2 text-xs shadow-xl shadow-black/40 transition-transform duration-300 group-hover/visual:rotate-0 sm:-right-4">
                    <span class="font-mono font-bold text-reward-glow">1º</span>
                    <span class="text-paper/60"> no ranking · </span>
                    <span class="font-mono text-paper">21 pts</span>
                </div>
            </div>
        </section>

        <section aria-labelledby="galeria-heading" class="relative overflow-hidden border-y border-white/10 bg-white/[0.02] py-8 sm:py-10">
            <div class="mx-auto mb-4 flex max-w-6xl items-end justify-between gap-4 px-5 sm:mb-5 sm:px-8">
                <h2 id="galeria-heading" class="font-mono text-[11px] uppercase tracking-[0.2em] text-paper/40">
                    Próximas recompensas · capas via AniList
                </h2>
                <span class="hidden text-xs text-paper/30 sm:inline">passe o mouse para pausar</span>
            </div>
            <livewire:login-showcase lazy />
        </section>

        <section id="como-funciona" aria-labelledby="como-funciona-heading" class="mx-auto max-w-6xl scroll-mt-8 px-5 py-16 sm:px-8 sm:py-20">
            <div class="max-w-2xl">
                <p class="font-mono text-[11px] uppercase tracking-[0.24em] text-focus-glow/80">Como funciona</p>
                <h2 id="como-funciona-heading" class="mt-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">
                    Do timer ao episódio, sem enrolação.
                </h2>
                <p class="mt-4 text-paper/55">
                    A regra é simples: foco primeiro, recompensa depois. Sem pontuação por clique
                    e sem atalho — só bloco concluído conta.
                </p>
            </div>

            <ol class="mt-10 grid gap-4 sm:grid-cols-3">
                <li class="group rounded-2xl border border-white/10 bg-white/[0.03] p-6 transition-all duration-300 hover:-translate-y-1 hover:border-reward-glow/40 hover:bg-white/[0.05]">
                    <span class="font-mono text-xs text-reward-glow/70 transition-colors group-hover:text-reward-glow">01</span>
                    <h3 class="mt-4 font-display text-lg font-bold">Escolha o ritmo</h3>
                    <p class="mt-2 text-sm leading-relaxed text-paper/55">
                        Easy dura 40 minutos e vale 1 ponto. Hard dura 60 minutos e vale 2.
                        O modo escolhido fica travado até o bloco terminar.
                    </p>
                </li>
                <li class="group rounded-2xl border border-white/10 bg-white/[0.03] p-6 transition-all duration-300 hover:-translate-y-1 hover:border-focus-glow/40 hover:bg-white/[0.05]">
                    <span class="font-mono text-xs text-reward-glow/70 transition-colors group-hover:text-reward-glow">02</span>
                    <h3 class="mt-4 font-display text-lg font-bold">Foque até o fim</h3>
                    <p class="mt-2 text-sm leading-relaxed text-paper/55">
                        O timer guarda o prazo no servidor, então pausa e refresh não bagunçam
                        a contagem. O tempo restante também aparece no título da aba.
                    </p>
                </li>
                <li class="group rounded-2xl border border-white/10 bg-white/[0.03] p-6 transition-all duration-300 hover:-translate-y-1 hover:border-reward-glow/40 hover:bg-white/[0.05]">
                    <span class="font-mono text-xs text-reward-glow/70 transition-colors group-hover:text-reward-glow">03</span>
                    <h3 class="mt-4 font-display text-lg font-bold">Resgate a recompensa</h3>
                    <p class="mt-2 text-sm leading-relaxed text-paper/55">
                        Bloco concluído libera o próximo episódio do seu anime e soma +1 ponto.
                        Só sessões concluídas pontuam nos rankings mensal e geral.
                    </p>
                </li>
            </ol>
        </section>

        <section id="criar-conta" aria-labelledby="criar-conta-heading" class="scroll-mt-6 border-t border-white/10 bg-white/[0.02] px-5 py-16 sm:px-8 sm:py-20">
            <div class="mx-auto max-w-md">
                <div class="mb-6 text-center">
                    <p class="font-mono text-[11px] uppercase tracking-[0.24em] text-reward-glow">Primeiro bloco</p>
                    <h2 id="criar-conta-heading" class="mt-3 font-display text-3xl font-bold tracking-tight">Crie sua conta.</h2>
                    <p class="mt-2 text-sm text-paper/50">Leva menos de um minuto. Confirmamos seu e-mail por link e você já pode iniciar o primeiro bloco.</p>
                </div>
                <livewire:register />
            </div>
        </section>
    </main>

    <footer class="relative z-10 mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-5 py-8 text-center text-xs text-paper/35 sm:flex-row sm:px-8 sm:text-left">
        <p>Animedoro — foco em blocos, episódios como recompensa.</p>
        <p>Capas de anime via AniList.</p>
    </footer>

    @livewireScripts
</body>
</html>
