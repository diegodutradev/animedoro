<?php

namespace App\Livewire;

use App\Services\AniListApiService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LoginShowcase extends Component
{
    /**
     * @var array<int, array{title: string, image_url: string}>
     */
    #[Locked]
    public array $covers = [];

    public function mount(AniListApiService $aniList): void
    {
        $covers = $aniList->showcaseCovers(14);

        if ($covers !== []) {
            shuffle($covers);
        }

        $this->covers = $covers;
    }

    public function placeholder(): View
    {
        return view('livewire.login-showcase-placeholder');
    }

    public function render(): View
    {
        return view('livewire.login-showcase');
    }
}
