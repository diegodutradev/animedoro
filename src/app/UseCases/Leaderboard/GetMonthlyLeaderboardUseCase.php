<?php

namespace App\UseCases\Leaderboard;

use App\DTO\LeaderboardEntry;
use App\Repositories\Contracts\LeaderboardRepositoryInterface;
use App\Support\LeaderboardCache;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GetMonthlyLeaderboardUseCase
{
    public const TOP_LIMIT = 50;

    public function __construct(
        private readonly LeaderboardRepositoryInterface $leaderboard,
    ) {}

    /**
     * @return array{monthLabel: string, top: Collection<int, LeaderboardEntry>, me: ?LeaderboardEntry}
     */
    public function execute(int $userId): array
    {
        // O mês é o de São Paulo, mas os limites são enviados em UTC porque o
        // banco grava `ended_at` no timezone da aplicação (UTC).
        $now = CarbonImmutable::now(LeaderboardCache::TIMEZONE);
        $from = $now->startOfMonth()->utc();
        $to = $now->addMonthNoOverflow()->startOfMonth()->utc();
        $monthKey = LeaderboardCache::monthKey($now);

        $topRows = Cache::remember(
            LeaderboardCache::topKey($monthKey),
            LeaderboardCache::TTL_SECONDS,
            fn () => $this->leaderboard->top($from, $to, self::TOP_LIMIT)
                ->map(fn (LeaderboardEntry $entry) => $entry->toCacheArray())
                ->all(),
        );

        $top = collect($topRows)
            ->map(fn (array $row) => LeaderboardEntry::fromCacheArray($row))
            ->values();

        // Quem está no top 50 não precisa de uma segunda consulta: a posição já
        // veio na lista compartilhada. Só quem ficou de fora consulta a própria.
        $me = $top->firstWhere('userId', $userId);

        if (! $me) {
            $meRow = Cache::remember(
                LeaderboardCache::userKey($monthKey, $userId),
                LeaderboardCache::TTL_SECONDS,
                fn () => $this->leaderboard->forUser($from, $to, $userId)?->toCacheArray(),
            );

            $me = $meRow === null ? null : LeaderboardEntry::fromCacheArray($meRow);
        }

        return [
            'monthLabel' => Str::ucfirst(
                $now->locale('pt_BR')->translatedFormat('F \d\e Y'),
            ),
            'top' => $top,
            'me' => $me,
        ];
    }
}
