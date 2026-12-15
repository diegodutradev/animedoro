<?php

namespace App\Domain;

/**
 * Fonte única da duração e da pontuação de cada modo de foco.
 *
 * O modo é escolhido no início da sessão e fica gravado em
 * `focus_sessions.mode`; o ranking deriva os pontos desse valor.
 */
enum FocusMode: string
{
    case Easy = 'easy';
    case Hard = 'hard';

    public function durationMinutes(): int
    {
        return match ($this) {
            self::Easy => 40,
            self::Hard => 60,
        };
    }

    public function sessionPoints(): int
    {
        return match ($this) {
            self::Easy => 1,
            self::Hard => 2,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Easy => 'Easy',
            self::Hard => 'Hard',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Easy => '40 min · 1 ponto',
            self::Hard => '60 min · 2 pontos',
        };
    }
}
