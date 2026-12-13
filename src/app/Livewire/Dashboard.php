<?php

namespace App\Livewire;

use App\UseCases\Dashboard\GetDashboardMetricsUseCase;
use Livewire\Component;
use Livewire\WithPagination;

class Dashboard extends Component
{
    use WithPagination;

    public function render(GetDashboardMetricsUseCase $useCase)
    {
        return view('livewire.dashboard', $useCase->execute());
    }
}
