<?php

namespace App\Repositories\Contracts;

use App\Models\FocusSession;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface FocusSessionRepositoryInterface
{
    public function find(int $id): ?FocusSession;

    public function findActive(): ?FocusSession;

    public function create(array $data): FocusSession;

    public function update(int $id, array $data): void;

    public function paginate(int $perPage = 10): LengthAwarePaginator;

    public function totalFocusMinutes(): int;

    public function totalEpisodesWatched(): int;

    public function mostRecentWithAnime(): ?FocusSession;

    public function completedSessionsCount(): int;

    public function cancelledSessionsCount(): int;

    public function mostRecentUnclaimedCompletion(): ?FocusSession;
}