<?php

namespace App\Repositories\Eloquent;

use App\DTO\LeaderboardEntry;
use App\Repositories\Contracts\LeaderboardRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentLeaderboardRepository implements LeaderboardRepositoryInterface
{
    /**
     * Agrega as sessões do período por usuário e numera o resultado.
     *
     * Pontos: sessão concluída vale os pontos do modo (Easy 1, Hard 2) e cada
     * episódio reivindicado soma 1. Canceladas não pontuam. O desempate usa os
     * minutos reais de foco apenas de sessões concluídas; nome e id garantem
     * uma ordem determinística quando tudo empata.
     */
    private const RANKED_STANDINGS_SQL = <<<'SQL'
        WITH standings AS (
            SELECT
                u.id AS user_id,
                u.name,
                SUM(
                    CASE WHEN fs.status = 'completed'
                        THEN CASE fs.mode WHEN 'hard' THEN 2 ELSE 1 END
                        ELSE 0
                    END
                )
                + SUM(CASE WHEN fs.episode_watched IS NOT NULL THEN 1 ELSE 0 END) AS points,
                SUM(
                    CASE WHEN fs.status = 'completed'
                        THEN GREATEST(
                            0,
                            TIMESTAMPDIFF(SECOND, fs.started_at, fs.ended_at) - fs.total_paused_seconds
                        )
                        ELSE 0
                    END
                ) AS focus_seconds
            FROM focus_sessions fs
            INNER JOIN users u ON u.id = fs.user_id
            WHERE fs.ended_at >= ? AND fs.ended_at < ?
              AND u.email_verified_at IS NOT NULL
              AND u.show_in_ranking = 1
            GROUP BY u.id, u.name
            HAVING points > 0
        ),
        ranked AS (
            SELECT
                user_id,
                name,
                points,
                focus_seconds,
                ROW_NUMBER() OVER (
                    ORDER BY points DESC, focus_seconds DESC, name ASC, user_id ASC
                ) AS position
            FROM standings
        )
        SELECT * FROM ranked
        SQL;

    public function top(CarbonInterface $from, CarbonInterface $to, int $limit = 50): Collection
    {
        $rows = DB::select(
            self::RANKED_STANDINGS_SQL.' WHERE position <= ? ORDER BY position',
            [$from->toDateTimeString(), $to->toDateTimeString(), $limit],
        );

        return collect($rows)
            ->map(fn (object $row) => LeaderboardEntry::fromRow($row))
            ->values();
    }

    public function forUser(CarbonInterface $from, CarbonInterface $to, int $userId): ?LeaderboardEntry
    {
        $row = DB::selectOne(
            self::RANKED_STANDINGS_SQL.' WHERE user_id = ?',
            [$from->toDateTimeString(), $to->toDateTimeString(), $userId],
        );

        return $row === null ? null : LeaderboardEntry::fromRow($row);
    }
}
