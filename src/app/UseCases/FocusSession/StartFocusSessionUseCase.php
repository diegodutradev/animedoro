<?php

namespace App\UseCases\FocusSession;

use App\Domain\FocusMode;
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

    public function execute(FocusMode $mode = FocusMode::Hard): FocusSession
    {
        // A duração vem do modo, nunca do cliente: o Livewire envia apenas
        // `easy` ou `hard` e o servidor decide quantos minutos gravar.
        $plannedMinutes = $mode->durationMinutes();

        // A checagem de sessão ativa e a criação são atômicas no repositório:
        // duas requisições concorrentes não podem criar duas sessões.
        $session = $this->focusSessions->createIfNoActive([
            'started_at' => now(),
            'planned_minutes' => $plannedMinutes,
            'mode' => $mode->value,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);

        if (! $session) {
            throw new DomainRuleViolation(
                'Você já possui uma sessão de foco ativa.'
            );
        }

        $this->recordActivity('focus_session.started', $session, [
            'planned_minutes' => $session->planned_minutes,
            'mode' => $session->mode->value,
        ], $session->user_id);

        return $session;
    }
}
