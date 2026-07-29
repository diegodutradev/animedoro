<?php

namespace App\Livewire;

use App\Models\Anime;
use Livewire\Attributes\On;
use Livewire\Component;

class AnimeLibrary extends Component
{
    #[On('anime-saved')]
    public function refresh(): void
    {
        // Só força o componente a re-renderizar; a query roda de novo no render().
    }

    public function updateStatus(int $animeId, string $status): void
    {
        Anime::where('id', $animeId)->update(['status' => $status]);
    }

    public function render()
    {
        return view('livewire.anime-library', [
            'animes' => Anime::orderByRaw("FIELD(status, 'watching', 'plan_to_watch', 'completed', 'dropped')")
                ->orderBy('title')
                ->get(),
        ]);
    }
}