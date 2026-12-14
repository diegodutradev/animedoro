<?php

namespace App\UseCases\FocusSession;

use App\Exceptions\DomainRuleViolation;
use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;

class StartFocusSessionUseCase
{
    use DispatchesDomainActivity;

    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {}

    public function execute(): FocusSession
    {
        $plannedMinutes = config('focus.duration_minutes', 60);

        if ($plannedMinutes < 1) {
            throw new DomainRuleViolation(
                'A duração da sessão deve ser maior que zero.'
            );
        }

        // A checagem de sessão ativa e a criação são atômicas no repositório:
        // duas requisições concorrentes não podem criar duas sessões.
        $session = $this->focusSessions->createIfNoActive([
            'started_at' => now(),
            'planned_minutes' => $plannedMinutes,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);

        if (! $session) {
            throw new DomainRuleViolation(
                'Você já possui uma sessão de foco ativa.'
            );
        }

        $this->recordActivity('focus_session.started', $session, [
            'planned_minutes' => $session->planned_minutes,
        ], $session->user_id);

        return $session;
    }
}
