<?php

namespace App\Livewire;

use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Anime\UpdateAnimeStatusUseCase;
use Livewire\Attributes\On;
use Livewire\Component;
use App\UseCases\Anime\RemoveAnimeUseCase;

class AnimeLibrary extends Component
{
    #[On('anime-saved')]
    public function refresh(): void
    {
        // Só força o componente a re-renderizar; a query roda de novo no render().
    }

    public function updateStatus(int $animeId, string $status, UpdateAnimeStatusUseCase $useCase): void
    {
        $useCase->execute($animeId, $status);
        $this->dispatch('toast', message: 'Status atualizado.');
    }

    public function render(AnimeRepositoryInterface $animes)
    {
        return view('livewire.anime-library', [
            'animes' => $animes->all(),
        ]);
    }

    public function remove(int $animeId, RemoveAnimeUseCase $useCase): void
    {
        $useCase->execute($animeId);
        $this->dispatch('toast', message: 'Anime removido da sua lista.');
    }
}