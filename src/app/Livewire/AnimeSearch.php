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

        $anime = $useCase->execute($data);

        $this->results = collect($this->results)->map(function (array $result) use ($malId) {
            if ($result['mal_id'] === $malId) {
                $result['already_added'] = true;
            }
            return $result;
        })->all();

        $this->dispatch('anime-saved');
        $this->dispatch('toast', message: "Você adicionou \"{$anime->title}\" à sua lista de animes!");
    }

    public function render()
    {
        return view('livewire.anime-search');
    }
}