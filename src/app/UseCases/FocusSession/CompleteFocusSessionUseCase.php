<?php

namespace App\UseCases\FocusSession;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;

class CompleteFocusSessionUseCase
{
    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {
    }

    public function execute(int $sessionId): bool
    {
        $session = $this->focusSessions->find($sessionId);

        if (! $session || $session->status !== FocusSession::STATUS_IN_PROGRESS) {
            return false;
        }

        if ($session->paused_at) {
            return false;
        }

        $deadline = $session->started_at->copy()
            ->addMinutes($session->planned_minutes)
            ->addSeconds($session->total_paused_seconds ?? 0);

        if (now()->lt($deadline)) {
            return false;
        }

        $this->focusSessions->update($sessionId, [
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now(),
        ]);

        return true;
    }
}