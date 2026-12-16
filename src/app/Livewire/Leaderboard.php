<?php

namespace App\Livewire;

use App\Domain\FocusMode;
use App\UseCases\Leaderboard\GetAllTimeLeaderboardUseCase;
use App\UseCases\Leaderboard\GetMonthlyLeaderboardUseCase;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Leaderboard extends Component
{
    public const PERIOD_MONTHLY = 'monthly';

    public const PERIOD_ALL_TIME = 'all-time';

    #[Locked]
    public string $period = self::PERIOD_MONTHLY;

    public function setPeriod(string $period): void
    {
        if (! in_array($period, [self::PERIOD_MONTHLY, self::PERIOD_ALL_TIME], true)) {
            return;
        }

        $this->period = $period;
    }

    public function render(GetMonthlyLeaderboardUseCase $monthlyUseCase, GetAllTimeLeaderboardUseCase $allTimeUseCase)
    {
        // Defesa extra: mesmo que o estado chegue adulterado, só existem dois períodos.
        $this->period = $this->period === self::PERIOD_ALL_TIME
            ? self::PERIOD_ALL_TIME
            : self::PERIOD_MONTHLY;

        $isAllTime = $this->period === self::PERIOD_ALL_TIME;
        $data = $isAllTime
            ? $allTimeUseCase->execute((int) Auth::id())
            : $monthlyUseCase->execute((int) Auth::id());

        return view('livewire.leaderboard', [
            ...$data,
            'period' => $this->period,
            'isAllTime' => $isAllTime,
            'monthLabel' => $data['monthLabel'] ?? null,
            'modes' => FocusMode::cases(),
            'isOptedOut' => ! Auth::user()->show_in_ranking,
        ]);
    }
}
