<?php

namespace App\Livewire;

use App\UseCases\Anime\SaveAnimeFromSearchUseCase;
use App\UseCases\Anime\SearchAnimeUseCase;
use Livewire\Component;

class AnimeSearch extends Component
{
    public string $query = '';
    public array $results = [];

    public function updatedQuery(SearchAnimeUseCase $useCase): void
    {
        $this->results = $useCase->execute($this->query);
    }

    public function save(int $malId, SaveAnimeFromSearchUseCase $useCase): void
    {
        $data = collect($this->results)->firstWhere('mal_id', $malId);

        if (! $data) {
            return;
        }

        $useCase->execute($data);

        $this->dispatch('anime-saved');
    }

    public function render()
    {
        return view('livewire.anime-search');
    }
}