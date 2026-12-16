<?php

namespace App\DTO;

/**
 * Linha de ranking (mensal ou geral) já normalizada a partir da agregação SQL.
 *
 * `focusMinutes` é usado apenas como desempate e como informação de apoio:
 * os pontos oficiais vêm do modo da sessão concluída + episódios reivindicados.
 */
final readonly class LeaderboardEntry
{
    public function __construct(
        public int $userId,
        public string $name,
        public int $position,
        public int $points,
        public int $focusMinutes,
    ) {}

    public static function fromRow(object $row): self
    {
        return new self(
            userId: (int) $row->user_id,
            name: (string) $row->name,
            position: (int) $row->position,
            points: (int) $row->points,
            focusMinutes: intdiv(max(0, (int) $row->focus_seconds), 60),
        );
    }
}
