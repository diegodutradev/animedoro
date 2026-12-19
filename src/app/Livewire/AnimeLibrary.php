<?php

namespace App\Livewire;

use App\Exceptions\DomainRuleViolation;
use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\UseCases\Anime\RemoveAnimeUseCase;
use App\UseCases\Anime\UpdateAnimeEpisodeUseCase;
use App\UseCases\Anime\UpdateAnimeStatusUseCase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AnimeLibrary extends Component
{
    use WithPagination;

    #[Url(as: 'status')]
    public string $statusFilter = '';

    // O filtro vem da URL/ações do cliente: só aceite status conhecidos.
    public function mount(): void
    {
        $this->statusFilter = $this->sanitizeStatusFilter($this->statusFilter);
    }

    public function updatedStatusFilter(): void
    {
        $this->statusFilter = $this->sanitizeStatusFilter($this->statusFilter);
        $this->resetPage();
    }

    #[On('anime-saved')]
    public function refresh(): void
    {
        // Só força o componente a re-renderizar; a query roda de novo no render().
    }

    public function updateStatus(int $animeId, string $status, UpdateAnimeStatusUseCase $useCase): void
    {
        // A ação pública pode ser chamada fora do <select>; nunca confie no valor.
        Validator::make(
            ['status' => $status],
            ['status' => ['required', Rule::in(Anime::STATUSES)]],
        )->validate();

        try {
            $useCase->execute($animeId, $status);
        } catch (DomainRuleViolation $exception) {
            $this->addError('status', $exception->getMessage());

            return;
        }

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

    private function sanitizeStatusFilter(string $status): string
    {
        return in_array($status, Anime::STATUSES, true) ? $status : '';
    }
}
