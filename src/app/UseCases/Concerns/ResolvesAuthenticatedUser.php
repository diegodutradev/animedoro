<?php

namespace App\UseCases\Concerns;

use App\Exceptions\DomainRuleViolation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

trait ResolvesAuthenticatedUser
{
    protected function authenticatedUser(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new DomainRuleViolation(
                'É necessário estar autenticado para editar o perfil.'
            );
        }

        return $user;
    }
}
