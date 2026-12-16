<?php

namespace App\Repositories\Contracts;

use App\DTO\LeaderboardEntry;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Única consulta cross-user do app.
 *
 * Diferente dos demais repositórios, este não é escopado por `user_id`:
 * o ranking precisa agregar todos os usuários elegíveis do período. Por isso
 * ele fica separado e só expõe dados já públicos do ranking (nome, pontos e posição).
 */
interface LeaderboardRepositoryInterface
{
    /**
     * @return Collection<int, LeaderboardEntry>
     */
    public function top(CarbonInterface $from, CarbonInterface $to, int $limit = 50): Collection;

    public function forUser(CarbonInterface $from, CarbonInterface $to, int $userId): ?LeaderboardEntry;

    /**
     * Ranking geral: soma todas as sessões concluídas e episódios reivindicados.
     *
     * @return Collection<int, LeaderboardEntry>
     */
    public function topAllTime(int $limit = 50): Collection;

    public function forUserAllTime(int $userId): ?LeaderboardEntry;
}
