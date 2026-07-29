<?php

namespace App\Livewire;

use App\Models\Anime;
use App\Models\FocusSession;
use Livewire\Component;

class Timer extends Component
{
    public ?int $sessionId = null;
    public string $status = 'idle'; // idle | in_progress | awaiting_reward
    public ?string $startedAt = null; // ISO string p/ o Alpine calcular a contagem
    public int $plannedMinutes = 60;

    public ?int $selectedAnimeId = null;
    public ?int $episodeNumber = null;

    public function mount(): void
    {
        // Retoma uma sessão em andamento, se existir (ex: após dar refresh na página).
        $active = FocusSession::where('status', FocusSession::STATUS_IN_PROGRESS)->latest('started_at')->first();

        if ($active) {
            $this->sessionId = $active->id;
            $this->status = 'in_progress';
            $this->startedAt = $active->started_at->toIso8601String();
            $this->plannedMinutes = $active->planned_minutes;
        }
    }

    public function start(): void
    {
        $session = FocusSession::create([
            'started_at' => now(),
            'planned_minutes' => $this->plannedMinutes,
            'status' => FocusSession::STATUS_IN_PROGRESS,
        ]);

        $this->sessionId = $session->id;
        $this->status = 'in_progress';
        $this->startedAt = $session->started_at->toIso8601String();
    }

    public function cancel(): void
    {
        if ($this->sessionId) {
            FocusSession::where('id', $this->sessionId)->update([
                'status' => FocusSession::STATUS_CANCELLED,
                'ended_at' => now(),
            ]);
        }

        $this->reset(['sessionId', 'startedAt', 'selectedAnimeId', 'episodeNumber']);
        $this->status = 'idle';
    }

    /**
     * Chamado pelo Alpine quando a contagem client-side chega a zero.
     * Confere no servidor se o tempo realmente passou antes de fechar a sessão,
     * pra não confiar cegamente no relógio do navegador.
     */
    public function complete(): void
    {
        $session = FocusSession::find($this->sessionId);

        if (! $session || $session->status !== FocusSession::STATUS_IN_PROGRESS) {
            return;
        }

        if (now()->lt($session->started_at->addMinutes($session->planned_minutes))) {
            return; // ainda não deu o tempo de verdade, ignora
        }

        $session->update([
            'status' => FocusSession::STATUS_COMPLETED,
            'ended_at' => now(),
        ]);

        $this->status = 'awaiting_reward';
    }

    public function registerEpisode(): void
    {
        $this->validate([
            'selectedAnimeId' => 'required|exists:animes,id',
            'episodeNumber' => 'required|integer|min:1',
        ]);

        $anime = Anime::findOrFail($this->selectedAnimeId);
        $anime->markEpisodeWatched($this->episodeNumber);

        FocusSession::where('id', $this->sessionId)->update([
            'anime_id' => $anime->id,
            'episode_watched' => $this->episodeNumber,
        ]);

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

    public function render()
    {
        return view('livewire.timer', [
            'trackedAnimes' => $this->status === 'awaiting_reward'
                ? Anime::where('status', Anime::STATUS_WATCHING)->orderBy('title')->get()
                : collect(),
        ]);
    }
}