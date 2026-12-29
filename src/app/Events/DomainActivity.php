<?php

namespace App\Events;

/**
 * Evento genérico de domínio para trilha de auditoria. Mantém um único
 * listener e evita criar uma classe por transição de negócio.
 *
 * Carrega apenas escalares (tipo/id do sujeito) para que o evento possa ser
 * serializado com segurança na fila, sem prender um Model do Eloquent.
 */
final class DomainActivity
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $subjectType = null,
        public readonly int|string|null $subjectId = null,
        public readonly array $properties = [],
        public readonly ?int $userId = null,
    ) {}
}
