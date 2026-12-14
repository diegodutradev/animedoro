<?php

namespace App\UseCases\FocusSession;

use App\Models\FocusSession;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;

class ResumeFocusSessionUseCase
{
    use DispatchesDomainActivity;

    public function __construct(
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {}

    /**
     * Retorna o total de pausa persistido ou null quando a sessão não existe
     * mais (por exemplo, snapshots antigos do Livewire).
     */
    public function execute(int $sessionId): ?int
    {
        $session = $this->focusSessions->find($sessionId);

        if (! $session) {
            return null;
        }

        if ($session->status !== FocusSession::STATUS_IN_PROGRESS || ! $session->paused_at) {
            return $session->total_paused_seconds ?? 0;
        }

        $newTotal = ($session->total_paused_seconds ?? 0)
            + (int) $session->paused_at->diffInSeconds(now());

        if (! $this->focusSessions->markResumed($sessionId, $newTotal)) {
            // Outra requisição já retomou a sessão; devolve o valor persistido
            // para nunca contar o mesmo intervalo de pausa duas vezes.
            $fresh = $this->focusSessions->find($sessionId);

            return $fresh?->total_paused_seconds ?? 0;
        }

        $this->recordActivity('focus_session.resumed', $session, [
            'total_paused_seconds' => $newTotal,
        ], $session->user_id);

        return $newTotal;
    }
}
