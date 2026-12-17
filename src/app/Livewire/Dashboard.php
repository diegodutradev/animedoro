<?php

namespace App\Livewire;

use App\UseCases\Dashboard\GetDashboardMetricsUseCase;
use App\UseCases\Dashboard\GetDashboardRankingUseCase;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Dashboard extends Component
{
    use WithPagination;

    public function render(
        GetDashboardMetricsUseCase $metrics,
        GetDashboardRankingUseCase $ranking,
    ) {
        return view('livewire.dashboard', [
            ...$metrics->execute(),
            ...$ranking->execute(
                (int) Auth::id(),
                (bool) Auth::user()?->show_in_ranking,
            ),
        ]);
    }
}
