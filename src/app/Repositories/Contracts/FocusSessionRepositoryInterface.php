<?php

namespace App\Repositories\Contracts;

use App\Models\FocusSession;
use Illuminate\Support\Collection;

interface FocusSessionRepositoryInterface
{
    public function find(int $id): ?FocusSession;

    public function findActive(): ?FocusSession;

    public function create(array $data): FocusSession;

    public function update(int $id, array $data): void;

    public function recent(int $limit = 10): Collection;

    public function totalFocusMinutes(): int;

    public function totalEpisodesWatched(): int;

    public function mostRecentWithAnime(): ?FocusSession;

    public function completedSessionsCount(): int;

    public function cancelledSessionsCount(): int;
}