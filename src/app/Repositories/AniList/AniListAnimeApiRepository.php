<?php

namespace App\Repositories\AniList;

use App\Repositories\Contracts\AnimeApiRepositoryInterface;
use App\Services\AniListApiService;

class AniListAnimeApiRepository implements AnimeApiRepositoryInterface
{
    public function __construct(
        private readonly AniListApiService $aniList,
    ) {
    }

    public function search(string $query, int $limit = 10): array
    {
        return $this->aniList->searchAnime($query, $limit);
    }

    public function findByMalId(int $malId): ?array
    {
        return $this->aniList->getAnimeByMalId($malId);
    }
}