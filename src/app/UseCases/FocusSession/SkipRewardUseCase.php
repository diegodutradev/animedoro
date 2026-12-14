<?php

namespace App\UseCases\FocusSession;

use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;

class SkipRewardUseCase
{
    use DispatchesDomainActivity;

    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {}

    /**
     * Marca a recompensa como pulada para que a sessão não seja sugerida
     * novamente no próximo carregamento do timer.
     */
    public function execute(int $sessionId): bool
    {
        $session = $this->focusSessions->find($sessionId);

        if (! $session) {
            return false;
        }

        if (! $this->focusSessions->markRewardSkipped($sessionId)) {
            return false;
        }

        $this->recordActivity('reward.skipped', $session, [], $session->user_id);

        return true;
    }
}
