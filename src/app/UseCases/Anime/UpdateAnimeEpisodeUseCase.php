<?php

namespace App\UseCases\Anime;

use App\Domain\AnimeStatusTransitions;
use App\Repositories\Contracts\AnimeRepositoryInterface;

class UpdateAnimeEpisodeUseCase
{
    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
    ) {}

    public function execute(int $animeId, int $episode): void
    {
        $anime = $this->animes->find($animeId);

        if (! $anime) {
            return;
        }

        AnimeStatusTransitions::applyEpisodeProgress($anime, $episode);

        $this->animes->save($anime);
    }
}
