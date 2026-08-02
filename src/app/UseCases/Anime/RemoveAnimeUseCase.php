<?php

namespace App\UseCases\Anime;

use App\Repositories\Contracts\AnimeRepositoryInterface;

class RemoveAnimeUseCase
{
    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
    ) {
    }

    public function execute(int $animeId): void
    {
        $this->animes->delete($animeId);
    }
}