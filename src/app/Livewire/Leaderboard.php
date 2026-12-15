<?php

namespace App\Livewire;

use App\Domain\FocusMode;
use App\UseCases\Leaderboard\GetMonthlyLeaderboardUseCase;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Leaderboard extends Component
{
    public function render(GetMonthlyLeaderboardUseCase $useCase)
    {
        return view('livewire.leaderboard', [
            ...$useCase->execute((int) Auth::id()),
            'modes' => FocusMode::cases(),
            'isOptedOut' => ! Auth::user()->show_in_ranking,
        ]);
    }
}
