<?php

namespace App\UseCases\Profile;

use App\Repositories\Contracts\UserRepositoryInterface;
use App\Support\LeaderboardCache;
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

        // Sem isso, o opt-out só valeria depois do TTL de 5 minutos do ranking.
        LeaderboardCache::forgetForUser($user->id);

        $this->recordActivity('profile.ranking_preference_updated', $user, [
            'show_in_ranking' => $showInRanking,
        ]);
    }
}
