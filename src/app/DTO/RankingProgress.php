<?php

namespace App\DTO;

use Illuminate\Support\Collection;

/**
 * Resumo da posição do usuário em um ranking, pronto para a UI do dashboard.
 *
 * `pointsGap`/`minutesGap` têm significados conforme o status:
 * - ranked/outside_top: quanto falta para alcançar o alvo (ou entrar no top 50);
 * - leader: vantagem sobre o segundo colocado;
 * - unranked/opted_out: nulos.
 */
final readonly class RankingProgress
{
    public const STATUS_OPTED_OUT = 'opted_out';

    public const STATUS_UNRANKED = 'unranked';

    public const STATUS_LEADER = 'leader';

    public const STATUS_RANKED = 'ranked';

    public const STATUS_OUTSIDE_TOP = 'outside_top';

    /**
     * @param  Collection<int, LeaderboardEntry>  $podium
     */
    public function __construct(
        public string $status,
        public ?LeaderboardEntry $me,
        public ?LeaderboardEntry $target,
        public ?int $pointsGap,
        public ?int $minutesGap,
        public int $progressPercent,
        public Collection $podium,
    ) {}

    public function isOptedOut(): bool
    {
        return $this->status === self::STATUS_OPTED_OUT;
    }

    public function isUnranked(): bool
    {
        return $this->status === self::STATUS_UNRANKED;
    }

    public function isLeader(): bool
    {
        return $this->status === self::STATUS_LEADER;
    }

    public function isOutsideTop(): bool
    {
        return $this->status === self::STATUS_OUTSIDE_TOP;
    }

    public function isRanked(): bool
    {
        return $this->me !== null;
    }
}
