<?php

namespace App\UseCases\Dashboard;

use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;

class GetDashboardMetricsUseCase
{
    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
        private readonly AnimeRepositoryInterface $animes,
    ) {
    }

    public function execute(): array
    {
        return [
            'totalFocusMinutes' => $this->focusSessions->totalFocusMinutes(),
            'totalEpisodesWatched' => $this->focusSessions->totalEpisodesWatched(),
            'completedAnimesCount' => $this->animes->completedCount(),
            'recentSessions' => $this->focusSessions->recent(),
        ];
    }
}