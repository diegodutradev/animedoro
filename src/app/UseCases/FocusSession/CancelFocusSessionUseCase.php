<?php

namespace App\UseCases\FocusSession;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;

class CancelFocusSessionUseCase
{
    use DispatchesDomainActivity;

    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {}

    public function execute(int $sessionId): bool
    {
        $session = $this->focusSessions->find($sessionId);

        if (! $session || $session->status !== FocusSession::STATUS_IN_PROGRESS) {
            return false;
        }

        $totalPausedSeconds = $session->total_paused_seconds ?? 0;

        // Se foi cancelada com o timer ainda pausado, fecha essa última pausa
        // antes de contabilizar — senão esse trecho final entraria como foco.
        if ($session->paused_at) {
            $totalPausedSeconds += (int) $session->paused_at->diffInSeconds(now());
        }

        $cancelled = $this->focusSessions->markCancelled($sessionId, now(), $totalPausedSeconds);

        if ($cancelled) {
            $this->recordActivity('focus_session.cancelled', $session, [
                'total_paused_seconds' => $totalPausedSeconds,
            ], $session->user_id);
        }

        return $cancelled;
    }
}
