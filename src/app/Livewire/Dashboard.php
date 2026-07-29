<?php

namespace App\Livewire;

use App\Services\DashboardMetricsService;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $service = app(DashboardMetricsService::class);

        return view('livewire.dashboard', [
            'totalFocusMinutes' => $service->totalFocusMinutes(),
            'totalEpisodesWatched' => $service->totalEpisodesWatched(),
            'completedAnimesCount' => $service->completedAnimesCount(),
            'recentSessions' => $service->recentSessions(),
        ]);
    }
}