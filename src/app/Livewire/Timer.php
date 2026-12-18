<?php

namespace App\Livewire;

use App\Domain\FocusMode;
use App\Exceptions\DomainRuleViolation;
use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\FocusSession\CancelFocusSessionUseCase;
use App\UseCases\FocusSession\CheckFocusEligibilityUseCase;
use App\UseCases\FocusSession\CompleteFocusSessionUseCase;
use App\UseCases\FocusSession\PauseFocusSessionUseCase;
use App\UseCases\FocusSession\RegisterEpisodeWatchedUseCase;
use App\UseCases\FocusSession\ResumeFocusSessionUseCase;
use App\UseCases\FocusSession\SkipRewardUseCase;
use App\UseCases\FocusSession\StartFocusSessionUseCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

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

    // Entrada do usuário: só vale enquanto a sessão está idle.
    public string $selectedMode = FocusMode::Hard->value;

    // Modo efetivamente gravado na sessão ativa; não pode ser trocado no cliente.
    #[Locked]
    public ?string $activeMode = null;

    #[Locked]
    public int $totalPausedSeconds = 0;

    #[Locked]
    public bool $isPaused = false;

    #[Locked]
    public ?string $pausedAt = null;

    public ?int $selectedAnimeId = null;

    public ?int $episodeNumber = null;

    public function mount(FocusSessionRepositoryInterface $focusSessions, AnimeRepositoryInterface $animes): void
    {
        $active = $focusSessions->findActive();

        if ($active) {
            $this->sessionId = $active->id;
            $this->status = 'in_progress';
            $this->startedAt = $active->started_at->toIso8601String();
            $this->plannedMinutes = $active->planned_minutes;
            $this->activeMode = $active->mode->value;
            $this->selectedMode = $active->mode->value;
            $this->totalPausedSeconds = $active->total_paused_seconds;
            $this->isPaused = (bool) $active->paused_at;
            $this->pausedAt = $active->paused_at?->toIso8601String();

            return;
        }

        $pending = $focusSessions->mostRecentUnclaimedCompletion();

        if ($pending) {
            $this->sessionId = $pending->id;
            $this->status = 'awaiting_reward';
            $this->activeMode = $pending->mode->value;
            $this->selectedMode = $pending->mode->value;
            $this->plannedMinutes = $pending->planned_minutes;
            $this->suggestReward($focusSessions, $animes);
        }
    }

    public function updatedSelectedMode(): void
    {
        $mode = FocusMode::tryFrom($this->selectedMode);

        if ($mode && $this->status === 'idle') {
            $this->plannedMinutes = $mode->durationMinutes();
        }

        $this->resetValidation('selectedMode');
    }

    public function start(StartFocusSessionUseCase $useCase, CheckFocusEligibilityUseCase $eligibility)
    {
        $this->validate([
            'selectedMode' => ['required', Rule::enum(FocusMode::class)],
        ]);

        $check = $eligibility->execute();

        if (! $check['eligible']) {
            session()->flash('notice', $check['reason'] === 'all_completed'
                ? 'Você não tem nenhum anime disponível na sua lista! Adicione um novo ou reative algum antes de focar.'
                : 'Você precisa adicionar pelo menos um anime antes de começar a focar.');
            session()->flash('notice_type', 'warning');

            return $this->redirect('/animes');
        }

        try {
            $session = $useCase->execute(FocusMode::from($this->selectedMode));
        } catch (DomainRuleViolation $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'warning');

            return;
        }

        $this->sessionId = $session->id;
        $this->status = 'in_progress';
        $this->startedAt = $session->started_at->toIso8601String();
        $this->plannedMinutes = $session->planned_minutes;
        $this->activeMode = $session->mode->value;
        $this->totalPausedSeconds = 0;
        $this->isPaused = false;
        $this->pausedAt = null;
    }

    public function pause(PauseFocusSessionUseCase $useCase): void
    {
        if (! $this->sessionId || $this->status !== 'in_progress' || $this->isPaused) {
            return;
        }

        if (! $useCase->execute($this->sessionId)) {
            return;
        }

        $this->isPaused = true;
        $this->pausedAt = now()->toIso8601String();
    }

    public function resume(ResumeFocusSessionUseCase $useCase): void
    {
        if (! $this->sessionId || $this->status !== 'in_progress' || ! $this->isPaused) {
            return;
        }

        $totalPausedSeconds = $useCase->execute($this->sessionId);

        if ($totalPausedSeconds === null) {
            // A sessão pode ter sido removida entre o mount e o clique
            // (snapshot antigo, cancelamento em outra aba etc.).
            $this->finishRewardFlow();
            $this->dispatch('toast', message: 'Esta sessão não existe mais. O timer foi reiniciado.', type: 'warning');

            return;
        }

        $this->totalPausedSeconds = $totalPausedSeconds;
        $this->isPaused = false;
        $this->pausedAt = null;
    }

    public function cancel(CancelFocusSessionUseCase $useCase): void
    {
        if (! $this->sessionId) {
            return;
        }

        $cancelled = $useCase->execute($this->sessionId);

        $this->resetToIdle();

        $this->dispatch('toast', message: $cancelled
            ? 'Sessão cancelada — o tempo focado até aqui foi contabilizado no dashboard.'
            : 'Esta sessão já estava encerrada.');
    }

    public function complete(
        CompleteFocusSessionUseCase $useCase,
        FocusSessionRepositoryInterface $focusSessions,
        AnimeRepositoryInterface $animes,
    ): void {
        if (! $this->sessionId || $this->status !== 'in_progress') {
            return;
        }

        if ($useCase->execute($this->sessionId)) {
            $this->status = 'awaiting_reward';
            $this->suggestReward($focusSessions, $animes);
        }
    }

    public function updatedSelectedAnimeId(AnimeRepositoryInterface $animes): void
    {
        if (! $this->selectedAnimeId) {
            return;
        }

        $anime = $this->availableRewardAnime($animes, $this->selectedAnimeId);

        if ($anime) {
            $this->episodeNumber = $this->suggestedEpisodeNumber($anime);
        }
    }

    public function selectAnime(int $animeId, AnimeRepositoryInterface $animes): void
    {
        if ($this->status !== 'awaiting_reward') {
            return;
        }

        $anime = $this->availableRewardAnime($animes, $animeId);

        if (! $anime) {
            $this->addError('selectedAnimeId', 'Escolha um anime disponível na sua lista.');

            return;
        }

        // Clicar de novo no anime já escolhido preserva o episódio ajustado.
        if ((int) $this->selectedAnimeId === $anime->id) {
            return;
        }

        $this->selectedAnimeId = $anime->id;
        $this->episodeNumber = $this->suggestedEpisodeNumber($anime);
        $this->resetValidation();
    }

    public function adjustEpisode(int $delta, AnimeRepositoryInterface $animes): void
    {
        if ($this->status !== 'awaiting_reward' || ! $this->selectedAnimeId) {
            return;
        }

        $anime = $this->availableRewardAnime($animes, $this->selectedAnimeId);

        if (! $anime) {
            return;
        }

        $episode = (int) ($this->episodeNumber ?? $this->suggestedEpisodeNumber($anime));
        $episode = max(1, $episode + $delta);

        if ($anime->total_episodes) {
            $episode = min($anime->total_episodes, $episode);
        }

        $this->episodeNumber = $episode;
        $this->resetValidation();
    }

    public function useSuggestedEpisode(AnimeRepositoryInterface $animes): void
    {
        if ($this->status !== 'awaiting_reward' || ! $this->selectedAnimeId) {
            return;
        }

        $anime = $this->availableRewardAnime($animes, $this->selectedAnimeId);

        if (! $anime) {
            return;
        }

        $this->episodeNumber = $this->suggestedEpisodeNumber($anime);
        $this->resetValidation();
    }

    public function registerEpisode(RegisterEpisodeWatchedUseCase $useCase, AnimeRepositoryInterface $animes): void
    {
        if (! $this->sessionId || $this->status !== 'awaiting_reward') {
            $this->addError('selectedAnimeId', 'Nenhuma recompensa está pendente.');

            return;
        }

        $this->validate([
            'selectedAnimeId' => [
                'required',
                Rule::exists('animes', 'id')->where('user_id', Auth::id()),
            ],
            'episodeNumber' => 'required|integer|min:1',
        ]);

        $animeId = (int) $this->selectedAnimeId;
        $episode = (int) $this->episodeNumber;

        try {
            $useCase->execute($this->sessionId, $animeId, $episode);
        } catch (DomainRuleViolation $exception) {
            $this->addError('selectedAnimeId', $exception->getMessage());

            return;
        }

        $anime = $animes->find($animeId);

        $this->finishRewardFlow();

        $this->dispatch('toast', message: "Episódio {$episode} de \"{$anime->title}\" registrado!");
    }

    public function skipReward(SkipRewardUseCase $useCase): void
    {
        if ($this->status !== 'awaiting_reward') {
            return;
        }

        if ($this->sessionId) {
            $useCase->execute($this->sessionId);
        }

        $this->finishRewardFlow();
        $this->dispatch('toast', message: 'Sessão encerrada sem vincular um anime.');
    }

    protected function finishRewardFlow(): void
    {
        $this->resetToIdle();
    }

    protected function resetToIdle(): void
    {
        // Mantém o último modo válido visível após cancelar ou fechar a recompensa,
        // mesmo que o cliente tenha tentado trocar o modo durante a sessão.
        $mode = FocusMode::tryFrom($this->activeMode ?? $this->selectedMode) ?? FocusMode::Hard;

        $this->reset(['sessionId', 'startedAt', 'activeMode', 'selectedAnimeId', 'episodeNumber', 'totalPausedSeconds', 'isPaused', 'pausedAt']);

        $this->selectedMode = $mode->value;
        $this->plannedMinutes = $mode->durationMinutes();
        $this->status = 'idle';
    }

    protected function suggestReward(FocusSessionRepositoryInterface $focusSessions, AnimeRepositoryInterface $animes): void
    {
        $lastSession = $focusSessions->mostRecentWithAnime();
        $anime = null;

        if ($lastSession && $lastSession->anime) {
            $anime = $this->availableRewardAnime($animes, (int) $lastSession->anime->id);
        }

        // Se o último anime assistido não estiver mais disponível (concluído,
        // abandonado ou removido), sugere o primeiro anime da lista.
        $anime ??= $animes->availableToWatch()->first();

        if (! $anime) {
            $this->selectedAnimeId = null;
            $this->episodeNumber = null;

            return;
        }

        $this->selectedAnimeId = $anime->id;
        $this->episodeNumber = $this->suggestedEpisodeNumber($anime);
    }

    protected function availableRewardAnime(AnimeRepositoryInterface $animes, int $animeId): ?Anime
    {
        return $animes->findAvailableToWatch($animeId);
    }

    protected function suggestedEpisodeNumber(Anime $anime): int
    {
        $next = max(1, (int) $anime->current_episode + 1);

        if ($anime->total_episodes && $anime->total_episodes > 0) {
            $next = min($next, $anime->total_episodes);
        }

        return $next;
    }

    public function render(AnimeRepositoryInterface $animes)
    {
        return view('livewire.timer', [
            'modes' => FocusMode::cases(),
            'completedMode' => FocusMode::tryFrom($this->activeMode ?? $this->selectedMode) ?? FocusMode::Hard,
            'trackedAnimes' => $this->status === 'awaiting_reward'
                ? $animes->availableToWatch()
                : collect(),
        ]);
    }
}
