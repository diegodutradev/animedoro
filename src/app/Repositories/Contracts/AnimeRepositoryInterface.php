<?php

namespace App\Repositories\Contracts;

use App\Models\Anime;
use Illuminate\Support\Collection;

interface AnimeRepositoryInterface
{
    public function find(int $id): ?Anime;

    public function findByMalId(int $malId): ?Anime;

    public function all(): Collection;

    public function watching(): Collection;

    public function create(array $data): Anime;

    public function save(Anime $anime): bool;

    public function updateStatus(int $id, string $status): void;

    /**
     * Se já existir um registro (mesmo removido), restaura e devolve como
     * está — preserva o progresso anterior, nunca sobrescreve com dados novos.
     */
    public function firstOrCreateByMalId(int $malId, array $attributes): Anime;

    public function completedCount(): int;

    public function existingMalIds(array $malIds): array;

    public function delete(int $id): void;
}