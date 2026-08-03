<?php

namespace App\Livewire;

use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Anime\RemoveAnimeUseCase;
use App\UseCases\Anime\UpdateAnimeEpisodeUseCase;
use App\UseCases\Anime\UpdateAnimeStatusUseCase;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AnimeLibrary extends Component
{
    use WithPagination;

    #[Url(as: 'status')]
    public string $statusFilter = '';

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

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

    public function updateEpisode(int $animeId, int $episode, UpdateAnimeEpisodeUseCase $useCase): void
    {
        $useCase->execute($animeId, $episode);
    }

    public function remove(int $animeId, RemoveAnimeUseCase $useCase): void
    {
        $useCase->execute($animeId);
        $this->dispatch('toast', message: 'Anime removido da sua lista.');
    }

    public function render(AnimeRepositoryInterface $animes)
    {
        return view('livewire.anime-library', [
            'animes' => $animes->paginate($this->statusFilter ?: null),
        ]);
    }
}