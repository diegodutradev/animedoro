<?php

namespace App\UseCases\Dashboard;

use App\Domain\RankingMomentum;
use App\DTO\RankingProgress;
use App\UseCases\Leaderboard\GetAllTimeLeaderboardUseCase;
use App\UseCases\Leaderboard\GetMonthlyLeaderboardUseCase;

class GetDashboardRankingUseCase
{
    public function __construct(
        private readonly GetMonthlyLeaderboardUseCase $monthly,
        private readonly GetAllTimeLeaderboardUseCase $allTime,
    ) {}

    /**
     * @return array{monthLabel: string, monthlyRanking: RankingProgress, allTimeRanking: RankingProgress}
     */
    public function execute(int $userId, bool $showInRanking): array
    {
        $optedOut = ! $showInRanking;
        $monthly = $this->monthly->execute($userId);
        $allTime = $this->allTime->execute($userId);

        return [
            'monthLabel' => $monthly['monthLabel'],
            'monthlyRanking' => RankingMomentum::fromStandings($monthly['top'], $monthly['me'], $optedOut),
            'allTimeRanking' => RankingMomentum::fromStandings($allTime['top'], $allTime['me'], $optedOut),
        ];
    }
}
