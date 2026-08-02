<?php

namespace App\UseCases\Anime;

use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;

class UpdateAnimeStatusUseCase
{
    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
    ) {
    }

    public function execute(int $animeId, string $status): void
    {
        $anime = $this->animes->find($animeId);

        if (! $anime) {
            return;
        }

        $wasCompleted = $anime->status === Anime::STATUS_COMPLETED;
        $anime->status = $status;

        if ($status === Anime::STATUS_COMPLETED && ! $wasCompleted && $anime->total_episodes) {
            // Guarda onde estava antes de completar manualmente, pra dar pra desfazer.
            $anime->previous_episode = $anime->current_episode;
            $anime->current_episode = $anime->total_episodes;
        } elseif ($status !== Anime::STATUS_COMPLETED && $wasCompleted && $anime->previous_episode !== null) {
            // Só restaura se a conclusão tinha sido manual (previous_episode setado).
            // Se completou de verdade assistindo tudo pelo Animedoro, não tem o que desfazer.
            $anime->current_episode = $anime->previous_episode;
            $anime->previous_episode = null;
        }

        $this->animes->save($anime);
    }
}