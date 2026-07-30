<?php

namespace App\Livewire;

use App\UseCases\Dashboard\GetDashboardMetricsUseCase;
use Livewire\Component;

class Dashboard extends Component
{
    public function render(GetDashboardMetricsUseCase $useCase)
    {
        return view('livewire.dashboard', $useCase->execute());
    }
}