<?php

namespace App\UseCases\FocusSession;

use App\Repositories\Contracts\FocusSessionRepositoryInterface;

class SkipRewardUseCase
{
    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {}

    /**
     * Marca a recompensa como pulada para que a sessão não seja sugerida
     * novamente no próximo carregamento do timer.
     */
    public function execute(int $sessionId): bool
    {
        return $this->focusSessions->markRewardSkipped($sessionId);
    }
}
