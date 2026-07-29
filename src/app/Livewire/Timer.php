<?php

namespace App\Livewire;

use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\CancelFocusSessionUseCase;
use App\UseCases\FocusSession\CompleteFocusSessionUseCase;
use App\UseCases\FocusSession\RegisterEpisodeWatchedUseCase;
use App\UseCases\FocusSession\StartFocusSessionUseCase;
use Livewire\Component;

class Timer extends Component
{
    public ?int $sessionId = null;
    public string $status = 'idle'; // idle | in_progress | awaiting_reward
    public ?string $startedAt = null;
    public int $plannedMinutes = 60;

    public ?int $selectedAnimeId = null;
    public ?int $episodeNumber = null;

    public function mount(FocusSessionRepositoryInterface $focusSessions): void
    {
        $active = $focusSessions->findActive();

        if ($active) {
            $this->sessionId = $active->id;
            $this->status = 'in_progress';
            $this->startedAt = $active->started_at->toIso8601String();
            $this->plannedMinutes = $active->planned_minutes;
        }
    }

    public function start(StartFocusSessionUseCase $useCase): void
    {
        $session = $useCase->execute($this->plannedMinutes);

        $this->sessionId = $session->id;
        $this->status = 'in_progress';
        $this->startedAt = $session->started_at->toIso8601String();
    }

    public function cancel(CancelFocusSessionUseCase $useCase): void
    {
        if ($this->sessionId) {
            $useCase->execute($this->sessionId);
        }

        $this->reset(['sessionId', 'startedAt', 'selectedAnimeId', 'episodeNumber']);
        $this->status = 'idle';
    }

    /**
     * Chamado pelo Alpine quando a contagem client-side chega a zero.
     */
    public function complete(CompleteFocusSessionUseCase $useCase): void
    {
        if (! $this->sessionId) {
            return;
        }

        if ($useCase->execute($this->sessionId)) {
            $this->status = 'awaiting_reward';
        }
    }

    public function registerEpisode(RegisterEpisodeWatchedUseCase $useCase): void
    {
        $this->validate([
            'selectedAnimeId' => 'required|exists:animes,id',
            'episodeNumber' => 'required|integer|min:1',
        ]);

        $useCase->execute($this->sessionId, $this->selectedAnimeId, $this->episodeNumber);

        $this->finishRewardFlow();
    }

    public function skipReward(): void
    {
        $this->finishRewardFlow();
    }

    protected function finishRewardFlow(): void
    {
        $this->reset(['sessionId', 'startedAt', 'selectedAnimeId', 'episodeNumber']);
        $this->status = 'idle';
    }

    public function render(AnimeRepositoryInterface $animes)
    {
        return view('livewire.timer', [
            'trackedAnimes' => $this->status === 'awaiting_reward'
                ? $animes->watching()
                : collect(),
        ]);
    }
}