<?php

namespace App\Repositories\Contracts;

interface AnimeApiRepositoryInterface
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function search(string $query, int $limit = 10): array;

    public function findByMalId(int $malId): ?array;
}
