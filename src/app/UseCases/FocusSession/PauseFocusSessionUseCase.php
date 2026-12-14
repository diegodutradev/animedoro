<?php

namespace App\UseCases\FocusSession;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;

class PauseFocusSessionUseCase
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

        $paused = $this->focusSessions->markPaused($sessionId, now());

        if ($paused) {
            $this->recordActivity('focus_session.paused', $session, [], $session->user_id);
        }

        return $paused;
    }
}
