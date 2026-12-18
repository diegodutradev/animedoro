<?php

namespace App\Repositories\Contracts;

use App\Models\Anime;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface AnimeRepositoryInterface
{
    public function find(int $id): ?Anime;

    public function findForUpdate(int $id): ?Anime;

    public function findByMalId(int $malId): ?Anime;

    public function paginate(?string $statusFilter = null, int $perPage = 6): LengthAwarePaginator;

    public function availableToWatch(): Collection;

    public function findAvailableToWatch(int $id): ?Anime;

    public function create(array $data): Anime;

    public function save(Anime $anime): bool;

    public function firstOrCreateByMalId(int $malId, array $attributes): Anime;

    public function completedCount(): int;

    public function existingMalIds(array $malIds): array;

    public function delete(int $id): void;

    public function hasAny(): bool;
}
