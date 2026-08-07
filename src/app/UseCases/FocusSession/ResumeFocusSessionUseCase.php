<?php

namespace App\UseCases\FocusSession;

use App\Repositories\Contracts\FocusSessionRepositoryInterface;

class ResumeFocusSessionUseCase
{
    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {
    }

    public function execute(int $sessionId): int
    {
        $session = $this->focusSessions->find($sessionId);

        if (! $session || ! $session->paused_at) {
            return $session->total_paused_seconds ?? 0;
        }

        $newTotal = $session->total_paused_seconds + (int) $session->paused_at->diffInSeconds(now());

        $this->focusSessions->update($sessionId, [
            'paused_at' => null,
            'total_paused_seconds' => $newTotal,
        ]);

        return $newTotal;
    }
}