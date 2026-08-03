<?php

namespace App\UseCases\FocusSession;

use App\Repositories\Contracts\AnimeRepositoryInterface;

class CheckFocusEligibilityUseCase
{
    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
    ) {
    }

    /**
     * @return array{eligible: bool, reason: ?string} reason é 'no_anime' ou 'all_completed'
     */
    public function execute(): array
    {
        if ($this->animes->availableToWatch()->isNotEmpty()) {
            return ['eligible' => true, 'reason' => null];
        }

        return [
            'eligible' => false,
            'reason' => $this->animes->hasAny() ? 'all_completed' : 'no_anime',
        ];
    }
}