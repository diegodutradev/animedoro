<?php

namespace App\Repositories\Eloquent;

use App\Exceptions\DomainRuleViolation;
use App\Models\Anime;
use App\Repositories\Contracts\AnimeRepositoryInterface;
use App\Repositories\Eloquent\Concerns\RequiresAuthenticatedUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentAnimeRepository implements AnimeRepositoryInterface
{
    use RequiresAuthenticatedUser;

    public function find(int $id): ?Anime
    {
        return Anime::where('user_id', $this->userId())->find($id);
    }

    public function findForUpdate(int $id): ?Anime
    {
        return Anime::where('user_id', $this->userId())->lockForUpdate()->find($id);
    }

    public function findByMalId(int $malId): ?Anime
    {
        return Anime::where('user_id', $this->userId())->where('mal_id', $malId)->first();
    }

    public function paginate(?string $statusFilter = null, int $perPage = 6): LengthAwarePaginator
    {
        return Anime::where('user_id', $this->userId())
            ->when($statusFilter, fn ($query) => $query->where('status', $statusFilter))
            ->orderByRaw("FIELD(status, 'watching', 'plan_to_watch', 'completed', 'dropped')")
            ->orderBy('title')
            ->paginate($perPage);
    }

    public function availableToWatch(): Collection
    {
        return Anime::where('user_id', $this->userId())
            ->whereIn('status', [Anime::STATUS_WATCHING, Anime::STATUS_PLAN_TO_WATCH])
            ->orderByRaw("FIELD(status, 'watching', 'plan_to_watch')")
            ->orderBy('title')
            ->get();
    }

    public function findAvailableToWatch(int $id): ?Anime
    {
        return Anime::where('user_id', $this->userId())
            ->whereIn('status', [Anime::STATUS_WATCHING, Anime::STATUS_PLAN_TO_WATCH])
            ->find($id);
    }

    public function create(array $data): Anime
    {
        return Anime::create([...$data, 'user_id' => $this->userId()]);
    }

    public function save(Anime $anime): bool
    {
        if ((int) $anime->user_id !== $this->userId()) {
            throw new DomainRuleViolation('O anime não pertence ao usuário autenticado.');
        }

        return $anime->save();
    }

    public function firstOrCreateByMalId(int $malId, array $attributes): Anime
    {
        $userId = $this->userId();

        $anime = Anime::withTrashed()
            ->where('user_id', $userId)
            ->where('mal_id', $malId)
            ->first();

        if ($anime) {
            return $this->restoreIfTrashed($anime);
        }

        // Se duas requisições passarem pelo primeiro SELECT ao mesmo tempo,
        // o índice único (user_id, mal_id) decide a corrida e o createOrFirst
        // devolve a linha vencedora em vez de estourar uma exceção.
        $anime = Anime::withTrashed()->createOrFirst(
            ['user_id' => $userId, 'mal_id' => $malId],
            $attributes,
        );

        return $this->restoreIfTrashed($anime);
    }

    private function restoreIfTrashed(Anime $anime): Anime
    {
        if ($anime->trashed()) {
            $anime->restore();
        }

        return $anime;
    }

    public function completedCount(): int
    {
        // Animes removidos não continuam contando como concluídos no dashboard.
        return Anime::where('user_id', $this->userId())->where('status', Anime::STATUS_COMPLETED)->count();
    }

    public function existingMalIds(array $malIds): array
    {
        return Anime::where('user_id', $this->userId())->whereIn('mal_id', $malIds)->pluck('mal_id')->all();
    }

    public function delete(int $id): void
    {
        Anime::where('user_id', $this->userId())->where('id', $id)->delete();
    }

    public function hasAny(): bool
    {
        return Anime::where('user_id', $this->userId())->exists();
    }
}
