<div>
    <h2 class="text-lg font-semibold mb-4">Minhas métricas</h2>

    <div class="grid grid-cols-3 gap-3 mb-8">
        <div class="bg-zinc-900 rounded-lg p-4 text-center">
            <p class="text-2xl font-bold">{{ intdiv($totalFocusMinutes, 60) }}h{{ str_pad($totalFocusMinutes % 60, 2, '0', STR_PAD_LEFT) }}</p>
            <p class="text-xs text-zinc-500 mt-1">tempo focado</p>
        </div>
        <div class="bg-zinc-900 rounded-lg p-4 text-center">
            <p class="text-2xl font-bold">{{ $totalEpisodesWatched }}</p>
            <p class="text-xs text-zinc-500 mt-1">episódios assistidos</p>
        </div>
        <div class="bg-zinc-900 rounded-lg p-4 text-center">
            <p class="text-2xl font-bold">{{ $completedAnimesCount }}</p>
            <p class="text-xs text-zinc-500 mt-1">animes concluídos</p>
        </div>
    </div>

    <h3 class="text-sm font-semibold text-zinc-400 mb-3">Histórico recente</h3>

    @if ($recentSessions->isEmpty())
        <p class="text-zinc-500">Nenhuma sessão registrada ainda.</p>
    @else
        <div class="space-y-2">
            @foreach ($recentSessions as $session)
                <div class="flex items-center justify-between bg-zinc-900 rounded-lg p-3 text-sm">
                    <div>
                        <p>{{ $session->durationInMinutes() }} min focados</p>
                        <p class="text-zinc-500">
                            @if ($session->anime)
                                {{ $session->anime->title }} — ep. {{ $session->episode_watched }}
                            @else
                                sem anime vinculado
                            @endif
                        </p>
                    </div>
                    <span class="px-2 py-1 rounded text-xs {{ $session->status === 'completed' ? 'bg-emerald-900 text-emerald-300' : 'bg-zinc-800 text-zinc-400' }}">
                        {{ $session->status === 'completed' ? 'concluída' : 'cancelada' }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>