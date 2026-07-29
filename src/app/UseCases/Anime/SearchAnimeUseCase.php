<?php

namespace App\UseCases\Anime;

use App\Repositories\Contracts\AnimeApiRepositoryInterface;

class SearchAnimeUseCase
{
    public function __construct(
        private readonly AnimeApiRepositoryInterface $animeApi,
    ) {
    }

    public function execute(string $query): array
    {
        $query = trim($query);

        if (mb_strlen($query) < 3) {
            return [];
        }

        return $this->animeApi->search($query);
    }
}