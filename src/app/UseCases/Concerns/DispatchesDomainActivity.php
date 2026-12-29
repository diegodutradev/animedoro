<?php

namespace App\UseCases\Concerns;

use App\Events\DomainActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait DispatchesDomainActivity
{
    protected function recordActivity(
        string $event,
        ?Model $subject = null,
        array $properties = [],
        ?int $userId = null,
    ): void {
        $userId ??= Auth::id();

        // Sem ator autenticado não há a quem atribuir a trilha (ex.: testes
        // unitários e comandos de sistema).
        if ($userId === null) {
            return;
        }

        event(new DomainActivity(
            name: $event,
            subjectType: $subject?->getMorphClass(),
            subjectId: $subject?->getKey(),
            properties: $properties,
            userId: $userId,
        ));
    }
}
