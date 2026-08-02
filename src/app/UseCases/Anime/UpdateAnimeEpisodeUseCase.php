<?php

namespace App\UseCases\Anime;

use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;

class UpdateAnimeEpisodeUseCase
{
    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
    ) {
    }

    public function execute(int $animeId, int $episode): void
    {
        $anime = $this->animes->find($animeId);

        if (! $anime) {
            return;
        }

        $episode = max(0, $episode);

        if ($anime->total_episodes) {
            $episode = min($episode, $anime->total_episodes);
        }

        $anime->current_episode = $episode;
        $anime->previous_episode = null; // edição manual invalida qualquer "desfazer" pendente

        // Editar pra baixo do total enquanto está "concluído" não faz sentido — volta pra assistindo.
        if ($anime->status === Anime::STATUS_COMPLETED && $anime->total_episodes && $episode < $anime->total_episodes) {
            $anime->status = Anime::STATUS_WATCHING;
        }

        $this->animes->save($anime);
    }
}