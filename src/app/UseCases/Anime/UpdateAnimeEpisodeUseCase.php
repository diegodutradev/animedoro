<?php

namespace App\UseCases\Anime;

use App\Domain\AnimeStatusTransitions;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;

class UpdateAnimeEpisodeUseCase
{
    use DispatchesDomainActivity;

    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
    ) {}

    public function execute(int $animeId, int $episode): void
    {
        $anime = $this->animes->find($animeId);

        if (! $anime) {
            return;
        }

        $previousEpisode = $anime->current_episode;

        AnimeStatusTransitions::applyEpisodeProgress($anime, $episode);

        $this->animes->save($anime);

        $this->recordActivity('anime.episode_updated', $anime, [
            'from' => $previousEpisode,
            'to' => $anime->current_episode,
            'status' => $anime->status,
        ], $anime->user_id);
    }
}
