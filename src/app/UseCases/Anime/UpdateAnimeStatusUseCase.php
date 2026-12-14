<?php

namespace App\UseCases\Anime;

use App\Domain\AnimeStatusTransitions;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;

class UpdateAnimeStatusUseCase
{
    use DispatchesDomainActivity;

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

        $previousStatus = $anime->status;

        AnimeStatusTransitions::applyManualStatus($anime, $status);

        $this->animes->save($anime);

        $this->recordActivity('anime.status_changed', $anime, [
            'from' => $previousStatus,
            'to' => $anime->status,
        ], $anime->user_id);
    }
}
