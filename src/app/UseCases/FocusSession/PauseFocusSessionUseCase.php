<?php

namespace App\UseCases\FocusSession;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;

class PauseFocusSessionUseCase
{
    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {}

    public function execute(int $sessionId): bool
    {
        $session = $this->focusSessions->find($sessionId);

        if (
            ! $session
            || $session->status !== FocusSession::STATUS_IN_PROGRESS
            || $session->paused_at !== null
        ) {
            return false;
        }

        return $this->focusSessions->markPaused($sessionId, now());
    }
}
