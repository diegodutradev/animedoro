<?php

namespace App\UseCases\FocusSession;

use App\Exceptions\DomainRuleViolation;
use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;

class StartFocusSessionUseCase
{
    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {}

    public function execute(): FocusSession
    {
        if ($this->focusSessions->findActive()) {
            throw new DomainRuleViolation(
                'Você já possui uma sessão de foco ativa.'
            );
        }

        $plannedMinutes = config('focus.duration_minutes', 60);

        if ($plannedMinutes < 1) {
            throw new DomainRuleViolation(
                'A duração da sessão deve ser maior que zero.'
            );
        }

        return $this->focusSessions->create([
            'started_at' => now(),
            'planned_minutes' => $plannedMinutes,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);
    }
}
