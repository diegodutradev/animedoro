<?php

namespace App\Listeners;

use App\Events\DomainActivity;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class RecordDomainActivity
{
    public function handle(DomainActivity $activity): void
    {
        // Sem ator autenticado não há a quem atribuir a trilha (ex.: testes
        // unitários e comandos de sistema).
        if ($activity->userId === null || ! Auth::check()) {
            return;
        }

        try {
            AuditLog::create([
                'user_id' => $activity->userId,
                'event' => $activity->name,
                'subject_type' => $activity->subject?->getMorphClass(),
                'subject_id' => $activity->subject?->getKey(),
                'properties' => $activity->properties,
            ]);
        } catch (Throwable $exception) {
            // Auditoria é best-effort: uma falha aqui não pode desfazer a
            // transição de negócio que já foi persistida.
            Log::error('Falha ao registrar auditoria.', [
                'event' => $activity->name,
                'subject_type' => $activity->subject?->getMorphClass(),
                'subject_id' => $activity->subject?->getKey(),
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
