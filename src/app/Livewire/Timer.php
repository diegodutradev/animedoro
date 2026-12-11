<?php

namespace App\Livewire;

use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\CancelFocusSessionUseCase;
use App\UseCases\FocusSession\CompleteFocusSessionUseCase;
use App\UseCases\FocusSession\PauseFocusSessionUseCase;
use App\UseCases\FocusSession\RegisterEpisodeWatchedUseCase;
use App\UseCases\FocusSession\ResumeFocusSessionUseCase;
use App\UseCases\FocusSession\StartFocusSessionUseCase;
use App\UseCases\FocusSession\CheckFocusEligibilityUseCase;
use Livewire\Component;
use Livewire\Attributes\Locked;

class Timer extends Component
{
    #[Locked]
    public ?int $sessionId = null;

    #[Locked]
    public string $status = 'idle'; // idle | in_progress | awaiting_reward

    #[Locked]
    public ?string $startedAt = null;
    
    #[Locked]
    public int $plannedMinutes = 60;

    #[Locked]
    public int $totalPausedSeconds = 0;

    #[Locked]
    public bool $isPaused = false;

    #[Locked]
    public ?string $pausedAt = null;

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
            $this->totalPausedSeconds = $active->total_paused_seconds;
            $this->isPaused = (bool) $active->paused_at;
            $this->pausedAt = $active->paused_at?->toIso8601String();
            return;
        }

        $pending = $focusSessions->mostRecentUnclaimedCompletion();

        if ($pending) {
            $this->sessionId = $pending->id;
            $this->status = 'awaiting_reward';
            $this->suggestReward($focusSessions);
        }
    }

    public function start(StartFocusSessionUseCase $useCase, CheckFocusEligibilityUseCase $eligibility)
    {
            $check = $eligibility->execute();

        if (! $check['eligible']) {
            session()->flash('notice', $check['reason'] === 'all_completed'
                ? 'Você não tem nenhum anime disponível na sua lista! Adicione um novo ou reative algum antes de focar.'
                : 'Você precisa adicionar pelo menos um anime antes de começar a focar.');
            session()->flash('notice_type', 'warning');

            return $this->redirect('/animes');
        }

        $session = $useCase->execute();

        $this->sessionId = $session->id;
        $this->status = 'in_progress';
        $this->startedAt = $session->started_at->toIso8601String();
        $this->plannedMinutes = $session->planned_minutes; // <-- aqui!
        $this->totalPausedSeconds = 0;
        $this->isPaused = false;
        $this->pausedAt = null;
    }

    public function pause(PauseFocusSessionUseCase $useCase): void
    {
        $useCase->execute($this->sessionId);
        $this->isPaused = true;
        $this->pausedAt = now()->toIso8601String();
    }

    public function resume(ResumeFocusSessionUseCase $useCase): void
    {
        $this->totalPausedSeconds = $useCase->execute($this->sessionId);
        $this->isPaused = false;
        $this->pausedAt = null;
    }

    public function cancel(CancelFocusSessionUseCase $useCase): void
    {
        if ($this->sessionId) {
            $useCase->execute($this->sessionId);
        }

        $this->reset(['sessionId', 'startedAt', 'selectedAnimeId', 'episodeNumber', 'totalPausedSeconds', 'isPaused', 'pausedAt']);
        $this->status = 'idle';

        $this->dispatch('toast', message: 'Sessão cancelada — o tempo focado até aqui foi contabilizado no dashboard.');
    }

    public function complete(CompleteFocusSessionUseCase $useCase, FocusSessionRepositoryInterface $focusSessions): void
    {
        if (! $this->sessionId) {
            return;
        }

        if ($useCase->execute($this->sessionId)) {
            $this->status = 'awaiting_reward';
            $this->suggestReward($focusSessions);
        }
    }

    public function updatedSelectedAnimeId(AnimeRepositoryInterface $animes): void
    {
        if (! $this->selectedAnimeId) {
            return;
        }

        $anime = $animes->find($this->selectedAnimeId);

        if ($anime) {
            $this->episodeNumber = $anime->current_episode + 1;
        }
    }

    public function registerEpisode(RegisterEpisodeWatchedUseCase $useCase, AnimeRepositoryInterface $animes): void
    {
        $this->validate([
            'selectedAnimeId' => 'required|exists:animes,id',
            'episodeNumber' => 'required|integer|min:1',
        ]);

        $useCase->execute($this->sessionId, $this->selectedAnimeId, $this->episodeNumber);

        $anime = $animes->find($this->selectedAnimeId);
        $episode = $this->episodeNumber;

        $this->finishRewardFlow();

        $this->dispatch('toast', message: "Episódio {$episode} de \"{$anime->title}\" registrado!");
    }

    public function skipReward(): void
    {
        $this->finishRewardFlow();
        $this->dispatch('toast', message: 'Sessão encerrada sem vincular um anime.');
    }

    protected function finishRewardFlow(): void
    {
        $this->reset(['sessionId', 'startedAt', 'selectedAnimeId', 'episodeNumber', 'totalPausedSeconds', 'isPaused', 'pausedAt']);
        $this->status = 'idle';
    }

    protected function suggestReward(FocusSessionRepositoryInterface $focusSessions): void
    {
        $lastSession = $focusSessions->mostRecentWithAnime();

        if ($lastSession && $lastSession->anime) {
            $this->selectedAnimeId = $lastSession->anime->id;
            $this->episodeNumber = $lastSession->anime->current_episode + 1;
        }
    }

    public function render(AnimeRepositoryInterface $animes)
    {
        return view('livewire.timer', [
            'trackedAnimes' => $this->status === 'awaiting_reward'
                ? $animes->availableToWatch()
                : collect(),
        ]);
    }
}