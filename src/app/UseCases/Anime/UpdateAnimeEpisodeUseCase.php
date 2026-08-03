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
        $anime->previous_episode = null;

        // Editar pra baixo do total enquanto está "concluído" não faz sentido — sai desse estado.
        if ($anime->status === Anime::STATUS_COMPLETED && $anime->total_episodes && $episode < $anime->total_episodes) {
            $anime->status = Anime::STATUS_WATCHING;
        }

        // "Pretendo assistir" só faz sentido com 0 episódios — mantém os dois sincronizados.
        if ($episode > 0 && $anime->status === Anime::STATUS_PLAN_TO_WATCH) {
            $anime->status = Anime::STATUS_WATCHING;
        } elseif ($episode === 0 && $anime->status === Anime::STATUS_WATCHING) {
            $anime->status = Anime::STATUS_PLAN_TO_WATCH;
        }

        $this->animes->save($anime);
    }
}