<?php

namespace App\UseCases\Anime;

use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;

class SaveAnimeFromSearchUseCase
{
    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
    ) {
    }

    public function execute(array $animeData): Anime
    {
        return $this->animes->firstOrCreateByMalId($animeData['mal_id'], [
            'title' => $animeData['title'],
            'title_english' => $animeData['title_english'],
            'image_url' => $animeData['image_url'],
            'total_episodes' => $animeData['total_episodes'],
            'synopsis' => $animeData['synopsis'],
            'score' => $animeData['score'],
            'studio' => $animeData['studio'] ?? null,
            'release_date' => $animeData['release_date'] ?? null,
            'status' => Anime::STATUS_PLAN_TO_WATCH,
        ]);
    }
}