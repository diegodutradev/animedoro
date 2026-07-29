<?php

namespace App\Repositories\Jikan;

use App\Repositories\Contracts\AnimeApiRepositoryInterface;
use App\Services\JikanApiService;

class JikanAnimeApiRepository implements AnimeApiRepositoryInterface
{
    public function __construct(
        private readonly JikanApiService $jikan,
    ) {
    }

    public function search(string $query, int $limit = 10): array
    {
        return $this->jikan->searchAnime($query, $limit);
    }

    public function findByMalId(int $malId): ?array
    {
        return $this->jikan->getAnimeById($malId);
    }
}