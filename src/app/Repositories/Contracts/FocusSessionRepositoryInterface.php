<?php

namespace App\Repositories\Contracts;

use App\Models\FocusSession;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface FocusSessionRepositoryInterface
{
    public function find(int $id): ?FocusSession;

    public function findActive(): ?FocusSession;

    public function create(array $data): FocusSession;

    /**
     * Cria a sessão apenas se o usuário não tiver outra em andamento.
     * A verificação e a escrita acontecem na mesma transação, com lock.
     */
    public function createIfNoActive(array $data): ?FocusSession;

    public function markPaused(int $id, CarbonInterface $pausedAt): bool;

    public function markResumed(int $id, int $totalPausedSeconds): bool;

    public function markCancelled(int $id, CarbonInterface $endedAt, int $totalPausedSeconds): bool;

    public function markCompleted(int $id, CarbonInterface $endedAt): bool;

    public function claimReward(int $id, int $animeId, int $episodeNumber): bool;

    public function markRewardSkipped(int $id): bool;

    public function paginate(int $perPage = 10): LengthAwarePaginator;

    public function totalFocusMinutes(): int;

    public function totalEpisodesWatched(): int;

    public function mostRecentWithAnime(): ?FocusSession;

    public function completedSessionsCount(): int;

    public function cancelledSessionsCount(): int;

    public function mostRecentUnclaimedCompletion(): ?FocusSession;
}
