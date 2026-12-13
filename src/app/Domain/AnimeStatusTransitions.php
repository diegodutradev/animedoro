<?php

namespace App\Domain;

use App\Exceptions\DomainRuleViolation;
use App\Models\Anime;

/**
 * Centraliza as invariantes de status e progresso dos animes.
 *
 * Nenhum fluxo deve alterar `status`, `current_episode` ou `previous_episode`
 * diretamente: conclusão manual, edição de episódio e recompensa passam por aqui.
 */
final class AnimeStatusTransitions
{
    public static function assertValidStatus(string $status): void
    {
        if (! in_array($status, Anime::STATUSES, true)) {
            throw new DomainRuleViolation('Status de anime inválido.');
        }
    }

    public static function applyManualStatus(Anime $anime, string $status): void
    {
        self::assertValidStatus($status);

        $anime->current_episode = self::clampEpisode($anime, $anime->current_episode);

        if ($status === Anime::STATUS_COMPLETED) {
            if ($anime->status !== Anime::STATUS_COMPLETED && self::hasKnownTotal($anime)) {
                // Guarda onde estava antes de concluir manualmente, para permitir desfazer.
                $anime->previous_episode = $anime->current_episode;
            }

            if (self::hasKnownTotal($anime)) {
                $anime->current_episode = $anime->total_episodes;
            }

            $anime->status = $status;

            return;
        }

        if ($anime->status === Anime::STATUS_COMPLETED && $anime->previous_episode !== null) {
            // Só restaura se a conclusão tinha sido manual (previous_episode setado).
            $anime->current_episode = $anime->previous_episode;
        }

        $anime->previous_episode = null;

        if ($status === Anime::STATUS_PLAN_TO_WATCH) {
            // "Pretendo assistir" só faz sentido sem episódios assistidos.
            $anime->current_episode = 0;
        }

        $anime->status = $status;
    }

    public static function applyEpisodeProgress(Anime $anime, int $episode): void
    {
        $episode = self::clampEpisode($anime, $episode);

        $anime->current_episode = $episode;
        $anime->previous_episode = null;

        if (self::hasKnownTotal($anime) && $episode >= $anime->total_episodes) {
            $anime->status = Anime::STATUS_COMPLETED;

            return;
        }

        if ($anime->status === Anime::STATUS_COMPLETED) {
            $anime->status = Anime::STATUS_WATCHING;
        } elseif ($episode === 0 && $anime->status === Anime::STATUS_WATCHING) {
            $anime->status = Anime::STATUS_PLAN_TO_WATCH;
        } elseif ($episode > 0 && $anime->status === Anime::STATUS_PLAN_TO_WATCH) {
            $anime->status = Anime::STATUS_WATCHING;
        }
    }

    public static function clampEpisode(Anime $anime, int $episode): int
    {
        $episode = max(0, $episode);

        if (self::hasKnownTotal($anime)) {
            $episode = min($episode, $anime->total_episodes);
        }

        return $episode;
    }

    private static function hasKnownTotal(Anime $anime): bool
    {
        return $anime->total_episodes !== null && $anime->total_episodes > 0;
    }
}
