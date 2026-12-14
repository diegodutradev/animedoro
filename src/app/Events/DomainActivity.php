<?php

namespace App\Events;

use Illuminate\Database\Eloquent\Model;

/**
 * Evento genérico de domínio para trilha de auditoria. Mantém um único
 * listener e evita criar uma classe por transição de negócio.
 */
final class DomainActivity
{
    public function __construct(
        public readonly string $name,
        public readonly ?Model $subject = null,
        public readonly array $properties = [],
        public readonly ?int $userId = null,
    ) {}
}
