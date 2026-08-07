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
        $session = $this->focusSessions->find($sessionId);

        $totalPausedSeconds = $session?->total_paused_seconds ?? 0;

        // Se foi cancelada com o timer ainda pausado, fecha essa última pausa
        // antes de contabilizar — senão esse trecho final entraria como foco.
        if ($session && $session->paused_at) {
            $totalPausedSeconds += (int) $session->paused_at->diffInSeconds(now());
        }

        $this->focusSessions->update($sessionId, [
            'status' => FocusSession::STATUS_CANCELLED,
            'ended_at' => now(),
            'paused_at' => null,
            'total_paused_seconds' => $totalPausedSeconds,
        ]);
    }
}