<?php

namespace App\Repositories\Eloquent;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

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

    public function paginate(int $perPage = 10): LengthAwarePaginator
    {
        return FocusSession::with('anime')
            ->whereIn('status', [FocusSession::STATUS_COMPLETED, FocusSession::STATUS_CANCELLED])
            ->latest('started_at')
            ->paginate($perPage);
    }

    public function totalFocusMinutes(): int
    {
        $total = FocusSession::whereIn('status', [FocusSession::STATUS_COMPLETED, FocusSession::STATUS_CANCELLED])
            ->whereNotNull('ended_at')
            ->selectRaw('SUM(GREATEST(0, TIMESTAMPDIFF(SECOND, started_at, ended_at) - total_paused_seconds)) as total_seconds')
            ->value('total_seconds');

        return (int) round(($total ?? 0) / 60);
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

    public function completedSessionsCount(): int
    {
        return FocusSession::where('status', FocusSession::STATUS_COMPLETED)->count();
    }

    public function cancelledSessionsCount(): int
    {
        return FocusSession::where('status', FocusSession::STATUS_CANCELLED)->count();
    }
}