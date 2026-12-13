<?php

namespace App\UseCases\Anime;

use App\Domain\AnimeStatusTransitions;
use App\Repositories\Contracts\AnimeRepositoryInterface;

class UpdateAnimeStatusUseCase
{
    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
    ) {}

    public function execute(int $animeId, string $status): void
    {
        // Valida antes de consultar o banco: status forjado nunca chega na persistência.
        AnimeStatusTransitions::assertValidStatus($status);

        $anime = $this->animes->find($animeId);

        if (! $anime) {
            return;
        }

        AnimeStatusTransitions::applyManualStatus($anime, $status);

        $this->animes->save($anime);
    }
}
