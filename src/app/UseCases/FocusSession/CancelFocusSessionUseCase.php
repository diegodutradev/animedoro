<?php

namespace App\UseCases\FocusSession;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;

class CancelFocusSessionUseCase
{
    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {
    }

    public function execute(int $sessionId): void
    {
        $this->focusSessions->update($sessionId, [
            'status' => FocusSession::STATUS_CANCELLED,
            'ended_at' => now(),
        ]);
    }
}