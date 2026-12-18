<?php

namespace App\Domain;

use App\DTO\LeaderboardEntry;
use App\DTO\RankingProgress;
use Illuminate\Support\Collection;

/**
 * Calcula o quanto falta para o usuário subir no ranking (mensal ou geral).
 *
 * A lista `top` já vem ordenada por posição e `me` é a posição individual,
 * inclusive quando o usuário está fora do top 50. Só dados públicos do
 * ranking (nome, avatar, pontos, minutos e posição) são usados no resumo.
 */
final class RankingMomentum
{
    /**
     * @param  Collection<int, LeaderboardEntry>  $top
     */
    public static function fromStandings(Collection $top, ?LeaderboardEntry $me, bool $optedOut): RankingProgress
    {
        $top = $top->values();
        $podium = $top->take(3)->values();

        if ($optedOut) {
            return new RankingProgress(
                status: RankingProgress::STATUS_OPTED_OUT,
                me: null,
                target: null,
                pointsGap: null,
                minutesGap: null,
                progressPercent: 0,
                podium: $podium,
            );
        }

        if ($me === null) {
            return new RankingProgress(
                status: RankingProgress::STATUS_UNRANKED,
                me: null,
                target: null,
                pointsGap: null,
                minutesGap: null,
                progressPercent: 0,
                podium: $podium,
            );
        }

        $index = $top->search(fn (LeaderboardEntry $entry) => $entry->userId === $me->userId);

        if ($index === 0) {
            $runnerUp = $top->get(1);
            $pointsGap = $runnerUp ? max(0, $me->points - $runnerUp->points) : null;
            $minutesGap = $runnerUp && $pointsGap === 0
                ? max(0, $me->focusMinutes - $runnerUp->focusMinutes)
                : null;

            return new RankingProgress(
                status: RankingProgress::STATUS_LEADER,
                me: $me,
                target: $runnerUp,
                pointsGap: $pointsGap,
                minutesGap: $minutesGap,
                progressPercent: 100,
                podium: $podium,
            );
        }

        if ($index === false) {
            $cutoff = $top->last();

            if (! $cutoff) {
                return new RankingProgress(
                    status: RankingProgress::STATUS_UNRANKED,
                    me: $me,
                    target: null,
                    pointsGap: null,
                    minutesGap: null,
                    progressPercent: 0,
                    podium: $podium,
                );
            }

            [$pointsGap, $minutesGap, $progress] = self::gapsTo($me, $cutoff);

            return new RankingProgress(
                status: RankingProgress::STATUS_OUTSIDE_TOP,
                me: $me,
                target: $cutoff,
                pointsGap: $pointsGap,
                minutesGap: $minutesGap,
                progressPercent: $progress,
                podium: $podium,
            );
        }

        $target = $top->get($index - 1);
        [$pointsGap, $minutesGap, $progress] = self::gapsTo($me, $target);

        return new RankingProgress(
            status: RankingProgress::STATUS_RANKED,
            me: $me,
            target: $target,
            pointsGap: $pointsGap,
            minutesGap: $minutesGap,
            progressPercent: $progress,
            podium: $podium,
        );
    }

    /**
     * @return array{0: int, 1: ?int, 2: int}
     */
    private static function gapsTo(LeaderboardEntry $me, LeaderboardEntry $target): array
    {
        $pointsGap = max(0, $target->points - $me->points);

        if ($pointsGap > 0) {
            $progress = (int) round(($me->points / max(1, $target->points)) * 100);

            return [$pointsGap, null, max(0, min(99, $progress))];
        }

        // Empatado em pontos, só mais minutos focados (além dos do rival)
        // garantem a ultrapassagem no critério de desempate.
        $minutesGap = max(1, $target->focusMinutes - $me->focusMinutes + 1);
        $progress = (int) round(($me->focusMinutes / max(1, $me->focusMinutes + $minutesGap)) * 100);

        return [0, $minutesGap, max(0, min(99, $progress))];
    }
}
