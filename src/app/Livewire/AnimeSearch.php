<?php

namespace App\Livewire;

use App\Exceptions\DomainRuleViolation;
use App\UseCases\Anime\SaveAnimeFromSearchUseCase;
use App\UseCases\Anime\SearchAnimeUseCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

class AnimeSearch extends Component
{
    private const SEARCH_MAX_ATTEMPTS = 20;

    private const SEARCH_DECAY_SECONDS = 60;

    public string $query = '';

    #[Locked]
    public array $results = [];

    public function updatedQuery(SearchAnimeUseCase $useCase): void
    {
        $this->results = $this->search($useCase);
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

    private function search(SearchAnimeUseCase $useCase): array
    {
        $query = trim($this->query);

        if (mb_strlen($query) < 3) {
            return [];
        }

        // A busca dispara a cada tecla (com debounce) e bate na AniList; sem
        // limite, um usuário pode esgotar a cota da API para todos.
        $throttleKey = 'anime-search:'.(Auth::id() ?? request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::SEARCH_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            $this->dispatch(
                'toast',
                message: "Muitas buscas em pouco tempo. Tente novamente em {$seconds}s.",
                type: 'warning',
            );

            return [];
        }

        RateLimiter::hit($throttleKey, self::SEARCH_DECAY_SECONDS);

        return $useCase->execute($query);
    }

    public function render()
    {
        return view('livewire.anime-search');
    }
}
