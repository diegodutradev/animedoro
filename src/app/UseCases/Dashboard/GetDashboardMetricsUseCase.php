<?php

namespace App\UseCases\Dashboard;

use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;

class GetDashboardMetricsUseCase
{
    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
        private readonly AnimeRepositoryInterface $animes,
    ) {}

    public function execute(): array
    {
        $completed = $this->focusSessions->completedSessionsCount();
        $cancelled = $this->focusSessions->cancelledSessionsCount();
        $totalSessions = $completed + $cancelled;

        return [
            'totalFocusMinutes' => $this->focusSessions->totalFocusMinutes(),
            'totalEpisodesWatched' => $this->focusSessions->totalEpisodesWatched(),
            'completedAnimesCount' => $this->animes->completedCount(),
            'recentSessions' => $this->focusSessions->paginate(),
            'completionRate' => $totalSessions > 0 ? (int) round(($completed / $totalSessions) * 100) : 0,
            'totalSessions' => $totalSessions,
            'completedSessions' => $completed,
            'cancelledSessions' => $cancelled,
        ];
    }
}
