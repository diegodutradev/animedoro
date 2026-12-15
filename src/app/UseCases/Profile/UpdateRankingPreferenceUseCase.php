<?php

namespace App\UseCases\Profile;

use App\Repositories\Contracts\UserRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;
use App\UseCases\Concerns\ResolvesAuthenticatedUser;

class UpdateRankingPreferenceUseCase
{
    use DispatchesDomainActivity, ResolvesAuthenticatedUser;

    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function execute(bool $showInRanking): void
    {
        $user = $this->authenticatedUser();

        if ((bool) $user->show_in_ranking === $showInRanking) {
            return;
        }

        $user->show_in_ranking = $showInRanking;
        $this->users->save($user);

        $this->recordActivity('profile.ranking_preference_updated', $user, [
            'show_in_ranking' => $showInRanking,
        ]);
    }
}
