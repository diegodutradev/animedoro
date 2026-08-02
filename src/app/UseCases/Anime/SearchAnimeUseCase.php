<?php

namespace App\UseCases\Anime;

use App\Repositories\Contracts\AnimeApiRepositoryInterface;
use App\Repositories\Contracts\AnimeRepositoryInterface;

class SearchAnimeUseCase
{
    public function __construct(
        private readonly AnimeApiRepositoryInterface $animeApi,
        private readonly AnimeRepositoryInterface $animes,
    ) {
    }

    public function execute(string $query): array
    {
        $query = trim($query);

        if (mb_strlen($query) < 3) {
            return [];
        }

        $results = $this->animeApi->search($query);

        if (empty($results)) {
            return [];
        }

        $existingMalIds = $this->animes->existingMalIds(array_column($results, 'mal_id'));

        return array_map(function (array $anime) use ($existingMalIds) {
            $anime['already_added'] = in_array($anime['mal_id'], $existingMalIds, true);
            return $anime;
        }, $results);
    }
}