<?php

namespace App\Repositories\Eloquent;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\Repositories\Eloquent\Concerns\RequiresAuthenticatedUser;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class EloquentFocusSessionRepository implements FocusSessionRepositoryInterface
{
    use RequiresAuthenticatedUser;

    public function find(int $id): ?FocusSession
    {
        return FocusSession::where('user_id', $this->userId())->find($id);
    }

    public function findActive(): ?FocusSession
    {
        return FocusSession::where('user_id', $this->userId())
            ->where('status', FocusSession::STATUS_IN_PROGRESS)
            ->latest('started_at')
            ->first();
    }

    public function create(array $data): FocusSession
    {
        return FocusSession::create([...$data, 'user_id' => $this->userId()]);
    }

    public function createIfNoActive(array $data): ?FocusSession
    {
        $userId = $this->userId();

        try {
            return DB::transaction(function () use ($data, $userId) {
                // O lock na linha do usuário serializa dois "start" concorrentes.
                DB::table('users')->where('id', $userId)->lockForUpdate()->first();

                $hasActive = FocusSession::where('user_id', $userId)
                    ->where('status', FocusSession::STATUS_IN_PROGRESS)
                    ->exists();

                if ($hasActive) {
                    return null;
                }

                return FocusSession::create([...$data, 'user_id' => $userId]);
            });
        } catch (UniqueConstraintViolationException) {
            // O índice único (user_id, active_slot) é a última barreira caso
            // duas transações ainda tentem criar a sessão ao mesmo tempo.
            return null;
        }
    }

    public function markPaused(int $id, CarbonInterface $pausedAt): bool
    {
        return FocusSession::where('user_id', $this->userId())
            ->where('id', $id)
            ->where('status', FocusSession::STATUS_IN_PROGRESS)
            ->whereNull('paused_at')
            ->update(['paused_at' => $pausedAt]) > 0;
    }

    public function markResumed(int $id, int $totalPausedSeconds): bool
    {
        return FocusSession::where('user_id', $this->userId())
            ->where('id', $id)
            ->where('status', FocusSession::STATUS_IN_PROGRESS)
            ->whereNotNull('paused_at')
            ->update([
                'paused_at' => null,
                'total_paused_seconds' => max(0, $totalPausedSeconds),
            ]) > 0;
    }

    public function markCancelled(int $id, CarbonInterface $endedAt, int $totalPausedSeconds): bool
    {
        return FocusSession::where('user_id', $this->userId())
            ->where('id', $id)
            ->where('status', FocusSession::STATUS_IN_PROGRESS)
            ->update([
                'status' => FocusSession::STATUS_CANCELLED,
                'ended_at' => $endedAt,
                'paused_at' => null,
                'total_paused_seconds' => max(0, $totalPausedSeconds),
            ]) > 0;
    }

    public function markCompleted(int $id, CarbonInterface $endedAt): bool
    {
        return FocusSession::where('user_id', $this->userId())
            ->where('id', $id)
            ->where('status', FocusSession::STATUS_IN_PROGRESS)
            ->whereNull('paused_at')
            ->update([
                'status' => FocusSession::STATUS_COMPLETED,
                'ended_at' => $endedAt,
            ]) > 0;
    }

    public function claimReward(int $id, int $animeId, int $episodeNumber): bool
    {
        return FocusSession::where('user_id', $this->userId())
            ->where('id', $id)
            ->where('status', FocusSession::STATUS_COMPLETED)
            ->whereNotNull('ended_at')
            ->whereNull('anime_id')
            ->whereNull('episode_watched')
            ->update([
                'anime_id' => $animeId,
                'episode_watched' => $episodeNumber,
                'reward_claimed_at' => now(),
            ]) > 0;
    }

    public function markRewardSkipped(int $id): bool
    {
        return FocusSession::where('user_id', $this->userId())
            ->where('id', $id)
            ->where('status', FocusSession::STATUS_COMPLETED)
            ->whereNotNull('ended_at')
            ->whereNull('anime_id')
            ->whereNull('episode_watched')
            ->whereNull('reward_claimed_at')
            ->whereNull('reward_skipped_at')
            ->update(['reward_skipped_at' => now()]) > 0;
    }

    public function paginate(int $perPage = 10): LengthAwarePaginator
    {
        return FocusSession::where('user_id', $this->userId())
            ->with('anime')
            ->whereIn('status', [FocusSession::STATUS_COMPLETED, FocusSession::STATUS_CANCELLED])
            ->latest('started_at')
            ->paginate($perPage);
    }

    public function totalFocusMinutes(): int
    {
        $total = FocusSession::where('user_id', $this->userId())
            ->whereIn('status', [FocusSession::STATUS_COMPLETED, FocusSession::STATUS_CANCELLED])
            ->whereNotNull('ended_at')
            ->selectRaw('SUM(GREATEST(0, TIMESTAMPDIFF(SECOND, started_at, ended_at) - total_paused_seconds)) as total_seconds')
            ->value('total_seconds');

        return (int) round(($total ?? 0) / 60);
    }

    public function totalEpisodesWatched(): int
    {
        return FocusSession::where('user_id', $this->userId())->whereNotNull('episode_watched')->count();
    }

    public function mostRecentWithAnime(): ?FocusSession
    {
        return FocusSession::where('user_id', $this->userId())
            ->with('anime')
            ->whereNotNull('anime_id')
            // A relação usa withTrashed() para preservar o histórico, mas a
            // sugestão de recompensa não pode apontar para anime removido.
            ->whereHas('anime', fn ($query) => $query->whereNull('animes.deleted_at'))
            ->latest('started_at')
            ->first();
    }

    public function completedSessionsCount(): int
    {
        return FocusSession::where('user_id', $this->userId())->where('status', FocusSession::STATUS_COMPLETED)->count();
    }

    public function cancelledSessionsCount(): int
    {
        return FocusSession::where('user_id', $this->userId())->where('status', FocusSession::STATUS_CANCELLED)->count();
    }

    public function mostRecentUnclaimedCompletion(): ?FocusSession
    {
        return FocusSession::where('user_id', $this->userId())
            ->where('status', FocusSession::STATUS_COMPLETED)
            ->whereNotNull('ended_at')
            ->whereNull('anime_id')
            ->whereNull('episode_watched')
            ->whereNull('reward_claimed_at')
            ->whereNull('reward_skipped_at')
            ->where('ended_at', '>=', now()->subHours(6))
            ->latest('ended_at')
            ->first();
    }
}
