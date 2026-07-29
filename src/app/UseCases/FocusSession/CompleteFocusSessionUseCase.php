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

    /**
     * Retorna true se a sessão foi realmente concluída (o tempo bateu de verdade),
     * false se foi ignorada — ex: o cliente tentou completar antes da hora.
     */
    public function execute(int $sessionId): bool
    {
        $session = $this->focusSessions->find($sessionId);

        if (! $session || $session->status !== FocusSession::STATUS_IN_PROGRESS) {
            return false;
        }

        if (now()->lt($session->started_at->copy()->addMinutes($session->planned_minutes))) {
            return false;
        }

        $this->focusSessions->update($sessionId, [
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now(),
        ]);

        return true;
    }
}