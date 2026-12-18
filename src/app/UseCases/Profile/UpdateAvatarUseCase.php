<?php

namespace App\UseCases\Profile;

use App\Domain\Avatar;
use App\Exceptions\DomainRuleViolation;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Support\LeaderboardCache;
use App\UseCases\Concerns\DispatchesDomainActivity;
use App\UseCases\Concerns\ResolvesAuthenticatedUser;

class UpdateAvatarUseCase
{
    use DispatchesDomainActivity, ResolvesAuthenticatedUser;

    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function execute(string $avatar): void
    {
        $selected = Avatar::tryFrom($avatar);

        if ($selected === null) {
            throw new DomainRuleViolation('Escolha um avatar disponível na lista.');
        }

        $user = $this->authenticatedUser();

        if ($user->avatar === $selected) {
            return;
        }

        $user->avatar = $selected;
        $this->users->save($user);

        // O avatar aparece nos rankings em cache; invalida para refletir na hora.
        LeaderboardCache::forgetForUser($user->id);

        $this->recordActivity('profile.avatar_updated', $user, [
            'avatar' => $selected->value,
        ]);
    }
}
