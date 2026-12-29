<?php

namespace App\Listeners;

use App\Events\DomainActivity;
use App\Models\AuditLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Queue('default')]
#[Tries(3)]
#[Backoff(10, 30)]
class RecordDomainActivity implements ShouldQueue
{
    public function handle(DomainActivity $activity): void
    {
        // O worker não tem sessão autenticada: o ator vem no próprio evento
        // (escalar), capturado no momento da transição de negócio.
        if ($activity->userId === null) {
            return;
        }

        try {
            AuditLog::create([
                'user_id' => $activity->userId,
                'event' => $activity->name,
                'subject_type' => $activity->subjectType,
                'subject_id' => $activity->subjectId,
                'properties' => $activity->properties,
            ]);
        } catch (Throwable $exception) {
            Log::error('Falha ao registrar auditoria.', [
                'event' => $activity->name,
                'subject_type' => $activity->subjectType,
                'subject_id' => $activity->subjectId,
                'message' => $exception->getMessage(),
            ]);

            // A transição de negócio já foi persistida; relançar só faz a fila
            // reexecutar o registro com backoff (e registrar em failed_jobs se
            // o problema persistir), sem desfazer nada para o usuário.
            throw $exception;
        }
    }
}
