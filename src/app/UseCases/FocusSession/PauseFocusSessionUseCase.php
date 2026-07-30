<?php

namespace App\UseCases\FocusSession;

use App\Repositories\Contracts\FocusSessionRepositoryInterface;

class PauseFocusSessionUseCase
{
    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {
    }

    public function execute(int $sessionId): void
    {
        $this->focusSessions->update($sessionId, [
            'paused_at' => now(),
        ]);
    }
}