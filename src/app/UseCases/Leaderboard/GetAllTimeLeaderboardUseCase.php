<?php

namespace App\UseCases\Leaderboard;

use App\DTO\LeaderboardEntry;
use App\Repositories\Contracts\LeaderboardRepositoryInterface;
use App\Support\LeaderboardCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class GetAllTimeLeaderboardUseCase
{
    public const TOP_LIMIT = 50;

    public function __construct(
        private readonly LeaderboardRepositoryInterface $leaderboard,
    ) {}

    /**
     * @return array{top: Collection<int, LeaderboardEntry>, me: ?LeaderboardEntry}
     */
    public function execute(int $userId): array
    {
        $topRows = Cache::remember(
            LeaderboardCache::allTimeTopKey(),
            LeaderboardCache::TTL_SECONDS,
            fn () => $this->leaderboard->topAllTime(self::TOP_LIMIT)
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
                LeaderboardCache::allTimeUserKey($userId),
                LeaderboardCache::TTL_SECONDS,
                fn () => $this->leaderboard->forUserAllTime($userId)?->toCacheArray(),
            );

            $me = $meRow === null ? null : LeaderboardEntry::fromCacheArray($meRow);
        }

        return [
            'top' => $top,
            'me' => $me,
        ];
    }
}
