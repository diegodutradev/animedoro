<?php

namespace App\Repositories\Contracts;

use App\DTO\LeaderboardEntry;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Única consulta cross-user do app.
 *
 * Diferente dos demais repositórios, este não é escopado por `user_id`:
 * o ranking precisa agregar todos os usuários elegíveis do mês. Por isso ele
 * fica separado e só expõe dados já públicos do ranking (nome, pontos e posição).
 */
interface LeaderboardRepositoryInterface
{
    /**
     * @return Collection<int, LeaderboardEntry>
     */
    public function top(CarbonInterface $from, CarbonInterface $to, int $limit = 50): Collection;

    public function forUser(CarbonInterface $from, CarbonInterface $to, int $userId): ?LeaderboardEntry;
}
