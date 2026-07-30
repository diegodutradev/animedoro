<?php

namespace App\Repositories\Eloquent;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentFocusSessionRepository implements FocusSessionRepositoryInterface
{
    public function find(int $id): ?FocusSession
    {
        return FocusSession::find($id);
    }

    public function findActive(): ?FocusSession
    {
        return FocusSession::where('status', FocusSession::STATUS_IN_PROGRESS)
            ->latest('started_at')
            ->first();
    }

    public function create(array $data): FocusSession
    {
        return FocusSession::create($data);
    }

    public function update(int $id, array $data): void
    {
        FocusSession::where('id', $id)->update($data);
    }

    public function recent(int $limit = 10): Collection
    {
        return FocusSession::with('anime')
            ->whereIn('status', [FocusSession::STATUS_COMPLETED, FocusSession::STATUS_CANCELLED])
            ->latest('started_at')
            ->limit($limit)
            ->get();
    }

    public function totalFocusMinutes(): int
    {
        $total = FocusSession::whereIn('status', [FocusSession::STATUS_COMPLETED, FocusSession::STATUS_CANCELLED])
            ->whereNotNull('ended_at')
            ->selectRaw('SUM(TIMESTAMPDIFF(MINUTE, started_at, ended_at)) as total')
            ->value('total');

        return (int) ($total ?? 0);
    }

    public function totalEpisodesWatched(): int
    {
        return FocusSession::whereNotNull('episode_watched')->count();
    }

    public function mostRecentWithAnime(): ?FocusSession
    {
        return FocusSession::with('anime')
            ->whereNotNull('anime_id')
            ->latest('started_at')
            ->first();
    }
}