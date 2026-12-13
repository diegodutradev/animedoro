<?php

namespace App\Repositories\Eloquent\Concerns;

use App\Exceptions\DomainRuleViolation;
use Illuminate\Support\Facades\Auth;

/**
 * Impede que consultas escopadas por usuário rodem sem contexto de sessão.
 * Sem isso, um `where('user_id', null)` silenciosamente não retornaria nada
 * (ou, pior, permitiria escritas órfãs).
 */
trait RequiresAuthenticatedUser
{
    protected function userId(): int
    {
        $userId = Auth::id();

        if ($userId === null) {
            throw new DomainRuleViolation(
                'É necessário um usuário autenticado para acessar estes dados.'
            );
        }

        return (int) $userId;
    }
}
