<?php

namespace App\UseCases\Profile;

use App\Exceptions\DomainRuleViolation;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Support\LeaderboardCache;
use App\UseCases\Concerns\DispatchesDomainActivity;
use App\UseCases\Concerns\ResolvesAuthenticatedUser;

class UpdateProfileNameUseCase
{
    use DispatchesDomainActivity, ResolvesAuthenticatedUser;

    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function execute(string $name): void
    {
        $user = $this->authenticatedUser();
        $name = trim($name);

        if ($name === '') {
            throw new DomainRuleViolation('O nome não pode ficar em branco.');
        }

        if (mb_strlen($name) > 255) {
            throw new DomainRuleViolation('O nome deve ter no máximo 255 caracteres.');
        }

        // Salvar o mesmo nome é idempotente e não gera ruído de auditoria.
        if ($name === $user->name) {
            return;
        }

        $user->name = $name;
        $this->users->save($user);

        // O nome aparece nos rankings em cache; invalida para refletir na hora.
        LeaderboardCache::forgetForUser($user->id);

        $this->recordActivity('profile.name_updated', $user, [
            'name' => $user->name,
        ]);
    }
}
