<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

/**
 * Centraliza as chaves e o TTL dos rankings (mensal e geral).
 *
 * A lista compartilhada e a posição individual têm chaves separadas para que
 * uma consulta de usuário não duplique o top 50 inteiro no cache.
 */
final class LeaderboardCache
{
    public const TTL_SECONDS = 300;

    public const TIMEZONE = 'America/Sao_Paulo';

    // Versão nas chaves para não reaproveitar entradas antigas gravadas com
    // objetos (incompatíveis com `cache.serializable_classes = false`).
    private const KEY_PREFIX = 'leaderboard:v2:';

    public static function monthKey(CarbonInterface $moment): string
    {
        return self::KEY_PREFIX.$moment->copy()->setTimezone(self::TIMEZONE)->format('Y-m');
    }

    public static function topKey(string $monthKey): string
    {
        return $monthKey.':top';
    }

    public static function userKey(string $monthKey, int $userId): string
    {
        return $monthKey.':user:'.$userId;
    }

    public static function allTimeKey(): string
    {
        return self::KEY_PREFIX.'all-time';
    }

    public static function allTimeTopKey(): string
    {
        return self::allTimeKey().':top';
    }

    public static function allTimeUserKey(int $userId): string
    {
        return self::allTimeKey().':user:'.$userId;
    }

    /**
     * Invalida a lista do mês corrente, a lista geral e a posição do usuário
     * assim que a preferência de privacidade muda, para o opt-out valer na hora.
     */
    public static function forgetForUser(int $userId): void
    {
        $monthKey = self::monthKey(CarbonImmutable::now());

        Cache::forget(self::topKey($monthKey));
        Cache::forget(self::userKey($monthKey, $userId));
        Cache::forget(self::allTimeTopKey());
        Cache::forget(self::allTimeUserKey($userId));
    }
}
