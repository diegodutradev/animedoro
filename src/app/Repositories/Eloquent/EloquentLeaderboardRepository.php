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
     * uma ordem determinística quando tudo empata. O filtro de período é
     * opcional: sem ele, a consulta considera todas as sessões (ranking geral).
     */
    private const RANKED_STANDINGS_SQL = <<<'SQL'
        WITH standings AS (
            SELECT
                u.id AS user_id,
                u.name,
                u.avatar,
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
            WHERE u.email_verified_at IS NOT NULL
              AND u.show_in_ranking = 1%s
            GROUP BY u.id, u.name, u.avatar
            HAVING points > 0
        ),
        ranked AS (
            SELECT
                user_id,
                name,
                avatar,
                points,
                focus_seconds,
                ROW_NUMBER() OVER (
                    ORDER BY points DESC, focus_seconds DESC, name ASC, user_id ASC
                ) AS position
            FROM standings
        )
        SELECT * FROM ranked
        SQL;

    private const PERIOD_FILTER = ' AND fs.ended_at >= ? AND fs.ended_at < ?';

    public function top(CarbonInterface $from, CarbonInterface $to, int $limit = 50): Collection
    {
        return $this->topForPeriod($from, $to, $limit);
    }

    public function forUser(CarbonInterface $from, CarbonInterface $to, int $userId): ?LeaderboardEntry
    {
        return $this->forUserForPeriod($from, $to, $userId);
    }

    public function topAllTime(int $limit = 50): Collection
    {
        return $this->topForPeriod(null, null, $limit);
    }

    public function forUserAllTime(int $userId): ?LeaderboardEntry
    {
        return $this->forUserForPeriod(null, null, $userId);
    }

    /**
     * @return Collection<int, LeaderboardEntry>
     */
    private function topForPeriod(?CarbonInterface $from, ?CarbonInterface $to, int $limit): Collection
    {
        $bindings = $this->periodBindings($from, $to);
        $bindings[] = $limit;

        $rows = DB::select(
            $this->rankedSql($from, $to).' WHERE position <= ? ORDER BY position',
            $bindings,
        );

        return collect($rows)
            ->map(fn (object $row) => LeaderboardEntry::fromRow($row))
            ->values();
    }

    private function forUserForPeriod(?CarbonInterface $from, ?CarbonInterface $to, int $userId): ?LeaderboardEntry
    {
        $bindings = $this->periodBindings($from, $to);
        $bindings[] = $userId;

        $row = DB::selectOne(
            $this->rankedSql($from, $to).' WHERE user_id = ?',
            $bindings,
        );

        return $row === null ? null : LeaderboardEntry::fromRow($row);
    }

    private function rankedSql(?CarbonInterface $from, ?CarbonInterface $to): string
    {
        $period = $from !== null && $to !== null ? self::PERIOD_FILTER : '';

        return sprintf(self::RANKED_STANDINGS_SQL, $period);
    }

    /**
     * @return array<int, string>
     */
    private function periodBindings(?CarbonInterface $from, ?CarbonInterface $to): array
    {
        if ($from === null || $to === null) {
            return [];
        }

        return [$from->toDateTimeString(), $to->toDateTimeString()];
    }
}
