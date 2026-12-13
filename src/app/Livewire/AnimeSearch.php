<?php

namespace App\Livewire;

use App\Exceptions\DomainRuleViolation;
use App\UseCases\Anime\SaveAnimeFromSearchUseCase;
use App\UseCases\Anime\SearchAnimeUseCase;
use Livewire\Attributes\Locked;
use Livewire\Component;

class AnimeSearch extends Component
{
    public string $query = '';

    #[Locked]
    public array $results = [];

    public function updatedQuery(SearchAnimeUseCase $useCase): void
    {
        $this->results = $useCase->execute($this->query);
    }

    public function save(int $malId, SaveAnimeFromSearchUseCase $useCase): void
    {
        if ($malId < 1) {
            return;
        }

        try {
            $anime = $useCase->execute($malId);
        } catch (DomainRuleViolation $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'warning');

            return;
        }

        $this->results = collect($this->results)->map(function (array $result) use ($malId) {
            if ((int) ($result['mal_id'] ?? 0) === $malId) {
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
