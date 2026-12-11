<?php

namespace App\UseCases\FocusSession;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use RuntimeException;

class StartFocusSessionUseCase
{
    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {
    }

    public function execute(): FocusSession
    {
        if ($this->focusSessions->findActive()) {
            throw new RuntimeException(
                'Você já possui uma sessão de foco ativa.'
            );
        }

        $plannedMinutes = config('focus.duration_minutes', 60);

        if ($plannedMinutes < 1) {
            throw new RuntimeException(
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
