<?php

namespace App\UseCases\FocusSession;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;

class StartFocusSessionUseCase
{
    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {
    }

    public function execute(int $plannedMinutes = 60): FocusSession
    {
        return $this->focusSessions->create([
            'started_at' => now(),
            'planned_minutes' => $plannedMinutes,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);
    }
}