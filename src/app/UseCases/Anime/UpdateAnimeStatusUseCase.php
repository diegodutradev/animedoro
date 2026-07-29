<?php

namespace App\UseCases\Anime;

use App\Repositories\Contracts\AnimeRepositoryInterface;

class UpdateAnimeStatusUseCase
{
    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
    ) {
    }

    public function execute(int $animeId, string $status): void
    {
        $this->animes->updateStatus($animeId, $status);
    }
}