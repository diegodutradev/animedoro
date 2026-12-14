<?php

namespace App\UseCases\FocusSession;

use App\Domain\AnimeStatusTransitions;
use App\Exceptions\DomainRuleViolation;
use App\Models\Anime;
use App\Models\FocusSession;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Contracts\FocusSessionRepositoryInterface;
use App\UseCases\Concerns\DispatchesDomainActivity;
use Illuminate\Support\Facades\DB;

class RegisterEpisodeWatchedUseCase
{
    use DispatchesDomainActivity;

    public function __construct(
        private readonly AnimeRepositoryInterface $animes,
        private readonly FocusSessionRepositoryInterface $focusSessions,
    ) {}

    public function execute(int $sessionId, int $animeId, int $episodeNumber): void
    {
        DB::transaction(function () use ($sessionId, $animeId, $episodeNumber): void {
            $session = $this->focusSessions->find($sessionId);

            if (
                ! $session
                || $session->status !== FocusSession::STATUS_COMPLETED
                || $session->ended_at === null
                || $session->anime_id !== null
                || $session->episode_watched !== null
            ) {
                throw new DomainRuleViolation(
                    'Esta sessão não está disponível para registrar um episódio.'
                );
            }

            // O lock serializa recompensas concorrentes do mesmo anime, para
            // que dois episódios não sejam perdidos no current_episode.
            $anime = $this->animes->findForUpdate($animeId);

            if (
                ! $anime
                || ! in_array($anime->status, [Anime::STATUS_WATCHING, Anime::STATUS_PLAN_TO_WATCH], true)
            ) {
                throw new DomainRuleViolation(
                    'O anime selecionado não está disponível para registrar um episódio.'
                );
            }

            if ($session->user_id !== $anime->user_id) {
                throw new DomainRuleViolation(
                    'O anime selecionado não pertence ao mesmo usuário da sessão.'
                );
            }

            if ($episodeNumber < 1) {
                throw new DomainRuleViolation('O episódio deve ser maior que zero.');
            }

            if ($anime->total_episodes && $episodeNumber > $anime->total_episodes) {
                throw new DomainRuleViolation(
                    'O episódio informado ultrapassa o total de episódios do anime.'
                );
            }

            // O update condicional é a barreira atômica contra replay/concorrência:
            // só uma requisição consegue reivindicar a sessão.
            if (! $this->focusSessions->claimReward($sessionId, $animeId, $episodeNumber)) {
                throw new DomainRuleViolation(
                    'Esta sessão já foi utilizada para registrar um episódio.'
                );
            }

            // A regra de status/progresso fica centralizada para que a recompensa
            // e a edição manual convirjam para o mesmo estado final.
            AnimeStatusTransitions::applyEpisodeProgress(
                $anime,
                max($anime->current_episode, $episodeNumber),
            );

            $this->animes->save($anime);

            $this->recordActivity('reward.claimed', $session, [
                'anime_id' => $anime->id,
                'anime_title' => $anime->title,
                'episode' => $episodeNumber,
                'current_episode' => $anime->current_episode,
            ], $session->user_id);
        });
    }
}
