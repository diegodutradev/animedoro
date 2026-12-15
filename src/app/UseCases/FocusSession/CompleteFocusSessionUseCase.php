<?php

namespace App\UseCases\FocusSession;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;

class CompleteFocusSessionUseCase
{
    use DispatchesDomainActivity;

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

        $deadline = $session->started_at->copy()
            ->addMinutes($session->planned_minutes)
            ->addSeconds($session->total_paused_seconds ?? 0);

        if (now()->lt($deadline)) {
            return false;
        }

        // Grava o instante em que o foco terminou, não o instante em que o
        // usuário clicou: sessões concluídas horas depois não inflam métricas.
        $completed = $this->focusSessions->markCompleted($sessionId, $deadline);

        if ($completed) {
            $this->recordActivity('focus_session.completed', $session, [
                'planned_minutes' => $session->planned_minutes,
                'mode' => $session->mode->value,
                'ended_at' => $deadline->toIso8601String(),
            ], $session->user_id);
        }

        return $completed;
    }
}
