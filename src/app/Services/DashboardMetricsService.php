<?php

namespace App\Services;

use App\Models\Anime;
use App\Models\FocusSession;
use Illuminate\Support\Collection;

class DashboardMetricsService
{
    public function totalFocusMinutes(): int
    {
        $total = FocusSession::where('status', FocusSession::STATUS_COMPLETED)
            ->whereNotNull('ended_at')
            ->selectRaw('SUM(TIMESTAMPDIFF(MINUTE, started_at, ended_at)) as total')
            ->value('total');

        return (int) ($total ?? 0);
    }

    public function totalEpisodesWatched(): int
    {
        return FocusSession::whereNotNull('episode_watched')->count();
    }

    public function completedAnimesCount(): int
    {
        return Anime::where('status', Anime::STATUS_COMPLETED)->count();
    }

    public function recentSessions(int $limit = 10): Collection
    {
        return FocusSession::with('anime')
            ->whereIn('status', [FocusSession::STATUS_COMPLETED, FocusSession::STATUS_CANCELLED])
            ->latest('started_at')
            ->limit($limit)
            ->get();
    }
}