<?php

namespace App\UseCases\Anime;

use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;

class RemoveAnimeUseCase
{
    use DispatchesDomainActivity;

    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
    ) {}

    public function execute(int $animeId): void
    {
        $anime = $this->animes->find($animeId);

        if (! $anime) {
            return;
        }

        $this->recordActivity('anime.removed', $anime, [
            'title' => $anime->title,
        ], $anime->user_id);

        $this->animes->delete($animeId);
    }
}
