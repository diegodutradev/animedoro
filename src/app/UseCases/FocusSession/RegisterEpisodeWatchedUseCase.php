<?php

namespace App\UseCases\FocusSession;

use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use RuntimeException;

class RegisterEpisodeWatchedUseCase
{
    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {
    }

    public function execute(int $sessionId, int $animeId, int $episodeNumber): void
    {
        $anime = $this->animes->find($animeId);

        if (! $anime) {
            throw new RuntimeException("Anime {$animeId} não encontrado.");
        }

        $anime->current_episode = max($anime->current_episode, $episodeNumber);

        if ($anime->current_episode > 0 && $anime->status === Anime::STATUS_PLAN_TO_WATCH) {
            $anime->status = Anime::STATUS_WATCHING;
        }

        if ($anime->total_episodes && $anime->current_episode >= $anime->total_episodes) {
            $anime->status = Anime::STATUS_COMPLETED;
        }

        $this->animes->save($anime);

        $this->focusSessions->update($sessionId, [
            'anime_id' => $anime->id,
            'episode_watched' => $episodeNumber,
        ]);
    }
}