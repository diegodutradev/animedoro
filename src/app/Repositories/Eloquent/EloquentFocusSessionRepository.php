<?php

namespace App\Repositories\Eloquent;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class EloquentFocusSessionRepository implements FocusSessionRepositoryInterface
{
    public function find(int $id): ?FocusSession
    {
        return FocusSession::where('user_id', Auth::id())->find($id);
    }

    public function findActive(): ?FocusSession
    {
        return FocusSession::where('user_id', Auth::id())
            ->where('status', FocusSession::STATUS_IN_PROGRESS)
            ->latest('started_at')
            ->first();
    }

    public function create(array $data): FocusSession
    {
        return FocusSession::create([...$data, 'user_id' => Auth::id()]);
    }

    public function update(int $id, array $data): void
    {
        FocusSession::where('user_id', Auth::id())->where('id', $id)->update($data);
    }

    public function paginate(int $perPage = 10): LengthAwarePaginator
    {
        return FocusSession::where('user_id', Auth::id())
            ->with('anime')
            ->whereIn('status', [FocusSession::STATUS_COMPLETED, FocusSession::STATUS_CANCELLED])
            ->latest('started_at')
            ->paginate($perPage);
    }

    public function totalFocusMinutes(): int
    {
        $total = FocusSession::where('user_id', Auth::id())
            ->whereIn('status', [FocusSession::STATUS_COMPLETED, FocusSession::STATUS_CANCELLED])
            ->whereNotNull('ended_at')
            ->selectRaw('SUM(GREATEST(0, TIMESTAMPDIFF(SECOND, started_at, ended_at) - total_paused_seconds)) as total_seconds')
            ->value('total_seconds');

        return (int) round(($total ?? 0) / 60);
    }

    public function totalEpisodesWatched(): int
    {
        return FocusSession::where('user_id', Auth::id())->whereNotNull('episode_watched')->count();
    }

    public function mostRecentWithAnime(): ?FocusSession
    {
        return FocusSession::where('user_id', Auth::id())
            ->with('anime')
            ->whereNotNull('anime_id')
            ->latest('started_at')
            ->first();
    }

    public function completedSessionsCount(): int
    {
        return FocusSession::where('user_id', Auth::id())->where('status', FocusSession::STATUS_COMPLETED)->count();
    }

    public function cancelledSessionsCount(): int
    {
        return FocusSession::where('user_id', Auth::id())->where('status', FocusSession::STATUS_CANCELLED)->count();
    }

    public function mostRecentUnclaimedCompletion(): ?FocusSession
    {
        return FocusSession::where('user_id', Auth::id())
            ->where('status', FocusSession::STATUS_COMPLETED)
            ->whereNull('anime_id')
            ->where('ended_at', '>=', now()->subHours(6))
            ->latest('ended_at')
            ->first();
    }
}