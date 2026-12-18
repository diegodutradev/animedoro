<?php

namespace App\DTO;

use App\Domain\Avatar;

/**
 * Linha de ranking (mensal ou geral) já normalizada a partir da agregação SQL.
 *
 * `focusMinutes` é usado apenas como desempate e como informação de apoio:
 * os pontos oficiais vêm do modo da sessão concluída + episódios reivindicados.
 * `avatar` é a chave do catálogo fechado (`App\Domain\Avatar`).
 */
final readonly class LeaderboardEntry
{
    public function __construct(
        public int $userId,
        public string $name,
        public int $position,
        public int $points,
        public int $focusMinutes,
        public Avatar $avatar,
    ) {}

    public static function fromRow(object $row): self
    {
        return new self(
            userId: (int) $row->user_id,
            name: (string) $row->name,
            position: (int) $row->position,
            points: (int) $row->points,
            focusMinutes: intdiv(max(0, (int) $row->focus_seconds), 60),
            avatar: Avatar::tryFrom((string) ($row->avatar ?? '')) ?? Avatar::default(),
        );
    }

    /**
     * O Laravel 13 bloqueia desserialização de objetos no cache por padrão
     * (`cache.serializable_classes = false`). Guardamos só escalares e
     * reidratamos o DTO na saída para o cache continuar seguro e funcional.
     *
     * @return array{user_id: int, name: string, position: int, points: int, focus_minutes: int, avatar: string}
     */
    public function toCacheArray(): array
    {
        return [
            'user_id' => $this->userId,
            'name' => $this->name,
            'position' => $this->position,
            'points' => $this->points,
            'focus_minutes' => $this->focusMinutes,
            'avatar' => $this->avatar->value,
        ];
    }

    /**
     * @param  array{user_id: int, name: string, position: int, points: int, focus_minutes: int, avatar?: string}  $data
     */
    public static function fromCacheArray(array $data): self
    {
        return new self(
            userId: (int) $data['user_id'],
            name: (string) $data['name'],
            position: (int) $data['position'],
            points: (int) $data['points'],
            focusMinutes: (int) $data['focus_minutes'],
            avatar: Avatar::tryFrom((string) ($data['avatar'] ?? '')) ?? Avatar::default(),
        );
    }
}
